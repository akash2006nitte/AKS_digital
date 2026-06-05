<?php
/**
 * AKS Digital - User Notifications Page
 */

require_once __DIR__ . '/config.php';
require_login();

// Mark single notification as read
if (isset($_GET['id'])) {
    $notification_id = intval($_GET['id']);
    mark_notification_read($notification_id, $_SESSION['user_id']);
}

// Mark all as read
if (isset($_GET['mark_all'])) {
    mark_all_notifications_read($_SESSION['user_id']);
    $_SESSION['success_message'] = 'All notifications marked as read.';
    redirect(BASE_URL . '/notifications.php');
}

$page_title = 'Notifications';

// Get all notifications
$all_notifications = fetchAll("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC", [$_SESSION['user_id']]);

include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h4 class="fw-bold mb-0"><i class="fas fa-bell me-2"></i>Notifications</h4>
                        <?php if (get_unread_notification_count($_SESSION['user_id']) > 0): ?>
                            <a href="<?php echo BASE_URL; ?>/notifications.php?mark_all=1" class="btn btn-outline-primary btn-sm">
                                Mark all as read
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($all_notifications)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No notifications yet</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($all_notifications as $notification): ?>
                                    <div class="list-group-item py-3 <?php echo $notification['is_read'] ? '' : 'bg-light'; ?>">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-shrink-0">
                                                <?php if ($notification['type'] === 'ticket_reply'): ?>
                                                    <i class="fas fa-reply text-primary fa-lg"></i>
                                                <?php elseif ($notification['type'] === 'ticket_status'): ?>
                                                    <i class="fas fa-ticket-alt text-info fa-lg"></i>
                                                <?php elseif ($notification['type'] === 'order_status'): ?>
                                                    <i class="fas fa-box text-success fa-lg"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-bell text-secondary fa-lg"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1 <?php echo $notification['is_read'] ? '' : 'fw-bold'; ?>">
                                                            <?php echo $notification['title']; ?>
                                                            <?php if (!$notification['is_read']): ?>
                                                                <span class="badge bg-danger ms-2">New</span>
                                                            <?php endif; ?>
                                                        </h6>
                                                        <p class="mb-1 text-muted"><?php echo $notification['message']; ?></p>
                                                        <small class="text-muted">
                                                            <?php echo format_datetime($notification['created_at']); ?>
                                                        </small>
                                                    </div>
                                                    <?php if ($notification['link']): ?>
                                                        <a href="<?php echo BASE_URL . $notification['link']; ?>" class="btn btn-outline-primary btn-sm">
                                                            View
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
