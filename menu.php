<?php
// Memanggil file cek_login.php.
// Isinya biasanya session_start() + pengecekan: kalau belum login, user dilempar ke login.php.
// Karena itu, halaman menu ini hanya bisa dibuka setelah login.
include 'cek_login.php';
?>
<!DOCTYPE html>
<!-- Memberi tahu browser bahwa ini dokumen HTML5 -->
<html lang="en">
<head>
    <!-- Agar karakter (huruf, simbol) tampil benar -->
    <meta charset="UTF-8">

    <!-- Agar tampilan menyesuaikan lebar layar HP / laptop (responsive) -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul yang tampil di tab browser -->
    <title>Menu - WMS</title>

    <!-- Ikon kecil di tab browser (favicon) -->
    <link rel="icon" href="gudang.png">

    <!-- Memuat Bootstrap CSS dari internet (CDN) supaya kita bisa pakai class siap pakai -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* ==========================================================
           VARIABEL WARNA
           Ditaruh di satu tempat. Mau ganti tema? Cukup ubah di sini
           dan seluruh halaman ikut berubah.
           ========================================================== */
        :root {
            --warna-utama: #7c3aed;      /* ungu terang untuk tombol & aksen */
            --warna-gelap: #1a1033;      /* ungu sangat gelap untuk overlay */
            --warna-aksen: #fbbf24;      /* kuning, mengingatkan pada forklift/gudang */
        }

        /* Font untuk seluruh halaman. Jika Arial tidak ada, browser pakai font cadangan setelahnya */
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 16px;      /* ukuran teks dasar yang nyaman dibaca */
            line-height: 1.5;     /* jarak antar baris */
        }

        /* ==========================================================
           NAVBAR
           ========================================================== */

        /* Navbar dibuat ungu gelap, ditambah garis tipis di bawahnya */
        .navbar-wms {
            background-color: var(--warna-gelap);
            border-bottom: 2px solid var(--warna-utama);
        }

        /* Teks logo "WMS" dibuat tebal dan ada jarak antar huruf */
        .navbar-wms .navbar-brand {
            font-weight: 800;
            letter-spacing: 2px;
            color: var(--warna-aksen);
        }

        /* Efek saat kursor diarahkan ke link menu:
           latar jadi ungu transparan dan sudutnya membulat.
           transition = perubahan warna berjalan halus, tidak tiba-tiba. */
        .navbar-wms .nav-link {
            font-size: 1.05rem;   /* sekitar 17px */
            padding: 10px 14px;   /* area klik lebih luas */
            border-radius: 8px;
            margin: 0 2px;
            transition: background-color 0.2s;
        }
        .navbar-wms .nav-link:hover {
            background-color: rgba(124, 58, 237, 0.45);
        }

        /* Tombol Logout: kuning mengikuti variabel --warna-aksen
           (sebelumnya memakai kuning bawaan Bootstrap yang tidak ikut variabel) */
        .btn-logout {
            color: var(--warna-aksen);
            border: 2px solid var(--warna-aksen);
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 600;
            transition: background-color 0.2s, color 0.2s;
        }
        .btn-logout:hover {
            background-color: var(--warna-aksen);
            color: var(--warna-gelap);
        }

        /* ==========================================================
           HERO (bagian besar paling atas)
           ========================================================== */
        .hero {
            /* Tinggi minimal = tinggi layar dikurangi tinggi navbar (sekitar 70px) */
            min-height: calc(100vh - 70px);

            /* Dua lapis background (dipisah koma).
               Lapis 1 (atas): gradasi ungu transparan, supaya teks putih mudah dibaca.
               Lapis 2 (bawah): foto gudang.
               Perbaikan dari kode lama: background-image tidak boleh diisi "white". */
            background-image:
                linear-gradient(120deg, rgba(26, 16, 51, 0.92), rgba(124, 58, 237, 0.55)),
                url("images/warehouse.jpeg");

            /* Warna cadangan kalau foto gagal dimuat (path salah / file tidak ada) */
            background-color: var(--warna-gelap);

            background-size: cover;       /* foto menutupi seluruh area tanpa gepeng */
            background-position: center;  /* bagian tengah foto yang ditampilkan */
            color: white;                 /* warna teks default di dalam hero */

            /* Flexbox: isi hero otomatis berada di tengah secara vertikal */
            display: flex;
            align-items: center;
        }

        /* Garis kuning pendek di sebelah kiri teks sapaan sebagai hiasan */
        .hero-sapaan {
            border-left: 5px solid var(--warna-aksen);
            padding-left: 12px;
            letter-spacing: 3px;
            font-size: 1rem;
        }

        /* Judul besar. clamp(min, ideal, max) = ukuran font menyesuaikan lebar layar
           tapi tidak lebih kecil dari 2.5rem dan tidak lebih besar dari 4.5rem */
        .hero-judul {
            font-size: clamp(2.5rem, 7vw, 4.5rem);
            font-weight: 800;
            line-height: 1.1;
        }

        /* Teks "Management System" diberi warna kuning supaya menonjol */
        .teks-aksen {
            color: var(--warna-aksen);
        }

        /* Tombol utama: ungu, bulat, dan sedikit naik saat disentuh kursor */
        .btn-wms {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;           /* 50px = ujung tombol benar-benar bulat */
            padding: 12px 32px;
            min-height: 48px;      /* tinggi tombol cukup untuk ditekan */
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-wms:hover {
            color: white;
            transform: translateY(-3px);   /* naik 3px */
            box-shadow: 0 8px 20px rgba(124, 58, 237, 0.5);  /* bayangan ungu */
        }

        /* ==========================================================
           KARTU PINTASAN (Data Barang, Barang Masuk, dst.)
           ========================================================== */
        .kartu-menu {
            display: block;                /* seluruh kartu bisa diklik, bukan hanya teksnya */
            /* Latar ungu gelap transparan supaya teks putih kontrasnya tinggi */
            background-color: rgba(26, 16, 51, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 16px;
            padding: 22px;
            color: white;
            text-decoration: none;         /* hilangkan garis bawah link */
            backdrop-filter: blur(6px);    /* efek kaca buram di belakang kartu */
            transition: background-color 0.2s, transform 0.2s;
        }
        .kartu-menu:hover {
            background-color: rgba(124, 58, 237, 0.55);
            color: white;
            transform: translateY(-4px);
        }

        /* Emoji / ikon di atas judul kartu */
        .kartu-menu .ikon {
            font-size: 2rem;
        }

        /* Judul kartu (Dashboard, Data Barang, dst.) */
        .kartu-menu strong {
            font-size: 1.15rem;   /* sekitar 18px */
        }

        /* Teks keterangan di dalam kartu: dinaikkan dari 14px ke 15px dan dibuat lebih terang */
        .kartu-menu small {
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.92);
        }
    </style>
</head>
<body>

    <!-- ==========================================================
         NAVBAR
         Bootstrap class:
         - navbar              : komponen navigasi
         - navbar-expand-lg    : menu terbuka penuh di layar besar, jadi tombol hamburger di HP
         - navbar-dark         : teks otomatis terang karena latar gelap
         ========================================================== -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-wms">
        <!-- container-fluid = lebar penuh layar -->
        <div class="container-fluid">

            <!-- Logo / nama aplikasi, klik akan kembali ke menu.php -->
            <a class="navbar-brand" href="menu.php">WMS</a>

            <!-- Tombol hamburger (☰) yang muncul di layar kecil.
                 data-bs-target menunjuk ke id="navbarMenu" di bawah -->
            <button class="navbar-toggler" type="button"
                    data-bs-toggle="collapse" data-bs-target="#navbarMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Isi menu yang bisa dilipat di layar kecil -->
            <div class="collapse navbar-collapse" id="navbarMenu">

                <!-- me-auto = mendorong sisa ruang ke kanan, jadi menu rata kiri -->
                <ul class="navbar-nav me-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="barang.php">Data Barang</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="tambah_barang.php">Tambah Barang</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="barang_masuk.php">Barang Masuk</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="barang_keluar.php">Barang Keluar</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="riwayat.php">Riwayat</a>
                    </li>
                </ul>

                <!-- Tombol logout di sisi kanan.
                     $_SESSION['username'] = nama user yang sedang login (disimpan saat login).
                     htmlspecialchars() = pengaman agar karakter aneh di username
                     tidak dibaca sebagai kode HTML (mencegah serangan XSS). -->
                <a class="btn btn-logout" href="logout.php">
                    Logout (<?= htmlspecialchars($_SESSION['username']) ?>)
                </a>
            </div>
        </div>
    </nav>

    <!-- ==========================================================
         HERO: bagian sambutan di halaman utama
         ========================================================== -->
    <section class="hero">

        <!-- container = konten dibatasi lebarnya dan berada di tengah.
             py-5 = jarak atas-bawah supaya tidak mepet -->
        <div class="container py-5">

            <!-- Teks sapaan kecil.
                 text-uppercase = HURUF BESAR semua, fw-bold = tebal -->
            <p class="text-uppercase fw-bold hero-sapaan">Selamat Datang di</p>

            <!-- Judul utama. <br> = pindah baris -->
            <h1 class="hero-judul">
                Warehouse<br>
                <span class="teks-aksen">Management System</span>
            </h1>

            <!-- Paragraf penjelasan. lead = ukuran teks sedikit lebih besar.
                 col-lg-6 = di layar besar lebarnya setengah saja agar nyaman dibaca. -->
            <p class="lead col-lg-6 mt-3">
                Kelola stok barang, transaksi, dan data gudang
                dengan lebih mudah, cepat, dan efisien.
            </p>

            <!-- Tombol aksi utama.
                 Tombol "Login" lama dihapus karena halaman ini sudah dilindungi cek_login.php,
                 artinya user pasti sudah login. Diganti tombol menuju dashboard. -->
            <a href="dashboard.php" class="btn btn-wms btn-lg mt-2">Buka Dashboard</a>

            <!-- ======================================================
                 KARTU PINTASAN
                 row         = baris grid Bootstrap
                 g-3         = jarak antar kartu
                 col-6       = 2 kartu per baris di HP
                 col-lg-4    = 3 kartu per baris di layar besar
                 ====================================================== -->
            <div class="row g-3 mt-4">

                <div class="col-6 col-lg-4">
                    <a href="dashboard.php" class="kartu-menu">
                        <div class="ikon">📊</div>
                        <strong>Dashboard</strong><br>
                        <small>Ringkasan gudang</small>
                    </a>
                </div>

                <div class="col-6 col-lg-4">
                    <a href="barang.php" class="kartu-menu">
                        <div class="ikon">📦</div>
                        <strong>Data Barang</strong><br>
                        <small>Lihat semua stok</small>
                    </a>
                </div>

                <div class="col-6 col-lg-4">
                    <a href="tambah_barang.php" class="kartu-menu">
                        <div class="ikon">➕</div>
                        <strong>Tambah Barang</strong><br>
                        <small>Daftarkan barang baru</small>
                    </a>
                </div>

                <div class="col-6 col-lg-4">
                    <a href="barang_masuk.php" class="kartu-menu">
                        <div class="ikon">📥</div>
                        <strong>Barang Masuk</strong><br>
                        <small>Catat stok datang</small>
                    </a>
                </div>

                <div class="col-6 col-lg-4">
                    <a href="barang_keluar.php" class="kartu-menu">
                        <div class="ikon">📤</div>
                        <strong>Barang Keluar</strong><br>
                        <small>Catat stok keluar</small>
                    </a>
                </div>

                <div class="col-6 col-lg-4">
                    <a href="riwayat.php" class="kartu-menu">
                        <div class="ikon">🕘</div>
                        <strong>Riwayat</strong><br>
                        <small>Cek transaksi lama</small>
                    </a>
                </div>

            </div>
        </div>
    </section>

    <!-- Memuat JavaScript Bootstrap.
         Ditaruh paling bawah sebelum </body> supaya halaman tampil dulu baru script dimuat.
         Script ini yang membuat tombol hamburger di HP bisa dibuka-tutup. -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
