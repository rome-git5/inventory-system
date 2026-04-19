<?php
    require 'db.php';

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header("Location: index.php");
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        check_csrf();

        // add item
        if ($_POST['action'] === 'add_item') {
            $status = 'approved';
            $stmt = $conn->prepare("INSERT INTO items (name, description, status, added_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $_POST['name'], $_POST['description'], $status, $_SESSION['user_id']);
            $stmt->execute();
            log_activity($conn, "Added new item: " . $_POST['name']);
        }

        // approve pending
        elseif ($_POST['action'] === 'approve_item') {
            $id = decode_id($_POST['id']);
            $conn->query("UPDATE items SET status = 'approved' WHERE id = $id");
            log_activity($conn, "Approved item ID: $id");
        }

        // archive item
        elseif ($_POST['action'] === 'archive_item') {
            $id = decode_id($_POST['id']);
            $conn->query("UPDATE items SET archived = 1 WHERE id = $id");
            log_activity($conn, "Archived item ID: $id");
        }

        // restore archive item
        elseif ($_POST['action'] === 'restore_item') {
            $id = decode_id($_POST['id']);
            $conn->query("UPDATE items SET archived = 0 WHERE id = $id");
            log_activity($conn, "Restored archived item ID: $id");
        }

        // delete permanent the item
        elseif ($_POST['action'] === 'delete_item') {
            $id = decode_id($_POST['id']);
            $conn->query("DELETE FROM items WHERE id = $id");
            log_activity($conn, "Permanently deleted item ID: $id");
        }

        // add new user
        elseif ($_POST['action'] === 'add_user') {
            $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'regular')");
            $stmt->bind_param("ss", $_POST['username'], $pass);
            $stmt->execute();
            log_activity($conn, "Created new user: " . $_POST['username']);
        }

        // edit user
        elseif ($_POST['action'] === 'edit_user') {
            $id = decode_id($_POST['id']);
            $newName = $_POST['username'];
            $newPass = $_POST['password'];

            if (!empty($newPass)) {
                $hashedPass = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
                $stmt->bind_param("ssi", $newName, $hashedPass, $id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
                $stmt->bind_param("si", $newName, $id);
            }
            $stmt->execute();
            log_activity($conn, "Updated profile for user: $newName");
        }

        // delete permanent the user
        elseif ($_POST['action'] === 'delete_user') {
            $id = decode_id($_POST['id']);
            $conn->query("DELETE FROM users WHERE id = $id AND role = 'regular'");
            log_activity($conn, "Deleted user ID: $id");
        }

        header("Location: admin.php");
        exit();
    }

    // fetch the data to display
    $items = $conn->query("SELECT * FROM items WHERE archived = 0 AND status = 'approved'");
    $pending_items = $conn->query("SELECT * FROM items WHERE archived = 0 AND status = 'pending'");
    $archived_items = $conn->query("SELECT * FROM items WHERE archived = 1");
    $users = $conn->query("SELECT * FROM users WHERE role = 'regular'");
    $logs = $conn->query("SELECT * FROM activity_logs ORDER BY timestamp DESC LIMIT 15");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Inventory System</title>
    <style>
        :root {
            --bg: #f8fafc;
            --sidebar-color: #1e1b4b;
            --white: #ffffff;
            --text-main: #0f172a;
            --accent: #4f46e5;
        }

        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: var(--bg);
            margin: 0;
            display: flex;
            min-height: 100vh;
            color: var(--text-main);
        }
        .sidebar {
            width: 250px;
            background: var(--sidebar-color);
            color: white;
            padding: 30px 20px;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .sidebar h2 { font-size: 1.1rem; color: #818cf8; margin-bottom: 40px; text-align: center; }
        .sidebar nav a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 12px 15px;
            margin-bottom: 10px;
            border-radius: 10px;
            transition: 0.3s;
        }

        .sidebar nav a:hover { background: rgba(255,255,255,0.1); color: white; }

        .main-wrapper {
            flex-grow: 1;
            padding: 40px;
            display: flex;
            gap: 30px;
        }

        .main-content { flex: 3; }
        .section-card {
            background: var(--white);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: none; /* Hide all by default */
        }
        
        .section-card:target { display: block; }

        #pending { display: block; } 
        body:has(#items:target) #pending,
        body:has(#archive:target) #pending,
        body:has(#users:target) #pending {
            display: none;
        }

        h3 { margin-top: 0; color: var(--sidebar-color); border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; }
        ul { list-style: none; padding: 0; }
        li { 
            padding: 15px; 
            border-bottom: 1px solid #f1f5f9; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }
        input {
            padding: 10px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .btn-success { background: #10b981; color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; }
        .btn-danger { background: #ef4444; color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; }

        .activity-sidebar { 
            flex: 1; 
            background: var(--white); 
            padding: 25px; 
            border-radius: 20px; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            max-height: calc(100vh - 80px);
            overflow-y: auto;
            position: sticky;
            top: 40px;
        }

        .log-item { border-bottom: 1px solid #f8fafc; padding: 12px 0; font-size: 0.85rem; }
        .log-time { color: #94a3b8; font-size: 0.75rem; display: block; margin-top: 4px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2>ADMIN PANEL</h2>
        <nav>
            <a href="#pending">⏳ Pending Requests</a>
            <a href="#items">📦 Active Inventory</a>
            <a href="#archive">🗑️ Archived Items</a>
            <a href="#users">👥 Manage Users</a>
            <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.1); margin: 315px 0 20px 0;">
            <a href="logout.php" style="color: #fca5a5; ">Logout</a>
        </nav>
    </aside>

    <div class="main-wrapper">
        <div class="main-content">

            <div id="pending" class="section-card">
                <h3>⏳ Pending Item Requests</h3>
                <ul>
                    <?php if($pending_items->num_rows == 0) echo "<li>No pending requests.</li>"; ?>
                    <?php while($row = $pending_items->fetch_assoc()): ?>
                    <li>
                        <span><strong>[PENDING]</strong> <?php echo htmlspecialchars($row['name']); ?></span>
                        <div>
                            <form method="POST" style="display:inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="approve_item">
                                <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                                <button type="submit" class="btn-success">Approve</button>
                            </form>
                            <form method="POST" style="display:inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_item">
                                <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                                <button type="submit" class="btn-danger">Delete</button>
                            </form>
                        </div>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>

            <div id="items" class="section-card">
                <h3>📦 Active Items</h3>
                <form method="POST" style="background: #f8fafc; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add_item">
                    <input type="text" name="name" placeholder="Item Name" required>
                    <input type="text" name="description" placeholder="Description" required>
                    <button type="submit" class="btn-success">Add New Item</button>
                </form>
                <ul>
                    <?php while($row = $items->fetch_assoc()): ?>
                    <li>
                        <span><?php echo htmlspecialchars($row['name']); ?></span>
                        <form method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="archive_item">
                            <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                            <button class="btn-danger">Archive</button>
                        </form>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>

            <div id="archive" class="section-card">
                <h3>🗑️ Archived Items</h3>
                <ul>
                    <?php while($row = $archived_items->fetch_assoc()): ?>
                    <li>
                        <span style="color:gray"><?php echo htmlspecialchars($row['name']); ?></span>
                        <div>
                            <form method="POST" style="display:inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="restore_item">
                                <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                                <button class="btn-success">Restore</button>
                            </form>
                            <form method="POST" style="display:inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_item">
                                <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                                <button type="submit" style="background: #334155; color:white; border:none; padding:8px 12px; border-radius:8px; cursor:pointer;">Perm Delete</button>
                            </form>
                        </div>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>

            <div id="users" class="section-card">
                <h3>👥 Manage Regular Users</h3>
                <form method="POST" style="background: #f8fafc; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add_user">
                    <input type="text" name="username" placeholder="Username" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit" class="btn-success">Create User</button>
                </form>
                <ul>
                    <?php while($user = $users->fetch_assoc()): ?>
                    <li style="flex-direction: column; align-items: flex-start; gap: 10px;">
                        <form method="POST" style="display:flex; gap: 10px; width: 100%;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="edit_user">
                            <input type="hidden" name="id" value="<?php echo encode_id($user['id']); ?>">
                            <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" style="flex:1">
                            <input type="password" name="password" placeholder="New Pass (optional)" style="flex:1">
                            <button type="submit" class="btn-success">Update</button>
                        </form>
                        <form method="POST" onsubmit="return confirm('Delete this user?')">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="id" value="<?php echo encode_id($user['id']); ?>">
                            <button type="submit" class="btn-danger" style="font-size: 0.8rem;">Remove User Account</button>
                        </form>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>

        </div>

        <div class="activity-sidebar">
            <h3 style="font-size: 1rem; border: none;">Activity Log</h3>
            <?php if($logs->num_rows == 0) echo "<div style='color:gray; font-size:0.8rem;'>No logs found.</div>"; ?>
            <?php while($l = $logs->fetch_assoc()): ?>
                <div class="log-item">
                    <strong style="color: var(--accent);"><?php echo htmlspecialchars($l['username']); ?></strong>
                    <div style="margin-top: 3px;"><?php echo htmlspecialchars($l['action']); ?></div>
                    <span class="log-time"><?php echo date('M d, g:i a', strtotime($l['timestamp'])); ?></span>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

</body>
</html>