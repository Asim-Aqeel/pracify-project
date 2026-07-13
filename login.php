<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $result = $auth->login($email, $password);
    
    if ($result['success']) {
        // Redirect based on user type
        switch ($result['user_type']) {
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
    <title>Login - Pracify</title>
    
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
        .login-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .login-left {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            padding: 3rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-8">
                <div class="card login-card">
                    <div class="row g-0">
                        <!-- Left Side - Welcome -->
                        <div class="col-md-5 d-none d-md-block">
                            <div class="login-left h-100 d-flex flex-column justify-content-center">
                                <h2 class="fw-bold mb-4">Welcome Back!</h2>
                                <p class="mb-4">Sign in to continue your journey with Pracify</p>
                                <ul class="list-unstyled">
                                    <li class="mb-2"><i class="fas fa-check-circle me-2"></i>Access your courses</li>
                                    <li class="mb-2"><i class="fas fa-check-circle me-2"></i>Apply for jobs</li>
                                    <li class="mb-2"><i class="fas fa-check-circle me-2"></i>Connect with professionals</li>
                                    <li><i class="fas fa-check-circle me-2"></i>Track your progress</li>
                                </ul>
                                <div class="mt-4">
                                    <small>New to Pracify? <a href="register.php" class="text-white fw-bold">Create Account</a></small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Side - Login Form -->
                        <div class="col-md-7">
                            <div class="card-body p-5">
                                <div class="text-center mb-4">
                                    <a href="index.php" class="text-decoration-none">
                                        <i class="fas fa-graduation-cap fa-2x text-primary mb-3"></i>
                                        <h3 class="fw-bold text-primary">Pracify</h3>
                                    </a>
                                    <p class="text-muted">Sign in to your account</p>
                                </div>
                                
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                            <input type="email" name="email" class="form-control" required 
                                                   placeholder="Enter your email">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <input type="password" name="password" class="form-control" required 
                                                   placeholder="Enter your password">
                                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="text-end mt-2">
                                            <a href="forgot-password.php" class="text-decoration-none small">Forgot Password?</a>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                        <label class="form-check-label" for="remember">Remember me</label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                        <i class="fas fa-sign-in-alt me-2"></i>Sign In
                                    </button>
                                    
                                    <div class="text-center mt-4">
                                        <p class="text-muted">Don't have an account? 
                                            <a href="register.php" class="text-decoration-none fw-bold">Sign up now</a>
                                        </p>
                                    </div>
                                    
                                    <hr class="my-4">
                                    
                                    <div class="text-center">
                                        <p class="text-muted mb-2">Or sign in with</p>
                                        <div class="d-flex justify-content-center gap-3">
                                            <button type="button" class="btn btn-outline-primary">
                                                <i class="fab fa-google"></i> Google
                                            </button>
                                            <button type="button" class="btn btn-outline-primary">
                                                <i class="fab fa-linkedin"></i> LinkedIn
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
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.querySelector('input[name="password"]');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>