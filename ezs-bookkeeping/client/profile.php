<?php
require_once __DIR__ . '/../includes/auth.php';
requireClient(); // auto-creates clients row if missing

$pageTitle  = 'My Profile';
$activePage = '';
$msg        = '';
$msgType    = '';

// Fetch AFTER requireClient() so clients row is guaranteed to exist
$user = currentUser();
$uid  = (int)($user['id']        ?? 0);
$cid  = (int)($user['client_id'] ?? 0);

// If still null (edge case), redirect to dashboard to retry
if (!$user) {
    header('Location: ' . APP_URL . '/client/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $name = sanitize(trim($_POST['name'] ?? ''));

    if (strlen($name) < 2) {
        $msg     = 'Name must be at least 2 characters.';
        $msgType = 'danger';
    } else {
        db_execute("UPDATE users SET name=? WHERE id=?", 'si', [$name, $uid]);

        if ($cid) {
            db_execute(
                "UPDATE clients SET company=?, phone=?, address=? WHERE id=?",
                'sssi',
                [
                    sanitize($_POST['company'] ?? ''),
                    sanitize($_POST['phone']   ?? ''),
                    sanitize($_POST['address'] ?? ''),
                    $cid
                ]
            );
        }

        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 8) {
                $msg     = 'Password must be at least 8 characters.';
                $msgType = 'danger';
            } else {
                $hash = password_hash($_POST['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
                db_execute("UPDATE users SET password=? WHERE id=?", 'si', [$hash, $uid]);
            }
        }

        if (!$msg) {
            $msg     = 'Profile updated successfully.';
            $msgType = 'success';
        }

        $_SESSION['user_name'] = $name;
        $user = currentUser();
        $uid  = (int)($user['id']        ?? 0);
        $cid  = (int)($user['client_id'] ?? 0);
    }
}

include __DIR__ . '/../includes/header.php';
?>

<h1 class="page-heading mb-4"><i class="bi bi-person me-2"></i>My Profile</h1>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <i class="bi bi-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
  <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="ezs-card">
      <form method="POST" data-validate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <!-- Avatar -->
        <div class="text-center mb-4">
          <div class="user-avatar mx-auto mb-2" style="width:64px;height:64px;font-size:1.5rem">
            <?= strtoupper(substr($user['name'] ?? 'U', 0, 2)) ?>
          </div>
          <div class="fw-bold"><?= sanitize($user['name'] ?? '') ?></div>
          <div class="small text-muted"><?= sanitize($user['email'] ?? '') ?></div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12">
            <label class="ezs-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="ezs-input"
                   value="<?= sanitize($user['name'] ?? '') ?>" required>
          </div>
          <div class="col-sm-6">
            <label class="ezs-label">Company</label>
            <input type="text" name="company" class="ezs-input"
                   value="<?= sanitize($user['company'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="ezs-label">Phone</label>
            <input type="tel" name="phone" class="ezs-input"
                   value="<?= sanitize($user['phone'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="ezs-label">Address</label>
            <textarea name="address" class="ezs-input" rows="2"><?= sanitize($user['address'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <label class="ezs-label">Email <span class="text-muted small">(cannot be changed)</span></label>
            <input type="email" class="ezs-input"
                   value="<?= sanitize($user['email'] ?? '') ?>" disabled>
          </div>
        </div>

        <hr>

        <div class="mb-4">
          <label class="ezs-label">
            New Password
            <span class="text-muted small">(leave blank to keep current)</span>
          </label>
          <div class="password-wrap">
            <input type="password" name="new_password" id="password"
                   class="ezs-input" placeholder="Min 8 characters">
            <button type="button" class="password-toggle">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button class="btn-ezs btn-ezs-primary w-100 justify-content-center">
          <i class="bi bi-save"></i> Save Changes
        </button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>