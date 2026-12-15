<?php
require_once __DIR__ . '/../includes/init.php';
require_login('recruiter');

$errors = [];
$vac = ['currency' => 'USD', 'employment_type' => 'Full-Time', 'gender_requirement' => 'Any', 'status' => 'pending', 'vacancies_count' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $newSkillInput = is_string($_POST['new_skill'] ?? null) ? trim($_POST['new_skill']) : '';
    if (strlen($newSkillInput) > 100) $errors[] = 'A skill name must be 100 characters or fewer.';
    $selectedSkills = save_skill_selection($pdo, $_POST['skills'] ?? [], strlen($newSkillInput) <= 100 ? $newSkillInput : '', true);

    $vac = [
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
        'status' => $_POST['status'] ?? 'pending',
        'other_requirements' => trim($_POST['other_requirements'] ?? ''),
    ];

    if ($vac['job_title'] === '') $errors[] = 'Job title is required.';
    if ($vac['country'] === '') $errors[] = 'Destination country is required.';

    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        $err = null;
        $imagePath = handle_upload('image', 'vacancy_images', ALLOWED_IMG_TYPES, $err);
        if (!$imagePath && $err) $errors[] = $err;
    }

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO vacancies
            (recruiter_id, employer_id, job_title, country, category, vacancies_count, salary, currency,
             employment_type, qualification, experience, skills, description, requirements, working_hours,
             overtime, accommodation, food, transportation, contract_duration, age_requirement, gender_requirement,
             other_requirements, image, status, deadline)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            current_user_id(), $vac['employer_id'], $vac['job_title'], $vac['country'], $vac['category'],
            $vac['vacancies_count'], $vac['salary'], $vac['currency'], $vac['employment_type'], $vac['qualification'],
            $vac['experience'], $vac['skills'], $vac['description'], $vac['requirements'], $vac['working_hours'],
            $vac['overtime'], $vac['accommodation'], $vac['food'], $vac['transportation'], $vac['contract_duration'],
            $vac['age_requirement'], $vac['gender_requirement'], $vac['other_requirements'], $imagePath,
            $vac['status'], $vac['deadline'],
        ]);
        set_flash('success', 'Vacancy created successfully.');
        redirect(BASE_URL . 'recruiter/vacancies.php');
    }
}

$employers = $pdo->query("SELECT * FROM employers ORDER BY company_name")->fetchAll();
$availableSkills = get_available_skills($pdo);

$pageTitle = 'Add Vacancy';
$activeMenu = 'add-vacancy';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <?php include __DIR__ . '/../includes/vacancy_form_fields.php'; ?>
      <button type="submit" class="btn btn-primary px-4 mt-4"><i class="bi bi-save"></i> Create Vacancy</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
