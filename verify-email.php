<?php
/**
 * AKS Digital - Email Verification
 */

require_once __DIR__ . '/config.php';

$email = sanitize($_GET['email'] ?? '');
$token = sanitize($_GET['token'] ?? '');

$success = '';
$error = '';

if ($email && $token) {
    $result = verify_email($email, $token);
    
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $error = $result['error'];
    }
} else {
    $error = 'Invalid verification link.';
}

$page_title = 'Email Verification';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo $settings['site_name'] ?? 'AKS Digital'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .verify-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 500px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card verify-card">
            <div class="card-body p-5 text-center">
                <?php if ($success): ?>
                    <div class="mb-4">
                        <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                            <i class="fas fa-check fa-4x text-success"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-3">Email Verified!</h3>
                    <p class="text-muted mb-4"><?php echo $success; ?></p>
                    <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                    </a>
                <?php else: ?>
                    <div class="mb-4">
                        <div class="bg-danger bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                            <i class="fas fa-times fa-4x text-danger"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-3">Verification Failed</h3>
                    <p class="text-muted mb-4"><?php echo $error; ?></p>
                    <a href="<?php echo BASE_URL; ?>/contact.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-headset me-2"></i>Contact Support
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>
