<?php
require_once __DIR__ . '/../includes/init.php';
require_login('applicant');

$uid = current_user_id();

// Mark all as read when the page is viewed
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$uid]);

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$uid]);
$notifs = $stmt->fetchAll();

$pageTitle = 'Notifications';
$activeMenu = 'notifications';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <?php if (!$notifs): ?>
      <p class="text-muted text-center p-4 mb-0">You have no notifications yet.</p>
    <?php else: ?>
      <div class="list-group list-group-flush">
        <?php foreach ($notifs as $n): ?>
          <div class="list-group-item py-3">
            <div class="d-flex justify-content-between">
              <h6 class="mb-1"><i class="bi bi-bell-fill text-primary"></i> <?= e($n['title']) ?></h6>
              <small class="text-muted"><?= e(time_ago($n['created_at'])) ?></small>
            </div>
            <p class="mb-0 small text-muted"><?= e($n['message']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
