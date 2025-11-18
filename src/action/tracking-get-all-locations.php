<?php
/**
 * API Endpoint: Get All Active Staff Locations
 * Purpose: Return all staff currently being tracked with their latest locations
 */

// Headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Initialize
session_start();
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'administrator') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Access denied. Administrator only.'
    ]);
    exit;
}

try {
    $today = date('Y-m-d');
    
    error_log("tracking-get-all-locations: Fetching data for date: $today");
    
    // Get all staff with active tracking sessions today
    $stmt = $pdo->prepare("
        SELECT 
            u.id as user_id,
            u.full_name,
            u.email,
            a.id as attendance_id,
            a.check_in_time,
            a.check_out_time,
            ts.id as session_id,
            ts.total_distance as distance_traveled_km,
            ts.is_active as is_tracking,
            (
                SELECT JSON_OBJECT(
                    'latitude', lt.latitude,
                    'longitude', lt.longitude,
                    'accuracy', lt.accuracy,
                    'speed', lt.speed,
                    'heading', lt.heading,
                    'battery_level', lt.battery_level,
                    'is_break_time', lt.is_break_time,
                    'tracked_at', lt.tracked_at
                )
                FROM location_tracking lt
                WHERE lt.attendance_id = a.id
                ORDER BY lt.tracked_at DESC
                LIMIT 1
            ) as last_location
        FROM users u
        LEFT JOIN attendances a ON u.id = a.user_id AND a.attendance_date = ?
        LEFT JOIN tracking_sessions ts ON a.id = ts.attendance_id AND DATE(ts.start_time) = ?
        WHERE u.role != 'administrator'
        ORDER BY u.full_name
    ");
    
    $stmt->execute([$today, $today]);
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("tracking-get-all-locations: Found " . count($staff) . " staff members");
    
    // Log first staff for debugging
    if (count($staff) > 0) {
        error_log("tracking-get-all-locations: First staff data - " . json_encode($staff[0]));
    }
    
    // Parse JSON last_location and convert numeric fields
    foreach ($staff as &$s) {
        if ($s['last_location']) {
            $s['last_location'] = json_decode($s['last_location'], true);
        }
        $s['is_tracking'] = (bool)$s['is_tracking'];
        // Convert distance to float (MySQL DECIMAL returns as string)
        $s['distance_traveled_km'] = $s['distance_traveled_km'] !== null ? (float)$s['distance_traveled_km'] : 0.0;
    }
    
    // Get summary statistics
    $activeTracking = 0;
    $onBreak = 0;
    foreach ($staff as $s) {
        if ($s['is_tracking']) {
            $activeTracking++;
            if ($s['last_location'] && $s['last_location']['is_break_time']) {
                $onBreak++;
            }
        }
    }
    
    // Get geofence alerts count (last 30 minutes)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as alert_count
        FROM geofence_alerts
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
    ");
    $stmt->execute();
    $alertData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'staff' => $staff,
        'summary' => [
            'total_staff' => count($staff),
            'active_tracking' => $activeTracking,
            'on_break' => $onBreak,
            'geofence_alerts' => $alertData['alert_count'] ?? 0
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Get all locations DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'details' => $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Get all locations error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error',
        'details' => $e->getMessage()
    ]);
}
