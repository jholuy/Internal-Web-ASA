<?php
/**
 * Cron Job: Cleanup Old GPS Tracking Data
 * Purpose: Menghapus data tracking lama untuk menjaga performa database
 * 
 * Jalankan setiap hari jam 00:00 via cPanel Cron Jobs:
 * 0 0 * * * php /srv1016286/public_html/Artha-Solusi-Aditama-web/cron-cleanup-tracking.php
 */

require_once __DIR__ . '/src/config/database.php';

$logFile = __DIR__ . '/logs/cleanup-tracking.log';

function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
    echo "[{$timestamp}] {$message}\n";
}

try {
    writeLog("========================================");
    writeLog("GPS Tracking Cleanup Started");
    
    // Get retention period from settings (default: 2 months)
    $stmt = $pdo->query("SELECT setting_value FROM tracking_system_settings WHERE setting_key = 'data_retention_months'");
    $retentionMonths = $stmt ? (int)$stmt->fetchColumn() : 2;
    
    writeLog("Retention period: {$retentionMonths} months");
    
    // Calculate cutoff date
    $cutoffDate = date('Y-m-d', strtotime("-{$retentionMonths} months"));
    writeLog("Cutoff date: {$cutoffDate}");
    
    // 1. Delete old location tracking data
    $stmt = $pdo->prepare("DELETE FROM location_tracking WHERE tracked_at < ?");
    $stmt->execute([$cutoffDate . ' 00:00:00']);
    $deletedLocations = $stmt->rowCount();
    writeLog("✅ Deleted {$deletedLocations} old location records");
    
    // 2. Delete old geofence alerts
    $stmt = $pdo->prepare("DELETE FROM geofence_alerts WHERE created_at < ?");
    $stmt->execute([$cutoffDate . ' 00:00:00']);
    $deletedAlerts = $stmt->rowCount();
    writeLog("✅ Deleted {$deletedAlerts} old geofence alerts");
    
    // 3. Delete orphaned tracking sessions (no active attendance)
    $stmt = $pdo->query("
        DELETE ts FROM tracking_sessions ts
        LEFT JOIN attendances a ON ts.attendance_id = a.id
        WHERE a.id IS NULL OR ts.start_time < '{$cutoffDate} 00:00:00'
    ");
    $deletedSessions = $stmt->rowCount();
    writeLog("✅ Deleted {$deletedSessions} orphaned tracking sessions");
    
    // 4. Optimize tables
    writeLog("Optimizing tables...");
    $pdo->exec("OPTIMIZE TABLE location_tracking");
    $pdo->exec("OPTIMIZE TABLE geofence_alerts");
    $pdo->exec("OPTIMIZE TABLE tracking_sessions");
    writeLog("✅ Tables optimized");
    
    // 5. Get statistics
    $stmt = $pdo->query("SELECT COUNT(*) FROM location_tracking");
    $totalLocations = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM tracking_sessions WHERE is_active = 1");
    $activeSessions = $stmt->fetchColumn();
    
    writeLog("========================================");
    writeLog("Cleanup Summary:");
    writeLog("- Deleted locations: {$deletedLocations}");
    writeLog("- Deleted alerts: {$deletedAlerts}");
    writeLog("- Deleted sessions: {$deletedSessions}");
    writeLog("- Remaining locations: {$totalLocations}");
    writeLog("- Active sessions: {$activeSessions}");
    writeLog("========================================");
    writeLog("GPS Tracking Cleanup Completed Successfully");
    writeLog("========================================\n");
    
} catch (Exception $e) {
    writeLog("❌ ERROR: " . $e->getMessage());
    writeLog("Stack trace: " . $e->getTraceAsString());
    exit(1);
}
