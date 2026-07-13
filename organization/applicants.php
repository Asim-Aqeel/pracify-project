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

// Handle applicant actions
if (isset($_GET['action'])) {
    $application_id = $_GET['id'];
    
    switch ($_GET['action']) {
        case 'shortlist':
            $db->query("UPDATE job_applications SET application_status = 'shortlisted', status_changed_at = NOW() WHERE id = :id");
            $db->bind(':id', $application_id);
            $db->execute();
            
            // Send notification to student
            $db->query("SELECT student_id, job_id FROM job_applications WHERE id = :id");
            $db->bind(':id', $application_id);
            $app = $db->single();
            
            $auth = new Auth();
            $auth->sendNotification($app['student_id'], 'Application Shortlisted', 'Your application has been shortlisted!', 'job');
            
            $_SESSION['success'] = 'Application shortlisted';
            break;
            
        case 'reject':
            $db->query("UPDATE job_applications SET application_status = 'rejected', status_changed_at = NOW() WHERE id = :id");
            $db->bind(':id', $application_id);
            $db->execute();
            
            // Send notification to student
            $db->query("SELECT student_id FROM job_applications WHERE id = :id");
            $db->bind(':id', $application_id);
            $app = $db->single();
            
            $auth = new Auth();
            $auth->sendNotification($app['student_id'], 'Application Update', 'Your application status has been updated', 'job');
            
            $_SESSION['success'] = 'Application rejected';
            break;
            
        case 'schedule':
            $interview_date = $_POST['interview_date'];
            $interview_time = $_POST['interview_time'];
            $notes = $_POST['notes'];
            
            $db->query("UPDATE job_applications SET 
                       application_status = 'interview', 
                       status_changed_at = NOW(),
                       notes = CONCAT(IFNULL(notes, ''), '\nInterview scheduled: $interview_date $interview_time - $notes')
                       WHERE id = :id");
            $db->bind(':id', $application_id);
            $db->execute();
            
            // Send notification to student
            $db->query("SELECT student_id, job_id FROM job_applications WHERE id = :id");
            $db->bind(':id', $application_id);
            $app = $db->single();
            
            $auth = new Auth();
            $auth->sendNotification($app['student_id'], 'Interview Scheduled', 'An interview has been scheduled for your application.', 'job');
            
            $_SESSION['success'] = 'Interview scheduled';
            break;
    }
    
    header('Location: applicants.php');
    exit();
}

// Get filter parameters
$job_id = isset($_GET['job_id']) ? $_GET['job_id'] : 'all';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query for applicants
$query = "SELECT ja.*, 
                 j.title as job_title,
                 u.full_name as student_name,
                 u.email as student_email,
                 u.profile_picture,
                 u.skills,
                 u.education
          FROM job_applications ja
          JOIN jobs j ON ja.job_id = j.id
          JOIN users u ON ja.student_id = u.id
          WHERE j.organization_id = :user_id";
          
$params = [':user_id' => $user_id];

if ($job_id != 'all') {
    $query .= " AND ja.job_id = :job_id";
    $params[':job_id'] = $job_id;
}

if ($status != 'all') {
    $query .= " AND ja.application_status = :status";
    $params[':status'] = $status;
}

if ($search) {
    $query .= " AND (u.full_name LIKE :search OR u.email LIKE :search OR j.title LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY ja.applied_at DESC";

// Execute query
$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$applicants = $db->resultSet();

// Get jobs for filter dropdown
$db->query("SELECT id, title FROM jobs WHERE organization_id = :user_id ORDER BY title");
$db->bind(':user_id', $user_id);
$jobs = $db->resultSet();

// Get statistics
$db->query("SELECT 
            COUNT(*) as total_applications,
            SUM(CASE WHEN application_status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN application_status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted,
            SUM(CASE WHEN application_status = 'interview' THEN 1 ELSE 0 END) as interview,
            SUM(CASE WHEN application_status = 'accepted' THEN 1 ELSE 0 END) as accepted,
            SUM(CASE WHEN application_status = 'rejected' THEN 1 ELSE 0 END) as rejected
            FROM job_applications ja
            JOIN jobs j ON ja.job_id = j.id
            WHERE j.organization_id = :user_id");
$db->bind(':user_id', $user_id);
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applicants - Organization Dashboard</title>
    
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
                <li>
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Manage Jobs</span>
                    </a>
                </li>
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Applicants</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <button class="btn btn-primary" onclick="exportApplicants()">
                            <i class="fas fa-download me-2"></i>Export
                        </button>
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
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="h3 mb-1"><?php echo $stats['total_applications']; ?></div>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card border-start border-warning border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="h3 mb-1"><?php echo $stats['pending']; ?></div>
                                <small class="text-muted">Pending</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card border-start border-info border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="h3 mb-1"><?php echo $stats['shortlisted']; ?></div>
                                <small class="text-muted">Shortlisted</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card border-start border-purple border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="h3 mb-1"><?php echo $stats['interview']; ?></div>
                                <small class="text-muted">Interview</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card border-start border-success border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="h3 mb-1"><?php echo $stats['accepted']; ?></div>
                                <small class="text-muted">Accepted</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card border-start border-danger border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="h3 mb-1"><?php echo $stats['rejected']; ?></div>
                                <small class="text-muted">Rejected</small>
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
                                           placeholder="Search by name, email, or job title" 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Job</label>
                                <select name="job_id" class="form-control">
                                    <option value="all">All Jobs</option>
                                    <?php foreach($jobs as $job): ?>
                                        <option value="<?php echo $job['id']; ?>" 
                                                <?php echo $job_id == $job['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($job['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="shortlisted" <?php echo $status == 'shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
                                    <option value="interview" <?php echo $status == 'interview' ? 'selected' : ''; ?>>Interview</option>
                                    <option value="accepted" <?php echo $status == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="rejected" <?php echo $status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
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
                
                <!-- Applicants List -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Applicants List</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($applicants)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5>No applicants found</h5>
                                <p class="text-muted">Try changing your filters or promote your jobs to get more applications</p>
                                <a href="jobs.php" class="btn btn-primary">View Jobs</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Applicant</th>
                                            <th>Job</th>
                                            <th>Applied</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($applicants as $applicant): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="../uploads/profile-pictures/<?php echo $applicant['profile_picture'] ?: 'default.jpg'; ?>" 
                                                         class="rounded-circle me-2" width="40" height="40">
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($applicant['student_name']); ?></div>
                                                        <small class="text-muted"><?php echo $applicant['student_email']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($applicant['job_title']); ?></div>
                                            </td>
                                            <td>
                                                <?php echo date('M d, Y', strtotime($applicant['applied_at'])); ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $status_badges = [
                                                    'pending' => 'warning',
                                                    'shortlisted' => 'info',
                                                    'interview' => 'purple',
                                                    'accepted' => 'success',
                                                    'rejected' => 'danger'
                                                ];
                                                ?>
                                                <span class="badge bg-<?php echo $status_badges[$applicant['application_status']]; ?>">
                                                    <?php echo ucfirst($applicant['application_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" 
                                                            onclick="viewApplicant(<?php echo $applicant['id']; ?>)"
                                                            title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    
                                                    <?php if ($applicant['application_status'] == 'pending'): ?>
                                                        <button class="btn btn-outline-info" 
                                                                onclick="shortlistApplicant(<?php echo $applicant['id']; ?>)"
                                                                title="Shortlist">
                                                            <i class="fas fa-list"></i>
                                                        </button>
                                                        <button class="btn btn-outline-purple" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#scheduleModal"
                                                                data-app-id="<?php echo $applicant['id']; ?>"
                                                                title="Schedule Interview">
                                                            <i class="fas fa-calendar"></i>
                                                        </button>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="rejectApplicant(<?php echo $applicant['id']; ?>)"
                                                                title="Reject">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <a href="../ajax/download-resume.php?id=<?php echo $applicant['id']; ?>" 
                                                       class="btn btn-outline-success" title="Download Resume">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Schedule Interview Modal -->
    <div class="modal fade" id="scheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Schedule Interview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="applicants.php?action=schedule&id=" id="scheduleForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Interview Date *</label>
                            <input type="date" name="interview_date" class="form-control" required 
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Interview Time *</label>
                            <input type="time" name="interview_time" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="3" 
                                      placeholder="Add any additional notes or instructions"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Schedule Interview</button>
                    </div>
                </form>
            </div>
        </div>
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
        
        // Handle schedule modal
        $('#scheduleModal').on('show.bs.modal', function(event) {
            const button = $(event.relatedTarget);
            const appId = button.data('app-id');
            const form = $(this).find('#scheduleForm');
            form.attr('action', 'applicants.php?action=schedule&id=' + appId);
        });
    });
    
    function viewApplicant(appId) {
        window.open('applicant-details.php?id=' + appId, '_blank');
    }
    
    function shortlistApplicant(appId) {
        if (confirm('Shortlist this applicant?')) {
            window.location.href = 'applicants.php?action=shortlist&id=' + appId;
        }
    }
    
    function rejectApplicant(appId) {
        if (confirm('Reject this applicant?')) {
            window.location.href = 'applicants.php?action=reject&id=' + appId;
        }
    }
    
    function exportApplicants() {
        // Collect current filter parameters
        const params = new URLSearchParams(window.location.search);
        window.location.href = '../ajax/organization/export-applicants.php?' + params.toString();
    }
    </script>
</body>
</html>