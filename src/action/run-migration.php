<?php
/**
 * Migration Runner - Run All Database Migrations
 * Execute this script to set up the complete database schema
 * 
 * Usage: 
 * - Via browser: http://yoursite/src/action/run-migration.php
 * - Via command line: php run-migration.php
 * 
 * Created: 2024
 */

require_once __DIR__ . '/../config/database.php';

function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    echo "[$timestamp] $message\n";
    if (PHP_SAPI !== 'cli') {
        echo "<br>";
        flush();
        ob_flush();
    }
}

function runMigrations($pdo) {
    $migrations = [];
    
    try {
        logMessage("=== Starting Database Migration ===");
        
        // Migration 1: Time Rules and Company Settings
        logMessage("Running Migration 1: Time Rules and Company Settings");
        
        // Create company_settings table if not exists
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS company_settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                setting_key VARCHAR(100) NOT NULL UNIQUE,
                setting_value TEXT,
                setting_type ENUM('string', 'number', 'time', 'boolean', 'json') DEFAULT 'string',
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        logMessage("✓ Company settings table created/verified");
        
        // Insert default time rules if not exist
        $timeRules = [
            ['work_start_time', '08:30:00', 'time', 'Normal work start time'],
            ['work_end_time', '17:00:00', 'time', 'Normal work end time'],
            ['late_threshold_minutes', '0', 'number', 'Minutes after work_start_time to be considered late'],
            ['overtime_start_time', '19:00:00', 'time', 'Time when overtime starts'],
            ['weekend_work_enabled', 'false', 'boolean', 'Allow work on weekends'],
            ['auto_alpha_enabled', 'true', 'boolean', 'Enable automatic Alpha generation'],
            ['company_name', 'Artha Solusi Aditama', 'string', 'Company name'],
            ['timezone', 'Asia/Jakarta', 'string', 'Company timezone']
        ];
        
        foreach ($timeRules as $rule) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO company_settings (setting_key, setting_value, setting_type, description) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute($rule);
        }
        
        logMessage("✓ Default time rules inserted");
        
        // Migration 2: Company Holidays Table
        logMessage("Running Migration 2: Company Holidays");
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS company_holidays (
                id INT PRIMARY KEY AUTO_INCREMENT,
                holiday_date DATE NOT NULL,
                holiday_name VARCHAR(255) NOT NULL,
                holiday_type ENUM('national', 'company', 'religious', 'weekend_override') DEFAULT 'company',
                description TEXT,
                is_recurring BOOLEAN DEFAULT FALSE,
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_holiday_date (holiday_date),
                INDEX idx_holiday_type (holiday_type),
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        logMessage("✓ Company holidays table created");
        
        // Migration 3: Update Attendances Table
        logMessage("Running Migration 3: Attendances Table Updates");
        
        // Add GPS location columns if not exist
        $gpsColumns = [
            "ALTER TABLE attendances ADD COLUMN IF NOT EXISTS check_in_latitude DECIMAL(10, 8) NULL AFTER check_in_photo",
            "ALTER TABLE attendances ADD COLUMN IF NOT EXISTS check_in_longitude DECIMAL(11, 8) NULL AFTER check_in_latitude",
            "ALTER TABLE attendances ADD COLUMN IF NOT EXISTS check_out_latitude DECIMAL(10, 8) NULL AFTER check_out_photo",
            "ALTER TABLE attendances ADD COLUMN IF NOT EXISTS check_out_longitude DECIMAL(11, 8) NULL AFTER check_out_latitude",
            "ALTER TABLE attendances ADD COLUMN IF NOT EXISTS location_accuracy FLOAT NULL AFTER check_out_longitude"
        ];
        
        foreach ($gpsColumns as $sql) {
            try {
                $pdo->exec($sql);
            } catch (PDOException $e) {
                // Column might already exist, continue
                if (strpos($e->getMessage(), 'Duplicate column name') === false) {
                    logMessage("Warning: " . $e->getMessage());
                }
            }
        }
        
        logMessage("✓ GPS location columns added to attendances");
        
        // Update status enum to include 'Libur' if not exist
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM attendances LIKE 'status'");
            $column = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($column && strpos($column['Type'], 'Libur') === false) {
                $pdo->exec("
                    ALTER TABLE attendances 
                    MODIFY COLUMN status ENUM('Hadir', 'Terlambat', 'Pulang Cepat', 'Alpha', 'Izin', 'Sakit', 'Cuti', 'Libur', 'Lembur') 
                    DEFAULT 'Hadir'
                ");
                logMessage("✓ Added 'Libur' status to attendances table");
            } else {
                logMessage("✓ Status enum already includes 'Libur'");
            }
        } catch (PDOException $e) {
            logMessage("Warning updating status enum: " . $e->getMessage());
        }
        
        // Migration 4: Create indexes for performance
        logMessage("Running Migration 4: Performance Indexes");
        
        $indexes = [
            "CREATE INDEX IF NOT EXISTS idx_attendances_user_date ON attendances(user_id, attendance_date)",
            "CREATE INDEX IF NOT EXISTS idx_attendances_date ON attendances(attendance_date)",
            "CREATE INDEX IF NOT EXISTS idx_attendances_status ON attendances(status)",
            "CREATE INDEX IF NOT EXISTS idx_users_role ON users(role)",
            "CREATE INDEX IF NOT EXISTS idx_users_status ON users(status)"
        ];
        
        foreach ($indexes as $sql) {
            try {
                $pdo->exec($sql);
            } catch (PDOException $e) {
                // Index might already exist
                if (strpos($e->getMessage(), 'Duplicate key name') === false) {
                    logMessage("Warning: " . $e->getMessage());
                }
            }
        }
        
        logMessage("✓ Performance indexes created");
        
        // Migration 5: Insert sample holidays
        logMessage("Running Migration 5: Sample Holidays");
        
        $currentYear = date('Y');
        $sampleHolidays = [
            [$currentYear . '-01-01', 'Tahun Baru', 'national', 'Hari libur nasional'],
            [$currentYear . '-08-17', 'Hari Kemerdekaan RI', 'national', 'Hari libur nasional'],
            [$currentYear . '-12-25', 'Hari Raya Natal', 'national', 'Hari libur nasional']
        ];
        
        foreach ($sampleHolidays as $holiday) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO company_holidays (holiday_date, holiday_name, holiday_type, description) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute($holiday);
        }
        
        logMessage("✓ Sample holidays added");
        
        logMessage("=== Migration Completed Successfully ===");
        
        return true;
        
    } catch (Exception $e) {
        logMessage("ERROR: Migration failed - " . $e->getMessage());
        logMessage("Stack trace: " . $e->getTraceAsString());
        return false;
    }
}

// Set content type for web access
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
    echo "<pre>";
}

try {
    // Database connection
    $pdo = new PDO($dsn, $username, $password, $options);
    logMessage("Database connection established");
    
    // Run migrations
    $success = runMigrations($pdo);
    
    if ($success) {
        logMessage("");
        logMessage("🎉 All migrations completed successfully!");
        logMessage("");
        logMessage("Next steps:");
        logMessage("1. Set up cron job for auto-Alpha generation");
        logMessage("2. Access holiday management at: /src/pages/holiday-management.php");
        logMessage("3. Test attendance system with new time rules");
        
        if (PHP_SAPI !== 'cli') {
            echo "<br><br>";
            echo "<a href='../pages/holiday-management.php' class='bg-blue-500 text-white px-4 py-2 rounded'>Go to Holiday Management</a>";
        }
    } else {
        logMessage("❌ Migration failed. Please check the errors above.");
    }
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage());
    if (PHP_SAPI !== 'cli') {
        echo "</pre>";
    }
    exit(1);
}

if (PHP_SAPI !== 'cli') {
    echo "</pre>";
}
?>