<?php
/**
 * AKS Digital - Admin User View
 */

require_once __DIR__ . '/../config.php';
require_admin();

$user_id = intval($_GET['id'] ?? 0);

if (!$user_id) {
    redirect(ADMIN_URL . '/users.php');
}

$user = fetchOne("SELECT * FROM users WHERE id = ? AND role = 'user'", [$user_id]);

if (!$user) {
    $_SESSION['error_message'] = 'User not found.';
    redirect(ADMIN_URL . '/users.php');
}

// Get user's orders
$orders = fetchAll("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC", [$user_id]);

// Get user's tickets
$tickets = fetchAll("SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC", [$user_id]);

// Calculate totals
$total_spent = fetchOne("SELECT SUM(final_amount) as total FROM orders WHERE user_id = ? AND payment_status = 'completed'", [$user_id]);
$total_orders = fetchOne("SELECT COUNT(*) as total FROM orders WHERE user_id = ?", [$user_id]);

$page_title = 'User: ' . $user['name'];
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="<?php echo ADMIN_URL; ?>/users.php" class="btn btn-sm btn-outline-secondary mb-2">
            <i class="fas fa-arrow-left me-1"></i>Back to Users
        </a>
        <h4 class="fw-bold mb-0"><?php echo $user['name']; ?></h4>
    </div>
    <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?> fs-6">
        <?php echo ucfirst($user['status']); ?>
    </span>
</div>

<div class="row">
    <!-- User Info -->
    <div class="col-lg-4 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 100px; height: 100px;">
                    <i class="fas fa-user fa-3x"></i>
                </div>
                <h5 class="fw-bold mb-1"><?php echo $user['name']; ?></h5>
                <p class="text-muted mb-3"><?php echo $user['email']; ?></p>
                
                <?php if ($user['email_verified']): ?>
                <span class="badge bg-success mb-3"><i class="fas fa-check me-1"></i>Email Verified</span>
                <?php else: ?>
                <span class="badge bg-warning text-dark mb-3"><i class="fas fa-clock me-1"></i>Email Not Verified</span>
                <?php endif; ?>
                
                <hr>
                
                <div class="row text-center">
                    <div class="col-6 border-end">
                        <h5 class="fw-bold text-primary mb-1"><?php echo $total_orders['total']; ?></h5>
                        <small class="text-muted">Total Orders</small>
                    </div>
                    <div class="col-6">
                        <h5 class="fw-bold text-success mb-1"><?php echo format_currency($total_spent['total'] ?? 0); ?></h5>
                        <small class="text-muted">Total Spent</small>
                    </div>
                </div>
                
                <hr>
                
                <div class="text-start">
                    <p class="mb-1"><strong>Phone:</strong> <?php echo $user['phone'] ?: 'N/A'; ?></p>
                    <p class="mb-1"><strong>Joined:</strong> <?php echo format_datetime($user['created_at']); ?></p>
                    <p class="mb-0"><strong>Last Login:</strong> <?php echo $user['last_login'] ? format_datetime($user['last_login']) : 'Never'; ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Orders & Tickets -->
    <div class="col-lg-8">
        <!-- Orders -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-shopping-cart me-2"></i>Orders</h5>
                <span class="badge bg-primary"><?php echo count($orders); ?> total</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($orders)): ?>
                <p class="text-center text-muted py-4 mb-0">No orders yet</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Order #</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                            <tr>
                                <td><span class="fw-bold">#<?php echo $order['order_number']; ?></span></td>
                                <td><?php echo format_currency($order['final_amount']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $order['order_status'] === 'completed' ? 'success' : 
                                            ($order['order_status'] === 'pending' ? 'warning' : 'secondary'); 
                                    ?>"><?php echo ucfirst($order['order_status']); ?></span>
                                </td>
                                <td><?php echo format_date($order['created_at']); ?></td>
                                <td>
                                    <a href="<?php echo ADMIN_URL; ?>/order-view.php?id=<?php echo $order['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Tickets -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-headset me-2"></i>Support Tickets</h5>
                <span class="badge bg-info"><?php echo count($tickets); ?> total</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($tickets)): ?>
                <p class="text-center text-muted py-4 mb-0">No tickets yet</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($tickets, 0, 5) as $ticket): ?>
                            <tr>
                                <td><?php echo truncate($ticket['subject'], 40); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        $status_colors = ['open' => 'danger', 'in_progress' => 'warning', 'resolved' => 'success', 'closed' => 'secondary'];
                                        echo $status_colors[$ticket['status']] ?? 'secondary';
                                    ?>"><?php echo ucfirst($ticket['status']); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        $priority_colors = ['low' => 'info', 'medium' => 'warning', 'high' => 'danger', 'urgent' => 'dark'];
                                        echo $priority_colors[$ticket['priority']] ?? 'secondary';
                                    ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                                </td>
                                <td><?php echo format_date($ticket['created_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
