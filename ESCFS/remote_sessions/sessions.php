<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}
$admin_name   = $_SESSION['username'];
$current_time = date("Y-m-d H:i:s");

// Fetch Online Workstations with full info
$online_fleet = $conn->query("SELECT hostname, status, ip_address, COALESCE(stream_port, 5555) AS stream_port, os_info, cpu_info, ram_info FROM workstations WHERE status = 'online' ORDER BY hostname ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remote Sessions — ESCFS DICT</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --stream-bg: #000;
            --terminal-green: #10b981;
            --danger: #ef4444;
            --warn: #f59e0b;
        }

        body { overflow: hidden; }

        /* ===================== LAYOUT ===================== */
        .sessions-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 0;
            height: calc(100vh - 73px);
            overflow: hidden;
        }

        /* ===================== SIDEBAR ===================== */
        .fleet-sidebar {
            background: rgba(15, 23, 42, 0.98);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sidebar-hdr {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border);
            background: rgba(0,242,254,0.03);
        }

        .sidebar-hdr h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.75rem;
            letter-spacing: 3px;
            color: var(--primary-color);
            margin: 0 0 0.5rem;
        }

        .online-count {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        .online-count span {
            color: var(--terminal-green);
            font-weight: 700;
        }

        .fleet-list {
            flex: 1;
            overflow-y: auto;
            padding: 0.75rem;
        }

        .fleet-node {
            padding: 0.9rem 1rem;
            margin-bottom: 0.5rem;
            background: rgba(0, 0, 0, 0.25);
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .fleet-node:hover { border-color: var(--primary-color); background: rgba(0,242,254,0.04); }

        .fleet-node.active {
            border-color: var(--primary-color);
            background: rgba(0,242,254,0.08);
            box-shadow: 0 0 20px rgba(0,242,254,0.08);
        }

        .node-icon {
            width: 36px; height: 36px;
            background: rgba(0,242,254,0.08);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .node-text h4 { font-size: 0.85rem; margin: 0; color: #fff; font-weight: 600; }
        .node-text p  { font-size: 0.65rem; color: var(--text-muted); margin: 0.2rem 0 0; font-family: monospace; }

        .node-status {
            margin-left: auto;
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--terminal-green);
            box-shadow: 0 0 6px var(--terminal-green);
            animation: pulseG 2s infinite;
            flex-shrink: 0;
        }

        /* ===================== VIEWPORT ===================== */
        .session-viewport {
            display: flex;
            flex-direction: column;
            background: #060d1a;
            overflow: hidden;
        }

        /* Top control bar */
        .ctrl-topbar {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.25rem;
            border-bottom: 1px solid var(--border);
            background: rgba(15, 23, 42, 0.95);
            flex-shrink: 0;
        }

        .target-badge {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.7rem;
            color: var(--primary-color);
            background: rgba(0,242,254,0.06);
            border: 1px solid rgba(0,242,254,0.2);
            border-radius: 20px;
            padding: 0.3rem 0.9rem;
            letter-spacing: 1px;
        }

        .ctrl-btn {
            padding: 0.45rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.04);
            color: #fff;
            font-size: 0.72rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            letter-spacing: 0.5px;
        }

        .ctrl-btn:hover { background: var(--primary-color); color: #020617; border-color: var(--primary-color); }
        .ctrl-btn.danger:hover { background: var(--danger); border-color: var(--danger); color: #fff; }
        .ctrl-btn.warn:hover { background: var(--warn); border-color: var(--warn); color: #020617; }

        .ctrl-btn.takeover-active {
            background: var(--danger) !important;
            border-color: var(--danger) !important;
            color: #fff !important;
            animation: pulseR 1s infinite;
        }

        .ctrl-spacer { flex: 1; }

        /* ===================== LIVE STREAM ===================== */
        .live-wrap {
            flex: 1;
            position: relative;
            overflow: hidden;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #live-img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
            cursor: crosshair;
            user-select: none;
        }

        #stream-placeholder {
            text-align: center;
            color: var(--text-muted);
        }

        #stream-placeholder .ph-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        #stream-placeholder p {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.75rem;
            letter-spacing: 2px;
            opacity: 0.4;
        }

        .stream-fps-badge {
            position: absolute;
            top: 0.65rem;
            right: 0.75rem;
            background: rgba(0,0,0,0.6);
            border: 1px solid rgba(0,242,254,0.2);
            border-radius: 6px;
            padding: 0.2rem 0.6rem;
            font-size: 0.65rem;
            color: var(--primary-color);
            font-family: monospace;
            display: none;
        }

        .takeover-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 5;
            cursor: crosshair;
            display: none;
        }

        /* ===================== LOG TERMINAL ===================== */
        .terminal-box {
            height: 130px;
            background: #000;
            border-top: 1px solid var(--border);
            padding: 0.7rem 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.75rem;
            color: var(--terminal-green);
            overflow-y: auto;
            flex-shrink: 0;
        }

        /* ===================== PROCESS MODAL ===================== */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(2, 6, 23, 0.88);
            backdrop-filter: blur(12px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .proc-modal {
            background: rgba(15, 23, 42, 0.98);
            border: 1px solid var(--border);
            border-top: 3px solid var(--primary-color);
            border-radius: 1.25rem;
            width: 760px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .proc-modal-hdr {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .proc-modal-hdr h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem;
            color: var(--primary-color);
            margin: 0;
            flex: 1;
            letter-spacing: 2px;
        }

        .proc-search {
            background: rgba(0,0,0,0.4);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: #fff;
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            outline: none;
            width: 220px;
        }

        .proc-search::placeholder { color: var(--text-muted); }

        .proc-list-wrap {
            flex: 1;
            overflow-y: auto;
        }

        .proc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
        }

        .proc-table thead {
            position: sticky;
            top: 0;
            background: rgba(15, 23, 42, 0.98);
        }

        .proc-table th {
            padding: 0.75rem 1rem;
            text-align: left;
            color: var(--text-muted);
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            border-bottom: 1px solid var(--border);
            cursor: pointer;
        }

        .proc-table th:hover { color: var(--primary-color); }

        .proc-table td {
            padding: 0.55rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }

        .proc-table tr:hover { background: rgba(0,242,254,0.03); }

        .proc-name { font-weight: 600; color: #fff; }
        .proc-pid  { font-family: monospace; color: var(--text-muted); }

        .cpu-bar-wrap { display: flex; align-items: center; gap: 0.5rem; }
        .cpu-bar { height: 4px; border-radius: 4px; background: rgba(255,255,255,0.05); flex: 1; max-width: 80px; }
        .cpu-fill { height: 100%; border-radius: 4px; background: var(--primary-color); transition: width 0.3s; }
        .cpu-fill.hot { background: var(--danger); }
        .cpu-fill.warm { background: var(--warn); }

        .btn-kill {
            background: rgba(239,68,68,0.1);
            color: var(--danger);
            border: 1px solid rgba(239,68,68,0.2);
            padding: 0.3rem 0.7rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.7rem;
            font-weight: 700;
            transition: all 0.2s;
        }
        .btn-kill:hover { background: var(--danger); color: #fff; }

        .proc-status-badge {
            padding: 0.15rem 0.5rem;
            border-radius: 4px;
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .proc-running { background: rgba(16,185,129,0.15); color: var(--terminal-green); }
        .proc-sleeping { background: rgba(148,163,184,0.1); color: var(--text-muted); }

        .proc-modal-foot {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .proc-footer-info { font-size: 0.72rem; color: var(--text-muted); flex: 1; }

        @keyframes pulseG {
            0%, 100% { opacity: 0.4; }
            50% { opacity: 1; }
        }

        @keyframes pulseR {
            0%, 100% { box-shadow: 0 0 5px var(--danger); }
            50% { box-shadow: 0 0 15px var(--danger); }
        }
    </style>
</head>
<body>
<?php include '../includes/navigation.php'; ?>
<div class="main-wrapper" style="overflow:hidden;">
    <header>
        <div style="display:flex; align-items:center; gap:1.5rem;">
            <h1>REMOTE SESSION MANAGER</h1>
            <span id="session-status" style="font-size:0.7rem; color:var(--text-muted);">No endpoint selected</span>
        </div>
        <div class="header-info">
            <div class="admin-meta">
                <span>Operator: <strong style="color:#fff;"><?php echo ucwords($admin_name); ?></strong></span>
                <span><?php echo $current_time; ?></span>
            </div>
        </div>
    </header>

    <div class="sessions-layout">
        <!-- ======= FLEET SIDEBAR ======= -->
        <div class="fleet-sidebar">
            <div class="sidebar-hdr">
                <h2>ONLINE ENDPOINTS</h2>
                <p class="online-count">
                    <span><?php echo $online_fleet->num_rows; ?></span> device(s) connected
                </p>
            </div>
            <div class="fleet-list" id="fleet-list">
                <?php if ($online_fleet->num_rows > 0): ?>
                    <?php while($node = $online_fleet->fetch_assoc()): ?>
                        <div class="fleet-node" id="node-<?php echo $node['hostname']; ?>"
                             onclick="selectNode(<?php echo json_encode($node); ?>)">
                            <div class="node-icon">🖥️</div>
                            <div class="node-text">
                                <h4><?php echo htmlspecialchars($node['hostname']); ?></h4>
                                <p><?php echo htmlspecialchars($node['ip_address']); ?> · Port <?php echo $node['stream_port']; ?></p>
                            </div>
                            <div class="node-status"></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
                        <div style="font-size:2rem; margin-bottom:1rem; opacity:0.3;">🔌</div>
                        <p style="font-size:0.8rem;">No online endpoints.<br>Deploy the agent to get started.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ======= MAIN VIEWPORT ======= -->
        <div class="session-viewport">
            <!-- Control Bar -->
            <div class="ctrl-topbar">
                <span id="target-badge" class="target-badge">NO TARGET</span>

                <button class="ctrl-btn" onclick="sendCmd('SCREENSHOT')" title="Request a static screenshot">
                    📷 SCREENSHOT
                </button>
                <button class="ctrl-btn" onclick="toggleStream()" id="stream-btn" title="Toggle real-time stream">
                    ▶ LIVE STREAM
                </button>
                <button class="ctrl-btn" onclick="openProcessManager()" title="View and kill processes">
                    ⚙ PROCESSES
                </button>
                <button class="ctrl-btn warn" onclick="toggleTakeover()" id="takeover-btn" title="Toggle mouse/keyboard control">
                    🎮 TAKE CONTROL
                </button>
                <button class="ctrl-btn danger" onclick="releaseTakeover()" id="release-btn" style="display:none;" title="Release control back to user">
                    ✋ RELEASE
                </button>

                <div class="ctrl-spacer"></div>

                <button class="ctrl-btn" onclick="sendAdminMsg()" title="Send a message popup to the endpoint">
                    💬 MESSAGE
                </button>
                <button class="ctrl-btn danger" onclick="sendCmd('KILL_PROCESS', prompt('Process name (e.g. chrome.exe):')); " title="Kill a named process">
                    ☠ KILL APP
                </button>
            </div>

            <!-- Live Screen -->
            <div class="live-wrap" id="live-wrap">
                <div id="stream-placeholder">
                    <div class="ph-icon">🖥️</div>
                    <p>SELECT AN ENDPOINT TO BEGIN</p>
                </div>
                <img id="live-img" style="display:none;" alt="Live Feed" draggable="false">
                <div class="stream-fps-badge" id="fps-badge">30 FPS</div>
                <!-- Invisible overlay to capture mouse/keyboard for takeover -->
                <div class="takeover-overlay" id="takeover-overlay"
                     onclick="sendControl('click', event)"
                     onmousemove="sendControl('move', event)"
                     oncontextmenu="sendControl('rclick', event); return false;"
                     onwheel="sendControl('scroll', event)">
                </div>
            </div>

            <!-- Terminal Log -->
            <div class="terminal-box" id="terminal">
                <div id="log-lines">
                    [SYSTEM] DICT ESCFS Remote Manager v3.0 ready.<br>
                    [SYSTEM] Select an endpoint from the sidebar to begin.<br>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============ PROCESS MANAGER MODAL ============ -->
<div id="proc-modal" class="modal-overlay">
    <div class="proc-modal">
        <div class="proc-modal-hdr">
            <h3>⚙ PROCESS MANAGER</h3>
            <input class="proc-search" id="proc-search" type="text" placeholder="Filter processes..." oninput="filterProcs(this.value)">
            <button class="ctrl-btn" onclick="loadProcesses()" style="font-size:0.7rem;">🔄 REFRESH</button>
            <button class="ctrl-btn danger" onclick="document.getElementById('proc-modal').style.display='none'">✕ CLOSE</button>
        </div>
        <div class="proc-list-wrap">
            <table class="proc-table">
                <thead>
                    <tr>
                        <th onclick="sortProcs('name')">NAME</th>
                        <th onclick="sortProcs('pid')">PID</th>
                        <th onclick="sortProcs('cpu')">CPU %</th>
                        <th onclick="sortProcs('mem_mb')">MEM (MB)</th>
                        <th>STATUS</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody id="proc-tbody">
                    <tr><td colspan="6" style="text-align:center; padding:2rem; color:var(--text-muted);">Loading...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="proc-modal-foot">
            <span id="proc-footer-info" class="proc-footer-info">—</span>
            <button class="ctrl-btn danger" onclick="killSelected()" id="kill-selected-btn">☠ KILL SELECTED</button>
            <button class="ctrl-btn" onclick="document.getElementById('proc-modal').style.display='none'">CLOSE</button>
        </div>
    </div>
</div>

<script>
// ================================================================
// GLOBAL STATE
// ================================================================
let selectedNode     = null;   // {hostname, ip_address, stream_port, ...}
let streamActive     = false;
let takeoverActive   = false;
let streamInterval   = null;
let procData         = [];
let selectedPIDs     = new Set();
let procSortKey      = 'cpu';
let procSortAsc      = false;
let fpsCounter       = 0;
let fpsTimer         = null;
let keyListenerBound = false;

// ================================================================
// NODE SELECTION
// ================================================================
function selectNode(node) {
    // Deactivate previous
    if (selectedNode) {
        const prev = document.getElementById('node-' + selectedNode.hostname);
        if (prev) prev.classList.remove('active');
    }
    if (takeoverActive) releaseTakeover();
    if (streamActive) stopStream();

    selectedNode = node;
    document.querySelectorAll('.fleet-node').forEach(n => n.classList.remove('active'));
    document.getElementById('node-' + node.hostname).classList.add('active');

    document.getElementById('target-badge').textContent = node.hostname + ' @ ' + node.ip_address;
    document.getElementById('session-status').textContent = 'Connected to ' + node.hostname;
    document.getElementById('session-status').style.color = '#10b981';

    addLog('SYSTEM', 'Session established with ' + node.hostname + ' (' + node.ip_address + ':' + node.stream_port + ')');
    addLog('SYSTEM', 'Stream port: ' + node.stream_port + ' · Click LIVE STREAM to begin viewing.');
}

// ================================================================
// LIVE STREAM (MJPEG)
// ================================================================
function toggleStream() {
    if (streamActive) { stopStream(); return; }
    startStream();
}

function getStreamURL() {
    if (!selectedNode) return null;
    // Use server-side proxy to avoid mixed-content issues if admin is on HTTPS
    // For local HTTP-only deployments, direct agent access is fine
    return 'http://' + selectedNode.ip_address + ':' + selectedNode.stream_port + '/stream';
}

function startStream() {
    if (!selectedNode) { alert('Select an endpoint first.'); return; }
    const url = getStreamURL();
    const img = document.getElementById('live-img');
    const ph  = document.getElementById('stream-placeholder');
    const btn = document.getElementById('stream-btn');

    addLog('STREAM', 'Starting real-time stream from ' + selectedNode.hostname + '...');

    img.src = url;
    img.style.display = 'block';
    ph.style.display  = 'none';
    streamActive      = true;
    btn.textContent   = '⏹ STOP STREAM';
    btn.style.background = 'rgba(0,242,254,0.15)';
    btn.style.borderColor = 'var(--primary-color)';

    document.getElementById('fps-badge').style.display = 'block';
    document.getElementById('fps-badge').textContent   = '📡 LIVE';

    addLog('STREAM', 'Live feed active. Frame source: ' + url);
}

function stopStream() {
    const img = document.getElementById('live-img');
    const btn = document.getElementById('stream-btn');
    img.src           = '';
    img.style.display = 'none';
    document.getElementById('stream-placeholder').style.display = 'flex';
    document.getElementById('stream-placeholder').style.flexDirection = 'column';
    document.getElementById('stream-placeholder').style.alignItems = 'center';
    document.getElementById('fps-badge').style.display = 'none';
    streamActive      = false;
    btn.textContent   = '▶ LIVE STREAM';
    btn.style.background = '';
    btn.style.borderColor = '';
    addLog('STREAM', 'Stream stopped.');
}

// ================================================================
// TAKEOVER MODE (Mouse + Keyboard)
// ================================================================
function toggleTakeover() {
    if (!selectedNode) { alert('Select an endpoint first.'); return; }
    if (takeoverActive) { releaseTakeover(); return; }

    if (!streamActive) startStream();

    proxyAgent('/takeover', { activate: true }).then(res => {
        if (res && res.status === 'success') {
            takeoverActive = true;
            document.getElementById('takeover-overlay').style.display = 'block';
            document.getElementById('takeover-btn').classList.add('takeover-active');
            document.getElementById('takeover-btn').textContent = '🔴 CONTROLLING';
            document.getElementById('release-btn').style.display = 'flex';
            bindKeyboardEvents();
            addLog('CONTROL', '⚡ TAKEOVER MODE ACTIVE — You now control ' + selectedNode.hostname);
        } else {
            addLog('ERROR', 'Takeover failed: ' + (res?.message || 'Unknown error'));
        }
    });
}

function releaseTakeover() {
    if (!selectedNode) return;
    proxyAgent('/takeover', { activate: false }).then(() => {
        takeoverActive = false;
        document.getElementById('takeover-overlay').style.display = 'none';
        document.getElementById('takeover-btn').classList.remove('takeover-active');
        document.getElementById('takeover-btn').textContent = '🎮 TAKE CONTROL';
        document.getElementById('release-btn').style.display = 'none';
        unbindKeyboardEvents();
        addLog('CONTROL', 'Control released. User has their device back.');
    });
}

// ================================================================
// MOUSE / KEYBOARD FORWARDING
// ================================================================
function sendControl(type, event) {
    if (!takeoverActive || !selectedNode) return;

    const img  = document.getElementById('live-img');
    const rect = img.getBoundingClientRect();
    // Map browser pixel coordinates to remote screen coordinates
    const scaleX = (selectedNode.screen_width  || 1920) / rect.width;
    const scaleY = (selectedNode.screen_height || 1080) / rect.height;
    const rx = Math.round((event.clientX - rect.left) * scaleX);
    const ry = Math.round((event.clientY - rect.top)  * scaleY);

    if (type === 'move') {
        proxyAgent('/control', { action: 'move', x: rx, y: ry });
    } else if (type === 'click') {
        proxyAgent('/control', { action: 'click', x: rx, y: ry, button: 'left' });
    } else if (type === 'rclick') {
        proxyAgent('/control', { action: 'click', x: rx, y: ry, button: 'right' });
    } else if (type === 'scroll') {
        proxyAgent('/control', { action: 'scroll', dx: 0, dy: event.deltaY > 0 ? -3 : 3 });
    }
}

function bindKeyboardEvents() {
    if (keyListenerBound) return;
    document.addEventListener('keydown', handleRemoteKey);
    keyListenerBound = true;
}

function unbindKeyboardEvents() {
    document.removeEventListener('keydown', handleRemoteKey);
    keyListenerBound = false;
}

function handleRemoteKey(e) {
    if (!takeoverActive) return;
    e.preventDefault();
    const specialKeys = ['Enter','Backspace','Tab','Escape','Delete','ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Home','End','PageUp','PageDown','F1','F2','F3','F4','F5'];
    if (specialKeys.includes(e.key)) {
        proxyAgent('/control', { action: 'keydown', key: e.key });
    } else if (e.key.length === 1) {
        proxyAgent('/control', { action: 'type', text: e.key });
    }
}

// ================================================================
// PROCESS MANAGER
// ================================================================
async function openProcessManager() {
    if (!selectedNode) { alert('Select an endpoint first.'); return; }
    document.getElementById('proc-modal').style.display = 'flex';
    await loadProcesses();
}

async function loadProcesses() {
    document.getElementById('proc-footer-info').textContent = 'Loading...';
    try {
        const resp = await fetch('../api/get_processes.php?hostname=' + encodeURIComponent(selectedNode.hostname));
        const data = await resp.json();
        if (data.status === 'success') {
            procData = data.processes;
            renderProcs(procData);
            document.getElementById('proc-footer-info').textContent =
                procData.length + ' processes · ' + new Date().toLocaleTimeString();
        } else {
            document.getElementById('proc-tbody').innerHTML =
                `<tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--danger)">
                Error: ${data.message}</td></tr>`;
        }
    } catch (e) {
        document.getElementById('proc-tbody').innerHTML =
            `<tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--danger)">
            Could not reach agent. Is it online?</td></tr>`;
    }
}

function renderProcs(procs) {
    selectedPIDs.clear();
    const sorted = [...procs].sort((a, b) => {
        const av = a[procSortKey], bv = b[procSortKey];
        const result = typeof av === 'string' ? av.localeCompare(bv) : av - bv;
        return procSortAsc ? result : -result;
    });

    document.getElementById('proc-tbody').innerHTML = sorted.map(p => {
        const cpuPct  = Math.min(p.cpu, 100);
        const cpuCls  = cpuPct > 80 ? 'hot' : cpuPct > 40 ? 'warm' : '';
        const stsClass = p.status === 'running' ? 'proc-running' : 'proc-sleeping';
        return `
        <tr>
            <td><span class="proc-name">${escapeHtml(p.name)}</span></td>
            <td><span class="proc-pid">${p.pid}</span></td>
            <td>
                <div class="cpu-bar-wrap">
                    <div class="cpu-bar"><div class="cpu-fill ${cpuCls}" style="width:${cpuPct}%"></div></div>
                    ${p.cpu.toFixed(1)}%
                </div>
            </td>
            <td>${p.mem_mb} MB</td>
            <td><span class="proc-status-badge ${stsClass}">${p.status}</span></td>
            <td><button class="btn-kill" onclick="killPID(${p.pid}, '${escapeHtml(p.name)}')">KILL</button></td>
        </tr>`;
    }).join('');
}

function filterProcs(q) {
    const filtered = procData.filter(p => p.name.toLowerCase().includes(q.toLowerCase()));
    renderProcs(filtered);
}

function sortProcs(key) {
    if (procSortKey === key) { procSortAsc = !procSortAsc; }
    else { procSortKey = key; procSortAsc = false; }
    renderProcs(procData);
}

async function killPID(pid, name) {
    if (!confirm(`Kill process "${name}" (PID ${pid})?`)) return;
    addLog('CONTROL', 'Killing PID ' + pid + ' (' + name + ')...');
    const res = await proxyAgent('/kill', { pid: pid });
    if (res?.status === 'success') {
        addLog('CONTROL', '✓ ' + res.message);
        await loadProcesses();
    } else {
        addLog('ERROR', 'Kill failed: ' + (res?.message || 'Unknown'));
    }
}

async function killSelected() {
    if (selectedPIDs.size === 0) { alert('No processes selected.'); return; }
    for (const pid of selectedPIDs) {
        await proxyAgent('/kill', { pid: parseInt(pid) });
    }
    addLog('CONTROL', '✓ Killed ' + selectedPIDs.size + ' process(es).');
    await loadProcesses();
}

// ================================================================
// PROXY REQUESTS TO AGENT (via server-side proxy)
// ================================================================
async function proxyAgent(endpoint, payload = {}) {
    if (!selectedNode) return null;
    try {
        const resp = await fetch('../api/agent_proxy.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                hostname: selectedNode.hostname,
                endpoint: endpoint,
                payload:  payload,
            })
        });
        return await resp.json();
    } catch (e) {
        addLog('ERROR', 'Proxy error (' + endpoint + '): ' + e.message);
        return null;
    }
}

// ================================================================
// PHP-RELAY COMMANDS (via existing issue_command.php)
// ================================================================
async function sendCmd(type, value = '') {
    if (!selectedNode) { alert('Select an endpoint first.'); return; }
    if (!value && type === 'KILL_PROCESS') return;
    addLog('CMD', 'Issuing command: ' + type + (value ? ' → ' + value : ''));
    try {
        const resp = await fetch('../api/issue_command.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ hostname: selectedNode.hostname, command_type: type, command_value: value || '' })
        });
        const res = await resp.json();
        if (res.status === 'success') addLog('ACK', type + ' command queued for ' + selectedNode.hostname);
        else addLog('ERROR', res.message);
    } catch (e) {
        addLog('ERROR', 'Command failed: ' + e.message);
    }
}

async function sendAdminMsg() {
    if (!selectedNode) { alert('Select an endpoint first.'); return; }
    const msg = prompt('Enter message to display on ' + selectedNode.hostname + ':');
    if (msg) sendCmd('MESSG', msg);
}

// ================================================================
// TERMINAL LOG
// ================================================================
function addLog(source, msg) {
    const lines = document.getElementById('log-lines');
    const t = new Date().toLocaleTimeString();
    const colors = {
        SYSTEM: '#94a3b8', STREAM: '#00f2fe', CONTROL: '#10b981',
        CMD: '#f59e0b', ACK: '#10b981', ERROR: '#ef4444'
    };
    const color = colors[source] || '#94a3b8';
    lines.innerHTML += `<span style="color:${color}">[${t}] [${source}] ${escapeHtml(msg)}</span><br>`;
    const terminal = document.getElementById('terminal');
    terminal.scrollTop = terminal.scrollHeight;
}

function escapeHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
</script>
</body>
</html>
