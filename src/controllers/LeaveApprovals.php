<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$roleStr = strtolower(trim($_SESSION['role'] ?? ''));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);
if (!$isAdmin) { header('Location: /Artha-Solusi-Aditama-web/dashboard.php'); exit; }

$status = $_GET['status'] ?? 'all';
$where = [];
$params = [];
if ($status !== 'all') { $where[] = 'lr.status = :s'; $params[':s'] = $status; }
$whereSql = $where ? ('WHERE '.implode(' AND ', $where)) : '';

$sql = "SELECT lr.*, u.full_name, u.username
        FROM leave_requests lr
        LEFT JOIN users u ON u.id = lr.user_id
        $whereSql
        ORDER BY lr.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Persetujuan Izin/Sakit</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    const BASE_URL = '/Artha-Solusi-Aditama-web/';
    function assetUrl(p){
      if(!p) return BASE_URL + 'public/assets/images/avatar-default.png';
      try {
        p = String(p).replace(/^\.\//,'').replace(/^\//,'');
        // If path starts with 'uploads/', prepend with 'public/assets/'
        if (p.startsWith('uploads/')) {
          p = 'public/assets/' + p;
        }
      } catch(e) {}
      return BASE_URL + p;
    }
  </script>
</head>
<body class="bg-gray-50 min-h-screen">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-4 flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-800">Persetujuan Izin/Sakit</h1>
      <div class="flex items-center gap-4">
        <span class="text-sm text-gray-600">Total records: <?= count($rows) ?></span>
        <a class="text-sm text-gray-500 hover:text-primary-600" href="/Artha-Solusi-Aditama-web/dashboard.php">Kembali</a>
      </div>
    </div>

    <form class="bg-white rounded-xl p-4 border border-gray-200 grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
      <div>
        <label class="block text-xs text-gray-500 mb-1">Status (Current: <?= htmlspecialchars($status) ?>)</label>
        <select name="status" class="w-full border rounded-lg px-3 py-2" onchange="this.form.submit()">
          <option value="all" <?= $status==='all'?'selected':'' ?>>Semua</option>
          <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
          <option value="approved" <?= $status==='approved'?'selected':'' ?>>Approved</option>
          <option value="rejected" <?= $status==='rejected'?'selected':'' ?>>Rejected</option>
        </select>
      </div>
      <div class="col-span-2 flex items-end">
        <div class="text-sm text-gray-600">
          <p>Menampilkan status: <strong><?= htmlspecialchars($status) ?></strong></p>
          <p>SQL: <?= htmlspecialchars($whereSql ?: 'No filter') ?></p>
        </div>
      </div>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 divide-y">
      <?php if(empty($rows)): ?>
        <div class="p-6 text-gray-500 text-sm">Tidak ada permohonan.</div>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <div class="p-4 flex gap-3 items-start">
          <img src="" data-proof-path="<?= htmlspecialchars($r['proof_path'] ?? '') ?>" class="w-16 h-16 rounded border object-cover proof-image cursor-pointer hover:opacity-80 transition-opacity" alt="bukti" title="Click to view full size">
          <div class="flex-1">
            <div class="font-semibold text-gray-800">
              <?= htmlspecialchars($r['full_name'] ?? $r['username'] ?? 'User') ?>
              <span class="text-xs text-gray-500">(<?= htmlspecialchars(strtoupper($r['type'])) ?>)</span>
            </div>
            <div class="text-sm text-gray-500">Periode: <?= htmlspecialchars($r['start_date']) ?> → <?= htmlspecialchars($r['end_date']) ?></div>
            <?php if (!empty($r['reason'])): ?>
              <div class="text-xs italic text-gray-500">Alasan: <?= htmlspecialchars($r['reason']) ?></div>
            <?php endif; ?>
            <div class="mt-2 flex flex-wrap gap-2 items-center">
              <span class="text-xs px-2 py-1 rounded border <?= $r['status']==='pending'?'border-amber-400 text-amber-600':($r['status']==='approved'?'border-emerald-400 text-emerald-600':'border-rose-400 text-rose-600') ?>">
                <?= strtoupper($r['status']) ?>
              </span>
              <?php if ($r['status']==='pending'): ?>
                <button class="approve-leave px-2 py-1 text-white bg-green-600 rounded text-xs" data-id="<?= (int)$r['id'] ?>">✔ Approve</button>
                <button class="reject-leave px-2 py-1 text-white bg-red-600 rounded text-xs" data-id="<?= (int)$r['id'] ?>">✖ Reject</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Image Modal -->
  <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 z-50 hidden items-center justify-center p-4">
    <div class="relative max-w-4xl max-h-full">
      <button id="closeModal" class="absolute top-4 right-4 text-white bg-black bg-opacity-50 rounded-full w-10 h-10 flex items-center justify-center hover:bg-opacity-75 transition-colors z-10">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
      </button>
      <img id="modalImage" src="" alt="Bukti" class="max-w-full max-h-full object-contain rounded-lg shadow-2xl">
      <div id="modalCaption" class="absolute bottom-0 left-0 right-0 bg-black bg-opacity-75 text-white p-4 rounded-b-lg">
        <div class="text-sm opacity-75">Bukti Permohonan</div>
        <div id="modalTitle" class="font-semibold"></div>
      </div>
    </div>
  </div>

  <script>
  function handleLeaveAction(id, action) {
    fetch('/Artha-Solusi-Aditama-web/src/action/handle_leave_request.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `id=${id}&action=${action}`
    })
    .then(r=>r.json())
    .then(d=>{ if (d.success) location.reload(); else alert(d.message||'Gagal memproses'); })
    .catch(e=>alert(e.message));
  }
  document.querySelectorAll('.approve-leave').forEach(btn=>btn.addEventListener('click', ()=>handleLeaveAction(btn.dataset.id,'approve')));
  document.querySelectorAll('.reject-leave').forEach(btn=>btn.addEventListener('click', ()=>handleLeaveAction(btn.dataset.id,'reject')));
  
  // Set image sources using assetUrl function
  document.querySelectorAll('.proof-image').forEach(img => {
    const proofPath = img.getAttribute('data-proof-path');
    img.src = assetUrl(proofPath);
    
    // Fallback if image fails to load
    img.onerror = function() {
      this.src = assetUrl('');  // Will use default avatar
      this.classList.add('opacity-50');
    };
    
    // Click to view full size in modal
    img.addEventListener('click', function() {
      const modal = document.getElementById('imageModal');
      const modalImage = document.getElementById('modalImage');
      const modalTitle = document.getElementById('modalTitle');
      
      // Get user name and type from the same row
      const userRow = this.closest('.p-4');
      const userName = userRow.querySelector('.font-semibold').textContent.trim();
      
      modalImage.src = this.src;
      modalTitle.textContent = userName;
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    });
  });

  // Modal close functionality
  const modal = document.getElementById('imageModal');
  const closeModalBtn = document.getElementById('closeModal');

  // Close modal when clicking close button
  closeModalBtn.addEventListener('click', function() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  });

  // Close modal when clicking outside the image
  modal.addEventListener('click', function(e) {
    if (e.target === modal) {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  });

  // Close modal with Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  });
  </script>
</body>
</html>
