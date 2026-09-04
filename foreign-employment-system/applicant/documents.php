<?php
require_once __DIR__ . '/../includes/init.php';
require_login('applicant');

$uid = current_user_id();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $docType = trim($_POST['document_type'] ?? 'Other Documents');
    $err = null;
    $path = handle_upload('document', 'other', ALLOWED_DOC_TYPES, $err);
    if ($path) {
        $stmt = $pdo->prepare("INSERT INTO documents (applicant_id, document_type, file_path, original_name) VALUES (?, ?, ?, ?)");
        $stmt->execute([$uid, $docType, $path, $_FILES['document']['name'] ?? null]);
        set_flash('success', 'Document uploaded successfully.');
        redirect(BASE_URL . 'applicant/documents.php');
    } elseif ($err) {
        $errors[] = $err;
    }
}

$stmt = $pdo->prepare("SELECT d.*, v.job_title FROM documents d
                        LEFT JOIN applications a ON d.application_id = a.id
                        LEFT JOIN vacancies v ON a.vacancy_id = v.id
                        WHERE d.applicant_id = ? ORDER BY d.uploaded_at DESC");
$stmt->execute([$uid]);
$docs = $stmt->fetchAll();

$pageTitle = 'My Documents';
$activeMenu = 'documents';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $err): ?><?= e($err) ?><br><?php endforeach; ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body p-4">
    <h6 class="fw-bold mb-3">Upload a New Document</h6>
    <form method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
      <?= csrf_field() ?>
      <div class="col-md-4">
        <label class="form-label small">Document Type</label>
        <select name="document_type" class="form-select">
          <?php foreach (['CV','Passport','Photograph','Education Certificate','Experience Certificate','Medical Report','Orientation Certificate','Other Documents'] as $t): ?>
            <option value="<?= $t ?>"><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label small">File (PDF, JPG, PNG - max 5MB)</label>
        <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-upload"></i> Upload</button>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <?php if (!$docs): ?>
      <p class="text-muted text-center p-4 mb-0">No documents uploaded yet.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Type</th><th>Related Application</th><th>Uploaded</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($docs as $d): ?>
            <tr>
              <td><i class="bi bi-file-earmark-text text-primary"></i> <?= e($d['document_type']) ?></td>
              <td class="small text-muted"><?= e($d['job_title'] ?? 'General') ?></td>
              <td class="small"><?= date('d M Y', strtotime($d['uploaded_at'])) ?></td>
              <td><span class="badge bg-<?= status_badge_class($d['status']) ?>"><?= e(ucfirst($d['status'])) ?></span></td>
              <td><a href="<?= UPLOAD_URL . e($d['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
