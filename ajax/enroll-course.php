<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_POST['user_id'];
    $course_id = $_POST['course_id'];
    
    $db = new Database();
    
    // Check if already enrolled
    $db->query("SELECT id FROM enrollments WHERE student_id = :student_id AND course_id = :course_id");
    $db->bind(':student_id', $user_id);
    $db->bind(':course_id', $course_id);
    
    if ($db->single()) {
        echo json_encode(['success' => false, 'message' => 'Already enrolled in this course']);
        exit();
    }
    
    // Get course price
    $db->query("SELECT price, instructor_id FROM courses WHERE id = :course_id");
    $db->bind(':course_id', $course_id);
    $course = $db->single();
    
    // Check if free course
    if ($course['price'] == 0) {
        // Enroll directly
        $db->query("INSERT INTO enrollments (student_id, course_id, enrolled_at) 
                   VALUES (:student_id, :course_id, NOW())");
        $db->bind(':student_id', $user_id);
        $db->bind(':course_id', $course_id);
        
        if ($db->execute()) {
            // Update course student count
            $db->query("UPDATE courses SET total_students = total_students + 1 WHERE id = :course_id");
            $db->bind(':course_id', $course_id);
            $db->execute();
            
            // Record instructor earnings (free course)
            $db->query("INSERT INTO instructor_earnings (instructor_id, course_id, enrollment_id, amount, commission_percentage, net_amount, status) 
                       VALUES (:instructor_id, :course_id, :enrollment_id, 0, 100, 0, 'available')");
            $db->bind(':instructor_id', $course['instructor_id']);
            $db->bind(':course_id', $course_id);
            $db->bind(':enrollment_id', $db->lastInsertId());
            $db->execute();
            
            echo json_encode(['success' => true, 'message' => 'Successfully enrolled!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Enrollment failed']);
        }
    } else {
        // Paid course - redirect to payment
        echo json_encode(['success' => true, 'redirect' => 'payment.php?course_id=' . $course_id]);
    }
}
?>