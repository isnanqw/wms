<?php
// Navbar + tema bersama My-Kantin. Dipanggil dengan include 'navbar.php' di dalam body.
// Syarat: cek_login.php (session) dan koneksi.php ($koneksi) sudah di-include lebih dulu.
// PENTING: jangan menulis tanda penutup PHP di dalam komentar satu baris.

$peran_nav = $_SESSION['peran'] ?? 'pembeli';

// Angka notifikasi belum dibaca. Dibungkus try/catch supaya halaman tetap jalan
// kalau tabel notifikasi belum ada.
$notif_nav = 0;
if (isset($koneksi, $_SESSION['user_id'])) {
    try {
        $uid_nav = (int) $_SESSION['user_id'];
        $stmt_nav = mysqli_prepare($koneksi, "SELECT COUNT(*) FROM notifikasi WHERE id_user = ? AND sudah_dibaca = 0");
        mysqli_stmt_bind_param($stmt_nav, "i", $uid_nav);
        mysqli_stmt_execute($stmt_nav);
        mysqli_stmt_bind_result($stmt_nav, $notif_nav);
        mysqli_stmt_fetch($stmt_nav);
        mysqli_stmt_close($stmt_nav);
    } catch (Throwable $e) {
        $notif_nav = 0;
    }
}

$halaman_nav = basename($_SERVER['PHP_SELF']);
$nama_nav    = $_SESSION['nama'] ?? $_SESSION['username'] ?? '';
$inisial_nav = mb_strtoupper(mb_substr($nama_nav, 0, 1, 'UTF-8'), 'UTF-8');

// Daftar menu: file => label (berbeda untuk penjual dan pembeli)
$menu_nav = ['menu.php' => 'Beranda'];
if ($peran_nav === 'penjual') {
    $menu_nav += [
        'dashboard.php'      => 'Dashboard',
        'pesanan_masuk.php'  => 'Pesanan masuk',
        'pesanan_keluar.php' => 'Pesanan keluar',
        'riwayat.php'        => 'Riwayat',
        'kelola_menu.php'    => 'Kelola menu',
    ];
} else {
    $menu_nav += [
        'pesan.php'    => 'Pesan',
        'riwayat.php'  => 'Pesanan saya',
    ];
}
$menu_nav += ['notifikasi.php' => 'Notifikasi'];
?>
<script>
/* Pasang tema SEBELUM halaman tampil supaya tidak berkedip.
   Aturan sama dengan login.php dan menu.php: pilihan manual, kalau belum ada ikuti jam. */
(function () {
    var r = document.documentElement, t = null;
    try { t = localStorage.getItem('tema'); } catch (e) {}
    if (t !== 'pagi' && t !== 'malam') {
        var j = new Date().getHours();
        t = (j >= 6 && j < 18) ? 'pagi' : 'malam';
    }
    r.setAttribute('data-tema', t);
    r.setAttribute('data-bs-theme', t === 'malam' ? 'dark' : 'light');
})();
</script>

<style>
    /* ===== WARNA (mode pagi = terang, mode malam = gelap) ===== */
    :root {
        --warna-utama: #c2410c;
        --warna-gelap: #10261f;
        --warna-aksen: #f4b942;
        --latar: #fbf6ee;
        --teks: #10261f;
        --redup: #5d665f;
        --garis: #e5e7eb;
        --kartu: #ffffff;
        --hover: #fdebd9;
        --bayang: 0 6px 22px rgba(16, 38, 31, 0.09);
    }
    :root[data-tema="malam"] {
        --latar: #0e1a15;
        --teks: #f2efe6;
        --redup: #a9b5ad;
        --garis: #27413a;
        --kartu: #15271f;
        --hover: rgba(194, 65, 12, 0.22);
        --bayang: 0 6px 22px rgba(0, 0, 0, 0.4);
    }

    body {
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        font-size: 16px;
        line-height: 1.5;
        color: var(--teks);
        background:
            radial-gradient(900px 420px at 8% -8%, rgba(194, 65, 12, 0.16), transparent 70%),
            radial-gradient(700px 360px at 100% 0%, rgba(244, 185, 66, 0.10), transparent 70%),
            var(--latar);
        background-attachment: fixed;
        transition: background-color 0.4s, color 0.4s;
    }

    /* Judul halaman bergaya serif, sama dengan beranda */
    .judul-halaman, .judul-kelompok, .judul-kategori {
        font-family: Georgia, "Times New Roman", serif;
        letter-spacing: -0.3px;
    }
    .judul-halaman { font-size: clamp(1.7rem, 4vw, 2.3rem); }

    /* Teks yang tadinya hijau gelap / abu-abu tetap terbaca di mode malam */
    .judul-halaman, .judul-kelompok, .judul-kategori, .no-antrean,
    .kartu-angka .angka, .ringkasan .total, [style*="var(--warna-gelap)"] { color: var(--teks) !important; }
    [style*="#4b5563"], [style*="#166534"] { color: var(--redup) !important; }
    .kartu-angka .judul-kartu, .kartu-angka .keterangan, .baris-menu .harga,
    .kartu-pesanan .waktu, .kartu-notif .waktu, .petunjuk { color: var(--redup); }

    .table { --bs-table-bg: transparent; }
    .table, .table > :not(caption) > * > * { color: var(--teks); border-color: var(--garis); }
    .btn-outline-secondary { color: var(--redup); border-color: var(--garis); }

    /* ===== KARTU: sudut membulat, bayangan lembut, sedikit naik saat disentuh ===== */
    .kotak-tabel, .kotak-form, .kartu-angka, .kotak-daftar, .kotak-ringkas, .kotak-filter,
    .kartu-pesanan, .baris-menu, .kotak-bayar, .kartu-notif, .kotak-menipis, .ringkasan {
        background: var(--kartu);
        color: var(--teks);
        border-color: var(--garis);
        border-radius: 18px;
        box-shadow: var(--bayang);
        transition: transform 0.2s, box-shadow 0.2s, background-color 0.4s;
    }
    .ringkasan { border-radius: 18px 18px 0 0; }
    @media (hover: hover) { .kartu-angka:hover, .kartu-pesanan:hover, .baris-menu:hover, .kartu-notif:hover { transform: translateY(-2px); } }   /* hanya untuk mouse; di HP hover 'menempel' setelah diketuk */
    .kartu-notif.baru { background: rgba(244, 185, 66, 0.14); }

    /* Tabel: header hijau gelap, baris disorot lembut */
    .kotak-tabel thead th, .kotak-daftar thead th, .kotak-menipis thead th {
        background: var(--warna-gelap); color: #fff; border-color: var(--warna-gelap);
    }
    .kotak-tabel tbody tr:hover > * { background-color: var(--hover) !important; }

    /* ===== TOMBOL ===== */
    .btn-wms, .btn-proses:not(.siap) {
        background-image: linear-gradient(135deg, #c2410c, #d9531a);
        border: none;
        color: #fff;
    }
    .btn-wms-garis {
        background: transparent;
        border-color: var(--warna-utama);
        color: var(--warna-utama);
    }
    :root[data-tema="malam"] .btn-wms-garis { color: #fdba74; border-color: #fb923c; }
    .btn-wms-garis:hover { background: var(--warna-utama); color: #fff; }
    .stepper button { background: transparent; }
    .stepper input { background: transparent; color: inherit; border-color: var(--garis); }
    .kotak-form .form-control, .kotak-form .form-select, .kotak-filter .form-control { border-radius: 10px; min-height: 46px; }

    /* ===== NAVBAR ===== */
    .navbar-kantin {
        position: sticky;
        top: 0;
        z-index: 1030;
        background: rgba(16, 38, 31, 0.9);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 2px solid var(--warna-utama);
    }
    .navbar-kantin .navbar-brand { font-weight: 800; letter-spacing: 2px; color: var(--warna-aksen); }
    .navbar-kantin .nav-link {
        padding: 8px 16px;
        margin: 2px;
        border-radius: 50px;
        color: rgba(255, 255, 255, 0.82);
        transition: background-color 0.2s, color 0.2s;
    }
    .navbar-kantin .nav-link:hover { background: rgba(194, 65, 12, 0.45); color: #fff; }
    .navbar-kantin .nav-link.active {
        background: linear-gradient(135deg, #c2410c, #d9531a);
        color: #fff;
        font-weight: 600;
    }
    .navbar-kantin .badge { vertical-align: middle; }

    .chip-user { display: flex; align-items: center; gap: 8px; color: #fff; font-weight: 600; }
    .chip-user .avatar {
        width: 34px; height: 34px;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 50%;
        background: var(--warna-aksen);
        color: var(--warna-gelap);
        font-weight: 800;
    }
    .btn-tema-nav, .btn-logout {
        min-height: 44px;
        padding: 6px 18px;
        border-radius: 50px;
        font-weight: 600;
        background: transparent;
        transition: background-color 0.2s, color 0.2s;
    }
    .btn-tema-nav { border: 2px solid rgba(255, 255, 255, 0.4); color: #fff; }
    .btn-tema-nav:hover { background: rgba(255, 255, 255, 0.15); }
    .btn-logout { border: 2px solid var(--warna-aksen); color: var(--warna-aksen); display: inline-flex; align-items: center; }
    .btn-logout:hover { background: var(--warna-aksen); color: var(--warna-gelap); }

    /* Isi halaman muncul pelan-pelan */
    body > .container { animation: muncul 0.45s ease both; }
    @keyframes muncul { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) {
        body > .container { animation: none; }
        * { transition: none !important; }
    }
</style>

<nav class="navbar navbar-expand-lg navbar-dark navbar-kantin">
    <div class="container-fluid">
        <a class="navbar-brand" href="menu.php">MY-KANTIN</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu_nav as $file => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $halaman_nav === $file ? ' active' : '' ?>" href="<?= $file ?>">
                            <?= $label ?>
                            <?php if ($file === 'notifikasi.php' && $notif_nav > 0): ?>
                                <span class="badge rounded-pill bg-warning text-dark"><?= (int) $notif_nav ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="d-flex gap-2 align-items-center flex-wrap py-2 py-lg-0">
                <span class="chip-user">
                    <span class="avatar" aria-hidden="true"><?= htmlspecialchars($inisial_nav) ?></span>
                    <span class="d-none d-xl-inline"><?= htmlspecialchars($nama_nav) ?></span>
                </span>
                <button type="button" class="btn-tema-nav" id="tombolTemaNav">🌙 Malam</button>
                <a class="btn-logout" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>

<script>
(function () {
    var root = document.documentElement;
    var tombol = document.getElementById('tombolTemaNav');

    function terapkan(t) {
        root.setAttribute('data-tema', t);
        root.setAttribute('data-bs-theme', t === 'malam' ? 'dark' : 'light');
        tombol.textContent = (t === 'malam') ? '☀️ Pagi' : '🌙 Malam';
    }
    terapkan(root.getAttribute('data-tema'));

    tombol.addEventListener('click', function () {
        var baru = (root.getAttribute('data-tema') === 'malam') ? 'pagi' : 'malam';
        terapkan(baru);
        try { localStorage.setItem('tema', baru); } catch (e) {}
    });
})();
</script>
<?php include 'efek.php'; ?>
