<?php
/**
 * AKS Digital - Authentication Functions
 */

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if admin is logged in (separate session namespace)
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Check if user is admin
function is_admin() {
    // Check admin session first, then user session
    if (is_admin_logged_in()) {
        return in_array($_SESSION['admin_role'] ?? '', ['admin', 'super_admin']);
    }
    return is_logged_in() && in_array($_SESSION['user_role'] ?? '', ['admin', 'super_admin']);
}

// Check if user is super admin
function is_super_admin() {
    // Check admin session first, then user session
    if (is_admin_logged_in()) {
        return ($_SESSION['admin_role'] ?? '') === 'super_admin';
    }
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'super_admin';
}

// Get current user ID
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user data
function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return fetchOne("SELECT * FROM users WHERE id = ?", [current_user_id()]);
}

// Register new user
function register_user($name, $email, $password, $phone = null) {
    // Validate email
    if (!is_valid_email($email)) {
        return ['success' => false, 'error' => 'Invalid email address'];
    }

    // Check if email exists
    $existing = fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
    if ($existing) {
        return ['success' => false, 'error' => 'Email already registered'];
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Generate verification token
    $verification_token = bin2hex(random_bytes(32));

    // Insert user
    try {
        $user_id = insert("INSERT INTO users (name, email, password, phone, verification_token, role) 
                          VALUES (?, ?, ?, ?, ?, 'user')",
            [$name, $email, $hashed_password, $phone, $verification_token]
        );

        // Send verification email
        $verify_link = BASE_URL . '/verify-email.php?token=' . $verification_token . '&email=' . urlencode($email);
        $subject = "Welcome to " . get_setting('site_name', 'AKS Digital') . " - Verify Your Email";
        $body = "<h2>Welcome, {$name}!</h2>
                 <p>Thank you for registering. Please click the link below to verify your email:</p>
                 <p><a href='{$verify_link}' style='padding: 10px 20px; background: #3b71ca; color: white; text-decoration: none; border-radius: 5px;'>Verify Email</a></p>
                 <p>Or copy this link: {$verify_link}</p>";
        
        send_email($email, $subject, $body);

        log_activity('user_registered', 'user', $user_id);

        return ['success' => true, 'user_id' => $user_id, 'message' => 'Registration successful! Please check your email to verify your account.'];
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        return ['success' => false, 'error' => 'Registration failed. Please try again.'];
    }
}

// Login user
function login_user($email, $password, $remember = false) {
    $user = fetchOne("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
    
    if (!$user) {
        return ['success' => false, 'error' => 'Invalid email or password'];
    }

    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Invalid email or password'];
    }

    // Check if user is blocked
    if ($user['status'] === 'blocked') {
        return ['success' => false, 'error' => 'Your account has been blocked. Please contact support.'];
    }

    // SECURITY FIX: Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    // Update last login
    update("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);

    // Log activity
    log_activity('user_login', 'user', $user['id']);

    return ['success' => true, 'user' => $user, 'redirect' => ($user['role'] === 'user' ? BASE_URL : ADMIN_URL)];
}

// Logout user
function logout_user() {
    if (is_logged_in()) {
        log_activity('user_logout', 'user', current_user_id());
    }
    
    // Clear all session data
    $_SESSION = [];
    
    // Destroy session
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    
    return true;
}

// Verify email
function verify_email($email, $token) {
    $user = fetchOne("SELECT * FROM users WHERE email = ? AND verification_token = ?", [$email, $token]);
    
    if (!$user) {
        return ['success' => false, 'error' => 'Invalid verification link'];
    }

    update("UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?", [$user['id']]);
    
    log_activity('email_verified', 'user', $user['id']);
    
    return ['success' => true, 'message' => 'Email verified successfully! You can now log in.'];
}

// Forgot password
function forgot_password($email) {
    $user = fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
    
    if (!$user) {
        // Don't reveal if email exists
        return ['success' => true, 'message' => 'If the email exists, a password reset link has been sent.'];
    }

    $token = generate_reset_token();
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

    update("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?", 
        [$token, $expiry, $user['id']]);

    // Send reset email
    $reset_link = BASE_URL . '/reset-password.php?token=' . $token . '&email=' . urlencode($email);
    $subject = "Password Reset Request - " . get_setting('site_name', 'AKS Digital');
    $body = "<h2>Password Reset</h2>
             <p>You requested a password reset. Click the link below to reset your password:</p>
             <p><a href='{$reset_link}' style='padding: 10px 20px; background: #3b71ca; color: white; text-decoration: none; border-radius: 5px;'>Reset Password</a></p>
             <p>Or copy this link: {$reset_link}</p>
             <p>This link expires in 1 hour.</p>";
    
    send_email($email, $subject, $body);

    return ['success' => true, 'message' => 'Password reset link has been sent to your email.'];
}

// Reset password
function reset_password($email, $token, $new_password) {
    $user = fetchOne("SELECT * FROM users WHERE email = ? AND reset_token = ? AND reset_token_expiry > NOW()", 
        [$email, $token]);
    
    if (!$user) {
        return ['success' => false, 'error' => 'Invalid or expired reset link'];
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    update("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?", 
        [$hashed_password, $user['id']]);

    log_activity('password_reset', 'user', $user['id']);

    return ['success' => true, 'message' => 'Password reset successfully! You can now log in with your new password.'];
}

// Update user profile
function update_profile($user_id, $data) {
    $allowed_fields = ['name', 'phone', 'avatar'];
    $updates = [];
    $params = [];

    foreach ($data as $key => $value) {
        if (in_array($key, $allowed_fields)) {
            $updates[] = "{$key} = ?";
            $params[] = $value;
        }
    }

    if (empty($updates)) {
        return ['success' => false, 'error' => 'No valid fields to update'];
    }

    $params[] = $user_id;
    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    
    try {
        update($sql, $params);
        
        // Update session name if changed
        if (isset($data['name'])) {
            $_SESSION['user_name'] = $data['name'];
        }
        
        log_activity('profile_updated', 'user', $user_id);
        return ['success' => true, 'message' => 'Profile updated successfully'];
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Failed to update profile'];
    }
}

// Change password
function change_password($user_id, $current_password, $new_password) {
    $user = fetchOne("SELECT password FROM users WHERE id = ?", [$user_id]);
    
    if (!$user || !password_verify($current_password, $user['password'])) {
        return ['success' => false, 'error' => 'Current password is incorrect'];
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    update("UPDATE users SET password = ? WHERE id = ?", [$hashed_password, $user_id]);
    
    log_activity('password_changed', 'user', $user_id);
    
    return ['success' => true, 'message' => 'Password changed successfully'];
}

// Require authentication middleware
function require_auth() {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(BASE_URL . '/login.php');
    }
}

// Require admin middleware
function require_admin() {
    // CRITICAL FIX: Check admin session separately from user session
    if (!is_admin_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(ADMIN_URL . '/login.php');
    }
    
    // Verify admin role
    if (!in_array($_SESSION['admin_role'] ?? '', ['admin', 'super_admin'])) {
        redirect(BASE_URL . '/index.php');
    }
}

// Require super admin middleware
function require_super_admin() {
    if (!is_admin_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(ADMIN_URL . '/login.php');
    }
    
    // Verify super admin role
    if (($_SESSION['admin_role'] ?? '') !== 'super_admin') {
        redirect(ADMIN_URL . '/index.php');
    }
}

// Get cart count for navbar
function get_cart_count() {
    if (!is_logged_in()) {
        return 0;
    }
    $result = fetchOne("SELECT COUNT(*) as count FROM cart WHERE user_id = ?", [current_user_id()]);
    return $result['count'] ?? 0;
}
