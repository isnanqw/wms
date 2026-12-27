<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
// Harus di baris paling atas, sebelum ada tampilan HTML apa pun.
include 'cek_login.php';

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// ----------------------------------------------------------
// MENGAMBIL RIWAYAT TRANSAKSI
// Data berasal dari dua tabel (barang_masuk dan barang_keluar),
// lalu digabung menjadi satu daftar memakai UNION ALL.
// ----------------------------------------------------------
$query = mysqli_query($koneksi, "
    -- Bagian 1: semua transaksi barang masuk.
    -- JOIN = menyambungkan dengan tabel barang supaya yang tampil nama barang, bukan hanya ID.
    -- 'Barang Masuk' AS jenis = menambahkan kolom penanda jenis transaksi.
    SELECT
        bm.id_masuk AS id_transaksi,
        bm.tanggal,
        b.nama_barang,
        'Barang Masuk' AS jenis,
        bm.jumlah
    FROM barang_masuk bm
    JOIN barang b ON bm.id_barang = b.id_barang

    -- UNION ALL = menggabungkan hasil bagian 1 dan bagian 2 menjadi satu daftar
    UNION ALL

    -- Bagian 2: semua transaksi barang keluar, dengan cara yang sama
    SELECT
        bk.id_keluar AS id_transaksi,
        bk.tanggal,
        b.nama_barang,
        'Barang Keluar' AS jenis,
        bk.jumlah
    FROM barang_keluar bk
    JOIN barang b ON bk.id_barang = b.id_barang

    -- Urutan: tanggal terbaru di atas. Kalau tanggalnya sama,
    -- transaksi dengan nomor lebih besar (lebih baru dicatat) di atas.
    ORDER BY tanggal DESC, id_transaksi DESC
");

// Kalau query gagal, hentikan halaman dan tampilkan pesan.
if (!$query) {
    die("Terjadi kesalahan saat mengambil riwayat transaksi.");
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
    <title>Riwayat Transaksi - WMS</title>

    <!-- Bootstrap CSS dari internet (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font Arial, ukuran tabel, ukuran label status, dan variabel warna
           diatur di navbar.php. Di bawah ini hanya gaya khusus halaman ini. */

        /* Hijau dan merah yang SAMA dengan halaman Barang Masuk dan Barang Keluar,
           jadi warna selalu berarti hal yang sama di seluruh aplikasi */
        :root {
            --warna-masuk: #15803d;
            --warna-keluar: #b91c1c;
        }

        /* Judul halaman: ungu gelap, tebal */
        .judul-halaman {
            color: var(--warna-gelap);
            font-weight: 800;
        }

        /* Kotak pembungkus tabel: putih dengan garis ungu tebal di atas,
           sama seperti halaman Data Barang */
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

        /* Label jenis transaksi: hijau untuk masuk, merah untuk keluar */
        .badge-masuk {
            background-color: var(--warna-masuk);
            color: white;
        }
        .badge-keluar {
            background-color: var(--warna-keluar);
            color: white;
        }

        /* Angka jumlah: tebal. Diberi tanda + (masuk) atau - (keluar) dan warna,
           jadi arah perubahan stok langsung terlihat */
        .jumlah-masuk {
            color: var(--warna-masuk);
            font-weight: 700;
        }
        .jumlah-keluar {
            color: var(--warna-keluar);
            font-weight: 700;
        }
    </style>
</head>
<body>

    <!-- Memanggil navbar bersama dari navbar.php -->
    <?php include 'navbar.php'; ?>

    <!-- container = konten dibatasi lebarnya dan berada di tengah -->
    <div class="container mt-4 mb-5">

        <h1 class="judul-halaman mb-4">Riwayat Transaksi</h1>

        <div class="kotak-tabel">

            <!-- table-responsive = tabel bisa digeser ke samping di layar kecil -->
            <div class="table-responsive">

                <table class="table table-bordered align-middle mb-0">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Nama Barang</th>
                            <th>Jenis Transaksi</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    // Nomor urut dimulai dari 1, bertambah setiap baris
                    $no = 1;

                    // Perulangan: satu baris tabel untuk setiap transaksi
                    while ($row = mysqli_fetch_assoc($query)):
                    ?>

                        <tr>
                            <!-- $no++ = tampilkan nomor, lalu naikkan 1 untuk baris berikutnya -->
                            <td><?= $no++; ?></td>

                            <!-- Tanggal diubah dari format database (2026-10-11)
                                 menjadi format Indonesia (11-10-2026) -->
                            <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>

                            <!-- htmlspecialchars() mengamankan teks dari kode HTML berbahaya -->
                            <td><?= htmlspecialchars($row['nama_barang']); ?></td>

                            <!-- Label jenis transaksi: tulisan DAN warna,
                                 supaya jelas juga untuk orang yang sulit membedakan warna -->
                            <td>
                                <?php if ($row['jenis'] == 'Barang Masuk'): ?>
                                    <span class="badge badge-masuk">Barang Masuk</span>
                                <?php else: ?>
                                    <span class="badge badge-keluar">Barang Keluar</span>
                                <?php endif; ?>
                            </td>

                            <!-- Jumlah dengan tanda + (masuk) atau - (keluar) -->
                            <td>
                                <?php if ($row['jenis'] == 'Barang Masuk'): ?>
                                    <span class="jumlah-masuk">+<?= (int) $row['jumlah']; ?></span>
                                <?php else: ?>
                                    <span class="jumlah-keluar">-<?= (int) $row['jumlah']; ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                    <!-- Kalau belum ada transaksi sama sekali, tampilkan pesan satu baris penuh.
                         colspan="5" = sel ini selebar 5 kolom. -->
                    <?php if ($no === 1): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4" style="color: #4b5563;">
                                Belum ada transaksi.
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
