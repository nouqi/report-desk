<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = getDB();

if (!isset($_GET['id'])) {
    header("Location: reports.php");
    exit();
}

$id = $_GET['id'];

// Get report details
$stmt = $db->prepare("
    SELECT r.*, u.username 
    FROM reports r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.id = ?
");
$stmt->execute([$id]);
$result = $stmt->get_result();
$report = $result->fetch_assoc();

if (!$report) {
    header("Location: reports.php");
    exit();
}

// Update report
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $status = $_POST['status'];
    
    $stmt = $db->prepare("UPDATE reports SET title = ?, description = ?, status = ? WHERE id = ?");
    $stmt->execute([$title, $description, $status, $id]);
    
    header("Location: reports.php?updated=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Report - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-container">
        <main class="admin-main">
            <div class="admin-header">
                <h1>Edit Report #<?php echo $report['id']; ?></h1>
                <p>Submitted by: <?php echo $report['username']; ?></p>
            </div>
            
            <div class="admin-form-container">
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Report Title</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($report['title']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="8" required><?php echo htmlspecialchars($report['description']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="pending" <?php echo $report['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="reviewed" <?php echo $report['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="resolved" <?php echo $report['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Report</button>
                        <a href="reports.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
                
                <?php if($report['file_path']): ?>
                <div class="attachment-info">
                    <h3>Attachment</h3>
                    <p>Current file: <?php echo basename($report['file_path']); ?></p>
                    <a href="../<?php echo $report['file_path']; ?>" target="_blank" class="btn btn-small">View Attachment</a>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>