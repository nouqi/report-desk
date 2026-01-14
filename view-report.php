<?php
// view-report.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';

if (!isset($_GET['id'])) {
    header("Location: my-reports.php");
    exit();
}

$report_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Get report details (only user's own reports)
$conn = getDB();
$stmt = $conn->prepare("SELECT * FROM reports WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $report_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$report = $result->fetch_assoc();

if (!$report) {
    header("Location: my-reports.php");
    exit();
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Report #<?php echo $report['id']; ?> - Report System</title>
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
        <div class="report-detail-container">
            <div class="report-header">
                <h2>Report #<?php echo $report['id']; ?></h2>
                <div class="report-meta">
                    <span class="status-badge status-<?php echo $report['status']; ?>">
                        <?php echo ucfirst($report['status']); ?>
                    </span>
                    <span class="report-date">
                        Submitted on <?php echo date('F d, Y \a\t g:i A', strtotime($report['created_at'])); ?>
                    </span>
                </div>
            </div>
            
            <div class="report-content">
                <div class="report-section">
                    <h3>Title</h3>
                    <p><?php echo htmlspecialchars($report['title']); ?></p>
                </div>
                
                <div class="report-section">
                    <h3>Description</h3>
                    <div class="report-description">
                        <?php echo nl2br(htmlspecialchars($report['description'])); ?>
                    </div>
                </div>
                
                <?php if($report['file_path']): ?>
                <div class="report-section">
                    <h3>Attachment</h3>
                    <div class="attachment-info">
                        <p><strong>File:</strong> <?php echo basename($report['file_path']); ?></p>
                        <a href="<?php echo $report['file_path']; ?>" target="_blank" class="btn btn-small">Download/View Attachment</a>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if($report['updated_at']): ?>
                <div class="report-section">
                    <h3>Last Updated</h3>
                    <p><?php echo date('F d, Y \a\t g:i A', strtotime($report['updated_at'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="report-actions">
                <a href="my-reports.php" class="btn btn-secondary">Back to My Reports</a>
                <a href="submit-report.php" class="btn btn-primary">Submit New Report</a>
            </div>
        </div>
    </main>
</body>
</html>
