<?php
/**
 * AKS Digital - Header Template
 */

// Ensure config is loaded
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config.php';
}

// Get cart count if logged in
$cart_count = 0;
if (is_logged_in()) {
    $cart_count = get_cart_count();
}

// Get unread notification count if logged in
$notification_count = 0;
if (is_logged_in()) {
    $notification_count = get_unread_notification_count($_SESSION['user_id']);
    $notifications = get_notifications($_SESSION['user_id'], 5);
}

// Theme from cookie
$theme = $_COOKIE['theme'] ?? 'light';
$theme_class = $theme === 'dark' ? 'dark-mode' : '';

// Get settings for theme
$dark_mode = isset($_COOKIE['dark_mode']) ? $_COOKIE['dark_mode'] : ($settings['dark_mode_default'] ?? '0');
$theme_class = $dark_mode === '1' ? 'dark-mode' : '';

?>
<!DOCTYPE html>
<html lang="en" data-mdb-theme="<?php echo $dark_mode === '1' ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? $settings['site_name'] ?? 'AKS Digital'; ?> - Digital Products Marketplace</title>
    
    <!-- MDB CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet" />
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    
    <style>
        :root {
            --primary-color: #3b71ca;
            --secondary-color: #9fa6b2;
            --success-color: #14a44d;
            --danger-color: #dc4c64;
            --warning-color: #e4a11b;
            --info-color: #54b4d3;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
        }
        
        /* Mobile App Styles */
        @media (max-width: 768px) {
            body {
                padding-bottom: 70px;
            }
            
            .mobile-appbar {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                z-index: 1030;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            
            .mobile-bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 1030;
                background: #fff;
                box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
                display: flex;
                justify-content: space-around;
                padding: 8px 0;
            }
            
            .mobile-bottom-nav .nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-decoration: none;
                color: #666;
                font-size: 11px;
                padding: 5px 15px;
                transition: all 0.3s;
            }
            
            .mobile-bottom-nav .nav-item.active,
            .mobile-bottom-nav .nav-item:hover {
                color: var(--primary-color);
            }
            
            .mobile-bottom-nav .nav-item i {
                font-size: 20px;
                margin-bottom: 3px;
            }
            
            .desktop-navbar {
                display: none !important;
            }
            
            .main-content {
                padding-top: 60px;
            }
            
            .product-card-mobile {
                border-radius: 16px;
                margin-bottom: 15px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            }
            
            .mobile-hero {
                padding: 30px 20px;
                text-align: center;
            }
            
            .mobile-hero h1 {
                font-size: 1.8rem;
                font-weight: 700;
            }
            
            .mobile-btn {
                padding: 15px 30px;
                font-size: 16px;
                border-radius: 12px;
            }
        }
        
        /* Desktop Styles */
        @media (min-width: 769px) {
            .mobile-appbar,
            .mobile-bottom-nav {
                display: none !important;
            }
            
            .desktop-navbar {
                display: block;
            }
            
            .main-content {
                padding-top: 80px;
            }
            
            .product-card-desktop {
                border-radius: 12px;
                transition: transform 0.3s, box-shadow 0.3s;
            }
            
            .product-card-desktop:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            }
            
            .hero-section {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 100px 0;
                color: white;
            }
        }
        
        /* Common Styles */
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .product-image {
            height: 200px;
            object-fit: cover;
            border-radius: 8px 8px 0 0;
        }
        
        .price-tag {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .original-price {
            text-decoration: line-through;
            color: var(--secondary-color);
            font-size: 0.9rem;
        }
        
        .category-badge {
            background: rgba(59, 113, 202, 0.1);
            color: var(--primary-color);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        
        .btn-gradient:hover {
            background: linear-gradient(135deg, #5a6fd6 0%, #6a4190 100%);
            color: white;
        }
        
        /* Cart Badge */
        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Dark Mode */
        [data-mdb-theme="dark"] body {
            background-color: #1a1a2e;
            color: #e0e0e0;
        }
        
        [data-mdb-theme="dark"] .card {
            background-color: #16213e;
            border-color: #0f3460;
            color: #e0e0e0;
        }
        
        /* Desktop Navbar Dark Mode */
        [data-mdb-theme="dark"] .desktop-navbar {
            background-color: #16213e !important;
            border-bottom: 1px solid #0f3460;
        }
        
        [data-mdb-theme="dark"] .desktop-navbar .navbar-brand {
            color: #e0e0e0;
        }
        
        [data-mdb-theme="dark"] .desktop-navbar .navbar-brand span {
            color: #6a8eff !important;
        }
        
        [data-mdb-theme="dark"] .desktop-navbar .nav-link {
            color: #b0b0b0 !important;
        }
        
        [data-mdb-theme="dark"] .desktop-navbar .nav-link:hover,
        [data-mdb-theme="dark"] .desktop-navbar .nav-link.active {
            color: #6a8eff !important;
        }
        
        [data-mdb-theme="dark"] .desktop-navbar .btn-link {
            color: #b0b0b0 !important;
        }
        
        /* Mobile Bottom Nav Dark Mode */
        [data-mdb-theme="dark"] .mobile-bottom-nav {
            background: #16213e;
            border-top: 1px solid #0f3460;
        }
        
        [data-mdb-theme="dark"] .mobile-bottom-nav .nav-item {
            color: #9fa6b2;
        }
        
        [data-mdb-theme="dark"] .mobile-bottom-nav .nav-item.active {
            color: #6a8eff;
        }
        
        /* Footer Dark Mode */
        [data-mdb-theme="dark"] footer.bg-light {
            background-color: #16213e !important;
            border-top: 1px solid #0f3460;
        }
        
        [data-mdb-theme="dark"] footer h5,
        [data-mdb-theme="dark"] footer h6 {
            color: #e0e0e0;
        }
        
        [data-mdb-theme="dark"] footer .text-muted {
            color: #9fa6b2 !important;
        }
        
        [data-mdb-theme="dark"] footer a.text-dark {
            color: #b0b0b0 !important;
        }
        
        [data-mdb-theme="dark"] footer a.text-dark:hover {
            color: #6a8eff !important;
        }
        
        [data-mdb-theme="dark"] footer a.text-muted:hover {
            color: #6a8eff !important;
        }
        
        /* Text colors in dark mode */
        [data-mdb-theme="dark"] .text-dark {
            color: #e0e0e0 !important;
        }
        
        [data-mdb-theme="dark"] .text-muted {
            color: #9fa6b2 !important;
        }
        
        /* Dropdown menu dark mode */
        [data-mdb-theme="dark"] .dropdown-menu {
            background-color: #16213e;
            border-color: #0f3460;
        }
        
        [data-mdb-theme="dark"] .dropdown-menu .dropdown-item {
            color: #e0e0e0;
        }
        
        [data-mdb-theme="dark"] .dropdown-menu .dropdown-item:hover {
            background-color: #0f3460;
        }
        
        /* Form inputs in dark mode */
        [data-mdb-theme="dark"] .form-control {
            background-color: #0f3460;
            border-color: #1a1a2e;
            color: #e0e0e0;
        }
        
        [data-mdb-theme="dark"] .form-control:focus {
            background-color: #0f3460;
            border-color: #6a8eff;
            color: #e0e0e0;
        }
        
        /* Hero section text in dark mode */
        [data-mdb-theme="dark"] .hero-section {
            color: white;
        }
        
        /* Loading Spinner */
        .spinner-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        [data-mdb-theme="dark"] .spinner-overlay {
            background: rgba(0,0,0,0.8);
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1060;
        }
        
        @media (max-width: 768px) {
            .toast-container {
                top: 70px;
                right: 10px;
                left: 10px;
            }
        }
    </style>
</head>
<body class="<?php echo $theme_class; ?>">
    <!-- Mobile AppBar -->
    <nav class="mobile-appbar navbar navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/index.php">
                <i class="fas fa-cube me-2"></i><?php echo $settings['site_name'] ?? 'AKS Digital'; ?>
            </a>
            <div class="d-flex align-items-center">
                <a href="<?php echo BASE_URL; ?>/cart.php" class="text-white position-relative me-3">
                    <i class="fas fa-shopping-cart fa-lg"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-badge"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <button class="navbar-toggler border-0" type="button" data-mdb-toggle="collapse" data-mdb-target="#mobileNav">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
        <div class="collapse navbar-collapse" id="mobileNav">
            <div class="navbar-nav p-3">
                <?php if (is_logged_in()): ?>
                    <a class="nav-link text-white" href="<?php echo BASE_URL; ?>/profile.php">
                        <i class="fas fa-user me-2"></i>My Profile
                    </a>
                    <a class="nav-link text-white" href="<?php echo BASE_URL; ?>/orders.php">
                        <i class="fas fa-box me-2"></i>My Orders
                    </a>
                    <hr class="text-white-50">
                    <a class="nav-link text-white" href="<?php echo BASE_URL; ?>/logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                <?php else: ?>
                    <a class="nav-link text-white" href="<?php echo BASE_URL; ?>/login.php">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                    <a class="nav-link text-white" href="<?php echo BASE_URL; ?>/register.php">
                        <i class="fas fa-user-plus me-2"></i>Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Desktop Navbar -->
    <nav class="desktop-navbar navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/index.php">
                <i class="fas fa-cube text-primary me-2"></i>
                <span class="text-primary"><?php echo $settings['site_name'] ?? 'AKS Digital'; ?></span>
            </a>
            
            <button class="navbar-toggler" type="button" data-mdb-toggle="collapse" data-mdb-target="#desktopNav">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="desktopNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo is_active('/index.php'); ?>" href="<?php echo BASE_URL; ?>/index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo is_active('/products.php'); ?>" href="<?php echo BASE_URL; ?>/products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo is_active('/contact.php'); ?>" href="<?php echo BASE_URL; ?>/contact.php">Support</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo is_active('/faq.php'); ?>" href="<?php echo BASE_URL; ?>/faq.php">FAQ</a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center">
                    <!-- Theme Toggle -->
                    <button class="btn btn-link text-dark me-3" id="themeToggle" onclick="toggleTheme()">
                        <i class="fas fa-moon" id="themeIcon"></i>
                    </button>
                    
                    <!-- Cart -->
                    <a href="<?php echo BASE_URL; ?>/cart.php" class="btn btn-link text-dark position-relative me-3">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="cart-badge"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <?php if (is_logged_in()): ?>
                        <!-- Notifications -->
                        <div class="dropdown me-3">
                            <a href="#" class="btn btn-link text-dark position-relative" data-mdb-toggle="dropdown">
                                <i class="fas fa-bell"></i>
                                <?php if ($notification_count > 0): ?>
                                    <span class="badge bg-danger rounded-pill position-absolute" style="top: -5px; right: -5px; font-size: 10px; padding: 2px 6px;">
                                        <?php echo $notification_count > 99 ? '99+' : $notification_count; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="width: 300px; max-height: 400px; overflow-y: auto;">
                                <li class="dropdown-header d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">Notifications</span>
                                    <?php if ($notification_count > 0): ?>
                                        <a href="<?php echo BASE_URL; ?>/notifications.php?mark_all=1" class="text-primary small">Mark all read</a>
                                    <?php endif; ?>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <?php if (empty($notifications)): ?>
                                    <li><span class="dropdown-item-text text-muted text-center py-3">No notifications</span></li>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notification): ?>
                                        <li>
                                            <a class="dropdown-item py-2 <?php echo $notification['is_read'] ? 'text-muted' : 'bg-light fw-bold'; ?>" href="<?php echo $notification['link'] ? BASE_URL . $notification['link'] : BASE_URL . '/notifications.php?id=' . $notification['id']; ?>">
                                                <div class="d-flex align-items-start">
                                                    <div class="flex-shrink-0">
                                                        <?php if ($notification['type'] === 'ticket_reply'): ?>
                                                            <i class="fas fa-reply text-primary me-2"></i>
                                                        <?php elseif ($notification['type'] === 'ticket_status'): ?>
                                                            <i class="fas fa-ticket-alt text-info me-2"></i>
                                                        <?php elseif ($notification['type'] === 'order_status'): ?>
                                                            <i class="fas fa-box text-success me-2"></i>
                                                        <?php else: ?>
                                                            <i class="fas fa-bell text-secondary me-2"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <p class="mb-0 small fw-bold"><?php echo truncate($notification['title'], 30); ?></p>
                                                        <p class="mb-0 small text-muted" style="font-size: 11px;"><?php echo truncate($notification['message'], 50); ?></p>
                                                        <small class="text-muted" style="font-size: 10px;"><?php echo time_ago($notification['created_at']); ?></small>
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li class="text-center">
                                        <a href="<?php echo BASE_URL; ?>/notifications.php" class="dropdown-item small text-primary">View All Notifications</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (is_logged_in()): ?>
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle d-flex align-items-center" data-mdb-toggle="dropdown">
                                <img src="<?php echo current_user()['avatar'] ?? ASSETS_URL . '/images/default-avatar.png'; ?>" 
                                     class="rounded-circle me-2" width="32" height="32" alt="Avatar">
                                <span><?php echo $_SESSION['user_name']; ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/orders.php"><i class="fas fa-box me-2"></i>My Orders</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-outline-primary me-2">Login</a>
                        <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
