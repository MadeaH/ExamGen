<?php
date_default_timezone_set('Asia/Manila');

$DB_HOST = 'localhost';
$DB_NAME = 'examgen';
$DB_USER = 'root';
$DB_PASS = '';

$dbOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    try {
        $pdo = new PDO("mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4", $DB_USER, $DB_PASS, $dbOptions);
    } catch (PDOException $e) {
        $missingDatabase = (int)$e->getCode() === 1049 || strpos($e->getMessage(), '[1049]') !== false;
        if (!$missingDatabase) {
            throw $e;
        }
        $server = new PDO("mysql:host={$DB_HOST};charset=utf8mb4", $DB_USER, $DB_PASS, $dbOptions);
        $server->exec("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo = new PDO("mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4", $DB_USER, $DB_PASS, $dbOptions);
    }

    require_once __DIR__ . '/install.php';
    examgen_prepare($pdo);
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    die('Could not connect to the database. Make sure MySQL is running in the XAMPP Control Panel. (' . htmlspecialchars($e->getMessage()) . ')');
}

if (!defined('APP_URL')) {
    $projectRoot = realpath(__DIR__ . '/..');
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT']);
    $appPath = str_replace('\\', '/', substr($projectRoot, strlen($docRoot)));
    define('APP_URL', $appPath);
}
