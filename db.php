<?php
$host = 'localhost';
$db   = 'inventory_system';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset($charset);
} catch (\mysqli_sql_exception $e) {
    throw new \mysqli_sql_exception($e->getMessage(), $e->getCode());
}

// SECURITY FUNCTIONS

// 1. Prevent XSS (Cross-Site Scripting)
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// 2. Hash IDs (Hide numbers in URL) - Simple obfuscation for school project
function encode_id($id) {
    return base64_encode($id * 54321); // Simple multiplication + base64
}
function decode_id($hash) {
    $num = base64_decode($hash);
    return is_numeric($num) ? $num / 54321 : 0;
}

// 3. CSRF Protection
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}
function check_csrf() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Validation Failed");
    }
}
?>