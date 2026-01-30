<?php
require 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

//Add Item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    check_csrf();
    
    if ($_POST['action'] === 'add_item') {
        $status = 'approved';
        $stmt = $conn->prepare("INSERT INTO items (name, description, status, added_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $_POST['name'], $_POST['description'], $status, $_SESSION['user_id']);
        $stmt->execute();
    }
    
    //Archive Item (Hashed ID)
    if ($_POST['action'] === 'archive_item') {
        $id = decode_id($_POST['id']);
        $conn->query("UPDATE items SET archived = 1 WHERE id = $id");
    }

    //Restore Item
    if ($_POST['action'] === 'restore_item') {
        $id = decode_id($_POST['id']);
        $conn->query("UPDATE items SET archived = 0 WHERE id = $id");
    }

    //Reset User Password
    if ($_POST['action'] === 'reset_pass') {
        $id = decode_id($_POST['id']);
        $newPass = password_hash('changeme123', PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password = '$newPass' WHERE id = $id");
    }
    
    //Add User
    if ($_POST['action'] === 'add_user') {
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'regular')");
        $stmt->bind_param("ss", $_POST['username'], $pass);
        $stmt->execute();
    }
}

//Fetch Data
$items = $conn->query("SELECT * FROM items WHERE archived = 0");
$archived_items = $conn->query("SELECT * FROM items WHERE archived = 1");
$users = $conn->query("SELECT * FROM users WHERE role = 'regular'");
?>

<!DOCTYPE html>
<html>
<head><title>Admin</title><link rel="stylesheet" href="style.css"></head>
<body>
    <div class="container">
        <h1>Admin Dashboard</h1>

        <h3>Add Item</h3>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_item">
            <input type="text" name="name" placeholder="Item Name" required>
            <input type="text" name="description" placeholder="Description" required>
            <button type="submit">Add Item</button>
        </form>

        <h3>Active Items</h3>
        <ul>
            <?php while($row = $items->fetch_assoc()): ?>
            <li>
                <span><?php echo e($row['name']); ?></span>
                <form method="POST" style="display:inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="archive_item">
                    <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                    <button class="btn-danger">Archive</button>
                </form>
            </li>
            <?php endwhile; ?>
        </ul>

        <h3>🗑️ Archived Items</h3>
        <ul>
            <?php while($row = $archived_items->fetch_assoc()): ?>
            <li>
                <span style="color:gray"><?php echo e($row['name']); ?></span>
                <form method="POST" style="display:inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="restore_item">
                    <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                    <button class="btn-success">Restore</button>
                </form>
            </li>
            <?php endwhile; ?>
        </ul>

        <hr>

        <h3>Add User</h3>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_user">
            <input type="text" name="username" placeholder="Username">
            <input type="password" name="password" placeholder="Password">
            <button>Create User</button>
        </form>

        <h3>Regular Users</h3>
        <ul>
            <?php while($user = $users->fetch_assoc()): ?>
            <li>
                <?php echo e($user['username']); ?>
                <form method="POST" style="display:inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="reset_pass">
                    <input type="hidden" name="id" value="<?php echo encode_id($user['id']); ?>">
                    <button class="btn-danger" onclick="return confirm('Reset to changeme123?')">Reset Pass</button>
                </form>
            </li>
            <?php endwhile; ?>
        </ul>
        <div class="menu"><a href="logout.php">Logout</a></div>
    </div>
</body>
</html>