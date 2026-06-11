<?php
// config.php – DB connection for StockMate
// Works locally with XAMPP, and on InfinityFree after you fill in the production DB values below.

date_default_timezone_set('Asia/Tokyo');

$hostName = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = PHP_SAPI === 'cli'
    || str_starts_with($hostName, 'localhost')
    || str_starts_with($hostName, '127.0.0.1');

if ($isLocal) {
    // Local XAMPP settings
    $db_host = 'localhost';
    $db_name = 'stockmate';
    $db_user = 'root';
    $db_pass = '';
    $debug = true;
} else {

    $db_host = 'xxx';
    $db_name = 'xxx';
    $db_user = 'xxx';
    $db_pass = 'xxx';
    $debug = false;
}

if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', $debug);
}

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    if (APP_DEBUG) {
        die('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
    die('Database connection failed. Please check config.php database settings.');
}
?>
