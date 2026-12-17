<?php
require_once __DIR__ . '/../includes/init.php';
require_login('applicant');

$uid = current_user_id();
$errors = [];
$experienceOptions = ['Fresher', 'Less than 1 year', '1–2 years', '3–5 years', 'More than 5 years'];

$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

$profStmt = $pdo->prepare("SELECT * FROM applicants WHERE user_id = ?");
$profStmt->execute([$uid]);
$profile = $profStmt->fetch();
if (!$profile) {
    $pdo->prepare("INSERT INTO applicants (user_id) VALUES (?)")->execute([$uid]);
    $profStmt->execute([$uid]);
    $profile = $profStmt->fetch();
}

$availableSkills = get_available_skills($pdo);
$profileSkills = matching_split_skills($profile['skills'] ?? '');
// Keep any skills entered before this checkbox update visible and selectable.
$availableSkills = array_values(array_unique(array_merge($availableSkills, $profileSkills)));
$selectedProfileSkills = $_POST['skills'] ?? $profileSkills;
$profileExperience = trim($profile['experience'] ?? '');
$experienceValue = $_POST['experience'] ?? $profileExperience;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dob = $_POST['date_of_birth'] ?: null;
    $gender = $_POST['gender'] ?: null;
    $address = trim($_POST['address'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $municipality = trim($_POST['municipality'] ?? '');
    $educationOptions = ['Below SEE', 'SEE / SLC', 'Plus Two / Intermediate', 'Bachelor Degree', 'Technical/Vocational Certificate'];
    $education = trim($_POST['education'] ?? '');
    if (!in_array($education, $educationOptions, true)) $errors[] = 'Please select a valid highest qualification.';
    $experience = trim($_POST['experience'] ?? '');
    if ($experience !== '' && !in_array($experience, $experienceOptions, true) && $experience !== $profileExperience) {
        $errors[] = 'Please select a valid work experience range.';
    }
    $skills = save_skill_selection($pdo, $_POST['skills'] ?? [], '', true);
    $passportNo = trim($_POST['passport_number'] ?? '');
    $passportExp = $_POST['passport_expiry'] ?: null;

    if ($name === '') $errors[] = 'Full name is required.';

    $photoPath = $profile['profile_photo'];
    if (!empty($_FILES['profile_photo']['name'])) {
        $err = null;
        $uploaded = handle_upload('profile_photo', 'photo', ALLOWED_IMG_TYPES, $err);
        if ($uploaded) $photoPath = $uploaded;
        elseif ($err) $errors[] = 'Profile photo: ' . $err;
    }

    if (!$errors) {
        $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?")->execute([$name, $phone, $uid]);

        $stmt = $pdo->prepare("UPDATE applicants SET date_of_birth=?, gender=?, address=?, province=?, district=?,
            municipality=?, education=?, experience=?, skills=?, passport_number=?, passport_expiry=?, profile_photo=?
            WHERE user_id = ?");
        $stmt->execute([$dob, $gender, $address, $province, $district, $municipality, $education, $experience,
            $skills, $passportNo, $passportExp, $photoPath, $uid]);

        $_SESSION['name'] = $name;

        if (!empty($_SESSION['apply_return_url'])) {
          $returnUrl = $_SESSION['apply_return_url'];
          unset($_SESSION['apply_return_url']);
          set_flash('success', 'Profile updated successfully. You can now continue your application.');
          redirect($returnUrl);
        }

        set_flash('success', 'Profile updated successfully.');
        redirect(BASE_URL . 'applicant/profile.php');
    }
}

$pageTitle = 'My Profile';
$activeMenu = 'profile';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="d-flex align-items-center gap-4 mb-4">
        <?php if ($profile['profile_photo']): ?>
          <img src="<?= UPLOAD_URL . e($profile['profile_photo']) ?>" class="rounded-circle" style="width:90px;height:90px;object-fit:cover" alt="">
        <?php else: ?>
          <div class="avatar-circle-lg"><?= e(strtoupper(substr($user['name'],0,1))) ?></div>
        <?php endif; ?>
        <div>
          <label class="form-label small fw-semibold">Update Profile Photo</label>
          <input type="file" name="profile_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
        </div>
      </div>

      <h6 class="fw-bold border-bottom pb-2 mb-3">Personal Information</h6>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Email</label>
          <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Phone Number</label>
          <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label small">Date of Birth</label>
          <input type="date" name="date_of_birth" class="form-control" value="<?= e($profile['date_of_birth']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label small">Gender</label>
          <select name="gender" class="form-select">
            <option value="">Select</option>
            <?php foreach (['Male','Female','Other'] as $g): ?>
              <option value="<?= $g ?>" <?= $profile['gender']===$g?'selected':'' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <h6 class="fw-bold border-bottom pb-2 mb-3 mt-4">Address</h6>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label small">Province</label>
          <input type="text" name="province" class="form-control" value="<?= e($profile['province']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small">District</label>
          <input type="text" name="district" class="form-control" value="<?= e($profile['district']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small">Municipality</label>
          <input type="text" name="municipality" class="form-control" value="<?= e($profile['municipality']) ?>">
        </div>
        <div class="col-12">
          <label class="form-label small">Full Address</label>
          <input type="text" name="address" class="form-control" value="<?= e($profile['address']) ?>">
        </div>
      </div>

      <h6 class="fw-bold border-bottom pb-2 mb-3 mt-4">Education, Skills &amp; Experience</h6>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small">Highest Qualification</label>
          <select name="education" class="form-select" required>
            <option value="">Select highest qualification</option>
            <?php foreach (['Below SEE', 'SEE / SLC', 'Plus Two / Intermediate', 'Bachelor Degree', 'Technical/Vocational Certificate'] as $qualification): ?>
              <option value="<?= e($qualification) ?>" <?= ($qualification === 'Below SEE' && in_array(($profile['education'] ?? ''), ['Below SEE', 'Below SEE / SLC'], true)) || ($qualification === 'SEE / SLC' && in_array(($profile['education'] ?? ''), ['SEE / SLC', 'SEE Passed', 'SEE', 'SLC'], true)) || ($qualification === 'Plus Two / Intermediate' && in_array(($profile['education'] ?? ''), ['Plus Two / Intermediate', '+2 / Intermediate', 'Plus Two', 'Intermediate'], true)) || ($qualification === 'Bachelor Degree' && in_array(($profile['education'] ?? ''), ['Bachelor Degree', 'Bachelor'], true)) || ($qualification === 'Technical/Vocational Certificate' && in_array(($profile['education'] ?? ''), ['Technical/Vocational Certificate'], true)) ? 'selected' : '' ?>><?= e($qualification) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Skills</label>
          <div class="border rounded p-3" style="max-height:220px;overflow-y:auto">
            <?php if (!$availableSkills): ?>
              <span class="text-muted small">No skills available yet.</span>
            <?php else: ?>
              <div class="row g-2">
                <?php foreach ($availableSkills as $skill): ?>
                  <div class="col-sm-6">
                    <label class="form-check">
                      <input class="form-check-input" type="checkbox" name="skills[]" value="<?= e($skill) ?>" <?= in_array($skill, $selectedProfileSkills, true) ? 'checked' : '' ?>>
                      <span class="form-check-label"><?= e($skill) ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
          <small class="text-muted">Select all skills you have.</small>
        </div>
        <div class="col-12">
          <label class="form-label small">Work Experience</label>
          <select name="experience" class="form-select">
            <option value="">Select total work experience</option>
            <?php if ($profileExperience !== '' && !in_array($profileExperience, $experienceOptions, true)): ?>
              <option value="<?= e($profileExperience) ?>" <?= $experienceValue === $profileExperience ? 'selected' : '' ?>>Previously entered: <?= e($profileExperience) ?></option>
            <?php endif; ?>
            <?php foreach ($experienceOptions as $option): ?>
              <option value="<?= e($option) ?>" <?= $experienceValue === $option ? 'selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <h6 class="fw-bold border-bottom pb-2 mb-3 mt-4">Passport Information</h6>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small">Passport Number</label>
          <input type="text" name="passport_number" class="form-control" value="<?= e($profile['passport_number']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label small">Passport Expiry Date</label>
          <input type="date" name="passport_expiry" class="form-control" value="<?= e($profile['passport_expiry']) ?>">
        </div>
      </div>

      <button type="submit" class="btn btn-primary px-4 mt-4"><i class="bi bi-save"></i> Save Profile</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
