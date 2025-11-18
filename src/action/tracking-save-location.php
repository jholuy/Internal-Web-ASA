<?php
/**
 * API Endpoint: Save Location Data
 * Purpose: Save GPS tracking data from client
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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

error_log("[tracking-save-location] Received data: " . json_encode($input));

// Validate required fields
$required = ['latitude', 'longitude', 'attendance_id'];
foreach ($required as $field) {
    if (!isset($input[$field]) || $input[$field] === '') {
        http_response_code(400);
        error_log("[tracking-save-location] Missing field: $field");
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

try {
    // Verify attendance belongs to user
    $stmt = $pdo->prepare("
        SELECT id FROM attendances 
        WHERE id = ? AND user_id = ? AND DATE(check_in_time) = CURDATE()
    ");
    $stmt->execute([$input['attendance_id'], $userId]);
    
    if (!$stmt->fetch()) {
        http_response_code(403);
        error_log("[tracking-save-location] Invalid attendance: ID={$input['attendance_id']}, User={$userId}");
        echo json_encode(['success' => false, 'message' => 'Invalid attendance record']);
        exit;
    }
    
    // Check minimum accuracy requirement
    $minAccuracy = 50; // meters
    $stmt = $pdo->query("SELECT setting_value FROM tracking_system_settings WHERE setting_key = 'min_accuracy_meters'");
    if ($row = $stmt->fetch()) {
        $minAccuracy = (int)$row['setting_value'];
    }
    
    $accuracy = isset($input['accuracy']) ? (float)$input['accuracy'] : null;
    if ($accuracy !== null && $accuracy > $minAccuracy) {
        echo json_encode([
            'success' => false, 
            'message' => 'GPS accuracy too low',
            'required_accuracy' => $minAccuracy,
            'current_accuracy' => $accuracy
        ]);
        exit;
    }
    
    // Check if this is during break time
    $isBreakTime = false;
    $stmt = $pdo->query("
        SELECT setting_value 
        FROM tracking_system_settings 
        WHERE setting_key IN ('break_time_start', 'break_time_end')
    ");
    $breakTimes = [];
    while ($row = $stmt->fetch()) {
        $breakTimes[] = $row['setting_value'];
    }
    
    if (count($breakTimes) === 2) {
        $currentTime = date('H:i');
        $isBreakTime = ($currentTime >= $breakTimes[0] && $currentTime <= $breakTimes[1]);
    }
    
    // Insert location data
    // Convert ISO 8601 timestamp (2025-10-01T09:26:04.723Z) to MySQL DATETIME format (2025-10-01 09:26:04)
    $trackedAt = date('Y-m-d H:i:s');
    if (isset($input['timestamp']) && !empty($input['timestamp'])) {
        try {
            $dt = new DateTime($input['timestamp']);
            $trackedAt = $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            error_log("[tracking-save-location] Invalid timestamp format: {$input['timestamp']}, using current time");
        }
    }
    
    // Sanitize battery level - handle 0 as null
    $batteryLevel = null;
    if (isset($input['battery']) && $input['battery'] > 0) {
        $batteryLevel = (int)$input['battery'];
    }
    
    error_log("[tracking-save-location] Inserting location: User={$userId}, Attendance={$input['attendance_id']}, Lat={$input['latitude']}, Lng={$input['longitude']}, Battery={$batteryLevel}, TrackedAt={$trackedAt}");
    
    $stmt = $pdo->prepare("
        INSERT INTO location_tracking (
            user_id, 
            attendance_id, 
            latitude, 
            longitude, 
            accuracy, 
            speed, 
            heading, 
            address,
            is_break_time,
            battery_level,
            tracked_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $executeParams = [
        $userId,
        $input['attendance_id'],
        $input['latitude'],
        $input['longitude'],
        $accuracy,
        isset($input['speed']) ? (float)$input['speed'] : null,
        isset($input['heading']) ? (float)$input['heading'] : null,
        isset($input['address']) ? $input['address'] : null,
        $isBreakTime ? 1 : 0,
        $batteryLevel,
        $trackedAt
    ];
    
    error_log("[tracking-save-location] Execute params: " . json_encode($executeParams));
    
    $stmt->execute($executeParams);
    
    $locationId = $pdo->lastInsertId();
    error_log("[tracking-save-location] Location saved successfully, ID={$locationId}");
    
    // Update tracking session
    $stmt = $pdo->prepare("
        UPDATE tracking_sessions 
        SET locations_count = locations_count + 1,
            updated_at = NOW()
        WHERE attendance_id = ? AND is_active = 1
    ");
    $stmt->execute([$input['attendance_id']]);
    
    // Check geofencing if enabled
    $alerts = [];
    $stmt = $pdo->query("SELECT setting_value FROM tracking_system_settings WHERE setting_key = 'enable_geofencing'");
    if ($row = $stmt->fetch() && $row['setting_value'] == '1') {
        // Check if user should skip geofence check
        $stmt = $pdo->prepare("SELECT skip_geofence_check FROM user_tracking_settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        $skipCheck = false;
        if ($row = $stmt->fetch()) {
            $skipCheck = (bool)$row['skip_geofence_check'];
        }
        
        if (!$skipCheck) {
            // Get active geofence zones
            $stmt = $pdo->query("SELECT id, name, latitude, longitude, radius_meters FROM geofence_zones WHERE is_active = 1");
            $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $insideAnyZone = false;
            foreach ($zones as $zone) {
                $distance = calculateDistance(
                    $input['latitude'], 
                    $input['longitude'], 
                    $zone['latitude'], 
                    $zone['longitude']
                );
                
                if ($distance <= $zone['radius_meters']) {
                    $insideAnyZone = true;
                    break;
                }
            }
            
            // Create alert if outside all zones
            if (!$insideAnyZone && !$isBreakTime) {
                $stmt = $pdo->prepare("
                    INSERT INTO geofence_alerts (
                        user_id, 
                        geofence_id, 
                        alert_type, 
                        latitude, 
                        longitude
                    ) VALUES (?, 1, 'outside_all', ?, ?)
                ");
                $stmt->execute([$userId, $input['latitude'], $input['longitude']]);
                
                $alerts[] = [
                    'type' => 'outside_geofence',
                    'message' => 'You are outside all designated work areas'
                ];
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Location saved successfully',
        'location_id' => $locationId,
        'is_break_time' => $isBreakTime,
        'alerts' => $alerts,
        'geofence_alert' => count($alerts) > 0 ? $alerts[0] : null
    ]);
    
} catch (PDOException $e) {
    error_log("[tracking-save-location] Database error: " . $e->getMessage());
    error_log("[tracking-save-location] Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error', 'details' => $e->getMessage()]);
}

/**
 * Calculate distance between two GPS coordinates (Haversine formula)
 * Returns distance in meters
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
