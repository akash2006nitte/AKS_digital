<?php
/**
 * AKS Digital - Admin Categories Management
 */

require_once __DIR__ . '/../config.php';
require_admin();

$page_title = 'Categories';

$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $category_id = intval($_GET['delete']);
    
    // Check if category has products
    $has_products = fetchOne("SELECT COUNT(*) as count FROM products WHERE category_id = ?", [$category_id]);
    
    if ($has_products['count'] > 0) {
        $_SESSION['error_message'] = 'Cannot delete category with existing products. Please move or delete products first.';
    } else {
        delete("DELETE FROM categories WHERE id = ?", [$category_id]);
        log_activity('category_deleted', 'category', $category_id);
        $_SESSION['success_message'] = 'Category deleted successfully.';
    }
    
    redirect(ADMIN_URL . '/categories.php');
}

// Handle form submission (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $category_id = intval($_POST['category_id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $slug = sanitize($_POST['slug'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $icon = sanitize($_POST['icon'] ?? '');
        $sort_order = intval($_POST['sort_order'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'active');
        
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            // Generate slug if empty
            if (empty($slug)) {
                $slug = generate_slug($name);
            }
            
            // Check if slug exists
            if (slug_exists('categories', $slug, $category_id)) {
                $slug = $slug . '-' . time();
            }
            
            if ($category_id) {
                // Update
                update("UPDATE categories SET name = ?, slug = ?, description = ?, icon = ?, sort_order = ?, status = ? WHERE id = ?",
                    [$name, $slug, $description, $icon, $sort_order, $status, $category_id]
                );
                log_activity('category_updated', 'category', $category_id);
                $success = 'Category updated successfully.';
            } else {
                // Insert
                $new_id = insert("INSERT INTO categories (name, slug, description, icon, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)",
                    [$name, $slug, $description, $icon, $sort_order, $status]
                );
                log_activity('category_created', 'category', $new_id);
                $success = 'Category created successfully.';
            }
        }
    }
}

// Get categories
$categories = fetchAll("SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.sort_order, c.name");

// Get category for editing
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_category = fetchOne("SELECT * FROM categories WHERE id = ?", [intval($_GET['edit'])]);
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Categories</h4>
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
    <!-- Category Form -->
    <div class="col-lg-4 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0"><?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="category_id" value="<?php echo $edit_category['id'] ?? ''; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?php echo htmlspecialchars($edit_category['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input type="text" name="slug" class="form-control"
                               value="<?php echo htmlspecialchars($edit_category['slug'] ?? ''); ?>">
                        <small class="text-muted">Leave empty to auto-generate</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($edit_category['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Icon (FontAwesome Class)</label>
                        <input type="text" name="icon" class="form-control" placeholder="fas fa-folder"
                               value="<?php echo htmlspecialchars($edit_category['icon'] ?? ''); ?>">
                        <small class="text-muted">e.g., fas fa-folder, fab fa-wordpress</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" min="0"
                                   value="<?php echo $edit_category['sort_order'] ?? '0'; ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="active" <?php echo ($edit_category['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($edit_category['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $edit_category ? 'Update Category' : 'Add Category'; ?>
                        </button>
                    </div>
                    
                    <?php if ($edit_category): ?>
                    <div class="d-grid mt-2">
                        <a href="<?php echo ADMIN_URL; ?>/categories.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Categories List -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Category</th>
                            <th>Slug</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if ($category['icon']): ?>
                                    <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                        <i class="<?php echo $category['icon']; ?> text-primary"></i>
                                    </div>
                                    <?php endif; ?>
                                    <span class="fw-bold"><?php echo $category['name']; ?></span>
                                </div>
                            </td>
                            <td><code><?php echo $category['slug']; ?></code></td>
                            <td>
                                <span class="badge bg-info"><?php echo $category['product_count']; ?> products</span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $category['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($category['status']); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?php echo ADMIN_URL; ?>/categories.php?edit=<?php echo $category['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?php echo ADMIN_URL; ?>/categories.php?delete=<?php echo $category['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Are you sure you want to delete this category?')" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (empty($categories)): ?>
            <div class="text-center py-5">
                <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                <p class="text-muted">No categories found</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
