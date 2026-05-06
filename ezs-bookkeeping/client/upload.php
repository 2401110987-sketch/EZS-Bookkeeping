<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireClient();

$pageTitle  = 'Upload Document';
$activePage = 'upload';
$msg = ''; $msgType = '';

$user = currentUser();
$uid  = (int)($user['id'] ?? 0);
$cid  = (int)($user['client_id'] ?? 0);

$myRequests = $cid ? db_query(
    "SELECT id, title FROM service_requests
     WHERE client_id=? AND status NOT IN ('rejected','completed')
     ORDER BY created_at DESC",
    'i', [$cid]
) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    if (!isset($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
        $msg = 'Please select a file to upload.';
        $msgType = 'danger';
    } else {
        $requestId = (int)($_POST['request_id'] ?? 0) ?: null;
        $result    = handleUpload($_FILES['document'], $uid, $requestId, 'client_document');
        
        if ($result['success']) {
            header('Location: my_files.php?uploaded=1');
            exit;
        }
        
        $msg       = $result['message'];
        $msgType   = 'danger';
    }
}

include __DIR__ . '/../includes/header.php';
?>

<h1 class="page-heading mb-1"><i class="bi bi-cloud-upload me-2"></i>Upload Document</h1>
<p class="page-sub mb-4">Upload bookkeeping documents, receipts, or supporting files.</p>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>">
  <i class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
  <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="ezs-card">

      <!-- Requirements info box -->
      <div class="ezs-alert ezs-alert-info mb-4" style="margin-bottom:0">
        <i class="bi bi-info-circle-fill"></i>
        <div>
          <strong>Allowed file types:</strong> PDF, Word (DOC/DOCX), Excel (XLS/XLSX), Images (JPG, PNG)<br>
          <strong>Maximum size:</strong> 10 MB per file
        </div>
      </div>

      <form method="POST" enctype="multipart/form-data" id="uploadForm" class="mt-3">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <!-- Link to request -->
        <div class="mb-3">
          <label class="ezs-label">Link to Request <span class="text-muted small">(optional)</span></label>
          <select name="request_id" class="ezs-input">
            <option value="">— Standalone document —</option>
            <?php foreach ($myRequests as $r): ?>
            <option value="<?= $r['id'] ?>">#<?= $r['id'] ?> — <?= sanitize($r['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Drop zone -->
        <div class="mb-3">
          <label class="ezs-label">Select File <span class="text-danger">*</span></label>
          <div class="upload-zone" id="dropZone">
            <i class="bi bi-cloud-arrow-up-fill mb-2" style="font-size:2.8rem;color:#94a3b8"></i>
            <p class="small fw-semibold text-muted mb-1">Drag & drop your file here</p>
            <p class="x-small text-muted mb-3">or click to browse</p>
            <input type="file" name="document" id="fileInput"
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                   style="display:none" required>
            <span class="btn-ezs btn-ezs-outline" style="padding:.4rem 1rem;font-size:.82rem"
                  onclick="document.getElementById('fileInput').click()">
              <i class="bi bi-folder2-open"></i> Browse Files
            </span>
          </div>

          <!-- File preview card -->
          <div id="filePreview" style="display:none" class="mt-3 p-3 rounded-3 border d-flex align-items-center gap-3"
               style="background:#f8fafc">
            <i id="fileIcon" class="fs-2"></i>
            <div class="flex-grow-1 min-w-0">
              <div id="fileName" class="small fw-semibold text-truncate"></div>
              <div id="fileSize" class="x-small text-muted"></div>
            </div>
            <button type="button" class="btn-ezs btn-ezs-danger" id="clearFile"
                    style="padding:.25rem .6rem;font-size:.75rem">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>
        </div>

        <!-- Progress bar (shown during upload) -->
        <div id="uploadProgress" style="display:none" class="mb-3">
          <div class="d-flex justify-content-between small mb-1">
            <span>Uploading…</span>
            <span id="progressPct">0%</span>
          </div>
          <div class="progress" style="height:8px;border-radius:999px">
            <div id="progressBar" class="progress-bar" role="progressbar" style="width:0%;background:var(--ezs-blue);border-radius:999px"></div>
          </div>
        </div>

        <button type="submit" class="btn-ezs btn-ezs-primary w-100 justify-content-center" id="submitBtn">
          <i class="bi bi-upload"></i> Upload File
        </button>
      </form>
    </div>

    <!-- Recent uploads -->
    <?php
    $recentFiles = $uid ? db_query(
        "SELECT f.*, sr.title AS request_title
         FROM files f
         LEFT JOIN service_requests sr ON sr.id = f.request_id
         WHERE f.uploaded_by = ?
         ORDER BY f.created_at DESC LIMIT 5",
        'i', [$uid]
    ) : [];
    ?>
    <?php if ($recentFiles): ?>
    <div class="ezs-card mt-3">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Recent Uploads</span>
        <a href="<?= APP_URL ?>/client/my_files.php" class="btn-ezs btn-ezs-outline"
           style="padding:.3rem .75rem;font-size:.78rem">View All</a>
      </div>
      <?php foreach ($recentFiles as $f):
        $ext = strtolower(pathinfo($f['original_name'], PATHINFO_EXTENSION));
      ?>
      <div class="d-flex align-items-center gap-3 py-2 border-bottom">
        <i class="bi <?= fileIcon($ext) ?> fs-4 flex-shrink-0"></i>
        <div class="flex-grow-1 min-w-0">
          <div class="small fw-semibold text-truncate"><?= sanitize($f['original_name']) ?></div>
          <div class="x-small text-muted">
            <?= formatBytes((int)$f['file_size']) ?>
            &bull; <?= date('M j, Y g:i A', strtotime($f['created_at'])) ?>
            <?= $f['request_title'] ? ' &bull; ' . sanitize($f['request_title']) : '' ?>
          </div>
        </div>
        <a href="<?= APP_URL ?>/<?= htmlspecialchars($f['file_path']) ?>"
           class="btn-ezs btn-ezs-outline flex-shrink-0"
           style="padding:.25rem .6rem;font-size:.75rem" download>
          <i class="bi bi-download"></i>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
const dropZone   = document.getElementById('dropZone');
const fileInput  = document.getElementById('fileInput');
const filePreview= document.getElementById('filePreview');
const fileName   = document.getElementById('fileName');
const fileSize   = document.getElementById('fileSize');
const fileIcon   = document.getElementById('fileIcon');
const clearBtn   = document.getElementById('clearFile');
const submitBtn  = document.getElementById('submitBtn');
const form       = document.getElementById('uploadForm');

const iconMap = {
  pdf: 'bi-file-earmark-pdf text-danger',
  doc: 'bi-file-earmark-word text-primary', docx: 'bi-file-earmark-word text-primary',
  xls: 'bi-file-earmark-excel text-success', xlsx: 'bi-file-earmark-excel text-success',
  jpg: 'bi-file-earmark-image text-info', jpeg: 'bi-file-earmark-image text-info',
  png: 'bi-file-earmark-image text-info',
};

function formatBytes(b) {
  if (b >= 1048576) return (b/1048576).toFixed(2) + ' MB';
  if (b >= 1024)    return (b/1024).toFixed(1) + ' KB';
  return b + ' B';
}

function showPreview(file) {
  const ext = file.name.split('.').pop().toLowerCase();
  fileName.textContent = file.name;
  fileSize.textContent = formatBytes(file.size);
  fileIcon.className   = 'bi ' + (iconMap[ext] || 'bi-file-earmark text-muted') + ' fs-2 flex-shrink-0';
  filePreview.style.display = '';
  dropZone.style.display    = 'none';
}

function clearFile() {
  fileInput.value          = '';
  filePreview.style.display = 'none';
  dropZone.style.display    = '';
}

fileInput.addEventListener('change', () => {
  if (fileInput.files[0]) showPreview(fileInput.files[0]);
});

clearBtn.addEventListener('click', clearFile);

// Drag and drop
['dragenter','dragover'].forEach(ev => dropZone.addEventListener(ev, e => {
  e.preventDefault(); dropZone.classList.add('drag-over');
}));
['dragleave','drop'].forEach(ev => dropZone.addEventListener(ev, e => {
  e.preventDefault(); dropZone.classList.remove('drag-over');
}));
dropZone.addEventListener('drop', e => {
  const f = e.dataTransfer.files[0];
  if (f) {
    const dt = new DataTransfer();
    dt.items.add(f);
    fileInput.files = dt.files;
    showPreview(f);
  }
});

// Progress simulation during submit
form.addEventListener('submit', e => {
  if (!fileInput.files[0]) { e.preventDefault(); return; }
  const prog = document.getElementById('uploadProgress');
  const bar  = document.getElementById('progressBar');
  const pct  = document.getElementById('progressPct');
  prog.style.display  = '';
  submitBtn.disabled  = true;
  submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Uploading…';
  let p = 0;
  const t = setInterval(() => {
    p = Math.min(p + Math.random() * 15, 90);
    bar.style.width = p + '%';
    pct.textContent = Math.floor(p) + '%';
    if (p >= 90) clearInterval(t);
  }, 200);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>