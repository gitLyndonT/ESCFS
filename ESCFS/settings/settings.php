<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}
$admin_name = $_SESSION['username'];
$current_time = date("Y-m-d H:i:s");

// Fetch All Policies
$policies = $conn->query("SELECT * FROM system_policies ORDER BY id ASC");

// Fetch current admin PIN
$stmt = $conn->prepare("SELECT security_pin FROM admins WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$current_pin = $stmt->get_result()->fetch_assoc()['security_pin'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Policies - ESCFS DICT</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        .settings-grid {
            padding: 2rem;
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            max-width: 900px;
            margin: 0 auto;
        }

        .policy-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 2rem;
            backdrop-filter: blur(12px);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }

        .policy-card:hover {
            border-color: rgba(0, 242, 254, 0.3);
            background: rgba(255, 255, 255, 0.03);
        }

        .policy-info h2 {
            font-size: 1rem;
            color: #fff;
            margin-bottom: 0.25rem;
            text-transform: capitalize;
        }

        .policy-info p {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .policy-control {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        /* Toggle Switch */
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255, 255, 255, 0.1);
            transition: .4s;
            border-radius: 24px;
            border: 1px solid var(--border);
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--primary-color);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        .text-input {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
            padding: 0.6rem 1rem;
            border-radius: 8px;
            color: #fff;
            font-size: 0.85rem;
            outline: none;
            width: 300px;
        }

        .text-input:focus {
            border-color: var(--primary-color);
        }

        .save-btn {
            background: var(--primary-color);
            color: #020617;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.8rem;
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
        }
    </style>
</head>
<body>
    <?php include '../includes/navigation.php'; ?>
    <div class="main-wrapper">
        <header>
            <div style="display: flex; align-items: center; gap: 2rem;">
                <h1>SYSTEM CONFIGURATION & POLICIES</h1>
            </div>
            <div class="header-info">
                <div class="admin-meta">
                    <span>Authorized: <strong style="color: white;"><?php echo ucwords($admin_name); ?></strong></span>
                    <span><?php echo $current_time; ?></span>
                </div>
            </div>
        </header>

    <main class="settings-grid">
        <section class="policy-card" style="border-left: 5px solid var(--accent-red); background: rgba(239, 68, 68, 0.05);">
            <div class="policy-info">
                <h2 style="color: var(--accent-red);">ADMIN PERSONAL SECURITY PIN</h2>
                <p>This is your multi-factor authentication key during login.</p>
            </div>
            <div class="policy-control">
                <div style="display: flex; gap: 10px;">
                    <input type="password" class="text-input" id="admin_pin" 
                           value="<?php echo htmlspecialchars($current_pin); ?>" maxlength="6" style="width: 150px; text-align: center; letter-spacing: 5px;">
                    <button class="save-btn" style="background: var(--accent-red); color: white;" onclick="updateAdminPin()">UPDATE PIN</button>
                </div>
            </div>
        </section>

        <?php while($row = $policies->fetch_assoc()): ?>
            <div class="policy-card">
                <div class="policy-info">
                    <h2><?php echo str_replace('_', ' ', $row['policy_name']); ?></h2>
                    <p>Configure global system behavior for all connected nodes.</p>
                </div>
                <div class="policy-control">
                    <?php if($row['policy_type'] == 'toggle'): ?>
                        <label class="switch">
                            <input type="checkbox" <?php echo $row['policy_value'] == '1' ? 'checked' : ''; ?> 
                                   onchange="updatePolicy('<?php echo $row['policy_name']; ?>', this.checked ? '1' : '0')">
                            <span class="slider"></span>
                        </label>
                    <?php else: ?>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" class="text-input" id="input_<?php echo $row['policy_name']; ?>" 
                                   value="<?php echo htmlspecialchars($row['policy_value']); ?>">
                            <button class="save-btn" onclick="updatePolicy('<?php echo $row['policy_name']; ?>', document.getElementById('input_<?php echo $row['policy_name']; ?>').value)">UPDATE</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </main>
    </div>

    <script>
        async function updateAdminPin() {
            const pin = document.getElementById('admin_pin').value;
            if (pin.length < 4) { alert('PIN must be at least 4 digits.'); return; }
            
            try {
                const response = await fetch('update_admin_pin.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ security_pin: pin })
                });
                const res = await response.json();
                if (res.status === 'success') {
                    alert('Security PIN updated successfully!');
                } else {
                    alert('Error: ' + res.message);
                }
            } catch (e) { alert('Connection failure.'); }
        }

        async function updatePolicy(name, value) {
            try {
                const response = await fetch('update_policy.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ policy_name: name, policy_value: value })
                });
                const res = await response.json();
                if (res.status === 'success') {
                    // Small visual feedback could be added here
                } else {
                    alert('Error updating policy: ' + res.message);
                }
            } catch (e) {
                alert('Connection failure.');
            }
        }
    </script>
</body>
</html>
