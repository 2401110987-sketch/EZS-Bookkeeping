<?php
// client/dashboard.php — EZS Bookkeeping Services

require_once __DIR__ . '/../includes/auth.php';
requireClient();

$pageTitle  = 'My Dashboard';
$activePage = 'dashboard';

// currentUser() is safe now — requireClient() ensures clients row exists
$user = currentUser();
$uid  = (int)($user['id']        ?? 0);
$cid  = (int)($user['client_id'] ?? 0);

$totalReqs    = $cid ? (db_query("SELECT COUNT(*) AS n FROM service_requests WHERE client_id=?", 'i', [$cid], true)['n'] ?? 0) : 0;
$pendingReqs  = $cid ? (db_query("SELECT COUNT(*) AS n FROM service_requests WHERE client_id=? AND status='pending'", 'i', [$cid], true)['n'] ?? 0) : 0;
$approvedReqs = $cid ? (db_query("SELECT COUNT(*) AS n FROM service_requests WHERE client_id=? AND status IN ('approved','completed')", 'i', [$cid], true)['n'] ?? 0) : 0;
$totalFiles   = $uid  ? (db_query("SELECT COUNT(*) AS n FROM files WHERE uploaded_by=?", 'i', [$uid], true)['n'] ?? 0) : 0;

$recentReqs = $cid ? db_query(
    "SELECT * FROM service_requests WHERE client_id=? ORDER BY created_at DESC LIMIT 5", 'i', [$cid]
) : [];

$notifications = $uid ? db_query(
    "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5", 'i', [$uid]
) : [];

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading">Welcome, <?= sanitize($user['name'] ?? 'Client') ?>!</h1>
    <p class="page-sub">
      <?= sanitize($user['company'] ?? 'EZS Bookkeeping Client Portal') ?> &bull; <?= date('l, F j, Y') ?>
    </p>
  </div>
  <a href="<?= APP_URL ?>/client/submit_request.php" class="btn-ezs btn-ezs-primary">
    <i class="bi bi-plus-lg"></i> New Request
  </a>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon navy"><i class="bi bi-inbox"></i></div>
      <div><div class="stat-value"><?= $totalReqs ?></div><div class="stat-label">Total Requests</div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon gold"><i class="bi bi-hourglass-split"></i></div>
      <div><div class="stat-value"><?= $pendingReqs ?></div><div class="stat-label">Pending</div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
      <div><div class="stat-value"><?= $approvedReqs ?></div><div class="stat-label">Approved</div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="bi bi-folder2"></i></div>
      <div><div class="stat-value"><?= $totalFiles ?></div><div class="stat-label">My Files</div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Recent requests -->
  <div class="col-lg-7">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Recent Requests</span>
        <a href="<?= APP_URL ?>/client/my_requests.php" class="btn-ezs btn-ezs-outline"
           style="padding:.35rem .85rem;font-size:.8rem">View All</a>
      </div>
      <?php if ($recentReqs): foreach ($recentReqs as $r): ?>
      <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
        <div>
          <div class="small fw-semibold"><?= sanitize($r['title']) ?></div>
          <div class="x-small text-muted">
            <?= ucwords(str_replace('_', ' ', $r['service_type'] ?? 'other')) ?> &bull;
            <?= date('M j, Y', strtotime($r['created_at'])) ?>
          </div>
        </div>
        <span class="status-badge status-<?= $r['status'] ?>">
          <?= ucwords(str_replace('_', ' ', $r['status'])) ?>
        </span>
      </div>
      <?php endforeach; else: ?>
      <div class="text-center py-4">
        <i class="bi bi-inbox text-muted" style="font-size:2rem"></i>
        <p class="text-muted small mt-2 mb-0">
          No requests yet.
          <a href="<?= APP_URL ?>/client/submit_request.php">Submit your first request</a>.
        </p>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Notifications + Quick Actions -->
  <div class="col-lg-5">
    <div class="ezs-card mb-3">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Notifications</span>
        <?php if (($unreadCount ?? 0) > 0): ?>
        <span class="badge bg-danger rounded-pill"><?= $unreadCount ?> new</span>
        <?php endif; ?>
      </div>
      <?php if ($notifications): foreach ($notifications as $n): ?>
      <div class="d-flex gap-2 py-2 border-bottom <?= $n['is_read'] ? '' : 'fw-semibold' ?>">
        <i class="bi bi-circle-fill flex-shrink-0"
           style="font-size:.4rem;color:var(--notif-<?= $n['status'] ?? 'info' ?>);margin-top:.5rem"></i>
        <div>
          <div class="small"><?= sanitize($n['title']) ?></div>
          <div class="x-small text-muted"><?= date('M j, g:i A', strtotime($n['created_at'])) ?></div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p class="text-muted small text-center py-3 mb-0">No notifications yet.</p>
      <?php endif; ?>
      <div class="mt-2 text-center">
        <a href="<?= APP_URL ?>/client/notifications.php" class="small text-decoration-none">
          View all notifications →
        </a>
      </div>
    </div>

    <!-- Quick actions -->
    <div class="ezs-card">
      <div class="ezs-card-title mb-3">Quick Actions</div>
      <div class="d-grid gap-2">
        <a href="<?= APP_URL ?>/client/submit_request.php" class="btn-ezs btn-ezs-primary justify-content-center">
          <i class="bi bi-plus-circle"></i> Submit New Request
        </a>
        <a href="<?= APP_URL ?>/client/upload.php" class="btn-ezs btn-ezs-gold justify-content-center">
          <i class="bi bi-cloud-upload"></i> Upload Document
        </a>
        <a href="<?= APP_URL ?>/client/my_files.php" class="btn-ezs btn-ezs-outline justify-content-center">
          <i class="bi bi-folder2-open"></i> View My Files
        </a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>