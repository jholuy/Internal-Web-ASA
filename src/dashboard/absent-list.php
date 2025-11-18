<?php
@date_default_timezone_set('Asia/Jakarta');

error_log("ABSEN-LIST DEBUG: Request started at " . date('Y-m-d H:i:s'));
error_log("ABSEN-LIST DEBUG: GET params: " . json_encode($_GET));
error_log("ABSEN-LIST DEBUG: REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'not set'));

try {
    require_once __DIR__ . '/../includes/auth.php';
    require_once __DIR__ . '/../config/database.php';
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// ==== UTIL ====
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

  if ($rel === null) {
    return '';
  }

  $rel = trim((string)$rel);
  if ($rel === '' || strcasecmp($rel, 'null') === 0 || strcasecmp($rel, 'undefined') === 0) {
    return '';
  }

  if (preg_match('#^(?:https?:)?//#', $rel) || strpos($rel, 'data:') === 0) {
    return $rel;
  }

  $originalRel = $rel;
  $rel = preg_replace('#^(\./)+#', '', $rel);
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
        'ABSEN-LIST Missing asset: %s (resolved: %s, request: %s)',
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

function resolveAvatarSrc($raw) {
  $fallback = 'public/assets/images/avatar-default.png';
  $normalized = trim((string)$raw);
  if ($normalized === '' || strcasecmp($normalized, 'null') === 0 || strcasecmp($normalized, 'undefined') === 0) {
    return assetUrl($fallback);
  }
  if (preg_match('#^(?:https?:)?//#', $normalized)) {
    return $normalized;
  }
  $normalized = preg_replace('#^(\./)+#', '', $normalized);
  $normalized = ltrim($normalized, '/');
  if ($normalized === '') {
    return assetUrl($fallback);
  }
  $resolved = assetUrl($normalized);
  return $resolved !== '' ? $resolved : assetUrl($fallback);
}
function timeOnly($dt) { return $dt ? date('H:i', strtotime($dt)) : '-'; }
function roleLabel($role) { return $role ? ucwords(str_replace('_',' ',$role)) : 'Staff'; }
function statusBadge($status) {
    if (!$status) return '<span class="px-2 py-1 rounded-full text-xs bg-gray-300 text-gray-700">-</span>';
    $map = [
        'Hadir' => 'bg-green-100 text-green-700',
        'Terlambat' => 'bg-yellow-100 text-yellow-700',
        'Not Checked Out' => 'bg-orange-100 text-orange-700',
        'Izin' => 'bg-blue-100 text-blue-700',
        'Sakit' => 'bg-blue-200 text-blue-800',
        'Alpha' => 'bg-red-100 text-red-700',
        'Cuti' => 'bg-purple-100 text-purple-700',
        'Lembur' => 'bg-indigo-100 text-indigo-700',
        'No Record' => 'bg-gray-200 text-gray-600'
    ];
    $cls = $map[$status] ?? 'bg-gray-100 text-gray-700';
    return '<span class="px-2 py-1 rounded-full text-xs font-semibold '.$cls.'">'.htmlspecialchars($status).'</span>';
}

function formatDateRange($start, $end) {
  if (!$start && !$end) return '-';
  if ($start && !$end) return date('d M Y', strtotime($start));
  if (!$start && $end) return date('d M Y', strtotime($end));
  $s = date('d M Y', strtotime($start));
  $e = date('d M Y', strtotime($end));
  return $s === $e ? $s : ($s . ' — ' . $e);
}

$roleStr = strtolower(trim($user['role'] ?? ($_SESSION['role'] ?? '')));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);

// ==== QUERY ====
$currentUserId = (int)($user['id'] ?? ($_SESSION['user_id'] ?? 0));

$myLeaves = [];
if (!$isAdmin) {
  try {
    $stmt = $pdo->prepare("
      SELECT a.*, u.full_name, u.role, u.avatar
      FROM attendances a
      JOIN users u ON a.user_id = u.id
      WHERE a.user_id = ? AND a.status IN ('Izin','Sakit','Cuti','Alpha')
      ORDER BY a.attendance_date DESC
    ");
    $stmt->execute([$currentUserId]);
    $myLeaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (Exception $e) {
    $myLeaves = [];
  }
}
$search = trim($_GET['search'] ?? '');
$selectedDate = isset($_GET['date']) && $_GET['date'] ? $_GET['date'] : date('Y-m-d');
$viewDetail = isset($_GET['view']) && $_GET['view'] === 'detail';
$viewHistory = isset($_GET['view']) && $_GET['view'] === 'history';
$year = isset($_GET['year']) ? max(1970, (int)$_GET['year']) : (int)date('Y');
$monthParam = trim($_GET['month'] ?? '');
$adminMonthStart = $monthParam ? $monthParam.'-01' : date('Y-m-01');
$adminMonthEnd = date('Y-m-t', strtotime($adminMonthStart));
$monthCounts = []; 
$dayCounts = []; 
$suppress_list = false; 
$searching = false; 
$attendances = []; 

if (isset($_GET['debug'])) {
    echo "<div class='bg-yellow-100 p-2 mb-4 text-xs'>";
    echo "Debug Info:<br>";
    echo "Current Time: " . date('Y-m-d H:i:s') . "<br>";
    echo "RAW GET array: " . json_encode($_GET) . "<br>";
    echo "RAW month parameter: '" . ($_GET['month'] ?? 'NOT SET') . "'<br>";
    echo "Month Param: '" . htmlspecialchars($monthParam ?? 'none') . "'<br>";
    echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'not set') . "<br>";
    echo "</div>";
}

if ($search !== '') {
    try {
        $stmt = $pdo->prepare("
          SELECT a.*, u.full_name, u.role, u.avatar
          FROM attendances a
          JOIN users u ON a.user_id = u.id
          WHERE u.full_name LIKE ?
          ORDER BY a.attendance_date DESC, a.check_in_time ASC
        ");
        $stmt->execute(['%' . $search . '%']);
        $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($attendances as &$a) {
            $status = trim($a['status'] ?? '');
            if (empty($status) || !in_array($status, ['Hadir', 'Terlambat', 'Not Checked Out', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Lembur'])) {
                $a['status'] = 'Alpha';
            }
        }
        unset($a);

        $searching = true;
    } catch (Exception $e) {
        $attendances = [];
        $searching = true;
        error_log("Search query error: " . $e->getMessage());
    }
} elseif (isset($_GET['date'])) {
    try {
        $stmt = $pdo->prepare("
          SELECT a.*, u.full_name, u.role, u.avatar
          FROM attendances a
          JOIN users u ON a.user_id = u.id
          WHERE a.attendance_date = ?
          ORDER BY a.check_in_time ASC
        ");
        $stmt->execute([$selectedDate]);
        $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmtLeave = $pdo->prepare("
          SELECT lr.*, u.full_name, u.role, u.avatar,
                 CASE
                   WHEN lr.type = 'permission' THEN 'Izin'
                   WHEN lr.type = 'sick' THEN 'Sakit'
                   WHEN lr.type = 'leave' THEN 'Cuti'
                   ELSE 'Izin'
                 END as status,
                 lr.start_date as attendance_date,
                 NULL as check_in_time,
                 NULL as check_out_time,
                 NULL as check_in_photo,
                 NULL as check_out_photo,
                 NULL as today_plan,
                 NULL as notes
          FROM leave_requests lr
          JOIN users u ON lr.user_id = u.id
          LEFT JOIN attendances a ON a.user_id = lr.user_id AND a.attendance_date = lr.start_date
          WHERE lr.status = 'approved' AND ? BETWEEN lr.start_date AND lr.end_date
          AND a.id IS NULL
          ORDER BY lr.created_at ASC
        ");
        $stmtLeave->execute([$selectedDate]);
        $leaveRequests = $stmtLeave->fetchAll(PDO::FETCH_ASSOC);

        $attendances = array_merge($attendances, $leaveRequests);
        $searching = true;
    } catch (Exception $e) {
        $attendances = [];
        $searching = true;
        error_log("Date-specific query error: " . $e->getMessage());
    }
} else {
    if (!$isAdmin) {
        $stmt = $pdo->prepare("
          SELECT a.*, u.full_name, u.role, u.avatar
          FROM attendances a
          JOIN users u ON a.user_id = u.id
          WHERE a.attendance_date = ?
          ORDER BY a.check_in_time ASC
        ");
        $stmt->execute([$selectedDate]);
        $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmtLeave = $pdo->prepare("
          SELECT lr.*, u.full_name, u.role, u.avatar,
                 CASE
                   WHEN lr.type = 'permission' THEN 'Izin'
                   WHEN lr.type = 'sick' THEN 'Sakit'
                   WHEN lr.type = 'leave' THEN 'Cuti'
                   ELSE 'Izin'
                 END as status,
                 lr.start_date as attendance_date,
                 NULL as check_in_time,
                 NULL as check_out_time,
                 NULL as check_in_photo,
                 NULL as check_out_photo,
                 NULL as today_plan,
                 NULL as notes
          FROM leave_requests lr
          JOIN users u ON lr.user_id = u.id
          LEFT JOIN attendances a ON a.user_id = lr.user_id AND a.attendance_date = lr.start_date
          WHERE lr.status = 'approved' AND ? BETWEEN lr.start_date AND lr.end_date
          AND a.id IS NULL
          ORDER BY lr.created_at ASC
        ");
        $stmtLeave->execute([$selectedDate]);
        $leaveRequests = $stmtLeave->fetchAll(PDO::FETCH_ASSOC);

        $attendances = array_merge($attendances, $leaveRequests);
        $searching = true;
    }
}
foreach ($attendances as &$a) {
    $status = trim($a['status'] ?? '');
    if (empty($status) || !in_array($status, ['Hadir', 'Terlambat', 'Not Checked Out', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Lembur', 'No Record'])) {
        $a['status'] = 'Alpha';
    }

    if (!isset($a['id']) || $a['status'] === 'No Record') {
        $a['activities'] = [];
        if (isset($a['type'])) {
            $a['leave'] = [
                'id' => $a['id'] ?? null,
                'type' => $a['type'],
                'start_date' => $a['start_date'] ?? null,
                'end_date' => $a['end_date'] ?? null,
                'reason' => $a['reason'] ?? null,
                'proof_path' => $a['proof_path'] ?? null
            ];
        } else {
            $a['leave'] = null;
        }
        continue;
    }

    $stmtAct = $pdo->prepare("SELECT photo_path FROM attendance_activities WHERE attendance_id = ?");
    $stmtAct->execute([$a['id']]);
    $a['activities'] = $stmtAct->fetchAll(PDO::FETCH_COLUMN);

  $st = trim($a['status'] ?? '');
  if (in_array($st, ['Izin','Sakit','Cuti'])) {
    try {
      $stmtLeave = $pdo->prepare("SELECT id, type, start_date, end_date, reason, proof_path
                     FROM leave_requests
                     WHERE user_id = ? AND status = 'approved' AND ? BETWEEN start_date AND end_date
                     ORDER BY created_at DESC
                     LIMIT 1");
      $stmtLeave->execute([$a['user_id'], $a['attendance_date']]);
      $a['leave'] = $stmtLeave->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
      $a['leave'] = null;
    }
  }
}
unset($a);

if ($isAdmin && $search === '') {
  try {
    if ($monthParam === '') {
      $stmtMC = $pdo->prepare("SELECT DATE_FORMAT(attendance_date, '%Y-%m') ym, COUNT(*) cnt FROM attendances WHERE YEAR(attendance_date)=? AND status != 'Alpha' GROUP BY ym");
      $stmtMC->execute([$year]);
      while ($r = $stmtMC->fetch(PDO::FETCH_ASSOC)) { $monthCounts[$r['ym']] = (int)$r['cnt']; }
    } else {
      if (!preg_match('/^\d{4}-\d{2}$/', $monthParam)) { $monthParam = date('Y-m'); }
      $stmtDC = $pdo->prepare("
        SELECT attendance_date, COUNT(*) as cnt
        FROM (
          SELECT DISTINCT attendance_date FROM attendances WHERE attendance_date BETWEEN ? AND ? AND status != 'Alpha'
          UNION
          SELECT DISTINCT start_date as attendance_date FROM leave_requests
          WHERE status = 'approved' AND start_date BETWEEN ? AND ?
        ) combined
        GROUP BY attendance_date
        ORDER BY attendance_date
      ");
      $stmtDC->execute([$adminMonthStart, $adminMonthEnd, $adminMonthStart, $adminMonthEnd]);
      while ($r = $stmtDC->fetch(PDO::FETCH_ASSOC)) { $dayCounts[$r['attendance_date']] = (int)$r['cnt']; }
    }
  } catch (Exception $e) {
    error_log("Aggregation query error: " . $e->getMessage());
  }
  
  if (isset($_GET['date']) || $search !== '') {
    $suppress_list = false; 
  } else {
    $suppress_list = true;
  }
} else {
  $suppress_list = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_attendance_modal'])) {
    if (!$isAdmin) {
        http_response_code(403);
        echo "Unauthorized";
        exit;
    }
    
    $id = intval($_POST['id']);
    $today_plan = trim($_POST['today_plan'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $pdo->prepare("UPDATE attendances SET today_plan=?, notes=?, status=? WHERE id=?")
        ->execute([$today_plan, $notes, $status, $id]);
    echo "OK";
    exit;
}
?>

<script src="https://cdn.tailwindcss.com/3.4.17"></script>

<script>
console.log('[ABSEN-LIST] Page loaded at:', new Date().toISOString());
console.log('[ABSEN-LIST] Current URL:', window.location.href);
console.log('[ABSEN-LIST] GET params:', new URLSearchParams(window.location.search).toString());

const originalFetch = window.fetch;
window.fetch = function() {
    console.log('[ABSEN-LIST] Fetch called:', arguments[0]);
    return originalFetch.apply(this, arguments);
};
</script>

<h1 class="font-bold mb-4 text-base sm:text-lg dark:text-white">Daftar Absen Staff</h1>
<form method="get" class="mb-4 flex flex-col sm:flex-row gap-2 sm:items-center">
  <?php if ($isAdmin): ?>
    <input type="hidden" name="page" value="absen-list">
    <input type="text" name="search" placeholder="Cari nama staff..." value="<?= htmlspecialchars($search) ?>" class="border dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded px-2 py-1 text-sm w-full sm:w-auto" />
    <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" class="border dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded px-2 py-1 text-sm w-full sm:w-auto" />
  <?php endif; ?>
  
  <?php if ($isAdmin): ?>
    <?php 
      $exportMonth = '';
      if (!empty($monthParam)) { $exportMonth = $monthParam; }
      elseif (isset($_GET['date'])) { $exportMonth = date('Y-m', strtotime($selectedDate)); }
      else { $exportMonth = date('Y-m'); }
    ?>
    <a href="/Artha-Solusi-Aditama-web/src/action/export-absen-monthly.php?month=<?= urlencode($exportMonth) ?>"
     class="px-3 py-1 bg-green-600 dark:bg-green-700 text-white rounded hover:bg-green-700 dark:hover:bg-green-600 transition text-sm w-full sm:w-auto text-center">Download Excel (Bulanan)</a>
  <?php endif; ?>
</form>

<?php if ($searching && !$isAdmin): ?>
  <div class="mb-2 text-sm text-indigo-700 dark:text-indigo-400">Menampilkan seluruh absen untuk nama: <b><?= htmlspecialchars($search) ?></b></div>
<?php elseif (!$isAdmin): ?>
  <div class="mb-2 text-sm text-indigo-700 dark:text-indigo-400">Menampilkan absen untuk tanggal <b><?= htmlspecialchars(date('d M Y', strtotime($selectedDate))) ?></b></div>
<?php elseif ($isAdmin && isset($_GET['date'])): ?>
  <div class="mb-2 text-sm text-indigo-700 dark:text-indigo-400">
    Menampilkan semua staff untuk tanggal <b><?= htmlspecialchars(date('d M Y', strtotime($selectedDate))) ?></b>
    <span class="text-gray-500 dark:text-slate-400">(<?= count($attendances) ?> records)</span>
  </div>
<?php elseif ($isAdmin && $search): ?>
  <div class="mb-2 text-sm text-indigo-700 dark:text-indigo-400">Menampilkan hasil pencarian untuk: <b><?= htmlspecialchars($search) ?></b></div>
<?php endif; ?>

<?php
$cal_year = isset($_GET['cal_year']) ? max(1970, (int)$_GET['cal_year']) : (int)date('Y');
$cal_month = isset($_GET['cal_month']) ? max(1, min(12, (int)$_GET['cal_month'])) : (int)date('n');
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $cal_month, $cal_year);

$currentUserId = (int)($user['id'] ?? 0);
$stmtCal = $pdo->prepare("SELECT attendance_date, status FROM attendances WHERE user_id = ? AND YEAR(attendance_date) = ? AND MONTH(attendance_date) = ?");
$stmtCal->execute([$currentUserId, $cal_year, $cal_month]);
$absentData = [];
while ($row = $stmtCal->fetch(PDO::FETCH_ASSOC)) {
    $absentData[$row['attendance_date']] = strtolower(trim($row['status'] ?? ''));
}
function mapStatusClass($status) {
    switch ($status) {
        case 'hadir':
        case 'terlambat':
            return 'absensi-status-present';
        case 'izin':
        case 'sakit':
        case 'cuti':
        case 'not checked out':
            return 'absensi-status-leave';
        case 'alpha':
            return 'absensi-status-alpha';
        default:
            return 'absensi-status-empty';
    }
}

$technicianList = [];
if (!$isAdmin) {
  $stmtTech = $pdo->prepare("
    SELECT u.id, u.full_name, u.role, u.avatar
    FROM users u
    WHERE u.role LIKE '%technician%' OR u.role LIKE '%teknisi%'
    ORDER BY u.full_name ASC
  ");
  $stmtTech->execute();
  $technicianList = $stmtTech->fetchAll(PDO::FETCH_ASSOC);
}
?>

<style>
.absensi-cal { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:12px; margin-bottom:12px; }
.absensi-cal table { width: 100%; table-layout: fixed; border-collapse: collapse; }
.absensi-cal th, .absensi-cal td { text-align:center; padding:6px; }
.absensi-cal thead th { font-size:12px; color:#64748b; }
.absensi-cal .day { border-radius:10px; min-height:44px; display:flex; align-items:center; justify-content:center; font-weight:600; }
.absensi-status-present { background:#d1fae5; color:#065f46; }
.absensi-status-leave { background:#fef9c3; color:#a16207; }
.absensi-status-alpha { background:#f1f5f9; color:#64748b; }
.absensi-status-empty { background:transparent; color:#94a3b8; }
.absensi-cal .cal-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
.absensi-cal .cal-head .title { font-weight:700; color:#1f2937; }
.absensi-cal select, .absensi-cal button { border:1px solid #e5e7eb; border-radius:8px; padding:4px 8px; font-size:12px; }
.dark .absensi-cal { background:#1e293b; border-color:#475569; }
.dark .absensi-cal thead th { color:#94a3b8; }
.dark .absensi-cal .cal-head .title { color:#f1f5f9; }
.dark .absensi-cal select, .dark .absensi-cal button { background:#334155; border-color:#475569; color:#f1f5f9; }
.dark .absensi-status-present { background:#065f46; color:#d1fae5; }
.dark .absensi-status-leave { background:#a16207; color:#fef9c3; }
.dark .absensi-status-alpha { background:#475569; color:#cbd5e1; }
.dark .absensi-status-empty { color:#64748b; }
.absensi-cal-table-wrap { overflow-x:auto; }
.absensi-cal table { min-width: 360px; }
@media (max-width: 640px) {
  .absensi-cal { padding:10px; }
  .absensi-cal thead th { font-size:11px; }
  .absensi-cal th, .absensi-cal td { padding:4px; }
  .absensi-cal .day { min-height:34px; border-radius:8px; font-size:12px; }
  .absensi-cal .cal-head { gap:8px; flex-direction:column; align-items:flex-start; }
  .absensi-cal .cal-head .title { font-size:14px; }
  .absensi-cal select, .absensi-cal button { font-size:11px; padding:3px 6px; }
}
</style>

<?php if (!$isAdmin): ?>
<div class="absensi-cal">
  <div class="cal-head">
    <div class="title">Kalender Absensi Saya</div>
    <form method="get" class="flex items-center gap-2">
      <input type="hidden" name="page" value="absen-list" />
      <select name="cal_month">
        <?php for ($m=1; $m<=12; $m++): $sel = ($m===$cal_month)?'selected':''; ?>
          <option value="<?= $m ?>" <?= $sel ?>><?= date('F', strtotime("$cal_year-$m-01")) ?></option>
        <?php endfor; ?>
      </select>
      <select name="cal_year">
        <?php $yn = (int)date('Y'); for ($y=$yn-3; $y<=$yn+1; $y++): $sel=($y===$cal_year)?'selected':''; ?>
          <option value="<?= $y ?>" <?= $sel ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
      <button type="submit">Tampilkan</button>
    </form>
  </div>
  <div class="absensi-cal-table-wrap">
  <table>
    <thead>
      <tr>
        <th>Min</th><th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $firstWday = (int)date('w', strtotime("$cal_year-$cal_month-01"));
      $day = 1;
      echo '<tr>';
      for ($i=0; $i<$firstWday; $i++) { echo '<td></td>'; }
      $wday = $firstWday;
      while ($day <= $days_in_month) {
          $dateStr = sprintf('%04d-%02d-%02d', $cal_year, $cal_month, $day);
          $status = $absentData[$dateStr] ?? '';
          $cls = mapStatusClass($status);
          echo '<td><div class="day '.$cls.'">'.$day.'</div></td>';
          $day++; $wday++;
          if ($wday === 7 && $day <= $days_in_month) { echo '</tr><tr>'; $wday = 0; }
      }
      if ($wday > 0 && $wday < 7) { for ($i=$wday; $i<7; $i++) echo '<td></td>'; }
      echo '</tr>';
      ?>
    </tbody>
  </table>
  </div>
  <div class="mt-2 text-slate-600 dark:text-slate-400" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;font-size:12px;">
    <div style="display:flex;align-items:center;gap:6px;">
      <span class="absensi-status-present" style="display:inline-block;width:14px;height:14px;border-radius:4px;"></span>
      Hadir (Tepat Waktu/Terlambat)
    </div>
    <div style="display:flex;align-items:center;gap:6px;">
      <span class="absensi-status-leave" style="display:inline-block;width:14px;height:14px;border-radius:4px;"></span>
      Izin/Sakit/Cuti/Not Checked Out
    </div>
    <div style="display:flex;align-items:center;gap:6px;">
      <span class="absensi-status-alpha" style="display:inline-block;width:14px;height:14px;border-radius:4px;"></span>
      Alpha
    </div>
    <div style="display:flex;align-items:center;gap:6px;">
      <span class="absensi-status-empty" style="display:inline-block;width:14px;height:14px;border-radius:4px;border:1px dashed #cbd5e1;"></span>
      Kosong
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (!$viewDetail && !$viewHistory && !$isAdmin): ?>
<div class="mt-6 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm">
  <div class="flex items-center justify-between mb-4">
    <div class="font-semibold text-slate-800 dark:text-white">Ringkasan Absensi Saya</div>
    <div class="text-sm text-slate-500 dark:text-slate-400">Total Absensi: 
      <?php
      $stmtCount = $pdo->prepare("SELECT COUNT(*) as total FROM attendances WHERE user_id = ? AND status != 'Alpha'");
      $stmtCount->execute([$currentUserId]);
      $totalAbsensi = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
      echo $totalAbsensi;
      ?>
    </div>
  </div>

  <div class="text-center mb-4">
    <a href="?page=absen-list&view=history" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
      </svg>
      Lihat Riwayat Lengkap
    </a>
  </div>
</div>
<?php endif; ?>

<?php if (!$viewDetail && !$viewHistory && !$isAdmin): ?>
<div class="mt-6">
  <div class="flex items-center justify-between mb-4">
    <div class="font-semibold text-slate-800 dark:text-white">Absensi Staff Hari Ini</div>
    <div class="text-sm text-slate-500 dark:text-slate-400"><?= date('l, d F Y') ?></div>
  </div>

  <?php
  $today = date('Y-m-d');
  $stmtToday = $pdo->prepare("
    SELECT a.*, u.full_name, u.role, u.avatar
    FROM attendances a
    JOIN users u ON a.user_id = u.id
    WHERE a.attendance_date = ?
    ORDER BY a.check_in_time ASC
  ");
  $stmtToday->execute([$today]);
  $todayAttendances = $stmtToday->fetchAll(PDO::FETCH_ASSOC);

  $stmtLeaveToday = $pdo->prepare("
    SELECT lr.*, u.full_name, u.role, u.avatar,
           CASE
             WHEN lr.type = 'permission' THEN 'Izin'
             WHEN lr.type = 'sick' THEN 'Sakit'
             WHEN lr.type = 'leave' THEN 'Cuti'
             ELSE 'Izin'
           END as status,
           lr.start_date as attendance_date,
           NULL as check_in_time,
           NULL as check_out_time,
           NULL as check_in_photo,
           NULL as check_out_photo,
           NULL as today_plan,
           NULL as notes
    FROM leave_requests lr
    JOIN users u ON lr.user_id = u.id
    LEFT JOIN attendances a ON a.user_id = lr.user_id AND a.attendance_date = lr.start_date
    WHERE lr.status = 'approved' AND ? BETWEEN lr.start_date AND lr.end_date
    AND a.id IS NULL
    ORDER BY lr.created_at ASC
  ");
  $stmtLeaveToday->execute([$today]);
  $leaveRequestsToday = $stmtLeaveToday->fetchAll(PDO::FETCH_ASSOC);

  $todayAttendances = array_merge($todayAttendances, $leaveRequestsToday);

  foreach ($todayAttendances as &$a) {
    $status = trim($a['status'] ?? '');
    if (empty($status) || !in_array($status, ['Hadir', 'Terlambat', 'Not Checked Out', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Lembur'])) {
        $a['status'] = 'Alpha';
    }

    if (!isset($a['id'])) {
      $a['activities'] = [];
      continue;
    }
    $stmtAct = $pdo->prepare("SELECT photo_path FROM attendance_activities WHERE attendance_id = ?");
    $stmtAct->execute([$a['id']]);
    $a['activities'] = $stmtAct->fetchAll(PDO::FETCH_COLUMN);
  }
  unset($a);
  ?>

  <?php if (count($todayAttendances) > 0): ?>
    <div class="space-y-3">
      <?php foreach ($todayAttendances as $a): ?>
        <?php
          $isLeave = in_array(trim($a['status'] ?? ''), ['Izin','Sakit','Cuti','Alpha']);
          $profileUrl = !empty($a['user_id']) ? '?page=profile&user_id=' . (int)$a['user_id'] : '';
          $avatarSrc = resolveAvatarSrc($a['avatar'] ?? '');
        ?>
        <div class="attendance-card bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm p-4 flex items-start gap-4 hover:shadow-md transition<?= $profileUrl ? ' cursor-pointer' : '' ?>"<?= $profileUrl ? ' data-profile-url="' . htmlspecialchars($profileUrl) . '"' : '' ?>>
          <img src="<?= htmlspecialchars($avatarSrc) ?>" class="w-12 h-12 rounded-full object-cover border border-slate-200 dark:border-slate-600" alt="avatar" />
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-2 mb-2">
              <div class="min-w-0">
                <div class="font-semibold text-indigo-900 dark:text-indigo-300 text-sm truncate"><?= htmlspecialchars($a['full_name']) ?></div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                  <?= htmlspecialchars(roleLabel($a['role'])) ?> • Hari Ini
                </div>
              </div>
              <?= statusBadge($a['status']) ?>
            </div>

            <?php if ($isLeave): ?>
              <div class="text-sm text-slate-600 dark:text-slate-400">
                <?php if (!empty($a['leave'])): ?>
                  <div>Rentang: <?= htmlspecialchars(formatDateRange($a['leave']['start_date'], $a['leave']['end_date'])) ?></div>
                  <?php if (!empty($a['leave']['reason'])): ?>
                    <div>Alasan: <?= htmlspecialchars($a['leave']['reason']) ?></div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <div class="text-slate-500 dark:text-slate-400">Masuk</div>
                  <div class="font-semibold text-indigo-900 dark:text-indigo-300"><?= timeOnly($a['check_in_time']) ?></div>
                </div>
                <div>
                  <div class="text-slate-500 dark:text-slate-400">Pulang</div>
                  <div class="font-semibold text-indigo-900 dark:text-indigo-300"><?= timeOnly($a['check_out_time']) ?></div>
                </div>
              </div>
              <div class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                <div><span class="text-slate-500 dark:text-slate-400">Plan:</span> <?= htmlspecialchars($a['today_plan'] ?: '-') ?></div>
                <div><span class="text-slate-500 dark:text-slate-400">Catatan:</span> <?= htmlspecialchars($a['notes'] ?: '-') ?></div>
              </div>
            <?php endif; ?>
          </div>

          <div class="flex flex-col gap-2">
            <?php if ($isLeave): ?>
              <?php
                $proofPath = '';
                if (!empty($a['leave']['proof_path'])) {
                  $proofPath = $a['leave']['proof_path'];
                } elseif (!empty($a['proof_path'] ?? null)) {
                  $proofPath = $a['proof_path'];
                }
              ?>
              <?php if (!empty($proofPath)): ?>
                <a href="<?= assetUrl($proofPath) ?>" target="_blank">
                  <img src="<?= assetUrl($proofPath) ?>" class="w-16 h-16 object-cover rounded-lg border border-slate-200 dark:border-slate-600" alt="Bukti">
                </a>
              <?php endif; ?>
            <?php else: ?>
              <?php if (!empty($a['check_in_photo'])): ?>
                <a href="<?= assetUrl($a['check_in_photo']) ?>" target="_blank">
                  <img src="<?= assetUrl($a['check_in_photo']) ?>" class="w-16 h-16 object-cover rounded border border-slate-200 dark:border-slate-600" alt="Foto Masuk">
                </a>
              <?php endif; ?>
              <?php if (!empty($a['check_out_photo'])): ?>
                <a href="<?= assetUrl($a['check_out_photo']) ?>" target="_blank">
                  <img src="<?= assetUrl($a['check_out_photo']) ?>" class="w-16 h-16 object-cover rounded border border-slate-200 dark:border-slate-600" alt="Foto Pulang">
                </a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="text-center text-slate-500 dark:text-slate-400 italic bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-8">
      Belum ada staff yang absen hari ini.
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($viewDetail || $viewHistory): ?>
<div class="mt-6">
  <div class="flex items-center justify-between mb-4">
    <div class="font-semibold text-slate-800 dark:text-white">
      <?php if ($viewHistory): ?>
        Daftar Izin/Sakit/Cuti/Alpha/Absen Masuk Saya
      <?php else: ?>
        Detail Absensi Hari Ini
      <?php endif; ?>
    </div>
    <a href="?page=absen-list" class="inline-flex items-center gap-2 px-3 py-1 border border-slate-300 dark:border-slate-600 rounded hover:bg-slate-50 dark:hover:bg-slate-700 dark:text-white text-sm">
      ← Kembali ke Ringkasan
    </a>
  </div>

  <?php
  $totalTechnicians = count($technicianList ?? []);
  $presentCount = 0;
  $absentCount = 0;
  
  if ($viewHistory) {
    $stmt = $pdo->prepare("
      SELECT a.*, u.full_name, u.role, u.avatar
      FROM attendances a
      JOIN users u ON a.user_id = u.id
      WHERE a.user_id = ?
      ORDER BY a.attendance_date DESC, a.check_in_time ASC
    ");
    $stmt->execute([$currentUserId]);
    $displayAttendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($displayAttendances as &$a) {
      if (!isset($a['id'])) {
        $a['activities'] = [];
        continue;
      }
      $stmtAct = $pdo->prepare("SELECT photo_path FROM attendance_activities WHERE attendance_id = ?");
      $stmtAct->execute([$a['id']]);
      $a['activities'] = $stmtAct->fetchAll(PDO::FETCH_COLUMN);

      $st = trim($a['status'] ?? '');
      if (in_array($st, ['Izin','Sakit','Cuti'])) {
        try {
          $stmtLeave = $pdo->prepare("SELECT id, type, start_date, end_date, reason, proof_path
                         FROM leave_requests
                         WHERE user_id = ? AND status = 'approved' AND ? BETWEEN start_date AND end_date
                         ORDER BY created_at DESC
                         LIMIT 1");
          $stmtLeave->execute([$a['user_id'], $a['attendance_date']]);
          $a['leave'] = $stmtLeave->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
          $a['leave'] = null;
        }
      }
    }
    unset($a);
  } else {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
      SELECT a.*, u.full_name, u.role, u.avatar
      FROM attendances a
      JOIN users u ON a.user_id = u.id
      WHERE a.attendance_date = ? AND a.user_id = ?
      ORDER BY a.check_in_time ASC
    ");
    $stmt->execute([$today, $currentUserId]);
    $displayAttendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtLeave = $pdo->prepare("
      SELECT lr.*, u.full_name, u.role, u.avatar,
           CASE
             WHEN lr.type = 'permission' THEN 'Izin'
             WHEN lr.type = 'sick' THEN 'Sakit'
             WHEN lr.type = 'leave' THEN 'Cuti'
             ELSE 'Izin'
           END as status,
           lr.start_date as attendance_date,
           NULL as check_in_time,
           NULL as check_out_time,
           NULL as check_in_photo,
           NULL as check_out_photo,
           NULL as today_plan,
           NULL as notes
      FROM leave_requests lr
      JOIN users u ON lr.user_id = u.id
      LEFT JOIN attendances a ON a.user_id = lr.user_id AND a.attendance_date = lr.start_date
      WHERE lr.status = 'approved' AND ? BETWEEN lr.start_date AND lr.end_date AND lr.user_id = ?
      AND a.id IS NULL
      ORDER BY lr.created_at ASC
    ");
    $stmtLeave->execute([$today, $currentUserId]);
    $leaveRequests = $stmtLeave->fetchAll(PDO::FETCH_ASSOC);

    $displayAttendances = array_merge($displayAttendances, $leaveRequests);

    foreach ($displayAttendances as &$a) {
      $status = trim($a['status'] ?? '');
      if (empty($status) || !in_array($status, ['Hadir', 'Terlambat', 'Not Checked Out', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Lembur'])) {
          $a['status'] = 'Alpha'; 
      }

      if (!isset($a['id'])) {
        $a['activities'] = [];
        continue;
      }
      $stmtAct = $pdo->prepare("SELECT photo_path FROM attendance_activities WHERE attendance_id = ?");
      $stmtAct->execute([$a['id']]);
      $a['activities'] = $stmtAct->fetchAll(PDO::FETCH_COLUMN);
    }
    unset($a);
  }
  
  foreach ($displayAttendances as $a) {
    $status = trim($a['status'] ?? '');
    if (in_array($status, ['Hadir', 'Terlambat'])) {
      $presentCount++;
    } elseif (in_array($status, ['Izin', 'Sakit', 'Cuti', 'Not Checked Out', 'Lembur'])) {
      $absentCount++;
    }
  }
  
  $totalRecords = count($displayAttendances);
  
  if (!$isAdmin) {
    $totalIzin = 0;
    $totalSakit = 0;
    
    foreach ($displayAttendances as $a) {
      $status = trim($a['status'] ?? '');
      if ($status === 'Izin') {
        $totalIzin++;
      } elseif ($status === 'Sakit') {
        $totalSakit++;
      }
    }
    
    $workingDays = $presentCount + $absentCount;
    $percentage = $workingDays > 0 ? round(($presentCount / $workingDays) * 100) : 0;
  } else {
    $percentage = round($presentCount / max($totalTechnicians, 1) * 100);
  }
  ?>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 p-4 bg-slate-50 dark:bg-slate-800 rounded-lg">
    <div class="text-center">
      <div class="text-2xl font-bold text-green-600 dark:text-green-400"><?= $presentCount ?></div>
      <div class="text-sm text-slate-500 dark:text-slate-400">Hadir</div>
    </div>
    <?php if (!$isAdmin): ?>
    <div class="text-center">
      <div class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?= $totalIzin ?></div>
      <div class="text-sm text-slate-500 dark:text-slate-400">Total Izin</div>
    </div>
    <div class="text-center">
      <div class="text-2xl font-bold text-orange-600 dark:text-orange-400"><?= $totalSakit ?></div>
      <div class="text-sm text-slate-500 dark:text-slate-400">Total Sakit</div>
    </div>
    <div class="text-center">
      <div class="text-2xl font-bold text-indigo-600 dark:text-indigo-400"><?= $percentage ?>%</div>
      <div class="text-sm text-slate-500 dark:text-slate-400">Persentase Kehadiran</div>
    </div>
    <?php else: ?>
    <div class="text-center">
      <div class="text-2xl font-bold text-red-600 dark:text-red-400"><?= $absentCount ?></div>
      <div class="text-sm text-slate-500 dark:text-slate-400">Tidak Hadir</div>
    </div>
    <div class="text-center">
      <div class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?= $totalTechnicians ?></div>
      <div class="text-sm text-slate-500 dark:text-slate-400">Total Teknisi</div>
    </div>
    <div class="text-center">
      <div class="text-2xl font-bold text-indigo-600 dark:text-indigo-400"><?= $percentage ?>%</div>
      <div class="text-sm text-slate-500 dark:text-slate-400">Persentase</div>
    </div>
    <?php endif; ?>
  </div>

  <?php if (count($displayAttendances) > 0): ?>
    <div class="space-y-3">
      <?php foreach ($displayAttendances as $a): ?>
        <?php
          $isLeave = in_array(trim($a['status'] ?? ''), ['Izin','Sakit','Cuti','Alpha']);
          $profileUrl = !empty($a['user_id']) ? '?page=profile&user_id=' . (int)$a['user_id'] : '';
          $avatarSrc = resolveAvatarSrc($a['avatar'] ?? '');
        ?>
        <div class="attendance-card bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm p-4<?= $profileUrl ? ' cursor-pointer' : '' ?>"<?= $profileUrl ? ' data-profile-url="' . htmlspecialchars($profileUrl) . '"' : '' ?>>
          <div class="flex items-start gap-4">
            <img src="<?= htmlspecialchars($avatarSrc) ?>" class="w-12 h-12 rounded-full object-cover border border-slate-200 dark:border-slate-600" alt="avatar" />
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between gap-2 mb-2">
                <div class="min-w-0">
                  <div class="font-semibold text-indigo-900 dark:text-indigo-300 text-sm truncate"><?= htmlspecialchars($a['full_name']) ?></div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                    <?= htmlspecialchars(roleLabel($a['role'])) ?> • <?= htmlspecialchars(date('d M Y', strtotime($a['attendance_date']))) ?>
                  </div>
                </div>
                <?= statusBadge($a['status']) ?>
              </div>

              <?php if ($isLeave): ?>
                <div class="text-sm text-slate-600 dark:text-slate-400">
                  <?php if (!empty($a['leave'])): ?>
                    <div>Rentang: <?= htmlspecialchars(formatDateRange($a['leave']['start_date'], $a['leave']['end_date'])) ?></div>
                    <?php if (!empty($a['leave']['reason'])): ?>
                      <div>Alasan: <?= htmlspecialchars($a['leave']['reason']) ?></div>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <div class="grid grid-cols-2 gap-4 text-sm">
                  <div>
                    <div class="text-slate-500 dark:text-slate-400">Masuk</div>
                    <div class="font-semibold text-indigo-900 dark:text-indigo-300"><?= timeOnly($a['check_in_time']) ?></div>
                  </div>
                  <div>
                    <div class="text-slate-500 dark:text-slate-400">Pulang</div>
                    <div class="font-semibold text-indigo-900 dark:text-indigo-300"><?= timeOnly($a['check_out_time']) ?></div>
                  </div>
                </div>
                <div class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                  <div><span class="text-slate-500 dark:text-slate-400">Plan:</span> <?= htmlspecialchars($a['today_plan'] ?: '-') ?></div>
                  <div><span class="text-slate-500 dark:text-slate-400">Catatan:</span> <?= htmlspecialchars($a['notes'] ?: '-') ?></div>
                </div>
              <?php endif; ?>
            </div>

            <div class="flex flex-col gap-2">
              <?php if ($isLeave): ?>
                <?php
                  $proofPath = '';
                  if (!empty($a['leave']['proof_path'])) {
                    $proofPath = $a['leave']['proof_path'];
                  } elseif (!empty($a['proof_path'] ?? null)) {
                    $proofPath = $a['proof_path'];
                  }
                ?>
                <?php if (!empty($proofPath)): ?>
                  <a href="<?= assetUrl($proofPath) ?>" target="_blank">
                    <img src="<?= assetUrl($proofPath) ?>" class="w-16 h-16 object-cover rounded-lg border border-slate-200 dark:border-slate-600" alt="Bukti">
                  </a>
                <?php endif; ?>
              <?php else: ?>
                <?php if (!empty($a['check_in_photo'])): ?>
                  <a href="<?= assetUrl($a['check_in_photo']) ?>" target="_blank">
                    <img src="<?= assetUrl($a['check_in_photo']) ?>" class="w-16 h-16 object-cover rounded border border-slate-200 dark:border-slate-600" alt="Foto Masuk">
                  </a>
                <?php endif; ?>
                <?php if (!empty($a['check_out_photo'])): ?>
                  <a href="<?= assetUrl($a['check_out_photo']) ?>" target="_blank">
                    <img src="<?= assetUrl($a['check_out_photo']) ?>" class="w-16 h-16 object-cover rounded border border-slate-200 dark:border-slate-600" alt="Foto Pulang">
                  </a>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>

          <?php if (!empty($a['activities'])): ?>
            <div class="mt-3">
              <div class="text-sm text-slate-500 dark:text-slate-400 mb-2">Aktivitas:</div>
              <div class="flex flex-wrap gap-2">
                <?php foreach ($a['activities'] as $actPhoto): ?>
                  <a href="<?= assetUrl($actPhoto) ?>" target="_blank">
                    <img src="<?= assetUrl($actPhoto) ?>" class="w-12 h-12 object-cover rounded border border-blue-100 dark:border-blue-900" />
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="text-center text-slate-500 dark:text-slate-400 italic bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-8">
      <?php if ($viewHistory): ?>
        Belum ada riwayat absensi.
      <?php else: ?>
        Belum ada staff yang absen di tanggal ini.
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($isAdmin && $search === ''): ?>
  <?php if (isset($_GET['debug'])): ?>
    <div class="bg-blue-100 p-2 mb-2 text-xs">
      Navigation Debug: isAdmin=<?= $isAdmin ? 'true' : 'false' ?>, search='<?= $search ?>', monthParam='<?= $monthParam ?>'
    </div>
  <?php endif; ?>
  
  <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 mb-4">
    <?php if ($monthParam === ''): ?>
      <?php if (isset($_GET['debug'])): ?>
        <div class="bg-yellow-100 p-1 mb-2 text-xs">Showing YEAR overview (monthParam is empty)</div>
      <?php endif; ?>
      
      <div class="flex items-center justify-between mb-3">
        <div class="font-semibold text-slate-800 dark:text-white">Rekap Absensi per Bulan (<?= $year ?>)</div>
        <div class="flex items-center gap-2 text-sm">
          <a class="px-2 py-1 border border-slate-300 dark:border-slate-600 dark:text-white rounded hover:bg-slate-50 dark:hover:bg-slate-700" href="?page=absen-list&amp;year=<?= $year-1 ?>">&larr; <?= $year-1 ?></a>
          <a class="px-2 py-1 border border-slate-300 dark:border-slate-600 dark:text-white rounded hover:bg-slate-50 dark:hover:bg-slate-700" href="?page=absen-list&amp;year=<?= $year+1 ?>"><?= $year+1 ?> &rarr;</a>
        </div>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
        <?php for ($m=1; $m<=12; $m++): $ym = sprintf('%04d-%02d', $year, $m); $cnt = $monthCounts[$ym] ?? 0; ?>
          <a href="?page=absen-list&amp;year=<?= $year ?>&amp;month=<?= $ym ?>" class="block border border-slate-200 dark:border-slate-700 rounded-lg p-3 hover:shadow-md transition bg-white dark:bg-slate-800">
            <div class="text-sm font-semibold text-slate-800 dark:text-white"><?= date('F', strtotime($ym.'-01')) ?></div>
            <div class="text-xs text-slate-500 dark:text-slate-400">Total absen: <b><?= $cnt ?></b></div>
          </a>
        <?php endfor; ?>
      </div>
    <?php else: ?>
      <?php if (isset($_GET['debug'])): ?>
        <div class="bg-green-100 p-1 mb-2 text-xs">
          Showing MONTH overview (monthParam='<?= $monthParam ?>') <br>
          Days count: <?= count($dayCounts) ?> | AdminMonthStart: <?= $adminMonthStart ?>
        </div>
      <?php endif; ?>
      
      <div class="flex items-center justify-between mb-3">
        <div class="font-semibold text-slate-800 dark:text-white">Tanggal di <?= date('F Y', strtotime($adminMonthStart)) ?></div>
        <div class="text-sm">
          <a class="px-2 py-1 border border-slate-300 dark:border-slate-600 dark:text-white rounded hover:bg-slate-50 dark:hover:bg-slate-700" href="?page=absen-list&amp;year=<?= $year ?>">&larr; Kembali ke Bulan</a>
        </div>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-2">
        <?php 
          $days = (int)date('t', strtotime($adminMonthStart));
          
          if (isset($_GET['debug'])) {
            echo "<div class='col-span-full bg-yellow-100 p-1 text-xs'>Loop will run for $days days in " . date('F Y', strtotime($adminMonthStart)) . "</div>";
          }
          
          for ($d=1; $d<=$days; $d++): 
            $dateStr = date('Y-m-d', strtotime($adminMonthStart.' +'.($d-1).' day')); 
            $cnt = $dayCounts[$dateStr] ?? 0; 
        ?>
          <a href="?page=absen-list&amp;year=<?= $year ?>&amp;month=<?= $monthParam ?>&amp;fromMonth=<?= $monthParam ?>&amp;date=<?= $dateStr ?>" class="block border rounded-lg p-2 hover:shadow transition bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm">
            <div class="font-semibold text-slate-800 dark:text-white"><?= date('d M', strtotime($dateStr)) ?></div>
            <div class="text-xs text-slate-500 dark:text-slate-400">
              <?php if ($cnt > 0): ?>
                Staff: <b><?= $cnt ?></b>
              <?php else: ?>
                <span class="text-slate-400 dark:text-slate-500">Tidak ada</span>
              <?php endif; ?>
            </div>
          </a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (!$suppress_list && $isAdmin): ?>
<?php 
if (isset($_GET['date']) && isset($_GET['fromMonth'])): 
  $fromMonth = $_GET['fromMonth'];
?>
  <div class="mb-4">
    <a class="inline-flex items-center gap-2 px-3 py-1 border border-slate-300 dark:border-slate-600 dark:text-white rounded hover:bg-slate-50 dark:hover:bg-slate-700 text-sm" href="?page=absen-list&amp;year=<?= isset($_GET['year'])? (int)$_GET['year'] : (int)date('Y') ?>&amp;month=<?= $fromMonth ?>">
      <span>&larr;</span> Kembali ke <?= date('F Y', strtotime($fromMonth.'-01')) ?>
    </a>
  </div>
<?php endif; ?>

<?php if ($searching): ?>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-indigo-200 dark:divide-indigo-800 bg-white dark:bg-slate-800 rounded-xl shadow text-xs sm:text-sm">
      <thead>
        <tr class="bg-indigo-100 dark:bg-indigo-900 text-indigo-900 dark:text-indigo-100">
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Nama</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Role</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Tanggal</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Jam Masuk</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Jam Pulang</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Status</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Plan</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Catatan</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Foto Masuk</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Foto Pulang</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Foto Activity</th>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Bukti Izin/Sakit</th>
          <?php if ($isAdmin): ?>
          <th class="py-2 px-2 sm:px-3 text-left text-xs font-semibold">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody class="dark:text-slate-300">
        <?php foreach ($attendances as $a): ?>
        <tr class="dark:border-slate-700">
          <td class="py-2 px-2 sm:px-3"><?= htmlspecialchars($a['full_name']) ?></td>
          <td class="py-2 px-2 sm:px-3"><?= htmlspecialchars(roleLabel($a['role'])) ?></td>
          <td class="py-2 px-2 sm:px-3"><?= htmlspecialchars($a['attendance_date']) ?></td>
          <td class="py-2 px-2 sm:px-3"><?= isset($a['check_in_time']) ? timeOnly($a['check_in_time']) : '-' ?></td>
          <td class="py-2 px-2 sm:px-3"><?= isset($a['check_out_time']) ? timeOnly($a['check_out_time']) : '-' ?></td>
          <td class="py-2 px-2 sm:px-3"><?= statusBadge($a['status']) ?></td>
          <td class="py-2 px-2 sm:px-3"><?= htmlspecialchars($a['today_plan'] ?? '-') ?></td>
          <td class="py-2 px-2 sm:px-3"><?= htmlspecialchars($a['notes'] ?? '-') ?></td>
          <td class="py-2 px-2 sm:px-3">
            <?php if (!empty($a['check_in_photo'])): ?>
              <a href="<?= assetUrl($a['check_in_photo']) ?>" target="_blank">
                <img src="<?= assetUrl($a['check_in_photo']) ?>" alt="" class="w-12 h-12 object-cover rounded" />
              </a>
            <?php else: ?>
              <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
            <?php endif; ?>
          </td>
          <td class="py-2 px-2 sm:px-3">
            <?php if (!empty($a['check_out_photo'])): ?>
              <a href="<?= assetUrl($a['check_out_photo']) ?>" target="_blank">
                <img src="<?= assetUrl($a['check_out_photo']) ?>" alt="" class="w-12 h-12 object-cover rounded" />
              </a>
            <?php else: ?>
              <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
            <?php endif; ?>
          </td>
          <td class="py-2 px-2 sm:px-3">
            <?php if (!empty($a['activities'])): ?>
              <div class="flex flex-wrap gap-1">
              <?php foreach ($a['activities'] as $actPhoto): ?>
                <a href="<?= assetUrl($actPhoto) ?>" target="_blank">
                  <img src="<?= assetUrl($actPhoto) ?>" class="w-10 h-10 object-cover rounded mb-1" />
                </a>
              <?php endforeach; ?>
              </div>
            <?php else: ?>
              <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
            <?php endif; ?>
          </td>
          <td class="py-2 px-2 sm:px-3">
            <?php
              $proofPath = '';
              $isLeaveStatus = in_array(trim($a['status'] ?? ''), ['Izin','Sakit','Cuti','Alpha']);
              if ($isLeaveStatus) {
                if (!empty($a['leave']['proof_path'])) {
                  $proofPath = $a['leave']['proof_path'];
                } elseif (!empty($a['proof_path'] ?? null)) {
                  $proofPath = $a['proof_path'];
                }
              }
            ?>
            <?php if (!empty($proofPath)): ?>
              <a href="<?= assetUrl($proofPath) ?>" target="_blank">
                <img src="<?= assetUrl($proofPath) ?>" alt="Bukti" class="w-12 h-12 object-cover rounded" />
              </a>
            <?php elseif ($isLeaveStatus): ?>
              <span class="text-xs text-gray-400 dark:text-gray-500">Tidak ada bukti</span>
            <?php endif; ?>
          </td>
          <?php if ($isAdmin && isset($a['id'])): ?>
          <td class="py-2 px-2 sm:px-3">
            <button class="edit-btn text-xs px-2 py-1 bg-yellow-500 hover:bg-yellow-600 text-white rounded"
              data-id="<?= $a['id'] ?>"
              data-today_plan="<?= htmlspecialchars($a['today_plan'] ?? '', ENT_QUOTES) ?>"
              data-notes="<?= htmlspecialchars($a['notes'] ?? '', ENT_QUOTES) ?>"
              data-status="<?= htmlspecialchars($a['status'] ?? '', ENT_QUOTES) ?>"
            >Edit</button>
          </td>
          <?php elseif ($isAdmin): ?>
          <td class="py-2 px-2 sm:px-3">
            <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if (count($attendances) === 0): ?>
        <tr><td colspan="<?= $isAdmin ? '13' : '12' ?>" class="text-center italic text-gray-400 dark:text-gray-500 py-3">Tidak ada data absen ditemukan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
<?php if (!($isAdmin && $search === '')): ?>
<?php if ($isAdmin && isset($_GET['date']) && $_GET['date'] !== date('Y-m-d')): ?>
  <?php $fromMonth = isset($_GET['fromMonth']) ? preg_replace('/[^0-9\-]/','', $_GET['fromMonth']) : ''; ?>
  <?php if ($fromMonth): ?>
    <div class="mb-3">
      <a class="inline-flex items-center gap-2 px-3 py-1 border border-slate-300 dark:border-slate-600 dark:text-white rounded hover:bg-slate-50 dark:hover:bg-slate-700 text-sm" href="?page=absen-list&amp;year=<?= isset($_GET['year'])? (int)$_GET['year'] : (int)date('Y') ?>&amp;month=<?= $fromMonth ?>">
        &larr; Kembali ke <?= htmlspecialchars(date('F Y', strtotime($fromMonth.'-01'))) ?>
      </a>
    </div>
  <?php endif; ?>
<?php endif; ?>
<div class="space-y-3">
<?php foreach ($attendances as $a): ?>
  <?php
    $isLeave = in_array(trim($a['status'] ?? ''), ['Izin','Sakit','Cuti','Alpha']);
  $profileUrl = !empty($a['user_id']) ? '?page=profile&user_id=' . (int)$a['user_id'] : '';
  $avatarSrc = resolveAvatarSrc($a['avatar'] ?? '');
  ?>
  <div class="attendance-card bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm p-3 flex items-start gap-3 hover:shadow-md transition<?= $profileUrl ? ' cursor-pointer' : '' ?>"<?= $profileUrl ? ' data-profile-url="' . htmlspecialchars($profileUrl) . '"' : '' ?>>
    <!-- Avatar user -->
    <img src="<?= htmlspecialchars($avatarSrc) ?>" class="w-12 h-12 rounded-full object-cover border border-slate-200 dark:border-slate-600" alt="avatar" />

    <!-- Detail -->
    <div class="flex-1 min-w-0">
      <div class="flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="font-semibold text-indigo-900 dark:text-indigo-300 text-sm truncate"><?= htmlspecialchars($a['full_name']) ?></div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate"><?= htmlspecialchars(roleLabel($a['role'])) ?></div>
        </div>
        <div class="hidden sm:flex items-center gap-2">
          <?= statusBadge($a['status']) ?>
        </div>
      </div>

      <?php if ($isLeave): ?>
        <div class="mt-2 flex flex-col gap-1">
          <div><?= statusBadge($a['status']) ?></div>
          <?php if (!empty($a['leave'])): ?>
            <div class="text-[11px] text-slate-600 dark:text-slate-400"><span class="text-slate-500 dark:text-slate-400">Rentang:</span> <?= htmlspecialchars(formatDateRange($a['leave']['start_date'], $a['leave']['end_date'])) ?></div>
            <?php if (!empty($a['leave']['reason'])): ?>
              <div class="text-[11px] text-slate-600 dark:text-slate-400"><span class="text-slate-500 dark:text-slate-400">Alasan:</span> <?= htmlspecialchars($a['leave']['reason']) ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php else: ?>
      <div class="mt-2 grid grid-cols-2 md:grid-cols-3 gap-3">
        <div class="text-xs">
          <div class="text-slate-500 dark:text-slate-400">Masuk</div>
          <div class="font-semibold text-indigo-900 dark:text-indigo-300"><?= timeOnly($a['check_in_time']) ?></div>
        </div>
        <div class="text-xs">
          <div class="text-slate-500 dark:text-slate-400">Pulang</div>
          <div class="font-semibold text-indigo-900 dark:text-indigo-300"><?= timeOnly($a['check_out_time']) ?></div>
        </div>
        <div class="text-xs md:col-span-1 col-span-2">
          <div class="text-slate-500 dark:text-slate-400 mb-1">Aktivitas</div>
          <?php if (!empty($a['activities'])): ?>
            <div class="flex flex-wrap gap-1">
              <?php foreach (array_slice($a['activities'],0,6) as $actPhoto): ?>
                <a href="<?= assetUrl($actPhoto) ?>" target="_blank" title="Activity">
                  <img src="<?= assetUrl($actPhoto) ?>" class="w-9 h-9 object-cover rounded border border-blue-100 dark:border-blue-900" />
                </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <span class="text-slate-400 dark:text-slate-500">-</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="mt-2 text-[11px] text-slate-600 dark:text-slate-400"><span class="text-slate-500 dark:text-slate-400">Plan:</span> <?= htmlspecialchars($a['today_plan'] ?: '-') ?></div>
      <div class="text-[11px] text-slate-600 dark:text-slate-400"><span class="text-slate-500 dark:text-slate-400">Catatan:</span> <?= htmlspecialchars($a['notes'] ?: '-') ?></div>
    </div>

  <div class="hidden sm:flex flex-col gap-1 ml-2">
      <?php if ($isLeave): ?>
        <?php
          $proofPath = '';
          if (!empty($a['leave']['proof_path'])) {
            $proofPath = $a['leave']['proof_path'];
          } elseif (!empty($a['proof_path'] ?? null)) {
            $proofPath = $a['proof_path'];
          }
        ?>
        <?php if (!empty($proofPath)): ?>
          <a href="<?= assetUrl($proofPath) ?>" target="_blank"><img src="<?= assetUrl($proofPath) ?>" class="w-20 h-20 object-cover rounded-lg border border-slate-200 dark:border-slate-600" alt="Bukti"></a>
        <?php else: ?>
          <div class="w-20 h-20 rounded-lg border border-dashed border-slate-200 dark:border-slate-600 text-[10px] text-slate-400 dark:text-slate-500 flex items-center justify-center">Tidak ada<br>bukti</div>
        <?php endif; ?>
      <?php else: ?>
      <?php if (!empty($a['check_in_photo'])): ?>
        <a href="<?= assetUrl($a['check_in_photo']) ?>" target="_blank"><img src="<?= assetUrl($a['check_in_photo']) ?>" class="w-14 h-14 object-cover rounded-lg border border-slate-200 dark:border-slate-600" alt="Foto Masuk"></a>
      <?php else: ?>
        <div class="w-14 h-14 rounded-lg border border-dashed border-slate-200 dark:border-slate-600 text-[10px] text-slate-400 dark:text-slate-500 flex items-center justify-center">-</div>
      <?php endif; ?>
      <?php if (!empty($a['check_out_photo'])): ?>
        <a href="<?= assetUrl($a['check_out_photo']) ?>" target="_blank"><img src="<?= assetUrl($a['check_out_photo']) ?>" class="w-14 h-14 object-cover rounded-lg border border-slate-200 dark:border-slate-600" alt="Foto Pulang"></a>
      <?php else: ?>
        <div class="w-14 h-14 rounded-lg border border-dashed border-slate-200 dark:border-slate-600 text-[10px] text-slate-400 dark:text-slate-500 flex items-center justify-center">-</div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if (count($attendances) === 0): ?>
  <div class="text-center text-slate-500 dark:text-slate-400 italic">Belum ada staff yang absen di tanggal ini.</div>
<?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.attendance-card[data-profile-url]').forEach(function (card) {
    card.addEventListener('click', function (event) {
      if (event.target.closest('a, button')) {
        return;
      }
      const url = card.getAttribute('data-profile-url');
      if (url) {
        window.location.href = url;
      }
    });
  });
});
</script>

<?php if ($isAdmin): ?>
<div id="editModal" class="fixed inset-0 bg-black/40 dark:bg-black/60 items-center justify-center z-50 hidden">
  <div class="bg-white dark:bg-slate-800 p-6 rounded-xl shadow-lg w-full max-w-xs relative">
    <h2 class="text-lg font-semibold mb-3 dark:text-white">Edit Absen</h2>
    <form id="editAttendanceForm">
      <input type="hidden" name="edit_attendance_modal" value="1">
      <input type="hidden" name="id" id="edit_id">
      <div class="mb-2">
        <label class="block text-sm font-medium dark:text-slate-300">Plan Hari Ini</label>
        <input type="text" name="today_plan" id="edit_today_plan" class="border border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded px-2 py-1 w-full">
      </div>
      <div class="mb-2">
        <label class="block text-sm font-medium dark:text-slate-300">Catatan</label>
        <textarea name="notes" id="edit_notes" class="border border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded px-2 py-1 w-full"></textarea>
      </div>
      <div class="mb-2">
        <label class="block text-sm font-medium dark:text-slate-300">Status</label>
        <select name="status" id="edit_status" class="border border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded px-2 py-1 w-full">
          <option value="">-</option>
          <option value="Hadir">Hadir</option>
          <option value="Terlambat">Terlambat</option>
          <option value="Not Checked Out">Not Checked Out</option>
          <option value="Izin">Izin</option>
          <option value="Sakit">Sakit</option>
          <option value="Alpha">Alpha</option>
          <option value="Cuti">Cuti</option>
          <option value="Lembur">Lembur</option>
        </select>
      </div>
      <div class="flex justify-end gap-2 mt-4">
        <button type="button" id="editCloseBtn" class="px-3 py-1 bg-gray-200 dark:bg-slate-700 dark:text-white rounded hover:bg-gray-300 dark:hover:bg-slate-600">Batal</button>
        <button type="submit" class="px-3 py-1 bg-indigo-700 hover:bg-indigo-600 text-white rounded">Simpan</button>
      </div>
    </form>
    <button id="editModalClose" class="absolute top-2 right-2 text-xl text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200">&times;</button>
    <div id="editModalAlert" class="text-sm text-green-700 dark:text-green-400 mt-2" style="display:none"></div>
  </div>
</div>

<script>
document.querySelectorAll('.edit-btn').forEach(btn => {
  btn.onclick = function() {
    document.getElementById('edit_id').value = this.dataset.id;
    document.getElementById('edit_today_plan').value = this.dataset.today_plan;
    document.getElementById('edit_notes').value = this.dataset.notes;
    document.getElementById('edit_status').value = this.dataset.status;
    const m = document.getElementById('editModal');
    m.classList.remove('hidden');
    m.classList.add('flex');
    document.getElementById('editModalAlert').style.display = 'none';
  };
});
document.getElementById('editCloseBtn').onclick =
document.getElementById('editModalClose').onclick = function() {
  const m = document.getElementById('editModal');
  m.classList.add('hidden');
  m.classList.remove('flex');
};

document.getElementById('editAttendanceForm').onsubmit = async function(e) {
  e.preventDefault();
  const form = e.target;
  const data = new FormData(form);
  const btn = form.querySelector('button[type="submit"]');
  btn.disabled = true;
  const resp = await fetch('', { method: "POST", body: data });
  btn.disabled = false;
  if ((await resp.text()).trim() === "OK") {
    document.getElementById('editModalAlert').textContent = "Berhasil disimpan! Silakan refresh/klik tampilkan.";
    document.getElementById('editModalAlert').style.display = '';
  }
};
</script>
<?php endif; ?>