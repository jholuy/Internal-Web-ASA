<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

function asset_path($p) {
  if (!$p) return '../public/assets/images/avatar-default.png';
  $p = ltrim($p, '/');
  if (strpos($p, 'public/') === 0) {
    return '../' . $p;
  }
  return '../public/assets/images/avatar-default.png';
}

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: ../auth/login.php');
    exit;
}

$roleStr = strtolower(trim($_SESSION['role'] ?? ''));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);
$sectionParam = $_GET['section'] ?? null;
$defaultSection = $isAdmin ? 'leaves' : 'loans';
if ($isAdmin && !$sectionParam) {
  try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'");
    $pendingPasswordForDefault = (int)$stmt->fetchColumn();
    if ($pendingPasswordForDefault > 0) {
      $defaultSection = 'password';
    }
  } catch (Throwable $ignoreMissingTable) {
  }
}
$section = $sectionParam ?? $defaultSection;
$allowedSections = $isAdmin ? ['leaves', 'loans', 'password'] : ['loans'];
if (!in_array($section, $allowedSections, true)) {
  $section = $allowedSections[0];
}
$section = $isAdmin ? $section : 'loans';
$status = strtolower(trim($_GET['status'] ?? 'pending'));
$allowedStatuses = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($status, $allowedStatuses, true)) {
  $status = 'pending';
}
$type = $_GET['type'] ?? 'all';
$mineOnly = true;

$where = [
    'to_user_id = :uid',
];
$params = [ ':uid' => $userId ];

if ($status !== 'all') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($type !== 'all') {
    $where[] = 'permit_type = :ptype';
    $params[':ptype'] = $type;
}
$whereSql = implode(' AND ', $where);

if ($section === 'password' && $isAdmin) {
  $whereP = [];
  $paramsP = [];
  if ($status !== 'all') {
    $whereP[] = 'prr.status = :pstatus';
    $paramsP[':pstatus'] = $status;
  }
  $whereSqlP = $whereP ? ('WHERE ' . implode(' AND ', $whereP)) : '';
  $sql = "SELECT prr.*, u.full_name, u.username, u.email, admin.full_name AS processed_by_name
          FROM password_reset_requests prr
          JOIN users u ON prr.user_id = u.id
          LEFT JOIN users admin ON admin.id = prr.processed_by
          $whereSqlP
          ORDER BY prr.created_at DESC";
  try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($paramsP);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $ex) {
    if ($ex->getCode() === '42S02') {
      $rows = [];
      $passwordTableMissing = true;
    } else {
      throw $ex;
    }
  }
} elseif ($section === 'leaves' && $isAdmin) {
  $whereL = [];
  $paramsL = [];
  if ($status !== 'all') { $whereL[] = 'lr.status = :s'; $paramsL[':s'] = $status; }
  $whereSqlL = $whereL ? ('WHERE '.implode(' AND ', $whereL)) : '';
  $sql = "SELECT lr.*, u.full_name, u.username FROM leave_requests lr LEFT JOIN users u ON u.id = lr.user_id $whereSqlL ORDER BY lr.created_at DESC";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($paramsL);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
  $sql = "SELECT tp.*, 
           ufrom.full_name AS from_user_name, uto.full_name AS to_user_name,
           t.name AS tool_name, t.code AS tool_code
      FROM tool_permits tp
      LEFT JOIN users ufrom ON ufrom.id = tp.from_user_id
      LEFT JOIN users uto ON uto.id = tp.to_user_id
      LEFT JOIN tools t ON t.id = tp.tool_id
      WHERE $whereSql
      ORDER BY tp.created_at DESC";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>
<div class="min-h-screen bg-white text-slate-800 dark:bg-gradient-to-br dark:from-slate-900 dark:via-slate-800 dark:to-slate-900 dark:text-slate-100" data-theme-container>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="mb-8">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h1 class="text-3xl font-bold text-slate-900 dark:text-white flex items-center gap-3">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
              <i class="fas fa-inbox text-white text-xl"></i>
            </div>
            Inbox
          </h1>
          <p class="text-slate-600 dark:text-slate-400 mt-2">Manage your notifications and approvals</p>
        </div>
        
        <div class="hidden md:flex gap-4">
          <?php
          $pendingCount = count(array_filter($rows, fn($r) => $r['status'] === 'pending'));
          $approvedCount = count(array_filter($rows, fn($r) => $r['status'] === 'approved'));
          $rejectedCount = count(array_filter($rows, fn($r) => $r['status'] === 'rejected'));
          ?>
          <div class="bg-white dark:bg-slate-800 rounded-xl px-4 py-3 shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="text-xs text-slate-600 dark:text-slate-400">Pending</div>
            <div class="text-2xl font-bold text-amber-600"><?= $pendingCount ?></div>
          </div>
          <div class="bg-white dark:bg-slate-800 rounded-xl px-4 py-3 shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="text-xs text-slate-600 dark:text-slate-400">Approved</div>
            <div class="text-2xl font-bold text-emerald-600"><?= $approvedCount ?></div>
          </div>
          <div class="bg-white dark:bg-slate-800 rounded-xl px-4 py-3 shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="text-xs text-slate-600 dark:text-slate-400">Rejected</div>
            <div class="text-2xl font-bold text-rose-600"><?= $rejectedCount ?></div>
          </div>
        </div>
      </div>
    </div>

    <?php if ($isAdmin): ?>
    <div class="mb-6 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-2 overflow-hidden">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
        <a href="?page=inbox&section=leaves&status=<?= urlencode($status) ?>" 
           class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl font-semibold text-sm transition-all
                  <?= $section==='leaves' 
                    ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md' 
                    : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">
          <i class="fas fa-calendar-alt"></i>
          <span class="hidden sm:inline">Leave Requests</span>
          <span class="sm:hidden">Leaves</span>
        </a>
        
        <a href="?page=inbox&section=loans&status=<?= urlencode($status) ?>&type=<?= urlencode($type) ?>" 
           class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl font-semibold text-sm transition-all
                  <?= $section==='loans' 
                    ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md' 
                    : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">
          <i class="fas fa-tools"></i>
          <span class="hidden sm:inline">Tool Permits</span>
          <span class="sm:hidden">Tools</span>
        </a>
        
        <a href="?page=inbox&section=password&status=<?= urlencode($status) ?>" 
           class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl font-semibold text-sm transition-all relative
                  <?= $section==='password' 
                    ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md' 
                    : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">
          <i class="fas fa-key"></i>
          <span class="hidden sm:inline">Password Requests</span>
          <span class="sm:hidden">Password</span>
          <?php
          try {
            $stmt = $pdo->query("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'");
            $pendingPasswordCount = (int)$stmt->fetchColumn();
            if ($pendingPasswordCount > 0 && $section !== 'password'):
          ?>
          <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-bold animate-pulse">
            <?= $pendingPasswordCount ?>
          </span>
          <?php 
            endif;
          } catch (Throwable $e) {
          }
          ?>
        </a>
      </div>
    </div>
    <?php endif; ?>

    <form method="GET" class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 mb-6">
      <input type="hidden" name="page" value="inbox">
      <input type="hidden" name="section" value="<?= htmlspecialchars($section) ?>">
      
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
            <i class="fas fa-filter mr-2 text-slate-400"></i>Status
          </label>
          <select name="status" 
                  class="w-full px-4 py-2.5 border border-slate-300 dark:border-slate-600 rounded-xl 
                         bg-white dark:bg-slate-800 text-slate-900 dark:text-white
                         focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            <option value="all" <?= $status==='all'?'selected':'' ?>>All Status</option>
            <option value="pending" <?= $status==='pending'?'selected':'' ?>> Pending</option>
            <option value="approved" <?= $status==='approved'?'selected':'' ?>> Approved</option>
            <option value="rejected" <?= $status==='rejected'?'selected':'' ?>> Rejected</option>
          </select>
        </div>
        
        <?php if ($section==='loans'): ?>
        <div>
          <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
            <i class="fas fa-tag mr-2 text-slate-400"></i>Type
          </label>
          <select name="type" 
                  class="w-full px-4 py-2.5 border border-slate-300 dark:border-slate-600 rounded-xl 
                         bg-white dark:bg-slate-800 text-slate-900 dark:text-white
                         focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            <option value="all" <?= $type==='all'?'selected':'' ?>>All Types</option>
            <option value="handover" <?= $type==='handover'?'selected':'' ?>>🤝 Handover</option>
            <option value="return" <?= $type==='return'?'selected':'' ?>>↩️ Return</option>
          </select>
        </div>
        <?php endif; ?>
        
        <div class="flex items-end">
          <button type="submit" 
                  class="w-full px-6 py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 
                         hover:from-blue-700 hover:to-blue-800 text-white font-medium rounded-xl 
                         shadow-md hover:shadow-lg transform hover:scale-[1.02] transition-all">
            <i class="fas fa-search mr-2"></i>Apply Filters
          </button>
        </div>
      </div>
    </form>

    <div class="space-y-4">
      <?php if(empty($rows)): ?>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-12">
          <div class="text-center">
            <div class="w-20 h-20 bg-slate-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
              <i class="fas fa-inbox text-4xl text-slate-400"></i>
            </div>
            <h3 class="text-lg font-semibold text-slate-700 dark:text-slate-300 mb-2">No notifications found</h3>
            <p class="text-slate-500 dark:text-slate-400 text-sm">There are no items matching your current filters.</p>
          </div>
        </div>
      <?php endif; ?>
      
      <?php if ($section==='password' && $isAdmin): ?>
        <?php if (!empty($passwordTableMissing)): ?>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-amber-200 dark:border-amber-800 p-6">
          <div class="flex items-start gap-3 text-amber-700 dark:text-amber-300 text-sm">
            <i class="fas fa-exclamation-triangle text-xl"></i>
            <div>
              <p class="font-semibold">Password reset table is missing.</p>
              <p class="mt-1">Create table <code>password_reset_requests</code> or run the pending migration so this section can load.</p>
            </div>
          </div>
        </div>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-md hover:shadow-xl border border-slate-200 dark:border-slate-700 overflow-hidden transition-all duration-300 hover:scale-[1.01] group">
          <div class="p-6">
            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
              <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-xl bg-blue-100 dark:bg-blue-900 flex items-center justify-center text-blue-600 dark:text-blue-300 text-xl shadow-sm">
                  <i class="fas fa-key"></i>
                </div>
                <div>
                  <div class="flex items-center gap-2">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                      <?= htmlspecialchars($r['full_name'] ?? $r['username'] ?? 'User') ?>
                    </h3>
                    <span class="px-2.5 py-0.5 text-xs font-mono rounded-full bg-slate-100 text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                      <?= htmlspecialchars($r['username'] ?? '-') ?>
                    </span>
                  </div>
                  <div class="text-sm text-slate-500 dark:text-slate-400 flex items-center gap-2 mt-1">
                    <i class="far fa-envelope"></i>
                    <span><?= htmlspecialchars($r['email'] ?? '-') ?></span>
                  </div>
                  <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-slate-500 dark:text-slate-400">
                    <div class="flex items-center gap-2">
                      <i class="far fa-clock text-slate-400"></i>
                      <span>Requested: <?= date('d M Y H:i', strtotime($r['created_at'])) ?></span>
                    </div>
                    <?php if (!empty($r['processed_at'])): ?>
                    <div class="flex items-center gap-2">
                      <i class="far fa-user-circle text-slate-400"></i>
                      <span>Processed by <?= htmlspecialchars($r['processed_by_name'] ?? 'System') ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                      <i class="far fa-calendar-check text-slate-400"></i>
                      <span>Processed: <?= date('d M Y H:i', strtotime($r['processed_at'])) ?></span>
                    </div>
                    <?php endif; ?>
                  </div>
                  <?php if (!empty($r['notes'])): ?>
                  <div class="mt-3 bg-slate-50 dark:bg-slate-900 rounded-xl p-3">
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                      <i class="fas fa-sticky-note text-blue-400 mr-2"></i>
                      <?= htmlspecialchars($r['notes']) ?>
                    </p>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="flex flex-col items-end gap-3">
                <span class="px-3 py-1 text-xs font-bold rounded-full shadow-sm <?= $r['status']==='pending'
                  ? 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-300'
                  : ($r['status']==='approved'
                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300'
                    : 'bg-rose-100 text-rose-700 dark:bg-rose-900 dark:text-rose-300') ?>">
                  <?= strtoupper($r['status']) ?>
                </span>
                <a href="?page=account&tab=approval"
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md hover:shadow-lg hover:from-blue-700 hover:to-blue-800 transition">
                  <i class="fas fa-external-link-alt"></i>
                  Open Approval Panel
                </a>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php elseif ($section==='leaves' && $isAdmin): ?>
        <?php foreach ($rows as $r): ?>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-md hover:shadow-xl border border-slate-200 dark:border-slate-700 
                    overflow-hidden transition-all duration-300 hover:scale-[1.01] group">
          <div class="p-6">
            <div class="flex gap-4 items-start">
              <!-- Proof Image -->
              <div class="flex-shrink-0">
                <img src="<?= htmlspecialchars(asset_path($r['proof_path'] ?? null)) ?>" 
                     class="w-20 h-20 rounded-xl object-cover border-2 border-slate-200 dark:border-slate-600 
                            shadow-sm group-hover:scale-105 transition-transform" 
                     alt="proof">
              </div>
              
              <!-- Content -->
              <div class="flex-1 min-w-0">
                <!-- Header -->
                <div class="flex items-start justify-between mb-3">
                  <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                      <?= htmlspecialchars($r['full_name'] ?? $r['username'] ?? 'User') ?>
                      <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full 
                                   <?= $r['type']==='sick' ? 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300' ?>">
                        <?= htmlspecialchars(strtoupper($r['type'] ?? '')) ?>
                      </span>
                    </h3>
                    <div class="flex items-center gap-2 mt-1 text-sm text-slate-600 dark:text-slate-400">
                      <i class="far fa-calendar text-slate-400"></i>
                      <span><?= date('d M Y', strtotime($r['start_date'])) ?></span>
                      <i class="fas fa-arrow-right text-slate-400 text-xs"></i>
                      <span><?= date('d M Y', strtotime($r['end_date'])) ?></span>
                    </div>
                  </div>
                  
                  <span class="px-3 py-1 text-xs font-bold rounded-full shadow-sm
                               <?= $r['status']==='pending' 
                                 ? 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-300' 
                                 : ($r['status']==='approved' 
                                   ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300' 
                                   : 'bg-rose-100 text-rose-700 dark:bg-rose-900 dark:text-rose-300') ?>">
                    <?= $r['status']==='pending' ? '⏳ PENDING' : ($r['status']==='approved' ? '✅ APPROVED' : '❌ REJECTED') ?>
                  </span>
                </div>
                
                <?php if (!empty($r['reason'])): ?>
                  <div class="bg-slate-50 dark:bg-slate-900 rounded-xl p-3 mb-3">
                    <p class="text-sm text-slate-700 dark:text-slate-300">
                      <i class="fas fa-quote-left text-slate-400 text-xs mr-1"></i>
                      <?= htmlspecialchars($r['reason']) ?>
                      <i class="fas fa-quote-right text-slate-400 text-xs ml-1"></i>
                    </p>
                  </div>
                <?php endif; ?>
                
                <!-- Actions -->
                <?php if ($r['status']==='pending'): ?>
                  <div class="flex gap-2">
                    <button class="approve-leave flex-1 px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-emerald-700 
                                   hover:from-emerald-700 hover:to-emerald-800 text-white font-medium rounded-xl 
                                   shadow-md hover:shadow-lg transform hover:scale-[1.02] transition-all" 
                            data-id="<?= (int)$r['id'] ?>">
                      <i class="fas fa-check-circle mr-2"></i>Approve
                    </button>
                    <button class="reject-leave flex-1 px-4 py-2.5 bg-gradient-to-r from-rose-600 to-rose-700 
                                   hover:from-rose-700 hover:to-rose-800 text-white font-medium rounded-xl 
                                   shadow-md hover:shadow-lg transform hover:scale-[1.02] transition-all" 
                            data-id="<?= (int)$r['id'] ?>">
                      <i class="fas fa-times-circle mr-2"></i>Reject
                    </button>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-md hover:shadow-xl border border-slate-200 dark:border-slate-700 
                    overflow-hidden transition-all duration-300 hover:scale-[1.01] group">
          <div class="p-6">
            <div class="flex gap-4 items-start">
              <!-- Proof Image -->
              <div class="flex-shrink-0">
                <img src="<?= htmlspecialchars(asset_path($r['photo_proof_path'] ?? null)) ?>" 
                     class="w-20 h-20 rounded-xl object-cover border-2 border-slate-200 dark:border-slate-600 
                            shadow-sm group-hover:scale-105 transition-transform" 
                     alt="proof">
              </div>
              
              <!-- Content -->
              <div class="flex-1 min-w-0">
                <!-- Header -->
                <div class="flex items-start justify-between mb-3">
                  <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                      <i class="fas fa-tools text-blue-500"></i>
                      <?= htmlspecialchars($r['tool_name'] ?? 'Equipment') ?>
                      <span class="px-2.5 py-0.5 text-xs font-mono font-semibold rounded-full 
                                   bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300">
                        <?= htmlspecialchars($r['tool_code'] ?? '-') ?>
                      </span>
                    </h3>
                    <div class="flex items-center gap-3 mt-2 text-sm text-slate-600 dark:text-slate-400">
                      <div class="flex items-center gap-1.5">
                        <i class="fas fa-user text-slate-400"></i>
                        <span><?= htmlspecialchars($r['from_user_name'] ?? '-') ?></span>
                      </div>
                      <i class="fas fa-arrow-right text-slate-400 text-xs"></i>
                      <div class="flex items-center gap-1.5">
                        <i class="fas fa-user-check text-slate-400"></i>
                        <span><?= htmlspecialchars($r['to_user_name'] ?? '-') ?></span>
                      </div>
                      <span class="px-2 py-0.5 text-xs font-semibold rounded-full
                                   <?= $r['permit_type']==='handover' 
                                     ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900 dark:text-indigo-300' 
                                     : 'bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-300' ?>">
                        <?= $r['permit_type']==='handover' ? '🤝 Handover' : '↩️ Return' ?>
                      </span>
                    </div>
                    <?php if (!empty($r['start_date'])): ?>
                      <div class="flex items-center gap-2 mt-2 text-xs text-slate-500 dark:text-slate-400">
                        <i class="far fa-calendar text-slate-400"></i>
                        <span><?= date('d M Y', strtotime($r['start_date'])) ?></span>
                        <i class="fas fa-arrow-right text-slate-400 text-xs"></i>
                        <span><?= date('d M Y', strtotime($r['end_date'])) ?></span>
                      </div>
                    <?php endif; ?>
                  </div>
                  
                  <span class="px-3 py-1 text-xs font-bold rounded-full shadow-sm
                               <?= $r['status']==='pending' 
                                 ? 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-300' 
                                 : ($r['status']==='approved' 
                                   ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300' 
                                   : 'bg-rose-100 text-rose-700 dark:bg-rose-900 dark:text-rose-300') ?>">
                    <?= $r['status']==='pending' ? '⏳ PENDING' : ($r['status']==='approved' ? '✅ APPROVED' : '❌ REJECTED') ?>
                  </span>
                </div>
                
                <?php if (!empty($r['reason'])): ?>
                  <div class="bg-slate-50 dark:bg-slate-900 rounded-xl p-3 mb-3">
                    <p class="text-sm text-slate-700 dark:text-slate-300">
                      <i class="fas fa-bullseye text-blue-500 text-xs mr-2"></i>
                      <strong>Purpose:</strong> <?= htmlspecialchars($r['reason']) ?>
                    </p>
                  </div>
                <?php endif; ?>
                
                <!-- Actions -->
                <?php if ($r['status']==='pending'): ?>
                  <div class="flex gap-2">
                    <button class="approve-loan flex-1 px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-emerald-700 
                                   hover:from-emerald-700 hover:to-emerald-800 text-white font-medium rounded-xl 
                                   shadow-md hover:shadow-lg transform hover:scale-[1.02] transition-all" 
                            data-id="<?= (int)$r['id'] ?>">
                      <i class="fas fa-check-circle mr-2"></i>Approve
                    </button>
                    <button class="reject-loan flex-1 px-4 py-2.5 bg-gradient-to-r from-rose-600 to-rose-700 
                                   hover:from-rose-700 hover:to-rose-800 text-white font-medium rounded-xl 
                                   shadow-md hover:shadow-lg transform hover:scale-[1.02] transition-all" 
                            data-id="<?= (int)$r['id'] ?>">
                      <i class="fas fa-times-circle mr-2"></i>Reject
                    </button>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>


<script>
function showToast(message, type = 'success') {
  const toast = document.createElement('div');
  toast.className = `fixed top-4 right-4 px-6 py-4 rounded-xl shadow-2xl z-50 transform transition-all duration-300 
                     ${type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'} text-white font-medium flex items-center gap-3`;
  toast.innerHTML = `
    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} text-xl"></i>
    <span>${message}</span>
  `;
  document.body.appendChild(toast);
  
  setTimeout(() => toast.style.opacity = '0', 3000);
  setTimeout(() => toast.remove(), 3500);
}

function handleLeaveAction(id, action) {
  const btn = event.target.closest('button');
  const originalHTML = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
  
  fetch('../action/handle_leave_request.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `id=${id}&action=${action}`
  })
  .then(res => res.json())
  .then(data => {
    if(data.success) {
      showToast(`Leave request ${action}d successfully!`, 'success');
      setTimeout(() => location.reload(), 1000);
    } else {
      showToast(data.message || 'Failed to process request', 'error');
      btn.disabled = false;
      btn.innerHTML = originalHTML;
    }
  })
  .catch(err => {
    showToast('Error: ' + err.message, 'error');
    btn.disabled = false;
    btn.innerHTML = originalHTML;
  });
}

function handleLoanAction(permitId, action) {
  const btn = event.target.closest('button');
  const originalHTML = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
  
  fetch('../action/handle_loan_action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `id=${permitId}&action=${action}`
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      showToast(`Permit ${action}d successfully!`, 'success');
      setTimeout(() => location.reload(), 1000);
    } else {
      showToast('Failed: ' + data.message, 'error');
      btn.disabled = false;
      btn.innerHTML = originalHTML;
    }
  })
  .catch(err => {
    showToast('Error: ' + err.message, 'error');
    btn.disabled = false;
    btn.innerHTML = originalHTML;
  });
}

document.querySelectorAll('.approve-loan').forEach(btn => 
  btn.addEventListener('click', function(){ handleLoanAction(this.dataset.id, 'approve'); })
);
document.querySelectorAll('.reject-loan').forEach(btn => 
  btn.addEventListener('click', function(){ handleLoanAction(this.dataset.id, 'reject'); })
);
document.querySelectorAll('.approve-leave').forEach(btn => 
  btn.addEventListener('click', function(){ handleLeaveAction(this.dataset.id, 'approve'); })
);
document.querySelectorAll('.reject-leave').forEach(btn => 
  btn.addEventListener('click', function(){ handleLeaveAction(this.dataset.id, 'reject'); })
);

document.documentElement.style.scrollBehavior = 'smooth';
</script>
