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

// Handle course actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'publish':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET is_published = 1, status = 'approved' WHERE id = :id AND instructor_id = :instructor_id");
                $db->bind(':id', $_GET['id']);
                $db->bind(':instructor_id', $user_id);
                $db->execute();
                $_SESSION['success'] = 'Course published successfully!';
            }
            break;
            
        case 'unpublish':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET is_published = 0 WHERE id = :id AND instructor_id = :instructor_id");
                $db->bind(':id', $_GET['id']);
                $db->bind(':instructor_id', $user_id);
                $db->execute();
                $_SESSION['success'] = 'Course unpublished successfully!';
            }
            break;
            
        case 'delete':
            if (isset($_GET['id'])) {
                $db->query("DELETE FROM courses WHERE id = :id AND instructor_id = :instructor_id");
                $db->bind(':id', $_GET['id']);
                $db->bind(':instructor_id', $user_id);
                $db->execute();
                $_SESSION['success'] = 'Course deleted successfully!';
            }
            break;
            
        case 'feature':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET is_featured = 1 WHERE id = :id AND instructor_id = :instructor_id");
                $db->bind(':id', $_GET['id']);
                $db->bind(':instructor_id', $user_id);
                $db->execute();
                $_SESSION['success'] = 'Course featured successfully!';
            }
            break;
            
        case 'unfeature':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET is_featured = 0 WHERE id = :id AND instructor_id = :instructor_id");
                $db->bind(':id', $_GET['id']);
                $db->bind(':instructor_id', $user_id);
                $db->execute();
                $_SESSION['success'] = 'Course unfeatured successfully!';
            }
            break;
    }
    header('Location: my-courses.php');
    exit();
}

// Get instructor courses with stats
$db->query("SELECT c.*, 
                   COUNT(e.id) as total_enrollments,
                   AVG(r.rating) as avg_rating,
                   SUM(CASE WHEN e.status = 'completed' THEN 1 ELSE 0 END) as completed_enrollments
            FROM courses c
            LEFT JOIN enrollments e ON c.id = e.course_id
            LEFT JOIN reviews r ON c.id = r.course_id
            WHERE c.instructor_id = :instructor_id
            GROUP BY c.id
            ORDER BY c.created_at DESC");
$db->bind(':instructor_id', $user_id);
$courses = $db->resultSet();

// Get course statistics
$db->query("SELECT 
            COUNT(*) as total_courses,
            SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published_courses,
            SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_courses,
            SUM(total_students) as total_students
            FROM courses 
            WHERE instructor_id = :instructor_id");
$db->bind(':instructor_id', $user_id);
$course_stats = $db->single();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - Instructor Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .course-status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .course-card {
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
        }
        .course-actions {
            position: absolute;
            top: 10px;
            right: 10px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .course-card:hover .course-actions {
            opacity: 1;
        }
        .stats-card {
            border-left: 4px solid;
        }
        .dropdown-action {
            padding: 0.5rem 1rem;
            display: block;
            color: #333;
            text-decoration: none;
        }
        .dropdown-action:hover {
            background-color: #f8f9fa;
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">My Courses</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="create-course.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Create New Course
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Success Message -->
                <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card border-left-primary shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Courses</div>
                                        <div class="h3 mb-0"><?php echo $course_stats['total_courses']; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-book fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card border-left-success shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Published Courses</div>
                                        <div class="h3 mb-0"><?php echo $course_stats['published_courses']; ?></div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card border-left-warning shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Students</div>
                                        <div class="h3 mb-0"><?php echo $course_stats['total_students'] ?: 0; ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card border-left-info shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Draft Courses</div>
                                        <div class="h3 mb-0"><?php echo $course_stats['draft_courses']; ?></div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-edit fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Course Filter Tabs -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <ul class="nav nav-tabs" id="courseTabs">
                            <li class="nav-item">
                                <a class="nav-link active" data-bs-toggle="tab" href="#all-courses">All Courses</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#published">Published</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#draft">Draft</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#featured">Featured</a>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Courses Grid -->
                <div class="row">
                    <?php if (empty($courses)): ?>
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-book fa-4x text-muted mb-3"></i>
                                <h5>No Courses Yet</h5>
                                <p class="text-muted mb-4">You haven't created any courses yet. Start creating your first course!</p>
                                <a href="create-course.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Create Your First Course
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                        <?php foreach ($courses as $course): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card course-card shadow-sm h-100">
                                <div class="position-relative">
                                    <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                         class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>"
                                         style="height: 200px; object-fit: cover;">
                                    
                                    <!-- Course Actions -->
                                    <div class="course-actions">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light dropdown-toggle" type="button" 
                                                    data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <a class="dropdown-action" href="edit-course.php?id=<?php echo $course['id']; ?>">
                                                        <i class="fas fa-edit me-2 text-primary"></i>Edit Course
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-action" href="course-content.php?id=<?php echo $course['id']; ?>">
                                                        <i class="fas fa-list me-2 text-info"></i>Manage Content
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <?php if ($course['is_published']): ?>
                                                <li>
                                                    <a class="dropdown-action" href="my-courses.php?action=unpublish&id=<?php echo $course['id']; ?>">
                                                        <i class="fas fa-eye-slash me-2 text-warning"></i>Unpublish
                                                    </a>
                                                </li>
                                                <?php else: ?>
                                                <li>
                                                    <a class="dropdown-action" href="my-courses.php?action=publish&id=<?php echo $course['id']; ?>">
                                                        <i class="fas fa-eye me-2 text-success"></i>Publish
                                                    </a>
                                                </li>
                                                <?php endif; ?>
                                                
                                                <?php if ($course['is_featured']): ?>
                                                <li>
                                                    <a class="dropdown-action" href="my-courses.php?action=unfeature&id=<?php echo $course['id']; ?>">
                                                        <i class="fas fa-star me-2 text-warning"></i>Remove Feature
                                                    </a>
                                                </li>
                                                <?php else: ?>
                                                <li>
                                                    <a class="dropdown-action" href="my-courses.php?action=feature&id=<?php echo $course['id']; ?>">
                                                        <i class="far fa-star me-2 text-warning"></i>Mark as Featured
                                                    </a>
                                                </li>
                                                <?php endif; ?>
                                                
                                                <li>
                                                    <a class="dropdown-action text-danger" 
                                                       href="javascript:confirmDelete(<?php echo $course['id']; ?>)">
                                                        <i class="fas fa-trash me-2"></i>Delete Course
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <!-- Status Badge -->
                                    <div class="position-absolute top-0 start-0 m-2">
                                        <?php if ($course['is_published']): ?>
                                            <span class="badge bg-success course-status-badge">Published</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning course-status-badge">Draft</span>
                                        <?php endif; ?>
                                        
                                        <?php if ($course['is_featured']): ?>
                                            <span class="badge bg-info course-status-badge">Featured</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Price Badge -->
                                    <div class="position-absolute bottom-0 end-0 m-2">
                                        <span class="badge bg-dark course-status-badge">
                                            <?php echo $course['price'] > 0 ? 'PKR ' . number_format($course['price']) : 'Free'; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <a href="../course-detail.php?id=<?php echo $course['id']; ?>" 
                                           class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($course['title']); ?>
                                        </a>
                                    </h5>
                                    
                                    <p class="card-text text-muted small">
                                        <?php echo substr(strip_tags($course['description']), 0, 100); ?>...
                                    </p>
                                    
                                    <div class="row small text-muted mb-3">
                                        <div class="col-6">
                                            <i class="fas fa-users me-1"></i>
                                            <?php echo $course['total_enrollments'] ?: 0; ?> students
                                        </div>
                                        <div class="col-6 text-end">
                                            <i class="fas fa-star text-warning me-1"></i>
                                            <?php echo number_format($course['avg_rating'] ?: 0, 1); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="progress mb-3" style="height: 5px;">
                                        <div class="progress-bar bg-success" 
                                             style="width: <?php echo $course['total_enrollments'] > 0 ? ($course['completed_enrollments'] / $course['total_enrollments'] * 100) : 0; ?>%">
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php echo $course['completed_enrollments'] ?: 0; ?> completions
                                        </small>
                                        <small class="text-muted">
                                            Created: <?php echo date('M d, Y', strtotime($course['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-white">
                                    <div class="d-flex justify-content-between">
                                        <a href="course-analytics.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-chart-bar me-1"></i>Analytics
                                        </a>
                                        <a href="course-students.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-users me-1"></i>Students
                                        </a>
                                        <a href="edit-course.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Quick Stats -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Course Performance Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="h2 text-primary mb-1">
                                            <?php echo array_sum(array_column($courses, 'total_enrollments')); ?>
                                        </div>
                                        <div class="text-muted">Total Enrollments</div>
                                    </div>
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="h2 text-success mb-1">
                                            <?php 
                                            $total_rating = array_sum(array_column($courses, 'avg_rating'));
                                            $avg_rating = count($courses) > 0 ? $total_rating / count($courses) : 0;
                                            echo number_format($avg_rating, 1);
                                            ?>
                                        </div>
                                        <div class="text-muted">Average Rating</div>
                                    </div>
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="h2 text-warning mb-1">
                                            <?php echo array_sum(array_column($courses, 'completed_enrollments')); ?>
                                        </div>
                                        <div class="text-muted">Course Completions</div>
                                    </div>
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="h2 text-info mb-1">
                                            <?php 
                                            $total_revenue = 0;
                                            foreach ($courses as $course) {
                                                $total_revenue += $course['price'] * $course['total_enrollments'];
                                            }
                                            echo 'PKR ' . number_format($total_revenue);
                                            ?>
                                        </div>
                                        <div class="text-muted">Total Revenue</div>
                                    </div>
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
    <!-- Custom JS -->
    <script src="../js/dashboard.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize tabs
        $('#courseTabs a').on('click', function(e) {
            e.preventDefault();
            $(this).tab('show');
        });
        
        // Filter courses based on tab
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
            var tabId = $(e.target).attr('href').substr(1);
            filterCourses(tabId);
        });
        
        // Initialize tooltips
        $('[data-bs-toggle="tooltip"]').tooltip();
    });
    
    function filterCourses(tabId) {
        $('.course-card').show();
        
        switch(tabId) {
            case 'published':
                $('.course-card').each(function() {
                    if (!$(this).find('.badge.bg-success').length) {
                        $(this).hide();
                    }
                });
                break;
            case 'draft':
                $('.course-card').each(function() {
                    if (!$(this).find('.badge.bg-warning').length) {
                        $(this).hide();
                    }
                });
                break;
            case 'featured':
                $('.course-card').each(function() {
                    if (!$(this).find('.badge.bg-info').length) {
                        $(this).hide();
                    }
                });
                break;
        }
    }
    
    function confirmDelete(courseId) {
        if (confirm('Are you sure you want to delete this course? This action cannot be undone.')) {
            window.location.href = 'my-courses.php?action=delete&id=' + courseId;
        }
    }
    
    function confirmPublish(courseId) {
        if (confirm('Are you sure you want to publish this course? It will be visible to students.')) {
            window.location.href = 'my-courses.php?action=publish&id=' + courseId;
        }
    }
    
    function confirmUnpublish(courseId) {
        if (confirm('Are you sure you want to unpublish this course? It will no longer be visible to students.')) {
            window.location.href = 'my-courses.php?action=unpublish&id=' + courseId;
        }
    }
    </script>
</body>
</html>