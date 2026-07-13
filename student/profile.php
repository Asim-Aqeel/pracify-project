<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is student
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        'full_name' => $_POST['full_name'],
        'phone' => $_POST['phone'],
        'bio' => $_POST['bio'],
        'skills' => $_POST['skills'],
        'education' => $_POST['education'],
        'experience' => $_POST['experience'],
        'city' => $_POST['city'],
        'country' => $_POST['country'],
        'website' => $_POST['website'],
        'linkedin' => $_POST['linkedin'],
        'github' => $_POST['github']
    ];
    
    // Update user profile
    $db = new Database();
    $db->query("UPDATE users SET full_name = :full_name, phone = :phone, bio = :bio, skills = :skills, 
                education = :education, experience = :experience, city = :city, country = :country, 
                website = :website, linkedin = :linkedin, github = :github WHERE id = :id");
    
    $db->bind(':full_name', $data['full_name']);
    $db->bind(':phone', $data['phone']);
    $db->bind(':bio', $data['bio']);
    $db->bind(':skills', $data['skills']);
    $db->bind(':education', $data['education']);
    $db->bind(':experience', $data['experience']);
    $db->bind(':city', $data['city']);
    $db->bind(':country', $data['country']);
    $db->bind(':website', $data['website']);
    $db->bind(':linkedin', $data['linkedin']);
    $db->bind(':github', $data['github']);
    $db->bind(':id', $user['id']);
    
    if ($db->execute()) {
        $success = "Profile updated successfully!";
        // Refresh user data
        $user = $auth->getCurrentUser();
    } else {
        $error = "Failed to update profile";
    }
}

// Handle profile picture upload
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
    $upload_result = uploadFile($_FILES['profile_picture'], PROFILE_PIC_PATH, ['jpg', 'jpeg', 'png', 'gif']);
    
    if ($upload_result['success']) {
        $db = new Database();
        $db->query("UPDATE users SET profile_picture = :profile_picture WHERE id = :id");
        $db->bind(':profile_picture', $upload_result['filename']);
        $db->bind(':id', $user['id']);
        
        if ($db->execute()) {
            $success = "Profile picture updated successfully!";
            $user = $auth->getCurrentUser();
        }
    } else {
        $error = $upload_result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Pracify</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <!-- Student Dashboard Layout -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="dashboard-main">
            <!-- Top Navigation -->
            <nav class="dashboard-topbar">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <button class="btn btn-link text-dark d-lg-none" id="sidebarToggle">
                            <i class="fas fa-bars fa-lg"></i>
                        </button>
                        <h4 class="mb-0 ms-3">My Profile</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <!-- Search -->
                        <div class="input-group me-3" style="width: 300px;">
                            <input type="text" class="form-control" placeholder="Search courses, jobs...">
                            <button class="btn btn-primary" type="button">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        
                        <!-- Notifications -->
                        <div class="dropdown me-3">
                            <button class="btn btn-link text-dark dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown" id="notificationDropdown">
                                <i class="fas fa-bell fa-lg"></i>
                                <span class="badge bg-danger" id="notification-badge">3</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end p-0" style="width: 350px;">
                                <div class="dropdown-header bg-primary text-white">
                                    <h6 class="mb-0">Notifications</h6>
                                </div>
                                <div class="notification-list" style="max-height: 400px; overflow-y: auto;">
                                    <!-- Notifications loaded via AJAX -->
                                </div>
                                <div class="dropdown-footer text-center p-2">
                                    <a href="#" class="text-decoration-none">View All</a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Edit Profile Button -->
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="fas fa-edit me-2"></i>Edit Profile
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Profile Content -->
            <div class="dashboard-content">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Profile Header Card -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-3 text-center">
                                <div class="position-relative d-inline-block">
                                    <img src="../uploads/profile-pictures/<?php echo $user['profile_picture'] ?: 'default.jpg'; ?>" 
                                         class="rounded-circle mb-3" width="120" height="120" 
                                         style="object-fit: cover; border: 4px solid var(--primary-color);">
                                    <div class="position-absolute bottom-0 end-0">
                                        <span class="badge bg-primary"><?php echo ucfirst($user['user_type']); ?></span>
                                    </div>
                                </div>
                                <h4 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h4>
                                <p class="text-muted mb-2">@<?php echo htmlspecialchars($user['username']); ?></p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar-alt me-1"></i>
                                    Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                                </small>
                            </div>
                            
                            <div class="col-md-9">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-envelope text-primary me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Email</small>
                                                <strong><?php echo htmlspecialchars($user['email']); ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-phone text-success me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Phone</small>
                                                <strong><?php echo $user['phone'] ?: 'Not provided'; ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-map-marker-alt text-warning me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Location</small>
                                                <strong><?php echo $user['city'] ? htmlspecialchars($user['city']) . ', ' . htmlspecialchars($user['country']) : 'Not provided'; ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-coins text-info me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Wallet Balance</small>
                                                <strong>PKR <?php echo number_format($user['balance'], 2); ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Social Links -->
                                <div class="mt-3">
                                    <?php if ($user['website']): ?>
                                        <a href="<?php echo htmlspecialchars($user['website']); ?>" target="_blank" class="btn btn-outline-primary btn-sm me-2 mb-2">
                                            <i class="fas fa-globe me-1"></i> Website
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($user['linkedin']): ?>
                                        <a href="<?php echo htmlspecialchars($user['linkedin']); ?>" target="_blank" class="btn btn-outline-primary btn-sm me-2 mb-2">
                                            <i class="fab fa-linkedin me-1"></i> LinkedIn
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($user['github']): ?>
                                        <a href="<?php echo htmlspecialchars($user['github']); ?>" target="_blank" class="btn btn-outline-primary btn-sm me-2 mb-2">
                                            <i class="fab fa-github me-1"></i> GitHub
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Bio and Skills -->
                <div class="row mb-4">
                    <?php if ($user['bio']): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>About Me</h5>
                                </div>
                                <div class="card-body">
                                    <p><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($user['skills']): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-code me-2"></i>Skills</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php 
                                        $skills = explode(',', $user['skills']);
                                        foreach ($skills as $skill): 
                                        ?>
                                            <span class="badge bg-primary"><?php echo trim(htmlspecialchars($skill)); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Education and Experience -->
                <div class="row mb-4">
                    <?php if ($user['education']): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Education</h5>
                                </div>
                                <div class="card-body">
                                    <p><?php echo nl2br(htmlspecialchars($user['education'])); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($user['experience']): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-briefcase me-2"></i>Experience</h5>
                                </div>
                                <div class="card-body">
                                    <p><?php echo nl2br(htmlspecialchars($user['experience'])); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Stats Overview -->
                <div class="row">
                    <div class="col-md-3 col-6 mb-4">
                        <div class="card border-start border-primary border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-primary mb-1">Referral Code</div>
                                        <div class="h6 mb-0 fw-bold"><?php echo $user['referral_code']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-share-alt fa-2x text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-6 mb-4">
                        <div class="card border-start border-success border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-success mb-1">Status</div>
                                        <div class="h6 mb-0 fw-bold"><?php echo ucfirst($user['status']); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-check-circle fa-2x text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-6 mb-4">
                        <div class="card border-start border-warning border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-warning mb-1">Email Verified</div>
                                        <div class="h6 mb-0 fw-bold"><?php echo $user['email_verified'] ? 'Yes' : 'No'; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-envelope-check fa-2x text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-6 mb-4">
                        <div class="card border-start border-info border-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs fw-bold text-info mb-1">Profile Views</div>
                                        <div class="h6 mb-0 fw-bold">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-eye fa-2x text-info"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($user['bio']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Skills (comma-separated)</label>
                            <input type="text" name="skills" class="form-control" value="<?php echo htmlspecialchars($user['skills']); ?>">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($user['city']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Country</label>
                                <input type="text" name="country" class="form-control" value="<?php echo htmlspecialchars($user['country']); ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Website</label>
                                <input type="url" name="website" class="form-control" value="<?php echo htmlspecialchars($user['website']); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">LinkedIn</label>
                                <input type="url" name="linkedin" class="form-control" value="<?php echo htmlspecialchars($user['linkedin']); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">GitHub</label>
                                <input type="url" name="github" class="form-control" value="<?php echo htmlspecialchars($user['github']); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Profile Picture</label>
                            <input type="file" name="profile_picture" class="form-control" accept="image/*">
                            <small class="text-muted">JPG, PNG, GIF only (Max 5MB)</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Education</label>
                            <textarea name="education" class="form-control" rows="3"><?php echo htmlspecialchars($user['education']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Experience</label>
                            <textarea name="experience" class="form-control" rows="3"><?php echo htmlspecialchars($user['experience']); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../js/main.js"></script>
</body>
</html>
