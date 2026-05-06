<?php
// index.php — EZS Bookkeeping Services

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'recaptcha.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/' . ($_SESSION['user_role'] === 'admin' ? 'admin' : 'client') . '/dashboard.php');
    exit;
}

$msg     = '';
$msgType = '';
$tab     = $_GET['tab'] ?? 'login';

// Flash messages from redirects
$flashMap = [
    'login_required'  => ['danger',  'Please log in to access that page.'],
    'session_expired' => ['warning', 'Your session has expired. Please log in again.'],
    'logged_out'      => ['info',    'You have been logged out successfully.'],
    'pw_reset_done'   => ['success', 'Password reset successfully! You can now log in.'],
];
if (isset($_GET['msg'], $flashMap[$_GET['msg']])) {
    [$msgType, $msg] = $flashMap[$_GET['msg']];
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid form submission. Please try again.';
        $msgType = 'danger';
    } elseif (isset($_POST['action'])) {

        if ($_POST['action'] === 'login') {
            $result = attemptLogin($_POST['email'] ?? '', $_POST['password'] ?? '', $_POST['g-recaptcha-response'] ?? '');
            if ($result['success']) {
                header('Location: ' . APP_URL . '/' . ($result['role'] === 'admin' ? 'admin' : 'client') . '/dashboard.php');
                exit;
            }
            $msg     = $result['message'];
            $msgType = 'danger';

        } elseif ($_POST['action'] === 'register') {
            $result  = registerClient($_POST);
            $msg     = $result['message'];
            $msgType = $result['success'] ? 'success' : 'danger';
            if ($result['success']) $tab = 'login';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= APP_NAME ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://www.google.com/recaptcha/api.js?onload=onRecaptchaLoad&render=explicit" async defer></script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<style>
  /* Tab switcher */
  .tab-btn {
    flex: 1;
    padding: .6rem;
    border: none;
    background: transparent;
    font-size: .875rem;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    transition: all .2s;
    border-radius: 8px;
  }
  .tab-btn.active {
    background: linear-gradient(135deg, var(--ezs-navy), var(--ezs-navy-light));
    color: #fff;
    box-shadow: 0 4px 12px rgba(13,27,46,.25);
  }
  .tab-wrap {
    display: flex;
    gap: .35rem;
    background: #f1f5f9;
    padding: .35rem;
    border-radius: 10px;
    margin-bottom: 1.5rem;
  }
  /* Forgot password link */
  .forgot-link {
    font-size: .8rem;
    color: var(--ezs-blue);
    text-decoration: none;
    font-weight: 600;
    transition: color .2s, opacity .2s;
  }
  .forgot-link:hover { color: var(--ezs-navy); opacity: .85; }

  /* Let the page scroll instead of trapping the register form inside a short inner area */
  #form-register { padding-right: 2px; }

  html, body {
    min-height: 100%;
  }
  .auth-page {
    min-height: 100vh;
    min-height: 100dvh;
    overflow-x: hidden;
    overflow-y: auto;
  }
  .auth-card {
    max-height: calc(100vh - 3rem) !important;
    max-height: calc(100dvh - 3rem) !important;
    overflow-y: auto !important;
    margin: 1rem auto 1.5rem !important;
  }
  @media (max-width: 576px) {
    .auth-card {
      padding: 1.75rem 1.25rem !important;
      max-height: calc(100vh - 2rem) !important;
      max-height: calc(100dvh - 2rem) !important;
      overflow-y: auto !important;
    }
  }

  @media (max-height: 820px) {
    .auth-page {
      padding-top: 1rem;
      padding-bottom: 1rem;
    }
  }
</style>
</head>
<body class="auth-page">

<a href="<?= APP_URL ?>/landing.php" class="position-absolute top-0 start-0 m-3 m-md-4 text-decoration-none" style="color: rgba(255,255,255,0.7); font-size: .9rem; font-weight: 500; transition: color 0.2s; z-index: 10;">
  <i class="bi bi-arrow-left me-1"></i> Back to Homepage
</a>

<div class="auth-card">

  <!-- Logo -->
  <img src="<?= APP_URL ?>/assets/img/ezs_logo.png"
       alt="EZS Bookkeeping Services"
       class="auth-logo-img"
       onerror="this.style.display='none';document.getElementById('logo-fallback').style.display='flex'">
  <div id="logo-fallback" class="auth-logo" style="display:none">
    <i class="bi bi-book-half"></i>
  </div>

  <p class="auth-sub">Making business easy</p>

  <!-- Flash alert -->
  <?php if ($msg): ?>
  <div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
    <i class="bi bi-<?= match($msgType) {
      'success' => 'check-circle-fill',
      'danger'  => 'exclamation-triangle-fill',
      'warning' => 'exclamation-circle-fill',
      default   => 'info-circle-fill'
    } ?>"></i>
    <span><?= sanitize($msg) ?></span>
  </div>
  <?php endif; ?>

  <!-- Tab switcher -->
  <div class="tab-wrap">
    <button class="tab-btn <?= $tab === 'login' ? 'active' : '' ?>" id="tab-login-btn" onclick="switchTab('login')">
      <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
    </button>
    <button class="tab-btn <?= $tab === 'register' ? 'active' : '' ?>" id="tab-register-btn" onclick="switchTab('register')">
      <i class="bi bi-person-plus me-1"></i>Register
    </button>
  </div>

  <!-- ═══════════════════════════════════════════════ -->
  <!-- LOGIN FORM                                      -->
  <!-- ═══════════════════════════════════════════════ -->
  <form id="form-login" data-validate method="POST"
        <?= $tab !== 'login' ? 'style="display:none"' : '' ?>>
    <input type="hidden" name="action"     value="login">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="mb-3">
      <label class="ezs-label" for="login-email">Email Address</label>
      <div class="position-relative">
        <span style="position:absolute;left:.85rem;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none">
          <i class="bi bi-envelope"></i>
        </span>
        <input type="email" id="login-email" name="email" class="ezs-input"
               style="padding-left:2.4rem"
               placeholder="you@example.com"
               value="<?= sanitize($_POST['email'] ?? '') ?>"
               required autocomplete="email">
      </div>
    </div>

    <div class="mb-1">
      <div class="d-flex justify-content-between align-items-center mb-1">
        <label class="ezs-label mb-0" for="login-password">Password</label>
        <a href="<?= APP_URL ?>/forgot_password.php" class="forgot-link">
          <i class="bi bi-key me-1"></i>Forgot password?
        </a>
      </div>
      <div class="password-wrap">
        <span style="position:absolute;left:.85rem;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none;z-index:1">
          <i class="bi bi-lock"></i>
        </span>
        <input type="password" id="login-password" name="password" class="ezs-input"
               style="padding-left:2.4rem"
               placeholder="Enter your password"
               required autocomplete="current-password">
        <button type="button" class="password-toggle"><i class="bi bi-eye"></i></button>
      </div>
    </div>

    <div class="mb-3 mt-2">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="rememberMe">
        <label class="form-check-label small text-muted" for="rememberMe">Remember me</label>
      </div>
    </div>

    <div class="mb-3 d-flex justify-content-center">
      <?php render_recaptcha('recaptcha-login'); ?>
    </div>

    <button type="submit" class="btn-ezs btn-ezs-primary w-100 justify-content-center py-2">
      <i class="bi bi-box-arrow-in-right"></i> Sign In
    </button>

    <div class="d-flex align-items-center my-3">
      <div class="flex-grow-1 border-bottom"></div>
      <div class="mx-3 text-muted small">OR</div>
      <div class="flex-grow-1 border-bottom"></div>
    </div>

    <a href="google-login.php" class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center" style="border-radius: 8px; font-weight: 500;">
      <i class="bi bi-google text-danger me-2"></i> Sign in with Google
    </a>

    <p class="text-center small text-muted mt-3 mb-0">
      Don't have an account?
      <a href="#" onclick="switchTab('register')" class="fw-semibold text-decoration-none"
         style="color:var(--ezs-blue)">Register here</a>
    </p>
  </form>

  <!-- ═══════════════════════════════════════════════ -->
  <!-- REGISTER FORM                                   -->
  <!-- ═══════════════════════════════════════════════ -->
  <form id="form-register" data-validate method="POST"
        <?= $tab !== 'register' ? 'style="display:none"' : '' ?>>
    <input type="hidden" name="action"     value="register">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="row g-2 mb-1">
      <!-- Full name -->
      <div class="col-12">
        <label class="ezs-label">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="ezs-input"
               placeholder="Juan Dela Cruz" required maxlength="100"
               value="<?= sanitize($_POST['name'] ?? '') ?>">
      </div>
      <!-- Email -->
      <div class="col-12">
        <label class="ezs-label">Email Address <span class="text-danger">*</span></label>
        <input type="email" name="email" class="ezs-input"
               placeholder="you@example.com" required autocomplete="email"
               value="<?= sanitize($_POST['email'] ?? '') ?>">
      </div>
      <!-- Company + Phone -->
      <div class="col-sm-6">
        <label class="ezs-label">Company / Business</label>
        <input type="text" name="company" class="ezs-input"
               placeholder="Your company name"
               value="<?= sanitize($_POST['company'] ?? '') ?>">
      </div>
      <div class="col-sm-6">
        <label class="ezs-label">Phone Number</label>
        <input type="tel" name="phone" class="ezs-input"
               placeholder="+63 9XX XXX XXXX"
               value="<?= sanitize($_POST['phone'] ?? '') ?>">
      </div>
      <!-- Address -->
      <div class="col-12">
        <label class="ezs-label">Address <span class="text-danger">*</span></label>
        <input type="text" name="address" class="ezs-input"
               placeholder="123 Main St, City, Province" required
               value="<?= sanitize($_POST['address'] ?? '') ?>">
      </div>
      <!-- Password -->
      <div class="col-12">
        <label class="ezs-label">Password <span class="text-danger">*</span></label>
        <div class="password-wrap">
          <input type="password" id="reg-password" name="password" class="ezs-input"
                 placeholder="Min 8 chars, 1 uppercase, 1 number"
                 required minlength="8" autocomplete="new-password">
          <button type="button" class="password-toggle"><i class="bi bi-eye"></i></button>
        </div>
        <!-- Inline strength bar -->
        <div style="height:4px;background:#e2e8f0;border-radius:999px;margin-top:.4rem;overflow:hidden">
          <div id="reg-strength-bar" style="height:100%;width:0;border-radius:999px;transition:width .3s,background .3s"></div>
        </div>
        <div id="reg-strength-label" style="font-size:.72rem;color:#94a3b8;margin-top:.2rem"></div>
      </div>
      <!-- Confirm password -->
      <div class="col-12">
        <label class="ezs-label">Confirm Password <span class="text-danger">*</span></label>
        <div class="password-wrap">
          <input type="password" id="reg-confirm" name="confirm_password" class="ezs-input"
                 placeholder="Re-enter password" required autocomplete="new-password">
          <button type="button" class="password-toggle"><i class="bi bi-eye"></i></button>
        </div>
        <div id="reg-match-msg" style="font-size:.72rem;margin-top:.2rem"></div>
      </div>
    </div>

    <div class="mb-3 mt-2 d-flex justify-content-center">
      <?php render_recaptcha('recaptcha-register'); ?>
    </div>

    <button type="submit" class="btn-ezs btn-ezs-gold w-100 justify-content-center mt-2 py-2">
      <i class="bi bi-person-plus"></i> Create Account
    </button>

    <p class="text-center small text-muted mt-3 mb-0">
      Already have an account?
      <a href="#" onclick="switchTab('login')" class="fw-semibold text-decoration-none"
         style="color:var(--ezs-blue)">Sign in here</a>
    </p>
  </form>

</div><!-- /.auth-card -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<script>
// ── Tab switching ────────────────────────────────────────────
function switchTab(tab) {
  const loginForm  = document.getElementById('form-login');
  const regForm    = document.getElementById('form-register');
  const loginBtn   = document.getElementById('tab-login-btn');
  const regBtn     = document.getElementById('tab-register-btn');

  if (tab === 'login') {
    loginForm.style.display = '';
    regForm.style.display   = 'none';
    loginBtn.classList.add('active');
    regBtn.classList.remove('active');
    resetInactiveCaptcha('login');
  } else {
    loginForm.style.display = 'none';
    regForm.style.display   = '';
    loginBtn.classList.remove('active');
    regBtn.classList.add('active');
    resetInactiveCaptcha('register');
  }
}

// ── reCAPTCHA explicit render (fixes dual-widget issue) ──────
var recaptchaLoginId   = null;
var recaptchaRegisterId = null;
var RECAPTCHA_SITE_KEY = '<?= RECAPTCHA_SITE_KEY ?>';

function onRecaptchaLoad() {
  recaptchaLoginId = grecaptcha.render('recaptcha-login', {
    sitekey: RECAPTCHA_SITE_KEY
  });
  recaptchaRegisterId = grecaptcha.render('recaptcha-register', {
    sitekey: RECAPTCHA_SITE_KEY
  });
}

// Reset the inactive tab's captcha on tab switch so it stays fresh
function resetInactiveCaptcha(tab) {
  try {
    if (tab === 'login' && recaptchaRegisterId !== null) {
      grecaptcha.reset(recaptchaRegisterId);
    } else if (tab === 'register' && recaptchaLoginId !== null) {
      grecaptcha.reset(recaptchaLoginId);
    }
  } catch(e) {}
}

// ── Register: password strength ──────────────────────────────
const regPw    = document.getElementById('reg-password');
const regCf    = document.getElementById('reg-confirm');
const strBar   = document.getElementById('reg-strength-bar');
const strLabel = document.getElementById('reg-strength-label');
const matchMsg = document.getElementById('reg-match-msg');

const levels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
const colors = ['', '#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#27ae60'];

if (regPw) {
  regPw.addEventListener('input', () => {
    const v = regPw.value;
    let score = 0;
    if (v.length >= 8)           score++;
    if (/[A-Z]/.test(v))         score++;
    if (/[0-9]/.test(v))         score++;
    if (/[^a-zA-Z0-9]/.test(v))  score++;
    if (v.length >= 12)          score = Math.min(5, score + 1);

    strBar.style.width      = (score / 5 * 100) + '%';
    strBar.style.background = colors[score] || '#e2e8f0';
    strLabel.textContent    = v ? (levels[score] || 'Very Weak') : '';
    strLabel.style.color    = colors[score] || '#94a3b8';
    checkMatch();
  });
}

if (regCf) {
  regCf.addEventListener('input', checkMatch);
}

function checkMatch() {
  if (!regCf || !regPw || !regCf.value) { matchMsg.textContent = ''; return; }
  const ok = regPw.value === regCf.value;
  matchMsg.innerHTML = ok
    ? '<span style="color:#1a7a4a"><i class="bi bi-check-circle-fill"></i> Passwords match</span>'
    : '<span style="color:#b52b2b"><i class="bi bi-x-circle-fill"></i> Passwords do not match</span>';
}
</script>
</body>
</html>
