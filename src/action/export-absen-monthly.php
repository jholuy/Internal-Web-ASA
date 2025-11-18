<?php
@date_default_timezone_set('Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) { die('Anda belum login.'); }

// Roles allowed to export monthly
$stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$me) die('User tidak ditemukan.');
$roleStr = strtolower(trim($me['role'] ?? ''));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);
// Only admin can export monthly attendance data
if (!$isAdmin) {
    die('Anda tidak memiliki akses untuk export data absensi.');
}

// Expect month=YYYY-MM
$month = trim($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = date('Y-m'); }
$start = $month.'-01';
$end = date('Y-m-t', strtotime($start));

// Parse month and year for header
$monthNames = [
    1=>'JANUARI',2=>'FEBRUARI',3=>'MARET',4=>'APRIL',5=>'MEI',6=>'JUNI',
    7=>'JULI',8=>'AGUSTUS',9=>'SEPTEMBER',10=>'OKTOBER',11=>'NOVEMBER',12=>'DESEMBER'
];
$monthNum = (int)date('n', strtotime($start));
$year = date('Y', strtotime($start));
$monthName = $monthNames[$monthNum];

require __DIR__ . '/../../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Borders;

function assetAbsolutePath($rel) {
  if (!$rel) return null;
  $rel = ltrim($rel, '/\\');
  if (strpos($rel, 'public/') === 0) { $rel = substr($rel, strlen('public/')); }
  $basePublic = realpath(dirname(__DIR__, 2) . '/public');
  if (!$basePublic) return null;
  $full = $basePublic . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);
  return file_exists($full) ? $full : null;
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Rekap Absensi');

// Header utama
$sheet->mergeCells('A1:R1');
$sheet->setCellValue('A1', 'REKAPAN ABSENSI ' . $monthName . ' - PERIODE ' . $year);
$sheet->getStyle('A1')->applyFromArray([
    'font' => ['bold' => true, 'size' => 16],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
]);
$sheet->getRowDimension(1)->setRowHeight(30);

// Header kolom (baris 3)
$headers = [
    'TANGGAL',
    'USERNAME',
    'STATUS',
    'JAM MASUK',
    'JAM PULANG',
    'PLAN HARI INI',
    'YANG DIKERJAKAN HARI INI',
    'ALASAN IZIN',
    'ALASAN IZIN SAKIT',
    'FOTO ABSENSI MASUK',
    'FOTO ABSENSI PULANG',
    'FOTO ACTIVITY 1',
    'FOTO ACTIVITY 2',
    'FOTO ACTIVITY 3',
    'FOTO ACTIVITY 4',
    'FOTO ACTIVITY 5',
    'FOTO BUKTI IZIN',
    'FOTO BUKTI IZIN SAKIT'
];

$col = 'A';
foreach ($headers as $header) {
    $sheet->setCellValue($col . '3', $header);
    $sheet->getStyle($col . '3')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => [
            'allBorders' => ['borderStyle' => Border::BORDER_THIN]
        ]
    ]);
    $col++;
}
$sheet->getRowDimension(3)->setRowHeight(25);

// Query untuk mendapatkan semua user aktif
$userStmt = $pdo->prepare("SELECT id, username, full_name FROM users WHERE role != 'administrator' ORDER BY username");
$userStmt->execute();
$users = $userStmt->fetchAll(PDO::FETCH_ASSOC);

// Query untuk mendapatkan data absensi bulan ini
$attendanceStmt = $pdo->prepare("
    SELECT a.*, u.username, u.full_name
    FROM attendances a
    JOIN users u ON a.user_id = u.id
    WHERE a.attendance_date BETWEEN ? AND ?
    ORDER BY a.attendance_date, u.username
");
$attendanceStmt->execute([$start, $end]);
$attendances = $attendanceStmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil foto activity untuk setiap attendance
foreach ($attendances as &$att) {
    $stmtAct = $pdo->prepare("SELECT photo_path FROM attendance_activities WHERE attendance_id = ? ORDER BY created_at ASC LIMIT 5");
    $stmtAct->execute([$att['id']]);
    $att['activity_photos'] = $stmtAct->fetchAll(PDO::FETCH_COLUMN);
}
unset($att);

// Query untuk mendapatkan data leave requests bulan ini
$leaveStmt = $pdo->prepare("
    SELECT lr.*, u.username, u.full_name
    FROM leave_requests lr
    JOIN users u ON lr.user_id = u.id
    WHERE lr.status = 'approved'
    AND NOT (lr.end_date < ? OR lr.start_date > ?)
    ORDER BY lr.start_date, u.username
");
$leaveStmt->execute([$start, $end]);
$leaves = $leaveStmt->fetchAll(PDO::FETCH_ASSOC);

// Organize data by date and user
$attendanceData = [];
foreach ($attendances as $att) {
    $date = $att['attendance_date'];
    $username = $att['username'];
    if (!isset($attendanceData[$date])) {
        $attendanceData[$date] = [];
    }
    $attendanceData[$date][$username] = $att;
}

$leaveData = [];
foreach ($leaves as $leave) {
    $startDate = strtotime($leave['start_date']);
    $endDate = strtotime($leave['end_date']);
    for ($date = $startDate; $date <= $endDate; $date = strtotime('+1 day', $date)) {
        $dateStr = date('Y-m-d', $date);
        $username = $leave['username'];
        if (!isset($leaveData[$dateStr])) {
            $leaveData[$dateStr] = [];
        }
        $leaveData[$dateStr][$username] = $leave;
    }
}

// Generate data untuk setiap tanggal
$currentRow = 4;
$daysInMonth = (int)date('t', strtotime($start));

for ($day = 1; $day <= $daysInMonth; $day++) {
    $currentDate = sprintf('%s-%02d', $month, $day);
    $isWeekend = in_array(date('N', strtotime($currentDate)), [6, 7]); // 6=Saturday, 7=Sunday

    foreach ($users as $user) {
        $username = $user['username'];
        $hasAttendance = isset($attendanceData[$currentDate][$username]);
        $hasLeave = isset($leaveData[$currentDate][$username]);
        $attendance = $hasAttendance ? $attendanceData[$currentDate][$username] : null;
        $leave = $hasLeave ? $leaveData[$currentDate][$username] : null;

        // Skip weekends if no attendance and no leave
        if ($isWeekend && !$hasAttendance && !$hasLeave) {
            continue;
        }

        // Tanggal
        $sheet->setCellValue('A' . $currentRow, date('d/m/Y', strtotime($currentDate)));
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Username
        $sheet->setCellValue('B' . $currentRow, $username);
        $sheet->getStyle('B' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Status
        $status = '';
        if ($hasLeave) {
            $status = $leave['type'] === 'permission' ? 'IZIN' : 'SAKIT';
        } elseif ($hasAttendance) {
            $status = strtoupper($attendance['status'] ?? 'HADIR');
        } elseif (!$isWeekend) {
            $status = 'ALPHA';
        } else {
            $status = '-';
        }
        $sheet->setCellValue('C' . $currentRow, $status);
        $sheet->getStyle('C' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Jam Masuk
        $checkInTime = '';
        if ($hasAttendance && !empty($attendance['check_in_time'])) {
            $checkInTime = date('H:i', strtotime($attendance['check_in_time']));
        }
        $sheet->setCellValue('D' . $currentRow, $checkInTime);
        $sheet->getStyle('D' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Jam Pulang
        $checkOutTime = '';
        if ($hasAttendance && !empty($attendance['check_out_time'])) {
            $checkOutTime = date('H:i', strtotime($attendance['check_out_time']));
        }
        $sheet->setCellValue('E' . $currentRow, $checkOutTime);
        $sheet->getStyle('E' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Plan Hari Ini
        $plan = $hasAttendance ? ($attendance['today_plan'] ?? '') : '';
        $sheet->setCellValue('F' . $currentRow, $plan);
        $sheet->getStyle('F' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Yang Dikerjakan Hari Ini
        $notes = $hasAttendance ? ($attendance['notes'] ?? '') : '';
        $sheet->setCellValue('G' . $currentRow, $notes);
        $sheet->getStyle('G' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Alasan Izin
        $izinReason = '';
        if ($hasLeave && $leave['type'] === 'permission') {
            $izinReason = $leave['reason'] ?? '';
        }
        $sheet->setCellValue('H' . $currentRow, $izinReason);
        $sheet->getStyle('H' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Alasan Izin Sakit
        $sakitReason = '';
        if ($hasLeave && $leave['type'] === 'sick') {
            $sakitReason = $leave['reason'] ?? '';
        }
        $sheet->setCellValue('I' . $currentRow, $sakitReason);
        $sheet->getStyle('I' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Foto Absensi Masuk
        if ($hasAttendance && !empty($attendance['check_in_photo'])) {
            $photoPath = assetAbsolutePath($attendance['check_in_photo']);
            if ($photoPath && file_exists($photoPath)) {
                try {
                    $drawing = new Drawing();
                    $drawing->setName('Foto Masuk');
                    $drawing->setPath($photoPath);
                    $drawing->setCoordinates('J' . $currentRow);
                    $drawing->setHeight(60);
                    $drawing->setOffsetX(5);
                    $drawing->setOffsetY(5);
                    $drawing->setWorksheet($sheet);
                } catch (Exception $e) {
                    error_log('Error loading check-in photo: ' . $e->getMessage());
                }
            }
        }
        $sheet->getStyle('J' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Foto Absensi Pulang
        if ($hasAttendance && !empty($attendance['check_out_photo'])) {
            $photoPath = assetAbsolutePath($attendance['check_out_photo']);
            if ($photoPath && file_exists($photoPath)) {
                try {
                    $drawing = new Drawing();
                    $drawing->setName('Foto Pulang');
                    $drawing->setPath($photoPath);
                    $drawing->setCoordinates('K' . $currentRow);
                    $drawing->setHeight(60);
                    $drawing->setOffsetX(5);
                    $drawing->setOffsetY(5);
                    $drawing->setWorksheet($sheet);
                } catch (Exception $e) {
                    error_log('Error loading check-out photo: ' . $e->getMessage());
                }
            }
        }
        $sheet->getStyle('K' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Foto Activity 1-5
        $activityCols = ['L', 'M', 'N', 'O', 'P'];
        for ($i = 0; $i < 5; $i++) {
            $col = $activityCols[$i];
            if ($hasAttendance && !empty($attendance['activity_photos'][$i])) {
                $photoPath = assetAbsolutePath($attendance['activity_photos'][$i]);
                if ($photoPath && file_exists($photoPath)) {
                    try {
                        $drawing = new Drawing();
                        $drawing->setName('Activity ' . ($i + 1));
                        $drawing->setPath($photoPath);
                        $drawing->setCoordinates($col . $currentRow);
                        $drawing->setHeight(60);
                        $drawing->setOffsetX(5);
                        $drawing->setOffsetY(5);
                        $drawing->setWorksheet($sheet);
                    } catch (Exception $e) {
                        error_log('Error loading activity photo ' . ($i + 1) . ': ' . $e->getMessage());
                    }
                }
            }
            $sheet->getStyle($col . $currentRow)->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
        }

        // Foto Bukti Izin
        if ($hasLeave && $leave['type'] === 'permission' && !empty($leave['proof_path'])) {
            $photoPath = assetAbsolutePath($leave['proof_path']);
            if ($photoPath && file_exists($photoPath)) {
                try {
                    $drawing = new Drawing();
                    $drawing->setName('Bukti Izin');
                    $drawing->setPath($photoPath);
                    $drawing->setCoordinates('Q' . $currentRow);
                    $drawing->setHeight(60);
                    $drawing->setOffsetX(5);
                    $drawing->setOffsetY(5);
                    $drawing->setWorksheet($sheet);
                } catch (Exception $e) {
                    // Handle error silently
                    error_log('Error loading izin photo: ' . $e->getMessage());
                }
            }
        }
        $sheet->getStyle('Q' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        // Foto Bukti Izin Sakit
        if ($hasLeave && $leave['type'] === 'sick' && !empty($leave['proof_path'])) {
            $photoPath = assetAbsolutePath($leave['proof_path']);
            if ($photoPath && file_exists($photoPath)) {
                try {
                    $drawing = new Drawing();
                    $drawing->setName('Bukti Sakit');
                    $drawing->setPath($photoPath);
                    $drawing->setCoordinates('R' . $currentRow);
                    $drawing->setHeight(60);
                    $drawing->setOffsetX(5);
                    $drawing->setOffsetY(5);
                    $drawing->setWorksheet($sheet);
                } catch (Exception $e) {
                    // Handle error silently
                    error_log('Error loading sakit photo: ' . $e->getMessage());
                }
            }
        }
        $sheet->getStyle('R' . $currentRow)->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ]);

        $sheet->getRowDimension($currentRow)->setRowHeight(70);
        $currentRow++;
    }
}

// Set column widths - auto size untuk text, fixed untuk foto
$sheet->getColumnDimension('A')->setAutoSize(true); // Tanggal
$sheet->getColumnDimension('B')->setAutoSize(true); // Username
$sheet->getColumnDimension('C')->setAutoSize(true); // Status
$sheet->getColumnDimension('D')->setAutoSize(true); // Jam Masuk
$sheet->getColumnDimension('E')->setAutoSize(true); // Jam Pulang
$sheet->getColumnDimension('F')->setAutoSize(true); // Plan Hari Ini
$sheet->getColumnDimension('G')->setAutoSize(true); // Yang Dikerjakan
$sheet->getColumnDimension('H')->setAutoSize(true); // Alasan Izin
$sheet->getColumnDimension('I')->setAutoSize(true); // Alasan Sakit

// Set width for photo columns
$photoCols = ['J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R'];
foreach ($photoCols as $col) {
    $sheet->getColumnDimension($col)->setWidth(15);
}

$filename = 'Rekap_Absensi_' . $monthName . '_' . $year . '_' . date('Ymd_His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
