<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle  = 'Notifications';
$activePage = 'notifications';
$user = currentUser();
$uid  = (int)($user['id'] ?? 0);

if (isset($_GET['mark_all'])) {
    db_execute("UPDATE notifications SET is_read=1 WHERE user_id=?", 'i', [$uid]);
    header('Location: notifications.php'); exit;
}
if (isset($_GET['mark'])) {
    db_execute("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?", 'ii', [(int)$_GET['mark'], $uid]);
    header('Location: notifications.php'); exit;
}

$notifications = db_query(
    "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC",
    'i', [$uid]
);
$unreadCount = 0;
foreach ($notifications as $notification) {
    if (empty($notification['is_read'])) {
        $unreadCount++;
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
  <div>
    <h1 class="page-heading"><i class="bi bi-bell me-2"></i>Notifications</h1>
    <p class="page-sub"><?= count($notifications) ?> total</p>
  </div>
  <?php if($unreadCount > 0): ?>
  <a href="?mark_all=1" class="btn-ezs btn-ezs-outline">
    <i class="bi bi-check2-all"></i> Mark all read
  </a>
  <?php endif; ?>
</div>

<?php if($notifications): foreach($notifications as $n):
  $notifType = $n['status'] ?? 'info';
  $notifBg = [
    'info' => 'var(--ezs-blue-soft)',
    'success' => 'var(--ezs-green-soft)',
    'warning' => 'var(--ezs-gold-soft)',
    'error' => 'var(--ezs-red-soft)',
  ][$notifType] ?? 'var(--ezs-blue-soft)';
  $notifColor = [
    'info' => 'var(--ezs-blue)',
    'success' => 'var(--ezs-green)',
    'warning' => 'var(--ezs-gold)',
    'error' => 'var(--ezs-red)',
  ][$notifType] ?? 'var(--ezs-blue)';
  $notifIcon = [
    'info' => 'info-circle',
    'success' => 'check-circle',
    'warning' => 'exclamation-triangle',
    'error' => 'x-circle',
  ][$notifType] ?? 'bell';
?>
<div class="ezs-card mb-2 <?= $n['is_read'] ? '' : '' ?>"
     style="border-left:4px solid <?= $n['is_read'] ? 'var(--ezs-border)' : 'var(--ezs-blue)' ?>;padding:1rem 1.25rem">
  <div class="d-flex justify-content-between align-items-start gap-3">
    <div class="d-flex gap-3 align-items-start">
      <div style="width:36px;height:36px;border-radius:9px;display:grid;place-items:center;flex-shrink:0;
                  background:<?= $notifBg ?>;
                  color:<?= $notifColor ?>">
        <i class="bi bi-<?= $notifIcon ?>"></i>
      </div>
      <div>
        <div class="small fw-semibold <?= $n['is_read'] ? 'text-muted' : '' ?>"><?= sanitize($n['title']) ?></div>
        <div class="small mt-1 <?= $n['is_read'] ? 'text-muted' : '' ?>"><?= sanitize($n['message']) ?></div>
        <div class="x-small text-muted mt-1"><?= date('F j, Y g:i A', strtotime($n['created_at'])) ?></div>
      </div>
    </div>
    <?php if(!$n['is_read']): ?>
    <a href="?mark=<?= $n['id'] ?>" class="btn-ezs btn-ezs-outline flex-shrink-0"
       style="padding:.25rem .65rem;font-size:.75rem">Mark read</a>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; else: ?>
<div class="ezs-card text-center py-5">
  <i class="bi bi-bell-slash text-muted" style="font-size:2.5rem"></i>
  <p class="mt-2 text-muted mb-0">No notifications yet.</p>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
