<?php
require 'db.php';

//security check - only allow super admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: index.php"); 
    exit();
}

// logic for POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    
    // add admin
    if (isset($_POST['action']) && $_POST['action'] === 'add_admin') {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        if($check->get_result()->num_rows > 0) {
            $error = "Username already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
            $stmt->bind_param("ss", $username, $password);
            $stmt->execute();
            $success = "Admin created successfully!";
        }
    }
    
    // archive/ revoke access
    if (isset($_POST['action']) && $_POST['action'] === 'archive_admin') {
        $id = decode_id($_POST['id']);
        if ($id != $_SESSION['user_id']) {
            $conn->query("UPDATE users SET archived = 1 WHERE id = $id");
            $success = "Access revoked for admin ID: $id";
        }
    }

    // 3. restore admin/ unrevoke
    if (isset($_POST['action']) && $_POST['action'] === 'restore_admin') {
        $id = decode_id($_POST['id']);
        $conn->query("UPDATE users SET archived = 0 WHERE id = $id");
        $success = "Access restored for admin ID: $id";
    }
}

$admins = $conn->query("SELECT * FROM users WHERE role = 'admin'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Super Admin | Command Center</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --sidebar-color: #1e1b4b; 
            --accent: #f59e0b;  
            --white: #ffffff;
            --text-main: #0f172a;
            --danger: #ef4444;
            --success-color: #22c55e;
        }

        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg);
            margin: 0;
            display: flex;
            min-height: 100vh;
            color: var(--text-main);
        }
        .sidebar {
            width: 280px;
            background: var(--sidebar-color);
            color: white;
            display: flex;
            flex-direction: column;
            padding: 30px 20px;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
        }
        .sidebar h2 { 
            font-size: 1.1rem; 
            margin-bottom: 40px; 
            color: var(--accent); 
            text-align: center; 
            text-transform: uppercase;
            letter-spacing: 2px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 20px;
        }
        .sidebar nav a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 14px 18px;
            margin-bottom: 10px;
            border-radius: 12px;
            transition: 0.3s;
            font-weight: 500;
        }

        .sidebar nav a:hover { background: rgba(255,255,255,0.05); color: white; }
        .sidebar nav a.active { background: var(--accent); color: var(--sidebar-color); }

        .main-wrapper {
            flex-grow: 1;
            padding: 40px;
            max-width: 1200px;
        }
        header h1 { 
            font-size: 2.2rem; 
            margin: 0 0 40px 0; 
            font-weight: 800; 
            color: var(--sidebar-color); 
        }
        .content-card {
            background: var(--white);
            padding: 35px;
            border-radius: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            margin-bottom: 30px;
            border: 1px solid rgba(0,0,0,0.05);
        }

        h3 { margin-bottom: 25px; font-size: 1.2rem; color: #475569; }

        .form-group { display: flex; gap: 15px; flex-wrap: wrap; }
        input {
            padding: 14px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            font-size: 1rem;
            flex: 1;
            min-width: 200px;
            transition: 0.2s;
        }
        input:focus { outline: none; border-color: var(--accent); }

        button {
            background: var(--sidebar-color);
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        button:hover { background: #312e81; transform: translateY(-2px); }

        ul { list-style: none; padding: 0; margin: 0; }
        li {
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        li:last-child { border-bottom: none; }

        .status-pill {
            font-size: 0.7rem;
            padding: 5px 12px;
            border-radius: 30px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .btn-danger { background: #fee2e2; color: #ef4444; padding: 10px 18px; border-radius: 10px; font-weight: 600; border: none; cursor: pointer; }
        .btn-danger:hover { background: #ef4444; color: white; }

        .btn-success { background: #dcfce7; color: #166534; padding: 10px 18px; border-radius: 10px; font-weight: 600; border: none; cursor: pointer; }
        .btn-success:hover { background: var(--success-color); color: white; }

        .alert { padding: 18px; border-radius: 16px; margin-bottom: 25px; font-weight: 500; }
        .error { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }
        .success { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2>Super Admin</h2>
        <nav>
            <a href="superadmin.php" class="active">🛡️ Admin Management</a>
            <div style="flex-grow: 1;"></div> 
            <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.1); margin: 450px 0 15px 0">
            <a href="logout.php" style="color: #fca5a5; ">Logout</a>
        </nav>
    </aside>

    <main class="main-wrapper">
        <header>
            <h1>Control Panel</h1>
        </header>

        <?php if(isset($error)): ?>
            <div class="alert error">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(isset($success)): ?>
            <div class="alert success">✅ <?php echo $success; ?></div>
        <?php endif; ?>

        <div class="content-card">
            <h3>Add New Administrator</h3>
            <form method="POST" class="form-group">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_admin">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Deploy Admin</button>
            </form>
        </div>

        <div class="content-card">
            <h3>Registered Administrators</h3>
            <?php if ($admins->num_rows == 0): ?>
                <p style="color: #94a3b8; font-style: italic;">No admins found.</p>
            <?php else: ?>
                <ul>
                    <?php while($row = $admins->fetch_assoc()): ?>
                    <li>
                        <div>
                            <strong style="display:block; font-size: 1.1rem;"><?php echo htmlspecialchars($row['username']); ?></strong>
                            <?php if($row['archived']): ?>
                                <span class="status-pill" style="background: #fef2f2; color: #ef4444;">Archived</span>
                            <?php else: ?>
                                <span class="status-pill" style="background: #f0fdf4; color: #22c55e;">Active</span>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <?php if(!$row['archived']): ?>
                            <form method="POST" onsubmit="return confirm('Archive this user?')">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="archive_admin">
                                <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                                <button type="submit" class="btn-danger">Revoke Access</button>
                            </form>
                            <?php else: ?>
                            <form method="POST" onsubmit="return confirm('Restore access for this admin?')">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="restore_admin">
                                <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                                <button type="submit" class="btn-success">Restore Access</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endwhile; ?>
                </ul>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>