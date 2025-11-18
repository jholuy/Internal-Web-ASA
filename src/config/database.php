<?php
$host = "localhost";
$dbname = "asa";
$username = "root"; // ganti jika beda
$password = "";     // ganti jika ada password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch(PDOException $e) {
    // For API endpoints, throw the error instead of dying
    if (php_sapi_name() === 'cli' || (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/src/action/') !== false)) {
        throw new Exception("Database connection failed: " . $e->getMessage());
    }
    // For regular pages, show error
    die("Koneksi database gagal: " . $e->getMessage());
}

// Application-wide settings
if (!defined('BASE_URL')) {
    // Allow override via environment variable APP_BASE_URL
    $defaultBase = '/Artha-Solusi-Aditama-web';
    $env = getenv('APP_BASE_URL');
    $base = $env !== false && $env !== '' ? $env : $defaultBase;
    define('BASE_URL', rtrim($base, '/'));
}
?>
