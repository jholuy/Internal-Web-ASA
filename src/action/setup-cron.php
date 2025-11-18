<?php
/**
 * Cron Job Setup and Test Script
 * 
 * This script helps setup the auto-alpha cron job
 * Run this file to test the cron functionality
 */

require_once __DIR__ . '/../config/database.php';

echo "=== Auto Alpha Cron Job Setup ===\n\n";

// Check if we can write to logs directory
$logDir = __DIR__ . '/../../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
    echo "✅ Created logs directory: $logDir\n";
} else {
    echo "✅ Logs directory exists: $logDir\n";
}

// Test log writing
$testLogFile = $logDir . '/test.log';
if (file_put_contents($testLogFile, "Test log entry\n")) {
    echo "✅ Log writing test successful\n";
    unlink($testLogFile);
} else {
    echo "❌ Log writing test failed\n";
}

// Database connection test
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'administrator'");
    $userCount = $stmt->fetchColumn();
    echo "✅ Database connection successful\n";
    echo "📊 Found $userCount non-admin users\n";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
}

echo "\n=== Cron Job Commands ===\n\n";

$cronScript = realpath(__DIR__ . '/auto-alpha-cron.php');

echo "📋 Add this to your crontab (crontab -e):\n";
echo "# Auto Alpha Generation - Every midnight\n";
echo "0 0 * * * /usr/bin/php \"$cronScript\" >> /dev/null 2>&1\n\n";

echo "🔧 For Windows Task Scheduler:\n";
echo "Program: C:\\xampp\\php\\php.exe\n";
echo "Arguments: \"$cronScript\"\n";
echo "Schedule: Daily at 00:00 (midnight)\n\n";

echo "🌐 Manual web trigger (for testing):\n";
$webUrl = "http://localhost/Artha-Solusi-Aditama-web/src/action/auto-alpha-cron.php?cron_key=alpha_cron_2025";
echo "$webUrl\n\n";

echo "🧪 Test run the script now? (y/n): ";
$handle = fopen("php://stdin", "r");
$line = fgets($handle);
fclose($handle);

if (trim($line) === 'y' || trim($line) === 'Y') {
    echo "\n=== Running Test ===\n";
    include 'auto-alpha-cron.php';
}

echo "\n✅ Setup complete!\n";
?>