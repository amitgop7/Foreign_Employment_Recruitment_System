<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

$role = trim($_GET['role'] ?? '');
$q = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();
    $targetId = (int) $_POST['user_id'];
    if ($targetId === current_user_id() && $_POST['action'] !== 'noop') {
        set_flash('error', 'You cannot change your own account status.');
    } else {
        if ($_POST['action'] === 'suspend') {
            $pdo->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$targetId]);
            set_flash('success', 'User suspended.');
        } elseif ($_POST['action'] === 'activate') {
            $pdo->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$targetId]);
            set_flash('success', 'User activated.');
        } elseif ($_POST['action'] === 'delete') {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$targetId]);
            set_flash('success', 'User deleted.');
        }
    }
    redirect(BASE_URL . 'admin/users.php?role=' . urlencode($role));
}

$where = [];
$params = [];
if ($role !== '') { $where[] = "role = ?"; $params[] = $role; }
if ($q !== '') { $where[] = "(name LIKE ? OR email LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT * FROM users $whereSql ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

$titleMap = ['applicant' => 'Applicants', 'recruiter' => 'Recruiters', 'admin' => 'Administrators'];
$pageTitle = $titleMap[$role] ?? 'All Users';
$activeMenu = $role === 'recruiter' ? 'recruiters' : ($role === 'admin' ? 'admins' : 'applicants');
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form method="GET" class="d-flex gap-2">
    <input type="hidden" name="role" value="<?= e($role) ?>">
    <input type="text" name="q" class="form-control" placeholder="Search name or email" value="<?= e($q) ?>">
    <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
  </form>
  <a href="<?= BASE_URL ?>admin/add-user.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add Recruiter / Admin</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <?php if (!$users): ?>
      <p class="text-muted text-center p-4 mb-0">No users found.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= e($u['name']) ?></td>
              <td><?= e($u['email']) ?></td>
              <td><?= e($u['phone'] ?: '-') ?></td>
              <td><span class="badge bg-secondary"><?= e(ucfirst($u['role'])) ?></span></td>
              <td><span class="badge bg-<?= status_badge_class($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
              <td class="small"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
              <td>
                <div class="d-flex gap-1">
                  <?php if ($u['id'] != current_user_id()): ?>
                    <?php if ($u['status'] === 'active'): ?>
                      <form method="POST"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button name="action" value="suspend" class="btn btn-sm btn-outline-warning">Suspend</button></form>
                    <?php else: ?>
                      <form method="POST"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button name="action" value="activate" class="btn btn-sm btn-outline-success">Activate</button></form>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm('Delete this user permanently?');">
                      <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button name="action" value="delete" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted small">You</span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
