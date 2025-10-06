<?php
require_once __DIR__ . '/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $errors = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if ($password === '') $errors[] = 'Password wajib diisi.';

    if (empty($errors)) {
    $stmt = mysqli_prepare($conn, "SELECT id, password, role, nama, last_seen_tugas_id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $hash, $role, $name, $lastSeen);
    $rowFound = mysqli_stmt_fetch($stmt);
    // Close statement early to avoid commands out of sync for subsequent queries
    mysqli_stmt_free_result($stmt);
    mysqli_stmt_close($stmt);
    if ($rowFound) {
            if (password_verify($password, $hash)) {
                // success
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        $_SESSION['role'] = $role;
        $_SESSION['name'] = $name;
        // Cari tugas baru yang relevan (kelas milik guru atau kelas diikuti siswa)
        if ($role === 'guru') {
          $qNew = "SELECT t.id, t.judul, k.nama_kelas FROM tugas t JOIN kelas k ON k.id = t.kelas_id WHERE k.guru_id = ".$id." AND t.id > ".$lastSeen." ORDER BY t.id DESC LIMIT 10";
        } else {
          // Deteksi kolom membership (kelas_id vs class_id)
          $membershipColumn = 'kelas_id';
          $colCheck = mysqli_query($conn, "SHOW COLUMNS FROM class_members LIKE 'kelas_id'");
          if (!$colCheck || mysqli_num_rows($colCheck) === 0) { $membershipColumn = 'class_id'; }
          $qNew = "SELECT t.id, t.judul, k.nama_kelas FROM tugas t JOIN kelas k ON k.id = t.kelas_id JOIN class_members m ON m.".$membershipColumn." = k.id WHERE m.user_id = ".$id." AND t.id > ".$lastSeen." ORDER BY t.id DESC LIMIT 10";
        }
        $newTasksRes = mysqli_query($conn, $qNew);
        $newTasks = [];
        if ($newTasksRes) {
          while($nt = mysqli_fetch_assoc($newTasksRes)) { $newTasks[] = $nt; }
        }
        $_SESSION['new_tasks'] = $newTasks;
        // Update last seen to current max id jika ada tugas baru
        if (!empty($newTasks)) {
          $maxId = max(array_column($newTasks, 'id'));
          mysqli_query($conn, "UPDATE users SET last_seen_tugas_id = ".$maxId." WHERE id = ".$id." LIMIT 1");
        }
        header('Location: dashboard.php');
                exit;
            } else {
                $errors[] = 'Kredensial salah.';
            }
        } else {
            $errors[] = 'Kredensial salah.';
        }
    // statement already closed above
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Sekolah</title>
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
      <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Masuk ke Akun Anda</h2>
      
      <?php if (!empty($_GET['registered'])): ?>
        <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-lg">
          <i class="fas fa-check-circle mr-2"></i> Pendaftaran berhasil. Silakan masuk.
        </div>
      <?php endif; ?>
      
      <?php if (!empty($errors)): ?>
        <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-lg">
          <ul class="list-disc list-inside">
            <?php foreach ($errors as $e): ?>
              <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="">
        <div class="mb-4">
          <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
          <div class="input-icon">
            <i class="fas fa-envelope"></i>
            <input name="email" id="email" required type="email" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" value="<?= htmlspecialchars($email ?? '') ?>">
          </div>
        </div>
        <div class="mb-6">
          <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
          <div class="input-icon">
            <i class="fas fa-lock"></i>
            <input name="password" id="password" required type="password" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          </div>
        </div>
        <div class="flex items-center justify-between">
          <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-sign-in-alt mr-2"></i> Masuk
          </button>
          <a href="register.php" class="text-sm text-blue-600 hover:text-blue-700 transition">Belum punya akun? Daftar</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>