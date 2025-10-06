<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'guru') {
    http_response_code(403);
    echo 'Akses ditolak.';
    exit;
}
$teacherId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $error = 'Nama kelas wajib diisi.';
    } else {
        // Generate unique 8-char code
        do {
            $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
            $chk = mysqli_prepare($conn, "SELECT id FROM kelas WHERE kode_kelas = ? LIMIT 1");
            mysqli_stmt_bind_param($chk, 's', $code);
            mysqli_stmt_execute($chk);
            mysqli_stmt_store_result($chk);
        } while (mysqli_stmt_num_rows($chk) > 0);
        mysqli_stmt_close($chk);

        $ins = mysqli_prepare($conn, "INSERT INTO kelas (nama_kelas, kode_kelas, guru_id) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'ssi', $name, $code, $teacherId);
        if (mysqli_stmt_execute($ins)) {
            $success = 'Kelas dibuat. Kode: ' . $code;
        } else {
            $error = 'Gagal membuat kelas.';
        }
        mysqli_stmt_close($ins);
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Buat Kelas - Sekolah</title>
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
  <div class="container mx-auto max-w-md px-4 sm:px-6 lg:px-8">
    <div class="bg-white p-8 rounded-lg shadow-lg">
      <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Buat Kelas Baru</h2>
      
      <?php if (!empty($error)): ?>
        <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-lg">
          <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($success)): ?>
        <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-lg">
          <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($success) ?>
        </div>
      <?php endif; ?>

      <form method="post" action="">
        <div class="mb-6">
          <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Kelas</label>
          <div class="input-icon">
            <i class="fas fa-chalkboard"></i>
            <input name="name" id="name" required class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" value="<?= htmlspecialchars($name ?? '') ?>">
          </div>
        </div>
        <div class="flex justify-between items-center">
          <a href="dashboard.php" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 transition">
            <i class="fas fa-arrow-left mr-2"></i> Kembali
          </a>
          <button type="submit" class="inline-flex items-center bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
            <i class="fas fa-plus-circle mr-2"></i> Buat
          </button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>