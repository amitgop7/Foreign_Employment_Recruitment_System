<?php
require_once __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT v.*, e.company_name, e.address AS employer_address FROM vacancies v
                        LEFT JOIN employers e ON v.employer_id = e.id WHERE v.id = ?");
$stmt->execute([$id]);
$job = $stmt->fetch();

if (!$job) {
    http_response_code(404);
    $pageTitle = 'Job Not Found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><h3>Vacancy not found.</h3>
          <a href="' . BASE_URL . 'jobs.php" class="btn btn-primary mt-3">Back to Jobs</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$alreadyApplied = false;
if (is_logged_in() && current_role() === 'applicant') {
    $s = $pdo->prepare("SELECT id FROM applications WHERE applicant_id = ? AND vacancy_id = ?");
    $s->execute([current_user_id(), $id]);
    $alreadyApplied = (bool) $s->fetch();
}

$isExpired = $job['deadline'] && strtotime($job['deadline']) < strtotime('today');
$canApply = $job['status'] === 'published' && !$isExpired;

$pageTitle = $job['job_title'];
include __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-2">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>jobs.php" class="text-light">Find Jobs</a></li>
        <li class="breadcrumb-item active text-light opacity-75"><?= e($job['job_title']) ?></li>
      </ol>
    </nav>
    <h2 class="fw-bold mb-0"><?= e($job['job_title']) ?></h2>
    <p class="mb-0 opacity-75"><?= e($job['company_name'] ?? 'Confidential Employer') ?> &bull; <?= e($job['country']) ?></p>
  </div>
</div>

<div class="container py-5">
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card shadow-sm border-0 mb-4">
        <?php if ($job['image']): ?>
          <img src="<?= UPLOAD_URL . e($job['image']) ?>" class="w-100" style="max-height:320px;object-fit:cover" alt="">
        <?php endif; ?>
        <div class="card-body p-4">
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge bg-primary"><?= e($job['country']) ?></span>
            <span class="badge bg-secondary"><?= e($job['category'] ?: 'General') ?></span>
            <span class="badge bg-<?= status_badge_class($job['status']) ?>"><?= e(ucfirst($job['status'])) ?></span>
            <?php if ($isExpired): ?><span class="badge bg-danger">Deadline Passed</span><?php endif; ?>
          </div>

          <h5 class="fw-bold">Job Description</h5>
          <p><?= nl2br(e($job['description'] ?: 'No description provided.')) ?></p>

          <h5 class="fw-bold mt-4">Requirements</h5>
          <p><?= nl2br(e($job['requirements'] ?: 'No specific requirements listed.')) ?></p>

          <?php if ($job['other_requirements']): ?>
            <h5 class="fw-bold mt-4">Other Requirements</h5>
            <p><?= nl2br(e($job['other_requirements'])) ?></p>
          <?php endif; ?>

          <h5 class="fw-bold mt-4">Job Facilities</h5>
          <div class="row g-3">
            <div class="col-md-6"><i class="bi bi-house-door text-primary"></i> <strong>Accommodation:</strong> <?= e($job['accommodation'] ?: 'Not specified') ?></div>
            <div class="col-md-6"><i class="bi bi-egg-fried text-primary"></i> <strong>Food:</strong> <?= e($job['food'] ?: 'Not specified') ?></div>
            <div class="col-md-6"><i class="bi bi-bus-front text-primary"></i> <strong>Transportation:</strong> <?= e($job['transportation'] ?: 'Not specified') ?></div>
            <div class="col-md-6"><i class="bi bi-clock text-primary"></i> <strong>Working Hours:</strong> <?= e($job['working_hours'] ?: 'Not specified') ?></div>
            <div class="col-md-6"><i class="bi bi-clock-history text-primary"></i> <strong>Overtime:</strong> <?= e($job['overtime'] ?: 'Not specified') ?></div>
            <div class="col-md-6"><i class="bi bi-file-earmark-text text-primary"></i> <strong>Contract Duration:</strong> <?= e($job['contract_duration'] ?: 'Not specified') ?></div>
          </div>
        </div>
      </div>

      <?php if (is_logged_in() && current_role() === 'applicant'): ?>
        <div class="card shadow-sm border-0" id="apply">
          <div class="card-body p-4 text-center">
            <?php if ($alreadyApplied): ?>
              <button class="btn btn-secondary btn-lg" disabled><i class="bi bi-check-circle"></i> Already Applied</button>
              <p class="text-muted mt-2 mb-0 small">You can track this application from your dashboard.</p>
              <a href="<?= BASE_URL ?>applicant/tracking.php" class="btn btn-link">Go to Application Tracking</a>
            <?php elseif ($canApply): ?>
              <a href="<?= BASE_URL ?>apply.php?vacancy_id=<?= $job['id'] ?>" class="btn btn-primary btn-lg px-5">
                <i class="bi bi-send-check"></i> Apply Now
              </a>
            <?php else: ?>
              <button class="btn btn-secondary btn-lg" disabled>Applications Closed</button>
            <?php endif; ?>
          </div>
        </div>
      <?php elseif (!is_logged_in()): ?>
        <div class="card shadow-sm border-0" id="apply">
          <div class="card-body p-4 text-center">
            <p class="mb-3">Please login or register as an applicant to apply for this vacancy.</p>
            <a href="<?= BASE_URL ?>auth/login.php?redirect=job-details.php?id=<?= $job['id'] ?>" class="btn btn-primary px-4">Login</a>
            <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-outline-primary px-4">Register</a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-4">
      <div class="card shadow-sm border-0 sticky-top" style="top:90px">
        <div class="card-body p-4">
          <h6 class="fw-bold mb-3">Vacancy Overview</h6>
          <ul class="list-unstyled small">
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Salary</span><strong><?= format_money($job['salary'], $job['currency']) ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Vacancies</span><strong><?= (int)$job['vacancies_count'] ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Employment Type</span><strong><?= e($job['employment_type']) ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Qualification</span><strong><?= e($job['qualification'] ?: 'Any') ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Experience</span><strong><?= e($job['experience'] ?: 'Any') ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Skills</span><strong class="text-end"><?= e($job['skills'] ?: 'Not specified') ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Age Requirement</span><strong><?= e($job['age_requirement'] ?: 'Any') ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Gender</span><strong><?= e($job['gender_requirement'] ?: 'Any') ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Posted</span><strong><?= date('d M Y', strtotime($job['created_at'])) ?></strong></li>
            <li class="mb-2 d-flex justify-content-between"><span class="text-muted">Deadline</span><strong><?= $job['deadline'] ? date('d M Y', strtotime($job['deadline'])) : 'Open' ?></strong></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
