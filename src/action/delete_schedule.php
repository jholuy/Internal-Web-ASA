<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!has_role(['administrator'])) {
  http_response_code(403);
  echo json_encode(['success' => false, 'message' => 'Forbidden']);
  exit;
}

$id = (int)($_POST['id'] ?? 0);
$csrf = $_POST['csrf'] ?? '';
if (!$id || !verify_csrf($csrf)) {
  http_response_code(400);
  echo json_encode(['success' => false, 'message' => 'Invalid request']);
  exit;
}

try {
  // Allow delete for any date that admin can see
  $stmt = $pdo->prepare("DELETE s FROM schedules s WHERE s.id = ?");
  $stmt->execute([$id]);
  echo json_encode(['success' => true]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
