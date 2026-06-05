<?php
/**
 * AKS Digital - Admin General Settings
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'General Settings';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Update settings
        $settings_to_update = [
            'site_name',
            'site_logo',
            'site_favicon',
            'footer_text',
            'contact_email',
            'contact_phone',
            'currency',
            'currency_symbol',
            'tax_percentage',
            'email_notifications',
            'dark_mode_default',
            'download_expiry_days',
            'download_limit_per_product'
        ];
        
        foreach ($settings_to_update as $key) {
            $value = sanitize($_POST[$key] ?? '');
            update_setting($key, $value);
        }
        
        // Refresh settings
        $settings = get_all_settings();
        
        log_activity('settings_updated', 'settings', 0, 'General settings updated');
        $success = 'Settings updated successfully.';
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">General Settings</h4>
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
            
            <!-- Site Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0"><i class="fas fa-globe me-2"></i>Site Settings</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Site Name</label>
                        <input type="text" name="site_name" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['site_name'] ?? 'AKS Digital'); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Site Logo URL</label>
                            <input type="text" name="site_logo" class="form-control" 
                                   value="<?php echo htmlspecialchars($settings['site_logo'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Favicon URL</label>
                            <input type="text" name="site_favicon" class="form-control" 
                                   value="<?php echo htmlspecialchars($settings['site_favicon'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Footer Text</label>
                        <input type="text" name="footer_text" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['footer_text'] ?? '© 2024 AKS Digital. All rights reserved.'); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Contact Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0"><i class="fas fa-address-card me-2"></i>Contact Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Email</label>
                            <input type="email" name="contact_email" class="form-control" 
                                   value="<?php echo htmlspecialchars($settings['contact_email'] ?? 'support@aksdigital.com'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" name="contact_phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Currency & Tax -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0"><i class="fas fa-money-bill me-2"></i>Currency & Tax</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Currency Code</label>
                            <input type="text" name="currency" class="form-control" maxlength="3"
                                   value="<?php echo htmlspecialchars($settings['currency'] ?? 'INR'); ?>">
                            <small class="text-muted">e.g., INR, USD, EUR</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Currency Symbol</label>
                            <input type="text" name="currency_symbol" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['currency_symbol'] ?? '₹'); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tax Percentage (%)</label>
                            <input type="number" name="tax_percentage" class="form-control" step="0.01" min="0"
                                   value="<?php echo htmlspecialchars($settings['tax_percentage'] ?? '18'); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Download Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0"><i class="fas fa-download me-2"></i>Download Settings</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Download Expiry (Days)</label>
                            <input type="number" name="download_expiry_days" class="form-control" min="0"
                                   value="<?php echo htmlspecialchars($settings['download_expiry_days'] ?? '30'); ?>">
                            <small class="text-muted">Days until download link expires (0 for never)</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Download Limit Per Product</label>
                            <input type="number" name="download_limit_per_product" class="form-control" min="0"
                                   value="<?php echo htmlspecialchars($settings['download_limit_per_product'] ?? '5'); ?>">
                            <small class="text-muted">Max downloads per product (0 for unlimited)</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Other Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0"><i class="fas fa-cog me-2"></i>Other Settings</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" value="1"
                                       <?php echo ($settings['email_notifications'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="email_notifications">Enable Email Notifications</label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="dark_mode_default" id="dark_mode_default" value="1"
                                       <?php echo ($settings['dark_mode_default'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="dark_mode_default">Default to Dark Mode</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Save Settings
                </button>
            </div>
        </form>
    </div>
    
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0"><i class="fas fa-info-circle me-2"></i>Help</h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">These settings control the basic behavior and appearance of your website.</p>
                <ul class="list-unstyled small">
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Site name appears in the header and emails</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Currency settings affect all pricing displays</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Download settings control customer access</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Tax is automatically calculated at checkout</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
