<?php
/**
 * AKS Digital - Invoice Page
 */

require_once __DIR__ . '/config.php';
require_auth();

$order_number = sanitize($_GET['order'] ?? '');

if (empty($order_number)) {
    redirect(BASE_URL . '/orders.php');
}

// Get order
$order = fetchOne("SELECT o.*, u.name as user_name, u.email as user_email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.order_number = ? AND o.user_id = ?", 
    [$order_number, current_user_id()]);

if (!$order) {
    $_SESSION['error_message'] = 'Invoice not found.';
    redirect(BASE_URL . '/orders.php');
}

// Get order items
$items = fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);

$page_title = 'Invoice #' . $order_number;

// Check if PDF download requested
if (isset($_GET['format']) && $_GET['format'] === 'pdf') {
    // For now, just show the invoice. In production, use a PDF library like mPDF or TCPDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="invoice-' . $order_number . '.pdf"');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $order_number; ?> - <?php echo $settings['site_name'] ?? 'AKS Digital'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
        }
        .invoice-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <!-- Print Actions -->
        <div class="no-print d-flex justify-content-between mb-4">
            <a href="<?php echo BASE_URL; ?>/orders.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i>Back to Orders
            </a>
            <div>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print me-2"></i>Print Invoice
                </button>
            </div>
        </div>
        
        <!-- Invoice -->
        <div class="card border-0 shadow-lg">
            <div class="invoice-header">
                <div class="row">
                    <div class="col-md-6">
                        <h2 class="fw-bold mb-2"><?php echo $settings['site_name'] ?? 'AKS Digital'; ?></h2>
                        <p class="mb-0 opacity-75">Digital Products Marketplace</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <h1 class="fw-bold mb-2">INVOICE</h1>
                        <p class="mb-0 opacity-75">#<?php echo $order_number; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card-body p-4 p-md-5">
                <!-- Invoice Details -->
                <div class="row mb-5">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-muted mb-3">BILLED TO</h6>
                        <p class="mb-1 fw-bold"><?php echo $order['billing_name'] ?? $order['user_name']; ?></p>
                        <p class="mb-1"><?php echo $order['billing_email'] ?? $order['user_email']; ?></p>
                        <?php if ($order['billing_phone']): ?>
                        <p class="mb-1"><?php echo $order['billing_phone']; ?></p>
                        <?php endif; ?>
                        <?php if ($order['billing_address']): ?>
                        <p class="mb-0"><?php echo nl2br($order['billing_address']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <h6 class="fw-bold text-muted mb-3">INVOICE DETAILS</h6>
                        <p class="mb-1"><strong>Invoice Date:</strong> <?php echo format_date($order['created_at']); ?></p>
                        <p class="mb-1"><strong>Order Date:</strong> <?php echo format_date($order['created_at']); ?></p>
                        <p class="mb-1"><strong>Order Status:</strong> <?php echo ucfirst($order['order_status']); ?></p>
                        <p class="mb-0"><strong>Payment Status:</strong> <?php echo ucfirst($order['payment_status']); ?></p>
                    </div>
                </div>
                
                <!-- Items Table -->
                <div class="table-responsive mb-4">
                    <table class="table">
                        <thead class="bg-light">
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo $item['product_name']; ?></td>
                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                <td class="text-end"><?php echo format_currency($item['product_price']); ?></td>
                                <td class="text-end"><?php echo format_currency($item['total_price']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Totals -->
                <div class="row justify-content-end">
                    <div class="col-md-5">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span><?php echo format_currency($order['total_amount']); ?></span>
                        </div>
                        <?php if ($order['coupon_discount'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Discount (<?php echo $order['coupon_code']; ?>):</span>
                            <span>-<?php echo format_currency($order['coupon_discount']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax:</span>
                            <span><?php echo format_currency($order['tax_amount']); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total:</span>
                            <span><?php echo format_currency($order['final_amount']); ?></span>
                        </div>
                    </div>
                </div>
                
                <?php if ($order['notes']): ?>
                <div class="mt-4">
                    <h6 class="fw-bold">Notes:</h6>
                    <p class="text-muted"><?php echo nl2br($order['notes']); ?></p>
                </div>
                <?php endif; ?>
                
                <!-- Footer -->
                <hr class="mt-5">
                <div class="text-center text-muted">
                    <p class="mb-1">Thank you for your business!</p>
                    <p class="small mb-0">
                        <?php echo $settings['site_name'] ?? 'AKS Digital'; ?> | 
                        <?php echo $settings['contact_email'] ?? 'support@aksdigital.com'; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
