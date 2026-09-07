<?php $activeMenu = $activeMenu ?? ''; ?>
<ul class="dash-menu">
  <li><a href="<?= BASE_URL ?>admin/dashboard.php" class="<?= $activeMenu==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
  <li><a href="<?= BASE_URL ?>admin/users.php?role=applicant" class="<?= $activeMenu==='applicants'?'active':'' ?>"><i class="bi bi-people"></i> Applicants</a></li>
  <li><a href="<?= BASE_URL ?>admin/users.php?role=recruiter" class="<?= $activeMenu==='recruiters'?'active':'' ?>"><i class="bi bi-person-badge"></i> Recruiters</a></li>
  <li><a href="<?= BASE_URL ?>admin/users.php?role=admin" class="<?= $activeMenu==='admins'?'active':'' ?>"><i class="bi bi-shield-lock"></i> Administrators</a></li>
  <li><a href="<?= BASE_URL ?>admin/employers.php" class="<?= $activeMenu==='employers'?'active':'' ?>"><i class="bi bi-building"></i> Employers</a></li>
  <li><a href="<?= BASE_URL ?>admin/vacancies.php" class="<?= $activeMenu==='vacancies'?'active':'' ?>"><i class="bi bi-briefcase"></i> Vacancies</a></li>
  <li><a href="<?= BASE_URL ?>admin/applications.php" class="<?= $activeMenu==='applications'?'active':'' ?>"><i class="bi bi-file-earmark-text"></i> Applications</a></li>
  <li><a href="<?= BASE_URL ?>admin/applications.php" class="<?= $activeMenu==='tracking'?'active':'' ?>"><i class="bi bi-signpost-split"></i> Recruitment Tracking</a></li>
  <li><a href="<?= BASE_URL ?>admin/reports.php" class="<?= $activeMenu==='reports'?'active':'' ?>"><i class="bi bi-bar-chart"></i> Reports</a></li>
  <li><a href="<?= BASE_URL ?>admin/profile.php" class="<?= $activeMenu==='settings'?'active':'' ?>"><i class="bi bi-gear"></i> Settings</a></li>
  <li><a href="<?= BASE_URL ?>auth/logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
</ul>
