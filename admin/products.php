<?php
/**
 * AKS Digital - Admin Products Management
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Products';

// Handle delete
if (isset($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    
    // Check if product has orders
    $has_orders = fetchOne("SELECT COUNT(*) as count FROM order_items WHERE product_id = ?", [$product_id]);
    
    if ($has_orders['count'] > 0) {
        // Soft delete - just mark as inactive
        update("UPDATE products SET status = 'inactive' WHERE id = ?", [$product_id]);
        $_SESSION['success_message'] = 'Product has been deactivated (has existing orders).';
    } else {
        delete("DELETE FROM products WHERE id = ?", [$product_id]);
        $_SESSION['success_message'] = 'Product deleted successfully.';
    }
    
    log_activity('product_deleted', 'product', $product_id);
    redirect(ADMIN_URL . '/products.php');
}

// Filters
$search = sanitize($_GET['search'] ?? '');
$category_id = intval($_GET['category'] ?? 0);
$status = sanitize($_GET['status'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;

// Build query
$params = [];
$where = ["1=1"];

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($category_id) {
    $where[] = "p.category_id = ?";
    $params[] = $category_id;
}

if ($status) {
    $where[] = "p.status = ?";
    $params[] = $status;
}

$where_clause = implode(' AND ', $where);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM products p WHERE {$where_clause}";
$count_result = fetchOne($count_sql, $params);
$total_products = $count_result['total'];
$total_pages = ceil($total_products / $per_page);

// Get products
$offset = ($page - 1) * $per_page;
$sql = "SELECT p.*, c.name as category_name, 
    (SELECT COUNT(*) FROM order_items WHERE product_id = p.id) as sales_count
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE {$where_clause} 
    ORDER BY p.created_at DESC 
    LIMIT ? OFFSET ?";

$product_params = array_merge($params, [$per_page, $offset]);
$products = fetchAll($sql, $product_params);

// Get categories for filter
$categories = fetchAll("SELECT * FROM categories WHERE status = 'active' ORDER BY name");

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Products</h4>
    <a href="<?php echo ADMIN_URL; ?>/product-form.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add New Product
    </a>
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
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search products..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo $cat['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Sales</th>
                    <th>Status</th>
                    <th>Featured</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): 
                    $screenshots = json_decode($product['screenshots'] ?? '[]', true);
                    $image = $screenshots[0] ?? 'https://via.placeholder.com/50';
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="<?php echo $image; ?>" class="rounded" width="50" height="50" style="object-fit: cover;">
                            <div class="ms-3">
                                <span class="fw-bold"><?php echo truncate($product['name'], 40); ?></span>
                                <br><small class="text-muted">Slug: <?php echo $product['slug']; ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?php echo $product['category_name'] ?? '-'; ?></td>
                    <td>
                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                        <span class="text-decoration-line-through text-muted"><?php echo format_currency($product['price']); ?></span>
                        <br><span class="text-success fw-bold"><?php echo format_currency($product['sale_price']); ?></span>
                        <?php else: ?>
                        <span class="fw-bold"><?php echo format_currency($product['price']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge bg-info"><?php echo $product['sales_count']; ?> sales</span>
                    </td>
                    <td>
                        <span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'secondary'; ?>">
                            <?php echo ucfirst($product['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($product['featured']): ?>
                        <span class="badge bg-warning text-dark"><i class="fas fa-star"></i> Featured</span>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $product['slug']; ?>" 
                           class="btn btn-sm btn-outline-info me-1" target="_blank" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="<?php echo ADMIN_URL; ?>/product-form.php?id=<?php echo $product['id']; ?>" 
                           class="btn btn-sm btn-outline-primary me-1" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="<?php echo ADMIN_URL; ?>/products.php?delete=<?php echo $product['id']; ?>" 
                           class="btn btn-sm btn-outline-danger" 
                           onclick="return confirm('Are you sure you want to delete this product?')" title="Delete">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($products)): ?>
    <div class="text-center py-5">
        <i class="fas fa-box fa-3x text-muted mb-3"></i>
        <p class="text-muted">No products found</p>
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
