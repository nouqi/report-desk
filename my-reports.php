<?php
// my-reports.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';

$user_id = $_SESSION['user_id'];

// Get user's reports
$conn = getDB();
$stmt = $conn->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Fetch all reports
$reports = [];
while ($row = $result->fetch_assoc()) {
    $reports[] = $row;
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - Report System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">Report System</h1>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="dashboard.php">Dashboard</a>
                <a href="submit-report.php">Submit Report</a>
                <a href="my-reports.php" class="active">My Reports</a>
                <?php if($_SESSION['role'] === 'admin'): ?>
                    <a href="admin/">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <main class="container">
        <div class="header-with-action">
            <h2>My Reports</h2>
            <a href="submit-report.php" class="btn btn-primary">+ New Report</a>
        </div>
        
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">Report submitted successfully!</div>
        <?php endif; ?>
        
        <div class="reports-grid">
            <?php if(empty($reports)): ?>
                <div class="empty-state">
                    <p>No reports submitted yet.</p>
                    <a href="submit-report.php" class="btn btn-primary">Submit Your First Report</a>
                </div>
            <?php else: ?>
                <table class="reports-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Date Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reports as $report): ?>
                        <tr>
                            <td>#<?php echo $report['id']; ?></td>
                            <td><?php echo htmlspecialchars($report['title']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $report['status']; ?>">
                                    <?php echo ucfirst($report['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                            <td>
                                <a href="view-report.php?id=<?php echo $report['id']; ?>" class="btn btn-small">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>