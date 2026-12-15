<?php
require_once __DIR__ . '/../includes/init.php';
require_login('recruiter');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM vacancies WHERE id = ? AND recruiter_id = ?");
$stmt->execute([$id, current_user_id()]);
$vac = $stmt->fetch();

if (!$vac) { set_flash('error', 'Vacancy not found or access denied.'); redirect(BASE_URL . 'recruiter/vacancies.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $newSkillInput = is_string($_POST['new_skill'] ?? null) ? trim($_POST['new_skill']) : '';
    if (strlen($newSkillInput) > 100) $errors[] = 'A skill name must be 100 characters or fewer.';
    $selectedSkills = save_skill_selection($pdo, $_POST['skills'] ?? [], strlen($newSkillInput) <= 100 ? $newSkillInput : '', true);

    $data = [
        'job_title' => trim($_POST['job_title'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'employer_id' => $_POST['employer_id'] ?: null,
        'category' => trim($_POST['category'] ?? ''),
        'vacancies_count' => (int) ($_POST['vacancies_count'] ?? 1),
        'salary' => $_POST['salary'] !== '' ? (float) $_POST['salary'] : null,
        'currency' => $_POST['currency'] ?? 'USD',
        'employment_type' => $_POST['employment_type'] ?? 'Full-Time',
        'qualification' => trim($_POST['qualification'] ?? ''),
        'experience' => trim($_POST['experience'] ?? ''),
        'skills' => $selectedSkills,
        'description' => trim($_POST['description'] ?? ''),
        'requirements' => trim($_POST['requirements'] ?? ''),
        'working_hours' => trim($_POST['working_hours'] ?? ''),
        'overtime' => trim($_POST['overtime'] ?? ''),
        'contract_duration' => trim($_POST['contract_duration'] ?? ''),
        'accommodation' => trim($_POST['accommodation'] ?? ''),
        'food' => trim($_POST['food'] ?? ''),
        'transportation' => trim($_POST['transportation'] ?? ''),
        'age_requirement' => trim($_POST['age_requirement'] ?? ''),
        'gender_requirement' => $_POST['gender_requirement'] ?? 'Any',
        'deadline' => $_POST['deadline'] ?: null,
        'status' => $_POST['status'] ?? $vac['status'],
        'other_requirements' => trim($_POST['other_requirements'] ?? ''),
    ];

    if ($data['job_title'] === '') $errors[] = 'Job title is required.';
    if ($data['country'] === '') $errors[] = 'Destination country is required.';

    $imagePath = $vac['image'];
    if (!empty($_FILES['image']['name'])) {
        $err = null;
        $newImg = handle_upload('image', 'vacancy_images', ALLOWED_IMG_TYPES, $err);
        if ($newImg) $imagePath = $newImg;
        elseif ($err) $errors[] = $err;
    }

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE vacancies SET employer_id=?, job_title=?, country=?, category=?, vacancies_count=?,
            salary=?, currency=?, employment_type=?, qualification=?, experience=?, skills=?, description=?, requirements=?,
            working_hours=?, overtime=?, accommodation=?, food=?, transportation=?, contract_duration=?, age_requirement=?,
            gender_requirement=?, other_requirements=?, image=?, status=?, deadline=? WHERE id = ? AND recruiter_id = ?");
        $stmt->execute([
            $data['employer_id'], $data['job_title'], $data['country'], $data['category'], $data['vacancies_count'],
            $data['salary'], $data['currency'], $data['employment_type'], $data['qualification'], $data['experience'],
            $data['skills'], $data['description'], $data['requirements'], $data['working_hours'], $data['overtime'],
            $data['accommodation'], $data['food'], $data['transportation'], $data['contract_duration'],
            $data['age_requirement'], $data['gender_requirement'], $data['other_requirements'], $imagePath,
            $data['status'], $data['deadline'], $id, current_user_id(),
        ]);
        set_flash('success', 'Vacancy updated successfully.');
        redirect(BASE_URL . 'recruiter/vacancies.php');
    }
    $vac = array_merge($vac, $data, ['image' => $imagePath]);
}

$employers = $pdo->query("SELECT * FROM employers ORDER BY company_name")->fetchAll();
$availableSkills = get_available_skills($pdo);

$pageTitle = 'Edit Vacancy';
$activeMenu = 'vacancies';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <?php include __DIR__ . '/../includes/vacancy_form_fields.php'; ?>
      <button type="submit" class="btn btn-primary px-4 mt-4"><i class="bi bi-save"></i> Update Vacancy</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
