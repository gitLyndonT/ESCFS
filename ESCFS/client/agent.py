"""
DICT ESCFS Agent v3.1
Endpoint Security & Control Field System
Department of ICT - Digos City

Designed to be robust: heavy features (streaming, takeover) gracefully
degrade if optional dependencies are missing. Core monitoring always works.
"""

import time
import socket
import platform
import json
import subprocess
import os
import threading
import sys
from io import BytesIO

# ─────────────────────────────────────────────────────────────────────────────
# CORE IMPORTS — always required
# ─────────────────────────────────────────────────────────────────────────────
missing_core = []
try:
    import requests
except ImportError:
    missing_core.append("requests")

try:
    import psutil
except ImportError:
    missing_core.append("psutil")

if missing_core:
    print("=" * 60)
    print("  CRITICAL: Missing required packages!")
    print(f"  Run: pip install {' '.join(missing_core)}")
    print("=" * 60)
    input("Press Enter to exit...")
    sys.exit(1)

# ─────────────────────────────────────────────────────────────────────────────
# OPTIONAL IMPORTS — features degrade gracefully if missing
# ─────────────────────────────────────────────────────────────────────────────
HAS_FLASK = False
HAS_MSS   = False
HAS_PIL   = False
HAS_GW    = False
HAS_GUI   = False
HAS_PYNPUT = False

try:
    from flask import Flask, Response, jsonify, request as flask_request
    from flask_cors import CORS
    HAS_FLASK = True
except ImportError:
    print("[!] flask/flask-cors not installed — live stream disabled.")

try:
    import mss
    import mss.tools
    HAS_MSS = True
except ImportError:
    print("[!] mss not installed — screen capture disabled.")

try:
    from PIL import Image
    HAS_PIL = True
except ImportError:
    print("[!] Pillow not installed — JPEG compression disabled.")

try:
    import pygetwindow as gw
    HAS_GW = True
except ImportError:
    print("[!] pygetwindow not installed — window detection disabled.")

try:
    import pyautogui
    HAS_GUI = True
except ImportError:
    print("[!] pyautogui not installed — screenshot/click commands disabled.")

try:
    from pynput import mouse as pynput_mouse, keyboard as pynput_keyboard
    from pynput.mouse import Controller as MouseController, Button
    from pynput.keyboard import Controller as KeyboardController, Key
    HAS_PYNPUT = True
    mouse_ctrl    = MouseController()
    keyboard_ctrl = KeyboardController()
except ImportError:
    print("[!] pynput not installed — remote control disabled.")
    mouse_ctrl    = None
    keyboard_ctrl = None


# ─────────────────────────────────────────────────────────────────────────────
# CONFIGURATION — loaded from config.json next to this script
# ─────────────────────────────────────────────────────────────────────────────
AGENT_DIR   = os.path.dirname(os.path.abspath(__file__))
CONFIG_FILE = os.path.join(AGENT_DIR, "config.json")

def load_config():
    defaults = {
        "server_url":           "http://10.10.10.93/ESCFS/api",
        "api_key":              "ESCFS-DICT-DIGOS-2026-K7x#mP9@qR3nZ1wL",
        "log_interval":         5.0,
        "command_interval":     3.0,
        "block_fetch_interval": 60,
        "stream_port":          5555,
        "stream_quality":       65,
        "stream_fps":           30,
    }
    if os.path.exists(CONFIG_FILE):
        try:
            with open(CONFIG_FILE, "r") as f:
                defaults.update(json.load(f))
            print(f"[*] Config loaded from {CONFIG_FILE}")
        except Exception as e:
            print(f"[!] Could not read config.json: {e}. Using defaults.")
    else:
        print("[!] config.json not found — using built-in defaults.")
        # Write a default config so the user can edit it
        try:
            with open(CONFIG_FILE, "w") as f:
                json.dump(defaults, f, indent=4)
            print(f"[*] Default config.json created at {CONFIG_FILE}")
        except Exception:
            pass
    return defaults

cfg = load_config()

SERVER_URL           = cfg["server_url"]
API_SECRET_KEY       = cfg["api_key"]
LOG_INTERVAL         = float(cfg["log_interval"])
COMMAND_INTERVAL     = float(cfg["command_interval"])
BLOCK_FETCH_INTERVAL = float(cfg["block_fetch_interval"])
STREAM_PORT          = int(cfg["stream_port"])
STREAM_QUALITY       = int(cfg["stream_quality"])
STREAM_FPS           = int(cfg["stream_fps"])
OFFLINE_QUEUE_FILE   = os.path.join(AGENT_DIR, "offline_queue.json")

# ─────────────────────────────────────────────────────────────────────────────
# GLOBAL STATE
# ─────────────────────────────────────────────────────────────────────────────
blocked_items    = []
last_block_fetch = 0
takeover_active  = False
_mouse_listener  = None
_kbd_listener    = None


# ─────────────────────────────────────────────────────────────────────────────
# HELPERS
# ─────────────────────────────────────────────────────────────────────────────
def get_headers():
    return {"Authorization": f"Bearer {API_SECRET_KEY}"}

def get_current_ip():
    """Works on WiFi and LAN — returns the current active IP."""
    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        s.connect(("8.8.8.8", 80))
        ip = s.getsockname()[0]
        s.close()
        return ip
    except Exception:
        return "unknown"

def get_workstation_info():
    ram = f"{round(psutil.virtual_memory().total / (1024**3), 1)}GB"
    try:
        disk_path = "C:\\" if platform.system() == "Windows" else "/"
        disk = f"{round(psutil.disk_usage(disk_path).total / (1024**3), 1)}GB"
    except Exception:
        disk = "N/A"
    return {
        "hostname":  socket.gethostname(),
        "os_info":   platform.system() + " " + platform.release(),
        "cpu_info":  platform.processor() or "Unknown CPU",
        "ram_info":  ram,
        "disk_info": disk,
    }


# ─────────────────────────────────────────────────────────────────────────────
# FLASK REAL-TIME SERVER (optional — only starts if Flask is installed)
# ─────────────────────────────────────────────────────────────────────────────
if HAS_FLASK:
    flask_app = Flask(__name__)
    CORS(flask_app)

    @flask_app.route("/stream")
    def stream():
        """MJPEG live stream at STREAM_FPS. Admin browser connects directly."""
        def gen_frames():
            _show_banner(True)
            with mss.mss() as sct:
                mon = sct.monitors[1]
                while True:
                    try:
                        img = sct.grab(mon)
                        if HAS_PIL:
                            pil = Image.frombytes("RGB", img.size, img.rgb)
                            buf = BytesIO()
                            pil.save(buf, format="JPEG", quality=STREAM_QUALITY, optimize=True)
                            frame = buf.getvalue()
                        else:
                            frame = mss.tools.to_png(img.rgb, img.size)

                        yield (b"--frame\r\nContent-Type: image/jpeg\r\n\r\n"
                               + frame + b"\r\n")
                        time.sleep(1.0 / STREAM_FPS)
                    except GeneratorExit:
                        _show_banner(False)
                        break
                    except Exception as e:
                        print(f"[!] Stream error: {e}")
                        time.sleep(0.1)

        if not HAS_MSS:
            return jsonify({"error": "mss not installed on agent"}), 503
        return Response(gen_frames(),
                        mimetype="multipart/x-mixed-replace; boundary=frame")

    @flask_app.route("/processes")
    def get_processes():
        procs = []
        for p in psutil.process_iter(["pid", "name", "cpu_percent", "memory_info", "status"]):
            try:
                mem = round(p.info["memory_info"].rss / (1024 * 1024), 1) if p.info["memory_info"] else 0
                procs.append({
                    "pid":    p.info["pid"],
                    "name":   p.info["name"] or "Unknown",
                    "cpu":    round(p.info["cpu_percent"] or 0, 1),
                    "mem_mb": mem,
                    "status": p.info["status"] or "unknown",
                })
            except (psutil.NoSuchProcess, psutil.AccessDenied):
                pass
        procs.sort(key=lambda x: x["cpu"], reverse=True)
        return jsonify({"status": "success", "processes": procs})

    @flask_app.route("/kill", methods=["POST"])
    def kill_process():
        data = flask_request.get_json(force=True) or {}
        pid  = data.get("pid")
        name = data.get("name")
        if pid:
            try:
                psutil.Process(int(pid)).terminate()
                return jsonify({"status": "success", "message": f"PID {pid} terminated."})
            except Exception as e:
                return jsonify({"status": "error", "message": str(e)})
        elif name:
            killed = 0
            for proc in psutil.process_iter(["name", "pid"]):
                try:
                    if name.lower() in (proc.info["name"] or "").lower():
                        proc.terminate()
                        killed += 1
                except Exception:
                    pass
            return jsonify({"status": "success", "message": f"Killed {killed} process(es) matching '{name}'."})
        return jsonify({"status": "error", "message": "Provide pid or name."})

    @flask_app.route("/control", methods=["POST"])
    def remote_control():
        if not HAS_PYNPUT:
            return jsonify({"status": "error", "message": "pynput not installed."})
        data   = flask_request.get_json(force=True) or {}
        action = data.get("action", "")
        try:
            if action == "move":
                mouse_ctrl.position = (int(data["x"]), int(data["y"]))
            elif action == "click":
                btn = Button.right if data.get("button") == "right" else Button.left
                mouse_ctrl.position = (int(data["x"]), int(data["y"]))
                mouse_ctrl.click(btn)
            elif action == "scroll":
                mouse_ctrl.scroll(int(data.get("dx", 0)), int(data.get("dy", 0)))
            elif action == "keydown":
                _press_key(data.get("key", ""))
            elif action == "type":
                keyboard_ctrl.type(data.get("text", ""))
            return jsonify({"status": "success"})
        except Exception as e:
            return jsonify({"status": "error", "message": str(e)})

    @flask_app.route("/takeover", methods=["POST"])
    def takeover():
        global takeover_active, _mouse_listener, _kbd_listener
        data     = flask_request.get_json(force=True) or {}
        activate = data.get("activate", False)

        if not HAS_PYNPUT:
            return jsonify({"status": "error", "message": "pynput not installed."})

        if activate and not takeover_active:
            takeover_active = True
            _show_banner(True)
            _mouse_listener = pynput_mouse.Listener(suppress=True, on_move=lambda *a: None,
                                                    on_click=lambda *a: None, on_scroll=lambda *a: None)
            _kbd_listener   = pynput_keyboard.Listener(suppress=True, on_press=lambda *a: None,
                                                       on_release=lambda *a: None)
            _mouse_listener.start()
            _kbd_listener.start()
            return jsonify({"status": "success", "message": "Takeover ACTIVATED."})

        elif not activate and takeover_active:
            takeover_active = False
            _show_banner(False)
            if _mouse_listener:
                _mouse_listener.stop(); _mouse_listener = None
            if _kbd_listener:
                _kbd_listener.stop(); _kbd_listener = None
            return jsonify({"status": "success", "message": "Takeover DEACTIVATED."})

        return jsonify({"status": "ok"})

    @flask_app.route("/info")
    def agent_info():
        info = get_workstation_info()
        info["ip"]           = get_current_ip()
        info["stream_port"]  = STREAM_PORT
        info["has_stream"]   = HAS_MSS and HAS_PIL
        info["has_control"]  = HAS_PYNPUT
        try:
            with mss.mss() as sct:
                mon = sct.monitors[1]
                info["screen_width"]  = mon["width"]
                info["screen_height"] = mon["height"]
        except Exception:
            info["screen_width"]  = 1920
            info["screen_height"] = 1080
        return jsonify(info)

    def start_flask():
        import logging
        logging.getLogger("werkzeug").setLevel(logging.ERROR)
        flask_app.run(host="0.0.0.0", port=STREAM_PORT, threaded=True, debug=False, use_reloader=False)


def _show_banner(active: bool):
    """Display a non-blocking on-screen notification of admin session."""
    def _run():
        try:
            import tkinter as tk
            root = tk.Tk()
            root.overrideredirect(True)
            root.attributes("-topmost", True)
            root.attributes("-alpha", 0.88)
            color = "#ef4444" if active else "#10b981"
            msg   = "⚠  IT ADMIN SESSION ACTIVE — DICT ESCFS" if active else "✔  Admin Session Ended"
            sw    = root.winfo_screenwidth()
            root.geometry(f"420x36+{sw//2 - 210}+0")
            import tkinter.font as tkfont
            lbl = tk.Label(root, text=msg, bg=color, fg="white",
                           font=("Arial", 9, "bold"), padx=20)
            lbl.pack(fill="both", expand=True)
            root.after(4000 if not active else 10**7, root.destroy)
            root.mainloop()
        except Exception:
            pass
    threading.Thread(target=_run, daemon=True).start()


def _press_key(key_str):
    if not HAS_PYNPUT:
        return
    special = {
        "Enter": Key.enter, "Backspace": Key.backspace, "Tab": Key.tab,
        "Escape": Key.esc, "Delete": Key.delete, "ArrowUp": Key.up,
        "ArrowDown": Key.down, "ArrowLeft": Key.left, "ArrowRight": Key.right,
    }
    k = special.get(key_str)
    if k:
        keyboard_ctrl.press(k); keyboard_ctrl.release(k)
    elif len(key_str) == 1:
        keyboard_ctrl.press(key_str); keyboard_ctrl.release(key_str)


# ─────────────────────────────────────────────────────────────────────────────
# POLICY ENFORCEMENT
# ─────────────────────────────────────────────────────────────────────────────
def fetch_blocked_items():
    global blocked_items, last_block_fetch
    try:
        r = requests.get(f"{SERVER_URL}/get_blocks.php", headers=get_headers(), timeout=10)
        if r.status_code == 200:
            data = r.json()
            if data.get("status") == "success":
                blocked_items    = data.get("blocks", [])
                last_block_fetch = time.time()
                print(f"[*] {len(blocked_items)} blocking policies loaded.")
    except Exception as e:
        print(f"[!] Block fetch error: {e}")


def enforce_blocks(info):
    win   = (info.get("window_title") or "").lower()
    url_v = (info.get("url") or "").lower()
    for block in blocked_items:
        val = block["item_value"].lower()
        if block["item_type"] == "URL":
            if val in url_v or val in win:
                _do_block(info, val); return True
            kw = val.replace("https://","").replace("http://","").replace("www.","").split(".")[0]
            if len(kw) > 3 and kw in win:
                _do_block(info, kw); return True
        elif block["item_type"] == "FILE":
            for p in psutil.process_iter(["name"]):
                try:
                    if p.info["name"] and val in p.info["name"].lower():
                        p.terminate()
                        _do_block(info, p.info["name"]); return True
                except Exception:
                    pass
    return False


def _do_block(info, val):
    print(f"[!] BLOCKED: {val}")
    if HAS_GW:
        try:
            w = gw.getActiveWindow()
            if w: w.close()
        except Exception:
            pass
    info["category"] = "Restricted Access"
    info["is_threat"] = 1


# ─────────────────────────────────────────────────────────────────────────────
# OFFLINE QUEUE
# ─────────────────────────────────────────────────────────────────────────────
def save_offline(data):
    q = []
    if os.path.exists(OFFLINE_QUEUE_FILE):
        try:
            with open(OFFLINE_QUEUE_FILE) as f:
                q = json.load(f)
        except Exception:
            q = []
    q.append(data)
    try:
        with open(OFFLINE_QUEUE_FILE, "w") as f:
            json.dump(q, f)
        print(f"[~] Saved offline ({len(q)} pending).")
    except Exception:
        pass


def flush_offline():
    if not os.path.exists(OFFLINE_QUEUE_FILE):
        return
    try:
        with open(OFFLINE_QUEUE_FILE) as f:
            q = json.load(f)
        if not q:
            return
        failed = []
        for entry in q:
            try:
                r = requests.post(f"{SERVER_URL}/log_activity.php",
                                  json=entry, headers=get_headers(), timeout=10)
                if r.status_code != 200:
                    failed.append(entry)
            except Exception:
                failed.append(entry)
        if failed:
            with open(OFFLINE_QUEUE_FILE, "w") as f:
                json.dump(failed, f)
        else:
            os.remove(OFFLINE_QUEUE_FILE)
            print("[*] Offline queue flushed.")
    except Exception:
        pass


# ─────────────────────────────────────────────────────────────────────────────
# ACTIVITY LOGGING
# ─────────────────────────────────────────────────────────────────────────────
def log_activity(info):
    window_title = "N/A"
    if HAS_GW:
        try:
            w = gw.getActiveWindow()
            window_title = w.title if w else "N/A"
        except Exception:
            pass

    url = ""
    if " - " in window_title:
        parts = window_title.split(" - ")
        if len(parts) > 1 and ("http" in parts[-1] or "." in parts[-1]):
            url = parts[-1]

    data = {
        "hostname":     info["hostname"],
        "os_info":      info["os_info"],
        "cpu_info":     info["cpu_info"],
        "ram_info":     info["ram_info"],
        "disk_info":    info["disk_info"],
        "window_title": window_title,
        "url":          url,
        "ip_address":   get_current_ip(),
        "category":     info.get("category", "Uncategorized"),
        "is_threat":    info.get("is_threat", 0),
        "stream_port":  STREAM_PORT,
    }

    for attempt in range(3):
        try:
            r = requests.post(f"{SERVER_URL}/log_activity.php",
                              json=data, headers=get_headers(), timeout=15)
            if r.status_code == 200:
                result = r.json()
                if result.get("is_threat"):
                    print(f"[!] Threat detected: {window_title}")
                return
            else:
                save_offline(data)
                return
        except requests.exceptions.ConnectionError:
            print(f"[!] Server unreachable (attempt {attempt+1}/3)...")
            time.sleep(2 ** attempt)
        except Exception as e:
            print(f"[!] Log error: {e}")
            save_offline(data)
            return
    save_offline(data)


# ─────────────────────────────────────────────────────────────────────────────
# REMOTE COMMANDS
# ─────────────────────────────────────────────────────────────────────────────
def poll_commands(info):
    try:
        r = requests.get(f"{SERVER_URL}/get_commands.php?hostname={info['hostname']}",
                         headers=get_headers(), timeout=10)
        if r.status_code == 200:
            for cmd in r.json().get("commands", []):
                execute_command(cmd, info)
    except Exception as e:
        print(f"[!] Command poll error: {e}")


def execute_command(cmd, info):
    t, v = cmd["command_type"], cmd["command_value"]
    print(f"[CMD] {t}: {v}")

    if t == "MESSG":
        def _msg(m):
            if HAS_GUI:
                pyautogui.alert(text=m, title="DICT ESCFS — Admin Message", button="OK")
        threading.Thread(target=_msg, args=(v,), daemon=True).start()

    elif t == "KILL_PROCESS":
        for p in psutil.process_iter(["name"]):
            try:
                if v.lower() in (p.info["name"] or "").lower():
                    p.terminate()
            except Exception:
                pass

    elif t == "CLOSE_WINDOW":
        if HAS_GW:
            try:
                w = gw.getActiveWindow()
                if w: w.close()
            except Exception:
                pass

    elif t == "SCREENSHOT":
        if HAS_GUI:
            try:
                shot = pyautogui.screenshot()
                buf  = BytesIO()
                shot.save(buf, format="JPEG", quality=70)
                buf.seek(0)
                requests.post(f"{SERVER_URL}/upload_screenshot.php",
                              data={"hostname": info["hostname"], "api_key": API_SECRET_KEY},
                              files={"screenshot": ("shot.jpg", buf, "image/jpeg")},
                              headers=get_headers(), timeout=15)
            except Exception as e:
                print(f"[!] Screenshot error: {e}")

    elif t == "LOCK_NODE" and HAS_FLASK:
        try:
            requests.post(f"http://localhost:{STREAM_PORT}/takeover",
                          json={"activate": True}, timeout=3)
        except Exception:
            pass

    elif t == "UNLOCK_NODE" and HAS_FLASK:
        try:
            requests.post(f"http://localhost:{STREAM_PORT}/takeover",
                          json={"activate": False}, timeout=3)
        except Exception:
            pass

    elif t == "MOUSE_CLICK" and HAS_PYNPUT:
        try:
            x, y = map(int, v.split(","))
            mouse_ctrl.position = (x, y)
            mouse_ctrl.click(Button.left)
        except Exception as e:
            print(f"[!] Click error: {e}")

    elif t == "KEY_TYPE" and HAS_PYNPUT:
        try:
            keyboard_ctrl.type(v)
        except Exception as e:
            print(f"[!] Type error: {e}")


# ─────────────────────────────────────────────────────────────────────────────
# MAIN
# ─────────────────────────────────────────────────────────────────────────────
def main():
    info = get_workstation_info()
    print("=" * 60)
    print(f"  DICT ESCFS Agent v3.1")
    print(f"  Hostname : {info['hostname']}")
    print(f"  Server   : {SERVER_URL}")
    print(f"  Stream   : port {STREAM_PORT} {'✓' if HAS_FLASK else '✗ (flask missing)'}")
    print(f"  Control  : {'✓' if HAS_PYNPUT else '✗ (pynput missing)'}")
    print("=" * 60)

    # Start Flask stream server in background (if available)
    if HAS_FLASK and HAS_MSS:
        threading.Thread(target=start_flask, daemon=True).start()
        print(f"[*] Stream server started on port {STREAM_PORT}")
    else:
        print("[!] Stream server NOT started (flask or mss missing).")

    fetch_blocked_items()

    last_cmd_poll   = 0
    last_block_time = 0

    while True:
        try:
            now = time.time()
            flush_offline()

            if now - last_block_time > BLOCK_FETCH_INTERVAL:
                fetch_blocked_items()
                last_block_time = now

            current_info = get_workstation_info()
            enforce_blocks(current_info)
            log_activity(current_info)

            if now - last_cmd_poll > COMMAND_INTERVAL:
                poll_commands(current_info)
                last_cmd_poll = now

            time.sleep(LOG_INTERVAL)

        except KeyboardInterrupt:
            print("\n[*] Agent stopped.")
            break
        except Exception as e:
            print(f"[!] Main loop error: {e}")
            time.sleep(10)


if __name__ == "__main__":
    main()
