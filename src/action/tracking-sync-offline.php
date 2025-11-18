<?php
/**
 * API Endpoint: Get Offline Queue (for offline support)
 * Purpose: Store locations when offline, sync when online
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Get JSON input (array of queued locations)
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['locations']) || !is_array($input['locations'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing locations array']);
    exit;
}

try {
    $successCount = 0;
    $failedCount = 0;
    $errors = [];
    
    // Process each queued location
    foreach ($input['locations'] as $index => $location) {
        // Validate required fields
        if (!isset($location['latitude']) || !isset($location['longitude']) || 
            !isset($location['attendance_id']) || !isset($location['timestamp'])) {
            $failedCount++;
            $errors[] = "Location #$index: Missing required fields";
            continue;
        }
        
        // Verify attendance ownership
        $stmt = $pdo->prepare("SELECT id FROM attendances WHERE id = ? AND user_id = ?");
        $stmt->execute([$location['attendance_id'], $userId]);
        if (!$stmt->fetch()) {
            $failedCount++;
            $errors[] = "Location #$index: Invalid attendance_id";
            continue;
        }
        
        // Check if user has tracking enabled
        $stmt = $pdo->prepare("
            SELECT tracking_enabled FROM user_tracking_settings WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($settings && $settings['tracking_enabled'] == 0) {
            $failedCount++;
            $errors[] = "Location #$index: Tracking disabled for user";
            continue;
        }
        
        // Check if timestamp is valid (not too old - max 24 hours)
        $timestamp = strtotime($location['timestamp']);
        $now = time();
        if (($now - $timestamp) > 86400) { // 24 hours
            $failedCount++;
            $errors[] = "Location #$index: Timestamp too old (>24h)";
            continue;
        }
        
        // Get tracking settings for accuracy check
        $stmt = $pdo->query("SELECT min_accuracy_meters FROM tracking_system_settings LIMIT 1");
        $systemSettings = $stmt->fetch(PDO::FETCH_ASSOC);
        $minAccuracy = $systemSettings['min_accuracy_meters'] ?? 50;
        
        // Validate accuracy
        $accuracy = $location['accuracy'] ?? 999;
        if ($accuracy > $minAccuracy) {
            $failedCount++;
            $errors[] = "Location #$index: Accuracy too low ($accuracy > $minAccuracy)";
            continue;
        }
        
        // Determine if it's break time
        $trackedTime = new DateTime($location['timestamp']);
        $isBreakTime = isBreakTime($trackedTime);
        
        // Insert location
        $stmt = $pdo->prepare("
            INSERT INTO location_tracking 
            (user_id, attendance_id, latitude, longitude, accuracy, speed, heading, 
             battery_level, is_break_time, tracked_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $location['attendance_id'],
            $location['latitude'],
            $location['longitude'],
            $accuracy,
            $location['speed'] ?? null,
            $location['heading'] ?? null,
            $location['battery'] ?? null,
            $isBreakTime ? 1 : 0,
            $location['timestamp']
        ]);
        
        // Check geofencing if not break time
        if (!$isBreakTime) {
            checkGeofencing($pdo, $userId, $location['attendance_id'], 
                          $location['latitude'], $location['longitude']);
        }
        
        $successCount++;
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Synced $successCount locations",
        'summary' => [
            'total' => count($input['locations']),
            'success' => $successCount,
            'failed' => $failedCount
        ],
        'errors' => $errors
    ]);
    
} catch (PDOException $e) {
    error_log("Offline sync error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

/**
 * Check if current time is within break hours
 */
function isBreakTime($datetime) {
    global $pdo;
    
    $stmt = $pdo->query("SELECT break_start_time, break_end_time FROM tracking_system_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$settings) {
        return false;
    }
    
    $currentTime = $datetime->format('H:i:s');
    return ($currentTime >= $settings['break_start_time'] && 
            $currentTime <= $settings['break_end_time']);
}

/**
 * Check if location is outside geofence zones and create alert
 */
function checkGeofencing($pdo, $userId, $attendanceId, $lat, $lon) {
    // Get enabled geofence zones
    $stmt = $pdo->prepare("SELECT id, name, center_latitude, center_longitude, radius_meters FROM geofence_zones WHERE is_active = 1");
    $stmt->execute();
    $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($zones as $zone) {
        $distance = calculateDistance(
            $lat, $lon,
            $zone['center_latitude'], $zone['center_longitude']
        );
        
        // If outside geofence, create alert (avoid duplicates within 30 minutes)
        if ($distance > $zone['radius_meters']) {
            $stmt = $pdo->prepare("
                SELECT id FROM geofence_alerts 
                WHERE user_id = ? AND geofence_zone_id = ? 
                  AND alert_type = 'exit'
                  AND created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
            ");
            $stmt->execute([$userId, $zone['id']]);
            
            if (!$stmt->fetch()) {
                // Create new alert
                $stmt = $pdo->prepare("
                    INSERT INTO geofence_alerts 
                    (user_id, attendance_id, geofence_zone_id, alert_type, latitude, longitude, distance_from_center)
                    VALUES (?, ?, ?, 'exit', ?, ?, ?)
                ");
                $stmt->execute([$userId, $attendanceId, $zone['id'], $lat, $lon, $distance]);
            }
        }
    }
}

/**
 * Calculate distance between two GPS coordinates (Haversine formula)
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // meters
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}
