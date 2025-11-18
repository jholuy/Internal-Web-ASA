<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!has_role(['administrator', 'technician_manager'])) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// Fetch users for tagging (exclude administrators)
$stmt = $pdo->query("SELECT id, full_name, username, role FROM users WHERE is_active = 1 AND role != 'administrator' ORDER BY full_name ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Edit mode (any date)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editing = false;
$sched = null;
$assignees = [];
$blockedTomorrowIds = [];
if ($id > 0) {
  $stmt = $pdo->prepare("SELECT * FROM schedules WHERE id = ?");
  $stmt->execute([$id]);
  $sched = $stmt->fetch(PDO::FETCH_ASSOC);
  if ($sched) {
    $editing = true;
    $rows = $pdo->prepare("SELECT user_id FROM schedule_assignees WHERE schedule_id = ?");
    $rows->execute([$id]);
    $assignees = array_map(function($r){ return (int)$r['user_id']; }, $rows->fetchAll(PDO::FETCH_ASSOC));
    // Users scheduled on the selected date in other schedules (to disable in edit mode)
    try {
      $q = $pdo->prepare("SELECT DISTINCT sa.user_id FROM schedule_assignees sa INNER JOIN schedules s ON s.id = sa.schedule_id WHERE s.schedule_date = ? AND sa.schedule_id <> ?");
      $q->execute([$sched['schedule_date'], $id]);
      $blockedTomorrowIds = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) { $blockedTomorrowIds = []; }
  }
} else {
  // Create mode: block users already scheduled tomorrow
  try {
    $q = $pdo->query("SELECT DISTINCT sa.user_id FROM schedule_assignees sa INNER JOIN schedules s ON s.id = sa.schedule_id WHERE s.schedule_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)");
    $blockedTomorrowIds = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
  } catch (Throwable $e) { $blockedTomorrowIds = []; }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $editing ? 'Edit Jadwal' : 'Buat Jadwal Baru' ?></title>
  <link rel="stylesheet" href="./public/assets/css/style.css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
</head>
<body class="bg-gray-50 dark:bg-slate-900 min-h-screen">
  <div class="max-w-5xl mx-auto p-4 md:p-6">
    <!-- Header Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-6 mb-6">
      <div class="flex items-center gap-4 mb-2">
        <div class="w-12 h-12 bg-gradient-to-br from-primary-500 to-primary-700 rounded-xl flex items-center justify-center">
          <i class="fas fa-calendar-check text-white text-xl"></i>
        </div>
        <div>
          <h1 class="text-2xl font-bold text-gray-800 dark:text-white"><?= $editing ? 'Edit Jadwal Kerja' : 'Buat Jadwal Kerja Baru' ?></h1>
          <p class="text-sm text-gray-500 dark:text-slate-400">
            <i class="fas fa-calendar-day mr-1"></i>
            <?= $editing ? date('d F Y', strtotime($sched['schedule_date'])) : date('d F Y', strtotime('+1 day')) ?>
          </p>
        </div>
      </div>
    </div>
    <form id="scheduleForm" method="post" action="<?= $editing ? '/Artha-Solusi-Aditama-web/src/action/update_schedule.php' : '/Artha-Solusi-Aditama-web/src/action/save_schedule.php' ?>" class="space-y-6">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>" />
      <?php if ($editing): ?>
        <input type="hidden" name="id" value="<?= (int)$sched['id'] ?>" />
      <?php endif; ?>

      <?php if ($editing): ?>
      <!-- Edit Mode -->
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
          <i class="fas fa-calendar-alt text-primary-600"></i>
          Informasi Jadwal
        </h3>
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-2">
              <i class="fas fa-calendar mr-1"></i>Tanggal
            </label>
            <input type="date" name="schedule_date" 
              class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
              value="<?= htmlspecialchars($sched['schedule_date']) ?>" required />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-2">
              <i class="fas fa-map-marker-alt mr-1"></i>Lokasi/Tempat
            </label>
            <input type="text" name="destination" 
              class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
              placeholder="Contoh: Site Project A - Gedung B" 
              value="<?= htmlspecialchars($sched['destination']) ?>" required />
          </div>
        </div>
      </div>
      <?php else: ?>
      <!-- Create Mode -->
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
          <i class="fas fa-calendar-alt text-primary-600"></i>
          Informasi Jadwal
        </h3>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-2">
            <i class="fas fa-calendar mr-1"></i>Pilih Tanggal Jadwal
          </label>
          <input type="date" name="schedule_date" 
            class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
            value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required />
          <p class="text-xs text-gray-500 dark:text-slate-400 mt-2">
            <i class="fas fa-info-circle mr-1"></i>Pilih tanggal kapan jadwal ini akan dilaksanakan
          </p>
        </div>
      </div>

      <!-- Daftar Tempat Kerja -->
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
            <i class="fas fa-map-marked-alt text-primary-600"></i>
            Daftar Lokasi & Tim
          </h3>
          <button type="button" id="addDestination" 
            class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-sm font-medium transition flex items-center gap-2">
            <i class="fas fa-plus-circle"></i>
            Tambah Lokasi
          </button>
        </div>
        <div id="destinationsWrap" class="space-y-6">
          <div class="dst bg-gray-50 dark:bg-slate-700/50 rounded-xl p-5 border border-gray-200 dark:border-slate-600" data-index="0">
            <div class="flex items-center justify-between mb-4">
              <h4 class="font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <span class="w-8 h-8 bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 rounded-lg flex items-center justify-center text-sm font-bold">1</span>
                Lokasi #1
              </h4>
              <button type="button" class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 text-sm font-medium hidden" data-remove-dst>
                <i class="fas fa-trash-alt mr-1"></i>Hapus
              </button>
            </div>
            
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-2">
                  <i class="fas fa-map-marker-alt mr-1"></i>Nama Lokasi/Tempat
                </label>
                <input type="text" name="destinations[]" 
                  class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
                  placeholder="Contoh: Site Project A - Gedung B" required />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-3">
                  <i class="fas fa-users mr-1"></i>Pilih Anggota Tim
                  <span class="text-xs text-gray-500 dark:text-slate-400 font-normal ml-2">(Pilih minimal 1 orang)</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-64 overflow-auto p-4 border border-gray-300 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800">
                  <?php foreach ($users as $u): ?>
                  <label class="flex items-center gap-3 p-2 hover:bg-gray-50 dark:hover:bg-slate-700 rounded-lg cursor-pointer transition">
                    <input type="checkbox" name="assignees[0][]" value="<?= (int)$u['id'] ?>" 
                      class="w-4 h-4 text-primary-600 bg-gray-100 dark:bg-slate-700 border-gray-300 dark:border-slate-600 rounded focus:ring-primary-500 dark:focus:ring-primary-600 focus:ring-2" />
                    <div class="flex-1">
                      <span class="text-sm font-medium text-gray-800 dark:text-white"><?= htmlspecialchars($u['full_name']) ?></span>
                      <span class="text-xs text-gray-500 dark:text-slate-400 ml-1">@<?= htmlspecialchars($u['username']) ?></span>
                      <div class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                        <i class="fas fa-user-tag mr-1"></i><?= htmlspecialchars($u['role']) ?>
                      </div>
                    </div>
                  </label>
                  <?php endforeach; ?>
                </div>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-2">
                  <i class="fas fa-sticky-note mr-1"></i>Catatan/Keterangan <span class="text-gray-400 dark:text-slate-500">(Opsional)</span>
                </label>
                <textarea name="details[]" rows="3" 
                  class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
                  placeholder="Tulis catatan khusus untuk lokasi ini..."></textarea>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($editing): ?>
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
          <i class="fas fa-sticky-note text-primary-600"></i>
          Catatan/Keterangan
        </h3>
        <textarea name="details" rows="4" 
          class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
          placeholder="Tulis catatan khusus untuk jadwal ini..."><?= htmlspecialchars($sched['details'] ?? '') ?></textarea>
      </div>
      <?php endif; ?>

      <?php if ($editing): ?>
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
          <i class="fas fa-users text-primary-600"></i>
          Pilih Anggota Tim
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-96 overflow-auto p-4 border border-gray-300 dark:border-slate-600 rounded-xl bg-gray-50 dark:bg-slate-700/50">
          <?php foreach ($users as $u): ?>
          <label class="flex items-center gap-3 p-2 hover:bg-white dark:hover:bg-slate-700 rounded-lg cursor-pointer transition">
            <input type="checkbox" name="assignees[]" value="<?= (int)$u['id'] ?>" 
              class="w-4 h-4 text-primary-600 bg-gray-100 dark:bg-slate-700 border-gray-300 dark:border-slate-600 rounded focus:ring-primary-500 dark:focus:ring-primary-600 focus:ring-2" 
              <?= in_array((int)$u['id'], $assignees, true) ? 'checked' : '' ?> />
            <div class="flex-1">
              <span class="text-sm font-medium text-gray-800 dark:text-white"><?= htmlspecialchars($u['full_name']) ?></span>
              <span class="text-xs text-gray-500 dark:text-slate-400 ml-1">@<?= htmlspecialchars($u['username']) ?></span>
              <div class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                <i class="fas fa-user-tag mr-1"></i><?= htmlspecialchars($u['role']) ?>
              </div>
            </div>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Action Buttons -->
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
        <div class="flex flex-col sm:flex-row items-center gap-3">
          <button type="submit" 
            class="w-full sm:w-auto px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl transition flex items-center justify-center gap-2">
            <i class="fas fa-save"></i>
            <?= $editing ? 'Update Jadwal' : 'Simpan Jadwal' ?>
          </button>
          <a href="/Artha-Solusi-Aditama-web/dashboard.php?page=dashboard" 
            class="w-full sm:w-auto px-6 py-3 bg-gray-200 hover:bg-gray-300 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-800 dark:text-white font-semibold rounded-xl transition flex items-center justify-center gap-2">
            <i class="fas fa-arrow-left"></i>
            Kembali
          </a>
        </div>
      </div>
    </form>
    <?php if (!$editing): ?>
  <script>
      (function(){
        let idx = 1;
        const wrap = document.getElementById('destinationsWrap');
        const BLOCKED = new Set(<?= json_encode($blockedTomorrowIds, JSON_UNESCAPED_UNICODE) ?>);        function getSelectedSet() {
          const set = new Set();
          wrap.querySelectorAll('input[type="checkbox"][name^="assignees"]').forEach(cb => {
            if (cb.checked) {
              const v = parseInt(cb.value, 10);
              if (!Number.isNaN(v)) set.add(v);
            }
          });
          return set;
        }

        function applyAvailability() {
          const selected = getSelectedSet();
          wrap.querySelectorAll('input[type="checkbox"][name^="assignees"]').forEach(cb => {
            const v = parseInt(cb.value, 10);
            const label = cb.closest('label');
            if (!label || Number.isNaN(v)) return;
            if (cb.checked) {
              cb.disabled = false;
              label.classList.remove('hidden', 'opacity-50');
      } else if (selected.has(v) || BLOCKED.has(v)) {
              cb.disabled = true;
              label.classList.add('hidden');
            } else {
              cb.disabled = false;
              label.classList.remove('hidden', 'opacity-50');
            }
          });
        }

        document.getElementById('addDestination').addEventListener('click', function(){
          const tpl = document.createElement('div');
          tpl.className = 'dst bg-gray-50 dark:bg-slate-700/50 rounded-xl p-5 border border-gray-200 dark:border-slate-600';
          tpl.setAttribute('data-index', String(idx));
          tpl.innerHTML = `
            <div class="flex items-center justify-between mb-4">
              <h4 class="font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <span class="w-8 h-8 bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 rounded-lg flex items-center justify-center text-sm font-bold">${idx + 1}</span>
                Lokasi #${idx + 1}
              </h4>
              <button type="button" class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 text-sm font-medium" data-remove-dst>
                <i class="fas fa-trash-alt mr-1"></i>Hapus
              </button>
            </div>
            
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-2">
                  <i class="fas fa-map-marker-alt mr-1"></i>Nama Lokasi/Tempat
                </label>
                <input type="text" name="destinations[]" 
                  class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
                  placeholder="Contoh: Site Project B - Lantai 3" required />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-3">
                  <i class="fas fa-users mr-1"></i>Pilih Anggota Tim
                  <span class="text-xs text-gray-500 dark:text-slate-400 font-normal ml-2">(Pilih minimal 1 orang)</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-64 overflow-auto p-4 border border-gray-300 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800">
                  <?php foreach ($users as $u): ?>
                  <label class="flex items-center gap-3 p-2 hover:bg-gray-50 dark:hover:bg-slate-700 rounded-lg cursor-pointer transition">
                    <input type="checkbox" name="assignees[__IDX__][]" value="<?= (int)$u['id'] ?>" 
                      class="w-4 h-4 text-primary-600 bg-gray-100 dark:bg-slate-700 border-gray-300 dark:border-slate-600 rounded focus:ring-primary-500 dark:focus:ring-primary-600 focus:ring-2" />
                    <div class="flex-1">
                      <span class="text-sm font-medium text-gray-800 dark:text-white"><?= htmlspecialchars($u['full_name']) ?></span>
                      <span class="text-xs text-gray-500 dark:text-slate-400 ml-1">@<?= htmlspecialchars($u['username']) ?></span>
                      <div class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                        <i class="fas fa-user-tag mr-1"></i><?= htmlspecialchars($u['role']) ?>
                      </div>
                    </div>
                  </label>
                  <?php endforeach; ?>
                </div>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-slate-300 mb-2">
                  <i class="fas fa-sticky-note mr-1"></i>Catatan/Keterangan <span class="text-gray-400 dark:text-slate-500">(Opsional)</span>
                </label>
                <textarea name="details[]" rows="3" 
                  class="w-full border border-gray-300 dark:border-slate-600 rounded-xl px-4 py-3 bg-white dark:bg-slate-700 text-gray-800 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 dark:focus:ring-primary-600 focus:border-transparent transition" 
                  placeholder="Tulis catatan khusus untuk lokasi ini..."></textarea>
              </div>
            </div>
          `.replaceAll('__IDX__', idx);
          wrap.appendChild(tpl);
          
          // Update numbering for all items
          const allDst = wrap.querySelectorAll('.dst');
          allDst.forEach((dst, i) => {
            const num = i + 1;
            const badge = dst.querySelector('h4 span');
            const title = dst.querySelector('h4');
            if (badge) badge.textContent = num;
            if (title) {
              const titleText = title.childNodes[title.childNodes.length - 1];
              if (titleText) titleText.textContent = ' Lokasi #' + num;
            }
            // Show remove button if more than 1
            const removeBtn = dst.querySelector('[data-remove-dst]');
            if (removeBtn) {
              if (allDst.length > 1) {
                removeBtn.classList.remove('hidden');
              } else {
                removeBtn.classList.add('hidden');
              }
            }
          });
          
          idx++;
          applyAvailability();
        });
        wrap.addEventListener('click', function(e){
          const btn = e.target.closest('[data-remove-dst]');
          if (!btn) return;
          const block = btn.closest('.dst');
          if (block && wrap.children.length > 1) {
            wrap.removeChild(block);
            
            // Update numbering after removal
            const allDst = wrap.querySelectorAll('.dst');
            allDst.forEach((dst, i) => {
              const num = i + 1;
              const badge = dst.querySelector('h4 span');
              const title = dst.querySelector('h4');
              if (badge) badge.textContent = num;
              if (title) {
                const titleText = title.childNodes[title.childNodes.length - 1];
                if (titleText) titleText.textContent = ' Lokasi #' + num;
              }
              // Show remove button if more than 1
              const removeBtn = dst.querySelector('[data-remove-dst]');
              if (removeBtn) {
                if (allDst.length > 1) {
                  removeBtn.classList.remove('hidden');
                } else {
                  removeBtn.classList.add('hidden');
                }
              }
            });
          }
          applyAvailability();
        });
        wrap.addEventListener('change', function(e){
          const cb = e.target.closest('input[type="checkbox"][name^="assignees"]');
          if (!cb) return;
          if (cb.checked) {
            // Enforce uniqueness: uncheck the same user in other blocks
            const userVal = cb.value;
            wrap.querySelectorAll(`input[type="checkbox"][name^="assignees"][value="${CSS.escape(userVal)}"]`).forEach(other => {
              if (other !== cb && other.checked) {
                other.checked = false;
              }
            });
          }
          applyAvailability();
        });

        // Initial apply (no selections yet, but keeps state consistent)
        applyAvailability();
      })();
    </script>
    <?php endif; ?>
  </div>
  <?php if ($editing): ?>
  <script>
    (function(){
      // Disable users already scheduled on the selected date in other schedules (keep current assignees enabled)
      const BLOCKED_EDIT = new Set(<?= json_encode($blockedTomorrowIds, JSON_UNESCAPED_UNICODE) ?>);
      document.querySelectorAll('input[type="checkbox"][name="assignees[]"]').forEach(cb => {
        const v = parseInt(cb.value, 10);
        if (!cb.checked && BLOCKED_EDIT.has(v)) {
          cb.disabled = true;
          const label = cb.closest('label');
          if (label) {
            label.classList.add('opacity-50', 'cursor-not-allowed');
            label.title = 'User ini sudah dijadwalkan di tempat lain pada tanggal yang sama';
          }
        }
      });
    })();
  </script>
  <?php endif; ?>
  <script>
    (function(){
      // Minimal CSS.escape polyfill
      if (!window.CSS || !CSS.escape) {
        window.CSS = window.CSS || {};
        CSS.escape = function(sel){
          return String(sel).replace(/\"|\\/g, '\\$&');
        };
      }
      const form = document.getElementById('scheduleForm');
      if (!form) return;
      const submitBtn = form.querySelector('button[type="submit"]');
      form.addEventListener('submit', function(e){
        e.preventDefault();
        // Client-side validation to avoid common backend errors
        const isEditing = !!form.querySelector('input[name="id"]');
        if (isEditing) {
          const dateEl = form.querySelector('input[name="schedule_date"]');
          const dateVal = (dateEl?.value || '').trim();
          if (!dateVal) { dateEl?.focus(); alert('Tanggal tidak boleh kosong'); return; }
          
          const dest = form.querySelector('input[name="destination"]').value.trim();
          if (!dest) { alert('Tempat tidak boleh kosong'); return; }
        } else {
          // Create mode validation
          const dateEl = form.querySelector('input[name="schedule_date"]');
          const dateVal = (dateEl?.value || '').trim();
          if (!dateVal) { dateEl?.focus(); alert('Tanggal tidak boleh kosong'); return; }
          
          const blocks = Array.from(document.querySelectorAll('#destinationsWrap .dst'));
          if (blocks.length === 0) { alert('Minimal satu tempat harus diisi'); return; }
          for (let i = 0; i < blocks.length; i++) {
            const blk = blocks[i];
            const destEl = blk.querySelector('input[name="destinations[]"]');
            const destVal = (destEl?.value || '').trim();
            if (!destVal) { destEl?.focus(); alert(`Tempat tidak boleh kosong (Blok ${i+1})`); return; }
            const picked = blk.querySelectorAll('input[type="checkbox"][name^="assignees"]:checked').length;
            if (picked === 0) { alert(`Pilih minimal satu user untuk tempat: ${destVal}`); return; }
          }
        }
        // Build FormData explicitly to keep group indices aligned with destinations order
        const fd = new FormData();
        // Common: CSRF
        const csrf = form.querySelector('input[name="csrf"]')?.value || '';
        if (csrf) fd.append('csrf', csrf);
        
        if (isEditing) {
          // Edit mode payload
          const id = form.querySelector('input[name="id"]').value;
          fd.append('id', id);
          const dateEl = form.querySelector('input[name="schedule_date"]');
          const dateVal = (dateEl?.value || '').trim();
          fd.append('schedule_date', dateVal);
          const dest = form.querySelector('input[name="destination"]').value;
          fd.append('destination', dest);
          const det = form.querySelector('textarea[name="details"]')?.value || '';
          fd.append('details', det);
          form.querySelectorAll('input[type="checkbox"][name="assignees[]"]:checked').forEach(cb => {
            fd.append('assignees[]', cb.value);
          });
        } else {
          // Create mode payload (multiple destinations)
          const dateEl = form.querySelector('input[name="schedule_date"]');
          const dateVal = (dateEl?.value || '').trim();
          fd.append('schedule_date', dateVal);
          const blocks = Array.from(document.querySelectorAll('#destinationsWrap .dst'));
          blocks.forEach((blk, i) => {
            const dest = blk.querySelector('input[name="destinations[]"]')?.value || '';
            fd.append('destinations[]', dest);
            const det = blk.querySelector('textarea[name="details[]"]')?.value || '';
            fd.append('details[]', det);
            blk.querySelectorAll('input[type="checkbox"][name^="assignees"]:checked').forEach(cb => {
              fd.append(`assignees[${i}][]`, cb.value);
            });
          });
        }
        const action = form.getAttribute('action');
        if (!action) return;
        const originalText = submitBtn ? submitBtn.textContent : '';
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Menyimpan…'; }
        fetch(action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json, */*', 'X-Requested-With': 'XMLHttpRequest' } })
          .then(async res => {
            const status = res.status;
            const ok = res.ok;
            let raw = '';
            try { raw = await res.text(); } catch (_) { raw = ''; }
            let payload = null;
            try { payload = raw ? JSON.parse(raw) : null; } catch (_) { payload = null; }
            return { status, ok, raw, payload };
          })
          .then(({ status, ok, raw, payload }) => {
            if (payload && payload.success) {
              window.location.href = '/Artha-Solusi-Aditama-web/dashboard.php?page=dashboard';
            } else {
              console.error('Gagal menyimpan jadwal:', { status, payload });
              const msg = payload && payload.message
                ? payload.message
                : (raw ? (raw.length > 400 ? raw.slice(0, 400) + '…' : raw) : `Gagal menyimpan jadwal (HTTP ${status})`);
              alert(msg);
            }
          })
          .catch((err) => { console.error(err); alert('Gagal menyimpan jadwal'); })
          .finally(() => { if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = originalText; } });
      });
    })();
  </script>
</body>
</html>
