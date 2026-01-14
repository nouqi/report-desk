<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
?>

<aside class="admin-sidebar">
    <div class="sidebar-header">
        <h3>Admin Panel</h3>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                    <i class="icon-dashboard"></i>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                    <i class="icon-reports"></i>
                    Manage Reports
                </a>
            </li>
            <li>
                <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                    <i class="icon-users"></i>
                    Manage Users
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <div class="admin-info">
            <p>Logged in as:</p>
            <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            <span class="admin-badge">Admin</span>
        </div>
        <a href="../dashboard.php" class="btn btn-secondary btn-sm">Back to Main Site</a>
        <a href="../logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</aside>
