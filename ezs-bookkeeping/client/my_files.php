<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireClient();

$pageTitle = 'My Files';
$activePage = 'files';
$msg = ''; $msgType = '';

if (isset($_GET['uploaded'])) {
    $msg = 'File uploaded successfully.';
    $msgType = 'success';
}

$user = currentUser();
$uid  = (int)($user['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    if (($_POST['action'] ?? '') === 'delete') {
        $result = deleteFile((int)($_POST['file_id'] ?? 0), $uid);
        $msg = $result['message'];
        $msgType = $result['success'] ? 'success' : 'danger';
    }
}

$files = $uid ? db_query(
    "SELECT f.*, sr.title AS request_title
     FROM files f
     LEFT JOIN service_requests sr ON sr.id = f.request_id
     WHERE f.uploaded_by = ?
     ORDER BY f.created_at DESC",
    'i', [$uid]
) : [];

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4">
  <div>
    <h1 class="page-heading"><i class="bi bi-folder2 me-2"></i>My Files</h1>
    <p class="page-sub"><?= count($files) ?> file<?= count($files) != 1 ? 's' : '' ?> uploaded</p>
  </div>
  <a href="upload.php" class="btn-ezs btn-ezs-primary">
    <i class="bi bi-upload"></i> Upload New
  </a>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <i class="bi bi-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
  <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<?php if ($files): foreach ($files as $f): ?>
<div class="ezs-card mb-2" style="padding:.85rem 1.25rem">
  <div class="d-flex align-items-center gap-3">
    <i class="bi bi-file-earmark-text fs-4 text-muted flex-shrink-0"></i>
    <div class="flex-grow-1 min-w-0">
      <div class="small fw-semibold text-truncate"><?= sanitize($f['original_name']) ?></div>
      <div class="x-small text-muted">
        <?= formatBytes((int)$f['file_size']) ?>
        &bull; <?= date('M j, Y', strtotime($f['created_at'])) ?>
        <?= $f['request_title'] ? ' &bull; Linked to: ' . sanitize($f['request_title']) : '' ?>
      </div>
    </div>
    <div class="d-flex gap-2 flex-shrink-0">
      <a href="<?= APP_URL ?>/uploads/documents/<?= htmlspecialchars($f['stored_name']) ?>"
         class="btn-ezs btn-ezs-outline"
         style="padding:.3rem .7rem;font-size:.78rem" download>
        <i class="bi bi-download"></i>
      </a>
      <form method="POST" class="d-inline" onsubmit="return confirm('Delete this file?')">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action"     value="delete">
        <input type="hidden" name="file_id"    value="<?= $f['id'] ?>">
        <button class="btn-ezs btn-ezs-danger" style="padding:.3rem .7rem;font-size:.78rem">
          <i class="bi bi-trash"></i>
        </button>
      </form>
    </div>
  </div>
</div>
<?php endforeach; else: ?>
<div class="ezs-card text-center py-5">
  <i class="bi bi-folder2 text-muted" style="font-size:2.5rem"></i>
  <p class="mt-2 text-muted small mb-0">
    No files yet. <a href="upload.php">Upload your first document →</a>
  </p>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>