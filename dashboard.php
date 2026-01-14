<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Report System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">Report System</h1>
            <div class="nav-links">
                <span>Welcome, <?php echo $username; ?> (<?php echo $role; ?>)</span>
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="submit-report.php">Submit Report</a>
                <a href="my-reports.php">My Reports</a>
                <?php if($role === 'admin'): ?>
                    <a href="admin/">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <main class="container">
        <div class="dashboard-header">
            <h2>Dashboard</h2>
            
            <?php
            // Get user's report statistics
            $conn = getDB();
            $user_id = $_SESSION['user_id'];
            
            // Count user's reports
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM reports WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_reports = $result->fetch_assoc()['total'];
            
            // Count pending reports
            $stmt = $conn->prepare("SELECT COUNT(*) as pending FROM reports WHERE user_id = ? AND status = 'pending'");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $pending_reports = $result->fetch_assoc()['pending'];
            
            $conn->close();
            ?>
            
            <div class="stats">
                <div class="stat-card">
                    <h3><?php echo $total_reports; ?></h3>
                    <p>Total Reports</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $pending_reports; ?></h3>
                    <p>Pending Reports</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $role; ?></h3>
                    <p>Your Role</p>
                </div>
            </div>
        </div>

        <div class="quick-actions">
            <a href="submit-report.php" class="btn btn-primary">
                <span style="font-size: 1.5rem; margin-right: 10px;">+</span> Submit New Report
            </a>
            <a href="my-reports.php" class="btn btn-secondary">View All Reports</a>
            
            <?php if($role === 'admin'): ?>
                <a href="admin/" class="btn btn-warning">Go to Admin Panel</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>