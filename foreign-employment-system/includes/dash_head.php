<?php
/**
 * Shared dashboard shell - top of page.
 * Expects: $pageTitle, $activeMenu (string key used by sidebar files)
 * Must be included AFTER require_login() and AFTER init.php.
 */
$pageTitle = $pageTitle ?? 'Dashboard';
$unread = is_logged_in() ? unread_notification_count($pdo, current_user_id()) : 0;
$roleLabel = ['applicant' => 'Applicant', 'recruiter' => 'Recruiter', 'admin' => 'Administrator'][current_role()] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard-body">

<div class="dash-wrapper">

  <!-- Sidebar -->
  <aside class="dash-sidebar" id="dashSidebar">
    <div class="dash-brand">
      <a href="<?= BASE_URL ?>index.php" class="text-white text-decoration-none fw-bold">
        <i class="bi bi-airplane-engines-fill"></i> NepalForeignJobs
      </a>
    </div>
    <div class="dash-role-badge"><?= e($roleLabel) ?> Panel</div>
    <?php
    $sidebarFile = __DIR__ . '/sidebar_' . current_role() . '.php';
    if (file_exists($sidebarFile)) include $sidebarFile;
    ?>
  </aside>

  <!-- Main content -->
  <div class="dash-main">
    <nav class="dash-topbar">
      <button class="btn btn-light d-lg-none" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
      <h5 class="mb-0 dash-page-title"><?= e($pageTitle) ?></h5>
      <div class="d-flex align-items-center gap-3 ms-auto">
        <div class="dropdown">
          <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-bell fs-5"></i>
            <?php if ($unread > 0): ?>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?= $unread ?>
              </span>
            <?php endif; ?>
          </button>
          <div class="dropdown-menu dropdown-menu-end p-2 notif-dropdown">
            <?php
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
            $stmt->execute([current_user_id()]);
            $notifs = $stmt->fetchAll();
            if (!$notifs): ?>
              <p class="text-muted small text-center mb-0 p-2">No notifications yet.</p>
            <?php else: foreach ($notifs as $n): ?>
              <div class="dropdown-item-text small border-bottom py-2 <?= $n['is_read'] ? '' : 'fw-semibold' ?>">
                <div><?= e($n['title']) ?></div>
                <div class="text-muted" style="font-size:.75rem"><?= e(time_ago($n['created_at'])) ?></div>
              </div>
            <?php endforeach; endif; ?>
            <?php $notifUrl = current_role() === 'applicant' ? BASE_URL . 'applicant/notifications.php' : null; ?>
            <?php if ($notifUrl): ?>
              <a href="<?= $notifUrl ?>" class="dropdown-item text-center text-primary small mt-1">View all</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="dropdown">
          <button class="btn btn-light d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
            <span class="avatar-circle"><?= e(strtoupper(substr(current_name(), 0, 1))) ?></span>
            <span class="d-none d-md-inline"><?= e(current_name()) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= BASE_URL . current_role() ?>/profile.php"><i class="bi bi-person"></i> Profile</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
          </ul>
        </div>
      </div>
    </nav>
    <main class="dash-content">
      <?php render_flash(); ?>
