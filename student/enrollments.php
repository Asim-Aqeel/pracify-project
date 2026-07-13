<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Check if user is student
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

$db = new Database();

// Get enrolled courses with progress
$db->query("SELECT c.*, e.enrolled_at, e.progress_percentage, e.status as enrollment_status 
            FROM enrollments e 
            JOIN courses c ON e.course_id = c.id 
            WHERE e.student_id = :user_id 
            ORDER BY 
                CASE WHEN e.progress_percentage < 100 THEN 0 ELSE 1 END,
                e.last_accessed DESC");
$db->bind(':user_id', $user_id);
$enrollments = $db->resultSet();

// Calculate statistics
$total_courses = count($enrollments);
$completed_courses = 0;
$in_progress_courses = 0;
$total_progress = 0;

foreach ($enrollments as $course) {
    if ($course['enrollment_status'] == 'completed') {
        $completed_courses++;
    } elseif ($course['progress_percentage'] > 0 && $course['progress_percentage'] < 100) {
        $in_progress_courses++;
    }
    $total_progress += $course['progress_percentage'];
}

$average_progress = $total_courses > 0 ? round($total_progress / $total_courses, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Enrollments - Student Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .course-progress-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: conic-gradient(#3498db <?php echo $average_progress * 3.6; ?>deg, #e9ecef 0deg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #3498db;
            font-weight: bold;
            font-size: 14px;
        }
        .progress-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: conic-gradient(#2ecc71 calc(var(--progress) * 3.6deg), #e9ecef 0deg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            color: #2ecc71;
        }
    </style>
</head>
<body>
    <!-- Student Dashboard Layout -->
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
                <small class="text-muted">Student</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="courses.php">
                        <i class="fas fa-book"></i>
                        <span>My Courses</span>
                    </a>
                </li>
                <li class="active">
                    <a href="enrollments.php">
                        <i class="fas fa-play-circle"></i>
                        <span>Continue Learning</span>
                    </a>
                </li>
                <li>
                    <a href="certificates.php">
                        <i class="fas fa-certificate"></i>
                        <span>Certificates</span>
                    </a>
                </li>
                <li>
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Find Jobs</span>
                    </a>
                </li>
                <li>
                    <a href="applications.php">
                        <i class="fas fa-file-alt"></i>
                        <span>My Applications</span>
                    </a>
                </li>
                <li>
                    <a href="network.php">
                        <i class="fas fa-users"></i>
                        <span>Network</span>
                    </a>
                </li>
                <li>
                    <a href="messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
                    </a>
                </li>
                <li>
                    <a href="referrals.php">
                        <i class="fas fa-share-alt"></i>
                        <span>Refer & Earn</span>
                    </a>
                </li>
                <li>
                    <a href="profile.php">
                        <i class="fas fa-user"></i>
                        <span>Profile</span>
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
                        <h4 class="mb-0 ms-3">Continue Learning</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="courses.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Enroll in New Course
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Learning Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Courses</div>
                                        <div class="h4 mb-0"><?php echo $total_courses; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-book fa-2x"></i>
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
                                        <div class="h4 mb-0"><?php echo $completed_courses; ?></div>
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
                                        <div class="text-muted small">In Progress</div>
                                        <div class="h4 mb-0"><?php echo $in_progress_courses; ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-sync fa-2x"></i>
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
                                        <div class="text-muted small">Avg. Progress</div>
                                        <div class="h4 mb-0"><?php echo $average_progress; ?>%</div>
                                    </div>
                                    <div class="course-progress-circle">
                                        <?php echo $average_progress; ?>%
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Course Filter Tabs -->
                <ul class="nav nav-tabs mb-4" id="courseTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#all-courses">All Courses</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#in-progress">In Progress</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#completed">Completed</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#not-started">Not Started</a>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- All Courses -->
                    <div class="tab-pane fade show active" id="all-courses">
                        <?php if (empty($enrollments)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-book fa-4x text-muted mb-3"></i>
                                <h5>No courses enrolled yet</h5>
                                <p class="text-muted mb-4">Start your learning journey by enrolling in a course</p>
                                <a href="courses.php" class="btn btn-primary">Browse Courses</a>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($enrollments as $course): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card course-card h-100">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-3">
                                                    <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                                         class="img-fluid rounded" alt="<?php echo htmlspecialchars($course['title']); ?>">
                                                </div>
                                                <div class="col-9">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <h6 class="mb-0">
                                                            <a href="course-view.php?id=<?php echo $course['id']; ?>" 
                                                               class="text-decoration-none text-dark">
                                                                <?php echo htmlspecialchars(substr($course['title'], 0, 50)); ?>
                                                            </a>
                                                        </h6>
                                                        <div class="progress-circle" style="--progress: <?php echo $course['progress_percentage']; ?>">
                                                            <?php echo $course['progress_percentage']; ?>%
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo $course['duration_hours']; ?> hours
                                                        </small>
                                                        <small class="text-muted ms-3">
                                                            <i class="fas fa-signal me-1"></i>
                                                            <?php echo ucfirst($course['level']); ?>
                                                        </small>
                                                    </div>
                                                    
                                                    <div class="course-progress mb-3">
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <small class="text-muted">Progress</small>
                                                            <small class="text-muted"><?php echo $course['progress_percentage']; ?>%</small>
                                                        </div>
                                                        <div class="progress" style="height: 6px;">
                                                            <div class="progress-bar <?php echo $course['progress_percentage'] == 100 ? 'bg-success' : 'bg-primary'; ?>" 
                                                                 style="width: <?php echo $course['progress_percentage']; ?>%"></div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            Enrolled: <?php echo date('M d, Y', strtotime($course['enrolled_at'])); ?>
                                                        </small>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="course-view.php?id=<?php echo $course['id']; ?>" 
                                                               class="btn btn-primary">
                                                                <i class="fas fa-play me-1"></i>
                                                                <?php echo $course['progress_percentage'] > 0 ? 'Continue' : 'Start'; ?>
                                                            </a>
                                                            <button class="btn btn-outline-secondary dropdown-toggle" 
                                                                    type="button" data-bs-toggle="dropdown">
                                                                <i class="fas fa-ellipsis-v"></i>
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                <li>
                                                                    <a class="dropdown-item" href="course-view.php?id=<?php echo $course['id']; ?>">
                                                                        <i class="fas fa-play me-2"></i>View Course
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <a class="dropdown-item" href="#">
                                                                        <i class="fas fa-download me-2"></i>Download Resources
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <a class="dropdown-item" href="#">
                                                                        <i class="fas fa-star me-2"></i>Rate Course
                                                                    </a>
                                                                </li>
                                                                <li><hr class="dropdown-divider"></li>
                                                                <li>
                                                                    <a class="dropdown-item text-danger" href="#" 
                                                                       onclick="unenrollCourse(<?php echo $course['id']; ?>)">
                                                                        <i class="fas fa-trash me-2"></i>Unenroll
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- In Progress Courses -->
                    <div class="tab-pane fade" id="in-progress">
                        <div class="row" id="in-progress-container">
                            <!-- Loaded via AJAX -->
                        </div>
                    </div>
                    
                    <!-- Recently Accessed -->
                    <div class="mt-5">
                        <h5 class="mb-3">Continue From Where You Left</h5>
                        <div class="row">
                            <?php
                            // Get recently accessed courses
                            $db->query("SELECT c.*, e.last_accessed, e.progress_percentage 
                                        FROM enrollments e 
                                        JOIN courses c ON e.course_id = c.id 
                                        WHERE e.student_id = :user_id 
                                        AND e.progress_percentage > 0 
                                        AND e.progress_percentage < 100
                                        ORDER BY e.last_accessed DESC 
                                        LIMIT 3");
                            $db->bind(':user_id', $user_id);
                            $recent_courses = $db->resultSet();
                            
                            if (empty($recent_courses)) {
                                // Show some recommended courses instead
                                $db->query("SELECT c.* FROM courses c 
                                            WHERE c.is_published = 1 
                                            AND c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = :user_id)
                                            ORDER BY RAND() 
                                            LIMIT 3");
                                $db->bind(':user_id', $user_id);
                                $recent_courses = $db->resultSet();
                            }
                            
                            foreach($recent_courses as $course):
                            ?>
                            <div class="col-md-4 mb-4">
                                <div class="card h-100">
                                    <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                         class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars(substr($course['title'], 0, 40)); ?>...</h6>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-primary"><?php echo $course['category'] ?: 'General'; ?></span>
                                            <span class="text-success fw-bold">
                                                <?php echo $course['price'] == 0 ? 'Free' : 'PKR ' . number_format($course['price']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-white">
                                        <a href="course-view.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-primary w-100">
                                            <i class="fas fa-play me-2"></i>Continue Learning
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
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
        // Load in-progress courses
        loadInProgressCourses();
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function loadInProgressCourses() {
        $.ajax({
            url: '../ajax/student/in-progress-courses.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#in-progress-container').html(response);
            }
        });
    }
    
    function unenrollCourse(courseId) {
        if (confirm('Are you sure you want to unenroll from this course?')) {
            $.ajax({
                url: '../ajax/unenroll-course.php',
                method: 'POST',
                data: {
                    course_id: courseId,
                    user_id: <?php echo $user_id; ?>
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                }
            });
        }
    }
    </script>
</body>
</html>