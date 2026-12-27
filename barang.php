<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
// Harus di baris paling atas, sebelum ada tampilan HTML apa pun.
include 'cek_login.php';

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// PENGATURAN: barang dengan stok sama dengan atau di bawah angka ini dianggap "Menipis".
// Samakan dengan angka di dashboard.php supaya statusnya konsisten.
$batas_menipis = 50;

// Pesan sukses / gagal dari hapus_barang.php atau tambah_barang.php disimpan di session.
// Setelah dibaca, langsung dihapus (unset) sehingga hanya tampil satu kali.
$pesan = $_SESSION['pesan'] ?? "";
$tipe  = $_SESSION['tipe'] ?? "";
unset($_SESSION['pesan'], $_SESSION['tipe']);

// Jenis kotak pesan hanya boleh "success" (hijau) atau "danger" (merah).
// Nilai lain otomatis dianggap "danger" demi keamanan.
if (!in_array($tipe, ['success', 'danger'], true)) {
    $tipe = 'danger';
}

// Mengambil semua data barang dari tabel barang.
// ORDER BY id_barang ASC = diurutkan dari ID terkecil.
$query = mysqli_query($koneksi, "SELECT * FROM barang ORDER BY id_barang ASC");

// Kalau query gagal (misalnya tabel tidak ada), hentikan halaman dan tampilkan pesan.
// die() = berhenti total, kode di bawahnya tidak dijalankan.
if (!$query) {
    die("Terjadi kesalahan saat mengambil data barang.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Agar huruf dan simbol tampil benar -->
    <meta charset="UTF-8">

    <!-- Agar tampilan menyesuaikan layar HP / laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Ikon kecil di tab browser -->
    <link rel="icon" href="gudang.png">

    <!-- Judul di tab browser -->
    <title>Data Barang - WMS</title>

    <!-- Bootstrap CSS dari internet (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font Arial, ukuran tabel, ukuran tombol kecil, dan variabel warna
           diatur di navbar.php. Di bawah ini hanya gaya khusus halaman ini. */

        /* Judul halaman: ungu gelap, tebal */
        .judul-halaman {
            color: var(--warna-gelap);
            font-weight: 800;
            margin: 0;
        }

        /* Kotak pembungkus tabel: putih dengan garis ungu tebal di atas,
           sama seperti kartu di dashboard */
        .kotak-tabel {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(26, 16, 51, 0.08);
        }

        /* Header tabel: ungu gelap dengan teks putih */
        .kotak-tabel thead th {
            background-color: var(--warna-gelap);
            color: white;
            border-color: var(--warna-gelap);
        }

        /* Saat kursor diarahkan ke satu baris, baris itu diberi latar ungu muda
           supaya mata mudah mengikuti baris saat membaca ke samping */
        .kotak-tabel tbody tr:hover > * {
            background-color: #f3e8ff;
        }

        /* Tombol "+ Tambah Barang": ungu, bulat */
        .btn-wms {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 28px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-wms:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(124, 58, 237, 0.4);
        }
    </style>
</head>
<body>

    <!-- Memanggil navbar bersama dari navbar.php -->
    <?php include 'navbar.php'; ?>

    <!-- container = konten dibatasi lebarnya dan berada di tengah -->
    <div class="container mt-4 mb-5">

        <!-- Baris judul dan tombol.
             d-flex = sejajar ke samping, justify-content-between = judul di kiri, tombol di kanan,
             flex-wrap = turun baris kalau layar sempit -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <h1 class="judul-halaman">Data Barang</h1>

            <a href="tambah_barang.php" class="btn btn-wms">+ Tambah Barang</a>
        </div>

        <!-- Kotak pesan hasil tambah / hapus barang. Tampil hanya kalau ada pesan.
             htmlspecialchars() mengamankan teks dari kode HTML berbahaya. -->
        <?php if ($pesan): ?>
            <div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <div class="kotak-tabel">

            <!-- table-responsive = tabel bisa digeser ke samping di layar kecil -->
            <div class="table-responsive">

                <table class="table table-bordered align-middle mb-0">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Kategory</th>
                            <th>Stok</th>
                            <th>Satuan</th>
                            <!-- Kolom status stok (Aman / Menipis / Habis) -->
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <!-- Penghitung nomor urut tampilan tabel mulai dari 1 -->
                    <?php $no = 1; ?>

                    <!-- Perulangan: satu baris tabel untuk setiap barang di database -->
                    <?php while ($row = mysqli_fetch_assoc($query)): ?>

                        <tr>
                            <!-- Nomor urut visual (1, 2, 3, dst.), tidak melompat meski ada data dihapus -->
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($row['nama_barang']); ?></td>
                            <td><?= htmlspecialchars($row['kategory']); ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['stok']); ?></td>
                            <td><?= htmlspecialchars($row['satuan']); ?></td>

                            <!-- Status stok memakai tulisan DAN warna, supaya jelas
                                 juga untuk orang yang sulit membedakan warna -->
                            <td>
                                <?php if ($row['stok'] <= 0): ?>
                                    <span class="badge text-bg-danger">Habis</span>
                                <?php elseif ($row['stok'] <= $batas_menipis): ?>
                                    <span class="badge text-bg-warning">Menipis</span>
                                <?php else: ?>
                                    <span class="badge text-bg-success">Aman</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <!-- Tombol Edit tetap memakai id_barang asli dari database -->
                                <a href="edit_barang.php?id=<?= urlencode($row['id_barang']); ?>"
                                   class="btn btn-warning btn-sm">
                                    Edit
                                </a>

                                <!-- Tombol Hapus tetap memakai id_barang asli dari database -->
                                <form method="POST" action="hapus_barang.php" class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                    <input type="hidden" name="id" value="<?= (int) $row['id_barang']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                    <!-- Kalau tabel barang masih kosong, tampilkan pesan satu baris penuh.
                         colspan="7" = sel ini selebar 7 kolom. -->
                    <?php if (mysqli_num_rows($query) === 0): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4" style="color: #4b5563;">
                                Belum ada barang. Klik "+ Tambah Barang" untuk menambahkan.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- JavaScript Bootstrap, ditaruh di bawah agar halaman tampil lebih dulu.
         Dipakai agar tombol hamburger di navbar bisa dibuka-tutup di HP -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>