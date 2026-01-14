<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = getDB();

// Get statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM reports");
$total_reports = $stmt->fetch_assoc()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch_assoc()['total'];

$stmt = $db->query("SELECT COUNT(*) as pending FROM reports WHERE status = 'pending'");
$pending_reports = $stmt->fetch_assoc()['pending'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Report System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-container">
        <main class="admin-main">
            <div class="admin-header">
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo $_SESSION['username']; ?></p>
            </div>
            
            <div class="admin-stats">
                <div class="admin-stat-card">
                    <h3><?php echo $total_reports; ?></h3>
                    <p>Total Reports</p>
                </div>
                <div class="admin-stat-card">
                    <h3><?php echo $pending_reports; ?></h3>
                    <p>Pending Reports</p>
                </div>
                <div class="admin-stat-card">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            
            <div class="admin-quick-links">
                <a href="reports.php" class="admin-link-card">
                    <h4>Manage Reports</h4>
                    <p>View, edit, and delete reports</p>
                </a>
                <a href="users.php" class="admin-link-card">
                    <h4>Manage Users</h4>
                    <p>View and manage system users</p>
                </a>
            </div>
        </main>
    </div>
</body>
</html>