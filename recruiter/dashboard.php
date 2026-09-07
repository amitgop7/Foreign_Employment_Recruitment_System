<?php
require_once __DIR__ . '/../includes/init.php';
require_login('recruiter');

$rid = current_user_id();

$totalVac = $pdo->prepare("SELECT COUNT(*) FROM vacancies WHERE recruiter_id = ?");
$totalVac->execute([$rid]); $totalVac = (int) $totalVac->fetchColumn();

$activeVac = $pdo->prepare("SELECT COUNT(*) FROM vacancies WHERE recruiter_id = ? AND status='published'");
$activeVac->execute([$rid]); $activeVac = (int) $activeVac->fetchColumn();

$closedVac = $pdo->prepare("SELECT COUNT(*) FROM vacancies WHERE recruiter_id = ? AND status IN ('closed','expired')");
$closedVac->execute([$rid]); $closedVac = (int) $closedVac->fetchColumn();

$totalApps = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN vacancies v ON a.vacancy_id=v.id WHERE v.recruiter_id=?");
$totalApps->execute([$rid]); $totalApps = (int) $totalApps->fetchColumn();

$pendingApps = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN vacancies v ON a.vacancy_id=v.id WHERE v.recruiter_id=? AND a.status IN ('submitted','under_review')");
$pendingApps->execute([$rid]); $pendingApps = (int) $pendingApps->fetchColumn();

$selectedApps = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN vacancies v ON a.vacancy_id=v.id WHERE v.recruiter_id=? AND a.status='selected'");
$selectedApps->execute([$rid]); $selectedApps = (int) $selectedApps->fetchColumn();

$processingApps = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN vacancies v ON a.vacancy_id=v.id WHERE v.recruiter_id=? AND a.status='processing'");
$processingApps->execute([$rid]); $processingApps = (int) $processingApps->fetchColumn();

$recentApps = $pdo->prepare("
  SELECT a.*, v.job_title, v.country, u.name AS applicant_name FROM applications a
  JOIN vacancies v ON a.vacancy_id = v.id
  JOIN users u ON a.applicant_id = u.id
  WHERE v.recruiter_id = ? ORDER BY a.application_date DESC LIMIT 6
");
$recentApps->execute([$rid]);
$recentApps = $recentApps->fetchAll();

$pageTitle = 'Recruiter Dashboard';
$activeMenu = 'dashboard';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="row g-4 mb-4">
  <div class="col-md-3 col-6"><div class="stat-card stat-primary"><i class="bi bi-briefcase"></i><h3><?= $totalVac ?></h3><p>Total Vacancies</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-success"><i class="bi bi-check-circle"></i><h3><?= $activeVac ?></h3><p>Active Vacancies</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-danger"><i class="bi bi-x-circle"></i><h3><?= $closedVac ?></h3><p>Closed Vacancies</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-info"><i class="bi bi-file-earmark-text"></i><h3><?= $totalApps ?></h3><p>Total Applications</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-warning"><i class="bi bi-hourglass-split"></i><h3><?= $pendingApps ?></h3><p>Pending Applications</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-success"><i class="bi bi-person-check"></i><h3><?= $selectedApps ?></h3><p>Selected Applicants</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-info"><i class="bi bi-arrow-repeat"></i><h3><?= $processingApps ?></h3><p>In Processing</p></div></div>
  <div class="col-md-3 col-6">
    <div class="stat-card stat-primary d-flex flex-column justify-content-center">
      <a href="<?= BASE_URL ?>recruiter/add-vacancy.php" class="btn btn-light btn-sm"><i class="bi bi-plus-circle"></i> Post New Vacancy</a>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="fw-bold mb-0">Recent Applications</h6>
    <a href="<?= BASE_URL ?>recruiter/applications.php" class="small">View All</a>
  </div>
  <div class="card-body p-0">
    <?php if (!$recentApps): ?>
      <p class="text-muted text-center p-4 mb-0">No applications received yet.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Applicant</th><th>Job</th><th>Country</th><th>Stage</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recentApps as $a): ?>
            <tr>
              <td><?= e($a['applicant_name']) ?></td>
              <td><?= e($a['job_title']) ?></td>
              <td><?= e($a['country']) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($a['current_stage']) ?></span></td>
              <td><span class="badge bg-<?= status_badge_class($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
              <td><a href="<?= BASE_URL ?>recruiter/application-details.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">Manage</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
