<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = getDB();

// Handle user deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Prevent deleting own account
    if ($id != $_SESSION['user_id']) {
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: users.php?deleted=1");
        exit();
    } else {
        header("Location: users.php?error=cannot_delete_self");
        exit();
    }
}

// Handle role update
if (isset($_POST['update_role'])) {
    $id = $_POST['user_id'];
    $role = $_POST['role'];
    
    // Prevent changing own role from admin
    if ($id == $_SESSION['user_id']) {
        header("Location: users.php?error=cannot_change_own_role");
        exit();
    }
    
    $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$role, $id]);
    header("Location: users.php?updated=1");
    exit();
}

// Get all users with report count
$stmt = $db->query("
    SELECT u.*, COUNT(r.id) as report_count 
    FROM users u 
    LEFT JOIN reports r ON u.id = r.user_id 
    GROUP BY u.id 
    ORDER BY u.created_at DESC
");
$users = $stmt->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch_assoc()['total'];

$stmt = $db->query("SELECT COUNT(*) as admins FROM users WHERE role = 'admin'");
$admin_count = $stmt->fetch_assoc()['admins'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="../assets/js/admin.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <main class="admin-main">
            <div class="admin-header">
                <h1>Manage Users</h1>
                <div class="user-stats">
                    <span>Total Users: <?php echo $total_users; ?></span>
                    <span>Admins: <?php echo $admin_count; ?></span>
                </div>
            </div>
            
            <?php if(isset($_GET['deleted'])): ?>
                <div class="alert alert-success">User deleted successfully!</div>
            <?php endif; ?>
            
            <?php if(isset($_GET['updated'])): ?>
                <div class="alert alert-success">User role updated successfully!</div>
            <?php endif; ?>
            
            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <?php 
                    if ($_GET['error'] == 'cannot_delete_self') {
                        echo 'You cannot delete your own account!';
                    } elseif ($_GET['error'] == 'cannot_change_own_role') {
                        echo 'You cannot change your own role!';
                    }
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="admin-table-container">
                <div class="table-controls">
                    <input type="text" id="userSearch" placeholder="Search users..." class="search-input">
                    <select id="roleFilter" class="filter-select">
                        <option value="">All Roles</option>
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>
                
                <table class="admin-table" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Reports</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td>#<?php echo $user['id']; ?></td>
                            <td>
                                <?php echo htmlspecialchars($user['username']); ?>
                                <?php if($user['id'] == $_SESSION['user_id']): ?>
                                    <span class="badge badge-primary">You</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php if($user['id'] == $_SESSION['user_id']): ?>
                                    <span class="role-badge role-admin">Admin (You)</span>
                                <?php else: ?>
                                    <form method="POST" class="role-form">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <select name="role" onchange="this.form.submit()" class="role-select">
                                            <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                        <input type="hidden" name="update_role" value="1">
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $user['report_count']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td class="action-buttons">
                                <?php if($user['id'] != $_SESSION['user_id']): ?>
                                    <button onclick="confirmDelete(<?php echo $user['id']; ?>)" 
                                            class="btn btn-small btn-danger">
                                        Delete
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">Current user</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="table-footer">
                    <div class="table-info">
                        Showing <?php echo count($users); ?> users
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    function confirmDelete(userId) {
        if (confirm('Are you sure you want to delete this user? All their reports will also be deleted!')) {
            window.location.href = 'users.php?delete=' + userId;
        }
    }
    </script>
</body>
</html>