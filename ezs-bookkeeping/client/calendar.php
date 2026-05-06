<?php
// client/calendar.php — EZS Bookkeeping Services
require_once __DIR__ . '/../includes/auth.php';
requireClient();

$pageTitle  = 'My Calendar';
$activePage = 'calendar';
$user = currentUser();
$uid  = (int)($user['id'] ?? 0);
$cid  = (int)($user['client_id'] ?? 0);

$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
$month = max(1, min(12, $month));
$year  = max(2020, min(2099, $year));

$firstDay    = mktime(0,0,0,$month,1,$year);
$daysInMonth = (int)date('t', $firstDay);
$startWeekday= (int)date('w', $firstDay);

// Deadlines: assigned to this client OR global
$deadlines = $cid ? db_query(
    "SELECT d.*, sr.title AS req_title
     FROM deadlines d
     LEFT JOIN service_requests sr ON sr.id = d.request_id
     WHERE MONTH(d.due_date)=? AND YEAR(d.due_date)=?
       AND d.client_id=?
     ORDER BY d.due_date, d.due_time",
    'iii', [$month, $year, $cid]
) : [];

$byDay = [];
foreach ($deadlines as $d) {
    $day = (int)date('j', strtotime($d['due_date']));
    $byDay[$day][] = $d;
}

$upcoming = $cid ? db_query(
    "SELECT d.*, sr.title AS req_title
     FROM deadlines d
     LEFT JOIN service_requests sr ON sr.id = d.request_id
     WHERE d.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
       AND d.client_id=?
     ORDER BY d.due_date, d.due_time LIMIT 15",
    'i', [$cid]
) : [];

$prevMonth = $month-1; $prevYear = $year;
if ($prevMonth<1)  { $prevMonth=12; $prevYear--; }
$nextMonth = $month+1; $nextYear = $year;
if ($nextMonth>12) { $nextMonth=1; $nextYear++; }

$typeColors = [
    'deadline'=>['#b52b2b','#fdeaea'],
    'reminder'=>['#2e86de','#e8f4fd'],
    'meeting' =>['#1a7a4a','#e6f4ed'],
    'tax'     =>['#c9952a','#fdf3e0'],
    'other'   =>['#64748b','#f1f5f9'],
];

include __DIR__ . '/../includes/header.php';
?>

<style>
.cal-wrap     { background:#fff;border:1px solid var(--ezs-border);border-radius:14px;overflow:hidden; }
.cal-header   { background:var(--ezs-navy);color:#fff;padding:1rem 1.5rem;
                display:flex;align-items:center;justify-content:space-between; }
.cal-nav      { display:flex;align-items:center;gap:.75rem; }
.cal-nav a    { width:32px;height:32px;border-radius:8px;display:grid;place-items:center;
                background:rgba(255,255,255,0.12);color:#fff;text-decoration:none;transition:background .2s; }
.cal-nav a:hover { background:rgba(255,255,255,0.22); }
.cal-month    { font-size:1.15rem;font-weight:700; }
.cal-grid     { display:grid;grid-template-columns:repeat(7,1fr); }
.cal-dow      { text-align:center;padding:.55rem .25rem;font-size:.7rem;font-weight:700;
                letter-spacing:.8px;color:#64748b;background:#f8fafc;border-bottom:1px solid var(--ezs-border); }
.cal-cell     { min-height:90px;padding:.4rem .45rem;border-right:1px solid #f1f5f9;
                border-bottom:1px solid #f1f5f9;position:relative;transition:background .15s; }
.cal-cell:nth-child(7n) { border-right:none; }
.cal-cell:hover { background:#fafbff; }
.cal-cell.today { background:#eff6ff; }
.cal-cell.other { background:#fafafa; }
.cal-day-num  { font-size:.8rem;font-weight:700;color:#334155;margin-bottom:.3rem; }
.cal-cell.today .cal-day-num { color:#fff;width:22px;height:22px;background:var(--ezs-blue);
                                border-radius:50%;display:grid;place-items:center;font-size:.75rem; }
.cal-event    { font-size:.68rem;font-weight:600;padding:.18rem .4rem;border-radius:4px;
                margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
.cal-more     { font-size:.65rem;color:#94a3b8; }
.upcoming-item{ display:flex;align-items:flex-start;gap:.85rem;padding:.75rem;border-radius:10px;
                margin-bottom:.5rem;background:#f8fafc;border:1px solid var(--ezs-border);
                transition:transform .15s; }
.upcoming-item:hover { transform:translateX(3px); }
.upcoming-dot { width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:4px; }
</style>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
  <div>
    <h1 class="page-heading"><i class="bi bi-calendar3 me-2"></i>My Calendar</h1>
    <p class="page-sub">Your deadlines and upcoming important dates</p>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="cal-wrap">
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
      <div class="cal-grid">
        <?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
        <div class="cal-dow"><?=$d?></div>
        <?php endforeach; ?>
        <?php for($i=0;$i<$startWeekday;$i++): ?>
        <div class="cal-cell other"></div>
        <?php endfor; ?>
        <?php
        $today=$todayM=$todayY=null;
        $today=(int)date('j');$todayM=(int)date('n');$todayY=(int)date('Y');
        for($day=1;$day<=$daysInMonth;$day++):
          $isToday=($day===$today&&$month===$todayM&&$year===$todayY);
          $events=$byDay[$day]??[];
        ?>
        <div class="cal-cell <?=$isToday?'today':''?>">
          <div class="cal-day-num"><?=$day?></div>
          <?php foreach(array_slice($events,0,2) as $ev):
            [$fg,$bg]=$typeColors[$ev['type']]??['#64748b','#f1f5f9'];
          ?>
          <div class="cal-event" style="background:<?=$bg?>;color:<?=$fg?>"
               data-bs-toggle="tooltip" title="<?=sanitize($ev['title']).(($ev['due_time']?' at '.date('g:i A',strtotime($ev['due_time'])):''))?>">
            <?=sanitize($ev['title'])?>
          </div>
          <?php endforeach; ?>
          <?php if(count($events)>2): ?><div class="cal-more">+<?=count($events)-2?> more</div><?php endif; ?>
        </div>
        <?php endfor; ?>
        <?php $trailing=(7-( ($startWeekday+$daysInMonth)%7 ))%7;
        for($i=0;$i<$trailing;$i++): ?>
        <div class="cal-cell other"></div>
        <?php endfor; ?>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-2">
      <?php foreach($typeColors as $type=>[$fg,$bg]): ?>
      <span style="display:inline-flex;align-items:center;gap:.35rem;font-size:.72rem;font-weight:600;
                   padding:.2rem .6rem;border-radius:999px;background:<?=$bg?>;color:<?=$fg?>">
        <span style="width:7px;height:7px;border-radius:50%;background:<?=$fg?>"></span>
        <?=ucfirst($type)?>
      </span>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="ezs-card">
      <div class="ezs-card-header">
        <span class="ezs-card-title"><i class="bi bi-clock me-2"></i>Upcoming (30 days)</span>
        <span class="badge rounded-pill" style="background:var(--ezs-blue-soft);color:var(--ezs-blue)"><?=count($upcoming)?></span>
      </div>
      <?php if($upcoming): foreach($upcoming as $ev):
        [$fg,$bg]=$typeColors[$ev['type']]??['#64748b','#f1f5f9'];
        $daysLeft=(int)ceil((strtotime($ev['due_date'])-strtotime('today'))/86400);
      ?>
      <div class="upcoming-item">
        <div class="upcoming-dot" style="background:<?=$fg?>"></div>
        <div class="flex-grow-1 min-w-0">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:<?=$fg?>">
            <?=date('M j',strtotime($ev['due_date']))?>
            <?=$ev['due_time']?' · '.date('g:i A',strtotime($ev['due_time'])):''?>
            <span class="ms-1 fw-normal" style="color:#94a3b8;font-size:.65rem">
              <?=$daysLeft===0?'Today':($daysLeft===1?'Tomorrow':"in $daysLeft days")?>
            </span>
          </div>
          <div class="small fw-semibold text-truncate mt-1"><?=sanitize($ev['title'])?></div>
          <?php if($ev['req_title']): ?>
          <div class="x-small text-muted">Re: <?=sanitize($ev['req_title'])?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p class="text-muted small text-center py-3 mb-0">No upcoming deadlines.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el=>new bootstrap.Tooltip(el,{placement:'top'}));
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>