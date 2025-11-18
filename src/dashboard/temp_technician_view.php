<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// ==== UTIL ====
function assetUrl($rel) {
    if (!$rel) return '';
    $rel = ltrim($rel, '/');
    // If path starts with 'uploads/', prepend with 'public/assets/'
    if (strpos($rel, 'uploads/') === 0) {
        $rel = 'public/assets/' . $rel;
    }
    $parts = explode('/', $rel);
    return implode('/', array_map('rawurlencode', $parts));
}
function timeOnly($dt) { return $dt ? date('H:i', strtotime($dt)) : '-'; }
function roleLabel($role) { return $role ? ucwords(str_replace('_',' ',$role)) : 'Staff'; }
function statusBadge($status) {
    if (!$status) return '<span class="px-2 py-1 rounded-full text-xs bg-gray-300 text-gray-700">-</span>';
    $map = [
        'Hadir' => 'bg-green-100 text-green-700',
        'Terlambat' => 'bg-yellow-100 text-yellow-700',
        'Pulang Cepat' => 'bg-orange-100 text-orange-700',
        'Izin' => 'bg-blue-100 text-blue-700',
        'Sakit' => 'bg-blue-200 text-blue-800',
        'Alpha' => 'bg-red-100 text-red-700',
        'Cuti' => 'bg-purple-100 text-purple-700',
        'Lembur' => 'bg-indigo-100 text-indigo-700'
    ];
    $cls = $map[$status] ?? 'bg-gray-100 text-gray-700';
    return '<span class="px-2 py-1 rounded-full text-xs font-semibold '.$cls.'">'.htmlspecialchars($status).'</span>';
}

// Small helper for date range formatting
function formatDateRange($start, $end) {
  if (!$start && !$end) return '-';
  if ($start && !$end) return date('d M Y', strtotime($start));
  if (!$start && $end) return date('d M Y', strtotime($end));
  $s = date('d M Y', strtotime($start));
  $e = date('d M Y', strtotime($end));
  return $s === $e ? $s : ($s . ' — ' . $e);
}

// Role helper
$roleStr = strtolower(trim($user['role'] ?? ($_SESSION['role'] ?? '')));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);

// ==== QUERY ====
$currentUserId = (int)($user['id'] ?? ($_SESSION['user_id'] ?? 0));
// Query daftar absen milik sendiri (izin/sakit/cuti/alpha) untuk teknisi
$myLeaves = [];
if (!$isAdmin) {
  $stmt = $pdo->prepare("
    SELECT a.*, u.full_name, u.role, u.avatar
    FROM attendances a
    JOIN users u ON a.user_id = u.id
    WHERE a.user_id = ? AND a.status IN ('Izin','Sakit','Cuti','Alpha')
    ORDER BY a.attendance_date DESC
  ");
  $stmt->execute([$currentUserId]);
  $myLeaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$search = trim($_GET['search'] ?? '');
$selectedDate = isset($_GET['date']) && $_GET['date'] ? $_GET['date'] : date('Y-m-d');
$viewDetail = isset($_GET['view']) && $_GET['view'] === 'detail';
$viewHistory = isset($_GET['view']) && $_GET['view'] === 'history';
// Admin navigation params
$year = isset($_GET['year']) ? max(1970, (int)$_GET['year']) : (int)date('Y');
$monthParam = trim($_GET['month'] ?? ''); // format YYYY-MM
$adminMonthStart = $monthParam ? $monthParam.'-01' : date('Y-m-01');
$adminMonthEnd = date('Y-m-t', strtotime($adminMonthStart));
$monthCounts = []; // Initialize month counts array
$dayCounts = []; // Initialize day counts array
$suppress_list = false; // when admin uses month/day overview, we hide the daily list below

if ($search !== '') {
    $stmt = $pdo->prepare("
      SELECT a.*, u.full_name, u.role, u.avatar
      FROM attendances a
      JOIN users u ON a.user_id = u.id
      WHERE u.full_name LIKE ?
      ORDER BY a.attendance_date DESC, a.check_in_time ASC
    ");
    $stmt->execute(['%' . $search . '%']);
    $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $searching = true;
} else {
    // Get both attendance records and approved leave requests for the selected date
    // Use LEFT JOIN to avoid duplicates - if attendance exists, don't include leave request
    $stmt = $pdo->prepare("
      SELECT a.*, u.full_name, u.role, u.avatar
      FROM attendances a
      JOIN users u ON a.user_id = u.id
      WHERE a.attendance_date = ?
      ORDER BY a.check_in_time ASC
    ");
    $stmt->execute([$selectedDate]);
    $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Only get leave requests that DON'T have corresponding attendance records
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

    // Merge attendance and leave request data (only leave requests without attendance records)
    $attendances = array_merge($attendances, $leaveRequests);
    $searching = true;
}
foreach ($attendances as &$a) {
    // Ensure status is valid and properly formatted
    $status = trim($a['status'] ?? '');
    if (empty($status) || !in_array($status, ['Hadir', 'Terlambat', 'Pulang Cepat', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Lembur'])) {
        $a['status'] = 'Alpha'; // Default to Alpha if status is invalid
    }

    // Skip activity photos for leave requests (they don't have attendance_id)
    if (!isset($a['id'])) {
        $a['activities'] = [];
        // For leave requests, create leave details from the merged data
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

  // Attach leave request details if this attendance is a leave day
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

// Get list of all technicians for summary calculation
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

<script src="https://cdn.tailwindcss.com/3.4.17"></script>

<?php if ($isAdmin): ?>
<!-- Admin View -->
<?php if ($searching): ?>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-indigo-200 bg-white rounded-xl shadow text-xs sm:text-sm">
      <thead>
        <tr class="bg-indigo-100 text-indigo-900">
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
      <tbody>
        <?php foreach ($attendances as $a): ?>
        <tr>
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
              <span class="text-xs text-gray-400">-</span>
            <?php endif; ?>
          </td>
          <td class="py-2 px-2 sm:px-3">
            <?php if (!empty($a['check_out_photo'])): ?>
              <a href="<?= assetUrl($a['check_out_photo']) ?>" target="_blank">
                <img src="<?= assetUrl($a['check_out_photo']) ?>" alt="" class="w-12 h-12 object-cover rounded" />
              </a>
            <?php else: ?>
              <span class="text-xs text-gray-400">-</span>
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
              <span class="text-xs text-gray-400">-</span>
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
              <span class="text-xs text-gray-400">Tidak ada bukti</span>
            <?php endif; ?>
          </td>
          <?php if ($isAdmin && isset($a['id'])): ?>
          <td class="py-2 px-2 sm:px-3">
            <button class="edit-btn text-xs px-2 py-1 bg-yellow-500 text-white rounded"
              data-id="<?= $a['id'] ?>"
              data-today_plan="<?= htmlspecialchars($a['today_plan'] ?? '', ENT_QUOTES) ?>"
              data-notes="<?= htmlspecialchars($a['notes'] ?? '', ENT_QUOTES) ?>"
              data-status="<?= htmlspecialchars($a['status'] ?? '', ENT_QUOTES) ?>"
            >Edit</button>
          </td>
          <?php elseif ($isAdmin): ?>
          <td class="py-2 px-2 sm:px-3">
            <span class="text-xs text-gray-400">-</span>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if (count($attendances) === 0): ?>
        <tr><td colspan="<?= $isAdmin ? '13' : '12' ?>" class="text-center italic text-gray-400 py-3">Tidak ada data absen ditemukan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
<?php if (!($isAdmin && $search === '')): ?>
<!-- Mode default (bukan pencarian): tampilkan sebagai list rapi, bukan grid kotak-kotak -->
<?php if ($isAdmin && isset($_GET['date']) && $_GET['date'] !== date('Y-m-d')): ?>
  <?php $fromMonth = isset($_GET['fromMonth']) ? preg_replace('/[^0-9\-]/','', $_GET['fromMonth']) : ''; ?>
  <?php if ($fromMonth): ?>
    <div class="mb-3">
      <a class="inline-flex items-center gap-2 px-3 py-1 border rounded hover:bg-slate-50 text-sm" href="?page=absen-list&amp;year=<?= isset($_GET['year'])? (int)$_GET['year'] : (int)date('Y') ?>&amp;month=<?= $fromMonth ?>">
        &larr; Kembali ke <?= htmlspecialchars(date('F Y', strtotime($fromMonth.'-01'))) ?>
      </a>
    </div>
  <?php endif; ?>
<?php endif; ?>
<div class="space-y-3">
<?php foreach ($attendances as $a): ?>
  <?php $isLeave = in_array(trim($a['status'] ?? ''), ['Izin','Sakit','Cuti','Alpha']); ?>
  <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-3 flex items-start gap-3 hover:shadow-md transition">
    <!-- Avatar user -->
    <img src="<?= assetUrl($a['avatar']) ?>" class="w-12 h-12 rounded-full object-cover border border-slate-200" alt="avatar" />

    <!-- Detail -->
    <div class="flex-1 min-w-0">
      <div class="flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="font-semibold text-indigo-900 text-sm truncate"><?= htmlspecialchars($a['full_name']) ?></div>
          <div class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars(roleLabel($a['role'])) ?></div>
        </div>
        <div class="hidden sm:flex items-center gap-2">
          <?= statusBadge($a['status']) ?>
        </div>
      </div>

      <?php if ($isLeave): ?>
        <div class="mt-2 flex flex-col gap-1">
          <div><?= statusBadge($a['status']) ?></div>
          <?php if (!empty($a['leave'])): ?>
            <div class="text-[11px] text-slate-600"><span class="text-slate-500">Rentang:</span> <?= htmlspecialchars(formatDateRange($a['leave']['start_date'], $a['leave']['end_date'])) ?></div>
            <?php if (!empty($a['leave']['reason'])): ?>
              <div class="text-[11px] text-slate-600"><span class="text-slate-500">Alasan:</span> <?= htmlspecialchars($a['leave']['reason']) ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php else: ?>
      <div class="mt-2 grid grid-cols-2 md:grid-cols-3 gap-3">
        <div class="text-xs">
          <div class="text-slate-500">Masuk</div>
          <div class="font-semibold text-indigo-900"><?= timeOnly($a['check_in_time']) ?></div>
        </div>
        <div class="text-xs">
          <div class="text-slate-500">Pulang</div>
          <div class="font-semibold text-indigo-900"><?= timeOnly($a['check_out_time']) ?></div>
        </div>
        <div class="text-xs md:col-span-1 col-span-2">
          <div class="text-slate-500 mb-1">Aktivitas</div>
          <?php if (!empty($a['activities'])): ?>
            <div class="flex flex-wrap gap-1">
              <?php foreach (array_slice($a['activities'],0,6) as $actPhoto): ?>
                <a href="<?= assetUrl($actPhoto) ?>" target="_blank" title="Activity">
                  <img src="<?= assetUrl($actPhoto) ?>" class="w-9 h-9 object-cover rounded border border-blue-100" />
                </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <span class="text-slate-400">-</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="mt-2 text-[11px] text-slate-600"><span class="text-slate-500">Plan:</span> <?= htmlspecialchars($a['today_plan'] ?: '-') ?></div>
      <div class="text-[11px] text-slate-600"><span class="text-slate-500">Catatan:</span> <?= htmlspecialchars($a['notes'] ?: '-') ?></div>
    </div>

    <!-- Foto CI/CO atau bukti izin di kanan -->
  <div class="hidden sm:flex flex-col gap-1 ml-2">
      <?php if ($isLeave): ?>
        <?php
          // Check proof_path from leave data or direct from merged leave request
          $proofPath = '';
          if (!empty($a['leave']['proof_path'])) {
            $proofPath = $a['leave']['proof_path'];
          } elseif (!empty($a['proof_path'] ?? null)) {
            $proofPath = $a['proof_path'];
          }
        ?>
        <?php if (!empty($proofPath)): ?>
          <a href="<?= assetUrl($proofPath) ?>" target="_blank"><img src="<?= assetUrl($proofPath) ?>" class="w-20 h-20 object-cover rounded-lg border border-slate-200" alt="Bukti"></a>
        <?php else: ?>
          <div class="w-20 h-20 rounded-lg border border-dashed border-slate-200 text-[10px] text-slate-400 flex items-center justify-center">Tidak ada<br>bukti</div>
        <?php endif; ?>
      <?php else: ?>
      <?php if (!empty($a['check_in_photo'])): ?>
        <a href="<?= assetUrl($a['check_in_photo']) ?>" target="_blank"><img src="<?= assetUrl($a['check_in_photo']) ?>" class="w-14 h-14 object-cover rounded-lg border border-slate-200" alt="Foto Masuk"></a>
      <?php else: ?>
        <div class="w-14 h-14 rounded-lg border border-dashed border-slate-200 text-[10px] text-slate-400 flex items-center justify-center">-</div>
      <?php endif; ?>
      <?php if (!empty($a['check_out_photo'])): ?>
        <a href="<?= assetUrl($a['check_out_photo']) ?>" target="_blank"><img src="<?= assetUrl($a['check_out_photo']) ?>" class="w-14 h-14 object-cover rounded-lg border border-slate-200" alt="Foto Pulang"></a>
      <?php else: ?>
        <div class="w-14 h-14 rounded-lg border border-dashed border-slate-200 text-[10px] text-slate-400 flex items-center justify-center">-</div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if (count($attendances) === 0): ?>
  <div class="text-center text-slate-500 italic">Belum ada staff yang absen di tanggal ini.</div>
<?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php else: ?>
<!-- Technician View -->
<div class="mt-6 bg-white border border-slate-200 rounded-xl p-4">
  <div class="flex items-center justify-between mb-4">
    <div class="font-semibold text-slate-800">Ringkasan Absensi Hari Ini</div>
    <div class="text-sm text-slate-500"><?= date('l, d F Y') ?></div>
  </div>

  <?php
  // Hitung summary attendance hari ini untuk technician
  $today = date('Y-m-d');
  $todayAttendances = array_filter($attendances, function($a) use ($today) {
    return $a['attendance_date'] === $today;
  });

  $totalTechnicians = count($technicianList ?? []);
  $presentToday = count(array_filter($todayAttendances, function($a) {
    return in_array($a['status'], ['Hadir', 'Terlambat']);
  }));
  $absentToday = $totalTechnicians - $presentToday;
  ?>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
    <div class="text-center">
      <div class="text-2xl font-bold text-green-600"><?= $presentToday ?></div>
      <div class="text-sm text-slate-500">Hadir</div>
    </div>
    <div class="text-center">
      <div class="text-2xl font-bold text-red-600"><?= $absentToday ?></div>
      <div class="text-sm text-slate-500">Tidak Hadir</div>
    </div>
    <div class="text-center">
      <div class="text-2xl font-bold text-blue-600"><?= $totalTechnicians ?></div>
      <div class="text-sm text-slate-500">Total Teknisi</div>
    </div>
    <div class="text-center">
      <div class="text-2xl font-bold text-indigo-600"><?= round($presentToday / max($totalTechnicians, 1) * 100) ?>%</div>
      <div class="text-sm text-slate-500">Persentase</div>
    </div>
  </div>

  <!-- Button untuk Detail View -->
  <div class="text-center">
    <a href="?page=absen-list&view=detail&date=<?= $today ?>" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
      </svg>
      Lihat Detail Absensi
    </a>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($myLeaves)): ?>
<!-- My Leave Requests Section -->
<div class="mt-6 bg-white border border-slate-200 rounded-xl p-4">
  <div class="font-semibold text-slate-800 mb-4">Riwayat Izin Saya</div>
  <div class="space-y-3">
    <?php foreach ($myLeaves as $leave): ?>
      <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
        <div class="flex items-center justify-between mb-2">
          <div class="font-medium text-slate-800"><?= htmlspecialchars($leave['full_name']) ?></div>
          <div class="text-sm text-slate-500"><?= htmlspecialchars(formatDateRange($leave['attendance_date'], $leave['attendance_date'])) ?></div>
        </div>
        <div class="text-sm text-slate-600">
          <span class="font-medium">Status:</span> <?= statusBadge($leave['status']) ?>
        </div>
        <?php if (!empty($leave['notes'])): ?>
          <div class="text-sm text-slate-600 mt-1">
            <span class="font-medium">Catatan:</span> <?= htmlspecialchars($leave['notes']) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

