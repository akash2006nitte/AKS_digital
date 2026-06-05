<?php
/**
 * AKS Digital - Admin Dashboard
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Dashboard';

// Get statistics
$today_revenue_result = fetchOne("SELECT SUM(final_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'completed'");
$today_revenue = $today_revenue_result['total'] ?? 0;

$month_revenue_result = fetchOne("SELECT SUM(final_amount) as total FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND payment_status = 'completed'");
$month_revenue = $month_revenue_result['total'] ?? 0;

$total_orders_result = fetchOne("SELECT COUNT(*) as total FROM orders");
$total_orders = $total_orders_result['total'] ?? 0;

$total_products_result = fetchOne("SELECT COUNT(*) as total FROM products");
$total_products = $total_products_result['total'] ?? 0;

$total_users_result = fetchOne("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$total_users = $total_users_result['total'] ?? 0;

$pending_orders_result = fetchOne("SELECT COUNT(*) as total FROM orders WHERE order_status = 'pending'");
$pending_orders = 0;

// Recent orders
$recent_orders = fetchAll("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");

// Recent users
$recent_users = fetchAll("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5");

// Sales chart data (last 7 days)
$sales_data = fetchAll("SELECT DATE(created_at) as date, SUM(final_amount) as total, COUNT(*) as count 
    FROM orders 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
    AND payment_status = 'completed'
    GROUP BY DATE(created_at) 
    ORDER BY date");

include __DIR__ . '/includes/header.php';
?>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-white-50 mb-2">Today's Revenue</h6>
                        <h4 class="fw-bold mb-0"><?php echo number_format(intval($today_revenue)); ?></h4>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-dollar-sign fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-white-50 mb-2">Monthly Revenue</h6>
                        <h4 class="fw-bold mb-0"><?php echo number_format(intval($month_revenue)); ?></h4>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-chart-line fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-white-50 mb-2">Total Orders</h6>
                        <h4 class="fw-bold mb-0"><?php echo number_format(intval($total_orders)); ?></h4>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-shopping-cart fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-muted mb-2">Total Products</h6>
                        <h4 class="fw-bold mb-0 text-primary"><?php echo number_format(intval($total_products)); ?></h4>
                    </div>
                    <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-box text-primary fa-lg"></i>
                    </div>
                </div>
                <a href="<?php echo ADMIN_URL; ?>/products.php" class="small text-decoration-none">Manage products <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-muted mb-2">Total Users</h6>
                        <h4 class="fw-bold mb-0 text-success"><?php echo number_format(intval($total_users)); ?></h4>
                    </div>
                    <div class="bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-users text-success fa-lg"></i>
                    </div>
                </div>
                <a href="<?php echo ADMIN_URL; ?>/users.php" class="small text-decoration-none">Manage users <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
</div>

<!-- Charts & Tables -->
<div class="row g-4">
    <!-- Sales Chart -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-chart-bar me-2"></i>Last 7 Days Sales</h5>
                <a href="<?php echo ADMIN_URL; ?>/reports.php" class="btn btn-sm btn-outline-primary">View Reports</a>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?php echo ADMIN_URL; ?>/product-form.php" class="btn btn-outline-primary">
                        <i class="fas fa-plus me-2"></i>Add New Product
                    </a>
                    <a href="<?php echo ADMIN_URL; ?>/categories.php" class="btn btn-outline-success">
                        <i class="fas fa-tags me-2"></i>Manage Categories
                    </a>
                    <a href="<?php echo ADMIN_URL; ?>/coupon-form.php" class="btn btn-outline-warning">
                        <i class="fas fa-ticket-alt me-2"></i>Create Coupon
                    </a>
                    <a href="<?php echo ADMIN_URL; ?>/orders.php" class="btn btn-outline-info">
                        <i class="fas fa-list me-2"></i>View All Orders
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders & Users -->
<div class="row g-4 mt-2">
    <!-- Recent Orders -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-shopping-cart me-2"></i>Recent Orders</h5>
                <a href="<?php echo ADMIN_URL; ?>/orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo ADMIN_URL; ?>/order-view.php?id=<?php echo $order['id']; ?>" class="fw-bold text-decoration-none">
                                        #<?php echo $order['order_number']; ?>
                                    </a>
                                    <br><small class="text-muted"><?php echo format_date($order['created_at']); ?></small>
                                </td>
                                <td><?php echo $order['user_name']; ?></td>
                                <td><?php echo format_currency($order['final_amount']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $order['order_status'] === 'completed' ? 'success' : 
                                            ($order['order_status'] === 'pending' ? 'warning' : 
                                            ($order['order_status'] === 'cancelled' ? 'danger' : 'info')); 
                                    ?>">
                                        <?php echo ucfirst($order['order_status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Users -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-users me-2"></i>Recent Users</h5>
                <a href="<?php echo ADMIN_URL; ?>/users.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Joined</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <span class="fw-bold"><?php echo $user['name']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo format_date($user['created_at']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Sales Chart
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($d) { return date('M d', strtotime($d['date'])); }, $sales_data)); ?>,
        datasets: [{
            label: 'Revenue',
            data: <?php echo json_encode(array_map(function($d) { return $d['total']; }, $sales_data)); ?>,
            borderColor: '#3b71ca',
            backgroundColor: 'rgba(59, 113, 202, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Orders',
            data: <?php echo json_encode(array_map(function($d) { return $d['count']; }, $sales_data)); ?>,
            borderColor: '#14a44d',
            backgroundColor: 'transparent',
            tension: 0.4,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '<?php echo $settings['currency_symbol'] ?? '₹'; ?>' + value;
                    }
                }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                beginAtZero: true,
                grid: {
                    drawOnChartArea: false,
                },
            }
        }
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
