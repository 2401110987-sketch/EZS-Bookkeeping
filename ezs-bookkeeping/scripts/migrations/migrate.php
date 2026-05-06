<?php
// migrate.php — EZS Bookkeeping Services
// Safely adds missing tables. Run once then DELETE this file.
require_once __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';

if (!isLoggedIn() || !isAdmin()) {
    die('<h2 style="font-family:sans-serif;color:red">⛔ Admin access required. Please log in as admin first.</h2>');
}

$results = [];

$tables = [
    'deadlines' => "CREATE TABLE IF NOT EXISTS deadlines (
        id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
        request_id  INT UNSIGNED,
        created_by  INT UNSIGNED    NOT NULL,
        client_id   INT UNSIGNED,
        title       VARCHAR(200)    NOT NULL,
        description TEXT,
        due_date    DATE            NOT NULL,
        due_time    TIME,
        type        ENUM('deadline','reminder','meeting','tax','payroll','audit','other') NOT NULL DEFAULT 'deadline',
        priority    ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
        is_global   TINYINT(1)      NOT NULL DEFAULT 0,
        created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_due_date (due_date),
        INDEX idx_client_id (client_id)
    ) ENGINE=InnoDB",

    'messages' => "CREATE TABLE IF NOT EXISTS messages (
        id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
        sender_id   INT UNSIGNED    NOT NULL,
        receiver_id INT UNSIGNED    NOT NULL,
        request_id  INT UNSIGNED,
        message     TEXT            NOT NULL,
        is_read     TINYINT(1)      NOT NULL DEFAULT 0,
        created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_sender   (sender_id),
        INDEX idx_receiver (receiver_id),
        INDEX idx_created  (created_at)
    ) ENGINE=InnoDB",

    'password_resets' => "CREATE TABLE IF NOT EXISTS password_resets (
        id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
        email       VARCHAR(150)    NOT NULL,
        token       VARCHAR(6)      NOT NULL,
        expires_at  DATETIME        NOT NULL,
        used        TINYINT(1)      NOT NULL DEFAULT 0,
        created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_token (token)
    ) ENGINE=InnoDB",
];

foreach ($tables as $name => $sql) {
    $ok = db()->query($sql);
    $results[$name] = $ok ? 'success' : 'error: ' . db()->error;
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>EZS Migration</title>
  <style>
    body { font-family:'Segoe UI',sans-serif; max-width:560px; margin:60px auto; padding:2rem;
           border:1px solid #dee2e6; border-radius:14px; }
    h2   { color:#0d1b2e; margin-bottom:1.5rem; }
    .row { display:flex; justify-content:space-between; align-items:center;
           padding:.65rem .85rem; border-radius:8px; margin-bottom:.5rem;
           background:#f8fafc; border:1px solid #dee2e6; }
    .ok  { color:#1a7a4a; font-weight:700; }
    .err { color:#b52b2b; font-weight:700; }
    .warn { background:#fff3cd; border:1px solid #ffc107; padding:1rem; border-radius:8px;
            margin-top:1.5rem; font-size:.9rem; }
    a { display:inline-block; margin-top:1rem; padding:.6rem 1.5rem;
        background:#0d1b2e; color:#fff; border-radius:8px; text-decoration:none; }
  </style>
</head>
<body>
  <h2>✅ EZS Database Migration</h2>
  <?php foreach ($results as $table => $status): ?>
  <div class="row">
    <span><code><?= $table ?></code></span>
    <span class="<?= strpos($status,'error')===false ? 'ok' : 'err' ?>">
      <?= strpos($status,'error')===false ? '✓ OK' : '✗ ' . $status ?>
    </span>
  </div>
  <?php endforeach; ?>
  <div class="warn">⚠️ <strong>Delete <code>migrate.php</code></strong> from your project folder now.</div>
  <a href="<?= APP_URL ?>/admin/dashboard.php">Go to Dashboard →</a>
</body>
</html>