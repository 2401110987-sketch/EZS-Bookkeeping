<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireClient();
$user = currentUser();
$pageTitle = 'View Request'; $activePage = 'requests';
$cid = (int)($user['client_id'] ?? 0);
$id  = (int)($_GET['id'] ?? 0);
$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['req_id'])) {
    $reqId = (int)$_POST['req_id'];
    if (isset($_FILES['requirement_file']) && $_FILES['requirement_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = handleUpload($_FILES['requirement_file'], $user['id'], $id, 'requirement');
        if ($uploadResult['success']) {
            db_execute("UPDATE requirements SET status='submitted', file_id=? WHERE id=?", 'ii', [$uploadResult['file_id'], $reqId]);
            $msg = "Requirement uploaded successfully."; $msgType = "success";
        } else {
            $msg = $uploadResult['message']; $msgType = "danger";
        }
    }
}

$request = db_query("SELECT sr.*, s.system_key as service_type, s.name as service_name FROM service_requests sr LEFT JOIN services s ON sr.service_id = s.id WHERE sr.id=? AND sr.client_id=?", 'ii', [$id, $cid], true);
if (!$request) { header('Location: my_requests.php'); exit; }
$files = db_query("SELECT * FROM files WHERE request_id=? ORDER BY created_at DESC", 'i', [$id]);
$requirements = db_query("SELECT * FROM requirements WHERE request_id=?", 'i', [$id]);

include __DIR__ . '/../includes/header.php';
?>

<a href="my_requests.php" class="btn-ezs btn-ezs-outline mb-3"><i class="bi bi-arrow-left"></i> Back to Requests</a>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
    <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-1">
    <h1 class="page-heading mb-0"><?=sanitize($request['title'])?></h1>
    <?php if ($request['status'] === 'rejected'): ?>
        <a href="edit_request.php?id=<?= $id ?>" class="btn-ezs btn-ezs-primary"><i class="bi bi-pencil me-2"></i>Edit & Resubmit</a>
    <?php endif; ?>
</div>
<p class="page-sub mb-4">Request #<?=$id?></p>

<?php if ($request['status'] === 'rejected'): ?>
<div class="ezs-alert ezs-alert-danger mb-3">
    <h5 class="fw-bold"><i class="bi bi-x-circle-fill me-2"></i>Request Rejected</h5>
    <p class="mb-0"><strong>Reason:</strong> <?= nl2br(sanitize($request['rejection_reason'] ?? 'No reason provided.')) ?></p>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        
        <!-- Timeline Tracker -->
        <div class="ezs-card mb-3 p-3">
            <div class="d-flex justify-content-between align-items-center position-relative">
                <div style="position:absolute; top:12px; left:10%; right:10%; height:3px; background:#e2e8f0; z-index:0;"></div>
                <?php
                    $steps = ['pending' => 'Submitted', 'under_review' => 'Under Review', 'processing' => 'Processing', 'completed' => 'Completed'];
                    $currentStatus = $request['status'];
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
                <span class="status-badge status-<?=$request['status']?>"><?=ucwords(str_replace('_',' ',$request['status']))?></span>
            </div>
            <?php 
            $details = [];
            if (($request['service_type'] ?? '') === 'other') {
                $details = db_query("SELECT * FROM other_service_details WHERE request_id=?", 'i', [$id], true) ?: [];
            }
            ?>
            <table class="table table-sm mb-0">
                <tr><th class="text-muted small w-35">Service</th><td>
                    <?=ucwords(str_replace('_',' ',$request['service_type'] ?? 'other'))?>
                    <?php if (($request['service_type'] ?? '') === 'other' && !empty($details['custom_service_name'])): ?>
                        <br><span class="small text-muted"><?= sanitize($details['custom_service_name']) ?></span>
                    <?php endif; ?>
                </td></tr>
                <tr><th class="text-muted small">Priority</th><td><span class="status-badge priority-<?=$request['priority']?>"><?=ucfirst($request['priority'])?></span></td></tr>
                <tr><th class="text-muted small">Processing Date</th><td><?=$request['processing_date']?date('F j, Y',strtotime($request['processing_date'])):'—'?></td></tr>
                <tr><th class="text-muted small">Processing Type</th><td><?=$request['processing_type'] ? ucwords(str_replace('_',' ',$request['processing_type'])) : '—'?></td></tr>
                <tr><th class="text-muted small">Due Date</th><td><?=$request['due_date']?date('F j, Y',strtotime($request['due_date'])):'—'?></td></tr>
                <tr><th class="text-muted small">Submitted</th><td><?=date('F j, Y g:i A',strtotime($request['created_at']))?></td></tr>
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




            <?php if($request['description']): ?><div class="mt-3 p-3 rounded" style="background:var(--ezs-gray)"><div class="small fw-semibold mb-1">Description</div><p class="small mb-0"><?=nl2br(sanitize($request['description']))?></p></div><?php endif; ?>
            <?php if($request['admin_notes']): ?><div class="mt-3 p-3 rounded ezs-alert ezs-alert-success"><div class="small fw-semibold mb-1"><i class="bi bi-chat-left-text me-1"></i>Admin Response</div><p class="small mb-0"><?=nl2br(sanitize($request['admin_notes']))?></p></div><?php endif; ?>
        </div>
        
    </div>

    <div class="col-lg-4">
        <!-- Missing Requirements -->
        <?php if ($requirements): ?>
        <div class="ezs-card mb-3" style="border-left:4px solid var(--ezs-gold)">
            <div class="ezs-card-header">
                <span class="ezs-card-title">Missing Requirements</span>
            </div>
            <?php foreach($requirements as $req): ?>
            <div class="p-2 border rounded mb-2 <?= $req['status']==='rejected'?'bg-danger-subtle':'' ?>">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div class="small fw-bold"><?= sanitize($req['requirement_name']) ?></div>
                    <span class="badge bg-<?= $req['status']==='approved'?'success':($req['status']==='submitted'?'info':($req['status']==='rejected'?'danger':'warning')) ?>"><?= ucfirst($req['status']) ?></span>
                </div>
                <?php if ($req['deadline_date']): ?>
                <div class="x-small text-muted mb-2"><i class="bi bi-calendar me-1"></i>Due: <?= date('M j, Y', strtotime($req['deadline_date'])) ?></div>
                <?php endif; ?>

                <?php if ($req['status'] === 'pending' || $req['status'] === 'rejected'): ?>
                <form method="POST" enctype="multipart/form-data" class="mt-2 d-flex gap-2">
                    <input type="hidden" name="req_id" value="<?= $req['id'] ?>">
                    <input type="file" name="requirement_file" class="form-control form-control-sm" required>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-upload"></i></button>
                </form>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Files -->
        <div class="ezs-card">
            <div class="ezs-card-header"><span class="ezs-card-title">Files</span><span class="text-muted small"><?=count($files)?></span></div>
            <?php if($files): foreach($files as $f): ?>
            <div class="d-flex align-items-center gap-2 p-2 border-bottom">
                <i class="bi bi-file-earmark fs-4 text-muted"></i>
                <div class="flex-grow-1 min-w-0">
                    <div class="small fw-semibold text-truncate"><?=sanitize($f['original_name'])?></div>
                    <div class="x-small text-muted"><?=formatBytes((int)$f['file_size'])?> &bull; <?=ucwords(str_replace('_',' ',$f['category']))?></div>
                </div>
                <a href="<?=APP_URL?>/uploads/documents/<?=htmlspecialchars($f['stored_name'])?>" class="btn-ezs btn-ezs-outline" style="padding:.2rem .4rem;font-size:.75rem" download><i class="bi bi-download"></i></a>
            </div>
            <?php endforeach; else: ?><p class="text-muted small text-center py-2">No files attached.</p><?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>