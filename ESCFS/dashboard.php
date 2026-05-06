<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
$admin_name = $_SESSION['username'];

// ── KPI Stats ─────────────────────────────────────────────────────────────
$total_endpoints = (int)$conn->query("SELECT COUNT(*) c FROM workstations")->fetch_assoc()['c'];
$online_count    = (int)$conn->query("SELECT COUNT(*) c FROM workstations WHERE status='online'")->fetch_assoc()['c'];
$offline_count   = $total_endpoints - $online_count;
$active_alerts   = (int)$conn->query("SELECT COUNT(*) c FROM activity_logs WHERE is_threat=1 AND timestamp > DATE_SUB(NOW(), INTERVAL 5 MINUTE)")->fetch_assoc()['c'];
$blocked_today   = (int)$conn->query("SELECT COUNT(*) c FROM activity_logs WHERE is_threat=1 AND DATE(timestamp)=CURDATE()")->fetch_assoc()['c'];
$total_logs      = (int)$conn->query("SELECT COUNT(*) c FROM activity_logs")->fetch_assoc()['c'];
$total_policies  = (int)$conn->query("SELECT COUNT(*) c FROM blocked_items")->fetch_assoc()['c'];

// ── Live Activity (latest per workstation) ─────────────────────────────────
$activities = $conn->query("
    SELECT w.hostname, w.ip_address, w.status, w.last_seen, w.os_info,
           al.window_title, al.url, al.category, al.is_threat, al.timestamp
    FROM (
        SELECT workstation_id, MAX(id) as max_id
        FROM activity_logs
        GROUP BY workstation_id
    ) latest
    JOIN activity_logs al ON al.id = latest.max_id
    JOIN workstations w ON al.workstation_id = w.id
    ORDER BY al.is_threat DESC, al.timestamp DESC
    LIMIT 50
");

// ── Endpoint Fleet ────────────────────────────────────────────────────────
$fleet = $conn->query("
    SELECT hostname, ip_address, status, os_info, last_seen, stream_port,
           TIMESTAMPDIFF(SECOND, last_seen, NOW()) as secs_ago
    FROM workstations
    ORDER BY status='online' DESC, hostname ASC
");

// ── Threat breakdown for sparkline ────────────────────────────────────────
$threat_hours = $conn->query("
    SELECT HOUR(timestamp) as hr, COUNT(*) as cnt
    FROM activity_logs
    WHERE is_threat=1 AND DATE(timestamp)=CURDATE()
    GROUP BY HOUR(timestamp)
    ORDER BY hr ASC
");
$threat_by_hour = array_fill(0, 24, 0);
while ($th = $threat_hours->fetch_assoc()) {
    $threat_by_hour[(int)$th['hr']] = (int)$th['cnt'];
}
$threat_json = json_encode(array_values($threat_by_hour));

// ── Recent threats for toast ──────────────────────────────────────────────
$recent_threat_ids = [];
$result = $conn->query("
    SELECT al.id, w.hostname, al.window_title, al.category, al.timestamp
    FROM activity_logs al
    JOIN workstations w ON w.id = al.workstation_id
    WHERE al.is_threat=1
    ORDER BY al.timestamp DESC LIMIT 10
");
$recent_threats_json = json_encode($result->fetch_all(MYSQLI_ASSOC));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — ESCFS DICT</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { overflow-y: auto; }

        .dash-page { padding: 1.5rem 2rem 2.5rem; display: flex; flex-direction: column; gap: 1.5rem; }

        /* ── KPI ROW ── */
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1rem;
        }

        .kpi {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1.25rem 1.4rem;
            backdrop-filter: blur(12px);
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            transition: border-color 0.3s, transform 0.3s;
            position: relative;
            overflow: hidden;
        }

        .kpi:hover { transform: translateY(-3px); }

        .kpi::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: var(--kpi-color, var(--primary-color));
        }

        .kpi-label {
            font-size: 0.62rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .kpi-val {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
            color: var(--kpi-color, var(--primary-color));
        }

        .kpi-sub {
            font-size: 0.65rem;
            color: var(--text-muted);
        }

        .kpi-icon {
            position: absolute;
            right: 1.1rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.6rem;
            opacity: 0.12;
        }

        /* ── MAIN GRID ── */
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 1.5rem;
            align-items: start;
        }

        /* ── PANEL BASE ── */
        .panel {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1.25rem;
            backdrop-filter: blur(12px);
            overflow: hidden;
        }

        .panel-hdr {
            padding: 1rem 1.4rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(0,0,0,0.12);
        }

        .panel-hdr h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.65rem;
            letter-spacing: 2.5px;
            color: var(--primary-color);
            margin: 0;
            flex: 1;
        }

        .panel-badge {
            padding: 0.2rem 0.65rem;
            border-radius: 20px;
            font-size: 0.63rem;
            font-weight: 700;
            background: rgba(0,242,254,0.1);
            color: var(--primary-color);
            border: 1px solid rgba(0,242,254,0.2);
        }

        /* ── LIVE MONITOR TABLE ── */
        .monitor-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }

        .monitor-tbl thead th {
            padding: 0.7rem 1rem;
            text-align: left;
            font-size: 0.6rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            border-bottom: 1px solid var(--border);
            background: rgba(15,23,42,0.5);
        }

        .monitor-tbl tbody tr {
            border-bottom: 1px solid rgba(255,255,255,0.03);
            transition: background 0.15s;
        }

        .monitor-tbl tbody tr:hover { background: rgba(255,255,255,0.025); }

        .monitor-tbl tbody tr.threat-row { background: rgba(239,68,68,0.04); }
        .monitor-tbl tbody tr.threat-row:hover { background: rgba(239,68,68,0.08); }

        .monitor-tbl td { padding: 0.75rem 1rem; vertical-align: middle; }

        .ep-cell {
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }

        .ep-dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .ep-dot.online  { background: #10b981; box-shadow: 0 0 5px #10b981; animation: pg 2s infinite; }
        .ep-dot.offline { background: #64748b; }
        .ep-dot.threat  { background: #ef4444; box-shadow: 0 0 5px #ef4444; animation: pr 0.8s infinite; }

        @keyframes pg { 0%,100%{opacity:.4} 50%{opacity:1} }
        @keyframes pr { 0%,100%{opacity:.4} 50%{opacity:1} }

        .ep-name { font-weight: 600; color: #fff; font-size: 0.82rem; }
        .ep-ip   { font-size: 0.65rem; color: var(--text-muted); font-family: 'JetBrains Mono', monospace; }

        .win-title { font-size: 0.78rem; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 240px; }
        .win-url   { font-size: 0.65rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 240px; font-family: 'JetBrains Mono', monospace; }

        .cat-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            font-size: 0.62rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .cat-safe    { background: rgba(16,185,129,0.12); color: #10b981; }
        .cat-threat  { background: rgba(239,68,68,0.12);  color: #ef4444; }
        .cat-neutral { background: rgba(148,163,184,0.1); color: #94a3b8; }

        .ts-cell { font-size: 0.68rem; color: var(--text-muted); font-family: 'JetBrains Mono', monospace; white-space: nowrap; }

        .act-btn {
            padding: 0.28rem 0.6rem;
            border-radius: 5px;
            border: 1px solid rgba(239,68,68,0.25);
            background: rgba(239,68,68,0.08);
            color: #ef4444;
            font-size: 0.62rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s;
            letter-spacing: 0.5px;
            margin-right: 0.3rem;
        }

        .act-btn:hover { background: #ef4444; color: #fff; border-color: #ef4444; }
        .act-btn.warn  { border-color: rgba(245,158,11,0.25); background: rgba(245,158,11,0.08); color: #f59e0b; }
        .act-btn.warn:hover { background: #f59e0b; color: #020617; border-color: #f59e0b; }

        /* ── FLEET SIDEBAR ── */
        .fleet-list {
            padding: 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            max-height: 520px;
            overflow-y: auto;
        }

        .fleet-card {
            padding: 0.85rem 1rem;
            background: rgba(0,0,0,0.2);
            border: 1px solid var(--border);
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s;
            cursor: pointer;
            text-decoration: none;
        }

        .fleet-card:hover { border-color: rgba(0,242,254,0.25); background: rgba(0,242,254,0.04); transform: translateX(3px); }

        .fleet-card.online-card { border-color: rgba(16,185,129,0.18); }

        .fleet-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: rgba(255,255,255,0.04);
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .fleet-name { font-size: 0.8rem; font-weight: 600; color: #fff; }
        .fleet-meta { font-size: 0.62rem; color: var(--text-muted); font-family: 'JetBrains Mono', monospace; }

        .fleet-status {
            margin-left: auto;
            font-size: 0.58rem;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 0.18rem 0.5rem;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .fleet-status.online  { background: rgba(16,185,129,0.12); color: #10b981; }
        .fleet-status.offline { background: rgba(100,116,139,0.12); color: #64748b; }

        .fleet-remove {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 0.9rem;
            cursor: pointer;
            padding: 0.2rem;
            border-radius: 4px;
            line-height: 1;
            transition: color 0.2s;
            flex-shrink: 0;
        }

        .fleet-remove:hover { color: #ef4444; background: rgba(239,68,68,0.08); }

        /* ── BOTTOM ROW ── */
        .bottom-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        /* ── THREAT CHART ── */
        .sparkline-wrap {
            padding: 1.25rem 1.4rem;
        }

        #threat-chart {
            width: 100%;
            height: 80px;
        }

        .chart-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 0.4rem;
            font-size: 0.6rem;
            color: var(--text-muted);
            font-family: 'JetBrains Mono', monospace;
        }

        /* ── NETWORK MAP ── */
        #network-canvas {
            display: block;
        }

        /* ── TOAST ── */
        #toast-container {
            position: fixed;
            bottom: 1.5rem;
            right: 1.5rem;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .toast {
            background: rgba(15,23,42,0.95);
            border: 1px solid rgba(239,68,68,0.4);
            border-left: 4px solid #ef4444;
            color: #fff;
            padding: 1rem 1.25rem;
            border-radius: 10px;
            backdrop-filter: blur(12px);
            min-width: 300px;
            max-width: 360px;
            cursor: pointer;
            animation: toastIn 0.35s ease;
        }

        .toast.fade-out { animation: toastOut 0.35s ease forwards; }

        @keyframes toastIn  { from{transform:translateX(120%);opacity:0} to{transform:translateX(0);opacity:1} }
        @keyframes toastOut { from{transform:translateX(0);opacity:1} to{transform:translateX(120%);opacity:0} }

        .toast-title { font-size: 0.65rem; font-weight: 700; color: #ef4444; letter-spacing: 1.5px; margin-bottom: 0.35rem; }
        .toast-body  { font-size: 0.82rem; font-weight: 600; }
        .toast-meta  { font-size: 0.68rem; color: var(--text-muted); margin-top: 0.25rem; }

        /* ── LIVE BADGE ── */
        .live-badge {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.62rem;
            color: #10b981;
            font-weight: 700;
        }

        .live-dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #10b981;
            animation: pg 1.5s infinite;
        }

        /* ── SEARCH BAR ── */
        .search-input {
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: #fff;
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            outline: none;
            width: 180px;
            transition: border-color 0.2s;
        }

        .search-input:focus { border-color: var(--primary-color); }
        .search-input::placeholder { color: var(--text-muted); }

        .empty-state {
            padding: 3rem 1.5rem;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.82rem;
        }

        .empty-state .es-icon { font-size: 2.5rem; margin-bottom: 0.75rem; opacity: 0.25; }
    </style>
</head>
<body>
<?php include 'includes/navigation.php'; ?>

<div class="main-wrapper" style="overflow-y:auto;">
    <header>
        <div style="display:flex;align-items:center;gap:1rem;">
            <h1>SECURITY DASHBOARD</h1>
            <div class="live-badge"><div class="live-dot"></div> LIVE</div>
        </div>
        <div class="header-info">
            <div class="admin-meta">
                <span>Admin: <strong style="color:#fff;"><?php echo ucwords($admin_name); ?></strong></span>
                <span id="clock" style="font-family:'JetBrains Mono',monospace;"></span>
            </div>
        </div>
    </header>

    <div class="dash-page">

        <!-- ══ KPI ROW ══ -->
        <div class="kpi-row">
            <div class="kpi" style="--kpi-color: var(--primary-color);">
                <span class="kpi-label">Total Endpoints</span>
                <span class="kpi-val"><?php echo $total_endpoints; ?></span>
                <span class="kpi-sub">Registered in system</span>
                <span class="kpi-icon">🖥️</span>
            </div>
            <div class="kpi" style="--kpi-color: #10b981;">
                <span class="kpi-label">Online Now</span>
                <span class="kpi-val"><?php echo $online_count; ?></span>
                <span class="kpi-sub"><?php echo $offline_count; ?> offline</span>
                <span class="kpi-icon">📡</span>
            </div>
            <div class="kpi" style="--kpi-color: <?php echo $active_alerts > 0 ? '#ef4444' : '#94a3b8'; ?>;">
                <span class="kpi-label">Active Alerts</span>
                <span class="kpi-val" id="kpi-alerts"><?php echo $active_alerts; ?></span>
                <span class="kpi-sub">Last 5 minutes</span>
                <span class="kpi-icon">🚨</span>
            </div>
            <div class="kpi" style="--kpi-color: #f59e0b;">
                <span class="kpi-label">Threats Today</span>
                <span class="kpi-val"><?php echo $blocked_today; ?></span>
                <span class="kpi-sub"><?php echo date('M d, Y'); ?></span>
                <span class="kpi-icon">🛡️</span>
            </div>
            <div class="kpi" style="--kpi-color: #6366f1;">
                <span class="kpi-label">Activity Logs</span>
                <span class="kpi-val"><?php echo number_format($total_logs); ?></span>
                <span class="kpi-sub">All time</span>
                <span class="kpi-icon">📋</span>
            </div>
            <div class="kpi" style="--kpi-color: #ec4899;">
                <span class="kpi-label">Block Policies</span>
                <span class="kpi-val"><?php echo $total_policies; ?></span>
                <span class="kpi-sub">Active rules</span>
                <span class="kpi-icon">🔒</span>
            </div>
        </div>

        <!-- ══ MAIN GRID ══ -->
        <div class="main-grid">

            <!-- LEFT: Live Monitor Table -->
            <div class="panel">
                <div class="panel-hdr">
                    <h3>LIVE WORKSTATION MONITOR</h3>
                    <input class="search-input" type="text" placeholder="🔍 Search endpoint..." id="mon-search" oninput="filterMonitor(this.value)">
                    <div class="live-badge"><div class="live-dot"></div> LIVE</div>
                </div>
                <div style="overflow-x:auto;">
                    <table class="monitor-tbl" id="monitor-tbl">
                        <thead>
                            <tr>
                                <th>ENDPOINT</th>
                                <th>ACTIVE WINDOW / URL</th>
                                <th>CATEGORY</th>
                                <th>TIME</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="monitor-tbody">
                        <?php if ($activities && $activities->num_rows > 0):
                            while ($row = $activities->fetch_assoc()):
                                $is_online  = $row['status'] === 'online';
                                $is_threat  = (bool)$row['is_threat'];
                                $dot_class  = $is_threat ? 'threat' : ($is_online ? 'online' : 'offline');
                                $cat_class  = $is_threat ? 'cat-threat' : 'cat-safe';
                                $ts         = $row['timestamp'] ? date('H:i:s', strtotime($row['timestamp'])) : '—';
                        ?>
                        <tr class="<?php echo $is_threat ? 'threat-row' : ''; ?>"
                            data-hostname="<?php echo strtolower($row['hostname']); ?>">
                            <td>
                                <div class="ep-cell">
                                    <div class="ep-dot <?php echo $dot_class; ?>"></div>
                                    <div>
                                        <div class="ep-name"><?php echo htmlspecialchars($row['hostname']); ?></div>
                                        <div class="ep-ip"><?php echo htmlspecialchars($row['ip_address'] ?? '—'); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="win-title" title="<?php echo htmlspecialchars($row['window_title']); ?>">
                                    <?php echo htmlspecialchars($row['window_title'] ?: '—'); ?>
                                </div>
                                <?php if ($row['url']): ?>
                                <div class="win-url" title="<?php echo htmlspecialchars($row['url']); ?>">
                                    <?php echo htmlspecialchars($row['url']); ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cat-badge <?php echo $cat_class; ?>">
                                    <?php echo htmlspecialchars($row['category'] ?: 'Unknown'); ?>
                                </span>
                            </td>
                            <td class="ts-cell"><?php echo $ts; ?></td>
                            <td>
                                <?php if ($is_threat): ?>
                                <button class="act-btn" onclick="sendCmd('<?php echo $row['hostname']; ?>','CLOSE_WINDOW','')">TERMINATE</button>
                                <button class="act-btn warn" onclick="sendCmd('<?php echo $row['hostname']; ?>','MESSG','⚠ Unauthorized access detected. Your activity is being monitored.')">WARN</button>
                                <?php elseif ($is_online): ?>
                                <button class="act-btn warn" style="border-color:rgba(99,102,241,0.3);background:rgba(99,102,241,0.08);color:#818cf8;"
                                    onclick="window.location.href='remote_sessions/sessions.php'">VIEW</button>
                                <?php else: ?>
                                <span style="color:var(--text-muted);font-size:0.65rem;">OFFLINE</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile;
                        else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="es-icon">📭</div>
                                    <p>No activity yet. Deploy the agent to start monitoring.</p>
                                    <a href="help/index.php" style="color:var(--primary-color);font-size:0.78rem;text-decoration:none;">→ Go to Deployment Center</a>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- RIGHT: Fleet Sidebar -->
            <div class="panel">
                <div class="panel-hdr">
                    <h3>ENDPOINT FLEET</h3>
                    <span class="panel-badge"><?php echo $total_endpoints; ?> NODES</span>
                </div>
                <div class="fleet-list" id="fleet-list">
                <?php if ($fleet && $fleet->num_rows > 0):
                    while ($pc = $fleet->fetch_assoc()):
                        $is_on    = $pc['status'] === 'online';
                        $ago      = (int)($pc['secs_ago'] ?? 0);
                        $ago_str  = $ago < 60 ? "{$ago}s ago" : ($ago < 3600 ? round($ago/60) . "m ago" : round($ago/3600) . "h ago");
                ?>
                <div class="fleet-card <?php echo $is_on ? 'online-card' : ''; ?>"
                     onclick="window.location.href='remote_sessions/sessions.php'"
                     title="Click to open Remote Sessions">
                    <div class="fleet-icon">🖥️</div>
                    <div style="flex:1;min-width:0;">
                        <div class="fleet-name"><?php echo htmlspecialchars($pc['hostname']); ?></div>
                        <div class="fleet-meta"><?php echo htmlspecialchars($pc['ip_address'] ?? 'No IP'); ?> · <?php echo $ago_str; ?></div>
                    </div>
                    <span class="fleet-status <?php echo $is_on ? 'online' : 'offline'; ?>">
                        <?php echo strtoupper($pc['status']); ?>
                    </span>
                    <button class="fleet-remove" title="Remove endpoint"
                        onclick="removeEndpoint('<?php echo htmlspecialchars($pc['hostname']); ?>', event)">×</button>
                </div>
                <?php endwhile;
                else: ?>
                <div class="empty-state">
                    <div class="es-icon">🔌</div>
                    <p>No endpoints deployed yet.</p>
                </div>
                <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ══ BOTTOM ROW ══ -->
        <div class="bottom-row">

            <!-- Threat Activity Chart -->
            <div class="panel">
                <div class="panel-hdr">
                    <h3>THREAT ACTIVITY — TODAY</h3>
                    <span class="panel-badge"><?php echo $blocked_today; ?> BLOCKS</span>
                </div>
                <div class="sparkline-wrap">
                    <canvas id="threat-chart" height="80"></canvas>
                    <div class="chart-labels">
                        <span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span>
                    </div>
                </div>
            </div>

            <!-- Network Map -->
            <div class="panel">
                <div class="panel-hdr">
                    <h3>NETWORK MAP</h3>
                    <span class="panel-badge"><?php echo $online_count; ?> ONLINE</span>
                </div>
                <canvas id="network-canvas" width="620" height="180" style="width:100%;height:180px;display:block;"></canvas>
            </div>

        </div>
    </div><!-- /dash-page -->
</div><!-- /main-wrapper -->

<div id="toast-container"></div>

<script>
// ── Clock ─────────────────────────────────────────────────────────────────
(function tick() {
    const n = new Date();
    const pad = v => String(v).padStart(2,'0');
    document.getElementById('clock').textContent =
        `${n.getFullYear()}-${pad(n.getMonth()+1)}-${pad(n.getDate())} ${pad(n.getHours())}:${pad(n.getMinutes())}:${pad(n.getSeconds())}`;
    setTimeout(tick, 1000);
})();

// ── Monitor Search ────────────────────────────────────────────────────────
function filterMonitor(q) {
    document.querySelectorAll('#monitor-tbody tr').forEach(tr => {
        const hn = tr.dataset.hostname || '';
        tr.style.display = hn.includes(q.toLowerCase()) ? '' : 'none';
    });
}

// ── Send Command (TERMINATE / WARN) ──────────────────────────────────────
async function sendCmd(hostname, type, val) {
    try {
        const r = await fetch('api/issue_command.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ hostname, command_type: type, command_value: val })
        });
        const res = await r.json();
        if (res.status === 'success') {
            showToast(`✓ ${type} sent to ${hostname}`, false);
        } else {
            showToast(`Error: ${res.message}`, true);
        }
    } catch (e) {
        showToast('Connection error.', true);
    }
}

// ── Remove Endpoint ───────────────────────────────────────────────────────
async function removeEndpoint(hostname, e) {
    if (e) e.stopPropagation();
    if (!confirm(`Remove "${hostname}" from the system? All logs will be deleted.`)) return;
    try {
        const r = await fetch('api/remove_endpoint.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ hostname })
        });
        const res = await r.json();
        if (res.status === 'success') location.reload();
        else showToast('Error: ' + res.message, true);
    } catch (e) {
        showToast('Connection error.', true);
    }
}

// ── Toast ─────────────────────────────────────────────────────────────────
function showToast(msg, isError = true) {
    const c = document.getElementById('toast-container');
    const d = document.createElement('div');
    d.className = 'toast';
    d.style.borderLeftColor = isError ? '#ef4444' : '#10b981';
    d.style.borderColor     = isError ? 'rgba(239,68,68,0.4)' : 'rgba(16,185,129,0.4)';
    d.innerHTML = `<div class="toast-title">${isError ? 'ERROR' : 'SUCCESS'}</div>
                   <div class="toast-body">${msg}</div>`;
    c.appendChild(d);
    setTimeout(() => { d.classList.add('fade-out'); setTimeout(() => d.remove(), 400); }, 5000);
}

// ── Threat Alert Poller (every 4s) ────────────────────────────────────────
let lastThreatIds = new Set(<?php echo json_encode(array_column($conn->query("SELECT id FROM activity_logs WHERE is_threat=1 ORDER BY id DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC), 'id')); ?>);

async function checkThreats() {
    try {
        const r = await fetch('api/check_threats.php');
        const res = await r.json();
        if (res.status === 'success') {
            res.data.forEach(t => {
                if (!lastThreatIds.has(t.id)) {
                    lastThreatIds.add(t.id);
                    const d = document.createElement('div');
                    d.className = 'toast';
                    d.onclick = () => window.location.href = 'threat_db/threats.php';
                    d.innerHTML = `
                        <div class="toast-title">⚠ THREAT DETECTED</div>
                        <div class="toast-body">${t.category} — ${t.hostname}</div>
                        <div class="toast-meta">${t.window_title}</div>`;
                    document.getElementById('toast-container').appendChild(d);
                    setTimeout(() => { d.classList.add('fade-out'); setTimeout(() => d.remove(), 400); }, 8000);
                }
            });
        }
    } catch (e) {}
}
setInterval(checkThreats, 4000);

// ── Threat Chart (Canvas) ─────────────────────────────────────────────────
(function() {
    const data = <?php echo $threat_json; ?>;
    const canvas = document.getElementById('threat-chart');
    if (!canvas) return;
    const ctx   = canvas.getContext('2d');
    const W = canvas.offsetWidth, H = canvas.offsetHeight;
    canvas.width  = W * window.devicePixelRatio;
    canvas.height = H * window.devicePixelRatio;
    ctx.scale(window.devicePixelRatio, window.devicePixelRatio);

    const max = Math.max(...data, 1);
    const barW = W / data.length - 2;

    data.forEach((v, i) => {
        const barH = (v / max) * (H - 10);
        const x    = i * (barW + 2);
        const y    = H - barH;
        const hr   = new Date().getHours();

        ctx.fillStyle = i === hr
            ? 'rgba(0,242,254,0.9)'
            : v > 0
                ? 'rgba(239,68,68,0.7)'
                : 'rgba(255,255,255,0.06)';
        ctx.beginPath();
        ctx.roundRect(x, y, barW, barH, 2);
        ctx.fill();
    });
})();

// ── Network Map (Canvas) ──────────────────────────────────────────────────
(function() {
    const canvas = document.getElementById('network-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const W = canvas.offsetWidth || 620;
    const H = 180;
    canvas.width  = W * devicePixelRatio;
    canvas.height = H * devicePixelRatio;
    ctx.scale(devicePixelRatio, devicePixelRatio);

    const fleetCards = document.querySelectorAll('.fleet-card');
    const nodes = Array.from(fleetCards).map(c => ({
        name:   c.querySelector('.fleet-name')?.textContent?.trim().substring(0,12) || 'PC',
        online: c.classList.contains('online-card'),
    }));

    const centerX = W / 2, centerY = H / 2;

    // Draw server center node
    ctx.fillStyle = 'rgba(0,242,254,0.08)';
    ctx.beginPath(); ctx.arc(centerX, centerY, 20, 0, Math.PI*2); ctx.fill();
    ctx.strokeStyle = 'rgba(0,242,254,0.5)'; ctx.lineWidth = 1.5;
    ctx.beginPath(); ctx.arc(centerX, centerY, 20, 0, Math.PI*2); ctx.stroke();
    ctx.fillStyle = '#00f2fe'; ctx.font = 'bold 7px Inter'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillText('SERVER', centerX, centerY);

    // Draw endpoint nodes
    const r = Math.min(W / 2 - 40, H / 2 - 24);
    nodes.forEach((node, i) => {
        const angle = (i / nodes.length) * Math.PI * 2 - Math.PI / 2;
        const nx = centerX + r * Math.cos(angle);
        const ny = centerY + r * Math.sin(angle);

        // Line
        const grad = ctx.createLinearGradient(centerX, centerY, nx, ny);
        grad.addColorStop(0, node.online ? 'rgba(16,185,129,0.4)' : 'rgba(100,116,139,0.2)');
        grad.addColorStop(1, 'transparent');
        ctx.strokeStyle = grad;
        ctx.lineWidth = node.online ? 1.5 : 0.8;
        ctx.setLineDash(node.online ? [] : [4, 4]);
        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.lineTo(nx, ny);
        ctx.stroke();
        ctx.setLineDash([]);

        // Node circle
        ctx.fillStyle = node.online ? 'rgba(16,185,129,0.12)' : 'rgba(15,23,42,0.6)';
        ctx.beginPath(); ctx.arc(nx, ny, 14, 0, Math.PI*2); ctx.fill();
        ctx.strokeStyle = node.online ? '#10b981' : '#334155';
        ctx.lineWidth = 1.5;
        ctx.beginPath(); ctx.arc(nx, ny, 14, 0, Math.PI*2); ctx.stroke();

        // PC emoji
        ctx.font = '12px serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText('🖥', nx, ny);

        // Label
        ctx.fillStyle = '#94a3b8'; ctx.font = '600 8px Inter'; ctx.textAlign = 'center';
        ctx.fillText(node.name, nx, ny + 22);
    });
})();

// ── Auto-refresh monitor every 15s ───────────────────────────────────────
setInterval(() => location.reload(), 15000);
</script>
</body>
</html>
