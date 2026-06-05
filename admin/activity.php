<?php
/**
 * AKS Digital - Activity Logs (Super Admin Only)
 */

require_once __DIR__ . '/../config.php';
require_super_admin();

$page_title = 'Activity Logs';

// Filters
$user_id = intval($_GET['user'] ?? 0);
$action = sanitize($_GET['action'] ?? '');
$date_from = sanitize($_GET['date_from'] ?? '');
$date_to = sanitize($_GET['date_to'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;

// Build query
$params = [];
$where = ["1=1"];

if ($user_id) {
    $where[] = "al.user_id = ?";
    $params[] = $user_id;
}

if ($action) {
    $where[] = "al.action = ?";
    $params[] = $action;
}

if ($date_from) {
    $where[] = "DATE(al.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where[] = "DATE(al.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = implode(' AND ', $where);

// Get logs
$offset = ($page - 1) * $per_page;
$sql = "SELECT al.*, u.name as user_name, u.email as user_email 
    FROM activity_logs al 
    LEFT JOIN users u ON al.user_id = u.id 
    WHERE {$where_clause} 
    ORDER BY al.created_at DESC 
    LIMIT ? OFFSET ?";

$log_params = array_merge($params, [$per_page, $offset]);
$logs = fetchAll($sql, $log_params);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM activity_logs al WHERE {$where_clause}";
$count_result = fetchOne($count_sql, $params);
$total_logs = $count_result['total'];
$total_pages = ceil($total_logs / $per_page);

// Get unique actions for filter
$actions = fetchAll("SELECT DISTINCT action FROM activity_logs ORDER BY action");

// Get users for filter
$users = fetchAll("SELECT id, name FROM users WHERE role IN ('admin', 'super_admin') ORDER BY name");

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="fas fa-history me-2"></i>Activity Logs</h4>
    <span class="text-muted">Total: <?php echo number_format($total_logs); ?> entries</span>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <select name="user" class="form-select">
                    <option value="">All Users</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo $user_id == $u['id'] ? 'selected' : ''; ?>>
                        <?php echo $u['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="action" class="form-select">
                    <option value="">All Actions</option>
                    <?php foreach ($actions as $a): ?>
                    <option value="<?php echo $a['action']; ?>" <?php echo $action === $a['action'] ? 'selected' : ''; ?>>
                        <?php echo ucfirst(str_replace('_', ' ', $a['action'])); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" placeholder="From" 
                       value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control" placeholder="To" 
                       value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Entity</th>
                    <th>Description</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): 
                    $action_badges = [
                        'user_registered' => 'success',
                        'user_login' => 'info',
                        'user_logout' => 'secondary',
                        'product_created' => 'success',
                        'product_updated' => 'warning',
                        'product_deleted' => 'danger',
                        'order_created' => 'success',
                        'order_updated' => 'warning',
                        'ticket_created' => 'info',
                        'ticket_replied' => 'primary',
                        'settings_updated' => 'dark'
                    ];
                    $badge_color = $action_badges[$log['action']] ?? 'secondary';
                ?>
                <tr>
                    <td>
                        <small><?php echo format_datetime($log['created_at']); ?></small>
                    </td>
                    <td>
                        <?php if ($log['user_name']): ?>
                        <span class="fw-bold"><?php echo $log['user_name']; ?></span>
                        <br><small class="text-muted"><?php echo $log['user_email']; ?></small>
                        <?php else: ?>
                        <span class="text-muted">System/Guest</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge bg-<?php echo $badge_color; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $log['action'])); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($log['entity_type']): ?>
                        <small><?php echo ucfirst($log['entity_type']); ?> #<?php echo $log['entity_id']; ?></small>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <small><?php echo $log['description'] ?: '-'; ?></small>
                    </td>
                    <td>
                        <small class="font-monospace"><?php echo $log['ip_address'] ?: '-'; ?></small>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($logs)): ?>
    <div class="text-center py-5">
        <i class="fas fa-history fa-3x text-muted mb-3"></i>
        <p class="text-muted">No activity logs found</p>
    </div>
    <?php endif; ?>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="card-footer bg-light">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mb-0">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
