<?php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/session.php';
require_once '../../includes/auth.php';

$session = new Session();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo '<div class="alert alert-danger">Please login to view available courses.</div>';
    exit;
}

$user_id = $_SESSION['user_id'];
$db = new Database();

// Get courses the student is NOT enrolled in and are published
$db->query("SELECT c.*, u.full_name as instructor_name 
            FROM courses c 
            JOIN users u ON c.instructor_id = u.id 
            WHERE c.is_published = 1 
            AND c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = :user_id)
            ORDER BY c.created_at DESC");
$db->bind(':user_id', $user_id);
$courses = $db->resultSet();

if (empty($courses)) {
    echo '<div class="col-12 text-center py-4">
            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
            <p>No new courses available to enroll right now.</p>
          </div>';
    exit;
}

foreach ($courses as $course):
?>
<div class="col-md-6 mb-4">
    <div class="card h-100 shadow-sm border-0">
        <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
             class="card-img-top" style="height: 140px; object-fit: cover;" alt="<?php echo htmlspecialchars($course['title']); ?>">
        <div class="card-body p-3">
            <h6 class="card-title fw-bold text-truncate" title="<?php echo htmlspecialchars($course['title']); ?>">
                <?php echo htmlspecialchars($course['title']); ?>
            </h6>
            <p class="small text-muted mb-2">By <?php echo htmlspecialchars($course['instructor_name']); ?></p>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="fw-bold text-primary">
                    <?php if ($course['discount_price'] > 0): ?>
                        PKR <?php echo number_format($course['discount_price']); ?>
                        <br><small class="text-muted text-decoration-line-through">PKR <?php echo number_format($course['price']); ?></small>
                    <?php else: ?>
                        <?php echo $course['price'] > 0 ? 'PKR ' . number_format($course['price']) : 'Free'; ?>
                    <?php endif; ?>
                </div>
                <button class="btn btn-sm btn-primary enroll-btn" data-course-id="<?php echo $course['id']; ?>">
                    Enroll <i class="fas fa-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
