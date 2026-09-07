<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

$id = (int) ($_GET['id'] ?? $_POST['application_id'] ?? 0);

$stmt = $pdo->prepare("
  SELECT a.*, v.job_title, v.country, r.name AS recruiter_name, u.name AS applicant_name, u.email, u.phone, u.id AS applicant_user_id
  FROM applications a
  JOIN vacancies v ON a.vacancy_id = v.id
  JOIN users r ON v.recruiter_id = r.id
  JOIN users u ON a.applicant_id = u.id
  WHERE a.id = ?
");
$stmt->execute([$id]);
$application = $stmt->fetch();

if (!$application) { set_flash('error', 'Application not found.'); redirect(BASE_URL . 'admin/applications.php'); }

ensure_stage_rows($pdo, $id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (process_application_updates($pdo, $id, $application['applicant_id'], $application['job_title'])) {
        redirect(BASE_URL . 'admin/application-details.php?id=' . $id);
    }
}

$stStmt = $pdo->prepare("SELECT * FROM application_stages WHERE application_id = ?");
$stStmt->execute([$id]);
$stageRows = $stStmt->fetchAll();
$stages = [];
foreach (RECRUITMENT_STAGES as $s) {
    $stages[$s] = null;
    foreach ($stageRows as $r) if ($r['stage_name'] === $s) $stages[$s] = $r;
}
$fStmt = $pdo->prepare("SELECT * FROM flights WHERE application_id = ?");
$fStmt->execute([$id]);
$flight = $fStmt->fetch();

$applicantProf = $pdo->prepare("SELECT * FROM applicants WHERE user_id = ?");
$applicantProf->execute([$application['applicant_id']]);
$applicantProf = $applicantProf->fetch();

$docsStmt = $pdo->prepare("SELECT * FROM documents WHERE applicant_id = ? AND (application_id = ? OR application_id IS NULL)");
$docsStmt->execute([$application['applicant_id'], $id]);
$docs = $docsStmt->fetchAll();

$pageTitle = 'Application #' . $id;
$activeMenu = 'applications';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body p-4">
    <div class="row">
      <div class="col-md-8">
        <h5 class="fw-bold"><?= e($application['applicant_name']) ?></h5>
        <p class="text-muted mb-2">Applied for <strong><?= e($application['job_title']) ?></strong> (<?= e($application['country']) ?>) via <?= e($application['recruiter_name']) ?></p>
        <div class="row small">
          <div class="col-md-6 mb-1"><i class="bi bi-envelope text-primary"></i> <?= e($application['email']) ?></div>
          <div class="col-md-6 mb-1"><i class="bi bi-telephone text-primary"></i> <?= e($application['phone'] ?: '-') ?></div>
          <div class="col-md-6 mb-1"><i class="bi bi-mortarboard text-primary"></i> <?= e($applicantProf['education'] ?? '-') ?: '-' ?></div>
          <div class="col-md-6 mb-1"><i class="bi bi-award text-primary"></i> <?= e($applicantProf['skills'] ?? '-') ?: '-' ?></div>
          <div class="col-md-6 mb-1"><i class="bi bi-geo-alt text-primary"></i> <?= e(trim(($applicantProf['district'] ?? '') . ', ' . ($applicantProf['province'] ?? ''), ', ')) ?: '-' ?></div>
          <div class="col-md-6 mb-1"><i class="bi bi-calendar text-primary"></i> Applied: <?= date('d M Y', strtotime($application['application_date'])) ?></div>
        </div>
      </div>
      <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <span class="badge bg-<?= status_badge_class($application['status']) ?> fs-6"><?= e(ucfirst($application['status'])) ?></span>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/stage_update_ui.php'; ?>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
