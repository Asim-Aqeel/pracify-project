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

// Handle user actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'delete':
            if (isset($_GET['id'])) {
                $db->query("DELETE FROM users WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'User deleted successfully';
            }
            break;
            
        case 'suspend':
            if (isset($_GET['id'])) {
                $db->query("UPDATE users SET status = 'suspended' WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'User suspended successfully';
            }
            break;
            
        case 'activate':
            if (isset($_GET['id'])) {
                $db->query("UPDATE users SET status = 'active' WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'User activated successfully';
            }
            break;
    }
    header('Location: users.php');
    exit();
}

// Get all users with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total users
$db->query("SELECT COUNT(*) as total FROM users");
$total_users = $db->single()['total'];
$total_pages = ceil($total_users / $limit);

// Get users
$db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$db->bind(':limit', $limit, PDO::PARAM_INT);
$db->bind(':offset', $offset, PDO::PARAM_INT);
$users = $db->resultSet();

// Get user statistics
$db->query("SELECT user_type, COUNT(*) as count FROM users GROUP BY user_type");
$user_stats = $db->resultSet();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
    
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
                <li class="active">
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
                <li>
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
                        <h4 class="mb-0 ms-3">Manage Users</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="users.php?action=add" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Add User
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <!-- User Stats -->
                <div class="row mb-4">
                    <?php foreach($user_stats as $stat): ?>
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small"><?php echo ucfirst($stat['user_type']); ?>s</div>
                                        <div class="h4 mb-0"><?php echo $stat['count']; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- User Management -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">All Users</h5>
                        <div class="d-flex gap-2">
                            <input type="text" class="form-control form-control-sm" placeholder="Search users..." id="searchInput">
                            <button class="btn btn-sm btn-outline-primary" onclick="exportUsers()">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="usersTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="../uploads/profile-pictures/<?php echo $user['profile_picture'] ?: 'default.jpg'; ?>" 
                                                     class="rounded-circle me-2" width="40" height="40">
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                                    <small class="text-muted">@<?php echo $user['username']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo $user['email']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['user_type'] == 'admin' ? 'danger' : ($user['user_type'] == 'instructor' ? 'warning' : ($user['user_type'] == 'organization' ? 'info' : 'primary')); ?>">
                                                <?php echo ucfirst($user['user_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['status'] == 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php elseif ($user['status'] == 'suspended'): ?>
                                                <span class="badge bg-danger">Suspended</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" 
                                                        onclick="viewUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-outline-warning" 
                                                        onclick="editUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($user['status'] == 'active'): ?>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="suspendUser(<?php echo $user['id']; ?>)">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="activateUser(<?php echo $user['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-danger" 
                                                        onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page == 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                                </li>
                                
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page == $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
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
        $('#usersTable').DataTable({
            pageLength: 10,
            responsive: true
        });
        
        // Search functionality
        $('#searchInput').on('keyup', function() {
            $('#usersTable').DataTable().search(this.value).draw();
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function viewUser(userId) {
        window.location.href = 'user-detail.php?id=' + userId;
    }
    
    function editUser(userId) {
        window.location.href = 'edit-user.php?id=' + userId;
    }
    
    function suspendUser(userId) {
        if (confirm('Are you sure you want to suspend this user?')) {
            window.location.href = 'users.php?action=suspend&id=' + userId;
        }
    }
    
    function activateUser(userId) {
        if (confirm('Are you sure you want to activate this user?')) {
            window.location.href = 'users.php?action=activate&id=' + userId;
        }
    }
    
    function deleteUser(userId) {
        if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
            window.location.href = 'users.php?action=delete&id=' + userId;
        }
    }
    
    function exportUsers() {
        // In a real application, this would generate and download a CSV/Excel file
        alert('Export feature would generate a CSV file in a real application');
    }
    </script>
</body>
</html>