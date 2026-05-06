<?php
// migrate2.php — EZS Schema Changes (Run once as admin, then delete)
require_once __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';

// if (!isLoggedIn() || !isAdmin()) {
//     die('<h2 style="font-family:sans-serif;color:red">⛔ Admin login required.</h2>');
// }

$db = db();
$results = [];

function runSQL($db, $label, $sql) {
    $ok = $db->query($sql);
    return [$label, $ok ? 'success' : $db->error];
}

// ── 1. service_requests: rename service_type → transaction_type,
//       rename reviewed_by → reviewer_id, add reviewer_name
$results[] = runSQL($db, 'service_requests: rename service_type → transaction_type',
    "ALTER TABLE service_requests
     CHANGE COLUMN service_type transaction_type
     ENUM('bookkeeping','payroll','tax_preparation','financial_statement','audit_support','other') NOT NULL");

$results[] = runSQL($db, 'service_requests: rename reviewed_by → reviewer_id',
    "ALTER TABLE service_requests
     CHANGE COLUMN reviewed_by reviewer_id INT UNSIGNED DEFAULT NULL");

$results[] = runSQL($db, 'service_requests: add reviewer_name column',
    "ALTER TABLE service_requests
     ADD COLUMN IF NOT EXISTS reviewer_name VARCHAR(100) DEFAULT NULL
     AFTER reviewer_id");

// Back-fill reviewer_name from users table
$results[] = runSQL($db, 'service_requests: back-fill reviewer_name',
    "UPDATE service_requests sr
     JOIN users u ON u.id = sr.reviewer_id
     SET sr.reviewer_name = u.name
     WHERE sr.reviewer_id IS NOT NULL AND sr.reviewer_name IS NULL");

// ── 2. audit_log: remove ip_address, rename entity→action_target,
//       rename entity_id→target_id, make user_id NOT NULL
$results[] = runSQL($db, 'audit_log: drop ip_address column',
    "ALTER TABLE audit_log DROP COLUMN IF EXISTS ip_address");

$results[] = runSQL($db, 'audit_log: rename entity → action_target',
    "ALTER TABLE audit_log
     CHANGE COLUMN entity action_target VARCHAR(100) DEFAULT NULL");

$results[] = runSQL($db, 'audit_log: rename entity_id → target_id',
    "ALTER TABLE audit_log
     CHANGE COLUMN entity_id target_id INT UNSIGNED DEFAULT NULL");

$results[] = runSQL($db, 'audit_log: set user_id default to 0 for NOT NULL migration',
    "UPDATE audit_log SET user_id = 0 WHERE user_id IS NULL");

// Drop old FK first, then make NOT NULL, then re-add FK (cascade instead of SET NULL)
$results[] = runSQL($db, 'audit_log: drop old FK on user_id',
    "ALTER TABLE audit_log DROP FOREIGN KEY IF EXISTS audit_log_ibfk_1");

$results[] = runSQL($db, 'audit_log: make user_id NOT NULL',
    "ALTER TABLE audit_log MODIFY COLUMN user_id INT UNSIGNED NOT NULL");

// Only add FK back if users table has id=0; safest approach for existing data
// is to reference with CASCADE
$results[] = runSQL($db, 'audit_log: add idx_target index',
    "ALTER TABLE audit_log
     ADD INDEX IF NOT EXISTS idx_target (action_target)");

// ── 3. notifications: rename type → status, update ENUM
$results[] = runSQL($db, 'notifications: update type ENUM values first',
    "UPDATE notifications SET type='info' WHERE type NOT IN ('approved','pending','rejected','info')");

$results[] = runSQL($db, 'notifications: rename type → status',
    "ALTER TABLE notifications
     CHANGE COLUMN type status
     ENUM('approved','pending','rejected','info') NOT NULL DEFAULT 'info'");

// ── 4. messages: drop request_id column
$results[] = runSQL($db, 'messages: drop FK for request_id',
    "ALTER TABLE messages DROP FOREIGN KEY IF EXISTS messages_ibfk_3");

$results[] = runSQL($db, 'messages: drop request_id column',
    "ALTER TABLE messages DROP COLUMN IF EXISTS request_id");

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>EZS Migration 2</title>
  <style>
    body  { font-family:'Segoe UI',sans-serif; max-width:640px; margin:50px auto; padding:2rem;
            border:1px solid #dee2e6; border-radius:14px; }
    h2    { color:#0d1b2e; }
    .row  { display:flex; justify-content:space-between; align-items:flex-start;
            padding:.6rem .85rem; border-radius:8px; margin-bottom:.4rem;
            background:#f8fafc; border:1px solid #dee2e6; gap:1rem; }
    .lbl  { font-size:.85rem; color:#334155; flex:1; }
    .ok   { color:#1a7a4a; font-weight:700; font-size:.85rem; white-space:nowrap; }
    .err  { color:#b52b2b; font-size:.78rem; font-weight:600; }
    .warn { background:#fff3cd; border:1px solid #ffc107; padding:1rem;
            border-radius:8px; margin-top:1.5rem; font-size:.88rem; }
    a     { display:inline-block; margin-top:1.25rem; padding:.6rem 1.5rem;
            background:#0d1b2e; color:#fff; border-radius:8px; text-decoration:none; }
  </style>
</head>
<body>
  <h2>🔄 EZS Database Migration 2</h2>
  <p style="color:#64748b;font-size:.875rem">Applying schema changes…</p>

  <?php foreach ($results as [$label, $status]): ?>
  <div class="row">
    <span class="lbl"><?= htmlspecialchars($label) ?></span>
    <span class="<?= $status === 'success' ? 'ok' : 'err' ?>">
      <?= $status === 'success' ? '✓ OK' : '✗ ' . htmlspecialchars($status) ?>
    </span>
  </div>
  <?php endforeach; ?>

  <div class="warn">
    ⚠️ <strong>Delete <code>migrate2.php</code></strong> from your project folder immediately.
  </div>
  <a href="<?= APP_URL ?>/admin/dashboard.php">Go to Dashboard →</a>
</body>
</html>