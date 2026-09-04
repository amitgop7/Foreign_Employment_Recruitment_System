<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();
    $vacId = (int) $_POST['vacancy_id'];
    $map = ['approve' => 'published', 'reject' => 'rejected', 'close' => 'closed'];
    if (isset($map[$_POST['action']])) {
        $pdo->prepare("UPDATE vacancies SET status = ? WHERE id = ?")->execute([$map[$_POST['action']], $vacId]);
        set_flash('success', 'Vacancy updated.');
    } elseif ($_POST['action'] === 'delete') {
        $pdo->prepare("DELETE FROM vacancies WHERE id = ?")->execute([$vacId]);
        set_flash('success', 'Vacancy deleted.');
    }
    redirect(BASE_URL . 'admin/vacancies.php');
}

// Remove expired vacancies automatically (housekeeping)
$pdo->exec("UPDATE vacancies SET status = 'expired' WHERE deadline IS NOT NULL AND deadline < CURDATE() AND status = 'published'");

$statusFilter = trim($_GET['status'] ?? '');
$q = trim($_GET['q'] ?? '');
$where = [];
$params = [];
if ($statusFilter !== '') { $where[] = "v.status = ?"; $params[] = $statusFilter; }
if ($q !== '') { $where[] = "(v.job_title LIKE ? OR v.country LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
  SELECT v.*, r.name AS recruiter_name, (SELECT COUNT(*) FROM applications a WHERE a.vacancy_id = v.id) AS app_count
  FROM vacancies v JOIN users r ON v.recruiter_id = r.id
  $whereSql ORDER BY v.created_at DESC
");
$stmt->execute($params);
$vacancies = $stmt->fetchAll();

$pageTitle = 'Vacancies';
$activeMenu = 'vacancies';
include __DIR__ . '/../includes/dash_head.php';
?>

<form method="GET" class="row g-2 mb-3">
  <div class="col-md-5"><input type="text" name="q" class="form-control" placeholder="Search job title or country" value="<?= e($q) ?>"></div>
  <div class="col-md-3">
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['draft','pending','published','closed','rejected','expired'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
  <div class="col-md-2"><a href="<?= BASE_URL ?>admin/vacancies.php" class="btn btn-outline-secondary w-100">Clear</a></div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <?php if (!$vacancies): ?>
      <p class="text-muted text-center p-4 mb-0">No vacancies found.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr><th>Job Title</th><th>Country</th><th>Recruiter</th><th>Deadline</th><th>Applications</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($vacancies as $v): ?>
            <tr>
              <td><?= e($v['job_title']) ?></td>
              <td><?= e($v['country']) ?></td>
              <td class="small"><?= e($v['recruiter_name']) ?></td>
              <td class="small"><?= $v['deadline'] ? date('d M Y', strtotime($v['deadline'])) : 'Open' ?></td>
              <td><span class="badge bg-info text-dark"><?= (int)$v['app_count'] ?></span></td>
              <td><span class="badge bg-<?= status_badge_class($v['status']) ?>"><?= e(ucfirst($v['status'])) ?></span></td>
              <td>
                <div class="d-flex gap-1 flex-wrap">
                  <a href="<?= BASE_URL ?>job-details.php?id=<?= $v['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                  <?php if ($v['status'] === 'pending'): ?>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="vacancy_id" value="<?= $v['id'] ?>">
                      <button name="action" value="approve" class="btn btn-sm btn-outline-success">Approve</button></form>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="vacancy_id" value="<?= $v['id'] ?>">
                      <button name="action" value="reject" class="btn btn-sm btn-outline-warning">Reject</button></form>
                  <?php elseif ($v['status'] === 'published'): ?>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="vacancy_id" value="<?= $v['id'] ?>">
                      <button name="action" value="close" class="btn btn-sm btn-outline-warning">Close</button></form>
                  <?php endif; ?>
                  <form method="POST" onsubmit="return confirm('Delete this vacancy permanently?');">
                    <?= csrf_field() ?><input type="hidden" name="vacancy_id" value="<?= $v['id'] ?>">
                    <button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
