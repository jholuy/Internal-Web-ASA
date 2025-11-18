<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once '../config/database.php';

// Cek login dan role
if (!isset($_SESSION['user_id'])) {
    die("Anda belum login.");
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) die("User tidak ditemukan.");

$allowed_roles = ['administrator', 'technician_manager'];
if (!in_array($user['role'], $allowed_roles)) {
    die("Akses ditolak.");
}

// Load PhpSpreadsheet
require __DIR__ . '/../../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

// Fungsi untuk mendapatkan path foto yang sudah diperbaiki
function getPhotoPath($filepath) {
    if (empty($filepath)) return null;
    // Hilangkan awalan slash
    $filepath = ltrim($filepath, '/\\');
    // Jika diawali public/, hilangkan
    if (strpos($filepath, 'public/') === 0) {
        $filepath = substr($filepath, strlen('public/'));
    }
    // $filepath sekarang "assets/upload/Attendance/1/Absen Masuk & Pulang/..."
    // Gabung dengan base public folder
    $basePublic = realpath(dirname(__DIR__, 2) . '/public');
    if (!$basePublic) {
        error_log("Base public folder tidak ditemukan");
        return null;
    }
    $fullPath = $basePublic . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filepath);
    if (file_exists($fullPath)) return $fullPath;
    error_log("File tidak ditemukan: " . $fullPath);
    return null;
}

// Ambil data attendance
$search = trim($_GET['search'] ?? '');
$selectedDate = isset($_GET['date']) && $_GET['date'] ? $_GET['date'] : date('Y-m-d');

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name, u.role, u.id as user_id
        FROM attendances a 
        JOIN users u ON a.user_id = u.id 
        WHERE u.full_name LIKE ?
        ORDER BY a.attendance_date DESC
    ");
    $stmt->execute(['%' . $search . '%']);
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name, u.role, u.id as user_id
        FROM attendances a 
        JOIN users u ON a.user_id = u.id 
        WHERE a.attendance_date = ?
        ORDER BY a.check_in_time ASC
    ");
    $stmt->execute([$selectedDate]);
}

$attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil foto activity untuk setiap attendance (maksimal 5 foto)
foreach ($attendances as &$att) {
    $stmtAct = $pdo->prepare("SELECT photo_path FROM attendance_activities WHERE attendance_id = ? LIMIT 5");
    $stmtAct->execute([$att['id']]);
    $att['activity_photos'] = $stmtAct->fetchAll(PDO::FETCH_COLUMN);
}
unset($att);

// Buat spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Data Absen");

// Header
$headers = [
    "No", "Nama", "Role", "Tanggal", "Jam Masuk", "Jam Pulang", "Status", "Plan", "Catatan",
    "Foto Masuk", "Foto Pulang",
    // Activity photo headers
    "Foto Activity 1", "Foto Activity 2", "Foto Activity 3", "Foto Activity 4", "Foto Activity 5"
];
$sheet->fromArray($headers, null, 'A1');

// Style header
$headerStyle = [
    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => '4F81BD']],
    'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
];
$sheet->getStyle('A1:P1')->applyFromArray($headerStyle);

// Isi data
$row = 2;
foreach ($attendances as $index => $a) {
    $sheet->setCellValue('A'.$row, $index+1);
    $sheet->setCellValue('B'.$row, $a['full_name']);
    $sheet->setCellValue('C'.$row, ucfirst($a['role']));
    $sheet->setCellValue('D'.$row, $a['attendance_date']);
    $sheet->setCellValue('E'.$row, $a['check_in_time'] ? date('H:i', strtotime($a['check_in_time'])) : '-');
    $sheet->setCellValue('F'.$row, $a['check_out_time'] ? date('H:i', strtotime($a['check_out_time'])) : '-');
    $sheet->setCellValue('G'.$row, $a['status']);
    $sheet->setCellValue('H'.$row, $a['today_plan']);
    $sheet->setCellValue('I'.$row, $a['notes']);

    // Atur alignment untuk kolom teks
    $sheet->getStyle('A'.$row.':I'.$row)->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);

    // Proses foto masuk
    if (!empty($a['check_in_photo'])) {
        $fotoPath = getPhotoPath($a['check_in_photo']);
        if ($fotoPath) {
            try {
                $drawing = new Drawing();
                $drawing->setName('Check In Photo');
                $drawing->setDescription('Foto Masuk');
                $drawing->setPath($fotoPath);
                $drawing->setCoordinates('J'.$row);
                $drawing->setHeight(80);
                $drawing->setOffsetX(10);
                $drawing->setOffsetY(10);
                $drawing->setWorksheet($sheet);
                
                $sheet->getStyle('J'.$row)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
            } catch (Exception $e) {
                error_log("Error foto masuk: " . $e->getMessage());
                $sheet->setCellValue('J'.$row, 'Foto Masuk');
            }
        } else {
            $sheet->setCellValue('J'.$row, 'Foto tidak ditemukan');
        }
    } else {
        $sheet->setCellValue('J'.$row, 'Tidak ada foto');
    }

    // Proses foto pulang
    if (!empty($a['check_out_photo'])) {
        $fotoPath = getPhotoPath($a['check_out_photo']);
        if ($fotoPath) {
            try {
                $drawing = new Drawing();
                $drawing->setName('Check Out Photo');
                $drawing->setDescription('Foto Pulang');
                $drawing->setPath($fotoPath);
                $drawing->setCoordinates('K'.$row);
                $drawing->setHeight(80);
                $drawing->setOffsetX(10);
                $drawing->setOffsetY(10);
                $drawing->setWorksheet($sheet);
                
                $sheet->getStyle('K'.$row)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
            } catch (Exception $e) {
                error_log("Error foto pulang: " . $e->getMessage());
                $sheet->setCellValue('K'.$row, 'Foto Pulang');
            }
        } else {
            $sheet->setCellValue('K'.$row, 'Foto tidak ditemukan');
        }
    } else {
        $sheet->setCellValue('K'.$row, 'Tidak ada foto');
    }

    // Proses foto activity (maksimal 5 foto, masing-masing satu kolom)
    for ($i = 0; $i < 5; $i++) {
        $col = chr(ord('L') + $i); // L, M, N, O, P
        if (!empty($a['activity_photos'][$i])) {
            $fotoPath = getPhotoPath($a['activity_photos'][$i]);
            if ($fotoPath) {
                try {
                    $drawing = new Drawing();
                    $drawing->setName('Activity Photo '.($i+1));
                    $drawing->setDescription('Foto Aktivitas');
                    $drawing->setPath($fotoPath);
                    $drawing->setCoordinates($col.$row);
                    $drawing->setHeight(60);
                    $drawing->setOffsetX(10);
                    $drawing->setOffsetY(10);
                    $drawing->setWorksheet($sheet);
                } catch (Exception $e) {
                    error_log("Error foto activity: " . $e->getMessage());
                    $sheet->setCellValue($col.$row, 'Foto error');
                }
            } else {
                $sheet->setCellValue($col.$row, 'Foto tidak ditemukan');
            }
        } else {
            $sheet->setCellValue($col.$row, 'Tidak ada foto aktivitas');
        }
    }
    // Kolom activity: L, M, N, O, P

    // Tinggi baris disesuaikan dengan konten
    $sheet->getRowDimension($row)->setRowHeight(85);
    $row++;
}

// Auto size kolom teks
foreach (range('A', 'I') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Lebar kolom untuk foto
foreach(['J','K','L','M','N','O','P'] as $col) {
    $sheet->getColumnDimension($col)->setWidth(20);
}

// Set alignment untuk semua header
$sheet->getStyle('A1:P1')->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
    ->setVertical(Alignment::VERTICAL_CENTER);

// Output file
$filename = "Data_Absen_" . date('Ymd_His') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;