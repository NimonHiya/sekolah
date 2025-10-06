<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'siswa') {
    http_response_code(403);
    echo 'Akses ditolak.';
    exit;
}
$userId = $_SESSION['user_id'];

// Detect membership column name once (support legacy schema)
$membershipColumn = 'kelas_id';
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM class_members LIKE 'kelas_id'");
if (!$colCheck || mysqli_num_rows($colCheck) === 0) {
  $membershipColumn = 'class_id';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $code = strtoupper(trim($_POST['code'] ?? ''));
  if ($code === '') {
    $error = 'Kode wajib diisi.';
  } else {
    $stmt = mysqli_prepare($conn, "SELECT id FROM kelas WHERE kode_kelas = ? LIMIT 1");
    if ($stmt) {
      mysqli_stmt_bind_param($stmt, 's', $code);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_bind_result($stmt, $classId);
      $found = mysqli_stmt_fetch($stmt);
      mysqli_stmt_free_result($stmt);
      mysqli_stmt_close($stmt);
      if ($found) {
        // optional: check already member
  $chk = mysqli_prepare($conn, "SELECT id FROM class_members WHERE $membershipColumn = ? AND user_id = ? LIMIT 1");
        if ($chk) {
          mysqli_stmt_bind_param($chk, 'ii', $classId, $userId);
          mysqli_stmt_execute($chk);
          mysqli_stmt_store_result($chk);
          if (mysqli_stmt_num_rows($chk) > 0) {
            $error = 'Anda sudah tergabung di kelas ini.';
            mysqli_stmt_close($chk);
          } else {
            mysqli_stmt_close($chk);
            $ins = mysqli_prepare($conn, "INSERT INTO class_members ($membershipColumn, user_id) VALUES (?, ?)");
            if ($ins) {
              mysqli_stmt_bind_param($ins, 'ii', $classId, $userId);
              if (mysqli_stmt_execute($ins)) {
                $success = 'Berhasil bergabung ke kelas.';
              } else {
                $error = 'Gagal bergabung (mungkin sudah tergabung).';
              }
              mysqli_stmt_close($ins);
            } else {
              $error = 'Gagal mempersiapkan query.';
            }
          }
        } else {
          $error = 'Gagal memeriksa keanggotaan.';
        }
      } else {
        $error = 'Kode kelas tidak ditemukan.';
      }
    } else {
      $error = 'Gagal mempersiapkan query.';
    }
  }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Gabung Kelas - Sekolah</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
  <div class="container mx-auto max-w-md mt-12">
    <div class="bg-white p-6 rounded shadow">
      <h2 class="text-xl font-semibold mb-4">Gabung Kelas</h2>
      <?php if (!empty($error)): ?>
        <div class="mb-4 text-red-700"><?=htmlspecialchars($error)?></div>
      <?php endif; ?>
      <?php if (!empty($success)): ?>
        <div class="mb-4 text-green-700"><?=htmlspecialchars($success)?></div>
      <?php endif; ?>
      <form method="post" action="">
        <label class="block mb-4">Kode Kelas
          <input name="code" required class="w-full border p-2 rounded" value="<?=htmlspecialchars($code ?? '')?>">
        </label>
        <div class="flex justify-between">
          <a href="dashboard.php" class="px-3 py-1 border rounded">Kembali</a>
          <button class="bg-blue-600 text-white px-4 py-2 rounded">Gabung</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
