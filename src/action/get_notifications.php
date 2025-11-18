<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/avatar.php';

header('Content-Type: application/json');

$userId = (int)($_SESSION['user_id'] ?? 0);
$roleStr = strtolower(trim($_SESSION['role'] ?? ''));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);

$limit = 15;
$items = [];
$pendingLoanTotal = 0;
$pendingLeaveTotal = 0;
$pendingPasswordTotal = 0;
$overdueCounter = 0;
$birthdayCount = 0;

try {
    // Birthdays first
    $birthdayRows = [];
    try {
        $birthdayStmt = $pdo->prepare("SELECT id, username, full_name, avatar, birth_date FROM users WHERE is_active = 1 AND birth_date IS NOT NULL AND DATE_FORMAT(birth_date, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d') ORDER BY full_name ASC");
        $birthdayStmt->execute();
        $birthdayRows = $birthdayStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $birthdayErr) {
        $birthdayRows = [];
    }

    if ($birthdayRows) {
        $birthdayCount = count($birthdayRows);
        $todayDate = date('Y-m-d');
        $items[] = [
            'kind' => 'birthday',
            'id' => 'birthday-' . date('Ymd'),
            'created_at' => $todayDate . ' 00:00:01',
            'thread_date' => $todayDate,
            'birthday_users' => array_map(function ($row) {
                return [
                    'id' => (int)$row['id'],
                    'full_name' => $row['full_name'] ?? ($row['username'] ?? 'Pengguna'),
                    'username' => $row['username'] ?? null,
                    'avatar_url' => getAvatarUrl($row),
                ];
            }, $birthdayRows)
        ];
    }

    // Tool permits: pending
    if ($isAdmin) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tool_permits WHERE status = 'pending'");
        $stmt->execute();
        $pendingLoanTotal = (int)$stmt->fetchColumn();

        $sql = "SELECT tp.*, 
                       ufrom.full_name AS from_user_name, uto.full_name AS to_user_name,
                       t.name AS tool_name, t.code AS tool_code
                FROM tool_permits tp
                LEFT JOIN users ufrom ON ufrom.id = tp.from_user_id
                LEFT JOIN users uto ON uto.id = tp.to_user_id
                LEFT JOIN tools t ON t.id = tp.tool_id
                WHERE tp.status = 'pending'
                ORDER BY tp.created_at DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tool_permits WHERE status = 'pending' AND to_user_id = :uid AND permit_type IN ('handover','return')");
        $stmt->execute([':uid' => $userId]);
        $pendingLoanTotal = (int)$stmt->fetchColumn();

        $sql = "SELECT tp.*, 
                       ufrom.full_name AS from_user_name, uto.full_name AS to_user_name,
                       t.name AS tool_name, t.code AS tool_code
                FROM tool_permits tp
                LEFT JOIN users ufrom ON ufrom.id = tp.from_user_id
                LEFT JOIN users uto ON uto.id = tp.to_user_id
                LEFT JOIN tools t ON t.id = tp.tool_id
                WHERE tp.status = 'pending' AND tp.to_user_id = :uid AND tp.permit_type IN ('handover','return')
                ORDER BY tp.created_at DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $userId]);
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $items[] = [
            'kind' => 'loan',
            'id' => (int)$r['id'],
            'created_at' => $r['created_at'],
            'status' => $r['status'],
            'permit_type' => $r['permit_type'],
            'tool_name' => $r['tool_name'] ?? null,
            'tool_code' => $r['tool_code'] ?? null,
            'from_user_name' => $r['from_user_name'] ?? null,
            'to_user_name' => $r['to_user_name'] ?? null,
            'start_date' => $r['start_date'] ?? null,
            'end_date' => $r['end_date'] ?? null,
            'photo_proof_path' => $r['photo_proof_path'] ?? null,
            'reason' => $r['reason'] ?? null,
        ];
    }

    // Schedules: for assignees, show today's schedule
    try {
        // Hide schedule notifications after 17:30 local time
        if (date('H:i') >= '17:30') {
            throw new Exception('Cutoff passed');
        }
        $today = date('Y-m-d');
        $sql = "SELECT s.*, u.full_name AS admin_name
                FROM schedules s
                LEFT JOIN users u ON u.id = s.created_by
                INNER JOIN schedule_assignees sa ON sa.schedule_id = s.id
                WHERE sa.user_id = :uid AND s.schedule_date = :today
                ORDER BY s.created_at DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $userId, ':today' => $today]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $items[] = [
                'kind' => 'schedule',
                'id' => (int)$r['id'],
                'created_at' => $r['created_at'],
                'status' => 'info',
                'title' => 'Jadwal Hari Ini',
                'destination' => $r['destination'],
                'details' => $r['details'],
                'schedule_date' => $r['schedule_date'],
                'created_by' => $r['admin_name'] ?? 'Administrator',
            ];
        }
    } catch (Throwable $e) {
        // schedules tables missing; ignore
    }

    // Overdue company tool loans (>3 days) - admin sees all, borrower sees their own
    try {
                $overdueSql = "
                        SELECT tp.id, tp.tool_id, tp.to_user_id, tp.start_date, tp.approved_at, tp.created_at,
                                     t.name AS tool_name, t.code AS tool_code,
                                     uto.full_name AS borrower_name,
                                     TIMESTAMPDIFF(HOUR, COALESCE(tp.start_date, tp.approved_at, tp.created_at), NOW()) AS hours_out
                        FROM tool_permits tp
                        JOIN tools t ON t.id = tp.tool_id
                        JOIN users uto ON uto.id = tp.to_user_id
            WHERE tp.status = 'approved'
              AND tp.permit_type IN ('loan', 'handover')
              AND t.tool_type = 'company'
              AND t.current_status IN ('Loan', 'Handover', 'Project')
              AND TIMESTAMPDIFF(HOUR, COALESCE(tp.start_date, tp.approved_at, tp.created_at), NOW()) > 72
                            AND uto.role = 'technician'
                            AND uto.is_active = 1
              AND tp.id = (
                  SELECT tp2.id
                  FROM tool_permits tp2
                  WHERE tp2.tool_id = tp.tool_id
                    AND tp2.status = 'approved'
                    AND tp2.permit_type IN ('loan', 'handover')
                  ORDER BY COALESCE(tp2.approved_at, tp2.created_at) DESC, tp2.id DESC
                  LIMIT 1
              )
        ";

        if (!$isAdmin) {
            $overdueSql .= " AND tp.to_user_id = :uid";
        }

        $stmt = $pdo->prepare($overdueSql);
        if ($isAdmin) {
            $stmt->execute();
        } else {
            $stmt->execute([':uid' => $userId]);
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $overdueCounter = count($rows);

        foreach ($rows as $r) {
            $startRaw = $r['start_date'] ?: $r['approved_at'] ?: $r['created_at'];
            $borrowedAt = $startRaw ? date('Y-m-d H:i:s', strtotime($startRaw)) : null;
            $dueAt = $borrowedAt ? date('Y-m-d H:i:s', strtotime($borrowedAt . ' +3 days')) : null;
            $hoursOut = (int)($r['hours_out'] ?? 0);
            $extraHours = max($hoursOut - 72, 0);
            $overText = 'Telah melewati batas pinjam 3 hari';
            if ($extraHours > 0) {
                $days = intdiv($extraHours, 24);
                $hours = $extraHours % 24;
                $segments = [];
                if ($days > 0) {
                    $segments[] = $days . ' hari';
                }
                if ($hours > 0) {
                    $segments[] = $hours . ' jam';
                }
                if ($segments) {
                    $overText = 'Terlambat ' . implode(' ', $segments);
                }
            }

            $items[] = [
                'kind' => 'overdue',
                'id' => (int)$r['id'],
                'created_at' => date('Y-m-d H:i:s'),
                'tool_name' => $r['tool_name'] ?? null,
                'tool_code' => $r['tool_code'] ?? null,
                'borrower_name' => $r['borrower_name'] ?? ($isAdmin ? 'Pengguna' : null),
                'borrowed_at' => $borrowedAt,
                'due_at' => $dueAt,
                'hours_out' => $hoursOut,
                'over_text' => $overText,
            ];
        }
    } catch (Throwable $overdueErr) {
        // ignore overdue errors silently
    }

    // Leave requests: pending (admin only)
    if ($isAdmin) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'");
        $stmt->execute();
        $pendingLeaveTotal = (int)$stmt->fetchColumn();

        $sql = "SELECT lr.*, u.full_name AS user_name, u.username
                FROM leave_requests lr
                LEFT JOIN users u ON u.id = lr.user_id
                WHERE lr.status = 'pending'
                ORDER BY lr.created_at DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $items[] = [
                'kind' => 'leave',
                'id' => (int)$r['id'],
                'created_at' => $r['created_at'],
                'status' => $r['status'],
                'type' => $r['type'],
                'user_name' => $r['user_name'] ?? $r['username'] ?? 'User',
                'start_date' => $r['start_date'] ?? null,
                'end_date' => $r['end_date'] ?? null,
                'proof_path' => $r['proof_path'] ?? null,
                'reason' => $r['reason'] ?? null,
            ];
        }
    }

    // Password reset requests (admin only)
    if ($isAdmin) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'");
            $stmt->execute();
            $pendingPasswordTotal = (int)$stmt->fetchColumn();

            $sql = "SELECT prr.*, u.full_name, u.username, u.email
                    FROM password_reset_requests prr
                    JOIN users u ON u.id = prr.user_id
                    WHERE prr.status = 'pending'
                    ORDER BY prr.created_at DESC
                    LIMIT $limit";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $r) {
                $items[] = [
                    'kind' => 'password_reset',
                    'id' => (int)$r['id'],
                    'created_at' => $r['created_at'],
                    'status' => $r['status'],
                    'full_name' => $r['full_name'] ?? $r['username'] ?? 'User',
                    'username' => $r['username'] ?? null,
                    'email' => $r['email'] ?? null,
                ];
            }
        } catch (Throwable $passwordErr) {
            $pendingPasswordTotal = 0;
        }
    }

    // Sort combined by created_at desc and slice to limit
    usort($items, function($a, $b){
        return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
    });
    $items = array_slice($items, 0, $limit);

    $meta = [
        'pending_loans' => $pendingLoanTotal,
        'pending_leaves' => $pendingLeaveTotal,
        'overdue_count' => $overdueCounter,
        'pending_password_resets' => $pendingPasswordTotal,
        'birthday_count' => $birthdayCount,
        'badge_total' => $pendingLoanTotal + $pendingLeaveTotal + $pendingPasswordTotal + $overdueCounter + ($birthdayCount > 0 ? 1 : 0),
    ];

    echo json_encode(['notifications' => $items, 'meta' => $meta]);
} catch (Exception $e) {
    echo json_encode([
        'notifications' => [],
        'error' => $e->getMessage(),
        'meta' => [
            'pending_loans' => 0,
            'pending_leaves' => 0,
            'overdue_count' => 0,
            'birthday_count' => 0,
            'badge_total' => 0,
        ],
    ]);
}
?>
