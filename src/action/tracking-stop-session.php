<?php
/**
 * API Endpoint: Stop Tracking Session
 * Purpose: End tracking session when user checks out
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

if (!isset($input['attendance_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing attendance_id']);
    exit;
}

try {
    // Get active tracking session
    $stmt = $pdo->prepare("
        SELECT id, start_time 
        FROM tracking_sessions 
        WHERE attendance_id = ? AND user_id = ? AND is_active = 1
    ");
    $stmt->execute([$input['attendance_id'], $userId]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        echo json_encode([
            'success' => true,
            'message' => 'No active tracking session found',
            'already_stopped' => true
        ]);
        exit;
    }
    
    // Calculate total duration (in minutes)
    $startTime = new DateTime($session['start_time']);
    $endTime = new DateTime();
    $totalDuration = ($endTime->getTimestamp() - $startTime->getTimestamp()) / 60;
    
    // Calculate break duration
    $stmt = $pdo->prepare("
        SELECT COUNT(*) * 5 as break_minutes
        FROM location_tracking 
        WHERE attendance_id = ? AND is_break_time = 1
    ");
    $stmt->execute([$input['attendance_id']]);
    $breakData = $stmt->fetch(PDO::FETCH_ASSOC);
    $breakDuration = $breakData['break_minutes'] ?? 0;
    
    // Calculate total distance (Haversine formula between consecutive points)
    $stmt = $pdo->prepare("
        SELECT latitude, longitude 
        FROM location_tracking 
        WHERE attendance_id = ? AND is_break_time = 0
        ORDER BY tracked_at ASC
    ");
    $stmt->execute([$input['attendance_id']]);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalDistance = 0;
    for ($i = 1; $i < count($locations); $i++) {
        $totalDistance += calculateDistance(
            $locations[$i-1]['latitude'],
            $locations[$i-1]['longitude'],
            $locations[$i]['latitude'],
            $locations[$i]['longitude']
        );
    }
    $totalDistance = $totalDistance / 1000; // Convert to kilometers
    
    // Update tracking session
    $stmt = $pdo->prepare("
        UPDATE tracking_sessions 
        SET 
            end_time = NOW(),
            total_distance = ?,
            total_duration = ?,
            break_duration = ?,
            is_active = 0,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->execute([
        $totalDistance,
        $totalDuration,
        $breakDuration,
        $session['id']
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Tracking session stopped',
        'session_summary' => [
            'total_duration_minutes' => round($totalDuration, 2),
            'break_duration_minutes' => $breakDuration,
            'work_duration_minutes' => round($totalDuration - $breakDuration, 2),
            'total_distance_km' => round($totalDistance, 2),
            'locations_tracked' => count($locations)
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Stop tracking session error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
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
