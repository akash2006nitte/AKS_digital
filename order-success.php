<?php
/**
 * AKS Digital - Order Success Page
 */

require_once __DIR__ . '/config.php';
require_auth();

// Get last order
$order_id = $_SESSION['last_order_id'] ?? 0;
$order = fetchOne("SELECT * FROM orders WHERE id = ? AND user_id = ?", [$order_id, current_user_id()]);

if (!$order) {
    redirect(BASE_URL . '/orders.php');
}

// Get order items
$order_items = fetchAll("SELECT oi.*, p.slug 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?", [$order_id]);

$page_title = 'Order Success';
include __DIR__ . '/includes/header.php';

// Clear last order ID
unset($_SESSION['last_order_id']);
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-0 shadow-lg">
                    <div class="card-body text-center p-5">
                        <div class="mb-4">
                            <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                                <i class="fas fa-check fa-4x text-success"></i>
                            </div>
                        </div>
                        
                        <h2 class="fw-bold mb-3">Order Placed Successfully!</h2>
                        <p class="text-muted mb-4">Thank you for your purchase. Your order has been confirmed.</p>
                        
                        <div class="alert alert-light border mb-4">
                            <h5 class="fw-bold mb-2">Order #<?php echo $order['order_number']; ?></h5>
                            <p class="mb-0">Placed on <?php echo format_datetime($order['created_at']); ?></p>
                        </div>
                        
                        <div class="text-start mb-4">
                            <h6 class="fw-bold mb-3">Order Summary</h6>
                            <?php foreach ($order_items as $item): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span><?php echo $item['product_name']; ?> x <?php echo $item['quantity']; ?></span>
                                <span><?php echo format_currency($item['total_price']); ?></span>
                            </div>
                            <?php endforeach; ?>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total</span>
                                <span><?php echo format_currency($order['final_amount']); ?></span>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3 justify-content-center flex-wrap">
                            <a href="<?php echo BASE_URL; ?>/orders.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-box me-2"></i>View My Orders
                            </a>
                            <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
