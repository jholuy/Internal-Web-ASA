<?php
/**
 * API Endpoint: Get Geofence Zones (Standalone - No Authentication)
 * Purpose: Return all ACTIVE geofence zones for frontend validation
 * Used by: attendance.php validateLocationBeforeCapture()
 */

// Headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Initialize
require_once __DIR__ . '/../config/database.php';

try {
    // Only return ACTIVE zones for validation
    $stmt = $pdo->query("
        SELECT 
            id,
            name,
            description,
            latitude,
            longitude,
            radius_meters,
            color,
            is_active,
            created_at
        FROM geofence_zones
        WHERE is_active = 1
        ORDER BY name
    ");
    
    $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert numeric fields for JavaScript
    foreach ($zones as &$zone) {
        $zone['latitude'] = (float)$zone['latitude'];
        $zone['longitude'] = (float)$zone['longitude'];
        $zone['radius_meters'] = (int)$zone['radius_meters'];
        $zone['is_active'] = (bool)$zone['is_active'];
    }
    
    echo json_encode([
        'success' => true,
        'zones' => $zones,
        'count' => count($zones),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (PDOException $e) {
    error_log("[tracking-get-geofences-standalone] DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'message' => 'Failed to fetch geofence zones'
    ]);
} catch (Exception $e) {
    error_log("[tracking-get-geofences-standalone] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error',
        'message' => 'An unexpected error occurred'
    ]);
}
