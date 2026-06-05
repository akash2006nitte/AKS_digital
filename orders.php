<?php
/**
 * AKS Digital - Orders Page
 */

require_once __DIR__ . '/config.php';
require_auth();

$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;

// Get user's orders
$offset = ($page - 1) * $per_page;
$orders = fetchAll("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
    [current_user_id(), $per_page, $offset]);

$total_orders = fetchOne("SELECT COUNT(*) as total FROM orders WHERE user_id = ?", [current_user_id()]);
$total_pages = ceil($total_orders['total'] / $per_page);

$page_title = 'My Orders';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="fw-bold mb-4"><i class="fas fa-box me-2"></i>My Orders</h1>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <?php echo show_alert($_SESSION['success_message'], 'success'); ?>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (empty($orders)): ?>
        <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
                <i class="fas fa-box-open fa-4x text-muted mb-4"></i>
                <h3 class="text-muted mb-3">No orders yet</h3>
                <p class="text-muted mb-4">You haven't placed any orders yet. Start shopping!</p>
                <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-compass me-2"></i>Browse Products
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="row">
            <div class="col-12">
                <?php foreach ($orders as $order): 
                    $items = fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);
                    
                    $status_badges = [
                        'pending' => 'warning',
                        'processing' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'refunded' => 'secondary'
                    ];
                    $status_badge = $status_badges[$order['order_status']] ?? 'secondary';
                    
                    $payment_badges = [
                        'pending' => 'warning',
                        'completed' => 'success',
                        'failed' => 'danger',
                        'refunded' => 'secondary'
                    ];
                    $payment_badge = $payment_badges[$order['payment_status']] ?? 'secondary';
                ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <span class="fw-bold">Order #<?php echo $order['order_number']; ?></span>
                            <span class="text-muted ms-3"><i class="far fa-calendar-alt me-1"></i><?php echo format_datetime($order['created_at']); ?></span>
                        </div>
                        <div class="mt-2 mt-sm-0">
                            <span class="badge bg-<?php echo $status_badge; ?> me-2">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                            <span class="badge bg-<?php echo $payment_badge; ?>">
                                Payment: <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Order Items -->
                        <?php foreach ($items as $item): 
                            $download_expired = false;
                            if ($item['download_expiry'] && strtotime($item['download_expiry']) < time()) {
                                $download_expired = true;
                            }
                            $download_limit_reached = $item['download_limit'] > 0 && $item['download_count'] >= $item['download_limit'];
                            $can_download = !$download_expired && !$download_limit_reached && $order['order_status'] === 'completed';
                        ?>
                        <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 rounded p-2 me-3">
                                    <i class="fas fa-file-download text-primary fa-lg"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-1"><?php echo $item['product_name']; ?></h6>
                                    <small class="text-muted">
                                        Qty: <?php echo $item['quantity']; ?> | 
                                        <?php echo format_currency($item['total_price']); ?>
                                        <?php if ($item['download_count'] > 0): ?>
                                        | Downloads: <?php echo $item['download_count']; ?>/<?php echo $item['download_limit'] ?: '∞'; ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>
                            <div>
                                <?php if ($can_download): ?>
                                <a href="<?php echo BASE_URL; ?>/download.php?item=<?php echo $item['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-download me-1"></i>Download
                                </a>
                                <?php elseif ($order['order_status'] !== 'completed'): ?>
                                <button class="btn btn-secondary btn-sm" disabled>
                                    <i class="fas fa-clock me-1"></i>Processing
                                </button>
                                <?php elseif ($download_limit_reached): ?>
                                <button class="btn btn-warning btn-sm" disabled>
                                    <i class="fas fa-exclamation-triangle me-1"></i>Limit Reached
                                </button>
                                <?php elseif ($download_expired): ?>
                                <button class="btn btn-danger btn-sm" disabled>
                                    <i class="fas fa-clock me-1"></i>Expired
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Order Summary -->
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Billing Details:</strong></p>
                                <p class="text-muted small mb-0"><?php echo $order['billing_name']; ?></p>
                                <p class="text-muted small mb-0"><?php echo $order['billing_email']; ?></p>
                                <?php if ($order['billing_phone']): ?>
                                <p class="text-muted small mb-0"><?php echo $order['billing_phone']; ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="mb-1">Total: <span class="fw-bold fs-5 text-primary"><?php echo format_currency($order['final_amount']); ?></span></p>
                                <?php if ($order['coupon_code']): ?>
                                <small class="text-success"><i class="fas fa-tag me-1"></i>Coupon: <?php echo $order['coupon_code']; ?> (-<?php echo format_currency($order['coupon_discount']); ?>)</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">
                                Transaction ID: <?php echo $order['transaction_id'] ?? 'N/A'; ?>
                            </span>
                            <a href="<?php echo BASE_URL; ?>/invoice.php?order=<?php echo $order['order_number']; ?>" 
                               class="btn btn-outline-primary btn-sm" target="_blank">
                                <i class="fas fa-file-invoice me-1"></i>Download Invoice
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
