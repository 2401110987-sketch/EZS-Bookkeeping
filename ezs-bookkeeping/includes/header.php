<?php
// includes/header.php — EZS Bookkeeping Services
// Usage: include after requireLogin() / requireAdmin() / requireClient()
// Expects: $pageTitle (string), $activePage (string)

$user          = currentUser();
$unreadCount   = $user ? countUnread((int)$user['id']) : 0;
// Use role from session — reliable on all server configs
$isAdminPage   = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
$dashboardUrl  = $isAdminPage
    ? APP_URL . '/admin/dashboard.php'
    : APP_URL . '/client/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
<link rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<!-- ── Top Navigation ──────────────────────────────────────── -->
<nav class="navbar navbar-expand-lg ezs-navbar">
  <div class="container-fluid px-4">

    <!-- Mobile Sidebar Toggle -->
    <button class="btn btn-link d-lg-none me-2 p-0 text-dark" id="sidebarToggle" type="button" style="text-decoration:none;">
      <i class="bi bi-list fs-3" style="color:var(--ezs-navy)"></i>
    </button>

    <!-- Brand -->
    <a class="navbar-brand d-flex align-items-center" href="<?= $dashboardUrl ?>">
      <img src="<?= APP_URL ?>/assets/img/ezs_logo.png" alt="EZS Bookkeeping" class="brand-logo">
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
            data-bs-target="#mainNav">
      <i class="bi bi-list fs-4" style="color:var(--ezs-navy)"></i>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <!-- Desktop spacer -->
      <div class="ms-auto"></div>

      <!-- Notifications -->
      <div class="nav-item dropdown me-2">
        <a href="#" class="nav-link position-relative px-2" data-bs-toggle="dropdown">
          <i class="bi bi-bell fs-5" style="color:#475569"></i>
          <?php if ($unreadCount > 0): ?>
          <span class="badge bg-danger position-absolute top-0 start-75 translate-middle
                        rounded-pill" style="font-size:.65rem">
            <?= $unreadCount > 9 ? '9+' : $unreadCount ?>
          </span>
          <?php endif; ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end notif-dropdown shadow-sm" style="min-width:320px">
          <li class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-semibold small">Notifications</span>
            <?php if ($unreadCount > 0): ?>
            <a href="<?= APP_URL ?>/<?= $isAdminPage ? 'admin' : 'client' ?>/notifications.php?mark_all=1"
               class="small text-muted text-decoration-none">Mark all read</a>
            <?php endif; ?>
          </li>
          <?php
          $notifs = db_query(
              "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5",
              'i', [(int)$user['id']]
          );
          if ($notifs):
            foreach ($notifs as $n): ?>
          <li>
            <a href="<?= APP_URL ?>/<?= $isAdminPage ? 'admin' : 'client' ?>/notifications.php"
               class="dropdown-item py-2 <?= $n['is_read'] ? '' : 'bg-light' ?>">
              <div class="d-flex gap-2 align-items-start">
                <i class="bi bi-circle-fill mt-1"
                   style="font-size:.45rem;color:var(--notif-<?= $n['status'] ?? 'info' ?>)"></i>
                <div>
                  <div class="small fw-semibold"><?= sanitize($n['title']) ?></div>
                  <div class="small text-muted text-truncate" style="max-width:240px">
                    <?= sanitize($n['message']) ?>
                  </div>
                  <div class="x-small text-muted mt-1">
                    <?= date('M j, g:i A', strtotime($n['created_at'])) ?>
                  </div>
                </div>
              </div>
            </a>
          </li>
          <?php endforeach; else: ?>
          <li><p class="text-center text-muted small py-3 mb-0">No notifications</p></li>
          <?php endif; ?>
          <li class="border-top">
            <a href="<?= APP_URL ?>/<?= $isAdminPage ? 'admin' : 'client' ?>/notifications.php"
               class="dropdown-item text-center small py-2 text-primary">View all</a>
          </li>
        </ul>
      </div>

      <!-- User menu -->
      <div class="nav-item dropdown">
        <a href="#" class="nav-link d-flex align-items-center gap-2 px-2"
           data-bs-toggle="dropdown">
          <div class="user-avatar">
            <?= strtoupper(substr($user['name'], 0, 2)) ?>
          </div>
          <span class="d-none d-lg-inline small fw-semibold" style="color:#1e293b">
            <?= sanitize($user['name']) ?>
          </span>
          <i class="bi bi-chevron-down small d-none d-lg-inline" style="color:#94a3b8"></i>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
          <li>
            <div class="px-3 py-2 border-bottom">
              <div class="small fw-semibold"><?= sanitize($user['name']) ?></div>
              <div class="x-small text-muted"><?= sanitize($user['email']) ?></div>
              <span class="badge mt-1"
                style="background:var(--ezs-<?= $user['role'] === 'admin' ? 'gold' : 'blue' ?>-soft);
                       color:var(--ezs-<?= $user['role'] === 'admin' ? 'gold' : 'blue' ?>)">
                <?= ucfirst($user['role']) ?>
              </span>
            </div>
          </li>
          <li>
            <a class="dropdown-item" href="<?= APP_URL ?>/<?= $isAdminPage ? 'admin' : 'client' ?>/profile.php">
              <i class="bi bi-person me-2"></i>My Profile
            </a>
          </li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout.php">
              <i class="bi bi-box-arrow-right me-2"></i>Logout
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</nav>

<!-- ── Sidebar + Content wrapper ──────────────────────────── -->
<div class="d-flex" id="page-wrapper">
  <!-- Sidebar -->
  <nav id="sidebar" class="ezs-sidebar d-flex flex-column">
    <div class="sidebar-inner flex-grow-1 overflow-auto">
      <?php if ($isAdminPage): ?>
      <!-- Admin Nav -->
      <p class="sidebar-label">MAIN</p>
      <a href="<?= APP_URL ?>/admin/dashboard.php"
         class="sidebar-link <?= ($activePage??'')==='dashboard' ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
      </a>
      <a href="<?= APP_URL ?>/admin/clients.php"
         class="sidebar-link <?= ($activePage??'')==='clients' ? 'active' : '' ?>">
        <i class="bi bi-people"></i><span>Clients</span>
      </a>
      <a href="<?= APP_URL ?>/admin/requests.php"
         class="sidebar-link <?= ($activePage??'')==='requests' ? 'active' : '' ?>">
        <i class="bi bi-inbox"></i><span>Requests</span>
      </a>
      <a href="<?= APP_URL ?>/admin/appointments.php"
         class="sidebar-link <?= ($activePage??'')==='appointments' ? 'active' : '' ?>">
        <i class="bi bi-calendar-event"></i><span>Appointments</span>
      </a>
      <a href="<?= APP_URL ?>/admin/files.php"
         class="sidebar-link <?= ($activePage??'')==='files' ? 'active' : '' ?>">
        <i class="bi bi-folder2-open"></i><span>Files</span>
      </a>
      <p class="sidebar-label mt-3">REPORTS</p>
      <a href="<?= APP_URL ?>/admin/reports.php"
         class="sidebar-link <?= ($activePage??'')==='reports' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line"></i><span>Reports</span>
      </a>
      <p class="sidebar-label mt-3">TOOLS</p>
      <a href="<?= APP_URL ?>/admin/calendar.php"
         class="sidebar-link <?= ($activePage??'')==='calendar' ? 'active' : '' ?>">
        <i class="bi bi-calendar3"></i><span>Calendar</span>
      </a>
      <a href="<?= APP_URL ?>/admin/messages.php"
         class="sidebar-link <?= ($activePage??'')==='chat' ? 'active' : '' ?>">
        <i class="bi bi-chat-dots"></i><span>Messages</span>
      </a>
      <p class="sidebar-label mt-3">SYSTEM</p>
      <a href="<?= APP_URL ?>/admin/notifications.php"
         class="sidebar-link <?= ($activePage??'')==='notifications' ? 'active' : '' ?>">
        <i class="bi bi-bell"></i><span>Notifications</span>
        <?php if ($unreadCount > 0): ?>
        <span class="ms-auto badge bg-danger rounded-pill" style="font-size:.65rem">
          <?= $unreadCount ?>
        </span>
        <?php endif; ?>
      </a>
      <a href="<?= APP_URL ?>/admin/audit.php"
         class="sidebar-link <?= ($activePage??'')==='audit' ? 'active' : '' ?>">
        <i class="bi bi-shield-check"></i><span>Audit Log</span>
      </a>
      <?php else: ?>
      <!-- Client Nav -->
      <p class="sidebar-label">MENU</p>
      <a href="<?= APP_URL ?>/client/dashboard.php"
         class="sidebar-link <?= ($activePage??'')==='dashboard' ? 'active' : '' ?>">
        <i class="bi bi-house"></i><span>Dashboard</span>
      </a>
      <a href="<?= APP_URL ?>/client/submit_request.php"
         class="sidebar-link <?= ($activePage??'')==='submit' ? 'active' : '' ?>">
        <i class="bi bi-plus-circle"></i><span>New Request</span>
      </a>
      <a href="<?= APP_URL ?>/client/my_requests.php"
         class="sidebar-link <?= ($activePage??'')==='requests' ? 'active' : '' ?>">
        <i class="bi bi-list-check"></i><span>My Requests</span>
      </a>
      <a href="<?= APP_URL ?>/client/upload.php"
         class="sidebar-link <?= ($activePage??'')==='upload' ? 'active' : '' ?>">
        <i class="bi bi-cloud-upload"></i><span>Upload Document</span>
      </a>
      <a href="<?= APP_URL ?>/client/my_files.php"
         class="sidebar-link <?= ($activePage??'')==='files' ? 'active' : '' ?>">
        <i class="bi bi-folder2"></i><span>My Files</span>
      </a>
      <a href="<?= APP_URL ?>/client/notifications.php"
         class="sidebar-link <?= ($activePage??'')==='notifications' ? 'active' : '' ?>">
        <i class="bi bi-bell"></i><span>Notifications</span>
        <?php if ($unreadCount > 0): ?>
        <span class="ms-auto badge bg-danger rounded-pill" style="font-size:.65rem">
          <?= $unreadCount ?>
        </span>
        <?php endif; ?>
      </a>
      <a href="<?= APP_URL ?>/client/calendar.php"
         class="sidebar-link <?= ($activePage??'')==='calendar' ? 'active' : '' ?>">
        <i class="bi bi-calendar3"></i><span>Calendar</span>
      </a>
      <a href="<?= APP_URL ?>/client/messages.php"
         class="sidebar-link <?= ($activePage??'')==='chat' ? 'active' : '' ?>">
        <i class="bi bi-chat-dots"></i><span>Messages</span>
      </a>
      <?php endif; ?>
    </div>

    <!-- Sidebar footer -->
    <div class="sidebar-footer border-top p-3">
      <a href="<?= APP_URL ?>/logout.php" class="sidebar-link text-danger mb-0">
        <i class="bi bi-box-arrow-right"></i><span>Logout</span>
      </a>
    </div>
  </nav>
  
  <!-- Sidebar Backdrop -->
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- Main content area -->
  <main class="flex-grow-1 ezs-main p-4">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');
    
    function toggleSidebar() {
        sidebar.classList.toggle('show');
        if (sidebar.classList.contains('show')) {
            backdrop.style.display = 'block';
            setTimeout(() => backdrop.classList.add('show'), 10);
        } else {
            backdrop.classList.remove('show');
            setTimeout(() => backdrop.style.display = 'none', 300);
        }
    }
    
    if (toggleBtn) {
        toggleBtn.addEventListener('click', toggleSidebar);
    }
    if (backdrop) {
        backdrop.addEventListener('click', toggleSidebar);
    }
});
</script>