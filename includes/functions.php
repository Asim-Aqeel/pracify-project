<?php
/**
 * Pracify - Helper Functions
 */

// Format currency
function formatCurrency($amount, $currency = 'PKR') {
    return $currency . ' ' . number_format($amount, 2);
}

// Time ago function
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}

// Generate random string
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

// Get setting value
function getSetting($key) {
    global $db;
    $db->query("SELECT setting_value FROM settings WHERE setting_key = :key");
    $db->bind(':key', $key);
    $result = $db->single();
    return $result ? $result['setting_value'] : null;
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Upload file
function uploadFile($file, $target_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf']) {
    $filename = basename($file["name"]);
    $target_file = $target_dir . time() . '_' . $filename;
    $fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Check if file already exists
    if (file_exists($target_file)) {
        return ['success' => false, 'message' => 'File already exists.'];
    }
    
    // Check file size (5MB max)
    if ($file["size"] > 5242880) {
        return ['success' => false, 'message' => 'File is too large. Maximum 5MB allowed.'];
    }
    
    // Allow certain file formats
    if (!in_array($fileType, $allowed_types)) {
        return ['success' => false, 'message' => 'Only ' . implode(', ', $allowed_types) . ' files are allowed.'];
    }
    
    // Try to upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ['success' => true, 'file_path' => $target_file, 'filename' => basename($target_file)];
    } else {
        return ['success' => false, 'message' => 'Error uploading file.'];
    }
}

// Get user by ID
function getUserById($user_id) {
    global $db;
    $db->query("SELECT * FROM users WHERE id = :id");
    $db->bind(':id', $user_id);
    return $db->single();
}

// Get course by ID
function getCourseById($course_id) {
    global $db;
    $db->query("SELECT c.*, u.full_name as instructor_name FROM courses c 
                JOIN users u ON c.instructor_id = u.id 
                WHERE c.id = :id");
    $db->bind(':id', $course_id);
    return $db->single();
}

// Check if user is enrolled in course
function isEnrolled($user_id, $course_id) {
    global $db;
    $db->query("SELECT id FROM enrollments WHERE student_id = :student_id AND course_id = :course_id");
    $db->bind(':student_id', $user_id);
    $db->bind(':course_id', $course_id);
    return $db->single() ? true : false;
}

// Calculate course progress
function calculateProgress($user_id, $course_id) {
    global $db;
    $db->query("SELECT progress_percentage FROM enrollments 
                WHERE student_id = :student_id AND course_id = :course_id");
    $db->bind(':student_id', $user_id);
    $db->bind(':course_id', $course_id);
    $result = $db->single();
    return $result ? $result['progress_percentage'] : 0;
}

// Get unread message count
function getUnreadMessageCount($user_id) {
    global $db;
    $db->query("SELECT COUNT(*) as count FROM messages 
                WHERE receiver_id = :user_id AND is_read = 0");
    $db->bind(':user_id', $user_id);
    $result = $db->single();
    return $result ? $result['count'] : 0;
}

// Get notification count
function getNotificationCount($user_id) {
    global $db;
    $db->query("SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = :user_id AND is_read = 0");
    $db->bind(':user_id', $user_id);
    $result = $db->single();
    return $result ? $result['count'] : 0;
}

// Redirect with message
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header("Location: $url");
    exit();
}

// Generate certificate code
function generateCertificateCode($student_id, $course_id) {
    $timestamp = time();
    $random = generateRandomString(6);
    return "CERT-{$student_id}-{$course_id}-{$timestamp}-{$random}";
}

// Calculate instructor earnings
function calculateInstructorEarnings($instructor_id) {
    global $db;
    $db->query("SELECT SUM(net_amount) as total_earnings,
                SUM(CASE WHEN status = 'available' THEN net_amount ELSE 0 END) as available_earnings,
                SUM(CASE WHEN status = 'pending' THEN net_amount ELSE 0 END) as pending_earnings
                FROM instructor_earnings WHERE instructor_id = :instructor_id");
    $db->bind(':instructor_id', $instructor_id);
    return $db->single();
}

// Check connection status between users
function getConnectionStatus($user1_id, $user2_id) {
    global $db;
    $db->query("SELECT status FROM connections 
                WHERE (user_id = :user1 AND connected_user_id = :user2) 
                OR (user_id = :user2 AND connected_user_id = :user1)");
    $db->bind(':user1', $user1_id);
    $db->bind(':user2', $user2_id);
    $result = $db->single();
    return $result ? $result['status'] : null;
}
?>