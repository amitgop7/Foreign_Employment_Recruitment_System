<?php
require_once __DIR__ . '/../includes/init.php';
require_login('applicant');

$uid = current_user_id();

$totalApps = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE applicant_id = ?");
$totalApps->execute([$uid]);
$totalApps = (int) $totalApps->fetchColumn();

$pending = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE applicant_id = ? AND status IN ('submitted','under_review','processing')");
$pending->execute([$uid]);
$pending = (int) $pending->fetchColumn();

$selected = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE applicant_id = ? AND status = 'selected'");
$selected->execute([$uid]);
$selected = (int) $selected->fetchColumn();

$completed = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE applicant_id = ? AND status = 'completed'");
$completed->execute([$uid]);
$completed = (int) $completed->fetchColumn();

$recentApps = $pdo->prepare("
  SELECT a.*, v.job_title, v.country, v.currency, v.salary FROM applications a
  JOIN vacancies v ON a.vacancy_id = v.id
  WHERE a.applicant_id = ? ORDER BY a.application_date DESC LIMIT 5
");
$recentApps->execute([$uid]);
$recentApps = $recentApps->fetchAll();

$profStmt = $pdo->prepare("SELECT * FROM applicants WHERE user_id = ?");
$profStmt->execute([$uid]);
$profile = $profStmt->fetch();
$profileFields = ['date_of_birth','gender','address','district','province','education','skills'];
$filled = 0;
foreach ($profileFields as $f) if (!empty($profile[$f])) $filled++;
$profilePct = (int) round(($filled / count($profileFields)) * 100);

$pageTitle = 'My Dashboard';
$activeMenu = 'dashboard';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="row g-4 mb-4">
  <div class="col-md-3 col-6"><div class="stat-card stat-primary"><i class="bi bi-file-earmark-text"></i><h3><?= $totalApps ?></h3><p>Total Applications</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-warning"><i class="bi bi-hourglass-split"></i><h3><?= $pending ?></h3><p>In Progress</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-success"><i class="bi bi-check-circle"></i><h3><?= $selected ?></h3><p>Selected</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-info"><i class="bi bi-airplane"></i><h3><?= $completed ?></h3><p>Completed / Deployed</p></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Recent Applications</h6>
        <a href="<?= BASE_URL ?>applicant/applications.php" class="small">View All</a>
      </div>
      <div class="card-body p-0">
        <?php if (!$recentApps): ?>
          <p class="text-muted text-center p-4 mb-0">You haven't applied to any vacancies yet.
            <a href="<?= BASE_URL ?>jobs.php">Browse jobs</a></p>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Job</th><th>Country</th><th>Stage</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($recentApps as $a): ?>
                <tr>
                  <td><?= e($a['job_title']) ?></td>
                  <td><?= e($a['country']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= e($a['current_stage']) ?></span></td>
                  <td><span class="badge bg-<?= status_badge_class($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                  <td class="small text-muted"><?= date('d M Y', strtotime($a['application_date'])) ?></td>
                  <td><a href="<?= BASE_URL ?>applicant/tracking.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">Track</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body text-center">
        <h6 class="fw-bold mb-3">Profile Completeness</h6>
        <div class="progress mb-2" style="height:10px">
          <div class="progress-bar bg-primary" style="width:<?= $profilePct ?>%"></div>
        </div>
        <p class="small text-muted"><?= $profilePct ?>% complete</p>
        <a href="<?= BASE_URL ?>applicant/profile.php" class="btn btn-outline-primary btn-sm">Update Profile</a>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <i class="bi bi-search display-6 text-primary"></i>
        <h6 class="fw-bold mt-2">Looking for a job?</h6>
        <p class="small text-muted">Browse verified vacancies across Gulf countries.</p>
        <a href="<?= BASE_URL ?>jobs.php" class="btn btn-primary btn-sm">Find Jobs</a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
