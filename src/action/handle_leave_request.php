<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$roleStr = strtolower(trim($_SESSION['role'] ?? ''));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);
if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$id = $_POST['id'] ?? null;
$action = $_POST['action'] ?? '';
if (!$id || !in_array($action, ['approve','reject'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Bad request']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT * FROM leave_requests WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $req = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$req) {
        echo json_encode(['success' => false, 'message' => 'Request not found']);
        exit;
    }
    if ($req['status'] !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Request already processed']);
        exit;
    }

    if ($action === 'reject') {
        $upd = $pdo->prepare('UPDATE leave_requests SET status = "rejected", decided_at = NOW(), decided_by = ? WHERE id = ?');
        $upd->execute([$_SESSION['user_id'], $id]);
        echo json_encode(['success' => true]);
        exit;
    }

    // Approve: insert per-day attendance entries
    $pdo->beginTransaction();
    try {
        // Only update leave request status if it's still pending
        if ($req['status'] === 'pending') {
            $upd = $pdo->prepare('UPDATE leave_requests SET status = "approved", decided_at = NOW(), decided_by = ? WHERE id = ?');
            $upd->execute([$_SESSION['user_id'], $id]);
        }

        $userId = (int)$req['user_id'];
        $type = $req['type']; // permission|sick
        $status = $type === 'permission' ? 'Izin' : 'Sakit';
        $reason = trim($req['reason'] ?? '');
        $proof = $req['proof_path'] ?? null;
        $s = strtotime($req['start_date']);
        $e = strtotime($req['end_date']);
        if ($s === false || $e === false) { throw new Exception('Tanggal tidak valid'); }
        if ($e < $s) { [$s,$e] = [$e,$s]; }

        $ins = $pdo->prepare('INSERT INTO attendances (user_id, attendance_date, status, notes, check_in_photo) VALUES (?,?,?,?,?)');
        $upd = $pdo->prepare('UPDATE attendances SET status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND attendance_date = ?');
        $exists = $pdo->prepare('SELECT id, status FROM attendances WHERE user_id = ? AND attendance_date = ?');
        
        for ($t=$s; $t <= $e; $t = strtotime('+1 day', $t)) {
            $d = date('Y-m-d', $t);
            $exists->execute([$userId, $d]);
            $existingRecord = $exists->fetch(PDO::FETCH_ASSOC);
            
            $notes = $status === 'Sakit' ? ($reason ?: 'Sakit') : ($reason ?: 'Izin');
            
            if ($existingRecord) {
                // Allow updating Alpha status to leave status for both permission and sick leave
                if ($existingRecord['status'] === 'Alpha') {
                    $upd->execute([$status, $notes, $userId, $d]);
                }
                // If existing record is not Alpha, skip (don't overwrite other statuses)
            } else {
                // No existing record, create new
                $ins->execute([$userId, $d, $status, $notes, $proof]);
            }
        }

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $ex) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal memproses: '.$ex->getMessage()]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: '.$e->getMessage()]);
}
?>