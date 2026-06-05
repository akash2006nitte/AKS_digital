<?php
/**
 * AKS Digital - Cart Page
 */

require_once __DIR__ . '/config.php';
require_auth();

// Handle add to cart from URL
if (isset($_GET['add'])) {
    $product_id = intval($_GET['add']);
    
    // Check if product exists and is active
    $product = fetchOne("SELECT id FROM products WHERE id = ? AND status = 'active'", [$product_id]);
    
    if ($product) {
        // Check if already in cart
        $existing = fetchOne("SELECT id FROM cart WHERE user_id = ? AND product_id = ?", [current_user_id(), $product_id]);
        
        if (!$existing) {
            insert("INSERT INTO cart (user_id, product_id) VALUES (?, ?)", [current_user_id(), $product_id]);
            $_SESSION['success_message'] = 'Product added to cart!';
        } else {
            $_SESSION['info_message'] = 'Product is already in your cart.';
        }
    }
    
    redirect(BASE_URL . '/cart.php');
}

// Handle remove from cart
if (isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);
    delete("DELETE FROM cart WHERE id = ? AND user_id = ?", [$cart_id, current_user_id()]);
    $_SESSION['success_message'] = 'Product removed from cart.';
    redirect(BASE_URL . '/cart.php');
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        foreach ($_POST['quantity'] ?? [] as $cart_id => $quantity) {
            $quantity = max(1, intval($quantity));
            update("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?", 
                [$quantity, $cart_id, current_user_id()]);
        }
        $_SESSION['success_message'] = 'Cart updated.';
    }
    redirect(BASE_URL . '/cart.php');
}

// Apply coupon
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $coupon_code = sanitize(strtoupper($_POST['coupon_code'] ?? ''));
        
        $coupon = fetchOne("SELECT * FROM coupons WHERE code = ? AND status = 'active' 
            AND (expiry_date IS NULL OR expiry_date >= CURDATE())
            AND (usage_limit IS NULL OR usage_count < usage_limit)", [$coupon_code]);
        
        if ($coupon) {
            $_SESSION['applied_coupon'] = $coupon;
            $_SESSION['success_message'] = 'Coupon applied successfully!';
        } else {
            $_SESSION['error_message'] = 'Invalid or expired coupon code.';
        }
    }
    redirect(BASE_URL . '/cart.php');
}

// Remove coupon
if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['applied_coupon']);
    $_SESSION['success_message'] = 'Coupon removed.';
    redirect(BASE_URL . '/cart.php');
}

// Get cart items
$cart_items = fetchAll("SELECT c.id as cart_id, c.quantity, p.*, cat.name as category_name 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    LEFT JOIN categories cat ON p.category_id = cat.id 
    WHERE c.user_id = ?", [current_user_id()]);

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += ($item['sale_price'] ?? $item['price']) * $item['quantity'];
}

// Apply coupon discount
$coupon_discount = 0;
if (isset($_SESSION['applied_coupon'])) {
    $coupon = $_SESSION['applied_coupon'];
    
    // Check minimum purchase
    if ($subtotal >= ($coupon['min_purchase'] ?? 0)) {
        if ($coupon['type'] === 'percentage') {
            $coupon_discount = ($subtotal * $coupon['value']) / 100;
            if ($coupon['max_discount'] && $coupon_discount > $coupon['max_discount']) {
                $coupon_discount = $coupon['max_discount'];
            }
        } else {
            $coupon_discount = $coupon['value'];
        }
    } else {
        unset($_SESSION['applied_coupon']);
        $_SESSION['error_message'] = 'Coupon minimum purchase requirement not met.';
    }
}

$discount_amount = $coupon_discount;
$tax_percentage = $settings['tax_percentage'] ?? 0;
$tax_amount = calculate_tax($subtotal - $discount_amount, $tax_percentage);
$total = $subtotal - $discount_amount + $tax_amount;

$page_title = 'Shopping Cart';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="fw-bold mb-4"><i class="fas fa-shopping-cart me-2"></i>Shopping Cart</h1>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <?php echo show_alert($_SESSION['success_message'], 'success'); ?>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <?php echo show_alert($_SESSION['error_message'], 'error'); ?>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['info_message'])): ?>
            <?php echo show_alert($_SESSION['info_message'], 'info'); ?>
            <?php unset($_SESSION['info_message']); ?>
        <?php endif; ?>
        
        <?php if (empty($cart_items)): ?>
        <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
                <i class="fas fa-shopping-cart fa-4x text-muted mb-4"></i>
                <h3 class="text-muted mb-3">Your cart is empty</h3>
                <p class="text-muted mb-4">Looks like you haven't added any products to your cart yet.</p>
                <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-compass me-2"></i>Browse Products
                </a>
            </div>
        </div>
        <?php else: ?>
        <form method="POST" action="">
            <?php echo csrf_field(); ?>
            <div class="row">
                <!-- Cart Items -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-0">
                            <!-- Desktop Table -->
                            <div class="d-none d-md-block">
                                <table class="table table-hover mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Product</th>
                                            <th class="text-center">Price</th>
                                            <th class="text-center" style="width: 120px;">Qty</th>
                                            <th class="text-end">Total</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cart_items as $item): 
                                            $item_price = $item['sale_price'] ?? $item['price'];
                                            $item_total = $item_price * $item['quantity'];
                                            $screenshots = json_decode($item['screenshots'] ?? '[]', true);
                                            $image = $screenshots[0] ?? 'https://images.unsplash.com/photo-1558655146-d09347e92766?w=100&h=100&fit=crop';
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?php echo $image; ?>" class="rounded" width="60" height="60" style="object-fit: cover;" alt="<?php echo $item['name']; ?>">
                                                    <div class="ms-3">
                                                        <h6 class="fw-bold mb-1"><?php echo truncate($item['name'], 40); ?></h6>
                                                        <small class="text-muted"><?php echo $item['category_name'] ?? 'General'; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center align-middle">
                                                <span class="price-tag"><?php echo format_currency($item_price); ?></span>
                                                <?php if ($item['sale_price'] && $item['sale_price'] < $item['price']): ?>
                                                <br><small class="original-price"><?php echo format_currency($item['price']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center align-middle">
                                                <input type="number" name="quantity[<?php echo $item['cart_id']; ?>]" 
                                                       class="form-control form-control-sm text-center" 
                                                       value="<?php echo $item['quantity']; ?>" min="1" max="99">
                                            </td>
                                            <td class="text-end align-middle">
                                                <span class="fw-bold"><?php echo format_currency($item_total); ?></span>
                                            </td>
                                            <td class="align-middle">
                                                <a href="<?php echo BASE_URL; ?>/cart.php?remove=<?php echo $item['cart_id']; ?>" 
                                                   class="btn btn-link text-danger" onclick="return confirm('Remove this item from cart?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Mobile List -->
                            <div class="d-md-none">
                                <?php foreach ($cart_items as $item): 
                                    $item_price = $item['sale_price'] ?? $item['price'];
                                    $item_total = $item_price * $item['quantity'];
                                    $screenshots = json_decode($item['screenshots'] ?? '[]', true);
                                    $image = $screenshots[0] ?? 'https://images.unsplash.com/photo-1558655146-d09347e92766?w=200&h=200&fit=crop';
                                ?>
                                <div class="p-3 border-bottom">
                                    <div class="d-flex">
                                        <img src="<?php echo $image; ?>" class="rounded" width="80" height="80" style="object-fit: cover;" alt="<?php echo $item['name']; ?>">
                                        <div class="ms-3 flex-grow-1">
                                            <h6 class="fw-bold mb-1"><?php echo truncate($item['name'], 35); ?></h6>
                                            <span class="price-tag"><?php echo format_currency($item_price); ?></span>
                                            <?php if ($item['sale_price'] && $item['sale_price'] < $item['price']): ?>
                                            <small class="original-price ms-1"><?php echo format_currency($item['price']); ?></small>
                                            <?php endif; ?>
                                            <div class="mt-2">
                                                <div class="input-group input-group-sm" style="max-width: 120px;">
                                                    <button type="button" class="btn btn-outline-secondary" onclick="this.parentNode.querySelector('input').stepDown()">
                                                        <i class="fas fa-minus"></i>
                                                    </button>
                                                    <input type="number" name="quantity[<?php echo $item['cart_id']; ?>]" 
                                                           class="form-control text-center" value="<?php echo $item['quantity']; ?>" min="1" max="99">
                                                    <button type="button" class="btn btn-outline-secondary" onclick="this.parentNode.querySelector('input').stepUp()">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ms-2 text-end">
                                            <a href="<?php echo BASE_URL; ?>/cart.php?remove=<?php echo $item['cart_id']; ?>" 
                                               class="btn btn-link text-danger p-0" onclick="return confirm('Remove this item from cart?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <p class="fw-bold mt-2 mb-0"><?php echo format_currency($item_total); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-light">
                            <div class="d-flex justify-content-between">
                                <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-outline-primary">
                                    <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                                </a>
                                <button type="submit" name="update_cart" class="btn btn-primary">
                                    <i class="fas fa-sync-alt me-2"></i>Update Cart
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Order Summary -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="fw-bold mb-4">Order Summary</h5>
                            
                            <!-- Coupon -->
                            <?php if (isset($_SESSION['applied_coupon'])): ?>
                            <div class="alert alert-success">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-tag me-2"></i>
                                        <strong><?php echo $_SESSION['applied_coupon']['code']; ?></strong>
                                        <p class="mb-0 small">Coupon applied</p>
                                    </div>
                                    <a href="<?php echo BASE_URL; ?>/cart.php?remove_coupon=1" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="mb-4">
                                <label class="form-label small text-muted">Have a coupon?</label>
                                <div class="input-group">
                                    <input type="text" name="coupon_code" form="couponForm" class="form-control" placeholder="Enter code" style="text-transform: uppercase;">
                                    <button type="submit" name="apply_coupon" form="couponForm" class="btn btn-outline-primary">Apply</button>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Totals -->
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
                            
                            <a href="<?php echo BASE_URL; ?>/checkout.php" class="btn btn-success btn-lg w-100">
                                <i class="fas fa-lock me-2"></i>Proceed to Checkout
                            </a>
                        </div>
                    </div>
                    
                    <!-- Trust Badges -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="text-center">
                                <i class="fas fa-shield-alt text-success fa-2x mb-2"></i>
                                <p class="small text-muted mb-0">Secure Checkout</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        
        <!-- Hidden form for coupon -->
        <form method="POST" action="" id="couponForm" class="d-none">
            <?php echo csrf_field(); ?>
        </form>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
