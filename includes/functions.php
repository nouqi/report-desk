<?php
/**
 * Utility functions for the Report System
 */

require_once 'auth.php';

/**
 * Sanitize user input
 */
function sanitizeInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * Get user information by ID
 */
function getUserById($user_id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Get report information by ID
 */
function getReportById($report_id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT r.*, u.username, u.email 
            FROM reports r 
            JOIN users u ON r.user_id = u.id 
            WHERE r.id = ?
        ");
        $stmt->execute([$report_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Check if user owns a report
 */
function userOwnsReport($user_id, $report_id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM reports WHERE id = ? AND user_id = ?");
        $stmt->execute([$report_id, $user_id]);
        return $stmt->rowCount() > 0;
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Get user statistics
 */
function getUserStatistics($user_id) {
    try {
        $db = getDB();
        $stats = [];
        
        // Total reports
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM reports WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['total_reports'] = $stmt->fetch()['total'];
        
        // Reports by status
        $statuses = ['pending', 'reviewed', 'resolved'];
        foreach ($statuses as $status) {
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM reports WHERE user_id = ? AND status = ?");
            $stmt->execute([$user_id, $status]);
            $stats[$status . '_reports'] = $stmt->fetch()['count'];
        }
        
        // Recent reports (last 7 days)
        $stmt = $db->prepare("
            SELECT COUNT(*) as recent 
            FROM reports 
            WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ");
        $stmt->execute([$user_id]);
        $stats['recent_reports'] = $stmt->fetch()['recent'];
        
        return $stats;
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Get system statistics (admin only)
 */
function getSystemStatistics() {
    try {
        $db = getDB();
        $stats = [];
        
        // Total users
        $stmt = $db->query("SELECT COUNT(*) as total FROM users");
        $stats['total_users'] = $stmt->fetch()['total'];
        
        // Total reports
        $stmt = $db->query("SELECT COUNT(*) as total FROM reports");
        $stats['total_reports'] = $stmt->fetch()['total'];
        
        // Reports by status
        $stmt = $db->query("SELECT status, COUNT(*) as count FROM reports GROUP BY status");
        $status_counts = $stmt->fetchAll();
        foreach ($status_counts as $row) {
            $stats[$row['status'] . '_reports'] = $row['count'];
        }
        
        // Recent activity (last 24 hours)
        $stmt = $db->query("
            SELECT COUNT(*) as recent_reports 
            FROM reports 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        ");
        $stats['recent_reports'] = $stmt->fetch()['recent_reports'];
        
        $stmt = $db->query("
            SELECT COUNT(*) as recent_users 
            FROM users 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        ");
        $stats['recent_users'] = $stmt->fetch()['recent_users'];
        
        return $stats;
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'F j, Y g:i A') {
    return date($format, strtotime($date));
}

/**
 * Validate file upload
 */
function validateFileUpload($file, $max_size = 5242880) { // 5MB default
    $errors = [];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload failed with error code: ' . $file['error'];
        return $errors;
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        $errors[] = 'File size exceeds maximum limit of ' . ($max_size / 1024 / 1024) . 'MB';
    }
    
    // Check file type
    $allowed_types = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    if (!in_array($file['type'], $allowed_types)) {
        $errors[] = 'File type not allowed. Allowed types: JPG, PNG, GIF, PDF, DOC, DOCX';
    }
    
    // Check file extension
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        $errors[] = 'File extension not allowed';
    }
    
    return $errors;
}

/**
 * Upload file and return path
 */
function uploadFile($file, $upload_dir = 'uploads/') {
    // Create upload directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $unique_filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        return $file_path;
    }
    
    return null;
}

/**
 * Delete file
 */
function deleteFile($file_path) {
    if (file_exists($file_path) && is_file($file_path)) {
        return unlink($file_path);
    }
    return false;
}

/**
 * Send email notification
 */
function sendEmailNotification($to, $subject, $message, $headers = '') {
    if (empty($headers)) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: Report System <noreply@reportsystem.com>\r\n";
    }
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Log activity
 */
function logActivity($user_id, $action, $details = '') {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $stmt->execute([$user_id, $action, $details, $ip_address, $user_agent]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Get paginated results
 */
function getPaginatedResults($query, $params = [], $page = 1, $per_page = 10) {
    try {
        $db = getDB();
        
        // Get total count
        $count_query = preg_replace('/SELECT.*FROM/', 'SELECT COUNT(*) as total FROM', $query);
        $count_query = preg_replace('/ORDER BY.*/', '', $count_query);
        $count_query = preg_replace('/LIMIT.*/', '', $count_query);
        
        $stmt = $db->prepare($count_query);
        $stmt->execute($params);
        $total = $stmt->fetch()['total'];
        
        // Calculate pagination
        $total_pages = ceil($total / $per_page);
        $offset = ($page - 1) * $per_page;
        
        // Get paginated results
        $query .= " LIMIT :offset, :limit";
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        
        return [
            'data' => $results,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => $total_pages,
            'has_previous' => $page > 1,
            'has_next' => $page < $total_pages
        ];
    } catch(PDOException $e) {
        return [
            'data' => [],
            'total' => 0,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => 0,
            'has_previous' => false,
            'has_next' => false
        ];
    }
}

/**
 * Generate pagination HTML
 */
function generatePagination($current_page, $total_pages, $url_pattern = '?page=%d') {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($current_page > 1) {
        $html .= sprintf(
            '<a href="%s" class="page-link prev">&laquo; Previous</a>',
            sprintf($url_pattern, $current_page - 1)
        );
    }
    
    // Page numbers
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    if ($start > 1) {
        $html .= sprintf('<a href="%s" class="page-link">1</a>', sprintf($url_pattern, 1));
        if ($start > 2) {
            $html .= '<span class="page-dots">...</span>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $current_page) {
            $html .= sprintf('<span class="page-link current">%d</span>', $i);
        } else {
            $html .= sprintf(
                '<a href="%s" class="page-link">%d</a>',
                sprintf($url_pattern, $i),
                $i
            );
        }
    }
    
    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $html .= '<span class="page-dots">...</span>';
        }
        $html .= sprintf(
            '<a href="%s" class="page-link">%d</a>',
            sprintf($url_pattern, $total_pages),
            $total_pages
        );
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $html .= sprintf(
            '<a href="%s" class="page-link next">Next &raquo;</a>',
            sprintf($url_pattern, $current_page + 1)
        );
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Check if string is valid JSON
 */
function isJson($string) {
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get client IP address
 */
function getClientIp() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

/**
 * Redirect with message
 */
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
    header("Location: $url");
    exit();
}

/**
 * Display flash message
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        
        $type = $message['type'];
        $text = $message['message'];
        
        $class = "alert alert-$type";
        return "<div class=\"$class\">$text</div>";
    }
    return '';
}

/**
 * Generate password reset token
 */
function generatePasswordResetToken($user_id) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO password_resets (user_id, token, expires_at) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)
        ");
        $stmt->execute([$user_id, $token, $expires]);
        
        return $token;
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Validate password reset token
 */
function validatePasswordResetToken($token) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT pr.*, u.email 
            FROM password_resets pr 
            JOIN users u ON pr.user_id = u.id 
            WHERE pr.token = ? AND pr.expires_at > NOW()
        ");
        $stmt->execute([$token]);
        
        return $stmt->fetch();
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Clean expired tokens
 */
function cleanExpiredTokens() {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM password_resets WHERE expires_at <= NOW()");
        $stmt->execute();
        return true;
    } catch(PDOException $e) {
        return false;
    }
}
?>