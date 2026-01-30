<?php
require 'db.php';
$pass = password_hash('admin123', PASSWORD_DEFAULT);
$sql = "INSERT IGNORE INTO users (id, username, password, role) VALUES (1, 'superadmin', ?, 'superadmin')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $pass);
$stmt->execute();
echo "Super Admin Created! User: superadmin | Pass: admin123. <a href='index.php'>Go to Login</a>";
?>