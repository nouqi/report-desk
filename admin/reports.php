<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = getDB();

// Handle delete action
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM reports WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: reports.php?deleted=1");
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $id = $_POST['report_id'];
    $status = $_POST['status'];
    $stmt = $db->prepare("UPDATE reports SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    header("Location: reports.php?updated=1");
    exit();
}

// Get all reports with user info
$stmt = $db->query("
    SELECT r.*, u.username 
    FROM reports r 
    JOIN users u ON r.user_id = u.id 
    ORDER BY r.created_at DESC
");
$reports = $stmt->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reports - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-container">
        <main class="admin-main">
            <div class="admin-header">
                <h1>Manage Reports</h1>
            </div>
            
            <?php if(isset($_GET['deleted'])): ?>
                <div class="alert alert-success">Report deleted successfully!</div>
            <?php endif; ?>
            
            <?php if(isset($_GET['updated'])): ?>
                <div class="alert alert-success">Status updated successfully!</div>
            <?php endif; ?>
            
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Submitted By</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reports as $report): ?>
                        <tr>
                            <td>#<?php echo $report['id']; ?></td>
                            <td><?php echo htmlspecialchars($report['title']); ?></td>
                            <td><?php echo $report['username']; ?></td>
                            <td>
                                <form method="POST" class="status-form">
                                    <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" class="status-select">
                                        <option value="pending" <?php echo $report['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="reviewed" <?php echo $report['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                        <option value="resolved" <?php echo $report['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                            <td class="action-buttons">
                                <a href="edit-report.php?id=<?php echo $report['id']; ?>" class="btn btn-small">Edit</a>
                                <a href="?delete=<?php echo $report['id']; ?>" 
                                   class="btn btn-small btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this report?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>