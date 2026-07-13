<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is student
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Pracify</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <!-- Student Dashboard Layout -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="dashboard-main">
            <!-- Top Navigation -->
            <?php include 'includes/topbar.php'; ?>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Welcome Card -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h3 class="card-title">Welcome back, <?php echo $user['full_name']; ?>!</h3>
                                        <p class="card-text">Continue your learning journey and explore new opportunities.</p>
                                        <a href="courses.php" class="btn btn-light">Browse Courses</a>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" 
                                             class="img-fluid rounded" style="max-height: 150px;">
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
                                        <div class="text-xs fw-bold text-primary mb-1">Enrolled Courses</div>
                                        <div class="h5 mb-0 fw-bold" id="enrolled-count">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-book fa-2x text-primary"></i>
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
                                        <div class="text-xs fw-bold text-success mb-1">Completed Courses</div>
                                        <div class="h5 mb-0 fw-bold" id="completed-count">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-check-circle fa-2x text-success"></i>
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
                                        <div class="text-xs fw-bold text-warning mb-1">Job Applications</div>
                                        <div class="h5 mb-0 fw-bold" id="applications-count">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-briefcase fa-2x text-warning"></i>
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
                                        <div class="text-xs fw-bold text-info mb-1">Referral Earnings</div>
                                        <div class="h5 mb-0 fw-bold">PKR <span id="referral-earnings">0</span></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-money-bill-wave fa-2x text-info"></i>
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
                                        <a href="courses.php?action=enroll" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-plus-circle fa-2x text-primary mb-2"></i>
                                                <h6>Enroll in Course</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="jobs.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-search fa-2x text-success mb-2"></i>
                                                <h6>Find Jobs</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="network.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-user-plus fa-2x text-warning mb-2"></i>
                                                <h6>Connect with People</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="referrals.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-share-alt fa-2x text-info mb-2"></i>
                                                <h6>Refer & Earn</h6>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Continue Learning -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Continue Learning</h5>
                                <a href="enrollments.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body" id="continue-learning">
                                <!-- Courses loaded via AJAX -->
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Job Applications -->
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Recent Job Applications</h5>
                            </div>
                            <div class="card-body" id="recent-applications">
                                <!-- Applications loaded via AJAX -->
                            </div>
                        </div>
                    </div>
                    
                    <!-- Upcoming Deadlines -->
                    <div class="col-md-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Upcoming Deadlines</h5>
                            </div>
                            <div class="card-body" id="upcoming-deadlines">
                                <!-- Deadlines loaded via AJAX -->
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
    <!-- Custom JS -->
    <script src="../js/dashboard.js"></script>
    
    <script>
    $(document).ready(function() {
        // Load dashboard data
        loadDashboardData();
        
        // Load continue learning courses
        $.ajax({
            url: '../ajax/student/continue-learning.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#continue-learning').html(response);
            }
        });
        
        // Load recent applications
        $.ajax({
            url: '../ajax/student/recent-applications.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#recent-applications').html(response);
            }
        });
        
        // Load upcoming deadlines
        $.ajax({
            url: '../ajax/student/upcoming-deadlines.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#upcoming-deadlines').html(response);
            }
        });
        
        // Load notifications
        loadNotifications();
        
        // Toggle sidebar on mobile
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
        
        // Auto refresh notifications every 30 seconds
        setInterval(loadNotifications, 30000);
    });
    
    function loadDashboardData() {
        $.ajax({
            url: '../ajax/student/dashboard-stats.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(data) {
                if (data.success) {
                    $('#enrolled-count').text(data.enrolled_courses);
                    $('#completed-count').text(data.completed_courses);
                    $('#applications-count').text(data.job_applications);
                    $('#referral-earnings').text(data.referral_earnings);
                }
            }
        });
    }
    
    function loadNotifications() {
        $.ajax({
            url: '../ajax/load-notifications.php',
            method: 'GET',
            success: function(response) {
                $('.notification-list').html(response);
                
                // Update badge count
                $.ajax({
                    url: '../ajax/count-unread-notifications.php',
                    method: 'GET',
                    success: function(count) {
                        $('#notification-badge').text(count);
                    }
                });
            }
        });
    }
    </script>
</body>
</html>