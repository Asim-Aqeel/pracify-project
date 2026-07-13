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

// Get job applications
$db->query("SELECT ja.*, j.title as job_title, j.location, j.job_type, 
                   j.salary_range_min, j.salary_range_max, u.full_name as company_name_actual
            FROM job_applications ja 
            JOIN jobs j ON ja.job_id = j.id 
            JOIN users u ON j.organization_id = u.id 
            WHERE ja.student_id = :user_id 
            ORDER BY ja.applied_at DESC");
$db->bind(':user_id', $user_id);
$applications = $db->resultSet();

// Count applications by status
$status_counts = [
    'pending' => 0,
    'reviewed' => 0,
    'shortlisted' => 0,
    'interview' => 0,
    'accepted' => 0,
    'rejected' => 0
];

foreach ($applications as $app) {
    $status_counts[$app['application_status']]++;
}

$total_applications = count($applications);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - Student Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-reviewed { background-color: #17a2b8; color: #fff; }
        .status-shortlisted { background-color: #28a745; color: #fff; }
        .status-interview { background-color: #6f42c1; color: #fff; }
        .status-accepted { background-color: #20c997; color: #fff; }
        .status-rejected { background-color: #dc3545; color: #fff; }
        .application-card {
            border-left: 4px solid #3498db;
            transition: all 0.3s;
        }
        .application-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
                <li>
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Find Jobs</span>
                    </a>
                </li>
                <li class="active">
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
                        <h4 class="mb-0 ms-3">My Job Applications</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="jobs.php" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Find More Jobs
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Application Stats -->
                <div class="row mb-4">
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="text-muted small">Total</div>
                                <div class="h4 mb-0"><?php echo $total_applications; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card border-start border-warning border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="text-muted small">Pending</div>
                                <div class="h4 mb-0"><?php echo $status_counts['pending']; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card border-start border-info border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="text-muted small">Reviewed</div>
                                <div class="h4 mb-0"><?php echo $status_counts['reviewed']; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card border-start border-success border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="text-muted small">Shortlisted</div>
                                <div class="h4 mb-0"><?php echo $status_counts['shortlisted']; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card border-start border-purple border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="text-muted small">Interview</div>
                                <div class="h4 mb-0"><?php echo $status_counts['interview']; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card border-start border-danger border-4 shadow-sm">
                            <div class="card-body text-center">
                                <div class="text-muted small">Rejected</div>
                                <div class="h4 mb-0"><?php echo $status_counts['rejected']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Application Filter Tabs -->
                <ul class="nav nav-tabs mb-4" id="applicationTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#all">All Applications</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#pending">Pending (<?php echo $status_counts['pending']; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#shortlisted">Shortlisted (<?php echo $status_counts['shortlisted']; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#interview">Interview (<?php echo $status_counts['interview']; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#accepted">Accepted (<?php echo $status_counts['accepted']; ?>)</a>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- All Applications -->
                    <div class="tab-pane fade show active" id="all">
                        <?php if (empty($applications)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
                                <h5>No applications yet</h5>
                                <p class="text-muted mb-4">Start applying for jobs to track your applications here</p>
                                <a href="jobs.php" class="btn btn-primary">Browse Jobs</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Job Title</th>
                                            <th>Company</th>
                                            <th>Applied Date</th>
                                            <th>Status</th>
                                            <th>Salary Range</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($applications as $application): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($application['job_title']); ?></div>
                                                <small class="text-muted"><?php echo $application['job_type']; ?> • <?php echo $application['location']; ?></small>
                                            </td>
                                            <td><?php echo $application['company_name_actual']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($application['applied_at'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $application['application_status']; ?>">
                                                    <?php echo ucfirst($application['application_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                PKR <?php echo number_format($application['salary_range_min']); ?> - 
                                                <?php echo number_format($application['salary_range_max']); ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" 
                                                            onclick="viewApplication(<?php echo $application['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="withdrawApplication(<?php echo $application['id']; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Recently Applied -->
                    <div class="mt-5">
                        <h5 class="mb-3">Application Tips</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-primary rounded-circle p-3 me-3">
                                                <i class="fas fa-edit text-white"></i>
                                            </div>
                                            <h6 class="mb-0">Customize Cover Letter</h6>
                                        </div>
                                        <p class="small text-muted">Tailor your cover letter for each application to increase chances of selection.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-success rounded-circle p-3 me-3">
                                                <i class="fas fa-certificate text-white"></i>
                                            </div>
                                            <h6 class="mb-0">Highlight Certifications</h6>
                                        </div>
                                        <p class="small text-muted">Showcase relevant certifications from Pracify courses in your applications.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-warning rounded-circle p-3 me-3">
                                                <i class="fas fa-bell text-white"></i>
                                            </div>
                                            <h6 class="mb-0">Follow Up</h6>
                                        </div>
                                        <p class="small text-muted">Follow up on your applications after 1-2 weeks if you haven't heard back.</p>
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
    
    <script>
    $(document).ready(function() {
        // Initialize tab functionality
        $('#applicationTabs a').on('click', function(e) {
            e.preventDefault();
            $(this).tab('show');
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function viewApplication(applicationId) {
        window.location.href = 'application-detail.php?id=' + applicationId;
    }
    
    function withdrawApplication(applicationId) {
        if (confirm('Are you sure you want to withdraw this application?')) {
            $.ajax({
                url: '../ajax/withdraw-application.php',
                method: 'POST',
                data: {
                    application_id: applicationId,
                    user_id: <?php echo $user_id; ?>
                },
                success: function(response) {
                    if (response.success) {
                        alert('Application withdrawn successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                }
            });
        }
    }
    </script>
</body>
</html>