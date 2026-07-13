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

// Get certificates
$db->query("SELECT c.*, cr.title as course_title, u.full_name as instructor_name 
            FROM certificates c 
            JOIN courses cr ON c.course_id = cr.id 
            JOIN users u ON cr.instructor_id = u.id 
            WHERE c.student_id = :user_id 
            ORDER BY c.issued_date DESC");
$db->bind(':user_id', $user_id);
$certificates = $db->resultSet();

// Count certificates
$total_certificates = count($certificates);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Certificates - Student Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .certificate-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s;
            position: relative;
        }
        .certificate-card:hover {
            border-color: #3498db;
            box-shadow: 0 5px 20px rgba(52, 152, 219, 0.2);
        }
        .certificate-header {
            background: linear-gradient(135deg, #3498db, #2c3e50);
            color: white;
            padding: 1.5rem;
            text-align: center;
        }
        .certificate-body {
            padding: 2rem;
            text-align: center;
        }
        .certificate-logo {
            font-size: 3rem;
            color: #f1c40f;
            margin-bottom: 1rem;
        }
        .certificate-title {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .certificate-code {
            font-family: monospace;
            background: #f8f9fa;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            display: inline-block;
            margin: 1rem 0;
        }
        .verified-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #2ecc71;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">My Certificates</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <button class="btn btn-primary" onclick="generateCertificate()">
                            <i class="fas fa-download me-2"></i>Download All
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Certificate Stats -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Certificates</div>
                                        <div class="h4 mb-0"><?php echo $total_certificates; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-certificate fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card border-start border-success border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Verified</div>
                                        <div class="h4 mb-0">
                                            <?php
                                            $verified = 0;
                                            foreach ($certificates as $cert) {
                                                if ($cert['verified']) $verified++;
                                            }
                                            echo $verified;
                                            ?>
                                        </div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card border-start border-warning border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">This Year</div>
                                        <div class="h4 mb-0">
                                            <?php
                                            $this_year = 0;
                                            $current_year = date('Y');
                                            foreach ($certificates as $cert) {
                                                if (date('Y', strtotime($cert['issued_date'])) == $current_year) {
                                                    $this_year++;
                                                }
                                            }
                                            echo $this_year;
                                            ?>
                                        </div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-calendar-alt fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Certificate Display -->
                <?php if (empty($certificates)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-certificate fa-4x text-muted mb-3"></i>
                        <h5>No certificates yet</h5>
                        <p class="text-muted mb-4">Complete courses to earn certificates</p>
                        <a href="courses.php" class="btn btn-primary">Browse Courses</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach($certificates as $certificate): ?>
                        <div class="col-md-6 mb-4">
                            <div class="certificate-card">
                                <?php if ($certificate['verified']): ?>
                                    <div class="verified-badge">
                                        <i class="fas fa-check me-1"></i>Verified
                                    </div>
                                <?php endif; ?>
                                
                                <div class="certificate-header">
                                    <h5 class="mb-0">Certificate of Completion</h5>
                                    <small>Issued by Pracify</small>
                                </div>
                                
                                <div class="certificate-body">
                                    <div class="certificate-logo">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    
                                    <div class="certificate-title">
                                        <?php echo htmlspecialchars($certificate['course_title']); ?>
                                    </div>
                                    
                                    <p class="text-muted mb-4">
                                        This certificate is awarded to<br>
                                        <strong><?php echo $user['full_name']; ?></strong><br>
                                        for successfully completing the course
                                    </p>
                                    
                                    <div class="row mb-4">
                                        <div class="col-6">
                                            <small class="text-muted">Instructor</small>
                                            <div class="fw-bold"><?php echo $certificate['instructor_name']; ?></div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Issued Date</small>
                                            <div class="fw-bold"><?php echo date('M d, Y', strtotime($certificate['issued_date'])); ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="certificate-code mb-4">
                                        Certificate ID: <?php echo $certificate['certificate_code']; ?>
                                    </div>
                                    
                                    <div class="d-flex justify-content-center gap-2">
                                        <button class="btn btn-outline-primary" 
                                                onclick="viewCertificate('<?php echo $certificate['certificate_code']; ?>')">
                                            <i class="fas fa-eye me-1"></i>View
                                        </button>
                                        <button class="btn btn-success" 
                                                onclick="downloadCertificate('<?php echo $certificate['certificate_code']; ?>')">
                                            <i class="fas fa-download me-1"></i>Download PDF
                                        </button>
                                        <button class="btn btn-outline-secondary" 
                                                onclick="shareCertificate('<?php echo $certificate['certificate_code']; ?>')">
                                            <i class="fas fa-share-alt me-1"></i>Share
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- How to Earn More -->
                <div class="card shadow-sm mt-5">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">How to Earn More Certificates</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="text-center p-3">
                                    <div class="display-4 text-primary mb-3">1</div>
                                    <h6>Enroll in Courses</h6>
                                    <p class="text-muted small">Choose from hundreds of courses across various categories</p>
                                    <a href="courses.php" class="btn btn-sm btn-outline-primary">Browse Courses</a>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="text-center p-3">
                                    <div class="display-4 text-primary mb-3">2</div>
                                    <h6>Complete Course Content</h6>
                                    <p class="text-muted small">Watch all videos, complete assignments and pass quizzes</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="text-center p-3">
                                    <div class="display-4 text-primary mb-3">3</div>
                                    <h6>Get Certified</h6>
                                    <p class="text-muted small">Earn verified certificates upon successful completion</p>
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
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function viewCertificate(certificateCode) {
        window.open('../certificate-view.php?code=' + certificateCode, '_blank');
    }
    
    function downloadCertificate(certificateCode) {
        // In a real application, this would generate and download a PDF
        window.open('../generate-certificate-pdf.php?code=' + certificateCode, '_blank');
    }
    
    function shareCertificate(certificateCode) {
        if (navigator.share) {
            navigator.share({
                title: 'My Certificate from Pracify',
                text: 'Check out my certificate from Pracify!',
                url: window.location.origin + '/certificate-view.php?code=' + certificateCode
            });
        } else {
            // Copy link to clipboard
            const url = window.location.origin + '/certificate-view.php?code=' + certificateCode;
            navigator.clipboard.writeText(url).then(() => {
                alert('Certificate link copied to clipboard!');
            });
        }
    }
    
    function generateCertificate() {
        alert('This would generate a PDF with all certificates in a real application');
    }
    </script>
</body>
</html>