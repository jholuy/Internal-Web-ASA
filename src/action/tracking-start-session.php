<?php
/**
 * API Endpoint: Start Tracking Session
 * Purpose: Initialize tracking session when user checks in
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

error_log("[tracking-start-session] User {$userId} requesting to start session");
error_log("[tracking-start-session] Input data: " . json_encode($input));

if (!isset($input['attendance_id'])) {
    http_response_code(400);
    error_log("[tracking-start-session] Missing attendance_id");
    echo json_encode(['success' => false, 'message' => 'Missing attendance_id']);
    exit;
}

try {
    // Verify attendance belongs to user and is today
    $stmt = $pdo->prepare("
        SELECT id, check_in_time 
        FROM attendances 
        WHERE id = ? AND user_id = ? AND DATE(check_in_time) = CURDATE()
    ");
    $stmt->execute([$input['attendance_id'], $userId]);
    $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$attendance) {
        http_response_code(403);
        error_log("[tracking-start-session] Invalid attendance: ID={$input['attendance_id']}, User={$userId}");
        echo json_encode(['success' => false, 'message' => 'Invalid attendance record']);
        exit;
    }
    
    error_log("[tracking-start-session] Attendance verified: " . json_encode($attendance));
    
    // Check if session already exists
    $stmt = $pdo->prepare("
        SELECT id FROM tracking_sessions 
        WHERE attendance_id = ? AND is_active = 1
    ");
    $stmt->execute([$input['attendance_id']]);
    $existingSession = $stmt->fetch();
    
    if ($existingSession) {
        error_log("[tracking-start-session] Session already exists: ID={$existingSession['id']}");
        echo json_encode([
            'success' => true,
            'message' => 'Tracking session already active',
            'session_id' => $existingSession['id'],
            'already_active' => true
        ]);
        exit;
    }
    
    // Create new tracking session
    error_log("[tracking-start-session] Creating new session...");
    
    $stmt = $pdo->prepare("
        INSERT INTO tracking_sessions (
            user_id,
            attendance_id,
            start_time,
            is_active
        ) VALUES (?, ?, ?, 1)
    ");
    
    $stmt->execute([
        $userId,
        $input['attendance_id'],
        $attendance['check_in_time']
    ]);
    
    $sessionId = $pdo->lastInsertId();
    
    error_log("[tracking-start-session] Session created successfully: ID={$sessionId}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Tracking session started',
        'session_id' => $sessionId,
        'start_time' => $attendance['check_in_time']
    ]);
    
} catch (PDOException $e) {
    error_log("[tracking-start-session] Database error: " . $e->getMessage());
    error_log("[tracking-start-session] Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error', 'details' => $e->getMessage()]);
}
