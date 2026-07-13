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

$db->query("SELECT j.id, j.title, o.full_name as organization_name, a.application_status, a.applied_at 
            FROM job_applications a 
            JOIN jobs j ON a.job_id = j.id 
            JOIN users o ON j.organization_id = o.id 
            WHERE a.student_id = :user_id 
            ORDER BY a.applied_at DESC LIMIT 5");
$db->bind(':user_id', $user_id);
$applications = $db->resultSet();

if (empty($applications)) {
    echo '<div class="text-center py-4">
            <p class="text-muted mb-0">No recent applications found.</p>
          </div>';
    exit;
}

?>
<ul class="list-group list-group-flush">
<?php foreach ($applications as $app): 
    $statusClass = 'secondary';
    if ($app['application_status'] == 'shortlisted' || $app['application_status'] == 'interview') $statusClass = 'warning';
    if ($app['application_status'] == 'accepted') $statusClass = 'success';
    if ($app['application_status'] == 'rejected') $statusClass = 'danger';
    if ($app['application_status'] == 'pending') $statusClass = 'primary';
?>
    <li class="list-group-item px-0 py-3 border-bottom">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-1"><?php echo htmlspecialchars($app['title']); ?></h6>
                <small class="text-muted"><?php echo htmlspecialchars($app['organization_name']); ?></small>
            </div>
            <div class="text-end">
                <span class="badge bg-<?php echo $statusClass; ?> mb-1"><?php echo ucfirst($app['application_status']); ?></span>
                <br>
                <small class="text-muted"><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></small>
            </div>
        </div>
    </li>
<?php endforeach; ?>
</ul>
