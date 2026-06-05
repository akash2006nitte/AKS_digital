<?php
/**
 * AKS Digital - Register Page
 */

require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $terms = isset($_POST['terms']);
        
        // Validation
        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (!$terms) {
            $error = 'You must agree to the Terms of Service.';
        } else {
            $result = register_user($name, $email, $password, $phone);
            
            if ($result['success']) {
                $_SESSION['success_message'] = $result['message'];
                redirect(BASE_URL . '/login.php');
            } else {
                $error = $result['error'];
            }
        }
    }
}

$page_title = 'Create Account';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-user-plus fa-3x text-success"></i>
                            </div>
                            <h3 class="fw-bold mb-1">Create Account</h3>
                            <p class="text-muted">Join AKS Digital today</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <?php echo show_alert($error, 'error'); ?>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="registerForm">
                            <?php echo csrf_field(); ?>
                            
                            <!-- Name -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="text" id="name" name="name" class="form-control form-control-lg" required>
                                <label class="form-label" for="name">Full Name</label>
                            </div>
                            
                            <!-- Email -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="email" id="email" name="email" class="form-control form-control-lg" required>
                                <label class="form-label" for="email">Email Address</label>
                            </div>
                            
                            <!-- Phone -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="tel" id="phone" name="phone" class="form-control form-control-lg">
                                <label class="form-label" for="phone">Phone Number (Optional)</label>
                            </div>
                            
                            <!-- Password -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="password" id="password" name="password" class="form-control form-control-lg" required minlength="6">
                                <label class="form-label" for="password">Password</label>
                            </div>
                            
                            <!-- Confirm Password -->
                            <div class="form-outline mb-4" data-mdb-input-init>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-lg" required>
                                <label class="form-label" for="confirm_password">Confirm Password</label>
                            </div>
                            
                            <!-- Terms -->
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="<?php echo BASE_URL; ?>/terms.php" target="_blank">Terms of Service</a> 
                                    and <a href="<?php echo BASE_URL; ?>/privacy.php" target="_blank">Privacy Policy</a>
                                </label>
                            </div>
                            
                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-success btn-lg w-100 mb-4">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <p class="text-muted mb-0">Already have an account? 
                                <a href="<?php echo BASE_URL; ?>/login.php" class="text-primary fw-bold text-decoration-none">Sign In</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    
    if (password !== confirm) {
        e.preventDefault();
        showToast('Passwords do not match!', 'error');
        return false;
    }
    
    if (password.length < 6) {
        e.preventDefault();
        showToast('Password must be at least 6 characters!', 'error');
        return false;
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
