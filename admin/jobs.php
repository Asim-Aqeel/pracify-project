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

// Handle job actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'delete':
            if (isset($_GET['id'])) {
                $db->query("DELETE FROM jobs WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Job deleted successfully';
            }
            break;
            
        case 'activate':
            if (isset($_GET['id'])) {
                $db->query("UPDATE jobs SET is_active = 1 WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Job activated successfully';
            }
            break;
            
        case 'deactivate':
            if (isset($_GET['id'])) {
                $db->query("UPDATE jobs SET is_active = 0 WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Job deactivated';
            }
            break;
    }
    header('Location: jobs.php');
    exit();
}

// Get all jobs with organization info
$db->query("SELECT j.*, u.full_name as company_name, u.email as company_email 
            FROM jobs j 
            JOIN users u ON j.organization_id = u.id 
            ORDER BY j.created_at DESC");
$jobs = $db->resultSet();

// Get job statistics
$db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive,
    SUM(applications_count) as total_applications
    FROM jobs");
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Jobs - Admin Dashboard</title>
    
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Manage Jobs</h4>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <!-- Job Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Jobs</div>
                                        <div class="h4 mb-0"><?php echo $stats['total']; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-briefcase fa-2x"></i>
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
                                        <div class="text-muted small">Active Jobs</div>
                                        <div class="h4 mb-0"><?php echo $stats['active']; ?></div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-check-circle fa-2x"></i>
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
                                        <div class="text-muted small">Inactive Jobs</div>
                                        <div class="h4 mb-0"><?php echo $stats['inactive']; ?></div>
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
                                        <div class="text-muted small">Total Applications</div>
                                        <div class="h4 mb-0"><?php echo $stats['total_applications']; ?></div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-file-alt fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Jobs Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">All Job Postings</h5>
                        <div class="d-flex gap-2">
                            <input type="text" class="form-control form-control-sm" placeholder="Search jobs..." id="searchInput">
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="jobsTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Job Title</th>
                                        <th>Company</th>
                                        <th>Type</th>
                                        <th>Location</th>
                                        <th>Applications</th>
                                        <th>Status</th>
                                        <th>Posted</th>
                                        <th>Deadline</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($jobs as $job): ?>
                                    <tr>
                                        <td><?php echo $job['id']; ?></td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars(substr($job['title'], 0, 40)); ?>...</div>
                                            <small class="text-muted">PKR <?php echo number_format($job['salary_range_min']); ?> - <?php echo number_format($job['salary_range_max']); ?></small>
                                        </td>
                                        <td><?php echo $job['company_name']; ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $job['job_type']; ?></span>
                                        </td>
                                        <td><?php echo $job['location']; ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $job['applications_count']; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($job['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($job['created_at'])); ?></td>
                                        <td>
                                            <?php if ($job['application_deadline']): ?>
                                                <?php echo date('M d, Y', strtotime($job['application_deadline'])); ?>
                                                <?php if (strtotime($job['application_deadline']) < time()): ?>
                                                    <span class="badge bg-danger ms-1">Expired</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">No deadline</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="../job-detail.php?id=<?php echo $job['id']; ?>" 
                                                   class="btn btn-outline-primary" target="_blank">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($job['is_active']): ?>
                                                    <button class="btn btn-outline-warning" 
                                                            onclick="deactivateJob(<?php echo $job['id']; ?>)">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="activateJob(<?php echo $job['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-outline-danger" 
                                                        onclick="deleteJob(<?php echo $job['id']; ?>)">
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
        $('#jobsTable').DataTable({
            pageLength: 10,
            responsive: true
        });
        
        // Search functionality
        $('#searchInput').on('keyup', function() {
            $('#jobsTable').DataTable().search(this.value).draw();
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function activateJob(jobId) {
        if (confirm('Are you sure you want to activate this job?')) {
            window.location.href = 'jobs.php?action=activate&id=' + jobId;
        }
    }
    
    function deactivateJob(jobId) {
        if (confirm('Are you sure you want to deactivate this job?')) {
            window.location.href = 'jobs.php?action=deactivate&id=' + jobId;
        }
    }
    
    function deleteJob(jobId) {
        if (confirm('Are you sure you want to delete this job? This action cannot be undone.')) {
            window.location.href = 'jobs.php?action=delete&id=' + jobId;
        }
    }
    </script>
</body>
</html>