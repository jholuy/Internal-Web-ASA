<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrator') {
    http_response_code(403);
    exit('Akses ditolak.');
}

function getToolPhotoPath($tool_photo, $user_id)
{
    if (empty($tool_photo)) {
        return null;
    }

    $tool_photo = ltrim($tool_photo, './');

    if (preg_match('#^https?://#i', $tool_photo)) {
        return $tool_photo;
    }

    if (strpos($tool_photo, 'public/assets/') === 0) {
        return $tool_photo;
    }

    if (strpos($tool_photo, 'public/') === 0) {
        return str_replace('public/', 'public/assets/', $tool_photo);
    }

    if (strpos($tool_photo, '/') === false) {
        return 'public/assets/uploads/tools/personal/' . $user_id . '/' . $tool_photo;
    }

    if (strpos($tool_photo, 'uploads/') !== false && strpos($tool_photo, 'public/assets/') !== 0) {
        return 'public/assets/' . $tool_photo;
    }

    return 'public/assets/' . $tool_photo;
}

$current_month = date('Y-m');
$selected_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
if ($selected_user_id <= 0) {
    $selected_user_id = null;
}

$selected_month = $_GET['month'] ?? $current_month;
if (!preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
    $selected_month = $current_month;
}

$technician_stmt = $pdo->prepare("\n    SELECT DISTINCT u.id, u.full_name, u.username\n    FROM users u\n    WHERE u.role IN ('technician', 'technician_manager')\n      AND u.is_active = 1\n      AND (\n          NOT EXISTS (\n              SELECT 1 FROM monthly_checks mc\n              WHERE mc.user_id = u.id\n                AND mc.check_month = ?\n                AND mc.checked_at IS NOT NULL\n          )\n          OR EXISTS (\n              SELECT 1\n              FROM tools t\n              INNER JOIN tool_assignments ta ON ta.tool_id = t.id\n              LEFT JOIN monthly_checks mc ON mc.user_id = u.id AND mc.check_month = ?\n              LEFT JOIN monthly_check_items mci ON mci.check_id = mc.id AND mci.tool_id = t.id\n              WHERE ta.user_id = u.id\n                AND t.tool_type = 'personal'\n                AND mc.checked_at IS NOT NULL\n                AND mci.tool_id IS NULL\n          )\n      )\n    ORDER BY u.full_name\n");
$technician_stmt->execute([$selected_month, $selected_month]);
$technicians = $technician_stmt->fetchAll(PDO::FETCH_ASSOC);

$selected_user = null;
$user_tools = [];
$monthly_check_id = null;
$monthly_check_checked_at = null;

if ($selected_user_id) {
    $user_stmt = $pdo->prepare('SELECT id, full_name, username FROM users WHERE id = ?');
    $user_stmt->execute([$selected_user_id]);
    $selected_user = $user_stmt->fetch(PDO::FETCH_ASSOC);

    if ($selected_user) {
        $check_stmt = $pdo->prepare('SELECT id, checked_at FROM monthly_checks WHERE user_id = ? AND check_month = ?');
        $check_stmt->execute([$selected_user_id, $selected_month]);
        $monthly_check = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($monthly_check) {
            $monthly_check_id = (int)$monthly_check['id'];
            $monthly_check_checked_at = $monthly_check['checked_at'];
        }

        $existing_checks = [];
        if ($monthly_check_id) {
            $items_stmt = $pdo->prepare('SELECT tool_id, status, notes FROM monthly_check_items WHERE check_id = ?');
            $items_stmt->execute([$monthly_check_id]);
            $existing_checks = array_column($items_stmt->fetchAll(PDO::FETCH_ASSOC), null, 'tool_id');
        }

        $tools_stmt = $pdo->prepare("\n            SELECT t.id, t.name, t.code, t.photo_path, t.condition_notes\n            FROM tools t\n            INNER JOIN tool_assignments ta ON t.id = ta.tool_id\n            WHERE ta.user_id = ?\n              AND t.tool_type = 'personal'\n            ORDER BY t.name\n        ");
        $tools_stmt->execute([$selected_user_id]);
        $tool_rows = $tools_stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tool_rows as $row) {
            $tool_id = (int)$row['id'];
            $check = $existing_checks[$tool_id] ?? null;

            $user_tools[] = [
                'id' => $tool_id,
                'name' => $row['name'],
                'code' => $row['code'],
                'photo_path' => getToolPhotoPath($row['photo_path'] ?? '', $selected_user_id),
                'condition_notes' => $row['condition_notes'] ?? '',
                'status' => $check['status'] ?? null,
                'notes' => $check['notes'] ?? '',
            ];
        }
    }
}

$tool_count = count($user_tools);
$completed_count = 0;
foreach ($user_tools as $tool) {
    if (!empty($tool['status'])) {
        $completed_count++;
    }
}
$remaining_count = max($tool_count - $completed_count, 0);

$reopened_due_to_new_tools = false;
if ($monthly_check_id && $monthly_check_checked_at && $remaining_count > 0) {
    $reopened_due_to_new_tools = true;
    try {
        $reopen_stmt = $pdo->prepare('UPDATE monthly_checks SET checked_at = NULL WHERE id = ?');
        $reopen_stmt->execute([$monthly_check_id]);
        $monthly_check_checked_at = null;
    } catch (Exception $e) {
        error_log('Failed to reopen monthly check #' . $monthly_check_id . ': ' . $e->getMessage());
    }
}

$is_finalized = !empty($monthly_check_checked_at) && $remaining_count === 0;
if ($remaining_count > 0) {
    $is_finalized = false;
}
$can_finalize = $monthly_check_id && $remaining_count === 0;

$selected_user_in_options = false;
if ($selected_user_id) {
    foreach ($technicians as $tech) {
        if ((int)$tech['id'] === $selected_user_id) {
            $selected_user_in_options = true;
            break;
        }
    }
}

$tools_json = $tool_count > 0
    ? json_encode($user_tools, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)
    : '[]';
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-tools"></i>
        Pengecekan Tools Bulanan
    </h1>
    <p class="page-description">Pantau dan finalisasi pengecekan tools personal karyawan setiap bulan.</p>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($_SESSION['success_message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i>
            <?= htmlspecialchars($_SESSION['error_message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    <?php if ($selected_user && $reopened_due_to_new_tools): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            Sistem mendeteksi tools baru yang belum diperiksa untuk karyawan ini. Pengecekan bulan <?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?> dibuka kembali secara otomatis.
        </div>
    <?php endif; ?>
    <form method="GET" action="dashboard.php" class="filter-form">
        <input type="hidden" name="page" value="check-monthly-tools">

        <div class="field">
            <label class="form-label">Pilih Karyawan</label>
            <select name="user_id" required class="form-control">
                <option value="">-- Pilih Karyawan --</option>
                <?php foreach ($technicians as $tech): ?>
                    <option value="<?= (int)$tech['id'] ?>" <?= $selected_user_id === (int)$tech['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($tech['full_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($tech['username'], ENT_QUOTES, 'UTF-8') ?>)
                    </option>
                <?php endforeach; ?>
                <?php if ($selected_user_id && $selected_user && !$selected_user_in_options): ?>
                    <option value="<?= (int)$selected_user['id'] ?>" selected disabled>
                        <?= htmlspecialchars($selected_user['full_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($selected_user['username'], ENT_QUOTES, 'UTF-8') ?>) &mdash; sudah diselesaikan
                    </option>
                <?php endif; ?>
            </select>
            <?php if (empty($technicians)): ?>
                <p class="form-note">Semua karyawan telah menyelesaikan pengecekan untuk bulan <?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?>.</p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label class="form-label">Bulan Pengecekan</label>
            <input type="month" name="month" value="<?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?>" class="form-control">
        </div>

        <div class="field submit">
            <button type="submit" class="btn-primary">
                <i class="fas fa-search me-2"></i>
                Mulai Pengecekan
            </button>
        </div>
    </form>
</div>

<?php if ($selected_user_id && !$selected_user): ?>
    <div class="card empty-card">
        <i class="fas fa-user-times"></i>
        <div>
            <h3>Karyawan tidak ditemukan</h3>
            <p>Silakan pilih karyawan lain untuk melanjutkan proses pengecekan.</p>
        </div>
    </div>
<?php endif; ?>

<?php if ($selected_user && $is_finalized): ?>
    <div class="card finalized-card">
        <div class="finalized-icon"><i class="fas fa-flag-checkered"></i></div>
        <div>
            <h3>Pengecekan telah difinalisasi</h3>
            <p>
                Periode <?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?> untuk <?= htmlspecialchars($selected_user['full_name'], ENT_QUOTES, 'UTF-8') ?>
                telah diselesaikan<?= $monthly_check_checked_at ? ' pada ' . htmlspecialchars(date('d M Y H:i', strtotime($monthly_check_checked_at)), ENT_QUOTES, 'UTF-8') : '' ?>.
            </p>
        </div>
    </div>
<?php endif; ?>

<?php if ($selected_user && $tool_count === 0): ?>
    <div class="card empty-card">
        <i class="fas fa-box-open"></i>
        <div>
            <h3>Tidak ada tools personal</h3>
            <p><?= htmlspecialchars($selected_user['full_name'], ENT_QUOTES, 'UTF-8') ?> belum memiliki tools personal yang perlu dicek.</p>
        </div>
    </div>
<?php endif; ?>

<?php if ($selected_user && $tool_count > 0): ?>
    <div class="card progress-card">
        <div class="progress-header">
            <div class="progress-info">
                <h2><?= htmlspecialchars($selected_user['full_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p>Username: <?= htmlspecialchars($selected_user['username'], ENT_QUOTES, 'UTF-8') ?></p>
                <p>Periode: <?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="progress-stats">
                <div class="stats-row">
                    <div class="stat">
                        <span id="completedCount" class="stat-number"><?= $completed_count ?></span>
                        <span>Selesai</span>
                    </div>
                    <div class="stat">
                        <span id="remainingCount" class="stat-number"><?= $remaining_count ?></span>
                        <span>Tersisa</span>
                    </div>
                </div>
                <div class="progress-bar">
                    <div id="progressFill" style="width: <?= $tool_count > 0 ? round(($completed_count / max($tool_count, 1)) * 100) : 0 ?>%"></div>
                </div>
                <p id="remainingLabel" class="progress-note">
                    <?php if ($remaining_count > 0): ?>
                        Masih ada <strong><?= $remaining_count ?></strong> tools yang perlu dicek.
                    <?php else: ?>
                        Semua tools sudah dicek.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <?php if (!$is_finalized): ?>
            <div class="progress-instructions">
                <div><span class="shortcut">1</span> Repair</div>
                <div><span class="shortcut">2</span> Missing</div>
                <div><span class="shortcut">3</span> Good</div>
                <button type="button" id="openSwipeButton" class="btn-outline mobile-only">
                    <i class="fas fa-mobile-alt me-2"></i> Mode Swipe Mobile
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$is_finalized): ?>
        <div class="card workspace-card">
            <div class="workspace-grid">
                <div class="tool-preview">
                    <div class="tool-photo">
                        <img id="toolImage" src="" alt="Foto tool" class="hidden">
                        <div id="toolImagePlaceholder" class="tool-photo-placeholder">
                            <i class="fas fa-camera"></i>
                            <span>Foto belum tersedia</span>
                        </div>
                    </div>
                    <div class="tool-meta">
                        <h3 id="toolName">&ndash;</h3>
                        <p id="toolCode">Kode: &ndash;</p>
                        <p id="toolCondition" class="tool-condition"></p>
                    </div>
                </div>

                <div class="tool-actions">
                    <div class="status-buttons">
                        <button type="button" class="status-btn" data-status="Repair">
                            <i class="fas fa-tools"></i>
                            <span>Repair</span>
                            <small>Tekan 1</small>
                        </button>
                        <button type="button" class="status-btn" data-status="Missing">
                            <i class="fas fa-times-circle"></i>
                            <span>Missing</span>
                            <small>Tekan 2</small>
                        </button>
                        <button type="button" class="status-btn" data-status="Good">
                            <i class="fas fa-check-circle"></i>
                            <span>Good</span>
                            <small>Tekan 3</small>
                        </button>
                    </div>

                    <label for="desktopNotes" class="form-label">Catatan Kondisi (Opsional)</label>
                    <textarea id="desktopNotes" rows="4" class="form-control" placeholder="Tambahkan catatan jika diperlukan..."></textarea>

                    <div class="workspace-footer">
                        <div class="nav-controls">
                            <button type="button" id="prevTool" class="nav-btn" disabled><i class="fas fa-arrow-left"></i></button>
                            <span><span id="toolPosition">1</span> / <?= $tool_count ?></span>
                            <button type="button" id="nextTool" class="nav-btn"><i class="fas fa-arrow-right"></i></button>
                        </div>
                        <button type="button" id="saveAndNext" class="btn-primary" disabled>
                            Simpan &amp; Lanjut
                        </button>
                    </div>

                    <div id="allCheckedMessage" class="completion-banner hidden">
                        <i class="fas fa-check-circle"></i>
                        <span>Semua tools sudah diperiksa! Silakan finalisasi pengecekan.</span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card summary-card">
        <div class="summary-header">
            <h2>Ringkasan Tools</h2>
            <p>Status setiap tools akan diperbarui secara otomatis ketika Anda menyimpan.</p>
        </div>
        <div class="summary-grid" id="toolSummaryList">
            <?php foreach ($user_tools as $tool):
                $status = $tool['status'] ?? '';
                $notes = trim($tool['notes'] ?? '');
                $status_label = $status ?: 'Belum dicek';
                $status_class = $status ? 'is-' . strtolower($status) : 'is-empty';
            ?>
                <div class="summary-item" data-tool-id="<?= (int)$tool['id'] ?>" data-current-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="summary-top">
                        <div>
                            <h3><?= htmlspecialchars($tool['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <span>Kode: <?= htmlspecialchars($tool['code'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <span class="summary-badge <?= $status_class ?>" data-summary-badge>
                            <?= htmlspecialchars($status_label, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <p class="summary-notes <?= $notes === '' ? 'hidden' : '' ?>" data-summary-notes>
                        <?= nl2br(htmlspecialchars($notes, ENT_QUOTES, 'UTF-8')) ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$is_finalized): ?>
        <div class="card finalize-card">
            <div id="finalizeSection" class="<?= $can_finalize ? '' : 'hidden' ?>">
                <form method="POST" action="src/action/finalize_monthly_check.php" onsubmit="return confirm('Yakin menyelesaikan pengecekan bulan ini?')">
                    <input type="hidden" name="user_id" value="<?= (int)$selected_user_id ?>">
                    <input type="hidden" name="month" value="<?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn-success">
                        <i class="fas fa-check-circle me-2"></i>
                        Finalisasi Pengecekan
                    </button>
                </form>
            </div>
            <p id="finalizeHint" class="finalize-hint <?= $can_finalize ? 'hidden' : '' ?>">
                <i class="fas fa-info-circle me-2"></i>
                Lengkapi pengecekan semua tools untuk mengaktifkan tombol finalisasi.
            </p>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if (!$is_finalized && $selected_user && $tool_count > 0): ?>
    <div id="mobileOverlay" class="mobile-overlay hidden">
        <div class="mobile-sheet">
            <header class="mobile-header">
                <button type="button" id="closeSwipeButton" class="mobile-btn">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali</span>
                </button>
                <div class="mobile-title">
                    <span>Pengecekan Tools</span>
                    <strong id="mobilePosition">0 / 0</strong>
                </div>
                <button type="button" id="mobileSkipButton" class="mobile-btn mobile-btn-icon">
                    <i class="fas fa-step-forward"></i>
                </button>
            </header>

            <div class="mobile-body">
                <div id="mobileSwipeZone" class="mobile-swipe-zone">
                    <div class="mobile-photo">
                        <img id="mobileToolImage" src="" alt="Tool" class="hidden">
                        <div id="mobileImagePlaceholder" class="mobile-photo-placeholder">
                            <i class="fas fa-tools"></i>
                            <span>Tanpa foto</span>
                        </div>
                    </div>
                    <div class="mobile-swipe-instructions">
                        <div><i class="fas fa-arrow-left"></i><span>Swipe kiri = Repair</span></div>
                        <div><i class="fas fa-arrow-up"></i><span>Swipe atas = Missing</span></div>
                        <div><i class="fas fa-arrow-right"></i><span>Swipe kanan = Good</span></div>
                    </div>
                    <div id="mobileFeedback" class="mobile-feedback">Geser untuk memilih status</div>
                </div>

                <div class="mobile-description">
                    <div class="mobile-info">
                        <h2 id="mobileToolName">Nama Tool</h2>
                        <p id="mobileToolCode">Kode: &ndash;</p>
                        <p id="mobileCondition" class="mobile-condition"></p>
                    </div>
                    <label for="mobileNotes">Catatan Kondisi (Opsional)</label>
                    <textarea id="mobileNotes" rows="3" class="mobile-notes" placeholder="Tulis catatan sebelum swipe..."></textarea>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(function() {
    const tools = <?= $tools_json ?>;
    const state = {
        tools: Array.isArray(tools) ? tools.map(tool => ({ ...tool })) : [],
        currentIndex: 0,
        selectedStatus: null,
        isSaving: false,
        isFinalized: <?= $is_finalized ? 'true' : 'false' ?>,
        userId: <?= $selected_user_id ? (int)$selected_user_id : 'null' ?>,
        month: '<?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?>'
    };

    if (state.isFinalized || !state.tools.length) {
        return;
    }

    const statusButtons = document.querySelectorAll('.status-btn');
    const toolImage = document.getElementById('toolImage');
    const toolImagePlaceholder = document.getElementById('toolImagePlaceholder');
    const toolName = document.getElementById('toolName');
    const toolCode = document.getElementById('toolCode');
    const toolCondition = document.getElementById('toolCondition');
    const desktopNotes = document.getElementById('desktopNotes');
    const prevBtn = document.getElementById('prevTool');
    const nextBtn = document.getElementById('nextTool');
    const saveBtn = document.getElementById('saveAndNext');
    const positionLabel = document.getElementById('toolPosition');
    const allCheckedMessage = document.getElementById('allCheckedMessage');
    const progressFill = document.getElementById('progressFill');
    const completedCount = document.getElementById('completedCount');
    const remainingCount = document.getElementById('remainingCount');
    const remainingLabel = document.getElementById('remainingLabel');
    const finalizeSection = document.getElementById('finalizeSection');
    const finalizeHint = document.getElementById('finalizeHint');
    const summaryCards = new Map();

    document.querySelectorAll('[data-tool-id]').forEach(card => {
        summaryCards.set(parseInt(card.dataset.toolId, 10), card);
    });

    const openSwipeButton = document.getElementById('openSwipeButton');
    const mobileOverlay = document.getElementById('mobileOverlay');
    const closeSwipeButton = document.getElementById('closeSwipeButton');
    const mobileSkipButton = document.getElementById('mobileSkipButton');
    const mobileNotes = document.getElementById('mobileNotes');
    const mobileToolName = document.getElementById('mobileToolName');
    const mobileToolCode = document.getElementById('mobileToolCode');
    const mobileCondition = document.getElementById('mobileCondition');
    const mobileToolImage = document.getElementById('mobileToolImage');
    const mobileImagePlaceholder = document.getElementById('mobileImagePlaceholder');
    const mobilePosition = document.getElementById('mobilePosition');
    const mobileFeedback = document.getElementById('mobileFeedback');
    const mobileSwipeZone = document.getElementById('mobileSwipeZone');

    let touchStartX = 0;
    let touchStartY = 0;
    let touchActive = false;
    const SWIPE_THRESHOLD = 60;

    function escapeHtml(str) {
        if (typeof str !== 'string') {
            return '';
        }
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function findFirstIncompleteIndex() {
        return state.tools.findIndex(tool => !tool.status);
    }

    function updateStatusButtons() {
        statusButtons.forEach(button => {
            if (!button) return;
            const status = button.dataset.status;
            button.classList.toggle('active', state.selectedStatus === status);
            button.disabled = state.isSaving;
        });
        if (saveBtn) {
            saveBtn.disabled = !state.selectedStatus || state.isSaving;
            saveBtn.classList.toggle('loading', state.isSaving);
        }
    }

    function renderTool() {
        const tool = state.tools[state.currentIndex];
        if (!tool) {
            return;
        }

        toolName.textContent = tool.name || '-';
        toolCode.textContent = tool.code ? `Kode: ${tool.code}` : 'Kode: -';
        toolCondition.textContent = tool.condition_notes || '';

        if (mobileToolName) {
            mobileToolName.textContent = tool.name || 'Nama Tool';
        }
        if (mobileToolCode) {
            mobileToolCode.textContent = tool.code ? `Kode: ${tool.code}` : 'Kode: -';
        }
        if (mobileCondition) {
            mobileCondition.textContent = tool.condition_notes || '';
        }

        if (tool.photo_path) {
            toolImage.src = tool.photo_path;
            toolImage.classList.remove('hidden');
            toolImagePlaceholder.classList.add('hidden');
            if (mobileToolImage) {
                mobileToolImage.src = tool.photo_path;
                mobileToolImage.alt = tool.name ? `Foto ${tool.name}` : 'Foto tool';
                mobileToolImage.classList.remove('hidden');
            }
            if (mobileImagePlaceholder) {
                mobileImagePlaceholder.classList.add('hidden');
            }
        } else {
            toolImage.src = '';
            toolImage.classList.add('hidden');
            toolImagePlaceholder.classList.remove('hidden');
            if (mobileToolImage) {
                mobileToolImage.src = '';
                mobileToolImage.classList.add('hidden');
            }
            if (mobileImagePlaceholder) {
                mobileImagePlaceholder.classList.remove('hidden');
            }
        }

        if (desktopNotes) {
            desktopNotes.value = tool.notes || '';
        }
        if (mobileNotes) {
            mobileNotes.value = tool.notes || '';
        }

        state.selectedStatus = tool.status || null;
        updateStatusButtons();

        if (positionLabel) {
            positionLabel.textContent = `${state.currentIndex + 1}`;
        }
        if (mobilePosition) {
            mobilePosition.textContent = `${state.currentIndex + 1} / ${state.tools.length}`;
        }

        if (prevBtn) {
            prevBtn.disabled = state.currentIndex === 0 || state.isSaving;
        }
        if (nextBtn) {
            nextBtn.disabled = state.currentIndex >= state.tools.length - 1 || state.isSaving;
        }
    }

    function updateSummary(tool) {
        const card = summaryCards.get(tool.id);
        if (!card) return;

        const badge = card.querySelector('[data-summary-badge]');
        const notesNode = card.querySelector('[data-summary-notes]');
        const status = tool.status || '';
        const notes = (tool.notes || '').trim();

        card.dataset.currentStatus = status;

        if (badge) {
            badge.textContent = status || 'Belum dicek';
            badge.classList.remove('is-good', 'is-repair', 'is-missing', 'is-empty');
            badge.classList.add(status ? `is-${status.toLowerCase()}` : 'is-empty');
        }

        if (notesNode) {
            if (notes) {
                notesNode.innerHTML = escapeHtml(notes).replace(/\n/g, '<br>');
                notesNode.classList.remove('hidden');
            } else {
                notesNode.textContent = '';
                notesNode.classList.add('hidden');
            }
        }
    }

    function updateProgress() {
        const completed = state.tools.filter(tool => tool.status).length;
        const remaining = Math.max(state.tools.length - completed, 0);
        const percent = state.tools.length ? Math.round((completed / state.tools.length) * 100) : 0;

        if (completedCount) completedCount.textContent = completed;
        if (remainingCount) remainingCount.textContent = remaining;
        if (progressFill) progressFill.style.width = `${percent}%`;

        if (remainingLabel) {
            remainingLabel.innerHTML = remaining
                ? `Masih ada <strong>${remaining}</strong> tools yang perlu dicek.`
                : 'Semua tools sudah dicek.';
        }

        if (allCheckedMessage) {
            if (remaining === 0) {
                allCheckedMessage.classList.remove('hidden');
            } else {
                allCheckedMessage.classList.add('hidden');
            }
        }

        if (finalizeSection && finalizeHint) {
            if (remaining === 0) {
                finalizeSection.classList.remove('hidden');
                finalizeHint.classList.add('hidden');
            } else {
                finalizeSection.classList.add('hidden');
                finalizeHint.classList.remove('hidden');
            }
        }
    }

    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `<span>${escapeHtml(message)}</span>`;
        document.body.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('visible'));
        setTimeout(() => {
            toast.classList.remove('visible');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    function autoAdvance() {
        const nextIncomplete = state.tools.findIndex((tool, index) => index > state.currentIndex && !tool.status);
        if (nextIncomplete !== -1) {
            setCurrentIndex(nextIncomplete);
            return;
        }
        if (state.currentIndex < state.tools.length - 1) {
            setCurrentIndex(state.currentIndex + 1);
        }
    }

    async function submitStatus(source) {
        if (state.isSaving) {
            return;
        }

        const tool = state.tools[state.currentIndex];
        if (!tool) {
            return;
        }

        const chosenStatus = state.selectedStatus;
        if (!chosenStatus) {
            showToast('Pilih status terlebih dahulu.', 'warn');
            return;
        }

        const notes = (source === 'mobile' && mobileNotes) ? mobileNotes.value : (desktopNotes ? desktopNotes.value : '');
        const payload = new URLSearchParams({
            tool_id: tool.id,
            status: chosenStatus,
            notes: notes,
            month: state.month
        });
        if (state.userId) {
            payload.append('user_id', state.userId);
        }

        try {
            state.isSaving = true;
            updateStatusButtons();
            if (source === 'mobile' && mobileFeedback) {
                mobileFeedback.textContent = 'Menyimpan status...';
                mobileFeedback.classList.remove('warn');
                mobileFeedback.classList.add('saving');
            }

            const response = await fetch('src/action/update_tool_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: payload
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();
            if (!result.success) {
                throw new Error(result.error || 'Gagal menyimpan status');
            }

            const trimmedNotes = notes.trim();
            tool.status = chosenStatus;
            tool.notes = trimmedNotes;
            if (desktopNotes) desktopNotes.value = trimmedNotes;
            if (mobileNotes) mobileNotes.value = trimmedNotes;

            updateSummary(tool);
            updateProgress();
            showToast(`Status ${tool.name} disimpan sebagai ${chosenStatus}.`, 'success');

            if (source === 'mobile' && mobileFeedback) {
                mobileFeedback.textContent = `Disimpan sebagai ${chosenStatus}. Geser lagi untuk lanjut.`;
                mobileFeedback.classList.remove('warn');
                mobileFeedback.classList.remove('saving');
            }

            setTimeout(() => {
                autoAdvance();
            }, 400);
        } catch (error) {
            console.error(error);
            showToast('Gagal menyimpan status. Silakan coba lagi.', 'error');
            if (source === 'mobile' && mobileFeedback) {
                mobileFeedback.textContent = 'Terjadi kesalahan. Coba lagi.';
                mobileFeedback.classList.add('warn');
            }
        } finally {
            state.isSaving = false;
            updateStatusButtons();
        }
    }

    function setCurrentIndex(index) {
        if (index < 0 || index >= state.tools.length) {
            return;
        }
        state.currentIndex = index;
        renderTool();
    }

    function setStatus(status) {
        state.selectedStatus = status;
        updateStatusButtons();
    }

    function handleKeyboard(event) {
        if (['INPUT', 'TEXTAREA'].includes(event.target.tagName)) {
            return;
        }

        if (event.key === '1') {
            setStatus('Repair');
        } else if (event.key === '2') {
            setStatus('Missing');
        } else if (event.key === '3') {
            setStatus('Good');
        } else if (event.key === 'Enter') {
            event.preventDefault();
            submitStatus('desktop');
        } else if (event.key === 'ArrowLeft') {
            setCurrentIndex(state.currentIndex - 1);
        } else if (event.key === 'ArrowRight') {
            setCurrentIndex(state.currentIndex + 1);
        }
    }

    function openMobileOverlay(auto = false) {
        if (!mobileOverlay) return;
        mobileOverlay.classList.remove('hidden');
        document.body.classList.add('no-scroll');
        if (mobileNotes) {
            mobileNotes.focus({ preventScroll: true });
        }
        if (auto && mobileFeedback) {
            mobileFeedback.textContent = 'Geser kiri/kanan/atas untuk memilih status.';
            mobileFeedback.classList.remove('warn', 'saving');
        }
    }

    function closeMobileOverlay() {
        if (!mobileOverlay) return;
        mobileOverlay.classList.add('hidden');
        document.body.classList.remove('no-scroll');
    }

    function handleTouchStart(evt) {
        if (!mobileOverlay || mobileOverlay.classList.contains('hidden')) return;
        if (evt.target.closest('textarea')) return;
        const touch = evt.touches[0];
        touchStartX = touch.clientX;
        touchStartY = touch.clientY;
        touchActive = true;
        if (mobileFeedback) {
            mobileFeedback.textContent = 'Geser untuk memilih status';
            mobileFeedback.classList.remove('warn', 'saving');
        }
    }

    function handleTouchMove(evt) {
        if (!touchActive) return;
        evt.preventDefault();
    }

    function handleTouchEnd(evt) {
        if (!touchActive) return;
        touchActive = false;

        if (evt.target.closest('textarea')) return;

        const touch = evt.changedTouches[0];
        const diffX = touch.clientX - touchStartX;
        const diffY = touch.clientY - touchStartY;
        const absX = Math.abs(diffX);
        const absY = Math.abs(diffY);

        let chosenStatus = null;
        if (absX > absY && absX > SWIPE_THRESHOLD) {
            chosenStatus = diffX > 0 ? 'Good' : 'Repair';
        } else if (absY > absX && diffY < -SWIPE_THRESHOLD) {
            chosenStatus = 'Missing';
        }

        if (!chosenStatus) {
            if (mobileFeedback) {
                mobileFeedback.textContent = 'Swipe tidak dikenali. Coba lagi.';
                mobileFeedback.classList.add('warn');
            }
            return;
        }

        setStatus(chosenStatus);
        submitStatus('mobile');
    }

    statusButtons.forEach(button => {
        button.addEventListener('click', () => {
            if (state.isSaving) return;
            setStatus(button.dataset.status);
        });
    });

    if (prevBtn) {
        prevBtn.addEventListener('click', () => setCurrentIndex(state.currentIndex - 1));
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', () => setCurrentIndex(state.currentIndex + 1));
    }
    if (saveBtn) {
        saveBtn.addEventListener('click', () => submitStatus('desktop'));
    }

    document.addEventListener('keydown', handleKeyboard);

    if (openSwipeButton) {
        openSwipeButton.addEventListener('click', () => openMobileOverlay(true));
    }
    if (closeSwipeButton) {
        closeSwipeButton.addEventListener('click', closeMobileOverlay);
    }
    if (mobileSkipButton) {
        mobileSkipButton.addEventListener('click', () => {
            if (state.currentIndex < state.tools.length - 1) {
                setCurrentIndex(state.currentIndex + 1);
            }
        });
    }

    if (mobileSwipeZone) {
        mobileSwipeZone.addEventListener('touchstart', handleTouchStart, { passive: false });
        mobileSwipeZone.addEventListener('touchmove', handleTouchMove, { passive: false });
        mobileSwipeZone.addEventListener('touchend', handleTouchEnd, { passive: false });
    }

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            closeMobileOverlay();
        }
    });

    updateProgress();
    const firstPending = findFirstIncompleteIndex();
    state.currentIndex = firstPending >= 0 ? firstPending : 0;
    renderTool();

    if (window.innerWidth < 768 && firstPending >= 0) {
        openMobileOverlay(true);
    }
})();
</script>

<style>
:root {
    color-scheme: light dark;
}

select option {
    background-color: #ffffff !important;
    color: #0f172a !important;
}

.dark select option {
    background-color: rgb(30 41 59) !important;
    color: white !important;
}

.hidden {
    display: none !important;
}

.no-scroll {
    overflow: hidden;
}

.page-header {
    margin-bottom: 1.5rem;
}

.page-title {
    font-size: 1.75rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #1e293b;
}

.dark .page-title {
    color: #f1f5f9;
}

.page-description {
    color: #64748b;
    margin-top: 0.25rem;
}

.dark .page-description {
    color: #94a3b8;
}

.alert {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    border-radius: 0.75rem;
    padding: 0.75rem 1rem;
    margin-top: 1rem;
    font-size: 0.95rem;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
}

.alert-error {
    background: #fee2e2;
    color: #b91c1c;
}

.alert-info {
    background: #e0f2fe;
    color: #0369a1;
}

.card {
    background: rgba(255, 255, 255, 0.96);
    border-radius: 1rem;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.1);
    padding: 1.5rem;
    margin-bottom: 1.75rem;
}

.dark .card {
    background: rgba(30, 41, 59, 0.96);
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.3);
}

.filter-form {
    display: grid;
    gap: 1rem;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    align-items: end;
}

.field.submit {
    justify-self: end;
}

.form-label {
    display: block;
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.35rem;
    color: #0f172a;
}

.dark .form-label {
    color: #f1f5f9;
}

.form-control {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid rgba(148, 163, 184, 0.4);
    padding: 0.65rem 0.9rem;
    font-size: 0.95rem;
    background: rgba(249, 250, 251, 0.9);
    color: #0f172a;
}

.dark .form-control {
    background: rgba(30, 41, 59, 0.9);
    color: #f1f5f9;
    border-color: rgba(71, 85, 105, 0.6);
}

.form-control:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
}

.dark .form-control:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
}

.form-note {
    font-size: 0.8rem;
    margin-top: 0.4rem;
    color: #64748b;
}

.dark .form-note {
    color: #94a3b8;
}

.btn-primary,
.btn-outline,
.btn-success {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    border-radius: 0.9rem;
    padding: 0.75rem 1.3rem;
    font-weight: 600;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    cursor: pointer;
    border: none;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 15px 30px rgba(37, 99, 235, 0.3);
}

.btn-primary.loading {
    opacity: 0.7;
    cursor: wait;
    box-shadow: none;
}

.btn-outline {
    background: transparent;
    border: 1px solid rgba(37, 99, 235, 0.3);
    color: #1d4ed8;
}

.btn-outline:hover {
    background: rgba(37, 99, 235, 0.08);
}

.btn-success {
    background: linear-gradient(135deg, #16a34a, #15803d);
    color: white;
}

.btn-success:hover {
    transform: translateY(-1px);
    box-shadow: 0 15px 30px rgba(22, 163, 74, 0.25);
}

.mobile-only {
    display: inline-flex;
}

.empty-card,
.finalized-card {
    display: flex;
    gap: 1rem;
    align-items: center;
    color: #475569;
}

.dark .empty-card,
.dark .finalized-card {
    color: #94a3b8;
}

.empty-card i,
.finalized-card .finalized-icon {
    font-size: 2rem;
    color: rgba(37, 99, 235, 0.5);
}

.progress-card {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.progress-header {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.progress-info h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e293b;
}

.dark .progress-info h2 {
    color: #f1f5f9;
}

.progress-info p {
    color: #64748b;
    margin: 0.1rem 0;
}

.dark .progress-info p {
    color: #94a3b8;
}

.progress-stats {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.stats-row {
    display: flex;
    gap: 1rem;
}

.stat {
    background: rgba(37, 99, 235, 0.08);
    border-radius: 0.85rem;
    padding: 0.65rem 0.9rem;
    text-align: center;
    flex: 1;
}

.stat-number {
    display: block;
    font-size: 1.3rem;
    font-weight: 700;
    color: #2563eb;
}

.progress-bar {
    width: 100%;
    height: 10px;
    border-radius: 999px;
    background: rgba(148, 163, 184, 0.25);
    overflow: hidden;
}

.progress-bar > div {
    height: 100%;
    background: linear-gradient(135deg, #22c55e, #15803d);
    transition: width 0.4s ease;
}

.progress-note {
    font-size: 0.85rem;
    color: #475569;
}

.dark .progress-note {
    color: #94a3b8;
}

.progress-instructions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 1rem;
    background: rgba(37, 99, 235, 0.05);
    padding: 0.75rem 1rem;
    border-radius: 0.9rem;
    font-size: 0.85rem;
    color: #1d4ed8;
    margin-bottom: 1.5rem;
}

.shortcut {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border-radius: 0.65rem;
    background: #2563eb;
    color: white;
    font-weight: 700;
}

.desktop-stage {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
}

.tool-visual {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
    background: rgba(148, 163, 184, 0.1);
    border-radius: 1.2rem;
    padding: 1.5rem;
}

.dark .tool-visual {
    background: rgba(15, 23, 42, 0.6);
}

.tool-photo {
    width: 180px;
    height: 180px;
    border-radius: 1.5rem;
    overflow: hidden;
    border: 4px solid rgba(255, 255, 255, 0.8);
    box-shadow: 0 20px 35px rgba(15, 23, 42, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.85);
}

.dark .tool-photo {
    border-color: rgba(51, 65, 85, 0.8);
    background: rgba(30, 41, 59, 0.85);
    box-shadow: 0 20px 35px rgba(0, 0, 0, 0.4);
}

.tool-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.tool-photo-placeholder {
    text-align: center;
    color: #94a3b8;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.18em;
}

.dark .tool-photo-placeholder {
    color: #64748b;
}

.tool-photo-placeholder i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.tool-meta h3 {
    font-size: 1.6rem;
    font-weight: 700;
}

.dark .tool-meta h3 {
    color: #f1f5f9;
}

.tool-meta p {
    font-size: 0.9rem;
    color: #475569;
}

.dark .tool-meta p {
    color: #94a3b8;
}

.tool-condition {
    font-size: 0.8rem;
    color: #64748b;
}

.dark .tool-condition {
    color: #94a3b8;
}

.tool-actions {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    background: rgba(148, 163, 184, 0.08);
    border-radius: 1.2rem;
    padding: 1.5rem;
}

.dark .tool-actions {
    background: rgba(15, 23, 42, 0.6);
}

.status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.75rem;
}

.status-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    border-radius: 1rem;
    border: 2px solid rgba(148, 163, 184, 0.4);
    padding: 0.9rem 1rem;
    background: #f8fafc;
    color: #0f172a;
    cursor: pointer;
    transition: all 0.2s ease;
}

.dark .status-btn {
    background: rgba(30, 41, 59, 0.8);
    color: #f1f5f9;
    border-color: rgba(71, 85, 105, 0.6);
}

.status-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12);
}

.status-btn.active {
    border-color: #2563eb;
    background: #dbeafe;
    color: #1d4ed8;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
}

.desktop-controls {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    align-items: center;
    justify-content: space-between;
}

.nav-buttons {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.9rem;
    color: #475569;
}

.dark .nav-buttons {
    color: #94a3b8;
}

.nav-btn {
    width: 40px;
    height: 40px;
    border-radius: 999px;
    border: 1px solid rgba(148, 163, 184, 0.5);
    background: white;
    color: #0f172a;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

.dark .nav-btn {
    background: rgba(30, 41, 59, 0.8);
    color: #f1f5f9;
    border-color: rgba(71, 85, 105, 0.6);
}

.nav-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.completion-banner {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: rgba(22, 163, 74, 0.1);
    border: 1px solid rgba(22, 163, 74, 0.2);
    border-radius: 0.9rem;
    padding: 0.75rem 1rem;
    font-size: 0.9rem;
    color: #166534;
}

.completion-banner.hidden {
    display: none;
}

.mobile-hint {
    margin-top: 1.5rem;
    padding: 1rem;
    border-radius: 0.9rem;
    background: rgba(37, 99, 235, 0.1);
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.mobile-hint-content {
    display: flex;
    gap: 0.75rem;
    color: #1d4ed8;
    font-size: 0.9rem;
}

.mobile-hint-content ul {
    margin: 0.5rem 0 0;
    padding-left: 1rem;
    font-size: 0.85rem;
}

.tool-summary {
    margin-top: 2rem;
}

.tool-summary h3 {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 1rem;
}

.tool-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
}

.summary-card {
    border-radius: 1rem;
    border: 1px solid rgba(148, 163, 184, 0.25);
    padding: 1rem;
    background: white;
}

.dark .summary-card {
    background: rgba(30, 41, 59, 0.8);
    border-color: rgba(71, 85, 105, 0.4);
}

.summary-header {
    display: flex;
    justify-content: space-between;
    gap: 0.75rem;
    align-items: flex-start;
}

.summary-header h4 {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 0.2rem;
}

.dark .summary-header h4 {
    color: #f1f5f9;
}

.summary-header span {
    font-size: 0.75rem;
    color: #64748b;
}

.dark .summary-header span {
    color: #94a3b8;
}

.badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.3rem 0.75rem;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
}

.badge-success { background: #dcfce7; color: #166534; }
.badge-good { background: #dcfce7; color: #15803d; }
.badge-repair { background: #fef3c7; color: #92400e; }
.badge-missing { background: #fee2e2; color: #b91c1c; }
.badge-muted { background: #e2e8f0; color: #475569; }
.summary-notes {
    margin-top: 0.75rem;
    font-size: 0.85rem;
    color: #475569;
}

.dark .summary-notes {
    color: #94a3b8;
}

.summary-notes.hidden {
    display: none;
}
.finalize-area {
    margin-top: 2rem;
    text-align: center;
}
.finalize-hint {
    margin-top: 0.75rem;
    font-size: 0.85rem;
    color: #64748b;
}

.dark .finalize-hint {
    color: #94a3b8;
}

.finalize-hint.hidden {
    display: none;
}
.toast {
    position: fixed;
    top: 1.5rem;
    right: 1.5rem;
    border-radius: 0.9rem;
    padding: 0.75rem 1.2rem;
    color: white;
    font-weight: 600;
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.25);
    z-index: 2000;
    transition: transform 0.2s ease, opacity 0.2s ease;
}
.toast.info { background: #2563eb; }
.toast.success { background: #16a34a; }
.toast.error { background: #dc2626; }
.toast.hide {
    opacity: 0;
    transform: translateX(16px);
}
.mobile-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.92);
    backdrop-filter: blur(12px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1800;
    padding: 0;
}
.mobile-overlay.hidden {
    display: none;
}
.mobile-sheet {
    width: min(480px, 100%);
    height: 100dvh;
    display: flex;
    flex-direction: column;
    color: white;
}
.mobile-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    background: rgba(15, 23, 42, 0.6);
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
}
.mobile-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 999px;
    border: none;
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
    font-weight: 600;
    font-size: 0.9rem;
}
.mobile-btn i {
    font-size: 1rem;
}
.mobile-btn-icon {
    padding: 0.5rem;
}
.mobile-title {
    text-align: center;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.18em;
}
.mobile-title strong {
    display: block;
    font-size: 0.95rem;
    letter-spacing: normal;
    margin-top: 0.2rem;
}
.mobile-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    padding: 1.5rem;
}
.mobile-swipe-zone {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 1.2rem;
    text-align: center;
    touch-action: none;
}
.mobile-photo {
    width: 200px;
    height: 200px;
    border-radius: 1.8rem;
    border: 4px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 35px 50px rgba(15, 23, 42, 0.35);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.1);
}
.mobile-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.mobile-photo-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.75rem;
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.2em;
}
.mobile-photo-placeholder i {
    font-size: 2rem;
    margin-bottom: 0.75rem;
}
.mobile-info h2 {
    font-size: 1.6rem;
    font-weight: 700;
    margin-bottom: 0.3rem;
}
.mobile-info p {
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.7);
.mobile-swipe-instructions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.75rem;
    width: 100%;
}
.mobile-swipe-instructions div {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    background: rgba(255, 255, 255, 0.12);
    padding: 0.6rem 0.9rem;
    border-radius: 0.9rem;
    font-size: 0.9rem;
}
.mobile-feedback {
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.7);
}
.mobile-feedback.saving { color: #86efac; }
.mobile-feedback.warn { color: #facc15; }
.mobile-description {
    background: rgba(255, 255, 255, 0.12);
    border-radius: 1.2rem;
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    text-align: left;
}
    color: rgba(255, 255, 255, 0.7);
}
.mobile-description label {
    font-size: 0.85rem;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.85);
}
.mobile-notes {
    width: 100%;
    border-radius: 1rem;
    border: none;
    padding: 0.85rem 1rem;
    background: rgba(255, 255, 255, 0.12);
    color: white;
    resize: none;
}
.mobile-notes:focus {
    outline: none;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.4);
}

@media (min-width: 768px) {
    .desktop-instructions {
        display: flex;
    }
    .desktop-stage {
        grid-template-columns: 1fr 1fr;
    }
    .mobile-hint {
        display: none;
    }
}

@media (prefers-color-scheme: dark) {
    :root {
        --card-bg: rgba(15, 23, 42, 0.65);
    }
    body {
        color: #e2e8f0;
    }
    .form-select,
    .form-textarea {
        background: rgba(15, 23, 42, 0.65);
        color: #e2e8f0;
        border-color: rgba(148, 163, 184, 0.35);
    }
    .status-btn {
        background: rgba(15, 23, 42, 0.6);
        border-color: rgba(148, 163, 184, 0.35);
        color: #e2e8f0;
    }
    .tool-visual,
    .tool-actions {
        background: rgba(15, 23, 42, 0.45);
    }
    .summary-card {
        background: rgba(15, 23, 42, 0.55);
        border-color: rgba(148, 163, 184, 0.3);
    }
}
</style>

