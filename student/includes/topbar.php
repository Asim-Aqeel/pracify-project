<nav class="dashboard-topbar">
    <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <button class="btn btn-link text-dark d-lg-none" id="sidebarToggle">
                <i class="fas fa-bars fa-lg"></i>
            </button>
            <h4 class="mb-0 ms-3">Student Dashboard</h4>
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
                        <a href="notifications.php" class="text-decoration-none">View All</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
