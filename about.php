<?php
/**
 * AKS Digital - About Us
 */

require_once __DIR__ . '/config.php';

$page_title = 'About Us';

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h1 class="display-5 fw-bold mb-3">About Us</h1>
                <p class="lead mb-0">Your trusted source for premium digital products</p>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Our Story -->
        <div class="row align-items-center mb-5">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=600&h=400&fit=crop" 
                     alt="Our Team" class="img-fluid rounded-4 shadow">
            </div>
            <div class="col-lg-6">
                <h2 class="fw-bold mb-4">Our Story</h2>
                <p class="text-muted mb-3">
                    Founded in 2020, <?php echo $settings['site_name'] ?? 'AKS Digital'; ?> began with a simple mission: 
                    to provide high-quality digital resources that help creators, developers, and businesses 
                    bring their ideas to life.
                </p>
                <p class="text-muted mb-3">
                    What started as a small collection of website templates has grown into a comprehensive 
                    marketplace featuring thousands of premium digital products, including themes, plugins, 
                    graphics, e-books, and more.
                </p>
                <p class="text-muted">
                    Today, we serve customers worldwide, providing them with the tools they need to create 
                    stunning projects and grow their businesses.
                </p>
            </div>
        </div>

        <!-- Our Mission -->
        <div class="row mb-5">
            <div class="col-12 text-center mb-4">
                <h2 class="fw-bold">Our Mission</h2>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mb-3">
                        <i class="fas fa-gem fa-3x text-primary"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Quality First</h5>
                    <p class="text-muted small">We curate only the best digital products, ensuring every item meets our high standards.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mb-3">
                        <i class="fas fa-users fa-3x text-success"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Community Driven</h5>
                    <p class="text-muted small">We support a thriving community of creators and developers who share knowledge and inspiration.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mb-3">
                        <i class="fas fa-headset fa-3x text-info"></i>
                    </div>
                    <h5 class="fw-bold mb-2">24/7 Support</h5>
                    <p class="text-muted small">Our dedicated support team is always ready to help you with any questions or issues.</p>
                </div>
            </div>
        </div>

        <!-- Stats -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-0 shadow-sm bg-primary text-white">
                    <div class="card-body p-5">
                        <div class="row text-center">
                            <div class="col-md-3 mb-3 mb-md-0">
                                <h3 class="fw-bold display-6 mb-1">10K+</h3>
                                <p class="mb-0 opacity-75">Products</p>
                            </div>
                            <div class="col-md-3 mb-3 mb-md-0">
                                <h3 class="fw-bold display-6 mb-1">50K+</h3>
                                <p class="mb-0 opacity-75">Happy Customers</p>
                            </div>
                            <div class="col-md-3 mb-3 mb-md-0">
                                <h3 class="fw-bold display-6 mb-1">100+</h3>
                                <p class="mb-0 opacity-75">Authors</p>
                            </div>
                            <div class="col-md-3">
                                <h3 class="fw-bold display-6 mb-1">99%</h3>
                                <p class="mb-0 opacity-75">Satisfaction Rate</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Why Choose Us -->
        <div class="row mb-5">
            <div class="col-12 text-center mb-4">
                <h2 class="fw-bold">Why Choose Us?</h2>
            </div>
            <div class="col-md-6 col-lg-3 mb-4">
                <div class="d-flex align-items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-success fa-lg me-3"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Premium Quality</h6>
                        <p class="text-muted small mb-0">Hand-picked products by experts</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-4">
                <div class="d-flex align-items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-success fa-lg me-3"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Instant Access</h6>
                        <p class="text-muted small mb-0">Download immediately after purchase</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-4">
                <div class="d-flex align-items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-success fa-lg me-3"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Secure Payments</h6>
                        <p class="text-muted small mb-0">100% secure checkout process</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-4">
                <div class="d-flex align-items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-success fa-lg me-3"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Regular Updates</h6>
                        <p class="text-muted small mb-0">Products updated frequently</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact CTA -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm text-center p-5">
                    <h3 class="fw-bold mb-3">Get in Touch</h3>
                    <p class="text-muted mb-4">Have questions or want to partner with us? We'd love to hear from you.</p>
                    <a href="<?php echo BASE_URL; ?>/contact.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-envelope me-2"></i>Contact Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
