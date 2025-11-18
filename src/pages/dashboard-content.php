<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/avatar.php';

// Ambil maksimal 4 absen HARI INI untuk preview dashboard agar tidak dobel dari izin multi-hari
$stmt = $pdo->prepare('
  SELECT a.*, u.full_name, u.avatar
  FROM attendances a 
  JOIN users u ON a.user_id = u.id 
  WHERE a.attendance_date = :today
  ORDER BY a.check_in_time IS NULL, a.check_in_time ASC, a.id DESC 
  LIMIT 4
');
$stmt->execute([':today' => date('Y-m-d')]);
$absenList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$role = $_SESSION['role'];

// Normalize relative paths to absolute under the web root for consistent loading
function ensureAbsolutePath($p) {
  if (!$p) return '';
  // Already absolute (http or starts with site root)
  if (preg_match('#^https?://#i', $p)) return $p;
  
  // Remove leading ./
  $p = preg_replace('#^\./#', '', $p);
  $p = ltrim($p, '/');
  
  // Detect environment
  $isLocalhost = (
      $_SERVER['HTTP_HOST'] === 'localhost' || 
      strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
      strpos($_SERVER['HTTP_HOST'], 'xampp') !== false
  );
  
  if ($isLocalhost) {
      return '/Artha-Solusi-Aditama-web/' . $p;
  } else {
      return '/' . $p;
  }
}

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

// Local avatar resolver for list items; uses stored path when present otherwise absolute default
function avatarUrl($user) {
  $avatarPath = getAvatarUrl($user);
  return htmlspecialchars(ensureAbsolutePath($avatarPath));
}
function timeOnly($dt) { return $dt ? date('H:i', strtotime($dt)) : '-'; }

// Role label mapping (digunakan di beberapa bagian)
$roleLabels = [
  'administrator' => 'Administrator',
  'technician_manager' => 'Manager Teknisi',
  'sales' => 'Sales',
  'technician' => 'Teknisi',
  'customer' => 'Customer',
];

// Query untuk mendapatkan data history tools terbaru dengan avatar
$history_query = "
    SELECT 
        tp.permit_type,
        tp.created_at,
        t.name as tool_name,
        u_from.full_name as from_user,
        u_from.avatar as from_avatar,
        u_to.full_name as to_user,
        u_to.avatar as to_avatar,
        t.tool_type
    FROM tool_permits tp
    JOIN tools t ON tp.tool_id = t.id
    JOIN users u_from ON tp.from_user_id = u_from.id
    JOIN users u_to ON tp.to_user_id = u_to.id
    WHERE tp.status = 'approved'
    ORDER BY tp.created_at DESC
    LIMIT 10
";

$history_result = $pdo->query($history_query);
$all_history = [];

if ($history_result) {
    while ($row = $history_result->fetch(PDO::FETCH_ASSOC)) {
        $all_history[] = $row;
    }
}

// Filter data berdasarkan jenis
$company_data = array_filter($all_history, function($item) {
    return $item['tool_type'] === 'company';
});

$project_data = array_filter($all_history, function($item) {
    return $item['permit_type'] === 'project';
});

$personal_data = array_filter($all_history, function($item) {
    return $item['tool_type'] === 'personal';
});

// Ambil 3 data terbaru untuk masing-masing kategori
$recent_company = array_slice($company_data, 0, 3);
$recent_project = array_slice($project_data, 0, 3);
$recent_personal = array_slice($personal_data, 0, 3);

// Cek role user saat ini
$isAdmin = ($_SESSION['role'] ?? '') === 'administrator';
?>

<?php
// Fetch a full user row locally to avoid partial $user from other includes
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$_SESSION['user_id']]);
$currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];

// Get proper avatar URL
$avatarPath = getAvatarUrl($currentUser);
$profileAvatarUrl = ensureAbsolutePath($avatarPath);

// Debug output
error_log("Dashboard Avatar Debug - User ID: " . ($_SESSION['user_id'] ?? 'none') . ", Avatar path: " . ($avatarPath ?? 'none') . ", Final URL: " . ($profileAvatarUrl ?? 'none'));
?>

<?php
// Tentukan jumlah kolom grid pada breakpoint lg sesuai role (admin:3, lainnya:2)
$topGridCols = $isAdmin ? 'lg:grid-cols-3' : 'lg:grid-cols-2';
?>

<div class="mx-auto my-6 grid grid-cols-1 md:grid-cols-2 <?= $topGridCols ?> gap-4 p-0">
    <!-- Card 1: Profile Singkat - Diperbaiki -->
    <div class="relative flex flex-col bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-600 rounded-lg p-6">
        <div class="flex flex-col items-center text-center">
  <img src="<?php echo $profileAvatarUrl; ?>" alt="Avatar" class="w-20 h-20 rounded-full object-cover mb-4 border-2 border-slate-200 dark:border-slate-600">
            <div>
                <h3 class="text-xl font-semibold text-slate-800 dark:text-white"><?php echo htmlspecialchars($currentUser['full_name']); ?></h3>
                <p class="text-slate-600 dark:text-gray-400 mt-1">@<?php echo htmlspecialchars($currentUser['username']); ?></p>
                <span class="inline-block mt-2 px-3 py-1 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-gray-300 text-sm rounded-full">
        <?php echo $roleLabels[$currentUser['role']] ?? ucfirst($currentUser['role']); ?>
                </span>
            </div>
        </div>
        <a href="dashboard.php?page=profile" class="mt-6 inline-flex items-center justify-center text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 font-medium">
            Lihat Profil Lengkap
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </a>
    </div>

    <!-- Card 2: Status Absen -->
  <div class="relative flex flex-col bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-600 rounded-lg p-6">
        <h3 class="text-lg font-semibold text-slate-800 dark:text-white mb-4 text-center">Status Kehadiran Hari Ini</h3>
        <?php
        // Query untuk mendapatkan status absen hari ini
        $today = date('Y-m-d');
        $attendanceStatus = 'Belum Absen';
        $statusClass = 'bg-yellow-100 text-yellow-800';
        
        try {
            // Query ke database untuk mendapatkan status absen menggunakan PDO
            $stmt = $pdo->prepare("SELECT status FROM attendances 
                                  WHERE user_id = :user_id AND attendance_date = :today");
            $stmt->execute([
                ':user_id' => $currentUser['id'],
                ':today' => $today
            ]);
            $attendanceData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($attendanceData) {
                $status = $attendanceData['status'];
                
                if ($status == 'Hadir') {
                    $attendanceStatus = 'Tepat Waktu';
                    $statusClass = 'bg-green-100 text-green-800';
                } elseif ($status == 'Terlambat') {
                    $attendanceStatus = 'Terlambat';
                    $statusClass = 'bg-orange-100 text-orange-800';
                } elseif ($status == 'Izin') {
                    $attendanceStatus = 'Izin';
                    $statusClass = 'bg-blue-100 text-blue-800';
                } elseif ($status == 'Sakit') {
                    $attendanceStatus = 'Sakit';
                    $statusClass = 'bg-red-100 text-red-800';
                } elseif ($status == 'Alpha') {
                    $attendanceStatus = 'Alpha';
                    $statusClass = 'bg-red-100 text-red-800';
                } elseif ($status == 'Cuti') {
                    $attendanceStatus = 'Cuti';
                    $statusClass = 'bg-purple-100 text-purple-800';
                } elseif ($status == 'Not Checked Out') {
                    $attendanceStatus = 'Belum Check Out';
                    $statusClass = 'bg-yellow-100 text-yellow-800';
                }
            }
        } catch (PDOException $e) {
            // Handle error, bisa ditambahkan logging di sini
            error_log("Error fetching attendance: " . $e->getMessage());
        }
        ?>
        <div class="flex items-center justify-center py-4">
            <span class="px-4 py-2 <?php echo $statusClass; ?> rounded-full text-sm font-medium">
                <?php echo $attendanceStatus; ?>
            </span>
        </div>
        <p class="text-sm text-slate-600 text-center mt-2">
            <?php echo date('d F Y'); ?>
        </p>
    </div>

    <!-- Card 3: Staff Online (Hanya untuk Administrator) -->
  <?php if ($currentUser['role'] === 'administrator'): ?>
  <div class="relative flex flex-col bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-600 rounded-lg p-6">
        <h3 class="text-lg font-semibold text-slate-800 dark:text-white mb-4 text-center">Staff Online</h3>
        <?php
        $onlineCount = 0;
        $onlineUsers = [];
        
        try {
            // Query untuk mendapatkan staff yang sedang online (dalam 15 menit terakhir)
            $onlineThreshold = date('Y-m-d H:i:s', strtotime('-15 minutes'));
            $stmt = $pdo->prepare("SELECT id, full_name, role, last_login FROM users 
                                  WHERE last_login >= :threshold AND id != :current_user_id AND is_active = 1
                                  ORDER BY last_login DESC");
            $stmt->execute([
                ':threshold' => $onlineThreshold,
                ':current_user_id' => $currentUser['id']
            ]);
            $onlineUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $onlineCount = count($onlineUsers);
        } catch (PDOException $e) {
            // Handle error
            error_log("Error fetching online users: " . $e->getMessage());
        }
        ?>
        <div class="flex items-center justify-center py-4">
            <div class="text-3xl font-bold text-blue-600 dark:text-blue-400"><?php echo $onlineCount; ?></div>
            <span class="ml-2 text-slate-700 dark:text-gray-300">orang sedang aktif</span>
        </div>
        
        <!-- Daftar staff yang sedang online -->
        <div class="mt-4 max-h-40 overflow-y-auto">
            <?php if ($onlineCount > 0): ?>
                <?php foreach ($onlineUsers as $onlineUser): ?>
                    <?php
                    $lastLoginTime = strtotime($onlineUser['last_login']);
                    $timeAgo = time() - $lastLoginTime;
                    
                    if ($timeAgo < 60) {
                        $timeText = 'Baru saja';
                    } elseif ($timeAgo < 3600) {
                        $timeText = floor($timeAgo / 60) . ' menit lalu';
                    } else {
                        $timeText = floor($timeAgo / 3600) . ' jam lalu';
                    }
                    ?>
                    <div class="flex items-center py-2 border-b border-slate-100 dark:border-slate-600 last:border-b-0">
                        <div class="w-3 h-3 rounded-full bg-green-500 mr-2"></div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($onlineUser['full_name']); ?></p>
                            <p class="text-xs text-slate-500 dark:text-gray-400"><?php echo $roleLabels[$onlineUser['role']] ?? $onlineUser['role']; ?> • <?php echo $timeText; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-sm text-slate-500 dark:text-gray-400 text-center py-2">Tidak ada staff yang online</p>
            <?php endif; ?>
        </div>
        
        <a href="dashboard.php?page=list-Staff" class="mt-4 inline-flex items-center justify-center text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 font-medium">
            Lihat Daftar Staff
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="dashboard-grid mt-12">
  <div class="dashboard-card chat-project p-4 flex flex-col bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg shadow-sm">
    <?php
    // Ambil jadwal berdasarkan tanggal yang dipilih; semua user bisa melihat semua jadwal dan daftar pesertanya
    // Admin bisa pilih tanggal bebas, technician cuman bisa lihat hari esok
    if ($isAdmin) {
        $selectedDate = isset($_GET['schedule_date']) ? $_GET['schedule_date'] : date('Y-m-d');
    } else {
        // Technician cuman bisa lihat hari esok
        $selectedDate = date('Y-m-d', strtotime('+1 day'));
    }
    ?>
    <div class="flex items-center justify-between mb-1">
      <div>
        <div class="dashboard-title text-lg font-semibold text-slate-800 dark:text-white mb-1">Jadwal Kerja</div>
        <div class="text-xs text-slate-500 dark:text-gray-400">
          <?php if ($isAdmin): ?>
            Tanggal: <?= date('d F Y', strtotime($selectedDate)) ?>
          <?php else: ?>
            Hari Esok: <?= date('d F Y', strtotime('+1 day')) ?>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($isAdmin): ?>
      <a href="/Artha-Solusi-Aditama-web/src/controllers/Schedules.php" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">+ Buat Jadwal</a>
      <?php endif; ?>
    </div>

    <?php if ($isAdmin): ?>
    <!-- Date Picker - Hanya untuk Admin -->
    <div class="mb-4">
      <form method="GET" class="flex gap-2 items-center">
        <label class="text-sm font-medium text-gray-900 dark:text-white">Pilih Tanggal:</label>
        <input type="date" name="schedule_date" value="<?= htmlspecialchars($selectedDate) ?>" class="border border-gray-300 dark:border-slate-600 rounded px-2 py-1 text-sm bg-white dark:bg-slate-700 text-gray-900 dark:text-white" onchange="this.form.submit()" />
      </form>
    </div>
    <?php endif; ?>

    <?php
    $grouped = [];
    try {
        $sql = "SELECT s.id, s.destination, s.details, s.schedule_date, au.full_name AS admin_name,
                       u.full_name AS participant
                FROM schedules s
                LEFT JOIN users au ON au.id = s.created_by
                INNER JOIN schedule_assignees sa ON sa.schedule_id = s.id
                INNER JOIN users u ON u.id = sa.user_id
                WHERE s.schedule_date = ?
                ORDER BY s.destination, u.full_name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$selectedDate]);
  while (isset($stmt) && ($r = $stmt->fetch(PDO::FETCH_ASSOC))) {
        $key = $r['id'];
        if (!isset($grouped[$key])) {
          $grouped[$key] = [
            'destination' => $r['destination'],
            'details' => $r['details'],
            'schedule_date' => $r['schedule_date'],
            'admin_name' => $r['admin_name'],
    'id' => $r['id'],
            'participants' => []
          ];
        }
        $grouped[$key]['participants'][] = $r['participant'];
      }
    } catch (PDOException $e) {
      $grouped = [];
    }
    ?>
    <?php
    // Show creator(s) once for the whole list
    if (!empty($grouped)) {
      $creatorNames = [];
      foreach ($grouped as $sc) {
        $nm = $sc['admin_name'] ?? 'Administrator';
        if ($nm !== '' && !in_array($nm, $creatorNames, true)) $creatorNames[] = $nm;
      }
      if (!empty($creatorNames)) {
        echo '<div class="text-xs text-slate-500 dark:text-gray-400 mb-2">Oleh: ' . htmlspecialchars(implode(', ', $creatorNames)) . '</div>';
      }
    }
    ?>
    <div class="flex-1 overflow-auto">
      <?php if (empty($grouped)): ?>
        <div class="text-sm text-slate-500 dark:text-gray-400 text-center py-6">Tidak ada jadwal pada tanggal <?= date('d F Y', strtotime($selectedDate)) ?>.</div>
      <?php else: ?>
        <div class="space-y-2">
          <?php foreach ($grouped as $sc): ?>
          <div class="py-2">
            <div class="flex items-start justify-between">
              <div class="font-medium text-slate-800 dark:text-white"><?= htmlspecialchars($sc['destination']) ?></div>
            <div class="text-xs text-slate-500 dark:text-gray-400"><?= date('d/m', strtotime($sc['schedule_date'])) ?></div>
            </div>
            <?php if ($isAdmin): ?>
            <div class="mt-1 flex gap-2">
              <a class="text-xs px-2 py-1 bg-yellow-500 hover:bg-yellow-600 text-white rounded" href="/Artha-Solusi-Aditama-web/src/controllers/Schedules.php?id=<?= (int)$sc['id'] ?>">Edit</a>
              <button class="text-xs px-2 py-1 bg-red-600 hover:bg-red-700 text-white rounded" data-delete-id="<?= (int)$sc['id'] ?>">Hapus</button>
            </div>
            <?php endif; ?>
            <?php if (!empty($sc['participants'])): ?>
            <div class="text-xs text-slate-600 dark:text-gray-400 mt-1">
              <ul class="list-disc ml-5">
                <?php foreach ($sc['participants'] as $p): ?>
                  <li><?= htmlspecialchars($p) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>
            <?php if (!empty($sc['details'])): ?>
            <div class="text-sm text-slate-600 dark:text-gray-400 mt-1"><?= nl2br(htmlspecialchars($sc['details'])) ?></div>
            <?php endif; ?>
            <div class="border-b border-slate-200 dark:border-slate-600 mt-2"></div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($isAdmin): ?>
  <script>
    document.addEventListener('click', function(e){
      const btn = e.target.closest('[data-delete-id]');
      if (!btn) return;
      if (!confirm('Hapus jadwal ini?')) return;
      const id = btn.getAttribute('data-delete-id');
      const form = new URLSearchParams();
      form.set('id', id);
      form.set('csrf', <?= json_encode($_SESSION['csrf'] ?? '') ?>);
      fetch('/Artha-Solusi-Aditama-web/src/action/delete_schedule.php', { method: 'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: form.toString() })
       .then(r=>r.json()).then(j=>{ if(j.success){ location.reload(); } else { alert(j.message||'Gagal menghapus'); } });
    });
  </script>
  <?php endif; ?>
  
  <!-- Tools Section - 3 bagian terpisah dengan gap -->
  <div class="dashboard-card tools p-0 relative group bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg shadow-sm">
    <div class="w-full h-full flex flex-col items-stretch justify-center p-3 space-y-6">
      
      <!-- Company Tools -->
      <div class="py-3">
        <div class="flex items-center gap-2 mb-2">
          <span class="text-xl">🏢</span>
          <h3 class="font-semibold text-indigo-900 dark:text-indigo-300">Company Tools</h3>
          <span class="text-xs bg-indigo-100 dark:bg-indigo-900/30 text-indigo-800 dark:text-indigo-300 px-2 py-1 rounded-full"><?= count($company_data) ?> Transaksi</span>
        </div>
        <div class="border-t border-gray-200 dark:border-slate-600 mb-3"></div>
        
        <div class="flex flex-col gap-2">
          <?php if (!empty($recent_company)): ?>
            <?php foreach ($recent_company as $item): ?>
            <div class="border border-indigo-100 dark:border-indigo-900/30 rounded-lg bg-white dark:bg-slate-700 p-2 flex flex-col gap-1">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <div class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center overflow-hidden border border-indigo-200 dark:border-indigo-800">
                    <img src='<?= !empty($item['to_avatar']) ? htmlspecialchars(ensureAbsolutePath($item["to_avatar"])) : "/Artha-Solusi-Aditama-web/public/assets/images/avatar-default.png" ?>' alt="avatar" class="object-cover w-full h-full" />
                  </div>
                  <span class="font-medium text-gray-800 dark:text-gray-200 text-xs"><?= htmlspecialchars($item['to_user']) ?></span>
                </div>
                <span class="text-gray-400 dark:text-gray-500 text-xs"><?= date('d M Y', strtotime($item['created_at'])) ?></span>
              </div>
              <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">
                <?= $item['permit_type'] === 'loan' ? 'Pinjam' : ($item['permit_type'] === 'handover' ? 'Serah Terima' : 'Project') ?>
                <strong><?= htmlspecialchars($item['tool_name']) ?></strong>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="border border-indigo-100 dark:border-indigo-900/30 rounded-lg bg-white dark:bg-slate-700 p-2 text-center text-[11px] text-gray-500 dark:text-gray-400">
              Tidak ada history company tools
            </div>
          <?php endif; ?>
        </div>
      </div>
      
      <!-- Project Tools -->
      <div class="py-3">
        <div class="flex items-center gap-2 mb-2">
          <span class="text-xl">📂</span>
          <h3 class="font-semibold text-indigo-900 dark:text-indigo-300">Project Tools</h3>
          <span class="text-xs bg-purple-100 dark:bg-purple-900/30 text-purple-800 dark:text-purple-300 px-2 py-1 rounded-full"><?= count($project_data) ?> Active</span>
        </div>
        <div class="border-t border-gray-200 dark:border-slate-600 mb-3"></div>
        
        <div class="flex flex-col gap-2">
          <?php if (!empty($recent_project)): ?>
            <?php foreach ($recent_project as $item): ?>
            <div class="border border-purple-100 dark:border-purple-900/30 rounded-lg bg-white dark:bg-slate-700 p-2 flex flex-col gap-1">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <div class="w-6 h-6 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center overflow-hidden border border-purple-200 dark:border-purple-800">
                    <img src='<?= !empty($item['to_avatar']) ? htmlspecialchars(ensureAbsolutePath($item["to_avatar"])) : "/Artha-Solusi-Aditama-web/public/assets/images/avatar-default.png" ?>' alt="avatar" class="object-cover w-full h-full" />
                  </div>
                  <span class="font-medium text-gray-800 dark:text-gray-200 text-xs"><?= htmlspecialchars($item['to_user']) ?></span>
                </div>
                <span class="text-gray-400 dark:text-gray-500 text-xs"><?= date('d M Y', strtotime($item['created_at'])) ?></span>
              </div>
              <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">
                Project
                <strong><?= htmlspecialchars($item['tool_name']) ?></strong>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="border border-purple-100 dark:border-purple-900/30 rounded-lg bg-white dark:bg-slate-700 p-2 text-center text-[11px] text-gray-500 dark:text-gray-400">
              Tidak ada history project tools
            </div>
          <?php endif; ?>
        </div>
      </div>
      
  <!-- Personal Tools - Hanya ditampilkan jika bukan administrator -->
  <?php if ($role !== 'administrator'): ?>
      <div class="py-3">
        <div class="flex items-center gap-2 mb-2">
          <span class="text-xl">👤</span>
          <h3 class="font-semibold text-indigo-900 dark:text-indigo-300">Personal Tools</h3>
          <span class="text-xs bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 px-2 py-1 rounded-full"><?= count($personal_data) ?> Checked</span>
        </div>
        <div class="border-t border-gray-200 dark:border-slate-600 mb-3"></div>
        
        <div class="flex flex-col gap-2">
          <?php if (!empty($recent_personal)): ?>
            <?php foreach ($recent_personal as $item): ?>
            <div class="border border-green-100 dark:border-green-900/30 rounded-lg bg-white dark:bg-slate-700 p-2 flex flex-col gap-1">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <div class="w-6 h-6 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center overflow-hidden border border-green-200 dark:border-green-800">
  <img src='<?= !empty($item['to_avatar']) ? htmlspecialchars(ensureAbsolutePath($item["to_avatar"])) : "/Artha-Solusi-Aditama-web/public/assets/images/avatar-default.png" ?>' alt="avatar" class="object-cover w-full h-full" />
                  </div>
                  <span class="font-medium text-gray-800 dark:text-gray-200 text-xs"><?= htmlspecialchars($item['to_user']) ?></span>
                </div>
                <span class="text-gray-400 dark:text-gray-500 text-xs"><?= date('d M Y', strtotime($item['created_at'])) ?></span>
              </div>
              <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">
                <?= $item['permit_type'] === 'loan' ? 'Pinjam' : ($item['permit_type'] === 'handover' ? 'Serah Terima' : 'Project') ?>
                <strong><?= htmlspecialchars($item['tool_name']) ?></strong>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="border border-green-100 dark:border-green-900/30 rounded-lg bg-white dark:bg-slate-700 p-2 text-center text-[11px] text-gray-500 dark:text-gray-400">
              Tidak ada history personal tools
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    
    <!-- Link ke detail - DIPINDAH KE BAWAH CARD -->
    <div class="absolute bottom-4 left-0 right-0 text-center">
      <a href="dashboard.php?page=tool-history" class="text-xs text-indigo-500 dark:text-indigo-400 hover:underline">
        Lihat semua history tools &rarr;
      </a>
    </div>
  </div>

  <!-- Absen Section with clickable overlay -->
  <div class="dashboard-card absen p-0 relative group bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg shadow-sm" style="cursor:pointer;" onclick="window.location.href='dashboard.php?page=absen-list'">
    <div class="w-full h-full flex flex-col items-stretch justify-center p-3">
      <div class="grid grid-cols-2 grid-rows-2 gap-3 w-full h-full min-h-[320px] min-w-[320px]">
        <?php foreach ($absenList as $absen) { 
              $status = trim($absen['status'] ?? '');
              $isLeave = in_array($status, ['Izin','Sakit','Cuti','Alpha']);
        ?>
          <div class="border border-indigo-200 dark:border-indigo-900/30 rounded-2xl bg-white dark:bg-slate-700 shadow-md hover:shadow-lg transition-all duration-200 p-2 flex flex-col gap-2 items-center min-h-[120px] min-w-[120px] aspect-square group relative overflow-hidden">
            <div class="absolute right-2 top-2 opacity-10 text-3xl font-black select-none pointer-events-none group-hover:opacity-20 transition">🕒</div>
            <div class="flex items-center gap-2 w-full">
              <div class="w-7 h-7 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center overflow-hidden border border-indigo-200 dark:border-indigo-800">
                <img src='<?= avatarUrl($absen) ?>' alt="avatar" class="object-cover w-full h-full" />
              </div>
              <div class="flex-1">
                <div class="font-semibold text-indigo-900 dark:text-indigo-300 text-xs leading-tight group-hover:text-indigo-700 dark:group-hover:text-indigo-400 transition"> <?= htmlspecialchars($absen['full_name']) ?> </div>
                <div class="text-[10px] text-indigo-500 dark:text-indigo-400 group-hover:text-indigo-700 dark:group-hover:text-indigo-300 transition">
                  <?= isset($absen['attendance_date']) ? date('d M Y', strtotime($absen['attendance_date'])) : '-' ?>
                </div>
              </div>
            </div>
            <?php if ($isLeave): ?>
              <div class="w-full mt-1 flex items-center justify-center">
                <?php
                  $map = [
                    'Izin' => 'bg-blue-100 text-blue-800',
                    'Sakit' => 'bg-red-100 text-red-800',
                    'Cuti' => 'bg-purple-100 text-purple-800',
                    'Alpha' => 'bg-gray-200 text-gray-700'
                  ];
                  $cls = $map[$status] ?? 'bg-gray-100 text-gray-700';
                ?>
                <span class="px-2 py-1 rounded-full text-[11px] font-semibold <?= $cls ?>"><?= htmlspecialchars($status ?: '-') ?></span>
              </div>
            <?php else: ?>
              <div class="flex gap-2 w-full justify-between mt-1">
                <div class="flex flex-col items-center flex-1">
                  <div class="text-[10px] text-indigo-700 dark:text-indigo-400 mb-0.5">Masuk</div>
                  <div class="text-xs font-bold text-indigo-900 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/30 rounded px-2 py-0.5 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/50 transition">
                    <?= htmlspecialchars(timeOnly($absen['check_in_time'])) ?>
                  </div>
                </div>
                <div class="flex flex-col items-center flex-1">
                  <div class="text-[10px] text-indigo-700 dark:text-indigo-400 mb-0.5">Pulang</div>
                  <div class="text-xs font-bold text-indigo-900 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/30 rounded px-2 py-0.5 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/50 transition">
                    <?= htmlspecialchars(timeOnly($absen['check_out_time'])) ?>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php } ?>
        <?php for ($i = count($absenList); $i < 4; $i++) { ?>
          <div class="border border-dashed border-indigo-100 dark:border-indigo-900/30 rounded-2xl bg-gray-50 dark:bg-slate-700 flex items-center justify-center text-indigo-200 dark:text-indigo-700 text-xs min-h-[120px]">Kosong</div>
        <?php } ?>
      </div>
      <a href="dashboard.php?page=absen-list" class="text-xs text-indigo-500 dark:text-indigo-400 text-center mt-2 hover:underline block">Lihat semua absen hari ini &rarr;</a>
    </div>
  </div>
  
  <div class="dashboard-card report bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg shadow-sm">
    <div class="p-6 h-full flex flex-col">
      <div class="flex items-center justify-between mb-4">
        <div class="dashboard-title text-left text-lg font-semibold text-slate-800 dark:text-white">📋 Report Terbaru</div>
        <a href="dashboard.php?page=report" class="text-xs text-indigo-500 dark:text-indigo-400 hover:underline">Lihat Semua &rarr;</a>
      </div>
      <div class="flex-1 overflow-auto space-y-2">
        <?php
        // Reports are stored in JSON file, not database
        $reportsDir = $_SERVER['DOCUMENT_ROOT'] . '/Artha-Solusi-Aditama-web/public/assets/uploads/reports/';
        $reportsIndexFile = $reportsDir . 'index.json';
        $reports = [];
        
        if (file_exists($reportsIndexFile)) {
          $json = @file_get_contents($reportsIndexFile);
          $arr = json_decode($json, true);
          if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) {
            // Sort by created_at DESC and limit to 5
            usort($arr, function($a, $b) {
              return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
            });
            $reports = array_slice($arr, 0, 5);
          }
        }
        
        if (count($reports) > 0):
          foreach ($reports as $rep):
            $creatorId = $rep['creator_id'] ?? 0;
            $creatorName = $rep['creator_name'] ?? 'Unknown';
            $createdAt = $rep['created_at'] ?? '';
            $reportNumber = $rep['report_number'] ?? $rep['report_number_compact'] ?? 'N/A';
            
            // Fetch avatar from users table if creator_id exists
            $avatarUrl = 'public/assets/images/default-avatar.png';
            if ($creatorId > 0) {
              try {
                $userStmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
                $userStmt->execute([$creatorId]);
                $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
                if ($userData && !empty($userData['avatar'])) {
                  $avatarUrl = $userData['avatar'];
                }
              } catch (Exception $e) {
                // Ignore avatar fetch errors
              }
            }
        ?>
          <div class="border border-gray-200 dark:border-slate-600 rounded-lg p-3 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
            <div class="flex items-start gap-3">
              <img src="<?= htmlspecialchars($avatarUrl) ?>" class="w-8 h-8 rounded-full object-cover" alt="avatar">
              <div class="flex-1 min-w-0">
                <div class="font-medium text-sm text-gray-900 dark:text-white truncate"><?= htmlspecialchars($reportNumber) ?></div>
                <div class="text-xs text-gray-500 dark:text-gray-400"><?= htmlspecialchars($creatorName) ?></div>
                <div class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= htmlspecialchars($createdAt) ?></div>
              </div>
              <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300">
                Submitted
              </span>
            </div>
          </div>
        <?php 
          endforeach;
        else: 
        ?>
          <div class="text-center text-gray-400 dark:text-gray-500 py-8">
            <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <p class="text-sm">Belum ada report</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>