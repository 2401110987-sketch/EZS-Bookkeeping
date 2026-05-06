<?php
// config/database.php  — EZS Bookkeeping Services

// ── Load .env if present (production pattern) ─────────────────
// In production, set these as real environment variables via
// Apache SetEnv, Nginx fastcgi_param, or a .env file (not committed to git).
// For XAMPP local dev, copy config/.env.example to config/.env and fill it in.
$_envFile = __DIR__ . '/.env';
if (file_exists($_envFile)) {
    foreach (file($_envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        if (str_starts_with(trim($_line), '#') || !str_contains($_line, '=')) continue;
        [$_k, $_v] = explode('=', $_line, 2);
        $_ENV[trim($_k)] = trim($_v);
        putenv(trim($_k) . '=' . trim($_v));
    }
}

function _env(string $key, string $default = ''): string {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// ── Database ──────────────────────────────────────────────────
define('DB_HOST',     _env('DB_HOST',     'localhost'));
define('DB_USER',     _env('DB_USER',     'root'));
define('DB_PASSWORD', _env('DB_PASSWORD', ''));
define('DB_NAME',     _env('DB_NAME',     'ezs_bookkeeping'));
define('DB_CHARSET',  'utf8mb4');

// ── App settings ──────────────────────────────────────────────
define('APP_NAME',    'EZS Bookkeeping Services');
// Auto-detect the base URL so styles and assets don't break in production
if (php_sapi_name() === 'cli' || empty($_SERVER['HTTP_HOST'])) {
    $autoAppUrl = 'http://localhost/ezs-bookkeeping';
} else {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $domainName = $_SERVER['HTTP_HOST'];
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $appRoot = str_replace('\\', '/', dirname(__DIR__));
    $baseDir = str_replace($docRoot, '', $appRoot);
    if ($baseDir !== '' && $baseDir[0] !== '/') {
        $baseDir = '/' . $baseDir;
    }
    $autoAppUrl = rtrim($protocol . $domainName . $baseDir, '/');
}
define('APP_URL',     _env('APP_URL',     $autoAppUrl));
define('APP_ENV',     _env('APP_ENV',     'production')); // 'local' or 'production'
define('APP_VERSION', '1.0.0');

// ── File upload settings ──────────────────────────────────────
define('UPLOAD_DIR',    __DIR__ . '/../uploads/documents/');
define('REPORT_DIR',    __DIR__ . '/../uploads/reports/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);  // 10 MB
define('ALLOWED_TYPES', ['pdf','doc','docx','xls','xlsx','csv','jpg','jpeg','png']);

// ── Session settings ──────────────────────────────────────────
define('SESSION_LIFETIME', 3600);
define('SESSION_NAME',    'EZS_SESSION');

// ── reCAPTCHA v2 keys ─────────────────────────────────────────
// Override via config/.env in production. The defaults below are the
// registered keys for this project and work out of the box.
define('RECAPTCHA_SITE_KEY',   _env('RECAPTCHA_SITE_KEY',   '6Lc0UdcsAAAAAI-YLPJNdlJORJz0NckWVNqW_q7C'));
define('RECAPTCHA_SECRET_KEY', _env('RECAPTCHA_SECRET_KEY', '6Lc0UdcsAAAAAJv4NPrIURFBetHY_t1VGpTZk2dS'));

/**
 * Returns a singleton MySQLi connection.
 */
function db(): mysqli {
    static $conn = null;
    if ($conn !== null) return $conn;

    // Disable strict mysqli exceptions in PHP 8.1+ so our custom error handling works
    mysqli_report(MYSQLI_REPORT_OFF);

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
    } catch (Exception $e) {
        // Fallback catch if it still throws
        $conn = new stdClass();
        $conn->connect_error = $e->getMessage();
    }

    if ($conn->connect_error) {
        http_response_code(500);
        $errorMsg = 'Database connection failed: ' . htmlspecialchars($conn->connect_error);
        error_log($errorMsg);
        // Output a large HTML block so browsers don't hide the 500 error page
        die('<!DOCTYPE html><html><head><title>Database Error</title><meta name="viewport" content="width=device-width, initial-scale=1"></head><body style="font-family:sans-serif;padding:2rem;background:#f8d7da;color:#721c24;line-height:1.6;">
            <div style="max-width:600px;margin:0 auto;background:#fff;padding:2rem;border-radius:8px;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                <h2 style="margin-top:0;">Database Connection Error</h2>
                <p><strong>The system could not connect to the database.</strong></p>
                <p>If you just deployed this to a live server, you need to update your database credentials (Host, User, Password, DB Name) in the configuration.</p>
                <p style="background:#f1f5f9;padding:1rem;border-radius:4px;font-family:monospace;font-size:0.9rem;">' . $errorMsg . '</p>
                <!-- Padding to ensure Chrome displays this custom 500 page: ' . str_repeat('EZS ', 150) . ' -->
            </div>
        </body></html>');
    }

    $conn->set_charset(DB_CHARSET);
    return $conn;
}

/**
 * Prepared-statement SELECT wrapper.
 */
function db_query(string $sql, string $types = '', array $params = [], bool $single = false): ?array {
    $stmt = db()->prepare($sql);
    if (!$stmt) {
        error_log('db_query prepare error: ' . db()->error . ' | SQL: ' . $sql);
        return null;
    }
    if ($types && $params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) { $stmt->close(); return $single ? null : []; }
    if ($single) { $row = $result->fetch_assoc(); $stmt->close(); return $row ?: null; }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/**
 * Prepared-statement INSERT/UPDATE/DELETE wrapper.
 */
function db_execute(string $sql, string $types = '', array $params = [], bool $returnInsertId = false): int {
    $stmt = db()->prepare($sql);
    if (!$stmt) {
        error_log('db_execute prepare error: ' . db()->error . ' | SQL: ' . $sql);
        return 0;
    }
    if ($types && $params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $returnInsertId ? (int) $stmt->insert_id : (int) $stmt->affected_rows;
    $stmt->close();
    return $result;
}
