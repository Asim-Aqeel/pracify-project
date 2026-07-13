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

// Get filters
$course_id = isset($_GET['course']) ? $_GET['course'] : 'all';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Get instructor courses for filter
$db->query("SELECT id, title FROM courses WHERE instructor_id = :instructor_id ORDER BY title");
$db->bind(':instructor_id', $user_id);
$instructor_courses = $db->resultSet();

// Get total students count
$db->query("SELECT COUNT(DISTINCT e.student_id) as total_students
            FROM enrollments e
            JOIN courses c ON e.course_id = c.id
            WHERE c.instructor_id = :instructor_id");
$db->bind(':instructor_id', $user_id);
$total_students = $db->single()['total_students'];

// Get active students (enrolled in last 30 days)
$db->query("SELECT COUNT(DISTINCT e.student_id) as active_students
            FROM enrollments e
            JOIN courses c ON e.course_id = c.id
            WHERE c.instructor_id = :instructor_id
            AND e.enrolled_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$db->bind(':instructor_id', $user_id);
$active_students = $db->single()['active_students'];

// Get completed students
$db->query("SELECT COUNT(DISTINCT e.student_id) as completed_students
            FROM enrollments e
            JOIN courses c ON e.course_id = c.id
            WHERE c.instructor_id = :instructor_id
            AND e.status = 'completed'");
$db->bind(':instructor_id', $user_id);
$completed_students = $db->single()['completed_students'];

// Get students with filters
$sql = "SELECT DISTINCT u.id, u.full_name, u.email, u.profile_picture, u.city, u.country,
               COUNT(e.course_id) as total_courses,
               MAX(e.enrolled_at) as last_enrollment,
               SUM(CASE WHEN e.status = 'completed' THEN 1 ELSE 0 END) as completed_courses,
               AVG(e.progress_percentage) as avg_progress
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        JOIN courses c ON e.course_id = c.id
        WHERE c.instructor_id = :instructor_id
        AND u.user_type = 'student'";
        
$params = [':instructor_id' => $user_id];

if ($course_id && $course_id != 'all') {
    $sql .= " AND e.course_id = :course_id";
    $params[':course_id'] = $course_id;
}

if ($search_query) {
    $sql .= " AND (u.full_name LIKE :search OR u.email LIKE :search)";
    $params[':search'] = "%$search_query%";
}

if ($status_filter && $status_filter != 'all') {
    if ($status_filter == 'active') {
        $sql .= " AND e.enrolled_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    } elseif ($status_filter == 'completed') {
        $sql .= " AND e.status = 'completed'";
    } elseif ($status_filter == 'inactive') {
        $sql .= " AND e.enrolled_at < DATE_SUB(NOW(), INTERVAL 30 DAY) AND e.status != 'completed'";
    }
}

$sql .= " GROUP BY u.id, u.full_name, u.email, u.profile_picture, u.city, u.country
          ORDER BY last_enrollment DESC";

$db->query($sql);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$students = $db->resultSet();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - Instructor Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .student-card {
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid #3498db;
        }
        .student-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
        }
        .student-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #3498db;
        }
        .progress-sm {
            height: 8px;
            border-radius: 4px;
        }
        .stats-card {
            border-top: 4px solid;
        }
        .filter-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        .course-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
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
                <li>
                    <a href="withdrawals.php">
                        <i class="fas fa-wallet"></i>
                        <span>Withdrawals</span>
                    </a>
                </li>
                <li class="active">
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
                        <h4 class="mb-0 ms-3">My Students</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <button class="btn btn-primary" onclick="exportStudents()">
                            <i class="fas fa-download me-2"></i>Export Students
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-4">
                        <div class="card stats-card border-top-primary shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Students</div>
                                        <div class="h3 mb-0"><?php echo $total_students; ?></div>
                                        <div class="small text-primary">
                                            <i class="fas fa-users me-1"></i>
                                            All Courses
                                        </div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-user-graduate fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card stats-card border-top-success shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Active Students</div>
                                        <div class="h3 mb-0"><?php echo $active_students; ?></div>
                                        <div class="small text-success">
                                            <i class="fas fa-check-circle me-1"></i>
                                            Last 30 days
                                        </div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-user-check fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card stats-card border-top-warning shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Course Completions</div>
                                        <div class="h3 mb-0"><?php echo $completed_students; ?></div>
                                        <div class="small text-warning">
                                            <i class="fas fa-graduation-cap me-1"></i>
                                            Completed courses
                                        </div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-certificate fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card stats-card border-top-info shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Average Progress</div>
                                        <div class="h3 mb-0">
                                            <?php 
                                            $db->query("SELECT AVG(e.progress_percentage) as avg_progress
                                                       FROM enrollments e
                                                       JOIN courses c ON e.course_id = c.id
                                                       WHERE c.instructor_id = :instructor_id");
                                            $db->bind(':instructor_id', $user_id);
                                            $avg_progress = $db->single()['avg_progress'] ?: 0;
                                            echo number_format($avg_progress, 1);
                                            ?>%
                                        </div>
                                        <div class="small text-info">
                                            <i class="fas fa-chart-line me-1"></i>
                                            Across all courses
                                        </div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-tasks fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card filter-card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Course</label>
                                <select name="course" class="form-control">
                                    <option value="all">All Courses</option>
                                    <?php foreach($instructor_courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                            <?php echo ($course_id == $course['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['title']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="all">All Students</option>
                                    <option value="active" <?php echo ($status_filter == 'active') ? 'selected' : ''; ?>>Active (Last 30 days)</option>
                                    <option value="completed" <?php echo ($status_filter == 'completed') ? 'selected' : ''; ?>>Completed Courses</option>
                                    <option value="inactive" <?php echo ($status_filter == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Search Students</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Search by name or email" 
                                           value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2 w-100">
                                    <i class="fas fa-filter me-2"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Students Grid/List -->
                <div class="row">
                    <?php if (empty($students)): ?>
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                                <h5>No Students Found</h5>
                                <p class="text-muted mb-4">
                                    <?php if ($search_query || $course_id != 'all' || $status_filter != 'all'): ?>
                                    No students match your filters. Try changing your search criteria.
                                    <?php else: ?>
                                    You don't have any students yet. Promote your courses to get students!
                                    <?php endif; ?>
                                </p>
                                <?php if (!$search_query && $course_id == 'all' && $status_filter == 'all'): ?>
                                <a href="create-course.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Create New Course
                                </a>
                                <?php else: ?>
                                <a href="students.php" class="btn btn-outline-primary">
                                    <i class="fas fa-times me-2"></i>Clear Filters
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                        <?php foreach($students as $student): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card student-card shadow-sm h-100">
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <img src="../uploads/profile-pictures/<?php echo $student['profile_picture'] ?: 'default.jpg'; ?>" 
                                             class="student-avatar mb-3" alt="<?php echo htmlspecialchars($student['full_name']); ?>">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($student['full_name']); ?></h5>
                                        <small class="text-muted"><?php echo $student['email']; ?></small>
                                        
                                        <?php if ($student['city'] || $student['country']): ?>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?php echo $student['city'] ? htmlspecialchars($student['city']) . ', ' : ''; ?>
                                                <?php echo htmlspecialchars($student['country']); ?>
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="row text-center mb-3">
                                        <div class="col-6">
                                            <div class="h5 mb-0"><?php echo $student['total_courses']; ?></div>
                                            <small class="text-muted">Courses</small>
                                        </div>
                                        <div class="col-6">
                                            <div class="h5 mb-0"><?php echo $student['completed_courses']; ?></div>
                                            <small class="text-muted">Completed</small>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Average Progress</small>
                                            <small class="text-muted"><?php echo number_format($student['avg_progress'], 1); ?>%</small>
                                        </div>
                                        <div class="progress progress-sm">
                                            <div class="progress-bar bg-success" 
                                                 style="width: <?php echo $student['avg_progress']; ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted d-block mb-1">
                                            <i class="fas fa-calendar me-1"></i>
                                            Last enrolled: <?php echo timeAgo($student['last_enrollment']); ?>
                                        </small>
                                    </div>
                                    
                                    <!-- Student Courses -->
                                    <?php
                                    $db->query("SELECT c.title, e.progress_percentage, e.status 
                                               FROM enrollments e
                                               JOIN courses c ON e.course_id = c.id
                                               WHERE e.student_id = :student_id 
                                               AND c.instructor_id = :instructor_id
                                               ORDER BY e.enrolled_at DESC
                                               LIMIT 3");
                                    $db->bind(':student_id', $student['id']);
                                    $db->bind(':instructor_id', $user_id);
                                    $student_courses = $db->resultSet();
                                    ?>
                                    
                                    <?php if (!empty($student_courses)): ?>
                                    <div class="mt-3">
                                        <small class="text-muted d-block mb-2">Recent Courses:</small>
                                        <?php foreach($student_courses as $course): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <small class="text-truncate" style="max-width: 70%;">
                                                <?php echo htmlspecialchars($course['title']); ?>
                                            </small>
                                            <span class="badge bg-<?php echo $course['status'] == 'completed' ? 'success' : ($course['progress_percentage'] > 50 ? 'primary' : 'warning'); ?> course-badge">
                                                <?php echo $course['status'] == 'completed' ? 'Completed' : $course['progress_percentage'] . '%'; ?>
                                            </span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-footer bg-white border-top-0">
                                    <div class="d-flex justify-content-between">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="viewStudentDetails(<?php echo $student['id']; ?>)">
                                            <i class="fas fa-eye me-1"></i>View
                                        </button>
                                        <button class="btn btn-sm btn-outline-success" 
                                                onclick="sendMessage(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['full_name']); ?>')">
                                            <i class="fas fa-envelope me-1"></i>Message
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" 
                                                onclick="viewStudentProgress(<?php echo $student['id']; ?>)">
                                            <i class="fas fa-chart-line me-1"></i>Progress
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Student Analytics -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Student Analytics</h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
                                            data-bs-toggle="dropdown">
                                        <i class="fas fa-download me-1"></i>Export
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" onclick="exportAnalytics('csv')">CSV Data</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="exportAnalytics('pdf')">PDF Report</a></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Student Distribution by Course</h6>
                                        <canvas id="courseDistributionChart" height="200"></canvas>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Progress Distribution</h6>
                                        <canvas id="progressDistributionChart" height="200"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Bulk Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Bulk Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <button class="btn btn-outline-primary w-100" onclick="sendBulkMessage()">
                                            <i class="fas fa-envelope me-2"></i>Send Message to Selected
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <button class="btn btn-outline-success w-100" onclick="exportStudentList()">
                                            <i class="fas fa-file-export me-2"></i>Export Student List
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <button class="btn btn-outline-info w-100" onclick="analyzeStudentPerformance()">
                                            <i class="fas fa-chart-bar me-2"></i>Analyze Performance
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Student Details Modal -->
    <div class="modal fade" id="studentDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Student Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="studentDetailsContent">
                    Loading...
                </div>
            </div>
        </div>
    </div>

    <!-- Send Message Modal -->
    <div class="modal fade" id="sendMessageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="messageForm">
                        <input type="hidden" id="messageStudentId">
                        <div class="mb-3">
                            <label class="form-label">To</label>
                            <input type="text" class="form-control" id="messageStudentName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" id="messageContent" rows="5" 
                                      placeholder="Type your message here..." required></textarea>
                        </div>
                        <div class="text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom JS -->
    <script src="../js/dashboard.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize charts
        initializeCharts();
        
        // Message form submission
        $('#messageForm').on('submit', function(e) {
            e.preventDefault();
            sendStudentMessage();
        });
    });
    
    function initializeCharts() {
        // Course Distribution Chart
        var courseCtx = document.getElementById('courseDistributionChart').getContext('2d');
        
        // This data would come from AJAX in a real implementation
        var courseData = {
            labels: ['Course 1', 'Course 2', 'Course 3', 'Course 4', 'Course 5'],
            datasets: [{
                data: [30, 25, 20, 15, 10],
                backgroundColor: [
                    '#3498db',
                    '#2ecc71',
                    '#f39c12',
                    '#e74c3c',
                    '#9b59b6'
                ]
            }]
        };
        
        new Chart(courseCtx, {
            type: 'doughnut',
            data: courseData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Progress Distribution Chart
        var progressCtx = document.getElementById('progressDistributionChart').getContext('2d');
        
        var progressData = {
            labels: ['0-20%', '21-40%', '41-60%', '61-80%', '81-100%', 'Completed'],
            datasets: [{
                label: 'Students',
                data: [5, 10, 15, 25, 20, 25],
                backgroundColor: '#3498db',
                borderColor: '#2980b9',
                borderWidth: 1
            }]
        };
        
        new Chart(progressCtx, {
            type: 'bar',
            data: progressData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 5
                        }
                    }
                }
            }
        });
    }
    
    function viewStudentDetails(studentId) {
        $.ajax({
            url: '../ajax/get-student-details.php',
            method: 'GET',
            data: { 
                student_id: studentId,
                instructor_id: <?php echo $user_id; ?>
            },
            success: function(response) {
                $('#studentDetailsContent').html(response);
                var modal = new bootstrap.Modal(document.getElementById('studentDetailsModal'));
                modal.show();
            }
        });
    }
    
    function sendMessage(studentId, studentName) {
        $('#messageStudentId').val(studentId);
        $('#messageStudentName').val(studentName);
        $('#messageContent').val('');
        
        var modal = new bootstrap.Modal(document.getElementById('sendMessageModal'));
        modal.show();
    }
    
    function sendStudentMessage() {
        var studentId = $('#messageStudentId').val();
        var message = $('#messageContent').val().trim();
        
        if (!message) {
            alert('Please enter a message');
            return;
        }
        
        $.ajax({
            url: '../ajax/send-student-message.php',
            method: 'POST',
            data: {
                student_id: studentId,
                message: message,
                instructor_id: <?php echo $user_id; ?>
            },
            success: function(response) {
                if (response.success) {
                    alert('Message sent successfully!');
                    $('#sendMessageModal').modal('hide');
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
    
    function viewStudentProgress(studentId) {
        window.open('student-progress.php?student_id=' + studentId, '_blank');
    }
    
    function exportStudents() {
        var courseId = '<?php echo $course_id; ?>';
        var search = '<?php echo $search_query; ?>';
        var status = '<?php echo $status_filter; ?>';
        
        window.location.href = '../ajax/export-students.php?course=' + courseId + 
                              '&search=' + encodeURIComponent(search) + 
                              '&status=' + status;
    }
    
    function sendBulkMessage() {
        // Get selected students (in real implementation, you'd have checkboxes)
        alert('Select students first using checkboxes, then send bulk message.');
    }
    
    function exportStudentList() {
        window.location.href = '../ajax/export-student-list.php';
    }
    
    function analyzeStudentPerformance() {
        window.open('student-analytics.php', '_blank');
    }
    
    function exportAnalytics(format) {
        if (format === 'csv') {
            window.location.href = '../ajax/export-student-analytics.php?format=csv';
        } else {
            alert('PDF export coming soon!');
        }
    }
    </script>
</body>
</html>