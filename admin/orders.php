<?php
/**
 * AKS Digital - Admin Orders Management
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Orders';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $order_id = intval($_POST['order_id'] ?? 0);
        $order_status = sanitize($_POST['order_status'] ?? '');
        $payment_status = sanitize($_POST['payment_status'] ?? '');
        
        update("UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?",
            [$order_status, $payment_status, $order_id]
        );
        
        log_activity('order_updated', 'order', $order_id, "Status: {$order_status}, Payment: {$payment_status}");
        $_SESSION['success_message'] = 'Order updated successfully.';
        redirect(ADMIN_URL . '/orders.php');
    }
}

// Filters
$status_filter = sanitize($_GET['status'] ?? '');
$payment_filter = sanitize($_GET['payment'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 15;

// Build query
$params = [];
$where = ["1=1"];

if ($status_filter) {
    $where[] = "o.order_status = ?";
    $params[] = $status_filter;
}

if ($payment_filter) {
    $where[] = "o.payment_status = ?";
    $params[] = $payment_filter;
}

if ($search) {
    $where[] = "(o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_clause = implode(' AND ', $where);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM orders o JOIN users u ON o.user_id = u.id WHERE {$where_clause}";
$count_result = fetchOne($count_sql, $params);
$total_orders = $count_result['total'];
$total_pages = ceil($total_orders / $per_page);

// Get orders
$offset = ($page - 1) * $per_page;
$sql = "SELECT o.*, u.name as user_name, u.email as user_email,
    (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE {$where_clause} 
    ORDER BY o.created_at DESC 
    LIMIT ? OFFSET ?";

$order_params = array_merge($params, [$per_page, $offset]);
$orders = fetchAll($sql, $order_params);

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Orders</h4>
    <div class="d-flex gap-2">
        <a href="<?php echo ADMIN_URL; ?>/orders.php?status=pending" class="btn btn-warning">
            <i class="fas fa-clock me-2"></i>Pending
        </a>
        <a href="<?php echo ADMIN_URL; ?>/orders.php?payment=completed" class="btn btn-success">
            <i class="fas fa-check me-2"></i>Paid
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

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search orders..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="refunded" <?php echo $status_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="payment" class="form-select">
                    <option value="">All Payment</option>
                    <option value="pending" <?php echo $payment_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="completed" <?php echo $payment_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="failed" <?php echo $payment_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                    <option value="refunded" <?php echo $payment_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Filter
                </button>
            </div>
            <div class="col-md-2">
                <a href="<?php echo ADMIN_URL; ?>/orders.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-times me-2"></i>Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Orders Table -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Order Status</th>
                    <th>Payment</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td>
                        <span class="fw-bold">#<?php echo $order['order_number']; ?></span>
                    </td>
                    <td>
                        <span class="fw-bold"><?php echo $order['user_name']; ?></span>
                        <br><small class="text-muted"><?php echo $order['user_email']; ?></small>
                    </td>
                    <td>
                        <span class="badge bg-info"><?php echo $order['item_count']; ?> items</span>
                    </td>
                    <td>
                        <span class="fw-bold"><?php echo format_currency($order['final_amount']); ?></span>
                        <?php if ($order['coupon_code']): ?>
                        <br><small class="text-success"><?php echo $order['coupon_code']; ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge bg-<?php 
                            echo $order['order_status'] === 'completed' ? 'success' : 
                                ($order['order_status'] === 'pending' ? 'warning' : 
                                ($order['order_status'] === 'cancelled' ? 'danger' : 
                                ($order['order_status'] === 'refunded' ? 'secondary' : 'info'))); 
                        ?>">
                            <?php echo ucfirst($order['order_status']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-<?php 
                            echo $order['payment_status'] === 'completed' ? 'success' : 
                                ($order['payment_status'] === 'pending' ? 'warning' : 
                                ($order['payment_status'] === 'failed' ? 'danger' : 'secondary')); 
                        ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php echo format_datetime($order['created_at']); ?>
                    </td>
                    <td class="text-end">
                        <a href="<?php echo ADMIN_URL; ?>/order-view.php?id=<?php echo $order['id']; ?>" 
                           class="btn btn-sm btn-outline-primary" title="View Details">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($orders)): ?>
    <div class="text-center py-5">
        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
        <p class="text-muted">No orders found</p>
    </div>
    <?php endif; ?>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="card-footer bg-light">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mb-0">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
