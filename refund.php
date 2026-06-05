<?php
/**
 * AKS Digital - Refund Policy
 */

require_once __DIR__ . '/config.php';

$page_title = 'Refund Policy';

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h1 class="display-5 fw-bold mb-3">Refund Policy</h1>
                <p class="lead mb-0">Our commitment to your satisfaction</p>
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
                        <h4 class="fw-bold mb-4">Refund Policy for Digital Products</h4>
                        
                        <p class="text-muted mb-4">Last updated: <?php echo date('F Y'); ?></p>
                        
                        <h5 class="fw-bold mb-3">1. Overview</h5>
                        <p>At <?php echo $settings['site_name'] ?? 'AKS Digital'; ?>, we strive to provide high-quality digital products. Due to the nature of digital products, we have specific refund policies in place.</p>
                        
                        <h5 class="fw-bold mb-3 mt-4">2. Refund Eligibility</h5>
                        <p>You may be eligible for a refund under the following circumstances:</p>
                        <ul class="mb-4">
                            <li>The product was not downloaded or accessed</li>
                            <li>The product file is corrupted or cannot be opened</li>
                            <li>The product significantly differs from its description</li>
                            <li>Technical issues prevent access to the product</li>
                            <li>Duplicate purchase was made accidentally</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">3. Non-Refundable Items</h5>
                        <p>Refunds will not be provided for:</p>
                        <ul class="mb-4">
                            <li>Change of mind after purchase</li>
                            <li>Incompatibility with your software/system (check requirements before purchase)</li>
                            <li>Lack of expertise to use the product</li>
                            <li>Products that have been downloaded and used</li>
                            <li>Bundled products or special promotional offers</li>
                        </ul>
                        
                        <h5 class="fw-bold mb-3">4. Refund Process</h5>
                        <p>To request a refund:</p>
                        <ol class="mb-4">
                            <li>Contact us within 7 days of purchase</li>
                            <li>Provide your order number and reason for refund</li>
                            <li>Allow up to 5 business days for review</li>
                            <li>If approved, refund will be processed to original payment method</li>
                        </ol>
                        
                        <h5 class="fw-bold mb-3">5. Contact Information</h5>
                        <p>For refund requests, please contact us at:</p>
                        <p><strong>Email:</strong> <?php echo $settings['contact_email'] ?? 'support@aksdigital.com'; ?></p>
                        <p><strong>Support Hours:</strong> Monday - Friday, 9:00 AM - 6:00 PM IST</p>
                        
                        <div class="alert alert-info mt-4">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> All refund requests are handled on a case-by-case basis. We reserve the right to deny refund requests that do not meet our policy criteria.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
