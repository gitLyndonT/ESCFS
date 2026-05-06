<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: ../login.php"); exit(); }

$admin_name = $_SESSION['username'];
$server_ip  = $_SERVER['SERVER_ADDR'] ?? $_SERVER['LOCAL_ADDR'] ?? '';
if (empty($server_ip) || $server_ip === '::1' || $server_ip === '127.0.0.1') $server_ip = gethostbyname(gethostname());
$port = $_SERVER['SERVER_PORT'] ?? 80;
$port_suffix = ($port != 80 && $port != 443) ? ":{$port}" : "";
$server_url = "http://{$server_ip}{$port_suffix}/ESCFS";

$online = (int)$conn->query("SELECT COUNT(*) c FROM workstations WHERE status='online'")->fetch_assoc()['c'];
$total  = (int)$conn->query("SELECT COUNT(*) c FROM workstations")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deployment Center — ESCFS DICT</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { overflow-y: auto; }
        .pg  { padding: 2rem 2.5rem 3rem; max-width: 1100px; margin: 0 auto; }

        /* ── SERVER STATUS PILL ── */
        .srv-pill {
            display: inline-flex;
            align-items: center;
            gap: 1.5rem;
            background: rgba(15,23,42,0.85);
            border: 1px solid var(--border);
            border-radius: 100px;
            padding: 0.6rem 1.5rem;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
        }
        .srv-pill-item { display: flex; align-items: center; gap: 0.5rem; }
        .srv-dot { width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 6px #10b981; animation: pg 2s infinite; }
        @keyframes pg { 0%,100%{opacity:.4} 50%{opacity:1} }
        .srv-lbl { font-size: 0.62rem; color: var(--text-muted); letter-spacing: 1px; text-transform: uppercase; }
        .srv-val { font-family: 'JetBrains Mono', monospace; font-size: 0.8rem; color: #fff; font-weight: 600; }
        .srv-div { width: 1px; height: 20px; background: var(--border); }
        .stat-num { font-size: 1rem; font-weight: 700; }
        .stat-num.green { color: #10b981; }
        .stat-num.blue  { color: var(--primary-color); }

        /* ── HERO DOWNLOAD ── */
        .hero {
            background: linear-gradient(135deg, rgba(0,242,254,0.06), rgba(99,102,241,0.05));
            border: 1px solid rgba(0,242,254,0.15);
            border-radius: 2rem;
            padding: 3rem;
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 2.5rem;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -80px; right: -40px;
            width: 300px; height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0,242,254,0.05), transparent 65%);
            pointer-events: none;
        }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 0.45rem;
            background: rgba(0,242,254,0.08); border: 1px solid rgba(0,242,254,0.18);
            color: var(--primary-color); font-size: 0.62rem; font-weight: 700;
            letter-spacing: 2.5px; padding: 0.28rem 0.85rem; border-radius: 20px;
            margin-bottom: 1.1rem;
        }
        .hero-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 2.2rem; font-weight: 900; color: #fff;
            margin: 0 0 0.75rem; line-height: 1.1;
        }
        .hero-title span { color: var(--primary-color); }
        .hero-sub { font-size: 0.88rem; color: var(--text-muted); line-height: 1.65; margin: 0 0 1.75rem; max-width: 480px; }
        .chip-row { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .chip {
            display: flex; align-items: center; gap: 0.35rem;
            padding: 0.28rem 0.7rem; border-radius: 20px; font-size: 0.68rem;
            background: rgba(16,185,129,0.07); border: 1px solid rgba(16,185,129,0.15); color: #10b981;
        }

        /* ── DOWNLOAD BUTTON ── */
        .dl-btn-wrap { display: flex; flex-direction: column; align-items: center; gap: 0.6rem; flex-shrink: 0; }
        .btn-dl {
            display: flex; flex-direction: column; align-items: center; gap: 0.5rem;
            background: var(--primary-color); color: #020617; border: none;
            padding: 1.5rem 2.75rem; border-radius: 18px;
            font-weight: 800; cursor: pointer; text-decoration: none;
            transition: all 0.3s; min-width: 210px;
        }
        .btn-dl:hover { transform: translateY(-5px); box-shadow: 0 20px 45px rgba(0,242,254,0.4); }
        .btn-dl .di { font-size: 2.2rem; line-height: 1; }
        .btn-dl .dt { font-size: 1rem; letter-spacing: 0.5px; }
        .btn-dl .ds { font-size: 0.65rem; opacity: 0.65; margin-top: 0.1rem; }
        .dl-sub-note { font-size: 0.68rem; color: var(--text-muted); text-align: center; max-width: 210px; line-height: 1.4; }

        /* ── STEPS ── */
        .steps-grid {
            display: grid; grid-template-columns: repeat(4,1fr);
            gap: 1.1rem; margin-bottom: 2rem;
        }
        .step-card {
            background: var(--card-bg); border: 1px solid var(--border);
            border-radius: 1.1rem; padding: 1.5rem 1.25rem; backdrop-filter: blur(12px);
            position: relative; transition: border-color 0.2s, transform 0.2s;
        }
        .step-card:hover { border-color: rgba(0,242,254,0.25); transform: translateY(-3px); }
        .step-card::after {
            content: '→'; position: absolute; right: -0.65rem; top: 50%;
            transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem; z-index: 1;
        }
        .step-card:last-child::after { display: none; }
        .step-num {
            width: 32px; height: 32px; border-radius: 50%; background: var(--primary-color);
            color: #020617; font-size: 0.8rem; font-weight: 800;
            display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;
        }
        .step-card h4 { font-size: 0.88rem; font-weight: 700; color: #fff; margin: 0 0 0.4rem; }
        .step-card p  { font-size: 0.74rem; color: var(--text-muted); margin: 0; line-height: 1.5; }
        .step-card .step-em { color: #fff; font-weight: 600; }

        /* ── TWO COL ── */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 2rem; }
        .panel { background: var(--card-bg); border: 1px solid var(--border); border-radius: 1.25rem; overflow: hidden; backdrop-filter: blur(12px); }
        .ph { padding: 1.1rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 0.75rem; background: rgba(0,0,0,0.14); }
        .ph h3 { font-family: 'Orbitron', sans-serif; font-size: 0.65rem; letter-spacing: 2px; color: var(--primary-color); margin: 0; flex: 1; }
        .pb { padding: 1.5rem; }

        /* ── PS CMD ── */
        .cmd-box { background: rgba(0,0,0,0.4); border: 1px solid rgba(99,102,241,0.2); border-radius: 10px; padding: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; margin-top: 0.75rem; }
        .cmd-text { font-family: 'JetBrains Mono', monospace; font-size: 0.73rem; color: #818cf8; flex: 1; word-break: break-all; line-height: 1.5; }
        .btn-cp { background: rgba(99,102,241,0.12); border: 1px solid rgba(99,102,241,0.25); color: #818cf8; padding: 0.4rem 0.75rem; border-radius: 7px; font-size: 0.7rem; font-weight: 700; cursor: pointer; transition: all 0.2s; white-space: nowrap; flex-shrink: 0; }
        .btn-cp:hover { background: rgba(99,102,241,0.25); }
        .btn-cp.ok { background: rgba(16,185,129,0.15); color: #10b981; border-color: rgba(16,185,129,0.3); }
        .note { font-size: 0.72rem; color: var(--text-muted); margin-top: 0.65rem; line-height: 1.5; }

        /* ── DL LINKS ── */
        .dl-link { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; background: rgba(0,242,254,0.03); border: 1px solid rgba(0,242,254,0.09); border-radius: 10px; text-decoration: none; transition: all 0.2s; margin-bottom: 0.55rem; }
        .dl-link:hover { background: rgba(0,242,254,0.07); border-color: rgba(0,242,254,0.2); transform: translateX(3px); }
        .dl-n { font-size: 0.82rem; color: #fff; font-weight: 600; }
        .dl-d { font-size: 0.67rem; color: var(--text-muted); }
        .dl-arrow { margin-left: auto; color: var(--primary-color); font-size: 0.85rem; }

        /* ── REQUIREMENTS ── */
        .req-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 0.75rem; }
        .req-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem; background: rgba(0,0,0,0.18); border: 1px solid var(--border); border-radius: 10px; }
        .req-item strong { display: block; font-size: 0.78rem; color: #fff; }
        .req-item span   { font-size: 0.65rem; color: var(--text-muted); }

        /* ── TROUBLESHOOT ── */
        .tbl { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
        .tbl td { padding: 0.9rem 1.25rem; vertical-align: top; border-bottom: 1px solid rgba(255,255,255,0.04); }
        .tbl tr:last-child td { border-bottom: none; }
        .tbl .tq { color: #fff; font-weight: 600; width: 34%; }
        .tbl .ta { color: var(--text-muted); line-height: 1.5; }
        .tbl code { font-family: 'JetBrains Mono', monospace; color: var(--primary-color); font-size: 0.72rem; background: rgba(0,242,254,0.06); padding: 0.1rem 0.35rem; border-radius: 3px; }
    </style>
</head>
<body>
<?php include '../includes/navigation.php'; ?>
<div class="main-wrapper">
    <header>
        <div><h1>DEPLOYMENT CENTER</h1></div>
        <div class="header-info">
            <div class="admin-meta"><span>Admin: <strong style="color:#fff;"><?php echo ucwords($admin_name); ?></strong></span></div>
        </div>
    </header>
    <div class="pg">

        <!-- ── STATUS PILL ── -->
        <div class="srv-pill">
            <div class="srv-pill-item"><div class="srv-dot"></div><div><div class="srv-lbl">Server</div><div class="srv-val"><?php echo $server_url; ?></div></div></div>
            <div class="srv-div"></div>
            <div class="srv-pill-item"><div><div class="srv-lbl">IP Address</div><div class="srv-val"><?php echo $server_ip; ?></div></div></div>
            <div class="srv-div"></div>
            <div class="srv-pill-item"><div><div class="srv-lbl">Stream Port</div><div class="srv-val">5555</div></div></div>
            <div class="srv-div"></div>
            <div class="srv-pill-item">
                <span class="stat-num green"><?php echo $online; ?></span>
                <span style="color:var(--text-muted);font-size:0.72rem;">online</span>
                &nbsp;/&nbsp;
                <span class="stat-num blue"><?php echo $total; ?></span>
                <span style="color:var(--text-muted);font-size:0.72rem;">total</span>
            </div>
        </div>

        <!-- ── HERO ── -->
        <div class="hero">
            <div>
                <div class="hero-eyebrow">⚡ RECOMMENDED — FASTEST METHOD</div>
                <h1 class="hero-title">One-Click<br><span>Agent Install</span></h1>
                <p class="hero-sub">
                    Download one file. Run it as Administrator on any Windows PC.
                    Everything — Python, packages, firewall, auto-start — is handled automatically.
                    No technical knowledge needed.
                </p>
                <div class="chip-row">
                    <span class="chip">✔ Auto-installs Python</span>
                    <span class="chip">✔ All packages included</span>
                    <span class="chip">✔ Opens firewall port 5555</span>
                    <span class="chip">✔ Auto-starts on every boot</span>
                    <span class="chip">✔ Server IP pre-configured</span>
                </div>
            </div>
            <div class="dl-btn-wrap">
                <a href="download_installer.php" class="btn-dl" id="dl-btn">
                    <span class="di">⬇</span>
                    <span class="dt">DOWNLOAD<br>INSTALLER</span>
                    <span class="ds">Install_ESCFS_Agent.bat</span>
                </a>
                <p class="dl-sub-note">Right-click the downloaded file → <strong style="color:#fff;">Run as administrator</strong></p>
            </div>
        </div>

        <!-- ── STEPS ── -->
        <div style="font-family:'Orbitron',sans-serif;font-size:0.62rem;letter-spacing:3px;color:var(--text-muted);margin-bottom:1rem;">INSTALLATION STEPS</div>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-num">1</div>
                <h4>Download</h4>
                <p>Click the <span class="step-em">Download Installer</span> button. A file called <span class="step-em">Install_ESCFS_Agent.bat</span> will save to your Downloads folder.</p>
            </div>
            <div class="step-card">
                <div class="step-num">2</div>
                <h4>Copy to Target PC</h4>
                <p>Transfer the .bat file to the PC you want to monitor via <span class="step-em">USB drive</span>, shared folder, or email attachment.</p>
            </div>
            <div class="step-card">
                <div class="step-num">3</div>
                <h4>Right-click → Run as Admin</h4>
                <p><span class="step-em">Right-click</span> the file and select <span class="step-em">"Run as administrator"</span>. Click <span class="step-em">Yes</span> on the security prompt. A window opens.</p>
            </div>
            <div class="step-card">
                <div class="step-num">4</div>
                <h4>Wait → Done</h4>
                <p>The installer runs everything automatically. When finished, this PC appears <span class="step-em" style="color:#10b981;">ONLINE</span> on your dashboard within seconds.</p>
            </div>
        </div>

        <!-- ── TWO COL ── -->
        <div class="two-col">
            <div class="panel">
                <div class="ph"><span>💻</span><h3>POWERSHELL / REMOTE DESKTOP</h3></div>
                <div class="pb">
                    <p class="note">For IT admins deploying via Remote Desktop or command line. Open PowerShell as Administrator on the target PC:</p>
                    <div class="cmd-box">
                        <span class="cmd-text" id="ps-cmd">Set-ExecutionPolicy Bypass -Scope Process -Force; $env:ESCFS_SERVER="<?php echo $server_ip; ?>"; iex (irm 'http://<?php echo $server_ip; ?>/ESCFS/help/setup_agent.ps1')</span>
                        <button class="btn-cp" onclick="copyEl('ps-cmd',this)">📋 COPY</button>
                    </div>
                    <p class="note">⚠ Requires PowerShell opened as Administrator. Execution policy is bypassed within the session only.</p>
                </div>
            </div>
            <div class="panel">
                <div class="ph"><span>📁</span><h3>INDIVIDUAL DOWNLOADS</h3></div>
                <div class="pb">
                    <a href="../client/agent.py" download class="dl-link">
                        <span>🐍</span><div><div class="dl-n">agent.py</div><div class="dl-d">Python agent v3.1 — main script</div></div>
                        <span class="dl-arrow">↓</span>
                    </a>
                    <a href="../client/requirements.txt" download class="dl-link">
                        <span>📦</span><div><div class="dl-n">requirements.txt</div><div class="dl-d">pip dependencies list</div></div>
                        <span class="dl-arrow">↓</span>
                    </a>
                    <a href="setup_agent.ps1" download class="dl-link">
                        <span>⚡</span><div><div class="dl-n">setup_agent.ps1</div><div class="dl-d">PowerShell installer script</div></div>
                        <span class="dl-arrow">↓</span>
                    </a>
                    <p class="note" style="margin-top:0.75rem;">USB/offline: Copy <code>agent.py</code> to <code>C:\ESCFS-Agent\</code>, then run <code>pip install -r requirements.txt</code> and <code>python agent.py</code>.</p>
                </div>
            </div>
        </div>

        <!-- ── REQUIREMENTS ── -->
        <div style="font-family:'Orbitron',sans-serif;font-size:0.62rem;letter-spacing:3px;color:var(--text-muted);margin-bottom:1rem;">SYSTEM REQUIREMENTS</div>
        <div class="panel" style="margin-bottom:2rem;">
            <div class="pb">
                <div class="req-grid">
                    <div class="req-item"><span style="font-size:1.1rem">🪟</span><div><strong>Windows 10 / 11</strong><span>64-bit. Installer handles everything.</span></div></div>
                    <div class="req-item"><span style="font-size:1.1rem">🔑</span><div><strong>Administrator Rights</strong><span>Only needed during installation.</span></div></div>
                    <div class="req-item"><span style="font-size:1.1rem">🐍</span><div><strong>Python 3.8+</strong><span>Auto-downloaded if not found.</span></div></div>
                    <div class="req-item"><span style="font-size:1.1rem">🌐</span><div><strong>LAN Access to Server</strong><span>Must reach <?php echo $server_ip; ?>:80</span></div></div>
                    <div class="req-item"><span style="font-size:1.1rem">🔓</span><div><strong>Port 5555 (Inbound/TCP)</strong><span>For live stream. Auto-configured.</span></div></div>
                    <div class="req-item"><span style="font-size:1.1rem">💾</span><div><strong>300 MB Free Disk</strong><span>Python + all packages.</span></div></div>
                </div>
            </div>
        </div>

        <!-- ── TROUBLESHOOT ── -->
        <div style="font-family:'Orbitron',sans-serif;font-size:0.62rem;letter-spacing:3px;color:var(--text-muted);margin-bottom:1rem;">TROUBLESHOOTING</div>
        <div class="panel">
            <table class="tbl">
                <tr>
                    <td class="tq">🔴 PC not showing ONLINE after install</td>
                    <td class="ta">Check that XAMPP Apache is running on the server. Open <code>http://<?php echo $server_ip; ?></code> from a browser on the endpoint. Also look inside the black installer window for any red error messages.</td>
                </tr>
                <tr>
                    <td class="tq">📷 Live stream black or not loading</td>
                    <td class="ta">Port <code>5555</code> must be open for inbound TCP. The installer opens it automatically. If still blocked: Windows Firewall → Inbound Rules → New Rule → Port → TCP 5555 → Allow connection.</td>
                </tr>
                <tr>
                    <td class="tq">🐍 "Cannot download Python" error</td>
                    <td class="ta">The endpoint has no internet access. Install Python 3.11 manually from <code>python.org</code> — check <strong style="color:#fff;">"Add to PATH"</strong> — then re-run the .bat installer.</td>
                </tr>
                <tr>
                    <td class="tq">🔄 How to update the agent</td>
                    <td class="ta">Re-run <code>Install_ESCFS_Agent.bat</code> on the endpoint. It downloads the latest <code>agent.py</code> from this server and restarts automatically.</td>
                </tr>
                <tr>
                    <td class="tq">🗑 How to uninstall</td>
                    <td class="ta">Admin Command Prompt: <code>schtasks /delete /tn "ESCFS-DICT-Agent" /f</code>, then delete <code>C:\ESCFS-Agent</code>.</td>
                </tr>
                <tr>
                    <td class="tq">📶 Works on WiFi?</td>
                    <td class="ta">Yes. The agent auto-detects its current IP on every heartbeat. If the endpoint switches networks, it reconnects within ~5 seconds automatically.</td>
                </tr>
            </table>
        </div>

    </div>
</div>
<script>
function copyEl(id, btn) {
    navigator.clipboard.writeText(document.getElementById(id).textContent.trim()).then(() => {
        const o = btn.textContent;
        btn.textContent = '✓ COPIED';
        btn.classList.add('ok');
        setTimeout(() => { btn.textContent = o; btn.classList.remove('ok'); }, 2000);
    });
}
</script>
</body>
</html>
