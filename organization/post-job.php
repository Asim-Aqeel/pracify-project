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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $requirements = $_POST['requirements'];
    $responsibilities = $_POST['responsibilities'];
    $benefits = $_POST['benefits'];
    $job_type = $_POST['job_type'];
    $experience_level = $_POST['experience_level'];
    $salary_range_min = $_POST['salary_range_min'];
    $salary_range_max = $_POST['salary_range_max'];
    $location = $_POST['location'];
    $city = $_POST['city'];
    $country = $_POST['country'];
    $is_remote = isset($_POST['is_remote']) ? 1 : 0;
    $vacancies = $_POST['vacancies'];
    $application_deadline = $_POST['application_deadline'];
    
    // Generate slug from title
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    
    // Check if slug exists
    $counter = 1;
    $original_slug = $slug;
    while (true) {
        $db->query("SELECT id FROM jobs WHERE slug = :slug");
        $db->bind(':slug', $slug);
        if (!$db->single()) {
            break;
        }
        $slug = $original_slug . '-' . $counter;
        $counter++;
    }
    
    // Insert job
    $db->query("INSERT INTO jobs (
        organization_id, title, slug, description, requirements, 
        responsibilities, benefits, job_type, experience_level,
        salary_range_min, salary_range_max, location, city, country,
        is_remote, vacancies, application_deadline, created_at
    ) VALUES (
        :org_id, :title, :slug, :desc, :req, :resp, :benefits, :job_type,
        :exp_level, :min_sal, :max_sal, :location, :city, :country,
        :remote, :vacancies, :deadline, NOW()
    )");
    
    $db->bind(':org_id', $user_id);
    $db->bind(':title', $title);
    $db->bind(':slug', $slug);
    $db->bind(':desc', $description);
    $db->bind(':req', $requirements);
    $db->bind(':resp', $responsibilities);
    $db->bind(':benefits', $benefits);
    $db->bind(':job_type', $job_type);
    $db->bind(':exp_level', $experience_level);
    $db->bind(':min_sal', $salary_range_min);
    $db->bind(':max_sal', $salary_range_max);
    $db->bind(':location', $location);
    $db->bind(':city', $city);
    $db->bind(':country', $country);
    $db->bind(':remote', $is_remote);
    $db->bind(':vacancies', $vacancies);
    $db->bind(':deadline', $application_deadline);
    
    if ($db->execute()) {
        $job_id = $db->lastInsertId();
        $_SESSION['success'] = 'Job posted successfully!';
        header('Location: jobs.php');
        exit();
    } else {
        $error = 'Failed to post job. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post New Job - Organization Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Summernote WYSIWYG -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .form-section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-section h5 {
            border-bottom: 2px solid #3498db;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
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
                <li class="active">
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
                        <h4 class="mb-0 ms-3">Post New Job</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="jobs.php" class="btn btn-outline-secondary me-3">
                            <i class="fas fa-arrow-left me-2"></i>Back to Jobs
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" id="jobForm">
                    <!-- Basic Information Section -->
                    <div class="form-section">
                        <h5><i class="fas fa-info-circle me-2"></i>Basic Information</h5>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Job Title *</label>
                                <input type="text" name="title" class="form-control" required 
                                       placeholder="e.g., Senior Web Developer">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Job Type *</label>
                                <select name="job_type" class="form-control" required>
                                    <option value="">Select Type</option>
                                    <option value="full-time">Full Time</option>
                                    <option value="part-time">Part Time</option>
                                    <option value="internship">Internship</option>
                                    <option value="contract">Contract</option>
                                    <option value="remote">Remote</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Experience Level *</label>
                                <select name="experience_level" class="form-control" required>
                                    <option value="">Select Level</option>
                                    <option value="entry">Entry Level</option>
                                    <option value="mid">Mid Level</option>
                                    <option value="senior">Senior Level</option>
                                    <option value="executive">Executive</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Number of Vacancies *</label>
                                <input type="number" name="vacancies" class="form-control" required 
                                       min="1" value="1">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Application Deadline *</label>
                                <input type="date" name="application_deadline" class="form-control" required 
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Job Description Section -->
                    <div class="form-section">
                        <h5><i class="fas fa-file-alt me-2"></i>Job Description</h5>
                        
                        <div class="mb-3">
                            <label class="form-label">Job Description *</label>
                            <textarea name="description" class="form-control summernote" required rows="5"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Key Responsibilities</label>
                            <textarea name="responsibilities" class="form-control summernote" rows="4"></textarea>
                            <small class="text-muted">List the main responsibilities for this position</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Requirements & Qualifications</label>
                            <textarea name="requirements" class="form-control summernote" rows="4"></textarea>
                            <small class="text-muted">List the required skills, education, and experience</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Benefits & Perks</label>
                            <textarea name="benefits" class="form-control summernote" rows="3"></textarea>
                            <small class="text-muted">What do you offer to employees?</small>
                        </div>
                    </div>
                    
                    <!-- Location & Salary Section -->
                    <div class="form-section">
                        <h5><i class="fas fa-map-marker-alt me-2"></i>Location & Salary</h5>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_remote" id="is_remote">
                                    <label class="form-check-label" for="is_remote">
                                        This is a remote position
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row" id="locationFields">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Country</label>
                                <select name="country" class="form-control">
                                    <option value="Pakistan">Pakistan</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" 
                                       placeholder="e.g., Karachi">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Location/Address</label>
                                <input type="text" name="location" class="form-control" 
                                       placeholder="e.g., Clifton, Karachi">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Salary Range (Min) *</label>
                                <div class="input-group">
                                    <span class="input-group-text">PKR</span>
                                    <input type="number" name="salary_range_min" class="form-control" required 
                                           placeholder="Minimum salary">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Salary Range (Max) *</label>
                                <div class="input-group">
                                    <span class="input-group-text">PKR</span>
                                    <input type="number" name="salary_range_max" class="form-control" required 
                                           placeholder="Maximum salary">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Preview & Submit Section -->
                    <div class="form-section">
                        <h5><i class="fas fa-paper-plane me-2"></i>Preview & Submit</h5>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Review all information before submitting. Once posted, you can edit the job from your dashboard.
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-primary" onclick="previewJob()">
                                <i class="fas fa-eye me-2"></i>Preview Job
                            </button>
                            <div>
                                <button type="reset" class="btn btn-outline-secondary me-2">
                                    <i class="fas fa-redo me-2"></i>Reset Form
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-paper-plane me-2"></i>Post Job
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
    <!-- Summernote WYSIWYG -->
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize Summernote
        $('.summernote').summernote({
            height: 200,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough', 'superscript', 'subscript']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });
        
        // Toggle location fields based on remote checkbox
        $('#is_remote').change(function() {
            if ($(this).is(':checked')) {
                $('#locationFields').fadeOut();
                $('select[name="country"], input[name="city"], input[name="location"]').prop('required', false);
            } else {
                $('#locationFields').fadeIn();
                $('select[name="country"], input[name="city"], input[name="location"]').prop('required', true);
            }
        });
        
        // Validate salary range
        $('input[name="salary_range_min"], input[name="salary_range_max"]').change(function() {
            const min = parseFloat($('input[name="salary_range_min"]').val());
            const max = parseFloat($('input[name="salary_range_max"]').val());
            
            if (min && max && min > max) {
                alert('Minimum salary cannot be greater than maximum salary!');
                $(this).val('');
            }
        });
        
        // Form validation
        $('#jobForm').submit(function(e) {
            // Basic validation
            const title = $('input[name="title"]').val().trim();
            const deadline = $('input[name="application_deadline"]').val();
            const minSalary = $('input[name="salary_range_min"]').val();
            const maxSalary = $('input[name="salary_range_max"]').val();
            
            if (!title) {
                alert('Please enter a job title');
                e.preventDefault();
                return;
            }
            
            if (deadline) {
                const deadlineDate = new Date(deadline);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (deadlineDate < today) {
                    alert('Application deadline cannot be in the past!');
                    e.preventDefault();
                    return;
                }
            }
            
            if (parseFloat(minSalary) > parseFloat(maxSalary)) {
                alert('Minimum salary cannot be greater than maximum salary!');
                e.preventDefault();
                return;
            }
        });
        
        // Toggle sidebar
        $('#sidebarToggle').click(function() {
            $('.dashboard-sidebar').toggleClass('active');
        });
    });
    
    function previewJob() {
        // Collect form data
        const formData = new FormData(document.getElementById('jobForm'));
        
        // Open preview in new tab
        const previewWindow = window.open('', '_blank');
        previewWindow.document.write(`
            <html>
            <head>
                <title>Job Preview</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body { padding: 2rem; background: #f8f9fa; }
                    .preview-card { max-width: 800px; margin: 0 auto; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="preview-card card shadow">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0">Job Preview</h4>
                        </div>
                        <div class="card-body">
                            <h2>${formData.get('title')}</h2>
                            <div class="mb-4">
                                <span class="badge bg-info me-2">${formData.get('job_type')}</span>
                                <span class="badge bg-secondary me-2">${formData.get('experience_level')}</span>
                                ${formData.get('is_remote') ? '<span class="badge bg-success">Remote</span>' : ''}
                            </div>
                            
                            <h5>Job Description</h5>
                            <div class="mb-4">${formData.get('description')}</div>
                            
                            <h5>Salary Range</h5>
                            <p class="mb-4">PKR ${formData.get('salary_range_min')} - PKR ${formData.get('salary_range_max')}</p>
                            
                            <div class="alert alert-info">
                                This is a preview. The actual job posting may look different.
                            </div>
                            
                            <button class="btn btn-primary" onclick="window.close()">Close Preview</button>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        `);
    }
    </script>
</body>
</html>