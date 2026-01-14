<?php
// auth.php - Simplified without password hashing

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        // Check if we're in admin directory to set correct path
        $base_path = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? '../' : '';
        header("Location: " . $base_path . "login.php");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        // Check if we're in admin directory to set correct path
        $base_path = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? '../' : '';
        header("Location: " . $base_path . "dashboard.php");
        exit();
    }
}

// Simple password check (direct comparison)
function checkPassword($input_password, $stored_password) {
    return $input_password === $stored_password;
}

// Add these utility functions
function getUserById($user_id) {
    $conn = getDB();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $user;
}

function getAllUsers() {
    $conn = getDB();
    $result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
    $users = [];
    while($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $conn->close();
    return $users;
}
?>