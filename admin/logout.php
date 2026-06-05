<?php
/**
 * Admin Logout
 * Clears only admin session variables without affecting user session
 */

require_once __DIR__ . '/../config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear only admin session variables
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_role']);
unset($_SESSION['admin_avatar']);

// Regenerate session ID for security
session_regenerate_id(true);

// Redirect to admin login
header("Location: " . ADMIN_URL . "/login.php");
exit();
