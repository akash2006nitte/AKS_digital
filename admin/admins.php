<?php
/**
 * AKS Digital - Admin Management (Super Admin Only)
 */

require_once __DIR__ . '/../config.php';
require_super_admin();

$page_title = 'Manage Admins';

$error = '';
$success = '';

// Handle add new admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitize($_POST['role'] ?? 'admin');
        
        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } elseif (!is_valid_email($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            // Check if email exists
            $existing = fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
            if ($existing) {
                $error = 'Email already registered.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $new_id = insert("INSERT INTO users (name, email, password, role, status, email_verified) VALUES (?, ?, ?, ?, 'active', 1)",
                    [$name, $email, $hashed_password, $role]
                );
                log_activity('admin_created', 'user', $new_id);
                $success = 'Admin user created successfully.';
            }
        }
    }
}

// Handle delete admin
if (isset($_GET['delete'])) {
    $admin_id = intval($_GET['delete']);
    
    // Prevent self-deletion
    if ($admin_id === current_user_id()) {
        $_SESSION['error_message'] = 'You cannot delete your own account.';
    } else {
        delete("DELETE FROM users WHERE id = ? AND role IN ('admin', 'super_admin')", [$admin_id]);
        log_activity('admin_deleted', 'user', $admin_id);
        $_SESSION['success_message'] = 'Admin deleted successfully.';
    }
    
    redirect(ADMIN_URL . '/admins.php');
}

// Get all admins
$admins = fetchAll("SELECT * FROM users WHERE role IN ('admin', 'super_admin') ORDER BY created_at DESC");

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="fas fa-user-shield me-2"></i>Manage Admins</h4>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error_message']; ?>
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

<div class="row">
    <!-- Add Admin Form -->
    <div class="col-lg-4 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0"><i class="fas fa-plus-circle me-2"></i>Add New Admin</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="admin">Admin</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="add_admin" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Create Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body">
                <h6 class="fw-bold">Role Permissions</h6>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i><strong>Admin:</strong> Manage products, orders, users, support</li>
                    <li><i class="fas fa-check text-success me-2"></i><strong>Super Admin:</strong> All permissions + manage admins, view logs</li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Admins List -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Admin</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $admin): ?>
                        <tr class="<?php echo $admin['id'] === current_user_id() ? 'table-primary' : ''; ?>">
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                        <i class="fas fa-user-shield"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold"><?php echo $admin['name']; ?></span>
                                        <?php if ($admin['id'] === current_user_id()): ?>
                                        <span class="badge bg-primary ms-1">You</span>
                                        <?php endif; ?>
                                        <br><small class="text-muted"><?php echo $admin['email']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $admin['role'] === 'super_admin' ? 'danger' : 'warning'; ?> text-dark">
                                    <?php echo ucfirst(str_replace('_', ' ', $admin['role'])); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $admin['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($admin['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $admin['last_login'] ? format_datetime($admin['last_login']) : 'Never'; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($admin['id'] !== current_user_id()): ?>
                                <a href="<?php echo ADMIN_URL; ?>/admins.php?delete=<?php echo $admin['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Delete this admin? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
