<?php
// admin/request_detail.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: requests.php'); exit; }

$request = db_query(
    "SELECT sr.*, u.name AS client_name, u.email AS client_email, c.company, c.id AS client_id, s.system_key as service_type
     FROM service_requests sr
     JOIN clients c ON c.id = sr.client_id
     JOIN users u   ON u.id = c.user_id
     LEFT JOIN services s ON s.id = sr.service_id
     WHERE sr.id = ?",
    'i', [$id], true
);
if (!$request) { header('Location: requests.php'); exit; }

$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $notes  = sanitize($_POST['admin_notes'] ?? '');

    // Action logic
    if ($action === 'review') {
        db_execute("UPDATE service_requests SET status='under_review', reviewer_id=?, reviewed_at=NOW(), admin_notes=? WHERE id=?", 'isi', [(int)$_SESSION['user_id'], $notes, $id]);
        createNotification($request['client_id'], 'Request Under Review', "Your request \"{$request['title']}\" is now under review.", 'info', APP_URL . '/client/request_view.php?id='.$id);
        $msg = 'Request marked as under review.'; $msgType = 'success';
    } elseif ($action === 'approve') {
        db_execute("UPDATE service_requests SET status='approved', reviewer_id=?, reviewed_at=NOW(), admin_notes=? WHERE id=?", 'isi', [(int)$_SESSION['user_id'], $notes, $id]);
        createNotification((int)db_query("SELECT user_id FROM clients WHERE id=?", 'i', [$request['client_id']], true)['user_id'], 'Request Approved', "Your request has been approved.", 'success', APP_URL . '/client/request_view.php?id='.$id);
        $msg = 'Request approved.'; $msgType = 'success';
    } elseif ($action === 'reject') {
        $reason = sanitize(trim($_POST['rejection_reason'] ?? ''));
        if (!$reason) {
            $msg = 'Please provide a reason for rejection.'; $msgType = 'danger';
        } else {
            db_execute("UPDATE service_requests SET status='rejected', reviewer_id=?, reviewed_at=NOW(), admin_notes=?, rejection_reason=? WHERE id=?", 'issi', [(int)$_SESSION['user_id'], $notes, $reason, $id]);
            createNotification((int)db_query("SELECT user_id FROM clients WHERE id=?", 'i', [$request['client_id']], true)['user_id'], 'Request Rejected', "Your request was rejected. You can edit and resubmit it.", 'error', APP_URL . '/client/request_view.php?id='.$id);
            $msg = 'Request rejected.'; $msgType = 'danger';
        }
    } elseif ($action === 'process') {
        $pDate = $_POST['processing_date'] ?? null;
        $pType = $_POST['processing_type'] ?? null;
        db_execute("UPDATE service_requests SET status='processing', processing_date=?, processing_type=? WHERE id=?", 'ssi', [$pDate ?: null, $pType ?: null, $id]);
        createNotification((int)db_query("SELECT user_id FROM clients WHERE id=?", 'i', [$request['client_id']], true)['user_id'], 'Processing Started', "Your request is now processing.", 'info', APP_URL . '/client/request_view.php?id='.$id);
        $msg = 'Request marked as processing.'; $msgType = 'success';
    } elseif ($action === 'complete') {
        db_execute("UPDATE service_requests SET status='completed' WHERE id=?", 'i', [$id]);
        createNotification((int)db_query("SELECT user_id FROM clients WHERE id=?", 'i', [$request['client_id']], true)['user_id'], 'Service Completed', "Your request is completed.", 'success', APP_URL . '/client/request_view.php?id='.$id);
        $msg = 'Request marked as completed.'; $msgType = 'success';
} elseif ($action === 'upload_file' && isset($_FILES['admin_file'])) {
        $uploadAllowed = true;
        $scanResult    = null;

        // ── Financial Statement Error Detection ───────────────
        if (($request['service_type'] ?? '') === 'financial_statement') {
            $ext = strtolower(pathinfo($_FILES['admin_file']['name'], PATHINFO_EXTENSION));

            if ($_FILES['admin_file']['error'] !== UPLOAD_ERR_OK) {
                $uploadAllowed = false;
                $msg     = 'File upload error. Please try again.';
                $msgType = 'danger';
            } elseif ($ext !== 'xlsx') {
                $uploadAllowed = false;
                $msg     = 'Error Detection requires an <strong>.xlsx</strong> (Excel) file. '
                         . 'Please export your financial statement as .xlsx before uploading.';
                $msgType = 'danger';
            } else {
                require_once __DIR__ . '/../includes/financial_scanner.php';

                $scanResult = scanFinancialXlsx(
                    $_FILES['admin_file']['tmp_name'],
                    trim($request['company'] ?? '')
                );

                if (!empty($scanResult['errors'])) {
                    $uploadAllowed = false;
                    $errList = '<ul class="mb-0 mt-1">'
                             . implode('', array_map(fn($e) => '<li>' . htmlspecialchars($e) . '</li>', $scanResult['errors']))
                             . '</ul>';
                    $msg     = '<strong><i class="bi bi-shield-exclamation me-1"></i>Error Detection: '
                             . count($scanResult['errors']) . ' error(s) found</strong>' . $errList;
                    $msgType = 'danger';

                    // Store warnings too so they render below
                    if (!empty($scanResult['warnings'])) {
                        $_SESSION['scan_warnings'] = $scanResult['warnings'];
                    }
                } elseif (!empty($scanResult['warnings'])) {
                    // Passed with warnings — still upload but show them
                    $_SESSION['scan_warnings'] = $scanResult['warnings'];
                }
            }
        }

        if ($uploadAllowed) {
            $result  = handleUpload($_FILES['admin_file'], (int)$_SESSION['user_id'], $id, 'admin_report');
            $msg     = $result['message'];
            $msgType = $result['success'] ? 'success' : 'danger';

            if ($result['success'] && $scanResult !== null) {
                $msg .= ' <span class="text-success fw-semibold"><i class="bi bi-shield-check me-1"></i>Financial scan passed — no balance errors detected.</span>';
            }
        }
    } elseif ($action === 'add_requirement') {
        $reqName = sanitize($_POST['requirement_name']);
        $reqDate = $_POST['deadline_date'];
        if ($reqName) {
            db_execute("INSERT INTO requirements (request_id, requirement_name, deadline_date) VALUES (?, ?, ?)", 'iss', [$id, $reqName, $reqDate ?: null]);
            createNotification((int)db_query("SELECT user_id FROM clients WHERE id=?", 'i', [$request['client_id']], true)['user_id'], 'Missing Requirement', "Please submit: $reqName", 'info', APP_URL . '/client/request_view.php?id='.$id);
            $msg = 'Requirement added.'; $msgType = 'success';
        }
    } elseif ($action === 'approve_req') {
        db_execute("UPDATE requirements SET status='approved' WHERE id=?", 'i', [(int)$_POST['req_id']]);
        $msg = 'Requirement approved.'; $msgType = 'success';
    } elseif ($action === 'reject_req') {
        db_execute("UPDATE requirements SET status='rejected' WHERE id=?", 'i', [(int)$_POST['req_id']]);
        $msg = 'Requirement rejected.'; $msgType = 'danger';
    }

    $request = db_query("SELECT sr.*, u.name AS client_name, u.email AS client_email, c.company, c.id AS client_id, s.system_key as service_type FROM service_requests sr JOIN clients c ON c.id = sr.client_id JOIN users u ON u.id = c.user_id LEFT JOIN services s ON s.id = sr.service_id WHERE sr.id = ?", 'i', [$id], true);
}

$files = db_query("SELECT * FROM files WHERE request_id = ? ORDER BY created_at DESC", 'i', [$id]);
$requirements = db_query("SELECT * FROM requirements WHERE request_id=?", 'i', [$id]);

$pageTitle  = 'Request #' . $id;
$activePage = 'requests';
include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center">
  <div>
    <a href="requests.php" class="btn-ezs btn-ezs-outline mb-2"><i class="bi bi-arrow-left"></i> Back</a>
    <h1 class="page-heading mb-0">Request #<?= $id ?></h1>
    <p class="page-sub"><?= sanitize($request['title']) ?></p>
  </div>

</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <?= $msg ?>
</div>
<?php endif; ?>

<?php if (!empty($_SESSION['scan_warnings'])): ?>
<div class="ezs-alert" style="background:#fffbeb;border:1px solid #fde68a;color:#92400e" data-autodismiss>
  <i class="bi bi-exclamation-triangle-fill me-2"></i>
  <div>
    <strong>Scanner Warnings (file uploaded, but please review):</strong>
    <ul class="mb-0 mt-1">
      <?php foreach ($_SESSION['scan_warnings'] as $w): ?>
        <li><?= htmlspecialchars($w) ?></li>
      <?php endforeach; unset($_SESSION['scan_warnings']); ?>
    </ul>
  </div>
</div>
<?php endif; ?>

<div class="row g-3">
  <!-- Request details -->
  <div class="col-lg-8">
    
    <div class="ezs-card mb-3 p-3">
        <div class="d-flex justify-content-between align-items-center position-relative">
            <div style="position:absolute; top:12px; left:10%; right:10%; height:3px; background:#e2e8f0; z-index:0;"></div>
            <?php
                $steps = ['pending' => 'Submitted', 'under_review' => 'Under Review', 'processing' => 'Processing', 'completed' => 'Completed'];
                $currentStatus = $request['status'];
                if ($currentStatus === 'approved') $currentStatus = 'under_review';
                if ($currentStatus === 'rejected') $currentStatus = 'under_review';
                $statusKeys = array_keys($steps);
                $currentIndex = array_search($currentStatus, $statusKeys);
                if ($currentIndex === false) $currentIndex = 0;
                
                foreach ($steps as $k => $label) {
                    $idx = array_search($k, $statusKeys);
                    $isCompleted = $idx < $currentIndex || ($currentStatus==='completed');
                    $isCurrent = $idx === $currentIndex && $currentStatus!=='completed';
                    $color = $isCompleted ? 'var(--ezs-green)' : ($isCurrent ? 'var(--ezs-blue)' : '#cbd5e1');
                    echo "<div class='text-center' style='flex:1; z-index:1;'>";
                    echo "<div style='width:28px;height:28px;border-radius:50%;background:$color;color:#fff;display:grid;place-items:center;margin:0 auto 5px;font-size:12px; border:2px solid #fff; box-shadow:0 0 0 2px " . ($isCurrent ? 'var(--ezs-blue)' : 'transparent') . "'>";
                    echo $isCompleted ? "<i class='bi bi-check fs-5'></i>" : ($idx + 1);
                    echo "</div>";
                    echo "<div class='small fw-bold' style='color:".($isCurrent||$isCompleted ? '#1e293b' : '#94a3b8')."'>$label</div>";
                    echo "</div>";
                }
            ?>
        </div>
    </div>

    <div class="ezs-card mb-3">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Request Details</span>
        <?php if($request['status']==='under_review' && !empty($request['rejection_reason'])): ?>
            <span class="status-badge" style="background:#ffedd5; color:#ea580c; border:1px solid #fdba74;"><i class="bi bi-arrow-return-left me-1"></i>Resubmitted</span>
        <?php else: ?>
            <span class="status-badge status-<?= $request['status'] ?>">
              <?= ucwords(str_replace('_',' ',$request['status'])) ?>
            </span>
        <?php endif; ?>
      </div>
      <?php 
      $details = [];
      if (($request['service_type'] ?? '') === 'other') {
          $details = db_query("SELECT * FROM other_service_details WHERE request_id=?", 'i', [$id], true) ?: [];
      }
      ?>
      <table class="table table-sm mb-0">
        <tr><th class="text-muted small w-35">Client</th>
            <td><a href="client_detail.php?id=<?= $request['client_id'] ?>"><?= sanitize($request['client_name']) ?></a></td></tr>
        <tr><th class="text-muted small">Service Type</th>
            <td>
                <?= ucwords(str_replace('_',' ',$request['service_type'])) ?>
                <?php if (($request['service_type'] ?? '') === 'other' && !empty($details['custom_service_name'])): ?>
                    <br><span class="small text-muted"><?= sanitize($details['custom_service_name']) ?></span>
                <?php endif; ?>
            </td></tr>
        <tr><th class="text-muted small">Priority</th>
            <td><span class="status-badge priority-<?= $request['priority'] ?>"><?= ucfirst($request['priority']) ?></span></td></tr>
        <tr><th class="text-muted small">Processing Info</th>
            <td><?= $request['processing_date'] ? date('F j, Y', strtotime($request['processing_date'])) : '—' ?> 
                <?= $request['processing_type'] ? '('.ucwords(str_replace('_',' ',$request['processing_type'])).')' : '' ?></td></tr>
        <tr><th class="text-muted small">Due Date</th>
            <td><?= $request['due_date'] ? date('F j, Y', strtotime($request['due_date'])) : '—' ?></td></tr>
        <tr><th class="text-muted small">Submitted</th>
            <td><?= date('F j, Y g:i A', strtotime($request['created_at'])) ?></td></tr>
      </table>
      
      <?php if ($request['service_type'] === 'business_registration'): ?>
      <?php $busReg = db_query("SELECT * FROM business_registration_details WHERE request_id=?", 'i', [$id], true); ?>
      <?php if ($busReg): ?>
      <div class="mt-3 p-3 rounded" style="background:#f5f3ff; border:1px solid #ddd6fe;">
          <h6 class="fw-bold mb-2" style="color:#7c3aed">Business Registration Details</h6>
          <table class="table table-sm mb-0">
              <tr><th class="text-muted small w-35">Business Name</th><td><?= sanitize($busReg['business_name']) ?></td></tr>
              <tr><th class="text-muted small">Owner Name</th><td><?= sanitize($busReg['owner_name']) ?></td></tr>
              <tr><th class="text-muted small">TIN Number</th><td><?= $busReg['tin_number'] ? sanitize($busReg['tin_number']) : '—' ?></td></tr>
              <tr><th class="text-muted small">Organization Type</th><td><?= sanitize($busReg['organization_type']) ?></td></tr>
              <tr><th class="text-muted small">Line of Business</th><td><?= sanitize($busReg['line_of_business']) ?></td></tr>
              <tr><th class="text-muted small">Business Address</th><td><?= sanitize($busReg['business_address']) ?></td></tr>
              <tr><th class="text-muted small">Existing Business?</th><td><?= ucfirst(sanitize($busReg['has_existing'])) ?></td></tr>
              <?php if ($busReg['has_existing'] === 'yes'): ?>
              <tr><th class="text-muted small">How Many?</th><td><?= (int)$busReg['existing_count'] ?></td></tr>
              <tr><th class="text-muted small">Locations</th><td><?= sanitize($busReg['existing_locs']) ?></td></tr>
              <?php endif; ?>
          </table>
      </div>
      <?php endif; ?>
      <?php endif; ?>
      


      <?php if ($request['description']): ?>
      <div class="mt-3 p-3" style="background:var(--ezs-gray);border-radius:8px">
        <div class="small fw-semibold mb-1">Description</div>
        <p class="small mb-0"><?= nl2br(sanitize($request['description'])) ?></p>
      </div>
      <?php endif; ?>
    </div>

    <!-- Requirements Manager -->
    <div class="ezs-card mb-3">
        <div class="ezs-card-header mb-3">
            <span class="ezs-card-title"><i class="bi bi-list-check me-2"></i>Requirements Tracker</span>
        </div>
        
        <?php if ($requirements): ?>
        <table class="table table-sm">
            <thead><tr><th>Requirement</th><th>Deadline</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach($requirements as $req): ?>
                <tr>
                    <td class="small fw-semibold"><?= sanitize($req['requirement_name']) ?></td>
                    <td class="small text-muted"><?= $req['deadline_date'] ? date('M j, Y', strtotime($req['deadline_date'])) : '—' ?></td>
                    <td><span class="badge bg-<?= $req['status']==='approved'?'success':($req['status']==='submitted'?'info':($req['status']==='rejected'?'danger':'warning')) ?>"><?= ucfirst($req['status']) ?></span></td>
                    <td>
                        <?php if($req['status']==='submitted'): ?>
                        <form method="POST" class="d-flex gap-1">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="req_id" value="<?= $req['id'] ?>">
                            <?php if($req['file_id']): ?>
                                <?php $reqFile = db_query("SELECT stored_name FROM files WHERE id=?", 'i', [$req['file_id']], true); ?>
                                <a href="<?= APP_URL ?>/uploads/documents/<?= htmlspecialchars($reqFile['stored_name'] ?? '') ?>" class="btn btn-sm btn-outline-secondary" download><i class="bi bi-download"></i></a>
                            <?php endif; ?>
                            <button type="submit" name="action" value="approve_req" class="btn btn-sm btn-success"><i class="bi bi-check"></i></button>
                            <button type="submit" name="action" value="reject_req" class="btn btn-sm btn-danger"><i class="bi bi-x"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        
        <form method="POST" class="row g-2 align-items-end mt-2 pt-2 border-top">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add_requirement">
            <div class="col-sm-6">
                <label class="ezs-label small">Request Document</label>
                <input type="text" name="requirement_name" class="ezs-input" required placeholder="e.g. BIR Form 2303">
            </div>
            <div class="col-sm-4">
                <label class="ezs-label small">Deadline</label>
                <input type="date" name="deadline_date" class="ezs-input">
            </div>
            <div class="col-sm-2">
                <button type="submit" class="btn-ezs btn-ezs-primary w-100">Add</button>
            </div>
        </form>
    </div>

    <!-- Files -->
    <div class="ezs-card mb-3">
      <div class="ezs-card-header">
        <span class="ezs-card-title">Attached Files</span>
        <span class="text-muted small"><?= count($files) ?> file<?= count($files)!=1?'s':'' ?></span>
      </div>
      <?php if ($files): foreach ($files as $f): ?>
      <div class="d-flex align-items-center gap-3 p-2 border rounded mb-2">
        <i class="bi bi-file-earmark-text fs-4 text-muted"></i>
        <div class="flex-grow-1 min-w-0">
          <div class="small fw-semibold text-truncate"><?= sanitize($f['original_name']) ?></div>
          <div class="x-small text-muted"><?= formatBytes((int)$f['file_size']) ?>
            &bull; <?= date('M j, Y', strtotime($f['created_at'])) ?>
            &bull; <?= ucwords(str_replace('_',' ',$f['category'])) ?>
          </div>
        </div>
        <a href="<?= APP_URL ?>/uploads/documents/<?= htmlspecialchars($f['stored_name']) ?>"
           class="btn-ezs btn-ezs-outline" style="padding:.25rem .65rem;font-size:.75rem" download>
          <i class="bi bi-download"></i>
        </a>
      </div>
      <?php endforeach; else: ?>
      <p class="text-muted small text-center py-3 mb-0">No files attached.</p>
      <?php endif; ?>

      <div class="border-top mt-3 pt-3">
        <div class="small fw-semibold mb-2">Upload Admin Document</div>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="upload_file">
          
          <?php if (($request['service_type'] ?? '') === 'financial_statement'): ?>
          <div class="mb-3 p-3 rounded" style="background:#f0fdf4; border:1px solid #86efac;">
            <div class="fw-bold mb-2" style="color:#15803d"><i class="bi bi-shield-check me-1"></i> Auto Financial Scanner Active</div>
            <p class="small text-muted mb-1">Upload a <code>.xlsx</code> file — the system will automatically check:</p>
            <ul class="small text-muted mb-0" style="padding-left:1.2rem">
              <li>Total Assets = Total Liabilities &amp; Equity</li>
              <li>Previous Year Capital End = Current Year Capital Beginning</li>
              <li>Previous Year Cash End = Current Year Cash Beginning</li>
              <li>Trade Name matches client records</li>
              <li>Accounting Period is present</li>
            </ul>
          </div>
          <?php endif; ?>

          <div class="d-flex gap-2">
            <input type="file" name="admin_file" class="ezs-input" required accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png">
            <button class="btn-ezs btn-ezs-gold flex-shrink-0"><i class="bi bi-upload"></i> Upload</button>
          </div>
        </form>
      </div>
    </div>

  </div>

  <!-- Action panel -->
  <div class="col-lg-4">
    <div class="ezs-card">
      <div class="ezs-card-title mb-3">Admin Actions</div>

      <form method="POST" data-validate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        
        <div class="mb-3">
          <label class="ezs-label">Admin Notes</label>
          <textarea name="admin_notes" class="ezs-input" rows="3" placeholder="Internal notes…"><?= sanitize($request['admin_notes'] ?? '') ?></textarea>
        </div>

        <?php if ($request['status'] === 'pending'): ?>
        <button name="action" value="review" class="btn-ezs btn-ezs-primary w-100 justify-content-center mb-2">
          <i class="bi bi-eye"></i> Start Review
        </button>

        <?php elseif ($request['status'] === 'under_review'): ?>
        <button name="action" value="approve" class="btn-ezs btn-ezs-success w-100 justify-content-center mb-3">
          <i class="bi bi-check2-circle"></i> Approve Request
        </button>
        
        <div class="mb-3 p-3 border rounded bg-danger-subtle">
            <label class="ezs-label text-danger">Rejection Reason</label>
            <textarea name="rejection_reason" class="ezs-input mb-2" rows="2" placeholder="Required for rejection…"></textarea>
            <button name="action" value="reject" class="btn-ezs btn-ezs-danger w-100 justify-content-center">
                <i class="bi bi-x-circle"></i> Reject Request
            </button>
        </div>
        
        <?php elseif ($request['status'] === 'approved'): ?>
        <div class="mb-3 p-3 border rounded bg-light">
            <label class="ezs-label">Schedule Processing</label>
            <select name="processing_type" class="ezs-input mb-2">
                <option value="online_orus">Online (ORUS)</option>
                <option value="bir_visit">BIR Visit</option>
            </select>
            <input type="date" name="processing_date" class="ezs-input mb-2">
            <button name="action" value="process" class="btn-ezs btn-ezs-primary w-100 justify-content-center">
                <i class="bi bi-gear"></i> Start Processing
            </button>
        </div>
        
        <?php elseif ($request['status'] === 'processing'): ?>
        <button name="action" value="complete" class="btn-ezs btn-ezs-success w-100 justify-content-center mb-2">
          <i class="bi bi-patch-check"></i> Mark Completed
        </button>
        
        <?php elseif ($request['status'] === 'rejected'): ?>
        <div class="ezs-alert ezs-alert-danger mb-3">
            <div class="small fw-bold">Rejected</div>
            <div class="small"><?= sanitize($request['rejection_reason']) ?></div>
        </div>
        <div class="small text-muted mb-2">Waiting for client to resubmit.</div>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>