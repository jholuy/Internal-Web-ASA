<?php
/**
 * Network Diagnostic Tool
 * Helps diagnose why website might not be accessible from certain providers
 */

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Collect server and client information
$diagnostics = [
    'timestamp' => date('Y-m-d H:i:s'),
    'server_info' => [
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'server_protocol' => $_SERVER['SERVER_PROTOCOL'] ?? 'Unknown',
        'server_name' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
        'server_addr' => $_SERVER['SERVER_ADDR'] ?? 'Unknown',
        'server_port' => $_SERVER['SERVER_PORT'] ?? 'Unknown',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
    ],
    'client_info' => [
        'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        'remote_port' => $_SERVER['REMOTE_PORT'] ?? 'Unknown',
        'http_host' => $_SERVER['HTTP_HOST'] ?? 'Unknown',
        'request_uri' => $_SERVER['REQUEST_URI'] ?? 'Unknown',
        'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'Unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'accept_language' => $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'Unknown',
        'accept_encoding' => $_SERVER['HTTP_ACCEPT_ENCODING'] ?? 'Unknown',
        'http_referer' => $_SERVER['HTTP_REFERER'] ?? 'None',
        'request_scheme' => $_SERVER['REQUEST_SCHEME'] ?? 'Unknown',
        'https' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'Yes' : 'No',
    ],
    'headers' => [
        'x_forwarded_for' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'Not set',
        'x_real_ip' => $_SERVER['HTTP_X_REAL_IP'] ?? 'Not set',
        'cloudflare_ip' => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? 'Not set',
        'x_forwarded_proto' => $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? 'Not set',
    ],
    'php_info' => [
        'php_version' => PHP_VERSION,
        'loaded_extensions' => get_loaded_extensions(),
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
        'post_max_size' => ini_get('post_max_size'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
    ],
    'network_tests' => []
];

// Test DNS resolution
$domain = $_SERVER['HTTP_HOST'] ?? 'srv1016286.hstgr.cloud';
$dns_records = @dns_get_record($domain, DNS_A + DNS_AAAA + DNS_CNAME);
$diagnostics['network_tests']['dns_records'] = $dns_records ? $dns_records : 'Cannot resolve DNS';

// Test if .htaccess exists
$htaccess_path = $_SERVER['DOCUMENT_ROOT'] . '/.htaccess';
$diagnostics['network_tests']['htaccess_exists'] = file_exists($htaccess_path) ? 'Yes' : 'No';
if (file_exists($htaccess_path)) {
    $diagnostics['network_tests']['htaccess_readable'] = is_readable($htaccess_path) ? 'Yes' : 'No';
}

// Test database connection
try {
    require_once __DIR__ . '/src/config/database.php';
    $diagnostics['network_tests']['database_connection'] = 'Success';
} catch (Exception $e) {
    $diagnostics['network_tests']['database_connection'] = 'Failed: ' . $e->getMessage();
}

// Detect ISP/Provider (rough estimation)
$ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$provider_info = 'Unknown';
if (function_exists('gethostbyaddr')) {
    $hostname = @gethostbyaddr($ip);
    $provider_info = $hostname !== $ip ? $hostname : 'Cannot resolve hostname';
}
$diagnostics['client_info']['provider_hostname'] = $provider_info;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Network Diagnostic Tool - PT. Artha Solusi Aditama</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Courier New', monospace; }
        .diagnostic-section { border-left: 4px solid #3b82f6; }
        .status-ok { color: #10b981; }
        .status-warning { color: #f59e0b; }
        .status-error { color: #ef4444; }
    </style>
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h1 class="text-3xl font-bold text-blue-600 mb-2">🔍 Network Diagnostic Tool</h1>
            <p class="text-gray-600">PT. Artha Solusi Aditama - Troubleshooting Access Issues</p>
            <p class="text-sm text-gray-500 mt-2">Generated: <?= $diagnostics['timestamp'] ?></p>
        </div>

        <!-- Quick Status -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Connection Status</h3>
                <p class="text-2xl font-bold status-ok">✓ Connected</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Protocol</h3>
                <p class="text-2xl font-bold <?= $diagnostics['client_info']['https'] === 'Yes' ? 'status-ok' : 'status-warning' ?>">
                    <?= $diagnostics['client_info']['https'] === 'Yes' ? 'HTTPS ✓' : 'HTTP ⚠' ?>
                </p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Your IP</h3>
                <p class="text-lg font-mono"><?= htmlspecialchars($ip) ?></p>
            </div>
        </div>

        <!-- Client Information -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6 diagnostic-section">
            <h2 class="text-xl font-bold text-blue-600 mb-4">📱 Client Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($diagnostics['client_info'] as $key => $value): ?>
                    <div class="border-b pb-2">
                        <span class="text-sm text-gray-500 uppercase"><?= str_replace('_', ' ', $key) ?>:</span>
                        <p class="font-mono text-sm break-all"><?= htmlspecialchars($value) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Server Information -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6 diagnostic-section">
            <h2 class="text-xl font-bold text-blue-600 mb-4">🖥️ Server Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($diagnostics['server_info'] as $key => $value): ?>
                    <div class="border-b pb-2">
                        <span class="text-sm text-gray-500 uppercase"><?= str_replace('_', ' ', $key) ?>:</span>
                        <p class="font-mono text-sm break-all"><?= htmlspecialchars($value) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Network Tests -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6 diagnostic-section">
            <h2 class="text-xl font-bold text-blue-600 mb-4">🌐 Network Tests</h2>
            <?php foreach ($diagnostics['network_tests'] as $key => $value): ?>
                <div class="border-b pb-3 mb-3">
                    <span class="text-sm font-semibold text-gray-700 uppercase"><?= str_replace('_', ' ', $key) ?>:</span>
                    <?php if (is_array($value)): ?>
                        <pre class="bg-gray-100 p-3 rounded mt-2 text-xs overflow-auto"><?= htmlspecialchars(json_encode($value, JSON_PRETTY_PRINT)) ?></pre>
                    <?php else: ?>
                        <p class="font-mono text-sm mt-1"><?= htmlspecialchars($value) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Headers Information -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6 diagnostic-section">
            <h2 class="text-xl font-bold text-blue-600 mb-4">📋 Special Headers</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($diagnostics['headers'] as $key => $value): ?>
                    <div class="border-b pb-2">
                        <span class="text-sm text-gray-500 uppercase"><?= str_replace('_', ' ', $key) ?>:</span>
                        <p class="font-mono text-sm"><?= htmlspecialchars($value) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recommendations -->
        <div class="bg-blue-50 border-l-4 border-blue-500 p-6 rounded-lg">
            <h2 class="text-xl font-bold text-blue-700 mb-4">💡 Recommendations</h2>
            <ul class="list-disc list-inside space-y-2 text-gray-700">
                <?php if ($diagnostics['client_info']['https'] === 'No'): ?>
                    <li class="status-warning">⚠ Consider forcing HTTPS for better security and compatibility</li>
                <?php endif; ?>
                
                <?php if ($diagnostics['network_tests']['htaccess_exists'] === 'No'): ?>
                    <li class="status-error">❌ .htaccess file is missing - This may cause routing issues</li>
                <?php else: ?>
                    <li class="status-ok">✓ .htaccess file exists</li>
                <?php endif; ?>
                
                <?php if (stripos($diagnostics['network_tests']['database_connection'], 'Success') !== false): ?>
                    <li class="status-ok">✓ Database connection is working</li>
                <?php else: ?>
                    <li class="status-error">❌ Database connection failed</li>
                <?php endif; ?>
                
                <li>📌 For provider-specific issues: Contact your hosting provider (Hostinger) to check if there are any IP-based restrictions or geo-blocking enabled</li>
                <li>📌 Test from different networks: Try accessing via VPN to see if the issue is provider-specific</li>
                <li>📌 Check DNS propagation: Use tools like whatsmydns.net to verify DNS records are properly propagated</li>
                <li>📌 Cloudflare: If using Cloudflare, check firewall rules and security settings</li>
            </ul>
        </div>

        <!-- Back to Home -->
        <div class="mt-6 text-center">
            <a href="index.php" class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                ← Back to Home
            </a>
        </div>
    </div>

    <script>
        // Add real-time browser information
        window.addEventListener('DOMContentLoaded', function() {
            console.log('Network Diagnostic Tool loaded successfully');
            console.log('Screen Resolution:', screen.width + 'x' + screen.height);
            console.log('Browser:', navigator.userAgent);
            console.log('Connection Type:', navigator.connection?.effectiveType || 'Unknown');
        });
    </script>
</body>
</html>
