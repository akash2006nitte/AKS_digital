<?php
/**
 * AKS Digital - Admin Order View
 */

require_once __DIR__ . '/../config.php';
require_admin();

$order_id = intval($_GET['id'] ?? 0);

if (!$order_id) {
    redirect(ADMIN_URL . '/orders.php');
}

// Get order details
$order = fetchOne("SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?", [$order_id]);

if (!$order) {
    $_SESSION['error_message'] = 'Order not found.';
    redirect(ADMIN_URL . '/orders.php');
}

// Get order items
$items = fetchAll("SELECT oi.*, p.slug 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?", [$order_id]);

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $order_status = sanitize($_POST['order_status'] ?? '');
        $payment_status = sanitize($_POST['payment_status'] ?? '');
        
        update("UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?",
            [$order_status, $payment_status, $order_id]
        );
        
        // Send notification to user
        $order_info = fetchOne("SELECT user_id, order_number FROM orders WHERE id = ?", [$order_id]);
        if ($order_info) {
            send_notification(
                $order_info['user_id'],
                'order_status',
                'Order Status Updated',
                'Your order #' . $order_info['order_number'] . ' has been updated. Status: ' . ucfirst($order_status) . ', Payment: ' . ucfirst($payment_status),
                BASE_URL . '/orders.php'
            );
        }
        
        // If order is completed and payment is completed, mark for download
        if ($order_status === 'completed' && $payment_status === 'completed') {
            $expiry_days = $settings['download_expiry_days'] ?? 30;
            $expiry_date = date('Y-m-d H:i:s', strtotime("+{$expiry_days} days"));
            update("UPDATE order_items SET download_expiry = ? WHERE order_id = ?", [$expiry_date, $order_id]);
        }
        
        log_activity('order_updated', 'order', $order_id);
        $_SESSION['success_message'] = 'Order updated successfully.';
        redirect(ADMIN_URL . '/order-view.php?id=' . $order_id);
    }
}

$page_title = 'Order #' . $order['order_number'];
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Order #<?php echo $order['order_number']; ?></h4>
        <p class="text-muted mb-0">Placed on <?php echo format_datetime($order['created_at']); ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>/invoice.php?order=<?php echo $order['order_number']; ?>" 
           target="_blank" class="btn btn-outline-primary">
            <i class="fas fa-file-invoice me-2"></i>View Invoice
        </a>
        <a href="<?php echo ADMIN_URL; ?>/orders.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Orders
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<div class="row">
    <!-- Order Details -->
    <div class="col-lg-8">
        <!-- Items -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Order Items</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Price</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Total</th>
                                <th>Downloads</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $item['slug']; ?>" 
                                       target="_blank" class="fw-bold text-decoration-none">
                                        <?php echo $item['product_name']; ?>
                                    </a>
                                </td>
                                <td class="text-center"><?php echo format_currency($item['product_price']); ?></td>
                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                <td class="text-end fw-bold"><?php echo format_currency($item['total_price']); ?></td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo $item['download_count']; ?> downloads
                                        <?php if ($item['download_expiry']): ?>
                                        <br>Expires: <?php echo format_date($item['download_expiry']); ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light">
                            <tr>
                                <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                <td class="text-end"><?php echo format_currency($order['total_amount']); ?></td>
                                <td></td>
                            </tr>
                            <?php if ($order['coupon_discount'] > 0): ?>
                            <tr>
                                <td colspan="3" class="text-end text-success">
                                    <strong>Discount (<?php echo $order['coupon_code']; ?>):</strong>
                                </td>
                                <td class="text-end text-success">-<?php echo format_currency($order['coupon_discount']); ?></td>
                                <td></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Tax:</strong></td>
                                <td class="text-end"><?php echo format_currency($order['tax_amount']); ?></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end"><strong class="fs-5">Total:</strong></td>
                                <td class="text-end"><strong class="fs-5 text-primary"><?php echo format_currency($order['final_amount']); ?></strong></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Billing Info -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Billing Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Name:</strong> <?php echo $order['billing_name'] ?? $order['user_name']; ?></p>
                        <p class="mb-1"><strong>Email:</strong> <?php echo $order['billing_email'] ?? $order['user_email']; ?></p>
                        <p class="mb-1"><strong>Phone:</strong> <?php echo $order['billing_phone'] ?? $order['user_phone'] ?? 'N/A'; ?></p>
                    </div>
                    <div class="col-md-6">
                        <?php if ($order['billing_address']): ?>
                        <p class="mb-1"><strong>Address:</strong></p>
                        <p class="text-muted"><?php echo nl2br($order['billing_address']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($order['notes']): ?>
                <hr>
                <p class="mb-1"><strong>Order Notes:</strong></p>
                <p class="text-muted"><?php echo nl2br($order['notes']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Order Status -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Order Status</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Order Status</label>
                        <select name="order_status" class="form-select">
                            <option value="pending" <?php echo $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $order['order_status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="completed" <?php echo $order['order_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="refunded" <?php echo $order['order_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Payment Status</label>
                        <select name="payment_status" class="form-select">
                            <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $order['payment_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="refunded" <?php echo $order['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="update_order" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Payment Info -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Payment Information</h5>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method'] ?? 'N/A'); ?></p>
                <p class="mb-1"><strong>Transaction ID:</strong> <?php echo $order['transaction_id'] ?? 'N/A'; ?></p>
                <?php if ($order['coupon_code']): ?>
                <p class="mb-1"><strong>Coupon Used:</strong> <span class="badge bg-success"><?php echo $order['coupon_code']; ?></span></p>
                <p class="mb-0"><strong>Discount:</strong> <?php echo format_currency($order['coupon_discount']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
