<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Check if user is organization
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'organization') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

$db = new Database();

// Handle actions
if (isset($_GET['action'])) {
    $job_id = $_GET['id'];
    
    switch ($_GET['action']) {
        case 'delete':
            $db->query("DELETE FROM jobs WHERE id = :id AND organization_id = :org_id");
            $db->bind(':id', $job_id);
            $db->bind(':org_id', $user_id);
            $db->execute();
            $_SESSION['success'] = 'Job deleted successfully';
            break;
            
        case 'activate':
            $db->query("UPDATE jobs SET is_active = 1 WHERE id = :id AND organization_id = :org_id");
            $db->bind(':id', $job_id);
            $db->bind(':org_id', $user_id);
            $db->execute();
            $_SESSION['success'] = 'Job activated successfully';
            break;
            
        case 'deactivate':
            $db->query("UPDATE jobs SET is_active = 0 WHERE id = :id AND organization_id = :org_id");
            $db->bind(':id', $job_id);
            $db->bind(':org_id', $user_id);
            $db->execute();
            $_SESSION['success'] = 'Job deactivated successfully';
            break;
    }
    
    header('Location: jobs.php');
    exit();
}

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$type = isset($_GET['type']) ? $_GET['type'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT j.*, 
                 COUNT(ja.id) as application_count,
                 SUM(CASE WHEN ja.application_status = 'pending' THEN 1 ELSE 0 END) as pending_count
          FROM jobs j
          LEFT JOIN job_applications ja ON j.id = ja.job_id
          WHERE j.organization_id = :user_id";
          
$params = [':user_id' => $user_id];

if ($search) {
    $query .= " AND (j.title LIKE :search OR j.description LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($status == 'active') {
    $query .= " AND j.is_active = 1";
} elseif ($status == 'inactive') {
    $query .= " AND j.is_active = 0";
} elseif ($status == 'expired') {
    $query .= " AND j.application_deadline < CURDATE()";
}

if ($type != 'all') {
    $query .= " AND j.job_type = :type";
    $params[':type'] = $type;
}

$query .= " GROUP BY j.id ORDER BY j.created_at DESC";

// Execute query
$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$jobs = $db->resultSet();

// Get job statistics
$db->query("SELECT 
            COUNT(*) as total_jobs,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_jobs,
            SUM(CASE WHEN application_deadline < CURDATE() THEN 1 ELSE 0 END) as expired_jobs,
            SUM(views_count) as total_views,
            SUM(applications_count) as total_applications
            FROM jobs WHERE organization_id = :user_id");
$db->bind(':user_id', $user_id);
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Jobs - Organization Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <!-- Organization Dashboard Layout -->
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
                <small class="text-muted">Organization</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="post-job.php">
                        <i class="fas fa-plus-circle"></i>
                        <span>Post New Job</span>
                    </a>
                </li>
                <li class="active">
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Manage Jobs</span>
                    </a>
                </li>
                <li>
                    <a href="applicants.php">
                        <i class="fas fa-users"></i>
                        <span>Applicants</span>
                    </a>
                </li>
                <li>
                    <a href="candidates.php">
                        <i class="fas fa-user-check"></i>
                        <span>Candidates</span>
                    </a>
                </li>
                <li>
                    <a href="company-profile.php">
                        <i class="fas fa-building"></i>
                        <span>Company Profile</span>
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
                        <h4 class="mb-0 ms-3">Manage Jobs</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="post-job.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Post New Job
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Jobs</div>
                                        <div class="h4 mb-0"><?php echo $stats['total_jobs']; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-briefcase fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-success border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Active Jobs</div>
                                        <div class="h4 mb-0"><?php echo $stats['active_jobs']; ?></div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-warning border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Applications</div>
                                        <div class="h4 mb-0"><?php echo $stats['total_applications']; ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-file-alt fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-start border-info border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Views</div>
                                        <div class="h4 mb-0"><?php echo $stats['total_views']; ?></div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-eye fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Search</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Search jobs..." value="<?php echo htmlspecialchars($search); ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="expired" <?php echo $status == 'expired' ? 'selected' : ''; ?>>Expired</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Job Type</label>
                                <select name="type" class="form-control">
                                    <option value="all" <?php echo $type == 'all' ? 'selected' : ''; ?>>All Types</option>
                                    <option value="full-time" <?php echo $type == 'full-time' ? 'selected' : ''; ?>>Full Time</option>
                                    <option value="part-time" <?php echo $type == 'part-time' ? 'selected' : ''; ?>>Part Time</option>
                                    <option value="internship" <?php echo $type == 'internship' ? 'selected' : ''; ?>>Internship</option>
                                    <option value="contract" <?php echo $type == 'contract' ? 'selected' : ''; ?>>Contract</option>
                                    <option value="remote" <?php echo $type == 'remote' ? 'selected' : ''; ?>>Remote</option>
                                </select>
                            </div>
                            
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Jobs List -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Jobs List</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-primary" onclick="exportJobs()">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Type</th>
                                        <th>Applications</th>
                                        <th>Deadline</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($jobs)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-briefcase fa-3x text-muted mb-3"></i>
                                                <h5>No jobs found</h5>
                                                <p class="text-muted">Start by posting your first job</p>
                                                <a href="post-job.php" class="btn btn-primary">Post New Job</a>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($jobs as $job): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($job['title']); ?></div>
                                                <small class="text-muted">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo $job['is_remote'] ? 'Remote' : ($job['location'] ?: 'N/A'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo ucfirst($job['job_type']); ?></span>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <span class="badge bg-primary mb-1"><?php echo $job['application_count']; ?> Total</span>
                                                    <span class="badge bg-warning"><?php echo $job['pending_count']; ?> Pending</span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($job['application_deadline']): ?>
                                                    <?php 
                                                    $deadline = strtotime($job['application_deadline']);
                                                    $today = strtotime(date('Y-m-d'));
                                                    $diff = ($deadline - $today) / (60 * 60 * 24);
                                                    ?>
                                                    <div class="fw-bold"><?php echo date('M d, Y', $deadline); ?></div>
                                                    <small class="<?php echo $diff < 0 ? 'text-danger' : ($diff <= 7 ? 'text-warning' : 'text-success'); ?>">
                                                        <?php echo $diff < 0 ? 'Expired' : ($diff . ' days left'); ?>
                                                    </small>
                                                <?php else: ?>
                                                    <span class="text-muted">No deadline</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($job['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="job-applicants.php?id=<?php echo $job['id']; ?>" 
                                                       class="btn btn-outline-primary" title="View Applicants">
                                                        <i class="fas fa-users"></i>
                                                    </a>
                                                    <a href="edit-job.php?id=<?php echo $job['id']; ?>" 
                                                       class="btn btn-outline-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if ($job['is_active']): ?>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="deactivateJob(<?php echo $job['id']; ?>)" 
                                                                title="Deactivate">
                                                            <i class="fas fa-pause"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-outline-success" 
                                                                onclick="activateJob(<?php echo $job['id']; ?>)" 
                                                                title="Activate">
                                                            <i class="fas fa-play"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="deleteJob(<?php echo $job['id']; ?>)" 
                                                            title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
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
    
    <script>
    $(document).ready(function() {
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function deleteJob(jobId) {
        if (confirm('Are you sure you want to delete this job? This action cannot be undone.')) {
            window.location.href = 'jobs.php?action=delete&id=' + jobId;
        }
    }
    
    function activateJob(jobId) {
        if (confirm('Activate this job?')) {
            window.location.href = 'jobs.php?action=activate&id=' + jobId;
        }
    }
    
    function deactivateJob(jobId) {
        if (confirm('Deactivate this job?')) {
            window.location.href = 'jobs.php?action=deactivate&id=' + jobId;
        }
    }
    
    function exportJobs() {
        // Collect current filter parameters
        const params = new URLSearchParams(window.location.search);
        window.location.href = '../ajax/organization/export-jobs.php?' + params.toString();
    }
    </script>
</body>
</html>