<?php
require_once __DIR__ . '/includes/init.php';

// ---- Read filters ----
$q            = trim($_GET['q'] ?? '');
$country      = trim($_GET['country'] ?? '');
$category     = trim($_GET['category'] ?? '');
$minSalary    = $_GET['min_salary'] ?? '';
$maxSalary    = $_GET['max_salary'] ?? '';
$qualification= trim($_GET['qualification'] ?? '');
$experience   = trim($_GET['experience'] ?? '');
$empType      = trim($_GET['employment_type'] ?? '');
$gender       = trim($_GET['gender'] ?? '');
$sort         = trim($_GET['sort'] ?? 'newest');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 6;

$where = ["v.status = 'published'", "(v.deadline IS NULL OR v.deadline >= CURDATE())"];
$params = [];

if ($q !== '') {
    $where[] = "(v.job_title LIKE ? OR v.description LIKE ? OR v.skills LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($country !== '') { $where[] = "v.country = ?"; $params[] = $country; }
if ($category !== '') { $where[] = "v.category = ?"; $params[] = $category; }
if ($minSalary !== '') { $where[] = "v.salary >= ?"; $params[] = (float)$minSalary; }
if ($maxSalary !== '') { $where[] = "v.salary <= ?"; $params[] = (float)$maxSalary; }
if ($qualification !== '') { $where[] = "v.qualification LIKE ?"; $params[] = "%$qualification%"; }
if ($experience !== '') { $where[] = "v.experience LIKE ?"; $params[] = "%$experience%"; }
if ($empType !== '') { $where[] = "v.employment_type = ?"; $params[] = $empType; }
if ($gender !== '') { $where[] = "v.gender_requirement = ?"; $params[] = $gender; }

$whereSql = implode(' AND ', $where);

$orderSql = match ($sort) {
    'salary_high' => 'v.salary DESC',
    'salary_low'  => 'v.salary ASC',
    'deadline'    => 'v.deadline ASC',
    default       => 'v.created_at DESC',
};

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM vacancies v WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT v.*, e.company_name FROM vacancies v LEFT JOIN employers e ON v.employer_id = e.id
        WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM vacancies WHERE category IS NOT NULL AND category <> '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Applied vacancy IDs for logged-in applicant
$appliedIds = [];
if (is_logged_in() && current_role() === 'applicant') {
    $s = $pdo->prepare("SELECT vacancy_id FROM applications WHERE applicant_id = ?");
    $s->execute([current_user_id()]);
    $appliedIds = $s->fetchAll(PDO::FETCH_COLUMN);
}

function qs($overrides = []) {
    $params = array_merge($_GET, $overrides);
    return '?' . http_build_query($params);
}

$pageTitle = 'Find Jobs';
include __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <h2 class="fw-bold mb-0">Find Foreign Employment Jobs</h2>
    <p class="mb-0 opacity-75">Search and filter verified vacancies across the Gulf region</p>
  </div>
</div>

<div class="container py-5">
  <div class="row g-4">
    <!-- FILTER SIDEBAR -->
    <div class="col-lg-3">
      <form method="GET" class="filter-card p-4 shadow-sm">
        <h6 class="fw-bold mb-3"><i class="bi bi-funnel"></i> Filter Jobs</h6>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Search</label>
          <input type="text" name="q" class="form-control" placeholder="Job title, skill..." value="<?= e($q) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Country</label>
          <select name="country" class="form-select">
            <option value="">All Countries</option>
            <?php foreach (GULF_COUNTRIES as $c): ?>
              <option value="<?= e($c) ?>" <?= $country === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Job Category</label>
          <select name="category" class="form-select">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Salary Range</label>
          <div class="d-flex gap-2">
            <input type="number" name="min_salary" class="form-control" placeholder="Min" value="<?= e($minSalary) ?>">
            <input type="number" name="max_salary" class="form-control" placeholder="Max" value="<?= e($maxSalary) ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Qualification</label>
          <input type="text" name="qualification" class="form-control" placeholder="e.g. SEE Passed" value="<?= e($qualification) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Experience</label>
          <input type="text" name="experience" class="form-control" placeholder="e.g. 2 years" value="<?= e($experience) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Employment Type</label>
          <select name="employment_type" class="form-select">
            <option value="">Any</option>
            <?php foreach (['Full-Time','Part-Time','Contract'] as $t): ?>
              <option value="<?= $t ?>" <?= $empType === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Gender</label>
          <select name="gender" class="form-select">
            <option value="">Any</option>
            <?php foreach (['Male','Female','Any'] as $g): ?>
              <option value="<?= $g ?>" <?= $gender === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary w-100 mb-2"><i class="bi bi-search"></i> Apply Filters</button>
        <a href="<?= BASE_URL ?>jobs.php" class="btn btn-outline-secondary w-100">Clear Filters</a>
      </form>
    </div>

    <!-- JOB LIST -->
    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <p class="text-muted mb-0"><?= $total ?> vacancy(ies) found</p>
        <form method="GET" class="d-flex align-items-center gap-2">
          <?php foreach ($_GET as $k => $v): if ($k === 'sort' || $k === 'page') continue; ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
          <?php endforeach; ?>
          <label class="small text-muted mb-0">Sort by:</label>
          <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
            <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest</option>
            <option value="salary_high" <?= $sort==='salary_high'?'selected':'' ?>>Salary: High to Low</option>
            <option value="salary_low" <?= $sort==='salary_low'?'selected':'' ?>>Salary: Low to High</option>
            <option value="deadline" <?= $sort==='deadline'?'selected':'' ?>>Deadline Soonest</option>
          </select>
        </form>
      </div>

      <div class="row g-4">
        <?php if (!$jobs): ?>
          <div class="col-12 text-center py-5">
            <i class="bi bi-emoji-frown display-4 text-muted"></i>
            <p class="text-muted mt-3">No vacancies match your search criteria.</p>
          </div>
        <?php endif; ?>
        <?php foreach ($jobs as $job): ?>
          <div class="col-md-6">
            <div class="card job-card h-100 shadow-sm border-0">
              <div class="job-card-img">
                <?php if ($job['image']): ?>
                  <img src="<?= UPLOAD_URL . e($job['image']) ?>" alt="<?= e($job['job_title']) ?>">
                <?php else: ?>
                  <div class="job-card-img-placeholder"><i class="bi bi-briefcase"></i></div>
                <?php endif; ?>
                <span class="badge bg-primary country-badge"><?= e($job['country']) ?></span>
              </div>
              <div class="card-body d-flex flex-column">
                <h5 class="card-title mb-1"><?= e($job['job_title']) ?></h5>
                <p class="text-muted small mb-2"><?= e($job['company_name'] ?? 'Confidential Employer') ?></p>
                <ul class="list-unstyled small text-muted mb-3 flex-grow-1">
                  <li><i class="bi bi-cash-coin text-primary"></i> <?= format_money($job['salary'], $job['currency']) ?>/month</li>
                  <li><i class="bi bi-people text-primary"></i> <?= (int)$job['vacancies_count'] ?> Vacancies</li>
                  <li><i class="bi bi-mortarboard text-primary"></i> <?= e($job['qualification'] ?: 'Not specified') ?></li>
                  <li><i class="bi bi-award text-primary"></i> <?= e($job['experience'] ?: 'Any') ?> experience</li>
                  <li><i class="bi bi-calendar-event text-primary"></i> Deadline: <?= $job['deadline'] ? date('d M Y', strtotime($job['deadline'])) : 'Open' ?></li>
                </ul>
                <div class="d-flex gap-2">
                  <a href="<?= BASE_URL ?>job-details.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary flex-fill">View Details</a>
                  <?php if (in_array($job['id'], $appliedIds)): ?>
                    <button class="btn btn-secondary flex-fill" disabled>Already Applied</button>
                  <?php else: ?>
                    <a href="<?= BASE_URL ?>job-details.php?id=<?= $job['id'] ?>#apply" class="btn btn-primary flex-fill">Apply Now</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav class="mt-5">
          <ul class="pagination justify-content-center">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= qs(['page' => $page - 1]) ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= qs(['page' => $i]) ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= qs(['page' => $page + 1]) ?>">Next</a>
            </li>
          </ul>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
