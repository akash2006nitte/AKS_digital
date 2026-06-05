<?php
/**
 * AKS Digital - AJAX Add to Cart
 */

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Please login to add items to cart']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

$product_id = intval($_POST['product_id'] ?? 0);

if (!$product_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid product']);
    exit;
}

// Check if product exists and is active
$product = fetchOne("SELECT id FROM products WHERE id = ? AND status = 'active'", [$product_id]);

if (!$product) {
    echo json_encode(['success' => false, 'error' => 'Product not found']);
    exit;
}

// Check if already in cart
$existing = fetchOne("SELECT id FROM cart WHERE user_id = ? AND product_id = ?", [current_user_id(), $product_id]);

if ($existing) {
    echo json_encode(['success' => false, 'error' => 'Product already in cart']);
    exit;
}

// Add to cart
insert("INSERT INTO cart (user_id, product_id) VALUES (?, ?)", [current_user_id(), $product_id]);

// Get updated cart count
$cart_count = fetchOne("SELECT COUNT(*) as count FROM cart WHERE user_id = ?", [current_user_id()]);

echo json_encode([
    'success' => true,
    'message' => 'Product added to cart',
    'cart_count' => $cart_count['count']
]);
