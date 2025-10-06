<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'guru') { http_response_code(403); exit('Akses ditolak'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
$kelas_id = (int)($_POST['kelas_id'] ?? 0);
$csrf = $_POST['csrf'] ?? '';
if (!$kelas_id || !$csrf || !hash_equals($_SESSION['csrf'] ?? '', $csrf)) { http_response_code(400); exit('Token tidak valid'); }
// Pastikan kelas milik guru
$stmt = mysqli_prepare($conn, "SELECT id FROM kelas WHERE id = ? AND guru_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ii', $kelas_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) === 0) { mysqli_stmt_close($stmt); http_response_code(403); exit('Tidak berhak'); }
mysqli_stmt_close($stmt);
// Hapus relasi dan data anak (ON DELETE CASCADE untuk sebagian). Manual cleanup for safety.
// pengumpulan -> tugas -> materi -> class_members -> kelas
mysqli_query($conn, "DELETE p FROM pengumpulan p JOIN tugas t ON t.id = p.tugas_id WHERE t.kelas_id = " . (int)$kelas_id);
mysqli_query($conn, "DELETE FROM tugas WHERE kelas_id = " . (int)$kelas_id);
mysqli_query($conn, "DELETE FROM materi WHERE kelas_id = " . (int)$kelas_id);
// Support membership column variants
$membershipColumn = 'kelas_id';
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM class_members LIKE 'kelas_id'");
if (!$colCheck || mysqli_num_rows($colCheck) === 0) { $membershipColumn = 'class_id'; }
mysqli_query($conn, "DELETE FROM class_members WHERE $membershipColumn = " . (int)$kelas_id);
mysqli_query($conn, "DELETE FROM kelas WHERE id = " . (int)$kelas_id . " LIMIT 1");
header('Location: dashboard.php?deleted=1');
exit;