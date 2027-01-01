<?php
/**
 * Core helper functions
 * Included after session_start(), config/db.php and config/constants.php
 */

// ---------- General helpers ----------

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function current_role() {
    return $_SESSION['role'] ?? null;
}

function current_name() {
    return $_SESSION['name'] ?? '';
}

/** Force login; optionally restrict to specific roles */
function require_login($roles = null) {
    if (!is_logged_in()) {
        redirect(BASE_URL . 'auth/login.php');
    }
    if ($roles !== null) {
        $roles = is_array($roles) ? $roles : [$roles];
        if (!in_array(current_role(), $roles, true)) {
            http_response_code(403);
            die('<div style="font-family:sans-serif;padding:40px;text-align:center">
                    <h2>403 - Access Denied</h2>
                    <p>You do not have permission to view this page.</p>
                    <a href="' . BASE_URL . '">Return Home</a>
                 </div>');
        }
    }
}

// ---------- CSRF protection ----------

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        die('Invalid or expired form submission (CSRF check failed). Please go back and try again.');
    }
}

// ---------- Flash messages ----------

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function render_flash() {
    $flash = get_flash();
    if ($flash) {
        $type = $flash['type'] === 'error' ? 'danger' : e($flash['type']);
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show m-3" role="alert">'
            . e($flash['message']) .
            '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// ---------- File upload ----------

/**
 * Handles a secure file upload.
 * Returns relative stored path (e.g. "cv/xxxx.pdf") on success, or false + sets $error.
 */
function handle_upload($fileField, $subfolder, array $allowedExt, &$error = null) {
    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // nothing uploaded, not necessarily an error
    }
    $file = $_FILES[$fileField];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload error occurred.';
        return false;
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        $error = 'File is too large. Max size is 5MB.';
        return false;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        $error = 'Invalid file type. Allowed: ' . implode(', ', $allowedExt);
        return false;
    }
    $destDir = UPLOAD_DIR . $subfolder . '/';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    $newName = uniqid($subfolder . '_', true) . '.' . $ext;
    $destPath = $destDir . $newName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $error = 'Failed to save uploaded file.';
        return false;
    }
    return $subfolder . '/' . $newName;
}

// ---------- Notifications ----------

function create_notification($pdo, $userId, $title, $message, $applicationId = null) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, application_id, title, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $applicationId, $title, $message]);
}

function unread_notification_count($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

// ---------- Recruitment stage helpers ----------

/** Full ordered pipeline including virtual first/last stages for the UI */
function pipeline_order() {
    $stages = RECRUITMENT_STAGES;
    // Selection / Reject comes right after Medical. It is not a row in
    // application_stages: its value comes from applications.status.
    array_splice($stages, array_search('Medical', $stages) + 1, 0, ['Selection / Reject']);
    return array_merge(['Application Submitted'], $stages, ['Flight']);
}

/** Status shown for the Selection / Reject step */
function selection_status($applicationStatus) {
    return match ($applicationStatus) {
        'selected', 'processing', 'completed' => 'Selected',
        'rejected' => 'Rejected',
        default => 'Pending',
    };
}

/** Uploaded vacancy image, or the built-in picture that fits the job */
function job_image_url(array $job) {
    if (!empty($job['image']) && is_file(UPLOAD_DIR . $job['image'])) {
        return UPLOAD_URL . $job['image'];
    }
    $keywords = [
        'housekeeping' => 'housekeep|room attendant|maid|laundry',
        'cleaning'     => 'clean|janitor|sweeper',
        'welder'       => 'weld',
        'waiter'       => 'waiter|waitress|barista|steward',
        'cook'         => 'cook|chef|kitchen|baker',
        'warehouse'    => 'warehouse|store ?keeper|inventory|logistic|packing|loader',
        'security'     => 'security|guard|watchman',
        'driver'       => 'driver|driving|delivery|rider',
        'electrician'  => 'electric',
        'plumber'      => 'plumb|pipe ?fitter',
        'construction' => 'construction|mason|labou?r|carpent|scaffold|steel fixer',
    ];
    // The job title decides first; category and skills are only a fallback
    foreach ([$job['job_title'] ?? '', ($job['category'] ?? '') . ' ' . ($job['skills'] ?? '')] as $text) {
        foreach ($keywords as $name => $pattern) {
            if (preg_match('/(' . $pattern . ')/i', $text)) {
                return BASE_URL . 'assets/images/jobs/' . $name . '.svg';
            }
        }
    }
    return BASE_URL . 'assets/images/jobs/general.svg';
}

function status_badge_class($status) {
    $status = strtolower($status);
    return match (true) {
        in_array($status, ['completed', 'approved', 'passed', 'verified', 'selected', 'published']) => 'success',
        in_array($status, ['pending']) => 'secondary',
        in_array($status, ['processing', 'under_review', 'scheduled']) => 'warning',
        in_array($status, ['rejected', 'failed', 'closed', 'suspended']) => 'danger',
        default => 'info',
    };
}

/** Ensure the 6 stage rows exist for an application (idempotent) */
function ensure_stage_rows($pdo, $applicationId) {
    $stmt = $pdo->prepare("SELECT stage_name FROM application_stages WHERE application_id = ?");
    $stmt->execute([$applicationId]);
    $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $ins = $pdo->prepare("INSERT INTO application_stages (application_id, stage_name, status) VALUES (?, ?, 'Pending')");
    foreach (RECRUITMENT_STAGES as $stage) {
        if (!in_array($stage, $existing, true)) {
            $ins->execute([$applicationId, $stage]);
        }
    }
    $flightCheck = $pdo->prepare("SELECT COUNT(*) FROM flights WHERE application_id = ?");
    $flightCheck->execute([$applicationId]);
    if ((int) $flightCheck->fetchColumn() === 0) {
        $pdo->prepare("INSERT INTO flights (application_id, status) VALUES (?, 'Pending')")->execute([$applicationId]);
    }
}

function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800) return floor($diff / 86400) . ' day(s) ago';
    return date('d M Y', $timestamp);
}

function format_money($amount, $currency) {
    if ($amount === null) return 'Negotiable';
    return e($currency) . ' ' . number_format((float) $amount, 0);
}

/**
 * Shared handler for updating an application's recruitment stages, overall status
 * and flight info. Used by both recruiter/application-details.php and
 * admin/application-details.php. Must be called AFTER verify_csrf() and an
 * ownership/permission check has already confirmed the current user may edit
 * this application. Returns true if a redirect-worthy update was made.
 */
function process_application_updates($pdo, $applicationId, $applicantUserId, $jobTitle) {
    $actor = current_user_id();

    if (isset($_POST['update_overall_status'])) {
        $status = $_POST['overall_status'] ?? 'submitted';
        $allowed = ['submitted','under_review','selected','rejected','processing','completed'];
        if (in_array($status, $allowed, true)) {
            $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?")->execute([$status, $applicationId]);
            create_notification($pdo, $applicantUserId, 'Application Status Updated',
                'Your application for "' . $jobTitle . '" status has been updated to "' . ucfirst($status) . '".', $applicationId);
            if (in_array($status, ['selected', 'rejected'], true)) {
                $pdo->prepare("UPDATE applications SET current_stage = 'Selection / Reject' WHERE id = ?")->execute([$applicationId]);
            }
            set_flash('success', 'Application status updated.');
        }
        return true;
    }

    if (isset($_POST['update_stage'])) {
        $stageName = $_POST['stage_name'] ?? '';
        if (in_array($stageName, RECRUITMENT_STAGES, true)) {
            $status = trim($_POST['status'] ?? 'Pending');
            $date = $_POST['updated_date'] ?: date('Y-m-d');
            $remarks = trim($_POST['remarks'] ?? '');
            $docPath = null;
            $err = null;
            if (!empty($_FILES['document']['name'])) {
                $docPath = handle_upload('document', 'other', ALLOWED_DOC_TYPES, $err);
            }
            $sql = "UPDATE application_stages SET status=?, updated_date=?, remarks=?, updated_by=?" .
                   ($docPath ? ", document=?" : "") . " WHERE application_id=? AND stage_name=?";
            $params = [$status, $date, $remarks, $actor];
            if ($docPath) $params[] = $docPath;
            $params[] = $applicationId;
            $params[] = $stageName;
            $pdo->prepare($sql)->execute($params);

            // Update the application's "current_stage" tracker
            $pdo->prepare("UPDATE applications SET current_stage = ? WHERE id = ?")->execute([$stageName, $applicationId]);

            create_notification($pdo, $applicantUserId, ucfirst($stageName) . ' Status Updated',
                'Your ' . $stageName . ' status for "' . $jobTitle . '" has been updated to "' . $status . '".', $applicationId);
            set_flash('success', $stageName . ' updated successfully.');
        }
        return true;
    }

    if (isset($_POST['update_flight'])) {
        $flightDate = $_POST['flight_date'] ?: null;
        $flightTime = $_POST['flight_time'] ?: null;
        $airline = trim($_POST['airline'] ?? '');
        $flightNumber = trim($_POST['flight_number'] ?? '');
        $departure = trim($_POST['departure_airport'] ?? '');
        $destination = trim($_POST['destination_airport'] ?? '');
        $status = $flightDate ? 'Scheduled' : 'Pending';

        $pdo->prepare("UPDATE flights SET flight_date=?, flight_time=?, airline=?, flight_number=?,
                        departure_airport=?, destination_airport=?, status=? WHERE application_id=?")
            ->execute([$flightDate, $flightTime, $airline, $flightNumber, $departure, $destination, $status, $applicationId]);

        if ($status === 'Scheduled') {
            $pdo->prepare("UPDATE applications SET current_stage = 'Flight' WHERE id = ?")->execute([$applicationId]);
            create_notification($pdo, $applicantUserId, 'Flight Scheduled',
                'Your flight for "' . $jobTitle . '" has been scheduled for ' . date('d M Y', strtotime($flightDate)) . '.', $applicationId);
        }
        set_flash('success', 'Flight details updated.');
        return true;
    }

    return false;
}


// ---------- Reusable job skills ----------
function get_available_skills(PDO $pdo) {
    return $pdo->query("SELECT name FROM skills ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
}

function save_skill_selection(PDO $pdo, $selectedSkills, $newSkill = '', $allowUnlisted = false) {
    $newSkill = is_string($newSkill) ? trim($newSkill) : '';
    if ($newSkill !== '') {
        $stmt = $pdo->prepare("INSERT IGNORE INTO skills (name) VALUES (?)");
        $stmt->execute([$newSkill]);
    }

    $selectedSkills = is_array($selectedSkills) ? array_filter($selectedSkills, 'is_string') : [];
    if ($newSkill !== '') $selectedSkills[] = $newSkill;
    $selectedSkills = array_values(array_unique(array_filter(array_map('trim', $selectedSkills))));

    if (!$selectedSkills) return '';
    if ($allowUnlisted) {
        $insert = $pdo->prepare("INSERT IGNORE INTO skills (name) VALUES (?)");
        foreach ($selectedSkills as $skill) $insert->execute([$skill]);
    }
    $placeholders = implode(',', array_fill(0, count($selectedSkills), '?'));
    $stmt = $pdo->prepare("SELECT name FROM skills WHERE name IN ($placeholders) ORDER BY name");
    $stmt->execute($selectedSkills);
    return implode(', ', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

// ---------- Job and applicant matching algorithm ----------

function matching_normalize_text($text) {
    $text = strtolower(trim((string) $text));
    $text = preg_replace('/[^a-z0-9]+/', ' ', $text);
    return trim(preg_replace('/\\s+/', ' ', $text));
}

function matching_text_similarity($required, $provided) {
    $required = matching_normalize_text($required);
    $provided = matching_normalize_text($provided);
    if ($required === '' || $provided === '') return 0;
    if (strpos($provided, $required) !== false) return 100;
    $requiredWords = array_unique(explode(' ', $required));
    $providedWords = array_unique(explode(' ', $provided));
    return round((count(array_intersect($requiredWords, $providedWords)) / count($requiredWords)) * 100, 2);
}

function matching_split_skills($skills) {
    return array_values(array_filter(array_map('trim', preg_split('/[,;\\r\\n|]+/', (string) $skills))));
}

function matching_skills_score($requiredSkills, $applicantSkills) {
    $required = matching_split_skills($requiredSkills);
    if (!$required) return null;
    $provided = matching_split_skills($applicantSkills);
    if (!$provided) return 0;
    $providedNormalized = array_map('matching_normalize_text', $provided);
    $matched = 0;
    foreach ($required as $skill) {
        $normalized = matching_normalize_text($skill);
        if (in_array($normalized, $providedNormalized, true)) $matched++;
    }
    return round(($matched / count($required)) * 100, 2);
}

function matching_education_score($requiredEducation, $applicantEducation) {
    $required = matching_normalize_text($requiredEducation);
    $applicant = matching_normalize_text($applicantEducation);
    if ($required === '') return null;
    if ($applicant === '') return 0;

    // Vocational certification is a separate qualification track, not automatically
    // equivalent to a higher academic degree.
    if (strpos($required, 'technical vocational certificate') !== false ||
        strpos($required, 'vocational certificate') !== false) {
        return (strpos($applicant, 'technical vocational certificate') !== false ||
                strpos($applicant, 'vocational certificate') !== false) ? 100 : 0;
    }
    if (strpos($applicant, 'technical vocational certificate') !== false ||
        strpos($applicant, 'vocational certificate') !== false) return 0;

    $educationLevels = [
        'below see' => 0, 'below slc' => 0,
        'see slc' => 1, 'see passed' => 1, 'see' => 1, 'slc' => 1,
        'plus two intermediate' => 2, '2 intermediate' => 2, 'plus two' => 2, 'intermediate' => 2,
        'bachelor degree' => 3, 'bachelor' => 3,
        'master' => 4, 'phd' => 5
    ];
    $requiredLevel = null;
    $applicantLevel = null;
    foreach ($educationLevels as $level => $rank) {
        if ($required === $level || strpos($required, $level) !== false) { $requiredLevel = $rank; break; }
    }
    foreach ($educationLevels as $level => $rank) {
        if ($applicant === $level || strpos($applicant, $level) !== false) { $applicantLevel = $rank; break; }
    }
    if ($requiredLevel !== null && $applicantLevel !== null) return $applicantLevel >= $requiredLevel ? 100 : 0;
    return matching_text_similarity($requiredEducation, $applicantEducation);
}

function matching_experience_min_years($experience) {
    $value = matching_normalize_text($experience);
    if ($value === '' || strpos($value, 'fresher') !== false || strpos($value, 'no experience') !== false) return 0;
    if (strpos($value, 'less than 1') !== false) return 0.5;
    if (strpos($value, 'more than 5') !== false) return 5;
    if (preg_match('/(\\d+(?:\\.\\d+)?)/', $value, $matches)) return (float) $matches[1];
    return null;
}

function matching_experience_score($requiredExperience, $applicantExperience) {
    if (trim((string) $requiredExperience) === '') return null;
    $required = matching_normalize_text($requiredExperience);
    if ($required === '' || strpos($required, 'fresher') !== false || strpos($required, 'no experience') !== false) return 100;
    $requiredYears = matching_experience_min_years($requiredExperience);
    $applicantYears = matching_experience_min_years($applicantExperience);
    if ($requiredYears === null || $requiredYears <= 0) return matching_text_similarity($requiredExperience, $applicantExperience);
    if ($applicantYears === null) return 0;
    return round(min(($applicantYears / $requiredYears) * 100, 100), 2);
}

function calculate_job_match_score($applicant, $vacancy) {
    $components = [
        'skills' => ['score' => matching_skills_score($vacancy['skills'] ?? '', $applicant['job_skills'] ?? $applicant['skills'] ?? ''), 'weight' => 35],
        'education' => ['score' => matching_education_score($vacancy['qualification'] ?? '', $applicant['education'] ?? ''), 'weight' => 15],
        'experience' => ['score' => matching_experience_score($vacancy['experience'] ?? '', $applicant['job_experience'] ?? $applicant['experience'] ?? ''), 'weight' => 50]
    ];
    $weightedScore = 0;
    $totalWeight = 0;
    foreach ($components as $component) {
        if ($component['score'] !== null) {
            $weightedScore += $component['score'] * $component['weight'];
            $totalWeight += $component['weight'];
        }
    }
    return [
        'overall_score' => $totalWeight > 0 ? round($weightedScore / $totalWeight, 2) : null,
        'skills_score' => $components['skills']['score'],
        'education_score' => $components['education']['score'],
        'experience_score' => $components['experience']['score']
    ];
}
