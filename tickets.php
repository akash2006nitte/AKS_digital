<?php
/**
 * AKS Digital - Support Tickets Page
 */

require_once __DIR__ . '/config.php';
require_auth();

$error = '';
$success = '';

// Handle new ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_ticket'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $subject = sanitize($_POST['subject'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        $priority = sanitize($_POST['priority'] ?? 'medium');
        
        if (empty($subject) || empty($message)) {
            $error = 'Please fill in all fields.';
        } else {
            $ticket_id = insert("INSERT INTO tickets (user_id, subject, message, priority) VALUES (?, ?, ?, ?)",
                [current_user_id(), $subject, $message, $priority]
            );
            
            log_activity('ticket_created', 'ticket', $ticket_id);
            $success = 'Ticket created successfully! We will respond shortly.';
        }
    }
}

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_ticket'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $message = sanitize($_POST['reply_message'] ?? '');
        
        if (empty($message)) {
            $error = 'Please enter a message.';
        } else {
            // Verify ticket belongs to user
            $ticket = fetchOne("SELECT * FROM tickets WHERE id = ? AND user_id = ?", [$ticket_id, current_user_id()]);
            
            if ($ticket) {
                insert("INSERT INTO ticket_replies (ticket_id, user_id, message) VALUES (?, ?, ?)",
                    [$ticket_id, current_user_id(), $message]
                );
                
                // Update ticket status
                update("UPDATE tickets SET status = 'open', updated_at = NOW() WHERE id = ?", [$ticket_id]);
                
                $success = 'Reply sent successfully!';
            } else {
                $error = 'Ticket not found.';
            }
        }
    }
}

// Get tickets
$tickets = fetchAll("SELECT t.*, 
    (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = t.id AND is_admin = 1) as admin_replies,
    (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = t.id) as total_replies
    FROM tickets t WHERE t.user_id = ? ORDER BY t.created_at DESC", [current_user_id()]);

// Get ticket details if viewing single ticket
$view_ticket = null;
$replies = [];
if (isset($_GET['ticket'])) {
    $ticket_id = intval($_GET['ticket']);
    $view_ticket = fetchOne("SELECT * FROM tickets WHERE id = ? AND user_id = ?", [$ticket_id, current_user_id()]);
    
    if ($view_ticket) {
        $replies = fetchAll("SELECT tr.*, u.name, u.avatar 
            FROM ticket_replies tr 
            JOIN users u ON tr.user_id = u.id 
            WHERE tr.ticket_id = ? ORDER BY tr.created_at ASC", [$ticket_id]);
    }
}

$page_title = 'Support Tickets';
include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <h1 class="fw-bold mb-4"><i class="fas fa-headset me-2"></i>Support Tickets</h1>
        
        <?php if ($error): ?>
            <?php echo show_alert($error, 'error'); ?>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <?php echo show_alert($success, 'success'); ?>
        <?php endif; ?>
        
        <?php if ($view_ticket): ?>
        <!-- Single Ticket View -->
        <a href="<?php echo BASE_URL; ?>/tickets.php" class="btn btn-outline-primary mb-4">
            <i class="fas fa-arrow-left me-2"></i>Back to Tickets
        </a>
        
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h5 class="fw-bold mb-1"><?php echo $view_ticket['subject']; ?></h5>
                    <small class="text-muted">
                        #<?php echo $view_ticket['id']; ?> | Created <?php echo format_datetime($view_ticket['created_at']); ?>
                    </small>
                </div>
                <div class="mt-2 mt-sm-0">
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
                    <span class="badge bg-<?php echo $status_badges[$view_ticket['status']] ?? 'secondary'; ?> me-2">
                        <?php echo ucfirst($view_ticket['status']); ?>
                    </span>
                    <span class="badge bg-<?php echo $priority_badges[$view_ticket['priority']] ?? 'secondary'; ?>">
                        <?php echo ucfirst($view_ticket['priority']); ?> Priority
                    </span>
                </div>
            </div>
            <div class="card-body">
                <!-- Original Message -->
                <div class="d-flex mb-4">
                    <div class="flex-shrink-0">
                        <img src="<?php echo current_user()['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode(current_user()['name']); ?>" 
                             class="rounded-circle" width="50" height="50" alt="Avatar">
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <div class="bg-light rounded p-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold">You</span>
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
                        <img src="<?php echo $reply['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($reply['name']); ?>" 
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
                        <label class="form-label">Add Reply</label>
                        <textarea name="reply_message" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <button type="submit" name="reply_ticket" class="btn btn-primary">
                        <i class="fas fa-reply me-2"></i>Send Reply
                    </button>
                </form>
                <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>This ticket has been <?php echo $view_ticket['status']; ?>. 
                    If you need further assistance, please create a new ticket.
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Tickets List -->
        <div class="row">
            <!-- Create Ticket Form -->
            <div class="col-lg-4 mb-4">
                <div class="card border-0 shadow-sm sticky-top" style="top: 100px;">
                    <div class="card-header bg-white">
                        <h5 class="fw-bold mb-0"><i class="fas fa-plus-circle me-2"></i>Create New Ticket</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            
                            <div class="mb-3">
                                <label class="form-label">Subject *</label>
                                <input type="text" name="subject" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-select">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Message *</label>
                                <textarea name="message" class="form-control" rows="5" required></textarea>
                            </div>
                            
                            <button type="submit" name="create_ticket" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane me-2"></i>Submit Ticket
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Tickets List -->
            <div class="col-lg-8">
                <?php if (empty($tickets)): ?>
                <div class="card border-0 shadow-sm text-center py-5">
                    <div class="card-body">
                        <i class="fas fa-ticket-alt fa-4x text-muted mb-4"></i>
                        <h3 class="text-muted mb-3">No tickets yet</h3>
                        <p class="text-muted mb-4">You haven't created any support tickets yet.</p>
                    </div>
                </div>
                <?php else: ?>
                <div class="card border-0 shadow-sm">
                    <div class="list-group list-group-flush">
                        <?php foreach ($tickets as $ticket): 
                            $status_badges = [
                                'open' => 'danger',
                                'in_progress' => 'warning',
                                'resolved' => 'success',
                                'closed' => 'secondary'
                            ];
                        ?>
                        <a href="<?php echo BASE_URL; ?>/tickets.php?ticket=<?php echo $ticket['id']; ?>" 
                           class="list-group-item list-group-item-action p-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="fw-bold mb-1"><?php echo $ticket['subject']; ?></h6>
                                    <p class="text-muted small mb-2">
                                        #<?php echo $ticket['id']; ?> | Created <?php echo format_date($ticket['created_at']); ?>
                                    </p>
                                    <p class="mb-0 small">
                                        <i class="fas fa-comments me-1"></i><?php echo $ticket['total_replies']; ?> replies
                                        <?php if ($ticket['admin_replies'] > 0): ?>
                                        <span class="badge bg-primary ms-2"><?php echo $ticket['admin_replies']; ?> from support</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <span class="badge bg-<?php echo $status_badges[$ticket['status']] ?? 'secondary'; ?>">
                                    <?php echo ucfirst($ticket['status']); ?>
                                </span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
