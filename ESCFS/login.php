<?php
session_start();
require_once 'includes/db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $pin = $_POST['security_pin'] ?? '';

    $stmt = $conn->prepare("SELECT id, password, security_pin FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            // Check PIN if provided
            if (empty($pin)) {
                $requires_pin = true;
                $saved_username = $username;
                $saved_password = $password; // This is not ideal for real apps but fine for this demo
            } else if ($pin === $row['security_pin']) {
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['username'] = $username;
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid Security PIN.";
                $requires_pin = true;
                $saved_username = $username;
                $saved_password = $password;
            }
        } else {
            $error = "Invalid username or password.";
        }
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Portal - ESCFS DICT</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --glow-color: #00f2fe;
            --error-glow: #ef4444;
        }

        body.login-body {
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #020617;
            background-image: 
                radial-gradient(circle at 50% 50%, rgba(0, 242, 254, 0.05) 0%, transparent 50%),
                linear-gradient(rgba(15, 23, 42, 0.9), rgba(2, 6, 23, 1));
            overflow: hidden;
            position: relative;
        }

        /* Ambient scanline effect */
        body.login-body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: repeating-linear-gradient(
                0deg,
                rgba(0, 0, 0, 0.1) 0px,
                rgba(0, 0, 0, 0.1) 1px,
                transparent 1px,
                transparent 2px
            );
            pointer-events: none;
            z-index: 1;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 3rem;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-top: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 0 0 20px rgba(0, 242, 254, 0.05);
            position: relative;
            z-index: 10;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .logo-box {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Orbitron', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: #020617;
            margin: 0 auto 1.5rem;
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.4);
        }

        h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.75rem;
            letter-spacing: 2px;
            margin: 0;
            color: #fff;
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.3);
        }

        .subtitle {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-top: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group label {
            display: block;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-group input {
            width: 100%;
            padding: 1rem 1.25rem;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            color: #fff;
            font-size: 0.95rem;
            transition: all 0.3s;
            outline: none;
        }

        .form-group input:focus {
            border-color: var(--glow-color);
            background: rgba(0, 242, 254, 0.05);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.1);
        }

        .login-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(90deg, #00f2fe, #4facfe);
            border: none;
            border-radius: 10px;
            color: #020617;
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
            box-shadow: 0 4px 15px rgba(0, 242, 254, 0.2);
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 242, 254, 0.4);
            filter: brightness(1.1);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 0.85rem;
            text-align: center;
            margin-bottom: 1.5rem;
            animation: shake 0.4s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .login-footer {
            margin-top: 2.5rem;
            text-align: center;
            font-size: 0.7rem;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .status-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: var(--accent-teal);
            border-radius: 50%;
            margin-right: 5px;
            box-shadow: 0 0 10px var(--accent-teal);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 0.4; }
            50% { opacity: 1; }
            100% { opacity: 0.4; }
        }
    </style>
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-header">
            <div class="logo-box">E</div>
            <h1>DICT ESCFS</h1>
            <p class="subtitle">Secure Endpoint Node</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <?php if (!isset($requires_pin)): ?>
                <div class="form-group">
                    <label for="username">Access ID</label>
                    <input type="text" id="username" name="username" required placeholder="Administrator ID" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="password">Security Key</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="login-btn">Initialize Connection</button>
            <?php else: ?>
                <input type="hidden" name="username" value="<?php echo htmlspecialchars($saved_username); ?>">
                <input type="hidden" name="password" value="<?php echo htmlspecialchars($saved_password); ?>">
                <div class="form-group">
                    <label for="security_pin">Two-Factor PIN</label>
                    <input type="password" id="security_pin" name="security_pin" required placeholder="Enter 6-digit PIN" maxlength="6" autofocus>
                </div>
                <button type="submit" class="login-btn">Authorize Node Access</button>
                <p style="text-align: center; margin-top: 1rem;"><a href="login.php" style="color: var(--text-muted); font-size: 0.7rem;">Back to Password</a></p>
            <?php endif; ?>
        </form>

        <div class="login-footer">
            <div><span class="status-dot"></span> System Operational</div>
            <div style="margin-top: 1rem;">&copy; <?php echo date("Y"); ?> Department of Information and Communications Technology</div>
            <div style="font-size: 0.6rem; opacity: 0.5; margin-top: 0.5rem;">SECURE MONITORING PROTOCOL v1.0.4</div>
        </div>
    </div>
</body>
</html>

