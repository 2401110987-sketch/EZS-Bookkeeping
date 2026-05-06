<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'My Profile'; $activePage = '';
$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $name = sanitize(trim($_POST['name'] ?? ''));
    if (strlen($name) < 2) { $msg = 'Name too short.'; $msgType = 'danger'; }
    else {
        db_execute("UPDATE users SET name=? WHERE id=?", 'si', [$name, (int)$_SESSION['user_id']]);
        $_SESSION['user_name'] = $name;
        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 8) { $msg = 'Password too short.'; $msgType = 'danger'; }
            else {
                $hash = password_hash($_POST['new_password'], PASSWORD_BCRYPT, ['cost'=>12]);
                db_execute("UPDATE users SET password=? WHERE id=?", 'si', [$hash, (int)$_SESSION['user_id']]);
                $msg = 'Profile and password updated.'; $msgType = 'success';
            }
        } else { $msg = 'Profile updated.'; $msgType = 'success'; }
    }
    $user = currentUser();
}
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-heading mb-4"><i class="bi bi-person me-2"></i>My Profile</h1>
<?php if($msg): ?><div class="ezs-alert ezs-alert-<?=$msgType?>" data-autodismiss><i class="bi bi-check-circle"></i> <?=sanitize($msg)?></div><?php endif; ?>
<div class="row justify-content-center"><div class="col-lg-6">
<div class="ezs-card">
  <form method="POST" data-validate>
    <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
    <div class="text-center mb-4">
      <div class="user-avatar mx-auto mb-2" style="width:64px;height:64px;font-size:1.5rem"><?=strtoupper(substr($user['name'],0,2))?></div>
      <div class="fw-bold"><?=sanitize($user['name'])?></div>
      <div class="small text-muted"><?=sanitize($user['email'])?></div>
      <span class="badge mt-1" style="background:var(--ezs-gold-soft);color:var(--ezs-gold)">Admin</span>
    </div>
    <div class="mb-3"><label class="ezs-label">Full Name *</label><input type="text" name="name" class="ezs-input" value="<?=sanitize($user['name'])?>" required></div>
    <div class="mb-3"><label class="ezs-label">Email <span class="text-muted small">(cannot change)</span></label><input type="email" class="ezs-input" value="<?=sanitize($user['email'])?>" disabled></div>
    <hr>
    <div class="mb-3"><label class="ezs-label">New Password <span class="text-muted small">(leave blank to keep current)</span></label>
      <div class="password-wrap"><input type="password" name="new_password" id="password" class="ezs-input" placeholder="Min 8 characters"><button type="button" class="password-toggle"><i class="bi bi-eye"></i></button></div>
    </div>
    <button class="btn-ezs btn-ezs-primary w-100 justify-content-center"><i class="bi bi-save"></i> Save Changes</button>
  </form>
</div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
