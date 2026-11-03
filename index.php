<?php


require_once __DIR__ . '/includes/init.php';

// Featured vacancies (latest 6 published)
$featured = $pdo->query("
    SELECT v.*, e.company_name FROM vacancies v
    LEFT JOIN employers e ON v.employer_id = e.id
    WHERE v.status = 'published' AND (v.deadline IS NULL OR v.deadline >= CURDATE())
    ORDER BY v.created_at DESC LIMIT 6
")->fetchAll();

// Stats
$activeJobs   = $pdo->query("SELECT COUNT(*) FROM vacancies WHERE status='published'")->fetchColumn();
$applicants   = $pdo->query("SELECT COUNT(*) FROM users WHERE role='applicant'")->fetchColumn();
$recruitersN  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='recruiter'")->fetchColumn();
$deployed     = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='completed'")->fetchColumn();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<!-- HERO -->
<section class="hero-section">
  <div class="container">
    <div class="row align-items-center gy-4">
      <div class="col-lg-7">
        <h1 class="hero-title">Find Your Foreign Employment Opportunity</h1>
        <p class="hero-subtitle">Discover verified foreign employment opportunities and track your recruitment
          journey from application to departure.</p>
        <div class="d-flex flex-wrap gap-3 mt-4">
          <a href="<?= BASE_URL ?>jobs.php" class="btn btn-light btn-lg px-4"><i class="bi bi-search"></i> Search Jobs</a>
          <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-person-plus"></i> Register Now</a>
        </div>
      </div>
      <div class="col-lg-5 text-center d-none d-lg-block">
        <i class="bi bi-airplane-engines hero-icon"></i>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<section class="stats-section py-4">
  <div class="container">
    <div class="row text-center g-4">
      <div class="col-6 col-md-3">
        <div class="stat-box"><i class="bi bi-briefcase-fill"></i><h3><?= (int)$activeJobs ?>+</h3><p>Active Jobs</p></div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-box"><i class="bi bi-people-fill"></i><h3><?= (int)$applicants ?>+</h3><p>Registered Applicants</p></div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-box"><i class="bi bi-person-badge-fill"></i><h3><?= (int)$recruitersN ?>+</h3><p>Recruiters</p></div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-box"><i class="bi bi-airplane-fill"></i><h3><?= (int)$deployed ?>+</h3><p>Successful Deployments</p></div>
      </div>
    </div>
  </div>
</section>

<!-- FEATURED VACANCIES -->
<section class="py-5">
  <div class="container">
    <div class="section-heading text-center mb-5">
      <h2 class="fw-bold">Featured Vacancies</h2>
      <p class="text-muted">Latest verified foreign employment opportunities</p>
    </div>
    <div class="row g-4">
      <?php if (!$featured): ?>
        <p class="text-center text-muted">No vacancies published yet. Please check back soon.</p>
      <?php endif; ?>
      <?php foreach ($featured as $job): ?>
        <div class="col-md-6 col-lg-4">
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
                <li><i class="bi bi-calendar-event text-primary"></i> Deadline: <?= $job['deadline'] ? date('d M Y', strtotime($job['deadline'])) : 'Open' ?></li>
              </ul>
              <a href="<?= BASE_URL ?>job-details.php?id=<?= $job['id'] ?>" class="btn btn-primary w-100">View Details</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
      <a href="<?= BASE_URL ?>jobs.php" class="btn btn-outline-primary px-4">View All Vacancies <i class="bi bi-arrow-right"></i></a>
    </div>
  </div>
</section>

<!-- POPULAR COUNTRIES -->
<section class="py-5 bg-light">
  <div class="container">
    <div class="section-heading text-center mb-5">
      <h2 class="fw-bold">Popular Destinations</h2>
      <p class="text-muted">Explore opportunities across the Gulf region</p>
    </div>
    <div class="row g-3 text-center">
      <?php foreach (GULF_COUNTRIES as $country): ?>
        <div class="col-6 col-md-4 col-lg-2">
          <a href="<?= BASE_URL ?>jobs.php?country=<?= urlencode($country) ?>" class="country-tile">
            <i class="bi bi-flag-fill"></i>
            <div class="fw-semibold mt-2"><?= e($country) ?></div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="py-5" id="how-it-works">
  <div class="container">
    <div class="section-heading text-center mb-5">
      <h2 class="fw-bold">How It Works</h2>
      <p class="text-muted">Your journey from Nepal to your new job, step by step</p>
    </div>
    <div class="row g-4 text-center">
      <?php
      $steps = [
        ['bi-person-plus', 'Create Account', 'Register as an applicant in a few minutes.'],
        ['bi-search', 'Find a Job', 'Search and filter verified vacancies by country and role.'],
        ['bi-send-check', 'Apply Online', 'Submit your application and documents securely.'],
        ['bi-clipboard2-check', 'Complete Recruitment', 'Progress through SHRAM, Medical, Orientation & more.'],
        ['bi-passport', 'Get Your Visa', 'Work permit, contract and e-visa processed.'],
        ['bi-airplane', 'Fly to Your Destination', 'Departure scheduled — start your new job abroad.'],
      ];
      foreach ($steps as $i => $s): ?>
        <div class="col-6 col-md-4 col-lg-2">
          <div class="step-box">
            <div class="step-number"><?= $i + 1 ?></div>
            <i class="bi <?= $s[0] ?>"></i>
            <h6 class="mt-2 fw-semibold"><?= $s[1] ?></h6>
            <p class="small text-muted"><?= $s[2] ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ABOUT -->
<section class="py-5 bg-light" id="about">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <h2 class="fw-bold mb-3">About Nepal Foreign Employment Portal</h2>
        <p class="text-muted">We are a centralized digital platform built to modernize Nepal's foreign employment
          recruitment process. We connect verified recruitment agencies and Gulf employers with Nepali job seekers,
          while giving every applicant full visibility into their recruitment journey — from SHRAM approval to
          final departure — replacing paper-based, opaque processes with a transparent online system.</p>
        <ul class="list-unstyled">
          <li class="mb-2"><i class="bi bi-check-circle-fill text-primary"></i> Verified recruiters and employers</li>
          <li class="mb-2"><i class="bi bi-check-circle-fill text-primary"></i> Real-time recruitment progress tracking</li>
          <li class="mb-2"><i class="bi bi-check-circle-fill text-primary"></i> Secure document management</li>
          <li class="mb-2"><i class="bi bi-check-circle-fill text-primary"></i> Instant notifications at every stage</li>
        </ul>
      </div>
      <div class="col-lg-6 text-center">
        <i class="bi bi-globe-asia-australia display-1 text-primary"></i>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
