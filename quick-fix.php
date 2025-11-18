<?php
/**
 * Quick Fix Script - Run this once to ensure everything is configured
 * Access: http://localhost/Artha-Solusi-Aditama-web/quick-fix.php
 */

header('Content-Type: text/html; charset=utf-8');

$fixes_applied = [];
$errors = [];

// Check if running on localhost or production
$is_localhost = in_array($_SERVER['SERVER_NAME'], ['localhost', '127.0.0.1', '::1']);
$base_path = $_SERVER['DOCUMENT_ROOT'] . ($is_localhost ? '/Artha-Solusi-Aditama-web' : '');

// Fix 1: Check .htaccess exists
$htaccess_path = $base_path . '/.htaccess';
if (!file_exists($htaccess_path)) {
    $errors[] = '.htaccess file not found at: ' . $htaccess_path;
} else {
    $fixes_applied[] = '✓ .htaccess file exists';
}

// Fix 2: Check theme-manager.js exists
$theme_js_path = $base_path . '/public/assets/js/theme-manager.js';
if (!file_exists($theme_js_path)) {
    $errors[] = 'theme-manager.js not found at: ' . $theme_js_path;
} else {
    $fixes_applied[] = '✓ theme-manager.js exists';
}

// Fix 3: Check database connection
try {
    require_once $base_path . '/src/config/database.php';
    $fixes_applied[] = '✓ Database connection successful';
    
    // Fix 4: Check if users table has theme column
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'theme'");
    if ($stmt->rowCount() > 0) {
        $fixes_applied[] = '✓ Users table has theme column';
    } else {
        // Try to add theme column
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN theme VARCHAR(10) DEFAULT 'light' AFTER language");
            $fixes_applied[] = '✓ Added theme column to users table';
        } catch (Exception $e) {
            $errors[] = 'Cannot add theme column: ' . $e->getMessage();
        }
    }
    
    // Fix 5: Update existing users with default theme if NULL
    $stmt = $pdo->exec("UPDATE users SET theme = 'light' WHERE theme IS NULL OR theme = ''");
    if ($stmt > 0) {
        $fixes_applied[] = "✓ Updated {$stmt} users with default theme";
    }
    
} catch (Exception $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}

// Fix 6: Check writable directories
$writable_dirs = [
    '/public/assets/uploads',
    '/tmp'
];

foreach ($writable_dirs as $dir) {
    $dir_path = $base_path . $dir;
    if (is_dir($dir_path) && is_writable($dir_path)) {
        $fixes_applied[] = "✓ Directory writable: {$dir}";
    } else {
        $errors[] = "Directory not writable: {$dir}";
    }
}

// Fix 7: Check PHP version
$php_version = PHP_VERSION;
if (version_compare($php_version, '7.4', '>=')) {
    $fixes_applied[] = "✓ PHP version OK: {$php_version}";
} else {
    $errors[] = "PHP version too old: {$php_version} (requires 7.4+)";
}

// Fix 8: Check required PHP extensions
$required_extensions = ['pdo', 'pdo_mysql', 'json', 'mbstring'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        $fixes_applied[] = "✓ PHP extension loaded: {$ext}";
    } else {
        $errors[] = "PHP extension missing: {$ext}";
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Fix - PT. Artha Solusi Aditama</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h1 class="text-3xl font-bold text-blue-600 mb-2 flex items-center gap-2">
                <i class="fas fa-tools"></i> Quick Fix Tool
            </h1>
            <p class="text-gray-600">PT. Artha Solusi Aditama - System Configuration Check</p>
            <p class="text-sm text-gray-500 mt-2">Run this script to verify all fixes are properly applied</p>
        </div>

        <!-- Summary -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="bg-green-50 border-l-4 border-green-500 rounded-lg p-4">
                <h3 class="text-green-700 font-bold mb-2 flex items-center gap-2">
                    <i class="fas fa-check-circle"></i> Fixes Applied
                </h3>
                <p class="text-3xl font-bold text-green-600"><?= count($fixes_applied) ?></p>
            </div>
            
            <div class="bg-<?= count($errors) > 0 ? 'red' : 'blue' ?>-50 border-l-4 border-<?= count($errors) > 0 ? 'red' : 'blue' ?>-500 rounded-lg p-4">
                <h3 class="text-<?= count($errors) > 0 ? 'red' : 'blue' ?>-700 font-bold mb-2 flex items-center gap-2">
                    <i class="fas fa-<?= count($errors) > 0 ? 'exclamation-triangle' : 'info-circle' ?>"></i> Issues Found
                </h3>
                <p class="text-3xl font-bold text-<?= count($errors) > 0 ? 'red' : 'blue' ?>-600"><?= count($errors) ?></p>
            </div>
        </div>

        <!-- Fixes Applied -->
        <?php if (!empty($fixes_applied)): ?>
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-green-600 mb-4 flex items-center gap-2">
                <i class="fas fa-check-circle"></i> Successful Checks
            </h2>
            <ul class="space-y-2">
                <?php foreach ($fixes_applied as $fix): ?>
                    <li class="text-green-700 flex items-start gap-2">
                        <i class="fas fa-check mt-1"></i>
                        <span><?= htmlspecialchars($fix) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Errors -->
        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-red-600 mb-4 flex items-center gap-2">
                <i class="fas fa-exclamation-triangle"></i> Issues to Fix
            </h2>
            <ul class="space-y-2">
                <?php foreach ($errors as $error): ?>
                    <li class="text-red-700 flex items-start gap-2">
                        <i class="fas fa-times mt-1"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Recommendations -->
        <div class="bg-blue-50 border-l-4 border-blue-500 rounded-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-blue-700 mb-4 flex items-center gap-2">
                <i class="fas fa-lightbulb"></i> Next Steps
            </h2>
            <ol class="list-decimal list-inside space-y-2 text-blue-700">
                <?php if (count($errors) === 0): ?>
                    <li>✅ All checks passed! System is properly configured.</li>
                    <li>Test theme functionality: <a href="theme-test.php" class="underline font-semibold">theme-test.php</a></li>
                    <li>Test network access: <a href="network-diagnostic.php" class="underline font-semibold">network-diagnostic.php</a></li>
                    <li>Deploy to production server if running on localhost</li>
                    <li>Clear browser cache and test on different devices</li>
                <?php else: ?>
                    <li>Fix the issues listed above</li>
                    <li>Refresh this page to verify fixes</li>
                    <li>Check file permissions (chmod 755 for directories, 644 for files)</li>
                    <li>Ensure all files are uploaded to correct locations</li>
                    <li>Contact hosting support if issues persist</li>
                <?php endif; ?>
            </ol>
        </div>

        <!-- Server Info -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-700 mb-4 flex items-center gap-2">
                <i class="fas fa-server"></i> Server Information
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="border-b pb-2">
                    <span class="text-gray-500">Server:</span>
                    <p class="font-semibold"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></p>
                </div>
                <div class="border-b pb-2">
                    <span class="text-gray-500">PHP Version:</span>
                    <p class="font-semibold"><?= PHP_VERSION ?></p>
                </div>
                <div class="border-b pb-2">
                    <span class="text-gray-500">Document Root:</span>
                    <p class="font-mono text-xs break-all"><?= $_SERVER['DOCUMENT_ROOT'] ?></p>
                </div>
                <div class="border-b pb-2">
                    <span class="text-gray-500">Base Path:</span>
                    <p class="font-mono text-xs break-all"><?= $base_path ?></p>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg shadow-lg p-6 text-white">
            <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                <i class="fas fa-link"></i> Quick Links
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <a href="index.php" class="bg-white/20 hover:bg-white/30 rounded-lg p-3 text-center transition">
                    <i class="fas fa-home mb-1 block"></i>
                    Home
                </a>
                <a href="theme-test.php" class="bg-white/20 hover:bg-white/30 rounded-lg p-3 text-center transition">
                    <i class="fas fa-palette mb-1 block"></i>
                    Theme Test
                </a>
                <a href="network-diagnostic.php" class="bg-white/20 hover:bg-white/30 rounded-lg p-3 text-center transition">
                    <i class="fas fa-network-wired mb-1 block"></i>
                    Network Test
                </a>
            </div>
        </div>

        <!-- Security Warning -->
        <?php if ($is_localhost): ?>
        <div class="bg-yellow-50 border-l-4 border-yellow-500 rounded-lg p-6 mt-6">
            <h3 class="text-yellow-700 font-bold mb-2 flex items-center gap-2">
                <i class="fas fa-exclamation-triangle"></i> Security Warning
            </h3>
            <p class="text-yellow-700 text-sm">
                This tool is running on localhost. Make sure to <strong>DELETE</strong> or <strong>RESTRICT ACCESS</strong> 
                to this file (quick-fix.php) when deploying to production server for security reasons.
            </p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
