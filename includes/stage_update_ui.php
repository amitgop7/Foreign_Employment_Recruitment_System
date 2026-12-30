<?php
// Expects: $application (array), $stages (assoc stage_name => row), $flight (array|false), $docs (array of documents)
?>
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white fw-bold">Overall Application Status</div>
  <div class="card-body">
    <form method="POST" class="d-flex gap-2 flex-wrap align-items-end">
      <?= csrf_field() ?>
      <div>
        <label class="form-label small">Status</label>
        <select name="overall_status" class="form-select">
          <?php foreach (['submitted'=>'Submitted','under_review'=>'Under Review','selected'=>'Selected','processing'=>'Processing','completed'=>'Completed','rejected'=>'Rejected'] as $val=>$label): ?>
            <option value="<?= $val ?>" <?= $application['status']===$val?'selected':'' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" name="update_overall_status" value="1" class="btn btn-primary"><i class="bi bi-save"></i> Update Status</button>
    </form>
  </div>
</div>

<div class="accordion mb-4" id="stageAccordion">
  <?php foreach (RECRUITMENT_STAGES as $i => $stageName): $row = $stages[$stageName]; ?>
    <div class="accordion-item">
      <h2 class="accordion-header">
        <button class="accordion-button <?= $i === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#stage<?= $i ?>">
          <span class="me-2 fw-semibold"><?= e($stageName) ?></span>
          <span class="badge bg-<?= status_badge_class($row['status'] ?? 'Pending') ?>"><?= e($row['status'] ?? 'Pending') ?></span>
        </button>
      </h2>
      <div id="stage<?= $i ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#stageAccordion">
        <div class="accordion-body">
          <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="stage_name" value="<?= e($stageName) ?>">
            <div class="row g-3">
              <div class="col-md-3">
                <label class="form-label small">Status</label>
                <?php
                $statusOptions = match ($stageName) {
                  'SHRAM' => ['Pending','Processing','Completed','Rejected'],
                  'Medical' => ['Pending','Scheduled','Processing','Passed','Failed','Completed'],
                  'Orientation' => ['Pending','Scheduled','Completed'],
                  'Work Permit' => ['Pending','Processing','Approved','Rejected','Completed'],
                  'Contract Paper' => ['Pending','Received','Verified','Completed'],
                  'E-Visa' => ['Pending','Processing','Approved','Rejected','Completed'],
                  default => ['Pending','Completed'],
                };
                ?>
                <select name="status" class="form-select">
                  <?php foreach ($statusOptions as $opt): ?>
                    <option value="<?= $opt ?>" <?= ($row['status'] ?? 'Pending') === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label small">Date</label>
                <input type="date" name="updated_date" class="form-control" value="<?= e($row['updated_date'] ?? date('Y-m-d')) ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label small">Document</label>
                <input type="file" name="document" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                <?php if (!empty($row['document'])): ?>
                  <a href="<?= UPLOAD_URL . e($row['document']) ?>" target="_blank" class="small">View current file</a>
                <?php endif; ?>
              </div>
              <div class="col-md-3 d-flex align-items-end">
                <button type="submit" name="update_stage" value="1" class="btn btn-primary w-100"><i class="bi bi-check2"></i> Update</button>
              </div>
              <div class="col-12">
                <label class="form-label small">Remarks</label>
                <textarea name="remarks" class="form-control" rows="2"><?= e($row['remarks'] ?? '') ?></textarea>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php if ($stageName === 'Medical'): $sel = selection_status($application['status']); ?>
      <div class="accordion-item">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#stageSelection">
            <span class="me-2 fw-semibold">Selection / Reject</span>
            <span class="badge bg-<?= status_badge_class($sel) ?>"><?= e($sel) ?></span>
          </button>
        </h2>
        <div id="stageSelection" class="accordion-collapse collapse" data-bs-parent="#stageAccordion">
          <div class="accordion-body">
            <form method="POST" class="d-flex gap-2">
              <?= csrf_field() ?>
              <input type="hidden" name="update_overall_status" value="1">
              <button type="submit" name="overall_status" value="selected" class="btn btn-success">Select candidate</button>
              <button type="submit" name="overall_status" value="rejected" class="btn btn-outline-danger">Reject candidate</button>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <div class="accordion-item">
    <h2 class="accordion-header">
      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#stageFlight">
        <span class="me-2 fw-semibold">Flight</span>
        <span class="badge bg-<?= status_badge_class($flight['status'] ?? 'Pending') ?>"><?= e($flight['status'] ?? 'Pending') ?></span>
      </button>
    </h2>
    <div id="stageFlight" class="accordion-collapse collapse" data-bs-parent="#stageAccordion">
      <div class="accordion-body">
        <form method="POST">
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label small">Flight Date</label>
              <input type="date" name="flight_date" class="form-control" value="<?= e($flight['flight_date'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small">Flight Time</label>
              <input type="time" name="flight_time" class="form-control" value="<?= e($flight['flight_time'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small">Airline</label>
              <input type="text" name="airline" class="form-control" value="<?= e($flight['airline'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small">Flight Number</label>
              <input type="text" name="flight_number" class="form-control" value="<?= e($flight['flight_number'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small">Departure Airport</label>
              <input type="text" name="departure_airport" class="form-control" value="<?= e($flight['departure_airport'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small">Destination Airport</label>
              <input type="text" name="destination_airport" class="form-control" value="<?= e($flight['destination_airport'] ?? '') ?>">
            </div>
            <div class="col-12">
              <button type="submit" name="update_flight" value="1" class="btn btn-primary"><i class="bi bi-airplane"></i> Update Flight</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white fw-bold">Submitted Documents</div>
  <div class="card-body">
    <?php if (!$docs): ?>
      <p class="text-muted mb-0 small">No documents submitted.</p>
    <?php else: ?>
      <div class="row g-2">
        <?php foreach ($docs as $d): ?>
          <div class="col-md-4">
            <a href="<?= UPLOAD_URL . e($d['file_path']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm w-100 text-start">
              <i class="bi bi-file-earmark-text"></i> <?= e($d['document_type']) ?>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
