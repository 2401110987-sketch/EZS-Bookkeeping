<?php
// reset_password.php — EZS Bookkeeping Services
// Step 3: User sets a new password

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';

if (isLoggedIn()) { header('Location: ' . APP_URL . '/index.php'); exit; }

// Must have completed steps 1 and 2
if (empty($_SESSION['reset_email']) || empty($_SESSION['reset_verified'])) {
    header('Location: ' . APP_URL . '/forgot_password.php');
    exit;
}

$email   = $_SESSION['reset_email'];
$msg     = '';
$msgType = '';
$done    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid request.'; $msgType = 'danger';
    } else {
        $password  = $_POST['password']         ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';
        $errors    = [];

        if (strlen($password) < 8)                    $errors[] = 'Password must be at least 8 characters.';
        if (!preg_match('/[A-Z]/', $password))         $errors[] = 'Must contain at least one uppercase letter.';
        if (!preg_match('/[0-9]/', $password))         $errors[] = 'Must contain at least one number.';
        if (!preg_match('/[^a-zA-Z0-9]/', $password)) $errors[] = 'Must contain at least one special character.';
        if ($password !== $confirm)                    $errors[] = 'Passwords do not match.';

        if ($errors) {
            $msg = implode(' ', $errors); $msgType = 'danger';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $rows = db_execute(
                "UPDATE users SET password = ? WHERE email = ? AND is_active = 1",
                'ss', [$hash, $email]
            );

            if ($rows > 0) {
                // Clean up session
                unset($_SESSION['reset_email'], $_SESSION['reset_verified']);
                // Cannot log password reset without user ID — audit_log.user_id is NOT NULL
                // auditLog skipped for unauthenticated reset flow
                $done = true;
            } else {
                $msg = 'Account not found. Please try again.'; $msgType = 'danger';
            }
        }
    }
}

// Strength checker data
$strengthLevels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
$strengthColors = ['', '#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#27ae60'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password — <?= APP_NAME ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<style>
  .strength-bar-wrap { height: 5px; background: #e2e8f0; border-radius: 999px; margin-top: .5rem; overflow: hidden; }
  .strength-bar { height: 100%; border-radius: 999px; width: 0; transition: width .35s, background .35s; }
  .strength-label { font-size: .75rem; margin-top: .3rem; font-weight: 600; }
  .req-list { list-style: none; padding: 0; margin: .5rem 0 0; }
  .req-list li { font-size: .78rem; color: #94a3b8; display: flex; align-items: center; gap: .4rem; transition: color .2s; }
  .req-list li.met { color: var(--ezs-green); }
  .req-list li i { font-size: .7rem; }
  /* Success animation */
  .success-icon { font-size: 3.5rem; color: var(--ezs-green); animation: popIn .5s cubic-bezier(.175,.885,.32,1.275); }
  @keyframes popIn { from { transform: scale(0); opacity:0; } to { transform: scale(1); opacity:1; } }
</style>
</head>
<body class="auth-page">

<div class="auth-card">
  <img src="<?= APP_URL ?>/assets/img/ezs_logo.png" alt="EZS Bookkeeping" class="auth-logo-img">
  <p class="auth-sub">Reset your password</p>

  <!-- Step indicator -->
  <div class="step-track mb-4">
    <div class="step-item done">
      <div class="step-dot"><i class="bi bi-check" style="font-size:.75rem"></i></div>
      <span class="step-label">Enter Email</span>
    </div>
    <div class="step-item done">
      <div class="step-dot"><i class="bi bi-check" style="font-size:.75rem"></i></div>
      <span class="step-label">Enter Code</span>
    </div>
    <div class="step-item <?= $done ? 'done' : 'active' ?>">
      <div class="step-dot"><?= $done ? '<i class="bi bi-check" style="font-size:.75rem"></i>' : '3' ?></div>
      <span class="step-label">New Password</span>
    </div>
  </div>

  <?php if ($done): ?>
  <!-- Success state -->
  <div class="text-center py-2">
    <div class="success-icon mb-3"><i class="bi bi-check-circle-fill"></i></div>
    <h5 class="fw-bold" style="color:var(--ezs-navy)">Password Reset!</h5>
    <p class="small text-muted mb-4">Your password has been updated successfully. You can now log in with your new password.</p>
    <a href="<?= APP_URL ?>/index.php" class="btn-ezs btn-ezs-primary justify-content-center w-100">
      <i class="bi bi-box-arrow-in-right"></i> Go to Login
    </a>
  </div>

  <?php else: ?>

  <?php if ($msg): ?>
  <div class="ezs-alert ezs-alert-<?= $msgType ?>">
    <i class="bi bi-exclamation-triangle"></i> <?= sanitize($msg) ?>
  </div>
  <?php endif; ?>

  <h5 class="fw-bold mb-1" style="color:var(--ezs-navy)">Create new password</h5>
  <p class="small text-muted mb-3">For account <strong><?= sanitize($email) ?></strong></p>

  <form method="POST" data-validate>
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <!-- New password -->
    <div class="mb-2">
      <label class="ezs-label">New Password <span class="text-danger">*</span></label>
      <div class="password-wrap">
        <input type="password" id="password" name="password" class="ezs-input"
               placeholder="Enter new password" required autocomplete="new-password">
        <button type="button" class="password-toggle"><i class="bi bi-eye"></i></button>
      </div>
      <!-- Strength bar -->
      <div class="strength-bar-wrap"><div class="strength-bar" id="strengthBar"></div></div>
      <div class="strength-label" id="strengthLabel" style="color:#94a3b8">Enter a password</div>
      <!-- Requirements checklist -->
      <ul class="req-list mt-2" id="reqList">
        <li id="req-len"><i class="bi bi-circle"></i> At least 8 characters</li>
        <li id="req-upper"><i class="bi bi-circle"></i> One uppercase letter</li>
        <li id="req-num"><i class="bi bi-circle"></i> One number</li>
        <li id="req-special"><i class="bi bi-circle"></i> One special character (!@#$…)</li>
      </ul>
    </div>

    <!-- Confirm password -->
    <div class="mb-4">
      <label class="ezs-label">Confirm Password <span class="text-danger">*</span></label>
      <div class="password-wrap">
        <input type="password" id="confirm_password" name="confirm_password" class="ezs-input"
               placeholder="Re-enter new password" required autocomplete="new-password">
        <button type="button" class="password-toggle"><i class="bi bi-eye"></i></button>
      </div>
      <div class="small mt-1" id="matchMsg" style="display:none"></div>
    </div>

    <button type="submit" class="btn-ezs btn-ezs-primary w-100 justify-content-center">
      <i class="bi bi-lock"></i> Reset Password
    </button>
  </form>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<script>
const pwInput   = document.getElementById('password');
const cfInput   = document.getElementById('confirm_password');
const bar       = document.getElementById('strengthBar');
const label     = document.getElementById('strengthLabel');
const matchMsg  = document.getElementById('matchMsg');

const reqs = {
  len:     { el: document.getElementById('req-len'),     fn: v => v.length >= 8 },
  upper:   { el: document.getElementById('req-upper'),   fn: v => /[A-Z]/.test(v) },
  num:     { el: document.getElementById('req-num'),     fn: v => /[0-9]/.test(v) },
  special: { el: document.getElementById('req-special'), fn: v => /[^a-zA-Z0-9]/.test(v) },
};

const levels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
const colors = ['', '#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#27ae60'];

if (pwInput) {
  pwInput.addEventListener('input', () => {
    const v     = pwInput.value;
    let score   = 0;

    Object.values(reqs).forEach(r => {
      const met = r.fn(v);
      r.el.classList.toggle('met', met);
      r.el.querySelector('i').className = met ? 'bi bi-check-circle-fill' : 'bi bi-circle';
      if (met) score++;
    });
    if (v.length >= 12) score = Math.min(5, score + 1);

    bar.style.width      = (score / 5 * 100) + '%';
    bar.style.background = colors[score] || '#e2e8f0';
    label.textContent    = v ? levels[score] || 'Very Weak' : 'Enter a password';
    label.style.color    = colors[score] || '#94a3b8';

    checkMatch();
  });
}

if (cfInput) {
  cfInput.addEventListener('input', checkMatch);
}

function checkMatch() {
  if (!cfInput || !pwInput || !cfInput.value) { matchMsg.style.display = 'none'; return; }
  const match = pwInput.value === cfInput.value;
  matchMsg.style.display = 'block';
  matchMsg.innerHTML = match
    ? '<span style="color:var(--ezs-green)"><i class="bi bi-check-circle-fill me-1"></i>Passwords match</span>'
    : '<span style="color:var(--ezs-red)"><i class="bi bi-x-circle-fill me-1"></i>Passwords do not match</span>';
}
</script>
</body>
</html>