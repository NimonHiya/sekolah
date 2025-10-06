<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'siswa';
$name = $_SESSION['name'] ?? '';
// Fetch classes
// Detect membership column name (kelas_id vs class_id) once
$membershipColumn = 'kelas_id';
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM class_members LIKE 'kelas_id'");
if (!$colCheck || mysqli_num_rows($colCheck) === 0) { $membershipColumn = 'class_id'; }

if ($role === 'guru') {
  $clsStmt = mysqli_prepare($conn, "SELECT id, nama_kelas, kode_kelas FROM kelas WHERE guru_id = ? ORDER BY id DESC LIMIT 10");
  mysqli_stmt_bind_param($clsStmt, 'i', $userId);
  mysqli_stmt_execute($clsStmt);
  $classesRes = mysqli_stmt_get_result($clsStmt);
} else {
  $sqlClasses = "SELECT k.id, k.nama_kelas, k.kode_kelas FROM kelas k JOIN class_members m ON m.".$membershipColumn." = k.id WHERE m.user_id = ? ORDER BY k.id DESC LIMIT 10";
  $clsStmt = mysqli_prepare($conn, $sqlClasses);
  mysqli_stmt_bind_param($clsStmt, 'i', $userId);
  mysqli_stmt_execute($clsStmt);
  $classesRes = mysqli_stmt_get_result($clsStmt);
}
// Latest tasks notifications
if ($role === 'guru') {
  $tg = mysqli_query($conn, "SELECT t.id, t.kelas_id, t.judul, t.deadline, k.nama_kelas FROM tugas t JOIN kelas k ON k.id = t.kelas_id WHERE k.guru_id = " . (int)$userId . " ORDER BY t.id DESC LIMIT 5");
} else {
  $tg = mysqli_query($conn, "SELECT t.id, t.kelas_id, t.judul, t.deadline, k.nama_kelas FROM tugas t JOIN kelas k ON k.id = t.kelas_id JOIN class_members m ON m.".$membershipColumn." = k.id WHERE m.user_id = " . (int)$userId . " ORDER BY t.id DESC LIMIT 5");
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - Sekolah</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Inter', sans-serif;
    }
    .sidebar {
      transition: transform 0.3s ease-in-out;
    }
    @media (max-width: 640px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .sidebar.open {
        transform: translateX(0);
      }
    }
  </style>
</head>
<body class="bg-gray-100">
  <?php $newTasks = $_SESSION['new_tasks'] ?? []; unset($_SESSION['new_tasks']); ?>
  <?php if (!empty($newTasks)): ?>
    <div id="notifPanel" class="fixed top-4 right-4 w-80 bg-white shadow-2xl rounded-lg border border-blue-200 overflow-hidden z-50 animate-fade-in">
      <div class="bg-blue-600 text-white px-4 py-2 flex justify-between items-center">
        <span class="font-semibold text-sm">Tugas Baru (<?=count($newTasks)?>)</span>
        <button onclick="document.getElementById('notifPanel').remove();" class="text-white hover:text-gray-200">&times;</button>
      </div>
      <ul class="max-h-72 overflow-auto divide-y">
        <?php foreach ($newTasks as $nt): ?>
          <li class="p-3 text-sm">
            <p class="font-medium text-gray-800 mb-1"><?=htmlspecialchars($nt['judul'])?></p>
            <p class="text-xs text-gray-500 mb-2">Kelas: <?=htmlspecialchars($nt['nama_kelas'])?></p>
            <a href="class_detail.php?id=<?=isset($nt['kelas_id'])? (int)$nt['kelas_id'] : ''?>" class="text-blue-600 text-xs hover:underline">Lihat Detail</a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="px-3 py-2 text-right">
        <button onclick="document.getElementById('notifPanel').remove();" class="text-xs text-gray-500 hover:text-gray-700">Tutup</button>
      </div>
    </div>
    <style>
      @keyframes fade-in { from { opacity:0; transform: translateY(-6px);} to { opacity:1; transform: translateY(0);} }
      .animate-fade-in { animation: fade-in .35s ease-out; }
    </style>
  <?php endif; ?>
  <!-- Sidebar -->
  <div class="fixed inset-y-0 left-0 w-64 bg-white shadow-lg sidebar" id="sidebar">
    <div class="p-6">
      <h2 class="text-xl font-bold text-gray-800">Sekolah</h2>
      <div class="mt-6">
        <p class="text-sm text-gray-600">Selamat datang, <span class="font-semibold"><?= htmlspecialchars($name) ?></span></p>
        <p class="text-xs text-gray-500 capitalize"><?= htmlspecialchars($role) ?></p>
      </div>
      <nav class="mt-8 space-y-2">
        <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-md">
          <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
        </a>
        <?php if ($role === 'guru'): ?>
          <a href="create_class.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-md">
            <i class="fas fa-plus-circle mr-2"></i> Buat Kelas
          </a>
        <?php else: ?>
          <a href="join_class.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-md">
            <i class="fas fa-user-plus mr-2"></i> Gabung Kelas
          </a>
          <a href="nilai_saya.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-md">
            <i class="fas fa-star mr-2"></i> Nilai Saya
          </a>
        <?php endif; ?>
        <a href="logout.php" class="block px-4 py-2 text-red-600 hover:bg-red-50 rounded-md">
          <i class="fas fa-sign-out-alt mr-2"></i> Logout
        </a>
      </nav>
    </div>
  </div>

  <!-- Main Content -->
  <div class="ml-0 sm:ml-64 transition-all duration-300">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Mobile Sidebar Toggle -->
      <div class="sm:hidden flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
        <button id="toggleSidebar" class="text-gray-600 focus:outline-none">
          <i class="fas fa-bars text-xl"></i>
        </button>
      </div>

      <!-- Header -->
      <div class="bg-white rounded-lg shadow p-6 mb-6 hidden sm:block">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-bold text-gray-800">Halo, <?= htmlspecialchars($name) ?></h1>
            <p class="text-sm text-gray-500 capitalize">Peran: <?= htmlspecialchars($role) ?></p>
          </div>
          <div class="space-x-3">
            <?php if ($role === 'guru'): ?>
              <a href="create_class.php" class="inline-flex items-center bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-plus-circle mr-2"></i> Buat Kelas
              </a>
            <?php else: ?>
              <a href="join_class.php" class="inline-flex items-center bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-user-plus mr-2"></i> Gabung Kelas
              </a>
              <a href="nilai_saya.php" class="inline-flex items-center bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                <i class="fas fa-star mr-2"></i> Nilai Saya
              </a>
            <?php endif; ?>
            <a href="logout.php" class="inline-flex items-center text-red-600 px-4 py-2 hover:text-red-700 transition">
              <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </a>
          </div>
        </div>
      </div>

      <!-- Summary Section -->
      <section class="grid gap-6 md:grid-cols-3 mb-6">
        <div class="bg-white p-6 rounded-lg shadow md:col-span-2">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">Kelas Terbaru</h2>
          <ul class="divide-y">
            <?php while($c = mysqli_fetch_assoc($classesRes)): ?>
              <li class="py-3 flex items-center justify-between">
                <div>
                  <a class="font-medium text-blue-600" href="class_detail.php?id=<?=$c['id']?>"><?=htmlspecialchars($c['nama_kelas'])?></a>
                  <p class="text-xs text-gray-500">Kode: <?=htmlspecialchars($c['kode_kelas'])?></p>
                </div>
                <?php if ($role==='guru'): ?><span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded">Guru</span><?php else: ?><span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded">Siswa</span><?php endif; ?>
              </li>
            <?php endwhile; ?>
          </ul>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">Tugas Terbaru</h2>
          <ul class="space-y-3">
            <?php while($t = mysqli_fetch_assoc($tg)): ?>
              <li class="text-sm border rounded p-3">
                <p class="font-medium mb-1"><?=htmlspecialchars($t['judul'])?></p>
                <p class="text-xs text-gray-500 mb-1">Kelas: <?=htmlspecialchars($t['nama_kelas'])?></p>
                <?php if ($t['deadline']): ?><p class="text-xs text-red-600">Deadline: <?=htmlspecialchars($t['deadline'])?></p><?php endif; ?>
                <div class="mt-2">
                  <?php if ($role==='siswa'): ?>
                    <a href="class_detail.php?id=<?=$t['kelas_id']?>" class="text-blue-600 text-xs">Lihat</a>
                  <?php else: ?>
                    <a href="grade_tugas.php?id=<?=$t['id']?>&kelas_id=<?=$t['kelas_id']?>" class="text-green-600 text-xs">Nilai</a>
                  <?php endif; ?>
                </div>
              </li>
            <?php endwhile; ?>
          </ul>
        </div>
      </section>
    </div>
  </div>

  <script>
    const toggleSidebar = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    toggleSidebar.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  </script>
</body>
</html>