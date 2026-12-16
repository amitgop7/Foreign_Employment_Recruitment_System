<?php
// Expects $vac (assoc array, possibly with empty defaults) and $employers (array of employers)
$vac = $vac ?? [];
$get = fn($key, $default = '') => e($vac[$key] ?? $default);
?>
<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label small fw-semibold">Job Title / Position *</label>
    <input type="text" name="job_title" class="form-control" value="<?= $get('job_title') ?>" required>
  </div>
  <div class="col-md-6">
    <label class="form-label small fw-semibold">Destination Country *</label>
    <select name="country" class="form-select" required>
      <option value="">Select Country</option>
      <?php foreach (GULF_COUNTRIES as $c): ?>
        <option value="<?= $c ?>" <?= ($vac['country'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
      <?php endforeach; ?>
      <option value="Other" <?= isset($vac['country']) && !in_array($vac['country'], GULF_COUNTRIES) && $vac['country'] !== '' ? 'selected' : '' ?>>Other</option>
    </select>
  </div>

  <div class="col-md-6">
    <label class="form-label small fw-semibold">Employer / Company</label>
    <select name="employer_id" class="form-select">
      <option value="">-- Select or leave blank --</option>
      <?php foreach ($employers as $emp): ?>
        <option value="<?= $emp['id'] ?>" <?= (isset($vac['employer_id']) && (int)$vac['employer_id'] === (int)$emp['id']) ? 'selected' : '' ?>>
          <?= e($emp['company_name']) ?> (<?= e($emp['country']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-6">
    <label class="form-label small fw-semibold">Job Category</label>
    <input type="text" name="category" class="form-control" placeholder="e.g. Construction, Hospitality" value="<?= $get('category') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label small fw-semibold">Number of Vacancies *</label>
    <input type="number" name="vacancies_count" class="form-control" min="1" value="<?= $get('vacancies_count', 1) ?>" required>
  </div>
  <div class="col-md-3">
    <label class="form-label small fw-semibold">Salary</label>
    <input type="number" step="0.01" name="salary" class="form-control" value="<?= $get('salary') ?>">
  </div>
  <div class="col-md-3">
    <label class="form-label small fw-semibold">Currency</label>
    <select name="currency" class="form-select">
      <?php foreach (['USD','QAR','SAR','AED','KWD','BHD','OMR'] as $cur): ?>
        <option value="<?= $cur ?>" <?= ($vac['currency'] ?? 'USD') === $cur ? 'selected' : '' ?>><?= $cur ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label small fw-semibold">Employment Type</label>
    <select name="employment_type" class="form-select">
      <?php foreach (['Full-Time','Part-Time','Contract'] as $t): ?>
        <option value="<?= $t ?>" <?= ($vac['employment_type'] ?? 'Full-Time') === $t ? 'selected' : '' ?>><?= $t ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label small fw-semibold">Required Qualification</label>
    <select name="qualification" class="form-select">
      <option value="">No minimum qualification specified</option>
      <?php foreach (['Below SEE', 'SEE / SLC', 'Plus Two / Intermediate', 'Bachelor Degree', 'Technical/Vocational Certificate'] as $qualification): ?>
        <option value="<?= e($qualification) ?>" <?= ((($qualification === 'Below SEE') && in_array(($vac['qualification'] ?? ''), ['Below SEE', 'Below SEE / SLC'], true)) || (($qualification === 'SEE / SLC') && in_array(($vac['qualification'] ?? ''), ['SEE / SLC', 'SEE Passed', 'SEE', 'SLC'], true)) || (($qualification === 'Plus Two / Intermediate') && in_array(($vac['qualification'] ?? ''), ['Plus Two / Intermediate', '+2 / Intermediate', 'Plus Two', 'Intermediate'], true)) || (($qualification === 'Bachelor Degree') && in_array(($vac['qualification'] ?? ''), ['Bachelor Degree', 'Bachelor'], true)) || (($qualification === 'Technical/Vocational Certificate') && ($vac['qualification'] ?? '') === 'Technical/Vocational Certificate')) ? 'selected' : '' ?>><?= e($qualification) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label small fw-semibold">Required Experience</label>
    <select name="experience" class="form-select">
      <?php foreach (['' => 'No minimum experience', 'Fresher' => 'Fresher (No experience)', 'Less than 1 year' => 'Less than 1 year', '1–2 years' => '1–2 years', '3–5 years' => '3–5 years', 'More than 5 years' => 'More than 5 years'] as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= ((($value === '1–2 years') && in_array(($vac['experience'] ?? ''), ['1–2 years', '1-2 years', '1 year', '2 years'], true)) || (($value === '3–5 years') && in_array(($vac['experience'] ?? ''), ['3–5 years', '3-5 years', '3 years'], true)) || (($value === 'More than 5 years') && in_array(($vac['experience'] ?? ''), ['More than 5 years', '5+ years'], true)) || (($value === 'Fresher') && in_array(($vac['experience'] ?? ''), ['Fresher', 'No experience'], true)) || (($value === 'Less than 1 year') && ($vac['experience'] ?? '') === 'Less than 1 year') || ($value === '' && empty($vac['experience']))) ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label small fw-semibold">Required Skills</label>
    <?php
      $selectedSkillNames = array_filter(array_map('trim', explode(',', (string) ($vac['skills'] ?? ''))));
      $skillOptions = array_unique(array_merge($availableSkills ?? [], $selectedSkillNames));
    ?>
    <div class="border rounded p-3" style="max-height: 190px; overflow-y: auto;" id="vacancy-skill-options">
      <?php foreach ($skillOptions as $index => $skill): ?>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="skills[]" id="vacancy-skill-<?= (int) $index ?>" value="<?= e($skill) ?>" <?= in_array($skill, $selectedSkillNames, true) ? 'checked' : '' ?>>
          <label class="form-check-label" for="vacancy-skill-<?= (int) $index ?>"><?= e($skill) ?></label>
        </div>
      <?php endforeach; ?>
    </div>
    <small class="text-muted d-block mt-1">Tick all skills required for this vacancy.</small>
    <label class="form-label small fw-semibold mt-2" for="new-vacancy-skill">Add a skill</label>
    <div class="input-group">
      <input type="text" id="new-vacancy-skill" class="form-control" maxlength="100" placeholder="Type a skill and press Enter">
      <button type="button" class="btn btn-outline-primary" id="add-vacancy-skill">Add</button>
    </div>
    <small class="text-muted">New skills are added to this list and saved for future vacancies when you save the form.</small>
    <div class="small text-danger mt-1" id="vacancy-skill-error" role="status"></div>
  </div>

  <script>
  (() => {
    const input = document.getElementById('new-vacancy-skill');
    const addButton = document.getElementById('add-vacancy-skill');
    const list = document.getElementById('vacancy-skill-options');
    const error = document.getElementById('vacancy-skill-error');
    if (!input || !addButton || !list) return;

    const addSkill = () => {
      const name = input.value.trim();
      error.textContent = '';
      if (!name) return;
      if (name.length > 100) {
        error.textContent = 'A skill name must be 100 characters or fewer.';
        return;
      }

      const existing = Array.from(list.querySelectorAll('input[type="checkbox"]'))
        .find(checkbox => checkbox.value.toLowerCase() === name.toLowerCase());
      if (existing) {
        existing.checked = true;
        input.value = '';
        input.focus();
        return;
      }

      const wrapper = document.createElement('div');
      wrapper.className = 'form-check';
      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.className = 'form-check-input';
      checkbox.name = 'skills[]';
      checkbox.value = name;
      checkbox.id = 'vacancy-skill-new-' + Date.now();
      checkbox.checked = true;

      const label = document.createElement('label');
      label.className = 'form-check-label';
      label.htmlFor = checkbox.id;
      label.textContent = name;

      wrapper.append(checkbox, label);
      list.appendChild(wrapper);
      input.value = '';
      input.focus();
    };

    addButton.addEventListener('click', addSkill);
    input.addEventListener('keydown', event => {
      if (event.key === 'Enter') {
        event.preventDefault();
        addSkill();
      }
    });
  })();
  </script>

  <div class="col-12">
    <label class="form-label small fw-semibold">Job Description</label>
    <textarea name="description" class="form-control" rows="3"><?= $get('description') ?></textarea>
  </div>
  <div class="col-12">
    <label class="form-label small fw-semibold">Job Requirements</label>
    <textarea name="requirements" class="form-control" rows="3"><?= $get('requirements') ?></textarea>
  </div>

  <div class="col-md-4">
    <label class="form-label small fw-semibold">Working Hours</label>
    <input type="text" name="working_hours" class="form-control" placeholder="e.g. 8 hours/day, 6 days/week" value="<?= $get('working_hours') ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label small fw-semibold">Overtime Information</label>
    <input type="text" name="overtime" class="form-control" value="<?= $get('overtime') ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label small fw-semibold">Contract Duration</label>
    <input type="text" name="contract_duration" class="form-control" placeholder="e.g. 2 years" value="<?= $get('contract_duration') ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label small fw-semibold">Accommodation</label>
    <input type="text" name="accommodation" class="form-control" value="<?= $get('accommodation') ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label small fw-semibold">Food</label>
    <input type="text" name="food" class="form-control" value="<?= $get('food') ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label small fw-semibold">Transportation</label>
    <input type="text" name="transportation" class="form-control" value="<?= $get('transportation') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label small fw-semibold">Age Requirement</label>
    <input type="text" name="age_requirement" class="form-control" placeholder="e.g. 20-40 years" value="<?= $get('age_requirement') ?>">
  </div>
  <div class="col-md-3">
    <label class="form-label small fw-semibold">Gender Requirement</label>
    <select name="gender_requirement" class="form-select">
      <?php foreach (['Any','Male','Female'] as $g): ?>
        <option value="<?= $g ?>" <?= ($vac['gender_requirement'] ?? 'Any') === $g ? 'selected' : '' ?>><?= $g ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label small fw-semibold">Application Deadline</label>
    <input type="date" name="deadline" class="form-control" value="<?= $get('deadline') ?>">
  </div>
  <div class="col-md-3">
    <label class="form-label small fw-semibold">Status</label>
    <select name="status" class="form-select">
      <?php foreach (['draft'=>'Draft','pending'=>'Pending Approval','published'=>'Published','closed'=>'Closed'] as $val=>$label): ?>
        <option value="<?= $val ?>" <?= ($vac['status'] ?? 'pending') === $val ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-12">
    <label class="form-label small fw-semibold">Other Requirements</label>
    <textarea name="other_requirements" class="form-control" rows="2"><?= $get('other_requirements') ?></textarea>
  </div>

  <div class="col-md-6">
    <label class="form-label small fw-semibold">Vacancy Image</label>
    <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
    <?php if (!empty($vac['image'])): ?>
      <img src="<?= UPLOAD_URL . e($vac['image']) ?>" class="mt-2 rounded" style="height:80px">
    <?php endif; ?>
  </div>
</div>
