<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}
$admin_name = $_SESSION['username'];

$inventory = $conn->query("SELECT * FROM workstations ORDER BY hostname ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Inventory - ESCFS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        .inventory-section {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        .inventory-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1.5rem;
            padding: 2rem;
            backdrop-filter: blur(12px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.5s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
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
        .search-container {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.5rem;
        }
        .search-bar {
            flex: 1;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            color: #fff;
            font-size: 0.9rem;
            outline: none;
            transition: all 0.3s;
        }
        .search-bar:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.1);
        }
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }
        .data-table th {
            padding: 1.25rem 1rem;
            text-align: left;
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            border-bottom: 1px solid var(--border);
        }
        .data-table tr:not(:first-child) {
            transition: transform 0.2s;
        }
        .data-table tbody tr {
            background: rgba(255, 255, 255, 0.02);
            border-radius: 8px;
        }
        .data-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: scale(1.005);
        }
        .data-table td {
            padding: 1.25rem 1rem;
            font-size: 0.9rem;
            vertical-align: middle;
        }
        .hardware-pill {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: #fff;
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .hardware-pill.spec {
            border-color: rgba(0, 242, 254, 0.2);
            color: var(--primary-color);
        }
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 0.5rem;
        }
        .status-online { background: var(--accent-teal); box-shadow: 0 0 10px var(--accent-teal); }
        .status-offline { background: var(--text-muted); opacity: 0.5; }
        .hostname-cell { font-weight: 700; color: #fff; font-family: 'Inter', sans-serif; }
    </style>
</head>
<body>
    <?php include '../includes/navigation.php'; ?>
    <div class="main-wrapper">
        <header>
            <div style="display: flex; align-items: center; gap: 2rem;">
                <h1>ASSET INVENTORY & HARDWARE PROFILES</h1>
            </div>
            <div class="header-info">
                <div class="admin-meta">
                    <span>Authorized: <strong style="color: white;"><?php echo ucwords($admin_name); ?></strong></span>
                </div>
            </div>
        </header>

    <main class="inventory-section">
        <div class="search-container">
            <input type="text" id="inventorySearch" class="search-bar" placeholder="Search by hostname, IP, or OS..." onkeyup="filterInventory()">
            <div style="color: var(--text-muted); font-size: 0.8rem;">
                Total Systems: <span id="systemCount" style="color: var(--primary-color); font-weight: 700;"><?php echo $inventory->num_rows; ?></span>
            </div>
        </div>

        <div class="inventory-card">
            <table class="data-table" id="inventoryTable">
                <thead>
                    <tr>
                        <th>STATUS</th>
                        <th>HOSTNAME</th>
                        <th>IP ADDRESS</th>
                        <th>PROCESSOR (CPU)</th>
                        <th>MEMORY (RAM)</th>
                        <th>STORAGE</th>
                        <th>OPERATING SYSTEM</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $inventory->fetch_assoc()): ?>
                    <tr class="inventory-row">
                        <td>
                            <span class="status-dot <?php echo $row['status'] == 'online' ? 'status-online' : 'status-offline'; ?>"></span>
                            <span style="font-size: 0.7rem; text-transform: uppercase; font-weight: 700; color: <?php echo $row['status'] == 'online' ? 'var(--accent-teal)' : 'var(--text-muted)'; ?>">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                        <td class="hostname-cell"><?php echo $row['hostname']; ?></td>
                        <td style="font-family: monospace; color: var(--text-muted);"><?php echo $row['ip_address']; ?></td>
                        <td>
                            <div class="hardware-pill">
                                <span style="font-size: 0.8rem;">⚡</span>
                                <span style="font-size: 0.75rem;"><?php echo $row['cpu_info'] ? substr($row['cpu_info'], 0, 30) . '...' : '---'; ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="hardware-pill spec">
                                <span>📟</span>
                                <span><?php echo $row['ram_info'] ?: '---'; ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="hardware-pill spec">
                                <span>💾</span>
                                <span><?php echo $row['disk_info'] ?: '---'; ?></span>
                            </div>
                        </td>
                        <td style="font-size: 0.8rem; color: #fff;">
                            <?php echo $row['os_info']; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    </div>

    <script>
        function filterInventory() {
            const input = document.getElementById('inventorySearch');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('inventoryTable');
            const rows = table.getElementsByClassName('inventory-row');
            let visibleCount = 0;

            for (let i = 0; i < rows.length; i++) {
                const text = rows[i].innerText.toLowerCase();
                if (text.includes(filter)) {
                    rows[i].style.display = "";
                    visibleCount++;
                } else {
                    rows[i].style.display = "none";
                }
            }
            document.getElementById('systemCount').innerText = visibleCount;
        }
    </script>
</body>
</html>
