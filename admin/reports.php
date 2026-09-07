<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

$totalApplicants = $pdo->query("SELECT COUNT(*) FROM users WHERE role='applicant'")->fetchColumn();
$totalVacancies = $pdo->query("SELECT COUNT(*) FROM vacancies")->fetchColumn();
$successfulDeployments = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='completed'")->fetchColumn();
$pendingApplications = $pdo->query("SELECT COUNT(*) FROM applications WHERE status IN ('submitted','under_review','processing')")->fetchColumn();

$byCountry = $pdo->query("
  SELECT v.country, COUNT(*) AS total FROM applications a JOIN vacancies v ON a.vacancy_id=v.id
  GROUP BY v.country ORDER BY total DESC
")->fetchAll();

$byPosition = $pdo->query("
  SELECT v.job_title, COUNT(*) AS total FROM applications a JOIN vacancies v ON a.vacancy_id=v.id
  GROUP BY v.job_title ORDER BY total DESC LIMIT 10
")->fetchAll();

$byStatus = $pdo->query("SELECT status, COUNT(*) AS total FROM applications GROUP BY status")->fetchAll();

$byMonth = $pdo->query("
  SELECT DATE_FORMAT(application_date, '%Y-%m') AS ym, COUNT(*) AS total
  FROM applications GROUP BY ym ORDER BY ym DESC LIMIT 12
")->fetchAll();
$byMonth = array_reverse($byMonth);

$pageTitle = 'Reports';
$activeMenu = 'reports';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="row g-4 mb-4">
  <div class="col-md-3 col-6"><div class="stat-card stat-primary"><i class="bi bi-people"></i><h3><?= $totalApplicants ?></h3><p>Total Applicants</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-info"><i class="bi bi-briefcase"></i><h3><?= $totalVacancies ?></h3><p>Total Vacancies</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-success"><i class="bi bi-airplane"></i><h3><?= $successfulDeployments ?></h3><p>Successful Deployments</p></div></div>
  <div class="col-md-3 col-6"><div class="stat-card stat-warning"><i class="bi bi-hourglass-split"></i><h3><?= $pendingApplications ?></h3><p>Pending Applications</p></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white fw-bold">Applications by Country</div>
      <div class="card-body"><canvas id="chartCountry" height="220"></canvas></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white fw-bold">Applications by Status</div>
      <div class="card-body"><canvas id="chartStatus" height="220"></canvas></div>
    </div>
  </div>
  <div class="col-12">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-bold">Applications by Month</div>
      <div class="card-body"><canvas id="chartMonth" height="100"></canvas></div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white fw-bold">Applications by Job Position</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead class="table-light"><tr><th>Job Position</th><th>Applications</th></tr></thead>
      <tbody>
        <?php foreach ($byPosition as $p): ?>
          <tr><td><?= e($p['job_title']) ?></td><td><span class="badge bg-primary"><?= (int)$p['total'] ?></span></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartCountry'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($byCountry, 'country')) ?>,
    datasets: [{ label: 'Applications', data: <?= json_encode(array_map('intval', array_column($byCountry, 'total'))) ?>, backgroundColor: '#0d6efd' }]
  },
  options: { plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('chartStatus'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_map('ucfirst', array_column($byStatus, 'status'))) ?>,
    datasets: [{ data: <?= json_encode(array_map('intval', array_column($byStatus, 'total'))) ?>,
      backgroundColor: ['#0d6efd','#ffc107','#198754','#6c757d','#0dcaf0','#dc3545'] }]
  }
});
new Chart(document.getElementById('chartMonth'), {
  type: 'line',
  data: {
    labels: <?= json_encode(array_column($byMonth, 'ym')) ?>,
    datasets: [{ label: 'Applications', data: <?= json_encode(array_map('intval', array_column($byMonth, 'total'))) ?>,
      borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,.15)', fill: true, tension: .3 }]
  },
  options: { plugins: { legend: { display: false } } }
});
</script>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
