<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Check if user is instructor
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'instructor') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

// Get analytics data
$db = new Database();

// Overall stats
$db->query("SELECT COUNT(*) as total_courses, 
                   SUM(total_students) as total_students,
                   AVG(avg_rating) as avg_rating
            FROM courses 
            WHERE instructor_id = :user_id AND is_published = 1");
$db->bind(':user_id', $user_id);
$overall_stats = $db->single();

// Monthly earnings
$db->query("SELECT MONTH(earned_at) as month, 
                   YEAR(earned_at) as year,
                   SUM(net_amount) as earnings
            FROM instructor_earnings 
            WHERE instructor_id = :user_id 
            AND status IN ('available', 'withdrawn')
            AND earned_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY YEAR(earned_at), MONTH(earned_at)
            ORDER BY year, month");
$db->bind(':user_id', $user_id);
$monthly_earnings = $db->resultSet();

// Top performing courses
$db->query("SELECT c.*, 
                   COUNT(e.id) as enrollments,
                   SUM(ie.net_amount) as revenue
            FROM courses c
            LEFT JOIN enrollments e ON c.id = e.course_id
            LEFT JOIN instructor_earnings ie ON c.id = ie.course_id
            WHERE c.instructor_id = :user_id
            GROUP BY c.id
            ORDER BY enrollments DESC
            LIMIT 5");
$db->bind(':user_id', $user_id);
$top_courses = $db->resultSet();

// Student demographics
$db->query("SELECT u.country, COUNT(DISTINCT e.student_id) as student_count
            FROM enrollments e
            JOIN users u ON e.student_id = u.id
            JOIN courses c ON e.course_id = c.id
            WHERE c.instructor_id = :user_id
            AND u.country IS NOT NULL
            GROUP BY u.country
            ORDER BY student_count DESC
            LIMIT 10");
$db->bind(':user_id', $user_id);
$student_demographics = $db->resultSet();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Instructor Dashboard</title>
    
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
                <li>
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
                <li class="active">
                    <a href="analytics.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Analytics</span>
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
                        <h4 class="mb-0 ms-3">Analytics Dashboard</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <!-- Date Range Selector -->
                        <div class="dropdown me-3">
                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown">
                                <i class="fas fa-calendar me-2"></i>
                                <span id="dateRangeText">Last 30 Days</span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="changeDateRange('7')">Last 7 Days</a></li>
                                <li><a class="dropdown-item" href="#" onclick="changeDateRange('30')">Last 30 Days</a></li>
                                <li><a class="dropdown-item" href="#" onclick="changeDateRange('90')">Last 90 Days</a></li>
                                <li><a class="dropdown-item" href="#" onclick="changeDateRange('365')">Last 12 Months</a></li>
                                <li><a class="dropdown-item" href="#" onclick="changeDateRange('all')">All Time</a></li>
                            </ul>
                        </div>
                        
                        <!-- Export Button -->
                        <button class="btn btn-primary" onclick="exportAnalytics()">
                            <i class="fas fa-download me-2"></i>Export Report
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-primary border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-primary mb-1">Total Courses</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo $overall_stats['total_courses']; ?></div>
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
                                        <div class="text-xs fw-bold text-success mb-1">Total Students</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo $overall_stats['total_students'] ?: '0'; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-success"></i>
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
                                        <div class="text-xs fw-bold text-warning mb-1">Average Rating</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo number_format($overall_stats['avg_rating'], 1); ?>/5.0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-star fa-2x text-warning"></i>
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
                                        <div class="text-xs fw-bold text-info mb-1">Completion Rate</div>
                                        <div class="h5 mb-0 fw-bold"><?php 
                                            $db->query("SELECT 
                                                ROUND((SUM(CASE WHEN e.status = 'completed' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as completion_rate
                                                FROM enrollments e
                                                JOIN courses c ON e.course_id = c.id
                                                WHERE c.instructor_id = :user_id");
                                            $db->bind(':user_id', $user_id);
                                            $completion = $db->single();
                                            echo $completion['completion_rate'] ?: '0';
                                        ?>%</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-chart-line fa-2x text-info"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="row mb-4">
                    <!-- Revenue Chart -->
                    <div class="col-lg-8 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Earnings Overview</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Demographics -->
                    <div class="col-lg-4 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Student Geography</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="demographicsChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Top Courses -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Top Performing Courses</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Course</th>
                                                <th>Enrollments</th>
                                                <th>Revenue</th>
                                                <th>Rating</th>
                                                <th>Completion</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($top_courses as $course): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                                             class="rounded me-2" width="40" height="40">
                                                        <div>
                                                            <div class="fw-bold small"><?php echo htmlspecialchars($course['title']); ?></div>
                                                            <small class="text-muted"><?php echo ucfirst($course['level']); ?> Level</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo $course['enrollments']; ?></td>
                                                <td class="text-success">PKR <?php echo number_format($course['revenue'] ?: 0, 2); ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-star text-warning me-1"></i>
                                                        <span><?php echo number_format($course['avg_rating'], 1); ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $db->query("SELECT ROUND((SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as rate FROM enrollments WHERE course_id = :course_id");
                                                    $db->bind(':course_id', $course['id']);
                                                    $completion = $db->single();
                                                    ?>
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar bg-success" style="width: <?php echo $completion['rate'] ?: 0; ?>%"></div>
                                                    </div>
                                                    <small><?php echo $completion['rate'] ?: 0; ?>%</small>
                                                </td>
                                                <td>
                                                    <a href="course-analytics.php?id=<?php echo $course['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-chart-line"></i>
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
                </div>
                
                <!-- Detailed Analytics -->
                <div class="row">
                    <!-- Engagement Metrics -->
                    <div class="col-md-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Engagement Metrics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6 mb-3">
                                        <div class="display-6 fw-bold text-primary"><?php 
                                            $db->query("SELECT AVG(progress_percentage) as avg_progress FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.instructor_id = :user_id");
                                            $db->bind(':user_id', $user_id);
                                            $progress = $db->single();
                                            echo round($progress['avg_progress'] ?: 0, 1);
                                        ?>%</div>
                                        <small class="text-muted">Avg. Progress</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="display-6 fw-bold text-success"><?php 
                                            $db->query("SELECT COUNT(DISTINCT student_id) as active_students FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.instructor_id = :user_id AND e.last_accessed >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
                                            $db->bind(':user_id', $user_id);
                                            $active = $db->single();
                                            echo $active['active_students'] ?: '0';
                                        ?></div>
                                        <small class="text-muted">Active Students (7d)</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="display-6 fw-bold text-warning"><?php 
                                            $db->query("SELECT COUNT(*) as reviews FROM reviews r JOIN courses c ON r.course_id = c.id WHERE c.instructor_id = :user_id");
                                            $db->bind(':user_id', $user_id);
                                            $reviews = $db->single();
                                            echo $reviews['reviews'] ?: '0';
                                        ?></div>
                                        <small class="text-muted">Total Reviews</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="display-6 fw-bold text-info"><?php 
                                            $db->query("SELECT ROUND(AVG(rating), 1) as avg_review FROM reviews r JOIN courses c ON r.course_id = c.id WHERE c.instructor_id = :user_id");
                                            $db->bind(':user_id', $user_id);
                                            $avg_review = $db->single();
                                            echo $avg_review['avg_review'] ?: '0';
                                        ?></div>
                                        <small class="text-muted">Avg. Review</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Traffic Sources -->
                    <div class="col-md-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Traffic Sources</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="trafficChart" height="200"></canvas>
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
        // Load revenue chart
        loadRevenueChart();
        
        // Load demographics chart
        loadDemographicsChart();
        
        // Load traffic chart
        loadTrafficChart();
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function loadRevenueChart() {
        $.ajax({
            url: '../ajax/instructor/revenue-data.php',
            method: 'GET',
            data: { user_id: <?php echo $user_id; ?> },
            success: function(data) {
                if (data.success) {
                    renderRevenueChart(data.labels, data.earnings);
                }
            }
        });
    }
    
    function loadDemographicsChart() {
        const ctx = document.getElementById('demographicsChart').getContext('2d');
        const data = {
            labels: [<?php echo implode(',', array_map(function($d) { return "'" . $d['country'] . "'"; }, $student_demographics)); ?>],
            datasets: [{
                data: [<?php echo implode(',', array_column($student_demographics, 'student_count')); ?>],
                backgroundColor: [
                    '#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6',
                    '#1abc9c', '#d35400', '#34495e', '#16a085', '#8e44ad'
                ]
            }]
        };
        
        new Chart(ctx, {
            type: 'doughnut',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    function loadTrafficChart() {
        $.ajax({
            url: '../ajax/instructor/traffic-data.php',
            method: 'GET',
            data: { user_id: <?php echo $user_id; ?> },
            success: function(data) {
                if (data.success) {
                    renderTrafficChart(data.labels, data.data);
                }
            }
        });
    }
    
    function renderRevenueChart(labels, earnings) {
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Earnings (PKR)',
                    data: earnings,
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
    
    function renderTrafficChart(labels, data) {
        const ctx = document.getElementById('trafficChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Visitors',
                    data: data,
                    backgroundColor: '#2ecc71'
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
    
    function changeDateRange(days) {
        // Update the date range text
        const texts = {
            '7': 'Last 7 Days',
            '30': 'Last 30 Days',
            '90': 'Last 90 Days',
            '365': 'Last 12 Months',
            'all': 'All Time'
        };
        $('#dateRangeText').text(texts[days]);
        
        // Reload charts with new date range
        loadRevenueChart();
        loadTrafficChart();
    }
    
    function exportAnalytics() {
        window.location.href = '../ajax/instructor/export-analytics.php?user_id=<?php echo $user_id; ?>';
    }
    </script>
</body>
</html>