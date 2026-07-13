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

// Get connections
$db->query("SELECT c.*, u.full_name, u.profile_picture, u.user_type, u.skills, u.bio 
            FROM connections c 
            JOIN users u ON (c.user_id = u.id OR c.connected_user_id = u.id) 
            WHERE (c.user_id = :user_id1 OR c.connected_user_id = :user_id2) 
            AND u.id != :user_id3 
            AND c.status = 'accepted'");
$db->bind(':user_id1', $user_id);
$db->bind(':user_id2', $user_id);
$db->bind(':user_id3', $user_id);
$connections = $db->resultSet();

// Get pending connection requests
$db->query("SELECT c.*, u.full_name, u.profile_picture, u.user_type 
            FROM connections c 
            JOIN users u ON c.user_id = u.id 
            WHERE c.connected_user_id = :user_id 
            AND c.status = 'pending'");
$db->bind(':user_id', $user_id);
$pending_requests = $db->resultSet();

// Get sent connection requests
$db->query("SELECT c.*, u.full_name, u.profile_picture, u.user_type 
            FROM connections c 
            JOIN users u ON c.connected_user_id = u.id 
            WHERE c.user_id = :user_id 
            AND c.status = 'pending'");
$db->bind(':user_id', $user_id);
$sent_requests = $db->resultSet();

// Get suggested connections
$db->query("SELECT u.*, 
            (SELECT COUNT(*) FROM connections c1 
             WHERE (c1.user_id = u.id OR c1.connected_user_id = u.id) 
             AND (c1.user_id IN (SELECT connected_user_id FROM connections WHERE user_id = :user_id1 AND status = 'accepted'
                   UNION 
                   SELECT user_id FROM connections WHERE connected_user_id = :user_id2 AND status = 'accepted')
             OR c1.connected_user_id IN (SELECT connected_user_id FROM connections WHERE user_id = :user_id3 AND status = 'accepted'
                   UNION 
                   SELECT user_id FROM connections WHERE connected_user_id = :user_id4 AND status = 'accepted'))) as mutual_count
            FROM users u 
            WHERE u.id != :user_id5 
            AND u.user_type IN ('student', 'instructor', 'organization')
            AND u.status = 'active'
            AND u.id NOT IN (SELECT user_id FROM connections WHERE connected_user_id = :user_id6 
                             UNION 
                             SELECT connected_user_id FROM connections WHERE user_id = :user_id7)
            ORDER BY mutual_count DESC, u.created_at DESC 
            LIMIT 20");
$db->bind(':user_id1', $user_id);
$db->bind(':user_id2', $user_id);
$db->bind(':user_id3', $user_id);
$db->bind(':user_id4', $user_id);
$db->bind(':user_id5', $user_id);
$db->bind(':user_id6', $user_id);
$db->bind(':user_id7', $user_id);
$suggested_users = $db->resultSet();

// Count statistics
$total_connections = count($connections);
$total_pending = count($pending_requests);
$total_sent = count($sent_requests);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Network - Student Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .network-card {
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s;
        }
        .network-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #3498db;
        }
        .mutual-count {
            color: #666;
            font-size: 0.875rem;
        }
        .skill-tag {
            display: inline-block;
            background: #e9ecef;
            color: #495057;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.75rem;
            margin: 0.125rem;
        }
        .connection-status {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
        }
        .status-pending { background: #ffc107; color: #000; }
        .status-accepted { background: #28a745; color: #fff; }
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
                <div class="mt-2">
                    <span class="badge bg-primary"><?php echo $total_connections; ?> Connections</span>
                </div>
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
                <li class="active">
                    <a href="network.php">
                        <i class="fas fa-users"></i>
                        <span>Network</span>
                        <?php if ($total_pending > 0): ?>
                            <span class="badge bg-danger ms-2"><?php echo $total_pending; ?></span>
                        <?php endif; ?>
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
                        <h4 class="mb-0 ms-3">Professional Network</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <div class="input-group me-3" style="width: 300px;">
                            <input type="text" class="form-control" placeholder="Search people...">
                            <button class="btn btn-primary" type="button">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#inviteModal">
                            <i class="fas fa-user-plus me-2"></i>Invite Friends
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Network Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card border-start border-primary border-4 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-muted small">Total Connections</div>
                                        <div class="h4 mb-0"><?php echo $total_connections; ?></div>
                                    </div>
                                    <div class="text-primary">
                                        <i class="fas fa-users fa-2x"></i>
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
                                        <div class="text-muted small">Pending Requests</div>
                                        <div class="h4 mb-0"><?php echo $total_pending; ?></div>
                                    </div>
                                    <div class="text-warning">
                                        <i class="fas fa-clock fa-2x"></i>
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
                                        <div class="text-muted small">Sent Requests</div>
                                        <div class="h4 mb-0"><?php echo $total_sent; ?></div>
                                    </div>
                                    <div class="text-info">
                                        <i class="fas fa-paper-plane fa-2x"></i>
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
                                        <div class="text-muted small">This Month</div>
                                        <div class="h4 mb-0">
                                            <?php
                                            $this_month = 0;
                                            $current_month = date('Y-m');
                                            foreach ($connections as $conn) {
                                                // This would require connection date tracking
                                            }
                                            echo $this_month;
                                            ?>
                                        </div>
                                    </div>
                                    <div class="text-success">
                                        <i class="fas fa-chart-line fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Network Tabs -->
                <ul class="nav nav-tabs mb-4" id="networkTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#connections">Connections (<?php echo $total_connections; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#requests">
                            Requests 
                            <?php if ($total_pending > 0): ?>
                                <span class="badge bg-danger"><?php echo $total_pending; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#sent">Sent (<?php echo $total_sent; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#suggested">People You May Know</a>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- Connections Tab -->
                    <div class="tab-pane fade show active" id="connections">
                        <?php if (empty($connections)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                                <h5>No connections yet</h5>
                                <p class="text-muted mb-4">Start building your professional network</p>
                                <button class="btn btn-primary" data-bs-toggle="tab" data-bs-target="#suggested">
                                    Find People to Connect
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($connections as $connection): ?>
                                <div class="col-md-4 mb-4">
                                    <div class="card network-card h-100">
                                        <div class="card-body text-center">
                                            <img src="../uploads/profile-pictures/<?php echo $connection['profile_picture']; ?>" 
                                                 class="user-avatar mb-3">
                                            
                                            <h6 class="mb-1"><?php echo $connection['full_name']; ?></h6>
                                            
                                            <div class="mb-2">
                                                <span class="badge bg-<?php echo $connection['user_type'] == 'instructor' ? 'warning' : ($connection['user_type'] == 'organization' ? 'info' : 'primary'); ?>">
                                                    <?php echo ucfirst($connection['user_type']); ?>
                                                </span>
                                            </div>
                                            
                                            <?php if (!empty($connection['skills'])): 
                                                $skills = explode(',', $connection['skills']);
                                                $skills = array_slice($skills, 0, 3);
                                            ?>
                                            <div class="mb-3">
                                                <?php foreach($skills as $skill): ?>
                                                    <span class="skill-tag"><?php echo trim($skill); ?></span>
                                                <?php endforeach; ?>
                                                <?php if (count(explode(',', $connection['skills'])) > 3): ?>
                                                    <span class="skill-tag">+<?php echo count(explode(',', $connection['skills'])) - 3; ?> more</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($connection['bio'])): ?>
                                            <p class="small text-muted mb-3"><?php echo substr($connection['bio'], 0, 100); ?>...</p>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex justify-content-center gap-2">
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewProfile(<?php echo $connection['id']; ?>)">
                                                    <i class="fas fa-eye me-1"></i>View
                                                </button>
                                                <button class="btn btn-sm btn-primary" 
                                                        onclick="messageUser(<?php echo $connection['id']; ?>)">
                                                    <i class="fas fa-envelope me-1"></i>Message
                                                </button>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="removeConnection(<?php echo $connection['id']; ?>)">
                                                    <i class="fas fa-user-times me-1"></i>Remove
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Pending Requests Tab -->
                    <div class="tab-pane fade" id="requests">
                        <?php if (empty($pending_requests)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                                <h5>No pending requests</h5>
                                <p class="text-muted">You don't have any pending connection requests</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($pending_requests as $request): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card network-card">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center">
                                                <img src="../uploads/profile-pictures/<?php echo $request['profile_picture']; ?>" 
                                                     class="rounded-circle me-3" width="60" height="60">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo $request['full_name']; ?></h6>
                                                    <small class="text-muted"><?php echo ucfirst($request['user_type']); ?></small>
                                                    <div class="mt-2">
                                                        <span class="connection-status status-pending">Pending Request</span>
                                                    </div>
                                                </div>
                                                <div class="btn-group">
                                                    <button class="btn btn-success btn-sm" 
                                                            onclick="acceptRequest(<?php echo $request['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" 
                                                            onclick="rejectRequest(<?php echo $request['id']; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Suggested Connections Tab -->
                    <div class="tab-pane fade" id="suggested">
                        <?php if (empty($suggested_users)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-user-friends fa-4x text-muted mb-3"></i>
                                <h5>No suggestions available</h5>
                                <p class="text-muted">Try expanding your network to get more suggestions</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($suggested_users as $suggested): ?>
                                <div class="col-md-4 mb-4">
                                    <div class="card network-card h-100">
                                        <div class="card-body">
                                            <div class="text-center mb-3">
                                                <img src="../uploads/profile-pictures/<?php echo $suggested['profile_picture']; ?>" 
                                                     class="rounded-circle mb-2" width="80" height="80">
                                                <h6 class="mb-1"><?php echo $suggested['full_name']; ?></h6>
                                                <small class="text-muted"><?php echo ucfirst($suggested['user_type']); ?></small>
                                                
                                                <?php if ($suggested['mutual_count'] > 0): ?>
                                                <div class="mutual-count mt-1">
                                                    <i class="fas fa-users me-1"></i>
                                                    <?php echo $suggested['mutual_count']; ?> mutual connections
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if (!empty($suggested['skills'])): 
                                                $skills = explode(',', $suggested['skills']);
                                                $skills = array_slice($skills, 0, 3);
                                            ?>
                                            <div class="mb-3">
                                                <small class="text-muted d-block mb-1">Skills:</small>
                                                <?php foreach($skills as $skill): ?>
                                                    <span class="skill-tag"><?php echo trim($skill); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="d-grid gap-2">
                                                <button class="btn btn-primary" 
                                                        onclick="sendConnectionRequest(<?php echo $suggested['id']; ?>)">
                                                    <i class="fas fa-user-plus me-1"></i>Connect
                                                </button>
                                                <button class="btn btn-outline-secondary" 
                                                        onclick="viewProfile(<?php echo $suggested['id']; ?>)">
                                                    <i class="fas fa-eye me-1"></i>View Profile
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Invite Friends Modal -->
    <div class="modal fade" id="inviteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Invite Friends to Pracify</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Your Referral Link</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="referralLink" 
                                   value="<?php echo SITE_URL; ?>/register.php?ref=<?php echo $user['referral_code']; ?>" readonly>
                            <button class="btn btn-primary" onclick="copyReferralLink()">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                        <small class="text-muted">Share this link with friends to earn referral bonuses</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Or invite via email</label>
                        <div class="input-group mb-2">
                            <input type="email" class="form-control" placeholder="Enter email address" id="inviteEmail">
                            <button class="btn btn-primary" onclick="sendEmailInvite()">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Share on social media</label>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary flex-fill" onclick="shareOnFacebook()">
                                <i class="fab fa-facebook me-1"></i>Facebook
                            </button>
                            <button class="btn btn-info flex-fill" onclick="shareOnLinkedIn()">
                                <i class="fab fa-linkedin me-1"></i>LinkedIn
                            </button>
                            <button class="btn btn-success flex-fill" onclick="shareOnWhatsApp()">
                                <i class="fab fa-whatsapp me-1"></i>WhatsApp
                            </button>
                        </div>
                    </div>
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
        // Initialize tab functionality
        $('#networkTabs a').on('click', function(e) {
            e.preventDefault();
            $(this).tab('show');
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function viewProfile(userId) {
        window.open('../profile.php?id=' + userId, '_blank');
    }
    
    function messageUser(userId) {
        window.location.href = 'messages.php?user=' + userId;
    }
    
    function removeConnection(userId) {
        if (confirm('Are you sure you want to remove this connection?')) {
            $.ajax({
                url: '../ajax/remove-connection.php',
                method: 'POST',
                data: {
                    user_id: <?php echo $user_id; ?>,
                    connection_id: userId
                },
                success: function(response) {
                    if (response.success) {
                        alert('Connection removed successfully!');
                        location.reload();
                    }
                }
            });
        }
    }
    
    function acceptRequest(requestId) {
        $.ajax({
            url: '../ajax/accept-connection.php',
            method: 'POST',
            data: { request_id: requestId },
            success: function(response) {
                if (response.success) {
                    alert('Connection request accepted!');
                    location.reload();
                }
            }
        });
    }
    
    function rejectRequest(requestId) {
        if (confirm('Reject this connection request?')) {
            $.ajax({
                url: '../ajax/reject-connection.php',
                method: 'POST',
                data: { request_id: requestId },
                success: function(response) {
                    if (response.success) {
                        alert('Connection request rejected!');
                        location.reload();
                    }
                }
            });
        }
    }
    
    function sendConnectionRequest(userId) {
        $.ajax({
            url: '../ajax/send-connection-request.php',
            method: 'POST',
            data: {
                user_id: <?php echo $user_id; ?>,
                target_id: userId
            },
            success: function(response) {
                if (response.success) {
                    alert('Connection request sent!');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
    
    function copyReferralLink() {
        const link = document.getElementById('referralLink');
        link.select();
        link.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(link.value).then(() => {
            alert('Referral link copied to clipboard!');
        });
    }
    
    function sendEmailInvite() {
        const email = document.getElementById('inviteEmail').value;
        if (!email) {
            alert('Please enter an email address');
            return;
        }
        
        $.ajax({
            url: '../ajax/send-invite.php',
            method: 'POST',
            data: {
                email: email,
                user_id: <?php echo $user_id; ?>
            },
            success: function(response) {
                if (response.success) {
                    alert('Invitation sent successfully!');
                    document.getElementById('inviteEmail').value = '';
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
    
    function shareOnFacebook() {
        const link = document.getElementById('referralLink').value;
        window.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(link), '_blank');
    }
    
    function shareOnLinkedIn() {
        const link = document.getElementById('referralLink').value;
        window.open('https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(link), '_blank');
    }
    
    function shareOnWhatsApp() {
        const link = document.getElementById('referralLink').value;
        const text = 'Join me on Pracify - The best platform for learning and career growth!';
        window.open('https://wa.me/?text=' + encodeURIComponent(text + ' ' + link), '_blank');
    }
    </script>
</body>
</html>