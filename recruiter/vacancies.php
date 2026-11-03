<?php
require_once __DIR__ . '/../includes/init.php';
require_login('recruiter');

$rid = current_user_id();

// Handle quick status actions (publish/close/delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();
    $vacId = (int) $_POST['vacancy_id'];
    // Ownership check
    $check = $pdo->prepare("SELECT id FROM vacancies WHERE id = ? AND recruiter_id = ?");
    $check->execute([$vacId, $rid]);
    if ($check->fetch()) {
        if ($_POST['action'] === 'publish') {
            $pdo->prepare("UPDATE vacancies SET status='published' WHERE id=?")->execute([$vacId]);
            set_flash('success', 'Vacancy published.');
        } elseif ($_POST['action'] === 'close') {
            $pdo->prepare("UPDATE vacancies SET status='closed' WHERE id=?")->execute([$vacId]);
            set_flash('success', 'Vacancy closed.');
        } elseif ($_POST['action'] === 'delete') {
            $pdo->prepare("DELETE FROM vacancies WHERE id=?")->execute([$vacId]);
            set_flash('success', 'Vacancy deleted.');
        }
    }
    redirect(BASE_URL . 'recruiter/vacancies.php');
}

$stmt = $pdo->prepare("SELECT v.*, (SELECT COUNT(*) FROM applications a WHERE a.vacancy_id = v.id) AS app_count
                        FROM vacancies v WHERE v.recruiter_id = ? ORDER BY v.created_at DESC");
$stmt->execute([$rid]);
$vacancies = $stmt->fetchAll();

$pageTitle = 'My Vacancies';
$activeMenu = 'vacancies';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0"><?= count($vacancies) ?> vacancies posted</p>
  <a href="<?= BASE_URL ?>recruiter/add-vacancy.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add Vacancy</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <?php if (!$vacancies): ?>
      <p class="text-muted text-center p-4 mb-0">You haven't posted any vacancies yet.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr><th>Job Title</th><th>Country</th><th>Vacancies</th><th>Deadline</th><th>Applications</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($vacancies as $v): ?>
            <tr>
              <td><?= e($v['job_title']) ?></td>
              <td><?= e($v['country']) ?></td>
              <td><?= (int)$v['vacancies_count'] ?></td>
              <td class="small"><?= $v['deadline'] ? date('d M Y', strtotime($v['deadline'])) : 'Open' ?></td>
              <td><span class="badge bg-info text-dark"><?= (int)$v['app_count'] ?></span></td>
              <td><span class="badge bg-<?= status_badge_class($v['status']) ?>"><?= e(ucfirst($v['status'])) ?></span></td>
              <td>
                <div class="d-flex gap-1 flex-wrap">

                
                <a href="<?= BASE_URL ?>recruiter/ranked_candidates.php?vacancy_id=<?= (int)$v['id'] ?>"
                  class="btn btn-sm btn-outline-primary"
                  title="Rank Candidates">
                    <i class="bi bi-people"></i>
                </a>

                  <a href="<?= BASE_URL ?>recruiter/edit-vacancy.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                  <?php if ($v['status'] !== 'published'): ?>
                    <form method="POST" class="d-inline"><?= csrf_field() ?>
                      <input type="hidden" name="vacancy_id" value="<?= $v['id'] ?>">
                      <button name="action" value="publish" class="btn btn-sm btn-outline-success"><i class="bi bi-broadcast"></i></button>
                    </form>
                  <?php else: ?>
                    <form method="POST" class="d-inline"><?= csrf_field() ?>
                      <input type="hidden" name="vacancy_id" value="<?= $v['id'] ?>">
                      <button name="action" value="close" class="btn btn-sm btn-outline-warning"><i class="bi bi-lock"></i></button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" class="d-inline" onsubmit="return confirm('Delete this vacancy permanently?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="vacancy_id" value="<?= $v['id'] ?>">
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
