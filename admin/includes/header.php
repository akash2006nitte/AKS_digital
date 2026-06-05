<?php
/**
 * AKS Digital - Admin Header Template
 */

require_admin();

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../../config.php';
}

$dark_mode = isset($_COOKIE['admin_dark_mode']) ? $_COOKIE['admin_dark_mode'] : '0';
$theme_class = $dark_mode === '1' ? 'dark-mode' : '';

// Get unread tickets count
$unread_tickets = fetchOne("SELECT COUNT(*) as count FROM tickets WHERE status = 'open' AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");

// Get pending orders count
$pending_orders = fetchOne("SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending'");
?>
<!DOCTYPE html>
<html lang="en" data-mdb-theme="<?php echo $dark_mode === '1' ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Dashboard'; ?> | Admin - <?php echo $settings['site_name'] ?? 'AKS Digital'; ?></title>
    
    <!-- MDB CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet" />
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    
    <style>
        :root {
            --sidebar-width: 260px;
            --primary-color: #3b71ca;
            --sidebar-bg: #1a1a2e;
            --sidebar-hover: #16213e;
        }
        
        * { font-family: 'Inter', sans-serif; }
        
        body {
            background-color: #f5f5f5;
            overflow-x: hidden;
        }
        
        /* Sidebar */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            z-index: 1000;
            overflow-y: auto;
            transition: transform 0.3s;
        }
        
        .admin-sidebar .sidebar-brand {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .admin-sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 20px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            color: white;
            background: var(--sidebar-hover);
            border-left-color: var(--primary-color);
        }
        
        .admin-sidebar .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 10px;
        }
        
        /* Main Content */
        .admin-main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        
        .admin-topbar {
            background: white;
            padding: 15px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        .admin-content {
            padding: 25px;
        }
        
        /* Stats Cards */
        .stat-card {
            border: none;
            border-radius: 12px;
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        /* Tables */
        .admin-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .admin-table th {
            background: #f8f9fa;
            font-weight: 600;
            border: none;
        }
        
        /* Mobile Sidebar */
        @media (max-width: 991px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            
            .admin-sidebar.show {
                transform: translateX(0);
            }
            
            .admin-main {
                margin-left: 0;
            }
        }
        
        /* Dark Mode */
        [data-mdb-theme="dark"] body {
            background-color: #1a1a2e;
        }
        
        [data-mdb-theme="dark"] .admin-topbar {
            background: #16213e;
        }
        
        [data-mdb-theme="dark"] .admin-table {
            background: #16213e;
        }
        
        [data-mdb-theme="dark"] .admin-table th {
            background: #0f3460;
        }
        
        [data-mdb-theme="dark"] .stat-card {
            background: #16213e;
        }
    </style>
</head>
<body class="<?php echo $theme_class; ?>">
    <!-- Sidebar -->
    <nav class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?php echo ADMIN_URL; ?>/index.php" class="text-decoration-none text-white">
                <i class="fas fa-cube me-2"></i>
                <span class="fw-bold fs-5"><?php echo $settings['site_name'] ?? 'AKS Digital'; ?></span>
            </a>
            <p class="small text-muted mb-0 mt-2">Admin Panel</p>
        </div>
        
        <ul class="nav flex-column mt-3">
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/index.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/index.php">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/products.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/products.php">
                    <i class="fas fa-box"></i>Products
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/orders.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/orders.php">
                    <i class="fas fa-shopping-cart"></i>Orders
                    <?php if ($pending_orders['count'] > 0): ?>
                    <span class="badge bg-danger ms-2"><?php echo $pending_orders['count']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/users.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/users.php">
                    <i class="fas fa-users"></i>Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/categories.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/categories.php">
                    <i class="fas fa-tags"></i>Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/coupons.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/coupons.php">
                    <i class="fas fa-ticket-alt"></i>Coupons
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/tickets.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/tickets.php">
                    <i class="fas fa-headset"></i>Support
                    <?php if ($unread_tickets['count'] > 0): ?>
                    <span class="badge bg-warning text-dark ms-2"><?php echo $unread_tickets['count']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/reports.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/reports.php">
                    <i class="fas fa-chart-bar"></i>Reports
                </a>
            </li>
            
            <li class="nav-item mt-4">
                <small class="text-muted px-3">SETTINGS</small>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/settings.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/settings.php">
                    <i class="fas fa-cog"></i>General Settings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/payment-settings.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/payment-settings.php">
                    <i class="fas fa-credit-card"></i>Payment Settings
                </a>
            </li>
            
            <?php if (is_super_admin()): ?>
            <li class="nav-item mt-4">
                <small class="text-muted px-3">ADMIN</small>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/admins.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/admins.php">
                    <i class="fas fa-user-shield"></i>Manage Admins
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo is_active('/admin/activity.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>/activity.php">
                    <i class="fas fa-history"></i>Activity Logs
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Topbar -->
        <div class="admin-topbar d-flex justify-content-between align-items-center">
            <button class="btn btn-link text-dark d-lg-none" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                <i class="fas fa-bars fa-lg"></i>
            </button>
            
            <div class="d-flex align-items-center ms-auto">
                <!-- Theme Toggle -->
                <button class="btn btn-link text-dark me-3" onclick="toggleAdminTheme()">
                    <i class="fas fa-moon" id="adminThemeIcon"></i>
                </button>
                
                <!-- Notifications -->
                <div class="dropdown me-3">
                    <button class="btn btn-link text-dark position-relative" data-mdb-toggle="dropdown">
                        <i class="fas fa-bell"></i>
                        <?php if ($pending_orders['count'] + $unread_tickets['count'] > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge bg-danger" style="font-size: 8px;">
                            <?php echo $pending_orders['count'] + $unread_tickets['count']; ?>
                        </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if ($pending_orders['count'] > 0): ?>
                        <li>
                            <a class="dropdown-item" href="<?php echo ADMIN_URL; ?>/orders.php">
                                <i class="fas fa-shopping-cart text-warning me-2"></i>
                                <?php echo $pending_orders['count']; ?> pending orders
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($unread_tickets['count'] > 0): ?>
                        <li>
                            <a class="dropdown-item" href="<?php echo ADMIN_URL; ?>/tickets.php">
                                <i class="fas fa-headset text-info me-2"></i>
                                <?php echo $unread_tickets['count']; ?> new tickets
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($pending_orders['count'] + $unread_tickets['count'] === 0): ?>
                        <li><span class="dropdown-item text-muted">No new notifications</span></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- User Menu -->
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle d-flex align-items-center" data-mdb-toggle="dropdown">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                            <i class="fas fa-user"></i>
                        </div>
                        <span class="d-none d-sm-block"><?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text text-muted">Role: <?php echo ucfirst($_SESSION['admin_role'] ?? 'admin'); ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/index.php" target="_blank"><i class="fas fa-external-link-alt me-2"></i>View Website</a></li>
                        <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?php echo ADMIN_URL; ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Page Content -->
        <div class="admin-content">
