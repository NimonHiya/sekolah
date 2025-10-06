<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id'])) { http_response_code(403); exit('Akses ditolak'); }
$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'siswa';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan'); }
$tugas_id = (int)($_POST['tugas_id'] ?? 0);
$csrf = $_POST['csrf'] ?? '';
if (empty($_SESSION['csrf']) || $csrf !== $_SESSION['csrf']) { exit('Token CSRF tidak valid'); }
if ($tugas_id <= 0) { exit('ID tugas tidak valid'); }

// Detect relasi kolom kelas pada tugas (kelas_id vs class_id)
$kelasColumn = 'kelas_id';
$chk = mysqli_query($conn, "SHOW COLUMNS FROM tugas LIKE 'kelas_id'");
if (!$chk || mysqli_num_rows($chk) === 0) { $kelasColumn = 'class_id'; }
if ($chk) { mysqli_free_result($chk); }

// Ambil info tugas + kelas + guru
$stmt = mysqli_prepare($conn, "SELECT t.id, t.$kelasColumn AS kelas_id, k.guru_id FROM tugas t JOIN kelas k ON k.id = t.$kelasColumn WHERE t.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $tugas_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$tugas = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$tugas) { exit('Tugas tidak ditemukan'); }

// Hanya guru pemilik kelas atau admin
if (!($role === 'admin' || $tugas['guru_id'] == $userId)) { exit('Tidak berhak menghapus tugas'); }

// Hapus tugas (pengumpulan akan ikut terhapus via FK)
$del = mysqli_prepare($conn, "DELETE FROM tugas WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($del, 'i', $tugas_id);
mysqli_stmt_execute($del);
mysqli_stmt_close($del);

header('Location: class_detail.php?id=' . $tugas['kelas_id']);
exit;