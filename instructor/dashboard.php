<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is instructor
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'instructor') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

// Get instructor stats
$db = new Database();

// Total courses
$db->query("SELECT COUNT(*) as total FROM courses WHERE instructor_id = :user_id");
$db->bind(':user_id', $user_id);
$total_courses = $db->single()['total'];

// Total students
$db->query("SELECT SUM(total_students) as total FROM courses WHERE instructor_id = :user_id");
$db->bind(':user_id', $user_id);
$total_students = $db->single()['total'] ?: 0;

// Total earnings
$db->query("SELECT SUM(net_amount) as total FROM instructor_earnings WHERE instructor_id = :user_id AND status = 'available'");
$db->bind(':user_id', $user_id);
$total_earnings = $db->single()['total'] ?: 0;

// Pending earnings
$db->query("SELECT SUM(net_amount) as total FROM instructor_earnings WHERE instructor_id = :user_id AND status = 'pending'");
$db->bind(':user_id', $user_id);
$pending_earnings = $db->single()['total'] ?: 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Dashboard - Pracify</title>
    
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Instructor Dashboard</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <!-- Quick Stats -->
                        <div class="me-4">
                            <small class="text-muted">Available Balance</small>
                            <div class="fw-bold">PKR <?php echo number_format($user['balance'], 2); ?></div>
                        </div>
                        
                        <!-- Create Course Button -->
                        <a href="create-course.php" class="btn btn-primary me-3">
                            <i class="fas fa-plus me-2"></i>Create Course
                        </a>
                        
                        <!-- Notifications -->
                        <div class="dropdown">
                            <button class="btn btn-link text-dark dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown">
                                <i class="fas fa-bell fa-lg"></i>
                                <span class="badge bg-danger"><?php echo getUnreadNotificationCount($user_id); ?></span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <div class="dropdown-header">Notifications</div>
                                <?php
                                $db->query("SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 5");
                                $db->bind(':user_id', $user_id);
                                $notifications = $db->resultSet();
                                
                                foreach ($notifications as $notification):
                                ?>
                                <a class="dropdown-item" href="#">
                                    <div class="small <?php echo $notification['is_read'] ? '' : 'fw-bold'; ?>">
                                        <?php echo htmlspecialchars($notification['message']); ?>
                                    </div>
                                    <small class="text-muted"><?php echo timeAgo($notification['created_at']); ?></small>
                                </a>
                                <?php endforeach; ?>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-center" href="notifications.php">
                                    View All Notifications
                                </a>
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
                                        <p class="card-text">Share your knowledge and earn with Pracify.</p>
                                        <a href="create-course.php" class="btn btn-light">Create New Course</a>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <i class="fas fa-chalkboard-teacher fa-5x opacity-50"></i>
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
                                        <div class="text-xs fw-bold text-primary mb-1">Total Courses</div>
                                        <div class="h5 mb-0 fw-bold"><?php echo $total_courses; ?></div>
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
                                        <div class="h5 mb-0 fw-bold"><?php echo number_format($total_students); ?></div>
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
                                        <div class="text-xs fw-bold text-warning mb-1">Total Earnings</div>
                                        <div class="h5 mb-0 fw-bold">PKR <?php echo number_format($total_earnings, 2); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-money-bill-wave fa-2x text-warning"></i>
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
                                        <div class="text-xs fw-bold text-info mb-1">Pending Earnings</div>
                                        <div class="h5 mb-0 fw-bold">PKR <?php echo number_format($pending_earnings, 2); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x text-info"></i>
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
                                        <a href="create-course.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-plus-circle fa-2x text-primary mb-2"></i>
                                                <h6>Create Course</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="earnings.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-chart-line fa-2x text-success mb-2"></i>
                                                <h6>View Earnings</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="withdrawals.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-wallet fa-2x text-warning mb-2"></i>
                                                <h6>Request Withdrawal</h6>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6 mb-3">
                                        <a href="analytics.php" class="text-decoration-none">
                                            <div class="card border-0 shadow-sm text-center p-3">
                                                <i class="fas fa-chart-bar fa-2x text-info mb-2"></i>
                                                <h6>View Analytics</h6>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Courses & Earnings Chart -->
                <div class="row">
                    <!-- Recent Courses -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Courses</h5>
                                <a href="my-courses.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Course</th>
                                                <th>Students</th>
                                                <th>Earnings</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $db->query("SELECT c.*, COUNT(e.id) as total_enrollments 
                                                       FROM courses c 
                                                       LEFT JOIN enrollments e ON c.id = e.course_id 
                                                       WHERE c.instructor_id = :user_id 
                                                       GROUP BY c.id 
                                                       ORDER BY c.created_at DESC 
                                                       LIMIT 5");
                                            $db->bind(':user_id', $user_id);
                                            $recent_courses = $db->resultSet();
                                            
                                            foreach ($recent_courses as $course):
                                                // Calculate earnings for this course
                                                $db->query("SELECT SUM(net_amount) as total FROM instructor_earnings 
                                                           WHERE course_id = :course_id AND instructor_id = :user_id");
                                                $db->bind(':course_id', $course['id']);
                                                $db->bind(':user_id', $user_id);
                                                $course_earnings = $db->single()['total'] ?: 0;
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                                             class="rounded me-2" width="40" height="40">
                                                        <div>
                                                            <div class="fw-bold small"><?php echo htmlspecialchars(substr($course['title'], 0, 30)); ?>...</div>
                                                            <small class="text-muted"><?php echo ucfirst($course['status']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-center"><?php echo $course['total_enrollments']; ?></td>
                                                <td class="text-success">PKR <?php echo number_format($course_earnings, 2); ?></td>
                                                <td>
                                                    <?php if ($course['is_published']): ?>
                                                        <span class="badge bg-success">Published</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">Draft</span>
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
                    
                    <!-- Earnings Chart -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Earnings Overview</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="earningsChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Withdrawals -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Withdrawals</h5>
                                <a href="withdrawals.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Method</th>
                                                <th>Status</th>
                                                <th>Reference</th>
                                            </tr>
                                        </thead>
                                        <tbody id="recent-withdrawals">
                                            <!-- Loaded via AJAX -->
                                        </tbody>
                                    </table>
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
        // Load recent withdrawals
        $.ajax({
            url: '../ajax/instructor/recent-withdrawals.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#recent-withdrawals').html(response);
            }
        });
        
        // Load earnings chart data
        $.ajax({
            url: '../ajax/instructor/earnings-chart.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(data) {
                if (data.success) {
                    renderEarningsChart(data.labels, data.earnings);
                }
            }
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function renderEarningsChart(labels, earnings) {
        const ctx = document.getElementById('earningsChart').getContext('2d');
        const chart = new Chart(ctx, {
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
                        grid: {
                            drawBorder: false
                        },
                        ticks: {
                            callback: function(value) {
                                return 'PKR ' + value;
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
    </script>
</body>
</html>

<?php
// Helper functions
function getUnreadNotificationCount($user_id) {
    $db = new Database();
    $db->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = 0");
    $db->bind(':user_id', $user_id);
    return $db->single()['count'];
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 2592000) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M d, Y', $time);
    }
}
?>