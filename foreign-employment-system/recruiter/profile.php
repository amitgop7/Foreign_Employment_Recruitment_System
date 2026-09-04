<?php
require_once __DIR__ . '/../includes/init.php';
require_login('recruiter');

$uid = current_user_id();
$errors = [];

$user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$uid]);
$user = $user->fetch();

$rec = $pdo->prepare("SELECT * FROM recruiters WHERE user_id = ?");
$rec->execute([$uid]);
$rec = $rec->fetch();
if (!$rec) {
    $pdo->prepare("INSERT INTO recruiters (user_id) VALUES (?)")->execute([$uid]);
    $rec = ['designation' => '', 'contact_info' => ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $contact = trim($_POST['contact_info'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';

    if (!$errors) {
        $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $uid]);
        $pdo->prepare("UPDATE recruiters SET designation=?, contact_info=? WHERE user_id=?")->execute([$designation, $contact, $uid]);
        $_SESSION['name'] = $name;
        set_flash('success', 'Profile updated.');
        redirect(BASE_URL . 'recruiter/profile.php');
    }
}

$pageTitle = 'My Profile';
$activeMenu = 'profile';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e2) echo e($e2) . '<br>'; ?></div><?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <form method="POST">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Email</label>
          <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Phone</label>
          <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label small">Designation</label>
          <input type="text" name="designation" class="form-control" value="<?= e($rec['designation']) ?>">
        </div>
        <div class="col-12">
          <label class="form-label small">Contact Info</label>
          <input type="text" name="contact_info" class="form-control" value="<?= e($rec['contact_info']) ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary px-4 mt-4"><i class="bi bi-save"></i> Save</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
