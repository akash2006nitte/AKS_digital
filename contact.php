<?php
/**
 * AKS Digital - Contact Page
 */

require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $subject = sanitize($_POST['subject'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        
        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $error = 'Please fill in all fields.';
        } elseif (!is_valid_email($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Create support ticket for logged in users
            if (is_logged_in()) {
                $ticket_id = insert("INSERT INTO tickets (user_id, subject, message, priority) VALUES (?, ?, ?, ?)",
                    [current_user_id(), $subject, $message, 'medium']
                );
                log_activity('ticket_created', 'ticket', $ticket_id);
            }
            
            // Send email notification
            $to = $settings['contact_email'] ?? 'support@aksdigital.com';
            $email_subject = "Contact Form: " . $subject;
            $body = "<h3>New Contact Form Submission</h3>
                     <p><strong>Name:</strong> {$name}</p>
                     <p><strong>Email:</strong> {$email}</p>
                     <p><strong>Subject:</strong> {$subject}</p>
                     <p><strong>Message:</strong></p>
                     <p>" . nl2br($message) . "</p>";
            
            send_email($to, $email_subject, $body);
            
            $success = 'Thank you for your message! We will get back to you soon.';
        }
    }
}

$page_title = 'Contact Us';
include __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section class="bg-primary text-white py-5">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <h1 class="fw-bold mb-3">Contact Us</h1>
                <p class="lead mb-0 opacity-75">We're here to help! Reach out to us for any questions or support.</p>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Contact Info -->
            <div class="col-lg-4 mb-4 mb-lg-0">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h4 class="fw-bold mb-4">Get in Touch</h4>
                        
                        <div class="d-flex mb-4">
                            <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="fas fa-envelope text-primary"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Email</h6>
                                <p class="text-muted mb-0"><?php echo $settings['contact_email'] ?? 'support@aksdigital.com'; ?></p>
                            </div>
                        </div>
                        
                        <div class="d-flex mb-4">
                            <div class="bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="fas fa-phone text-success"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Phone</h6>
                                <p class="text-muted mb-0"><?php echo $settings['contact_phone'] ?? '+1 (555) 123-4567'; ?></p>
                            </div>
                        </div>
                        
                        <div class="d-flex mb-4">
                            <div class="bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="fas fa-clock text-info"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Working Hours</h6>
                                <p class="text-muted mb-0">Mon - Fri: 9AM - 6PM<br>Sat: 10AM - 4PM</p>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6 class="fw-bold mb-3">Follow Us</h6>
                        <div class="d-flex gap-2">
                            <a href="#" class="btn btn-outline-primary btn-floating"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="btn btn-outline-primary btn-floating"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="btn btn-outline-primary btn-floating"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="btn btn-outline-primary btn-floating"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="fw-bold mb-4">Send us a Message</h4>
                        
                        <?php if ($error): ?>
                            <?php echo show_alert($error, 'error'); ?>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <?php echo show_alert($success, 'success'); ?>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Your Name *</label>
                                    <input type="text" name="name" class="form-control" 
                                           value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email Address *</label>
                                    <input type="email" name="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Subject *</label>
                                <input type="text" name="subject" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Message *</label>
                                <textarea name="message" class="form-control" rows="5" required></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>Send Message
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Quick Links -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-4 mb-4">
                <div class="card border-0 h-100">
                    <div class="card-body">
                        <i class="fas fa-question-circle fa-3x text-primary mb-3"></i>
                        <h5 class="fw-bold">Browse FAQ</h5>
                        <p class="text-muted">Find answers to commonly asked questions in our FAQ section.</p>
                        <a href="<?php echo BASE_URL; ?>/faq.php" class="btn btn-outline-primary">View FAQ</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card border-0 h-100">
                    <div class="card-body">
                        <i class="fas fa-ticket-alt fa-3x text-success mb-3"></i>
                        <h5 class="fw-bold">Submit a Ticket</h5>
                        <p class="text-muted">Create a support ticket for personalized assistance.</p>
                        <?php if (is_logged_in()): ?>
                        <a href="<?php echo BASE_URL; ?>/tickets.php" class="btn btn-outline-success">My Tickets</a>
                        <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-outline-success">Login to Create Ticket</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card border-0 h-100">
                    <div class="card-body">
                        <i class="fas fa-book fa-3x text-info mb-3"></i>
                        <h5 class="fw-bold">Documentation</h5>
                        <p class="text-muted">Browse our documentation for detailed guides and tutorials.</p>
                        <a href="#" class="btn btn-outline-info" onclick="showToast('Coming soon!', 'info'); return false;">View Docs</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
