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

// Get date filters
$filter_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$filter_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$filter_course = isset($_GET['course']) ? $_GET['course'] : 'all';

// Get instructor earnings summary
$db->query("SELECT 
            SUM(net_amount) as total_earnings,
            SUM(CASE WHEN status = 'available' THEN net_amount ELSE 0 END) as available_earnings,
            SUM(CASE WHEN status = 'pending' THEN net_amount ELSE 0 END) as pending_earnings,
            SUM(CASE WHEN status = 'withdrawn' THEN net_amount ELSE 0 END) as withdrawn_earnings,
            COUNT(*) as total_transactions
            FROM instructor_earnings 
            WHERE instructor_id = :instructor_id");
$db->bind(':instructor_id', $user_id);
$summary = $db->single();

// Get monthly earnings for chart
$db->query("SELECT DATE_FORMAT(earned_at, '%Y-%m') as month,
                   SUM(net_amount) as earnings
            FROM instructor_earnings 
            WHERE instructor_id = :instructor_id 
            AND status IN ('available', 'withdrawn')
            GROUP BY DATE_FORMAT(earned_at, '%Y-%m')
            ORDER BY month DESC 
            LIMIT 12");
$db->bind(':instructor_id', $user_id);
$monthly_earnings = $db->resultSet();

// Get earnings by course
$db->query("SELECT c.id, c.title, 
                   SUM(e.net_amount) as total_earnings,
                   COUNT(e.id) as total_sales
            FROM instructor_earnings e
            JOIN courses c ON e.course_id = c.id
            WHERE e.instructor_id = :instructor_id
            AND e.status IN ('available', 'withdrawn')
            GROUP BY c.id, c.title
            ORDER BY total_earnings DESC");
$db->bind(':instructor_id', $user_id);
$earnings_by_course = $db->resultSet();

// Get recent earnings with filters
$sql = "SELECT e.*, c.title as course_title, u.full_name as student_name,
               en.enrolled_at as purchase_date
        FROM instructor_earnings e
        JOIN courses c ON e.course_id = c.id
        JOIN enrollments en ON e.enrollment_id = en.id
        JOIN users u ON en.student_id = u.id
        WHERE e.instructor_id = :instructor_id";
        
$params = [':instructor_id' => $user_id];

if ($filter_month && $filter_month != 'all') {
    $sql .= " AND DATE_FORMAT(e.earned_at, '%Y-%m') = :month";
    $params[':month'] = $filter_month;
}

if ($filter_course && $filter_course != 'all') {
    $sql .= " AND e.course_id = :course_id";
    $params[':course_id'] = $filter_course;
}

$sql .= " ORDER BY e.earned_at DESC LIMIT 50";

$db->query($sql);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$recent_earnings = $db->resultSet();

// Get instructor courses for filter
$db->query("SELECT id, title FROM courses WHERE instructor_id = :instructor_id ORDER BY title");
$db->bind(':instructor_id', $user_id);
$instructor_courses = $db->resultSet();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings - Instructor Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .earnings-card {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .earnings-card:hover {
            transform: translateY(-5px);
        }
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        .earnings-table td, .earnings-table th {
            vertical-align: middle;
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .filter-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Earnings Dashboard</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="withdrawals.php" class="btn btn-primary">
                            <i class="fas fa-wallet me-2"></i>Withdraw Earnings
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-4">
                        <div class="card earnings-card border-left-primary shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Earnings</div>
                                        <div class="h3 mb-0">PKR <?php echo number_format($summary['total_earnings'] ?: 0, 2); ?></div>
                                        <div class="small text-success">
                                            <i class="fas fa-chart-line me-1"></i>
                                            All Time
                                        </div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-money-bill-wave fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card earnings-card border-left-success shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Available Balance</div>
                                        <div class="h3 mb-0">PKR <?php echo number_format($summary['available_earnings'] ?: 0, 2); ?></div>
                                        <div class="small">
                                            <a href="withdrawals.php" class="text-decoration-none">Withdraw Now</a>
                                        </div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-wallet fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card earnings-card border-left-warning shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Pending Earnings</div>
                                        <div class="h3 mb-0">PKR <?php echo number_format($summary['pending_earnings'] ?: 0, 2); ?></div>
                                        <div class="small text-muted">
                                            Next payout in 30 days
                                        </div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card earnings-card border-left-info shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Transactions</div>
                                        <div class="h3 mb-0"><?php echo number_format($summary['total_transactions'] ?: 0); ?></div>
                                        <div class="small">
                                            <?php echo count($earnings_by_course); ?> courses
                                        </div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-exchange-alt fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card filter-card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="mb-3">Filter Earnings</h5>
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Month</label>
                                <select name="month" class="form-control">
                                    <option value="all">All Months</option>
                                    <?php
                                    for ($i = 0; $i < 12; $i++) {
                                        $month_value = date('Y-m', strtotime("-$i months"));
                                        $month_name = date('F Y', strtotime("-$i months"));
                                        $selected = ($filter_month == $month_value) ? 'selected' : '';
                                        echo "<option value=\"$month_value\" $selected>$month_name</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Course</label>
                                <select name="course" class="form-control">
                                    <option value="all">All Courses</option>
                                    <?php foreach($instructor_courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                            <?php echo ($filter_course == $course['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['title']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-2"></i>Apply Filters
                                </button>
                                <a href="earnings.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Earnings Chart -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Monthly Earnings Trend</h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
                                            data-bs-toggle="dropdown">
                                        <i class="fas fa-download me-1"></i>Export
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" onclick="exportChart('png')">PNG Image</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="exportChart('pdf')">PDF Document</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="exportData('csv')">CSV Data</a></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="earningsChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Earnings by Course</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group">
                                    <?php if (empty($earnings_by_course)): ?>
                                    <div class="text-center py-3">
                                        <i class="fas fa-book fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No earnings yet</p>
                                    </div>
                                    <?php else: ?>
                                        <?php foreach($earnings_by_course as $course_earning): ?>
                                        <div class="list-group-item border-0 px-0 py-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="flex-grow-1 me-3">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($course_earning['title']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo $course_earning['total_sales']; ?> sales
                                                    </small>
                                                </div>
                                                <div class="text-end">
                                                    <div class="h6 mb-0 text-success">
                                                        PKR <?php echo number_format($course_earning['total_earnings'], 2); ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?php echo $course_earning['total_earnings'] > 0 ? number_format(($course_earning['total_earnings'] / $summary['total_earnings']) * 100, 1) : 0; ?>%
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Earnings -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Earnings</h5>
                                <button class="btn btn-sm btn-outline-primary" onclick="exportEarnings()">
                                    <i class="fas fa-download me-1"></i>Export
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover earnings-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Course</th>
                                                <th>Student</th>
                                                <th>Amount</th>
                                                <th>Commission</th>
                                                <th>Net Amount</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($recent_earnings)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                                                    <h5>No Earnings Found</h5>
                                                    <p class="text-muted">No earnings match your filters</p>
                                                </td>
                                            </tr>
                                            <?php else: ?>
                                                <?php foreach($recent_earnings as $earning): ?>
                                                <tr>
                                                    <td>
                                                        <?php echo date('M d, Y', strtotime($earning['earned_at'])); ?><br>
                                                        <small class="text-muted"><?php echo date('h:i A', strtotime($earning['earned_at'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <a href="../course-detail.php?id=<?php echo $earning['course_id']; ?>" 
                                                           class="text-decoration-none">
                                                            <?php echo htmlspecialchars($earning['course_title']); ?>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($earning['student_name']); ?>
                                                    </td>
                                                    <td class="text-success fw-bold">
                                                        PKR <?php echo number_format($earning['amount'], 2); ?>
                                                    </td>
                                                    <td>
                                                        <?php echo $earning['commission_percentage']; ?>%
                                                    </td>
                                                    <td class="fw-bold">
                                                        PKR <?php echo number_format($earning['net_amount'], 2); ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($earning['status'] == 'available'): ?>
                                                        <span class="badge bg-success status-badge">Available</span>
                                                        <?php elseif ($earning['status'] == 'pending'): ?>
                                                        <span class="badge bg-warning status-badge">Pending</span>
                                                        <?php else: ?>
                                                        <span class="badge bg-secondary status-badge">Withdrawn</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="viewEarningDetails(<?php echo $earning['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <?php if (!empty($recent_earnings)): ?>
                                <div class="text-center mt-3">
                                    <a href="all-earnings.php" class="btn btn-outline-primary">
                                        <i class="fas fa-list me-2"></i>View All Earnings
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Payout Information -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Payout Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card border-primary mb-3">
                                            <div class="card-body text-center">
                                                <i class="fas fa-calendar-alt fa-2x text-primary mb-3"></i>
                                                <h5>Next Payout Date</h5>
                                                <div class="h4 text-primary mb-2">
                                                    <?php echo date('15 M, Y', strtotime('+1 month')); ?>
                                                </div>
                                                <small class="text-muted">Payouts processed on 15th of each month</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="card border-success mb-3">
                                            <div class="card-body text-center">
                                                <i class="fas fa-percentage fa-2x text-success mb-3"></i>
                                                <h5>Commission Rate</h5>
                                                <div class="h4 text-success mb-2">
                                                    <?php echo INSTRUCTOR_COMMISSION; ?>%
                                                </div>
                                                <small class="text-muted">You keep <?php echo INSTRUCTOR_COMMISSION; ?>% of each sale</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="card border-warning mb-3">
                                            <div class="card-body text-center">
                                                <i class="fas fa-hand-holding-usd fa-2x text-warning mb-3"></i>
                                                <h5>Minimum Withdrawal</h5>
                                                <div class="h4 text-warning mb-2">
                                                    PKR <?php echo MIN_WITHDRAWAL; ?>
                                                </div>
                                                <small class="text-muted">Minimum amount required for withdrawal</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle me-2"></i>How Earnings Work</h6>
                                    <ul class="mb-0">
                                        <li>Earnings are calculated as <?php echo INSTRUCTOR_COMMISSION; ?>% of course sale price</li>
                                        <li>Earnings move from "Pending" to "Available" after 30 days (refund period)</li>
                                        <li>Available earnings can be withdrawn to your bank account or mobile wallet</li>
                                        <li>Withdrawals are processed within 3-5 business days</li>
                                        <li>Contact support for any payment-related queries</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Earnings Details Modal -->
    <div class="modal fade" id="earningDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Earning Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="earningDetailsContent">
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
        // Initialize earnings chart
        initializeEarningsChart();
    });
    
    function initializeEarningsChart() {
        var ctx = document.getElementById('earningsChart').getContext('2d');
        
        // Prepare data from PHP
        var months = <?php echo json_encode(array_column($monthly_earnings, 'month')); ?>;
        var earnings = <?php echo json_encode(array_column($monthly_earnings, 'earnings')); ?>;
        
        // Format month labels
        var formattedMonths = months.map(function(month) {
            var date = new Date(month + '-01');
            return date.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
        }).reverse();
        
        var formattedEarnings = earnings.reverse();
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: formattedMonths,
                datasets: [{
                    label: 'Earnings (PKR)',
                    data: formattedEarnings,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#3498db',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'PKR ' + context.parsed.y.toFixed(2);
                            }
                        }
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
    
    function viewEarningDetails(earningId) {
        $.ajax({
            url: '../ajax/get-earning-details.php',
            method: 'GET',
            data: { earning_id: earningId },
            success: function(response) {
                $('#earningDetailsContent').html(response);
                var modal = new bootstrap.Modal(document.getElementById('earningDetailsModal'));
                modal.show();
            }
        });
    }
    
    function exportChart(format) {
        var canvas = document.getElementById('earningsChart');
        var link = document.createElement('a');
        
        if (format === 'png') {
            link.href = canvas.toDataURL('image/png');
            link.download = 'earnings-chart-' + new Date().toISOString().split('T')[0] + '.png';
        } else if (format === 'pdf') {
            // For PDF export, you would typically use a library like jsPDF
            alert('PDF export requires additional library. Please use PNG export.');
            return;
        }
        
        link.click();
    }
    
    function exportData(format) {
        window.location.href = '../ajax/export-earnings.php?format=' + format + 
                              '&month=<?php echo $filter_month; ?>&course=<?php echo $filter_course; ?>';
    }
    
    function exportEarnings() {
        window.location.href = '../ajax/export-earnings.php?format=csv&detailed=1';
    }
    </script>
</body>
</html>