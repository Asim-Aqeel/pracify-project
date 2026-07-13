<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Check if user is admin
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();

// Handle course actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'approve':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET status = 'approved', is_published = 1 WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Course approved successfully';
            }
            break;
            
        case 'reject':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET status = 'rejected' WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Course rejected';
            }
            break;
            
        case 'delete':
            if (isset($_GET['id'])) {
                $db->query("DELETE FROM courses WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Course deleted successfully';
            }
            break;
            
        case 'feature':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET is_featured = 1 WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Course featured successfully';
            }
            break;
            
        case 'unfeature':
            if (isset($_GET['id'])) {
                $db->query("UPDATE courses SET is_featured = 0 WHERE id = :id");
                $db->bind(':id', $_GET['id']);
                $db->execute();
                $_SESSION['success'] = 'Course unfeatured';
            }
            break;
    }
    header('Location: courses.php');
    exit();
}

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_category = $_GET['category'] ?? 'all';

// Build query
$query = "SELECT c.*, u.full_name as instructor_name FROM courses c JOIN users u ON c.instructor_id = u.id";
$where = [];
$params = [];

if ($filter_status != 'all') {
    $where[] = "c.status = :status";
    $params[':status'] = $filter_status;
}

if ($filter_category != 'all') {
    $where[] = "c.category = :category";
    $params[':category'] = $filter_category;
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " ORDER BY c.created_at DESC";

// Execute query
$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$courses = $db->resultSet();

// Get course statistics
$db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM courses");
$stats = $db->single();

// Get categories
$db->query("SELECT DISTINCT category FROM courses WHERE category IS NOT NULL");
$categories = $db->resultSet();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - Admin Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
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
                <img src="../uploads/profile-pictures/<?php echo $auth->getCurrentUser()['profile_picture']; ?>" 
                     class="rounded-circle mb-3" width="80" height="80">
                <h6 class="mb-1"><?php echo $auth->getCurrentUser()['full_name']; ?></h6>
                <small class="text-muted">Administrator</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Manage Courses</h4>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <!-- Course Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Courses</div>
                                        <div class="h4 mb-0"><?php echo $stats['total']; ?></div>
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
                                        <div class="text-muted small">Approved</div>
                                        <div class="h4 mb-0"><?php echo $stats['approved']; ?></div>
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
                                        <div class="text-muted small">Pending</div>
                                        <div class="h4 mb-0"><?php echo $stats['pending']; ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-danger border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Rejected</div>
                                        <div class="h4 mb-0"><?php echo $stats['rejected']; ?></div>
                                    </div>
                                    <div class="text-danger">
                                        <i class="fas fa-times-circle fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="draft" <?php echo $filter_status == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                    <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $filter_status == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $filter_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Category</label>
                                <select name="category" class="form-control">
                                    <option value="all" <?php echo $filter_category == 'all' ? 'selected' : ''; ?>>All Categories</option>
                                    <?php foreach($categories as $category): ?>
                                        <?php if (!empty($category['category'])): ?>
                                            <option value="<?php echo $category['category']; ?>" 
                                                <?php echo $filter_category == $category['category'] ? 'selected' : ''; ?>>
                                                <?php echo $category['category']; ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                                <a href="courses.php" class="btn btn-outline-secondary ms-2">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Courses Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">All Courses</h5>
                        <div class="d-flex gap-2">
                            <input type="text" class="form-control form-control-sm" placeholder="Search courses..." id="searchInput">
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="coursesTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Course</th>
                                        <th>Instructor</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Students</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($courses as $course): ?>
                                    <tr>
                                        <td><?php echo $course['id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                                                     class="rounded me-2" width="50" height="50">
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars(substr($course['title'], 0, 40)); ?>...</div>
                                                    <small class="text-muted"><?php echo $course['level']; ?> level</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo $course['instructor_name']; ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $course['category'] ?: 'Uncategorized'; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($course['price'] == 0): ?>
                                                <span class="badge bg-success">Free</span>
                                            <?php else: ?>
                                                PKR <?php echo number_format($course['price']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $course['total_students']; ?></td>
                                        <td>
                                            <?php if ($course['status'] == 'approved'): ?>
                                                <span class="badge bg-success">Approved</span>
                                            <?php elseif ($course['status'] == 'pending'): ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php elseif ($course['status'] == 'draft'): ?>
                                                <span class="badge bg-secondary">Draft</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($course['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="../course-detail.php?id=<?php echo $course['id']; ?>" 
                                                   class="btn btn-outline-primary" target="_blank">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($course['status'] == 'pending'): ?>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="approveCourse(<?php echo $course['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="rejectCourse(<?php echo $course['id']; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($course['is_featured']): ?>
                                                    <button class="btn btn-warning" 
                                                            onclick="unfeatureCourse(<?php echo $course['id']; ?>)">
                                                        <i class="fas fa-star"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-warning" 
                                                            onclick="featureCourse(<?php echo $course['id']; ?>)">
                                                        <i class="far fa-star"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-outline-danger" 
                                                        onclick="deleteCourse(<?php echo $course['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#coursesTable').DataTable({
            pageLength: 10,
            responsive: true
        });
        
        // Search functionality
        $('#searchInput').on('keyup', function() {
            $('#coursesTable').DataTable().search(this.value).draw();
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function approveCourse(courseId) {
        if (confirm('Are you sure you want to approve this course?')) {
            window.location.href = 'courses.php?action=approve&id=' + courseId;
        }
    }
    
    function rejectCourse(courseId) {
        if (confirm('Are you sure you want to reject this course?')) {
            window.location.href = 'courses.php?action=reject&id=' + courseId;
        }
    }
    
    function featureCourse(courseId) {
        if (confirm('Are you sure you want to feature this course?')) {
            window.location.href = 'courses.php?action=feature&id=' + courseId;
        }
    }
    
    function unfeatureCourse(courseId) {
        if (confirm('Are you sure you want to remove this course from featured?')) {
            window.location.href = 'courses.php?action=unfeature&id=' + courseId;
        }
    }
    
    function deleteCourse(courseId) {
        if (confirm('Are you sure you want to delete this course? This action cannot be undone.')) {
            window.location.href = 'courses.php?action=delete&id=' + courseId;
        }
    }
    </script>
</body>
</html>