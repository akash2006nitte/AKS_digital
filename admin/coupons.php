<?php
/**
 * AKS Digital - Admin Coupons Management
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Coupons';

$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $coupon_id = intval($_GET['delete']);
    delete("DELETE FROM coupons WHERE id = ?", [$coupon_id]);
    log_activity('coupon_deleted', 'coupon', $coupon_id);
    $_SESSION['success_message'] = 'Coupon deleted successfully.';
    redirect(ADMIN_URL . '/coupons.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $coupon_id = intval($_POST['coupon_id'] ?? 0);
        $code = sanitize(strtoupper($_POST['code'] ?? ''));
        $type = sanitize($_POST['type'] ?? 'percentage');
        $value = floatval($_POST['value'] ?? 0);
        $min_purchase = floatval($_POST['min_purchase'] ?? 0);
        $max_discount = floatval($_POST['max_discount'] ?? 0);
        $usage_limit = intval($_POST['usage_limit'] ?? 0);
        $start_date = sanitize($_POST['start_date'] ?? '');
        $expiry_date = sanitize($_POST['expiry_date'] ?? '');
        $status = sanitize($_POST['status'] ?? 'active');
        
        if (empty($code) || $value <= 0) {
            $error = 'Please fill in all required fields with valid values.';
        } else {
            if ($coupon_id) {
                // Update
                update("UPDATE coupons SET 
                    code = ?, type = ?, value = ?, min_purchase = ?, max_discount = ?, 
                    usage_limit = ?, start_date = ?, expiry_date = ?, status = ? 
                    WHERE id = ?",
                    [$code, $type, $value, $min_purchase, $max_discount ?: null, 
                     $usage_limit ?: null, $start_date ?: null, $expiry_date ?: null, $status, $coupon_id]
                );
                log_activity('coupon_updated', 'coupon', $coupon_id);
                $success = 'Coupon updated successfully.';
            } else {
                // Insert
                $new_id = insert("INSERT INTO coupons 
                    (code, type, value, min_purchase, max_discount, usage_limit, start_date, expiry_date, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$code, $type, $value, $min_purchase, $max_discount ?: null, 
                     $usage_limit ?: null, $start_date ?: null, $expiry_date ?: null, $status, current_user_id()]
                );
                log_activity('coupon_created', 'coupon', $new_id);
                $success = 'Coupon created successfully.';
            }
        }
    }
}

// Get coupons
$coupons = fetchAll("SELECT c.*, u.name as creator_name,
    ROUND((c.usage_count / c.usage_limit) * 100, 1) as usage_percentage
    FROM coupons c 
    LEFT JOIN users u ON c.created_by = u.id 
    ORDER BY c.created_at DESC");

// Get coupon for editing
$edit_coupon = null;
if (isset($_GET['edit'])) {
    $edit_coupon = fetchOne("SELECT * FROM coupons WHERE id = ?", [intval($_GET['edit'])]);
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Coupons & Discounts</h4>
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

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<div class="row">
    <!-- Coupon Form -->
    <div class="col-lg-4 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0"><?php echo $edit_coupon ? 'Edit Coupon' : 'Create Coupon'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="coupon_id" value="<?php echo $edit_coupon['id'] ?? ''; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Coupon Code *</label>
                        <input type="text" name="code" class="form-control text-uppercase" required
                               value="<?php echo htmlspecialchars($edit_coupon['code'] ?? ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select">
                                <option value="percentage" <?php echo ($edit_coupon['type'] ?? '') === 'percentage' ? 'selected' : ''; ?>>Percentage (%)</option>
                                <option value="flat" <?php echo ($edit_coupon['type'] ?? '') === 'flat' ? 'selected' : ''; ?>>Flat Amount</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Value *</label>
                            <input type="number" name="value" class="form-control" step="0.01" min="0" required
                                   value="<?php echo $edit_coupon['value'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Minimum Purchase</label>
                        <input type="number" name="min_purchase" class="form-control" step="0.01" min="0"
                               value="<?php echo $edit_coupon['min_purchase'] ?? '0'; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Maximum Discount</label>
                        <input type="number" name="max_discount" class="form-control" step="0.01" min="0"
                               value="<?php echo $edit_coupon['max_discount'] ?? ''; ?>">
                        <small class="text-muted">For percentage coupons only</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Usage Limit</label>
                        <input type="number" name="usage_limit" class="form-control" min="0"
                               value="<?php echo $edit_coupon['usage_limit'] ?? ''; ?>">
                        <small class="text-muted">Leave empty for unlimited</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control"
                                   value="<?php echo $edit_coupon['start_date'] ?? ''; ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control"
                                   value="<?php echo $edit_coupon['expiry_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo ($edit_coupon['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_coupon['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $edit_coupon ? 'Update Coupon' : 'Create Coupon'; ?>
                        </button>
                    </div>
                    
                    <?php if ($edit_coupon): ?>
                    <div class="d-grid mt-2">
                        <a href="<?php echo ADMIN_URL; ?>/coupons.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Coupons List -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Code</th>
                            <th>Discount</th>
                            <th>Usage</th>
                            <th>Validity</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coupons as $coupon): 
                            $is_expired = $coupon['expiry_date'] && strtotime($coupon['expiry_date']) < time();
                            $is_started = !$coupon['start_date'] || strtotime($coupon['start_date']) <= time();
                        ?>
                        <tr class="<?php echo $is_expired ? 'table-secondary' : ''; ?>">
                            <td>
                                <span class="fw-bold text-uppercase"><?php echo $coupon['code']; ?></span>
                                <?php if ($coupon['min_purchase'] > 0): ?>
                                <br><small class="text-muted">Min: <?php echo format_currency($coupon['min_purchase']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($coupon['type'] === 'percentage'): ?>
                                <span class="badge bg-success"><?php echo $coupon['value']; ?>% OFF</span>
                                <?php if ($coupon['max_discount']): ?>
                                <br><small class="text-muted">Max: <?php echo format_currency($coupon['max_discount']); ?></small>
                                <?php endif; ?>
                                <?php else: ?>
                                <span class="badge bg-info"><?php echo format_currency($coupon['value']); ?> OFF</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo $coupon['usage_count']; ?> / <?php echo $coupon['usage_limit'] ?: '∞'; ?></span>
                                <?php if ($coupon['usage_limit']): ?>
                                <div class="progress mt-1" style="height: 4px;">
                                    <div class="progress-bar" role="progressbar" style="width: <?php echo min(100, $coupon['usage_percentage']); ?>%"></div>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($coupon['start_date']): ?>
                                <small>From: <?php echo format_date($coupon['start_date']); ?></small><br>
                                <?php endif; ?>
                                <?php if ($coupon['expiry_date']): ?>
                                <small>Until: <?php echo format_date($coupon['expiry_date']); ?></small>
                                <?php if ($is_expired): ?>
                                <span class="badge bg-danger">Expired</span>
                                <?php endif; ?>
                                <?php else: ?>
                                <small class="text-muted">No expiry</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $coupon['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($coupon['status']); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?php echo ADMIN_URL; ?>/coupons.php?edit=<?php echo $coupon['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?php echo ADMIN_URL; ?>/coupons.php?delete=<?php echo $coupon['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Delete this coupon?')" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (empty($coupons)): ?>
            <div class="text-center py-5">
                <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                <p class="text-muted">No coupons found</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
