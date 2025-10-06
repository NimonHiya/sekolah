<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'guru') { http_response_code(403); exit('Akses ditolak'); }
$guruId = $_SESSION['user_id'];
$tugas_id = (int)($_GET['id'] ?? 0);
$kelas_id = (int)($_GET['kelas_id'] ?? 0);
$st = mysqli_prepare($conn, "SELECT t.id, t.judul, k.guru_id FROM tugas t JOIN kelas k ON k.id = t.kelas_id WHERE t.id = ? AND t.kelas_id = ? LIMIT 1");
mysqli_stmt_bind_param($st, 'ii', $tugas_id, $kelas_id);
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
$tugas = mysqli_fetch_assoc($res);
if (!$tugas || $tugas['guru_id'] != $guruId) { exit('Tidak berhak'); }
mysqli_stmt_close($st);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $csrf = $_POST['csrf'] ?? '';
  if (empty($_SESSION['csrf']) || $csrf !== $_SESSION['csrf']) { exit('Token CSRF tidak valid'); }
  $sid = (int)($_POST['siswa_id'] ?? 0);
  $nilai = $_POST['nilai'] !== '' ? (float)$_POST['nilai'] : null;
  $komentar = trim($_POST['komentar'] ?? '');
  $up = mysqli_prepare($conn, "UPDATE pengumpulan SET nilai = ?, komentar = ? WHERE tugas_id = ? AND siswa_id = ?");
  mysqli_stmt_bind_param($up, 'dsii', $nilai, $komentar, $tugas_id, $sid);
  mysqli_stmt_execute($up);
  mysqli_stmt_close($up);
  header('Location: grade_tugas.php?id=' . $tugas_id . '&kelas_id=' . $kelas_id);
  exit;
}

$list = mysqli_query($conn, "SELECT p.siswa_id, u.nama, p.file, p.nilai, p.komentar FROM pengumpulan p JOIN users u ON u.id = p.siswa_id WHERE p.tugas_id = " . (int)$tugas_id . " ORDER BY u.nama");
$hasSubmissions = mysqli_num_rows($list) > 0;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Penilaian Tugas - Sekolah</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; }
    table { border-collapse: separate; border-spacing: 0; }
    th, td { border-bottom: 1px solid #e5e7eb; }
    th:first-child, td:first-child { border-left: 1px solid #e5e7eb; border-top-left-radius: 0.5rem; }
    th:last-child, td:last-child { border-right: 1px solid #e5e7eb; border-bottom-right-radius: 0.5rem; }
    tr:hover { background-color: #f9fafb; }
    .badge { display:inline-flex; align-items:center; gap:4px; font-size:0.65rem; padding:2px 6px; border-radius:9999px; font-weight:600; letter-spacing:.3px; }
    .badge-green { background:#dcfce7; color:#166534; }
    .badge-gray { background:#e5e7eb; color:#374151; }
    .input-mini { font-size:0.75rem; }
  </style>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="container mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-2xl font-bold text-gray-800">Penilaian Tugas</h1>
          <p class="text-sm text-gray-500"><?= htmlspecialchars($tugas['judul']) ?></p>
        </div>
        <a href="class_detail.php?id=<?= $kelas_id ?>" class="inline-flex items-center text-blue-600 hover:text-blue-700 transition">
          <i class="fas fa-arrow-left mr-2"></i> Kembali
        </a>
      </div>
    </div>

    <!-- Submissions Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <?php if (!$hasSubmissions): ?>
        <div class="p-6 text-center text-gray-500">
          <i class="fas fa-clipboard-list text-4xl mb-4"></i>
          <p>Belum ada pengumpulan tugas dari siswa.</p>
        </div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-gray-900 font-medium">Siswa</th>
                <th class="px-6 py-3 text-left text-gray-900 font-medium">File</th>
                <th class="px-6 py-3 text-left text-gray-900 font-medium">Nilai</th>
                <th class="px-6 py-3 text-left text-gray-900 font-medium">Komentar</th>
                <th class="px-6 py-3 text-left text-gray-900 font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <?php while($r = mysqli_fetch_assoc($list)): ?>
                <tr class="hover:bg-gray-50 transition">
                  <td class="px-6 py-4 whitespace-nowrap text-gray-900">
                    <div class="flex items-center">
                      <i class="fas fa-user mr-3 text-gray-500"></i>
                      <div>
                        <div class="font-medium"><?= htmlspecialchars($r['nama']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-gray-900">
                    <?php if ($r['file']): ?>
                      <a href="uploads/submissions/<?= htmlspecialchars($r['file']) ?>" target="_blank" class="text-blue-600 hover:text-blue-700 flex items-center">
                        <i class="fas fa-eye mr-2"></i> Lihat
                      </a>
                    <?php else: ?>
                      <span class="text-gray-500">-</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-gray-900">
                    <?php if ($r['nilai'] !== null && $r['nilai'] !== ''): ?>
                      <span class="badge badge-green"><i class="fas fa-check"></i><?= htmlspecialchars($r['nilai']) ?></span>
                    <?php else: ?>
                      <span class="badge badge-gray"><i class="fas fa-hourglass-half"></i> Pending</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-6 py-4 text-gray-900 max-w-xs">
                    <span class="text-xs leading-snug block"><?= htmlspecialchars($r['komentar'] ?? '-') ?></span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-gray-900">
                    <form method="post" class="flex items-center gap-2">
                      <input type="hidden" name="siswa_id" value="<?= $r['siswa_id'] ?>">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16))) ?>">
                      <input name="nilai" step="0.01" type="number" min="0" max="100" class="border border-gray-300 p-1 rounded w-20 focus:ring-2 focus:ring-green-500 focus:border-green-500 input-mini" value="<?= htmlspecialchars($r['nilai'] ?? '') ?>" placeholder="Nilai">
                      <input name="komentar" class="border border-gray-300 p-1 rounded flex-1 max-w-32 focus:ring-2 focus:ring-green-500 focus:border-green-500 input-mini" value="<?= htmlspecialchars($r['komentar'] ?? '') ?>" placeholder="Komentar">
                      <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 transition flex items-center text-xs font-medium">
                        <i class="fas fa-save mr-1"></i> Simpan
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>