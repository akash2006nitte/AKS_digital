<?php
/**
 * AKS Digital - Admin Payment Settings
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Payment Settings';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Update payment settings
        $settings_to_update = [
            'payment_gateway',
            'razorpay_key_id',
            'razorpay_key_secret',
            'stripe_publishable_key',
            'stripe_secret_key',
            'paypal_client_id',
            'paypal_secret'
        ];
        
        foreach ($settings_to_update as $key) {
            $value = sanitize($_POST[$key] ?? '');
            update_setting($key, $value);
        }
        
        // Refresh settings
        $settings = get_all_settings();
        
        log_activity('payment_settings_updated', 'settings', 0, 'Payment settings updated');
        $success = 'Payment settings updated successfully.';
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Payment Settings</h4>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <form method="POST" action="">
            <?php echo csrf_field(); ?>
            
            <!-- Payment Gateway Selection -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0"><i class="fas fa-credit-card me-2"></i>Payment Gateway</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Default Payment Gateway</label>
                        <select name="payment_gateway" class="form-select">
                            <option value="razorpay" <?php echo ($settings['payment_gateway'] ?? '') === 'razorpay' ? 'selected' : ''; ?>>Razorpay</option>
                            <option value="stripe" <?php echo ($settings['payment_gateway'] ?? '') === 'stripe' ? 'selected' : ''; ?>>Stripe</option>
                            <option value="paypal" <?php echo ($settings['payment_gateway'] ?? '') === 'paypal' ? 'selected' : ''; ?>>PayPal</option>
                        </select>
                        <small class="text-muted">Select your primary payment processor</small>
                    </div>
                </div>
            </div>
            
            <!-- Razorpay Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-rupee-sign me-2"></i>Razorpay Settings</h5>
                    <span class="badge bg-primary">India</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Key ID</label>
                        <input type="text" name="razorpay_key_id" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['razorpay_key_id'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Key Secret</label>
                        <input type="password" name="razorpay_key_secret" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['razorpay_key_secret'] ?? ''); ?>">
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Get your API keys from <a href="https://dashboard.razorpay.com" target="_blank">Razorpay Dashboard</a>
                    </div>
                </div>
            </div>
            
            <!-- Stripe Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fab fa-stripe me-2"></i>Stripe Settings</h5>
                    <span class="badge bg-info">Global</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Publishable Key</label>
                        <input type="text" name="stripe_publishable_key" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['stripe_publishable_key'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Secret Key</label>
                        <input type="password" name="stripe_secret_key" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['stripe_secret_key'] ?? ''); ?>">
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Get your API keys from <a href="https://dashboard.stripe.com" target="_blank">Stripe Dashboard</a>
                    </div>
                </div>
            </div>
            
            <!-- PayPal Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fab fa-paypal me-2"></i>PayPal Settings</h5>
                    <span class="badge bg-primary">Global</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Client ID</label>
                        <input type="text" name="paypal_client_id" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['paypal_client_id'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Secret</label>
                        <input type="password" name="paypal_secret" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['paypal_secret'] ?? ''); ?>">
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Get your API keys from <a href="https://developer.paypal.com" target="_blank">PayPal Developer</a>
                    </div>
                </div>
            </div>
            
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Save Payment Settings
                </button>
            </div>
        </form>
    </div>
    
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0"><i class="fas fa-info-circle me-2"></i>Payment Gateways</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="fw-bold">Razorpay</h6>
                    <p class="small text-muted">Best for Indian businesses. Supports UPI, Cards, Net Banking, Wallets.</p>
                </div>
                <hr>
                <div class="mb-3">
                    <h6 class="fw-bold">Stripe</h6>
                    <p class="small text-muted">Global coverage. Supports 135+ currencies and multiple payment methods.</p>
                </div>
                <hr>
                <div class="mb-3">
                    <h6 class="fw-bold">PayPal</h6>
                    <p class="small text-muted">Trusted worldwide. Great for international customers.</p>
                </div>
            </div>
        </div>
        
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0"><i class="fas fa-shield-alt me-2"></i>Security Note</h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-0">
                    <i class="fas fa-lock text-success me-2"></i>
                    All API keys are stored securely. Never share your secret keys with anyone or commit them to public repositories.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
