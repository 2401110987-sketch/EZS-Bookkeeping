<?php
require_once __DIR__ . '/../includes/auth.php';
requireClient();
$user = currentUser();
$pageTitle = 'Notifications'; $activePage = 'notifications';

if (isset($_GET['mark_all'])) {
    db_execute("UPDATE notifications SET is_read=1 WHERE user_id=?", 'i', [(int)$user['id']]);
    header('Location: notifications.php'); exit;
}
if (isset($_GET['mark']) ) {
    db_execute("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?", 'ii', [(int)$_GET['mark'], (int)$user['id']]);
    header('Location: notifications.php'); exit;
}

$notifications = db_query("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC", 'i', [(int)$user['id']]);
$unreadCount = 0;
foreach ($notifications as $notification) {
    if (empty($notification['is_read'])) {
        $unreadCount++;
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
  <div><h1 class="page-heading"><i class="bi bi-bell me-2"></i>Notifications</h1><p class="page-sub"><?=count($notifications)?> total</p></div>
  <?php if($unreadCount > 0): ?><a href="?mark_all=1" class="btn-ezs btn-ezs-outline">Mark all read</a><?php endif; ?>
</div>
<?php if($notifications): foreach($notifications as $n): ?>
<div class="ezs-card mb-2 <?=$n['is_read']?'':'border-start border-4'?>" style="<?=$n['is_read']?'':'border-left-color:var(--ezs-blue)!important;padding-left:1rem'?>">
  <div class="d-flex justify-content-between align-items-start">
    <div>
      <div class="small fw-semibold <?=$n['is_read']?'text-muted':''?>"><?=sanitize($n['title'])?></div>
      <div class="small mt-1"><?=sanitize($n['message'])?></div>
      <div class="x-small text-muted mt-1"><?=date('F j, Y g:i A',strtotime($n['created_at']))?></div>
    </div>
    <?php if(!$n['is_read']): ?>
    <a href="?mark=<?=$n['id']?>" class="btn-ezs btn-ezs-outline flex-shrink-0 ms-3" style="padding:.2rem .6rem;font-size:.75rem">Mark read</a>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; else: ?>
<div class="ezs-card text-center py-5"><i class="bi bi-bell-slash text-muted" style="font-size:2.5rem"></i><p class="mt-2 text-muted">No notifications yet.</p></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>