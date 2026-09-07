<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalApplicants = $pdo->query("SELECT COUNT(*) FROM users WHERE role='applicant'")->fetchColumn();
$totalRecruiters = $pdo->query("SELECT COUNT(*) FROM users WHERE role='recruiter'")->fetchColumn();
$totalVacancies = $pdo->query("SELECT COUNT(*) FROM vacancies")->fetchColumn();
$activeVacancies = $pdo->query("SELECT COUNT(*) FROM vacancies WHERE status='published'")->fetchColumn();
$pendingVacancies = $pdo->query("SELECT COUNT(*) FROM vacancies WHERE status='pending'")->fetchColumn();
$totalApplications = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$completedApplications = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='completed'")->fetchColumn();

$recentApps = $pdo->query("
  SELECT a.*, v.job_title, v.country, u.name AS applicant_name, r.name AS recruiter_name
  FROM applications a
  JOIN vacancies v ON a.vacancy_id = v.id
  JOIN users u ON a.applicant_id = u.id
  JOIN users r ON v.recruiter_id = r.id
  ORDER BY a.application_date DESC LIMIT 8
")->fetchAll();

$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Admin Dashboard';
$activeMenu = 'dashboard';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="row g-4 mb-4">
  <div class="col-md-3 col-6"><div class="stat-card stat-primary"><i class="bi bi-people"></i><h3><?= $totalUsers ?></h3><p>Total Users</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-info"><i class="bi bi-person"></i><h3><?= $totalApplicants ?></h3><p>Applicants</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-info"><i class="bi bi-person-badge"></i><h3><?= $totalRecruiters ?></h3><p>Recruiters</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-primary"><i class="bi bi-briefcase"></i><h3><?= $totalVacancies ?></h3><p>Total Vacancies</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-success"><i class="bi bi-broadcast"></i><h3><?= $activeVacancies ?></h3><p>Active Vacancies</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-warning"><i class="bi bi-hourglass-split"></i><h3><?= $pendingVacancies ?></h3><p>Pending Approval</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-info"><i class="bi bi-file-earmark-text"></i><h3><?= $totalApplications ?></h3><p>Total Applications</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-success"><i class="bi bi-airplane"></i><h3><?= $completedApplications ?></h3><p>Successful Deployments</p></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="fw-bold mb-0">Recent Applications</h6>
        <a href="<?= BASE_URL ?>admin/applications.php" class="small">View All</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Applicant</th><th>Job</th><th>Recruiter</th><th>Stage</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($recentApps as $a): ?>
                <tr>
                  <td><?= e($a['applicant_name']) ?></td>
                  <td><?= e($a['job_title']) ?> <span class="text-muted small">(<?= e($a['country']) ?>)</span></td>
                  <td class="small"><?= e($a['recruiter_name']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= e($a['current_stage']) ?></span></td>
                  <td><span class="badge bg-<?= status_badge_class($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                  <td><a href="<?= BASE_URL ?>admin/application-details.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">Manage</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-bold">Recently Registered Users</div>
      <div class="list-group list-group-flush">
        <?php foreach ($recentUsers as $u): ?>
          <div class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <div class="small fw-semibold"><?= e($u['name']) ?></div>
              <div class="small text-muted"><?= e($u['email']) ?></div>
            </div>
            <span class="badge bg-secondary"><?= e(ucfirst($u['role'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
