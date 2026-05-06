<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}
$admin_name = $_SESSION['username'];
$current_time = date("Y-m-d H:i:s");

// Fetch Threat Stats
$total_threats = $conn->query("SELECT COUNT(*) as count FROM activity_logs WHERE is_threat = 1")->fetch_assoc()['count'];
$primary_target = $conn->query("SELECT w.hostname, COUNT(*) as count FROM activity_logs al JOIN workstations w ON al.workstation_id = w.id WHERE al.is_threat = 1 GROUP BY w.hostname ORDER BY count DESC LIMIT 1")->fetch_assoc();
$target_name = $primary_target ? $primary_target['hostname'] : '---';

// Fetch Threat Logs
$threats = $conn->query("
    SELECT al.*, w.hostname 
    FROM activity_logs al 
    JOIN workstations w ON al.workstation_id = w.id 
    WHERE al.is_threat = 1 
    ORDER BY al.timestamp DESC 
    LIMIT 100
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Threat Intelligence Center - ESCFS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        .threat-container {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .threat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .threat-kpi-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .threat-kpi-card {
            background: var(--card-bg);
            border: 1px solid rgba(239, 68, 68, 0.1);
            border-top: 2px solid var(--accent-red);
            padding: 1.5rem;
            border-radius: 1rem;
            backdrop-filter: blur(10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .threat-kpi-card h3 {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .threat-kpi-value {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.5rem;
            color: #fff;
            text-shadow: 0 0 10px rgba(239, 68, 68, 0.3);
        }

        .threat-box {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1.5rem;
            padding: 2rem;
            backdrop-filter: blur(12px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .search-container {
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1rem;
        }

        .search-bar {
            flex: 1;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            color: #fff;
            font-size: 0.9rem;
            outline: none;
            transition: all 0.3s;
        }

        .search-bar:focus {
            border-color: var(--accent-red);
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.1);
        }

        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }

        .data-table th {
            padding: 1rem;
            text-align: left;
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .threat-row {
            background: rgba(239, 68, 68, 0.02);
            transition: all 0.3s;
        }

        .threat-row:hover {
            background: rgba(239, 68, 68, 0.06);
            transform: scale(1.005);
            box-shadow: inset 0 0 15px rgba(239, 68, 68, 0.05);
        }

        .threat-row td {
            padding: 1.25rem 1rem;
            border-top: 1px solid transparent;
            border-bottom: 1px solid transparent;
        }

        .threat-row:hover td {
            border-top-color: rgba(239, 68, 68, 0.2);
            border-bottom-color: rgba(239, 68, 68, 0.2);
        }

        .nav-back {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(15, 23, 42, 0.8);
            padding: 0.6rem 1.25rem;
            border-radius: 20px;
            border: 1px solid var(--border);
            backdrop-filter: blur(8px);
            transition: all 0.3s;
        }

        .nav-back:hover {
            background: var(--primary-color);
            color: #020617;
            box-shadow: var(--glow);
        }

        .threat-tag {
            background: rgba(239, 68, 68, 0.1);
            color: var(--accent-red);
            border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-badge-blocked {
            color: var(--accent-red);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-badge-blocked::before {
            content: '';
            width: 6px;
            height: 6px;
            background: var(--accent-red);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--accent-red);
        }

        .timestamp-log {
            font-family: 'Courier New', monospace;
            color: var(--text-muted);
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/navigation.php'; ?>
    <div class="main-wrapper">
        <header>
            <div style="display: flex; align-items: center; gap: 2rem;">
                <h1>THREAT INTELLIGENCE CENTER</h1>
            </div>
            <div class="header-info">
                <div class="admin-meta">
                    <span>Authorized: <strong style="color: white;"><?php echo ucwords($admin_name); ?></strong></span>
                    <span id="threatClock"><?php echo $current_time; ?></span>
                </div>
            </div>
        </header>

    <main class="threat-container">
        <div class="threat-kpi-row">
            <div class="threat-kpi-card">
                <h3>Total Threats Blocked</h3>
                <div class="threat-kpi-value"><?php echo number_format($total_threats); ?></div>
            </div>
            <div class="threat-kpi-card">
                <h3>Primary Target Node</h3>
                <div class="threat-kpi-value" style="color: var(--primary-color); font-size: 1.2rem;"><?php echo $target_name; ?></div>
            </div>
            <div class="threat-kpi-card">
                <h3>System Integrity</h3>
                <div class="threat-kpi-value" style="color: var(--accent-teal);">SECURE</div>
            </div>
        </div>

        <div class="threat-box">
            <div class="search-container">
                <input type="text" id="threatSearch" class="search-bar" placeholder="Search by endpoint, category or URL..." onkeyup="filterThreats()">
            </div>

            <table class="data-table" id="threatTable">
                <thead>
                    <tr>
                        <th style="width: 15%;">TIMESTAMP</th>
                        <th style="width: 15%;">ENDPOINT</th>
                        <th style="width: 20%;">THREAT TYPE</th>
                        <th style="width: 35%;">ACTIVITY SOURCE</th>
                        <th style="width: 15%;">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($threats->num_rows > 0): ?>
                        <?php while($row = $threats->fetch_assoc()): ?>
                            <tr class="threat-row">
                                <td class="timestamp-log">
                                    <?php echo date("Y-m-d H:i:s", strtotime($row['timestamp'])); ?>
                                </td>
                                <td>
                                    <strong style="color: #fff;"><?php echo $row['hostname']; ?></strong>
                                </td>
                                <td>
                                    <span class="threat-tag"><?php echo $row['category']; ?></span>
                                </td>
                                <td>
                                    <div style="color: #fff; font-weight: 600; font-size: 0.85rem;"><?php echo htmlspecialchars($row['window_title']); ?></div>
                                    <div style="color: var(--text-muted); font-size: 0.7rem; font-family: monospace; word-break: break-all;"><?php echo htmlspecialchars($row['url']); ?></div>
                                </td>
                                <td>
                                    <span class="status-badge-blocked">BLOCKED</span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 4rem; color: var(--text-muted);">
                                <div style="font-size: 2rem; margin-bottom: 1rem;">🛡️</div>
                                NO ACTIVE THREATS DETECTED IN THE DATABASE.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    </div>

    <script>
        function filterThreats() {
            const input = document.getElementById('threatSearch');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('threatTable');
            const rows = table.getElementsByClassName('threat-row');

            for (let i = 0; i < rows.length; i++) {
                const text = rows[i].innerText.toLowerCase();
                rows[i].style.display = text.includes(filter) ? "" : "none";
            }
        }

        function updateThreatClock() {
            const now = new Date();
            const timeString = now.toISOString().slice(0, 19).replace('T', ' ');
            document.getElementById('threatClock').innerText = timeString;
        }
        setInterval(updateThreatClock, 1000);
    </script>
</body>
</html>
