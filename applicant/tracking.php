<?php
require_once __DIR__ . '/../includes/init.php';
require_login('applicant');

$uid = current_user_id();

// If no id given, show the most recent application (or a picker)
$appId = (int) ($_GET['id'] ?? 0);

$listStmt = $pdo->prepare("
  SELECT a.id, v.job_title, v.country, a.current_stage, a.status FROM applications a
  JOIN vacancies v ON a.vacancy_id = v.id WHERE a.applicant_id = ? ORDER BY a.application_date DESC
");
$listStmt->execute([$uid]);
$allApps = $listStmt->fetchAll();

if (!$appId && $allApps) $appId = $allApps[0]['id'];

$application = null;
$stages = [];
$flight = null;

if ($appId) {
    $stmt = $pdo->prepare("
      SELECT a.*, v.job_title, v.country, v.salary, v.currency, v.employer_id, e.company_name
      FROM applications a
      JOIN vacancies v ON a.vacancy_id = v.id
      LEFT JOIN employers e ON v.employer_id = e.id
      WHERE a.id = ? AND a.applicant_id = ?
    ");
    $stmt->execute([$appId, $uid]);
    $application = $stmt->fetch();

    if ($application) {
        ensure_stage_rows($pdo, $appId);
        $stStmt = $pdo->prepare("SELECT * FROM application_stages WHERE application_id = ?");
        $stStmt->execute([$appId]);
        $rows = $stStmt->fetchAll();
        foreach (RECRUITMENT_STAGES as $s) {
            $stages[$s] = null;
            foreach ($rows as $r) if ($r['stage_name'] === $s) $stages[$s] = $r;
        }
        $fStmt = $pdo->prepare("SELECT * FROM flights WHERE application_id = ?");
        $fStmt->execute([$appId]);
        $flight = $fStmt->fetch();
    }
}

// Determine pipeline completion for progress bar
function stage_is_done($status) {
    return in_array(strtolower($status), ['completed', 'approved', 'passed', 'verified']);
}

$pipeline = pipeline_order(); // see pipeline_order() in includes/functions.php
$doneCount = 1; // Application Submitted always done once it exists
foreach (RECRUITMENT_STAGES as $s) {
    if ($application && stage_is_done($stages[$s]['status'] ?? 'Pending')) $doneCount++;
}
$selection = $application ? selection_status($application['status']) : 'Pending';
if ($selection === 'Selected') $doneCount++;
$isRejected = $selection === 'Rejected';
$flightDone = $flight && in_array(strtolower($flight['status']), ['scheduled','completed']);
if ($flightDone) $doneCount++;
$progressPct = $application ? (int) round(($doneCount / count($pipeline)) * 100) : 0;
$readyForDeparture = $application && $doneCount === count($pipeline) - 1 + 1 && !$flightDone && $doneCount >= count($pipeline)-1;

$pageTitle = 'Application Tracking';
$activeMenu = 'tracking';
include __DIR__ . '/../includes/dash_head.php';
?>

<?php if (!$allApps): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center p-5">
      <i class="bi bi-signpost-split display-4 text-muted"></i>
      <p class="text-muted mt-3">You don't have any applications to track yet.</p>
      <a href="<?= BASE_URL ?>jobs.php" class="btn btn-primary">Browse Vacancies</a>
    </div>
  </div>
<?php else: ?>

<div class="row g-4">
  <div class="col-lg-3">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-bold">My Applications</div>
      <div class="list-group list-group-flush">
        <?php foreach ($allApps as $a): ?>
          <a href="?id=<?= $a['id'] ?>" class="list-group-item list-group-item-action <?= $a['id'] == $appId ? 'active' : '' ?>">
            <div class="small fw-semibold"><?= e($a['job_title']) ?></div>
            <div class="small <?= $a['id']==$appId?'text-white-50':'text-muted' ?>"><?= e($a['country']) ?> &bull; <?= e($a['current_stage']) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-9">
    <?php if ($application): ?>
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <div>
              <h5 class="fw-bold mb-1"><?= e($application['job_title']) ?></h5>
              <p class="text-muted mb-0"><?= e($application['company_name'] ?? 'Confidential Employer') ?> &bull; <?= e($application['country']) ?></p>
            </div>
            <span class="badge bg-<?= status_badge_class($application['status']) ?> align-self-start fs-6"><?= e(ucfirst($application['status'])) ?></span>
          </div>

          <div class="progress mb-2" style="height: 10px;">
            <div class="progress-bar bg-primary" style="width: <?= $progressPct ?>%"></div>
          </div>
          <p class="small text-muted mb-4"><?= $progressPct ?>% of recruitment process complete</p>

          <?php if ($flightDone): ?>
            <div class="alert alert-success"><i class="bi bi-airplane-fill"></i> <strong>Flight Scheduled!</strong>
              Your journey has been finalized. See flight details below.</div>
          <?php elseif (!$isRejected && $doneCount >= count($pipeline) - 1): ?>
            <div class="alert alert-info"><i class="bi bi-check2-circle"></i> <strong>Ready for Departure</strong> —
              all recruitment stages are complete. Awaiting flight scheduling.</div>
          <?php endif; ?>

          <!-- TIMELINE -->
          <div class="tracker-timeline">
            <?php
            $currentShown = false;
            foreach ($pipeline as $stageName):
                if ($stageName === 'Application Submitted') {
                    $status = 'Completed'; $date = date('d M Y', strtotime($application['application_date']));
                    $remarks = null; $doc = null;
                } elseif ($stageName === 'Selection / Reject') {
                    $status = $selection; $date = null;
                    $remarks = null; $doc = null;
                } elseif ($stageName === 'Flight') {
                    $status = $flight['status'] ?? 'Pending';
                    $date = $flight && $flight['flight_date'] ? date('d M Y', strtotime($flight['flight_date'])) : null;
                    $remarks = null; $doc = null;
                } else {
                    $row = $stages[$stageName];
                    $status = $row['status'] ?? 'Pending';
                    $date = $row && $row['updated_date'] ? date('d M Y', strtotime($row['updated_date'])) : null;
                    $remarks = $row['remarks'] ?? null;
                    $doc = $row['document'] ?? null;
                }
                $done = stage_is_done($status) || $status === 'Selected' || ($stageName === 'Flight' && $flightDone);
                // The current step is the first unfinished one in pipeline order
                $isCurrent = !$done && !$currentShown && !$isRejected;
                if ($isCurrent) $currentShown = true;
                $dotClass = $done ? 'done' : ($isCurrent ? 'current' : 'pending');
            ?>
              <div class="timeline-step <?= $dotClass ?>" data-bs-toggle="collapse" data-bs-target="#detail-<?= md5($stageName) ?>" role="button">
                <div class="timeline-dot">
                  <?php if ($done): ?><i class="bi bi-check-lg"></i><?php else: ?><span></span><?php endif; ?>
                </div>
                <div class="timeline-content">
                  <div class="d-flex justify-content-between align-items-center">
                    <strong><?= e($stageName) ?></strong>
                    <span class="badge bg-<?= status_badge_class($status) ?>"><?= e($status) ?></span>
                  </div>
                  <div class="small text-muted"><?= $date ? 'Updated: ' . $date : ($done ? 'Done' : ($status === 'Rejected' ? 'Not selected' : 'Not started yet')) ?></div>
                  <div class="collapse mt-2" id="detail-<?= md5($stageName) ?>">
                    <?php if ($remarks): ?><p class="small mb-1"><strong>Remarks:</strong> <?= e($remarks) ?></p><?php endif; ?>
                    <?php if ($doc): ?><a href="<?= UPLOAD_URL . e($doc) ?>" target="_blank" class="small"><i class="bi bi-paperclip"></i> View Document</a><?php endif; ?>
                    <?php if (!$remarks && !$doc): ?><p class="small text-muted mb-0">No additional details yet.</p><?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ($flight && $flight['flight_date']): ?>
            <div class="card bg-light border-0 mt-4">
              <div class="card-body">
                <h6 class="fw-bold"><i class="bi bi-airplane-fill text-primary"></i> Flight Details</h6>
                <div class="row small">
                  <div class="col-md-4 mb-2"><span class="text-muted">Date:</span> <strong><?= date('d M Y', strtotime($flight['flight_date'])) ?></strong></div>
                  <div class="col-md-4 mb-2"><span class="text-muted">Time:</span> <strong><?= $flight['flight_time'] ? date('h:i A', strtotime($flight['flight_time'])) : '-' ?></strong></div>
                  <div class="col-md-4 mb-2"><span class="text-muted">Airline:</span> <strong><?= e($flight['airline'] ?: '-') ?></strong></div>
                  <div class="col-md-4 mb-2"><span class="text-muted">Flight No:</span> <strong><?= e($flight['flight_number'] ?: '-') ?></strong></div>
                  <div class="col-md-4 mb-2"><span class="text-muted">From:</span> <strong><?= e($flight['departure_airport'] ?: '-') ?></strong></div>
                  <div class="col-md-4 mb-2"><span class="text-muted">To:</span> <strong><?= e($flight['destination_airport'] ?: '-') ?></strong></div>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/dash_foot.php'; ?>
