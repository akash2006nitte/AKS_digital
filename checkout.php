<?php
/**
 * AKS Digital - Checkout Page
 */

require_once __DIR__ . '/config.php';
require_auth();

// Get cart items
$cart_items = fetchAll("SELECT c.id as cart_id, c.quantity, p.* 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?", [current_user_id()]);

if (empty($cart_items)) {
    $_SESSION['info_message'] = 'Your cart is empty.';
    redirect(BASE_URL . '/products.php');
}

// Get user details
$user = current_user();

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += ($item['sale_price'] ?? $item['price']) * $item['quantity'];
}

// Apply coupon discount if exists
$discount_amount = 0;
if (isset($_SESSION['applied_coupon'])) {
    $coupon = $_SESSION['applied_coupon'];
    if ($subtotal >= ($coupon['min_purchase'] ?? 0)) {
        if ($coupon['type'] === 'percentage') {
            $discount_amount = ($subtotal * $coupon['value']) / 100;
            if ($coupon['max_discount'] && $discount_amount > $coupon['max_discount']) {
                $discount_amount = $coupon['max_discount'];
            }
        } else {
            $discount_amount = min($coupon['value'], $subtotal);
        }
    }
}

$tax_percentage = $settings['tax_percentage'] ?? 0;
$tax_amount = calculate_tax($subtotal - $discount_amount, $tax_percentage);
$total = $subtotal - $discount_amount + $tax_amount;

// Get payment gateway settings
$payment_gateway = $settings['payment_gateway'] ?? 'razorpay';

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Get billing details
        $billing_name = sanitize($_POST['billing_name'] ?? $user['name']);
        $billing_email = sanitize($_POST['billing_email'] ?? $user['email']);
        $billing_phone = sanitize($_POST['billing_phone'] ?? $user['phone']);
        $billing_address = sanitize($_POST['billing_address'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        // Create order
        $order_number = generate_order_number();
        $coupon_code = isset($_SESSION['applied_coupon']) ? $_SESSION['applied_coupon']['code'] : null;
        
        try {
            beginTransaction();
            
            // Insert order
            $order_id = insert("INSERT INTO orders 
                (order_number, user_id, total_amount, discount_amount, tax_amount, final_amount, 
                 coupon_code, coupon_discount, billing_name, billing_email, billing_phone, billing_address, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$order_number, current_user_id(), $subtotal, $discount_amount, $tax_amount, $total,
                 $coupon_code, $discount_amount, $billing_name, $billing_email, $billing_phone, $billing_address, $notes]
            );
            
            // Insert order items
            foreach ($cart_items as $item) {
                $item_price = $item['sale_price'] ?? $item['price'];
                $item_total = $item_price * $item['quantity'];
                
                insert("INSERT INTO order_items 
                    (order_id, product_id, product_name, product_price, quantity, total_price) 
                    VALUES (?, ?, ?, ?, ?, ?)",
                    [$order_id, $item['id'], $item['name'], $item_price, $item['quantity'], $item_total]
                );
            }
            
            // Clear cart
            delete("DELETE FROM cart WHERE user_id = ?", [current_user_id()]);
            
            // Update coupon usage if applied
            if (isset($_SESSION['applied_coupon'])) {
                update("UPDATE coupons SET usage_count = usage_count + 1 WHERE code = ?", [$coupon_code]);
                unset($_SESSION['applied_coupon']);
            }
            
            commit();
            
            // Log activity
            log_activity('order_created', 'order', $order_id, "Order #{$order_number} created");
            
            // For now, simulate payment success (integrate actual payment gateway here)
            // Redirect to order success page
            $_SESSION['success_message'] = 'Order placed successfully!';
            $_SESSION['last_order_id'] = $order_id;
            redirect(BASE_URL . '/order-success.php');
            
        } catch (Exception $e) {
            rollback();
            error_log("Checkout error: " . $e->getMessage());
            $error = 'Failed to process order. Please try again.';
        }
    }
}

$page_title = 'Checkout';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="fw-bold mb-4"><i class="fas fa-credit-card me-2"></i>Checkout</h1>
        
        <?php if (isset($error)): ?>
            <?php echo show_alert($error, 'error'); ?>
        <?php endif; ?>
        
        <form method="POST" action="">
            <?php echo csrf_field(); ?>
            <div class="row">
                <!-- Billing Details -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="fw-bold mb-4"><i class="fas fa-user me-2"></i>Billing Details</h5>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="billing_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="billing_email" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="billing_phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Address</label>
                                    <input type="text" name="billing_address" class="form-control" 
                                           placeholder="Street, City, State, ZIP">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Order Notes (Optional)</label>
                                <textarea name="notes" class="form-control" rows="3" 
                                          placeholder="Any special instructions..."></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="fw-bold mb-4"><i class="fas fa-lock me-2"></i>Payment Method</h5>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                This is a demo checkout. In production, this would integrate with 
                                <strong><?php echo ucfirst($payment_gateway); ?></strong> or other payment gateways.
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="card" value="card" checked>
                                <label class="form-check-label" for="card">
                                    <i class="fas fa-credit-card me-2"></i>Credit/Debit Card
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="upi" value="upi">
                                <label class="form-check-label" for="upi">
                                    <i class="fas fa-mobile-alt me-2"></i>UPI Payment
                                </label>
                            </div>
                            
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                                <label class="form-check-label" for="paypal">
                                    <i class="fab fa-paypal me-2"></i>PayPal
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Order Summary -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm sticky-top" style="top: 100px;">
                        <div class="card-body">
                            <h5 class="fw-bold mb-4">Order Summary</h5>
                            
                            <!-- Items -->
                            <div class="mb-3">
                                <?php foreach ($cart_items as $item): 
                                    $item_price = $item['sale_price'] ?? $item['price'];
                                ?>
                                <div class="d-flex justify-content-between mb-2 small">
                                    <span><?php echo truncate($item['name'], 30); ?> x <?php echo $item['quantity']; ?></span>
                                    <span><?php echo format_currency($item_price * $item['quantity']); ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Subtotal</span>
                                <span><?php echo format_currency($subtotal); ?></span>
                            </div>
                            
                            <?php if ($discount_amount > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-success">Discount</span>
                                <span class="text-success">-<?php echo format_currency($discount_amount); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Tax (<?php echo $tax_percentage; ?>%)</span>
                                <span><?php echo format_currency($tax_amount); ?></span>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between mb-4">
                                <span class="fw-bold fs-5">Total</span>
                                <span class="fw-bold fs-5 text-primary"><?php echo format_currency($total); ?></span>
                            </div>
                            
                            <button type="submit" class="btn btn-success btn-lg w-100">
                                <i class="fas fa-lock me-2"></i>Place Order
                            </button>
                            
                            <div class="text-center mt-3">
                                <small class="text-muted">
                                    <i class="fas fa-shield-alt me-1"></i>Secure Checkout
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
