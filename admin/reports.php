<?php
/**
 * AKS Digital - Admin Reports & Analytics
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Reports & Analytics';

// Get date range
$range = sanitize($_GET['range'] ?? '30');
$start_date = date('Y-m-d', strtotime("-{$range} days"));
$end_date = date('Y-m-d');

// Sales summary
$total_sales = fetchOne("SELECT COUNT(*) as count, SUM(final_amount) as revenue 
    FROM orders 
    WHERE created_at >= ? AND payment_status = 'completed'", [$start_date . ' 00:00:00']);

// Orders by status
$orders_by_status = fetchAll("SELECT order_status, COUNT(*) as count 
    FROM orders 
    WHERE created_at >= ? 
    GROUP BY order_status", [$start_date . ' 00:00:00']);

// Top selling products
$top_products = fetchAll("SELECT p.name, p.slug, COUNT(oi.id) as sales_count, SUM(oi.total_price) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.created_at >= ? AND o.payment_status = 'completed'
    GROUP BY p.id
    ORDER BY sales_count DESC
    LIMIT 10", [$start_date . ' 00:00:00']);

// Daily sales data
$daily_sales = fetchAll("SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(final_amount) as revenue
    FROM orders
    WHERE created_at >= ? AND payment_status = 'completed'
    GROUP BY DATE(created_at)
    ORDER BY date", [$start_date . ' 00:00:00']);

// New users
$new_users = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND created_at >= ?", [$start_date . ' 00:00:00']);

// Revenue by category
$category_revenue = fetchAll("SELECT c.name, SUM(oi.total_price) as revenue, COUNT(oi.id) as sales
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.created_at >= ? AND o.payment_status = 'completed'
    GROUP BY c.id
    ORDER BY revenue DESC", [$start_date . ' 00:00:00']);

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Reports & Analytics</h4>
    <form method="GET" action="" class="d-flex gap-2">
        <select name="range" class="form-select" onchange="this.form.submit()">
            <option value="7" <?php echo $range === '7' ? 'selected' : ''; ?>>Last 7 Days</option>
            <option value="30" <?php echo $range === '30' ? 'selected' : ''; ?>>Last 30 Days</option>
            <option value="90" <?php echo $range === '90' ? 'selected' : ''; ?>>Last 3 Months</option>
            <option value="365" <?php echo $range === '365' ? 'selected' : ''; ?>>Last Year</option>
        </select>
    </form>
</div>

<!-- Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card bg-primary text-white">
            <div class="card-body">
                <h6 class="text-white-50">Total Revenue</h6>
                <h3 class="fw-bold mb-0"><?php echo format_currency($total_sales['revenue'] ?? 0); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-success text-white">
            <div class="card-body">
                <h6 class="text-white-50">Total Orders</h6>
                <h3 class="fw-bold mb-0"><?php echo number_format($total_sales['count'] ?? 0); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-info text-white">
            <div class="card-body">
                <h6 class="text-white-50">Average Order</h6>
                <h3 class="fw-bold mb-0">
                    <?php 
                    $avg = ($total_sales['count'] ?? 0) > 0 ? ($total_sales['revenue'] / $total_sales['count']) : 0;
                    echo format_currency($avg);
                    ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-warning text-dark">
            <div class="card-body">
                <h6 class="text-dark-50">New Users</h6>
                <h3 class="fw-bold mb-0"><?php echo number_format($new_users['count'] ?? 0); ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Sales Chart -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Revenue Trend</h5>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Order Status -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Orders by Status</h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-2">
    <!-- Top Products -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Top Selling Products</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Sales</th>
                                <th class="text-end">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_products as $product): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $product['slug']; ?>" 
                                       target="_blank" class="fw-bold text-decoration-none">
                                        <?php echo truncate($product['name'], 40); ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info"><?php echo $product['sales_count']; ?></span>
                                </td>
                                <td class="text-end"><?php echo format_currency($product['revenue']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($top_products)): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No sales data available</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Revenue by Category -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Revenue by Category</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="200"></canvas>
                <div class="table-responsive mt-3">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <?php foreach ($category_revenue as $cat): ?>
                            <tr>
                                <td><?php echo $cat['name']; ?></td>
                                <td class="text-end"><?php echo format_currency($cat['revenue']); ?></td>
                                <td class="text-end"><span class="badge bg-primary"><?php echo $cat['sales']; ?> sales</span></td>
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
// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($d) { return date('M d', strtotime($d['date'])); }, $daily_sales)); ?>,
        datasets: [{
            label: 'Revenue',
            data: <?php echo json_encode(array_map(function($d) { return $d['revenue']; }, $daily_sales)); ?>,
            borderColor: '#3b71ca',
            backgroundColor: 'rgba(59, 113, 202, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '<?php echo $settings['currency_symbol'] ?? '₹'; ?>' + value;
                    }
                }
            }
        }
    }
});

// Status Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map(function($s) { return ucfirst($s['order_status']); }, $orders_by_status)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_map(function($s) { return $s['count']; }, $orders_by_status)); ?>,
            backgroundColor: ['#14a44d', '#e4a11b', '#dc4c64', '#54b4d3', '#9fa6b2']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Category Chart
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
new Chart(categoryCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map(function($c) { return $c['name']; }, array_slice($category_revenue, 0, 5))); ?>,
        datasets: [{
            label: 'Revenue',
            data: <?php echo json_encode(array_map(function($c) { return $c['revenue']; }, array_slice($category_revenue, 0, 5))); ?>,
            backgroundColor: '#3b71ca'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '<?php echo $settings['currency_symbol'] ?? '₹'; ?>' + value;
                    }
                }
            }
        }
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
