<?php
/**
 * Bootstrap file - include this at the very top of every page
 * (before any HTML output).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';
