<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); // Security Check
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Prevent SQL Injection using prepare()
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && !$user['archived'] && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        
        if ($user['role'] === 'superadmin') header("Location: superadmin.php");
        elseif ($user['role'] === 'admin') header("Location: admin.php");
        else header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid credentials";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-container">
    <div class="container">
        <h1>Inventory System</h1>
        <?php if(isset($error)) echo "<p class='error-msg'>$error</p>"; ?>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>