<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        'username' => $_POST['username'],
        'email' => $_POST['email'],
        'password' => $_POST['password'],
        'full_name' => $_POST['full_name'],
        'user_type' => $_POST['user_type'],
        'phone' => $_POST['phone'],
        'city' => $_POST['city'],
        'country' => $_POST['country'],
        'referred_by' => !empty($_POST['referred_by']) ? $_POST['referred_by'] : null
    ];
    
    $result = $auth->register($data);
    
    if ($result['success']) {
        // Redirect based on user type
        switch ($_POST['user_type']) {
            case 'admin':
                header('Location: admin/dashboard.php');
                break;
            case 'instructor':
                header('Location: instructor/dashboard.php');
                break;
            case 'organization':
                header('Location: organization/dashboard.php');
                break;
            default:
                header('Location: student/dashboard.php');
        }
        exit();
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Pracify</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .register-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .register-left {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            padding: 3rem;
        }
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
            position: relative;
        }
        .step-indicator::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 2px;
            background: #dee2e6;
            z-index: 1;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 2;
        }
        .step.active {
            background: #3498db;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-11 col-lg-9">
                <div class="card register-card">
                    <div class="row g-0">
                        <!-- Left Side - Benefits -->
                        <div class="col-md-5 d-none d-md-block">
                            <div class="register-left h-100 d-flex flex-column justify-content-center">
                                <h2 class="fw-bold mb-4">Join Pracify Today!</h2>
                                <p class="mb-4">Create your account and unlock amazing features</p>
                                <ul class="list-unstyled mb-4">
                                    <li class="mb-3">
                                        <i class="fas fa-graduation-cap fa-lg me-3"></i>
                                        <span>Access 500+ courses</span>
                                    </li>
                                    <li class="mb-3">
                                        <i class="fas fa-briefcase fa-lg me-3"></i>
                                        <span>Find job opportunities</span>
                                    </li>
                                    <li class="mb-3">
                                        <i class="fas fa-users fa-lg me-3"></i>
                                        <span>Build professional network</span>
                                    </li>
                                    <li class="mb-3">
                                        <i class="fas fa-certificate fa-lg me-3"></i>
                                        <span>Earn certifications</span>
                                    </li>
                                    <li>
                                        <i class="fas fa-money-bill-wave fa-lg me-3"></i>
                                        <span>Monetize your skills</span>
                                    </li>
                                </ul>
                                <div class="mt-4">
                                    <small>Already have an account? <a href="login.php" class="text-white fw-bold">Sign In</a></small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Side - Registration Form -->
                        <div class="col-md-7">
                            <div class="card-body p-5">
                                <div class="text-center mb-4">
                                    <a href="index.php" class="text-decoration-none">
                                        <i class="fas fa-graduation-cap fa-2x text-primary mb-3"></i>
                                        <h3 class="fw-bold text-primary">Pracify</h3>
                                    </a>
                                    <p class="text-muted">Create your free account</p>
                                </div>
                                
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <!-- Step Indicator -->
                                <div class="step-indicator">
                                    <div class="step active">1</div>
                                    <div class="step">2</div>
                                    <div class="step">3</div>
                                </div>
                                
                                <form method="POST" action="" id="registrationForm">
                                    <!-- Step 1: Basic Information -->
                                    <div class="step-content" id="step1">
                                        <h5 class="mb-4">Basic Information</h5>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Full Name *</label>
                                                <input type="text" name="full_name" class="form-control" required 
                                                       placeholder="Enter your full name">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Username *</label>
                                                <input type="text" name="username" class="form-control" required 
                                                       placeholder="Choose a username">
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Email Address *</label>
                                            <input type="email" name="email" class="form-control" required 
                                                   placeholder="Enter your email">
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Password *</label>
                                                <input type="password" name="password" class="form-control" required 
                                                       placeholder="Create password">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Confirm Password *</label>
                                                <input type="password" name="confirm_password" class="form-control" required 
                                                       placeholder="Confirm password">
                                            </div>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="button" class="btn btn-primary next-step">Next <i class="fas fa-arrow-right ms-2"></i></button>
                                        </div>
                                    </div>
                                    
                                    <!-- Step 2: Account Type & Details -->
                                    <div class="step-content" id="step2" style="display: none;">
                                        <h5 class="mb-4">Account Details</h5>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Account Type *</label>
                                            <select name="user_type" class="form-control" required>
                                                <option value="">Select account type</option>
                                                <option value="student">Student</option>
                                                <option value="instructor">Instructor</option>
                                                <option value="organization">Organization</option>
                                            </select>
                                            <small class="text-muted">
                                                <ul class="mt-2 ps-3">
                                                    <li><strong>Student:</strong> Learn courses, apply for jobs</li>
                                                    <li><strong>Instructor:</strong> Create and sell courses</li>
                                                    <li><strong>Organization:</strong> Post jobs and hire talent</li>
                                                </ul>
                                            </small>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Phone Number</label>
                                                <input type="tel" name="phone" class="form-control" 
                                                       placeholder="+92 300 1234567">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">City</label>
                                                <input type="text" name="city" class="form-control" 
                                                       placeholder="Your city">
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Country</label>
                                            <select name="country" class="form-control">
                                                <option value="Pakistan">Pakistan</option>
                                                <option value="Other">Other</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Referral Code (Optional)</label>
                                            <input type="text" name="referred_by" class="form-control" 
                                                   placeholder="Enter referral code if any">
                                            <small class="text-muted">Earn bonus when your friend signs up with your code</small>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between">
                                            <button type="button" class="btn btn-outline-secondary prev-step">
                                                <i class="fas fa-arrow-left me-2"></i>Back
                                            </button>
                                            <button type="button" class="btn btn-primary next-step">Next <i class="fas fa-arrow-right ms-2"></i></button>
                                        </div>
                                    </div>
                                    
                                    <!-- Step 3: Terms & Submit -->
                                    <div class="step-content" id="step3" style="display: none;">
                                        <h5 class="mb-4">Terms & Conditions</h5>
                                        
                                        <div class="mb-4">
                                            <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                                <h6>Pracify Terms of Service</h6>
                                                <p class="small">
                                                    1. By creating an account, you agree to our Terms of Service and Privacy Policy.<br>
                                                    2. You must be at least 18 years old to create an account.<br>
                                                    3. You are responsible for maintaining the confidentiality of your account.<br>
                                                    4. You agree not to share your account credentials with others.<br>
                                                    5. You agree to use the platform for lawful purposes only.<br>
                                                    6. We reserve the right to suspend accounts violating our policies.
                                                </p>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="terms" required>
                                                <label class="form-check-label" for="terms">
                                                    I agree to the <a href="#" class="text-decoration-none">Terms of Service</a> and 
                                                    <a href="#" class="text-decoration-none">Privacy Policy</a>
                                                </label>
                                            </div>
                                            
                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" id="newsletter">
                                                <label class="form-check-label" for="newsletter">
                                                    Send me updates about new courses, jobs, and features
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between">
                                            <button type="button" class="btn btn-outline-secondary prev-step">
                                                <i class="fas fa-arrow-left me-2"></i>Back
                                            </button>
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-user-plus me-2"></i>Create Account
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentStep = 1;
        
        // Show step function
        function showStep(step) {
            // Hide all steps
            document.querySelectorAll('.step-content').forEach(el => {
                el.style.display = 'none';
            });
            
            // Show current step
            document.getElementById('step' + step).style.display = 'block';
            
            // Update step indicator
            document.querySelectorAll('.step').forEach((el, index) => {
                if (index + 1 <= step) {
                    el.classList.add('active');
                } else {
                    el.classList.remove('active');
                }
            });
            
            currentStep = step;
        }
        
        // Next step button
        document.querySelectorAll('.next-step').forEach(button => {
            button.addEventListener('click', function() {
                // Validate current step
                let valid = true;
                const currentStepEl = document.getElementById('step' + currentStep);
                const inputs = currentStepEl.querySelectorAll('[required]');
                
                inputs.forEach(input => {
                    if (!input.value.trim()) {
                        valid = false;
                        input.classList.add('is-invalid');
                    } else {
                        input.classList.remove('is-invalid');
                    }
                });
                
                // Special validation for passwords
                if (currentStep === 1) {
                    const password = document.querySelector('input[name="password"]');
                    const confirmPassword = document.querySelector('input[name="confirm_password"]');
                    
                    if (password.value !== confirmPassword.value) {
                        valid = false;
                        confirmPassword.classList.add('is-invalid');
                        alert('Passwords do not match!');
                    }
                }
                
                if (valid) {
                    showStep(currentStep + 1);
                }
            });
        });
        
        // Previous step button
        document.querySelectorAll('.prev-step').forEach(button => {
            button.addEventListener('click', function() {
                showStep(currentStep - 1);
            });
        });
        
        // Initialize first step
        showStep(1);
    </script>
</body>
</html>