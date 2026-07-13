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

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $bio = $_POST['bio'];
    $website = $_POST['website'];
    $linkedin = $_POST['linkedin'];
    $industry = $_POST['industry'];
    $company_size = $_POST['company_size'];
    $founded_year = $_POST['founded_year'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $country = $_POST['country'];
    
    // Handle profile picture upload
    $profile_picture = $user['profile_picture'];
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['profile_picture']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $new_filename = 'org_' . $user_id . '_' . time() . '.' . $file_ext;
            $upload_path = PROFILE_PIC_PATH . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                // Delete old profile picture if not default
                if ($profile_picture != 'default.jpg') {
                    $old_file = PROFILE_PIC_PATH . $profile_picture;
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
                $profile_picture = $new_filename;
            }
        }
    }
    
    // Handle cover photo upload
    $cover_photo = $user['cover_photo'] ?? null;
    if (isset($_FILES['cover_photo']) && $_FILES['cover_photo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['cover_photo']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['cover_photo']['name'], PATHINFO_EXTENSION);
            $new_filename = 'cover_' . $user_id . '_' . time() . '.' . $file_ext;
            $upload_path = PROFILE_PIC_PATH . $new_filename;
            
            if (move_uploaded_file($_FILES['cover_photo']['tmp_name'], $upload_path)) {
                // Delete old cover photo if exists
                if ($cover_photo) {
                    $old_file = PROFILE_PIC_PATH . $cover_photo;
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
                $cover_photo = $new_filename;
            }
        }
    }
    
    // Update user profile
    $db->query("UPDATE users SET 
                full_name = :full_name,
                profile_picture = :profile_picture,
                bio = :bio,
                website = :website,
                linkedin = :linkedin,
                phone = :phone,
                address = :address,
                city = :city,
                country = :country,
                cover_photo = :cover_photo,
                industry = :industry,
                company_size = :company_size,
                founded_year = :founded_year,
                updated_at = NOW()
                WHERE id = :id");
    
    $db->bind(':full_name', $full_name);
    $db->bind(':profile_picture', $profile_picture);
    $db->bind(':bio', $bio);
    $db->bind(':website', $website);
    $db->bind(':linkedin', $linkedin);
    $db->bind(':phone', $phone);
    $db->bind(':address', $address);
    $db->bind(':city', $city);
    $db->bind(':country', $country);
    $db->bind(':cover_photo', $cover_photo);
    $db->bind(':industry', $industry);
    $db->bind(':company_size', $company_size);
    $db->bind(':founded_year', $founded_year);
    $db->bind(':id', $user_id);
    
    if ($db->execute()) {
        $_SESSION['success'] = 'Profile updated successfully!';
        // Update session
        $_SESSION['full_name'] = $full_name;
        $_SESSION['profile_pic'] = $profile_picture;
        header('Location: company-profile.php');
        exit();
    } else {
        $error = 'Failed to update profile. Please try again.';
    }
}

// Get current user data
$db->query("SELECT * FROM users WHERE id = :id");
$db->bind(':id', $user_id);
$current_user = $db->single();

// Get company statistics
$db->query("SELECT 
            COUNT(*) as total_jobs,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_jobs,
            SUM(views_count) as total_views,
            SUM(applications_count) as total_applications
            FROM jobs WHERE organization_id = :user_id");
$db->bind(':user_id', $user_id);
$company_stats = $db->single();

// Get recent jobs
$db->query("SELECT * FROM jobs 
            WHERE organization_id = :user_id 
            ORDER BY created_at DESC 
            LIMIT 5");
$db->bind(':user_id', $user_id);
$recent_jobs = $db->resultSet();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Profile - Organization Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .profile-header {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            border-radius: 10px;
            position: relative;
            margin-bottom: 2rem;
            overflow: hidden;
        }
        .cover-photo {
            height: 200px;
            background-size: cover;
            background-position: center;
        }
        .profile-info {
            position: relative;
            padding: 2rem;
            color: white;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border: 5px solid white;
            border-radius: 50%;
            position: absolute;
            top: -60px;
            left: 2rem;
            background: white;
            overflow: hidden;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            height: 100%;
        }
        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #3498db;
        }
        .stat-card .label {
            color: #666;
            font-size: 0.9rem;
        }
    </style>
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Company Profile</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="../company.php?id=<?php echo $user_id; ?>" 
                           target="_blank" class="btn btn-outline-primary me-3">
                            <i class="fas fa-external-link-alt me-2"></i>View Public Profile
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="cover-photo" 
                         style="background-image: url('../uploads/profile-pictures/<?php echo $current_user['cover_photo'] ?: 'default-cover.jpg'; ?>')">
                    </div>
                    <div class="profile-info">
                        <div class="profile-avatar">
                            <img src="../uploads/profile-pictures/<?php echo $current_user['profile_picture']; ?>" 
                                 alt="<?php echo htmlspecialchars($current_user['full_name']); ?>">
                        </div>
                        <div class="ms-5 ps-5">
                            <h2 class="mb-2"><?php echo htmlspecialchars($current_user['full_name']); ?></h2>
                            <p class="mb-0">
                                <?php if ($current_user['industry']): ?>
                                    <i class="fas fa-industry me-2"></i><?php echo $current_user['industry']; ?>
                                <?php endif; ?>
                                <?php if ($current_user['city']): ?>
                                    <i class="fas fa-map-marker-alt ms-3 me-2"></i><?php echo $current_user['city']; ?>, <?php echo $current_user['country']; ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="value"><?php echo $company_stats['total_jobs']; ?></div>
                            <div class="label">Total Jobs Posted</div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="value"><?php echo $company_stats['active_jobs']; ?></div>
                            <div class="label">Active Jobs</div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="value"><?php echo $company_stats['total_applications']; ?></div>
                            <div class="label">Total Applications</div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="value"><?php echo $company_stats['total_views']; ?></div>
                            <div class="label">Profile Views</div>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Profile Form -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Edit Company Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Profile Picture</label>
                                    <div class="text-center mb-3">
                                        <img src="../uploads/profile-pictures/<?php echo $current_user['profile_picture']; ?>" 
                                             class="rounded-circle mb-2" width="120" height="120"
                                             id="profilePreview">
                                    </div>
                                    <input type="file" name="profile_picture" class="form-control" 
                                           accept="image/*" onchange="previewImage(this, 'profilePreview')">
                                </div>
                                
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Cover Photo</label>
                                    <div class="mb-3">
                                        <img src="../uploads/profile-pictures/<?php echo $current_user['cover_photo'] ?: 'default-cover.jpg'; ?>" 
                                             class="img-fluid rounded mb-2" style="max-height: 150px;"
                                             id="coverPreview">
                                    </div>
                                    <input type="file" name="cover_photo" class="form-control" 
                                           accept="image/*" onchange="previewImage(this, 'coverPreview')">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Company Name *</label>
                                    <input type="text" name="full_name" class="form-control" required 
                                           value="<?php echo htmlspecialchars($current_user['full_name']); ?>">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Industry</label>
                                    <select name="industry" class="form-control">
                                        <option value="">Select Industry</option>
                                        <option value="Technology" <?php echo $current_user['industry'] == 'Technology' ? 'selected' : ''; ?>>Technology</option>
                                        <option value="Finance" <?php echo $current_user['industry'] == 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                        <option value="Healthcare" <?php echo $current_user['industry'] == 'Healthcare' ? 'selected' : ''; ?>>Healthcare</option>
                                        <option value="Education" <?php echo $current_user['industry'] == 'Education' ? 'selected' : ''; ?>>Education</option>
                                        <option value="Retail" <?php echo $current_user['industry'] == 'Retail' ? 'selected' : ''; ?>>Retail</option>
                                        <option value="Manufacturing" <?php echo $current_user['industry'] == 'Manufacturing' ? 'selected' : ''; ?>>Manufacturing</option>
                                        <option value="Other" <?php echo $current_user['industry'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Company Size</label>
                                    <select name="company_size" class="form-control">
                                        <option value="">Select Size</option>
                                        <option value="1-10" <?php echo $current_user['company_size'] == '1-10' ? 'selected' : ''; ?>>1-10 employees</option>
                                        <option value="11-50" <?php echo $current_user['company_size'] == '11-50' ? 'selected' : ''; ?>>11-50 employees</option>
                                        <option value="51-200" <?php echo $current_user['company_size'] == '51-200' ? 'selected' : ''; ?>>51-200 employees</option>
                                        <option value="201-500" <?php echo $current_user['company_size'] == '201-500' ? 'selected' : ''; ?>>201-500 employees</option>
                                        <option value="501-1000" <?php echo $current_user['company_size'] == '501-1000' ? 'selected' : ''; ?>>501-1000 employees</option>
                                        <option value="1000+" <?php echo $current_user['company_size'] == '1000+' ? 'selected' : ''; ?>>1000+ employees</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Founded Year</label>
                                    <input type="number" name="founded_year" class="form-control" 
                                           min="1900" max="<?php echo date('Y'); ?>"
                                           value="<?php echo $current_user['founded_year']; ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($current_user['phone']); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Company Bio *</label>
                                <textarea name="bio" class="form-control" rows="4" required><?php echo htmlspecialchars($current_user['bio']); ?></textarea>
                                <small class="text-muted">Tell candidates about your company culture, mission, and values</small>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Website</label>
                                    <input type="url" name="website" class="form-control" 
                                           placeholder="https://example.com"
                                           value="<?php echo htmlspecialchars($current_user['website']); ?>">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">LinkedIn</label>
                                    <input type="url" name="linkedin" class="form-control" 
                                           placeholder="https://linkedin.com/company/..."
                                           value="<?php echo htmlspecialchars($current_user['linkedin']); ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Address</label>
                                    <input type="text" name="address" class="form-control" 
                                           value="<?php echo htmlspecialchars($current_user['address']); ?>">
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" 
                                           value="<?php echo htmlspecialchars($current_user['city']); ?>">
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Country</label>
                                    <select name="country" class="form-control">
                                        <option value="Pakistan" <?php echo $current_user['country'] == 'Pakistan' ? 'selected' : ''; ?>>Pakistan</option>
                                        <option value="Other" <?php echo $current_user['country'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="text-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Recent Jobs -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Job Postings</h5>
                        <a href="jobs.php" class="btn btn-sm btn-outline-primary">View All Jobs</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Type</th>
                                        <th>Applications</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_jobs)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-3">
                                                <i class="fas fa-briefcase text-muted me-2"></i>
                                                No jobs posted yet
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($recent_jobs as $job): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($job['title']); ?></td>
                                            <td><span class="badge bg-info"><?php echo ucfirst($job['job_type']); ?></span></td>
                                            <td><?php echo $job['applications_count']; ?></td>
                                            <td>
                                                <?php if ($job['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="edit-job.php?id=<?php echo $job['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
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
    
    function previewImage(input, previewId) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById(previewId).src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
    </script>
</body>
</html>