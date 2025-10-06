<?php
require_once __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'siswa') { http_response_code(403); exit('Akses ditolak'); }
$userId = (int)$_SESSION['user_id'];

// Deteksi kolom relasi kelas pada tugas (kelas_id vs class_id) untuk kompatibilitas
$kelasColumn = 'kelas_id';
$chk = mysqli_query($conn, "SHOW COLUMNS FROM tugas LIKE 'kelas_id'");
if (!$chk || mysqli_num_rows($chk) === 0) { $kelasColumn = 'class_id'; }
if ($chk) { mysqli_free_result($chk); }

// Ambil daftar nilai siswa: join pengumpulan -> tugas -> kelas -> guru
$sql = "SELECT p.tugas_id, t.judul AS judul_tugas, t.deadline, p.nilai, p.komentar, p.file, k.nama_kelas, u.nama AS guru,
        DATE_FORMAT(p.id, '%Y-%m-%d') AS tanggal, p.id AS pengumpulan_id
        FROM pengumpulan p
        JOIN tugas t ON t.id = p.tugas_id
        JOIN kelas k ON k.id = t.$kelasColumn
        JOIN users u ON u.id = k.guru_id
        WHERE p.siswa_id = $userId
        ORDER BY p.id DESC";
$res = mysqli_query($conn, $sql);

?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nilai Saya - Sekolah</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; }
    .badge { display:inline-flex; align-items:center; gap:4px; font-size:0.65rem; padding:2px 6px; border-radius:9999px; font-weight:600; }
    .badge-green { background:#dcfce7; color:#166534; }
    .badge-gray { background:#e5e7eb; color:#374151; }
    .score { font-weight:600; }
  </style>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="container mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">Nilai Saya</h1>
        <p class="text-sm text-gray-500">Ringkasan nilai tugas yang sudah kamu kumpulkan.</p>
      </div>
      <div class="flex gap-3">
        <a href="dashboard.php" class="inline-flex items-center text-blue-600 hover:text-blue-700">
          <i class="fas fa-home mr-2"></i> Dashboard
        </a>
      </div>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
      <?php if (!$res || mysqli_num_rows($res) === 0): ?>
        <div class="p-8 text-center text-gray-500">
          <i class="fas fa-clipboard-list text-4xl mb-4"></i>
          <p>Belum ada pengumpulan atau nilai.</p>
        </div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-5 py-3 text-left font-medium text-gray-700">Tugas</th>
                <th class="px-5 py-3 text-left font-medium text-gray-700">Kelas</th>
                <th class="px-5 py-3 text-left font-medium text-gray-700">Guru</th>
                <th class="px-5 py-3 text-left font-medium text-gray-700">Deadline</th>
                <th class="px-5 py-3 text-left font-medium text-gray-700">Nilai</th>
                <th class="px-5 py-3 text-left font-medium text-gray-700">Komentar</th>
                <th class="px-5 py-3 text-left font-medium text-gray-700">File</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <?php while($row = mysqli_fetch_assoc($res)): ?>
                <tr class="hover:bg-gray-50 transition">
                  <td class="px-5 py-4 text-gray-800">
                    <div class="font-semibold flex items-center gap-2">
                      <i class="fas fa-tasks text-gray-400"></i>
                      <?= htmlspecialchars($row['judul_tugas']) ?>
                    </div>
                  </td>
                  <td class="px-5 py-4 text-gray-700"><?= htmlspecialchars($row['nama_kelas']) ?></td>
                  <td class="px-5 py-4 text-gray-700"><?= htmlspecialchars($row['guru']) ?></td>
                  <td class="px-5 py-4 text-gray-600">
                    <?php if ($row['deadline']): ?>
                      <?= htmlspecialchars(date('d M Y, H:i', strtotime($row['deadline']))) ?>
                    <?php else: ?>-
                    <?php endif; ?>
                  </td>
                  <td class="px-5 py-4 text-gray-800">
                    <?php if ($row['nilai'] !== null && $row['nilai'] !== ''): ?>
                      <span class="badge badge-green"><i class="fas fa-check"></i><span class="score"><?= htmlspecialchars($row['nilai']) ?></span></span>
                    <?php else: ?>
                      <span class="badge badge-gray"><i class="fas fa-hourglass-half"></i> Pending</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-5 py-4 text-gray-600 max-w-xs">
                    <span class="text-xs leading-snug block"><?= htmlspecialchars($row['komentar'] ?? '-') ?></span>
                  </td>
                  <td class="px-5 py-4 text-gray-600">
                    <?php if ($row['file']): ?>
                      <a href="uploads/submissions/<?= htmlspecialchars($row['file']) ?>" target="_blank" class="text-blue-600 hover:text-blue-700 inline-flex items-center gap-1">
                        <i class="fas fa-download"></i> File
                      </a>
                    <?php else: ?>-
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <?php
      // Rata-rata nilai (hanya yang sudah dinilai)
      $avgQ = mysqli_query($conn, "SELECT AVG(nilai) AS avg_score, COUNT(*) AS total_scored FROM pengumpulan WHERE siswa_id = $userId AND nilai IS NOT NULL");
      $avgRow = $avgQ ? mysqli_fetch_assoc($avgQ) : null;
      if ($avgRow && $avgRow['total_scored'] > 0):
    ?>
      <div class="mt-6 bg-white p-6 rounded-lg shadow flex items-center justify-between">
        <div class="flex items-center gap-3 text-gray-700">
          <i class="fas fa-chart-line text-blue-600 text-2xl"></i>
          <div>
            <p class="text-sm text-gray-500">Rata-rata Nilai</p>
            <p class="text-xl font-bold text-gray-800"><?= number_format((float)$avgRow['avg_score'],2) ?></p>
          </div>
        </div>
        <div class="text-sm text-gray-500">Tugas dinilai: <?= (int)$avgRow['total_scored'] ?></div>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
