<?php
/**
 * AKS Digital - Reset Password Page
 */

require_once __DIR__ . '/config.php';

$error = '';
$success = '';

$email = $_GET['email'] ?? '';
$token = $_GET['token'] ?? '';

if (empty($email) || empty($token)) {
    $error = 'Invalid reset link. Please request a new password reset.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $result = reset_password($email, $token, $new_password);
            
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['error'];
            }
        }
    }
}

$page_title = 'Reset Password';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="bg-info bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-lock-open fa-3x text-info"></i>
                            </div>
                            <h3 class="fw-bold mb-1">Reset Password</h3>
                            <p class="text-muted">Create a new password</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <?php echo show_alert($error, 'error'); ?>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <?php echo show_alert($success, 'success'); ?>
                            <div class="text-center mt-4">
                                <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-primary">
                                    <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                                </a>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="" id="resetForm">
                                <?php echo csrf_field(); ?>
                                
                                <!-- New Password -->
                                <div class="form-outline mb-4" data-mdb-input-init>
                                    <input type="password" id="new_password" name="new_password" class="form-control form-control-lg" required minlength="6">
                                    <label class="form-label" for="new_password">New Password</label>
                                </div>
                                
                                <!-- Confirm Password -->
                                <div class="form-outline mb-4" data-mdb-input-init>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-lg" required>
                                    <label class="form-label" for="confirm_password">Confirm New Password</label>
                                </div>
                                
                                <!-- Submit Button -->
                                <button type="submit" class="btn btn-info btn-lg w-100 text-white mb-4">
                                    <i class="fas fa-check me-2"></i>Reset Password
                                </button>
                            </form>
                            
                            <div class="text-center">
                                <p class="text-muted mb-0">
                                    <a href="<?php echo BASE_URL; ?>/login.php" class="text-primary text-decoration-none">
                                        <i class="fas fa-arrow-left me-1"></i>Back to Login
                                    </a>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById('resetForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('new_password').value;
    const confirm = document.getElementById('confirm_password').value;
    
    if (password !== confirm) {
        e.preventDefault();
        showToast('Passwords do not match!', 'error');
        return false;
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
