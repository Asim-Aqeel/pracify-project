<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check if user is student
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

$db = new Database();

// Handle referral code generation if not exists
if (empty($user['referral_code'])) {
    $referral_code = generateReferralCode($user_id);
    $db->query("UPDATE users SET referral_code = :code WHERE id = :id");
    $db->bind(':code', $referral_code);
    $db->bind(':id', $user_id);
    $db->execute();
    $user['referral_code'] = $referral_code;
}

// Get referral stats
$db->query("SELECT COUNT(*) as total_referrals, 
                   SUM(CASE WHEN reward_status = 'credited' THEN reward_amount ELSE 0 END) as total_earnings,
                   SUM(CASE WHEN conversion_type = 'course_purchase' THEN 1 ELSE 0 END) as course_conversions
            FROM referrals 
            WHERE referrer_id = :user_id");
$db->bind(':user_id', $user_id);
$referral_stats = $db->single();

// Get referral history
$db->query("SELECT r.*, u.full_name, u.email, u.created_at as signup_date
            FROM referrals r
            JOIN users u ON r.referred_id = u.id
            WHERE r.referrer_id = :user_id
            ORDER BY r.converted_at DESC");
$db->bind(':user_id', $user_id);
$referral_history = $db->resultSet();

// Get pending rewards
$db->query("SELECT SUM(reward_amount) as pending_amount 
            FROM referrals 
            WHERE referrer_id = :user_id AND reward_status = 'pending'");
$db->bind(':user_id', $user_id);
$pending_rewards = $db->single()['pending_amount'] ?: 0;

// Handle share tracking
if (isset($_GET['share'])) {
    $platform = $_GET['share'];
    $db->query("INSERT INTO referral_shares (user_id, platform, shared_at) 
                VALUES (:user_id, :platform, NOW())");
    $db->bind(':user_id', $user_id);
    $db->bind(':platform', $platform);
    $db->execute();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refer & Earn - Student Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .referral-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            overflow: hidden;
        }
        .referral-code {
            font-family: 'Courier New', monospace;
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 2px;
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 10px;
            border: 2px dashed rgba(255,255,255,0.5);
        }
        .social-share-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            text-decoration: none;
            transition: transform 0.3s;
        }
        .social-share-btn:hover {
            transform: translateY(-5px);
            color: white;
        }
        .facebook-bg { background: #3b5998; }
        .whatsapp-bg { background: #25D366; }
        .twitter-bg { background: #1DA1F2; }
        .linkedin-bg { background: #0077B5; }
        .referral-steps {
            counter-reset: step;
        }
        .step-item {
            position: relative;
            padding-left: 50px;
            margin-bottom: 30px;
        }
        .step-item::before {
            counter-increment: step;
            content: counter(step);
            position: absolute;
            left: 0;
            top: 0;
            width: 40px;
            height: 40px;
            background: #3498db;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Refer & Earn</h4>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-4">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Referrals</div>
                                        <div class="h3 mb-0"><?php echo $referral_stats['total_referrals'] ?: 0; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card border-start border-success border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Earnings</div>
                                        <div class="h3 mb-0">PKR <?php echo number_format($referral_stats['total_earnings'] ?: 0, 2); ?></div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-money-bill-wave fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card border-start border-warning border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Course Referrals</div>
                                        <div class="h3 mb-0"><?php echo $referral_stats['course_conversions'] ?: 0; ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-graduation-cap fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <div class="card border-start border-info border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Pending Rewards</div>
                                        <div class="h3 mb-0">PKR <?php echo number_format($pending_rewards, 2); ?></div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Main Referral Card -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card referral-card shadow">
                            <div class="card-body p-4">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h2 class="text-white mb-3">Earn PKR 500 for Every Friend You Refer!</h2>
                                        <p class="text-white mb-4">
                                            Share your referral link with friends and earn PKR 500 when they sign up on Pracify.
                                            Plus, earn additional commission when they enroll in courses!
                                        </p>
                                        
                                        <div class="mb-4">
                                            <div class="text-white mb-2">Your Unique Referral Code:</div>
                                            <div class="referral-code d-inline-block mb-3" id="referralCode">
                                                <?php echo $user['referral_code']; ?>
                                            </div>
                                            <button class="btn btn-light ms-3" onclick="copyReferralCode()">
                                                <i class="fas fa-copy me-2"></i>Copy Code
                                            </button>
                                        </div>
                                        
                                        <div class="text-white mb-2">Your Referral Link:</div>
                                        <div class="input-group mb-4">
                                            <input type="text" class="form-control" id="referralLink" 
                                                   value="<?php echo SITE_URL; ?>/register.php?ref=<?php echo $user['referral_code']; ?>" 
                                                   readonly>
                                            <button class="btn btn-light" type="button" onclick="copyReferralLink()">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                             style="width: 150px; height: 150px;">
                                            <div class="text-center">
                                                <div class="h1 text-primary mb-0">PKR 500</div>
                                                <div class="text-muted">Per Referral</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- How It Works -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">How It Works</h5>
                            </div>
                            <div class="card-body">
                                <div class="row referral-steps">
                                    <div class="col-md-4 step-item">
                                        <h5>Share Your Link</h5>
                                        <p class="text-muted">Share your unique referral link with friends via social media, email, or messaging apps.</p>
                                    </div>
                                    <div class="col-md-4 step-item">
                                        <h5>They Sign Up</h5>
                                        <p class="text-muted">Your friend signs up on Pracify using your referral link or code.</p>
                                    </div>
                                    <div class="col-md-4 step-item">
                                        <h5>You Earn Rewards</h5>
                                        <p class="text-muted">You get PKR 500 credited to your wallet immediately after they complete their first course.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Share Buttons -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Share on Social Media</h5>
                            </div>
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-center gap-3 flex-wrap">
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . '/register.php?ref=' . $user['referral_code']); ?>" 
                                       target="_blank" class="social-share-btn facebook-bg" onclick="trackShare('facebook')">
                                        <i class="fab fa-facebook-f"></i>
                                    </a>
                                    <a href="https://api.whatsapp.com/send?text=Join%20Pracify%20using%20my%20referral%20code%20<?php echo $user['referral_code']; ?>%20-%20<?php echo urlencode(SITE_URL . '/register.php?ref=' . $user['referral_code']); ?>" 
                                       target="_blank" class="social-share-btn whatsapp-bg" onclick="trackShare('whatsapp')">
                                        <i class="fab fa-whatsapp"></i>
                                    </a>
                                    <a href="https://twitter.com/intent/tweet?text=Join%20Pracify%20-%20Pakistan%27s%20best%20e-learning%20platform!%20Use%20my%20referral%20code%20<?php echo $user['referral_code']; ?>%20to%20get%20started.&url=<?php echo urlencode(SITE_URL . '/register.php?ref=' . $user['referral_code']); ?>" 
                                       target="_blank" class="social-share-btn twitter-bg" onclick="trackShare('twitter')">
                                        <i class="fab fa-twitter"></i>
                                    </a>
                                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode(SITE_URL . '/register.php?ref=' . $user['referral_code']); ?>" 
                                       target="_blank" class="social-share-btn linkedin-bg" onclick="trackShare('linkedin')">
                                        <i class="fab fa-linkedin-in"></i>
                                    </a>
                                    <button class="btn btn-outline-primary" onclick="shareViaEmail()">
                                        <i class="fas fa-envelope me-2"></i>Share via Email
                                    </button>
                                </div>
                                
                                <div class="mt-4">
                                    <p class="text-muted mb-2">Copy this message to share:</p>
                                    <div class="border rounded p-3 bg-light mb-3">
                                        "Join Pracify - Pakistan's unified e-learning, employment & networking platform! 
                                        Use my referral code <strong><?php echo $user['referral_code']; ?></strong> when signing up at 
                                        <?php echo SITE_URL; ?>/register.php?ref=<?php echo $user['referral_code']; ?> 
                                        to get started. You'll get access to 500+ courses, job opportunities, and professional networking!"
                                    </div>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="copyShareMessage()">
                                        <i class="fas fa-copy me-1"></i>Copy Message
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Referral History -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Referral History</h5>
                                <button class="btn btn-sm btn-outline-primary" onclick="exportReferrals()">
                                    <i class="fas fa-download me-1"></i>Export
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (empty($referral_history)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                                    <h5>No Referrals Yet</h5>
                                    <p class="text-muted">Start sharing your referral link to see your referrals here.</p>
                                </div>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Friend</th>
                                                <th>Signup Date</th>
                                                <th>Conversion Type</th>
                                                <th>Reward Amount</th>
                                                <th>Status</th>
                                                <th>Paid Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($referral_history as $referral): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($referral['full_name']); ?></div>
                                                            <small class="text-muted"><?php echo $referral['email']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($referral['signup_date'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $referral['conversion_type'] == 'course_purchase' ? 'success' : 'primary'; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $referral['conversion_type'])); ?>
                                                    </span>
                                                </td>
                                                <td class="text-success fw-bold">PKR <?php echo number_format($referral['reward_amount'], 2); ?></td>
                                                <td>
                                                    <?php if ($referral['reward_status'] == 'credited'): ?>
                                                    <span class="badge bg-success">Credited</span>
                                                    <?php elseif ($referral['reward_status'] == 'pending'): ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                    <?php else: ?>
                                                    <span class="badge bg-secondary">Withdrawn</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo $referral['converted_at'] ? date('M d, Y', strtotime($referral['converted_at'])) : '--'; ?>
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
                </div>
                
                <!-- Terms & Conditions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Referral Program Terms</h5>
                            </div>
                            <div class="card-body">
                                <div class="small text-muted">
                                    <ul>
                                        <li>You will receive PKR 500 for each successful referral who signs up and verifies their email.</li>
                                        <li>Additional commission of 10% on course purchases made by your referrals for the first 3 months.</li>
                                        <li>Rewards are credited to your Pracify wallet and can be withdrawn when you reach PKR 1000.</li>
                                        <li>Referrals must be new users who haven't previously registered on Pracify.</li>
                                        <li>You cannot refer yourself or create multiple accounts for self-referral.</li>
                                        <li>Pracify reserves the right to modify or terminate the referral program at any time.</li>
                                        <li>Any fraudulent activity will result in termination of your account and forfeiture of all rewards.</li>
                                    </ul>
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
    <!-- Custom JS -->
    <script src="../js/dashboard.js"></script>
    
    <script>
    function copyReferralCode() {
        var code = document.getElementById('referralCode').innerText;
        navigator.clipboard.writeText(code).then(function() {
            showToast('Referral code copied!', 'success');
        });
    }
    
    function copyReferralLink() {
        var link = document.getElementById('referralLink');
        link.select();
        link.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(link.value).then(function() {
            showToast('Referral link copied!', 'success');
        });
    }
    
    function copyShareMessage() {
        var message = "Join Pracify - Pakistan's unified e-learning, employment & networking platform! " +
                     "Use my referral code <?php echo $user['referral_code']; ?> when signing up at " +
                     "<?php echo SITE_URL; ?>/register.php?ref=<?php echo $user['referral_code']; ?> " +
                     "to get started. You'll get access to 500+ courses, job opportunities, and professional networking!";
        
        navigator.clipboard.writeText(message).then(function() {
            showToast('Share message copied!', 'success');
        });
    }
    
    function trackShare(platform) {
        $.ajax({
            url: 'referrals.php',
            method: 'GET',
            data: { share: platform }
        });
    }
    
    function shareViaEmail() {
        var subject = "Join Pracify - Use my referral code <?php echo $user['referral_code']; ?>";
        var body = "Hi,%0A%0AI'm using Pracify - Pakistan's best e-learning platform that combines courses, jobs, and networking in one place.%0A%0AUse my referral code when signing up: <?php echo $user['referral_code']; ?>%0A%0ASign up here: <?php echo SITE_URL; ?>/register.php?ref=<?php echo $user['referral_code']; ?>%0A%0ABest regards,";
        window.location.href = "mailto:?subject=" + subject + "&body=" + body;
    }
    
    function exportReferrals() {
        window.location.href = '../ajax/export-referrals.php';
    }
    
    function showToast(message, type) {
        // Create toast element
        var toast = $('<div class="toast align-items-center text-white bg-' + type + ' border-0" role="alert">' +
            '<div class="d-flex">' +
            '<div class="toast-body">' + message + '</div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
            '</div>' +
            '</div>');
        
        // Add to container
        $('.toast-container').append(toast);
        
        // Show toast
        var bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        // Remove after hidden
        toast.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }
    </script>
</body>
</html>

<?php
// Helper function to generate referral code
function generateReferralCode($user_id) {
    global $db;
    
    do {
        $code = strtoupper(substr(md5($user_id . time() . rand()), 0, 8));
        
        $db->query("SELECT id FROM users WHERE referral_code = :code");
        $db->bind(':code', $code);
    } while ($db->single());
    
    return $code;
}
?>