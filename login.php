<?php
/**
 * AKS Digital - Login Page
 */

require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            $result = login_user($email, $password, $remember);
            
            if ($result['success']) {
                $redirect = $_SESSION['redirect_after_login'] ?? $result['redirect'] ?? BASE_URL . '/index.php';
                unset($_SESSION['redirect_after_login']);
                redirect($redirect);
            } else {
                $error = $result['error'];
            }
        }
    }
}

$page_title = 'Login';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-user-circle fa-3x text-primary"></i>
                            </div>
                            <h3 class="fw-bold mb-1">Welcome Back</h3>
                            <p class="text-muted">Sign in to your account</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <?php echo show_alert($error, 'error'); ?>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <?php echo show_alert($success, 'success'); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['success_message'])): ?>
                            <?php echo show_alert($_SESSION['success_message'], 'success'); ?>
                            <?php unset($_SESSION['success_message']); ?>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            
                            <!-- Email -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="email" id="email" name="email" class="form-control form-control-lg" required>
                                <label class="form-label" for="email">Email Address</label>
                            </div>
                            
                            <!-- Password -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="password" id="password" name="password" class="form-control form-control-lg" required>
                                <label class="form-label" for="password">Password</label>
                            </div>
                            
                            <!-- Remember Me & Forgot Password -->
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="<?php echo BASE_URL; ?>/forgot-password.php" class="text-primary text-decoration-none">Forgot password?</a>
                            </div>
                            
                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-primary btn-lg w-100 mb-4">
                                <i class="fas fa-sign-in-alt me-2"></i>Sign In
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <p class="text-muted mb-0">Don't have an account? 
                                <a href="<?php echo BASE_URL; ?>/register.php" class="text-primary fw-bold text-decoration-none">Create Account</a>
                            </p>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="text-center mb-3">
                            <p class="text-muted small">Or continue with</p>
                        </div>
                        
                        <a href="https://accounts.google.com/o/oauth2/v2/auth?client_id=<?php echo urlencode(GOOGLE_CLIENT_ID); ?>&redirect_uri=<?php echo urlencode(GOOGLE_REDIRECT_URI); ?>&response_type=code&scope=email%20profile&access_type=online" 
                           class="btn btn-outline-dark btn-lg w-100 mb-3 d-flex align-items-center justify-content-center">
                            <img src="https://developers.google.com/identity/images/g-logo.png" alt="Google" style="width: 18px; height: 18px; margin-right: 10px;">
                            Sign in with Google
                        </a>
                        
                        <div class="text-center">
                            <button class="btn btn-outline-secondary btn-floating mx-1" disabled title="Coming soon">
                                <i class="fab fa-facebook-f"></i>
                            </button>
                            <button class="btn btn-outline-secondary btn-floating mx-1" disabled title="Coming soon">
                                <i class="fab fa-apple"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
