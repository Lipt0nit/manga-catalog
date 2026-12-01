<?php
// ============================================================
// File: db.example.php
// Purpose: Database connection through PDO.
// Copy this file to db.php and put your own values there.
// db.php is listed in .gitignore, so your real credentials are never committed.
// ============================================================

$db_host = 'localhost';
$db_name = 'manga_db';
$db_user = 'root';   // XAMPP default
$db_pass = '';       // XAMPP default is an empty password

$dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    die('Database connection error: ' . $e->getMessage());
}
