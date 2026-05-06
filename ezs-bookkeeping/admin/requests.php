<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle  = 'Manage Requests';
$activePage = 'requests';

$statusFilter = trim($_GET['status'] ?? '');
$search       = trim($_GET['q'] ?? '');
$clientId     = (int)($_GET['client_id'] ?? 0);
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 12;
$offset       = ($page - 1) * $perPage;

$where  = 'WHERE 1=1';
$types  = '';
$params = [];

if ($statusFilter) { $where .= ' AND sr.status=?'; $types .= 's'; $params[] = $statusFilter; }
if ($clientId)     { $where .= ' AND sr.client_id=?'; $types .= 'i'; $params[] = $clientId; }
if ($search)       { $where .= ' AND (sr.title LIKE ? OR u.name LIKE ?)'; $types .= 'ss'; $like="%$search%"; $params=array_merge($params,[$like,$like]); }

$total = db_query("SELECT COUNT(*) AS n FROM service_requests sr JOIN clients c ON c.id=sr.client_id JOIN users u ON u.id=c.user_id $where", $types, $params, true)['n'] ?? 0;
$requests = db_query(
    "SELECT sr.*, u.name AS client_name, c.company, s.system_key as service_type,
            (SELECT COUNT(*) FROM files f WHERE f.request_id=sr.id) AS file_count
     FROM service_requests sr
     JOIN clients c ON c.id=sr.client_id
     JOIN users u   ON u.id=c.user_id
     LEFT JOIN services s ON s.id=sr.service_id
     $where ORDER BY sr.created_at DESC LIMIT $perPage OFFSET $offset",
    $types, $params
);
$pages = ceil($total / $perPage);

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-inbox me-2"></i>Service Requests</h1>
    <p class="page-sub"><?= $total ?> request<?= $total!=1?'s':'' ?> total</p>
  </div>
</div>

<div class="d-flex gap-2 mb-4 overflow-auto pb-1">
  <a href="requests.php" class="btn-ezs <?= !$statusFilter ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">All Requests</a>
  <a href="requests.php?status=pending" class="btn-ezs <?= $statusFilter==='pending' ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">Pending</a>
  <a href="requests.php?status=under_review" class="btn-ezs <?= $statusFilter==='under_review' ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">Under Review</a>
  <a href="requests.php?status=processing" class="btn-ezs <?= $statusFilter==='processing' ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">Processing</a>
</div>

<form method="GET" class="row g-2 mb-3">
  <div class="col-sm-5">
    <input type="text" name="q" class="ezs-input" placeholder="Search title or client…" value="<?= sanitize($search) ?>">
  </div>
  <div class="col-sm-3">
    <select name="status" class="ezs-input">
      <option value="">All Statuses</option>
      <?php foreach(['pending','under_review','approved','rejected','processing','completed'] as $s): ?>
      <option value="<?=$s?>" <?=$statusFilter===$s?'selected':''?>><?=ucwords(str_replace('_',' ',$s))?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn-ezs btn-ezs-primary"><i class="bi bi-search"></i> Filter</button>
    <a href="requests.php" class="btn-ezs btn-ezs-outline ms-1">Reset</a>
  </div>
</form>

<div class="ezs-card p-0">
  <div class="table-responsive">
    <table class="ezs-table">
      <thead><tr><th>#</th><th>Title</th><th>Client</th><th>Service</th><th>Priority</th><th>Files</th><th>Status</th><th>Date</th><th></th></tr></thead>
      <tbody>
      <?php if($requests): foreach($requests as $r): ?>
      <tr>
        <td class="text-muted small"><?=$r['id']?></td>
        <td class="small fw-semibold"><?=sanitize($r['title'])?></td>
        <td><div class="small"><?=sanitize($r['client_name'])?></div><div class="x-small text-muted"><?=sanitize($r['company']??'')?></div></td>
        <td class="small"><?=ucwords(str_replace('_',' ',$r['service_type'] ?? 'other'))?></td>
        <td><span class="status-badge priority-<?=$r['priority']?>"><?=ucfirst($r['priority'])?></span></td>
        <td class="small text-center"><?=$r['file_count']?></td>
        <td>
          <?php if($r['status']==='under_review' && !empty($r['rejection_reason'])): ?>
            <span class="status-badge" style="background:#ffedd5; color:#ea580c; border:1px solid #fdba74;"><i class="bi bi-arrow-return-left me-1"></i>Resubmitted</span>
          <?php else: ?>
            <span class="status-badge status-<?=$r['status']?>"><?=ucwords(str_replace('_',' ',$r['status']))?></span>
          <?php endif; ?>
        </td>
        <td class="small text-muted"><?=date('M j, Y',strtotime($r['created_at']))?></td>
        <td><a href="request_detail.php?id=<?=$r['id']?>" class="btn-ezs btn-ezs-primary" style="padding:.25rem .7rem;font-size:.75rem">Review</a></td>
      </tr>
      <?php endforeach; else: ?>
      <tr><td colspan="9" class="text-center text-muted py-4">No requests found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if($pages>1): ?>
<div class="d-flex justify-content-center mt-3 gap-1">
  <?php for($i=1;$i<=$pages;$i++): ?>
  <a href="?page=<?=$i?>&q=<?=urlencode($search)?>&status=<?=urlencode($statusFilter)?>"
     class="btn-ezs <?=$i===$page?'btn-ezs-primary':'btn-ezs-outline'?>"
     style="padding:.35rem .75rem;font-size:.8rem"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>