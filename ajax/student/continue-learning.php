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

$db->query("SELECT c.id, c.title, c.thumbnail, e.progress_percentage 
            FROM enrollments e 
            JOIN courses c ON e.course_id = c.id 
            WHERE e.student_id = :user_id 
            AND e.status = 'active'
            AND e.progress_percentage < 100
            ORDER BY e.last_accessed DESC LIMIT 3");
$db->bind(':user_id', $user_id);
$courses = $db->resultSet();

if (empty($courses)) {
    echo '<div class="text-center py-4">
            <p class="text-muted mb-0">No active courses. <a href="courses.php">Browse courses</a> to start learning.</p>
          </div>';
    exit;
}

?>
<ul class="list-group list-group-flush">
<?php foreach ($courses as $course): ?>
    <li class="list-group-item px-0 py-3 border-bottom">
        <div class="row align-items-center">
            <div class="col-auto">
                <img src="../uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                     alt="" class="rounded" width="60" height="40" style="object-fit: cover;">
            </div>
            <div class="col">
                <h6 class="mb-1 text-truncate">
                    <a href="course-view.php?id=<?php echo $course['id']; ?>" class="text-decoration-none text-dark">
                        <?php echo htmlspecialchars($course['title']); ?>
                    </a>
                </h6>
                <div class="progress" style="height: 5px;">
                    <div class="progress-bar bg-success" style="width: <?php echo $course['progress_percentage']; ?>%"></div>
                </div>
            </div>
            <div class="col-auto">
                <a href="course-view.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-primary rounded-circle">
                    <i class="fas fa-play"></i>
                </a>
            </div>
        </div>
    </li>
<?php endforeach; ?>
</ul>
