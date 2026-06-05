<?php
/**
 * AKS Digital - Helper Functions
 */

// Generate CSRF Token
function generate_csrf_token() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

// Verify CSRF Token
function verify_csrf_token($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// Get CSRF Token input field
function csrf_field() {
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . generate_csrf_token() . '">';
}

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Redirect helper
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Show alert message
function show_alert($message, $type = 'success') {
    $icons = [
        'success' => 'check-circle',
        'error' => 'exclamation-circle',
        'warning' => 'exclamation-triangle',
        'info' => 'info-circle'
    ];
    $icon = $icons[$type] ?? 'info-circle';
    
    return '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">
        <i class="fas fa-' . $icon . ' me-2"></i>' . $message . '
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>';
}

// Format currency
function format_currency($amount, $symbol = true) {
    global $settings;
    $currency_symbol = $settings['currency_symbol'] ?? '₹';
    if ($symbol) {
        return $currency_symbol . number_format($amount, 2);
    }
    return number_format($amount, 2);
}

// Format date
function format_date($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

// Format datetime
function format_datetime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

// Generate unique slug
function generate_slug($string) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
    return $slug;
}

// Check if slug exists
function slug_exists($table, $slug, $exclude_id = null) {
    $sql = "SELECT COUNT(*) as count FROM {$table} WHERE slug = ?";
    $params = [$slug];
    if ($exclude_id) {
        $sql .= " AND id != ?";
        $params[] = $exclude_id;
    }
    $result = fetchOne($sql, $params);
    return $result['count'] > 0;
}

// Generate unique order number
function generate_order_number() {
    $prefix = 'AKS';
    $timestamp = time();
    $random = mt_rand(1000, 9999);
    return $prefix . $timestamp . $random;
}

// Upload file helper
function upload_file($file, $directory, $allowed_types = [], $max_size = 5242880) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'error' => 'No file uploaded'];
    }

    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File size exceeds limit'];
    }

    if (!empty($allowed_types) && !in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type'];
    }

    $upload_dir = UPLOADS_PATH . '/' . $directory;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $filepath = $upload_dir . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'path' => $filepath];
    }

    return ['success' => false, 'error' => 'Failed to upload file'];
}

// Delete file
function delete_file($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

// Log activity
function log_activity($action, $entity_type = null, $entity_id = null, $description = null) {
    $user_id = $_SESSION['user_id'] ?? null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    insert("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$user_id, $action, $entity_type, $entity_id, $description, $ip_address, $user_agent]
    );
}

// Pagination helper
function paginate($sql, $params = [], $per_page = 10, $page = 1) {
    $offset = ($page - 1) * $per_page;
    
    // Get total count
    $count_sql = preg_replace('/SELECT.*?FROM/i', 'SELECT COUNT(*) as total FROM', $sql, 1);
    $count_result = fetchOne($count_sql, $params);
    $total = $count_result['total'];
    
    // Get paginated results
    $paginated_sql = $sql . " LIMIT ? OFFSET ?";
    $paginated_params = array_merge($params, [$per_page, $offset]);
    $data = fetchAll($paginated_sql, $paginated_params);
    
    $total_pages = ceil($total / $per_page);
    
    return [
        'data' => $data,
        'total' => $total,
        'per_page' => $per_page,
        'current_page' => $page,
        'total_pages' => $total_pages,
        'has_next' => $page < $total_pages,
        'has_prev' => $page > 1
    ];
}

// Get all settings
function get_all_settings() {
    $rows = fetchAll("SELECT setting_key, setting_value FROM settings");
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

// Get single setting
function get_setting($key, $default = null) {
    $result = fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
    return $result ? $result['setting_value'] : $default;
}

// Update setting
function update_setting($key, $value) {
    return update("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                  ON DUPLICATE KEY UPDATE setting_value = ?", [$key, $value, $value]);
}

// Send email helper (placeholder - integrate with your email service)
function send_email($to, $subject, $body, $from = null) {
    global $settings;
    $from_email = $from ?? $settings['contact_email'] ?? 'noreply@aksdigital.com';
    
    $headers = "From: " . $from_email . "\r\n";
    $headers .= "Reply-To: " . $from_email . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $body, $headers);
}

// Generate password reset token
function generate_reset_token() {
    return bin2hex(random_bytes(32));
}

// Calculate tax
function calculate_tax($amount, $tax_percentage = null) {
    if ($tax_percentage === null) {
        global $settings;
        $tax_percentage = $settings['tax_percentage'] ?? 0;
    }
    return round(($amount * $tax_percentage) / 100, 2);
}

// Truncate text
function truncate($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

// Get current URL
function current_url() {
    return $_SERVER['REQUEST_URI'];
}

// Check if URL is active
function is_active($url) {
    return strpos(current_url(), $url) !== false ? 'active' : '';
}

// JSON response for AJAX
function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Get client IP
function get_client_ip() {
    $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            return $_SERVER[$key];
        }
    }
    return '0.0.0.0';
}

// Validate email
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate phone
function is_valid_phone($phone) {
    return preg_match('/^[0-9]{10,15}$/', preg_replace('/[^0-9]/', '', $phone));
}

// Create directory if not exists
function ensure_directory($path) {
    if (!is_dir($path)) {
        return mkdir($path, 0755, true);
    }
    return true;
}

// Get file extension
function get_file_extension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

// Get file icon class based on extension
function get_file_icon($filename) {
    $ext = get_file_extension($filename);
    $icons = [
        'pdf' => 'fa-file-pdf',
        'doc' => 'fa-file-word',
        'docx' => 'fa-file-word',
        'xls' => 'fa-file-excel',
        'xlsx' => 'fa-file-excel',
        'ppt' => 'fa-file-powerpoint',
        'pptx' => 'fa-file-powerpoint',
        'zip' => 'fa-file-archive',
        'rar' => 'fa-file-archive',
        'jpg' => 'fa-file-image',
        'jpeg' => 'fa-file-image',
        'png' => 'fa-file-image',
        'gif' => 'fa-file-image',
        'mp4' => 'fa-file-video',
        'mp3' => 'fa-file-audio',
        'txt' => 'fa-file-alt',
    ];
    return $icons[$ext] ?? 'fa-file';
}

// Format file size
function format_file_size($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}
