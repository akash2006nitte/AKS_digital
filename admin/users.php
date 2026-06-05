<?php
/**
 * AKS Digital - Admin Users Management
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Users';

// Handle user status toggle
if (isset($_GET['toggle_status'])) {
    $user_id = intval($_GET['toggle_status']);
    $current = fetchOne("SELECT status FROM users WHERE id = ? AND role = 'user'", [$user_id]);
    
    if ($current) {
        $new_status = $current['status'] === 'active' ? 'blocked' : 'active';
        update("UPDATE users SET status = ? WHERE id = ?", [$new_status, $user_id]);
        log_activity('user_status_changed', 'user', $user_id, "Status: {$new_status}");
        $_SESSION['success_message'] = 'User status updated.';
    }
    
    redirect(ADMIN_URL . '/users.php');
}

// Filters
$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 15;

// Build query
$params = ["user"]; // role = user
$where = ["role = ?"];

if ($search) {
    $where[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($status) {
    $where[] = "status = ?";
    $params[] = $status;
}

$where_clause = implode(' AND ', $where);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users WHERE {$where_clause}";
$count_result = fetchOne($count_sql, $params);
$total_users = $count_result['total'];
$total_pages = ceil($total_users / $per_page);

// Get users
$offset = ($page - 1) * $per_page;
$sql = "SELECT u.*, 
    (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count,
    (SELECT SUM(final_amount) FROM orders WHERE user_id = u.id AND payment_status = 'completed') as total_spent
    FROM users u 
    WHERE {$where_clause} 
    ORDER BY u.created_at DESC 
    LIMIT ? OFFSET ?";

$user_params = array_merge($params, [$per_page, $offset]);
$users = fetchAll($sql, $user_params);

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Users</h4>
    <span class="text-muted">Total: <?php echo number_format($total_users); ?> users</span>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Search by name, email, or phone..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="blocked" <?php echo $status === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr>
                    <th>User</th>
                    <th>Contact</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Joined</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <span class="fw-bold"><?php echo $user['name']; ?></span>
                                <?php if ($user['email_verified']): ?>
                                <i class="fas fa-check-circle text-success ms-1" title="Verified"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <p class="mb-0"><?php echo $user['email']; ?></p>
                        <?php if ($user['phone']): ?>
                        <small class="text-muted"><?php echo $user['phone']; ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge bg-info"><?php echo $user['order_count']; ?> orders</span>
                    </td>
                    <td>
                        <span class="fw-bold"><?php echo format_currency($user['total_spent'] ?? 0); ?></span>
                    </td>
                    <td>
                        <?php echo format_date($user['created_at']); ?>
                    </td>
                    <td>
                        <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                            <?php echo ucfirst($user['status']); ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="<?php echo ADMIN_URL; ?>/user-view.php?id=<?php echo $user['id']; ?>" 
                           class="btn btn-sm btn-outline-primary me-1" title="View Details">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="<?php echo ADMIN_URL; ?>/users.php?toggle_status=<?php echo $user['id']; ?>" 
                           class="btn btn-sm btn-outline-<?php echo $user['status'] === 'active' ? 'danger' : 'success'; ?>" 
                           onclick="return confirm('<?php echo $user['status'] === 'active' ? 'Block' : 'Activate'; ?> this user?')" 
                           title="<?php echo $user['status'] === 'active' ? 'Block' : 'Activate'; ?>">
                            <i class="fas fa-<?php echo $user['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($users)): ?>
    <div class="text-center py-5">
        <i class="fas fa-users fa-3x text-muted mb-3"></i>
        <p class="text-muted">No users found</p>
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
