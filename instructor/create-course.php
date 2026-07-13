<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check if user is instructor
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['user_type'] != 'instructor') {
    header('Location: ../login.php');
    exit();
}

$user = $auth->getCurrentUser();
$user_id = $user['id'];

$db = new Database();

// Get categories for dropdown
$db->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name");
$categories = $db->resultSet();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $short_description = trim($_POST['short_description']);
    $category_id = $_POST['category_id'];
    $subcategory_id = $_POST['subcategory_id'] ?: null;
    $price = floatval($_POST['price']);
    $discount_price = !empty($_POST['discount_price']) ? floatval($_POST['discount_price']) : null;
    $level = $_POST['level'];
    $duration_hours = intval($_POST['duration_hours']);
    $requirements = trim($_POST['requirements']);
    $learning_outcomes = trim($_POST['learning_outcomes']);
    $is_free = isset($_POST['is_free']) ? 1 : 0;
    $status = $_POST['status'];
    
    // Generate slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    
    // Handle thumbnail upload
    $thumbnail = 'default.jpg';
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $upload_result = uploadFile($_FILES['thumbnail'], '../uploads/course-thumbnails/', ['jpg', 'jpeg', 'png', 'gif']);
        if ($upload_result['success']) {
            $thumbnail = basename($upload_result['file_path']);
        }
    }
    
    // Handle preview video URL
    $preview_video = !empty($_POST['preview_video']) ? trim($_POST['preview_video']) : null;
    
    try {
        $db->beginTransaction();
        
        // Insert course
        $db->query("INSERT INTO courses (instructor_id, title, slug, description, short_description, 
                      category_id, subcategory_id, price, discount_price, thumbnail, preview_video, 
                      level, duration_hours, requirements, learning_outcomes, is_free, status) 
                    VALUES (:instructor_id, :title, :slug, :description, :short_description, 
                      :category_id, :subcategory_id, :price, :discount_price, :thumbnail, :preview_video, 
                      :level, :duration_hours, :requirements, :learning_outcomes, :is_free, :status)");
        
        $db->bind(':instructor_id', $user_id);
        $db->bind(':title', $title);
        $db->bind(':slug', $slug);
        $db->bind(':description', $description);
        $db->bind(':short_description', $short_description);
        $db->bind(':category_id', $category_id);
        $db->bind(':subcategory_id', $subcategory_id);
        $db->bind(':price', $price);
        $db->bind(':discount_price', $discount_price);
        $db->bind(':thumbnail', $thumbnail);
        $db->bind(':preview_video', $preview_video);
        $db->bind(':level', $level);
        $db->bind(':duration_hours', $duration_hours);
        $db->bind(':requirements', $requirements);
        $db->bind(':learning_outcomes', $learning_outcomes);
        $db->bind(':is_free', $is_free);
        $db->bind(':status', $status);
        
        if ($db->execute()) {
            $course_id = $db->lastInsertId();
            
            // Create default section
            $db->query("INSERT INTO course_sections (course_id, title, order_number) 
                        VALUES (:course_id, 'Introduction', 1)");
            $db->bind(':course_id', $course_id);
            $db->execute();
            
            $db->commit();
            
            $_SESSION['success'] = 'Course created successfully!';
            header("Location: edit-course.php?id=$course_id");
            exit();
        } else {
            throw new Exception('Failed to create course');
        }
        
    } catch (Exception $e) {
        $db->rollback();
        $error = 'Error creating course: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course - Instructor Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Summernote CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <style>
        .form-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-section h5 {
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
            margin-bottom: 20px;
            color: #2c3e50;
        }
        .price-toggle .btn-check:checked + .btn {
            background-color: #3498db;
            color: white;
        }
        .thumbnail-preview {
            width: 200px;
            height: 120px;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #f8f9fa;
        }
        .thumbnail-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }
        .video-preview {
            max-width: 100%;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- Instructor Dashboard Layout -->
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
                <small class="text-muted">Instructor</small>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="my-courses.php">
                        <i class="fas fa-book"></i>
                        <span>My Courses</span>
                    </a>
                </li>
                <li class="active">
                    <a href="create-course.php">
                        <i class="fas fa-plus-circle"></i>
                        <span>Create Course</span>
                    </a>
                </li>
                <li>
                    <a href="earnings.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Earnings</span>
                    </a>
                </li>
                <li>
                    <a href="withdrawals.php">
                        <i class="fas fa-wallet"></i>
                        <span>Withdrawals</span>
                    </a>
                </li>
                <li>
                    <a href="students.php">
                        <i class="fas fa-users"></i>
                        <span>Students</span>
                    </a>
                </li>
                <li>
                    <a href="analytics.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Analytics</span>
                    </a>
                </li>
                <li>
                    <a href="messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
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
                        <h4 class="mb-0 ms-3">Create New Course</h4>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <a href="my-courses.php" class="btn btn-outline-primary me-3">
                            <i class="fas fa-arrow-left me-2"></i>Back to Courses
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Error Message -->
                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data" id="courseForm">
                    <!-- Course Basic Information -->
                    <div class="form-section">
                        <h5><i class="fas fa-info-circle me-2"></i>Basic Information</h5>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Course Title *</label>
                                <input type="text" name="title" class="form-control" required 
                                       placeholder="e.g., Complete Web Development Bootcamp" 
                                       maxlength="200">
                                <small class="text-muted">Make it descriptive and engaging</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Course Level *</label>
                                <select name="level" class="form-control" required>
                                    <option value="beginner">Beginner</option>
                                    <option value="intermediate">Intermediate</option>
                                    <option value="advanced">Advanced</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category *</label>
                                <select name="category_id" class="form-control" required id="categorySelect">
                                    <option value="">Select Category</option>
                                    <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Subcategory (Optional)</label>
                                <select name="subcategory_id" class="form-control" id="subcategorySelect" disabled>
                                    <option value="">Select Subcategory</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Short Description *</label>
                            <textarea name="short_description" class="form-control" rows="3" required 
                                      placeholder="Brief description (max 250 characters)" maxlength="250"></textarea>
                            <small class="text-muted">This appears on course cards</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Full Description *</label>
                            <textarea name="description" class="form-control summernote" rows="10" required></textarea>
                            <small class="text-muted">Detailed course description with formatting</small>
                        </div>
                    </div>
                    
                    <!-- Course Media -->
                    <div class="form-section">
                        <h5><i class="fas fa-images me-2"></i>Course Media</h5>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Course Thumbnail *</label>
                                <div class="thumbnail-preview mb-3" id="thumbnailPreview">
                                    <div class="text-center text-muted">
                                        <i class="fas fa-image fa-3x mb-2"></i>
                                        <div>No thumbnail selected</div>
                                        <small>Recommended: 1280x720px</small>
                                    </div>
                                </div>
                                <input type="file" name="thumbnail" class="form-control" accept="image/*" 
                                       id="thumbnailInput" onchange="previewThumbnail(this)">
                                <small class="text-muted">Upload a high-quality image representing your course</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Preview Video (Optional)</label>
                                <input type="url" name="preview_video" class="form-control" 
                                       placeholder="https://www.youtube.com/watch?v=..." 
                                       id="previewVideoInput">
                                <small class="text-muted">YouTube or Vimeo URL for course preview</small>
                                
                                <div class="mt-3" id="videoPreviewContainer" style="display: none;">
                                    <div class="embed-responsive embed-responsive-16by9">
                                        <iframe class="embed-responsive-item video-preview" 
                                                id="videoPreview" allowfullscreen></iframe>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Course Details -->
                    <div class="form-section">
                        <h5><i class="fas fa-cog me-2"></i>Course Details</h5>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Duration (Hours) *</label>
                                <input type="number" name="duration_hours" class="form-control" required 
                                       min="1" max="500" value="10">
                                <small class="text-muted">Total estimated course duration</small>
                            </div>
                            
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Requirements</label>
                                <textarea name="requirements" class="form-control" rows="3" 
                                          placeholder="List course prerequisites (one per line)"></textarea>
                                <small class="text-muted">What students should know before taking this course</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Learning Outcomes</label>
                            <textarea name="learning_outcomes" class="form-control" rows="4" 
                                      placeholder="What will students learn? (one per line)"></textarea>
                            <small class="text-muted">Skills and knowledge students will gain</small>
                        </div>
                    </div>
                    
                    <!-- Pricing -->
                    <div class="form-section">
                        <h5><i class="fas fa-tag me-2"></i>Pricing</h5>
                        
                        <div class="mb-3">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="is_free" id="freeCourseToggle">
                                <label class="form-check-label" for="freeCourseToggle">
                                    This is a free course
                                </label>
                            </div>
                        </div>
                        
                        <div id="pricingFields">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Regular Price (PKR) *</label>
                                    <input type="number" name="price" class="form-control" 
                                           id="priceInput" min="0" step="0.01" value="0">
                                    <small class="text-muted">Set to 0 for free course</small>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Discount Price (PKR)</label>
                                    <input type="number" name="discount_price" class="form-control" 
                                           id="discountPriceInput" min="0" step="0.01" placeholder="Optional">
                                    <small class="text-muted">Special price for limited time</small>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <div class="mt-4 pt-2">
                                        <div class="d-flex justify-content-between">
                                            <span>You Earn:</span>
                                            <strong id="instructorEarnings">PKR 0</strong>
                                        </div>
                                        <small class="text-muted">80% commission on sales</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Course Status -->
                    <div class="form-section">
                        <h5><i class="fas fa-flag me-2"></i>Course Status</h5>
                        
                        <div class="mb-3">
                            <label class="form-label">Initial Status *</label>
                            <select name="status" class="form-control" required>
                                <option value="draft" selected>Draft (Work in progress)</option>
                                <option value="pending">Submit for Review</option>
                            </select>
                            <small class="text-muted">Draft: Only you can see it. Submit for Review: Our team will review and publish</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-lightbulb me-2"></i>Tips for Success</h6>
                            <ul class="mb-0">
                                <li>Create engaging, high-quality content</li>
                                <li>Use clear and descriptive titles</li>
                                <li>Add high-resolution thumbnail images</li>
                                <li>Break content into logical sections</li>
                                <li>Set realistic pricing based on content value</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-section">
                        <div class="d-flex justify-content-between">
                            <a href="my-courses.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <div>
                                <button type="submit" name="save_draft" class="btn btn-outline-primary me-2"
                                        onclick="setStatus('draft')">
                                    <i class="fas fa-save me-2"></i>Save as Draft
                                </button>
                                <button type="submit" name="submit_course" class="btn btn-primary"
                                        onclick="setStatus('pending')">
                                    <i class="fas fa-paper-plane me-2"></i>Submit for Review
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <input type="hidden" name="status" id="formStatus" value="draft">
                </form>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Summernote JS -->
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <!-- Custom JS -->
    <script src="../js/dashboard.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize Summernote
        $('.summernote').summernote({
            height: 300,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['fontname', ['fontname']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });
        
        // Load subcategories when category is selected
        $('#categorySelect').on('change', function() {
            var categoryId = $(this).val();
            if (categoryId) {
                loadSubcategories(categoryId);
            } else {
                $('#subcategorySelect').prop('disabled', true).html('<option value="">Select Subcategory</option>');
            }
        });
        
        // Preview video on URL input
        $('#previewVideoInput').on('blur', function() {
            var url = $(this).val();
            if (url) {
                var videoId = extractVideoId(url);
                if (videoId) {
                    $('#videoPreview').attr('src', 'https://www.youtube.com/embed/' + videoId);
                    $('#videoPreviewContainer').show();
                }
            } else {
                $('#videoPreviewContainer').hide();
            }
        });
        
        // Calculate instructor earnings
        function calculateEarnings() {
            var price = parseFloat($('#priceInput').val()) || 0;
            var earnings = price * 0.8; // 80% commission
            $('#instructorEarnings').text('PKR ' + earnings.toFixed(2));
        }
        
        $('#priceInput, #discountPriceInput').on('input', calculateEarnings);
        calculateEarnings(); // Initial calculation
        
        // Toggle free course
        $('#freeCourseToggle').on('change', function() {
            if ($(this).is(':checked')) {
                $('#priceInput').val(0).prop('disabled', true);
                $('#discountPriceInput').val('').prop('disabled', true);
                $('#pricingFields').addClass('text-muted');
            } else {
                $('#priceInput').val('').prop('disabled', false);
                $('#discountPriceInput').prop('disabled', false);
                $('#pricingFields').removeClass('text-muted');
            }
            calculateEarnings();
        });
        
        // Validate discount price
        $('#discountPriceInput').on('blur', function() {
            var price = parseFloat($('#priceInput').val()) || 0;
            var discount = parseFloat($(this).val()) || 0;
            
            if (discount > price) {
                alert('Discount price cannot be higher than regular price');
                $(this).val('');
            }
        });
        
        // Form validation
        $('#courseForm').on('submit', function(e) {
            var title = $('input[name="title"]').val().trim();
            var description = $('textarea[name="description"]').val().trim();
            
            if (title.length < 10) {
                e.preventDefault();
                alert('Course title must be at least 10 characters long');
                return false;
            }
            
            if (description.length < 50) {
                e.preventDefault();
                alert('Course description must be at least 50 characters long');
                return false;
            }
            
            return true;
        });
    });
    
    function setStatus(status) {
        $('#formStatus').val(status);
    }
    
    function loadSubcategories(categoryId) {
        $.ajax({
            url: '../ajax/get-subcategories.php',
            method: 'GET',
            data: { category_id: categoryId },
            success: function(response) {
                if (response) {
                    $('#subcategorySelect').html(response).prop('disabled', false);
                } else {
                    $('#subcategorySelect').html('<option value="">No subcategories</option>').prop('disabled', false);
                }
            }
        });
    }
    
    function previewThumbnail(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            
            reader.onload = function(e) {
                $('#thumbnailPreview').html('<img src="' + e.target.result + '" alt="Thumbnail Preview">');
            }
            
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    function extractVideoId(url) {
        // Extract YouTube video ID from URL
        var match = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/);
        return match ? match[1] : null;
    }
    
    // Auto-save draft every 30 seconds
    var autoSaveTimer;
    function startAutoSave() {
        autoSaveTimer = setInterval(function() {
            if ($('input[name="title"]').val().trim() || $('textarea[name="description"]').val().trim()) {
                saveDraft();
            }
        }, 30000);
    }
    
    function saveDraft() {
        var formData = new FormData($('#courseForm')[0]);
        formData.append('auto_save', '1');
        
        $.ajax({
            url: 'ajax/save-course-draft.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.course_id) {
                    console.log('Auto-saved draft');
                }
            }
        });
    }
    
    // Start auto-save
    startAutoSave();
    
    // Stop auto-save on form submit
    $('#courseForm').on('submit', function() {
        clearInterval(autoSaveTimer);
    });
    </script>
</body>
</html>