<?php
/**
 * GPS Location Validation and Tracking System
 * For Artha Solusi Aditama Attendance System
 * 
 * Features:
 * - Office location radius validation
 * - Location history tracking
 * - GPS accuracy validation
 * - Distance calculation
 */

class GPSLocationManager {
    private $pdo;
    
    // Default office location (you can change this)
    private $officeLatitude = -6.2088; // Jakarta coordinate example
    private $officeLongitude = 106.8456;
    private $allowedRadiusMeters = 100; // 100 meters radius
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadOfficeSettings();
    }
    
    /**
     * Load office location settings from database
     */
    private function loadOfficeSettings() {
        try {
            $stmt = $this->pdo->prepare("
                SELECT setting_key, setting_value 
                FROM company_settings 
                WHERE setting_key IN ('office_latitude', 'office_longitude', 'allowed_radius_meters')
            ");
            $stmt->execute();
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            if (isset($settings['office_latitude'])) {
                $this->officeLatitude = (float)$settings['office_latitude'];
            }
            if (isset($settings['office_longitude'])) {
                $this->officeLongitude = (float)$settings['office_longitude'];
            }
            if (isset($settings['allowed_radius_meters'])) {
                $this->allowedRadiusMeters = (int)$settings['allowed_radius_meters'];
            }
        } catch (Exception $e) {
            error_log("GPS Settings loading error: " . $e->getMessage());
        }
    }
    
    /**
     * Calculate distance between two coordinates using Haversine formula
     * Returns distance in meters
     */
    public function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371000; // Earth radius in meters
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        return $earthRadius * $c;
    }
    
    /**
     * Validate if user location is within allowed office radius
     */
    public function isLocationValid($userLat, $userLng, $accuracy = null) {
        $distance = $this->calculateDistance(
            $this->officeLatitude,
            $this->officeLongitude,
            $userLat,
            $userLng
        );
        
        // Consider GPS accuracy in validation
        $effectiveRadius = $this->allowedRadiusMeters;
        if ($accuracy && $accuracy > 20) {
            // If GPS accuracy is poor, be more lenient
            $effectiveRadius += $accuracy;
        }
        
        return [
            'is_valid' => $distance <= $effectiveRadius,
            'distance_meters' => round($distance, 2),
            'allowed_radius' => $this->allowedRadiusMeters,
            'effective_radius' => $effectiveRadius,
            'office_location' => [
                'latitude' => $this->officeLatitude,
                'longitude' => $this->officeLongitude
            ]
        ];
    }
    
    /**
     * Log location attempt (for tracking and security)
     */
    public function logLocationAttempt($userId, $lat, $lng, $accuracy, $type, $isValid, $distance) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO location_logs 
                (user_id, latitude, longitude, accuracy, attempt_type, is_valid, distance_from_office, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$userId, $lat, $lng, $accuracy, $type, $isValid ? 1 : 0, $distance]);
        } catch (Exception $e) {
            error_log("Location logging error: " . $e->getMessage());
        }
    }
    
    /**
     * Get user's location history
     */
    public function getUserLocationHistory($userId, $limit = 50) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT latitude, longitude, accuracy, attempt_type, is_valid, 
                       distance_from_office, created_at 
                FROM location_logs 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Location history error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get office location for client-side map display
     */
    public function getOfficeLocation() {
        return [
            'latitude' => $this->officeLatitude,
            'longitude' => $this->officeLongitude,
            'radius' => $this->allowedRadiusMeters
        ];
    }
    
    /**
     * Update office location settings
     */
    public function updateOfficeLocation($lat, $lng, $radius = null) {
        try {
            $this->pdo->beginTransaction();
            
            // Update or insert latitude
            $stmt = $this->pdo->prepare("
                INSERT INTO company_settings (setting_key, setting_value, setting_type, description) 
                VALUES ('office_latitude', ?, 'number', 'Office GPS latitude coordinate')
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->execute([$lat]);
            
            // Update or insert longitude
            $stmt = $this->pdo->prepare("
                INSERT INTO company_settings (setting_key, setting_value, setting_type, description) 
                VALUES ('office_longitude', ?, 'number', 'Office GPS longitude coordinate')
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->execute([$lng]);
            
            // Update radius if provided
            if ($radius !== null) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO company_settings (setting_key, setting_value, setting_type, description) 
                    VALUES ('allowed_radius_meters', ?, 'number', 'Allowed distance from office in meters')
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
                ");
                $stmt->execute([$radius]);
            }
            
            $this->pdo->commit();
            
            // Update local properties
            $this->officeLatitude = $lat;
            $this->officeLongitude = $lng;
            if ($radius !== null) {
                $this->allowedRadiusMeters = $radius;
            }
            
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Office location update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Start GPS tracking session for user (called after check-in)
     */
    public function startTrackingSession($userId, $attendanceId) {
        try {
            error_log("GPSManager: startTrackingSession called - User: $userId, Attendance: $attendanceId");
            
            // Check if session already exists today
            $stmt = $this->pdo->prepare("
                SELECT id FROM tracking_sessions 
                WHERE user_id = ? AND attendance_id = ? AND DATE(start_time) = CURDATE()
            ");
            $stmt->execute([$userId, $attendanceId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                error_log("GPSManager: Existing session found, updating to active - Session ID: " . $existing['id']);
                // Update existing session to active
                $stmt = $this->pdo->prepare("
                    UPDATE tracking_sessions 
                    SET is_active = 1, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$existing['id']]);
                error_log("GPSManager: Session updated successfully");
                return $existing['id'];
            }
            
            error_log("GPSManager: Creating new tracking session");
            // Create new tracking session
            $stmt = $this->pdo->prepare("
                INSERT INTO tracking_sessions 
                (user_id, attendance_id, start_time, is_active) 
                VALUES (?, ?, NOW(), 1)
            ");
            $stmt->execute([$userId, $attendanceId]);
            $newId = $this->pdo->lastInsertId();
            error_log("GPSManager: New session created - Session ID: $newId");
            return $newId;
            
        } catch (Exception $e) {
            error_log("GPSManager: Start tracking session ERROR - " . $e->getMessage());
            error_log("GPSManager: Stack trace - " . $e->getTraceAsString());
            return false;
        }
    }
    
    /**
     * Stop GPS tracking session (called after check-out)
     */
    public function stopTrackingSession($userId, $attendanceId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE tracking_sessions 
                SET is_active = 0, end_time = NOW(), updated_at = NOW()
                WHERE user_id = ? AND attendance_id = ? AND DATE(start_time) = CURDATE()
            ");
            $stmt->execute([$userId, $attendanceId]);
            return true;
        } catch (Exception $e) {
            error_log("Stop tracking session error: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Standalone function for quick location validation
 * Can be used in attendance.php directly
 * 
 * UPDATED: Multi-location support using geofence_zones table
 * Staff can check-in from ANY active location (office, project sites, etc.)
 */
function validateAttendanceLocation($pdo, $userLat, $userLng, $accuracy = null) {
    try {
        // Get all ACTIVE geofence zones (multiple locations support)
        $stmt = $pdo->prepare("
            SELECT id, name, latitude, longitude, radius_meters 
            FROM geofence_zones 
            WHERE is_active = 1
            ORDER BY name
        ");
        $stmt->execute();
        $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no active zones, deny check-in
        if (empty($zones)) {
            return [
                'is_valid' => false,
                'distance_meters' => 0,
                'allowed_radius' => 0,
                'error' => 'Tidak ada lokasi absensi yang aktif. Hubungi admin.',
                'matched_zone' => null
            ];
        }
        
        // Check if user is inside ANY active zone
        $closestDistance = PHP_INT_MAX;
        $matchedZone = null;
        $isInsideAnyZone = false;
        
        foreach ($zones as $zone) {
            $distance = calculateDistanceHaversine(
                $userLat, 
                $userLng, 
                $zone['latitude'],    // FIXED: was center_latitude 
                $zone['longitude']    // FIXED: was center_longitude
            );
            
            // Track closest zone for better error messages
            if ($distance < $closestDistance) {
                $closestDistance = $distance;
                $matchedZone = $zone;
            }
            
            // Check if inside this zone's radius
            $effectiveRadius = (float)$zone['radius_meters'];
            
            // Consider GPS accuracy (be slightly lenient for poor GPS)
            if ($accuracy && $accuracy > 20 && $accuracy < 50) {
                $effectiveRadius += min($accuracy * 0.5, 30); // Max 30m tolerance
            }
            
            if ($distance <= $effectiveRadius) {
                $isInsideAnyZone = true;
                $matchedZone = $zone;
                break; // Found valid location, no need to check others
            }
        }
        
        return [
            'is_valid' => $isInsideAnyZone,
            'distance_meters' => round($closestDistance, 2),
            'allowed_radius' => $matchedZone ? (int)$matchedZone['radius_meters'] : 0,
            'matched_zone' => $matchedZone,
            'zone_name' => $matchedZone ? $matchedZone['name'] : 'Tidak ada lokasi terdekat',
            'total_active_zones' => count($zones)
        ];
        
    } catch (Exception $e) {
        error_log("validateAttendanceLocation error: " . $e->getMessage());
        return [
            'is_valid' => false,
            'distance_meters' => 0,
            'allowed_radius' => 0,
            'error' => 'Gagal validasi lokasi. Hubungi admin.',
            'matched_zone' => null
        ];
    }
}

/**
 * Calculate distance between two GPS coordinates (Haversine formula)
 * Returns distance in meters
 */
function calculateDistanceHaversine($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // meters
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

/**
 * Create location logs table if not exists
 */
function createLocationLogsTable($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS location_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                latitude DECIMAL(10, 8) NOT NULL,
                longitude DECIMAL(11, 8) NOT NULL,
                accuracy FLOAT,
                attempt_type ENUM('check_in', 'check_out', 'manual_check') DEFAULT 'check_in',
                is_valid BOOLEAN DEFAULT FALSE,
                distance_from_office FLOAT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_date (user_id, created_at),
                INDEX idx_location (latitude, longitude),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        return true;
    } catch (Exception $e) {
        error_log("Create location logs table error: " . $e->getMessage());
        return false;
    }
}

// Auto-create table if accessed directly
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    require_once __DIR__ . '/../config/database.php';
    
    if (createLocationLogsTable($pdo)) {
        echo "Location logs table created successfully!";
    } else {
        echo "Failed to create location logs table.";
    }
}
?>