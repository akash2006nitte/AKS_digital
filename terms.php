<?php
/**
 * AKS Digital - Terms of Service
 */

require_once __DIR__ . '/config.php';

$page_title = 'Terms of Service';

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h1 class="display-5 fw-bold mb-3">Terms of Service</h1>
                <p class="lead mb-0">Terms and conditions for using our services</p>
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
                        <h4 class="fw-bold mb-4">Terms of Service</h4>
                        
                        <p class="text-muted mb-4">Last updated: <?php echo date('F Y'); ?></p>
                        
                        <h5 class="fw-bold mb-3">1. Agreement to Terms</h5>
                        <p>By accessing or using <?php echo $settings['site_name'] ?? 'AKS Digital'; ?>, you agree to be bound by these Terms of Service. If you do not agree with any part of these terms, please do not use our services.</p>
                        
                        <h5 class="fw-bold mb-3 mt-4">2. Use of Services</h5>
                        <p><strong>Eligibility:</strong></p>
                        <ul class="mb-3">
                            <li>You must be at least 18 years old or have parental consent</li>
                            <li>You must provide accurate and complete information when creating an account</li>
                            <li>You are responsible for maintaining the security of your account</li>
                        </ul>
                        
                        <p><strong>Prohibited Activities:</strong></p>
                        <ul class="mb-4">
                            <li>Sharing or reselling digital products without authorization</li>
                            <li>Using products for illegal purposes</li>
                            <li>Attempting to hack or compromise our systems</li>
                            <li>Impersonating other users or entities</li>
                            <li>Uploading malicious content or viruses</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">3. Product Licenses</h5>
                        <p><strong>Personal License:</strong></p>
                        <ul class="mb-3">
                            <li>For personal, non-commercial use only</li>
                            <li>Cannot be shared with others</li>
                            <li>Limited to one user per purchase</li>
                        </ul>
                        
                        <p><strong>Commercial License:</strong></p>
                        <ul class="mb-4">
                            <li>For business and commercial projects</li>
                            <li>Can be used in client projects (with attribution requirements)</li>
                            <li>Cannot be resold as standalone products</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">4. Intellectual Property</h5>
                        <p>All content on this website, including but not limited to:</p>
                        <ul class="mb-4">
                            <li>Digital products and templates</li>
                            <li>Logos, graphics, and design elements</li>
                            <li>Text, software, and code</li>
                            <li>Is protected by copyright and other intellectual property laws.</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">5. Purchases and Payments</h5>
                        <ul class="mb-4">
                            <li>All prices are in <?php echo $settings['currency_symbol'] ?? '₹'; ?> unless otherwise stated</li>
                            <li>Prices are subject to change without notice</li>
                            <li>Payment must be made before product download</li>
                            <li>We use secure third-party payment processors</li>
                            <li>Refunds are handled according to our Refund Policy</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">6. User Content</h5>
                        <p>When you submit content to our platform:</p>
                        <ul class="mb-4">
                            <li>You retain ownership of your original content</li>
                            <li>You grant us a license to use, display, and distribute your content</li>
                            <li>You warrant that your content does not violate any third-party rights</li>
                            <li>We reserve the right to remove content that violates our policies</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">7. Disclaimer of Warranties</h5>
                        <p>Our services and products are provided "as is" without warranties of any kind, either express or implied. We do not guarantee that:</p>
                        <ul class="mb-4">
                            <li>Our services will be uninterrupted or error-free</li>
                            <li>Products will meet your specific requirements</li>
                            <li>Results from using our products will be accurate or reliable</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">8. Limitation of Liability</h5>
                        <p>Under no circumstances shall <?php echo $settings['site_name'] ?? 'AKS Digital'; ?> be liable for any indirect, incidental, special, or consequential damages arising from your use of our services.</p>
                        
                        <h5 class="fw-bold mb-3 mt-4">9. Changes to Terms</h5>
                        <p>We reserve the right to modify these terms at any time. Changes will be effective immediately upon posting. Continued use of our services constitutes acceptance of the updated terms.</p>
                        
                        <h5 class="fw-bold mb-3 mt-4">10. Contact Information</h5>
                        <p>For questions about these Terms:</p>
                        <p><strong>Email:</strong> <?php echo $settings['contact_email'] ?? 'support@aksdigital.com'; ?></p>
                        <p><strong>Address:</strong> <?php echo $settings['contact_address'] ?? 'India'; ?></p>
                        
                        <div class="alert alert-info mt-4">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Important:</strong> By using our services, you acknowledge that you have read, understood, and agree to be bound by these Terms of Service.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
