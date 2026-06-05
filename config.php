<?php
/**
 * AKS Digital - Main Configuration File
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (Keep enabled for debugging, disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'aks_digital');

// --- Base URL Auto-Detection ---
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Get the project root directory
$project_root = dirname(__FILE__);
$document_root = $_SERVER['DOCUMENT_ROOT'] ?? '';

if ($document_root && strpos($project_root, $document_root) === 0) {
    $relative_path = substr($project_root, strlen($document_root));
    $base_path = str_replace('\\', '/', $relative_path); // Windows path fix
} else {
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    $base_path = dirname($script_name);
}

// Clean up the base path - remove /admin if present to get project root
$base_path = preg_replace('#/admin(/.*)?$#', '', $base_path);
$base_path = rtrim($base_path, '/');

// Define URLs
define('BASE_URL', $protocol . '://' . $host . $base_path);
define('ASSETS_URL', BASE_URL . '/assets');
define('ADMIN_URL', BASE_URL . '/admin');
define('UPLOADS_PATH', __DIR__ . '/uploads');
define('UPLOADS_URL', BASE_URL . '/uploads');

// --- Google OAuth Configuration ---
// Store credentials in environment variables or a local ignored config file.
// For local development, copy config-local.example.php to config-local.php
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: 'YOUR_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: 'YOUR_GOOGLE_CLIENT_SECRET');

/**
 * IMPORTANT: Google is strict about spaces.
 * rawurlencode ensures "AKS digital" becomes "AKS%20digital"
 */
$encoded_base_url = str_replace(' ', '%20', BASE_URL);
define('GOOGLE_REDIRECT_URI', $encoded_base_url . '/google-callback.php');

// Load optional local configuration overrides, e.g. actual secret values during local development.
if (file_exists(__DIR__ . '/config-local.php')) {
    require_once __DIR__ . '/config-local.php';
}

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Security Settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_LIFETIME', 7200); // 2 hours

// Include required files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notifications.php';

// Initialize global settings from database
$settings = get_all_settings();