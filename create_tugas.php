<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'guru') { http_response_code(403); exit('Akses ditolak'); }
$guruId = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $kelas_id = (int)($_POST['kelas_id'] ?? 0);
  $judul = trim($_POST['judul'] ?? '');
  $deskripsi = trim($_POST['deskripsi'] ?? '');
  $deadline = trim($_POST['deadline'] ?? '');
  if ($kelas_id <= 0 || $judul === '') { exit('Data tidak valid'); }
  $own = mysqli_prepare($conn, "SELECT id FROM kelas WHERE id = ? AND guru_id = ? LIMIT 1");
  mysqli_stmt_bind_param($own, 'ii', $kelas_id, $guruId);
  mysqli_stmt_execute($own);
  mysqli_stmt_store_result($own);
  if (mysqli_stmt_num_rows($own) === 0) { exit('Tidak berhak'); }
  $ins = mysqli_prepare($conn, "INSERT INTO tugas (kelas_id, judul, deskripsi, deadline) VALUES (?, ?, ?, ?)");
  $dl = $deadline !== '' ? $deadline : null;
  mysqli_stmt_bind_param($ins, 'isss', $kelas_id, $judul, $deskripsi, $dl);
  mysqli_stmt_execute($ins);
  header('Location: class_detail.php?id=' . $kelas_id);
  exit;
}
http_response_code(405);