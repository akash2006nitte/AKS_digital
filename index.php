<?php
/**
 * AKS Digital - Landing Page
 */

require_once __DIR__ . '/config.php';

$page_title = 'Home';

// Get featured products
$featured_products = fetchAll("SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.featured = 1 AND p.status = 'active' 
    ORDER BY p.created_at DESC 
    LIMIT 8");

// Get popular products
$popular_products = fetchAll("SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.popular = 1 AND p.status = 'active' 
    ORDER BY p.created_at DESC 
    LIMIT 4");

// Get categories
$categories = fetchAll("SELECT * FROM categories WHERE status = 'active' ORDER BY sort_order LIMIT 6");

// Get testimonials
$testimonials = fetchAll("SELECT * FROM testimonials WHERE status = 'active' ORDER BY created_at DESC LIMIT 4");

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section animate-fade-in">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-5 mb-lg-0">
                <h1 class="display-4 fw-bold mb-4">Premium Digital Products for Creators</h1>
                <p class="lead mb-4">Discover thousands of high-quality templates, themes, UI kits, and digital assets. Elevate your projects with professional resources.</p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-light btn-lg mobile-btn">
                        <i class="fas fa-compass me-2"></i>Explore Products
                    </a>
                    <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-outline-light btn-lg mobile-btn">
                        <i class="fas fa-user-plus me-2"></i>Join Free
                    </a>
                </div>
                <div class="mt-4 d-flex align-items-center gap-4 flex-wrap">
                    <div class="text-center">
                        <h4 class="fw-bold mb-0">10K+</h4>
                        <small>Products</small>
                    </div>
                    <div class="text-center">
                        <h4 class="fw-bold mb-0">50K+</h4>
                        <small>Customers</small>
                    </div>
                    <div class="text-center">
                        <h4 class="fw-bold mb-0">99%</h4>
                        <small>Satisfaction</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="position-relative">
                    <img src="https://images.unsplash.com/photo-1558655146-9f40138edfeb?w=600&h=400&fit=crop" 
                         alt="Digital Products" class="img-fluid rounded-4 shadow-lg">
                    <div class="position-absolute" style="bottom: -20px; left: -20px;">
                        <div class="card shadow-sm p-3 bg-white rounded-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-success bg-opacity-10 p-2 rounded-circle me-3">
                                    <i class="fas fa-download text-success"></i>
                                </div>
                                <div>
                                    <small class="text-muted">Downloads Today</small>
                                    <h5 class="mb-0 fw-bold">2,847</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center fw-bold mb-5">Browse Categories</h2>
        <div class="row g-4">
            <?php foreach ($categories as $category): ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="<?php echo BASE_URL; ?>/products.php?category=<?php echo $category['slug']; ?>" 
                   class="card h-100 text-center text-decoration-none p-4 border-0 shadow-sm hover-shadow">
                    <div class="mx-auto mb-3 bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                        <i class="<?php echo $category['icon'] ?? 'fas fa-folder'; ?> fa-2x text-primary"></i>
                    </div>
                    <h6 class="fw-bold mb-1"><?php echo $category['name']; ?></h6>
                    <small class="text-muted">
                        <?php 
                        $count = fetchOne("SELECT COUNT(*) as total FROM products WHERE category_id = ? AND status = 'active'", [$category['id']]);
                        echo $count['total'] . ' items';
                        ?>
                    </small>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h2 class="fw-bold mb-0">Featured Products</h2>
            <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-outline-primary">
                View All <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
        
        <!-- Desktop Grid -->
        <div class="row g-4 d-none d-md-flex">
            <?php foreach (array_slice($featured_products, 0, 4) as $product): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card product-card-desktop h-100 border-0 shadow-sm">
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
                    </div>
                    <div class="card-body">
                        <span class="category-badge mb-2 d-inline-block"><?php echo $product['category_name'] ?? 'General'; ?></span>
                        <h5 class="card-title fw-bold"><?php echo truncate($product['name'], 40); ?></h5>
                        <p class="card-text text-muted small"><?php echo truncate($product['short_description'] ?? $product['description'], 80); ?></p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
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
                        <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $product['slug']; ?>" class="btn btn-outline-primary w-100">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Mobile List -->
        <div class="d-md-none">
            <?php foreach (array_slice($featured_products, 0, 4) as $product): ?>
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
                                <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>)">
                                    <i class="fas fa-cart-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Popular Products Section -->
<section class="py-5">
    <div class="container">
        <h2 class="fw-bold mb-5">Popular Right Now</h2>
        <div class="row g-4">
            <?php foreach ($popular_products as $product): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm product-card-desktop">
                    <div class="position-relative">
                        <?php 
                        $screenshots = json_decode($product['screenshots'] ?? '[]', true);
                        $image = $screenshots[0] ?? 'https://images.unsplash.com/photo-1558655146-d09347e92766?w=400&h=300&fit=crop';
                        ?>
                        <img src="<?php echo $image; ?>" class="card-img-top product-image" alt="<?php echo $product['name']; ?>">
                        <span class="badge bg-warning position-absolute top-0 start-0 m-2 text-dark">
                            <i class="fas fa-fire me-1"></i>Hot
                        </span>
                    </div>
                    <div class="card-body">
                        <h6 class="card-title fw-bold"><?php echo truncate($product['name'], 35); ?></h6>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="price-tag"><?php echo format_currency($product['sale_price'] ?? $product['price']); ?></span>
                            <a href="<?php echo BASE_URL; ?>/product.php?slug=<?php echo $product['slug']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center fw-bold mb-5">Why Choose AKS Digital?</h2>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mx-auto mb-3 bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="fas fa-bolt fa-2x text-primary"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Instant Downloads</h5>
                    <p class="text-muted small mb-0">Get your files immediately after purchase, no waiting required.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mx-auto mb-3 bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="fas fa-shield-alt fa-2x text-success"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Secure Payments</h5>
                    <p class="text-muted small mb-0">256-bit SSL encryption for safe and secure transactions.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mx-auto mb-3 bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="fas fa-headset fa-2x text-info"></i>
                    </div>
                    <h5 class="fw-bold mb-2">24/7 Support</h5>
                    <p class="text-muted small mb-0">Our support team is always ready to help you with any issues.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mx-auto mb-3 bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="fas fa-undo fa-2x text-warning"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Money Back Guarantee</h5>
                    <p class="text-muted small mb-0">Not satisfied? We offer hassle-free refunds within 7 days.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center fw-bold mb-5">What Our Customers Say</h2>
        <div class="row g-4">
            <?php foreach ($testimonials as $testimonial): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm p-4">
                    <div class="mb-3 text-warning">
                        <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                        <i class="fas fa-star"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="text-muted mb-4">"<?php echo $testimonial['content']; ?>"</p>
                    <div class="d-flex align-items-center mt-auto">
                        <img src="<?php echo $testimonial['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($testimonial['name']); ?>" 
                             class="rounded-circle me-3" width="50" height="50" alt="<?php echo $testimonial['name']; ?>">
                        <div>
                            <h6 class="fw-bold mb-0"><?php echo $testimonial['name']; ?></h6>
                            <small class="text-muted"><?php echo $testimonial['designation']; ?></small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5">
    <div class="container">
        <div class="card bg-primary text-white border-0 overflow-hidden">
            <div class="card-body p-5 text-center">
                <h2 class="fw-bold mb-3">Ready to Get Started?</h2>
                <p class="lead mb-4 opacity-75">Join thousands of creators who trust AKS Digital for their digital product needs.</p>
                <a href="<?php echo BASE_URL; ?>/products.php" class="btn btn-light btn-lg">
                    <i class="fas fa-rocket me-2"></i>Start Shopping Now
                </a>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Preview -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center fw-bold mb-5">Frequently Asked Questions</h2>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php 
                $faqs = fetchAll("SELECT * FROM faq WHERE status = 'active' ORDER BY sort_order LIMIT 5");
                foreach ($faqs as $index => $faq): 
                ?>
                <div class="card mb-3 border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2">
                            <i class="fas fa-question-circle text-primary me-2"></i>
                            <?php echo $faq['question']; ?>
                        </h6>
                        <p class="text-muted mb-0"><?php echo truncate($faq['answer'], 150); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="text-center mt-4">
                    <a href="<?php echo BASE_URL; ?>/faq.php" class="btn btn-outline-primary">
                        View All FAQs <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
