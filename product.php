<?php
/**
 * AKS Digital - Product Detail Page
 */

require_once __DIR__ . '/config.php';

// Get product slug
$slug = sanitize($_GET['slug'] ?? '');

if (empty($slug)) {
    redirect(BASE_URL . '/products.php');
}

// Get product details
$product = fetchOne("SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.slug = ? AND p.status = 'active'", [$slug]);

if (!$product) {
    $_SESSION['error_message'] = 'Product not found';
    redirect(BASE_URL . '/products.php');
}

// Decode screenshots
$screenshots = json_decode($product['screenshots'] ?? '[]', true);
if (empty($screenshots)) {
    $screenshots = ['https://images.unsplash.com/photo-1558655146-d09347e92766?w=800&h=600&fit=crop'];
}

// Get related products
$related_products = fetchAll("SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? AND p.status = 'active'
    ORDER BY p.popular DESC, p.created_at DESC 
    LIMIT 4", [$product['category_id'], $product['id']]);

$page_title = $product['name'];
include __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/products.php">Products</a></li>
                <?php if ($product['category_slug']): ?>
                <li class="breadcrumb-item">
                    <a href="<?php echo BASE_URL; ?>/products.php?category=<?php echo $product['category_slug']; ?>">
                        <?php echo $product['category_name']; ?>
                    </a>
                </li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page"><?php echo truncate($product['name'], 30); ?></li>
            </ol>
        </nav>
    </div>
</div>

<!-- Product Detail -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Product Images -->
            <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="card border-0 shadow-sm">
                    <div class="position-relative">
                        <img id="mainImage" src="<?php echo $screenshots[0]; ?>" 
                             class="card-img-top" style="height: 400px; object-fit: cover;" 
                             alt="<?php echo $product['name']; ?>">
                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                        <span class="badge bg-danger position-absolute top-0 end-0 m-3 fs-6">
                            <?php echo round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>% OFF
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if (count($screenshots) > 1): ?>
                    <div class="card-body p-2">
                        <div class="d-flex gap-2 overflow-auto pb-2">
                            <?php foreach ($screenshots as $index => $screenshot): ?>
                            <img src="<?php echo $screenshot; ?>" 
                                 class="img-thumbnail cursor-pointer" 
                                 style="width: 80px; height: 60px; object-fit: cover; cursor: pointer;"
                                 onclick="document.getElementById('mainImage').src='<?php echo $screenshot; ?>'"
                                 alt="Screenshot <?php echo $index + 1; ?>">
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-6">
                <span class="category-badge mb-2 d-inline-block"><?php echo $product['category_name'] ?? 'General'; ?></span>
                <h1 class="fw-bold mb-3"><?php echo $product['name']; ?></h1>
                
                <!-- Rating -->
                <div class="mb-3">
                    <span class="text-warning">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </span>
                    <span class="text-muted ms-2">(4.5/5 - 128 reviews)</span>
                </div>
                
                <!-- Price -->
                <div class="mb-4">
                    <span class="price-tag fs-2">
                        <?php echo format_currency($product['sale_price'] ?? $product['price']); ?>
                    </span>
                    <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <span class="original-price ms-2 fs-5"><?php echo format_currency($product['price']); ?></span>
                    <p class="text-success mb-0 mt-1">
                        <i class="fas fa-tags me-1"></i>
                        You save <?php echo format_currency($product['price'] - $product['sale_price']); ?> (<?php echo round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>%)
                    </p>
                    <?php endif; ?>
                </div>
                
                <!-- Short Description -->
                <p class="text-muted mb-4"><?php echo $product['short_description'] ?? truncate($product['description'], 200); ?></p>
                
                <!-- Product Meta -->
                <div class="row mb-4">
                    <div class="col-6 col-md-4 mb-2">
                        <small class="text-muted d-block">File Type</small>
                        <span class="fw-bold"><?php echo $product['file_type'] ?? 'Digital'; ?></span>
                    </div>
                    <div class="col-6 col-md-4 mb-2">
                        <small class="text-muted d-block">File Size</small>
                        <span class="fw-bold"><?php echo $product['file_size'] ?? 'Varies'; ?></span>
                    </div>
                    <div class="col-6 col-md-4 mb-2">
                        <small class="text-muted d-block">License</small>
                        <span class="fw-bold">Commercial</span>
                    </div>
                    <div class="col-6 col-md-4 mb-2">
                        <small class="text-muted d-block">Downloads</small>
                        <span class="fw-bold"><?php echo $product['download_limit'] ? $product['download_limit'] . ' times' : 'Unlimited'; ?></span>
                    </div>
                    <div class="col-6 col-md-4 mb-2">
                        <small class="text-muted d-block">Support</small>
                        <span class="fw-bold">Included</span>
                    </div>
                    <div class="col-6 col-md-4 mb-2">
                        <small class="text-muted d-block">Updates</small>
                        <span class="fw-bold">Lifetime</span>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex gap-3 flex-wrap">
                    <button class="btn btn-primary btn-lg flex-grow-1" onclick="addToCart(<?php echo $product['id']; ?>)">
                        <i class="fas fa-cart-plus me-2"></i>Add to Cart
                    </button>
                    <a href="<?php echo BASE_URL; ?>/cart.php?add=<?php echo $product['id']; ?>" class="btn btn-success btn-lg flex-grow-1">
                        <i class="fas fa-bolt me-2"></i>Buy Now
                    </a>
                </div>
                
                <?php if ($product['demo_url']): ?>
                <a href="<?php echo $product['demo_url']; ?>" target="_blank" class="btn btn-outline-primary w-100 mt-3">
                    <i class="fas fa-external-link-alt me-2"></i>Live Demo
                </a>
                <?php endif; ?>
                
                <!-- Trust Badges -->
                <div class="mt-4 p-3 bg-light rounded">
                    <div class="row text-center">
                        <div class="col-4">
                            <i class="fas fa-shield-alt text-success fa-2x mb-2"></i>
                            <small class="d-block">Secure</small>
                        </div>
                        <div class="col-4">
                            <i class="fas fa-undo text-primary fa-2x mb-2"></i>
                            <small class="d-block">7-Day Refund</small>
                        </div>
                        <div class="col-4">
                            <i class="fas fa-headset text-info fa-2x mb-2"></i>
                            <small class="d-block">Support</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Description Tabs -->
        <div class="row mt-5">
            <div class="col-12">
                <ul class="nav nav-tabs" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="description-tab" data-mdb-tab-init data-mdb-target="#description" type="button" role="tab">
                            Description
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="features-tab" data-mdb-tab-init data-mdb-target="#features" type="button" role="tab">
                            Features
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="requirements-tab" data-mdb-tab-init data-mdb-target="#requirements" type="button" role="tab">
                            Requirements
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-mdb-tab-init data-mdb-target="#reviews" type="button" role="tab">
                            Reviews
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content p-4 border border-top-0 rounded-bottom" id="productTabContent">
                    <div class="tab-pane fade show active" id="description" role="tabpanel">
                        <h4 class="fw-bold mb-3">Product Description</h4>
                        <div class="product-description">
                            <?php echo nl2br($product['description'] ?? 'No description available.'); ?>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="features" role="tabpanel">
                        <h4 class="fw-bold mb-3">Key Features</h4>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Premium quality design</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Fully customizable</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Regular updates included</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Commercial license included</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>24/7 customer support</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Instant download after purchase</li>
                        </ul>
                    </div>
                    <div class="tab-pane fade" id="requirements" role="tabpanel">
                        <h4 class="fw-bold mb-3">System Requirements</h4>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-desktop text-primary me-2"></i>Windows, Mac, or Linux compatible</li>
                            <li class="mb-2"><i class="fas fa-globe text-primary me-2"></i>Modern web browser (Chrome, Firefox, Safari, Edge)</li>
                            <li class="mb-2"><i class="fas fa-wifi text-primary me-2"></i>Internet connection for download</li>
                        </ul>
                    </div>
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <h4 class="fw-bold mb-3">Customer Reviews</h4>
                        <div class="text-center py-4">
                            <p class="text-muted">Reviews will appear here after purchase.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
        <div class="row mt-5">
            <div class="col-12">
                <h3 class="fw-bold mb-4">Related Products</h3>
                <div class="row g-4">
                    <?php foreach ($related_products as $related): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm product-card-desktop">
                            <?php 
                            $related_screenshots = json_decode($related['screenshots'] ?? '[]', true);
                            $related_image = $related_screenshots[0] ?? 'https://images.unsplash.com/photo-1558655146-d09347e92766?w=400&h=300&fit=crop';
                            ?>
                            <img src="<?php echo $related_image; ?>" class="card-img-top product-image" alt="<?php echo $related['name']; ?>">
                            <div class="card-body">
                                <h6 class="card-title fw-bold"><?php echo truncate($related['name'], 35); ?></h6>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="price-tag"><?php echo format_currency($related['sale_price'] ?? $related['price']); ?></span>
                                    <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $related['slug']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
