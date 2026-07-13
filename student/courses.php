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

// Get enrolled courses
$db = new Database();
$db->query("SELECT c.*, e.enrolled_at, e.progress_percentage, e.status as enrollment_status 
            FROM enrollments e 
            JOIN courses c ON e.course_id = c.id 
            WHERE e.student_id = :user_id 
            ORDER BY e.enrolled_at DESC");
$db->bind(':user_id', $user_id);
$enrolled_courses = $db->resultSet();

// Get recommended courses
$db->query("SELECT c.*, u.full_name as instructor_name 
            FROM courses c 
            JOIN users u ON c.instructor_id = u.id 
            WHERE c.is_published = 1 
            AND c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = :user_id)
            ORDER BY c.total_students DESC 
            LIMIT 6");
$db->bind(':user_id', $user_id);
$recommended_courses = $db->resultSet();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - Pracify</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <!-- Include Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="dashboard-main">
        <!-- Top Navigation -->
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0">My Courses</h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#enrollCourseModal">
                    <i class="fas fa-plus me-2"></i>Enroll in New Course
                </button>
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
                    <a class="nav-link" data-bs-toggle="tab" href="#saved">Saved for Later</a>
                </li>
            </ul>
            
            <div class="tab-content">
                <!-- All Courses Tab -->
                <div class="tab-pane fade show active" id="all-courses">
                    <div class="row">
                        <?php if (empty($enrolled_courses)): ?>
                            <div class="col-12 text-center py-5">
                                <i class="fas fa-book fa-4x text-muted mb-3"></i>
                                <h5>No courses enrolled yet</h5>
                                <p class="text-muted">Start your learning journey by enrolling in a course</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#enrollCourseModal">
                                    Browse Courses
                                </button>
                            </div>
                        <?php else: ?>
                            <?php foreach ($enrolled_courses as $course): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card course-card h-100">
                                    <div class="course-thumbnail position-relative">
                                        <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                             class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>">
                                        <div class="course-badge">
                                            <?php if ($course['enrollment_status'] == 'completed'): ?>
                                                <span class="badge bg-success">Completed</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">Enrolled</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="course-title mb-0">
                                                <a href="course-view.php?id=<?php echo $course['id']; ?>" 
                                                   class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars($course['title']); ?>
                                                </a>
                                            </h6>
                                            <div class="course-rating">
                                                <i class="fas fa-star text-warning"></i>
                                                <small><?php echo number_format($course['avg_rating'], 1); ?></small>
                                            </div>
                                        </div>
                                        
                                        <div class="course-progress mb-3">
                                            <div class="d-flex justify-content-between mb-1">
                                                <small class="text-muted">Progress</small>
                                                <small class="text-muted"><?php echo $course['progress_percentage']; ?>%</small>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar bg-success" 
                                                     style="width: <?php echo $course['progress_percentage']; ?>%"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="course-meta d-flex justify-content-between">
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo $course['duration_hours']; ?> hours
                                            </small>
                                            <small class="text-muted">
                                                <i class="fas fa-users me-1"></i>
                                                <?php echo number_format($course['total_students']); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-white border-top-0">
                                        <div class="d-flex justify-content-between">
                                            <a href="course-view.php?id=<?php echo $course['id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-play me-1"></i>Continue
                                            </a>
                                            <button class="btn btn-sm btn-outline-secondary" 
                                                    onclick="toggleSaveCourse(<?php echo $course['id']; ?>)">
                                                <i class="far fa-bookmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- In Progress Tab -->
                <div class="tab-pane fade" id="in-progress">
                    <div class="row" id="in-progress-courses">
                        <!-- Loaded via AJAX -->
                    </div>
                </div>
                
                <!-- Recommended Courses -->
                <div class="mt-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5>Recommended Courses</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#enrollCourseModal">Browse All Courses</button>
                    </div>
                    
                    <div class="row">
                        <?php foreach ($recommended_courses as $course): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card course-card h-100">
                                <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                     class="card-img-top course-img" alt="<?php echo htmlspecialchars($course['title']); ?>">
                                <div class="card-body">
                                    <h6 class="course-title">
                                        <a href="../course-detail.php?id=<?php echo $course['id']; ?>" 
                                           class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($course['title']); ?>
                                        </a>
                                    </h6>
                                    <p class="card-text text-muted small mb-2">
                                        By <?php echo htmlspecialchars($course['instructor_name']); ?>
                                    </p>
                                    <div class="course-info mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span class="badge bg-light text-dark">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo $course['duration_hours']; ?>h
                                            </span>
                                            <span class="badge bg-light text-dark">
                                                <i class="fas fa-signal me-1"></i>
                                                <?php echo ucfirst($course['level']); ?>
                                            </span>
                                            <span class="badge bg-light text-dark">
                                                <i class="fas fa-users me-1"></i>
                                                <?php echo number_format($course['total_students']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="course-price">
                                            <?php if ($course['discount_price']): ?>
                                                <span class="text-primary fw-bold">PKR <?php echo number_format($course['discount_price']); ?></span>
                                                <small class="text-muted text-decoration-line-through ms-2">
                                                    PKR <?php echo number_format($course['price']); ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="text-primary fw-bold">
                                                    <?php echo $course['price'] > 0 ? 'PKR ' . number_format($course['price']) : 'Free'; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <button class="btn btn-sm btn-primary enroll-btn" 
                                                data-course-id="<?php echo $course['id']; ?>">
                                            Enroll Now
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Enroll Course Modal -->
    <div class="modal fade" id="enrollCourseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Enroll in New Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row" id="available-courses">
                        <!-- Courses loaded via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Load in-progress courses
        $.ajax({
            url: '../ajax/student/in-progress-courses.php',
            method: 'GET',
            data: {user_id: <?php echo $user_id; ?>},
            success: function(response) {
                $('#in-progress-courses').html(response);
            }
        });
        
        // Load available courses for modal
        $.ajax({
            url: '../ajax/student/available-courses.php',
            method: 'GET',
            success: function(response) {
                $('#available-courses').html(response);
            }
        });
        
        // Enroll in course
        $(document).on('click', '.enroll-btn', function() {
            var courseId = $(this).data('course-id');
            enrollCourse(courseId);
        });
    });
    
    function enrollCourse(courseId) {
        $.ajax({
            url: '../ajax/enroll-course.php',
            method: 'POST',
            data: {
                course_id: courseId,
                user_id: <?php echo $user_id; ?>
            },
            success: function(response) {
                if (response.success) {
                    alert('Successfully enrolled in course!');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
    
    function toggleSaveCourse(courseId) {
        $.ajax({
            url: '../ajax/toggle-save-course.php',
            method: 'POST',
            data: {
                course_id: courseId,
                user_id: <?php echo $user_id; ?>
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                }
            }
        });
    }
    </script>
</body>
</html>