<?php
require_once __DIR__ . '/../includes/init.php';
require_login('admin');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $pdo->prepare("DELETE FROM employers WHERE id = ?")->execute([(int)$_POST['employer_id']]);
        set_flash('success', 'Employer removed.');
        redirect(BASE_URL . 'admin/employers.php');
    } else {
        $name = trim($_POST['company_name'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $contact = trim($_POST['contact_info'] ?? '');
        if ($name === '' || $country === '') {
            $errors[] = 'Company name and country are required.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO employers (company_name, country, address, contact_info) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $country, $address, $contact]);
            set_flash('success', 'Employer added.');
            redirect(BASE_URL . 'admin/employers.php');
        }
    }
}

$employers = $pdo->query("SELECT e.*, (SELECT COUNT(*) FROM vacancies v WHERE v.employer_id = e.id) AS vac_count
                           FROM employers e ORDER BY e.company_name")->fetchAll();

$pageTitle = 'Employers';
$activeMenu = 'employers';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e2) echo e($e2); ?></div><?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body p-4">
    <h6 class="fw-bold mb-3">Add Foreign Employer</h6>
    <form method="POST" class="row g-2">
      <?= csrf_field() ?>
      <div class="col-md-3"><input type="text" name="company_name" class="form-control" placeholder="Company Name" required></div>
      <div class="col-md-3">
        <select name="country" class="form-select" required>
          <option value="">Select Country</option>
          <?php foreach (GULF_COUNTRIES as $c): ?><option value="<?= $c ?>"><?= $c ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><input type="text" name="address" class="form-control" placeholder="Address"></div>
      <div class="col-md-2"><input type="text" name="contact_info" class="form-control" placeholder="Contact"></div>
      <div class="col-md-1"><button class="btn btn-primary w-100"><i class="bi bi-plus"></i></button></div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Company</th><th>Country</th><th>Address</th><th>Contact</th><th>Vacancies</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($employers as $emp): ?>
            <tr>
              <td><?= e($emp['company_name']) ?></td>
              <td><?= e($emp['country']) ?></td>
              <td class="small"><?= e($emp['address'] ?: '-') ?></td>
              <td class="small"><?= e($emp['contact_info'] ?: '-') ?></td>
              <td><span class="badge bg-info text-dark"><?= (int)$emp['vac_count'] ?></span></td>
              <td>
                <form method="POST" onsubmit="return confirm('Delete this employer?');">
                  <?= csrf_field() ?><input type="hidden" name="employer_id" value="<?= $emp['id'] ?>">
                  <button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
