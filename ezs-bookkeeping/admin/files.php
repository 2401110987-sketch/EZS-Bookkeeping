<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireAdmin();

$pageTitle  = 'Files';
$activePage = 'files';
$msg = ''; $msgType = '';

$user = currentUser();
$uid  = (int)($user['id'] ?? 0);

// ── Handle upload ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        if (!isset($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
            $msg = 'Please select a file to upload.'; $msgType = 'danger';
        } else {
            $requestId = (int)($_POST['request_id'] ?? 0) ?: null;
            $clientId  = (int)($_POST['client_id']  ?? 0) ?: null;
            $category  = $_POST['category'] ?? 'admin_report';
            $result    = handleUpload($_FILES['document'], $uid, $requestId, $category);
            $msg       = $result['message'];
            $msgType   = $result['success'] ? 'success' : 'danger';
        }
    }

    if ($action === 'delete') {
        $result  = deleteFile((int)($_POST['file_id'] ?? 0), $uid);
        $msg     = $result['message'];
        $msgType = $result['success'] ? 'success' : 'danger';
    }
}

// ── Filters ───────────────────────────────────────────────────
$search   = trim($_GET['q']        ?? '');
$category = trim($_GET['category'] ?? '');
$clientId = (int)($_GET['client_id'] ?? 0);

$where  = 'WHERE 1=1';
$types  = '';
$params = [];

if ($search) {
    $where   .= ' AND f.original_name LIKE ?';
    $types   .= 's';
    $params[] = "%$search%";
}
if ($category) {
    $where   .= ' AND f.category = ?';
    $types   .= 's';
    $params[] = $category;
}
if ($clientId) {
    $where   .= ' AND uploader.id IN (SELECT user_id FROM clients WHERE id = ?)';
    $types   .= 'i';
    $params[] = $clientId;
}

$files = db_query(
    "SELECT f.*, uploader.name AS uploader_name, uploader.role AS uploader_role,
            sr.title AS request_title, c.company
     FROM files f
     JOIN users uploader ON uploader.id = f.uploaded_by
     LEFT JOIN service_requests sr ON sr.id = f.request_id
     LEFT JOIN clients c ON c.user_id = uploader.id
     $where
     ORDER BY f.created_at DESC
     LIMIT 200",
    $types, $params
);

// For dropdowns
$requests = db_query("SELECT id, title FROM service_requests ORDER BY created_at DESC LIMIT 100");
$clients  = db_query("SELECT c.id, u.name, c.company FROM clients c JOIN users u ON u.id=c.user_id ORDER BY u.name");

include __DIR__ . '/../includes/header.php';
?>

<style>
.file-row:hover { background:#f0f7ff; }
.file-icon { width:38px;height:38px;border-radius:9px;display:grid;place-items:center;font-size:1.2rem;flex-shrink:0; }
</style>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-folder2-open me-2"></i>File Manager</h1>
    <p class="page-sub"><?= count($files) ?> file<?= count($files) != 1 ? 's' : '' ?></p>
  </div>
  <button class="btn-ezs btn-ezs-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
    <i class="bi bi-upload"></i> Upload File
  </button>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <i class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
  <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<!-- Filter bar -->
<form method="GET" class="row g-2 mb-3">
  <div class="col-sm-4">
    <input type="text" name="q" class="ezs-input" placeholder="Search filename…"
           value="<?= sanitize($search) ?>">
  </div>
  <div class="col-sm-3">
    <select name="category" class="ezs-input">
      <option value="">All Categories</option>
      <option value="client_document" <?= $category==='client_document'?'selected':'' ?>>Client Document</option>
      <option value="admin_report"    <?= $category==='admin_report'   ?'selected':'' ?>>Admin Report</option>
      <option value="receipt"         <?= $category==='receipt'        ?'selected':'' ?>>Receipt</option>
      <option value="invoice"         <?= $category==='invoice'        ?'selected':'' ?>>Invoice</option>
      <option value="other"           <?= $category==='other'          ?'selected':'' ?>>Other</option>
    </select>
  </div>
  <div class="col-sm-3">
    <select name="client_id" class="ezs-input">
      <option value="">All Clients</option>
      <?php foreach ($clients as $c): ?>
      <option value="<?= $c['id'] ?>" <?= $clientId==$c['id']?'selected':'' ?>>
        <?= sanitize($c['name']) ?><?= $c['company'] ? ' — '.sanitize($c['company']) : '' ?>
      </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto d-flex gap-1">
    <button class="btn-ezs btn-ezs-primary"><i class="bi bi-search"></i></button>
    <a href="files.php" class="btn-ezs btn-ezs-outline">Reset</a>
  </div>
</form>

<!-- File list -->
<div class="ezs-card p-0">
  <div class="table-responsive">
    <table class="ezs-table">
      <thead>
        <tr>
          <th>File</th>
          <th>Uploaded By</th>
          <th>Category</th>
          <th>Linked Request</th>
          <th>Size</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($files): foreach ($files as $f):
        $ext = strtolower(pathinfo($f['original_name'], PATHINFO_EXTENSION));
        $iconColors = [
          'pdf'  => ['#fdeaea','#b52b2b'],
          'doc'  => ['#e8f0fe','#2952a3'],
          'docx' => ['#e8f0fe','#2952a3'],
          'xls'  => ['#e6f4ed','#1a7a4a'],
          'xlsx' => ['#e6f4ed','#1a7a4a'],
          'jpg'  => ['var(--ezs-blue-soft)','var(--ezs-blue)'],
          'jpeg' => ['var(--ezs-blue-soft)','var(--ezs-blue)'],
          'png'  => ['var(--ezs-blue-soft)','var(--ezs-blue)'],
        ];
        [$ibg, $icolor] = $iconColors[$ext] ?? ['#f1f5f9','#64748b'];
      ?>
      <tr class="file-row">
        <td>
          <div class="d-flex align-items-center gap-3">
            <div class="file-icon" style="background:<?= $ibg ?>;color:<?= $icolor ?>">
              <i class="bi <?= fileIcon($ext) ?>"></i>
            </div>
            <div class="min-w-0">
              <div class="small fw-semibold text-truncate" style="max-width:200px">
                <?= sanitize($f['original_name']) ?>
              </div>
              <div class="x-small text-muted">.<?= strtoupper($ext) ?></div>
            </div>
          </div>
        </td>
        <td>
          <div class="small fw-semibold"><?= sanitize($f['uploader_name']) ?></div>
          <?php if ($f['company']): ?>
          <div class="x-small text-muted"><?= sanitize($f['company']) ?></div>
          <?php endif; ?>
        </td>
        <td>
          <span class="status-badge status-active" style="font-size:.7rem">
            <?= ucwords(str_replace('_', ' ', $f['category'])) ?>
          </span>
        </td>
        <td class="small text-muted">
          <?= $f['request_title'] ? '#'.($f['request_id']).' — '.sanitize($f['request_title']) : '—' ?>
        </td>
        <td class="small text-muted"><?= formatBytes((int)$f['file_size']) ?></td>
        <td class="small text-muted"><?= date('M j, Y', strtotime($f['created_at'])) ?></td>
        <td>
          <div class="d-flex gap-1">
            <a href="<?= APP_URL ?>/uploads/documents/<?= htmlspecialchars($f['stored_name']) ?>"
               class="btn-ezs btn-ezs-outline" style="padding:.28rem .6rem;font-size:.75rem"
               download title="Download">
              <i class="bi bi-download"></i>
            </a>
            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this file?')">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="action"  value="delete">
              <input type="hidden" name="file_id" value="<?= $f['id'] ?>">
              <button class="btn-ezs btn-ezs-danger" style="padding:.28rem .6rem;font-size:.75rem"
                      title="Delete">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; else: ?>
      <tr>
        <td colspan="7" class="text-center text-muted py-5">
          <i class="bi bi-folder2 d-block mb-2" style="font-size:2rem"></i>
          No files found.
        </td>
      </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="upload">

      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" style="color:var(--ezs-navy)">
          <i class="bi bi-upload me-2"></i>Upload File
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <!-- Info -->
        <div class="ezs-alert ezs-alert-info mb-3">
          <i class="bi bi-info-circle-fill"></i>
          <div class="small">
            <strong>Allowed:</strong> PDF, DOC, DOCX, XLS, XLSX, JPG, PNG &bull;
            <strong>Max:</strong> 10 MB
          </div>
        </div>

        <!-- File input -->
        <div class="mb-3">
          <label class="ezs-label">Select File <span class="text-danger">*</span></label>
          <div class="upload-zone" id="adminDropZone" style="padding:1.5rem">
            <i class="bi bi-cloud-arrow-up-fill mb-2" style="font-size:2rem;color:#94a3b8"></i>
            <p class="small text-muted mb-2">Drag & drop or click to browse</p>
            <input type="file" name="document" id="adminFileInput"
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                   style="display:none" required>
            <span class="btn-ezs btn-ezs-outline" style="padding:.35rem .85rem;font-size:.8rem"
                  onclick="document.getElementById('adminFileInput').click()">
              <i class="bi bi-folder2-open"></i> Browse
            </span>
          </div>
          <div id="adminFilePreview" class="mt-2" style="display:none">
            <div class="d-flex align-items-center gap-2 p-2 rounded border">
              <i id="adminFileIcon" class="fs-4"></i>
              <div class="flex-grow-1 min-w-0">
                <div id="adminFileName" class="small fw-semibold text-truncate"></div>
                <div id="adminFileSize" class="x-small text-muted"></div>
              </div>
              <button type="button" class="btn-ezs btn-ezs-outline" id="adminClearFile"
                      style="padding:.2rem .5rem;font-size:.75rem">
                <i class="bi bi-x"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Category -->
        <div class="mb-3">
          <label class="ezs-label">Category</label>
          <select name="category" class="ezs-input">
            <option value="admin_report">Admin Report</option>
            <option value="client_document">Client Document</option>
            <option value="invoice">Invoice</option>
            <option value="receipt">Receipt</option>
            <option value="other">Other</option>
          </select>
        </div>

        <!-- Link to request -->
        <div class="mb-3">
          <label class="ezs-label">Link to Request <span class="text-muted small">(optional)</span></label>
          <select name="request_id" class="ezs-input">
            <option value="">— None —</option>
            <?php foreach ($requests as $r): ?>
            <option value="<?= $r['id'] ?>">#<?= $r['id'] ?> — <?= sanitize($r['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="modal-footer border-0">
        <button type="button" class="btn-ezs btn-ezs-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-ezs btn-ezs-primary">
          <i class="bi bi-upload"></i> Upload
        </button>
      </div>
    </form>
  </div></div>
</div>

<script>
// Admin modal file preview
const adminInput   = document.getElementById('adminFileInput');
const adminPreview = document.getElementById('adminFilePreview');
const adminDrop    = document.getElementById('adminDropZone');
const adminName    = document.getElementById('adminFileName');
const adminSize    = document.getElementById('adminFileSize');
const adminIcon    = document.getElementById('adminFileIcon');
const adminClear   = document.getElementById('adminClearFile');

const iconMap = {
  pdf:'bi-file-earmark-pdf text-danger',
  doc:'bi-file-earmark-word text-primary',docx:'bi-file-earmark-word text-primary',
  xls:'bi-file-earmark-excel text-success',xlsx:'bi-file-earmark-excel text-success',
  jpg:'bi-file-earmark-image text-info',jpeg:'bi-file-earmark-image text-info',
  png:'bi-file-earmark-image text-info',
};
function fmtBytes(b){return b>=1048576?(b/1048576).toFixed(2)+' MB':b>=1024?(b/1024).toFixed(1)+' KB':b+' B';}

function showAdminPreview(f) {
  const ext = f.name.split('.').pop().toLowerCase();
  adminName.textContent = f.name;
  adminSize.textContent = fmtBytes(f.size);
  adminIcon.className   = 'bi ' + (iconMap[ext]||'bi-file-earmark text-muted') + ' fs-4 flex-shrink-0';
  adminPreview.style.display = '';
  adminDrop.style.display    = 'none';
}
adminInput.addEventListener('change', () => { if(adminInput.files[0]) showAdminPreview(adminInput.files[0]); });
adminClear.addEventListener('click', () => {
  adminInput.value = '';
  adminPreview.style.display = 'none';
  adminDrop.style.display    = '';
});

// Drag-drop
['dragenter','dragover'].forEach(ev=>adminDrop.addEventListener(ev,e=>{e.preventDefault();adminDrop.classList.add('drag-over');}));
['dragleave','drop'].forEach(ev=>adminDrop.addEventListener(ev,e=>{e.preventDefault();adminDrop.classList.remove('drag-over');}));
adminDrop.addEventListener('drop',e=>{
  const f=e.dataTransfer.files[0];
  if(f){const dt=new DataTransfer();dt.items.add(f);adminInput.files=dt.files;showAdminPreview(f);}
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>