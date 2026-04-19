<?php
// Start the session at the very beginning so $_SESSION is available everywhere
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root"; // Default XAMPP user
$pass = "";     // Default XAMPP password
$dbname = "inventory_system";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- SECURITY HELPER FUNCTIONS ---

// Sanitize output (e)
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// CSRF field
function csrf_field() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

// CSRF validation
function check_csrf() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }
}

// simple ID encoding/decoding
function encode_id($id) {
    return base64_encode($id);
}

function decode_id($hash) {
    return base64_decode($hash);
}

// activity logging function
function log_activity($conn, $action) {
    // check if there is an active session to pull user data from
    if (isset($_SESSION['user_id'])) {
        $user_id  = $_SESSION['user_id'];
        $username = $_SESSION['username'] ?? 'System';
        $role     = $_SESSION['role'] ?? 'N/A';

        // use a prepared statement to prevent crashes and SQL injection
        $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, action, role) VALUES (?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("isss", $user_id, $username, $action, $role);
            $stmt->execute();
            $stmt->close();
        }
    }
}