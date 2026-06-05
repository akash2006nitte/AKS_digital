<?php
/**
 * AKS Digital - Download Handler
 */

require_once __DIR__ . '/config.php';
require_auth();

$item_id = intval($_GET['item'] ?? 0);

if (!$item_id) {
    $_SESSION['error_message'] = 'Invalid download request.';
    redirect(BASE_URL . '/orders.php');
}

// Get order item with verification
$item = fetchOne("SELECT oi.*, o.user_id, o.order_status, p.download_file, p.file_type
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN products p ON oi.product_id = p.id
    WHERE oi.id = ? AND o.user_id = ?", [$item_id, current_user_id()]);

if (!$item) {
    $_SESSION['error_message'] = 'Download not found or unauthorized.';
    redirect(BASE_URL . '/orders.php');
}

// Check if order is completed
if ($item['order_status'] !== 'completed') {
    $_SESSION['error_message'] = 'Order is not completed yet.';
    redirect(BASE_URL . '/orders.php');
}

// Check download expiry
if ($item['download_expiry'] && strtotime($item['download_expiry']) < time()) {
    $_SESSION['error_message'] = 'Download link has expired.';
    redirect(BASE_URL . '/orders.php');
}

// Check download limit
$download_limit = $settings['download_limit_per_product'] ?? 5;
if ($download_limit > 0 && $item['download_count'] >= $download_limit) {
    $_SESSION['error_message'] = 'Download limit reached. Please contact support.';
    redirect(BASE_URL . '/orders.php');
}

// Update download count and last downloaded
update("UPDATE order_items SET download_count = download_count + 1, last_downloaded = NOW() WHERE id = ?", [$item_id]);

// Set download expiry if not set
if (!$item['download_expiry']) {
    $expiry_days = $settings['download_expiry_days'] ?? 30;
    $expiry_date = date('Y-m-d H:i:s', strtotime("+{$expiry_days} days"));
    update("UPDATE order_items SET download_expiry = ? WHERE id = ?", [$expiry_date, $item_id]);
}

log_activity('product_downloaded', 'order_item', $item_id, "Downloaded product ID: {$item['product_id']}");

// Check if file exists
if (!$item['download_file'] || !file_exists(__DIR__ . '/' . $item['download_file'])) {
    $_SESSION['error_message'] = 'File not found on server. Please contact support.';
    redirect(BASE_URL . '/orders.php');
}

// Serve file download
$file_path = __DIR__ . '/' . $item['download_file'];
$file_name = basename($file_path);
$file_size = filesize($file_path);

// Set headers
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $file_name . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: no-cache, must-revalidate');

// Output file
readfile($file_path);
exit;
