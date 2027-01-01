<?php
/**
 * Global constants
 */

// Base URL of the project on your local XAMPP htdocs folder.
// Change 'foreign-employment-system' if you renamed the folder.
define('BASE_URL', '/foreign-employment-system/');

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_DOC_TYPES', ['pdf', 'jpg', 'jpeg', 'png']);
define('ALLOWED_IMG_TYPES', ['jpg', 'jpeg', 'png', 'webp']);

define('RECRUITMENT_STAGES', ['Medical', 'Contract Paper', 'Work Permit', 'Orientation', 'SHRAM', 'E-Visa']);

define('SITE_NAME', 'Nepal Foreign Employment Portal');

define('GULF_COUNTRIES', ['Qatar', 'Saudi Arabia', 'UAE', 'Kuwait', 'Bahrain', 'Oman']);
