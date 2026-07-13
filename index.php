<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/database.php';

// Get featured courses and jobs
$db = new Database();

// Featured courses
$db->query("SELECT c.*, u.full_name as instructor_name 
            FROM courses c 
            JOIN users u ON c.instructor_id = u.id 
            WHERE c.is_published = 1 AND c.is_featured = 1 
            ORDER BY c.created_at DESC LIMIT 6");
$featured_courses = $db->resultSet();

// Featured jobs
$db->query("SELECT j.*, u.full_name as company_name 
            FROM jobs j 
            JOIN users u ON j.organization_id = u.id 
            WHERE j.is_active = 1 
            ORDER BY j.created_at DESC LIMIT 4");
$featured_jobs = $db->resultSet();

// Get stats
$db->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'student'");
$total_students = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM courses WHERE is_published = 1");
$total_courses = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'instructor'");
$total_instructors = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM jobs WHERE is_active = 1");
$total_jobs = $db->single()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pracify - Unified E-Learning Platform</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-graduation-cap text-primary"></i>
                <span class="fw-bold text-primary">Pracify</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#courses">Courses</a></li>
                    <li class="nav-item"><a class="nav-link" href="#jobs">Jobs</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php 
                        $db->query("SELECT * FROM users WHERE id = :id");
                        $db->bind(':id', $_SESSION['user_id']);
                        $user = $db->single();
                        ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <img src="uploads/profile-pictures/<?php echo $user['profile_picture'] ?: 'default.jpg'; ?>" 
                                     class="rounded-circle" width="30" height="30">
                                <span class="ms-2"><?php echo $user['full_name']; ?></span>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item">
                            <a class="btn btn-primary" href="register.php">Get Started</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section py-5 mt-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">Learn, Earn & Grow with <span class="text-primary">Pracify</span></h1>
                    <p class="lead mb-4">Pakistan's first unified platform combining e-learning, employment, and professional networking in one place.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="register.php" class="btn btn-primary btn-lg px-4 py-3">
                            <i class="fas fa-rocket me-2"></i>Start Your Journey
                        </a>
                        <a href="#courses" class="btn btn-outline-primary btn-lg px-4 py-3">
                            <i class="fas fa-play-circle me-2"></i>Explore Courses
                        </a>
                    </div>
                    <div class="mt-4">
                        <div class="d-flex align-items-center">
                            <div class="d-flex">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="ms-2">4.8/5.0 from <?php echo number_format($total_students); ?>+ students</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                         alt="Learning Platform" class="img-fluid rounded-3 shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section py-5 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 col-6 mb-4">
                    <div class="display-4 fw-bold text-primary"><?php echo number_format($total_courses); ?>+</div>
                    <p class="text-muted">Courses</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="display-4 fw-bold text-primary"><?php echo number_format($total_students); ?>+</div>
                    <p class="text-muted">Students</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="display-4 fw-bold text-primary"><?php echo number_format($total_instructors); ?>+</div>
                    <p class="text-muted">Instructors</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="display-4 fw-bold text-primary"><?php echo number_format($total_jobs); ?>+</div>
                    <p class="text-muted">Jobs</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold mb-3">Why Choose Pracify?</h2>
                <p class="lead text-muted">All-in-one solution for your learning and career growth</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-primary text-white rounded-circle p-3 d-inline-block mb-3">
                                <i class="fas fa-laptop-code fa-2x"></i>
                            </div>
                            <h4 class="card-title">E-Learning</h4>
                            <p class="card-text text-muted">Skill-based courses with industry-recognized certifications from top instructors.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-success text-white rounded-circle p-3 d-inline-block mb-3">
                                <i class="fas fa-chalkboard-teacher fa-2x"></i>
                            </div>
                            <h4 class="card-title">Instructor Earnings</h4>
                            <p class="card-text text-muted">Monetize your expertise by creating and selling courses. Earn up to 80% commission.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-warning text-white rounded-circle p-3 d-inline-block mb-3">
                                <i class="fas fa-briefcase fa-2x"></i>
                            </div>
                            <h4 class="card-title">Job Portal</h4>
                            <p class="card-text text-muted">Direct access to internships and job opportunities from top companies in Pakistan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Courses Preview -->
    <section id="courses" class="py-5 bg-light">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-5">
                <div>
                    <h2 class="fw-bold">Featured Courses</h2>
                    <p class="text-muted">Start learning from top-rated courses</p>
                </div>
                <a href="courses.php" class="btn btn-outline-primary">View All Courses</a>
            </div>
            
            <div class="row">
                <?php foreach($featured_courses as $course): ?>
                <div class="col-md-4 mb-4">
                    <div class="card course-card h-100">
                        <img src="uploads/course-thumbnails/<?php echo $course['thumbnail'] ?: 'default.jpg'; ?>" 
                             class="card-img-top course-img" alt="<?php echo htmlspecialchars($course['title']); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                            <p class="card-text text-muted">By <?php echo htmlspecialchars($course['instructor_name']); ?></p>
                            <p class="card-text"><?php echo substr($course['description'], 0, 100); ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-primary"><?php echo $course['category']; ?></span>
                                <h5 class="text-success mb-0">PKR <?php echo number_format($course['price']); ?></h5>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="course-detail.php?id=<?php echo $course['id']; ?>" class="btn btn-primary w-100">View Course</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Job Listings -->
    <section id="jobs" class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-5">
                <div>
                    <h2 class="fw-bold">Latest Job Opportunities</h2>
                    <p class="text-muted">Find your dream job</p>
                </div>
                <a href="jobs.php" class="btn btn-outline-primary">View All Jobs</a>
            </div>
            
            <div class="row">
                <?php foreach($featured_jobs as $job): ?>
                <div class="col-md-6 mb-4">
                    <div class="card job-card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($job['title']); ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($job['company_name']); ?></h6>
                            <p class="card-text"><?php echo substr($job['description'], 0, 150); ?>...</p>
                            <div class="mb-3">
                                <span class="badge bg-info"><?php echo $job['location']; ?></span>
                                <span class="badge bg-secondary"><?php echo $job['job_type']; ?></span>
                                <span class="badge bg-success">PKR <?php echo number_format($job['salary_range_min']); ?> - <?php echo number_format($job['salary_range_max']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Posted: <?php echo date('M d, Y', strtotime($job['created_at'])); ?></small>
                                <a href="job-detail.php?id=<?php echo $job['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section py-5 bg-primary text-white">
        <div class="container text-center">
            <h2 class="display-5 fw-bold mb-4">Ready to Transform Your Career?</h2>
            <p class="lead mb-4">Join thousands of students, instructors, and organizations already growing with Pracify</p>
            <a href="register.php" class="btn btn-light btn-lg px-5 py-3">
                <i class="fas fa-user-plus me-2"></i>Join Free Today
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="fw-bold mb-4">
                        <i class="fas fa-graduation-cap"></i> Pracify
                    </h4>
                    <p>Unified E-Learning, Employment & Networking Platform for Pakistan</p>
                    <div class="social-icons mt-4">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-linkedin fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="fw-bold mb-4">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="courses.php" class="text-white-50 text-decoration-none">Courses</a></li>
                        <li class="mb-2"><a href="jobs.php" class="text-white-50 text-decoration-none">Jobs</a></li>
                        <li class="mb-2"><a href="instructors.php" class="text-white-50 text-decoration-none">Instructors</a></li>
                        <li class="mb-2"><a href="companies.php" class="text-white-50 text-decoration-none">Companies</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="fw-bold mb-4">Legal</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Terms of Service</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Cookie Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Refund Policy</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-4 col-md-4 mb-4">
                    <h5 class="fw-bold mb-4">Contact Info</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            <span class="text-white-50">Karachi, Pakistan</span>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2"></i>
                            <span class="text-white-50">+92 300 1234567</span>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2"></i>
                            <span class="text-white-50">info@pracify.pk</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="bg-light">
            
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Pracify. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0">Made with <i class="fas fa-heart text-danger"></i> for Pakistan</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Custom JS -->
    <script src="js/main.js"></script>
</body>
</html>