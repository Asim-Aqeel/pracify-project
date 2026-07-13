<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Check if user is student
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

$db = new Database();

// Get filter parameters
$filter_type = $_GET['type'] ?? 'all';
$filter_location = $_GET['location'] ?? '';
$filter_experience = $_GET['experience'] ?? 'all';

// Build query for jobs
$query = "SELECT j.*, u.full_name as company_name, u.profile_picture as company_logo 
          FROM jobs j 
          JOIN users u ON j.organization_id = u.id 
          WHERE j.is_active = 1 
          AND (j.application_deadline IS NULL OR j.application_deadline >= CURDATE())";
          
$params = [];

if ($filter_type != 'all') {
    $query .= " AND j.job_type = :type";
    $params[':type'] = $filter_type;
}

if (!empty($filter_location)) {
    $query .= " AND (j.location LIKE :location OR j.city LIKE :location)";
    $params[':location'] = "%$filter_location%";
}

if ($filter_experience != 'all') {
    $query .= " AND j.experience_level = :experience";
    $params[':experience'] = $filter_experience;
}

$query .= " ORDER BY j.created_at DESC";

$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$jobs = $db->resultSet();

// Get saved jobs
$db->query("SELECT job_id FROM saved_jobs WHERE student_id = :user_id");
$db->bind(':user_id', $user_id);
$saved_jobs = $db->resultSet();
$saved_job_ids = array_column($saved_jobs, 'job_id');

// Get applied jobs
$db->query("SELECT job_id FROM job_applications WHERE student_id = :user_id");
$db->bind(':user_id', $user_id);
$applied_jobs = $db->resultSet();
$applied_job_ids = array_column($applied_jobs, 'job_id');

// Get job statistics
$db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN job_type = 'full-time' THEN 1 ELSE 0 END) as full_time,
    SUM(CASE WHEN job_type = 'part-time' THEN 1 ELSE 0 END) as part_time,
    SUM(CASE WHEN job_type = 'internship' THEN 1 ELSE 0 END) as internship,
    SUM(CASE WHEN job_type = 'remote' THEN 1 ELSE 0 END) as remote
    FROM jobs 
    WHERE is_active = 1 
    AND (application_deadline IS NULL OR application_deadline >= CURDATE())");
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Jobs - Student Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .job-card {
            border-left: 4px solid #3498db;
            transition: all 0.3s;
        }
        .job-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .job-card.featured {
            border-left-color: #f1c40f;
            background: linear-gradient(to right, #fff9e6, white);
        }
        .job-type-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .salary-range {
            color: #2ecc71;
            font-weight: bold;
        }
        .job-actions {
            opacity: 0;
            transition: opacity 0.3s;
        }
        .job-card:hover .job-actions {
            opacity: 1;
        }
    </style>
</head>
<body>
    <!-- Student Dashboard Layout -->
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
                <small class="text-muted">Student</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="courses.php">
                        <i class="fas fa-book"></i>
                        <span>My Courses</span>
                    </a>
                </li>
                <li>
                    <a href="enrollments.php">
                        <i class="fas fa-play-circle"></i>
                        <span>Continue Learning</span>
                    </a>
                </li>
                <li>
                    <a href="certificates.php">
                        <i class="fas fa-certificate"></i>
                        <span>Certificates</span>
                    </a>
                </li>
                <li class="active">
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Find Jobs</span>
                    </a>
                </li>
                <li>
                    <a href="applications.php">
                        <i class="fas fa-file-alt"></i>
                        <span>My Applications</span>
                    </a>
                </li>
                <li>
                    <a href="network.php">
                        <i class="fas fa-users"></i>
                        <span>Network</span>
                    </a>
                </li>
                <li>
                    <a href="messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
                    </a>
                </li>
                <li>
                    <a href="referrals.php">
                        <i class="fas fa-share-alt"></i>
                        <span>Refer & Earn</span>
                    </a>
                </li>
                <li>
                    <a href="profile.php">
                        <i class="fas fa-user"></i>
                        <span>Profile</span>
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
                        <h4 class="mb-0 ms-3">Find Jobs</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="applications.php" class="btn btn-outline-primary me-3">
                            <i class="fas fa-file-alt me-2"></i>My Applications
                        </a>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#resumeModal">
                            <i class="fas fa-upload me-2"></i>Upload Resume
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Job Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Jobs</div>
                                        <div class="h4 mb-0"><?php echo $stats['total']; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-briefcase fa-2x"></i>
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
                                        <div class="text-muted small">Full Time</div>
                                        <div class="h4 mb-0"><?php echo $stats['full_time']; ?></div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-user-tie fa-2x"></i>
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
                                        <div class="text-muted small">Internships</div>
                                        <div class="h4 mb-0"><?php echo $stats['internship']; ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-graduation-cap fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-info border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Remote</div>
                                        <div class="h4 mb-0"><?php echo $stats['remote']; ?></div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-laptop-house fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Search and Filters -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Job Type</label>
                                <select name="type" class="form-control">
                                    <option value="all" <?php echo $filter_type == 'all' ? 'selected' : ''; ?>>All Types</option>
                                    <option value="full-time" <?php echo $filter_type == 'full-time' ? 'selected' : ''; ?>>Full Time</option>
                                    <option value="part-time" <?php echo $filter_type == 'part-time' ? 'selected' : ''; ?>>Part Time</option>
                                    <option value="internship" <?php echo $filter_type == 'internship' ? 'selected' : ''; ?>>Internship</option>
                                    <option value="remote" <?php echo $filter_type == 'remote' ? 'selected' : ''; ?>>Remote</option>
                                    <option value="contract" <?php echo $filter_type == 'contract' ? 'selected' : ''; ?>>Contract</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" 
                                       placeholder="City or Country" value="<?php echo htmlspecialchars($filter_location); ?>">
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Experience Level</label>
                                <select name="experience" class="form-control">
                                    <option value="all" <?php echo $filter_experience == 'all' ? 'selected' : ''; ?>>All Levels</option>
                                    <option value="entry" <?php echo $filter_experience == 'entry' ? 'selected' : ''; ?>>Entry Level</option>
                                    <option value="mid" <?php echo $filter_experience == 'mid' ? 'selected' : ''; ?>>Mid Level</option>
                                    <option value="senior" <?php echo $filter_experience == 'senior' ? 'selected' : ''; ?>>Senior Level</option>
                                    <option value="executive" <?php echo $filter_experience == 'executive' ? 'selected' : ''; ?>>Executive</option>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-2"></i>Search Jobs
                                    </button>
                                    <a href="jobs.php" class="btn btn-outline-secondary">Reset Filters</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Job Listings -->
                <div class="row">
                    <?php if (empty($jobs)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-briefcase fa-4x text-muted mb-3"></i>
                            <h5>No jobs found</h5>
                            <p class="text-muted">Try adjusting your search filters</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($jobs as $job): 
                            $is_saved = in_array($job['id'], $saved_job_ids);
                            $is_applied = in_array($job['id'], $applied_job_ids);
                        ?>
                        <div class="col-md-6 mb-4">
                            <div class="card job-card h-100 <?php echo $job['is_featured'] ? 'featured' : ''; ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div class="d-flex align-items-center">
                                            <img src="../uploads/profile-pictures/<?php echo $job['company_logo'] ?: 'default.jpg'; ?>" 
                                                 class="rounded-circle me-3" width="50" height="50">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($job['title']); ?></h6>
                                                <small class="text-muted"><?php echo $job['company_name']; ?></small>
                                            </div>
                                        </div>
                                        <div class="job-actions">
                                            <button class="btn btn-sm btn-link text-muted" 
                                                    onclick="toggleSaveJob(<?php echo $job['id']; ?>, this)">
                                                <i class="<?php echo $is_saved ? 'fas' : 'far'; ?> fa-bookmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <span class="badge bg-primary job-type-badge"><?php echo ucfirst(str_replace('-', ' ', $job['job_type'])); ?></span>
                                        <span class="badge bg-info job-type-badge"><?php echo $job['location']; ?></span>
                                        <span class="badge bg-secondary job-type-badge"><?php echo ucfirst($job['experience_level']); ?></span>
                                        <?php if ($job['is_remote']): ?>
                                            <span class="badge bg-success job-type-badge">Remote</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <p class="card-text small mb-3"><?php echo substr(strip_tags($job['description']), 0, 150); ?>...</p>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="salary-range">
                                            PKR <?php echo number_format($job['salary_range_min']); ?> - 
                                            <?php echo number_format($job['salary_range_max']); ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo $job['applications_count']; ?> applications
                                        </small>
                                    </div>
                                </div>
                                <div class="card-footer bg-white">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            Posted: <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                                            <?php if ($job['application_deadline']): ?>
                                                <br>Deadline: <?php echo date('M d, Y', strtotime($job['application_deadline'])); ?>
                                            <?php endif; ?>
                                        </small>
                                        <div class="btn-group btn-group-sm">
                                            <a href="job-detail.php?id=<?php echo $job['id']; ?>" 
                                               class="btn btn-outline-primary">View Details</a>
                                            <?php if ($is_applied): ?>
                                                <button class="btn btn-success" disabled>Applied</button>
                                            <?php else: ?>
                                                <button class="btn btn-primary" 
                                                        onclick="applyForJob(<?php echo $job['id']; ?>)">Apply Now</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Job Search Tips -->
                <div class="card shadow-sm mt-5">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Job Search Tips</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-file-alt fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6>Update Your Resume</h6>
                                        <p class="small text-muted">Make sure your resume is up-to-date with your latest skills and experience.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-certificate fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6>Complete Courses</h6>
                                        <p class="small text-muted">Add relevant certifications to your profile to stand out to employers.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-users fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6>Network</h6>
                                        <p class="small text-muted">Connect with professionals and companies to discover hidden opportunities.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Resume Upload Modal -->
    <div class="modal fade" id="resumeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload Resume</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="resumeForm" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Select Resume File</label>
                            <input type="file" class="form-control" name="resume" accept=".pdf,.doc,.docx">
                            <small class="text-muted">Supported formats: PDF, DOC, DOCX (Max: 5MB)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Or Create Online Resume</label>
                            <a href="create-resume.php" class="btn btn-outline-primary w-100">Create Online Resume</a>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="uploadResume()">Upload</button>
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
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function toggleSaveJob(jobId, button) {
        $.ajax({
            url: '../ajax/toggle-save-job.php',
            method: 'POST',
            data: {
                job_id: jobId,
                user_id: <?php echo $user_id; ?>
            },
            success: function(response) {
                if (response.success) {
                    const icon = $(button).find('i');
                    if (response.saved) {
                        icon.removeClass('far').addClass('fas');
                    } else {
                        icon.removeClass('fas').addClass('far');
                    }
                }
            }
        });
    }
    
    function applyForJob(jobId) {
        // Open application modal or redirect to application page
        window.location.href = 'job-apply.php?id=' + jobId;
    }
    
    function uploadResume() {
        const formData = new FormData(document.getElementById('resumeForm'));
        formData.append('user_id', <?php echo $user_id; ?>);
        
        $.ajax({
            url: '../ajax/upload-resume.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    alert('Resume uploaded successfully!');
                    $('#resumeModal').modal('hide');
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
    </script>
</body>
</html>