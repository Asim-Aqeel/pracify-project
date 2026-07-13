<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Check if user is admin
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();

// Handle withdrawal actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'process':
            if (isset($_GET['id'])) {
                $db->query("UPDATE withdrawals SET status = 'processing' WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Withdrawal marked as processing';
            }
            break;
            
        case 'complete':
            if (isset($_GET['id'])) {
                $db->query("UPDATE withdrawals SET status = 'completed', processed_at = NOW() WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Withdrawal marked as completed';
            }
            break;
            
        case 'reject':
            if (isset($_GET['id'])) {
                $db->query("UPDATE withdrawals SET status = 'rejected', processed_at = NOW() WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                
                // Return amount to user's wallet
                $db->query("SELECT user_id, amount FROM withdrawals WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $withdrawal = $db->single();
                
                if ($withdrawal) {
                    $db->query("UPDATE users SET balance = balance + :amount WHERE id = :user_id");
                    $db->bind(':amount', $withdrawal['amount']);
                    $db->bind(':user_id', $withdrawal['user_id']);
                    $db->execute();
                }
                
                $_SESSION['success'] = 'Withdrawal rejected and amount returned to user';
            }
            break;
            
        case 'delete':
            if (isset($_GET['id'])) {
                $db->query("DELETE FROM withdrawals WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Withdrawal deleted';
            }
            break;
    }
    header('Location: withdrawals.php');
    exit();
}

// Get filter parameters
$filter_status = $_GET['status'] ?? 'pending';

// Get withdrawals with user info
$query = "SELECT w.*, u.full_name, u.email, u.user_type 
          FROM withdrawals w 
          JOIN users u ON w.user_id = u.id";
          
if ($filter_status != 'all') {
    $query .= " WHERE w.status = :status";
}

$query .= " ORDER BY w.requested_at DESC";

$db->query($query);
if ($filter_status != 'all') {
    $db->bind(':status', $filter_status);
}
$withdrawals = $db->resultSet();

// Get withdrawal statistics
$db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_amount,
    SUM(CASE WHEN status = 'processing' THEN amount ELSE 0 END) as processing_amount,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as completed_amount,
    SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END) as rejected_amount
    FROM withdrawals");
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Withdrawals - Admin Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <!-- Admin Dashboard Layout -->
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
                <img src="../uploads/profile-pictures/<?php echo $auth->getCurrentUser()['profile_picture']; ?>" 
                     class="rounded-circle mb-3" width="80" height="80">
                <h6 class="mb-1"><?php echo $auth->getCurrentUser()['full_name']; ?></h6>
                <small class="text-muted">Administrator</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li>
                    <a href="courses.php">
                        <i class="fas fa-book"></i>
                        <span>Courses</span>
                    </a>
                </li>
                <li>
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Jobs</span>
                    </a>
                </li>
                <li>
                    <a href="payments.php">
                        <i class="fas fa-credit-card"></i>
                        <span>Payments</span>
                    </a>
                </li>
                <li class="active">
                    <a href="withdrawals.php">
                        <i class="fas fa-wallet"></i>
                        <span>Withdrawals</span>
                    </a>
                </li>
                <li>
                    <a href="reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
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
                        <h4 class="mb-0 ms-3">Manage Withdrawals</h4>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <!-- Withdrawal Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Withdrawals</div>
                                        <div class="h4 mb-0"><?php echo $stats['total']; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-wallet fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-warning border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Pending Amount</div>
                                        <div class="h4 mb-0">PKR <?php echo number_format($stats['pending_amount'], 2); ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-info border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Processing</div>
                                        <div class="h4 mb-0">PKR <?php echo number_format($stats['processing_amount'], 2); ?></div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-sync fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-success border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Completed</div>
                                        <div class="h4 mb-0">PKR <?php echo number_format($stats['completed_amount'], 2); ?></div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control" onchange="this.form.submit()">
                                    <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo $filter_status == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="rejected" <?php echo $filter_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 d-flex align-items-end">
                                <a href="withdrawals.php" class="btn btn-outline-secondary w-100">Reset Filters</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Withdrawals Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <?php echo ucfirst($filter_status); ?> Withdrawals
                            <?php if ($filter_status == 'pending'): ?>
                                <span class="badge bg-danger ms-2"><?php echo count($withdrawals); ?> Pending</span>
                            <?php endif; ?>
                        </h5>
                        <div class="d-flex gap-2">
                            <input type="text" class="form-control form-control-sm" placeholder="Search withdrawals..." id="searchInput">
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="withdrawalsTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Account Details</th>
                                        <th>Status</th>
                                        <th>Requested</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($withdrawals as $withdrawal): ?>
                                    <tr>
                                        <td><?php echo $withdrawal['id']; ?></td>
                                        <td>
                                            <div class="fw-bold"><?php echo $withdrawal['full_name']; ?></div>
                                            <small class="text-muted"><?php echo $withdrawal['email']; ?></small><br>
                                            <small class="badge bg-<?php echo $withdrawal['user_type'] == 'instructor' ? 'warning' : 'info'; ?>">
                                                <?php echo ucfirst($withdrawal['user_type']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="h5 text-success">PKR <?php echo number_format($withdrawal['amount'], 2); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo ucfirst($withdrawal['withdrawal_method']); ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $account_details = json_decode($withdrawal['account_details'], true);
                                            if ($account_details):
                                            ?>
                                                <small>
                                                    <?php if (isset($account_details['account_number'])): ?>
                                                        Acc#: <?php echo $account_details['account_number']; ?><br>
                                                    <?php endif; ?>
                                                    <?php if (isset($account_details['account_name'])): ?>
                                                        Name: <?php echo $account_details['account_name']; ?><br>
                                                    <?php endif; ?>
                                                    <?php if (isset($account_details['bank_name'])): ?>
                                                        Bank: <?php echo $account_details['bank_name']; ?>
                                                    <?php elseif (isset($account_details['phone_number'])): ?>
                                                        Phone: <?php echo $account_details['phone_number']; ?>
                                                    <?php endif; ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($withdrawal['status'] == 'pending'): ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php elseif ($withdrawal['status'] == 'processing'): ?>
                                                <span class="badge bg-info">Processing</span>
                                            <?php elseif ($withdrawal['status'] == 'completed'): ?>
                                                <span class="badge bg-success">Completed</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($withdrawal['requested_at'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" 
                                                        onclick="viewWithdrawal(<?php echo $withdrawal['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <?php if ($withdrawal['status'] == 'pending'): ?>
                                                    <button class="btn btn-outline-info" 
                                                            onclick="processWithdrawal(<?php echo $withdrawal['id']; ?>)">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="completeWithdrawal(<?php echo $withdrawal['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="rejectWithdrawal(<?php echo $withdrawal['id']; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($withdrawal['status'] == 'processing'): ?>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="completeWithdrawal(<?php echo $withdrawal['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-outline-danger" 
                                                        onclick="deleteWithdrawal(<?php echo $withdrawal['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#withdrawalsTable').DataTable({
            pageLength: 10,
            responsive: true
        });
        
        // Search functionality
        $('#searchInput').on('keyup', function() {
            $('#withdrawalsTable').DataTable().search(this.value).draw();
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function viewWithdrawal(id) {
        // Show withdrawal details in modal
        alert('View withdrawal details for ID: ' + id);
    }
    
    function processWithdrawal(id) {
        if (confirm('Mark this withdrawal as processing?')) {
            window.location.href = 'withdrawals.php?action=process&id=' + id;
        }
    }
    
    function completeWithdrawal(id) {
        if (confirm('Mark this withdrawal as completed?')) {
            window.location.href = 'withdrawals.php?action=complete&id=' + id;
        }
    }
    
    function rejectWithdrawal(id) {
        if (confirm('Reject this withdrawal? Amount will be returned to user.')) {
            window.location.href = 'withdrawals.php?action=reject&id=' + id;
        }
    }
    
    function deleteWithdrawal(id) {
        if (confirm('Delete this withdrawal record?')) {
            window.location.href = 'withdrawals.php?action=delete&id=' + id;
        }
    }
    </script>
</body>
</html>