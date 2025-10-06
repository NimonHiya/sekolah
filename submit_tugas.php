<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'siswa') { http_response_code(403); exit('Akses ditolak'); }
$userId = $_SESSION['user_id'];
$tugas_id = (int)($_GET['id'] ?? 0);
// Support legacy parameter name 'class_id'
$kelas_id = (int)($_GET['kelas_id'] ?? ($_GET['class_id'] ?? 0));

// Deteksi kolom relasi kelas pada tabel tugas (kelas_id vs class_id)
$kelasColumn = 'kelas_id';
$chk = mysqli_query($conn, "SHOW COLUMNS FROM tugas LIKE 'kelas_id'");
if (!$chk || mysqli_num_rows($chk) === 0) { $kelasColumn = 'class_id'; }
if ($chk) { mysqli_free_result($chk); }

// Deteksi kolom membership pada class_members (kelas_id vs class_id)
$membershipColumn = 'kelas_id';
$chk2 = mysqli_query($conn, "SHOW COLUMNS FROM class_members LIKE 'kelas_id'");
if (!$chk2 || mysqli_num_rows($chk2) === 0) { $membershipColumn = 'class_id'; }
if ($chk2) { mysqli_free_result($chk2); }

// Verify tugas inside kelas and membership
$sqlTugas = "SELECT t.id, t.judul FROM tugas t JOIN kelas k ON k.id = t.".$kelasColumn." WHERE t.id = ? AND t.".$kelasColumn." = ? LIMIT 1";
$st = mysqli_prepare($conn, $sqlTugas);
if (!$st) { exit('Query tugas gagal: '.mysqli_error($conn)); }
mysqli_stmt_bind_param($st, 'ii', $tugas_id, $kelas_id);
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
$tugas = mysqli_fetch_assoc($res);
mysqli_stmt_close($st);
if (!$tugas) { exit('Tugas tidak ditemukan'); }

$sqlMem = "SELECT id FROM class_members WHERE $membershipColumn = ? AND user_id = ? LIMIT 1";
$mem = mysqli_prepare($conn, $sqlMem);
if (!$mem) { exit('Query membership gagal: '.mysqli_error($conn)); }
mysqli_stmt_bind_param($mem, 'ii', $kelas_id, $userId);
mysqli_stmt_execute($mem);
mysqli_stmt_store_result($mem);
if (mysqli_stmt_num_rows($mem) === 0) { mysqli_stmt_close($mem); exit('Bukan anggota kelas'); }
mysqli_stmt_close($mem);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $komentar = trim($_POST['komentar'] ?? '');
    $filename = null;
    $error = null;
    if (!empty($_FILES['file']['name'])) {
        @mkdir(__DIR__ . '/Uploads/submissions', 0777, true);
        $orig = $_FILES['file']['name'];
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx', 'txt', 'zip', 'rar'])) {
            $error = 'Ekstensi file tidak diizinkan. Gunakan pdf, doc, docx, txt, zip, atau rar.';
        } else {
            $filename = 'sb_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file($_FILES['file']['tmp_name'], __DIR__ . '/Uploads/submissions/' . $filename)) {
                $error = 'Gagal mengunggah file.';
            }
        }
    }
    if (!$error) {
        $ins = mysqli_prepare($conn, "INSERT INTO pengumpulan (tugas_id, siswa_id, file, komentar) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE file = VALUES(file), komentar = VALUES(komentar)");
        mysqli_stmt_bind_param($ins, 'iiss', $tugas_id, $userId, $filename, $komentar);
        mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);
        header('Location: class_detail.php?id=' . $kelas_id);
        exit;
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kumpulkan Tugas - Sekolah</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Inter', sans-serif;
    }
    .input-icon {
      position: relative;
    }
    .input-icon i {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #6b7280;
    }
    .input-icon textarea {
      padding-left: 2.5rem;
    }
  </style>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
  <div class="container mx-auto max-w-lg px-4 sm:px-6 lg:px-8">
    <div class="bg-white p-8 rounded-lg shadow-lg">
      <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">Kumpulkan: <?= htmlspecialchars($tugas['judul']) ?></h1>
      
      <?php if (!empty($error)): ?>
        <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-lg">
          <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" class="space-y-6">
        <div>
          <label for="file" class="block text-sm font-medium text-gray-700 mb-1">File (opsional)</label>
          <input type="file" name="file" id="file" accept=".pdf,.doc,.docx,.txt,.zip,.rar" class="w-full text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100">
          <p class="mt-1 text-xs text-gray-500">Format yang diizinkan: pdf, doc, docx, txt, zip, rar</p>
        </div>
        <div>
          <label for="komentar" class="block text-sm font-medium text-gray-700 mb-1">Catatan / Jawaban</label>
          <div class="input-icon">
            <i class="fas fa-comment"></i>
            <textarea name="komentar" id="komentar" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" rows="5" placeholder="Masukkan catatan atau jawaban"></textarea>
          </div>
        </div>
        <div class="flex justify-between items-center">
          <a href="class_detail.php?id=<?= $kelas_id ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 transition">
            <i class="fas fa-times mr-2"></i> Batal
          </a>
          <button type="submit" class="inline-flex items-center bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-upload mr-2"></i> Kirim
          </button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>