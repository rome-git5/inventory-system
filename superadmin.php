<?php
require 'db.php';

//Security Check - Only allow Super Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: index.php"); 
    exit();
}

//Add Admin or Archive Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); // Security Token Check

    //Create New Admin
    if (isset($_POST['action']) && $_POST['action'] === 'add_admin') {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        // Check if username exists first to avoid error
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

    //Archive Admin
    if (isset($_POST['action']) && $_POST['action'] === 'archive_admin') {
        $id = decode_id($_POST['id']);
        // Prevent archiving yourself
        if ($id != $_SESSION['user_id']) {
            $conn->query("UPDATE users SET archived = 1 WHERE id = $id");
        }
    }
}

//It fetch all Admins
$admins = $conn->query("SELECT * FROM users WHERE role = 'admin'");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Super Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Super Admin Panel</h1>

        <?php if(isset($error)) echo "<p class='error-msg'>$error</p>"; ?>
        <?php if(isset($success)) echo "<p style='color:green; background:#def7ec; padding:10px; border-radius:8px;'>$success</p>"; ?>

        <h3>Create New Admin</h3>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_admin">
            <input type="text" name="username" placeholder="Admin Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Create Admin</button>
        </form>

        <hr>

        <h3>Manage Admins</h3>
        <?php if ($admins->num_rows == 0): ?>
            <p>No admins found.</p>
        <?php else: ?>
            <ul>
                <?php while($row = $admins->fetch_assoc()): ?>
                <li>
                    <span>
                        <strong><?php echo e($row['username']); ?></strong> 
                        (<?php echo $row['archived'] ? '<span style="color:red">Archived</span>' : '<span style="color:green">Active</span>'; ?>)
                    </span>
                    
                    <?php if(!$row['archived']): ?>
                    <form method="POST" style="display:inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="archive_admin">
                        <input type="hidden" name="id" value="<?php echo encode_id($row['id']); ?>">
                        <button class="btn-danger">Archive</button>
                    </form>
                    <?php endif; ?>
                </li>
                <?php endwhile; ?>
            </ul>
        <?php endif; ?>

        <div class="menu">
            <a href="logout.php">Logout</a>
        </div>
    </div>
</body>
</html>