<?php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/session.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_GET['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

$user_id = $_GET['user_id'];
$db = new Database();

$stats = [
    'success' => true,
    'enrolled_courses' => 0,
    'completed_courses' => 0,
    'job_applications' => 0,
    'referral_earnings' => 0
];

// Enrolled courses count
$db->query("SELECT COUNT(*) as count FROM enrollments WHERE student_id = :user_id");
$db->bind(':user_id', $user_id);
if ($row = $db->single()) {
    $stats['enrolled_courses'] = $row['count'];
}

// Completed courses count
$db->query("SELECT COUNT(*) as count FROM enrollments WHERE student_id = :user_id AND status = 'completed'");
$db->bind(':user_id', $user_id);
if ($row = $db->single()) {
    $stats['completed_courses'] = $row['count'];
}

// Job applications count
$db->query("SELECT COUNT(*) as count FROM job_applications WHERE student_id = :user_id");
$db->bind(':user_id', $user_id);
if ($row = $db->single()) {
    $stats['job_applications'] = $row['count'];
}

// Referral earnings
$db->query("SELECT SUM(reward_amount) as total FROM referrals WHERE referrer_id = :user_id AND reward_status = 'credited'");
$db->bind(':user_id', $user_id);
if ($row = $db->single() && $row['total']) {
    $stats['referral_earnings'] = number_format($row['total']);
}

echo json_encode($stats);
