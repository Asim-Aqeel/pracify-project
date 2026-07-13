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
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <a href="dashboard.php">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : ''; ?>">
            <a href="courses.php">
                <i class="fas fa-book"></i>
                <span>My Courses</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'enrollments.php' ? 'active' : ''; ?>">
            <a href="enrollments.php">
                <i class="fas fa-play-circle"></i>
                <span>Continue Learning</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'certificates.php' ? 'active' : ''; ?>">
            <a href="certificates.php">
                <i class="fas fa-certificate"></i>
                <span>Certificates</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'jobs.php' ? 'active' : ''; ?>">
            <a href="jobs.php">
                <i class="fas fa-briefcase"></i>
                <span>Find Jobs</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'applications.php' ? 'active' : ''; ?>">
            <a href="applications.php">
                <i class="fas fa-file-alt"></i>
                <span>My Applications</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'network.php' ? 'active' : ''; ?>">
            <a href="network.php">
                <i class="fas fa-users"></i>
                <span>Network</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'messages.php' ? 'active' : ''; ?>">
            <a href="messages.php">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
                <span class="badge bg-danger ms-2" id="unread-count">0</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'referrals.php' ? 'active' : ''; ?>">
            <a href="referrals.php">
                <i class="fas fa-share-alt"></i>
                <span>Refer & Earn</span>
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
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
