<?php
// client/my_requests.php — EZS Bookkeeping Services

require_once __DIR__ . '/../includes/auth.php';
requireClient();
$user = currentUser();

$pageTitle  = 'My Requests';
$activePage = 'requests';
$cid = (int)($user['client_id'] ?? 0);

$statusFilter = trim($_GET['status'] ?? '');
$search       = trim($_GET['q'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 10;
$offset       = ($page - 1) * $perPage;

$where  = 'WHERE sr.client_id = ?';
$types  = 'i';
$params = [$cid];

if ($statusFilter) {
    $where  .= ' AND sr.status = ?';
    $types  .= 's';
    $params[] = $statusFilter;
}
if ($search) {
    $where  .= ' AND sr.title LIKE ?';
    $types  .= 's';
    $params[] = "%$search%";
}

$total    = db_query("SELECT COUNT(*) AS n FROM service_requests sr $where", $types, $params, true)['n'] ?? 0;
$requests = db_query(
    "SELECT sr.*, s.system_key as service_type, (SELECT COUNT(*) FROM files f WHERE f.request_id=sr.id) AS file_count
     FROM service_requests sr LEFT JOIN services s ON sr.service_id = s.id $where ORDER BY sr.created_at DESC LIMIT $perPage OFFSET $offset",
    $types, $params
);
$pages = ceil($total / $perPage);

// Flash for just-submitted
$flash = $_GET['submitted'] ?? '';

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-list-check me-2"></i>My Requests</h1>
    <p class="page-sub"><?= $total ?> total request<?= $total !== 1 ? 's' : '' ?></p>
  </div>
  <a href="<?= APP_URL ?>/client/submit_request.php" class="btn-ezs btn-ezs-primary">
    <i class="bi bi-plus-lg"></i> New Request
  </a>
</div>

<?php if ($flash): ?>
<div class="ezs-alert ezs-alert-success" data-autodismiss>
  <i class="bi bi-check-circle"></i>
  Request submitted successfully! Our team will review it shortly.
</div>
<?php endif; ?>

<!-- Filters -->
<form method="GET" class="row g-2 mb-3">
  <div class="col-sm-5">
    <input type="text" name="q" class="ezs-input" placeholder="Search requests…"
           value="<?= sanitize($search) ?>">
  </div>
  <div class="col-sm-3">
    <select name="status" class="ezs-input">
      <option value="">All Statuses</option>
      <?php foreach (['pending','under_review','approved','rejected','completed'] as $s): ?>
      <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>>
        <?= ucwords(str_replace('_',' ',$s)) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn-ezs btn-ezs-primary"><i class="bi bi-search"></i></button>
    <a href="my_requests.php" class="btn-ezs btn-ezs-outline ms-1">Reset</a>
  </div>
</form>

<?php if ($requests): foreach ($requests as $r): ?>
<div class="ezs-card mb-2" style="padding:1rem 1.25rem">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
      <div class="fw-semibold"><?= sanitize($r['title']) ?></div>
      <div class="small text-muted mt-1">
        <span class="me-3"><i class="bi bi-wrench me-1"></i><?= ucwords(str_replace('_',' ',$r['service_type'] ?? 'other')) ?></span>
        <span class="me-3"><i class="bi bi-calendar3 me-1"></i><?= date('M j, Y', strtotime($r['created_at'])) ?></span>
        <?php if ($r['due_date']): ?>
        <span class="me-3"><i class="bi bi-clock me-1"></i>Due <?= date('M j, Y', strtotime($r['due_date'])) ?></span>
        <?php endif; ?>
        <span><i class="bi bi-file-earmark me-1"></i><?= $r['file_count'] ?> file<?= $r['file_count']!=1?'s':'' ?></span>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="status-badge priority-<?= $r['priority'] ?>"><?= ucfirst($r['priority']) ?></span>
      <span class="status-badge status-<?= $r['status'] ?>">
        <?= ucwords(str_replace('_',' ',$r['status'])) ?>
      </span>
      <a href="<?= APP_URL ?>/client/request_view.php?id=<?= $r['id'] ?>"
         class="btn-ezs btn-ezs-outline" style="padding:.25rem .7rem;font-size:.78rem">
        View <i class="bi bi-chevron-right"></i>
      </a>
    </div>
  </div>
  <?php if ($r['admin_notes'] && in_array($r['status'], ['rejected','approved','completed'])): ?>
  <div class="mt-2 p-2 rounded small"
       style="background:<?= $r['status']==='rejected' ? 'var(--ezs-red-soft)' : 'var(--ezs-green-soft)' ?>">
    <i class="bi bi-chat-left-text me-1"></i>
    <strong>Admin:</strong> <?= sanitize($r['admin_notes']) ?>
  </div>
  <?php endif; ?>
</div>
<?php endforeach; else: ?>
<div class="ezs-card text-center py-5">
  <i class="bi bi-inbox text-muted" style="font-size:2.5rem"></i>
  <p class="mt-2 text-muted">No requests found.
    <a href="submit_request.php" class="fw-semibold">Submit your first request →</a>
  </p>
</div>
<?php endif; ?>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div class="d-flex justify-content-center mt-3 gap-1">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
  <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>"
     class="btn-ezs <?= $i === $page ? 'btn-ezs-primary' : 'btn-ezs-outline' ?>"
     style="padding:.35rem .75rem;font-size:.8rem"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>