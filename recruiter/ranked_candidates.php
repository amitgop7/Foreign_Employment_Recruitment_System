
<?php
require_once __DIR__ . '/../includes/init.php';
require_login('recruiter');

$rid = current_user_id();
$vacancyId = (int) ($_GET['vacancy_id'] ?? 0);

// Get the vacancy and verify recruiter ownership
$vacancyStmt = $pdo->prepare("
    SELECT *
    FROM vacancies
    WHERE id = ? AND recruiter_id = ?
");
$vacancyStmt->execute([$vacancyId, $rid]);
$vacancy = $vacancyStmt->fetch();

if (!$vacancy) {
    set_flash('error', 'Vacancy not found or access denied.');
    redirect(BASE_URL . 'recruiter/vacancies.php');
}

// Get all applicants who applied for this vacancy
$applicantStmt = $pdo->prepare("
    SELECT
        a.id AS application_id,
        a.status AS application_status,
        a.application_date,
        u.id AS user_id,
        u.name,
        u.email,
        u.phone,
        ap.education,
        ap.experience,
        ap.skills,
        a.job_experience,
        a.job_skills
    FROM applications a
    JOIN users u ON a.applicant_id = u.id
    LEFT JOIN applicants ap ON ap.user_id = u.id
    WHERE a.vacancy_id = ?
");
$applicantStmt->execute([$vacancyId]);
$applicants = $applicantStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate matching scores
foreach ($applicants as &$applicant) {
    $scores = calculate_job_match_score($applicant, $vacancy);

    $applicant['overall_score'] = $scores['overall_score'];
    $applicant['skills_score'] = $scores['skills_score'];
    $applicant['education_score'] = $scores['education_score'];
    $applicant['experience_score'] = $scores['experience_score'];
}
unset($applicant);

// Sort applicants from highest to lowest matching score
usort($applicants, function ($a, $b) {
    if ($a['overall_score'] === null) {
        return $b['overall_score'] === null ? 0 : 1;
    }

    if ($b['overall_score'] === null) {
        return -1;
    }

    return $b['overall_score'] <=> $a['overall_score'];
});

$pageTitle = 'Candidate Ranking';
$activeMenu = 'vacancies';
include __DIR__ . '/../includes/dash_head.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Candidate Ranking</h4>
        <p class="text-muted mb-0">
            Applicants ranked according to their match with this vacancy.
        </p>
    </div>

    <a href="<?= BASE_URL ?>recruiter/vacancies.php"
       class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Vacancies
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold mb-2">
            <?= e($vacancy['job_title']) ?>
        </h5>

        <div class="text-muted small">
            <span class="me-3">
                <i class="bi bi-geo-alt"></i>
                <?= e($vacancy['country']) ?>
            </span>

            <span>
                <i class="bi bi-people"></i>
                <?= count($applicants) ?> Applicant(s)
            </span>
        </div>
    </div>
</div>

<div class="alert alert-info border-0">
    <strong>How ranking works:</strong>
    Experience contributes 50%, skills 35%, and education 15%.
    Requirements not specified in the vacancy are excluded from the calculation.
    The score is an assistance tool and does not make the final recruitment decision.
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">

        <?php if (empty($applicants)): ?>

            <div class="text-center p-5">
                <i class="bi bi-people fs-1 text-muted"></i>
                <h5 class="mt-3">No Applicants Yet</h5>
                <p class="text-muted mb-0">
                    Applicants will appear here when they apply for this vacancy.
                </p>
            </div>

        <?php else: ?>

            <div class="table-responsive">
                <table class="table align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Rank</th>
                            <th>Applicant</th>
                            <th>Experience</th>
                            <th>Skills</th>
                            <th>Education</th>
                            <th>Overall Match</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($applicants as $index => $applicant): ?>

                        <tr>
                            <td class="fw-bold">
                                #<?= $index + 1 ?>
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    <?= e($applicant['name']) ?>
                                </div>
                                <div class="small text-muted">
                                    <?= e($applicant['email']) ?>
                                </div>
                            </td>

                            <td>
                                <?= $applicant['experience_score'] !== null
                                    ? number_format($applicant['experience_score'], 1) . '%'
                                    : '-' ?>
                            </td>

                            <td>
                                <?= $applicant['skills_score'] !== null
                                    ? number_format($applicant['skills_score'], 1) . '%'
                                    : '-' ?>
                            </td>

                            <td>
                                <?= $applicant['education_score'] !== null
                                    ? number_format($applicant['education_score'], 1) . '%'
                                    : '-' ?>
                            </td>

                            <td>
                                <?php if ($applicant['overall_score'] !== null): ?>
                                    <span class="badge bg-primary fs-6">
                                        <?= number_format($applicant['overall_score'], 1) ?>%
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Not available</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge bg-<?= status_badge_class($applicant['application_status']) ?>">
                                    <?= e(ucwords(str_replace('_', ' ', $applicant['application_status']))) ?>
                                </span>
                            </td>

                            <td>
                                <a href="<?= BASE_URL ?>recruiter/application-details.php?id=<?= (int) $applicant['application_id'] ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    View Details
                                </a>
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
