<?php $activeMenu = $activeMenu ?? ''; ?>
<ul class="dash-menu">
  <li><a href="<?= BASE_URL ?>recruiter/dashboard.php" class="<?= $activeMenu==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
  <li><a href="<?= BASE_URL ?>recruiter/vacancies.php" class="<?= $activeMenu==='vacancies'?'active':'' ?>"><i class="bi bi-briefcase"></i> My Vacancies</a></li>
  <li><a href="<?= BASE_URL ?>recruiter/add-vacancy.php" class="<?= $activeMenu==='add-vacancy'?'active':'' ?>"><i class="bi bi-plus-circle"></i> Add Vacancy</a></li>
  <li><a href="<?= BASE_URL ?>recruiter/applications.php" class="<?= $activeMenu==='applications'?'active':'' ?>"><i class="bi bi-file-earmark-text"></i> Applications</a></li>
  <li><a href="<?= BASE_URL ?>recruiter/applications.php" class="<?= $activeMenu==='applicants'?'active':'' ?>"><i class="bi bi-people"></i> Applicants</a></li>
  <li><a href="<?= BASE_URL ?>recruiter/notifications.php" class="<?= $activeMenu==='notifications'?'active':'' ?>"><i class="bi bi-bell"></i> Notifications</a></li>
  <li><a href="<?= BASE_URL ?>recruiter/profile.php" class="<?= $activeMenu==='profile'?'active':'' ?>"><i class="bi bi-person"></i> Profile</a></li>
  <li><a href="<?= BASE_URL ?>auth/logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
</ul>
