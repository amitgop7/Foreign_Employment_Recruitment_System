<?php
require_once __DIR__ . '/../includes/init.php';
require_login('recruiter');

$rid = current_user_id();
$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$where = ["v.recruiter_id = ?"];
$params = [$rid];
if ($q !== '') { $where[] = "(u.name LIKE ? OR v.job_title LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($statusFilter !== '') { $where[] = "a.status = ?"; $params[] = $statusFilter; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("
  SELECT a.*, v.job_title, v.country, u.name AS applicant_name FROM applications a
  JOIN vacancies v ON a.vacancy_id = v.id
  JOIN users u ON a.applicant_id = u.id
  WHERE $whereSql ORDER BY a.application_date DESC
");
$stmt->execute($params);
$apps = $stmt->fetchAll();

$pageTitle = 'Applications';
$activeMenu = 'applications';
include __DIR__ . '/../includes/dash_head.php';
?>

<form method="GET" class="row g-2 mb-3">
  <div class="col-md-5">
    <input type="text" name="q" class="form-control" placeholder="Search applicant or job title" value="<?= e($q) ?>">
  </div>
  <div class="col-md-3">
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['submitted','under_review','selected','processing','completed','rejected'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button></div>
  <div class="col-md-2"><a href="<?= BASE_URL ?>recruiter/applications.php" class="btn btn-outline-secondary w-100">Clear</a></div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <?php if (!$apps): ?>
      <p class="text-muted text-center p-4 mb-0">No applications found.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr><th>App ID</th><th>Applicant</th><th>Job</th><th>Country</th><th>Applied</th><th>Stage</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($apps as $a): ?>
            <tr>
              <td>#<?= $a['id'] ?></td>
              <td><?= e($a['applicant_name']) ?></td>
              <td><?= e($a['job_title']) ?></td>
              <td><?= e($a['country']) ?></td>
              <td class="small"><?= date('d M Y', strtotime($a['application_date'])) ?></td>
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
