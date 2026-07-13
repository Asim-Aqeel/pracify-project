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

// Get jobs the user hasn't applied to with approaching deadlines
$db->query("SELECT id, title, application_deadline 
            FROM jobs 
            WHERE is_active = 1 
            AND application_deadline >= CURDATE()
            AND id NOT IN (SELECT job_id FROM job_applications WHERE student_id = :user_id)
            ORDER BY application_deadline ASC LIMIT 4");
$db->bind(':user_id', $user_id);
$deadlines = $db->resultSet();

if (empty($deadlines)) {
    echo '<div class="text-center py-4">
            <p class="text-muted mb-0">No upcoming job deadlines.</p>
          </div>';
    exit;
}
?>
<ul class="list-group list-group-flush">
<?php foreach ($deadlines as $job): 
    $days_left = (strtotime($job['application_deadline']) - time()) / (60 * 60 * 24);
    $text_class = $days_left <= 3 ? 'text-danger fw-bold' : 'text-warning';
?>
    <li class="list-group-item px-0 py-3 border-bottom">
        <div class="d-flex justify-content-between align-items-center">
            <div class="text-truncate pe-3">
                <h6 class="mb-1 text-truncate">
                    <a href="job-detail.php?id=<?php echo $job['id']; ?>" class="text-decoration-none text-dark">
                        <?php echo htmlspecialchars($job['title']); ?>
                    </a>
                </h6>
            </div>
            <div class="text-end" style="min-width: 80px;">
                <small class="<?php echo $text_class; ?>">
                    <i class="far fa-clock"></i> <?php echo ceil($days_left); ?> days left
                </small>
            </div>
        </div>
    </li>
<?php endforeach; ?>
</ul>
