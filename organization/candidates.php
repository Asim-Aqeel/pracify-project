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

// Search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$skills = isset($_GET['skills']) ? $_GET['skills'] : '';
$experience = isset($_GET['experience']) ? $_GET['experience'] : '';
$education = isset($_GET['education']) ? $_GET['education'] : '';

// Build candidate search query
$query = "SELECT u.*, 
                 COUNT(DISTINCT c.id) as course_count,
                 COUNT(DISTINCT cert.id) as certificate_count,
                 GROUP_CONCAT(DISTINCT cat.name SEPARATOR ', ') as categories
          FROM users u
          LEFT JOIN enrollments e ON u.id = e.student_id
          LEFT JOIN courses c ON e.course_id = c.id
          LEFT JOIN certificates cert ON u.id = cert.student_id
          LEFT JOIN categories cat ON c.category_id = cat.id
          WHERE u.user_type = 'student' 
          AND u.status = 'active'";

$params = [];

if ($search) {
    $query .= " AND (u.full_name LIKE :search OR u.email LIKE :search OR u.bio LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($skills) {
    $query .= " AND u.skills LIKE :skills";
    $params[':skills'] = "%$skills%";
}

if ($experience) {
    $query .= " AND u.experience LIKE :experience";
    $params[':experience'] = "%$experience%";
}

if ($education) {
    $query .= " AND u.education LIKE :education";
    $params[':education'] = "%$education%";
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC LIMIT 50";

// Execute search
$db->query($query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$candidates = $db->resultSet();

// Get top skills from candidates
$db->query("SELECT DISTINCT skills FROM users WHERE user_type = 'student' AND skills IS NOT NULL LIMIT 20");
$all_skills = $db->resultSet();
$skills_list = [];
foreach ($all_skills as $skill_record) {
    if ($skill_record['skills']) {
        $skills_array = explode(',', $skill_record['skills']);
        foreach ($skills_array as $skill) {
            $skill = trim($skill);
            if ($skill && !in_array($skill, $skills_list)) {
                $skills_list[] = $skill;
            }
        }
    }
}
sort($skills_list);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidates - Organization Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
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
                <li class="active">
                    <a href="candidates.php">
                        <i class="fas fa-user-check"></i>
                        <span>Candidates</span>
                    </a>
                </li>
                <li>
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
                        <h4 class="mb-0 ms-3">Find Candidates</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <button class="btn btn-primary" onclick="saveSearch()">
                            <i class="fas fa-save me-2"></i>Save Search
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Search Filters -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Search Filters</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="" id="searchForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Search Candidates</label>
                                    <div class="input-group">
                                        <input type="text" name="search" class="form-control" 
                                               placeholder="Search by name, email, or bio" 
                                               value="<?php echo htmlspecialchars($search); ?>">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Skills</label>
                                    <select name="skills" class="form-control select2" multiple="multiple">
                                        <option value="">Select Skills</option>
                                        <?php foreach($skills_list as $skill): ?>
                                            <option value="<?php echo htmlspecialchars($skill); ?>" 
                                                    <?php echo strpos($skills, $skill) !== false ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($skill); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Experience</label>
                                    <input type="text" name="experience" class="form-control" 
                                           placeholder="e.g., Web Developer, Project Manager"
                                           value="<?php echo htmlspecialchars($experience); ?>">
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Education</label>
                                    <input type="text" name="education" class="form-control" 
                                           placeholder="e.g., BSCS, MBA"
                                           value="<?php echo htmlspecialchars($education); ?>">
                                </div>
                                
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-2"></i>Search Candidates
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()">
                                        <i class="fas fa-redo me-2"></i>Reset
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Candidates Grid -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Matching Candidates</h5>
                        <div>
                            <span class="text-muted me-3"><?php echo count($candidates); ?> candidates found</span>
                            <button class="btn btn-sm btn-outline-primary" onclick="exportCandidates()">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($candidates)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                                <h5>No candidates found</h5>
                                <p class="text-muted">Try adjusting your search filters</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($candidates as $candidate): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card candidate-card h-100 shadow-sm">
                                        <div class="card-body">
                                            <div class="text-center mb-3">
                                                <img src="../uploads/profile-pictures/<?php echo $candidate['profile_picture'] ?: 'default.jpg'; ?>" 
                                                     class="rounded-circle mb-2" width="80" height="80">
                                                <h5 class="mb-1"><?php echo htmlspecialchars($candidate['full_name']); ?></h5>
                                                <small class="text-muted"><?php echo $candidate['email']; ?></small>
                                            </div>
                                            
                                            <?php if ($candidate['skills']): ?>
                                                <div class="mb-3">
                                                    <label class="small text-muted mb-1">Skills</label>
                                                    <div>
                                                        <?php 
                                                        $skills_array = explode(',', $candidate['skills']);
                                                        foreach(array_slice($skills_array, 0, 5) as $skill): 
                                                            $skill = trim($skill);
                                                            if ($skill):
                                                        ?>
                                                            <span class="badge bg-light text-dark border me-1 mb-1"><?php echo htmlspecialchars($skill); ?></span>
                                                        <?php 
                                                            endif;
                                                        endforeach; 
                                                        if (count($skills_array) > 5): ?>
                                                            <span class="badge bg-secondary">+<?php echo count($skills_array) - 5; ?> more</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="row mb-3">
                                                <div class="col-6 text-center">
                                                    <div class="h5 mb-0"><?php echo $candidate['course_count']; ?></div>
                                                    <small class="text-muted">Courses</small>
                                                </div>
                                                <div class="col-6 text-center">
                                                    <div class="h5 mb-0"><?php echo $candidate['certificate_count']; ?></div>
                                                    <small class="text-muted">Certificates</small>
                                                </div>
                                            </div>
                                            
                                            <?php if ($candidate['categories']): ?>
                                                <div class="mb-3">
                                                    <label class="small text-muted mb-1">Interests</label>
                                                    <div>
                                                        <?php 
                                                        $categories = explode(',', $candidate['categories']);
                                                        foreach(array_slice($categories, 0, 3) as $cat): 
                                                            $cat = trim($cat);
                                                            if ($cat):
                                                        ?>
                                                            <span class="badge bg-primary me-1 mb-1"><?php echo htmlspecialchars($cat); ?></span>
                                                        <?php 
                                                            endif;
                                                        endforeach; 
                                                        ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="d-grid gap-2">
                                                <button class="btn btn-outline-primary" 
                                                        onclick="viewCandidate(<?php echo $candidate['id']; ?>)">
                                                    <i class="fas fa-eye me-2"></i>View Profile
                                                </button>
                                                <button class="btn btn-success" 
                                                        onclick="inviteCandidate(<?php echo $candidate['id']; ?>)">
                                                    <i class="fas fa-envelope me-2"></i>Invite to Apply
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
                
                <!-- Saved Searches -->
                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Saved Searches</h5>
                    </div>
                    <div class="card-body">
                        <div id="savedSearches">
                            <!-- Loaded via AJAX -->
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
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize Select2
        $('.select2').select2({
            placeholder: "Select skills",
            allowClear: true
        });
        
        // Load saved searches
        loadSavedSearches();
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function resetFilters() {
        window.location.href = 'candidates.php';
    }
    
    function viewCandidate(candidateId) {
        window.open('../student-profile.php?id=' + candidateId, '_blank');
    }
    
    function inviteCandidate(candidateId) {
        // Load available jobs for invitation
        $.ajax({
            url: '../ajax/organization/get-jobs.php',
            method: 'GET',
            data: { user_id: <?php echo $user_id; ?> },
            success: function(jobs) {
                if (jobs.length > 0) {
                    let options = '';
                    jobs.forEach(job => {
                        options += `<option value="${job.id}">${job.title}</option>`;
                    });
                    
                    const jobId = prompt(`Select a job to invite this candidate to:\n\n${options}`, jobs[0].id);
                    if (jobId) {
                        sendInvitation(candidateId, jobId);
                    }
                } else {
                    alert('You need to have active jobs to send invitations.');
                }
            }
        });
    }
    
    function sendInvitation(candidateId, jobId) {
        $.ajax({
            url: '../ajax/organization/send-invitation.php',
            method: 'POST',
            data: {
                candidate_id: candidateId,
                job_id: jobId,
                organization_id: <?php echo $user_id; ?>
            },
            success: function(response) {
                if (response.success) {
                    alert('Invitation sent successfully!');
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
    
    function saveSearch() {
        const params = new URLSearchParams(window.location.search);
        const name = prompt('Enter a name for this search:');
        
        if (name) {
            $.ajax({
                url: '../ajax/organization/save-search.php',
                method: 'POST',
                data: {
                    name: name,
                    params: params.toString(),
                    user_id: <?php echo $user_id; ?>
                },
                success: function(response) {
                    if (response.success) {
                        alert('Search saved successfully!');
                        loadSavedSearches();
                    } else {
                        alert('Error: ' + response.message);
                    }
                }
            });
        }
    }
    
    function loadSavedSearches() {
        $.ajax({
            url: '../ajax/organization/load-searches.php',
            method: 'GET',
            data: { user_id: <?php echo $user_id; ?> },
            success: function(html) {
                $('#savedSearches').html(html);
            }
        });
    }
    
    function deleteSearch(searchId) {
        if (confirm('Delete this saved search?')) {
            $.ajax({
                url: '../ajax/organization/delete-search.php',
                method: 'POST',
                data: { search_id: searchId },
                success: function(response) {
                    if (response.success) {
                        loadSavedSearches();
                    }
                }
            });
        }
    }
    
    function exportCandidates() {
        const params = new URLSearchParams(window.location.search);
        window.location.href = '../ajax/organization/export-candidates.php?' + params.toString();
    }
    </script>
</body>
</html>