<?php
// config.example.php
// Copy to config.php and set your DB credentials OR configure environment variables

// Option A: use environment variables (recommended for hosted environments)
$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_name = getenv('DB_NAME') ?: 'school_fees';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO("mysql:host={$db_host};dbname={$db_name};charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    // In production you may want to handle/log this differently
    die('Database connection failed: ' . $e->getMessage());
}

function pdo_connect() {
    global $pdo;
    return $pdo;
}

?>
