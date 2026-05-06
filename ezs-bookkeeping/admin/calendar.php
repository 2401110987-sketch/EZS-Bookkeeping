<?php
// admin/calendar.php — EZS Bookkeeping Services
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle  = 'Calendar & Deadlines';
$activePage = 'calendar';
$msg = ''; $msgType = '';

// ── Handle POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title    = sanitize(trim($_POST['title']       ?? ''));
        $dueDate  = trim($_POST['due_date']  ?? '');
        $dueTime  = trim($_POST['due_time']  ?? '') ?: null;
        $type     = trim($_POST['type']      ?? 'deadline');
        $priority = trim($_POST['priority']  ?? 'normal');
        $clientId = (int)($_POST['client_id'] ?? 0) ?: null;
        $reqId    = (int)($_POST['request_id'] ?? 0) ?: null;
        $desc     = sanitize(trim($_POST['description'] ?? ''));

        if (!$title || !$dueDate) {
            $msg = 'Title and due date are required.'; $msgType = 'danger';
        } else {
            db_execute(
                "INSERT INTO deadlines (request_id, created_by, client_id, title, description,
                  due_date, due_time, type, priority)
                 VALUES (?,?,?,?,?,?,?,?,?)",
                'isissssss',
                [$reqId, $_SESSION['user_name'], $clientId, $title, $desc,
                 $dueDate, $dueTime, $type, $priority]
            );
            // Notify client if assigned
            if ($clientId) {
                $cu = db_query("SELECT user_id FROM clients WHERE id=?", 'i', [$clientId], true);
                if ($cu) createNotification((int)$cu['user_id'],
                    "New Deadline: $title",
                    "A deadline has been set for " . date('M j, Y', strtotime($dueDate)),
                    'warning', APP_URL . '/client/calendar.php');
            }
            $msg = 'Deadline added.'; $msgType = 'success';
        }
    }

    if ($action === 'delete') {
        db_execute("DELETE FROM deadlines WHERE id=?", 'i', [(int)$_POST['deadline_id']]);
        $msg = 'Deadline deleted.'; $msgType = 'success';
    }
}

// ── Fetch data ────────────────────────────────────────────────
$month    = (int)($_GET['month'] ?? date('n'));
$year     = (int)($_GET['year']  ?? date('Y'));
$month    = max(1, min(12, $month));
$year     = max(2020, min(2099, $year));

$firstDay = mktime(0,0,0,$month,1,$year);
$daysInMonth  = (int)date('t', $firstDay);
$startWeekday = (int)date('w', $firstDay); // 0=Sun

// All deadlines for this month
$deadlines = db_query(
    "SELECT d.*, d.created_by AS creator_name, c.id AS cid,
            uc.name AS client_name, sr.title AS req_title
     FROM deadlines d
     LEFT JOIN clients c  ON c.id  = d.client_id
     LEFT JOIN users uc   ON uc.id = c.user_id
     LEFT JOIN service_requests sr ON sr.id = d.request_id
     WHERE MONTH(d.due_date)=? AND YEAR(d.due_date)=?
     ORDER BY d.due_date, d.due_time",
    'ii', [$month, $year]
);

// Group by day
$byDay = [];
foreach ($deadlines as $d) {
    $day = (int)date('j', strtotime($d['due_date']));
    $byDay[$day][] = $d;
}

// Upcoming deadlines (next 30 days)
$upcoming = db_query(
    "SELECT d.*, uc.name AS client_name, sr.title AS req_title
     FROM deadlines d
     LEFT JOIN clients c  ON c.id  = d.client_id
     LEFT JOIN users uc   ON uc.id = c.user_id
     LEFT JOIN service_requests sr ON sr.id = d.request_id
     WHERE d.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
     ORDER BY d.due_date, d.due_time
     LIMIT 20"
);

// Clients for dropdown
$clients  = db_query("SELECT c.id, u.name, c.company FROM clients c JOIN users u ON u.id=c.user_id ORDER BY u.name");
$requests = db_query("SELECT id, title FROM service_requests WHERE status NOT IN ('completed','rejected') ORDER BY title");

$prevMonth = $month - 1; $prevYear = $year;
if ($prevMonth < 1)  { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1; $nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1;  $nextYear++; }

$typeColors = [
    'deadline' => ['#b52b2b','#fdeaea'],
    'reminder' => ['#2e86de','#e8f4fd'],
    'meeting'  => ['#1a7a4a','#e6f4ed'],
    'tax'      => ['#c9952a','#fdf3e0'],
    'other'    => ['#64748b','#f1f5f9'],
];

include __DIR__ . '/../includes/header.php';
?>

<style>
.cal-wrap     { background:#fff; border:1px solid var(--ezs-border); border-radius:14px; overflow:hidden; }
.cal-header   { background:var(--ezs-navy); color:#fff; padding:1rem 1.5rem;
                display:flex; align-items:center; justify-content:space-between; }
.cal-nav      { display:flex; align-items:center; gap:.75rem; }
.cal-nav a    { width:32px;height:32px;border-radius:8px;display:grid;place-items:center;
                background:rgba(255,255,255,0.12);color:#fff;text-decoration:none;
                transition:background .2s; }
.cal-nav a:hover { background:rgba(255,255,255,0.22); }
.cal-month    { font-size:1.15rem;font-weight:700;letter-spacing:.3px; }
.cal-grid     { display:grid; grid-template-columns:repeat(7,1fr); }
.cal-dow      { text-align:center;padding:.55rem .25rem;font-size:.7rem;font-weight:700;
                letter-spacing:.8px;color:#64748b;background:#f8fafc;
                border-bottom:1px solid var(--ezs-border); }
.cal-cell     { min-height:90px;padding:.4rem .45rem;border-right:1px solid #f1f5f9;
                border-bottom:1px solid #f1f5f9;vertical-align:top;position:relative;
                transition:background .15s; }
.cal-cell:nth-child(7n) { border-right:none; }
.cal-cell:hover { background:#fafbff; }
.cal-cell.today   { background:#eff6ff; }
.cal-cell.other   { background:#fafafa; }
.cal-day-num { font-size:.8rem;font-weight:700;color:#334155;margin-bottom:.3rem; }
.cal-cell.today .cal-day-num { color:var(--ezs-blue);
  width:22px;height:22px;background:var(--ezs-blue);color:#fff;
  border-radius:50%;display:grid;place-items:center;font-size:.75rem; }
.cal-event { font-size:.68rem;font-weight:600;padding:.18rem .4rem;border-radius:4px;
             margin-bottom:2px;cursor:pointer;white-space:nowrap;overflow:hidden;
             text-overflow:ellipsis;transition:opacity .15s; }
.cal-event:hover { opacity:.82; }
.cal-more  { font-size:.65rem;color:#94a3b8;padding:.1rem .3rem;cursor:pointer; }

/* Upcoming list */
.upcoming-item { display:flex;align-items:flex-start;gap:.85rem;
                 padding:.75rem;border-radius:10px;margin-bottom:.5rem;
                 background:#f8fafc;border:1px solid var(--ezs-border);
                 transition:transform .15s,box-shadow .15s; }
.upcoming-item:hover { transform:translateX(3px);box-shadow:0 2px 10px rgba(46,134,222,0.1); }
.upcoming-dot  { width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:4px; }
.upcoming-date { font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px; }

/* Responsive */
@media(max-width:768px){ .cal-cell{ min-height:60px; } }
</style>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-calendar3 me-2"></i>Calendar & Deadlines</h1>
    <p class="page-sub">Track all deadlines, reminders, and important dates</p>
  </div>
  <button class="btn-ezs btn-ezs-primary" data-bs-toggle="modal" data-bs-target="#addModal">
    <i class="bi bi-plus-lg"></i> Add Deadline
  </button>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>" data-autodismiss>
  <i class="bi bi-<?= $msgType==='success'?'check-circle':'exclamation-triangle'?>"></i>
  <?= sanitize($msg) ?>
</div>
<?php endif; ?>

<div class="row g-3">
  <!-- Calendar -->
  <div class="col-lg-8">
    <div class="cal-wrap">
      <!-- Header -->
      <div class="cal-header">
        <div class="cal-nav">
          <a href="?month=<?=$prevMonth?>&year=<?=$prevYear?>"><i class="bi bi-chevron-left"></i></a>
          <span class="cal-month"><?= date('F Y', $firstDay) ?></span>
          <a href="?month=<?=$nextMonth?>&year=<?=$nextYear?>"><i class="bi bi-chevron-right"></i></a>
        </div>
        <a href="?month=<?=date('n')?>&year=<?=date('Y')?>"
           class="btn-ezs btn-ezs-outline" style="color:#fff;border-color:rgba(255,255,255,0.3);padding:.3rem .85rem;font-size:.8rem">
          Today
        </a>
      </div>

      <!-- Days of week -->
      <div class="cal-grid">
        <?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
        <div class="cal-dow"><?= $d ?></div>
        <?php endforeach; ?>

        <!-- Empty cells before 1st -->
        <?php for($i=0;$i<$startWeekday;$i++): ?>
        <div class="cal-cell other"></div>
        <?php endfor; ?>

        <!-- Day cells -->
        <?php
        $today = (int)date('j');
        $todayMonth = (int)date('n');
        $todayYear  = (int)date('Y');
        for($day=1;$day<=$daysInMonth;$day++):
            $isToday = ($day===$today && $month===$todayMonth && $year===$todayYear);
            $events  = $byDay[$day] ?? [];
            $maxShow = 2;
        ?>
        <div class="cal-cell <?= $isToday?'today':'' ?>">
          <div class="cal-day-num"><?= $day ?></div>
          <?php foreach(array_slice($events,0,$maxShow) as $ev):
            [$fg,$bg] = $typeColors[$ev['type']] ?? ['#64748b','#f1f5f9'];
          ?>
          <div class="cal-event" style="background:<?=$bg?>;color:<?=$fg?>"
               data-bs-toggle="tooltip" title="<?=sanitize($ev['title']).(($ev['due_time']?' at '.date('g:i A',strtotime($ev['due_time'])):'')).' — '.($ev['client_name']??'All clients')?>">
            <?= sanitize($ev['title']) ?>
          </div>
          <?php endforeach; ?>
          <?php if(count($events)>$maxShow): ?>
          <div class="cal-more">+<?=count($events)-$maxShow?> more</div>
          <?php endif; ?>
        </div>
        <?php endfor; ?>

        <!-- Empty trailing cells -->
        <?php
        $total = $startWeekday + $daysInMonth;
        $trailing = (7 - ($total % 7)) % 7;
        for($i=0;$i<$trailing;$i++): ?>
        <div class="cal-cell other"></div>
        <?php endfor; ?>
      </div>
    </div>

    <!-- Legend -->
    <div class="d-flex flex-wrap gap-2 mt-2">
      <?php foreach($typeColors as $type=>[$fg,$bg]): ?>
      <span style="display:inline-flex;align-items:center;gap:.35rem;font-size:.72rem;font-weight:600;
                   padding:.2rem .6rem;border-radius:999px;background:<?=$bg?>;color:<?=$fg?>">
        <span style="width:7px;height:7px;border-radius:50%;background:<?=$fg?>"></span>
        <?= ucfirst($type) ?>
      </span>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Upcoming sidebar -->
  <div class="col-lg-4">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title"><i class="bi bi-clock me-2"></i>Upcoming (30 days)</span>
        <span class="badge rounded-pill" style="background:var(--ezs-blue-soft);color:var(--ezs-blue)">
          <?= count($upcoming) ?>
        </span>
      </div>
      <?php if($upcoming): foreach($upcoming as $ev):
        [$fg,$bg] = $typeColors[$ev['type']] ?? ['#64748b','#f1f5f9'];
        $daysLeft = (int)ceil((strtotime($ev['due_date']) - strtotime('today')) / 86400);
      ?>
      <div class="upcoming-item">
        <div class="upcoming-dot" style="background:<?=$fg?>"></div>
        <div class="flex-grow-1 min-w-0">
          <div class="upcoming-date" style="color:<?=$fg?>">
            <?= date('M j', strtotime($ev['due_date'])) ?>
            <?= $ev['due_time'] ? ' · '.date('g:i A',strtotime($ev['due_time'])) : '' ?>
            <span class="ms-1 fw-normal" style="color:#94a3b8;font-size:.65rem">
              <?= $daysLeft===0 ? 'Today' : ($daysLeft===1 ? 'Tomorrow' : "in $daysLeft days") ?>
            </span>
          </div>
          <div class="small fw-semibold text-truncate mt-1"><?= sanitize($ev['title']) ?></div>
          <?php if($ev['client_name']): ?>
          <div class="x-small text-muted"><?= sanitize($ev['client_name']) ?></div>
          <?php endif; ?>
        </div>
        <form method="POST" class="flex-shrink-0">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="deadline_id" value="<?= $ev['id'] ?>">
          <button class="btn-ezs btn-ezs-danger" style="padding:.2rem .5rem;font-size:.7rem"
                  onclick="return confirm('Delete this deadline?')">
            <i class="bi bi-trash"></i>
          </button>
        </form>
      </div>
      <?php endforeach; else: ?>
      <p class="text-muted small text-center py-3 mb-0">No upcoming deadlines.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Add Deadline Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <form method="POST" data-validate>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="add">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" style="color:var(--ezs-navy)">
          <i class="bi bi-calendar-plus me-2"></i>Add Deadline / Event
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3">
        <div class="col-12">
          <label class="ezs-label">Title <span class="text-danger">*</span></label>
          <input type="text" name="title" class="ezs-input" placeholder="e.g. Submit Q1 Tax Return" required>
        </div>
        <div class="col-sm-4">
          <label class="ezs-label">Due Date <span class="text-danger">*</span></label>
          <input type="date" name="due_date" class="ezs-input" required min="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-sm-4">
          <label class="ezs-label">Time <span class="text-muted small">(optional)</span></label>
          <input type="time" name="due_time" class="ezs-input">
        </div>
        <div class="col-sm-4">
          <label class="ezs-label">Priority</label>
          <select name="priority" class="ezs-input">
            <option value="low">Low</option>
            <option value="normal" selected>Normal</option>
            <option value="high">High</option>
            <option value="urgent">Urgent</option>
          </select>
        </div>
        <div class="col-sm-6">
          <label class="ezs-label">Type</label>
          <select name="type" class="ezs-input">
            <option value="deadline">Deadline</option>
            <option value="reminder">Reminder</option>
            <option value="meeting">Meeting</option>
            <option value="tax">Tax</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="col-sm-6">
          <label class="ezs-label">Assign to Client</label>
          <select name="client_id" class="ezs-input">
            <option value="">— All clients (global) —</option>
            <?php foreach($clients as $c): ?>
            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?><?= $c['company']?' — '.sanitize($c['company']):'' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-6">
          <label class="ezs-label">Link to Request</label>
          <select name="request_id" class="ezs-input">
            <option value="">— None —</option>
            <?php foreach($requests as $r): ?>
            <option value="<?= $r['id'] ?>">#<?= $r['id'] ?> — <?= sanitize($r['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-6 d-flex align-items-end">
        </div>
        <div class="col-12">
          <label class="ezs-label">Description</label>
          <textarea name="description" class="ezs-input" rows="2" maxlength="500" placeholder="Additional details…"></textarea>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn-ezs btn-ezs-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-ezs btn-ezs-primary"><i class="bi bi-check-lg"></i> Save Deadline</button>
      </div>
    </form>
  </div></div>
</div>

<script>
// Enable Bootstrap tooltips
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
  new bootstrap.Tooltip(el, { placement: 'top' });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>