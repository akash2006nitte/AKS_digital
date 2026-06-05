<?php
/**
 * AKS Digital - Admin Support Tickets
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Support Tickets';

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_ticket'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $message = sanitize($_POST['reply_message'] ?? '');
        
        if (!empty($message)) {
            insert("INSERT INTO ticket_replies (ticket_id, user_id, message, is_admin) VALUES (?, ?, ?, 1)",
                [$ticket_id, current_user_id(), $message]
            );
            
            // Update ticket status
            update("UPDATE tickets SET status = 'in_progress', updated_at = NOW() WHERE id = ?", [$ticket_id]);
            
            // Send notification to ticket owner
            $ticket = fetchOne("SELECT user_id, subject FROM tickets WHERE id = ?", [$ticket_id]);
            if ($ticket) {
                send_notification(
                    $ticket['user_id'],
                    'ticket_reply',
                    'New Reply to Your Support Ticket',
                    'Admin has replied to your ticket: ' . $ticket['subject'],
                    BASE_URL . '/tickets.php?ticket=' . $ticket_id
                );
            }
            
            log_activity('ticket_replied', 'ticket', $ticket_id);
            $_SESSION['success_message'] = 'Reply sent successfully.';
        }
        
        redirect(ADMIN_URL . '/tickets.php' . ($ticket_id ? '?ticket=' . $ticket_id : ''));
    }
}

// Handle status update
if (isset($_GET['status']) && isset($_GET['ticket'])) {
    $ticket_id = intval($_GET['ticket']);
    $status = sanitize($_GET['status']);
    
    if (in_array($status, ['open', 'in_progress', 'resolved', 'closed'])) {
        $resolved_at = $status === 'resolved' ? date('Y-m-d H:i:s') : null;
        update("UPDATE tickets SET status = ?, resolved_at = ? WHERE id = ?", [$status, $resolved_at, $ticket_id]);
        
        // Send notification to ticket owner
        $ticket = fetchOne("SELECT user_id, subject FROM tickets WHERE id = ?", [$ticket_id]);
        if ($ticket) {
            $status_text = ucfirst(str_replace('_', ' ', $status));
            send_notification(
                $ticket['user_id'],
                'ticket_status',
                'Ticket Status Updated',
                'Your ticket "' . $ticket['subject'] . '" has been marked as ' . $status_text,
                BASE_URL . '/tickets.php?ticket=' . $ticket_id
            );
        }
        
        log_activity('ticket_status_changed', 'ticket', $ticket_id, "Status: {$status}");
        $_SESSION['success_message'] = 'Ticket status updated.';
    }
    
    redirect(ADMIN_URL . '/tickets.php');
}

// Filters
$status_filter = sanitize($_GET['status'] ?? '');
$priority_filter = sanitize($_GET['priority'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 15;

// Build query
$params = [];
$where = ["1=1"];

if ($status_filter) {
    $where[] = "t.status = ?";
    $params[] = $status_filter;
}

if ($priority_filter) {
    $where[] = "t.priority = ?";
    $params[] = $priority_filter;
}

$where_clause = implode(' AND ', $where);

// Get tickets
$offset = ($page - 1) * $per_page;
$sql = "SELECT t.*, u.name as user_name, u.email as user_email,
    (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = t.id AND is_admin = 0) as user_replies,
    (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = t.id AND is_admin = 1) as admin_replies
    FROM tickets t 
    JOIN users u ON t.user_id = u.id 
    WHERE {$where_clause} 
    ORDER BY 
        CASE t.priority 
            WHEN 'urgent' THEN 1 
            WHEN 'high' THEN 2 
            WHEN 'medium' THEN 3 
            ELSE 4 
        END,
        t.created_at DESC 
    LIMIT ? OFFSET ?";

$ticket_params = array_merge($params, [$per_page, $offset]);
$tickets = fetchAll($sql, $ticket_params);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM tickets t WHERE {$where_clause}";
$count_result = fetchOne($count_sql, $params);
$total_tickets = $count_result['total'];
$total_pages = ceil($total_tickets / $per_page);

// View single ticket
$view_ticket = null;
$replies = [];
if (isset($_GET['ticket'])) {
    $ticket_id = intval($_GET['ticket']);
    $view_ticket = fetchOne("SELECT t.*, u.name as user_name, u.email as user_email, u.phone 
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.id = ?", [$ticket_id]);
    
    if ($view_ticket) {
        $replies = fetchAll("SELECT tr.*, u.name, u.avatar, u.role 
            FROM ticket_replies tr 
            JOIN users u ON tr.user_id = u.id 
            WHERE tr.ticket_id = ? ORDER BY tr.created_at ASC", [$ticket_id]);
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Support Tickets</h4>
    <div class="d-flex gap-2">
        <a href="<?php echo ADMIN_URL; ?>/tickets.php?status=open" class="btn btn-danger">
            <i class="fas fa-folder-open me-2"></i>Open
        </a>
        <a href="<?php echo ADMIN_URL; ?>/tickets.php?priority=urgent" class="btn btn-warning text-dark">
            <i class="fas fa-exclamation-triangle me-2"></i>Urgent
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<?php if ($view_ticket): ?>
<!-- Single Ticket View -->
<a href="<?php echo ADMIN_URL; ?>/tickets.php" class="btn btn-outline-secondary mb-3">
    <i class="fas fa-arrow-left me-2"></i>Back to Tickets
</a>

<div class="row">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h5 class="fw-bold mb-1"><?php echo $view_ticket['subject']; ?></h5>
                    <small class="text-muted">#<?php echo $view_ticket['id']; ?> | Created <?php echo format_datetime($view_ticket['created_at']); ?></small>
                </div>
                <div class="d-flex gap-2 mt-2 mt-md-0">
                    <?php 
                    $status_badges = [
                        'open' => 'danger',
                        'in_progress' => 'warning',
                        'resolved' => 'success',
                        'closed' => 'secondary'
                    ];
                    $priority_badges = [
                        'low' => 'info',
                        'medium' => 'warning',
                        'high' => 'danger',
                        'urgent' => 'dark'
                    ];
                    ?>
                    <span class="badge bg-<?php echo $status_badges[$view_ticket['status']] ?? 'secondary'; ?>">
                        <?php echo ucfirst($view_ticket['status']); ?>
                    </span>
                    <span class="badge bg-<?php echo $priority_badges[$view_ticket['priority']] ?? 'secondary'; ?>">
                        <?php echo ucfirst($view_ticket['priority']); ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <!-- Original Message -->
                <div class="d-flex mb-4">
                    <div class="flex-shrink-0">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($view_ticket['user_name']); ?>" 
                             class="rounded-circle" width="50" height="50" alt="Avatar">
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <div class="bg-light rounded p-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold"><?php echo $view_ticket['user_name']; ?></span>
                                <small class="text-muted"><?php echo format_datetime($view_ticket['created_at']); ?></small>
                            </div>
                            <p class="mb-0"><?php echo nl2br($view_ticket['message']); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Replies -->
                <?php foreach ($replies as $reply): 
                    $is_admin = $reply['is_admin'];
                ?>
                <div class="d-flex mb-4 <?php echo $is_admin ? '' : 'flex-row-reverse'; ?>">
                    <div class="flex-shrink-0">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($reply['name']); ?>" 
                             class="rounded-circle" width="50" height="50" alt="Avatar">
                    </div>
                    <div class="flex-grow-1 <?php echo $is_admin ? 'ms-3' : 'me-3'; ?>">
                        <div class="<?php echo $is_admin ? 'bg-primary bg-opacity-10' : 'bg-light'; ?> rounded p-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold">
                                    <?php echo $reply['name']; ?>
                                    <?php if ($is_admin): ?>
                                    <span class="badge bg-primary ms-1">Support</span>
                                    <?php endif; ?>
                                </span>
                                <small class="text-muted"><?php echo format_datetime($reply['created_at']); ?></small>
                            </div>
                            <p class="mb-0"><?php echo nl2br($reply['message']); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if ($view_ticket['status'] !== 'closed' && $view_ticket['status'] !== 'resolved'): ?>
                <!-- Reply Form -->
                <form method="POST" action="" class="mt-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="ticket_id" value="<?php echo $view_ticket['id']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Add Reply</label>
                        <textarea name="reply_message" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" name="reply_ticket" class="btn btn-primary">
                            <i class="fas fa-reply me-2"></i>Send Reply
                        </button>
                        <a href="<?php echo ADMIN_URL; ?>/tickets.php?ticket=<?php echo $view_ticket['id']; ?>&status=resolved" 
                           class="btn btn-success" onclick="return confirm('Mark this ticket as resolved?')">
                            <i class="fas fa-check me-2"></i>Mark Resolved
                        </a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Customer Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Customer Information</h5>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Name:</strong> <?php echo $view_ticket['user_name']; ?></p>
                <p class="mb-1"><strong>Email:</strong> <?php echo $view_ticket['user_email']; ?></p>
                <?php if ($view_ticket['phone']): ?>
                <p class="mb-1"><strong>Phone:</strong> <?php echo $view_ticket['phone']; ?></p>
                <?php endif; ?>
                <hr>
                <a href="<?php echo ADMIN_URL; ?>/user-view.php?id=<?php echo $view_ticket['user_id']; ?>" 
                   class="btn btn-outline-primary w-100">
                    <i class="fas fa-user me-2"></i>View Customer
                </a>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">Ticket Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if ($view_ticket['status'] === 'open'): ?>
                    <a href="<?php echo ADMIN_URL; ?>/tickets.php?ticket=<?php echo $view_ticket['id']; ?>&status=in_progress" 
                       class="btn btn-warning">
                        <i class="fas fa-clock me-2"></i>Mark In Progress
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($view_ticket['status'] !== 'resolved' && $view_ticket['status'] !== 'closed'): ?>
                    <a href="<?php echo ADMIN_URL; ?>/tickets.php?ticket=<?php echo $view_ticket['id']; ?>&status=resolved" 
                       class="btn btn-success">
                        <i class="fas fa-check me-2"></i>Mark Resolved
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($view_ticket['status'] !== 'closed'): ?>
                    <a href="<?php echo ADMIN_URL; ?>/tickets.php?ticket=<?php echo $view_ticket['id']; ?>&status=closed" 
                       class="btn btn-secondary">
                        <i class="fas fa-lock me-2"></i>Close Ticket
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($view_ticket['status'] === 'closed' || $view_ticket['status'] === 'resolved'): ?>
                    <a href="<?php echo ADMIN_URL; ?>/tickets.php?ticket=<?php echo $view_ticket['id']; ?>&status=open" 
                       class="btn btn-info">
                        <i class="fas fa-folder-open me-2"></i>Reopen Ticket
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Tickets List -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>>Open</option>
                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>
            <div class="col-md-4">
                <select name="priority" class="form-select">
                    <option value="">All Priorities</option>
                    <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Ticket</th>
                    <th>Customer</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Replies</th>
                    <th>Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $ticket): 
                    $status_badges = [
                        'open' => 'danger',
                        'in_progress' => 'warning',
                        'resolved' => 'success',
                        'closed' => 'secondary'
                    ];
                    $priority_badges = [
                        'low' => 'info',
                        'medium' => 'warning',
                        'high' => 'danger',
                        'urgent' => 'dark'
                    ];
                ?>
                <tr>
                    <td>
                        <span class="fw-bold"><?php echo truncate($ticket['subject'], 40); ?></span>
                    </td>
                    <td>
                        <span><?php echo $ticket['user_name']; ?></span>
                        <br><small class="text-muted"><?php echo $ticket['user_email']; ?></small>
                    </td>
                    <td>
                        <span class="badge bg-<?php echo $priority_badges[$ticket['priority']] ?? 'secondary'; ?>">
                            <?php echo ucfirst($ticket['priority']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-<?php echo $status_badges[$ticket['status']] ?? 'secondary'; ?>">
                            <?php echo ucfirst($ticket['status']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-primary"><?php echo $ticket['admin_replies']; ?> staff</span>
                        <span class="badge bg-secondary"><?php echo $ticket['user_replies']; ?> customer</span>
                    </td>
                    <td><?php echo format_datetime($ticket['created_at']); ?></td>
                    <td class="text-end">
                        <a href="<?php echo ADMIN_URL; ?>/tickets.php?ticket=<?php echo $ticket['id']; ?>" 
                           class="btn btn-sm btn-outline-primary" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($tickets)): ?>
    <div class="text-center py-5">
        <i class="fas fa-headset fa-3x text-muted mb-3"></i>
        <p class="text-muted">No tickets found</p>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
