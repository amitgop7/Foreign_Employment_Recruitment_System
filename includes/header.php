<?php
// Expects $pageTitle to optionally be set before including this file.
$pageTitle = $pageTitle ?? SITE_NAME;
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
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top main-navbar">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
      <i class="bi bi-airplane-engines-fill text-primary"></i> Nepal<span class="text-primary">Foreign</span>Jobs
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>jobs.php">Find Jobs</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php#how-it-works">How It Works</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php#about">About Us</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php#contact">Contact</a></li>
      </ul>
      <div class="d-flex gap-2">
        <?php if (is_logged_in()): ?>
          <?php
            $dashUrl = match (current_role()) {
              'admin' => BASE_URL . 'admin/dashboard.php',
              'recruiter' => BASE_URL . 'recruiter/dashboard.php',
              default => BASE_URL . 'applicant/dashboard.php',
            };
          ?>
          <a href="<?= $dashUrl ?>" class="btn btn-outline-primary"><i class="bi bi-speedometer2"></i> Dashboard</a>
          <a href="<?= BASE_URL ?>auth/logout.php" class="btn btn-primary">Logout</a>
        <?php else: ?>
          <a href="<?= BASE_URL ?>auth/login.php" class="btn btn-outline-primary">Login</a>
          <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-primary">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<?php render_flash(); ?>
