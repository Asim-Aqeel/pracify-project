<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check if user is instructor
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'instructor') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

$db = new Database();

// Get available balance
$db->query("SELECT balance FROM users WHERE id = :id");
$db->bind(':id', $user_id);
$user_balance = $db->single()['balance'];

// Get withdrawal history
$db->query("SELECT * FROM withdrawals WHERE user_id = :user_id ORDER BY requested_at DESC");
$db->bind(':user_id', $user_id);
$withdrawals = $db->resultSet();

// Get total withdrawn amount
$db->query("SELECT SUM(amount) as total_withdrawn FROM withdrawals 
            WHERE user_id = :user_id AND status = 'completed'");
$db->bind(':user_id', $user_id);
$total_withdrawn = $db->single()['total_withdrawn'] ?: 0;

// Get pending withdrawals
$db->query("SELECT SUM(amount) as pending_amount FROM withdrawals 
            WHERE user_id = :user_id AND status IN ('pending', 'processing')");
$db->bind(':user_id', $user_id);
$pending_withdrawals = $db->single()['pending_amount'] ?: 0;

// Handle withdrawal request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_withdrawal'])) {
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $account_number = trim($_POST['account_number']);
    $account_name = trim($_POST['account_name']);
    $phone_number = !empty($_POST['phone_number']) ? trim($_POST['phone_number']) : null;
    $bank_name = !empty($_POST['bank_name']) ? trim($_POST['bank_name']) : null;
    
    // Validate amount
    if ($amount < MIN_WITHDRAWAL) {
        $error = 'Minimum withdrawal amount is PKR ' . MIN_WITHDRAWAL;
    } elseif ($amount > $user_balance) {
        $error = 'Insufficient balance. Available balance: PKR ' . number_format($user_balance, 2);
    } elseif ($amount <= 0) {
        $error = 'Invalid amount specified';
    } else {
        // Prepare account details
        $account_details = [
            'account_number' => $account_number,
            'account_name' => $account_name,
            'phone_number' => $phone_number,
            'bank_name' => $bank_name
        ];
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Create withdrawal record
            $db->query("INSERT INTO withdrawals (user_id, amount, withdrawal_method, account_details, requested_at) 
                        VALUES (:user_id, :amount, :method, :account_details, NOW())");
            
            $db->bind(':user_id', $user_id);
            $db->bind(':amount', $amount);
            $db->bind(':method', $method);
            $db->bind(':account_details', json_encode($account_details));
            
            if ($db->execute()) {
                // Update user balance
                $db->query("UPDATE users SET balance = balance - :amount WHERE id = :id");
                $db->bind(':amount', $amount);
                $db->bind(':id', $user_id);
                $db->execute();
                
                // Update instructor earnings status
                // This is simplified - in a real system, you'd track which earnings are being withdrawn
                $db->query("UPDATE instructor_earnings SET status = 'withdrawn' 
                            WHERE instructor_id = :instructor_id AND status = 'available' 
                            LIMIT :limit");
                
                // Approximate calculation
                $limit = ceil($amount / 100); // Assuming average earnings per course
                $db->bind(':instructor_id', $user_id);
                $db->bind(':limit', $limit, PDO::PARAM_INT);
                $db->execute();
                
                $db->commit();
                
                $_SESSION['success'] = 'Withdrawal request submitted successfully! It will be processed within 3-5 business days.';
                header('Location: withdrawals.php');
                exit();
            } else {
                throw new Exception('Failed to create withdrawal request');
            }
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error processing withdrawal: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawals - Instructor Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .balance-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            overflow: hidden;
        }
        .withdrawal-card {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .withdrawal-card:hover {
            transform: translateY(-5px);
        }
        .method-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin: 0 auto 15px;
        }
        .method-jazzcash { background: #ff6b00; }
        .method-easypaisa { background: #00a859; }
        .method-bank { background: #3498db; }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -20px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #3498db;
            border: 2px solid white;
        }
    </style>
</head>
<body>
    <!-- Instructor Dashboard Layout -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="dashboard-sidebar">
            <div class="sidebar-header">
                <a href="../index.php" class="navbar-brand">
                    <i class="fas fa-graduation-cap text-primary"></i>
                    <span class="fw-bold text-primary">Pracify</span>
                </a>
            </div>
            
            <div class="sidebar-user text-center py-4">
                <img src="../uploads/profile-pictures/<?php echo $user['profile_picture']; ?>" 
                     class="rounded-circle mb-3" width="80" height="80">
                <h6 class="mb-1"><?php echo $user['full_name']; ?></h6>
                <small class="text-muted">Instructor</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="my-courses.php">
                        <i class="fas fa-book"></i>
                        <span>My Courses</span>
                    </a>
                </li>
                <li>
                    <a href="create-course.php">
                        <i class="fas fa-plus-circle"></i>
                        <span>Create Course</span>
                    </a>
                </li>
                <li>
                    <a href="earnings.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Earnings</span>
                    </a>
                </li>
                <li class="active">
                    <a href="withdrawals.php">
                        <i class="fas fa-wallet"></i>
                        <span>Withdrawals</span>
                    </a>
                </li>
                <li>
                    <a href="students.php">
                        <i class="fas fa-users"></i>
                        <span>Students</span>
                    </a>
                </li>
                <li>
                    <a href="analytics.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Analytics</span>
                    </a>
                </li>
                <li>
                    <a href="messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
                    </a>
                </li>
                <li>
                    <a href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="dashboard-main">
            <!-- Top Navigation -->
            <nav class="dashboard-topbar">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <button class="btn btn-link text-dark d-lg-none" id="sidebarToggle">
                            <i class="fas fa-bars fa-lg"></i>
                        </button>
                        <h4 class="mb-0 ms-3">Withdraw Earnings</h4>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Error Message -->
                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Success Message -->
                <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Balance Summary -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card balance-card shadow">
                            <div class="card-body p-4">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h2 class="text-white mb-3">Available Balance</h2>
                                        <div class="display-4 text-white fw-bold mb-3">
                                            PKR <?php echo number_format($user_balance, 2); ?>
                                        </div>
                                        <p class="text-white mb-0">
                                            Minimum withdrawal: PKR <?php echo MIN_WITHDRAWAL; ?> | 
                                            Withdrawals processed within 3-5 business days
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <i class="fas fa-wallet fa-5x text-white opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Withdrawal Stats -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-4">
                        <div class="card withdrawal-card border-left-success shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Withdrawn</div>
                                        <div class="h3 mb-0">PKR <?php echo number_format($total_withdrawn, 2); ?></div>
                                        <div class="small text-success">
                                            <i class="fas fa-check-circle me-1"></i>
                                            All Time
                                        </div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-hand-holding-usd fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-4">
                        <div class="card withdrawal-card border-left-warning shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Pending Withdrawals</div>
                                        <div class="h3 mb-0">PKR <?php echo number_format($pending_withdrawals, 2); ?></div>
                                        <div class="small text-warning">
                                            <i class="fas fa-clock me-1"></i>
                                            Processing
                                        </div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-hourglass-half fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-4">
                        <div class="card withdrawal-card border-left-info shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Withdrawal Count</div>
                                        <div class="h3 mb-0"><?php echo count($withdrawals); ?></div>
                                        <div class="small">
                                            <?php 
                                            $completed = array_filter($withdrawals, function($w) {
                                                return $w['status'] == 'completed';
                                            });
                                            echo count($completed) . ' completed';
                                            ?>
                                        </div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-list-alt fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Withdrawal Request Form -->
                <?php if ($user_balance >= MIN_WITHDRAWAL): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Request Withdrawal</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" id="withdrawalForm">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Withdrawal Amount (PKR) *</label>
                                            <div class="input-group">
                                                <span class="input-group-text">PKR</span>
                                                <input type="number" name="amount" class="form-control" 
                                                       min="<?php echo MIN_WITHDRAWAL; ?>" 
                                                       max="<?php echo $user_balance; ?>" 
                                                       step="0.01" required
                                                       value="<?php echo min($user_balance, max(MIN_WITHDRAWAL, 1000)); ?>">
                                            </div>
                                            <small class="text-muted">
                                                Min: PKR <?php echo MIN_WITHDRAWAL; ?> | 
                                                Max: PKR <?php echo number_format($user_balance, 2); ?>
                                            </small>
                                            <div class="mt-2">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            onclick="setAmount(<?php echo MIN_WITHDRAWAL; ?>)">
                                                        Min (<?php echo MIN_WITHDRAWAL; ?>)
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            onclick="setAmount(<?php echo $user_balance / 2; ?>)">
                                                        Half (<?php echo number_format($user_balance / 2, 0); ?>)
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            onclick="setAmount(<?php echo $user_balance; ?>)">
                                                        All (<?php echo number_format($user_balance, 0); ?>)
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-8 mb-3">
                                            <label class="form-label">Withdrawal Method *</label>
                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <div class="form-check card method-card">
                                                        <input class="form-check-input" type="radio" name="method" 
                                                               id="methodJazzCash" value="jazzcash" checked 
                                                               onchange="toggleMethodFields('jazzcash')">
                                                        <label class="form-check-label text-center p-3" for="methodJazzCash">
                                                            <div class="method-icon method-jazzcash">
                                                                <i class="fas fa-mobile-alt"></i>
                                                            </div>
                                                            <h6>JazzCash</h6>
                                                            <small class="text-muted">Mobile Account</small>
                                                        </label>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <div class="form-check card method-card">
                                                        <input class="form-check-input" type="radio" name="method" 
                                                               id="methodEasyPaisa" value="easypaisa"
                                                               onchange="toggleMethodFields('easypaisa')">
                                                        <label class="form-check-label text-center p-3" for="methodEasyPaisa">
                                                            <div class="method-icon method-easypaisa">
                                                                <i class="fas fa-wallet"></i>
                                                            </div>
                                                            <h6>EasyPaisa</h6>
                                                            <small class="text-muted">Mobile Account</small>
                                                        </label>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <div class="form-check card method-card">
                                                        <input class="form-check-input" type="radio" name="method" 
                                                               id="methodBank" value="bank_transfer"
                                                               onchange="toggleMethodFields('bank')">
                                                        <label class="form-check-label text-center p-3" for="methodBank">
                                                            <div class="method-icon method-bank">
                                                                <i class="fas fa-university"></i>
                                                            </div>
                                                            <h6>Bank Transfer</h6>
                                                            <small class="text-muted">Bank Account</small>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Account Details Fields -->
                                    <div id="accountFields">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Account Number *</label>
                                                <input type="text" name="account_number" class="form-control" 
                                                       placeholder="Enter account/mobile number" required>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Account Holder Name *</label>
                                                <input type="text" name="account_name" class="form-control" 
                                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                            </div>
                                        </div>
                                        
                                        <div class="row" id="phoneField">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Phone Number *</label>
                                                <input type="tel" name="phone_number" class="form-control" 
                                                       placeholder="03XX-XXXXXXX" required>
                                                <small class="text-muted">For mobile wallet withdrawals</small>
                                            </div>
                                        </div>
                                        
                                        <div class="row" id="bankField" style="display: none;">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Bank Name *</label>
                                                <input type="text" name="bank_name" class="form-control" 
                                                       placeholder="Enter bank name">
                                                <small class="text-muted">For bank transfers only</small>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="confirmWithdrawal" required>
                                                <label class="form-check-label" for="confirmWithdrawal">
                                                    I confirm that the account details provided are correct and belong to me. 
                                                    I understand that withdrawals take 3-5 business days to process.
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div class="alert alert-warning">
                                            <h6><i class="fas fa-exclamation-triangle me-2"></i>Important Information</h6>
                                            <ul class="mb-0">
                                                <li>Withdrawals are processed within 3-5 business days</li>
                                                <li>Minimum withdrawal amount: PKR <?php echo MIN_WITHDRAWAL; ?></li>
                                                <li>Ensure account details are correct before submitting</li>
                                                <li>Contact support if you need to update account information</li>
                                            </ul>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="submit" name="request_withdrawal" class="btn btn-primary btn-lg">
                                                <i class="fas fa-paper-plane me-2"></i>Submit Withdrawal Request
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-wallet fa-4x text-muted mb-3"></i>
                                <h5>Insufficient Balance for Withdrawal</h5>
                                <p class="text-muted mb-4">
                                    You need at least PKR <?php echo MIN_WITHDRAWAL; ?> to request a withdrawal. 
                                    Your current balance is PKR <?php echo number_format($user_balance, 2); ?>.
                                </p>
                                <a href="earnings.php" class="btn btn-primary">
                                    <i class="fas fa-money-bill-wave me-2"></i>View Earnings
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Withdrawal History -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Withdrawal History</h5>
                                <button class="btn btn-sm btn-outline-primary" onclick="exportWithdrawals()">
                                    <i class="fas fa-download me-1"></i>Export
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (empty($withdrawals)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                    <h5>No Withdrawal History</h5>
                                    <p class="text-muted">You haven't made any withdrawal requests yet.</p>
                                </div>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Request ID</th>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Method</th>
                                                <th>Status</th>
                                                <th>Processed Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($withdrawals as $withdrawal): 
                                                $account_details = json_decode($withdrawal['account_details'], true);
                                            ?>
                                            <tr>
                                                <td>#WD-<?php echo str_pad($withdrawal['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                                <td>
                                                    <?php echo date('M d, Y', strtotime($withdrawal['requested_at'])); ?><br>
                                                    <small class="text-muted"><?php echo date('h:i A', strtotime($withdrawal['requested_at'])); ?></small>
                                                </td>
                                                <td class="fw-bold">PKR <?php echo number_format($withdrawal['amount'], 2); ?></td>
                                                <td>
                                                    <?php if ($withdrawal['withdrawal_method'] == 'jazzcash'): ?>
                                                    <span class="badge bg-warning">JazzCash</span>
                                                    <?php elseif ($withdrawal['withdrawal_method'] == 'easypaisa'): ?>
                                                    <span class="badge bg-success">EasyPaisa</span>
                                                    <?php else: ?>
                                                    <span class="badge bg-info">Bank Transfer</span>
                                                    <?php endif; ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo $account_details['account_number'] ?? ''; ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($withdrawal['status'] == 'completed'): ?>
                                                    <span class="badge bg-success status-badge">Completed</span>
                                                    <?php elseif ($withdrawal['status'] == 'processing'): ?>
                                                    <span class="badge bg-warning status-badge">Processing</span>
                                                    <?php elseif ($withdrawal['status'] == 'pending'): ?>
                                                    <span class="badge bg-info status-badge">Pending</span>
                                                    <?php else: ?>
                                                    <span class="badge bg-danger status-badge">Rejected</span>
                                                    <?php endif; ?>
                                                    <?php if ($withdrawal['status'] == 'rejected' && $withdrawal['admin_notes']): ?>
                                                    <br>
                                                    <small class="text-danger"><?php echo $withdrawal['admin_notes']; ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo $withdrawal['processed_at'] ? date('M d, Y', strtotime($withdrawal['processed_at'])) : '--'; ?>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            onclick="viewWithdrawalDetails(<?php echo $withdrawal['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($withdrawal['status'] == 'pending'): ?>
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="cancelWithdrawal(<?php echo $withdrawal['id']; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Withdrawal Timeline -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Withdrawal Process Timeline</h5>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <h6>Request Submitted</h6>
                                        <p class="text-muted mb-2">You submit withdrawal request with correct details</p>
                                        <small class="text-muted">Within minutes</small>
                                    </div>
                                    
                                    <div class="timeline-item">
                                        <h6>Review & Verification</h6>
                                        <p class="text-muted mb-2">Our team reviews and verifies your request</p>
                                        <small class="text-muted">1-2 business days</small>
                                    </div>
                                    
                                    <div class="timeline-item">
                                        <h6>Processing</h6>
                                        <p class="text-muted mb-2">Payment is processed through payment gateway</p>
                                        <small class="text-muted">1 business day</small>
                                    </div>
                                    
                                    <div class="timeline-item">
                                        <h6>Funds Transfer</h6>
                                        <p class="text-muted mb-2">Funds are transferred to your account</p>
                                        <small class="text-muted">1-2 business days</small>
                                    </div>
                                    
                                    <div class="timeline-item">
                                        <h6>Completed</h6>
                                        <p class="text-muted mb-2">You receive funds in your account</p>
                                        <small class="text-muted">Total: 3-5 business days</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Withdrawal Details Modal -->
    <div class="modal fade" id="withdrawalDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Withdrawal Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="withdrawalDetailsContent">
                    Loading...
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Custom JS -->
    <script src="../js/dashboard.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize form validation
        $('#withdrawalForm').on('submit', function(e) {
            var amount = parseFloat($('input[name="amount"]').val());
            var minAmount = <?php echo MIN_WITHDRAWAL; ?>;
            var maxAmount = <?php echo $user_balance; ?>;
            
            if (amount < minAmount) {
                e.preventDefault();
                alert('Minimum withdrawal amount is PKR ' + minAmount);
                return false;
            }
            
            if (amount > maxAmount) {
                e.preventDefault();
                alert('Maximum withdrawal amount is PKR ' + maxAmount);
                return false;
            }
            
            if (!$('#confirmWithdrawal').is(':checked')) {
                e.preventDefault();
                alert('Please confirm the withdrawal terms');
                return false;
            }
            
            return true;
        });
        
        // Set phone number from user profile if available
        var userPhone = "<?php echo $user['phone'] ?? ''; ?>";
        if (userPhone) {
            $('input[name="phone_number"]').val(userPhone);
        }
    });
    
    function setAmount(amount) {
        var maxAmount = <?php echo $user_balance; ?>;
        var minAmount = <?php echo MIN_WITHDRAWAL; ?>;
        
        // Round to nearest 10
        amount = Math.round(amount / 10) * 10;
        
        // Ensure within limits
        if (amount < minAmount) amount = minAmount;
        if (amount > maxAmount) amount = maxAmount;
        
        $('input[name="amount"]').val(amount.toFixed(2));
    }
    
    function toggleMethodFields(method) {
        if (method === 'jazzcash' || method === 'easypaisa') {
            $('#phoneField').show();
            $('#bankField').hide();
            $('input[name="bank_name"]').prop('required', false);
            $('input[name="phone_number"]').prop('required', true);
        } else if (method === 'bank') {
            $('#phoneField').hide();
            $('#bankField').show();
            $('input[name="bank_name"]').prop('required', true);
            $('input[name="phone_number"]').prop('required', false);
        }
    }
    
    function viewWithdrawalDetails(withdrawalId) {
        $.ajax({
            url: '../ajax/get-withdrawal-details.php',
            method: 'GET',
            data: { withdrawal_id: withdrawalId },
            success: function(response) {
                $('#withdrawalDetailsContent').html(response);
                var modal = new bootstrap.Modal(document.getElementById('withdrawalDetailsModal'));
                modal.show();
            }
        });
    }
    
    function cancelWithdrawal(withdrawalId) {
        if (confirm('Are you sure you want to cancel this withdrawal request?')) {
            $.ajax({
                url: '../ajax/cancel-withdrawal.php',
                method: 'POST',
                data: { withdrawal_id: withdrawalId },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                }
            });
        }
    }
    
    function exportWithdrawals() {
        window.location.href = '../ajax/export-withdrawals.php';
    }
    </script>
</body>
</html>