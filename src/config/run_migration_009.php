<?php
/**
 * Migration Runner for Location Tracking System
 * 
 * Run this file to create all necessary database tables
 * 
 * Usage:
 * - Terminal: php src/config/run_migration_009.php
 * - Browser: http://localhost/Artha-Solusi-Aditama-web/src/config/run_migration_009.php
 */

// Check if running in browser
$isBrowser = php_sapi_name() !== 'cli';

if ($isBrowser) {
    echo "<!DOCTYPE html><html><head><title>GPS Migration</title>";
    echo "<style>body{font-family:Arial;padding:20px;background:#f5f5f5;}</style>";
    echo "</head><body>";
    echo "<h1>GPS Tracking System - Database Migration</h1>";
}

// Migration Runner for Location Tracking System
// Run this file to create all necessary database tables

require_once __DIR__ . '/database.php';

try {
    // Read the SQL file
    $sqlFile = __DIR__ . '/migrations/009_create_location_tracking_tables.sql';
    
    if (!file_exists($sqlFile)) {
        $error = "Migration file not found: $sqlFile\n";
        if ($isBrowser) {
            echo "<div style='background:#f8d7da;padding:15px;border:1px solid #f5c6cb;border-radius:5px;'>";
            echo "<h2>❌ Error</h2>";
            echo "<p>$error</p>";
            echo "<p><strong>Solution:</strong> Make sure the SQL file exists at: <code>$sqlFile</code></p>";
            echo "</div></body></html>";
        }
        die($error);
    }
    
    if ($isBrowser) {
        echo "<div style='background:#d1ecf1;padding:15px;border:1px solid #bee5eb;border-radius:5px;margin-bottom:20px;'>";
        echo "<p>📄 Reading migration file: <code>$sqlFile</code></p>";
        echo "</div>";
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Split by delimiter to handle multiple statements
    $statements = explode(';', $sql);
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        
        // Skip empty statements and comments
        if (empty($statement) || strpos($statement, '--') === 0) {
            continue;
        }
        
        try {
            $pdo->exec($statement);
            $successCount++;
        } catch (PDOException $e) {
            // Check if it's just a "table already exists" error
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                $errorMsg = "Error executing statement: " . substr($statement, 0, 50) . "...\n" . $e->getMessage();
                if ($isBrowser) {
                    echo "<div style='background:#f8d7da;padding:10px;margin:5px 0;border-left:3px solid #dc3545;'>";
                    echo "<strong>Error:</strong> " . htmlspecialchars($errorMsg) . "</div>";
                } else {
                    echo $errorMsg . "\n\n";
                }
                $errorCount++;
            }
        }
    }
    
    if ($isBrowser) {
        echo "<div style='background:#d4edda;padding:15px;border:1px solid #c3e6cb;border-radius:5px;margin-top:20px;'>";
        echo "<h2>✅ Migration 009 Completed!</h2>";
        echo "<p><strong>Successful statements:</strong> $successCount</p>";
        echo "<p><strong>Errors (non-critical):</strong> $errorCount</p>";
        echo "</div>";
    } else {
        echo "\n=================================\n";
        echo "Migration 009 completed!\n";
        echo "Successful statements: $successCount\n";
        echo "Errors (non-critical): $errorCount\n";
        echo "=================================\n";
    }
    
    // Verify tables were created
    if ($isBrowser) {
        echo "<div style='background:#fff;padding:15px;border:1px solid #ddd;border-radius:5px;margin-top:20px;'>";
        echo "<h3>📊 Verifying Tables...</h3>";
        echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%;'>";
        echo "<tr style='background:#f8f9fa;'><th>Table Name</th><th>Status</th><th>Row Count</th></tr>";
    } else {
        echo "\nVerifying tables...\n";
    }
    
    $tables = [
        'location_tracking',
        'geofence_zones',
        'user_tracking_settings',
        'geofence_alerts',
        'tracking_sessions',
        'tracking_system_settings'
    ];
    
    $allSuccess = true;
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        
        $rowCount = 0;
        if ($exists) {
            $countStmt = $pdo->query("SELECT COUNT(*) as cnt FROM `$table`");
            $rowCount = $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        }
        
        if ($isBrowser) {
            $color = $exists ? '#d4edda' : '#f8d7da';
            $status = $exists ? '✓ EXISTS' : '✗ NOT FOUND';
            echo "<tr style='background:$color;'>";
            echo "<td><strong>$table</strong></td>";
            echo "<td>$status</td>";
            echo "<td>" . ($exists ? $rowCount : 'N/A') . "</td>";
            echo "</tr>";
        } else {
            if ($exists) {
                echo "✓ Table '$table' exists (rows: $rowCount)\n";
            } else {
                echo "✗ Table '$table' NOT FOUND\n";
                $allSuccess = false;
            }
        }
        
        if (!$exists) {
            $allSuccess = false;
        }
    }
    
    if ($isBrowser) {
        echo "</table></div>";
        
        if ($allSuccess) {
            echo "<div style='background:#d4edda;padding:15px;border:1px solid #c3e6cb;border-radius:5px;margin-top:20px;'>";
            echo "<h2>🎉 Success!</h2>";
            echo "<p>All GPS tracking tables have been created successfully!</p>";
            echo "<p><strong>Next steps:</strong></p>";
            echo "<ol>";
            echo "<li>Go to <a href='/Artha-Solusi-Aditama-web/dashboard.php?page=gps'>GPS Management</a></li>";
            echo "<li>Clear browser cache (Ctrl + Shift + Delete)</li>";
            echo "<li>Hard refresh (Ctrl + F5)</li>";
            echo "<li>Map should now display properly</li>";
            echo "</ol>";
            echo "</div>";
        } else {
            echo "<div style='background:#f8d7da;padding:15px;border:1px solid #f5c6cb;border-radius:5px;margin-top:20px;'>";
            echo "<h2>⚠️ Warning</h2>";
            echo "<p>Some tables were not created. Please check the errors above and try again.</p>";
            echo "</div>";
        }
        
        echo "</body></html>";
    } else {
        if ($allSuccess) {
            echo "\n✅ All done! Location tracking system is ready to use.\n";
        } else {
            echo "\n⚠️ Some tables are missing. Please check errors above.\n";
        }
    }
} catch (Exception $e) {
    $errorMsg = "Fatal error: " . $e->getMessage();
    if ($isBrowser) {
        echo "<div style='background:#f8d7da;padding:15px;border:1px solid #f5c6cb;border-radius:5px;margin-top:20px;'>";
        echo "<h2>❌ Fatal Error</h2>";
        echo "<p>" . htmlspecialchars($errorMsg) . "</p>";
        echo "<p><strong>Common solutions:</strong></p>";
        echo "<ul>";
        echo "<li>Make sure XAMPP MySQL is running</li>";
        echo "<li>Check database connection in src/config/database.php</li>";
        echo "<li>Verify migration SQL file exists</li>";
        echo "</ul>";
        echo "</div></body></html>";
    } else {
        echo $errorMsg . "\n";
    }
    exit(1);
}
