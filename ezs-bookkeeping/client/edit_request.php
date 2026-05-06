<?php
// client/edit_request.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireClient();
$user = currentUser();

$pageTitle  = 'Edit Request';
$activePage = 'submit';
$msg = ''; $msgType = '';
$cid = (int)($user['client_id'] ?? 0);
$id  = (int)($_GET['id'] ?? 0);

$request = db_query("SELECT sr.*, s.system_key as service_type, s.name as service_name FROM service_requests sr LEFT JOIN services s ON sr.service_id = s.id WHERE sr.id=? AND sr.client_id=?", 'ii', [$id, $cid], true);
if (!$request || $request['status'] !== 'rejected') {
    header('Location: my_requests.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $title    = sanitize(trim($_POST['title'] ?? ''));
    $desc     = sanitize(trim($_POST['description'] ?? ''));
    $priority = trim($_POST['priority'] ?? 'normal');
    $dueDate  = trim($_POST['due_date'] ?? '');
    
    $allowedPri = ['low','normal','high','urgent'];
    $errors = [];

    if (!$title || strlen($title) < 5) $errors[] = 'Title must be at least 5 characters.';
    if (!in_array($priority, $allowedPri, true)) $errors[] = 'Invalid priority.';

    $detailsChanged = (
        $title !== $request['title'] ||
        $desc !== $request['description'] ||
        $priority !== $request['priority'] ||
        ($dueDate ?: null) !== $request['due_date']
    );



    $filesUploaded = false;
    if (isset($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE) {
        $filesUploaded = true;
    }
    $specificCats = ['sales_invoices' => 'sales_invoice', 'purchase_receipts' => 'purchase_receipt', 'expense_receipts' => 'expense_receipt'];
    foreach ($specificCats as $inputName => $cat) {
        if (isset($_FILES[$inputName]) && is_array($_FILES[$inputName]['name'])) {
            foreach ($_FILES[$inputName]['error'] as $err) {
                if ($err !== UPLOAD_ERR_NO_FILE) {
                    $filesUploaded = true;
                    break 2;
                }
            }
        }
    }

    if (!$detailsChanged && !$filesUploaded) {
        $errors[] = 'No changes were made. Please update details or attach new files before resubmitting.';
    }

    if ($errors) {
        $msg = implode(' ', $errors); $msgType = 'danger';
    } else {
        db_execute(
            "UPDATE service_requests SET title=?, description=?, priority=?, due_date=?, status='under_review' WHERE id=?",
            'ssssi',
            [$title, $desc, $priority, $dueDate ?: null, $id]
        );



        // General document
        if (isset($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE) {
            handleUpload($_FILES['document'], (int)$user['id'], $id, 'client_document');
        }
        // Specific bookkeeping categories
        $specificCats = ['sales_invoices' => 'sales_invoice', 'purchase_receipts' => 'purchase_receipt', 'expense_receipts' => 'expense_receipt'];
        foreach ($specificCats as $inputName => $cat) {
            if (isset($_FILES[$inputName]) && is_array($_FILES[$inputName]['name'])) {
                for ($i=0; $i<count($_FILES[$inputName]['name']); $i++) {
                    if ($_FILES[$inputName]['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                        $f = [
                            'name' => $_FILES[$inputName]['name'][$i],
                            'type' => $_FILES[$inputName]['type'][$i],
                            'tmp_name' => $_FILES[$inputName]['tmp_name'][$i],
                            'error' => $_FILES[$inputName]['error'][$i],
                            'size' => $_FILES[$inputName]['size'][$i],
                        ];
                        handleUpload($f, (int)$user['id'], $id, $cat);
                    }
                }
            }
        }

        // Notify admins
        $admins = db_query("SELECT id FROM users WHERE role='admin' AND is_active=1");
        foreach ($admins as $admin) {
            createNotification($admin['id'], 'Request Resubmitted', "Client {$user['name']} resubmitted request: \"$title\"", 'info', APP_URL . '/admin/request_detail.php?id=' . $id);
        }
        auditLog((int)$user['id'], 'request_resubmit', 'service_requests', $id);
        
        header("Location: request_view.php?id=$id&msg=" . urlencode('Your documents have been successfully resubmitted and are now under review.'));
        exit;
    }
}



include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
  <h1 class="page-heading"><i class="bi bi-pencil-square me-2"></i>Edit & Resubmit Request</h1>
  <p class="page-sub">Update your request details and re-upload any necessary files.</p>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>">
  <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="ezs-card">
      <form method="POST" enctype="multipart/form-data" onsubmit="return confirm('Are you sure you want to resubmit your documents?');">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <div class="mb-3">
          <label class="ezs-label">Request Title <span class="text-danger">*</span></label>
          <input type="text" name="title" class="ezs-input" value="<?= sanitize($_POST['title'] ?? $request['title']) ?>" required>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-sm-7">
            <label class="ezs-label">Service Type</label>
            <input type="text" class="ezs-input bg-light" value="<?= ucwords(str_replace('_',' ',$request['service_type'])) ?>" readonly disabled>
          </div>
          <div class="col-sm-5">
            <label class="ezs-label">Priority</label>
            <?php $pri = $_POST['priority'] ?? $request['priority']; ?>
            <select name="priority" class="ezs-input">
              <option value="low"    <?= $pri==='low'    ? 'selected':'' ?>>Low</option>
              <option value="normal" <?= $pri==='normal' ? 'selected':'' ?>>Normal</option>
              <option value="high"   <?= $pri==='high'   ? 'selected':'' ?>>High</option>
              <option value="urgent" <?= $pri==='urgent' ? 'selected':'' ?>>Urgent</option>
            </select>
          </div>
        </div>

        <div class="mb-3">
          <label class="ezs-label">Preferred Due Date</label>
          <input type="date" name="due_date" class="ezs-input" value="<?= sanitize($_POST['due_date'] ?? $request['due_date']) ?>">
        </div>

        <div class="mb-3">
          <label class="ezs-label">Description / Details</label>
          <textarea name="description" class="ezs-input" rows="5"><?= sanitize($_POST['description'] ?? $request['description']) ?></textarea>
        </div>



        <div class="mb-4" id="generalUpload">
          <label class="ezs-label">Attach Additional General Document</label>
          <input type="file" name="document" class="ezs-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
        </div>

        <?php if ($request['service_type'] === 'bookkeeping' || $request['service_type'] === 'tax_preparation'): ?>
        <div id="bookkeepingUploads" style="background:#f0f9ff; padding:1.25rem; border-radius:12px; margin-bottom:1.5rem; border:1px solid #bae6fd;">
          <h5 class="fw-bold mb-3" style="color:var(--ezs-blue)">Additional Bookkeeping Documents</h5>
          <div class="mb-3">
            <label class="ezs-label">Sales Invoices</label>
            <input type="file" name="sales_invoices[]" class="ezs-input" multiple accept=".pdf,.jpg,.jpeg,.png">
          </div>
          <div class="mb-3">
            <label class="ezs-label">Purchase Receipts</label>
            <input type="file" name="purchase_receipts[]" class="ezs-input" multiple accept=".pdf,.jpg,.jpeg,.png">
          </div>
          <div class="mb-3">
            <label class="ezs-label">Expense Receipts</label>
            <input type="file" name="expense_receipts[]" class="ezs-input" multiple accept=".pdf,.jpg,.jpeg,.png">
          </div>
        </div>
        <?php endif; ?>

        <div class="d-flex gap-2 justify-content-end">
          <a href="request_view.php?id=<?= $id ?>" class="btn-ezs btn-ezs-outline">Cancel</a>
          <button type="submit" class="btn-ezs btn-ezs-primary">
            <i class="bi bi-send"></i> Resubmit Request
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
