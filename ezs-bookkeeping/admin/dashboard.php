<?php
// admin/dashboard.php — EZS Bookkeeping Services

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

// ── Aggregate stats ──────────────────────────────────────────
$totalClients   = db_query("SELECT COUNT(*) AS n FROM clients", '', [], true)['n'] ?? 0;
$totalRequests  = db_query("SELECT COUNT(*) AS n FROM service_requests", '', [], true)['n'] ?? 0;
$pendingReqs    = db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='pending'", '', [], true)['n'] ?? 0;
$approvedReqs   = db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='approved'", '', [], true)['n'] ?? 0;
$completedReqs  = db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='completed'", '', [], true)['n'] ?? 0;
$totalFiles     = db_query("SELECT COUNT(*) AS n FROM files", '', [], true)['n'] ?? 0;

// ── Recent requests ───────────────────────────────────────────
$recentRequests = db_query(
    "SELECT sr.*, u.name AS client_name, c.company, s.system_key as service_type
     FROM service_requests sr
     JOIN clients c ON c.id = sr.client_id
     JOIN users u   ON u.id = c.user_id
     LEFT JOIN services s ON s.id = sr.service_id
     ORDER BY sr.created_at DESC LIMIT 8"
);

// ── Status distribution ───────────────────────────────────────
$statusDist = db_query(
    "SELECT status, COUNT(*) AS n FROM service_requests GROUP BY status"
);

// ── Recent activity ───────────────────────────────────────────
$recentActivity = db_query(
    "SELECT al.*, u.name FROM audit_log al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC LIMIT 6"
);

include __DIR__ . '/../includes/header.php';
?>

<!-- Page header -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h1>
    <p class="page-sub">Welcome back, <?= sanitize($user['name']) ?> — <?= date('l, F j, Y') ?></p>
  </div>
  <a href="<?= APP_URL ?>/admin/reports.php" class="btn-ezs btn-ezs-gold">
    <i class="bi bi-bar-chart-line"></i> Generate Report
  </a>
</div>

<!-- Stat cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-value"><?= $totalClients ?></div>
        <div class="stat-label">Total Clients</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon navy"><i class="bi bi-inbox-fill"></i></div>
      <div>
        <div class="stat-value"><?= $totalRequests ?></div>
        <div class="stat-label">All Requests</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon gold"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-value"><?= $pendingReqs ?></div>
        <div class="stat-label">Pending</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="bi bi-check2-circle"></i></div>
      <div>
        <div class="stat-value"><?= $approvedReqs ?></div>
        <div class="stat-label">Approved</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon green"><i class="bi bi-patch-check-fill"></i></div>
      <div>
        <div class="stat-value"><?= $completedReqs ?></div>
        <div class="stat-label">Completed</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon red"><i class="bi bi-folder2-open"></i></div>
      <div>
        <div class="stat-value"><?= $totalFiles ?></div>
        <div class="stat-label">Files</div>
      </div>
    </div>
  </div>
</div>

<!-- Recent requests + Activity -->
<div class="row g-3">
  <!-- Recent Requests table -->
  <div class="col-lg-8">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Recent Requests</span>
        <a href="<?= APP_URL ?>/admin/requests.php" class="btn-ezs btn-ezs-outline" style="padding:.35rem .85rem;font-size:.8rem">
          View All
        </a>
      </div>
      <div class="table-responsive">
        <table class="ezs-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Client</th>
              <th>Service</th>
              <th>Priority</th>
              <th>Status</th>
              <th>Date</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php if ($recentRequests): foreach ($recentRequests as $r): ?>
            <tr>
              <td class="text-muted small"><?= $r['id'] ?></td>
              <td>
                <div class="fw-semibold small"><?= sanitize($r['client_name']) ?></div>
                <div class="x-small text-muted"><?= sanitize($r['company'] ?? '') ?></div>
              </td>
              <td class="small"><?= ucwords(str_replace('_',' ', $r['service_type'] ?? 'other')) ?></td>
              <td>
                <span class="status-badge priority-<?= $r['priority'] ?>">
                  <?= ucfirst($r['priority']) ?>
                </span>
              </td>
              <td>
                <span class="status-badge status-<?= $r['status'] ?>">
                  <?= ucwords(str_replace('_',' ',$r['status'])) ?>
                </span>
              </td>
              <td class="small text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
              <td>
                <a href="<?= APP_URL ?>/admin/request_detail.php?id=<?= $r['id'] ?>"
                   class="btn-ezs btn-ezs-outline" style="padding:.25rem .6rem;font-size:.75rem">
                  Review
                </a>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="7" class="text-center text-muted py-4">No requests yet</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Activity feed -->
  <div class="col-lg-4">
    <div class="ezs-card mb-3">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Status Overview</span>
      </div>
      <?php
      $statusLabels = [
          'pending'     => ['Pending',     'gold',  'hourglass-split'],
          'under_review'=> ['Under Review','blue',  'eye'],
          'approved'    => ['Approved',    'green', 'check-circle'],
          'rejected'    => ['Rejected',    'red',   'x-circle'],
          'completed'   => ['Completed',   'navy',  'patch-check'],
      ];
      $distMap = [];
      foreach ($statusDist as $d) $distMap[$d['status']] = $d['n'];
      foreach ($statusLabels as $key => [$label, $color, $icon]): ?>
      <div class="d-flex align-items-center gap-3 mb-2">
        <div class="stat-icon <?= $color ?>" style="width:32px;height:32px;border-radius:6px;font-size:.85rem">
          <i class="bi bi-<?= $icon ?>"></i>
        </div>
        <div class="flex-grow-1">
          <div class="d-flex justify-content-between">
            <span class="small"><?= $label ?></span>
            <span class="small fw-bold"><?= $distMap[$key] ?? 0 ?></span>
          </div>
          <div class="progress mt-1" style="height:4px">
            <div class="progress-bar" style="width:<?= $totalRequests ? round(($distMap[$key] ?? 0) / $totalRequests * 100) : 0 ?>%;background:var(--ezs-<?= $color === 'navy' ? 'navy' : $color ?>)"></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Recent Activity</span>
      </div>
      <?php if ($recentActivity): foreach ($recentActivity as $log): ?>
      <div class="d-flex gap-2 mb-2 pb-2 border-bottom">
        <i class="bi bi-activity text-muted mt-1" style="font-size:.85rem;flex-shrink:0"></i>
        <div>
          <div class="small"><?= sanitize($log['name'] ?? 'System') ?>
            <span class="text-muted">— <?= sanitize($log['action']) ?></span>
          </div>
          <div class="x-small text-muted"><?= date('M j, g:i A', strtotime($log['created_at'])) ?></div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p class="text-muted small text-center py-2">No recent activity</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>