<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id'])) { http_response_code(403); exit('Akses ditolak'); }
$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'siswa';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan'); }
$materi_id = (int)($_POST['materi_id'] ?? 0);
$csrf = $_POST['csrf'] ?? '';
if (empty($_SESSION['csrf']) || $csrf !== $_SESSION['csrf']) { exit('Token CSRF tidak valid'); }

if ($materi_id <= 0) { exit('ID materi tidak valid'); }

// Ambil info materi + kelas + guru
$stmt = mysqli_prepare($conn, "SELECT m.id, m.file, m.kelas_id, k.guru_id FROM materi m JOIN kelas k ON k.id = m.kelas_id WHERE m.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $materi_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$materi = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$materi) { exit('Materi tidak ditemukan'); }

// Hanya guru pemilik kelas atau admin
if (!($role === 'admin' || $materi['guru_id'] == $userId)) { exit('Tidak berhak menghapus materi'); }

// Hapus file jika ada
if (!empty($materi['file'])) {
  $filePath = __DIR__ . '/uploads/' . $materi['file'];
  if (is_file($filePath)) @unlink($filePath);
}

$del = mysqli_prepare($conn, "DELETE FROM materi WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($del, 'i', $materi_id);
mysqli_stmt_execute($del);
mysqli_stmt_close($del);

header('Location: class_detail.php?id=' . $materi['kelas_id']);
exit;