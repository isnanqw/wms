<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
// Harus di baris paling atas, sebelum ada tampilan HTML apa pun.
include 'cek_login.php';

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// ----------------------------------------------------------
// MENGHITUNG ANGKA UNTUK 3 KARTU
// ----------------------------------------------------------

// Kartu 1: jumlah jenis barang = banyaknya baris di tabel barang
$query_barang = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM barang");
$data_barang  = mysqli_fetch_assoc($query_barang);
$total_barang = $data_barang['total'];

// Kartu 2: total seluruh stok = jumlah semua nilai kolom stok.
// "?? 0" artinya kalau hasilnya kosong (tabel masih kosong), tampilkan 0.
$query_stok = mysqli_query($koneksi, "SELECT SUM(stok) AS total FROM barang");
$data_stok  = mysqli_fetch_assoc($query_stok);
$total_stok = $data_stok['total'] ?? 0;

// Kartu 3: jumlah kategori. DISTINCT = kategori yang sama hanya dihitung sekali.
$query_kategory = mysqli_query($koneksi, "SELECT COUNT(DISTINCT kategory) AS total FROM barang");
$data_kategory  = mysqli_fetch_assoc($query_kategory);
$total_kategory = $data_kategory['total'];

// ----------------------------------------------------------
// DAFTAR BARANG YANG STOKNYA MENIPIS
// ----------------------------------------------------------

// PENGATURAN: barang dengan stok sama dengan atau di bawah angka ini
// dianggap menipis. Ubah angkanya sesuai kebutuhan gudang.
$batas_menipis = 50;

// PENGATURAN: nama kolom nama barang di tabel barang.
// Saya belum melihat struktur tabelmu, jadi ini tebakan.
// Kalau kolom nama barang bernama lain (misalnya "nama"), ganti di sini.
$kolom_nama = 'nama_barang';

// (int) memastikan nilainya angka, jadi aman dimasukkan ke query.
// ORDER BY stok ASC = stok paling sedikit tampil paling atas.
// LIMIT 10 = tampilkan maksimal 10 barang supaya dashboard tidak panjang.
$batas = (int) $batas_menipis;
$query_menipis = mysqli_query(
    $koneksi,
    "SELECT * FROM barang WHERE stok <= $batas ORDER BY stok ASC LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Agar huruf dan simbol tampil benar -->
    <meta charset="UTF-8">

    <!-- Agar tampilan menyesuaikan layar HP / laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul di tab browser -->
    <title>Dashboard WMS</title>

    <!-- Ikon tab browser. Sebelumnya tertulis di luar head, sekarang dipindah ke dalam head -->
    <link rel="icon" href="gudang.png">

    <!-- Bootstrap CSS dari internet (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Warna dan font (Arial) diatur di navbar.php, jadi tidak perlu ditulis lagi di sini.
           Di bawah ini hanya gaya khusus halaman dashboard. */

        /* Judul halaman: ungu gelap, tebal */
        .judul-halaman {
            color: var(--warna-gelap);
            font-weight: 800;
        }

        /* Kartu angka: putih dengan garis ungu tebal di atas */
        .kartu-angka {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 24px;
            height: 100%;                       /* semua kartu sama tinggi */
            box-shadow: 0 4px 14px rgba(26, 16, 51, 0.08);
        }

        /* Judul kecil di dalam kartu (Jenis Barang, Total Stok, dst.) */
        .kartu-angka .judul-kartu {
            font-size: 1.1rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 8px;
        }

        /* Angka besar supaya mudah dibaca dari jauh */
        .kartu-angka .angka {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--warna-gelap);
        }

        /* Keterangan di bawah angka: abu-abu gelap (cukup kontras di latar putih) */
        .kartu-angka .keterangan {
            color: #4b5563;
            margin: 6px 0 0;
        }

        /* Tombol utama: ungu, bulat. Mengikuti tema login dan menu */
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

        /* Tombol kedua: hanya garis ungu, isi putih */
        .btn-wms-garis {
            background-color: white;
            border: 2px solid var(--warna-utama);
            color: var(--warna-utama);
            border-radius: 50px;
            padding: 10px 28px;
            font-weight: 600;
            transition: background-color 0.2s, color 0.2s;
        }
        .btn-wms-garis:hover {
            background-color: var(--warna-utama);
            color: white;
        }

        /* Kotak daftar stok menipis */
        .kotak-menipis {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 4px 14px rgba(26, 16, 51, 0.08);
        }

        /* Header tabel: ungu gelap dengan teks putih */
        .kotak-menipis thead th {
            background-color: var(--warna-gelap);
            color: white;
            border: none;
        }
    </style>
</head>
<body>

    <!-- Memanggil navbar dari file navbar.php -->
    <?php include 'navbar.php'; ?>

    <!-- container = konten dibatasi lebarnya dan berada di tengah.
         mt-4 = jarak atas, mb-5 = jarak bawah -->
    <div class="container mt-4 mb-5">

        <h1 class="judul-halaman mb-4">Dashboard Warehouse</h1>

        <!-- row g-4 = baris grid dengan jarak antar kartu.
             col-md-4 = 3 kartu sejajar di layar sedang ke atas, bertumpuk di HP -->
        <div class="row g-4">

            <!-- Kartu 1: Jenis Barang -->
            <div class="col-md-4">
                <div class="kartu-angka">
                    <div class="judul-kartu">📦 Jenis Barang</div>
                    <!-- Kode PHP pendek di bawah ini menampilkan isi variabel di halaman -->
                    <div class="angka"><?= $total_barang; ?></div>
                    <p class="keterangan">Jenis barang terdaftar</p>
                </div>
            </div>

            <!-- Kartu 2: Total Stok -->
            <div class="col-md-4">
                <div class="kartu-angka">
                    <div class="judul-kartu">📊 Total Stok</div>
                    <div class="angka"><?= $total_stok; ?></div>
                    <p class="keterangan">Total seluruh stok</p>
                </div>
            </div>

            <!-- Kartu 3: Kategori -->
            <div class="col-md-4">
                <div class="kartu-angka">
                    <div class="judul-kartu">🗂️ Kategory</div>
                    <div class="angka"><?= $total_kategory; ?></div>
                    <p class="keterangan">Kategory barang</p>
                </div>
            </div>

        </div>

        <!-- Dua tombol pintasan. d-flex gap-2 flex-wrap = berdampingan, turun baris kalau layar sempit -->
        <div class="d-flex gap-2 flex-wrap mt-4">
            <a href="barang.php" class="btn btn-wms">Lihat Data Barang</a>
            <a href="tambah_barang.php" class="btn btn-wms-garis">+ Tambah Barang</a>
        </div>

        <!-- ======================================================
             DAFTAR STOK MENIPIS
             Membantu operator langsung tahu barang apa yang perlu diisi ulang
             ====================================================== -->
        <div class="kotak-menipis mt-4">

            <h2 class="h4 fw-bold mb-1" style="color: var(--warna-gelap);">Perlu Diisi Ulang</h2>
            <p class="mb-3" style="color: #4b5563;">
                Barang dengan stok <?= $batas; ?> atau kurang
            </p>

            <?php if ($query_menipis && mysqli_num_rows($query_menipis) > 0): ?>

                <!-- table-responsive = tabel bisa digeser ke samping di layar kecil -->
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama Barang</th>
                                <th>Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Perulangan: satu baris tabel untuk setiap barang yang stoknya menipis -->
                            <?php while ($row = mysqli_fetch_assoc($query_menipis)): ?>
                                <tr>
                                    <!-- htmlspecialchars() mengamankan teks dari kode HTML berbahaya -->
                                    <td><?= htmlspecialchars($row[$kolom_nama] ?? '-'); ?></td>
                                    <td class="fw-bold">
                                        <?= $row['stok']; ?> <?= htmlspecialchars($row['satuan'] ?? ''); ?>
                                    </td>
                                    <td>
                                        <!-- Status memakai tulisan DAN warna, supaya jelas
                                             juga untuk orang yang sulit membedakan warna -->
                                        <?php if ($row['stok'] <= 0): ?>
                                            <span class="badge text-bg-danger">Habis</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-warning">Menipis</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <!-- Tampil kalau tidak ada barang yang stoknya menipis -->
                <p class="mb-0 fw-bold" style="color: #166534;">
                    ✅ Semua stok masih aman.
                </p>

            <?php endif; ?>

        </div>

    </div>

    <!-- JavaScript Bootstrap, ditaruh di bawah agar halaman tampil lebih dulu.
         Dipakai agar tombol hamburger di navbar bisa dibuka-tutup di HP -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
