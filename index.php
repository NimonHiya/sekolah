<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>E-Learning SMKN 21 Jakarta</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800">
  <header class="bg-blue-600 text-white">
    <div class="container mx-auto px-6 py-6 flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold">E-Learning SMKN 21 Jakarta</h1>
        <p class="text-sm opacity-90">Platform sederhana untuk membuat kelas, membagikan materi, dan mengelola tugas.</p>
      </div>
      <nav class="space-x-4">
        <a href="login.php" class="bg-white text-blue-600 px-4 py-2 rounded shadow">Login</a>
        <a href="register.php" class="border border-white px-4 py-2 rounded">Register</a>
      </nav>
    </div>
  </header>

  <main class="container mx-auto px-6 py-12">
    <section class="bg-white rounded-lg shadow p-8">
      <h2 class="text-xl font-semibold mb-2">Selamat datang di platform pembelajaran daring</h2>
      <p class="mb-6">Platform ini memungkinkan guru membuat kelas, mengunggah materi, memberikan tugas, serta guru memberi nilai. Siswa dapat bergabung ke kelas menggunakan kode, mengunduh materi, dan mengumpulkan tugas.</p>

      <div class="grid md:grid-cols-3 gap-6">
        <div class="p-4 border rounded">
          <h3 class="font-semibold mb-2">Untuk Guru</h3>
          <ul class="list-disc list-inside text-sm">
            <li>Buat kelas dengan kode 5 digit</li>
            <li>Unggah materi (PDF, PPT, dsb.)</li>
            <li>Buat tugas & berikan nilai</li>
          </ul>
        </div>
        <div class="p-4 border rounded">
          <h3 class="font-semibold mb-2">Untuk Siswa</h3>
          <ul class="list-disc list-inside text-sm">
            <li>Bergabung ke kelas dengan kode</li>
            <li>Akses materi dan unduh file</li>
            <li>Kumpulkan tugas (file atau tulisan)</li>
          </ul>
        </div>
        <div class="p-4 border rounded">
          <h3 class="font-semibold mb-2">Fitur</h3>
          <ul class="list-disc list-inside text-sm">
            <li>Autentikasi (Guru/Siswa)</li>
            <li>Dashboard & notifikasi tugas terbaru</li>
            <li>Penilaian dan komentar</li>
          </ul>
        </div>
      </div>

      <div class="mt-8 flex items-center gap-4">
        <a href="register.php" class="bg-blue-600 text-white px-5 py-3 rounded shadow">Daftar Sekarang</a>
        <a href="login.php" class="text-blue-600 px-5 py-3 rounded border">Masuk</a>
      </div>
    </section>

    <footer class="mt-8 text-sm text-gray-600">
      <p>SMKN 21 Jakarta &mdash; Prototype E-Learning</p>
    </footer>
  </main>
</body>
</html>