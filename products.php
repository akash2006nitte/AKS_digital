<?php
/**
 * AKS Digital - Products Listing Page
 */

require_once __DIR__ . '/config.php';

// Get filter parameters
$category_slug = $_GET['category'] ?? '';
$search = sanitize($_GET['search'] ?? '');
$sort = sanitize($_GET['sort'] ?? 'newest');
$min_price = floatval($_GET['min_price'] ?? 0);
$max_price = floatval($_GET['max_price'] ?? 0);
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;

// Build query
$params = [];
$where = ["p.status = 'active'"];

if ($category_slug) {
    $where[] = "c.slug = ?";
    $params[] = $category_slug;
}

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.short_description LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($min_price > 0) {
    $where[] = "COALESCE(p.sale_price, p.price) >= ?";
    $params[] = $min_price;
}

if ($max_price > 0) {
    $where[] = "COALESCE(p.sale_price, p.price) <= ?";
    $params[] = $max_price;
}

$where_clause = implode(' AND ', $where);

// Sort options
$sort_options = [
    'newest' => 'p.created_at DESC',
    'oldest' => 'p.created_at ASC',
    'price_low' => 'COALESCE(p.sale_price, p.price) ASC',
    'price_high' => 'COALESCE(p.sale_price, p.price) DESC',
    'popular' => 'p.popular DESC, p.created_at DESC',
    'name_asc' => 'p.name ASC'
];

$order_by = $sort_options[$sort] ?? $sort_options['newest'];

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE {$where_clause}";
$count_result = fetchOne($count_sql, $params);
$total_products = $count_result['total'];
$total_pages = ceil($total_products / $per_page);

// Get products
$offset = ($page - 1) * $per_page;
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE {$where_clause} 
        ORDER BY {$order_by} 
        LIMIT ? OFFSET ?";

$product_params = array_merge($params, [$per_page, $offset]);
$products = fetchAll($sql, $product_params);

// Get categories for filter
$categories = fetchAll("SELECT * FROM categories WHERE status = 'active' ORDER BY sort_order");

// Get selected category name
$selected_category = null;
if ($category_slug) {
    $selected_category = fetchOne("SELECT * FROM categories WHERE slug = ?", [$category_slug]);
}

$page_title = $selected_category ? $selected_category['name'] : 'Products';
include __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section class="bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="fw-bold mb-2"><?php echo $selected_category ? $selected_category['name'] : 'All Products'; ?></h1>
                <p class="mb-0 opacity-75">
                    <?php echo $selected_category ? $selected_category['description'] : 'Discover our collection of premium digital products'; ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <span class="badge bg-white text-primary p-2"><?php echo $total_products; ?> Products</span>
            </div>
        </div>
    </div>
</section>

<!-- Products Section -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Sidebar Filters (Desktop) -->
            <div class="col-lg-3 d-none d-lg-block">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3"><i class="fas fa-filter me-2"></i>Filters</h5>
                        
                        <!-- Search -->
                        <form method="GET" action="">
                            <div class="form-outline mb-3" data-mdb-input-init>
                                <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search products...">
                            </div>
                            
                            <!-- Category Filter -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Category</label>
                                <select name="category" class="form-select">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['slug']; ?>" <?php echo $category_slug === $cat['slug'] ? 'selected' : ''; ?>>
                                        <?php echo $cat['name']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Price Filter -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Price Range</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="min_price" class="form-control" placeholder="Min" value="<?php echo $min_price ?: ''; ?>">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="max_price" class="form-control" placeholder="Max" value="<?php echo $max_price ?: ''; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Sort -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Sort By</label>
                                <select name="sort" class="form-select">
                                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                    <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>Apply Filters
                            </button>
                            
                            <?php if ($search || $category_slug || $min_price || $max_price || $sort !== 'newest'): ?>
                            <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Mobile Filters -->
            <div class="col-12 d-lg-none mb-4">
                <button class="btn btn-primary w-100" type="button" data-mdb-toggle="collapse" data-mdb-target="#mobileFilters">
                    <i class="fas fa-filter me-2"></i>Filters & Search
                </button>
                <div class="collapse mt-3" id="mobileFilters">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <form method="GET" action="">
                                <div class="form-outline mb-3" data-mdb-input-init>
                                    <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search products...">
                                </div>
                                
                                <select name="category" class="form-select mb-3">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['slug']; ?>" <?php echo $category_slug === $cat['slug'] ? 'selected' : ''; ?>>
                                        <?php echo $cat['name']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <select name="sort" class="form-select mb-3">
                                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                    <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                                </select>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-2"></i>Apply
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Products Grid -->
            <div class="col-lg-9">
                <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-search fa-4x text-muted"></i>
                    </div>
                    <h4 class="text-muted">No products found</h4>
                    <p class="text-muted">Try adjusting your search or filters</p>
                    <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>View All Products
                    </a>
                </div>
                <?php else: ?>
                <!-- Desktop Grid -->
                <div class="row g-4 d-none d-md-flex">
                    <?php foreach ($products as $product): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border-0 shadow-sm product-card-desktop">
                            <div class="position-relative">
                                <?php 
                                $screenshots = json_decode($product['screenshots'] ?? '[]', true);
                                $image = $screenshots[0] ?? 'https://images.unsplash.com/photo-1558655146-d09347e92766?w=400&h=300&fit=crop';
                                ?>
                                <img src="<?php echo $image; ?>" class="card-img-top product-image" alt="<?php echo $product['name']; ?>">
                                <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                <span class="badge bg-danger position-absolute top-0 end-0 m-2">
                                    <?php echo round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>% OFF
                                </span>
                                <?php endif; ?>
                                <?php if ($product['popular']): ?>
                                <span class="badge bg-warning position-absolute top-0 start-0 m-2 text-dark">
                                    <i class="fas fa-fire me-1"></i>Hot
                                </span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <span class="category-badge mb-2 d-inline-block"><?php echo $product['category_name'] ?? 'General'; ?></span>
                                <h5 class="card-title fw-bold"><?php echo truncate($product['name'], 40); ?></h5>
                                <p class="card-text text-muted small"><?php echo truncate($product['short_description'] ?? $product['description'], 60); ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <div>
                                        <span class="price-tag">
                                            <?php echo format_currency($product['sale_price'] ?? $product['price']); ?>
                                        </span>
                                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                        <small class="original-price ms-1"><?php echo format_currency($product['price']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>)">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 pt-0">
                                <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $product['slug']; ?>" class="btn btn-outline-primary w-100 btn-sm">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Mobile List -->
                <div class="d-md-none">
                    <?php foreach ($products as $product): ?>
                    <div class="card product-card-mobile mb-3 border-0 shadow-sm">
                        <div class="row g-0">
                            <div class="col-4">
                                <?php 
                                $screenshots = json_decode($product['screenshots'] ?? '[]', true);
                                $image = $screenshots[0] ?? 'https://images.unsplash.com/photo-1558655146-d09347e92766?w=200&h=200&fit=crop';
                                ?>
                                <img src="<?php echo $image; ?>" class="img-fluid rounded-start h-100" style="object-fit: cover;" alt="<?php echo $product['name']; ?>">
                            </div>
                            <div class="col-8">
                                <div class="card-body p-3">
                                    <span class="category-badge mb-1 d-inline-block"><?php echo $product['category_name'] ?? 'General'; ?></span>
                                    <h6 class="card-title fw-bold mb-1"><?php echo truncate($product['name'], 30); ?></h6>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="price-tag"><?php echo format_currency($product['sale_price'] ?? $product['price']); ?></span>
                                        <div>
                                            <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>)">
                                                <i class="fas fa-cart-plus"></i>
                                            </button>
                                            <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $product['slug']; ?>" class="btn btn-outline-primary btn-sm ms-1">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav class="mt-4" aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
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
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
