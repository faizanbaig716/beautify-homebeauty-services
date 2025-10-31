<?php
include 'config/database.php';
include 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Redirect if already logged in
if($auth->isLoggedIn()) {
    if($auth->isAdmin()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error = '';

if($_POST) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    if($auth->login($username, $password)) {
        if($auth->isAdmin()) {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BEAUTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .login-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .brand-logo {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #ff6b6b;
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.4);
        }
        .login-image {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10 col-lg-8">
                    <div class="card login-card border-0">
                        <div class="row g-0">
                            <!-- Login Form -->
                            <div class="col-md-6">
                                <div class="card-body p-5">
                                    <!-- Brand Logo -->
                                    <div class="text-center mb-4">
                                        <div class="brand-logo text-primary">
                                            <i class="fas fa-spa"></i>
                                        </div>
                                        <h2 class="fw-bold text-dark">Welcome Back</h2>
                                        <p class="text-muted">Sign in to your BEAUTIFY account</p>
                                    </div>

                                    <!-- Success Message -->
                                    <?php if(isset($_GET['registration']) && $_GET['registration'] == 'success'): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <i class="fas fa-check-circle me-2"></i>
                                            Registration successful! Please login to continue.
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Error Message -->
                                    <?php if($error): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <?php echo $error; ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Login Form -->
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="username" class="form-label">Username</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-user text-muted"></i>
                                                </span>
                                                <input type="text" class="form-control border-start-0" id="username" name="username" placeholder="Enter your username" required>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label for="password" class="form-label">Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-lock text-muted"></i>
                                                </span>
                                                <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="Enter your password" required>
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid mb-3">
                                            <button type="submit" class="btn btn-login btn-lg text-white">
                                                <i class="fas fa-sign-in-alt me-2"></i>Sign In
                                            </button>
                                        </div>
                                        
                                        <div class="text-center">
                                            <p class="mb-0">Don't have an account? 
                                                <a href="register.php" class="text-decoration-none fw-bold text-primary">Create one here</a>
                                            </p>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                            <!-- Welcome Side -->
                            <div class="col-md-6 login-image">
                                <div class="card-body p-5 text-center">
                                    <div class="brand-logo mb-4">
                                        <i class="fas fa-spa"></i>
                                    </div>
                                    <h2 class="fw-bold mb-3">BEAUTIFY</h2>
                                    <p class="mb-4">Professional beauty services at your doorstep</p>
                                    <div class="features-list text-start">
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-check-circle me-3 fs-5"></i>
                                            <span>Hygienic & Professional Services</span>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-check-circle me-3 fs-5"></i>
                                            <span>Skilled & Certified Beauticians</span>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-check-circle me-3 fs-5"></i>
                                            <span>At Your Convenience</span>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-check-circle me-3 fs-5"></i>
                                            <span>Multiple Payment Options</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>