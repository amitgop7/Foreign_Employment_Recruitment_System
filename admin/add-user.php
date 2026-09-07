<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'recruiter'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['name'] = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['phone'] = trim($_POST['phone'] ?? '');
    $old['role'] = $_POST['role'] ?? 'recruiter';
    $password = $_POST['password'] ?? '';

    if ($old['name'] === '') $errors[] = 'Name is required.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (!in_array($old['role'], ['recruiter', 'admin'], true)) $errors[] = 'Invalid role.';

    if (!$errors) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$old['email']]);
        if ($chk->fetch()) $errors[] = 'Email already registered.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $stmt->execute([$old['name'], $old['email'], $old['phone'], $hash, $old['role']]);
        $newId = $pdo->lastInsertId();
        if ($old['role'] === 'recruiter') {
            $pdo->prepare("INSERT INTO recruiters (user_id) VALUES (?)")->execute([$newId]);
        }
        set_flash('success', ucfirst($old['role']) . ' account created successfully.');
        redirect(BASE_URL . 'admin/users.php?role=' . $old['role']);
    }
}

$pageTitle = 'Add Recruiter / Admin';
$activeMenu = 'recruiters';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <form method="POST" style="max-width:500px">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label small">Full Name</label>
        <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small">Email</label>
        <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small">Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label small">Role</label>
        <select name="role" class="form-select">
          <option value="recruiter" <?= $old['role']==='recruiter'?'selected':'' ?>>Recruiter</option>
          <option value="admin" <?= $old['role']==='admin'?'selected':'' ?>>Administrator</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label small">Temporary Password</label>
        <input type="password" name="password" class="form-control" minlength="6" required>
      </div>
      <button type="submit" class="btn btn-primary px-4"><i class="bi bi-person-plus"></i> Create Account</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
