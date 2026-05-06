<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle  = 'Manage Appointments';
$activePage = 'appointments';

$msg = '';
$msgType = '';

// Handle status updates or deletions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    
    if ($action === 'update_status' && $id > 0) {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['pending', 'confirmed', 'cancelled'])) {
            db_execute("UPDATE appointments SET status = ? WHERE id = ?", 'si', [$status, $id]);
            $msg = "Appointment status updated to " . ucfirst($status) . ".";
            $msgType = "success";
            auditLog((int)$_SESSION['user_id'], 'update_appointment_status', 'appointments', $id, "Status changed to $status");
        }
    } elseif ($action === 'delete' && $id > 0) {
        db_execute("DELETE FROM appointments WHERE id = ?", 'i', [$id]);
        $msg = "Appointment deleted successfully.";
        $msgType = "success";
        auditLog((int)$_SESSION['user_id'], 'delete_appointment', 'appointments', $id);
    } elseif ($action === 'send_email' && $id > 0) {
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $recipient = db_query("SELECT email, name FROM appointments WHERE id = ?", 'i', [$id], true);
        
        if ($recipient && !empty($subject) && !empty($body)) {
            $to = $recipient['email'];
            $headers = "From: " . APP_NAME . " <no-reply@" . $_SERVER['HTTP_HOST'] . ">\r\n";
            $headers .= "Reply-To: no-reply@" . $_SERVER['HTTP_HOST'] . "\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            $emailSuccess = false;
            // Suppress warnings because mail() will throw a warning on XAMPP if unconfigured
            if (@mail($to, $subject, $body, $headers)) {
                $emailSuccess = true;
                $msg = "Email successfully sent to " . sanitize($recipient['name']) . ".";
            } else {
                // Fallback for local XAMPP environment: write email to a log file
                $logFile = __DIR__ . '/../uploads/emails.log';
                $logEntry = "========== EMAIL SENT AT " . date('Y-m-d H:i:s') . " ==========\n";
                $logEntry .= "To: $to\nSubject: $subject\n$headers\n\n$body\n\n";
                file_put_contents($logFile, $logEntry, FILE_APPEND);
                
                $emailSuccess = true;
                $msg = "Email logged locally (Server mail not configured). Check uploads/emails.log";
            }

            if ($emailSuccess) {
                $msgType = "success";
                auditLog((int)$_SESSION['user_id'], 'email_appointee', 'appointments', $id);
            }
        } else {
            $msg = "Email subject and message are required.";
            $msgType = "danger";
        }
    }
}

$statusFilter = trim($_GET['status'] ?? '');
$search       = trim($_GET['q'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 15;
$offset       = ($page - 1) * $perPage;

$where  = 'WHERE 1=1';
$types  = '';
$params = [];

if ($statusFilter) { 
    $where .= ' AND status=?'; 
    $types .= 's'; 
    $params[] = $statusFilter; 
}
if ($search) { 
    $where .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)'; 
    $types .= 'sss'; 
    $like="%$search%"; 
    $params=array_merge($params,[$like,$like,$like]); 
}

$total = db_query("SELECT COUNT(*) AS n FROM appointments $where", $types, $params, true)['n'] ?? 0;
$appointments = db_query(
    "SELECT * FROM appointments $where ORDER BY appt_date ASC, appt_time ASC LIMIT $perPage OFFSET $offset",
    $types, $params
);
$pages = ceil($total / $perPage);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-calendar-event me-2"></i>Appointments</h1>
    <p class="page-sub"><?= $total ?> appointment<?= $total!=1?'s':'' ?> total</p>
  </div>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<div class="d-flex gap-2 mb-4 overflow-auto pb-1">
  <a href="appointments.php" class="btn-ezs <?= !$statusFilter ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">All Appointments</a>
  <a href="appointments.php?status=pending" class="btn-ezs <?= $statusFilter==='pending' ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">Pending</a>
  <a href="appointments.php?status=confirmed" class="btn-ezs <?= $statusFilter==='confirmed' ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">Confirmed</a>
  <a href="appointments.php?status=cancelled" class="btn-ezs <?= $statusFilter==='cancelled' ? 'btn-ezs-primary' : 'btn-ezs-outline' ?> text-nowrap">Cancelled</a>
</div>

<form method="GET" class="row g-2 mb-3">
  <div class="col-sm-5">
    <input type="text" name="q" class="ezs-input" placeholder="Search name, email, or phone…" value="<?= sanitize($search) ?>">
  </div>
  <div class="col-sm-3">
    <select name="status" class="ezs-input">
      <option value="">All Statuses</option>
      <?php foreach(['pending','confirmed','cancelled'] as $s): ?>
      <option value="<?=$s?>" <?=$statusFilter===$s?'selected':''?>><?=ucfirst($s)?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn-ezs btn-ezs-primary"><i class="bi bi-search"></i> Filter</button>
    <a href="appointments.php" class="btn-ezs btn-ezs-outline ms-1">Reset</a>
  </div>
</form>

<div class="ezs-card p-0">
  <div class="table-responsive">
    <table class="ezs-table">
      <thead>
        <tr>
          <th>Date & Time</th>
          <th>Client Info</th>
          <th>Service</th>
          <th>Message</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if($appointments): foreach($appointments as $a): ?>
      <tr>
        <td class="small fw-semibold text-nowrap">
          <?= date('M j, Y', strtotime($a['appt_date'])) ?><br>
          <span class="text-muted fw-normal"><?= sanitize($a['appt_time']) ?></span>
        </td>
        <td>
          <div class="small fw-semibold"><?= sanitize($a['name']) ?></div>
          <div class="x-small text-muted"><a href="mailto:<?= sanitize($a['email']) ?>"><?= sanitize($a['email']) ?></a></div>
          <div class="x-small text-muted"><?= sanitize($a['phone']) ?></div>
        </td>
        <td class="small"><?= sanitize($a['service']) ?></td>
        <td class="small text-muted" style="max-width: 250px;">
            <?php if(!empty($a['message'])): ?>
                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none x-small" data-bs-toggle="modal" data-bs-target="#msgModal<?= $a['id'] ?>">View Message</button>
                <!-- Message Modal -->
                <div class="modal fade" id="msgModal<?= $a['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title">Message from <?= sanitize($a['name']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body text-wrap text-break">
                        <?= nl2br(sanitize($a['message'])) ?>
                      </div>
                    </div>
                  </div>
                </div>
            <?php else: ?>
                <em>No message</em>
            <?php endif; ?>
        </td>
        <td>
          <?php 
            $statusColors = [
                'pending' => 'bg-warning text-dark',
                'confirmed' => 'bg-success text-white',
                'cancelled' => 'bg-danger text-white'
            ];
            $colorClass = $statusColors[$a['status']] ?? 'bg-secondary text-white';
          ?>
          <span class="badge rounded-pill <?= $colorClass ?>"><?= ucfirst($a['status']) ?></span>
        </td>
        <td class="text-end text-nowrap">
            <!-- Email Button -->
            <button type="button" class="btn-ezs btn-ezs-outline" style="padding:.2rem .5rem;font-size:.7rem" data-bs-toggle="modal" data-bs-target="#emailModal<?= $a['id'] ?>" title="Email Appointee">
                <i class="bi bi-envelope"></i>
            </button>
            
            <!-- Email Modal -->
            <div class="modal fade text-start" id="emailModal<?= $a['id'] ?>" tabindex="-1">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="send_email">
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                    <div class="modal-header">
                      <h5 class="modal-title">Email <?= sanitize($a['name']) ?></h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-wrap">
                      <div class="mb-3">
                        <label class="ezs-label">To:</label>
                        <input type="text" class="ezs-input bg-light" value="<?= sanitize($a['email']) ?>" readonly>
                      </div>
                      <div class="mb-3">
                        <label class="ezs-label">Subject <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="ezs-input" required value="Regarding your appointment at <?= APP_NAME ?>">
                      </div>
                      <div class="mb-3">
                        <label class="ezs-label">Message <span class="text-danger">*</span></label>
                        <textarea name="body" class="ezs-input" rows="5" required>Hello <?= sanitize($a['name']) ?>,&#10;&#10;Regarding your appointment scheduled for <?= date('M j, Y', strtotime($a['appt_date'])) ?> at <?= sanitize($a['appt_time']) ?>...&#10;&#10;Thank you,&#10;<?= sanitize($user['name'] ?? 'Admin') ?>&#10;<?= APP_NAME ?></textarea>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn-ezs btn-ezs-primary"><i class="bi bi-send me-2"></i>Send Email</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <form method="POST" class="d-inline ms-1">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                
                <?php if($a['status'] !== 'confirmed'): ?>
                    <button type="submit" name="status" value="confirmed" class="btn-ezs btn-ezs-outline" style="padding:.2rem .5rem;font-size:.7rem" title="Confirm">
                        <i class="bi bi-check-lg text-success"></i>
                    </button>
                <?php endif; ?>
                
                <?php if($a['status'] !== 'cancelled'): ?>
                    <button type="submit" name="status" value="cancelled" class="btn-ezs btn-ezs-outline" style="padding:.2rem .5rem;font-size:.7rem" title="Cancel">
                        <i class="bi bi-x-lg text-danger"></i>
                    </button>
                <?php endif; ?>
                
                <?php if($a['status'] !== 'pending'): ?>
                    <button type="submit" name="status" value="pending" class="btn-ezs btn-ezs-outline" style="padding:.2rem .5rem;font-size:.7rem" title="Mark Pending">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                <?php endif; ?>
            </form>
            
            <form method="POST" class="d-inline ms-1" onsubmit="return confirm('Are you sure you want to delete this appointment? This cannot be undone.');">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <button type="submit" class="btn-ezs btn-ezs-outline" style="padding:.2rem .5rem;font-size:.7rem;color:var(--ezs-danger)" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </form>
        </td>
      </tr>
      <?php endforeach; else: ?>
      <tr><td colspan="6" class="text-center text-muted py-4">No appointments found.</td></tr>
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
