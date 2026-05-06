<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Audit Log'; $activePage = 'audit';
$logs = db_query(
    "SELECT al.*, u.name FROM audit_log al LEFT JOIN users u ON u.id=al.user_id
     ORDER BY al.created_at DESC LIMIT 200"
);
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-heading mb-1"><i class="bi bi-shield-check me-2"></i>Audit Log</h1>
<p class="page-sub mb-4">Last 200 system events</p>
<div class="ezs-card p-0">
  <div class="table-responsive">
    <table class="ezs-table">
      <thead><tr><th>#</th><th>User</th><th>Action</th><th>Target</th><th>Details</th><th>Time</th></tr></thead>
      <tbody>
      <?php foreach($logs as $l): ?>
      <tr>
        <td class="text-muted small"><?=$l['id']?></td>
        <td class="small"><?=sanitize($l['name']??'System')?></td>
        <td><span class="status-badge status-active" style="font-size:.7rem"><?=sanitize($l['action'])?></span></td>
        <td class="small text-muted"><?=sanitize($l['action_target'] ?? '—')?><?=isset($l['target_id']) && $l['target_id'] ? ' #'.$l['target_id'] : ''?></td>
        <td class="small text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=sanitize($l['details']??'—')?></td>
        <td class="small text-muted"><?=date('M j, Y g:i A',strtotime($l['created_at']))?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>