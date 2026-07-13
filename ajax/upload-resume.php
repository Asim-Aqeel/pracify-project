<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/session.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$user_id = $_POST['user_id'];

if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please select a valid file to upload.']);
    exit;
}

$file = $_FILES['resume'];
$allowed_extensions = ['pdf', 'doc', 'docx'];
$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($file_extension, $allowed_extensions)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file format. Only PDF, DOC, and DOCX allowed.']);
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File size exceeds the 5MB limit.']);
    exit;
}

$upload_dir = '../uploads/resumes/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$new_filename = 'resume_' . $user_id . '_' . time() . '.' . $file_extension;
$destination = $upload_dir . $new_filename;

if (move_uploaded_file($file['tmp_name'], $destination)) {
    $db = new Database();
    $db->query("UPDATE users SET resume = :resume WHERE id = :user_id");
    $db->bind(':resume', $new_filename);
    $db->bind(':user_id', $user_id);
    
    if ($db->execute()) {
        echo json_encode(['success' => true, 'message' => 'Resume uploaded successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save the file.']);
}
