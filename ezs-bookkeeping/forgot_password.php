<?php
// forgot_password.php — EZS Bookkeeping Services
// Step 1: User enters their email to receive a 6-digit code

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'mailer.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'recaptcha.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$msg     = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid request. Please try again.';
        $msgType = 'danger';
    } else {
        $email = trim($_POST['email'] ?? '');

        if (!verifyRecaptcha($_POST['g-recaptcha-response'] ?? '')) {
            $msg = 'Please complete the reCAPTCHA verification.';
            $msgType = 'danger';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Please enter a valid email address.';
            $msgType = 'danger';
        } else {
            $user = db_query(
                "SELECT id, name, email FROM users WHERE email = ? AND is_active = 1",
                's', [$email], true
            );

            if (!$user) {
                // Don't reveal if email exists — show same message either way
                $msg = 'If that email is registered, a reset code has been sent.';
                $msgType = 'info';
            } else {
                // Invalidate any previous unused tokens for this email
                db_execute(
                    "UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0",
                    's', [$email]
                );

                // Generate a secure 6-digit code
                $code      = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

                db_execute(
                    "INSERT INTO password_resets (email, code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))",
                    'ss', [$email, $code]
                );

                // Send the email
                $sent = sendResetCode($user['name'], $email, $code);

                if ($sent) {
                    // Store email in session to carry through the flow
                    $_SESSION['reset_email'] = $email;
                    header('Location: ' . APP_URL . '/verify_code.php');
                    exit;
                } else {
                    $msg = 'Failed to send email. Please check your mail settings or try again.';
                    // Debugging: Read the log file to show exactly what failed on the live server
                    $logFile = __DIR__ . '/email_error_log.txt';
                    if (file_exists($logFile)) {
                        $lines = file($logFile);
                        if ($lines !== false && count($lines) > 0) {
                            $lastLine = trim(end($lines));
                            $msg .= '<br><br><strong>Server Error Log:</strong><br>' . htmlspecialchars($lastLine);
                        }
                    }
                    $msgType = 'danger';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot Password — <?= APP_NAME ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-card">
  <!-- Logo -->
  <img src="<?= APP_URL ?>/assets/img/ezs_logo.png" alt="EZS Bookkeeping" class="auth-logo-img">
  <p class="auth-sub">Reset your password</p>

  <!-- Step indicator -->
  <div class="step-track mb-4">
    <div class="step-item active">
      <div class="step-dot">1</div>
      <span class="step-label">Enter Email</span>
    </div>
    <div class="step-item">
      <div class="step-dot">2</div>
      <span class="step-label">Enter Code</span>
    </div>
    <div class="step-item">
      <div class="step-dot">3</div>
      <span class="step-label">New Password</span>
    </div>
  </div>

  <?php if ($msg): ?>
  <div class="ezs-alert ezs-alert-<?= $msgType ?>">
    <i class="bi bi-<?= $msgType === 'info' ? 'info-circle' : 'exclamation-triangle' ?>"></i>
    <?= sanitize($msg) ?>
  </div>
  <?php endif; ?>

  <h5 class="fw-bold mb-1" style="color:var(--ezs-navy)">Forgot your password?</h5>
  <p class="small text-muted mb-3">Enter the email address linked to your account and we'll send you a 6-digit reset code.</p>

  <form method="POST" data-validate>
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="mb-3">
      <label class="ezs-label">Email Address <span class="text-danger">*</span></label>
      <input type="email" name="email" class="ezs-input"
             placeholder="you@example.com"
             value="<?= sanitize($_POST['email'] ?? '') ?>"
             required autocomplete="email">
    </div>

    <div class="mb-3 d-flex justify-content-center">
      <?php render_recaptcha(); ?>
    </div>

    <button type="submit" class="btn-ezs btn-ezs-primary w-100 justify-content-center mb-3">
      <i class="bi bi-send"></i> Send Reset Code
    </button>

    <div class="text-center">
      <a href="<?= APP_URL ?>/index.php" class="small text-decoration-none text-muted">
        <i class="bi bi-arrow-left me-1"></i>Back to Login
      </a>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>