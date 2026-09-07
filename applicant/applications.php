<?php
require_once __DIR__ . '/../includes/init.php';
require_login('applicant');

$stmt = $pdo->prepare("
  SELECT a.*, v.job_title, v.country, v.salary, v.currency, v.image FROM applications a
  JOIN vacancies v ON a.vacancy_id = v.id
  WHERE a.applicant_id = ? ORDER BY a.application_date DESC
");
$stmt->execute([current_user_id()]);
$apps = $stmt->fetchAll();

$pageTitle = 'My Applications';
$activeMenu = 'applications';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <?php if (!$apps): ?>
      <div class="text-center p-5">
        <i class="bi bi-inbox display-4 text-muted"></i>
        <p class="text-muted mt-3">You haven't submitted any applications yet.</p>
        <a href="<?= BASE_URL ?>jobs.php" class="btn btn-primary">Browse Vacancies</a>
      </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr><th>Job</th><th>Country</th><th>Applied On</th><th>Current Stage</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($apps as $a): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if ($a['image']): ?>
                    <img src="<?= UPLOAD_URL . e($a['image']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:6px">
                  <?php else: ?>
                    <div class="job-thumb-placeholder"><i class="bi bi-briefcase"></i></div>
                  <?php endif; ?>
                  <span><?= e($a['job_title']) ?></span>
                </div>
              </td>
              <td><?= e($a['country']) ?></td>
              <td class="small"><?= date('d M Y', strtotime($a['application_date'])) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($a['current_stage']) ?></span></td>
              <td><span class="badge bg-<?= status_badge_class($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
              <td>
                <a href="<?= BASE_URL ?>applicant/tracking.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-signpost-split"></i> Track
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
