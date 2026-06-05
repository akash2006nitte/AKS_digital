<?php
/**
 * AKS Digital - Admin Login Page
 */

require_once __DIR__ . '/../config.php';

// If already logged in as admin, redirect to admin dashboard
if (is_admin()) {
    redirect(ADMIN_URL . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            $result = login_user($email, $password);
            
            if ($result['success']) {
                $user = $result['user'];
                
                // Check if user is admin
                if (!in_array($user['role'], ['admin', 'super_admin'])) {
                    logout_user();
                    $error = 'You do not have permission to access the admin panel.';
                } else {
                    // CRITICAL FIX: Clear any existing user session first
                    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['user_role'], $_SESSION['user_avatar']);
                    
                    // Set admin session with separate namespace
                    session_regenerate_id(true);
                    $_SESSION['admin_id']    = $user['id'];
                    $_SESSION['admin_name']  = $user['name'];
                    $_SESSION['admin_email'] = $user['email'];
                    $_SESSION['admin_role']  = $user['role'];
                    $_SESSION['admin_avatar'] = $user['avatar'] ?? '';
                    
                    redirect(ADMIN_URL . '/index.php');
                }
            } else {
                $error = $result['error'];
            }
        }
    }
}

$page_title = 'Admin Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo $settings['site_name'] ?? 'AKS Digital'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .admin-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="card-body p-5">
                        <div class="admin-icon">
                            <i class="fas fa-shield-alt fa-3x text-white"></i>
                        </div>
                        
                        <h3 class="text-center fw-bold mb-2">Admin Login</h3>
                        <p class="text-center text-muted mb-4"><?php echo $settings['site_name'] ?? 'AKS Digital'; ?> Dashboard</p>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="email" name="email" class="form-control form-control-lg" required>
                                <label class="form-label">Email Address</label>
                            </div>
                            
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="password" name="password" class="form-control form-control-lg" required>
                                <label class="form-label">Password</label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                                <i class="fas fa-sign-in-alt me-2"></i>Sign In to Dashboard
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <a href="<?php echo BASE_URL; ?>/index.php" class="text-decoration-none">
                                <i class="fas fa-arrow-left me-1"></i>Back to Website
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>
