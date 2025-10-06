<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'guru') { http_response_code(403); exit('Akses ditolak'); }
$guruId = $_SESSION['user_id'];
$kelas_id = (int)($_GET['kelas_id'] ?? 0);

// Verify class ownership
$own = mysqli_prepare($conn, "SELECT id, nama_kelas FROM kelas WHERE id = ? AND guru_id = ? LIMIT 1");
mysqli_stmt_bind_param($own, 'ii', $kelas_id, $guruId);
mysqli_stmt_execute($own);
$res = mysqli_stmt_get_result($own);
$kelas = mysqli_fetch_assoc($res);
mysqli_stmt_close($own);
if (!$kelas) { exit('Tidak berhak'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kelas_id = (int)($_POST['kelas_id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $error = null;
    if ($kelas_id <= 0 || $judul === '') {
        $error = 'Judul dan kelas wajib diisi.';
    } else {
        // Verify ownership again for POST
        $own = mysqli_prepare($conn, "SELECT id FROM kelas WHERE id = ? AND guru_id = ? LIMIT 1");
        mysqli_stmt_bind_param($own, 'ii', $kelas_id, $guruId);
        mysqli_stmt_execute($own);
        mysqli_stmt_store_result($own);
        if (mysqli_stmt_num_rows($own) === 0) {
            $error = 'Tidak berhak mengunggah materi untuk kelas ini.';
        }
        mysqli_stmt_close($own);
    }

    $filename = null;
    if (!$error && !empty($_FILES['file']['name'])) {
        @mkdir(__DIR__ . '/Uploads', 0777, true);
        $orig = $_FILES['file']['name'];
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'ppt', 'pptx', 'doc', 'docx'])) {
            $error = 'Format file tidak diizinkan. Gunakan pdf, ppt, pptx, doc, atau docx.';
        } else {
            $filename = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file($_FILES['file']['tmp_name'], __DIR__ . '/Uploads/' . $filename)) {
                $error = 'Gagal mengunggah file.';
            }
        }
    }

    if (!$error) {
        $ins = mysqli_prepare($conn, "INSERT INTO materi (kelas_id, judul, file) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'iss', $kelas_id, $judul, $filename);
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
  <title>Upload Materi - Sekolah</title>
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
    .input-icon input {
      padding-left: 2.5rem;
    }
  </style>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
  <div class="container mx-auto max-w-lg px-4 sm:px-6 lg:px-8">
    <div class="bg-white p-8 rounded-lg shadow-lg">
      <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">Upload Materi: <?= htmlspecialchars($kelas['nama_kelas']) ?></h1>
      
      <?php if (!empty($error)): ?>
        <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-lg">
          <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" class="space-y-6">
        <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
        <div>
          <label for="judul" class="block text-sm font-medium text-gray-700 mb-1">Judul Materi</label>
          <div class="input-icon">
            <i class="fas fa-book"></i>
            <input name="judul" id="judul" required placeholder="Masukkan judul materi" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" value="<?= htmlspecialchars($judul ?? '') ?>">
          </div>
        </div>
        <div>
          <label for="file" class="block text-sm font-medium text-gray-700 mb-1">File (opsional)</label>
          <input type="file" name="file" id="file" accept=".pdf,.ppt,.pptx,.doc,.docx" class="w-full text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-600 hover:file:bg-green-100">
          <p class="mt-1 text-xs text-gray-500">Format yang diizinkan: pdf, ppt, pptx, doc, docx</p>
        </div>
        <div class="flex justify-between items-center">
          <a href="class_detail.php?id=<?= $kelas_id ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 transition">
            <i class="fas fa-times mr-2"></i> Batal
          </a>
          <button type="submit" class="inline-flex items-center bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
            <i class="fas fa-upload mr-2"></i> Upload
          </button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>