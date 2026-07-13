<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $account_details = json_encode([
        'account_number' => $_POST['account_number'],
        'account_name' => $_POST['account_name'],
        'bank_name' => $_POST['bank_name'] ?? null,
        'phone_number' => $_POST['phone_number'] ?? null
    ]);
    
    $db = new Database();
    
    // Check user balance
    $db->query("SELECT balance FROM users WHERE id = :id");
    $db->bind(':id', $user_id);
    $user = $db->single();
    
    if ($user['balance'] < $amount) {
        echo json_encode(['success' => false, 'message' => 'Insufficient balance']);
        exit();
    }
    
    if ($amount < MIN_WITHDRAWAL) {
        echo json_encode(['success' => false, 'message' => 'Minimum withdrawal amount is PKR ' . MIN_WITHDRAWAL]);
        exit();
    }
    
    // Insert withdrawal request
    $db->beginTransaction();
    
    try {
        // Create withdrawal
        $db->query("INSERT INTO withdrawals (user_id, amount, withdrawal_method, account_details, requested_at) 
                    VALUES (:user_id, :amount, :method, :account_details, NOW())");
        
        $db->bind(':user_id', $user_id);
        $db->bind(':amount', $amount);
        $db->bind(':method', $method);
        $db->bind(':account_details', $account_details);
        $db->execute();
        
        // Deduct from user balance
        $db->query("UPDATE users SET balance = balance - :amount WHERE id = :id");
        $db->bind(':amount', $amount);
        $db->bind(':id', $user_id);
        $db->execute();
        
        // Update instructor earnings status
        $db->query("UPDATE instructor_earnings SET status = 'withdrawn' 
                    WHERE instructor_id = :user_id AND status = 'available' 
                    LIMIT :limit");
        
        // Approximate calculation - in real system you'd track which earnings are being withdrawn
        $limit = ceil($amount / 100); // Assuming average earnings per course
        $db->bind(':user_id', $user_id);
        $db->bind(':limit', $limit, PDO::PARAM_INT);
        $db->execute();
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'Withdrawal request submitted successfully!']);
        
    } catch (Exception $e) {
        $db->rollback();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}
?>