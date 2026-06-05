<?php
/**
 * AKS Digital - Forgot Password Page
 */

require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($email) || !is_valid_email($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            $result = forgot_password($email);
            $success = $result['message'];
        }
    }
}

$page_title = 'Forgot Password';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="bg-warning bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-key fa-3x text-warning"></i>
                            </div>
                            <h3 class="fw-bold mb-1">Forgot Password?</h3>
                            <p class="text-muted">Enter your email to reset your password</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <?php echo show_alert($error, 'error'); ?>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <?php echo show_alert($success, 'success'); ?>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            
                            <!-- Email -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="email" id="email" name="email" class="form-control form-control-lg" required>
                                <label class="form-label" for="email">Email Address</label>
                            </div>
                            
                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-warning btn-lg w-100 mb-4">
                                <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <p class="text-muted mb-0">
                                <a href="<?php echo BASE_URL; ?>/login.php" class="text-primary text-decoration-none">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Login
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
