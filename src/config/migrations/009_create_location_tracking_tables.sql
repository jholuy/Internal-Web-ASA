-- Location Tracking Tables
-- Created: 2025-10-01
-- Purpose: Real-time staff location tracking system

-- Main tracking data table
CREATE TABLE IF NOT EXISTS location_tracking (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  attendance_id INT UNSIGNED NOT NULL,
  latitude DECIMAL(10, 8) NOT NULL,
  longitude DECIMAL(11, 8) NOT NULL,
  accuracy DECIMAL(10, 2) DEFAULT NULL,
  speed DECIMAL(10, 2) DEFAULT NULL,
  heading DECIMAL(5, 2) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  is_break_time BOOLEAN DEFAULT FALSE,
  battery_level INT DEFAULT NULL,
  tracked_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_id (user_id),
  INDEX idx_attendance_id (attendance_id),
  INDEX idx_tracked_at (tracked_at),
  INDEX idx_user_tracked (user_id, tracked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Geofence zones table
CREATE TABLE IF NOT EXISTS geofence_zones (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  description TEXT DEFAULT NULL,
  latitude DECIMAL(10, 8) NOT NULL,
  longitude DECIMAL(11, 8) NOT NULL,
  radius_meters INT NOT NULL DEFAULT 500,
  color VARCHAR(7) DEFAULT '#3B82F6',
  is_active BOOLEAN DEFAULT TRUE,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User tracking settings & exceptions
CREATE TABLE IF NOT EXISTS user_tracking_settings (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  tracking_mode ENUM('standard', 'delivery', 'field', 'office_only') DEFAULT 'standard',
  skip_geofence_check BOOLEAN DEFAULT FALSE,
  custom_tracking_interval INT DEFAULT 300,
  notes TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Geofence alerts log
CREATE TABLE IF NOT EXISTS geofence_alerts (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  geofence_id INT UNSIGNED NOT NULL,
  alert_type ENUM('enter', 'exit', 'outside_all') NOT NULL,
  latitude DECIMAL(10, 8) NOT NULL,
  longitude DECIMAL(11, 8) NOT NULL,
  distance_from_fence DECIMAL(10, 2) DEFAULT NULL,
  is_acknowledged BOOLEAN DEFAULT FALSE,
  acknowledged_by INT UNSIGNED DEFAULT NULL,
  acknowledged_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_id (user_id),
  INDEX idx_created_at (created_at),
  INDEX idx_acknowledged (is_acknowledged)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tracking sessions (untuk analytics)
CREATE TABLE IF NOT EXISTS tracking_sessions (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  attendance_id INT UNSIGNED NOT NULL,
  start_time DATETIME NOT NULL,
  end_time DATETIME DEFAULT NULL,
  total_distance DECIMAL(10, 2) DEFAULT 0,
  total_duration INT DEFAULT 0,
  break_duration INT DEFAULT 0,
  locations_count INT DEFAULT 0,
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_user_id (user_id),
  INDEX idx_attendance_id (attendance_id),
  INDEX idx_active (is_active),
  INDEX idx_date (start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System settings for tracking
CREATE TABLE IF NOT EXISTS tracking_system_settings (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT NOT NULL,
  description TEXT DEFAULT NULL,
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default system settings
INSERT INTO tracking_system_settings (setting_key, setting_value, description) VALUES
('tracking_interval', '300', 'Default tracking interval in seconds (5 minutes)'),
('data_retention_months', '2', 'Number of months to keep tracking data before auto-deletion'),
('break_time_start', '12:00', 'Default break time start (HH:MM format)'),
('break_time_end', '13:00', 'Default break time end (HH:MM format)'),
('enable_geofencing', '1', 'Enable geofencing alerts (1=yes, 0=no)'),
('map_provider', 'leaflet', 'Map provider: leaflet or mapbox'),
('default_map_center_lat', '-6.2088', 'Default map center latitude (Jakarta)'),
('default_map_center_lng', '106.8456', 'Default map center longitude (Jakarta)'),
('alert_outside_geofence', '1', 'Alert when staff outside all geofence zones'),
('min_accuracy_meters', '50', 'Minimum GPS accuracy required (in meters)'),
('offline_queue_enabled', '1', 'Enable offline location queueing')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);

-- Insert default geofence zone (kantor)
INSERT INTO geofence_zones (name, description, latitude, longitude, radius_meters, color) VALUES
('Kantor Pusat', 'Area kantor utama perusahaan', -6.2088, 106.8456, 500, '#3B82F6')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Create event for auto-deletion of old tracking data (runs daily at 2 AM)
DELIMITER $$

DROP EVENT IF EXISTS auto_delete_old_tracking_data$$

CREATE EVENT auto_delete_old_tracking_data
ON SCHEDULE EVERY 1 DAY
STARTS CONCAT(CURRENT_DATE + INTERVAL 1 DAY, ' 02:00:00')
DO BEGIN
  DECLARE retention_months INT;
  
  -- Get retention setting
  SELECT CAST(setting_value AS UNSIGNED) INTO retention_months
  FROM tracking_system_settings
  WHERE setting_key = 'data_retention_months'
  LIMIT 1;
  
  -- Delete old location tracking data
  DELETE FROM location_tracking
  WHERE tracked_at < DATE_SUB(NOW(), INTERVAL retention_months MONTH);
  
  -- Delete old geofence alerts
  DELETE FROM geofence_alerts
  WHERE created_at < DATE_SUB(NOW(), INTERVAL retention_months MONTH);
  
  -- Delete old tracking sessions
  DELETE FROM tracking_sessions
  WHERE start_time < DATE_SUB(NOW(), INTERVAL retention_months MONTH);
END$$

DELIMITER ;

-- Enable event scheduler
SET GLOBAL event_scheduler = ON;
