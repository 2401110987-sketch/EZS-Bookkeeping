<?php
// verify_code.php — EZS Bookkeeping Services
// Step 2: User enters the 6-digit code sent to their email

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'mailer.php';

if (isLoggedIn()) { header('Location: ' . APP_URL . '/index.php'); exit; }

// Must have email in session from step 1
if (empty($_SESSION['reset_email'])) {
    header('Location: ' . APP_URL . '/forgot_password.php');
    exit;
}

$email   = $_SESSION['reset_email'];
$msg     = '';
$msgType = '';

// ── Resend code ───────────────────────────────────────────────
if (isset($_GET['resend'])) {
    $user = db_query("SELECT id, name FROM users WHERE email = ?", 's', [$email], true);
    if ($user) {
        db_execute("UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0", 's', [$email]);
        $code      = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        db_execute(
            "INSERT INTO password_resets (email, code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))",
            'ss', [$email, $code]
        );
        $sent = sendResetCode($user['name'], $email, $code);
        $msg     = $sent ? 'A new code has been sent to your email.' : 'Failed to resend. Please try again.';
        $msgType = $sent ? 'success' : 'danger';
    }
}

// ── Handle code submission ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid request.'; $msgType = 'danger';
    } else {
        // Join the 6 individual digit fields into one code
        $digits = [];
        for ($i = 1; $i <= 6; $i++) {
            $digits[] = trim($_POST["digit$i"] ?? '');
        }
        $code = implode('', $digits);

        if (strlen($code) !== 6 || !ctype_digit($code)) {
            $msg = 'Please enter the full 6-digit code.';
            $msgType = 'danger';
        } else {
            $reset = db_query(
                "SELECT * FROM password_resets
                 WHERE email = ? AND code = ? AND used = 0 AND expires_at > NOW()
                 ORDER BY created_at DESC LIMIT 1",
                'ss', [$email, $code], true
            );

            if (!$reset) {
                $msg = 'The code is incorrect or has expired. Please request a new one.';
                $msgType = 'danger';
            } else {
                // Code is valid — mark as used and move to step 3
                db_execute(
                    "UPDATE password_resets SET used = 1 WHERE id = ?",
                    'i', [$reset['id']]
                );
                $_SESSION['reset_verified'] = true;
                header('Location: ' . APP_URL . '/reset_password.php');
                exit;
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
<title>Enter Code — <?= APP_NAME ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<style>
  .code-inputs { display: flex; gap: .6rem; justify-content: center; margin: 1.5rem 0; }
  .digit-input {
    width: 50px; height: 58px;
    text-align: center;
    font-size: 1.5rem;
    font-weight: 700;
    border: 2px solid var(--ezs-border);
    border-radius: 10px;
    color: var(--ezs-navy);
    transition: border-color .2s, box-shadow .2s, transform .15s;
    background: #fff;
  }
  .digit-input:focus {
    outline: none;
    border-color: var(--ezs-blue);
    box-shadow: 0 0 0 4px rgba(46,134,222,0.12);
    transform: scale(1.08);
  }
  .digit-input.filled { border-color: var(--ezs-blue); background: #f0f7ff; }

  /* Countdown timer */
  .timer { font-size: .85rem; color: #64748b; text-align: center; margin-top: .5rem; }
  .timer span { font-weight: 700; color: var(--ezs-blue); }
  .timer.expired span { color: var(--ezs-red); }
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
    <div class="step-item active">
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
    <i class="bi bi-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
    <?= sanitize($msg) ?>
  </div>
  <?php endif; ?>

  <h5 class="fw-bold mb-1 text-center" style="color:var(--ezs-navy)">Check your email</h5>
  <p class="small text-muted text-center mb-0">
    We sent a 6-digit code to<br>
    <strong><?= sanitize($email) ?></strong>
  </p>

  <form method="POST" id="codeForm">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <!-- 6 individual digit boxes -->
    <div class="code-inputs">
      <?php for ($i = 1; $i <= 6; $i++): ?>
      <input type="text" name="digit<?= $i ?>" id="digit<?= $i ?>"
             class="digit-input"
             maxlength="1" inputmode="numeric" pattern="[0-9]"
             autocomplete="off" required>
      <?php endfor; ?>
    </div>

    <!-- Countdown -->
    <div class="timer" id="timer">
      Code expires in <span id="countdown">15:00</span>
    </div>

    <button type="submit" class="btn-ezs btn-ezs-primary w-100 justify-content-center mt-3 mb-3">
      <i class="bi bi-shield-check"></i> Verify Code
    </button>

    <div class="d-flex justify-content-between align-items-center">
      <a href="<?= APP_URL ?>/forgot_password.php" class="small text-decoration-none text-muted">
        <i class="bi bi-arrow-left me-1"></i>Change email
      </a>
      <a href="?resend=1" class="small text-decoration-none fw-semibold" style="color:var(--ezs-blue)" id="resendLink">
        <i class="bi bi-arrow-clockwise me-1"></i>Resend code
      </a>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<script>
// ── Auto-advance digit inputs ────────────────────────────────
const inputs = document.querySelectorAll('.digit-input');

inputs.forEach((input, idx) => {
  input.addEventListener('input', e => {
    // Only allow digits
    input.value = input.value.replace(/\D/g, '').slice(-1);
    if (input.value) {
      input.classList.add('filled');
      if (idx < inputs.length - 1) inputs[idx + 1].focus();
    } else {
      input.classList.remove('filled');
    }
    // Auto-submit if all filled
    const allFilled = [...inputs].every(i => i.value.length === 1);
    if (allFilled) {
      setTimeout(() => document.getElementById('codeForm').requestSubmit(), 200);
    }
  });

  input.addEventListener('keydown', e => {
    if (e.key === 'Backspace' && !input.value && idx > 0) {
      inputs[idx - 1].focus();
      inputs[idx - 1].value = '';
      inputs[idx - 1].classList.remove('filled');
    }
  });

  // Handle paste of full code
  input.addEventListener('paste', e => {
    e.preventDefault();
    const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
    if (pasted.length === 6) {
      inputs.forEach((inp, i) => {
        inp.value = pasted[i] || '';
        inp.classList.toggle('filled', !!inp.value);
      });
      inputs[5].focus();
      setTimeout(() => document.getElementById('codeForm').requestSubmit(), 200);
    }
  });
});

inputs[0].focus();

// ── Countdown timer (15 minutes) ────────────────────────────
let seconds = 15 * 60;
const countdownEl = document.getElementById('countdown');
const timerEl     = document.getElementById('timer');
const resendLink  = document.getElementById('resendLink');

const tick = setInterval(() => {
  seconds--;
  if (seconds <= 0) {
    clearInterval(tick);
    countdownEl.textContent = 'Expired';
    timerEl.classList.add('expired');
    resendLink.style.fontWeight = '800';
    return;
  }
  const m = Math.floor(seconds / 60).toString().padStart(2, '0');
  const s = (seconds % 60).toString().padStart(2, '0');
  countdownEl.textContent = `${m}:${s}`;
}, 1000);
</script>
</body>
</html>