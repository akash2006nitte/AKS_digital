<?php
/**
 * AKS Digital - Google OAuth Callback Handler
 */

// Start session to manage user login state
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Configuration
require_once __DIR__ . '/config.php';

$google_client_id     = GOOGLE_CLIENT_ID;
$google_client_secret = GOOGLE_CLIENT_SECRET;
$google_redirect_uri  = GOOGLE_REDIRECT_URI;

// 2. Check for error from Google
if (isset($_GET['error'])) {
    $_SESSION['error_message'] = 'Google Sign-In Error: ' . htmlspecialchars($_GET['error']);
    header("Location: " . BASE_URL . "/login.php");
    exit();
}

// 3. Check for authorization code
if (!isset($_GET['code'])) {
    $_SESSION['error_message'] = 'No authorization code received from Google.';
    header("Location: " . BASE_URL . "/login.php");
    exit();
}

$code = $_GET['code'];

// 4. Exchange authorization code for access token
$token_url = 'https://oauth2.googleapis.com/token';
$post_data = [
    'code'          => $code,
    'client_id'     => $google_client_id,
    'client_secret' => $google_client_secret,
    'redirect_uri'  => $google_redirect_uri,
    'grant_type'    => 'authorization_code'
];

$ch = curl_init($token_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Required for local XAMPP environments
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200 || !$response) {
    $_SESSION['error_message'] = 'Failed to get access token. HTTP Code: ' . $http_code;
    header("Location: " . BASE_URL . "/login.php");
    exit();
}

$token_data = json_decode($response, true);
$access_token = $token_data['access_token'];

// 5. Get user info from Google using the access token
$userinfo_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
$ch = curl_init($userinfo_url);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$user_response = curl_exec($ch);
curl_close($ch);

$userinfo = json_decode($user_response, true);

if (!isset($userinfo['email'])) {
    $_SESSION['error_message'] = 'Could not retrieve user email from Google.';
    header("Location: " . BASE_URL . "/login.php");
    exit();
}

$google_id = $userinfo['id'];
$email     = $userinfo['email'];
$name      = $userinfo['name'] ?? 'Google User';
$avatar    = $userinfo['picture'] ?? null;

// 6. Database Integration
$existing_user = fetchOne("SELECT * FROM users WHERE email = ?", [$email]);

if ($existing_user) {
    // User exists - log them in
    // SECURITY FIX: Ensure Google users always have 'user' role, never admin
    $user_role = $existing_user['role'];
    if (in_array($user_role, ['admin', 'super_admin'])) {
        // If existing user is admin, create error - admin cannot use Google login on frontend
        $_SESSION['error_message'] = 'This email is registered as an admin. Please use the admin login page.';
        redirect(BASE_URL . '/login.php');
    }
    
    // Update Google ID if not set
    if (empty($existing_user['google_id'])) {
        query("UPDATE users SET google_id = ? WHERE id = ?", [$google_id, $existing_user['id']]);
    }
    
    // Update avatar if provided and user doesn't have one
    if ($avatar && empty($existing_user['avatar'])) {
        query("UPDATE users SET avatar = ? WHERE id = ?", [$avatar, $existing_user['id']]);
    }
    
    // Update last login
    query("UPDATE users SET last_login = NOW(), ip_address = ?, user_agent = ? WHERE id = ?", 
        [$_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null, $existing_user['id']]);
    
    // SECURITY FIX: Regenerate session ID to prevent session fixation
    session_regenerate_id(true);
    
    // Set session with explicit 'user' role
    $_SESSION['user_id'] = $existing_user['id'];
    $_SESSION['user_name'] = $existing_user['name'];
    $_SESSION['user_email'] = $existing_user['email'];
    $_SESSION['user_role'] = 'user'; // Force 'user' role for Google logins
    $_SESSION['user_avatar'] = $avatar ?: $existing_user['avatar'];
    
    $_SESSION['success_message'] = 'Welcome back, ' . $existing_user['name'] . '!';
    redirect(BASE_URL . '/index.php');
    exit();

} else {
    // New User - Create account automatically
    try {
        $random_pw = bin2hex(random_bytes(16));
        $hashed_pw = password_hash($random_pw, PASSWORD_DEFAULT);
        
        $user_id = insert('users', [
            'name'           => $name,
            'email'          => $email,
            'password'       => $hashed_pw,
            'google_id'      => $google_id,
            'avatar'         => $avatar,
            'role'           => 'user',
            'status'         => 'active',
            'email_verified' => 1,
            'last_login'     => date('Y-m-d H:i:s')
        ]);
        
        // SECURITY FIX: Regenerate session ID
        session_regenerate_id(true);
        
        $_SESSION['user_id']    = $user_id;
        $_SESSION['user_name']  = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role']  = 'user';
        $_SESSION['user_avatar'] = $avatar;
        
        $_SESSION['success_message'] = 'Account created successfully via Google!';
        header("Location: " . BASE_URL . "/index.php");
        exit();
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error creating your account in the database.';
        header("Location: " . BASE_URL . "/login.php");
        exit();
    }
}