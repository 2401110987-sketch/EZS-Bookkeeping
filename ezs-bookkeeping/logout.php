<?php
// logout.php
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) {
    auditLog((int)$_SESSION['user_id'], 'logout', 'users', (int)$_SESSION['user_id']);
}
logout();
header('Location: ' . APP_URL . '/index.php?msg=logged_out');
exit;
