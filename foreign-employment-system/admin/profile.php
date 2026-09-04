<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

$uid = current_user_id();
$errors = [];

$user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$uid]);
$user = $user->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($name === '') $errors[] = 'Name is required.';

    if (!$errors) {
        $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $uid]);
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                $errors[] = 'New password must be at least 6 characters.';
            } else {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($newPassword, PASSWORD_DEFAULT), $uid]);
            }
        }
        if (!$errors) {
            $_SESSION['name'] = $name;
            set_flash('success', 'Profile updated.');
            redirect(BASE_URL . 'admin/profile.php');
        }
    }
}

$pageTitle = 'Settings';
$activeMenu = 'settings';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e2) echo e($e2) . '<br>'; ?></div><?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width:600px">
  <div class="card-body p-4">
    <form method="POST">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label small">Full Name</label>
        <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small">Email</label>
        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
      </div>
      <div class="mb-3">
        <label class="form-label small">Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label small">New Password (leave blank to keep current)</label>
        <input type="password" name="new_password" class="form-control" minlength="6">
      </div>
      <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save"></i> Save Changes</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
