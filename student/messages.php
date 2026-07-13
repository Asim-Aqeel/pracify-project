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

// Get conversation ID
$conversation_id = isset($_GET['conversation']) ? $_GET['conversation'] : null;

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        // Generate conversation ID
        $conv_id = min($user_id, $receiver_id) . '_' . max($user_id, $receiver_id);
        
        $db->query("INSERT INTO messages (conversation_id, sender_id, receiver_id, message, created_at) 
                    VALUES (:conversation_id, :sender_id, :receiver_id, :message, NOW())");
        
        $db->bind(':conversation_id', $conv_id);
        $db->bind(':sender_id', $user_id);
        $db->bind(':receiver_id', $receiver_id);
        $db->bind(':message', $message);
        
        if ($db->execute()) {
            // Mark as unread for receiver
            $db->query("UPDATE messages SET is_read = 0 WHERE receiver_id = :receiver_id 
                       AND sender_id = :sender_id");
            $db->bind(':receiver_id', $receiver_id);
            $db->bind(':sender_id', $user_id);
            $db->execute();
            
            $_SESSION['success'] = 'Message sent successfully!';
            header("Location: messages.php?conversation=$conv_id");
            exit();
        }
    }
}

// Get conversations
$db->query("SELECT DISTINCT 
            CASE 
                WHEN m.sender_id = :user_id THEN m.receiver_id 
                ELSE m.sender_id 
            END as other_user_id,
            u.full_name, u.profile_picture, u.user_type,
            MAX(m.created_at) as last_message_time,
            COUNT(CASE WHEN m.receiver_id = :user_id AND m.is_read = 0 THEN 1 END) as unread_count
            FROM messages m
            JOIN users u ON (u.id = CASE 
                WHEN m.sender_id = :user_id THEN m.receiver_id 
                ELSE m.sender_id 
            END)
            WHERE m.sender_id = :user_id OR m.receiver_id = :user_id
            GROUP BY other_user_id, u.full_name, u.profile_picture, u.user_type
            ORDER BY last_message_time DESC");
$db->bind(':user_id', $user_id);
$conversations = $db->resultSet();

// Get messages for selected conversation
$messages = [];
$other_user = null;

if ($conversation_id) {
    // Get other user ID from conversation
    $ids = explode('_', $conversation_id);
    $other_user_id = ($ids[0] == $user_id) ? $ids[1] : $ids[0];
    
    // Get other user details
    $db->query("SELECT * FROM users WHERE id = :id");
    $db->bind(':id', $other_user_id);
    $other_user = $db->single();
    
    // Get messages
    $db->query("SELECT m.*, u.full_name, u.profile_picture 
                FROM messages m 
                JOIN users u ON m.sender_id = u.id 
                WHERE m.conversation_id = :conversation_id 
                ORDER BY m.created_at ASC");
    $db->bind(':conversation_id', $conversation_id);
    $messages = $db->resultSet();
    
    // Mark messages as read
    $db->query("UPDATE messages SET is_read = 1, read_at = NOW() 
                WHERE conversation_id = :conversation_id 
                AND receiver_id = :receiver_id");
    $db->bind(':conversation_id', $conversation_id);
    $db->bind(':receiver_id', $user_id);
    $db->execute();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Student Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .messages-container {
            height: calc(100vh - 200px);
            border: 1px solid #dee2e6;
            border-radius: 10px;
            overflow: hidden;
        }
        .conversation-list {
            border-right: 1px solid #dee2e6;
            height: 100%;
            overflow-y: auto;
        }
        .conversation-item {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .conversation-item:hover, .conversation-item.active {
            background-color: #f8f9fa;
        }
        .conversation-item.unread {
            background-color: #e8f4ff;
        }
        .chat-messages {
            height: calc(100% - 120px);
            overflow-y: auto;
            padding: 20px;
        }
        .message-bubble {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 15px;
            margin-bottom: 15px;
            position: relative;
        }
        .message-sent {
            background-color: #007bff;
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 5px;
        }
        .message-received {
            background-color: #f1f1f1;
            color: #333;
            margin-right: auto;
            border-bottom-left-radius: 5px;
        }
        .message-time {
            font-size: 11px;
            opacity: 0.7;
            margin-top: 5px;
        }
        .chat-input {
            border-top: 1px solid #dee2e6;
            padding: 15px;
            background-color: #f8f9fa;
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
                <li class="active">
                    <a href="messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
                        <?php
                        $unread_count = getUnreadMessageCount($user_id);
                        if ($unread_count > 0): ?>
                        <span class="badge bg-danger ms-2"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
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
                        <h4 class="mb-0 ms-3">Messages</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                            <i class="fas fa-plus me-2"></i>New Message
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Success Message -->
                <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-body p-0">
                                <div class="row g-0 messages-container">
                                    <!-- Conversation List -->
                                    <div class="col-md-4 conversation-list">
                                        <div class="p-3 border-bottom">
                                            <h5 class="mb-0">Conversations</h5>
                                        </div>
                                        
                                        <?php if (empty($conversations)): ?>
                                        <div class="text-center py-5">
                                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No conversations yet</p>
                                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                                Start a Conversation
                                            </button>
                                        </div>
                                        <?php else: ?>
                                            <?php foreach ($conversations as $conv): ?>
                                            <a href="messages.php?conversation=<?php echo min($user_id, $conv['other_user_id']) . '_' . max($user_id, $conv['other_user_id']); ?>"
                                               class="text-decoration-none">
                                                <div class="conversation-item <?php echo ($conv['unread_count'] > 0) ? 'unread' : ''; ?> 
                                                    <?php echo ($conversation_id == (min($user_id, $conv['other_user_id']) . '_' . max($user_id, $conv['other_user_id']))) ? 'active' : ''; ?>">
                                                    <div class="d-flex align-items-center">
                                                        <img src="../uploads/profile-pictures/<?php echo $conv['profile_picture'] ?: 'default.jpg'; ?>" 
                                                             class="rounded-circle me-3" width="50" height="50">
                                                        <div class="flex-grow-1">
                                                            <div class="d-flex justify-content-between">
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($conv['full_name']); ?></h6>
                                                                <small class="text-muted"><?php echo timeAgo($conv['last_message_time']); ?></small>
                                                            </div>
                                                            <small class="text-muted">
                                                                <span class="badge bg-light text-dark"><?php echo ucfirst($conv['user_type']); ?></span>
                                                                <?php if ($conv['unread_count'] > 0): ?>
                                                                <span class="badge bg-danger ms-2"><?php echo $conv['unread_count']; ?> new</span>
                                                                <?php endif; ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </a>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Chat Area -->
                                    <div class="col-md-8">
                                        <?php if ($conversation_id && $other_user): ?>
                                        <!-- Chat Header -->
                                        <div class="p-3 border-bottom d-flex align-items-center">
                                            <img src="../uploads/profile-pictures/<?php echo $other_user['profile_picture'] ?: 'default.jpg'; ?>" 
                                                 class="rounded-circle me-3" width="50" height="50">
                                            <div>
                                                <h5 class="mb-0"><?php echo htmlspecialchars($other_user['full_name']); ?></h5>
                                                <small class="text-muted">
                                                    <span class="badge bg-light text-dark"><?php echo ucfirst($other_user['user_type']); ?></span>
                                                    <?php if ($other_user['user_type'] == 'instructor'): ?>
                                                    <span class="badge bg-warning">Instructor</span>
                                                    <?php elseif ($other_user['user_type'] == 'organization'): ?>
                                                    <span class="badge bg-info">Organization</span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <div class="ms-auto">
                                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" 
                                                        data-bs-target="#userInfoModal" data-user-id="<?php echo $other_user['id']; ?>">
                                                    <i class="fas fa-info-circle"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <!-- Messages -->
                                        <div class="chat-messages" id="chatMessages">
                                            <?php if (empty($messages)): ?>
                                            <div class="text-center py-5">
                                                <i class="fas fa-comment-dots fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No messages yet. Start the conversation!</p>
                                            </div>
                                            <?php else: ?>
                                                <?php foreach ($messages as $msg): ?>
                                                <div class="d-flex mb-3 <?php echo ($msg['sender_id'] == $user_id) ? 'justify-content-end' : 'justify-content-start'; ?>">
                                                    <div class="message-bubble <?php echo ($msg['sender_id'] == $user_id) ? 'message-sent' : 'message-received'; ?>">
                                                        <div class="message-content"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                                        <div class="message-time text-end">
                                                            <?php echo date('h:i A', strtotime($msg['created_at'])); ?>
                                                            <?php if ($msg['sender_id'] == $user_id && $msg['is_read']): ?>
                                                            <i class="fas fa-check-double ms-1" title="Read"></i>
                                                            <?php elseif ($msg['sender_id'] == $user_id): ?>
                                                            <i class="fas fa-check ms-1" title="Sent"></i>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Message Input -->
                                        <div class="chat-input">
                                            <form method="POST" action="">
                                                <input type="hidden" name="receiver_id" value="<?php echo $other_user['id']; ?>">
                                                <div class="input-group">
                                                    <textarea name="message" class="form-control" 
                                                              placeholder="Type your message..." rows="1" 
                                                              style="resize: none;" required></textarea>
                                                    <button type="submit" name="send_message" class="btn btn-primary">
                                                        <i class="fas fa-paper-plane"></i>
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                        
                                        <?php elseif ($conversation_id && !$other_user): ?>
                                        <!-- Invalid Conversation -->
                                        <div class="text-center py-5">
                                            <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                            <h5>Invalid Conversation</h5>
                                            <p class="text-muted">This conversation no longer exists.</p>
                                            <a href="messages.php" class="btn btn-primary">Back to Messages</a>
                                        </div>
                                        
                                        <?php else: ?>
                                        <!-- No Conversation Selected -->
                                        <div class="text-center py-5">
                                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                            <h5>Select a Conversation</h5>
                                            <p class="text-muted">Choose a conversation from the list to start messaging</p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- New Message Modal -->
    <div class="modal fade" id="newMessageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">New Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="messages.php">
                        <div class="mb-3">
                            <label class="form-label">Select User</label>
                            <select name="receiver_id" class="form-control" required>
                                <option value="">Choose a user...</option>
                                <?php
                                // Get all users except current user
                                $db->query("SELECT id, full_name, user_type FROM users 
                                           WHERE id != :user_id AND status = 'active' 
                                           ORDER BY full_name");
                                $db->bind(':user_id', $user_id);
                                $all_users = $db->resultSet();
                                
                                foreach ($all_users as $u):
                                ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['full_name']); ?> (<?php echo ucfirst($u['user_type']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea name="message" class="form-control" rows="4" 
                                      placeholder="Type your message..." required></textarea>
                        </div>
                        <div class="text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- User Info Modal -->
    <div class="modal fade" id="userInfoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">User Information</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="userInfoContent">
                    Loading...
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Custom JS -->
    <script src="../js/dashboard.js"></script>
    
    <script>
    $(document).ready(function() {
        // Scroll to bottom of chat
        $('#chatMessages').scrollTop($('#chatMessages')[0].scrollHeight);
        
        // Auto-resize textarea
        $('textarea').on('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
        
        // Load user info in modal
        $('#userInfoModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var userId = button.data('user-id');
            
            $.ajax({
                url: '../ajax/get-user-info.php',
                method: 'GET',
                data: { user_id: userId },
                success: function(response) {
                    $('#userInfoContent').html(response);
                }
            });
        });
        
        // Auto-refresh messages every 10 seconds if in conversation
        <?php if ($conversation_id): ?>
        setInterval(function() {
            $.ajax({
                url: '../ajax/refresh-messages.php',
                method: 'GET',
                data: { conversation_id: '<?php echo $conversation_id; ?>' },
                success: function(response) {
                    if (response) {
                        $('#chatMessages').html(response);
                        $('#chatMessages').scrollTop($('#chatMessages')[0].scrollHeight);
                    }
                }
            });
        }, 10000);
        <?php endif; ?>
        
        // Mark as read when opening conversation
        $('.conversation-item').on('click', function() {
            var convId = $(this).find('a').attr('href').split('=')[1];
            $.ajax({
                url: '../ajax/mark-conversation-read.php',
                method: 'POST',
                data: { conversation_id: convId }
            });
        });
    });
    </script>
</body>
</html>