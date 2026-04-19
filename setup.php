<?php
require 'db.php';

// check if any users exist
$result = $conn->query("SELECT COUNT(*) as total FROM users");
$row = $result->fetch_assoc();
$isFirstUser = ($row['total'] == 0);

// block for initialization
if (!$isFirstUser) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access Denied | Inventory System</title>
        <style>
            body {
                font-family: 'Inter', system-ui, sans-serif;
                background-color: #0f172a;
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100vh;
                margin: 0;
            }
            .container {
                background: #1e293b;
                padding: 40px;
                border-radius: 24px;
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
                text-align: center;
                max-width: 400px;
                width: 90%;
                border: 1px solid rgba(255, 255, 255, 0.1);
            }
            .icon {
                font-size: 48px;
                margin-bottom: 20px;
                display: block;
                background: rgba(99, 102, 241, 0.1);
                width: 80px;
                height: 80px;
                line-height: 80px;
                border-radius: 20px;
                margin: 0 auto 20px;
            }
            h1 {
                color: #ffffff;
                font-size: 1.5rem;
                margin-bottom: 10px;
            }
            p {
                color: #94a3b8;
                line-height: 1.6;
                margin-bottom: 30px;
                font-size: 0.95rem;
            }
            .btn {
                display: inline-block;
                background-color: #6366f1;
                color: white;
                text-decoration: none;
                padding: 12px 30px;
                border-radius: 12px;
                font-weight: 600;
                transition: 0.2s;
            }
            .btn:hover {
                background-color: #4f46e5;
                transform: translateY(-2px);
            }
        </style>
    </head>
    <body>
        <div class="container">
            <span class="icon">🛡️</span>
            <h1>System Initialized</h1>
            <p>The setup phase is complete. For security reasons, this registration page is now disabled.</p>
            <a href="index.php" class="btn">Go to Login Screen</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}
// end of block for initialization

$success = false;

// handle the Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['username'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'superadmin'; // first user will create superadmin acc

    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $user, $pass, $role);

    if ($stmt->execute()) {
        $success = true;
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Setup | Initialization</title>
    <style>
        :root {
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --bg: #0f172a;
            --card: #1e293b;
            --text: #f8fafc;
        }

        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .setup-card {
            background: var(--card);
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            width: 100%;
            max-width: 450px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .icon-box {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 24px;
        }

        h2 { font-size: 1.5rem; margin: 0; color: #fff; }
        p { color: #94a3b8; font-size: 0.9rem; margin-top: 8px; }
        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            color: #cbd5e1;
        }
        input {
            width: 100%;
            padding: 12px 16px;
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 10px;
            color: white;
            font-size: 1rem;
            margin-bottom: 20px;
        }
        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
        button {
            width: 100%;
            background: var(--primary);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        button:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
        }
        .success-box {
            text-align: center;
        }
        .login-btn {
            display: inline-block;
            margin-top: 20px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .login-btn:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="setup-card">
        <?php if ($success): ?>
            <div class="success-box">
                <div class="icon-box" style="color: #22c55e; background: rgba(34, 197, 94, 0.1);">✓</div>
                <h2>Setup Complete!</h2>
                <p>The Super Admin account has been successfully created. You can now access the system.</p>
                <a href="index.php" class="login-btn">Go to Login Screen →</a>
            </div>
        <?php else: ?>
            <div class="setup-header">
                <div class="icon-box">⚙</div>
                <h2>System Initialization</h2>
                <p>Create the primary Super Admin account to begin.</p>
            </div>

            <?php if(isset($error)) echo "<p style='color:#ef4444; text-align:center;'>$error</p>"; ?>

            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" placeholder="e.g. root_admin" required>
                
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
                
                <button type="submit">Initialize System</button>
            </form>
        <?php endif; ?>
    </div>

</body>
</html>