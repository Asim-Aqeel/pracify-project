<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is admin
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();

// Get system stats
$db = new Database();

// Total users
$db->query("SELECT COUNT(*) as total, user_type FROM users GROUP BY user_type");
$user_stats = $db->resultSet();

// Total courses
$db->query("SELECT COUNT(*) as total FROM courses");
$total_courses = $db->single()['total'];

// Total enrollments
$db->query("SELECT COUNT(*) as total FROM enrollments");
$total_enrollments = $db->single()['total'];

// Total jobs
$db->query("SELECT COUNT(*) as total FROM jobs");
$total_jobs = $db->single()['total'];

// Total revenue
$db->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'");
$total_revenue = $db->single()['total'] ?: 0;

// Pending withdrawals
$db->query("SELECT SUM(amount) as total FROM withdrawals WHERE status = 'pending'");
$pending_withdrawals = $db->single()['total'] ?: 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Pracify</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <img src="../uploads/profile-pictures/<?php echo $user['profile_picture']; ?>" 
                     class="rounded-circle mb-3" width="80" height="80">
                <h6 class="mb-1"><?php echo $user['full_name']; ?></h6>
                <small class="text-muted">Administrator</small>
            </div>
            
            <ul class="sidebar-menu">
                <li class="active">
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
                <li>
                    <a href="withdrawals.php">
                        <i class="fas fa-wallet"></i>
                        <span>Withdrawals</span>
                        <span class="badge bg-danger ms-2" id="pending-withdrawals">0</span>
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
                        <h4 class="mb-0 ms-3">Admin Dashboard</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <!-- System Time -->
                        <div class="me-4">
                            <small class="text-muted">Server Time</small>
                            <div class="fw-bold" id="server-time"></div>
                        </div>
                        
                        <!-- Notifications -->
                        <div class="dropdown">
                            <button class="btn btn-link text-dark dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown">
                                <i class="fas fa-bell fa-lg"></i>
                                <span class="badge bg-danger" id="admin-notification-count">0</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end" style="width: 400px;">
                                <div class="dropdown-header bg-primary text-white">
                                    <h6 class="mb-0">System Notifications</h6>
                                </div>
                                <div class="notification-list" style="max-height: 400px; overflow-y: auto;">
                                    <!-- Notifications loaded via AJAX -->
                                </div>
                                <div class="dropdown-footer text-center p-2">
                                    <a href="system-notifications.php" class="text-decoration-none">View All</a>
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
                                        <h3 class="card-title">System Overview</h3>
                                        <p class="card-text">Welcome to Pracify Admin Panel</p>
                                        <div class="d-flex gap-2">
                                            <a href="reports.php" class="btn btn-light">View Reports</a>
                                            <a href="settings.php" class="btn btn-outline-light">System Settings</a>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <i class="fas fa-cogs fa-5x opacity-50"></i>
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
                                        <div class="text-xs fw-bold text-primary mb-1">Total Users</div>
                                        <div class="h5 mb-0 fw-bold">
                                            <?php
                                            $total_users = 0;
                                            foreach ($user_stats as $stat) {
                                                $total_users += $stat['total'];
                                            }
                                            echo number_format($total_users);
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-primary"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <?php foreach ($user_stats as $stat): ?>
                                    <small class="text-muted me-2">
                                        <?php echo ucfirst($stat['user_type']); ?>: <?php echo $stat['total']; ?>
                                    </small>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-success border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-success mb-1">Total Courses</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo number_format($total_courses); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-book fa-2x text-success"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <?php
                                    $db->query("SELECT COUNT(*) as published FROM courses WHERE is_published = 1");
                                    $published = $db->single()['published'];
                                    ?>
                                    <small class="text-muted">Published: <?php echo $published; ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-warning border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-warning mb-1">Total Revenue</div>
                                        <div class="h5 mb-0 fw-bold">PKR <?php echo number_format($total_revenue, 2); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-money-bill-wave fa-2x text-warning"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">Today: PKR 0</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-danger border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-danger mb-1">Pending Withdrawals</div>
                                        <div class="h5 mb-0 fw-bold">PKR <?php echo number_format($pending_withdrawals, 2); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <a href="withdrawals.php" class="text-decoration-none small">Review Now</a>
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
                                    <div class="col-md-2 col-6 mb-3">
                                        <a href="users.php?action=add" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-user-plus fa-2x text-primary mb-2"></i>
                                                <h6>Add User</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-6 mb-3">
                                        <a href="courses.php?action=review" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                                <h6>Review Courses</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-6 mb-3">
                                        <a href="withdrawals.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-wallet fa-2x text-warning mb-2"></i>
                                                <h6>Process Withdrawals</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-6 mb-3">
                                        <a href="reports.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-chart-bar fa-2x text-info mb-2"></i>
                                                <h6>Generate Reports</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-6 mb-3">
                                        <a href="settings.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-cog fa-2x text-secondary mb-2"></i>
                                                <h6>System Settings</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-6 mb-3">
                                        <a href="backup.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-database fa-2x text-dark mb-2"></i>
                                                <h6>Backup Database</h6>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts -->
                <div class="row mb-4">
                    <!-- User Growth Chart -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">User Growth</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="userGrowthChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Revenue Chart -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Revenue Overview</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activity -->
                <div class="row">
                    <!-- Recent Users -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Users</h5>
                                <a href="users.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Type</th>
                                                <th>Joined</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
                                            $recent_users = $db->resultSet();
                                            
                                            foreach ($recent_users as $user):
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="../uploads/profile-pictures/<?php echo $user['profile_picture']; ?>" 
                                                             class="rounded-circle me-2" width="40" height="40">
                                                        <div>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                                            <small class="text-muted"><?php echo $user['email']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo ucfirst($user['user_type']); ?></span>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M d, Y', strtotime($user['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($user['status'] == 'active'): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger"><?php echo ucfirst($user['status']); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- System Logs -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">System Logs</h5>
                            </div>
                            <div class="card-body">
                                <div id="system-logs">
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
        // Update server time
        updateServerTime();
        setInterval(updateServerTime, 1000);
        
        // Load charts
        loadCharts();
        
        // Load system logs
        loadSystemLogs();
        
        // Load notifications
        loadNotifications();
        
        // Load pending withdrawals count
        loadPendingWithdrawals();
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function updateServerTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
            hour12: true, 
            hour: '2-digit', 
            minute: '2-digit',
            second: '2-digit'
        });
        $('#server-time').text(timeString);
    }
    
    function loadCharts() {
        // User Growth Chart
        $.ajax({
            url: '../ajax/admin/user-growth-data.php',
            method: 'GET',
            success: function(data) {
                if (data.success) {
                    renderUserGrowthChart(data.labels, data.counts);
                }
            }
        });
        
        // Revenue Chart
        $.ajax({
            url: '../ajax/admin/revenue-data.php',
            method: 'GET',
            success: function(data) {
                if (data.success) {
                    renderRevenueChart(data.labels, data.revenue);
                }
            }
        });
    }
    
    function renderUserGrowthChart(labels, counts) {
        const ctx = document.getElementById('userGrowthChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'New Users',
                    data: counts,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    function renderRevenueChart(labels, revenue) {
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Revenue (PKR)',
                    data: revenue,
                    backgroundColor: '#2ecc71',
                    borderColor: '#27ae60',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'PKR ' + value;
                            }
                        }
                    }
                }
            }
        });
    }
    
    function loadSystemLogs() {
        $.ajax({
            url: '../ajax/admin/system-logs.php',
            method: 'GET',
            success: function(response) {
                $('#system-logs').html(response);
            }
        });
    }
    
    function loadNotifications() {
        $.ajax({
            url: '../ajax/admin/notifications.php',
            method: 'GET',
            success: function(response) {
                $('.notification-list').html(response);
                
                // Update notification count
                $.ajax({
                    url: '../ajax/admin/notification-count.php',
                    method: 'GET',
                    success: function(count) {
                        $('#admin-notification-count').text(count);
                    }
                });
            }
        });
    }
    
    function loadPendingWithdrawals() {
        $.ajax({
            url: '../ajax/admin/pending-withdrawals-count.php',
            method: 'GET',
            success: function(count) {
                $('#pending-withdrawals').text(count);
            }
        });
    }
    </script>
</body>
</html>