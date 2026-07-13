<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is student
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Online Resume - Pracify</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="dashboard-main">
            <!-- Top Navigation -->
            <?php include 'includes/topbar.php'; ?>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Create Online Resume</h5>
                    </div>
                    <div class="card-body p-4 text-center">
                        <i class="fas fa-tools fa-4x text-muted mb-4 mt-3"></i>
                        <h4 class="mb-3">Resume Builder Coming Soon</h4>
                        <p class="text-muted mb-4">We are currently working on a powerful drag-and-drop resume builder that will let you easily build a beautiful online resume based on your Pracify skills, courses, and certifications directly from your dashboard.</p>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> For now, please use the <strong>Upload Resume</strong> functionality on the Jobs page to upload your existing PDF or Word document resume.
                        </div>
                        
                        <a href="jobs.php" class="btn btn-primary mt-3"><i class="fas fa-arrow-left me-2"></i>Back to Jobs</a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>
</html>
