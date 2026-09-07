<?php
require_once __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect(BASE_URL . 'index.php');
}

$error = '';
$emailOld = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailOld = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$emailOld]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'Invalid email or password.';
    } elseif ($user['status'] !== 'active') {
        $error = 'Your account is currently ' . $user['status'] . '. Please contact the administrator.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['email']   = $user['email'];

        $dashUrl = match ($user['role']) {
            'admin' => BASE_URL . 'admin/dashboard.php',
            'recruiter' => BASE_URL . 'recruiter/dashboard.php',
            default => BASE_URL . 'applicant/dashboard.php',
        };
        redirect($dashUrl);
    }
}

$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-page py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-5 col-md-7">
        <div class="card shadow-sm border-0 auth-card">
          <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
              <i class="bi bi-box-arrow-in-right text-primary display-5"></i>
              <h3 class="fw-bold mt-2">Welcome Back</h3>
              <p class="text-muted">Login to your account to continue.</p>
            </div>

            <?php if ($error): ?>
              <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
              <?= csrf_field() ?>
              <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" value="<?= e($emailOld) ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
              </div>
              <button type="submit" class="btn btn-primary w-100 py-2 mt-2">Login</button>
            </form>
            <p class="text-center mt-4 mb-0 small">Don't have an account?
              <a href="<?= BASE_URL ?>auth/register.php">Register here</a>
            </p>
            <div class="text-center mt-3 small text-muted border-top pt-3">
              Demo logins &mdash; Admin: admin@nepalforeignjobs.com&nbsp;/&nbsp;Admin@123<br>
              Recruiter: recruiter@nepalforeignjobs.com&nbsp;/&nbsp;Recruiter@123
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
