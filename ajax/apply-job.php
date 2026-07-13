<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $job_id = $_POST['job_id'];
    $student_id = $_SESSION['user_id'];
    $cover_letter = $_POST['cover_letter'];
    
    $db = new Database();
    
    // Check if already applied
    $db->query("SELECT id FROM job_applications WHERE job_id = :job_id AND student_id = :student_id");
    $db->bind(':job_id', $job_id);
    $db->bind(':student_id', $student_id);
    
    if ($db->single()) {
        echo json_encode(['success' => false, 'message' => 'Already applied for this job']);
        exit();
    }
    
    // Get job organization
    $db->query("SELECT organization_id, title FROM jobs WHERE id = :job_id");
    $db->bind(':job_id', $job_id);
    $job = $db->single();
    
    // Insert application
    $db->query("INSERT INTO job_applications (job_id, student_id, cover_letter, applied_at) 
                VALUES (:job_id, :student_id, :cover_letter, NOW())");
    
    $db->bind(':job_id', $job_id);
    $db->bind(':student_id', $student_id);
    $db->bind(':cover_letter', $cover_letter);
    
    if ($db->execute()) {
        // Update job applications count
        $db->query("UPDATE jobs SET applications_count = applications_count + 1 WHERE id = :job_id");
        $db->bind(':job_id', $job_id);
        $db->execute();
        
        // Send notification to organization
        $auth = new Auth();
        $auth->sendNotification($job['organization_id'], 'New Job Application', 'You have received a new application for: ' . $job['title'], 'job');
        
        echo json_encode(['success' => true, 'message' => 'Application submitted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit application']);
    }
}
?>