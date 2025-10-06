<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'siswa';
$id = (int)($_GET['id'] ?? 0);
// Check access: guru who owns OR member
$access = false;
$stmt = mysqli_prepare($conn, "SELECT k.id, k.nama_kelas, k.kode_kelas, k.guru_id, u.nama AS guru_nama FROM kelas k JOIN users u ON u.id = k.guru_id WHERE k.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$kelas = mysqli_fetch_assoc($result);
if ($kelas) {
    if ($kelas['guru_id'] == $userId) { $access = true; }
    else {
        // Detect membership column (kelas_id vs class_id)
        $membershipColumn = 'kelas_id';
        $colCheck = mysqli_query($conn, "SHOW COLUMNS FROM class_members LIKE 'kelas_id'");
        if (!$colCheck || mysqli_num_rows($colCheck) === 0) { $membershipColumn = 'class_id'; }
        $sqlMem = "SELECT id FROM class_members WHERE $membershipColumn = ? AND user_id = ? LIMIT 1";
        $m = mysqli_prepare($conn, $sqlMem);
        if ($m) {
            mysqli_stmt_bind_param($m, 'ii', $id, $userId);
            mysqli_stmt_execute($m);
            mysqli_stmt_store_result($m);
            if (mysqli_stmt_num_rows($m) > 0) $access = true;
            mysqli_stmt_close($m);
        }
    }
}
if (!$kelas || !$access) { http_response_code(403); echo 'Akses ditolak'; exit; }
// Fetch materi
$materiRes = mysqli_query($conn, "SELECT id, judul, file, created_at FROM materi WHERE kelas_id = " . (int)$id . " ORDER BY id DESC");
// Fetch tugas + submission status for current siswa (if siswa)
if ($role === 'siswa') {
  // Detect relasi kolom kelas pada tugas
  $kelasColumnTugas = 'kelas_id';
  $chkT = mysqli_query($conn, "SHOW COLUMNS FROM tugas LIKE 'kelas_id'");
  if (!$chkT || mysqli_num_rows($chkT) === 0) { $kelasColumnTugas = 'class_id'; }
  if ($chkT) { mysqli_free_result($chkT); }
  $tugasSql = "SELECT t.id, t.judul, t.deadline, (SELECT 1 FROM pengumpulan p WHERE p.tugas_id = t.id AND p.siswa_id = " . (int)$userId . " LIMIT 1) AS submitted FROM tugas t WHERE t.".$kelasColumnTugas." = " . (int)$id . " ORDER BY t.id DESC";
  $tugasRes = mysqli_query($conn, $tugasSql);
} else {
  $tugasRes = mysqli_query($conn, "SELECT id, judul, deadline FROM tugas WHERE kelas_id = " . (int)$id . " ORDER BY id DESC");
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detail Kelas - Sekolah</title>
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
    .input-icon input, .input-icon textarea {
      padding-left: 2.5rem;
    }
  </style>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="container mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($kelas['nama_kelas']) ?></h1>
          <p class="text-sm text-gray-500">Kode: <strong><?= htmlspecialchars($kelas['kode_kelas']) ?></strong> | Guru: <?= htmlspecialchars($kelas['guru_nama']) ?></p>
        </div>
        <div class="flex items-center gap-3">
          <?php if ($kelas['guru_id'] == $userId): ?>
            <form method="post" action="delete_class.php" onsubmit="return confirm('Hapus kelas beserta materi & tugas? Tindakan ini tidak bisa dibatalkan.');">
              <input type="hidden" name="kelas_id" value="<?= $kelas['id'] ?>">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16))) ?>">
              <button class="inline-flex items-center bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 text-sm">
                <i class="fas fa-trash mr-2"></i> Hapus
              </button>
            </form>
          <?php endif; ?>
          <a href="dashboard.php" class="inline-flex items-center text-blue-600 hover:text-blue-700 transition">
            <i class="fas fa-arrow-left mr-2"></i> Kembali
          </a>
        </div>
      </div>
    </div>

    <!-- Forms for Guru -->
    <?php if ($kelas['guru_id'] == $userId): ?>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <!-- Tambah Materi -->
        <div class="bg-white p-6 rounded-lg shadow">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">Tambah Materi</h2>
          <form method="post" action="upload_materi.php" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="kelas_id" value="<?= $kelas['id'] ?>">
            <div class="input-icon">
              <i class="fas fa-book"></i>
              <input name="judul" required placeholder="Judul Materi" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
            </div>
            <input type="file" name="file" accept=".pdf,.ppt,.pptx,.doc,.docx" class="w-full text-gray-600">
            <button class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition flex items-center">
              <i class="fas fa-upload mr-2"></i> Upload
            </button>
          </form>
        </div>
        <!-- Buat Tugas -->
        <div class="bg-white p-6 rounded-lg shadow">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">Buat Tugas</h2>
          <form method="post" action="create_tugas.php" class="space-y-4">
            <input type="hidden" name="kelas_id" value="<?= $kelas['id'] ?>">
            <div class="input-icon">
              <i class="fas fa-tasks"></i>
              <input name="judul" required placeholder="Judul Tugas" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="input-icon">
              <i class="fas fa-align-left"></i>
              <textarea name="deskripsi" placeholder="Deskripsi Tugas" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
            </div>
            <label class="block text-sm font-medium text-gray-700">
              Deadline
              <input type="datetime-local" name="deadline" class="mt-1 border border-gray-300 p-2 rounded-lg w-full focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </label>
            <button class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition flex items-center">
              <i class="fas fa-save mr-2"></i> Simpan Tugas
            </button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- Materi Section -->
    <div class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">Materi</h2>
      <?php if (mysqli_num_rows($materiRes) === 0): ?>
        <p class="text-gray-500">Belum ada materi tersedia.</p>
      <?php else: ?>
        <ul class="space-y-3">
          <?php while($m = mysqli_fetch_assoc($materiRes)): ?>
            <li class="border p-4 rounded-lg flex justify-between items-center">
              <div class="flex items-center">
                <i class="fas fa-book mr-3 text-gray-500"></i>
                <div>
                  <span class="font-medium text-gray-800"><?= htmlspecialchars($m['judul']) ?></span>
                  <p class="text-xs text-gray-500"><?= htmlspecialchars(date('d M Y, H:i', strtotime($m['created_at']))) ?></p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <?php if ($m['file']): ?>
                  <a href="uploads/<?= htmlspecialchars($m['file']) ?>" target="_blank" class="text-blue-600 hover:text-blue-700 transition flex items-center">
                    <i class="fas fa-file-download mr-1"></i> Unduh
                  </a>
                <?php endif; ?>
                <?php if ($role === 'admin' || $kelas['guru_id'] == $userId): ?>
                  <form method="post" action="delete_materi.php" onsubmit="return confirm('Hapus materi ini?');">
                    <input type="hidden" name="materi_id" value="<?= $m['id'] ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16))) ?>">
                    <button class="text-red-600 hover:text-red-700 text-xs inline-flex items-center"><i class="fas fa-trash mr-1"></i> Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
            </li>
          <?php endwhile; ?>
        </ul>
      <?php endif; ?>
    </div>

    <!-- Tugas Section -->
    <div class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">Tugas</h2>
      <?php if (mysqli_num_rows($tugasRes) === 0): ?>
        <p class="text-gray-500">Belum ada tugas tersedia.</p>
      <?php else: ?>
        <ul class="space-y-3">
          <?php while($t = mysqli_fetch_assoc($tugasRes)): ?>
            <li class="border p-4 rounded-lg">
              <div class="flex justify-between items-center">
                <div>
                  <div class="flex items-center">
                    <i class="fas fa-tasks mr-3 text-gray-500"></i>
                    <p class="font-medium text-gray-800 flex items-center gap-2">
                      <?= htmlspecialchars($t['judul']) ?>
                      <?php if ($role === 'siswa' && !empty($t['submitted'])): ?>
                        <span class="inline-flex items-center text-green-600 text-xs font-semibold">
                          <i class="fas fa-check-circle mr-1"></i> Sudah dikumpulkan
                        </span>
                      <?php endif; ?>
                    </p>
                  </div>
                  <?php if ($t['deadline']): ?>
                    <p class="text-xs text-gray-500">Deadline: <?= htmlspecialchars(date('d M Y, H:i', strtotime($t['deadline']))) ?></p>
                  <?php endif; ?>
                </div>
                <div class="flex gap-3 items-center">
                  <?php if ($role === 'siswa'): ?>
                    <a href="submit_tugas.php?id=<?= $t['id'] ?>&kelas_id=<?= $kelas['id'] ?>" class="inline-flex items-center text-blue-600 hover:text-blue-700 transition text-sm">
                      <i class="fas fa-upload mr-2"></i> Kumpulkan
                    </a>
                  <?php else: ?>
                    <a href="grade_tugas.php?id=<?= $t['id'] ?>&kelas_id=<?= $kelas['id'] ?>" class="inline-flex items-center text-green-600 hover:text-green-700 transition text-sm">
                      <i class="fas fa-check-circle mr-2"></i> Penilaian
                    </a>
                  <?php endif; ?>
                  <?php if ($role === 'admin' || $kelas['guru_id'] == $userId): ?>
                    <form method="post" action="delete_tugas.php" onsubmit="return confirm('Hapus tugas ini beserta semua pengumpulan?');">
                      <input type="hidden" name="tugas_id" value="<?= $t['id'] ?>">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16))) ?>">
                      <button class="text-red-600 hover:text-red-700 text-xs inline-flex items-center"><i class="fas fa-trash mr-1"></i> Hapus</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </li>
          <?php endwhile; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>