<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}
$admin_name = $_SESSION['username'];
$current_time = date("Y-m-d H:i:s");

// Fetch All Activity Logs for Reports
$all_logs = $conn->query("
    SELECT al.*, w.hostname 
    FROM activity_logs al 
    JOIN workstations w ON al.workstation_id = w.id 
    ORDER BY al.timestamp DESC 
    LIMIT 100
");

// Fetch some summary stats for the report header
$total_events = $conn->query("SELECT COUNT(*) as count FROM activity_logs")->fetch_assoc()['count'];
$threat_count = $conn->query("SELECT COUNT(*) as count FROM activity_logs WHERE is_threat = 1")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs & Reports - ESCFS DICT</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        .reports-container {
            padding: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }

        .summary-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1.5rem;
            backdrop-filter: blur(12px);
        }

        .summary-card h3 {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .summary-card .value {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.5rem;
            color: var(--primary-color);
        }

        .log-section {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1rem;
            backdrop-filter: blur(12px);
            padding: 1.5rem;
            flex: 1;
        }

        .log-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .log-header h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.1rem;
            letter-spacing: 1px;
            color: #fff;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 1rem;
            border-bottom: 1px solid var(--border);
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .data-table td {
            padding: 1rem;
            font-size: 0.8rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            color: #ccc;
        }

        .category-tag {
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.65rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .threat-tag {
            color: var(--accent-red);
            border-color: rgba(239, 68, 68, 0.3);
            background: var(--accent-red-bg);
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
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
            background: var(--primary-color);
            color: #020617;
        }

        .search-bar {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            color: #fff;
            font-size: 0.8rem;
            width: 250px;
            outline: none;
        }
        
        .search-bar:focus {
            border-color: var(--primary-color);
        }
    </style>
</head>
<body>
    <?php include '../includes/navigation.php'; ?>
    <div class="main-wrapper">
        <header>
            <div style="display: flex; align-items: center; gap: 2rem;">
                <h1>SYSTEM LOGS & DATA REPORTS</h1>
            </div>
            <div class="header-info">
                <div class="admin-meta">
                    <span>Active Operator: <strong style="color: white;"><?php echo ucwords($admin_name); ?></strong></span>
                    <span><?php echo $current_time; ?></span>
                </div>
            </div>
        </header>

    <main class="reports-container">
        <div class="stats-summary">
            <div class="summary-card">
                <h3>Total Events Indexed</h3>
                <div class="value"><?php echo number_format($total_events); ?></div>
            </div>
            <div class="summary-card">
                <h3>High-Risk Detections</h3>
                <div class="value" style="color: var(--accent-red);"><?php echo number_format($threat_count); ?></div>
            </div>
            <div class="summary-card">
                <h3>Monitor Uptime</h3>
                <div class="value" style="color: var(--accent-teal);">99.98%</div>
            </div>
        </div>

        <div class="log-section">
            <div class="log-header">
                <h2>ACTIVITY ARCHIVE</h2>
                <div style="display: flex; gap: 1rem;">
                    <a href="export_csv.php" class="nav-back" style="background: var(--accent-teal); color: #020617; border: none;">EXPORT COMPLIANCE DATA (CSV)</a>
                    <input type="text" class="search-bar" placeholder="Filter logs by keyword...">
                </div>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>DATE / TIME</th>
                        <th>ENDPOINT</th>
                        <th>CATEGORY</th>
                        <th>PROCESS / URL</th>
                        <th>SECURITY STATE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($all_logs->num_rows > 0): ?>
                        <?php while($log = $all_logs->fetch_assoc()): ?>
                            <tr>
                                <td style="font-family: 'Courier New', monospace;"><?php echo $log['timestamp']; ?></td>
                                <td><strong><?php echo $log['hostname']; ?></strong></td>
                                <td>
                                    <span class="category-tag <?php echo $log['is_threat'] ? 'threat-tag' : ''; ?>">
                                        <?php echo $log['category']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="color: #fff;"><?php echo htmlspecialchars($log['window_title']); ?></div>
                                    <div style="font-size: 0.65rem; color: var(--text-muted);"><?php echo htmlspecialchars($log['url']); ?></div>
                                </td>
                                <td>
                                    <?php if ($log['is_threat']): ?>
                                        <span style="color: var(--accent-red);">Intercepted</span>
                                    <?php else: ?>
                                        <span style="color: var(--accent-teal);">Monitored</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 2rem;">No logs found in the database.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    </div>
</body>
</html>
