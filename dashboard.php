<?php
require 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'regular') {
    header("Location: index.php"); 
    exit();
}

$search = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%";
$stmt = $conn->prepare("SELECT * FROM items WHERE name LIKE ? AND status = 'approved' AND archived = 0");
$stmt->bind_param("s", $search);
$stmt->execute();
$items = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $status = 'pending';
    $stmt = $conn->prepare("INSERT INTO items (name, description, status, added_by) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $_POST['name'], $_POST['description'], $status, $_SESSION['user_id']);
    $stmt->execute();
    $msg = "Item sent for approval!";
}
?>
<!DOCTYPE html>
<html>
<head><title>Dashboard</title><link rel="stylesheet" href="style.css"></head>
<body>
    <div class="container">
        <h1>User Dashboard</h1>
        
        <?php if(isset($msg)) echo "<p style='color:green'>$msg</p>"; ?>
        
        <h3>Request New Item</h3>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="text" name="name" placeholder="Item Name">
            <input type="text" name="description" placeholder="Description">
            <button>Submit</button>
        </form>
        
        <h3>Inventory</h3>
        <form method="GET">
            <input type="text" name="search" placeholder="Search items...">
            <button>Search</button>
        </form>
        
        <ul>
            <?php while($row = $items->fetch_assoc()): ?>
                <li><?php echo e($row['name']); ?>: <?php echo e($row['description']); ?></li>
            <?php endwhile; ?>
        </ul>
            
        <div class="menu"><a href="logout.php">Logout</a></div>

    </div>
</body>
</html>