<?php
/**
 * Database connection (PDO)
 * Foreign Employment Recruitment Management System
 */

$DB_HOST = 'localhost';
$DB_NAME = 'foreign_employment_system';
$DB_USER = 'root';
$DB_PASS = '';   // default XAMPP MySQL root password is empty

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()) .
        '<br>Make sure XAMPP MySQL is running and you imported database/schema.sql.');
}
