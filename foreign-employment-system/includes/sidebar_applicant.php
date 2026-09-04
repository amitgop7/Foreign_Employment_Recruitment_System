<?php $activeMenu = $activeMenu ?? ''; ?>
<ul class="dash-menu">
  <li><a href="<?= BASE_URL ?>applicant/dashboard.php" class="<?= $activeMenu==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
  <li><a href="<?= BASE_URL ?>applicant/profile.php" class="<?= $activeMenu==='profile'?'active':'' ?>"><i class="bi bi-person"></i> My Profile</a></li>
  <li><a href="<?= BASE_URL ?>jobs.php" class="<?= $activeMenu==='jobs'?'active':'' ?>"><i class="bi bi-search"></i> Find Jobs</a></li>
  <li><a href="<?= BASE_URL ?>applicant/applications.php" class="<?= $activeMenu==='applications'?'active':'' ?>"><i class="bi bi-file-earmark-text"></i> My Applications</a></li>
  <li><a href="<?= BASE_URL ?>applicant/tracking.php" class="<?= $activeMenu==='tracking'?'active':'' ?>"><i class="bi bi-signpost-split"></i> Application Tracking</a></li>
  <li><a href="<?= BASE_URL ?>applicant/documents.php" class="<?= $activeMenu==='documents'?'active':'' ?>"><i class="bi bi-folder2-open"></i> Documents</a></li>
  <li><a href="<?= BASE_URL ?>applicant/notifications.php" class="<?= $activeMenu==='notifications'?'active':'' ?>"><i class="bi bi-bell"></i> Notifications</a></li>
  <li><a href="<?= BASE_URL ?>applicant/profile.php#settings" class="<?= $activeMenu==='settings'?'active':'' ?>"><i class="bi bi-gear"></i> Settings</a></li>
  <li><a href="<?= BASE_URL ?>auth/logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
</ul>
