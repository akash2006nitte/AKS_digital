<?php
/**
 * AKS Digital - User Profile Page
 */

require_once __DIR__ . '/config.php';
require_auth();

$user = current_user();
$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $data = [
            'name' => sanitize($_POST['name'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? '')
        ];
        
        // Handle avatar upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['tmp_name']) {
            $upload = upload_file($_FILES['avatar'], 'avatars', ['image/jpeg', 'image/png', 'image/gif'], 2097152);
            if ($upload['success']) {
                $data['avatar'] = 'uploads/avatars/' . $upload['filename'];
            } else {
                $error = $upload['error'];
            }
        }
        
        if (empty($error)) {
            $result = update_profile(current_user_id(), $data);
            if ($result['success']) {
                $success = $result['message'];
                $user = current_user(); // Refresh user data
            } else {
                $error = $result['error'];
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (strlen($new) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $result = change_password(current_user_id(), $current, $new);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['error'];
            }
        }
    }
}

// Get order statistics
$total_orders = fetchOne("SELECT COUNT(*) as total FROM orders WHERE user_id = ?", [current_user_id()]);
$total_spent = fetchOne("SELECT SUM(final_amount) as total FROM orders WHERE user_id = ? AND payment_status = 'completed'", [current_user_id()]);

$page_title = 'My Profile';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="fw-bold mb-4"><i class="fas fa-user-circle me-2"></i>My Profile</h1>
        
        <?php if ($error): ?>
            <?php echo show_alert($error, 'error'); ?>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <?php echo show_alert($success, 'success'); ?>
        <?php endif; ?>
        
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-4 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <div class="position-relative d-inline-block mb-3">
                            <?php
                            $avatar_url = 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&size=150';
                            if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])) {
                                $avatar_url = BASE_URL . '/' . $user['avatar'];
                            }
                            ?>
                            <img src="<?php echo $avatar_url; ?>" 
                                 class="rounded-circle" width="120" height="120" style="object-fit: cover;" alt="<?php echo $user['name']; ?>">
                            <label for="avatarUpload" class="position-absolute bottom-0 end-0 bg-primary text-white rounded-circle p-2" style="cursor: pointer;">
                                <i class="fas fa-camera"></i>
                            </label>
                        </div>
                        <h5 class="fw-bold mb-1"><?php echo $user['name']; ?></h5>
                        <p class="text-muted mb-3"><?php echo $user['email']; ?></p>
                        
                        <div class="d-grid gap-2">
                            <a href="<?php echo BASE_URL; ?>/orders.php" class="btn btn-outline-primary">
                                <i class="fas fa-box me-2"></i>My Orders
                            </a>
                            <a href="<?php echo BASE_URL; ?>/tickets.php" class="btn btn-outline-primary">
                                <i class="fas fa-headset me-2"></i>Support Tickets
                            </a>
                            <a href="<?php echo BASE_URL; ?>/logout.php" class="btn btn-outline-danger">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Stats -->
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 border-end">
                                <h4 class="fw-bold text-primary mb-1"><?php echo $total_orders['total']; ?></h4>
                                <small class="text-muted">Total Orders</small>
                            </div>
                            <div class="col-6">
                                <h4 class="fw-bold text-success mb-1"><?php echo format_currency($total_spent['total'] ?? 0); ?></h4>
                                <small class="text-muted">Total Spent</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- Profile Information -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="fw-bold mb-0"><i class="fas fa-user-edit me-2"></i>Profile Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <input type="file" id="avatarUpload" name="avatar" class="d-none" accept="image/*">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                    <small class="text-muted">Email cannot be changed</small>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Member Since</label>
                                    <input type="text" class="form-control" value="<?php echo format_date($user['created_at']); ?>" disabled>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Change Password -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="fw-bold mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-control" required minlength="6">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                            </div>
                            
                            <button type="submit" name="change_password" class="btn btn-warning text-white">
                                <i class="fas fa-key me-2"></i>Update Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
