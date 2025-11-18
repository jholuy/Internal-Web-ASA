<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$id = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$id || !in_array($action, ['approve','reject'])) {
    echo json_encode(['success'=>false,'message'=>'Invalid request']);
    exit;
}

// Ambil permit detail
$stmt = $pdo->prepare("SELECT tp.*, t.current_status, t.name as tool_name
                       FROM tool_permits tp
                       JOIN tools t ON tp.tool_id = t.id
                       WHERE tp.id = ?");
$stmt->execute([$id]);
$permit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$permit) {
    echo json_encode(['success'=>false,'message'=>'Permit not found']);
    exit;
}

// CEK AUTHORIZATION BERDASARKAN ROLE DAN JENIS PERMIT
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$canApprove = false;

// ===== PERBAIKAN AUTHORIZATION LOGIC =====
if ($role === 'administrator') {
    // Admin bisa approve SEMUA jenis permit: loan, return, handover, project
    $canApprove = true;
} else {
    // User biasa (technician) hanya bisa approve:
    
    // 1. Handover yang ditujukan ke mereka
    if ($permit['permit_type'] === 'handover' && $permit['to_user_id'] == $user_id) {
        $canApprove = true;
    }
    
    // 2. Return yang ditujukan ke mereka (jika ada return request ke user)
    if ($permit['permit_type'] === 'return' && $permit['to_user_id'] == $user_id) {
        $canApprove = true;
    }
    
    // 3. Handover jika mereka adalah pemegang saat ini (dari sisi pengirim)
    if ($permit['permit_type'] === 'handover') {
        // Cek siapa pemegang tool saat ini
        $stmt = $pdo->prepare("
            SELECT tp.to_user_id 
            FROM tool_permits tp 
            WHERE tp.tool_id = ? 
            AND tp.status = 'approved' 
            AND tp.permit_type IN ('loan', 'handover')
            ORDER BY tp.id DESC LIMIT 1
        ");
        $stmt->execute([$permit['tool_id']]);
        $currentHolder = $stmt->fetchColumn();
        
        if ($currentHolder == $user_id) {
            $canApprove = true;
        }
    }
}

if (!$canApprove) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$status = $action === 'approve' ? 'approved' : 'rejected';

// Update permit
$stmt = $pdo->prepare("UPDATE tool_permits 
                       SET status=?, approved_at=NOW(), approved_by=? 
                       WHERE id=?");
$stmt->execute([$status, $user_id, $id]);

if ($status === 'approved') {
    // Tentukan status alat baru berdasarkan jenis permit
    $newStatus = '';
    
    switch ($permit['permit_type']) {
        case 'loan':
            $newStatus = 'Loan';
            break;
        case 'handover':
            $newStatus = 'Handover';
            break;
        case 'return':  // RETURN: Kembalikan status ke Ready
            $newStatus = 'Ready';
            break;
        case 'project':
            $newStatus = 'Project';
            break;
        default:
            $newStatus = 'Ready';
    }

    // Simpan history
    $pdo->prepare("INSERT INTO tool_status_history 
          (tool_id, from_status, to_status, user_id, notes, photo_proof_path) 
          VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([
            $permit['tool_id'],
            $permit['current_status'],
            $newStatus,
            $user_id,
            $permit['reason'] ?? 'Pengembalian tool',
            $permit['photo_proof_path'] ?? null
        ]);

    // Update status alat
    $pdo->prepare("UPDATE tools SET current_status=? WHERE id=?")
        ->execute([$newStatus, $permit['tool_id']]);
}

echo json_encode(['success'=>true]);
?>