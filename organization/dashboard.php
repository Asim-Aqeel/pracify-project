<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is organization
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'organization') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

// Get organization stats
$db = new Database();

// Total jobs posted
$db->query("SELECT COUNT(*) as total FROM jobs WHERE organization_id = :user_id");
$db->bind(':user_id', $user_id);
$total_jobs = $db->single()['total'];

// Total applications
$db->query("SELECT COUNT(*) as total FROM job_applications ja 
            JOIN jobs j ON ja.job_id = j.id 
            WHERE j.organization_id = :user_id");
$db->bind(':user_id', $user_id);
$total_applications = $db->single()['total'];

// Active jobs
$db->query("SELECT COUNT(*) as total FROM jobs WHERE organization_id = :user_id AND is_active = 1");
$db->bind(':user_id', $user_id);
$active_jobs = $db->single()['total'];

// Hired candidates
$db->query("SELECT COUNT(DISTINCT student_id) as total FROM job_applications ja 
            JOIN jobs j ON ja.job_id = j.id 
            WHERE j.organization_id = :user_id AND ja.application_status = 'accepted'");
$db->bind(':user_id', $user_id);
$hired_candidates = $db->single()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organization Dashboard - Pracify</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <!-- Organization Dashboard Layout -->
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
                <small class="text-muted">Organization</small>
            </div>
            
            <ul class="sidebar-menu">
                <li class="active">
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="post-job.php">
                        <i class="fas fa-plus-circle"></i>
                        <span>Post New Job</span>
                    </a>
                </li>
                <li>
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Manage Jobs</span>
                    </a>
                </li>
                <li>
                    <a href="applicants.php">
                        <i class="fas fa-users"></i>
                        <span>Applicants</span>
                        <span class="badge bg-danger ms-2" id="new-applicants">0</span>
                    </a>
                </li>
                <li>
                    <a href="candidates.php">
                        <i class="fas fa-user-check"></i>
                        <span>Candidates</span>
                    </a>
                </li>
                <li>
                    <a href="company-profile.php">
                        <i class="fas fa-building"></i>
                        <span>Company Profile</span>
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
                        <h4 class="mb-0 ms-3">Organization Dashboard</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <!-- Post Job Button -->
                        <a href="post-job.php" class="btn btn-primary me-3">
                            <i class="fas fa-plus me-2"></i>Post New Job
                        </a>
                        
                        <!-- Notifications -->
                        <div class="dropdown">
                            <button class="btn btn-link text-dark dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown">
                                <i class="fas fa-bell fa-lg"></i>
                                <span class="badge bg-danger" id="notification-count">0</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end" style="width: 350px;">
                                <div class="dropdown-header bg-primary text-white">
                                    <h6 class="mb-0">Notifications</h6>
                                </div>
                                <div class="notification-list" style="max-height: 400px; overflow-y: auto;">
                                    <!-- Notifications loaded via AJAX -->
                                </div>
                                <div class="dropdown-footer text-center p-2">
                                    <a href="notifications.php" class="text-decoration-none">View All</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Welcome Card -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h3 class="card-title">Welcome, <?php echo $user['full_name']; ?>!</h3>
                                        <p class="card-text">Find the best talent for your organization.</p>
                                        <a href="post-job.php" class="btn btn-light">
                                            <i class="fas fa-plus me-2"></i>Post New Job
                                        </a>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <i class="fas fa-building fa-5x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-primary border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-primary mb-1">Total Jobs Posted</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo $total_jobs; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-briefcase fa-2x text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-success border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-success mb-1">Total Applications</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo $total_applications; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file-alt fa-2x text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-warning border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-warning mb-1">Active Jobs</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo $active_jobs; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-bell fa-2x text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-info border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-info mb-1">Hired Candidates</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo $hired_candidates; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-user-check fa-2x text-info"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="post-job.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-plus-circle fa-2x text-primary mb-2"></i>
                                                <h6>Post New Job</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="applicants.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-users fa-2x text-success mb-2"></i>
                                                <h6>View Applicants</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="candidates.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-search fa-2x text-warning mb-2"></i>
                                                <h6>Search Candidates</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="company-profile.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-edit fa-2x text-info mb-2"></i>
                                                <h6>Edit Profile</h6>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Jobs & Applications -->
                <div class="row">
                    <!-- Recent Jobs -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Jobs</h5>
                                <a href="jobs.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Job Title</th>
                                                <th>Applications</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $db->query("SELECT j.*, COUNT(ja.id) as application_count 
                                                       FROM jobs j 
                                                       LEFT JOIN job_applications ja ON j.id = ja.job_id 
                                                       WHERE j.organization_id = :user_id 
                                                       GROUP BY j.id 
                                                       ORDER BY j.created_at DESC 
                                                       LIMIT 5");
                                            $db->bind(':user_id', $user_id);
                                            $recent_jobs = $db->resultSet();
                                            
                                            foreach ($recent_jobs as $job):
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold"><?php echo htmlspecialchars(substr($job['title'], 0, 30)); ?>...</div>
                                                    <small class="text-muted"><?php echo $job['job_type']; ?> • <?php echo $job['location']; ?></small>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary"><?php echo $job['application_count']; ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($job['is_active']): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Closed</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="job-applicants.php?id=<?php echo $job['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Applications -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Applications</h5>
                                <a href="applicants.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div id="recent-applications">
                                    <!-- Loaded via AJAX -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Upcoming Interviews -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Upcoming Interviews</h5>
                            </div>
                            <div class="card-body">
                                <div id="upcoming-interviews">
                                    <!-- Loaded via AJAX -->
                                </div>
                            </div>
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
    
    <script>
    $(document).ready(function() {
        // Load recent applications
        $.ajax({
            url: '../ajax/organization/recent-applications.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#recent-applications').html(response);
            }
        });
        
        // Load upcoming interviews
        $.ajax({
            url: '../ajax/organization/upcoming-interviews.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#upcoming-interviews').html(response);
            }
        });
        
        // Load notifications
        loadNotifications();
        
        // Load new applicants count
        loadNewApplicantsCount();
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
        
        // Auto refresh every 30 seconds
        setInterval(function() {
            loadNotifications();
            loadNewApplicantsCount();
        }, 30000);
    });
    
    function loadNotifications() {
        $.ajax({
            url: '../ajax/load-notifications.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('.notification-list').html(response);
                
                // Update notification count
                $.ajax({
                    url: '../ajax/count-unread-notifications.php',
                    method: 'GET',
                    data: {user_id: <?php echo $user_id; ?>},
                    success: function(count) {
                        $('#notification-count').text(count);
                    }
                });
            }
        });
    }
    
    function loadNewApplicantsCount() {
        $.ajax({
            url: '../ajax/organization/new-applicants-count.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(count) {
                $('#new-applicants').text(count);
            }
        });
    }
    </script>
</body>
</html>