<?php
/**
 * Auto Alpha Generation Script
 * 
 * Schedule: Run every midnight (00:00)
 * Function: Generate Alpha status for staff who didn't attend previous day
 * 
 * Time Rules:
 * - Check-in: 08:30 or earlier = Hadir, later = Terlambat
 * - Check-out: 17:30-19:00 = Normal, after 19:00 = Lembur
 * - Alpha generation: 00:00 (midnight) for previous day
 * - Reset: Daily at midnight for next day cycle
 */

@date_default_timezone_set('Asia/Jakarta');

// Only allow running via command line (cron) or with special key
$isCommandLine = php_sapi_name() === 'cli';
$hasValidKey = isset($_GET['cron_key']) && $_GET['cron_key'] === 'alpha_cron_2025';

if (!$isCommandLine && !$hasValidKey) {
    http_response_code(403);
    die('Access denied. This script should run via cron job.');
}

require_once __DIR__ . '/../config/database.php';

// Logging function
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = __DIR__ . '/../../logs/alpha-cron.log';
    
    // Create logs directory if not exists
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND | LOCK_EX);
    
    if (php_sapi_name() === 'cli') {
        echo "[$timestamp] $message\n";
    }
}

function updateAttendanceStatus($pdo, $date) {
    $updated = 0;
    
    try {
        // Update status based on check-in time (Late detection)
        $stmt = $pdo->prepare("
            UPDATE attendances 
            SET status = 'Terlambat' 
            WHERE attendance_date = ? 
            AND check_in_time > ? 
            AND check_in_time != '0000-00-00 00:00:00'
            AND status IN ('Hadir', '')
        ");
        $lateTime = $date . ' 08:30:00';
        $stmt->execute([$date, $lateTime]);
        $lateCount = $stmt->rowCount();
        
        // Update status to Hadir for those who came early/on time
        $stmt = $pdo->prepare("
            UPDATE attendances 
            SET status = 'Hadir' 
            WHERE attendance_date = ? 
            AND check_in_time <= ? 
            AND check_in_time != '0000-00-00 00:00:00'
            AND status IN ('', 'Terlambat')
        ");
        $stmt->execute([$date, $lateTime]);
        $onTimeCount = $stmt->rowCount();
        
        // Update checkout status for overtime detection
        $stmt = $pdo->prepare("
            UPDATE attendances 
            SET status = CASE 
                WHEN check_out_time > ? THEN 'Overtime'
                WHEN check_out_time IS NULL OR check_out_time = '0000-00-00 00:00:00' THEN 'Not Checked Out'
                ELSE status
            END
            WHERE attendance_date = ? 
            AND check_in_time != '0000-00-00 00:00:00'
            AND status NOT IN ('Izin', 'Sakit', 'Cuti', 'Alpha')
        ");
        $overtimeTime = $date . ' 19:00:00';
        $stmt->execute([$overtimeTime, $date]);
        $overtimeCount = $stmt->rowCount();
        
        logMessage("Status updated for $date: $onTimeCount Hadir, $lateCount Terlambat, $overtimeCount Lembur/Belum Checkout");
        
        return $onTimeCount + $lateCount + $overtimeCount;
        
    } catch (Exception $e) {
        logMessage("Error updating attendance status: " . $e->getMessage());
        return 0;
    }
}

function generateAlphaForMissingStaff($pdo, $date) {
    $created = 0;
    
    try {
        // Check if this date is a company holiday
        $stmt = $pdo->prepare("SELECT holiday_name, holiday_type FROM company_holidays WHERE holiday_date = ?");
        $stmt->execute([$date]);
        $holiday = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($holiday) {
            // It's a holiday - generate "Libur" status instead of Alpha
            logMessage("Date $date is a holiday: {$holiday['holiday_name']} ({$holiday['holiday_type']})");
            $libur_created = generateLiburForMissingStaff($pdo, $date, $holiday['holiday_name']);
            logMessage("Created $libur_created 'Libur' records for holiday: {$holiday['holiday_name']}");
            return $libur_created;
        }
        
        // Not a holiday - proceed with normal Alpha generation (including weekends if no holiday is set)
        logMessage("Processing Alpha generation for $date (not a holiday)");
        
        // Get all active staff (non-admin)
        $stmt = $pdo->prepare("
            SELECT id, full_name, role 
            FROM users 
            WHERE role != 'administrator' 
            AND (status IS NULL OR status = 'active')
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($users as $user) {
            // Check if attendance record exists for this date
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM attendances WHERE user_id = ? AND attendance_date = ?');
            $stmt->execute([$user['id'], $date]);
            $exists = (int)$stmt->fetchColumn() > 0;
            
            if (!$exists) {
                // Check if there's an approved leave request for this date
                $stmt = $pdo->prepare('
                    SELECT lr.*, u.full_name 
                    FROM leave_requests lr 
                    JOIN users u ON lr.user_id = u.id 
                    WHERE lr.user_id = ? 
                    AND ? BETWEEN lr.start_date AND lr.end_date 
                    AND lr.status = "approved" 
                    LIMIT 1
                ');
                $stmt->execute([$user['id'], $date]);
                $approvedLeave = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($approvedLeave) {
                    // Create attendance record based on approved leave
                    $status = match($approvedLeave['type']) {
                        'permission' => 'Izin',
                        'sick' => 'Sakit',
                        'leave' => 'Cuti',
                        default => 'Izin'
                    };
                    $notes = $approvedLeave['reason'] ?: $status;
                    
                    $stmt = $pdo->prepare('
                        INSERT INTO attendances 
                        (user_id, attendance_date, today_plan, check_in_time, check_out_time, check_in_photo, check_out_photo, check_out_location, notes, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ');
                    $stmt->execute([
                        $user['id'], 
                        $date, 
                        '', // empty today_plan
                        '0000-00-00 00:00:00', // no check_in_time
                        null, // no check_out_time
                        $approvedLeave['proof_path'] ?: '', // use proof from leave request
                        null, // no check_out_photo
                        '', // no check_out_location
                        $notes, // notes from leave request
                        $status // status based on leave type
                    ]);
                    logMessage("Created {$status} record for {$user['full_name']} on {$date}");
                } else {
                    // Create Alpha attendance record (for any day including weekends if not holiday)
                    $stmt = $pdo->prepare('
                        INSERT INTO attendances 
                        (user_id, attendance_date, today_plan, check_in_time, check_out_time, check_in_photo, check_out_photo, check_out_location, notes, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ');
                    $stmt->execute([
                        $user['id'], 
                        $date, 
                        '', // empty today_plan
                        '0000-00-00 00:00:00', // no check_in_time
                        null, // no check_out_time
                        '', // no check_in_photo
                        null, // no check_out_photo
                        '', // no check_out_location
                        'Tidak hadir tanpa keterangan (Auto-generated)', // notes
                        'Alpha' // status
                    ]);
                    $created++;
                    logMessage("Created Alpha record for {$user['full_name']} on {$date}");
                }
            }
        }
        
        return $created;
        
    } catch (Exception $e) {
        logMessage("Error generating Alpha records: " . $e->getMessage());
        return 0;
    }
}

function generateLiburForMissingStaff($pdo, $date, $holidayName) {
    $created = 0;
    
    try {
        // Get all active staff (non-admin)
        $stmt = $pdo->prepare("
            SELECT id, full_name, role 
            FROM users 
            WHERE role != 'administrator' 
            AND (status IS NULL OR status = 'active')
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($users as $user) {
            // Check if attendance record exists for this date
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM attendances WHERE user_id = ? AND attendance_date = ?');
            $stmt->execute([$user['id'], $date]);
            $exists = (int)$stmt->fetchColumn() > 0;
            
            if (!$exists) {
                // Create Libur attendance record
                $stmt = $pdo->prepare('
                    INSERT INTO attendances 
                    (user_id, attendance_date, today_plan, check_in_time, check_out_time, check_in_photo, check_out_photo, check_out_location, notes, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ');
                $stmt->execute([
                    $user['id'], 
                    $date, 
                    'Libur', 
                    '0000-00-00 00:00:00', 
                    null, 
                    '', 
                    null, 
                    '', 
                    "Hari libur: $holidayName", 
                    'Libur'
                ]);
                $created++;
                logMessage("Created Libur record for {$user['full_name']} on {$date} (Holiday: $holidayName)");
            }
        }
        
        return $created;
        
    } catch (Exception $e) {
        logMessage("Error generating Libur records: " . $e->getMessage());
        return 0;
    }
}

function processOvertimeReset($pdo, $currentDate) {
    try {
        // Reset overtime status for previous day at midnight
        $yesterday = date('Y-m-d', strtotime($currentDate . ' -1 day'));
        
        $stmt = $pdo->prepare("
            UPDATE attendances 
            SET overtime_hours = CASE 
                WHEN check_out_time > ? AND check_out_time IS NOT NULL 
                THEN TIMESTAMPDIFF(MINUTE, ?, check_out_time) / 60.0
                ELSE 0
            END,
            status = CASE 
                WHEN status = 'Lembur' AND check_out_time <= ? THEN 'Hadir'
                ELSE status
            END
            WHERE attendance_date = ?
            AND status NOT IN ('Alpha', 'Izin', 'Sakit', 'Cuti')
        ");
        
        $normalEndTime = $yesterday . ' 17:30:00';
        $overtimeStartTime = $yesterday . ' 19:00:00';
        
        $stmt->execute([$overtimeStartTime, $normalEndTime, $overtimeStartTime, $yesterday]);
        $processed = $stmt->rowCount();
        
        logMessage("Processed overtime calculation for $yesterday: $processed records updated");
        return $processed;
        
    } catch (Exception $e) {
        logMessage("Error processing overtime reset: " . $e->getMessage());
        return 0;
    }
}

// Main execution
try {
    $currentDate = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $currentTime = date('H:i:s');
    
    logMessage("=== Auto Alpha Cron Job Started ===");
    logMessage("Current Date: $currentDate");
    logMessage("Processing Date: $yesterday");
    logMessage("Current Time: $currentTime");
    
    // 1. Update attendance status for yesterday (Terlambat/Hadir/Lembur detection)
    $statusUpdated = updateAttendanceStatus($pdo, $yesterday);
    
    // 2. Generate Alpha for missing staff from yesterday
    $alphaCreated = generateAlphaForMissingStaff($pdo, $yesterday);
    
    // 3. Process overtime calculations and reset
    $overtimeProcessed = processOvertimeReset($pdo, $currentDate);
    
    logMessage("=== Summary ===");
    logMessage("Status Updates: $statusUpdated");
    logMessage("Alpha Records Created: $alphaCreated");
    logMessage("Overtime Records Processed: $overtimeProcessed");
    logMessage("=== Auto Alpha Cron Job Completed ===");
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    exit(1);
}

// Success response for web calls
if (!$isCommandLine) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Auto Alpha cron job completed',
        'date_processed' => $yesterday,
        'alpha_created' => $alphaCreated ?? 0,
        'status_updated' => $statusUpdated ?? 0,
        'overtime_processed' => $overtimeProcessed ?? 0,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>