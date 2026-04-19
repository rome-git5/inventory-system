<?php
    require 'db.php';
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'regular') {
        header("Location: index.php"); 
        exit();
    }

    // submit request
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_item') {
        check_csrf();
        $status = 'pending';
        $stmt = $conn->prepare("INSERT INTO items (name, description, status, added_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $_POST['name'], $_POST['description'], $status, $_SESSION['user_id']);
        $stmt->execute();
        $msg = "Item request submitted for approval!";
    }

    // fetch item
    $search = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%";
    $stmt = $conn->prepare("SELECT * FROM items WHERE name LIKE ? AND status = 'approved' AND archived = 0 ORDER BY id DESC");
    $stmt->bind_param("s", $search);
    $stmt->execute();
    $items = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard | Inventory</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --sidebar-color: #0d2e4e;
            --accent: #14b8a6;
            --white: #ffffff;
            --text-main: #1e293b;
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
            color: #5eead4; 
            text-align: center; 
            text-transform: uppercase;
            letter-spacing: 2px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 20px;
        }
        
        .sidebar nav {
            display: flex;
            flex-direction: column;
            height: 100%;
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
        .sidebar nav a.active { background: rgba(255,255,255,0.1); color: white; }
        .main-wrapper {
            flex-grow: 1;
            padding: 40px;
            width: 100%; 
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
            width: 100%; /* Removes the gap on the right */
        }

        h3 { margin-top: 0; margin-bottom: 25px; font-size: 1.2rem; color: #475569; }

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

        .btn {
            padding: 14px 28px;
            border-radius: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: 0.2s;
        }
        .btn-primary { background: var(--sidebar-color); color: white; }
        .btn-accent { background: var(--accent); color: white; }
        .btn:hover { opacity: 0.9; transform: translateY(-2px); }

        ul { list-style: none; padding: 0; margin: 0; }
        li {
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        li:last-child { border-bottom: none; }

        .item-info strong { display: block; color: var(--sidebar-color); font-size: 1.1rem; }
        .item-info span { color: #64748b; font-size: 0.95rem; }

        .alert { 
            padding: 18px; 
            border-radius: 16px; 
            margin-bottom: 25px; 
            font-weight: 500; 
            background: #f0fdf4; 
            color: #166534; 
            border: 1px solid #dcfce7; 
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2>User Panel</h2>
        <nav>
            <a href="#" class="active">📦 Inventory & Requests</a>
            <div style="flex-grow: 1;"></div>
            <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">
            <a href="logout.php" style="color: #fca5a5;">Logout</a>
        </nav>
    </aside>

    <main class="main-wrapper">
        <header>
            <h1>Inventory Dashboard</h1>
        </header>

        <?php if(isset($msg)): ?>
            <div class="alert">✅ <?php echo $msg; ?></div>
        <?php endif; ?>

        <div class="content-card">
            <h3>➕ Request New Item</h3>
            <form method="POST" class="form-group">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="request_item">
                <input type="text" name="name" placeholder="What item do you need?" required>
                <input type="text" name="description" placeholder="Brief description or reason" required>
                <button type="submit" class="btn btn-accent">Submit Request</button>
            </form>
        </div>

        <div class="content-card">
            <h3>🔍 Available Items</h3>
            <form method="GET" style="margin-bottom: 25px;" class="form-group">
                <input type="text" name="search" placeholder="Search the inventory..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>

            <ul>
                <?php if($items->num_rows == 0): ?>
                    <li style="color:#94a3b8; text-align:center; padding: 40px; font-style: italic;">No items found in the inventory.</li>
                <?php endif; ?>

                <?php while($row = $items->fetch_assoc()): ?>
                    <li>
                        <div class="item-info">
                            <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                            <span><?php echo htmlspecialchars($row['description']); ?></span>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </main>

</body>
</html>