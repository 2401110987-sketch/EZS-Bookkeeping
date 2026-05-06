<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle  = 'Reports';
$activePage = 'reports';

$user = currentUser();
$uid  = (int)($user['id'] ?? 0);

$reportType = $_GET['type']      ?? 'summary';
$dateFrom   = $_GET['date_from'] ?? date('Y-m-01');
$dateTo     = $_GET['date_to']   ?? date('Y-m-d');
$msg = ''; $msgType = '';

// ── Save a generated report record ───────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $rType  = $_POST['report_type'] ?? 'summary';
    $rTitle = sanitize(trim($_POST['report_title'] ?? ''));
    // Parameters removed

    if (!$rTitle) {
        $rTitle = ucwords(str_replace('_', ' ', $rType)) . ' Report — ' . date('M j, Y');
    }

    db_execute(
        "INSERT INTO reports (generated_by, title, report_type) VALUES (?,?,?)",
        'iss', [$uid, $rTitle, $rType]
    );

    auditLog($uid, 'report_generated', 'reports', null);
    $msg = "Report \"$rTitle\" saved to history.";
    $msgType = 'success';
}

// ── Delete saved report ───────────────────────────────────────
if (isset($_GET['delete_report']) && is_numeric($_GET['delete_report'])) {
    db_execute("DELETE FROM reports WHERE id=? AND generated_by=?", 'ii',
        [(int)$_GET['delete_report'], $uid]);
    header('Location: reports.php?type=' . $reportType);
    exit;
}

// ── FIX #5: CSV Export ───────────────────────────────────────
if (isset($_GET['export_csv']) && verifyCsrf($_GET['csrf'] ?? '')) {
    $expType = $_GET['type'] ?? 'summary';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ezs_report_' . $expType . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');

    if ($expType === 'clients') {
        $rows = db_query(
            "SELECT u.name, u.email, c.company, c.tin_number, c.phone, c.status, c.created_at,
                    COUNT(sr.id) AS total_requests,
                    SUM(CASE WHEN sr.status='completed' THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN sr.status='pending'   THEN 1 ELSE 0 END) AS pending
             FROM clients c JOIN users u ON u.id=c.user_id
             LEFT JOIN service_requests sr ON sr.client_id=c.id
             GROUP BY c.id ORDER BY u.name"
        );
        fputcsv($out, ['Name','Email','Company','TIN','Phone','Status','Since','Requests','Completed','Pending']);
        foreach (($rows ?: []) as $r) {
            fputcsv($out, [$r['name'],$r['email'],$r['company'],$r['tin_number'],$r['phone'],$r['status'],date('Y-m-d',strtotime($r['created_at'])),$r['total_requests'],$r['completed'],$r['pending']]);
        }
    } elseif ($expType === 'requests') {
        $rows = db_query(
            "SELECT sr.id, sr.title, u.name AS client, c.company, s.system_key AS service,
                    sr.priority, sr.status, sr.due_date, sr.created_at
             FROM service_requests sr
             JOIN clients c ON c.id=sr.client_id JOIN users u ON u.id=c.user_id
             LEFT JOIN services s ON s.id=sr.service_id
             WHERE DATE(sr.created_at) BETWEEN ? AND ?
             ORDER BY sr.created_at DESC",
            'ss', [$dateFrom, $dateTo]
        );
        fputcsv($out, ['ID','Title','Client','Company','Service','Priority','Status','Due Date','Submitted']);
        foreach (($rows ?: []) as $r) {
            fputcsv($out, [$r['id'],$r['title'],$r['client'],$r['company'],str_replace('_',' ',$r['service']),ucfirst($r['priority']),ucfirst($r['status']),' '.$r['due_date'],' '.$r['created_at']]);
        }
    } else {
        // Summary
        fputcsv($out, ['Metric', 'Value']);
        $sd = [
            'Total Clients' => db_query("SELECT COUNT(*) AS n FROM clients", '', [], true)['n'] ?? 0,
            'Active Clients' => db_query("SELECT COUNT(*) AS n FROM clients WHERE status='active'", '', [], true)['n'] ?? 0,
            'Total Requests' => db_query("SELECT COUNT(*) AS n FROM service_requests", '', [], true)['n'] ?? 0,
            'Pending' => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='pending'", '', [], true)['n'] ?? 0,
            'Completed' => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='completed'", '', [], true)['n'] ?? 0,
            'Rejected' => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='rejected'", '', [], true)['n'] ?? 0,
            'Total Files' => db_query("SELECT COUNT(*) AS n FROM files", '', [], true)['n'] ?? 0,
        ];
        foreach ($sd as $k => $v) fputcsv($out, [$k, $v]);
    }
    fclose($out);
    exit;
}

// ── Live report data ──────────────────────────────────────────
$summaryData = [
    'total_clients'   => db_query("SELECT COUNT(*) AS n FROM clients", '', [], true)['n'] ?? 0,
    'active_clients'  => db_query("SELECT COUNT(*) AS n FROM clients WHERE status='active'", '', [], true)['n'] ?? 0,
    'inactive_clients'=> db_query("SELECT COUNT(*) AS n FROM clients WHERE status='inactive'", '', [], true)['n'] ?? 0,
    'total_requests'  => db_query("SELECT COUNT(*) AS n FROM service_requests", '', [], true)['n'] ?? 0,
    'pending'         => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='pending'", '', [], true)['n'] ?? 0,
    'under_review'    => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='under_review'", '', [], true)['n'] ?? 0,
    'approved'        => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='approved'", '', [], true)['n'] ?? 0,
    'completed'       => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='completed'", '', [], true)['n'] ?? 0,
    'rejected'        => db_query("SELECT COUNT(*) AS n FROM service_requests WHERE status='rejected'", '', [], true)['n'] ?? 0,
    'total_files'     => db_query("SELECT COUNT(*) AS n FROM files", '', [], true)['n'] ?? 0,
    'total_messages'  => db_query("SELECT COUNT(*) AS n FROM messages", '', [], true)['n'] ?? 0,
    'total_deadlines' => db_query("SELECT COUNT(*) AS n FROM deadlines", '', [], true)['n'] ?? 0,
];

$clientReport = db_query(
    "SELECT u.name, u.email, c.company, c.status, c.tin_number, c.phone, c.created_at,
            COUNT(sr.id) AS req_count,
            SUM(CASE WHEN sr.status='completed'    THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN sr.status='pending'      THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN sr.status='rejected'     THEN 1 ELSE 0 END) AS rejected,
            (SELECT COUNT(*) FROM files f WHERE f.uploaded_by=u.id) AS file_count
     FROM clients c
     JOIN users u ON u.id=c.user_id
     LEFT JOIN service_requests sr ON sr.client_id=c.id
     GROUP BY c.id ORDER BY req_count DESC"
);

$requestReport = db_query(
    "SELECT sr.*, u.name AS client_name, c.company, s.system_key as service_type,
            rev.name AS reviewer_name,
            (SELECT COUNT(*) FROM files f WHERE f.request_id=sr.id) AS file_count
     FROM service_requests sr
     JOIN clients c   ON c.id=sr.client_id
     JOIN users u     ON u.id=c.user_id
     LEFT JOIN users rev ON rev.id=sr.reviewer_id
     LEFT JOIN services s ON s.id=sr.service_id
     WHERE DATE(sr.created_at) BETWEEN ? AND ?
     ORDER BY sr.created_at DESC",
    'ss', [$dateFrom, $dateTo]
);

// Service type breakdown
$serviceBreakdown = db_query(
    "SELECT s.system_key as service_type,
            COUNT(sr.id) AS total,
            SUM(CASE WHEN sr.status='completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN sr.status='pending'   THEN 1 ELSE 0 END) AS pending
     FROM service_requests sr
     LEFT JOIN services s ON s.id=sr.service_id
     GROUP BY s.id ORDER BY total DESC"
);

// Monthly request trend (last 6 months)
$monthlyTrend = db_query(
    "SELECT DATE_FORMAT(created_at,'%b %Y') AS month_label,
            DATE_FORMAT(created_at,'%Y-%m') AS month_key,
            COUNT(*) AS total,
            SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS completed
     FROM service_requests
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY month_key ORDER BY month_key ASC"
);

// Saved report history
$reportHistory = db_query(
    "SELECT r.*, u.name AS generated_by_name
     FROM reports r JOIN users u ON u.id=r.generated_by
     ORDER BY r.created_at DESC LIMIT 20"
);

include __DIR__ . '/../includes/header.php';
?>

<style>
@media print {
  .ezs-sidebar, .ezs-navbar, .no-print, form, .btn-ezs { display: none !important; }
  .ezs-main { padding: 0 !important; margin: 0 !important; }
  .ezs-card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
  body { background: #fff !important; }
  .print-header { display: block !important; }
}
.print-header { display: none; margin-bottom: 1.5rem; }

/* Service type bar chart */
.bar-row { display: flex; align-items: center; gap: .75rem; margin-bottom: .65rem; }
.bar-label { font-size: .8rem; color: #334155; font-weight: 500; width: 140px; flex-shrink: 0; text-transform: capitalize; }
.bar-track { flex: 1; height: 10px; background: #f1f5f9; border-radius: 999px; overflow: hidden; }
.bar-fill  { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--ezs-blue), var(--ezs-cyan));
             transition: width .6s ease; }
.bar-count { font-size: .78rem; font-weight: 700; color: var(--ezs-navy); width: 28px; text-align: right; flex-shrink: 0; }

/* Trend sparkline */
.trend-bars { display: flex; align-items: flex-end; gap: .3rem; height: 60px; }
.trend-bar  { flex: 1; border-radius: 4px 4px 0 0; min-height: 4px;
              background: linear-gradient(180deg, var(--ezs-blue), var(--ezs-navy-light));
              transition: opacity .2s; cursor: default; }
.trend-bar:hover { opacity: .75; }
.trend-labels { display: flex; gap: .3rem; }
.trend-lbl { flex: 1; font-size: .62rem; color: #94a3b8; text-align: center; }

/* History table */
.history-badge { display: inline-flex; align-items: center; gap: .3rem; padding: .22rem .6rem;
                 border-radius: 999px; font-size: .72rem; font-weight: 600; }
</style>

<!-- Print header (only shows on print) -->
<div class="print-header">
  <h2 style="color:#0d1b2e;margin:0">EZS Bookkeeping Services</h2>
  <p style="color:#64748b;margin:.25rem 0">Report generated: <?= date('F j, Y g:i A') ?> by <?= sanitize($user['name']) ?></p>
  <hr>
</div>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-bar-chart-line me-2"></i>Reports</h1>
    <p class="page-sub">Live data reports — filter, view, save, and print</p>
  </div>
  <div class="d-flex gap-2 no-print flex-wrap">
    <button onclick="window.print()" class="btn-ezs btn-ezs-outline">
      <i class="bi bi-printer"></i> Print
    </button>
    <a href="?type=<?= $reportType ?>&date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&export_csv=1&csrf=<?= csrfToken() ?>"
       class="btn-ezs btn-ezs-outline" style="color:var(--ezs-green)">
      <i class="bi bi-filetype-csv"></i> Export CSV
    </a>
    <button class="btn-ezs btn-ezs-gold" data-bs-toggle="modal" data-bs-target="#saveModal">
      <i class="bi bi-save"></i> Save Report
    </button>
  </div>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <i class="bi bi-check-circle-fill"></i> <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<!-- Tab nav -->
<div class="d-flex gap-1 flex-wrap mb-4 no-print">
  <?php
  $tabs = ['summary'=>'Summary','clients'=>'Clients','requests'=>'Requests','breakdown'=>'By Service','history'=>'Saved Reports'];
  foreach ($tabs as $k => $label):
  ?>
  <a href="?type=<?= $k ?>&date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>"
     class="btn-ezs <?= $reportType===$k ? 'btn-ezs-primary' : 'btn-ezs-outline' ?>"
     style="font-size:.82rem;padding:.42rem 1rem">
    <?= $label ?>
  </a>
  <?php endforeach; ?>
</div>

<!-- ═══════════════════════════════════════════════ -->
<!-- SUMMARY TAB                                    -->
<!-- ═══════════════════════════════════════════════ -->
<?php if ($reportType === 'summary'): ?>

<div class="row g-3 mb-4">
  <?php $cards = [
    ['Total Clients',    'total_clients',   'blue',  'people-fill'],
    ['Active Clients',   'active_clients',  'green', 'person-check-fill'],
    ['Inactive Clients', 'inactive_clients','red',   'person-x-fill'],
    ['Total Requests',   'total_requests',  'navy',  'inbox-fill'],
    ['Pending',          'pending',         'gold',  'hourglass-split'],
    ['Under Review',     'under_review',    'blue',  'eye-fill'],
    ['Approved',         'approved',        'blue',  'check2-circle'],
    ['Completed',        'completed',       'green', 'patch-check-fill'],
    ['Rejected',         'rejected',        'red',   'x-circle-fill'],
    ['Total Files',      'total_files',     'navy',  'folder2-open'],
    ['Messages',         'total_messages',  'blue',  'chat-dots-fill'],
    ['Deadlines Set',    'total_deadlines', 'gold',  'calendar3'],
  ];
  foreach ($cards as [$label, $key, $color, $icon]): ?>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon <?= $color ?>"><i class="bi bi-<?= $icon ?>"></i></div>
      <div>
        <div class="stat-value"><?= $summaryData[$key] ?></div>
        <div class="stat-label"><?= $label ?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Monthly Trend -->
<div class="row g-3">
  <div class="col-lg-6">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title"><i class="bi bi-graph-up me-2"></i>Monthly Requests (Last 6 Months)</span>
      </div>
      <?php if ($monthlyTrend):
        $maxVal = max(array_column($monthlyTrend ?: [['total'=>1]], 'total'));
        $maxVal = max($maxVal, 1);
      ?>
      <div class="trend-bars mt-2">
        <?php foreach (($monthlyTrend ?: []) as $t):
          $h = round(($t['total'] / $maxVal) * 56);
        ?>
        <div class="trend-bar" style="height:<?= max($h,4) ?>px"
             title="<?= $t['month_label'] ?>: <?= $t['total'] ?> requests (<?= $t['completed'] ?> completed)">
        </div>
        <?php endforeach; ?>
      </div>
      <div class="trend-labels mt-1">
        <?php foreach (($monthlyTrend ?: []) as $t): ?>
        <span class="trend-lbl"><?= $t['month_label'] ?></span>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <p class="text-muted small text-center py-3 mb-0">No data yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Status donut -->
  <div class="col-lg-6">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title"><i class="bi bi-pie-chart me-2"></i>Request Status Breakdown</span>
      </div>
      <?php
      $statuses = [
        ['Pending',      $summaryData['pending'],      '#c9952a','#fdf3e0'],
        ['Under Review', $summaryData['under_review'], '#2e86de','#e8f4fd'],
        ['Approved',     $summaryData['approved'],     '#2e86de','#e8f4fd'],
        ['Completed',    $summaryData['completed'],    '#1a7a4a','#e6f4ed'],
        ['Rejected',     $summaryData['rejected'],     '#b52b2b','#fdeaea'],
      ];
      $total = max($summaryData['total_requests'], 1);
      foreach ($statuses as [$label, $val, $fg, $bg]):
        if (!$val) continue;
        $pct = round($val / $total * 100);
      ?>
      <div class="bar-row">
        <div class="bar-label">
          <span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:<?= $fg ?>;margin-right:5px"></span>
          <?= $label ?>
        </div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= $pct ?>%;background:<?= $fg ?>"></div>
        </div>
        <div class="bar-count"><?= $val ?></div>
        <div style="font-size:.72rem;color:#94a3b8;width:32px;text-align:right"><?= $pct ?>%</div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════ -->
<!-- CLIENTS TAB                                    -->
<!-- ═══════════════════════════════════════════════ -->
<?php elseif ($reportType === 'clients'): ?>

<div class="ezs-card p-0">
  <div class="ezs-card-header" style="padding:1rem 1.5rem">
    <span class="ezs-card-title">All Clients (<?= is_array($clientReport) ? count($clientReport ?: []) : 0 ?>)</span>
    <span class="text-muted small">As of <?= date('F j, Y') ?></span>
  </div>
  <div class="table-responsive">
    <table class="ezs-table">
      <thead>
        <tr>
          <th>Client</th>
          <th>Company / TIN</th>
          <th>Contact</th>
          <th>Status</th>
          <th class="text-center">Requests</th>
          <th class="text-center">Completed</th>
          <th class="text-center">Pending</th>
          <th class="text-center">Rejected</th>
          <th class="text-center">Files</th>
          <th>Since</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($clientReport): foreach (($clientReport ?: []) as $r): ?>
      <tr>
        <td>
          <div class="small fw-semibold"><?= sanitize($r['name']) ?></div>
          <div class="x-small text-muted"><?= sanitize($r['email']) ?></div>
        </td>
        <td>
          <div class="small"><?= sanitize($r['company'] ?: '—') ?></div>
          <?php if ($r['tin_number']): ?>
          <div class="x-small text-muted">TIN: <?= sanitize($r['tin_number']) ?></div>
          <?php endif; ?>
        </td>
        <td class="small text-muted"><?= sanitize($r['phone'] ?: '—') ?></td>
        <td>
          <span class="status-badge status-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span>
        </td>
        <td class="text-center fw-semibold"><?= $r['req_count'] ?></td>
        <td class="text-center"><span style="color:var(--ezs-green);font-weight:600"><?= $r['completed'] ?></span></td>
        <td class="text-center"><span style="color:var(--ezs-gold);font-weight:600"><?= $r['pending'] ?></span></td>
        <td class="text-center"><span style="color:var(--ezs-red);font-weight:600"><?= $r['rejected'] ?></span></td>
        <td class="text-center"><?= $r['file_count'] ?></td>
        <td class="small text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
      </tr>
      <?php endforeach; else: ?>
      <tr><td colspan="10" class="text-center text-muted py-4">No clients yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ═══════════════════════════════════════════════ -->
<!-- REQUESTS TAB                                   -->
<!-- ═══════════════════════════════════════════════ -->
<?php elseif ($reportType === 'requests'): ?>

<form method="GET" class="row g-2 mb-3 no-print">
  <input type="hidden" name="type" value="requests">
  <div class="col-auto">
    <label class="ezs-label">From</label>
    <input type="date" name="date_from" class="ezs-input" value="<?= $dateFrom ?>">
  </div>
  <div class="col-auto">
    <label class="ezs-label">To</label>
    <input type="date" name="date_to" class="ezs-input" value="<?= $dateTo ?>">
  </div>
  <div class="col-auto d-flex align-items-end">
    <button class="btn-ezs btn-ezs-primary"><i class="bi bi-funnel"></i> Filter</button>
  </div>
</form>

<div class="ezs-alert ezs-alert-info no-print mb-3">
  <i class="bi bi-info-circle"></i>
  Showing <strong><?= count($requestReport ?: []) ?></strong> request<?= count($requestReport ?: [])!=1?'s':'' ?>
  from <strong><?= date('M j, Y', strtotime($dateFrom)) ?></strong>
  to <strong><?= date('M j, Y', strtotime($dateTo)) ?></strong>
</div>

<div class="ezs-card p-0">
  <div class="table-responsive">
    <table class="ezs-table">
      <thead>
        <tr>
          <th>#</th><th>Title</th><th>Client</th><th>Service</th>
          <th>Priority</th><th>Status</th><th>Files</th><th>Reviewed By</th><th>Date</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($requestReport): foreach (($requestReport ?: []) as $r): ?>
      <tr>
        <td class="text-muted small"><?= $r['id'] ?></td>
        <td>
          <div class="small fw-semibold"><?= sanitize($r['title']) ?></div>
          <?php if ($r['due_date']): ?>
          <div class="x-small text-muted">Due: <?= date('M j, Y', strtotime($r['due_date'])) ?></div>
          <?php endif; ?>
        </td>
        <td>
          <div class="small"><?= sanitize($r['client_name']) ?></div>
          <div class="x-small text-muted"><?= sanitize($r['company'] ?? '') ?></div>
        </td>
        <td class="small"><?= ucwords(str_replace('_', ' ', ($r['service_type'] ?? 'other'))) ?></td>
        <td><span class="status-badge priority-<?= $r['priority'] ?>"><?= ucfirst($r['priority']) ?></span></td>
        <td><span class="status-badge status-<?= $r['status'] ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
        <td class="text-center small"><?= $r['file_count'] ?></td>
        <td class="small text-muted"><?= sanitize($r['reviewer_name'] ?? '—') ?></td>
        <td class="small text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
      </tr>
      <?php endforeach; else: ?>
      <tr><td colspan="9" class="text-center text-muted py-4">No requests in this date range.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ═══════════════════════════════════════════════ -->
<!-- SERVICE BREAKDOWN TAB                          -->
<!-- ═══════════════════════════════════════════════ -->
<?php elseif ($reportType === 'breakdown'): ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Requests by Service Type</span>
      </div>
      <?php
      $maxTotal = max(array_column($serviceBreakdown ?: [['total'=>1]], 'total'));
      $maxTotal = max($maxTotal, 1);
      foreach (($serviceBreakdown ?: []) as $s):
        $pct = round($s['total'] / $maxTotal * 100);
      ?>
      <div class="bar-row">
        <div class="bar-label"><?= ucwords(str_replace('_',' ',($s['service_type'] ?? 'other'))) ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= $pct ?>%"></div>
        </div>
        <div class="bar-count"><?= $s['total'] ?></div>
      </div>
      <?php endforeach; ?>
      <?php if (!$serviceBreakdown): ?>
      <p class="text-muted small text-center py-3 mb-0">No requests yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Service Details</span>
      </div>
      <div class="table-responsive">
        <table class="ezs-table">
          <thead>
            <tr><th>Service</th><th class="text-center">Total</th><th class="text-center">Done</th><th class="text-center">Pending</th></tr>
          </thead>
          <tbody>
          <?php foreach (($serviceBreakdown ?: []) as $s): ?>
          <tr>
            <td class="small"><?= ucwords(str_replace('_',' ',($s['service_type'] ?? 'other'))) ?></td>
            <td class="text-center fw-semibold"><?= $s['total'] ?></td>
            <td class="text-center" style="color:var(--ezs-green)"><?= $s['completed'] ?></td>
            <td class="text-center" style="color:var(--ezs-gold)"><?= $s['pending'] ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$serviceBreakdown): ?>
          <tr><td colspan="4" class="text-center text-muted py-3">No data yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════ -->
<!-- SAVED REPORTS HISTORY TAB                      -->
<!-- ═══════════════════════════════════════════════ -->
<?php elseif ($reportType === 'history'): ?>

<div class="ezs-card p-0">
  <div class="ezs-card-header" style="padding:1rem 1.5rem">
    <span class="ezs-card-title"><i class="bi bi-clock-history me-2"></i>Saved Report History</span>
    <span class="text-muted small"><?= count($reportHistory ?: []) ?> saved</span>
  </div>

  <?php if ($reportHistory): ?>
  <div class="table-responsive">
    <table class="ezs-table">
      <thead>
        <tr><th>Report Title</th><th>Type</th><th>Generated By</th><th>Parameters</th><th>Date</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach (($reportHistory ?: []) as $r):
        $typeColors = [
          'summary'        => ['#e8f4fd','#2e86de'],
          'client_list'    => ['#e6f4ed','#1a7a4a'],
          'request_status' => ['#fdf3e0','#c9952a'],
          'financial'      => ['#f0ebff','#6c3fc5'],
          'custom'         => ['#f1f5f9','#64748b'],
        ];
        [$tbg, $tfg] = $typeColors[$r['report_type']] ?? ['#f1f5f9','#64748b'];
      ?>
      <tr>
        <td class="fw-semibold small"><?= sanitize($r['title']) ?></td>
        <td>
          <span class="history-badge" style="background:<?= $tbg ?>;color:<?= $tfg ?>">
            <?= ucwords(str_replace('_',' ',$r['report_type'])) ?>
          </span>
        </td>
        <td class="small"><?= sanitize($r['generated_by_name']) ?></td>
        <td class="x-small text-muted">—</td>
        <td class="small text-muted"><?= date('M j, Y g:i A', strtotime($r['created_at'])) ?></td>
        <td>
          <a href="?type=history&delete_report=<?= $r['id'] ?>"
             class="btn-ezs btn-ezs-danger" style="padding:.25rem .6rem;font-size:.75rem"
             onclick="return confirm('Delete this saved report?')">
            <i class="bi bi-trash"></i>
          </a>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php else: ?>
  <div class="text-center py-5">
    <i class="bi bi-clock-history text-muted" style="font-size:2.5rem"></i>
    <p class="mt-2 text-muted mb-1">No saved reports yet.</p>
    <p class="small text-muted">Click <strong>Save Report</strong> on any tab to save it here.</p>
  </div>
  <?php endif; ?>
</div>

<?php endif; ?>

<!-- Save Report Modal -->
<div class="modal fade no-print" id="saveModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" style="color:var(--ezs-navy)">
          <i class="bi bi-save me-2"></i>Save Report to History
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="ezs-label">Report Title</label>
          <input type="text" name="report_title" class="ezs-input"
                 placeholder="e.g. Q1 2026 Summary Report"
                 value="<?= ucwords(str_replace('_',' ',$reportType)) ?> Report — <?= date('M j, Y') ?>">
        </div>
        <div class="mb-3">
          <label class="ezs-label">Report Type</label>
          <select name="report_type" class="ezs-input">
            <option value="summary"        <?= $reportType==='summary'  ?'selected':'' ?>>Summary</option>
            <option value="client_list"    <?= $reportType==='clients'  ?'selected':'' ?>>Client List</option>
            <option value="request_status" <?= $reportType==='requests' ?'selected':'' ?>>Request Status</option>
            <option value="financial"      <?= $reportType==='breakdown'?'selected':'' ?>>Service Breakdown</option>
            <option value="custom">Custom</option>
          </select>
        </div>
        <div class="ezs-alert ezs-alert-info mb-0">
          <i class="bi bi-info-circle"></i>
          <small>This saves a record of the report with the current date range and filters. You can view the history in the <strong>Saved Reports</strong> tab.</small>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn-ezs btn-ezs-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-ezs btn-ezs-primary"><i class="bi bi-save"></i> Save</button>
      </div>
    </form>
  </div></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>