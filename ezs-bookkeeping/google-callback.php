<?php
// google-callback.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/auth.php'; // Also handles DB connection and sessions

$client = new Google_Client();
$client->setClientId('124776346833-06sbv0sdcen63i6grhbvbavf1939evug.apps.googleusercontent.com');
$client->setClientSecret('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');
$client->setRedirectUri('https://ezsbookkeeping.unaux.com/google-callback.php');

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (isset($token['error'])) {
        header('Location: index.php?msg=login_failed');
        exit;
    }
    $client->setAccessToken($token['access_token']);

    // Get profile info
    $google_oauth = new Google_Service_Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();
    
    $email = $google_account_info->email;
    $name = $google_account_info->name;
    
    // Check if user exists
    $user = db_query("SELECT * FROM users WHERE email = ? LIMIT 1", 's', [$email], true);
    
    if (!$user) {
        // Insert user if not exists
        $role = 'client';
        $random_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        
        $user_id = db_execute(
            "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)", 
            'ssss', 
            [$name, $email, $random_password, $role], 
            true
        );
        
        // Also insert into clients table
        db_execute("INSERT INTO clients (user_id, status) VALUES (?, 'active')", 'i', [$user_id]);
        
        $user = [
            'id' => $user_id,
            'email' => $email,
            'name' => $name,
            'role' => $role,
            'is_active' => 1
        ];
    } else {
        if (!$user['is_active']) {
            // Account inactive
            header('Location: index.php?msg=login_failed');
            exit;
        }
    }
    
    // Start session and store info
    session_regenerate_id(true);
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['user_name']     = $user['name'];
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['last_activity'] = time();
    
    // Auto-detect dashboard
    $redirect_path = APP_URL . '/' . ($user['role'] === 'admin' ? 'admin' : 'client') . '/dashboard.php';
    header('Location: ' . $redirect_path);
    exit;
} else {
    // If we land here without a code
    header('Location: index.php');
    exit;
}
