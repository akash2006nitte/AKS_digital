<?php
/**
 * AKS Digital - Admin Product Form (Add/Edit)
 */

require_once __DIR__ . '/../config.php';
require_admin();

$product_id = intval($_GET['id'] ?? 0);
$is_edit = $product_id > 0;

$page_title = $is_edit ? 'Edit Product' : 'Add New Product';

// Get product for editing
$product = null;
if ($is_edit) {
    $product = fetchOne("SELECT * FROM products WHERE id = ?", [$product_id]);
    if (!$product) {
        $_SESSION['error_message'] = 'Product not found.';
        redirect(ADMIN_URL . '/products.php');
    }
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $slug = sanitize($_POST['slug'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0);
        $description = $_POST['description'] ?? '';
        $short_description = sanitize($_POST['short_description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $sale_price = floatval($_POST['sale_price'] ?? 0);
        $demo_url = sanitize($_POST['demo_url'] ?? '');
        $download_limit = intval($_POST['download_limit'] ?? 0);
        $featured = isset($_POST['featured']) ? 1 : 0;
        $popular = isset($_POST['popular']) ? 1 : 0;
        $status = sanitize($_POST['status'] ?? 'active');
        
        // Generate slug if empty
        if (empty($slug)) {
            $slug = generate_slug($name);
        }
        
        // Check if slug exists
        if (slug_exists('products', $slug, $product_id)) {
            $slug = $slug . '-' . time();
        }
        
        // Handle screenshots
        $screenshots = [];
        if (!empty($_POST['screenshots'])) {
            $screenshots = array_map('trim', explode('\n', $_POST['screenshots']));
            $screenshots = array_filter($screenshots);
        }
        
        // Handle file upload
        $download_file = $product['download_file'] ?? '';
        if (isset($_FILES['download_file']) && $_FILES['download_file']['tmp_name']) {
            $upload = upload_file($_FILES['download_file'], 'products', [], 52428800); // 50MB limit
            if ($upload['success']) {
                $download_file = 'uploads/products/' . $upload['filename'];
            } else {
                $error = $upload['error'];
            }
        }
        
        if (empty($error)) {
            $screenshots_json = json_encode($screenshots);
            
            if ($is_edit) {
                // Update product
                update("UPDATE products SET 
                    name = ?, slug = ?, category_id = ?, description = ?, short_description = ?,
                    price = ?, sale_price = ?, screenshots = ?, demo_url = ?, download_file = ?,
                    download_limit = ?, featured = ?, popular = ?, status = ?
                    WHERE id = ?",
                    [$name, $slug, $category_id, $description, $short_description,
                     $price, $sale_price > 0 ? $sale_price : null, $screenshots_json, $demo_url, $download_file,
                     $download_limit, $featured, $popular, $status, $product_id]
                );
                
                log_activity('product_updated', 'product', $product_id);
                $success = 'Product updated successfully.';
            } else {
                // Insert product
                $new_id = insert("INSERT INTO products 
                    (name, slug, category_id, description, short_description, price, sale_price, 
                     screenshots, demo_url, download_file, download_limit, featured, popular, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$name, $slug, $category_id, $description, $short_description,
                     $price, $sale_price > 0 ? $sale_price : null, $screenshots_json, $demo_url, $download_file,
                     $download_limit, $featured, $popular, $status]
                );
                
                log_activity('product_created', 'product', $new_id);
                $success = 'Product created successfully.';
                
                // Redirect to edit page
                redirect(ADMIN_URL . '/product-form.php?id=' . $new_id);
            }
        }
    }
}

// Get categories
$categories = fetchAll("SELECT * FROM categories WHERE status = 'active' ORDER BY name");

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><?php echo $page_title; ?></h4>
    <a href="<?php echo ADMIN_URL; ?>/products.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Products
    </a>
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

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            
            <div class="row">
                <div class="col-lg-8">
                    <!-- Basic Info -->
                    <h5 class="fw-bold mb-3">Basic Information</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Slug</label>
                            <input type="text" name="slug" class="form-control"
                                   value="<?php echo htmlspecialchars($product['slug'] ?? ''); ?>">
                            <small class="text-muted">Leave empty to auto-generate</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['name']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Short Description</label>
                        <input type="text" name="short_description" class="form-control" maxlength="200"
                               value="<?php echo htmlspecialchars($product['short_description'] ?? ''); ?>">
                        <small class="text-muted">Brief description shown in product listings</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Full Description</label>
                        <textarea name="description" class="form-control" rows="6"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <!-- Pricing -->
                    <h5 class="fw-bold mb-3 mt-4">Pricing</h5>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Regular Price *</label>
                            <div class="input-group">
                                <span class="input-group-text"><?php echo $settings['currency_symbol'] ?? '₹'; ?></span>
                                <input type="number" name="price" class="form-control" step="0.01" min="0" required
                                       value="<?php echo $product['price'] ?? ''; ?>">
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Sale Price</label>
                            <div class="input-group">
                                <span class="input-group-text"><?php echo $settings['currency_symbol'] ?? '₹'; ?></span>
                                <input type="number" name="sale_price" class="form-control" step="0.01" min="0"
                                       value="<?php echo $product['sale_price'] ?? ''; ?>">
                            </div>
                            <small class="text-muted">Leave empty for no sale</small>
                        </div>
                    </div>
                    
                    <!-- Media & Files -->
                    <h5 class="fw-bold mb-3 mt-4">Media & Files</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Screenshots (one URL per line)</label>
                        <textarea name="screenshots" class="form-control" rows="4" placeholder="https://example.com/image1.jpg
https://example.com/image2.jpg"><?php 
                            if (isset($product['screenshots'])) {
                                $shots = json_decode($product['screenshots'], true);
                                echo implode("\n", $shots ?: []);
                            }
                        ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Demo URL</label>
                        <input type="url" name="demo_url" class="form-control"
                               value="<?php echo htmlspecialchars($product['demo_url'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Download File</label>
                        <?php if ($product['download_file'] ?? false): ?>
                        <p class="small text-muted">Current file: <?php echo basename($product['download_file']); ?></p>
                        <?php endif; ?>
                        <input type="file" name="download_file" class="form-control" accept=".zip,.rar,.pdf">
                        <small class="text-muted">Max 50MB. ZIP, RAR, or PDF files recommended.</small>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <!-- Settings -->
                    <h5 class="fw-bold mb-3">Settings</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Download Limit</label>
                        <input type="number" name="download_limit" class="form-control" min="0"
                               value="<?php echo $product['download_limit'] ?? 0; ?>">
                        <small class="text-muted">0 for unlimited</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo ($product['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($product['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="featured" id="featured"
                                   <?php echo ($product['featured'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="featured">Featured Product</label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="popular" id="popular"
                                   <?php echo ($product['popular'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="popular">Mark as Popular</label>
                        </div>
                    </div>
                    
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i><?php echo $is_edit ? 'Update Product' : 'Create Product'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
