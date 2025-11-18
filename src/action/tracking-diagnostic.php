<?php
// Diagnostic file to check what's wrong with tracking APIs
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== TRACKING API DIAGNOSTIC ===\n\n";

// 1. Check if api-response.php exists
$apiResponsePath = __DIR__ . '/../helpers/api-response.php';
echo "1. Checking api-response.php...\n";
echo "   Path: $apiResponsePath\n";
echo "   Exists: " . (file_exists($apiResponsePath) ? "YES ✓" : "NO ✗") . "\n\n";

if (!file_exists($apiResponsePath)) {
    echo "   ERROR: api-response.php NOT FOUND!\n";
    echo "   This is why tracking-get-geofences.php fails!\n\n";
}

// 2. Check database connection
echo "2. Checking database connection...\n";
try {
    require_once __DIR__ . '/../config/database.php';
    echo "   Database file loaded: YES ✓\n";
    
    if (isset($pdo)) {
        echo "   Connection established: YES ✓\n";
        
        // Test query
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM geofence_zones");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "   Geofence zones in DB: " . $result['count'] . "\n";
    } else {
        echo "   Connection established: NO ✗\n";
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

echo "\n3. Checking session...\n";
session_start();
echo "   Session started: YES ✓\n";
echo "   User logged in: " . (isset($_SESSION['user_id']) ? "YES ✓" : "NO ✗") . "\n";
if (isset($_SESSION['user_id'])) {
    echo "   User ID: " . $_SESSION['user_id'] . "\n";
    echo "   Role: " . ($_SESSION['role'] ?? 'not set') . "\n";
}

echo "\n4. Checking required files...\n";
$requiredFiles = [
    'api-response.php' => __DIR__ . '/../helpers/api-response.php',
    'database.php' => __DIR__ . '/../config/database.php',
    'auth.php' => __DIR__ . '/../includes/auth.php',
    'tracking-get-geofences.php' => __DIR__ . '/tracking-get-geofences.php',
];

foreach ($requiredFiles as $name => $path) {
    echo "   $name: " . (file_exists($path) ? "EXISTS ✓" : "MISSING ✗") . "\n";
}

echo "\n=== END DIAGNOSTIC ===\n";
