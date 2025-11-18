<?php
session_start();
if ($_SESSION['role'] !== 'administrator') {
  http_response_code(403); exit('Akses ditolak.');
}
require_once __DIR__ . '/../config/database.php';
$user_id = intval($_POST['user_id'] ?? 0);
if (!$user_id) { http_response_code(400); exit('ID tidak valid'); }
// Cek apakah user ada
$stmt = $pdo->prepare('SELECT id FROM users WHERE id = ?');
$stmt->execute([$user_id]);
if (!$stmt->fetch()) { http_response_code(404); exit('User tidak ditemukan'); }
// Hapus user, pastikan ON DELETE CASCADE sudah aktif di DB
try {
  $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
  $stmt->execute([$user_id]);
  echo 'OK';
} catch (PDOException $e) {
  http_response_code(500); echo 'Gagal hapus akun: ' . $e->getMessage();
}
