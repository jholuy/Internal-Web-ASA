<?php
/**
 * API Endpoint: Update Geofence Zone
 * Purpose: Edit existing office/project location details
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
        'message' => 'Access denied. Administrator only.'
    ]);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (!isset($input['zone_id']) || !isset($input['name']) || !isset($input['latitude']) || 
    !isset($input['longitude']) || !isset($input['radius'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate data types
$zoneId = (int)$input['zone_id'];
$name = trim($input['name']);
$latitude = (float)$input['latitude'];
$longitude = (float)$input['longitude'];
$radius = (int)$input['radius'];

if (empty($name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nama lokasi tidak boleh kosong']);
    exit;
}

if ($radius < 50 || $radius > 5000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Radius harus antara 50-5000 meter']);
    exit;
}

// Validate latitude & longitude ranges
if ($latitude < -90 || $latitude > 90) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Latitude tidak valid (-90 sampai 90)']);
    exit;
}

if ($longitude < -180 || $longitude > 180) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Longitude tidak valid (-180 sampai 180)']);
    exit;
}

try {
    // Check if zone exists
    $stmt = $pdo->prepare("SELECT id FROM geofence_zones WHERE id = ?");
    $stmt->execute([$zoneId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Lokasi tidak ditemukan']);
        exit;
    }
    
    // Check for duplicate names (excluding current zone)
    $stmt = $pdo->prepare("SELECT id FROM geofence_zones WHERE name = ? AND id != ?");
    $stmt->execute([$name, $zoneId]);
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nama lokasi sudah digunakan']);
        exit;
    }
    
    // Update geofence zone - use correct column names
    $stmt = $pdo->prepare("
        UPDATE geofence_zones 
        SET name = ?,
            latitude = ?,
            longitude = ?,
            radius_meters = ?
        WHERE id = ?
    ");
    
    $stmt->execute([$name, $latitude, $longitude, $radius, $zoneId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Lokasi berhasil diperbarui',
        'zone' => [
            'id' => $zoneId,
            'name' => $name,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius_meters' => $radius
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Update geofence DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'details' => $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Update geofence error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error',
        'details' => $e->getMessage()
    ]);
}
