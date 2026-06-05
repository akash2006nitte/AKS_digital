<?php
/**
 * AKS Digital - Privacy Policy
 */

require_once __DIR__ . '/config.php';

$page_title = 'Privacy Policy';

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h1 class="display-5 fw-bold mb-3">Privacy Policy</h1>
                <p class="lead mb-0">How we protect your personal information</p>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-5">
                        <h4 class="fw-bold mb-4">Privacy Policy</h4>
                        
                        <p class="text-muted mb-4">Last updated: <?php echo date('F Y'); ?></p>
                        
                        <h5 class="fw-bold mb-3">1. Introduction</h5>
                        <p><?php echo $settings['site_name'] ?? 'AKS Digital'; ?> respects your privacy and is committed to protecting your personal data. This Privacy Policy explains how we collect, use, and safeguard your information when you use our website and services.</p>
                        
                        <h5 class="fw-bold mb-3 mt-4">2. Information We Collect</h5>
                        <p><strong>Personal Information:</strong></p>
                        <ul class="mb-3">
                            <li>Name and email address</li>
                            <li>Account login credentials</li>
                            <li>Payment information (processed securely by payment gateways)</li>
                            <li>Billing and shipping addresses</li>
                        </ul>
                        
                        <p><strong>Usage Information:</strong></p>
                        <ul class="mb-4">
                            <li>IP address and browser information</li>
                            <li>Device and operating system details</li>
                            <li>Pages visited and time spent</li>
                            <li>Purchase history and downloads</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">3. How We Use Your Information</h5>
                        <ul class="mb-4">
                            <li>Process and fulfill your orders</li>
                            <li>Provide customer support</li>
                            <li>Send order confirmations and updates</li>
                            <li>Improve our products and services</li>
                            <li>Send promotional emails (with opt-out option)</li>
                            <li>Prevent fraud and ensure security</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">4. Data Security</h5>
                        <p>We implement appropriate security measures to protect your data:</p>
                        <ul class="mb-4">
                            <li>SSL encryption for data transmission</li>
                            <li>Secure password hashing</li>
                            <li>Regular security audits</li>
                            <li>Limited access to personal information</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">5. Cookies</h5>
                        <p>We use cookies to:</p>
                        <ul class="mb-4">
                            <li>Maintain your shopping cart</li>
                            <li>Remember your preferences (like dark mode)</li>
                            <li>Analyze website traffic</li>
                            <li>Improve user experience</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">6. Third-Party Services</h5>
                        <p>We may share data with trusted third parties:</p>
                        <ul class="mb-4">
                            <li>Payment processors (Razorpay, Stripe, PayPal)</li>
                            <li>Email service providers</li>
                            <li>Analytics services (Google Analytics)</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">7. Your Rights</h5>
                        <p>You have the right to:</p>
                        <ul class="mb-4">
                            <li>Access your personal data</li>
                            <li>Request data correction or deletion</li>
                            <li>Opt-out of marketing communications</li>
                            <li>Export your data</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">8. Contact Us</h5>
                        <p>For privacy-related questions:</p>
                        <p><strong>Email:</strong> <?php echo $settings['contact_email'] ?? 'support@aksdigital.com'; ?></p>
                        
                        <div class="alert alert-info mt-4">
                            <i class="fas fa-info-circle me-2"></i>
                            By using our services, you agree to the collection and use of information in accordance with this Privacy Policy.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
