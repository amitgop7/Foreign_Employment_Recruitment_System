<?php
require_once __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect(BASE_URL . 'index.php');
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['name']  = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['phone'] = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($old['name'] === '') $errors[] = 'Full name is required.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($old['phone'] === '') $errors[] = 'Phone number is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, 'applicant', 'active')");
            $stmt->execute([$old['name'], $old['email'], $old['phone'], $hash]);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO applicants (user_id) VALUES (?)");
            $stmt->execute([$userId]);

            $pdo->commit();

            set_flash('success', 'Registration successful! Please log in to continue.');
            redirect(BASE_URL . 'auth/login.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-page py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6 col-md-8">
        <div class="card shadow-sm border-0 auth-card">
          <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
              <i class="bi bi-person-plus-fill text-primary display-5"></i>
              <h3 class="fw-bold mt-2">Create Applicant Account</h3>
              <p class="text-muted">Register to search and apply for foreign employment opportunities.</p>
            </div>

            <?php if ($errors): ?>
              <div class="alert alert-danger">
                <ul class="mb-0">
                  <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <form method="POST" novalidate>
              <?= csrf_field() ?>
              <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" required>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Password</label>
                  <input type="password" name="password" class="form-control" required minlength="6">
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Confirm Password</label>
                  <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
              </div>
              <button type="submit" class="btn btn-primary w-100 py-2 mt-2">Register</button>
            </form>
            <p class="text-center mt-4 mb-0 small">Already have an account?
              <a href="<?= BASE_URL ?>auth/login.php">Login here</a>
            </p>
            <p class="text-center mt-2 mb-0 small text-muted">
              Recruiter or Administrator? Accounts are created by the system administrator.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
