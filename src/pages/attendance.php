<?php
// Auth + DB
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

@date_default_timezone_set('Asia/Jakarta');

// Helpers
function formatIndoDate($dateStr) {
    $ts = strtotime($dateStr);
    $day = date('d', $ts);
    $monthNames = [
        1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'
    ];
    $month = $monthNames[(int)date('n', $ts)];
    $year  = date('Y', $ts);
    return [$day, "$month $year"];
}
function roleLabel($role) { return $role ? ucwords(str_replace('_',' ',$role)) : 'Staff'; }
function ensureDir($dir) { if (!is_dir($dir)) {@mkdir($dir, 0777, true);} }
function saveImage($file, $prefix, $userId, $dateDir, $targetBaseRelDir = null) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload gagal'];
    $allowed = ['jpg','jpeg','png','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return [null, 'Format gambar tidak didukung'];
    $filename = sprintf('%s_%d_%s.%s', $prefix, $userId, date('Ymd_His'), $ext);
    
    // Fix base path calculation - go up to project root, not system root
    $basePath = dirname(__DIR__, 2); // Go up 2 levels from src/pages to project root
    $basePath = realpath($basePath);
    
    $relDir = $targetBaseRelDir ? (rtrim(str_replace(['\\','//'], '/', $targetBaseRelDir), '/') . '/') : ('uploads/attendance/' . $dateDir . '/');
    $absDir = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
    ensureDir($absDir);
    $absPath = $absDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $absPath)) return [null, 'Gagal menyimpan file'];
    return [$relDir . $filename, null];
}
function assetUrl($rel) {
  static $baseUrlPrefix = null;
  static $projectRoot = null;
  static $loggedMissing = [];

  if ($baseUrlPrefix === null) {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $baseUrlPrefix = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if ($baseUrlPrefix === '.' || $baseUrlPrefix === '/') {
      $baseUrlPrefix = '';
    }
    $projectRoot = dirname(__DIR__, 2);
  }

  if (!$rel) return '';
  if (preg_match('#^(?:https?:)?//#', $rel) || strpos($rel, 'data:') === 0) {
    return $rel;
  }

  $originalRel = $rel;
  $rel = ltrim($rel, '/');

  if (strpos($rel, 'uploads/') === 0) {
    $rel = 'public/assets/' . $rel;
  }

  $normalizedRel = str_replace('\\', '/', $rel);

  if ($projectRoot && strpos($normalizedRel, 'public/assets/') === 0) {
    $absolutePath = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedRel);
    if (!isset($loggedMissing[$absolutePath]) && !file_exists($absolutePath)) {
      $loggedMissing[$absolutePath] = true;
      $requestUri = $_SERVER['REQUEST_URI'] ?? '';
      error_log(sprintf(
        'ATTENDANCE Missing asset: %s (resolved: %s, request: %s)',
        $originalRel,
        $absolutePath,
        $requestUri
      ));
    }
  }

  $segments = array_map('rawurlencode', array_filter(explode('/', $normalizedRel), 'strlen'));
  $path = implode('/', $segments);

  if ($baseUrlPrefix !== '') {
    return $baseUrlPrefix . '/' . $path;
  }

  return '/' . $path;
}
function timeOnly($dt) { return $dt ? date('H:i', strtotime($dt)) : '-'; }

function redirectToAttendanceTab() {
  $target = 'dashboard.php?page=absence&tab=attendance';
  if (!headers_sent()) {
    header('Location: ' . $target);
  } else {
    echo '<script>window.location.href = ' . json_encode($target) . ';</script>';
  }
  exit;
}

function canApplyRetrospectiveSickLeave($date, $gracePeriodDays) {
    $dateTimestamp = strtotime($date);
    $today = strtotime(date('Y-m-d'));
    $daysDiff = ($today - $dateTimestamp) / (60 * 60 * 24);
    
    // Can apply for past dates within grace period
    return $daysDiff >= 0 && $daysDiff <= $gracePeriodDays;
}

function getAlphaDaysInRange($pdo, $userId, $startDate, $endDate) {
    $alphaDays = [];
    $stmt = $pdo->prepare('SELECT attendance_date, status FROM attendances WHERE user_id = ? AND attendance_date BETWEEN ? AND ? AND status = "Alpha"');
    $stmt->execute([$userId, $startDate, $endDate]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $alphaDays[] = $row['attendance_date'];
    }
    
    return $alphaDays;
}

function createAlphaAttendanceIfMissing($pdo, $userId, $date) {
    try {
        // Check if attendance record exists for this date
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM attendances WHERE user_id = ? AND attendance_date = ?');
        $stmt->execute([$userId, $date]);
        $exists = (int)$stmt->fetchColumn() > 0;
        
        if (!$exists) {
            // Check if there's an approved leave request for this date
            $stmt = $pdo->prepare('SELECT lr.*, u.full_name FROM leave_requests lr JOIN users u ON lr.user_id = u.id WHERE lr.user_id = ? AND ? BETWEEN lr.start_date AND lr.end_date AND lr.status = "approved" LIMIT 1');
            $stmt->execute([$userId, $date]);
            $approvedLeave = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($approvedLeave) {
                // Create attendance record based on approved leave
                $status = $approvedLeave['type'] === 'permission' ? 'Izin' : 'Sakit';
                $notes = $status === 'Sakit' ? ($approvedLeave['reason'] ?: 'Sakit') : ($approvedLeave['reason'] ?: 'Izin');
                
                $stmt = $pdo->prepare('INSERT INTO attendances (user_id, attendance_date, today_plan, check_in_time, check_out_time, check_in_photo, check_out_photo, check_out_location, notes, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([
                    $userId, 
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
                return true;
            }
            
            // Create Alpha attendance record only if no approved leave exists
            $stmt = $pdo->prepare('INSERT INTO attendances (user_id, attendance_date, today_plan, check_in_time, check_out_time, check_in_photo, check_out_photo, check_out_location, notes, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([
                $userId, 
                $date, 
                '', // empty today_plan
                '0000-00-00 00:00:00', // no check_in_time
                null, // no check_out_time
                '', // no check_in_photo
                null, // no check_out_photo
                '', // no check_out_location
                'Tidak hadir tanpa keterangan', // notes
                'Alpha' // status
            ]);
            return true;
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

function autoCreateAlphaForAllStaff($pdo, $date) {
    try {
        // Skip weekends (Saturday = 6, Sunday = 0)
        $dayOfWeek = date('w', strtotime($date));
        if ($dayOfWeek == 0 || $dayOfWeek == 6) {
            return false; // Skip weekends
        }

        // Get all active staff (non-admin)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role != 'administrator'");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $created = 0;
        foreach ($users as $user) {
            if (createAlphaAttendanceIfMissing($pdo, $user['id'], $date)) {
                $created++;
            }
        }
        return $created;
    } catch (Exception $e) {
        error_log('Error in autoCreateAlphaForAllStaff: ' . $e->getMessage());
        return false;
    }
}

// ===== LEAVE CONFLICT RESOLUTION FUNCTIONS =====

function detectLeaveConflict($pdo, $userId, $date) {
    // Check if user has approved leave for this date
    $stmt = $pdo->prepare("
        SELECT lr.*, u.full_name, u.username
        FROM leave_requests lr
        JOIN users u ON lr.user_id = u.id
        WHERE lr.user_id = ?
        AND lr.status = 'approved'
        AND ? BETWEEN lr.start_date AND lr.end_date
        LIMIT 1
    ");
    $stmt->execute([$userId, $date]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function handleLeaveConflict($pdo, $leaveRequest, $currentDate, $userId) {
    try {
        $leaveId = $leaveRequest['id'];
        $startDate = $leaveRequest['start_date'];
        $endDate = $leaveRequest['end_date'];

        // If leave is only for one day, cancel the entire leave
        if ($startDate === $endDate) {
            $stmt = $pdo->prepare("UPDATE leave_requests SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$leaveId]);

            // Log the cancellation
            logLeaveConflictResolution($pdo, $leaveId, $currentDate, 'auto_cancel_single_day', $userId, 'Leave cancelled automatically - user checked in');

            return [
                'action' => 'cancelled',
                'message' => 'Izin Anda untuk hari ini telah dibatalkan karena Anda sudah melakukan check-in.'
            ];
        }
        // If leave spans multiple days, adjust the end date
        else {
            // Calculate new end date (exclude current date)
            $newEndDate = date('Y-m-d', strtotime($currentDate . ' -1 day'));

            if ($newEndDate >= $startDate) {
                $stmt = $pdo->prepare("UPDATE leave_requests SET end_date = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$newEndDate, $leaveId]);

                // Log the partial cancellation
                logLeaveConflictResolution($pdo, $leaveId, $currentDate, 'auto_partial_cancel', $userId, 'Leave end date adjusted - user checked in on ' . $currentDate);

                return [
                    'action' => 'adjusted',
                    'message' => 'Izin Anda telah disesuaikan. Sekarang berlaku sampai ' . date('d M Y', strtotime($newEndDate)) . '.'
                ];
            } else {
                // This shouldn't happen, but fallback to cancellation
                $stmt = $pdo->prepare("UPDATE leave_requests SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$leaveId]);

                logLeaveConflictResolution($pdo, $leaveId, $currentDate, 'auto_cancel_edge_case', $userId, 'Leave cancelled - edge case');

                return [
                    'action' => 'cancelled',
                    'message' => 'Izin Anda untuk hari ini telah dibatalkan karena Anda sudah melakukan check-in.'
                ];
            }
        }
    } catch (Exception $e) {
        error_log('Error handling leave conflict: ' . $e->getMessage());
        return [
            'action' => 'error',
            'message' => 'Terjadi kesalahan saat memproses izin Anda.'
        ];
    }
}

function logLeaveConflictResolution($pdo, $leaveId, $conflictDate, $resolutionType, $resolvedBy, $notes) {
    try {
        // Create leave_conflicts table if not exists
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS leave_conflicts (
                id INT PRIMARY KEY AUTO_INCREMENT,
                leave_request_id INT NOT NULL,
                conflict_date DATE NOT NULL,
                resolution_type ENUM('auto_cancel_single_day', 'auto_partial_cancel', 'auto_cancel_edge_case', 'manual_override', 'keep_leave') NOT NULL,
                resolved_by INT NOT NULL,
                resolved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                notes TEXT,
                FOREIGN KEY (leave_request_id) REFERENCES leave_requests(id),
                FOREIGN KEY (resolved_by) REFERENCES users(id)
            )
        ");

        $stmt = $pdo->prepare("
            INSERT INTO leave_conflicts (leave_request_id, conflict_date, resolution_type, resolved_by, notes)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$leaveId, $conflictDate, $resolutionType, $resolvedBy, $notes]);
    } catch (Exception $e) {
        error_log('Error logging leave conflict resolution: ' . $e->getMessage());
    }
}

function notifyAdminOfLeaveConflict($pdo, $leaveRequest, $conflictDate, $userId) {
    try {
        // Get admin users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'administrator'");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($admins as $admin) {
            // Create notification for admin
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS notifications (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    type VARCHAR(50) NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    message TEXT,
                    is_read BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id)
                )
            ");

            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, created_at)
                VALUES (?, 'leave_conflict', 'Konflik Izin Terdeteksi', ?, NOW())
            ");

            $message = "Konflik deteksi: {$leaveRequest['full_name']} sudah check-in pada {$conflictDate} padahal memiliki izin approved.";
            $stmt->execute([$admin['id'], $message]);
        }
    } catch (Exception $e) {
        error_log('Error notifying admin of leave conflict: ' . $e->getMessage());
    }
}

$today = date('Y-m-d');
$ON_TIME_LIMIT = '08:30:00';
$WORK_END_TIME = '17:30:00';
$OVERTIME_THRESHOLD = '18:00:00';

// Grace period for retrospective sick leave (3 days)
$GRACE_PERIOD_DAYS = 3;

// Get user data if accessed directly (not through dashboard)
if (!isset($user) || empty($user)) {
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$currentUserId = (int)($user['id'] ?? 0);
$currentUserName = $user['full_name'] ?? ($user['username'] ?? 'User');
$currentUserRole = $user['role'] ?? '';

// Fetch my attendance for today
$myAttendance = null;
try {
    $stmt = $pdo->prepare('SELECT * FROM attendances WHERE user_id = ? AND attendance_date = ? LIMIT 1');
    $stmt->execute([$currentUserId, $today]);
    $myAttendance = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Exception $e) { /* noop */ }

$errors = [];
$messages = [];

// Check for flash messages from previous request (after redirect)
if (isset($_SESSION['flash_messages']) && is_array($_SESSION['flash_messages'])) {
    $messages = array_merge($messages, $_SESSION['flash_messages']);
    unset($_SESSION['flash_messages']);
}

// Auto-create Alpha records for all staff who haven't attended today (excluding weekends)
try {
    autoCreateAlphaForAllStaff($pdo, $today);
} catch (Exception $e) {
    error_log('Error calling autoCreateAlphaForAllStaff: ' . $e->getMessage());
}

// Determine today's lock state (mutually exclusive choice per day)
$leaveStatuses = ['Izin', 'Sakit', 'Cuti'];
$hasLeaveToday = $myAttendance && in_array($myAttendance['status'] ?? '', $leaveStatuses, true);
$hasAttendanceTrackToday = $myAttendance && !$hasLeaveToday && !empty($myAttendance['check_in_time']) && $myAttendance['check_in_time'] !== '0000-00-00 00:00:00'; // has a normal attendance row for today with valid check-in time
$hasAlphaToday = $myAttendance && ($myAttendance['status'] ?? '') === 'Alpha'; // has Alpha record for today
$dayLockedType = $hasLeaveToday ? ($myAttendance['status'] ?? '') : ($hasAttendanceTrackToday ? 'Attendance' : ($hasAlphaToday ? 'Alpha' : ''));

// Check for pending leave requests
$hasPendingLeaveRequest = false;
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM leave_requests WHERE user_id = ? AND status = "pending"');
    $stmt->execute([$currentUserId]);
    $hasPendingLeaveRequest = ((int)$stmt->fetchColumn()) > 0;
} catch (Exception $e) { /* noop */ }

// Check if user can access permission/sick leave tabs
// User can access these tabs if:
// 1. No pending leave request
$canAccessLeaveTabs = !$hasPendingLeaveRequest;

// Tab state management

$activeTab = $_GET['tab'] ?? ($_POST['tab'] ?? 'attendance');
$validTabs = ['attendance', 'permission', 'sick_leave', 'admin_manual_attendance'];
if (!in_array($activeTab, $validTabs)) {
  $activeTab = 'attendance';
}

// Check if user has started attendance process for today
$hasStartedAttendance = $hasAttendanceTrackToday;
$isAttendanceComplete = $hasStartedAttendance && !empty($myAttendance['check_out_time']);

// Don't force attendance tab - allow users to access leave tabs even if they haven't completed attendance
if ($hasStartedAttendance && !$isAttendanceComplete && in_array($activeTab, ['permission', 'sick_leave'])) {
    $messages[] = 'Pengingat: Anda belum menyelesaikan absensi hari ini (check-out).';
}

// Handle form submissions based on active tab
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($activeTab === 'admin_manual_attendance' && ($user['role'] ?? '') === 'administrator') {
    // Admin manual attendance entry
    $manualUserId = (int)($_POST['manual_user_id'] ?? 0);
    $manualDate = $_POST['manual_attendance_date'] ?? '';
    $manualStatus = $_POST['manual_status'] ?? '';
    $manualNotes = trim($_POST['manual_notes'] ?? '');
    $manualCheckInTime = trim($_POST['manual_check_in_time'] ?? '');
    $manualCheckOutTime = trim($_POST['manual_check_out_time'] ?? '');

    if ($manualCheckInTime !== '') {
      $checkInDate = DateTime::createFromFormat('H:i', $manualCheckInTime);
      $isCheckInValid = $checkInDate && $checkInDate->format('H:i') === $manualCheckInTime;
      if (!$isCheckInValid) {
        $errors[] = 'Format jam check-in manual tidak valid.';
        $manualCheckInTime = '';
      }
    }

    if ($manualCheckOutTime !== '') {
      $checkOutDate = DateTime::createFromFormat('H:i', $manualCheckOutTime);
      $isCheckOutValid = $checkOutDate && $checkOutDate->format('H:i') === $manualCheckOutTime;
      if (!$isCheckOutValid) {
        $errors[] = 'Format jam check-out manual tidak valid.';
        $manualCheckOutTime = '';
      }
    }
    
    if (!$manualUserId) $errors[] = 'Karyawan wajib dipilih.';
    if (!$manualDate) $errors[] = 'Tanggal absensi wajib diisi.';
    if (!$manualStatus) $errors[] = 'Status absensi wajib diisi.';
    
    // Validate status
    $validStatuses = ['Masuk', 'Izin', 'Sakit'];
    if (!in_array($manualStatus, $validStatuses)) {
      $errors[] = 'Status absensi tidak valid.';
    }
    
    // Handle optional photo upload
    $manualPhotoPath = '';
    if (!empty($_FILES['manual_photo']) && $_FILES['manual_photo']['error'] === UPLOAD_ERR_OK) {
      // Determine folder based on attendance status
      $folderName = 'Absen Manual'; // default
      if ($manualStatus === 'Izin') {
        $folderName = 'permission';
      } elseif ($manualStatus === 'Sakit') {
        $folderName = 'sick leave';
      }

      [$manualPhotoPath, $photoErr] = saveImage(
        $_FILES['manual_photo'],
        'manual_' . $manualUserId,
        $manualUserId,
        $manualDate,
        'public/assets/uploads/Attendance/' . $manualUserId . '/' . $folderName
      );
      if ($photoErr) {
        $errors[] = 'Gagal upload foto: ' . $photoErr;
      }
    }
    
    // Set default values based on status
    $defaultCheckIn = '0000-00-00 00:00:00';
    $defaultCheckOut = null;
    $defaultStatus = $manualStatus;
    
    if ($manualStatus === 'Masuk') {
      $defaultStatus = 'Hadir'; // Default to Hadir for "Masuk"
      if ($manualCheckInTime) {
        $defaultCheckIn = $manualDate . ' ' . $manualCheckInTime . ':00';
      }
      if ($manualCheckOutTime) {
        $defaultCheckOut = $manualDate . ' ' . $manualCheckOutTime . ':00';
      }
    } elseif ($manualStatus === 'Izin') {
      $defaultStatus = 'Izin';
      $defaultCheckIn = '0000-00-00 00:00:00';
      $defaultCheckOut = null;
    } elseif ($manualStatus === 'Sakit') {
      $defaultStatus = 'Sakit';
      $defaultCheckIn = '0000-00-00 00:00:00';
      $defaultCheckOut = null;
    }
    if (!$errors) {
      // Check if already exists - allow update if it's Alpha status
      $stmt = $pdo->prepare('SELECT status FROM attendances WHERE user_id = ? AND attendance_date = ?');
      $stmt->execute([$manualUserId, $manualDate]);
      $existingRecord = $stmt->fetch(PDO::FETCH_ASSOC);
      
      if ($existingRecord && $existingRecord['status'] !== 'Alpha') {
        $errors[] = 'Absensi untuk karyawan dan tanggal tersebut sudah ada.';
      } elseif ($existingRecord && $existingRecord['status'] === 'Alpha') {
        // Update existing Alpha record
        $stmt = $pdo->prepare('UPDATE attendances SET today_plan = ?, check_in_time = ?, check_out_time = ?, check_in_photo = ?, check_out_photo = ?, check_out_location = ?, notes = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND attendance_date = ?');
        $stmt->execute([
          '',
          $manualCheckInTime ? ($manualDate . ' ' . $manualCheckInTime . ':00') : '0000-00-00 00:00:00',
          $manualCheckOutTime ? ($manualDate . ' ' . $manualCheckOutTime . ':00') : null,
          $manualPhotoPath ?: '', // check_in_photo
          null, // check_out_photo
          '', // check_out_location
          $manualNotes,
          $defaultStatus,
          $manualUserId,
          $manualDate
        ]);
        $messages[] = 'Absensi berhasil diperbarui dari Alpha.';
      } else {
        $stmt = $pdo->prepare('INSERT INTO attendances (user_id, attendance_date, today_plan, check_in_time, check_out_time, check_in_photo, check_out_photo, check_out_location, notes, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
          $manualUserId,
          $manualDate,
          '',
          $manualCheckInTime ? ($manualDate . ' ' . $manualCheckInTime . ':00') : '0000-00-00 00:00:00',
          $manualCheckOutTime ? ($manualDate . ' ' . $manualCheckOutTime . ':00') : null,
          $manualPhotoPath ?: '', // check_in_photo
          null, // check_out_photo
          '', // check_out_location
          $manualNotes,
          $defaultStatus
        ]);
        $messages[] = 'Absensi manual berhasil ditambahkan.';
      }
    }
  }
  elseif ($activeTab === 'attendance') {
    // Block if day already taken by leave (check both attendances table and leave_requests table)
    if ($hasLeaveToday) {
      $errors[] = 'Hari ini sudah tercatat sebagai ' . ($myAttendance['status'] ?? '-') . '. Tidak bisa melakukan absen hadir.';
    }

    // Additional check: also block if there's an approved leave request for today
    $approvedLeaveToday = detectLeaveConflict($pdo, $currentUserId, $today);
    if ($approvedLeaveToday) {
      $leaveType = $approvedLeaveToday['type'] === 'permission' ? 'Izin' : 'Sakit';
      $errors[] = "Hari ini Anda memiliki {$leaveType} yang sudah disetujui. Tidak bisa melakukan absen hadir. Jika Anda sudah sembuh/bisa masuk kerja, sistem akan otomatis menyesuaikan izin Anda setelah check-in.";
    }

    // 🔥 REMOVED DUPLICATE: $isCheckedIn and $isCheckedOut will be calculated at Line 1230
    // This ensures consistent logic across all page states
    
    if (!$errors && !$hasAttendanceTrackToday) {
      // Check-in requires today_plan + photo
      $todayPlan = trim($_POST['today_plan'] ?? '');
      if ($todayPlan === '') $errors[] = 'Plan hari ini wajib diisi.';
      if (empty($_FILES['check_in_photo']) || $_FILES['check_in_photo']['error'] !== UPLOAD_ERR_OK) $errors[] = 'Foto absen datang wajib diunggah.';
      if (!$errors) {
        [$photoPath, $err] = saveImage(
          $_FILES['check_in_photo'],
          'checkin_' . $currentUserId,
          $currentUserId,
          $today,
          'public/assets/uploads/Attendance/' . $currentUserId . '/Absen Masuk & Pulang'
        );
        if ($err) $errors[] = $err;
      }
      if (!$errors) {
        $now = date('Y-m-d H:i:s');
        $status = (strtotime(date('H:i:s')) <= strtotime($ON_TIME_LIMIT)) ? 'Hadir' : 'Terlambat';
        
        // Check if record already exists (e.g., Alpha record)
        $attendanceId = null;
        if ($myAttendance) {
          // UPDATE existing record (Alpha -> actual attendance)
          $stmt = $pdo->prepare('UPDATE attendances SET today_plan = ?, check_in_time = ?, check_in_photo = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND attendance_date = ?');
          $stmt->execute([$todayPlan, $now, $photoPath, $status, $currentUserId, $today]);
          $attendanceId = $myAttendance['id'];
        } else {
          // INSERT new record
          $stmt = $pdo->prepare('INSERT INTO attendances (user_id, attendance_date, today_plan, check_in_time, check_in_photo, check_out_location, notes, status) VALUES (?,?,?,?,?,?,?,?)');
          $stmt->execute([$currentUserId, $today, $todayPlan, $now, $photoPath, '', '', $status]);
          $attendanceId = $pdo->lastInsertId();
        }
        
        $successMessage = 'Absen datang berhasil disimpan.';
        $messages[] = $successMessage;

        // ===== LEAVE CONFLICT DETECTION & RESOLUTION =====
        $leaveConflict = detectLeaveConflict($pdo, $currentUserId, $today);
        if ($leaveConflict) {
          // Handle the conflict automatically
          $conflictResult = handleLeaveConflict($pdo, $leaveConflict, $today, $currentUserId);

          // Notify admin about the conflict
          notifyAdminOfLeaveConflict($pdo, $leaveConflict, $today, $currentUserId);

          // Add message to user about the conflict resolution
          if ($conflictResult['action'] !== 'error') {
            $messages[] = $conflictResult['message'];
          } else {
            $messages[] = 'Peringatan: Terdeteksi konflik dengan izin Anda. Silakan hubungi admin untuk konfirmasi.';
          }
        }

        $stmt = $pdo->prepare('SELECT * FROM attendances WHERE user_id = ? AND attendance_date = ? LIMIT 1');
        $stmt->execute([$currentUserId, $today]);
        $myAttendance = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        
        // Re-calculate attendance status after successful check-in
        $hasLeaveToday = $myAttendance && in_array($myAttendance['status'] ?? '', $leaveStatuses, true);
        $hasAttendanceTrackToday = $myAttendance && !$hasLeaveToday && !empty($myAttendance['check_in_time']) && $myAttendance['check_in_time'] !== '0000-00-00 00:00:00';
        $hasAlphaToday = $myAttendance && ($myAttendance['status'] ?? '') === 'Alpha';
        $dayLockedType = $hasLeaveToday ? ($myAttendance['status'] ?? '') : ($hasAttendanceTrackToday ? 'Attendance' : ($hasAlphaToday ? 'Alpha' : ''));
        
  redirectToAttendanceTab();
      } // end if !$errors
      } // end if !$isCheckedIn
      
      // ===== CHECK-OUT VALIDATION =====
      // Re-fetch attendance record to check CURRENT state in database
      $stmt = $pdo->prepare('SELECT * FROM attendances WHERE user_id = ? AND attendance_date = ? LIMIT 1');
      $stmt->execute([$currentUserId, $today]);
      $myAttendance = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
      
      // Re-calculate attendance status based on FRESH data from database
      $isCheckedIn = $hasAttendanceTrackToday;
      $isCheckedOut = $myAttendance && !empty($myAttendance['check_out_time']) && $myAttendance['check_out_time'] !== '0000-00-00 00:00:00';
      
      // Stop if already checked out
      if ($isCheckedOut) {
        $messages[] = 'Anda sudah melakukan absen pulang hari ini.';
  redirectToAttendanceTab();
      }
      
      // Proceed with checkout validation
      if (!$errors && $isCheckedIn && !$isCheckedOut) {
      // Checkout requires today_activities, >=1 activity photo + checkout photo
      $todayActivities = trim($_POST['today_activities'] ?? '');
      if ($todayActivities === '') {
        $errors[] = 'Deskripsi aktivitas wajib diisi.';
      }
      $activityPhotos = $_FILES['activity_photos'] ?? null;
      $count = 0;
      if ($activityPhotos && is_array($activityPhotos['name'])) {
        foreach ($activityPhotos['name'] as $idx => $name) {
          if ($name !== '' && ($activityPhotos['error'][$idx] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) $count++;
        }
      }
      
      if ($count === 0) {
        $errors[] = 'Minimal 1 foto activity untuk absen pulang.';
      }
      if ($count > 5) {
        $errors[] = 'Maksimal 5 foto activity.';
      }
      
      $checkOutPhotoUploaded = !empty($_FILES['check_out_photo']) && $_FILES['check_out_photo']['error'] === UPLOAD_ERR_OK;
      
      if (!$checkOutPhotoUploaded) {
        $errors[] = 'Foto absen pulang wajib diunggah.';
      }

      if (!$errors) {
        // ===== SAVE CHECKOUT PHOTO FIRST =====
        [$outPhotoPath, $err2] = saveImage(
          $_FILES['check_out_photo'],
          'checkout_' . $currentUserId,
          $currentUserId,
          $today,
          'public/assets/uploads/Attendance/' . $currentUserId . '/Absen Masuk & Pulang'
        );
        if ($err2) {
          $errors[] = $err2;
        }
      }
      
      // ===== START TRANSACTION IF NO ERRORS =====
      if (!$errors) {
        $pdo->beginTransaction();
        try {
          if ($activityPhotos && is_array($activityPhotos['name'])) {
            foreach ($activityPhotos['name'] as $i => $name) {
              if ($name === '') continue;
              if (($activityPhotos['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
              $tmp = [
                'name' => $activityPhotos['name'][$i],
                'type' => $activityPhotos['type'][$i],
                'tmp_name' => $activityPhotos['tmp_name'][$i],
                'error' => $activityPhotos['error'][$i],
                'size' => $activityPhotos['size'][$i],
              ];
              [$actPath, $e3] = saveImage($tmp, 'activity_' . $currentUserId, $currentUserId, $today, 'public/assets/uploads/Attendance/' . $currentUserId . '/Activity');
              if ($e3) continue;
              $stmt = $pdo->prepare('INSERT INTO attendance_activities (attendance_id, photo_path, description) VALUES (?,?,?)');
              $stmt->execute([$myAttendance['id'], $actPath, null]);
            }
          }
          $now = date('Y-m-d H:i:s');
          
          $stmt = $pdo->prepare('UPDATE attendances SET check_out_time = ?, check_out_photo = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
          $updateResult = $stmt->execute([$now, $outPhotoPath, $todayActivities, $myAttendance['id']]);
          $rowsAffected = $stmt->rowCount();
          
          if (!$updateResult || $rowsAffected === 0) {
            $errors[] = 'Gagal menyimpan check-out ke database. Silakan coba lagi.';
            $pdo->rollBack();
          } else {
            $pdo->commit();
            
            $successMessage = 'Absen pulang berhasil disimpan.';
            if (!isset($_SESSION['flash_messages'])) {
              $_SESSION['flash_messages'] = [];
            }
            $_SESSION['flash_messages'][] = $successMessage;
            $_SESSION['checkout_success'] = true;
            
            redirectToAttendanceTab();
          }
        } catch (Exception $ex) {
          $pdo->rollBack();
          $errors[] = 'Gagal menyimpan absen pulang: ' . $ex->getMessage();
        }
      }
    }
  }
  elseif ($activeTab === 'permission') {
        // Block permission if user has pending leave request
        if ($hasPendingLeaveRequest) {
            $errors[] = 'Tidak dapat mengajukan izin baru. Menunggu approval untuk permintaan sebelumnya.';
        } else {
        // Handle permission form submission
        $permission_type = $_POST['permission_type'] ?? 'range';
        $reason = trim($_POST['permission_reason'] ?? '');
        $proof_file = $_FILES['permission_proof'] ?? null;
        
        if (empty($reason)) $errors[] = 'Alasan izin wajib diisi.';
        if (empty($proof_file) || $proof_file['error'] !== UPLOAD_ERR_OK) $errors[] = 'Bukti izin wajib diunggah.';
        
        // Handle date selection based on type
        if ($permission_type === 'single') {
            $start_date = $_POST['permission_single_date'] ?? '';
            $end_date = $start_date;
            if (empty($start_date)) $errors[] = 'Tanggal izin wajib diisi.';
        } else {
            $start_date = $_POST['permission_start_date'] ?? '';
            $end_date = $_POST['permission_end_date'] ?? '';
            if (empty($start_date)) $errors[] = 'Tanggal mulai izin wajib diisi.';
            if (empty($end_date)) $errors[] = 'Tanggal selesai izin wajib diisi.';
        }

        // Exclusivity: do not allow if any day already has any attendance/leave
        if (!$errors) {
            $s = strtotime($start_date);
            $e = strtotime($end_date);
            if ($s === false || $e === false || $s > $e) {
                $errors[] = 'Rentang tanggal izin tidak valid.';
            } else {
                try {
                    $conflict = false;
                    for ($t = $s; $t <= $e; $t = strtotime('+1 day', $t)) {
                        $d = date('Y-m-d', $t);
                        
                        // Check existing records
                        $stmt = $pdo->prepare('SELECT id, status, check_in_time FROM attendances WHERE user_id = ? AND attendance_date = ?');
                        $stmt->execute([$currentUserId, $d]);
                        $existingRecord = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        // Check attendance conflicts (allow Alpha to be converted to Permission)
                        if ($existingRecord) {
                            $currentStatus = trim($existingRecord['status']);
                            
                            // Allow only Alpha status to be converted to Permission (retrospective)
                            if ($currentStatus !== 'Alpha') {
                                $conflict = true;
                                break;
                            }
                        }
                        
                        // Check leave request conflicts (only active requests: pending or approved)
                        if (!$conflict) {
                            $stmt = $pdo->prepare('SELECT COUNT(*) FROM leave_requests WHERE user_id = ? AND ? BETWEEN start_date AND end_date AND status IN ("pending", "approved")');
                            $stmt->execute([$currentUserId, $d]);
                            $leaveCount = (int)$stmt->fetchColumn();
                            if ($leaveCount > 0) { 
                                $conflict = true; 
                                break; 
                            }
                        }
                    }
                    if ($conflict) {
                        $errors[] = 'Terdapat tanggal dalam rentang yang sudah memiliki data absen atau permohonan izin/sakit selain Alpha. Hanya status Alpha yang bisa diubah menjadi Izin.';
                    }
                } catch (Exception $e) {
                    $errors[] = 'Gagal memeriksa data existing untuk tanggal izin.';
                }
            }
        }
        if (!$errors) {
            // Save proof file
            [$proofPath, $err] = saveImage(
                $proof_file,
                'permission_' . $currentUserId . '_' . date('Ymd_His'),
                $currentUserId,
                date('Y-m-d'),
                'uploads/attendance/' . $currentUserId . '/permission'
            );
            
            if ($err) {
                $errors[] = $err;
            } else {
                // Insert pending leave request (permission)
                try {
                    $stmt = $pdo->prepare('INSERT INTO leave_requests (user_id, type, reason, start_date, end_date, proof_path, status, created_at) VALUES (?, "permission", ?, ?, ?, ?, "pending", NOW())');
                    $stmt->execute([$currentUserId, $reason, $start_date, $end_date, $proofPath]);
                    $messages[] = 'Permohonan izin dikirim dan menunggu persetujuan admin.';
                } catch (Exception $e) {
                    $errors[] = 'Gagal menyimpan permohonan izin: ' . $e->getMessage();
                }
            }
        }
    }
    }
  } elseif ($activeTab === 'sick_leave') {
        // Block sick leave if user has pending leave request
        if ($hasPendingLeaveRequest) {
            $errors[] = 'Tidak dapat mengajukan sakit baru. Menunggu approval untuk permintaan sebelumnya.';
        } else {
        // Handle sick leave form submission
        $sick_type = $_POST['sick_type'] ?? 'range';
        $illness = trim($_POST['sick_illness'] ?? '');
        $proof_file = $_FILES['sick_proof'] ?? null;
        
        if (empty($illness)) $errors[] = 'Jenis sakit wajib diisi.';
        if (empty($proof_file) || $proof_file['error'] !== UPLOAD_ERR_OK) $errors[] = 'Bukti sakit wajib diunggah.';
        
        // Handle date selection based on type
        if ($sick_type === 'single') {
            $start_date = $_POST['sick_single_date'] ?? '';
            $end_date = $start_date;
            if (empty($start_date)) $errors[] = 'Tanggal sakit wajib diisi.';
        } else {
            $start_date = $_POST['sick_start_date'] ?? '';
            $end_date = $_POST['sick_end_date'] ?? '';
            if (empty($start_date)) $errors[] = 'Tanggal mulai sakit wajib diisi.';
            if (empty($end_date)) $errors[] = 'Tanggal selesai sakit wajib diisi.';
        }

    // Enhanced validation for retrospective sick leave
    if (!$errors) {
      $s = strtotime($start_date);
      $e = strtotime($end_date);
      if ($s === false || $e === false || $s > $e) {
        $errors[] = 'Rentang tanggal sakit tidak valid.';
      } else {
        try {
          $conflict = false;
          $canRetrospective = true;
          $invalidDates = [];
          
          for ($t = $s; $t <= $e; $t = strtotime('+1 day', $t)) {
            $d = date('Y-m-d', $t);
            
            // Check if date is within grace period for retrospective sick leave
            if (!canApplyRetrospectiveSickLeave($d, $GRACE_PERIOD_DAYS)) {
              $canRetrospective = false;
              $invalidDates[] = $d;
              continue;
            }
            
            // Check existing records
            $stmt = $pdo->prepare('SELECT status FROM attendances WHERE user_id = ? AND attendance_date = ?');
            $stmt->execute([$currentUserId, $d]);
            $existingRecord = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existingRecord) {
              // Allow only Alpha status to be converted to Sick (retrospective)
              if ($existingRecord['status'] !== 'Alpha') {
                $conflict = true;
                break;
              }
            }
            
            // Check leave request conflicts (only active requests: pending or approved)
            if (!$conflict) {
              $stmt = $pdo->prepare('SELECT COUNT(*) FROM leave_requests WHERE user_id = ? AND ? BETWEEN start_date AND end_date AND status IN ("pending", "approved")');
              $stmt->execute([$currentUserId, $d]);
              if ((int)$stmt->fetchColumn() > 0) { $conflict = true; break; }
            }
          }
          
          if (!$canRetrospective) {
            $errors[] = 'Beberapa tanggal melebihi batas waktu grace period ' . $GRACE_PERIOD_DAYS . ' hari: ' . implode(', ', $invalidDates);
          }
          
          if ($conflict) {
            $errors[] = 'Terdapat tanggal dalam rentang yang sudah memiliki data absen atau permohonan izin/sakit selain Alpha. Hanya status Alpha yang bisa diubah menjadi Sakit.';
          }
        } catch (Exception $eX) {
          $errors[] = 'Gagal memeriksa konflik tanggal sakit.';
        }
      }
    }
        
    if (!$errors) {
      // Save proof file
      [$proofPath, $err] = saveImage(
        $proof_file,
        'sick_' . $currentUserId . '_' . date('Ymd_His'),
        $currentUserId,
        date('Y-m-d'),
        'uploads/attendance/' . $currentUserId . '/sick leave'
      );
            
      if ($err) {
        $errors[] = $err;
      } else {
        // Insert pending leave request (sick)
        try {
          $stmt = $pdo->prepare('INSERT INTO leave_requests (user_id, type, reason, start_date, end_date, proof_path, status, created_at) VALUES (?, "sick", ?, ?, ?, ?, "pending", NOW())');
          $notesStr = 'Sakit: ' . $illness; // store illness in reason
          $stmt->execute([$currentUserId, $notesStr, $start_date, $end_date, $proofPath]);
          $messages[] = 'Permohonan sakit dikirim dan menunggu persetujuan admin.';
        } catch (Exception $e) {
          $errors[] = 'Gagal menyimpan permohonan sakit: ' . $e->getMessage();
        }
      }
    }
  }
} // end if ($_SERVER['REQUEST_METHOD'] === 'POST')

// Activities for display after checkout
$myActivities = [];
if ($myAttendance) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM attendance_activities WHERE attendance_id = ? ORDER BY id ASC');
        $stmt->execute([$myAttendance['id']]);
        $myActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { /* noop */ }
}

// Auto-create Alpha attendance for missing days within grace period
try {
    $graceStartDate = date('Y-m-d', strtotime("-{$GRACE_PERIOD_DAYS} days"));
    $currentDate = strtotime($graceStartDate);
    $todayTimestamp = strtotime($today);
    
    // Skip weekends (Saturday = 6, Sunday = 0)
    while ($currentDate < $todayTimestamp) {
        $dateStr = date('Y-m-d', $currentDate);
        $dayOfWeek = date('w', $currentDate);
        
        // Only create Alpha for weekdays (Monday=1 to Friday=5)
        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
            createAlphaAttendanceIfMissing($pdo, $currentUserId, $dateStr);
        }
        
        $currentDate = strtotime('+1 day', $currentDate);
    }
} catch (Exception $e) { /* noop */ }

// Get Alpha days within grace period for retrospective sick leave info
$recentAlphaDays = [];
try {
    $graceStartDate = date('Y-m-d', strtotime("-{$GRACE_PERIOD_DAYS} days"));
    $stmt = $pdo->prepare('SELECT attendance_date FROM attendances WHERE user_id = ? AND attendance_date BETWEEN ? AND ? AND status = "Alpha" ORDER BY attendance_date DESC');
    $stmt->execute([$currentUserId, $graceStartDate, $today]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recentAlphaDays[] = $row['attendance_date'];
    }
} catch (Exception $e) { /* noop */ }

list($dayStr, $monthYear) = formatIndoDate($today);

function checkinStatusPill($att) {
    if (!$att) return '';
    if (($att['status'] ?? '') === 'Terlambat') return '<span class="ml-2 inline-flex items-center rounded-full bg-red-500 text-white text-xs px-2 py-0.5 font-semibold">TELAT</span>';
    if (($att['status'] ?? '') === 'Hadir') return '<span class="ml-2 inline-flex items-center rounded-full bg-green-500 text-white text-xs px-2 py-0.5 font-semibold">TEPAT WAKTU</span>';
    return '';
}
function checkoutStatusPill($att, $endTime='17:30:00', $ot='18:00:00') {
    if (!$att || empty($att['check_out_time'])) return '';
    $t = strtotime(date('H:i:s', strtotime($att['check_out_time'])));
    if ($t >= strtotime($ot)) return '<span class="ml-2 inline-flex items-center rounded-full bg-indigo-500 text-white text-xs px-2 py-0.5 font-semibold">Lembur</span>';
    if ($t < strtotime($endTime)) return '<span class="ml-2 inline-flex items-center rounded-full bg-red-500 text-white text-xs px-2 py-0.5 font-semibold">Cepat Pulang</span>';
    return '';
}

// For UI branching: if leave today, treat as locked/finished
// 🔥 CRITICAL FIX: Calculate based on FRESH database data ONLY
// This ensures we show summary if checkout exists in DB, regardless of GPS state
$isCheckedIn = $hasAttendanceTrackToday;

// ✅ CONSISTENT LOGIC: Check if check_out_time exists AND is valid
// This is the SINGLE SOURCE OF TRUTH for display logic
$isCheckedOut = false;
if ($myAttendance && isset($myAttendance['check_out_time'])) {
    $checkOutValue = $myAttendance['check_out_time'];
    // Valid if: NOT NULL, NOT empty, NOT '0000-00-00 00:00:00'
    $isCheckedOut = !empty($checkOutValue) 
                    && $checkOutValue !== '0000-00-00 00:00:00' 
                    && $checkOutValue !== null;
}

// Debug info - ALWAYS log the actual DB value
error_log("[attendance.php] ========== UI DISPLAY CALCULATION ==========");
error_log("[attendance.php] check_out_time from DB: " . ($myAttendance['check_out_time'] ?? 'NULL'));
error_log("[attendance.php] $isCheckedOut: " . ($isCheckedOut ? 'true' : 'false'));
error_log("[attendance.php] Will show: " . ($isCheckedOut ? 'SUMMARY' : ($isCheckedIn ? 'CHECKOUT FORM' : 'CHECKIN FORM')));
error_log("[attendance.php] ===============================================");

echo '<script>console.log("=== ATTENDANCE STATUS DEBUG ===");</script>';
echo '<script>console.log("myAttendance:", ' . json_encode($myAttendance) . ');</script>';
echo '<script>console.log("hasAttendanceTrackToday:", ' . ($hasAttendanceTrackToday ? 'true' : 'false') . ');</script>';
echo '<script>console.log("isCheckedIn:", ' . ($isCheckedIn ? 'true' : 'false') . ');</script>';
echo '<script>console.log("isCheckedOut:", ' . ($isCheckedOut ? 'true' : 'false') . ');</script>';
echo '<script>console.log("check_in_time:", "' . ($myAttendance['check_in_time'] ?? 'null') . '");</script>';
echo '<script>console.log("check_out_time:", "' . ($myAttendance['check_out_time'] ?? 'null') . '");</script>';
echo '<script>console.log("Will display:", "' . ($isCheckedOut ? 'SUMMARY' : ($isCheckedIn ? 'CHECKOUT FORM' : 'CHECKIN FORM')) . '");</script>';
echo '<script>console.log("status:", "' . ($myAttendance['status'] ?? 'null') . '");</script>';
echo '<script>console.log("hasLeaveToday:", ' . ($hasLeaveToday ? 'true' : 'false') . ');</script>';
echo '<script>console.log("hasAlphaToday:", ' . ($hasAlphaToday ? 'true' : 'false') . ');</script>';
echo '<script>console.log("===========================");</script>';
?>


<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Absensi - <?= htmlspecialchars($dayStr . ' ' . $monthYear) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ["Poppins", "ui-sans-serif", "system-ui"] },
          colors: { coal: "#0E0F12", ink: "#1A1B1E", card: "#F2F3F5", badge: "#0F1115", warn: "#FF5A3C" },
          boxShadow: { soft: "0 10px 30px rgba(16,18,27,0.05)" },
          borderRadius: { pill: "9999px" },
        },
      },
    };
  </script>
  <style> html { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; } </style>
  
  <!-- Responsive CSS for iPhone 11 and smaller devices -->
  <style>
    /* Base responsive adjustments */
    * {
      box-sizing: border-box;
    }
    
    /* Responsive design optimizations for iPhone 11 and smaller devices */
    @media (max-width: 414px) {
      /* Body and container adjustments with specific targeting */
      #attendance-body {
        padding: 0.5rem !important;
        display: block !important;
      }
      
      #attendance-container {
        max-width: 100% !important;
        width: 100% !important;
        padding: 1rem !important;
        border-radius: 1rem !important;
        margin: 0 !important;
      }
      
      /* Form titles and labels */
      #attendance-container h2 {
        font-size: 1.125rem !important;
        margin-bottom: 0.75rem !important;
        line-height: 1.5 !important;
      }
      
      #attendance-container .text-2xl {
        font-size: 1.125rem !important;
      }
      
      #attendance-container .text-lg {
        font-size: 1rem !important;
      }
      
      #attendance-container .text-sm {
        font-size: 0.875rem !important;
      }
      
      #attendance-container .text-xs {
        font-size: 0.75rem !important;
      }
      
      /* Form spacing adjustments */
      #attendance-container .space-y-4 > * + * {
        margin-top: 0.875rem !important;
      }
      
      #attendance-container .space-y-3 > * + * {
        margin-top: 0.625rem !important;
      }
      
      /* Form inputs */
      #attendance-container input[type="text"], 
      #attendance-container input[type="date"], 
      #attendance-container input[type="file"], 
      #attendance-container textarea, 
      #attendance-container select {
        font-size: 1rem !important;
        padding: 0.75rem 1rem !important;
        width: 100% !important;
        box-sizing: border-box !important;
      }
      
      #attendance-container textarea {
        min-height: 100px !important;
      }
      
      /* Labels */
      #attendance-container label {
        font-size: 0.875rem !important;
        margin-bottom: 0.5rem !important;
        display: block !important;
      }
      
      /* Buttons - General */
      #attendance-container button:not([onclick*="openCamera"]) {
        font-size: 1rem !important;
        padding: 0.75rem 1.25rem !important;
      }
      
      #attendance-container .px-6 {
        padding-left: 1.25rem !important;
        padding-right: 1.25rem !important;
      }
      
      #attendance-container .py-3 {
        padding-top: 0.75rem !important;
        padding-bottom: 0.75rem !important;
      }
      
      #attendance-container .px-4 {
        padding-left: 1rem !important;
        padding-right: 1rem !important;
      }
      
      #attendance-container .py-2 {
        padding-top: 0.5rem !important;
        padding-bottom: 0.5rem !important;
      }
      
      /* Card padding adjustments */
      #attendance-container .p-4 {
        padding: 1rem !important;
      }
      
      #attendance-container .p-6 {
        padding: 1rem !important;
      }
      
      /* Avatar containers */
      #attendance-container .w-20 {
        width: 4.5rem !important;
        min-width: 4.5rem !important;
      }
      
      #attendance-container .h-20 {
        height: 4.5rem !important;
      }
      
      /* Grid adjustments */
      #attendance-container .grid-cols-5 {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
      }
      
      #attendance-container .grid-cols-2 {
        grid-template-columns: repeat(1, minmax(0, 1fr)) !important;
      }
      
      #attendance-container .gap-4 {
        gap: 1rem !important;
      }
      
      #attendance-container .gap-3 {
        gap: 0.75rem !important;
      }
      
      #attendance-container .gap-2 {
        gap: 0.5rem !important;
      }
      
      /* Margins */
      #attendance-container .mb-6 {
        margin-bottom: 1.25rem !important;
      }
      
      #attendance-container .mb-4 {
        margin-bottom: 1rem !important;
      }
      
      #attendance-container .mb-3 {
        margin-bottom: 0.75rem !important;
      }
      
      #attendance-container .mb-2 {
        margin-bottom: 0.5rem !important;
      }
      
      #attendance-container .mb-1 {
        margin-bottom: 0.375rem !important;
      }
      
      #attendance-container .mt-3 {
        margin-top: 0.75rem !important;
      }
      
      #attendance-container .mt-2 {
        margin-top: 0.5rem !important;
      }
      
      /* Border radius adjustments */
      #attendance-container .rounded-2xl {
        border-radius: 1rem !important;
      }
      
      #attendance-container .rounded-xl {
        border-radius: 0.75rem !important;
      }
      
      #attendance-container .rounded-lg {
        border-radius: 0.625rem !important;
      }
      
      #attendance-container .rounded-full {
        border-radius: 9999px !important;
      }
      
      /* Tab navigation */
      #attendance-container .border-b {
        margin-bottom: 1rem !important;
      }
      
      /* Flex wrap for small screens */
      #attendance-container .flex-wrap {
        flex-wrap: wrap !important;
      }
      
      /* Preview containers */
      #attendance-container #preview_activities,
      #attendance-container #preview_checkin,
      #attendance-container #preview_checkout {
        margin-top: 0.75rem !important;
      }
      
      /* File input styling */
      #attendance-container input[type="file"] {
        font-size: 0.875rem !important;
      }
    }

    /* Additional optimization for very small screens (iPhone SE, etc.) */
    @media (max-width: 375px) {
      /* Body and container */
      #attendance-body {
        padding: 0.375rem !important;
      }
      
      #attendance-container {
        max-width: 100% !important;
        width: 100% !important;
        padding: 0.875rem !important;
      }
      
      /* Font sizes */
      #attendance-container h2 {
        font-size: 1rem !important;
      }
      
      #attendance-container .text-2xl {
        font-size: 1rem !important;
      }
      
      #attendance-container .text-lg {
        font-size: 0.9375rem !important;
      }
      
      #attendance-container .text-sm {
        font-size: 0.8125rem !important;
      }
      
      #attendance-container .text-xs {
        font-size: 0.6875rem !important;
      }
      
      /* Form inputs */
      #attendance-container input[type="text"], 
      #attendance-container input[type="date"], 
      #attendance-container input[type="file"], 
      #attendance-container textarea, 
      #attendance-container select {
        font-size: 0.9375rem !important;
        padding: 0.625rem 0.875rem !important;
      }
      
      #attendance-container textarea {
        min-height: 80px !important;
      }
      
      /* Buttons */
      #attendance-container button:not([onclick*="openCamera"]) {
        font-size: 0.9375rem !important;
        padding: 0.625rem 1rem !important;
      }
      
      /* Avatar containers */
      #attendance-container .w-20 {
        width: 3.5rem !important;
        min-width: 3.5rem !important;
      }
      
      #attendance-container .h-20 {
        height: 3.5rem !important;
      }
      
      /* Card padding */
      #attendance-container .p-4 {
        padding: 0.75rem !important;
      }
      
      #attendance-container .p-6 {
        padding: 0.875rem !important;
      }
      
      /* Spacing */
      #attendance-container .space-y-4 > * + * {
        margin-top: 0.75rem !important;
      }
      
      #attendance-container .gap-4 {
        gap: 0.75rem !important;
      }
      
      /* Grid adjustments */
      #attendance-container .grid-cols-5 {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
      }
    }
  </style>
</head>
<body class="bg-neutral-100 dark:bg-slate-900 min-h-screen font-sans flex items-center justify-center py-8" id="attendance-body">
  <div class="bg-white dark:bg-slate-800 rounded-3xl shadow p-6 w-full max-w-2xl mx-auto" id="attendance-container">
    <?php if (($user['role'] ?? '') === 'administrator'): ?>
      <div class="flex justify-end mb-4">
        <a href="dashboard.php?page=attendance-reset" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-red-600 dark:bg-red-700 text-white text-sm font-semibold hover:bg-red-700 dark:hover:bg-red-600">
          Reset Absensi
        </a>
      </div>
      <!-- Admin Manual Attendance Button -->
      <div class="mb-6">
        <button type="button" id="btnOpenManualAttendance" class="px-4 py-2 rounded-full bg-indigo-600 dark:bg-indigo-700 text-white font-semibold hover:bg-indigo-700 dark:hover:bg-indigo-600">
          Tambah Absensi Manual
        </button>
      </div>
    <?php endif; ?>
    
    <!-- Modal Manual Attendance -->
    <div id="modalManualAttendance" class="hidden fixed inset-0 z-50 bg-black/50 p-4">
      <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white dark:bg-slate-800 rounded-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
          <div class="sticky top-0 bg-white dark:bg-slate-800 border-b border-gray-200 dark:border-slate-600 p-4 rounded-t-xl">
            <div class="flex justify-between items-center">
              <h3 class="text-lg font-semibold text-indigo-900 dark:text-indigo-300">Absensi Manual</h3>
              <button type="button" id="btnCloseManualAttendance" class="text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-300 text-xl">✕</button>
            </div>
          </div>

          <form id="admin_attendance_form" method="post" enctype="multipart/form-data" class="p-4 space-y-4">
            <input type="hidden" name="tab" value="admin_manual_attendance">

            <!-- Pilih Karyawan -->
            <div>
              <label class="block text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-2">Pilih Karyawan</label>
              <select name="manual_user_id" required class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Pilih Karyawan --</option>
                <?php
                // List all users except admin
                $stmt = $pdo->query("SELECT id, full_name, username FROM users WHERE role != 'administrator' ORDER BY full_name ASC");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                  $name = htmlspecialchars($row['full_name'] ?: $row['username']);
                  echo "<option value='" . (int)$row['id'] . "'>" . $name . "</option>";
                }
                ?>
              </select>
            </div>

            <!-- Tanggal dan Status dalam satu baris -->
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-2">Tanggal</label>
                <input type="date" name="manual_attendance_date" required class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" max="<?= date('Y-m-d') ?>" />
              </div>
              <div>
                <label class="block text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-2">Status</label>
                <select name="manual_status" required class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500">
                  <option value="">-- Pilih --</option>
                  <option value="Masuk">✅ Masuk</option>
                  <option value="Izin">📝 Izin</option>
                  <option value="Sakit">🏥 Sakit</option>
                </select>
              </div>
            </div>

            <!-- Time Fields (hidden by default) -->
            <div id="timeFields" class="hidden space-y-3 p-3 bg-gray-50 dark:bg-slate-700 rounded-lg">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-1">Jam Masuk</label>
                  <input type="time" name="manual_check_in_time" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-600 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" />
                </div>
                <div>
                  <label class="block text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-1">Jam Pulang</label>
                  <input type="time" name="manual_check_out_time" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-600 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" />
                </div>
              </div>
            </div>

            <!-- Catatan -->
            <div>
              <label class="block text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-2">Catatan (opsional)</label>
              <textarea name="manual_notes" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Alasan atau catatan tambahan" rows="2"></textarea>
            </div>

            <!-- Foto Bukti -->
            <div>
              <label class="block text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-2">Foto Bukti (opsional)</label>
              <input type="file" name="manual_photo" accept="image/*" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-700 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/40" />
              <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">📷 Upload foto bukti absensi (JPG, PNG, max 5MB)</p>
              <div id="photoPreview" class="mt-2 hidden">
                <img id="previewImg" class="max-w-full h-24 object-cover rounded-lg border border-gray-300 dark:border-slate-600" alt="Preview" />
              </div>
            </div>

            <!-- Submit Buttons - Sticky di bawah -->
            <div class="sticky bottom-0 bg-white dark:bg-slate-800 border-t border-gray-200 dark:border-slate-600 pt-4 mt-6">
              <div class="flex justify-end gap-3">
                <button type="button" id="btnCancelManualAttendance" class="px-4 py-2 rounded-lg bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-300 dark:hover:bg-slate-600 font-medium">
                  Batal
                </button>
                <button type="submit" class="px-6 py-2 rounded-lg bg-indigo-600 dark:bg-indigo-700 text-white font-semibold hover:bg-indigo-700 dark:hover:bg-indigo-600 shadow-md">
                  Simpan Absensi
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
    
    <?php if ($hasLeaveToday): ?>
      <h2 class="text-lg font-semibold mb-3 text-indigo-900 dark:text-indigo-300">Status Hari Ini</h2>
      <div class="border border-indigo-200 dark:border-slate-600 rounded-2xl p-4 bg-indigo-50 dark:bg-indigo-900/20 mb-4">
        <div class="flex items-start gap-4">
          <div class="w-20 h-20 rounded-xl bg-indigo-100 dark:bg-slate-700 flex items-center justify-center overflow-hidden">
            <?php if (!empty($myAttendance['check_in_photo'])): ?>
              <img src="<?= htmlspecialchars(assetUrl($myAttendance['check_in_photo'])) ?>" class="w-full h-full object-cover" alt="Bukti" />
            <?php else: ?>
              <span class="text-xs text-indigo-900 dark:text-indigo-400 font-medium">Bukti</span>
            <?php endif; ?>
          </div>
          <div class="flex-1">
            <div class="text-sm text-indigo-700 dark:text-indigo-400">Status</div>
            <div class="text-lg font-bold text-indigo-900 dark:text-indigo-300"><?= htmlspecialchars($myAttendance['status'] ?? '-') ?></div>
            <div class="text-sm mt-2 text-indigo-800 dark:text-indigo-400">Keterangan: <?= htmlspecialchars($myAttendance['notes'] ?? '-') ?></div>
          </div>
        </div>
      </div>
    <?php else: ?>
      <!-- Tab Navigation -->
      <div class="flex border-b border-gray-200 dark:border-slate-600 mb-6">
        <a href="dashboard.php?page=absence&tab=attendance" class="py-2 px-4 text-sm font-medium <?= $activeTab === 'attendance' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-300' ?>">
          Attendance Form
        </a>
        <?php if (!$canAccessLeaveTabs): ?>
          <span class="py-2 px-4 text-sm font-medium text-gray-400 dark:text-slate-500 cursor-not-allowed" title="Menunggu approval untuk permintaan sebelumnya">
            Permission Form (Pending)
          </span>
          <span class="py-2 px-4 text-sm font-medium text-gray-400 dark:text-slate-500 cursor-not-allowed" title="Menunggu approval untuk permintaan sebelumnya">
            Request Sick Leave (Pending)
          </span>
        <?php elseif ($hasLeaveToday): ?>
          <span class="py-2 px-4 text-sm font-medium text-gray-400 dark:text-slate-500 cursor-not-allowed" title="Sedang dalam masa cuti/izin hari ini">
            Permission Form (Disabled)
          </span>
          <span class="py-2 px-4 text-sm font-medium text-gray-400 dark:text-slate-500 cursor-not-allowed" title="Sedang dalam masa cuti/izin hari ini">
            Request Sick Leave (Disabled)
          </span>
        <?php else: ?>
          <a href="dashboard.php?page=absence&tab=permission" class="py-2 px-4 text-sm font-medium <?= $activeTab === 'permission' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-300' ?>">
            Permission Form
          </a>
          <a href="dashboard.php?page=absence&tab=sick_leave" class="py-2 px-4 text-sm font-medium <?= $activeTab === 'sick_leave' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-300' ?>">
            Request Sick Leave
          </a>
        <?php endif; ?>
      </div>
    
    <?php if ($hasPendingLeaveRequest): ?>
    <div class="mb-4 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg">
      <div class="flex items-start gap-3">
        <div class="flex-shrink-0">
          <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
          </svg>
        </div>
        <div>
          <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-400">Menunggu Persetujuan</h3>
          <p class="text-sm text-amber-700 dark:text-amber-300">Anda memiliki permintaan izin/sakit yang sedang menunggu persetujuan admin. Tidak dapat mengajukan permintaan baru hingga permintaan sebelumnya diproses.</p>
        </div>
      </div>
    </div>
    <?php endif; ?>
    
    <?php if ($activeTab === 'attendance'): ?>
      <?php if (!$isCheckedIn): ?>
        <!-- Check-in Form -->
        <h2 class="text-lg font-semibold mb-3 text-indigo-900 dark:text-indigo-300">Absensi Masuk</h2>
        <form method="post" enctype="multipart/form-data" class="space-y-4">
          <input type="hidden" name="tab" value="attendance">
          <div>
            <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Plan Hari Ini</label>
            <input type="text" name="today_plan" required class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Rencana pekerjaan hari ini" />
          </div>
          <div>
            <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Foto Absen Masuk</label>
            <div class="flex gap-2 flex-wrap">
              <button type="button" onclick="openCamera('check_in')" class="px-6 py-3 rounded-full bg-indigo-600 dark:bg-indigo-700 text-white font-semibold hover:bg-indigo-700 dark:hover:bg-indigo-600 transition-colors duration-200">📸 Ambil Foto Sekarang</button>
            </div>
            <input type="file" name="check_in_photo" id="check_in_photo" accept="image/*" required onchange="renderSinglePreview(this, 'preview_checkin')" style="display: none;" />
            <div id="preview_checkin" class="mt-2"></div>
          </div>
          <div class="flex justify-end">
            <button type="submit" class="px-4 py-2 rounded-full bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Submit Absen Masuk</button>
          </div>
        </form>
      <?php elseif (!$isCheckedOut): ?>
        <!-- Activity and Check-out Form -->
        <h2 class="text-lg font-semibold mb-3 text-indigo-900 dark:text-indigo-300">Activity Hari Ini & Absen Pulang</h2>
        <form method="post" enctype="multipart/form-data" class="space-y-4">
          <input type="hidden" name="tab" value="attendance">
          <div>
            <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Apa Saja yang Telah Dikerjakan Hari Ini</label>
            <textarea name="today_activities" required class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Deskripsi aktivitas hari ini"></textarea>
          </div>
          <div>
            <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Foto Activity (min 1, max 5)</label>
            <input type="file" name="activity_photos[]" id="activity_photos" accept="image/*" multiple class="block w-full text-sm text-indigo-700 dark:text-white dark:bg-slate-700 dark:border-slate-600 border border-indigo-300 rounded-lg px-3 py-2 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-700 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/40" />
            <div id="preview_activities" class="mt-2 grid grid-cols-5 gap-2"></div>
          </div>
          <div>
            <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Foto Absen Pulang</label>
            <div class="flex gap-2 flex-wrap">
              <button type="button" onclick="openCamera('check_out')" class="px-6 py-3 rounded-full bg-indigo-600 dark:bg-indigo-700 text-white font-semibold hover:bg-indigo-700 dark:hover:bg-indigo-600 transition-colors duration-200">📷 Ambil Foto Sekarang</button>
            </div>
            <input type="file" name="check_out_photo" id="check_out_photo" accept="image/*" onchange="renderSinglePreview(this, 'preview_checkout')" style="display: none;" />
            <div id="preview_checkout" class="mt-2"></div>
            
            <p class="text-xs text-red-600 dark:text-red-400 mt-1" id="checkout_photo_error" style="display:none;">
              ⚠️ Foto absen pulang wajib diambil sebelum submit
            </p>
          </div>
          <div class="flex justify-end">
            <button type="submit" id="submit_checkout_btn" class="px-4 py-2 rounded-full bg-indigo-600 dark:bg-indigo-700 text-white font-semibold hover:bg-indigo-700 dark:hover:bg-indigo-600">Submit & Selesai</button>
          </div>
        </form>
      <?php else: ?>
        <!-- Summary -->
        <div class="flex items-center justify-between mb-6">
          <div>
            <div class="bg-indigo-900 dark:bg-indigo-700 text-white px-3 py-1 rounded-full text-xs font-medium inline-block">
              <?= htmlspecialchars($currentUserName) ?> <span class="opacity-70">• <?= htmlspecialchars(roleLabel($currentUserRole)) ?></span>
            </div>
            <div class="mt-3 flex items-center gap-3">
              <div class="bg-indigo-900 dark:bg-indigo-700 text-white rounded-lg px-3 py-2 text-2xl font-bold"><?= htmlspecialchars($dayStr) ?></div>
              <div class="text-lg font-semibold text-indigo-900 dark:text-indigo-300"><?= htmlspecialchars($monthYear) ?></div>
            </div>
          </div>
        </div>
        <div class="border border-indigo-200 dark:border-slate-600 rounded-2xl p-4 bg-indigo-50 dark:bg-indigo-900/20">
          <div class="flex gap-4 items-center">
            <div class="flex-none space-y-4">
              <div class="w-20 h-20 rounded-xl bg-indigo-100 dark:bg-slate-700 flex items-center justify-center text-indigo-900 dark:text-indigo-400 text-center text-sm font-medium overflow-hidden">
                <?php if (!empty($myAttendance['check_in_photo'])): ?>
                  <img src="<?= htmlspecialchars(assetUrl($myAttendance['check_in_photo'])) ?>" class="w-full h-full object-cover" alt="Absen Masuk" />
                <?php else: ?>
                  Absen<br>Masuk
                <?php endif; ?>
              </div>
              <div class="w-20 h-20 rounded-xl bg-indigo-100 dark:bg-slate-700 flex items-center justify-center text-indigo-900 dark:text-indigo-400 text-center text-sm font-medium overflow-hidden">
                <?php if (!empty($myAttendance['check_out_photo'])): ?>
                  <img src="<?= htmlspecialchars(assetUrl($myAttendance['check_out_photo'])) ?>" class="w-full h-full object-cover" alt="Absen Pulang" />
                <?php else: ?>
                  Absen<br>Pulang
                <?php endif; ?>
              </div>
            </div>
            <div class="flex-1 space-y-4">
              <div>
                <div class="text-sm text-indigo-700 dark:text-indigo-400">Jam Masuk</div>
                <div class="flex items-center gap-2">
                  <span class="text-lg font-bold text-indigo-900 dark:text-indigo-300"><?= htmlspecialchars(timeOnly($myAttendance['check_in_time'])) ?></span>
                  <?= checkinStatusPill($myAttendance) ?>
                </div>
                <div class="text-sm mt-1 text-indigo-800 dark:text-indigo-400">Plan Hari Ini: <?= htmlspecialchars($myAttendance['today_plan'] ?? '-') ?></div>
              </div>
              <div>
                <div class="text-sm text-indigo-700 dark:text-indigo-400">Aktivitas Hari Ini</div>
                <div class="text-sm text-indigo-800 dark:text-indigo-400"><?= htmlspecialchars($myAttendance['notes'] ?? '-') ?></div>
              </div>
              <div>
                <div class="text-sm text-indigo-700 dark:text-indigo-400">Jam Pulang</div>
                <div class="flex items-center gap-2">
                  <span class="text-lg font-bold text-indigo-900 dark:text-indigo-300"><?= htmlspecialchars(timeOnly($myAttendance['check_out_time'])) ?></span>
                  <?= checkoutStatusPill($myAttendance, $WORK_END_TIME, $OVERTIME_THRESHOLD) ?>
                </div>
              </div>
            </div>
            <div class="flex-none h-full flex items-center">
              <div class="flex flex-col gap-2 justify-center">
                <?php if (!empty($myActivities)): ?>
                  <?php foreach ($myActivities as $act): ?>
                    <img src="<?= htmlspecialchars(assetUrl($act['photo_path'])) ?>" class="w-20 h-20 object-cover rounded-xl" alt="Activity" />
                  <?php endforeach; ?>
                <?php else: ?>
                  <div class="w-20 h-20 rounded-xl bg-indigo-100 dark:bg-slate-700 flex items-center justify-center text-indigo-900 dark:text-indigo-400 text-sm font-medium">Kegiatan</div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    
    <?php elseif ($activeTab === 'permission'): ?>
      <!-- Permission Form -->
      <h2 class="text-lg font-semibold mb-3 text-indigo-900 dark:text-indigo-300">Permission Form</h2>
      <form method="post" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="tab" value="permission">
        <div>
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Alasan Izin</label>
          <textarea name="permission_reason" required class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Jelaskan alasan izin Anda"></textarea>
        </div>
        <div>
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-2">Jenis Pengajuan Izin</label>
          <div class="flex gap-4 mb-3">
            <label class="flex items-center">
              <input type="radio" name="permission_type" value="single" checked class="mr-2 text-indigo-600 focus:ring-indigo-500">
              <span class="text-sm text-slate-700 dark:text-slate-300">1 Hari (Hari Ini)</span>
            </label>
            <label class="flex items-center">
              <input type="radio" name="permission_type" value="range" class="mr-2 text-indigo-600 focus:ring-indigo-500">
              <span class="text-sm text-slate-700 dark:text-slate-300">Rentang Tanggal</span>
            </label>
          </div>
        </div>
        <div id="permission_single_date_container">
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Tanggal Izin</label>
          <input type="date" name="permission_single_date" id="permission_single_date" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" />
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih tanggal izin yang diinginkan.</p>
        </div>
        <div id="permission_range_container" style="display: none;">
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Rentang Tanggal</label>
          <input type="text" id="permission_date_range" placeholder="Pilih rentang tanggal" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" readonly />
          <input type="hidden" name="permission_start_date" id="permission_start_date" />
          <input type="hidden" name="permission_end_date" id="permission_end_date" />
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih dua tanggal (mulai dan selesai).</p>
        </div>
        <div>
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Bukti Izin</label>
          <input type="file" name="permission_proof" id="permission_proof" accept="image/*" required class="block w-full text-sm text-indigo-700 dark:text-white dark:bg-slate-700 dark:border-slate-600 border border-indigo-300 rounded-lg px-3 py-2 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-700 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/40" />
          <div id="preview_permission" class="mt-2"></div>
        </div>
        <div class="flex justify-end">
          <button type="submit" class="px-4 py-2 rounded-full bg-indigo-600 dark:bg-indigo-700 text-white font-semibold hover:bg-indigo-700 dark:hover:bg-indigo-600">Submit Permohonan Izin</button>
        </div>
      </form>
    
    <?php elseif ($activeTab === 'sick_leave'): ?>
      <!-- Sick Leave Form -->
      <h2 class="text-lg font-semibold mb-3 text-indigo-900 dark:text-indigo-300">Request Sick Leave</h2>
      
      <?php if (!empty($recentAlphaDays)): ?>
      <div class="mb-4 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg">
        <h3 class="text-sm font-medium text-amber-800 dark:text-amber-400 mb-2">💡 Hari-hari Alpha yang Bisa Diajukan Sakit:</h3>
        <div class="text-sm text-amber-700 dark:text-amber-300">
          <?php foreach ($recentAlphaDays as $alphaDay): ?>
            <span class="inline-block bg-amber-100 dark:bg-amber-900/30 px-2 py-1 rounded mr-2 mb-1"><?= date('d M Y', strtotime($alphaDay)) ?></span>
          <?php endforeach; ?>
        </div>
        <p class="text-xs text-amber-600 dark:text-amber-400 mt-2">
          Anda bisa mengajukan izin sakit untuk tanggal-tanggal di atas (maksimal <?= $GRACE_PERIOD_DAYS ?> hari yang lalu).
        </p>
      </div>
      <?php endif; ?>
      
      <form method="post" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="tab" value="sick_leave">
        <div>
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Jenis Sakit</label>
          <input type="text" name="sick_illness" required class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Jelaskan jenis sakit yang diderita" />
        </div>
        <div>
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-2">Jenis Pengajuan Sakit</label>
          <div class="flex gap-4 mb-3">
            <label class="flex items-center">
              <input type="radio" name="sick_type" value="single" checked class="mr-2 text-indigo-600 focus:ring-indigo-500">
              <span class="text-sm text-slate-700 dark:text-slate-300">1 Hari</span>
            </label>
            <label class="flex items-center">
              <input type="radio" name="sick_type" value="range" class="mr-2 text-indigo-600 focus:ring-indigo-500">
              <span class="text-sm text-slate-700 dark:text-slate-300">Rentang Tanggal</span>
            </label>
          </div>
        </div>
        <div id="sick_single_date_container">
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Tanggal Sakit</label>
          <input type="date" name="sick_single_date" id="sick_single_date" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" />
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Pilih tanggal sakit. Anda bisa pilih tanggal masa lalu (maksimal <?= $GRACE_PERIOD_DAYS ?> hari) untuk izin sakit retrospektif.
          </p>
        </div>
        <div id="sick_range_container" style="display: none;">
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Rentang Tanggal Sakit</label>
          <input type="text" id="sick_date_range" placeholder="Pilih rentang tanggal sakit" class="w-full border border-indigo-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded-lg px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500" readonly />
          <input type="hidden" name="sick_start_date" id="sick_start_date" />
          <input type="hidden" name="sick_end_date" id="sick_end_date" />
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Anda bisa pilih tanggal masa lalu (maksimal <?= $GRACE_PERIOD_DAYS ?> hari) untuk izin sakit retrospektif.
            Hanya hari-hari dengan status Alpha yang bisa diubah menjadi Sakit.
          </p>
        </div>
        <div>
          <label class="block text-sm text-indigo-700 dark:text-indigo-400 mb-1">Bukti Sakit</label>
          <input type="file" name="sick_proof" id="sick_proof" accept="image/*" required class="block w-full text-sm text-indigo-700 dark:text-white dark:bg-slate-700 dark:border-slate-600 border border-indigo-300 rounded-lg px-3 py-2 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-700 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/40" />
          <div id="preview_sick" class="mt-2"></div>
        </div>
        <div class="flex justify-end">
          <button type="submit" class="px-4 py-2 rounded-full bg-indigo-600 dark:bg-indigo-700 text-white font-semibold hover:bg-indigo-700 dark:hover:bg-indigo-600">Submit Permohonan Sakit</button>
        </div>
      </form>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($errors): ?>
    <div class="mt-3 p-2 rounded-lg bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-800 text-sm whitespace-pre-line"><?= htmlspecialchars(implode("\n", $errors)) ?></div>
    <?php endif; ?>
    <?php if ($messages): ?>
    <div class="mt-3 p-2 rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800 text-sm whitespace-pre-line"><?= htmlspecialchars(implode("\n", $messages)) ?></div>
    <?php endif; ?>
  </div>

  <!-- Instagram Story Style Camera Modal -->
  <div id="cameraModal" class="hidden fixed inset-0 bg-black z-50" style="flex-direction: column;">
    <!-- Top Header - Minimal like Instagram -->
    <div class="absolute top-0 left-0 right-0 z-10 bg-gradient-to-b from-black/60 to-transparent p-4">
      <div class="flex justify-between items-center text-white">
        <h3 class="text-lg font-semibold">📸 Ambil Foto</h3>
        <button onclick="closeCamera()" class="text-white hover:text-red-400 transition-colors">
          <i class="fas fa-times text-2xl"></i>
        </button>
      </div>
    </div>
    
    <!-- GPS Location Info - Top overlay -->
    <div id="locationInfo" class="absolute top-16 left-4 right-4 z-10 bg-black/50 text-white px-3 py-2 rounded-lg text-sm backdrop-blur-sm">
      <div class="flex items-center">
        <i class="fas fa-map-marker-alt mr-2 text-green-400"></i>
        <span>Mendapatkan lokasi GPS...</span>
      </div>
    </div>
    
    <!-- Full Screen Video Container -->
    <div class="flex-1 relative overflow-hidden">
      <video id="video" class="absolute inset-0 w-full h-full object-cover" autoplay playsinline muted></video>
      
      <!-- Center Focus Grid Overlay -->
      <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
        <!-- Grid lines like camera -->
        <div class="absolute inset-0 opacity-30">
          <!-- Horizontal lines -->
          <div class="absolute w-full border-t border-white" style="top: 33.33%"></div>
          <div class="absolute w-full border-t border-white" style="top: 66.66%"></div>
          <!-- Vertical lines -->
          <div class="absolute h-full border-l border-white" style="left: 33.33%"></div>
          <div class="absolute h-full border-l border-white" style="left: 66.66%"></div>
        </div>
        
        <!-- Center focus area -->
        <div class="w-64 h-64 border-2 border-white border-opacity-70 rounded-lg bg-white/5 backdrop-blur-sm flex items-center justify-center">
          <div class="text-white text-center">
            <i class="fas fa-camera text-3xl mb-2 opacity-70"></i>
            <p class="text-sm opacity-70">Focus Area</p>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Bottom Controls - Instagram Style -->
    <div class="absolute bottom-0 left-0 right-0 z-10 bg-gradient-to-t from-black/80 to-transparent p-6">
      <div class="flex items-center justify-center space-x-8">
        <!-- Switch Camera Button -->
        <button onclick="switchCamera()" class="bg-white/20 backdrop-blur-sm hover:bg-white/30 text-white p-4 rounded-full transition-all duration-200 transform hover:scale-105">
          <i class="fas fa-sync-alt text-xl"></i>
        </button>
        
        <!-- Main Capture Button - Instagram style -->
        <div class="relative">
          <button 
            onclick="console.log('Capture button onclick triggered'); capturePhoto();" 
            onmousedown="console.log('Capture button mousedown');"
            id="captureBtn" 
            class="bg-white hover:bg-gray-100 w-24 h-24 rounded-full flex items-center justify-center transition-all duration-200 transform hover:scale-105 shadow-xl border-4 border-white/50"
            style="pointer-events: auto !important; cursor: pointer !important; z-index: 1000001 !important;">
            <div class="w-20 h-20 bg-white border-4 border-gray-300 rounded-full flex items-center justify-center">
              <span style="font-size: 2rem;">📷</span>
            </div>
          </button>
          <!-- Pulse animation -->
          <div class="absolute inset-0 bg-white rounded-full animate-ping opacity-20 pointer-events-none"></div>
        </div>
        
        <!-- Close Camera Button -->
        <button onclick="closeCamera()" class="bg-red-500/80 backdrop-blur-sm hover:bg-red-600 text-white p-4 rounded-full transition-all duration-200 transform hover:scale-105">
          <i class="fas fa-times text-xl"></i>
        </button>
      </div>
      
      <!-- Instructions -->
      <div class="text-center mt-4">
        <p class="text-white text-lg font-medium">Tekan tombol putih besar untuk mengambil foto</p>
        <p class="text-white/70 text-sm mt-1">Pastikan wajah terlihat jelas dalam frame</p>
      </div>
    </div>
    
    <!-- Additional CSS for full immersion -->
    <style>
      /* Camera button styling with icon - completely replace button text */
      button[onclick*="openCamera('check_in')"],
      button[onclick*="openCamera('check_out')"] {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0.5rem !important;
        font-size: 0 !important; /* Completely hide original text */
        color: transparent !important; /* Make text invisible */
        overflow: hidden !important;
      }
      
      button[onclick*="openCamera('check_in')"]::before,
      button[onclick*="openCamera('check_out')"]::before {
        content: "📷 Ambil Foto Sekarang" !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        line-height: 1.5 !important;
        white-space: nowrap !important;
        color: white !important; /* Ensure text is white */
        display: inline-block !important;
      }
      
      /* Responsive button text for mobile */
      @media (max-width: 414px) {
        button[onclick*="openCamera('check_in')"],
        button[onclick*="openCamera('check_out')"] {
          padding: 0.875rem 1.5rem !important;
        }
        
        button[onclick*="openCamera('check_in')"]::before,
        button[onclick*="openCamera('check_out')"]::before {
          font-size: 1rem !important;
        }
      }
      
      @media (max-width: 375px) {
        button[onclick*="openCamera('check_in')"],
        button[onclick*="openCamera('check_out')"] {
          padding: 0.75rem 1.25rem !important;
        }
        
        button[onclick*="openCamera('check_in')"]::before,
        button[onclick*="openCamera('check_out')"]::before {
          font-size: 0.9375rem !important;
        }
      }
      
      #cameraModal {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 999999 !important;
        background: black !important;
      }
      
      #cameraModal.active {
        display: flex !important;
        flex-direction: column !important;
      }
      
      #cameraModal video {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        /* Fix mobile camera invert/flip issue */
        transform: none !important;
        -webkit-transform: none !important;
      }
      
      /* Specific fix for mobile front camera that might flip */
      #cameraModal video.front-camera {
        transform: scaleX(-1) !important;
        -webkit-transform: scaleX(-1) !important;
      }
      
      /* Ensure back camera (environment) is never flipped */
      #cameraModal video.back-camera {
        transform: none !important;
        -webkit-transform: none !important;
      }
      
      #cameraModal .absolute.bottom-0 {
        z-index: 1000000 !important;
        pointer-events: auto !important;
      }
      
      #cameraModal button {
        pointer-events: auto !important;
        cursor: pointer !important;
        touch-action: manipulation !important;
        -webkit-tap-highlight-color: transparent !important;
      }
      
      #captureBtn {
        pointer-events: auto !important;
        cursor: pointer !important;
        touch-action: manipulation !important;
        z-index: 1000001 !important;
        position: relative !important;
        -webkit-tap-highlight-color: transparent !important;
      }
      
      /* Hide all other UI when camera is active */
      body.camera-active .sidebar,
      body.camera-active nav,
      body.camera-active header,
      body.camera-active .md\\:ml-64 > *:not(#cameraModal) {
        display: none !important;
      }
      
      body.camera-active {
        overflow: hidden !important;
        position: fixed !important;
        width: 100% !important;
        height: 100% !important;
      }
    </style>
  </div>

  <script>
  let currentType = '';
  let stream = null;
  let currentLocation = null;

  // Validate location against geofence zones (frontend check)
  async function validateLocationBeforeCapture(location) {
    if (!location || !location.latitude || !location.longitude) {
      return {
        is_valid: false,
        distance_meters: 0,
        allowed_radius: 0,
        zone_name: 'Lokasi tidak tersedia',
        error: 'GPS location not available'
      };
    }
    
    try {
      console.log('[Geofence] Fetching geofence zones...');
      const url = '/Artha-Solusi-Aditama-web/src/action/tracking-get-geofences-standalone.php';
      console.log('[Geofence] URL:', url);
      
      const response = await fetch(url);
      console.log('[Geofence] Response status:', response.status, response.statusText);
      console.log('[Geofence] Response ok:', response.ok);
      
      if (!response.ok) {
        const errorText = await response.text();
        console.error('[Geofence] Server error response:', errorText);
        throw new Error('Failed to fetch geofences: ' + response.status);
      }
      
      const data = await response.json();
      console.log('[Geofence] Data received:', data);
      
      if (!data.success || !data.zones || data.zones.length === 0) {
        console.warn('[Geofence] No active zones found');
        return {
          is_valid: false,
          distance_meters: 0,
          allowed_radius: 0,
          zone_name: 'Tidak ada lokasi aktif',
          error: 'No active geofence zones'
        };
      }
      
      console.log('[Geofence] Found', data.zones.length, 'active zones');
      
      // Check distance to each active zone
      let closestZone = null;
      let closestDistance = Infinity;
      let isInsideAnyZone = false;
      
      for (const zone of data.zones) {
        if (!zone.is_active) continue;
        
        const distance = calculateDistance(
          location.latitude,
          location.longitude,
          zone.latitude,
          zone.longitude
        );
        
        console.log('[Geofence] Distance to', zone.name + ':', distance.toFixed(2), 'meters (radius:', zone.radius_meters + 'm)');
        
        if (distance < closestDistance) {
          closestDistance = distance;
          closestZone = zone;
        }
        
        // Check if inside radius (with accuracy tolerance)
        const effectiveRadius = zone.radius_meters + (location.accuracy > 20 ? Math.min(location.accuracy * 0.5, 30) : 0);
        if (distance <= effectiveRadius) {
          isInsideAnyZone = true;
          break;
        }
      }
      
      console.log('[Geofence] Validation result:');
      console.log('[Geofence] - Is valid:', isInsideAnyZone);
      console.log('[Geofence] - Closest zone:', closestZone ? closestZone.name : 'none');
      console.log('[Geofence] - Distance:', closestDistance.toFixed(2), 'meters');
      
      return {
        is_valid: isInsideAnyZone,
        distance_meters: closestDistance,
        allowed_radius: closestZone ? closestZone.radius_meters : 0,
        zone_name: closestZone ? closestZone.name : 'Tidak ada lokasi terdekat',
        matched_zone: closestZone
      };
      
    } catch (error) {
      console.error('[Geofence] ========================================');
      console.error('[Geofence] VALIDATION ERROR');
      console.error('[Geofence] Error:', error);
      console.error('[Geofence] Error message:', error.message);
      console.error('[Geofence] Error stack:', error.stack);
      console.error('[Geofence] ========================================');
      
      // On error, allow check-in (fail-open for better UX)
      return {
        is_valid: true,
        distance_meters: 0,
        allowed_radius: 0,
        zone_name: 'Validasi gagal (diizinkan)',
        error: error.message
      };
    }
  }
  
  // Haversine formula for distance calculation
  function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371000; // Earth radius in meters
    const φ1 = lat1 * Math.PI / 180;
    const φ2 = lat2 * Math.PI / 180;
    const Δφ = (lat2 - lat1) * Math.PI / 180;
    const Δλ = (lon2 - lon1) * Math.PI / 180;
    
    const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
              Math.cos(φ1) * Math.cos(φ2) *
              Math.sin(Δλ/2) * Math.sin(Δλ/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    
    return R * c; // Distance in meters
  }

  // Get GPS location first
  async function getCurrentLocation() {
    return new Promise((resolve, reject) => {
      if (!navigator.geolocation) {
        reject(new Error('Geolocation tidak didukung browser ini'));
        return;
      }

      const options = {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 60000
      };

      navigator.geolocation.getCurrentPosition(
        (position) => {
          const location = {
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            accuracy: position.coords.accuracy,
            timestamp: new Date().toISOString()
          };
          resolve(location);
        },
        (error) => {
          let message = 'Error mendapatkan lokasi: ';
          switch (error.code) {
            case error.PERMISSION_DENIED:
              message += 'Akses lokasi ditolak. Mohon izinkan akses lokasi di browser.';
              break;
            case error.POSITION_UNAVAILABLE:
              message += 'Informasi lokasi tidak tersedia.';
              break;
            case error.TIMEOUT:
              message += 'Timeout mendapatkan lokasi.';
              break;
            default:
              message += error.message;
              break;
          }
          reject(new Error(message));
        },
        options
      );
    });
  }

  async function openCamera(type) {
    console.log('=== OPEN CAMERA START ===');
    console.log('Opening camera for type:', type);
    currentType = type;
    
    // Show camera modal immediately for better UX
    const modal = document.getElementById('cameraModal');
    const video = document.getElementById('video');
    
    console.log('Modal element:', modal);
    console.log('Video element:', video);
    
    if (!modal) {
      console.error('Camera modal not found!');
      alert('Error: Camera modal tidak ditemukan');
      return;
    }
    
    console.log('Showing camera modal...');
    modal.classList.remove('hidden');
    modal.classList.add('active');
    modal.style.display = 'flex';
    modal.style.flexDirection = 'column';
    
    // Add body class for full immersion
    document.body.classList.add('camera-active');
    console.log('Body classes:', document.body.className);
    
    // Lock body scroll
    document.body.style.overflow = 'hidden';
    
    // Ensure video element is ready
    if (!video) {
      console.error('Video element not found!');
      alert('Error: Video element tidak ditemukan');
      closeCamera();
      return;
    }

    try {
      console.log('Requesting camera access...');
      // Request camera first
      const constraints = {
        video: {
          width: { ideal: 1280 },
          height: { ideal: 720 },
          facingMode: 'environment', // Use back camera on mobile
          aspectRatio: { ideal: 16/9 }
        }
      };
      
      console.log('Camera constraints:', constraints);
      stream = await navigator.mediaDevices.getUserMedia(constraints);
      video.srcObject = stream;
      console.log('Camera access successful, stream:', stream);
      
      // Add appropriate CSS class based on camera facing mode
      video.classList.remove('front-camera', 'back-camera');
      video.classList.add('back-camera'); // Default to back camera (environment)
      console.log('Added back-camera class to prevent invert');
      console.log('Video CSS classes:', video.className);
      
      // Check if mobile device
      const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
      console.log('Is mobile device:', isMobile);
      console.log('Camera facing mode:', 'environment (back camera)');
      
      // Wait for video to load
      await new Promise((resolve) => {
        video.onloadedmetadata = () => {
          console.log('Video metadata loaded, dimensions:', video.videoWidth, 'x', video.videoHeight);
          resolve();
        };
      });
      
      // Try to get location in background (non-blocking)
      try {
        console.log('Getting location...');
        showLocationLoading(true);
        currentLocation = await getCurrentLocation();
        console.log('Location obtained:', currentLocation);
        showLocationLoading(false);
        
        // VALIDATE LOCATION AGAINST GEOFENCE
        const locationValid = await validateLocationBeforeCapture(currentLocation);
        if (!locationValid.is_valid) {
          // LOCATION INVALID - Disable capture button and show warning
          const captureBtn = document.getElementById('captureBtn');
          if (captureBtn) {
            captureBtn.disabled = true;
            captureBtn.classList.add('opacity-50', 'cursor-not-allowed');
            captureBtn.title = 'Lokasi di luar radius yang diizinkan';
          }
          
          // Show error message
          const locationInfo = document.getElementById('locationInfo');
          if (locationInfo) {
            locationInfo.innerHTML = `
              <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <div class="font-bold mb-2">❌ Lokasi Di Luar Radius!</div>
                <div class="text-sm">
                  📍 Lokasi terdekat: <strong>${locationValid.zone_name}</strong><br>
                  📏 Jarak Anda: <strong>${Math.round(locationValid.distance_meters)}m</strong><br>
                  ✅ Radius maksimal: <strong>${locationValid.allowed_radius}m</strong><br><br>
                  <strong>Anda tidak dapat absen dari lokasi ini.</strong><br>
                  Silakan pindah ke area yang diizinkan atau hubungi admin.
                </div>
              </div>
            `;
          }
          
          console.error('❌ Location validation failed:', locationValid);
        } else {
          // LOCATION VALID - Enable capture
          console.log('✅ Location valid in zone:', locationValid.zone_name);
          updateLocationDisplay();
        }
        
      } catch (locationError) {
        console.warn('Location failed:', locationError.message);
        showLocationLoading(false);
        // Continue without location - user can still take photo
        currentLocation = null;
        updateLocationDisplay();
      }
      
      console.log('=== OPEN CAMERA COMPLETE ===');

    } catch (cameraError) {
      console.error('Camera error:', cameraError);
      // Camera failed - close modal and show error
      closeCamera();
      alert('Error mengakses kamera: ' + cameraError.message + '\n\nPastikan:\n1. Browser mengizinkan akses kamera\n2. Kamera tidak digunakan aplikasi lain\n3. Gunakan HTTPS atau localhost');
    }
  }

  function showLocationLoading(show) {
    const existing = document.getElementById('locationLoadingModal');
    if (existing) {
      existing.remove();
    }
    
    if (!show) return;
    
    const modal = document.createElement('div');
    modal.id = 'locationLoadingModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50';
    modal.innerHTML = `
      <div class="bg-white rounded-lg p-6 text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
        <p class="text-gray-700">Mendapatkan lokasi GPS...</p>
        <p class="text-sm text-gray-500 mt-2">Pastikan GPS dan lokasi browser aktif</p>
      </div>
    `;
    document.body.appendChild(modal);
    
    // Auto hide after 10 seconds
    setTimeout(() => {
      showLocationLoading(false);
    }, 10000);
  }

  function updateLocationDisplay() {
    const locationInfo = document.getElementById('locationInfo');
    if (locationInfo) {
      if (currentLocation) {
        locationInfo.innerHTML = `
          <div class="text-sm text-green-600 mb-2">
            <i class="fas fa-map-marker-alt mr-1"></i>
            Lokasi: ${currentLocation.latitude.toFixed(6)}, ${currentLocation.longitude.toFixed(6)}
            <br>
            <i class="fas fa-crosshairs mr-1"></i>
            Akurasi: ${Math.round(currentLocation.accuracy)}m
          </div>
        `;
      } else {
        locationInfo.innerHTML = `
          <div class="text-sm text-orange-600 mb-2">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            Lokasi tidak tersedia (foto tetap bisa diambil)
          </div>
        `;
      }
    }
  }

  function closeCamera() {
    const modal = document.getElementById('cameraModal');
    modal.classList.add('hidden');
    modal.classList.remove('active');
    modal.style.display = 'none';
    
    // Remove body class
    document.body.classList.remove('camera-active');
    
    // Unlock body scroll
    document.body.style.overflow = '';
    
    if (stream) {
      stream.getTracks().forEach(track => track.stop());
      stream = null;
    }
  }

  // Switch camera (front/back)
  let currentFacingMode = 'environment';
  async function switchCamera() {
    const video = document.getElementById('video');
    currentFacingMode = currentFacingMode === 'environment' ? 'user' : 'environment';
    
    console.log('Switching camera to:', currentFacingMode);
    
    // Stop current stream
    if (stream) {
      stream.getTracks().forEach(track => track.stop());
    }
    
    try {
      // Start new stream with different camera
      const constraints = {
        video: {
          width: { ideal: 1280 },
          height: { ideal: 720 },
          facingMode: currentFacingMode,
          aspectRatio: { ideal: 16/9 }
        }
      };
      
      stream = await navigator.mediaDevices.getUserMedia(constraints);
      video.srcObject = stream;
      
      // Update CSS class based on camera facing mode
      video.classList.remove('front-camera', 'back-camera');
      if (currentFacingMode === 'user') {
        video.classList.add('front-camera');
        console.log('Added front-camera class (will flip horizontally)');
        console.log('Front camera: Video will appear mirrored in preview but captured photo will be correct');
      } else {
        video.classList.add('back-camera');
        console.log('Added back-camera class (normal orientation)');
        console.log('Back camera: Video and photo will have normal orientation');
      }
      console.log('Updated video CSS classes:', video.className);
      
    } catch (err) {
      console.error('Error switching camera:', err);
      // If switching fails, try without facingMode constraint
      try {
        stream = await navigator.mediaDevices.getUserMedia({ video: true });
        video.srcObject = stream;
        video.classList.remove('front-camera', 'back-camera');
        video.classList.add('back-camera'); // Default to normal orientation
      } catch (fallbackErr) {
        console.error('Fallback camera error:', fallbackErr);
        video.classList.remove('front-camera', 'back-camera');
        video.classList.add('back-camera'); // Default to normal orientation
        alert('Gagal mengganti kamera: ' + fallbackErr.message);
      }
    }
  }

  function capturePhoto() {
    console.log('Capture photo clicked, currentType:', currentType);
    
    const video = document.getElementById('video');
    if (!video || !video.videoWidth || !video.videoHeight) {
      console.error('Video not ready:', video);
      alert('Video belum siap. Tunggu sebentar dan coba lagi.');
      return;
    }
    
    console.log('Video dimensions:', video.videoWidth, 'x', video.videoHeight);
    
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    
    const ctx = canvas.getContext('2d');
    
    // Check if we need to flip the captured image (for front camera)
    const isFrontCamera = video.classList.contains('front-camera');
    console.log('Is front camera:', isFrontCamera);
    
    if (isFrontCamera) {
      // Flip horizontally for front camera to get natural photo
      ctx.translate(canvas.width, 0);
      ctx.scale(-1, 1);
      ctx.drawImage(video, 0, 0);
      ctx.setTransform(1, 0, 0, 1, 0, 0); // Reset transform
      console.log('Photo captured with horizontal flip for front camera');
    } else {
      // Normal capture for back camera
      ctx.drawImage(video, 0, 0);
      console.log('Photo captured normally for back camera');
    }
    
    console.log('Photo captured, converting to blob...');
    
    canvas.toBlob(blob => {
      if (!blob) {
        console.error('Failed to create blob');
        alert('Gagal mengambil foto. Coba lagi.');
        return;
      }
      
      console.log('Blob created, size:', blob.size);
      
      const file = new File([blob], `${currentType}_photo_${Date.now()}.jpg`, { type: 'image/jpeg' });
      const dt = new DataTransfer();
      dt.items.add(file);
      
      // Store location data in hidden fields
      if (currentLocation) {
        console.log('Saving location data:', currentLocation);
        const latField = document.getElementById(`${currentType}_latitude`);
        const lngField = document.getElementById(`${currentType}_longitude`);
        const accField = document.getElementById(`${currentType}_accuracy`);
        
        if (latField) latField.value = currentLocation.latitude;
        if (lngField) lngField.value = currentLocation.longitude;
        if (accField) accField.value = currentLocation.accuracy;
      } else {
        console.warn('No location data available');
      }
      
      // Set file to appropriate input
      if (currentType === 'check_in') {
        const input = document.getElementById('check_in_photo');
        if (input) {
          input.files = dt.files;
          renderSinglePreview(input, 'preview_checkin');
          console.log('Photo set for check_in');
        }
      } else if (currentType === 'check_out') {
        const input = document.getElementById('check_out_photo');
        if (input) {
          input.files = dt.files;
          renderSinglePreview(input, 'preview_checkout');
          console.log('Photo set for check_out');
        }
      }
      
      console.log('Closing camera...');
      closeCamera();
      
    }, 'image/jpeg', 0.8); // 80% quality for smaller file size
  }

  function renderSinglePreview(input, containerId) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    if (input.files && input.files[0]) {
      const img = document.createElement('img');
      img.className = 'w-40 h-40 object-cover rounded-xl shadow-md';
      const reader = new FileReader();
      reader.onload = e => img.src = e.target.result;
      reader.readAsDataURL(input.files[0]);
      container.appendChild(img);
    }
  }

  // Simple form validation - NO EXCESSIVE LOGGING
  // ✅ DIRECT EXECUTION - No DOMContentLoaded needed (already loaded via PHP include)
  (function() {
    const checkoutForm = document.querySelector('textarea[name="today_activities"]')?.closest('form');
    
    if (!checkoutForm) {
      console.error('❌ Checkout form not found!');
      return;
    }
    
    console.log('✅ Checkout form found:', checkoutForm);
    console.log('Form action:', checkoutForm.action);
    console.log('Form method:', checkoutForm.method);
    
    // Also listen to submit button click to debug
    const submitBtn = checkoutForm.querySelector('button[type="submit"]');
    if (submitBtn) {
      submitBtn.addEventListener('click', function(e) {
        console.log('🖱️ SUBMIT BUTTON CLICKED');
        console.log('Button type:', this.type);
        console.log('Form validity:', checkoutForm.checkValidity());
      });
    }
    
    checkoutForm.addEventListener('submit', function(e) {
      console.log('🚀 FORM SUBMIT EVENT TRIGGERED');
      
      // Get form data
      const activityText = this.querySelector('textarea[name="today_activities"]')?.value.trim();
      const activityPhotos = this.querySelector('input[name="activity_photos[]"]')?.files;
      const checkoutPhoto = this.querySelector('input[name="check_out_photo"]')?.files;
      
      console.log('📝 Form data:', {
        activityText: activityText ? 'OK' : 'EMPTY',
        activityPhotos: activityPhotos?.length || 0,
        checkoutPhoto: checkoutPhoto?.length || 0
      });
      
      // Validate with improved error highlighting
      const errors = [];
      let firstErrorField = null;
      
      if (!activityText) {
        errors.push('❌ Deskripsi aktivitas wajib diisi');
        const field = this.querySelector('textarea[name="today_activities"]');
        if (field) {
          field.classList.add('border-red-500', 'bg-red-50');
          if (!firstErrorField) firstErrorField = field;
        }
      }
      
      if (!activityPhotos || activityPhotos.length === 0) {
        errors.push('❌ Minimal 1 foto aktivitas wajib diupload');
        const field = this.querySelector('input[name="activity_photos[]"]');
        if (field && field.parentElement) {
          field.parentElement.classList.add('border', 'border-red-500', 'rounded', 'p-2', 'bg-red-50');
          if (!firstErrorField) firstErrorField = field;
        }
      }
      
      if (!checkoutPhoto || checkoutPhoto.length === 0) {
        errors.push('❌ Foto absen pulang wajib diambil\n   Klik tombol "📷 Ambil Foto Sekarang" terlebih dahulu');
        const field = this.querySelector('#preview_checkout');
        if (field) {
          field.classList.add('border', 'border-red-500', 'rounded', 'p-2', 'bg-red-50');
          field.innerHTML = '<p class="text-red-600 text-sm p-2">⚠️ Foto absen pulang belum diambil!</p>';
          if (!firstErrorField) firstErrorField = field;
        }
      }
      
      // Show errors if any
      if (errors.length > 0) {
        e.preventDefault();
        console.error('❌ VALIDATION FAILED:', errors);
        
        // Scroll to first error
        if (firstErrorField) {
          firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        
        // Show detailed alert with line breaks
        alert('⚠️ FORM TIDAK LENGKAP!\n\nSilakan lengkapi hal berikut:\n\n' + errors.join('\n\n') + '\n\n💡 Pastikan semua data sudah diisi dengan benar sebelum submit.');
        return false;
      }
      
      // Clear all error highlights on successful validation
      this.querySelectorAll('.border-red-500, .bg-red-50').forEach(el => {
        el.classList.remove('border-red-500', 'bg-red-50');
      });
      
      // ===== 🛑 STOP GPS TRACKING BEFORE FORM SUBMISSION =====
      console.log('✅ Validation passed!');
      console.log('🛑 Attempting to stop GPS tracking...');
      
      // Check if LocationTracker exists
      if (window.locationTracker) {
        try {
          console.log('📍 LocationTracker found, stopping tracking...');
          window.locationTracker.stopTracking();
          console.log('✅ GPS tracking stopped successfully');
        } catch (error) {
          console.error('❌ Error stopping GPS tracking:', error);
          // Continue with form submission even if tracking stop fails
        }
      } else {
        console.warn('⚠️ LocationTracker not found - GPS may still be running');
      }
      
      // Show loading state
      const submitBtn = this.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '⏳ Menyimpan...';
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
      }
      
      console.log('📤 Submitting checkout form...');
      
      console.log('✅ Form validation passed, submitting to server...');
      
      // Log form data before submission
      const formData = new FormData(this);
      console.log('📤 FORM DATA BEING SUBMITTED:');
      for (let [key, value] of formData.entries()) {
        if (value instanceof File) {
          console.log(`  ${key}: [File] ${value.name} (${value.size} bytes)`);
        } else {
          console.log(`  ${key}: ${value}`);
        }
      }
    });
    
    console.log('✅ Validation listener attached successfully');
  })();

  // Permission date picker toggle
  const permTypeRadios = document.querySelectorAll('input[name="permission_type"]');
  const permSingleContainer = document.getElementById('permission_single_date_container');
  const permRangeContainer = document.getElementById('permission_range_container');
  const permSingleDate = document.getElementById('permission_single_date');
  const permRangeEl = document.getElementById('permission_date_range');
  const permStartEl = document.getElementById('permission_start_date');
  const permEndEl = document.getElementById('permission_end_date');

  // Set default single date to today
  if (permSingleDate) {
    const today = new Date().toISOString().slice(0, 10);
    permSingleDate.value = today;
  }

  permTypeRadios.forEach(radio => {
    radio.addEventListener('change', function() {
      if (this.value === 'single') {
        permSingleContainer.style.display = 'block';
        permRangeContainer.style.display = 'none';
        // Clear range values
        if (permRangeEl) permRangeEl.value = '';
        if (permStartEl) permStartEl.value = '';
        if (permEndEl) permEndEl.value = '';
      } else {
        permSingleContainer.style.display = 'none';
        permRangeContainer.style.display = 'block';
        // Clear single date value
        if (permSingleDate) permSingleDate.value = '';
      }
    });
  });

  // Permission date range picker (hotel-style)
  if (permRangeEl && window.flatpickr) {
    flatpickr(permRangeEl, {
      mode: 'range',
      dateFormat: 'Y-m-d',
      allowInput: false,
      onChange: (selectedDates) => {
        if (selectedDates.length === 1) {
          const d = selectedDates[0];
          const v = d.toISOString().slice(0,10);
          permStartEl.value = v;
          permEndEl.value = v;
        } else if (selectedDates.length === 2) {
          const s = selectedDates[0].toISOString().slice(0,10);
          const e = selectedDates[1].toISOString().slice(0,10);
          permStartEl.value = s;
          permEndEl.value = e;
        }
      },
    });
  }

  // Sick leave date picker toggle
  const sickTypeRadios = document.querySelectorAll('input[name="sick_type"]');
  const sickSingleContainer = document.getElementById('sick_single_date_container');
  const sickRangeContainer = document.getElementById('sick_range_container');
  const sickSingleDate = document.getElementById('sick_single_date');
  const sickRangeEl = document.getElementById('sick_date_range');
  const sickStartEl = document.getElementById('sick_start_date');
  const sickEndEl = document.getElementById('sick_end_date');

  // Set default single date to today
  if (sickSingleDate) {
    const today = new Date().toISOString().slice(0, 10);
    sickSingleDate.value = today;
  }

  sickTypeRadios.forEach(radio => {
    radio.addEventListener('change', function() {
      if (this.value === 'single') {
        sickSingleContainer.style.display = 'block';
        sickRangeContainer.style.display = 'none';
        // Clear range values
        if (sickRangeEl) sickRangeEl.value = '';
        if (sickStartEl) sickStartEl.value = '';
        if (sickEndEl) sickEndEl.value = '';
      } else {
        sickSingleContainer.style.display = 'none';
        sickRangeContainer.style.display = 'block';
        // Clear single date value
        if (sickSingleDate) sickSingleDate.value = '';
      }
    });
  });

  // Sick leave date range picker (allow retrospective dates)
  if (sickRangeEl && window.flatpickr) {
    const gracePeriodDays = <?= $GRACE_PERIOD_DAYS ?>;
    const minDate = new Date();
    minDate.setDate(minDate.getDate() - gracePeriodDays);
    
    flatpickr(sickRangeEl, {
      mode: 'range',
      dateFormat: 'Y-m-d',
      allowInput: false,
      minDate: minDate,
      maxDate: 'today',
      onChange: (selectedDates) => {
        if (selectedDates.length === 1) {
          const d = selectedDates[0];
          const v = d.toISOString().slice(0,10);
          sickStartEl.value = v;
          sickEndEl.value = v;
        } else if (selectedDates.length === 2) {
          const s = selectedDates[0].toISOString().slice(0,10);
          const e = selectedDates[1].toISOString().slice(0,10);
          sickStartEl.value = s;
          sickEndEl.value = e;
        }
      },
    });
  }  // Add preview for permission and sick leave forms
  document.getElementById('permission_proof')?.addEventListener('change', function() {
    renderSinglePreview(this, 'preview_permission');
  });

  document.getElementById('sick_proof')?.addEventListener('change', function() {
    renderSinglePreview(this, 'preview_sick');
  });

  // Preview for manual attendance photo
  document.querySelector('input[name="manual_photo"]')?.addEventListener('change', function() {
    const preview = document.getElementById('photoPreview');
    const img = document.getElementById('previewImg');
    if (this.files && this.files[0]) {
      const reader = new FileReader();
      reader.onload = function(e) {
        img.src = e.target.result;
        preview.classList.remove('hidden');
      };
      reader.readAsDataURL(this.files[0]);
    } else {
      preview.classList.add('hidden');
    }
  });

  const actInput = document.getElementById('activity_photos');
  if (actInput) {
    actInput.addEventListener('change', () => {
      const preview = document.getElementById('preview_activities');
      preview.innerHTML = '';
      if (actInput.files.length > 5) {
        alert('Maksimal 5 foto.');
        actInput.value = '';
        return;
      }
      Array.from(actInput.files).forEach(file => {
        const img = document.createElement('img');
        img.className = 'w-full h-20 object-cover rounded-xl shadow-md';
        const reader = new FileReader();
        reader.onload = e => img.src = e.target.result;
        reader.readAsDataURL(file);
        preview.appendChild(img);
      });
    });
  }

  // Admin manual attendance script
  <?php if (($user['role'] ?? '') === 'administrator'): ?>
  // Modal handling
  const modalManual = document.getElementById('modalManualAttendance');
  const btnOpenManual = document.getElementById('btnOpenManualAttendance');
  const btnCloseManual = document.getElementById('btnCloseManualAttendance');
  const btnCancelManual = document.getElementById('btnCancelManualAttendance');
  const statusSelect = document.querySelector('select[name="manual_status"]');
  const timeFields = document.getElementById('timeFields');
  
  if (btnOpenManual && modalManual) {
    btnOpenManual.addEventListener('click', () => {
      modalManual.classList.remove('hidden');
    });
  }
  
  if (btnCloseManual && modalManual) {
    btnCloseManual.addEventListener('click', () => {
      modalManual.classList.add('hidden');
    });
  }
  
  if (btnCancelManual && modalManual) {
    btnCancelManual.addEventListener('click', () => {
      modalManual.classList.add('hidden');
    });
  }
  
  // Close modal when clicking outside
  if (modalManual) {
    modalManual.addEventListener('click', (e) => {
      if (e.target === modalManual) {
        modalManual.classList.add('hidden');
      }
    });
  }
  
  // Show/hide time fields based on status
  if (statusSelect && timeFields) {
    statusSelect.addEventListener('change', () => {
      if (statusSelect.value === 'Masuk') {
        timeFields.classList.remove('hidden');
      } else {
        timeFields.classList.add('hidden');
      }
    });
  }
  
  const adminFormEl = document.getElementById('admin_attendance_form');
  if (adminFormEl) {
    adminFormEl.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      fetch('<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>', {
        method: 'POST',
        body: formData,
      })
      .then(response => response.text())
      .then(html => {
        adminFormEl.reset();
        modalManual.classList.add('hidden');
        timeFields.classList.add('hidden');
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const message = doc.querySelector('.message');
        if (message) {
          const msgEl = document.createElement('div');
          msgEl.className = 'mb-4 p-4 rounded-lg ' + (message.classList.contains('bg-red-100') ? 'bg-red-50 text-red-700 border-red-200' : 'bg-green-50 text-green-700 border-green-200') + ' text-sm whitespace-pre-line';
          msgEl.textContent = message.textContent;
          const container = document.querySelector('.container') || document.body;
          container.insertBefore(msgEl, container.firstChild);
          
          // Auto remove message after 5 seconds
          setTimeout(() => {
            if (msgEl.parentNode) {
              msgEl.parentNode.removeChild(msgEl);
            }
          }, 5000);
        }
      })
      .catch(err => console.error(err));
    });
  }
  <?php endif; ?>
  
  </script>

  <!-- Include Location Tracker Script -->
  <script src="/Artha-Solusi-Aditama-web/public/assets/js/location-tracker.js"></script>
  
  <!-- GPS LOCATION TRACKING INTEGRATION (Must be AFTER location-tracker.js is loaded) -->
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    console.log('[Attendance] Page loaded, checking GPS tracking status...');
    console.log('[Attendance] window.locationTracker exists:', typeof window.locationTracker !== 'undefined');
    
    <?php if ($hasAttendanceTrackToday && !$isCheckedOut): ?>
    // Start tracking after check-in
    const attendanceId = <?= $myAttendance['id'] ?? 'null' ?>;
    console.log('[Attendance] Has attendance today, checking if should start tracking...');
    console.log('[Attendance] Attendance ID:', attendanceId);
    console.log('[Attendance] Is checked out:', <?= $isCheckedOut ? 'true' : 'false' ?>);
    
    if (attendanceId && typeof window.locationTracker !== 'undefined') {
      console.log('[Attendance] ✅ All conditions met, starting GPS tracking...');
      
      // Start tracking with a delay to ensure everything is loaded
      setTimeout(function() {
        console.log('[Attendance] Calling locationTracker.startTracking(' + attendanceId + ')...');
        
        window.locationTracker.startTracking(attendanceId)
          .then(function(success) {
            console.log('[Attendance] startTracking promise resolved, success:', success);
            if (success) {
              console.log('[Attendance] ✅ GPS tracking started successfully');
              
              // Show visual indicator that tracking is active
              const trackingBadge = document.createElement('div');
              trackingBadge.id = 'tracking-status-badge';
              trackingBadge.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-4 py-2 rounded-full shadow-lg flex items-center gap-2 text-sm z-50';
              trackingBadge.innerHTML = '<span class="inline-block w-2 h-2 bg-white rounded-full animate-pulse"></span> GPS Tracking Aktif';
              document.body.appendChild(trackingBadge);
            } else {
              console.warn('[Attendance] ⚠️ GPS tracking could not be started (returned false)');
            }
          })
          .catch(function(error) {
            console.error('[Attendance] ❌ GPS tracking error:', error);
            console.error('[Attendance] Error details:', error.message, error.stack);
          });
      }, 1500);
    } else {
      console.warn('[Attendance] ⚠️ Cannot start tracking:');
      console.warn('[Attendance]   - Attendance ID:', attendanceId);
      console.warn('[Attendance]   - locationTracker available:', typeof window.locationTracker !== 'undefined');
    }
    <?php else: ?>
    console.log('[Attendance] Not starting tracking:');
    console.log('[Attendance]   - Has attendance today:', <?= $hasAttendanceTrackToday ? 'true' : 'false' ?>);
    console.log('[Attendance]   - Is checked out:', <?= $isCheckedOut ? 'true' : 'false' ?>);
    <?php endif; ?>

    <?php if ($isCheckedOut): ?>
    // Stop tracking after check-out (with delay to ensure locationTracker is loaded)
    console.log('[Attendance] User has checked out, will stop tracking...');
    
    setTimeout(function() {
      if (typeof window.locationTracker !== 'undefined' && window.locationTracker.isTracking) {
        console.log('[Attendance] Calling locationTracker.stopTracking()...');
        
        window.locationTracker.stopTracking()
          .then(function() {
            console.log('[Attendance] ✅ GPS tracking stopped successfully');
            
            // Remove tracking badge if exists
            const badge = document.getElementById('tracking-status-badge');
            if (badge) {
              badge.remove();
            }
            
            // Show success message
            console.log('[Attendance] ✅ Check-out complete, tracking stopped, summary displayed');
          })
          .catch(function(error) {
            console.error('[Attendance] ❌ Stop tracking error:', error);
          });
      } else {
        console.log('[Attendance] Tracking not active or locationTracker not available');
      }
    }, 2000);
    <?php endif; ?>
  });
  </script>
</body>