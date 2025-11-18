<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

@date_default_timezone_set('Asia/Jakarta');

// Only admin
if (($user['role'] ?? '') !== 'administrator') {
  http_response_code(403);
  echo '<div class="p-4 text-red-600">Akses ditolak: Halaman khusus administrator.</div>';
  exit;
}

// Helpers
function unlink_safe($relPath) {
  if (!$relPath) return false;
  $basePath = realpath(__DIR__ . '/../../');
  if ($basePath === false) $basePath = __DIR__ . '/../../';
  $abs = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($relPath, '/'));
  if (is_file($abs)) {
    @unlink($abs);
    return true;
  }
  return false;
}

$errors = [];
$messages = [];

// Load users for selector
$users = [];
try {
  $q = $pdo->query("SELECT id, full_name, username, role FROM users WHERE is_active = 1 ORDER BY full_name ASC");
  $users = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { /* noop */ }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $mode = $_POST['mode'] ?? 'full'; // 'full' | 'checkout_only'
  $target = $_POST['target'] ?? 'single'; // 'single' | 'all'
  $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
  $dateType = $_POST['date_type'] ?? 'single'; // 'single' | 'range'
  $date = trim($_POST['date'] ?? '');
  $dateFrom = trim($_POST['date_from'] ?? '');
  $dateTo = trim($_POST['date_to'] ?? '');
  $confirm = trim($_POST['confirm'] ?? '');

  if ($confirm !== 'RESET') {
    $errors[] = 'Konfirmasi tidak valid. Ketik tepat: RESET.';
  }

  $params = [];
  $where = [];
  if ($target === 'single') {
    if ($userId <= 0) $errors[] = 'Pilih user yang akan direset.';
    else { $where[] = 'a.user_id = ?'; $params[] = $userId; }
  }

  if ($dateType === 'single') {
    if ($date === '') $errors[] = 'Tanggal wajib diisi.';
    else { $where[] = 'a.attendance_date = ?'; $params[] = $date; }
  } else {
    if ($dateFrom === '' || $dateTo === '') $errors[] = 'Tanggal dari dan sampai wajib diisi untuk rentang.';
    else { $where[] = 'a.attendance_date BETWEEN ? AND ?'; $params[] = $dateFrom; $params[] = $dateTo; }
  }

  if (!$errors) {
    $sql = 'SELECT a.id, a.user_id, a.attendance_date, a.check_in_photo, a.check_out_photo FROM attendances a';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);

    $pdo->beginTransaction();
    try {
      $stmt = $pdo->prepare($sql);
      $stmt->execute($params);
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

      if (!$rows) {
        $messages[] = 'Tidak ada data absensi yang cocok dengan filter.';
      } else {
        $deletedAttend = 0; $updatedAttend = 0; $deletedFiles = 0; $deletedActs = 0;
        foreach ($rows as $row) {
          $attId = (int)$row['id'];
          if ($mode === 'full') {
            // Collect and delete files: activities + checkin + checkout
            $stmtA = $pdo->prepare('SELECT photo_path FROM attendance_activities WHERE attendance_id = ?');
            $stmtA->execute([$attId]);
            $acts = $stmtA->fetchAll(PDO::FETCH_COLUMN) ?: [];
            foreach ($acts as $ap) { if (unlink_safe($ap)) $deletedFiles++; }
            if (!empty($row['check_in_photo'])) { if (unlink_safe($row['check_in_photo'])) $deletedFiles++; }
            if (!empty($row['check_out_photo'])) { if (unlink_safe($row['check_out_photo'])) $deletedFiles++; }
            // Delete attendance (CASCADE will delete activities rows)
            $stmtD = $pdo->prepare('DELETE FROM attendances WHERE id = ?');
            $stmtD->execute([$attId]);
            $deletedAttend++;
          } else {
            // checkout_only: delete activities rows and checkout photo, nullify checkout fields
            $stmtA = $pdo->prepare('SELECT photo_path FROM attendance_activities WHERE attendance_id = ?');
            $stmtA->execute([$attId]);
            $acts = $stmtA->fetchAll(PDO::FETCH_COLUMN) ?: [];
            foreach ($acts as $ap) { if (unlink_safe($ap)) $deletedFiles++; }
            $stmtDelActs = $pdo->prepare('DELETE FROM attendance_activities WHERE attendance_id = ?');
            $stmtDelActs->execute([$attId]);
            $deletedActs += $stmtDelActs->rowCount();
            if (!empty($row['check_out_photo'])) { if (unlink_safe($row['check_out_photo'])) $deletedFiles++; }
            $stmtU = $pdo->prepare('UPDATE attendances SET check_out_time = NULL, check_out_photo = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmtU->execute([$attId]);
            $updatedAttend++;
          }
        }
        $pdo->commit();
        $messages[] = ($mode === 'full'
          ? "Reset penuh selesai. Attendance dihapus: $deletedAttend, file dihapus: $deletedFiles."
          : "Reset check-out selesai. Attendance diupdate: $updatedAttend, activities dihapus: $deletedActs, file dihapus: $deletedFiles.");
      }
    } catch (Exception $ex) {
      $pdo->rollBack();
      $errors[] = 'Terjadi kesalahan saat reset: ' . $ex->getMessage();
    }
  }
}
?>
<div class="p-4 space-y-4">
  <div class="flex items-center justify-between">
    <h1 class="text-xl font-bold">Reset Absensi (Admin)</h1>
    <form method="post" onsubmit="return confirm('Anda yakin ingin eksekusi reset sesuai pengaturan saat ini?');">
      <input type="hidden" name="mode" value="full">
      <input type="hidden" name="target" value="all">
      <input type="hidden" name="date_type" value="single">
      <input type="hidden" name="date" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
      <input type="hidden" name="confirm" value="RESET">
      <button type="submit" class="px-3 py-1.5 rounded-full bg-red-600 text-white text-sm font-semibold">Reset Hari Ini (Semua)</button>
    </form>
  </div>
  <p class="text-slate-600 text-sm">Gunakan dengan hati-hati. Fitur ini dapat menghapus data absen beserta file fotonya dari penyimpanan.</p>

  <?php if ($errors): ?>
    <div class="p-3 rounded-md bg-red-50 text-red-700 border border-red-200 text-sm whitespace-pre-line"><?= htmlspecialchars(implode("\n", $errors)) ?></div>
  <?php endif; ?>
  <?php if ($messages): ?>
    <div class="p-3 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-sm whitespace-pre-line"><?= htmlspecialchars(implode("\n", $messages)) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="space-y-2">
        <label class="block text-sm font-medium text-slate-700">Mode Reset</label>
        <select name="mode" class="border rounded-md px-3 py-2 w-full">
          <option value="full">Reset Penuh (hapus absen + semua foto)</option>
          <option value="checkout_only">Reset Check-out saja (hapus foto activity & pulang, kosongkan jam pulang)</option>
        </select>
      </div>
      <div class="space-y-2">
        <label class="block text-sm font-medium text-slate-700">Target</label>
        <select name="target" id="target" class="border rounded-md px-3 py-2 w-full">
          <option value="single">User Tertentu</option>
          <option value="all">Semua User</option>
        </select>
      </div>
      <div class="space-y-2" id="userWrap">
        <label class="block text-sm font-medium text-slate-700">User</label>
        <select name="user_id" class="border rounded-md px-3 py-2 w-full">
          <option value="">-- Pilih User --</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['full_name'] ?: $u['username']) ?> (<?= htmlspecialchars($u['role']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="space-y-2">
        <label class="block text-sm font-medium text-slate-700">Jenis Tanggal</label>
        <select name="date_type" id="dateType" class="border rounded-md px-3 py-2 w-full">
          <option value="single">Satu Tanggal</option>
          <option value="range">Rentang Tanggal</option>
        </select>
      </div>
      <div class="space-y-2" id="singleDateWrap">
        <label class="block text-sm font-medium text-slate-700">Tanggal</label>
        <input type="date" name="date" class="border rounded-md px-3 py-2 w-full" value="<?= htmlspecialchars(date('Y-m-d')) ?>" />
      </div>
      <div class="space-y-2 hidden" id="rangeDateWrap">
        <label class="block text-sm font-medium text-slate-700">Rentang Tanggal</label>
        <div class="flex gap-2">
          <input type="date" name="date_from" class="border rounded-md px-3 py-2 w-full" />
          <input type="date" name="date_to" class="border rounded-md px-3 py-2 w-full" />
        </div>
      </div>
    </div>

    <div class="pt-2">
      <label class="block text-sm font-medium text-slate-700">Konfirmasi</label>
      <p class="text-xs text-slate-500">Ketik RESET untuk melanjutkan</p>
      <input type="text" name="confirm" class="border rounded-md px-3 py-2 w-full md:w-1/2" placeholder="RESET" />
    </div>

    <div class="flex justify-end gap-2 pt-2">
      <button type="submit" class="px-4 py-2 rounded-md bg-red-600 text-white font-semibold">Eksekusi Reset</button>
    </div>
  </form>
</div>
<script>
  const targetSel = document.getElementById('target');
  const userWrap = document.getElementById('userWrap');
  const dateTypeSel = document.getElementById('dateType');
  const singleWrap = document.getElementById('singleDateWrap');
  const rangeWrap = document.getElementById('rangeDateWrap');
  function updateTarget(){ userWrap.style.display = targetSel.value === 'single' ? '' : 'none'; }
  function updateDate(){
    if (dateTypeSel.value === 'single') { singleWrap.classList.remove('hidden'); rangeWrap.classList.add('hidden'); }
    else { singleWrap.classList.add('hidden'); rangeWrap.classList.remove('hidden'); }
  }
  if (targetSel) { targetSel.addEventListener('change', updateTarget); updateTarget(); }
  if (dateTypeSel) { dateTypeSel.addEventListener('change', updateDate); updateDate(); }
</script>
