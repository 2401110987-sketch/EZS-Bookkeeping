<?php
// includes/auth.php — EZS Bookkeeping Services

require_once __DIR__ . '/../config/database.php';

// ── Session bootstrap ────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
    session_name(SESSION_NAME);
    session_start();
}

// ── Helpers ──────────────────────────────────────────────────

function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['user_role']);
}

function isAdmin(): bool {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

function isClient(): bool {
    return isLoggedIn() && $_SESSION['user_role'] === 'client';
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    return db_query(
        "SELECT u.*, c.id AS client_id, c.company, c.phone, c.address,
                c.status AS client_status
         FROM users u
         LEFT JOIN clients c ON c.user_id = u.id
         WHERE u.id = ?",
        'i', [$_SESSION['user_id']], true
    );
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php?msg=login_required');
        exit;
    }
    // Session timeout check
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        logout();
        header('Location: ' . APP_URL . '/index.php?msg=session_expired');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . APP_URL . '/client/dashboard.php');
        exit;
    }
}

function requireClient(): void {
    requireLogin();
    if (!isClient()) {
        header('Location: ' . APP_URL . '/admin/dashboard.php');
        exit;
    }
    // Auto-create missing clients row
    $uid    = (int)$_SESSION['user_id'];
    $exists = db_query("SELECT id FROM clients WHERE user_id = ?", 'i', [$uid], true);
    if (!$exists) {
        db_execute(
            "INSERT INTO clients (user_id, status) VALUES (?, 'active')",
            'i', [$uid]
        );
    }
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ── Login ────────────────────────────────────────────────────

function attemptLogin(string $email, string $password, string $recaptchaResponse = ''): array {
    if (!verifyRecaptcha($recaptchaResponse)) {
        return ['success' => false, 'message' => 'Please complete the reCAPTCHA verification.'];
    }

    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = 'login_attempts_' . md5($ip);
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'reset_at' => time() + 900];
    }
    if (time() > $_SESSION[$key]['reset_at']) {
        $_SESSION[$key] = ['count' => 0, 'reset_at' => time() + 900];
    }
    if ($_SESSION[$key]['count'] >= 5) {
        return ['success' => false, 'message' => 'Too many login attempts. Please wait 15 minutes.'];
    }

    $user = db_query(
        "SELECT * FROM users WHERE email = ? AND is_active = 1",
        's', [trim($email)], true
    );

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION[$key]['count']++;
        // NOTE: audit_log.user_id is NOT NULL — cannot log failed logins without a user ID
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['user_name']     = $user['name'];
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION[$key]);

    auditLog($user['id'], 'login_success', 'users', $user['id']);
    return ['success' => true, 'role' => $user['role']];
}

// ── Registration ─────────────────────────────────────────────

function registerClient(array $data): array {
    if (!verifyRecaptcha($data['g-recaptcha-response'] ?? '')) {
        return ['success' => false, 'message' => 'Please complete the reCAPTCHA verification.'];
    }

    $errors = validateRegistration($data);
    if ($errors) {
        return ['success' => false, 'message' => implode(' ', $errors)];
    }

    $existing = db_query("SELECT id FROM users WHERE email = ?", 's', [$data['email']], true);
    if ($existing) {
        return ['success' => false, 'message' => 'Email is already registered.'];
    }

    $hash   = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
    $userId = db_execute(
        "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'client')",
        'sss', [$data['name'], $data['email'], $hash], true
    );

    if (!$userId) {
        $error = db()->error;
        return ['success' => false, 'message' => 'Registration failed. Please try again. Error: ' . $error];
    }

    db_execute(
        "INSERT INTO clients (user_id, company, phone, address, status) VALUES (?, ?, ?, ?, 'active')",
        'isss', [
            $userId,
            $data['company'] ?? '',
            $data['phone']   ?? '',
            $data['address'] ?? ''
        ]
    );

    createNotification($userId, 'Welcome to EZS Bookkeeping!',
        'Your account has been created. You can now submit service requests and upload documents.',
        'success');

    auditLog($userId, 'register', 'users', $userId);
    return ['success' => true, 'message' => 'Registration successful. You can now log in.'];
}

// ── Notifications ────────────────────────────────────────────

function createNotification(int $userId, string $title, string $message,
                             string $ignoredStatus = 'info', ?string $ignoredLink = null): void {
    db_execute(
        "INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)",
        'iss', [$userId, $title, $message]
    );
}

function countUnread(int $userId): int {
    $row = db_query(
        "SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND is_read = 0",
        'i', [$userId], true
    );
    return (int) ($row['n'] ?? 0);
}

// ── Audit log ─────────────────────────────────────────────────
// audit_log.user_id is NOT NULL — only call when $userId is a real user ID.
function auditLog(?int $userId, string $action, ?string $actionTarget = null,
                   ?int $targetId = null, ?string $details = null): void {
    if ($userId === null) return; // skip — prevents FK/NOT NULL violation
    db_execute(
        "INSERT INTO audit_log (user_id, action, action_target, target_id) VALUES (?, ?, ?, ?)",
        'iisi', [$userId, $action, $actionTarget, $targetId]
    );
}

// ── Validation helpers ───────────────────────────────────────

function verifyRecaptcha(string $response): bool {
    // If no secret key is configured (e.g. local dev without .env), skip verification.
    if (empty(RECAPTCHA_SECRET_KEY) || empty(RECAPTCHA_SITE_KEY)) return true;
    if (empty($response)) return false;

    $url  = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret'   => RECAPTCHA_SECRET_KEY,
        'response' => $response,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ];

    $result = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST,            true);
        curl_setopt($ch, CURLOPT_POSTFIELDS,      http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER,  true);
        // FIX #1: SSL verification enabled. Set to false only for local dev.
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER,  defined('APP_ENV') && APP_ENV === 'local' ? false : true);
        curl_setopt($ch, CURLOPT_TIMEOUT,         10);

        $result = curl_exec($ch);
        curl_close($ch);
    } else {
        // Fallback for hosts that disable cURL (like free hosting)
        $options = [
            'http' => [
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data),
                'timeout' => 10
            ]
        ];
        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);
    }

    if (!$result) return false;

    $json = json_decode($result, true);
    return $json['success'] ?? false;
}

function validateRegistration(array $d): array {
    $errors = [];
    if (empty($d['name']) || strlen($d['name']) < 2)       $errors[] = 'Name must be at least 2 characters.';
    if (empty($d['email']) || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (empty($d['address']))                               $errors[] = 'Address is required.';
    if (empty($d['password']) || strlen($d['password']) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $d['password']))             $errors[] = 'Password must contain an uppercase letter.';
    if (!preg_match('/[0-9]/', $d['password']))             $errors[] = 'Password must contain a number.';
    if ($d['password'] !== ($d['confirm_password'] ?? '')) $errors[] = 'Passwords do not match.';
    return $errors;
}

function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
