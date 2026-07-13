<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Check if user is admin
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_settings'])) {
        // Update general settings
        $settings = [
            'site_name' => $_POST['site_name'],
            'site_email' => $_POST['site_email'],
            'site_description' => $_POST['site_description'],
            'currency' => $_POST['currency'],
            'instructor_commission' => floatval($_POST['instructor_commission']),
            'referral_bonus' => floatval($_POST['referral_bonus']),
            'min_withdrawal' => floatval($_POST['min_withdrawal']),
            'max_withdrawal' => floatval($_POST['max_withdrawal']),
            'enable_registration' => isset($_POST['enable_registration']) ? 1 : 0,
            'enable_course_creation' => isset($_POST['enable_course_creation']) ? 1 : 0,
            'enable_job_posting' => isset($_POST['enable_job_posting']) ? 1 : 0
        ];
        
        foreach ($settings as $key => $value) {
            $db->query("INSERT INTO settings (setting_key, setting_value) 
                        VALUES (:key, :value) 
                        ON DUPLICATE KEY UPDATE setting_value = :value, updated_at = NOW()");
            $db->bind(':key', $key);
            $db->bind(':value', $value);
            $db->execute();
        }
        
        $_SESSION['success'] = 'Settings updated successfully';
        header('Location: settings.php');
        exit();
    }
}

// Get all settings
$db->query("SELECT setting_key, setting_value FROM settings");
$settings_result = $db->resultSet();
$settings = [];
foreach ($settings_result as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Admin Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <!-- Admin Dashboard Layout -->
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
                <img src="../uploads/profile-pictures/<?php echo $auth->getCurrentUser()['profile_picture']; ?>" 
                     class="rounded-circle mb-3" width="80" height="80">
                <h6 class="mb-1"><?php echo $auth->getCurrentUser()['full_name']; ?></h6>
                <small class="text-muted">Administrator</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li>
                    <a href="courses.php">
                        <i class="fas fa-book"></i>
                        <span>Courses</span>
                    </a>
                </li>
                <li>
                    <a href="jobs.php">
                        <i class="fas fa-briefcase"></i>
                        <span>Jobs</span>
                    </a>
                </li>
                <li>
                    <a href="payments.php">
                        <i class="fas fa-credit-card"></i>
                        <span>Payments</span>
                    </a>
                </li>
                <li>
                    <a href="withdrawals.php">
                        <i class="fas fa-wallet"></i>
                        <span>Withdrawals</span>
                    </a>
                </li>
                <li>
                    <a href="reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <li class="active">
                    <a href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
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
                        <h4 class="mb-0 ms-3">System Settings</h4>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <!-- Settings Tabs -->
                <ul class="nav nav-tabs mb-4" id="settingsTab">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#general">General</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#payment">Payment</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#commission">Commission</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#email">Email</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#security">Security</a>
                    </li>
                </ul>
                
                <form method="POST" action="">
                    <div class="tab-content">
                        <!-- General Settings -->
                        <div class="tab-pane fade show active" id="general">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">General Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Site Name</label>
                                            <input type="text" name="site_name" class="form-control" 
                                                   value="<?php echo $settings['site_name'] ?? 'Pracify'; ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Site Email</label>
                                            <input type="email" name="site_email" class="form-control" 
                                                   value="<?php echo $settings['site_email'] ?? 'info@pracify.pk'; ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Site Description</label>
                                        <textarea name="site_description" class="form-control" rows="3"><?php echo $settings['site_description'] ?? 'Unified E-Learning Platform'; ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Default Currency</label>
                                            <select name="currency" class="form-control">
                                                <option value="PKR" <?php echo ($settings['currency'] ?? 'PKR') == 'PKR' ? 'selected' : ''; ?>>PKR - Pakistani Rupee</option>
                                                <option value="USD" <?php echo ($settings['currency'] ?? '') == 'USD' ? 'selected' : ''; ?>>USD - US Dollar</option>
                                                <option value="EUR" <?php echo ($settings['currency'] ?? '') == 'EUR' ? 'selected' : ''; ?>>EUR - Euro</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Time Zone</label>
                                            <select class="form-control">
                                                <option>Asia/Karachi (UTC+5)</option>
                                                <option>UTC</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Settings -->
                        <div class="tab-pane fade" id="payment">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Payment Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Minimum Withdrawal Amount</label>
                                            <div class="input-group">
                                                <span class="input-group-text">PKR</span>
                                                <input type="number" name="min_withdrawal" class="form-control" 
                                                       value="<?php echo $settings['min_withdrawal'] ?? '1000'; ?>" min="0" step="100">
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Maximum Withdrawal Amount</label>
                                            <div class="input-group">
                                                <span class="input-group-text">PKR</span>
                                                <input type="number" name="max_withdrawal" class="form-control" 
                                                       value="<?php echo $settings['max_withdrawal'] ?? '50000'; ?>" min="0" step="1000">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Withdrawal Methods</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked disabled>
                                            <label class="form-check-label">JazzCash</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked disabled>
                                            <label class="form-check-label">EasyPaisa</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox">
                                            <label class="form-check-label">Bank Transfer</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Payment Gateway</label>
                                        <select class="form-control">
                                            <option>Stripe (Recommended)</option>
                                            <option>PayPal</option>
                                            <option>Manual Payment</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Commission Settings -->
                        <div class="tab-pane fade" id="commission">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Commission & Earnings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Instructor Commission (%)</label>
                                        <div class="input-group">
                                            <input type="number" name="instructor_commission" class="form-control" 
                                                   value="<?php echo $settings['instructor_commission'] ?? '80'; ?>" min="0" max="100" step="1">
                                            <span class="input-group-text">%</span>
                                        </div>
                                        <small class="text-muted">Percentage of course revenue that goes to instructor</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Platform Commission (%)</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" value="20" disabled>
                                            <span class="input-group-text">%</span>
                                        </div>
                                        <small class="text-muted">Automatically calculated (100% - Instructor Commission)</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Referral Bonus Amount</label>
                                        <div class="input-group">
                                            <span class="input-group-text">PKR</span>
                                            <input type="number" name="referral_bonus" class="form-control" 
                                                   value="<?php echo $settings['referral_bonus'] ?? '500'; ?>" min="0" step="100">
                                        </div>
                                        <small class="text-muted">Amount credited to referrer when referral signs up</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Course Completion Bonus</label>
                                        <div class="input-group">
                                            <span class="input-group-text">PKR</span>
                                            <input type="number" class="form-control" value="0" min="0" step="100">
                                        </div>
                                        <small class="text-muted">Bonus for students completing courses (optional)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Features Settings -->
                        <div class="tab-pane fade" id="features">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Features & Modules</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="enable_registration" 
                                                   <?php echo ($settings['enable_registration'] ?? 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">Enable User Registration</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="enable_course_creation" 
                                                   <?php echo ($settings['enable_course_creation'] ?? 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">Enable Course Creation</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="enable_job_posting" 
                                                   <?php echo ($settings['enable_job_posting'] ?? 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">Enable Job Posting</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Enable Messaging System</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Enable Networking Features</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Enable Certificate Generation</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Enable Referral Program</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Email Settings -->
                        <div class="tab-pane fade" id="email">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Email Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">SMTP Host</label>
                                        <input type="text" class="form-control" value="smtp.gmail.com">
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">SMTP Port</label>
                                            <input type="number" class="form-control" value="587">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Encryption</label>
                                            <select class="form-control">
                                                <option>TLS</option>
                                                <option>SSL</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">SMTP Username</label>
                                        <input type="email" class="form-control" value="noreply@pracify.pk">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">SMTP Password</label>
                                        <input type="password" class="form-control" value="********">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Email Templates</label>
                                        <select class="form-control">
                                            <option>Default Template</option>
                                            <option>Custom Template</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Security Settings -->
                        <div class="tab-pane fade" id="security">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Security Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Password Policy</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Minimum 8 characters</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Require uppercase letter</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Require lowercase letter</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox">
                                            <label class="form-check-label">Require special character</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Session Timeout (minutes)</label>
                                        <input type="number" class="form-control" value="30" min="5" max="1440">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Max Login Attempts</label>
                                        <input type="number" class="form-control" value="5" min="1" max="10">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Account Lockout Duration (minutes)</label>
                                        <input type="number" class="form-control" value="15" min="1" max="1440">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Enable Two-Factor Authentication</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox">
                                            <label class="form-check-label">Enable reCAPTCHA</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Save Button -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-outline-danger" onclick="resetSettings()">
                                    <i class="fas fa-undo me-2"></i>Reset to Default
                                </button>
                                <button type="submit" name="update_settings" class="btn btn-success">
                                    <i class="fas fa-save me-2"></i>Save All Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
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
        $('#settingsTab a').on('click', function(e) {
            e.preventDefault();
            $(this).tab('show');
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function resetSettings() {
        if (confirm('Are you sure you want to reset all settings to default values?')) {
            // In a real application, this would make an AJAX call to reset settings
            alert('Settings would be reset to default in a real application');
        }
    }
    </script>
</body>
</html>