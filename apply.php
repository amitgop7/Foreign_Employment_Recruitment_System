<?php
require_once __DIR__ . '/includes/init.php';
require_login('applicant');

$vacancyId = (int) ($_GET['vacancy_id'] ?? $_POST['vacancy_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM vacancies WHERE id = ?");
$stmt->execute([$vacancyId]);
$job = $stmt->fetch();

if (!$job) { set_flash('error', 'Vacancy not found.'); redirect(BASE_URL . 'jobs.php'); }
if ($job['status'] !== 'published' || ($job['deadline'] && strtotime($job['deadline']) < strtotime('today'))) {
    set_flash('error', 'This vacancy is no longer accepting applications.');
    redirect(BASE_URL . 'job-details.php?id=' . $vacancyId);
}

// Prevent duplicate application
$dup = $pdo->prepare("SELECT id FROM applications WHERE applicant_id = ? AND vacancy_id = ?");
$dup->execute([current_user_id(), $vacancyId]);
if ($dup->fetch()) {
    set_flash('error', 'You have already applied for this vacancy.');
    redirect(BASE_URL . 'job-details.php?id=' . $vacancyId);
}

// Check profile completeness before allowing application
$profStmt = $pdo->prepare("SELECT * FROM applicants WHERE user_id = ?");
$profStmt->execute([current_user_id()]);
$profile = $profStmt->fetch();

$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([current_user_id()]);
$user = $userStmt->fetch();

$missingFields = [];

if (empty($user['phone'])) $missingFields[] = 'Phone Number';
if (empty($profile['date_of_birth'])) $missingFields[] = 'Date of Birth';
if (empty($profile['gender'])) $missingFields[] = 'Gender';
if (empty($profile['address'])) $missingFields[] = 'Address';
if (empty($profile['province'])) $missingFields[] = 'Province';
if (empty($profile['district'])) $missingFields[] = 'District';
if (empty($profile['municipality'])) $missingFields[] = 'Municipality';
if (empty($profile['education'])) $missingFields[] = 'Qualification';
// Job-specific skills are collected on the application form, not required in the general profile.
if (empty($profile['passport_number'])) $missingFields[] = 'Passport Number';
if (empty($profile['passport_expiry'])) $missingFields[] = 'Passport Expiry';

$profileComplete = empty($missingFields);

if (!$profileComplete) {
    $_SESSION['apply_return_url'] = BASE_URL . 'apply.php?vacancy_id=' . $vacancyId;
    set_flash('error', 'Please complete these profile fields: ' . implode(', ', $missingFields));
    redirect(BASE_URL . 'applicant/profile.php');
}

$errors = [];
$availableSkills = get_available_skills($pdo);
$experienceOptions = ['Fresher', 'Less than 1 year', '1–2 years', '3–5 years', 'More than 5 years'];
$jobExperience = $_POST['job_experience'] ?? '';
$jobSkills = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (!in_array($jobExperience, $experienceOptions, true)) {
        $errors[] = 'Please select your experience for this job.';
    }
    $jobSkills = save_skill_selection($pdo, $_POST['job_skills'] ?? []);
    if (!$errors) {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO applications (applicant_id, vacancy_id, job_experience, job_skills, status, current_stage)
                                VALUES (?, ?, ?, ?, 'submitted', 'Application Submitted')");
        $stmt->execute([current_user_id(), $vacancyId, $jobExperience, $jobSkills]);
        $applicationId = $pdo->lastInsertId();

        ensure_stage_rows($pdo, $applicationId);

        // Handle document uploads tied to this application
        $docTypes = [
            'cv' => 'CV',
            'passport' => 'Passport',
            'photo' => 'Photograph',
            'education_cert' => 'Education Certificate',
            'experience_cert' => 'Experience Certificate',
        ];
        foreach ($docTypes as $field => $label) {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "$label is required.";
        continue;
    }

    $err = null;
    $allowed = $field === 'photo' ? ALLOWED_IMG_TYPES : ALLOWED_DOC_TYPES;
    $path = handle_upload($field, 'other', $allowed, $err);

    if ($path) {
        $ins = $pdo->prepare("INSERT INTO documents (applicant_id, application_id, document_type, file_path, original_name)
                               VALUES (?, ?, ?, ?, ?)");
        $ins->execute([
            current_user_id(),
            $applicationId,
            $label,
            $path,
            $_FILES[$field]['name'] ?? null
        ]);
    } elseif ($err) {
        $errors[] = "$label: $err";
    }
}

        if ($errors) {
            $pdo->rollBack();
        } else {
            $pdo->commit();
            create_notification($pdo, current_user_id(), 'Application Submitted',
                'Your application for "' . $job['job_title'] . '" (' . $job['country'] . ') has been submitted successfully.',
                $applicationId);
            set_flash('success', 'Your application has been submitted successfully! You can track its progress from your dashboard.');
            redirect(BASE_URL . 'applicant/tracking.php?id=' . $applicationId);
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors[] = 'Something went wrong while submitting your application. Please try again.';
    }
    }
}

$pageTitle = 'Apply - ' . $job['job_title'];
include __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <h2 class="fw-bold mb-0">Apply for <?= e($job['job_title']) ?></h2>
    <p class="mb-0 opacity-75"><?= e($job['country']) ?> &bull; <?= format_money($job['salary'], $job['currency']) ?>/month</p>
  </div>
</div>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">

   

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm border-0">
        <div class="card-body p-4">
          <h5 class="fw-bold mb-3">Applicant Information (from your profile)</h5>
          <div class="row small mb-4">
            <div class="col-md-6 mb-2"><span class="text-muted">Name:</span> <strong><?= e(current_name()) ?></strong></div>
            <div class="col-md-6 mb-2"><span class="text-muted">Email:</span> <strong><?= e($_SESSION['email']) ?></strong></div>
            <div class="col-md-6 mb-2"><span class="text-muted">Education:</span> <strong><?= e($profile['education'] ?? '-') ?: '-' ?></strong></div>
            <div class="col-md-6 mb-2"><span class="text-muted">Skills:</span> <strong><?= e($profile['skills'] ?? '-') ?: '-' ?></strong></div>
          </div>

          <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="vacancy_id" value="<?= $vacancyId ?>">

            <h6 class="fw-bold mb-3">Job-specific Information</h6>
            <p class="text-muted small">Your answers here are used to assess your suitability for this particular vacancy.</p>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Your experience in this job field *</label>
                <select name="job_experience" class="form-select" required>
                  <option value="">Select experience</option>
                  <?php foreach ($experienceOptions as $option): ?>
                    <option value="<?= e($option) ?>" <?= $jobExperience === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Skills relevant to this job</label>
                <div class="border rounded p-3" style="max-height: 190px; overflow-y: auto;">
                  <?php foreach ($availableSkills as $index => $skill): ?>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="job_skills[]" id="job-skill-<?= (int) $index ?>" value="<?= e($skill) ?>" <?= in_array($skill, array_map('trim', explode(',', $jobSkills)), true) ? 'checked' : '' ?>>
                      <label class="form-check-label" for="job-skill-<?= (int) $index ?>"><?= e($skill) ?></label>
                    </div>
                  <?php endforeach; ?>
                </div>
                <small class="text-muted">Tick all skills you have that are relevant to this job.</small>
              </div>
            </div>

            <h6 class="fw-bold mb-3">Upload Recruitment Documents</h6>
            <p class="text-muted small">PDF, JPG or PNG only. Max 5MB per file. All documents are kept private and
              visible only to authorized recruiters/administrators.</p>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">CV / Resume</label>
                <input type="file" name="cv" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Passport Copy</label>
                <input type="file" name="passport" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Photograph</label>
                <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Educational Certificate</label>
                <input type="file" name="education_cert" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Experience Certificate</label>
                <input type="file" name="experience_cert" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
              </div>
            </div>

            <div class="form-check mt-4">
              <input class="form-check-input" type="checkbox" required id="declare">
              <label class="form-check-label small" for="declare">
                I declare that the information provided is true and correct to the best of my knowledge.
              </label>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">
              <i class="bi bi-send-check"></i> Submit Application
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
