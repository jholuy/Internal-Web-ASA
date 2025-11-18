<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GPS System Diagnostic</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            max-width: 1000px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .diagnostic-box {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .diagnostic-box h2 {
            margin-top: 0;
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .status-item {
            padding: 10px;
            margin: 8px 0;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .status-ok {
            background: #d4edda;
            border-left: 4px solid #28a745;
        }
        .status-error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
        }
        .status-warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 12px;
        }
        .badge-ok { background: #28a745; color: white; }
        .badge-error { background: #dc3545; color: white; }
        .badge-warning { background: #ffc107; color: black; }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .code-block {
            background: #282c34;
            color: #abb2bf;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            margin: 10px 0;
        }
        .refresh-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .refresh-btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <h1 style="text-align:center; color: #333;">🔍 GPS Tracking System Diagnostic</h1>
    <p style="text-align:center; color: #666; margin-bottom: 30px;">
        Diagnostic halaman untuk troubleshooting GPS Management Error 500
    </p>

    <?php
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    $checks = [
        'files' => [],
        'database' => [],
        'permissions' => [],
        'data' => []
    ];

    // 1. FILE CHECKS
    echo '<div class="diagnostic-box">';
    echo '<h2>📁 1. File System Check</h2>';
    
    $requiredFiles = [
        'API Geofences' => __DIR__ . '/src/action/tracking-get-geofences.php',
        'API Locations' => __DIR__ . '/src/action/tracking-get-all-locations.php',
        'Database Config' => __DIR__ . '/src/config/database.php',
        'Auth Include' => __DIR__ . '/src/includes/auth.php',
        'GPS Management' => __DIR__ . '/src/pages/gps-management.php',
    ];

    foreach ($requiredFiles as $name => $path) {
        $exists = file_exists($path);
        $readable = $exists ? is_readable($path) : false;
        $size = $exists ? filesize($path) : 0;
        
        echo '<div class="status-item ' . ($exists && $readable ? 'status-ok' : 'status-error') . '">';
        echo '<span><strong>' . $name . ':</strong> <code>' . basename($path) . '</code>';
        if ($exists && $readable) {
            echo ' (' . number_format($size) . ' bytes)';
        }
        echo '</span>';
        echo '<span class="badge ' . ($exists && $readable ? 'badge-ok' : 'badge-error') . '">';
        echo $exists ? ($readable ? '✓ OK' : '✗ NOT READABLE') : '✗ MISSING';
        echo '</span>';
        echo '</div>';
        
        $checks['files'][$name] = $exists && $readable;
    }
    echo '</div>';

    // 2. DATABASE CHECKS
    echo '<div class="diagnostic-box">';
    echo '<h2>🗄️ 2. Database Connection & Tables</h2>';
    
    try {
        require_once __DIR__ . '/src/config/database.php';
        
        echo '<div class="status-item status-ok">';
        echo '<span><strong>Database Connection:</strong> Connected to <code>' . ($pdo->query("SELECT DATABASE()")->fetchColumn()) . '</code></span>';
        echo '<span class="badge badge-ok">✓ OK</span>';
        echo '</div>';
        
        $checks['database']['connection'] = true;
        
        // Check tables
        $requiredTables = [
            'geofence_zones',
            'location_tracking',
            'tracking_sessions',
            'tracking_system_settings',
            'user_tracking_settings',
            'geofence_alerts'
        ];
        
        foreach ($requiredTables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            $exists = $stmt->rowCount() > 0;
            
            if ($exists) {
                $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
                echo '<div class="status-item status-ok">';
                echo '<span><strong>Table:</strong> <code>' . $table . '</code> (' . $count . ' rows)</span>';
                echo '<span class="badge badge-ok">✓ EXISTS</span>';
                echo '</div>';
            } else {
                echo '<div class="status-item status-error">';
                echo '<span><strong>Table:</strong> <code>' . $table . '</code></span>';
                echo '<span class="badge badge-error">✗ MISSING</span>';
                echo '</div>';
            }
            
            $checks['database'][$table] = $exists;
        }
        
        // Check geofence_zones columns
        $stmt = $pdo->query("DESCRIBE geofence_zones");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo '<div class="status-item ' . (in_array('latitude', $columns) ? 'status-ok' : 'status-error') . '">';
        echo '<span><strong>Column Check:</strong> <code>latitude</code> in geofence_zones</span>';
        echo '<span class="badge ' . (in_array('latitude', $columns) ? 'badge-ok' : 'badge-error') . '">';
        echo in_array('latitude', $columns) ? '✓ FOUND' : '✗ MISSING';
        echo '</span>';
        echo '</div>';
        
        echo '<div class="status-item ' . (in_array('longitude', $columns) ? 'status-ok' : 'status-error') . '">';
        echo '<span><strong>Column Check:</strong> <code>longitude</code> in geofence_zones</span>';
        echo '<span class="badge ' . (in_array('longitude', $columns) ? 'badge-ok' : 'badge-error') . '">';
        echo in_array('longitude', $columns) ? '✓ FOUND' : '✗ MISSING';
        echo '</span>';
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="status-item status-error">';
        echo '<span><strong>Database Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</span>';
        echo '<span class="badge badge-error">✗ ERROR</span>';
        echo '</div>';
        
        $checks['database']['connection'] = false;
    }
    echo '</div>';

    // 3. DATA VALIDATION
    if (!empty($pdo)) {
        echo '<div class="diagnostic-box">';
        echo '<h2>📊 3. Data Validation</h2>';
        
        try {
            // Get geofence zones
            $stmt = $pdo->query("SELECT id, name, latitude, longitude, radius_meters, is_active FROM geofence_zones LIMIT 5");
            $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($zones) > 0) {
                echo '<div class="status-item status-ok">';
                echo '<span><strong>Geofence Zones:</strong> ' . count($zones) . ' zone(s) found</span>';
                echo '<span class="badge badge-ok">✓ DATA EXISTS</span>';
                echo '</div>';
                
                echo '<div class="code-block">';
                echo '<pre>' . json_encode($zones, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>';
                echo '</div>';
            } else {
                echo '<div class="status-item status-warning">';
                echo '<span><strong>Geofence Zones:</strong> No zones found</span>';
                echo '<span class="badge badge-warning">⚠ EMPTY</span>';
                echo '</div>';
            }
            
            // Get system settings
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM tracking_system_settings LIMIT 5");
            $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($settings) > 0) {
                echo '<div class="status-item status-ok">';
                echo '<span><strong>System Settings:</strong> ' . count($settings) . ' setting(s) configured</span>';
                echo '<span class="badge badge-ok">✓ CONFIGURED</span>';
                echo '</div>';
            }
            
        } catch (Exception $e) {
            echo '<div class="status-item status-error">';
            echo '<span><strong>Data Query Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</span>';
            echo '<span class="badge badge-error">✗ ERROR</span>';
            echo '</div>';
        }
        
        echo '</div>';
    }

    // 4. API TEST
    echo '<div class="diagnostic-box">';
    echo '<h2>🔌 4. API Endpoint Test</h2>';
    echo '<p style="color:#666;font-size:14px;">Test API endpoints untuk memastikan response benar</p>';
    
    $apiEndpoints = [
        'Get Geofences' => '/Artha-Solusi-Aditama-web/src/action/tracking-get-geofences.php',
        'Get Locations' => '/Artha-Solusi-Aditama-web/src/action/tracking-get-all-locations.php',
    ];
    
    foreach ($apiEndpoints as $name => $url) {
        $fullUrl = 'https://' . $_SERVER['HTTP_HOST'] . $url;
        echo '<div class="status-item status-warning">';
        echo '<span><strong>' . $name . ':</strong> <a href="' . $fullUrl . '" target="_blank">' . $url . '</a></span>';
        echo '<span class="badge badge-warning">⚠ MANUAL TEST</span>';
        echo '</div>';
    }
    
    echo '<p style="color:#666;font-size:13px;margin-top:15px;">
        ℹ️ <strong>Cara test:</strong> Klik link di atas. Jika muncul JSON response (bukan error 500), berarti API sudah bekerja!
    </p>';
    echo '</div>';

    // 5. SUMMARY
    echo '<div class="diagnostic-box" style="background:#f8f9fa;">';
    echo '<h2>📋 5. Diagnostic Summary</h2>';
    
    $totalChecks = 0;
    $passedChecks = 0;
    
    foreach ($checks as $category => $items) {
        foreach ($items as $check => $passed) {
            $totalChecks++;
            if ($passed) $passedChecks++;
        }
    }
    
    $percentage = $totalChecks > 0 ? round(($passedChecks / $totalChecks) * 100) : 0;
    
    echo '<div style="text-align:center; padding:20px;">';
    echo '<div style="font-size:48px; font-weight:bold; color:' . ($percentage >= 80 ? '#28a745' : ($percentage >= 50 ? '#ffc107' : '#dc3545')) . ';">';
    echo $percentage . '%';
    echo '</div>';
    echo '<div style="font-size:18px; color:#666; margin-top:10px;">';
    echo $passedChecks . ' / ' . $totalChecks . ' checks passed';
    echo '</div>';
    echo '</div>';
    
    if ($percentage < 100) {
        echo '<div class="status-item status-warning">';
        echo '<span><strong>Rekomendasi:</strong> Ada beberapa issue yang perlu diperbaiki. Lihat detail di atas.</span>';
        echo '</div>';
    } else {
        echo '<div class="status-item status-ok">';
        echo '<span><strong>Status:</strong> Semua checks passed! Sistem siap digunakan.</span>';
        echo '<span class="badge badge-ok">✓ READY</span>';
        echo '</div>';
    }
    
    echo '<div style="text-align:center; margin-top:20px;">';
    echo '<button class="refresh-btn" onclick="location.reload()">🔄 Refresh Diagnostic</button>';
    echo '</div>';
    
    echo '</div>';
    ?>

    <div style="text-align:center; color:#999; font-size:12px; margin-top:30px;">
        Generated: <?php echo date('Y-m-d H:i:s'); ?> | 
        Server: <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?> | 
        PHP: <?php echo PHP_VERSION; ?>
    </div>
</body>
</html>
