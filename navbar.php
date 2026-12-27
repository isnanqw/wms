<?php
// Mengambil nama file halaman yang sedang dibuka, misalnya "barang.php".
// Dipakai di bawah untuk menandai menu mana yang sedang aktif.
$halaman = basename($_SERVER['PHP_SELF']);
?>
<style>
    /* Variabel warna, SAMA dengan menu.php dan login.php.
       Ditulis lagi di sini supaya navbar tetap berwarna benar
       di halaman yang belum punya variabel ini. */
    :root {
        --warna-utama: #7c3aed;   /* ungu terang */
        --warna-gelap: #1a1033;   /* ungu sangat gelap */
        --warna-aksen: #fbbf24;   /* kuning */
    }

    /* Navbar ungu gelap dengan garis ungu di bawahnya.
       position: sticky + top: 0 = navbar menempel di atas layar saat halaman di-scroll.
       (Sebelumnya top: 3px membuat ada celah 3px di atas navbar.)
       z-index tinggi = navbar selalu tampil di atas isi halaman. */
    .navbar-wms {
        font-family: Arial, Helvetica, sans-serif;
        background-color: var(--warna-gelap);
        border-bottom: 2px solid var(--warna-utama);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    /* Tulisan logo "WMS": kuning, tebal, huruf berjarak */
    .navbar-wms .navbar-brand {
        font-weight: 800;
        letter-spacing: 2px;
        color: var(--warna-aksen);
    }

    /* Ukuran link menu: sekitar 17px, area klik diperluas dengan padding.
       transition = perubahan warna berjalan halus saat kursor diarahkan. */
    .navbar-wms .nav-link {
        font-size: 1.05rem;
        padding: 10px 14px;
        border-radius: 8px;
        margin: 0 2px;
        transition: background-color 0.2s;
    }

    /* Saat kursor diarahkan ke link menu: latar ungu transparan.
       Menggantikan aturan lama "nav a:hover { background-color: grey }"
       yang juga ikut mengenai semua link lain di dalam <nav>. */
    .navbar-wms .nav-link:hover {
        background-color: rgba(124, 58, 237, 0.45);
    }

    /* Menu halaman yang sedang dibuka diberi latar ungu dan teks tebal,
       supaya user tahu sedang berada di halaman mana */
    .navbar-wms .nav-link.active {
        background-color: var(--warna-utama);
        font-weight: 700;
        color: white;
    }

    /* Tombol Logout: garis kuning, bulat.
       Saat kursor diarahkan, terisi kuning penuh dengan teks ungu gelap. */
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
       PENGATURAN UMUM UNTUK SELURUH HALAMAN
       Karena navbar.php dipanggil di setiap halaman, aturan di bawah ini
       otomatis berlaku di semua halaman: font Arial dan ukuran yang
       nyaman dibaca. (Nanti bisa dipindah ke file style.css sendiri.)
       ========================================================== */

    /* Font Arial untuk seluruh isi halaman, bukan hanya navbar */
    body {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 16px;      /* ukuran teks dasar */
        line-height: 1.5;     /* jarak antar baris */
    }

    /* Isi tabel: ukuran 16px dengan jarak sel yang lebih lega */
    .table {
        font-size: 1rem;
    }
    .table td, .table th {
        padding: 12px 10px;
    }

    /* Label di atas kolom form: sedikit lebih besar dan tebal */
    .form-label {
        font-size: 1rem;
        font-weight: 600;
    }

    /* Kolom input dan dropdown: tinggi minimal 44px supaya mudah diklik */
    .form-control, .form-select {
        font-size: 1rem;
        min-height: 44px;
    }

    /* Tombol biasa (Simpan, Kembali, Tambah Barang): tinggi minimal 44px */
    .btn {
        font-size: 1rem;
        min-height: 44px;
    }

    /* Tombol kecil di tabel (Edit, Hapus): dibuat tidak terlalu mungil,
       tapi tetap lebih rendah supaya baris tabel tidak terlalu tinggi */
    .btn.btn-sm {
        font-size: 0.95rem;
        min-height: 36px;
        padding: 4px 14px;
    }

    /* Label status (Barang Masuk / Barang Keluar): dari sekitar 12px jadi 14px */
    .badge {
        font-size: 0.875rem;
        padding: 6px 10px;
    }
</style>

<!-- Bootstrap class:
     navbar            : komponen navigasi
     navbar-expand-lg  : menu terbuka penuh di layar besar, jadi tombol hamburger di HP
     navbar-dark       : teks otomatis terang karena latar gelap
     (class position-sticky, top-3, z-3 dihapus karena sudah diatur di CSS di atas) -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-wms">

    <!-- container-fluid = lebar penuh layar -->
    <div class="container-fluid">

        <!-- Logo, klik akan membuka menu.php -->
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

                <!-- Setiap link punya kode PHP kecil yang menambahkan class "active"
                     kalau halaman yang sedang dibuka sama dengan tujuan link itu -->
                <li class="nav-item">
                    <a class="nav-link <?= $halaman == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $halaman == 'barang.php' ? 'active' : '' ?>" href="barang.php">
                        Data Barang
                    </a>
                </li>

                <li class="nav-item">
                    <!-- Link sebelumnya order.html, saya samakan dengan menu.php (tambah_barang.php).
                         Kalau order.html memang yang kamu mau, kembalikan di sini. -->
                    <a class="nav-link <?= $halaman == 'tambah_barang.php' ? 'active' : '' ?>" href="tambah_barang.php">
                        Tambah Barang
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $halaman == 'barang_masuk.php' ? 'active' : '' ?>" href="barang_masuk.php">
                        Barang Masuk
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $halaman == 'barang_keluar.php' ? 'active' : '' ?>" href="barang_keluar.php">
                        Barang Keluar
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $halaman == 'riwayat.php' ? 'active' : '' ?>" href="riwayat.php">
                        Riwayat
                    </a>
                </li>
            </ul>

            <!-- Tombol logout di sisi kanan.
                 $_SESSION['username'] = nama user yang sedang login.
                 htmlspecialchars() mengamankan teks dari kode HTML berbahaya.
                 Catatan: halaman yang memanggil navbar ini harus sudah memanggil
                 cek_login.php lebih dulu (supaya session sudah aktif). -->
            <a class="btn btn-logout" href="logout.php">
                Logout (<?= htmlspecialchars($_SESSION['username']) ?>)
            </a>
        </div>
    </div>
</nav>
