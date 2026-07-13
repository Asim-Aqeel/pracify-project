<?php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/session.php';
require_once '../../includes/auth.php';

if (!isset($_GET['user_id'])) {
    exit;
}

$user_id = $_GET['user_id'];
$db = new Database();

$db->query("SELECT c.*, e.progress_percentage, e.last_accessed 
            FROM enrollments e 
            JOIN courses c ON e.course_id = c.id 
            WHERE e.student_id = :user_id 
            AND e.status = 'active'
            AND e.progress_percentage < 100
            ORDER BY e.last_accessed DESC");
$db->bind(':user_id', $user_id);
$courses = $db->resultSet();

if (empty($courses)) {
    echo '<div class="col-12 text-center py-5">
            <i class="fas fa-play-circle fa-4x text-muted mb-3"></i>
            <h5>No courses in progress</h5>
            <p class="text-muted">You have either completed all your courses or haven\'t started any yet.</p>
          </div>';
    exit;
}

foreach ($courses as $course):
?>
<div class="col-md-6 col-lg-4 mb-4">
    <div class="card course-card h-100 shadow-sm border-0">
        <div class="course-thumbnail position-relative">
            <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                 class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>">
            <div class="course-badge">
                <span class="badge bg-warning text-dark">In Progress</span>
            </div>
        </div>
        <div class="card-body">
            <h6 class="card-title fw-bold">
                <a href="course-view.php?id=<?php echo $course['id']; ?>" class="text-decoration-none text-dark">
                    <?php echo htmlspecialchars($course['title']); ?>
                </a>
            </h6>
            
            <div class="course-progress mb-3 mt-3">
                <div class="d-flex justify-content-between mb-1">
                    <small class="text-muted">Current Progress</small>
                    <small class="text-muted fw-bold"><?php echo $course['progress_percentage']; ?>%</small>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-warning" 
                         style="width: <?php echo $course['progress_percentage']; ?>%"></div>
                </div>
            </div>
            
            <small class="text-muted">
                <i class="fas fa-clock me-1"></i> Last accessed: 
                <?php echo $course['last_accessed'] ? date('M j, Y', strtotime($course['last_accessed'])) : 'Not started'; ?>
            </small>
        </div>
        <div class="card-footer bg-white border-top-0 pt-0">
            <a href="course-view.php?id=<?php echo $course['id']; ?>" class="btn btn-outline-primary w-100">
                Resume Learning
            </a>
        </div>
    </div>
</div>
<?php endforeach; ?>
