<?php
// submit-report.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $user_id = $_SESSION['user_id'];
    
    // File upload handling
    $file_path = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'application/pdf', 'application/msword'];
        $file_type = $_FILES['attachment']['type'];
        $file_size = $_FILES['attachment']['size'];
        
        // Check file type
        if (in_array($file_type, $allowed_types)) {
            // Check file size (5MB limit)
            if ($file_size <= 5 * 1024 * 1024) {
                $upload_dir = 'uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $file_ext = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
                $file_name = uniqid() . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                // Move uploaded file
                if (!move_uploaded_file($_FILES['attachment']['tmp_name'], $file_path)) {
                    $error = "Failed to upload file";
                }
            } else {
                $error = "File is too large. Maximum size is 5MB";
            }
        } else {
            $error = "Invalid file type. Allowed types: JPG, PNG, PDF, DOC";
        }
    }
    
    if (empty($error)) {
        $conn = getDB();
        $stmt = $conn->prepare("INSERT INTO reports (user_id, title, description, file_path) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $title, $description, $file_path);
        
        if ($stmt->execute()) {
            $success = "Report submitted successfully!";
            // Clear form
            $_POST = array();
        } else {
            $error = "Failed to submit report: " . $conn->error;
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Report - Report System</title>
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
                <a href="submit-report.php" class="active">Submit Report</a>
                <a href="my-reports.php">My Reports</a>
                <?php if($_SESSION['role'] === 'admin'): ?>
                    <a href="admin/">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <main class="container">
        <div class="form-container">
            <h2>Submit New Report</h2>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Report Title *</label>
                    <input type="text" name="title" required 
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                           placeholder="Enter report title">
                </div>
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" rows="6" required 
                              placeholder="Describe the issue in detail"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                <div class="form-group">
                    <label>Attachment (Optional)</label>
                    <input type="file" name="attachment" 
                           accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                    <small>Allowed files: JPG, PNG, PDF, DOC (Max 5MB)</small>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Submit Report</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>