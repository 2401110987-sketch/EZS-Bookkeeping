<?php
// admin/clients.php — EZS Bookkeeping Services (CRUD: Clients)

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle  = 'Manage Clients';
$activePage = 'clients';
$msg = ''; $msgType = '';

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid request.'; $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        // ADD CLIENT
        if ($action === 'add') {
            $email = trim($_POST['email'] ?? '');
            $name  = trim($_POST['name']  ?? '');
            if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $msg = 'Name and valid email are required.'; $msgType = 'danger';
            } elseif (db_query("SELECT id FROM users WHERE email=?", 's', [$email], true)) {
                $msg = 'Email already registered.'; $msgType = 'danger';
            } else {
                $pwd    = password_hash('Client@123', PASSWORD_BCRYPT, ['cost' => 12]);
                $userId = db_execute(
                    "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'client')",
                    'sss', [$name, $email, $pwd], true
                );
                db_execute(
                    "INSERT INTO clients (user_id, company, phone, address, tin_number) VALUES (?,?,?,?,?)",
                    'issss', [$userId, $_POST['company']??'', $_POST['phone']??'', $_POST['address']??'', $_POST['tin_number']??'']
                );
                createNotification($userId, 'Account Created',
                    'Your EZS Bookkeeping account has been set up by the admin. Temporary password: Client@123', 'info');
                auditLog((int)$_SESSION['user_id'], 'client_add', 'users', $userId);
                $msg = 'Client added successfully. Temporary password: Client@123'; $msgType = 'success';
            }
        }

        // UPDATE CLIENT
        elseif ($action === 'update') {
            $cid = (int)($_POST['client_id'] ?? 0);
            db_execute(
                "UPDATE clients SET company=?, phone=?, address=?, tin_number=?, status=? WHERE id=?",
                'sssssi',
                [$_POST['company']??'', $_POST['phone']??'', $_POST['address']??'',
                 $_POST['tin_number']??'', $_POST['status']??'active', $cid]
            );
            db_execute("UPDATE users SET name=? WHERE id=(SELECT user_id FROM clients WHERE id=?)",
                'si', [$_POST['name']??'', $cid]);
            auditLog((int)$_SESSION['user_id'], 'client_update', 'clients', $cid);
            $msg = 'Client updated.'; $msgType = 'success';
        }

        // DELETE CLIENT
        elseif ($action === 'delete') {
            $cid = (int)($_POST['client_id'] ?? 0);
            $c   = db_query("SELECT user_id FROM clients WHERE id=?", 'i', [$cid], true);
            if ($c) {
                db_execute("DELETE FROM users WHERE id=?", 'i', [$c['user_id']]);
                auditLog((int)$_SESSION['user_id'], 'client_delete', 'clients', $cid);
                $msg = 'Client deleted.'; $msgType = 'success';
            }
        }
    }
}

// ── Fetch + search ────────────────────────────────────────────
$search  = trim($_GET['q'] ?? '');
$status  = trim($_GET['status'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where  = 'WHERE 1=1';
$types  = '';
$params = [];
if ($search) {
    $where  .= " AND (u.name LIKE ? OR u.email LIKE ? OR c.company LIKE ?)";
    $types  .= 'sss';
    $like    = "%$search%";
    $params  = array_merge($params, [$like, $like, $like]);
}
if ($status) {
    $where  .= " AND c.status = ?";
    $types  .= 's';
    $params[] = $status;
}

$total   = db_query("SELECT COUNT(*) AS n FROM clients c JOIN users u ON u.id=c.user_id $where",
                     $types, $params, true)['n'] ?? 0;
$clients = db_query(
    "SELECT c.*, u.name, u.email, u.created_at AS reg_date,
            (SELECT COUNT(*) FROM service_requests sr WHERE sr.client_id=c.id) AS req_count
     FROM clients c JOIN users u ON u.id=c.user_id
     $where ORDER BY c.created_at DESC LIMIT $perPage OFFSET $offset",
    $types, $params
);
$pages = ceil($total / $perPage);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-people me-2"></i>Manage Clients</h1>
    <p class="page-sub"><?= $total ?> client<?= $total !== 1 ? 's' : '' ?> registered</p>
  </div>
  <button class="btn-ezs btn-ezs-primary" data-bs-toggle="modal" data-bs-target="#addModal">
    <i class="bi bi-plus-lg"></i> Add Client
  </button>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <i class="bi bi-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
  <span><?= sanitize($msg) ?></span>
</div>
<?php endif; ?>

<!-- Filter bar -->
<form method="GET" class="row g-2 mb-3">
  <div class="col-sm-5">
    <input type="text" name="q" class="ezs-input" placeholder="Search name, email, company…"
           value="<?= sanitize($search) ?>">
  </div>
  <div class="col-sm-3">
    <select name="status" class="ezs-input">
      <option value="">All Statuses</option>
      <option value="active"    <?= $status==='active'    ? 'selected' : '' ?>>Active</option>
      <option value="inactive"  <?= $status==='inactive'  ? 'selected' : '' ?>>Inactive</option>
      <option value="closed"    <?= $status==='closed'    ? 'selected' : '' ?>>Closed</option>
    </select>
  </div>
  <div class="col-sm-auto">
    <button class="btn-ezs btn-ezs-primary"><i class="bi bi-search"></i> Search</button>
    <a href="clients.php" class="btn-ezs btn-ezs-outline ms-1">Reset</a>
  </div>
</form>

<!-- Table -->
<div class="ezs-card p-0">
  <div class="table-responsive">
    <table class="ezs-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Client</th>
          <th>Company</th>
          <th>Phone</th>
          <th>Requests</th>
          <th>Status</th>
          <th>Registered</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($clients): foreach ($clients as $c): ?>
        <tr class="searchable-row">
          <td class="text-muted small"><?= $c['id'] ?></td>
          <td>
            <div class="fw-semibold"><?= sanitize($c['name']) ?></div>
            <div class="x-small text-muted"><?= sanitize($c['email']) ?></div>
          </td>
          <td class="small"><?= sanitize($c['company'] ?: '—') ?></td>
          <td class="small"><?= sanitize($c['phone'] ?: '—') ?></td>
          <td>
            <a href="<?= APP_URL ?>/admin/requests.php?client_id=<?= $c['id'] ?>"
               class="small"><?= $c['req_count'] ?> request<?= $c['req_count'] != 1 ? 's' : '' ?></a>
          </td>
          <td><span class="status-badge status-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span></td>
          <td class="small text-muted"><?= date('M j, Y', strtotime($c['reg_date'])) ?></td>
          <td>
            <button class="btn-ezs btn-ezs-outline me-1" style="padding:.25rem .6rem;font-size:.75rem"
                    onclick="openEdit(<?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)">
              <i class="bi bi-pencil"></i>
            </button>
            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this client and all their data?')">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="client_id" value="<?= $c['id'] ?>">
              <button class="btn-ezs btn-ezs-danger" style="padding:.25rem .6rem;font-size:.75rem">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No clients found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div class="d-flex justify-content-center mt-3 gap-1">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
  <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>"
     class="btn-ezs <?= $i === $page ? 'btn-ezs-primary' : 'btn-ezs-outline' ?>"
     style="padding:.35rem .75rem;font-size:.8rem">
    <?= $i ?>
  </a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<!-- ADD Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST" data-validate>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="add">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-navy">Add New Client</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-2">
        <div class="col-12">
          <label class="ezs-label">Full Name *</label>
          <input type="text" name="name" class="ezs-input" required>
        </div>
        <div class="col-12">
          <label class="ezs-label">Email *</label>
          <input type="email" name="email" class="ezs-input" required>
        </div>
        <div class="col-6">
          <label class="ezs-label">Company</label>
          <input type="text" name="company" class="ezs-input">
        </div>
        <div class="col-6">
          <label class="ezs-label">Phone</label>
          <input type="tel" name="phone" class="ezs-input">
        </div>
        <div class="col-12">
          <label class="ezs-label">TIN Number</label>
          <input type="text" name="tin_number" class="ezs-input" placeholder="XXX-XXX-XXX-XXX">
        </div>
        <div class="col-12">
          <label class="ezs-label">Address</label>
          <textarea name="address" class="ezs-input" rows="2"></textarea>
        </div>
        <div class="col-12">
          <div class="ezs-alert ezs-alert-info" style="margin-bottom:0">
            <i class="bi bi-info-circle"></i>
            <small>Default password will be <strong>Client@123</strong>. Client should change it after first login.</small>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn-ezs btn-ezs-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-ezs btn-ezs-primary">Add Client</button>
      </div>
    </form>
  </div></div>
</div>

<!-- EDIT Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST" data-validate>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="client_id" id="editClientId">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold">Edit Client</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-2">
        <div class="col-12">
          <label class="ezs-label">Full Name *</label>
          <input type="text" name="name" id="editName" class="ezs-input" required>
        </div>
        <div class="col-6">
          <label class="ezs-label">Company</label>
          <input type="text" name="company" id="editCompany" class="ezs-input">
        </div>
        <div class="col-6">
          <label class="ezs-label">Phone</label>
          <input type="tel" name="phone" id="editPhone" class="ezs-input">
        </div>
        <div class="col-12">
          <label class="ezs-label">TIN Number</label>
          <input type="text" name="tin_number" id="editTin" class="ezs-input">
        </div>
        <div class="col-12">
          <label class="ezs-label">Address</label>
          <textarea name="address" id="editAddress" class="ezs-input" rows="2"></textarea>
        </div>
        <div class="col-12">
          <label class="ezs-label">Status</label>
          <select name="status" id="editStatus" class="ezs-input">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="closed">Closed</option>
          </select>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn-ezs btn-ezs-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-ezs btn-ezs-gold">Save Changes</button>
      </div>
    </form>
  </div></div>
</div>

<script>
function openEdit(c) {
  document.getElementById('editClientId').value = c.id;
  document.getElementById('editName').value     = c.name    || '';
  document.getElementById('editCompany').value  = c.company || '';
  document.getElementById('editPhone').value    = c.phone   || '';
  document.getElementById('editTin').value      = c.tin_number || '';
  document.getElementById('editAddress').value  = c.address || '';
  document.getElementById('editStatus').value   = c.status  || 'active';
  new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
