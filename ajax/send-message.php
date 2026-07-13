<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_id = $_SESSION['user_id'];
    $receiver_id = $_POST['receiver_id'];
    $message = trim($_POST['message']);
    
    if (empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
        exit();
    }
    
    // Generate conversation ID
    $conversation_id = min($sender_id, $receiver_id) . '_' . max($sender_id, $receiver_id);
    
    $db = new Database();
    $db->query("INSERT INTO messages (conversation_id, sender_id, receiver_id, message, created_at) 
                VALUES (:conversation_id, :sender_id, :receiver_id, :message, NOW())");
    
    $db->bind(':conversation_id', $conversation_id);
    $db->bind(':sender_id', $sender_id);
    $db->bind(':receiver_id', $receiver_id);
    $db->bind(':message', $message);
    
    if ($db->execute()) {
        // Send notification
        $auth = new Auth();
        $auth->sendNotification($receiver_id, 'New Message', 'You have received a new message', 'message');
        
        echo json_encode(['success' => true, 'message_id' => $db->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message']);
    }
}
?>