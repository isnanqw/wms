<?php
// Halaman ini hanya bisa dibuka setelah login (cek_login.php melempar ke login.php kalau belum).
include 'cek_login.php';
include_once 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// Data user dari session (disimpan oleh login.php)
$nama   = $_SESSION['nama'] ?? $_SESSION['username'];
$peran  = $_SESSION['peran'] ?? 'pembeli';
$idUser = (int) $_SESSION['user_id'];

// Fungsi kecil untuk menjalankan query aman (prepared statement), hasilnya berupa array
function ambil($koneksi, $sql, $tipe = '', ...$param) {
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($tipe !== '') {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

// ---------- Kalimat sapaan & kategori yang diutamakan, menurut jam ----------
$jam = (int) date('G');
if ($jam < 11)      { $sesi = 'pagi';  $sapa = 'Sarapan dulu,';        $tanda = '.'; $utamakan = ['Makanan', 'Minuman']; }
elseif ($jam < 15)  { $sesi = 'siang'; $sapa = 'Waktunya makan siang,'; $tanda = '.'; $utamakan = ['Makanan']; }
elseif ($jam < 18)  { $sesi = 'sore';  $sapa = 'Ngemil sore,';         $tanda = '.'; $utamakan = ['Camilan', 'Minuman']; }
else                { $sesi = 'malam'; $sapa = 'Masih lapar,';         $tanda = '?'; $utamakan = ['Camilan', 'Makanan']; }

$hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w')];
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][(int) date('n')];
$tanggal = $hari . ', ' . date('j') . ' ' . $bulan;

// ---------- Rekomendasi: menu yang paling sering dipesan ----------
$daftar = ambil($koneksi, "
    SELECT m.nama_menu, m.harga, k.nama_kategori, COALESCE(SUM(d.jumlah), 0) AS terjual
    FROM menu m
    JOIN kategori k ON k.id_kategori = m.id_kategori
    LEFT JOIN detail_pesanan d ON d.id_menu = m.id_menu
    WHERE m.tersedia = 1
    GROUP BY m.id_menu, m.nama_menu, m.harga, k.nama_kategori
    ORDER BY terjual DESC, m.nama_menu
    LIMIT 12");

// Kategori yang cocok dengan waktu makan dinaikkan ke atas (urutan lain tetap)
usort($daftar, function ($a, $b) use ($utamakan) {
    return (int) in_array($b['nama_kategori'], $utamakan) <=> (int) in_array($a['nama_kategori'], $utamakan);
});
$rekomendasi = array_slice($daftar, 0, 5);

// ---------- Info singkat sesuai peran ----------
$notifBaru = (int) ambil($koneksi, "SELECT COUNT(*) AS n FROM notifikasi WHERE id_user = ? AND sudah_dibaca = 0", 'i', $idUser)[0]['n'];

$labelStatus  = ['menunggu' => 'menunggu diproses', 'disiapkan' => 'sedang disiapkan', 'siap' => 'siap diambil'];
$pesananAktif = null;
$perluProses  = 0;
if ($peran === 'penjual') {
    $perluProses = (int) ambil($koneksi, "SELECT COUNT(*) AS n FROM pesanan WHERE status <> 'selesai'")[0]['n'];
} else {
    $baris = ambil($koneksi, "SELECT no_antrean, status FROM pesanan WHERE id_user = ? AND status <> 'selesai' ORDER BY created_at DESC LIMIT 1", 'i', $idUser);
    $pesananAktif = $baris[0] ?? null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My-Kantin</title>
    <link rel="icon" href="kampus-pagi.jpg">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* ===== WARNA (sama dengan login.php) ===== */
        :root {
            --warna-utama: #c2410c;
            --warna-gelap: #10261f;
            --warna-aksen: #f4b942;

            /* Mode malam (bawaan) */
            --latar:  #0e1a15;
            --teks:   #f2efe6;
            --redup:  #a9b5ad;
            --garis:  #27413a;
        }
        /* Mode pagi */
        :root[data-tema="pagi"] {
            --latar:  #fbf6ee;
            --teks:   #10261f;
            --redup:  #5d665f;
            --garis:  #e8dfd0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 16px;
            line-height: 1.5;
            background: var(--latar);
            color: var(--teks);
            transition: background-color 0.6s, color 0.6s;
        }

        /* ===== NAVBAR ===== */
        .navbar-kantin {
            background-color: var(--warna-gelap);
            border-bottom: 2px solid var(--warna-utama);
        }
        .navbar-kantin .navbar-brand {
            font-weight: 800;
            letter-spacing: 2px;
            color: var(--warna-aksen);
        }
        .navbar-kantin .nav-link {
            padding: 10px 14px;
            border-radius: 8px;
            transition: background-color 0.2s;
        }
        .navbar-kantin .nav-link:hover { background-color: rgba(194, 65, 12, 0.45); }

        .btn-logout, .btn-tema {
            border: 2px solid var(--warna-aksen);
            border-radius: 50px;
            color: var(--warna-aksen);
            font-weight: 600;
            padding: 6px 18px;
            min-height: 44px;
            background: none;
            transition: background-color 0.2s, color 0.2s;
        }
        .btn-logout:hover, .btn-tema:hover { background-color: var(--warna-aksen); color: var(--warna-gelap); }
        .btn-tema { border-color: rgba(255, 255, 255, 0.4); color: #fff; }

        /* ===== HERO: foto kampus, teks rata kiri ===== */
        .hero {
            position: relative;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: flex-end;           /* teks di bagian bawah, foto kelihatan di atasnya */
            color: #fff;
            overflow: hidden;
            background: var(--warna-gelap);
        }
        /* Dua foto ditumpuk, berganti dengan efek pudar saat mode berubah */
        .latar-hero {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: 55% center;
            transition: opacity 0.9s ease;
        }
        #hero-malam { background-image: url("kampus-malam.jpg"); opacity: 1; }
        #hero-pagi  { background-image: url("kampus-pagi.jpg");  opacity: 0; }
        :root[data-tema="pagi"] #hero-malam { opacity: 0; }
        :root[data-tema="pagi"] #hero-pagi  { opacity: 1; }

        /* Bayangan gelap hanya di sisi kiri dan bawah, tempat teks berada */
        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 1;
            background:
                linear-gradient(0deg, rgba(8, 20, 15, 0.92) 0%, rgba(8, 20, 15, 0) 55%),
                linear-gradient(90deg, rgba(8, 20, 15, 0.7) 0%, rgba(8, 20, 15, 0) 65%);
        }
        .hero .container { position: relative; z-index: 2; padding-top: 3rem; padding-bottom: 3.5rem; }

        .hero-label {
            margin: 0 0 14px;
            font-size: 0.95rem;
            letter-spacing: 1px;
            color: rgba(255, 255, 255, 0.85);
        }
        /* Judul memakai huruf serif supaya terasa seperti papan kantin, bukan template */
        .hero-judul {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(2.6rem, 8vw, 5rem);
            font-weight: 700;
            line-height: 1.05;
            margin: 0 0 18px;
        }
        .hero-judul span { color: var(--warna-aksen); }
        .hero-isi { max-width: 30rem; font-size: 1.1rem; color: rgba(255, 255, 255, 0.92); }

        .btn-utama {
            background-color: var(--warna-aksen);
            color: var(--warna-gelap);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            min-height: 48px;
            font-weight: 700;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-utama:hover {
            color: var(--warna-gelap);
            background-color: var(--warna-aksen);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(244, 185, 66, 0.4);
        }
        .tautan-putih { color: #fff; font-weight: 600; text-underline-offset: 4px; }
        .tautan-putih:hover { color: var(--warna-aksen); }

        /* ===== PAPAN REKOMENDASI ===== */
        .papan-wrap { padding: 4rem 0 5rem; }
        .papan-label { color: var(--redup); font-size: 0.95rem; letter-spacing: 1px; margin-bottom: 6px; }
        .papan-judul {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(1.8rem, 4vw, 2.6rem);
            line-height: 1.15;
            margin: 0 0 14px;
        }
        .papan-ket { color: var(--redup); max-width: 26rem; }

        .kotak-info {
            margin-top: 22px;
            padding: 14px 16px;
            border-left: 4px solid var(--warna-aksen);
            background: rgba(194, 65, 12, 0.12);
            border-radius: 0 12px 12px 0;
        }
        .kotak-info a { color: var(--teks); font-weight: 700; text-underline-offset: 3px; }

        /* Daftar seperti papan menu kantin: nomor, nama ..... harga */
        .papan { list-style: none; margin: 0; padding: 0; }
        .papan li { display: flex; align-items: baseline; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--garis); }
        .papan .no {
            flex: none;
            width: 2.4rem;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.5rem;
            color: var(--warna-utama);
        }
        :root:not([data-tema="pagi"]) .papan .no { color: var(--warna-aksen); }
        .papan .nm { font-size: 1.15rem; font-weight: 700; }
        .papan .nm small { display: block; font-weight: 400; font-size: 0.9rem; color: var(--redup); }
        .papan .titik { flex: 1; align-self: flex-end; margin-bottom: 8px; border-bottom: 2px dotted var(--garis); min-width: 16px; }
        .papan .hg { font-weight: 700; white-space: nowrap; }

        @media (prefers-reduced-motion: reduce) {
            .latar-hero, body { transition: none; }
        }
    
        /* ===== NAVBAR: TRANSPARAN DI AWAL, BERISI SETELAH DI-SCROLL ===== */
        .navbar-kantin {
            position: fixed; top: 0; left: 0; right: 0; z-index: 1030;
            background-color: transparent;
            border-bottom: 2px solid transparent;
            transition: background-color .35s, border-color .35s, box-shadow .35s;
        }
        .navbar-kantin.terscroll {
            background-color: rgba(16, 38, 31, .96);
            border-bottom-color: var(--warna-utama);
            box-shadow: 0 6px 20px rgba(0, 0, 0, .25);
        }
        /* Tulisan tetap terbaca di atas foto saat navbar masih transparan */
        .navbar-kantin:not(.terscroll) .navbar-brand,
        .navbar-kantin:not(.terscroll) .nav-link { text-shadow: 0 1px 8px rgba(0, 0, 0, .6); }
        /* Menu hamburger di HP yang terbuka diberi latar sendiri */
        .navbar-kantin .navbar-collapse.show,
        .navbar-kantin .navbar-collapse.collapsing {
            background: rgba(16, 38, 31, .97); border-radius: 14px; padding: 8px 12px; margin-top: 8px;
        }

        /* ===== SLIDER FOTO: geser dengan jari / mouse, dan jalan sendiri ===== */
        :root { --foto: url("kampus-malam.jpg"); }
        :root[data-tema="pagi"] { --foto: url("kampus-pagi.jpg"); }
        .slider {
            position: absolute; inset: 0; z-index: 0;
            display: flex; overflow-x: auto; overflow-y: hidden;
            scroll-snap-type: x mandatory;            /* geseran berhenti tepat di satu foto */
            overscroll-behavior-x: contain;
            scrollbar-width: none; cursor: grab;
        }
        .slider::-webkit-scrollbar { display: none; }
        .slider.menyeret { cursor: grabbing; scroll-snap-type: none; }
        .slide { flex: 0 0 100%; height: 100%; scroll-snap-align: center; position: relative; overflow: hidden; }
        .slide > i {
            position: absolute; inset: 0;
            background-image: var(--foto-slide, var(--foto));
            background-repeat: no-repeat; background-size: cover;
            background-position: var(--px) var(--py);
            transform-origin: var(--px) var(--py);
            transform: scale(var(--zm));
            transition: transform 7s ease-out;
        }
        .slide.aktif > i { transform: scale(calc(var(--zm) * 1.08)); }   /* zoom pelan saat slide tampil */

        /* Teks di atas foto tidak menghalangi geseran; hanya tombol dan tautan yang bisa diklik */
        .hero .container { pointer-events: none; }
        .hero .container a, .hero .container .btn { pointer-events: auto; }

        /* Titik penunjuk foto */
        .titik { position: absolute; right: 14px; bottom: 22px; z-index: 3; display: flex; gap: 2px; }
        .titik button { width: 28px; height: 28px; padding: 0; border: 0; background: none; display: grid; place-items: center; }
        .titik button::after {
            content: ""; width: 9px; height: 9px; border-radius: 9px;
            background: rgba(255, 255, 255, .55); transition: width .3s, background-color .3s;
        }
        .titik button.aktif::after { width: 24px; background: var(--warna-aksen); }
        @media (max-width: 991.98px) { body.ada-tab .titik { bottom: calc(6rem + env(safe-area-inset-bottom)); } }
        @media (prefers-reduced-motion: reduce) { .slide > i { transition: none; } .navbar-kantin { transition: none; } }
    </style>

    <script>
        /* Pengaturan jam mode pagi / malam (sama dengan login.php, pilihan tema juga dibagi) */
        var JAM_PAGI_MULAI = 6, JAM_PAGI_SELESAI = 18;
        var root = document.documentElement;

        function temaDariJam() {
            var jam = new Date().getHours();
            return (jam >= JAM_PAGI_MULAI && jam < JAM_PAGI_SELESAI) ? 'pagi' : 'malam';
        }
        function bacaPilihan() { try { return localStorage.getItem('tema'); } catch (e) { return null; } }
        function terapkanTema(tema) {
            root.setAttribute('data-tema', tema);
            var t = document.getElementById('tombolTema');
            if (t) t.textContent = (tema === 'pagi') ? '🌙 Mode malam' : '☀️ Mode pagi';
        }
        terapkanTema(bacaPilihan() || temaDariJam());

        document.addEventListener('DOMContentLoaded', function () {
            terapkanTema(root.getAttribute('data-tema'));
            document.getElementById('tombolTema').addEventListener('click', function () {
                var baru = (root.getAttribute('data-tema') === 'pagi') ? 'malam' : 'pagi';
                terapkanTema(baru);
                try { localStorage.setItem('tema', baru); } catch (e) {}
            });
        });
    </script>
</head>
<body>
<?php include 'efek.php'; ?>

    <!-- ===== NAVBAR: isi menu berbeda untuk pembeli dan penjual ===== -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-kantin">
        <div class="container-fluid">
            <a class="navbar-brand" href="menu.php">MY-KANTIN</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMenu">
                <ul class="navbar-nav me-auto">
                    <?php if ($peran === 'penjual'): ?>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="pesanan_masuk.php">Pesanan masuk</a></li>
                        <li class="nav-item"><a class="nav-link" href="pesanan_keluar.php">Pesanan keluar</a></li>
                        <li class="nav-item"><a class="nav-link" href="riwayat.php">Riwayat</a></li>
                        <li class="nav-item"><a class="nav-link" href="kelola_menu.php">Kelola menu</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="pesan.php">Pesan</a></li>
                        <li class="nav-item"><a class="nav-link" href="riwayat.php">Pesanan saya</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="notifikasi.php">
                            Notifikasi
                            <?php if ($notifBaru > 0): ?>
                                <span class="badge rounded-pill bg-warning text-dark"><?= $notifBaru ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>

                <div class="d-flex gap-2 align-items-center flex-wrap py-2 py-lg-0">
                    <button type="button" class="btn-tema" id="tombolTema">☀️ Mode pagi</button>
                    <a class="btn btn-logout" href="logout.php">Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <section class="hero">
        <?php
        // ===== DAFTAR FOTO SLIDER =====
        // Slide 1-5: foto kampus bawaan yang dipotong ke bagian berbeda (panorama, gerbang, masjid, lapangan, gedung).
        //            Fotonya ikut mode pagi / malam. px dan py = titik fokus, zm = seberapa besar diperbesar.
        // Mau menambah foto sendiri? Simpan di folder yang sama dengan nama slide-1.jpg, slide-2.jpg, dst.
        // (boleh jpg, jpeg, png, webp). Foto itu otomatis ikut menjadi slide, tanpa mengubah kode.
        $slides = [
            ['px' => '55%', 'py' => '50%', 'zm' => 1],
            ['px' => '54%', 'py' => '66%', 'zm' => 1.7],
            ['px' => '31%', 'py' => '62%', 'zm' => 1.7],
            ['px' => '74%', 'py' => '68%', 'zm' => 1.7],
            ['px' => '50%', 'py' => '40%', 'zm' => 1.35],
        ];
        $ada_brace = defined('GLOB_BRACE');
        $foto_sendiri = glob(__DIR__ . ($ada_brace ? '/slide-*.{jpg,jpeg,png,webp}' : '/slide-*.jpg'), $ada_brace ? GLOB_BRACE : 0) ?: [];
        natsort($foto_sendiri);
        foreach ($foto_sendiri as $f) {
            $slides[] = ['px' => '50%', 'py' => '50%', 'zm' => 1, 'foto' => basename($f)];
        }
        ?>
        <div class="slider" id="slider" aria-roledescription="carousel" aria-label="Foto kampus">
            <?php foreach ($slides as $k => $sl): ?>
                <div class="slide<?= $k === 0 ? ' aktif' : '' ?>" role="group" aria-label="Foto <?= $k + 1 ?>">
                    <i style="--px:<?= $sl['px'] ?>;--py:<?= $sl['py'] ?>;--zm:<?= $sl['zm'] ?>;<?= isset($sl['foto']) ? "--foto-slide:url('" . rawurlencode($sl['foto']) . "');" : '' ?>"></i>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="titik" aria-label="Pilih foto">
            <?php foreach ($slides as $k => $sl): ?>
                <button type="button" data-ke="<?= $k ?>" class="<?= $k === 0 ? 'aktif' : '' ?>" aria-label="Foto <?= $k + 1 ?>"></button>
            <?php endforeach; ?>
        </div>

        <div class="container">
            <p class="hero-label">Kantin Kampus Pelita Bangsa &middot; <?= $tanggal ?></p>

            <h1 class="hero-judul">
                Selamat datang di<br>
                <span>My-Kantin</span>
            </h1>

            <?php if ($peran === 'penjual'): ?>
                <p class="hero-isi">Pesan makan dan minuman jadi mudah di My-Kantin.</p>
                <a href="dashboard.php" class="btn btn-utama">Buka dashboard</a>
                <a href="kelola_menu.php" class="tautan-putih ms-3">Kelola menu</a>
            <?php else: ?>
                <p class="hero-isi">Pesan makan dan minuman jadi mudah di My-Kantin.</p>
                <a href="pesan.php" class="btn btn-utama">Pesan sekarang</a>
                <a href="riwayat.php" class="tautan-putih ms-3">Pesanan saya</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===== REKOMENDASI: disesuaikan dengan jam ===== -->
    <section class="papan-wrap">
        <div class="container">
            <div class="row g-5">

                <div class="col-lg-5">
                    <p class="papan-label">Rekomendasi</p>
                    <h2 class="papan-judul">Cocok untuk hari ini</h2>
                    <p class="papan-ket">Dipilih dari menu yang paling sering dipesan di kantin, lalu disesuaikan dengan waktu makan.</p>

                    <div class="kotak-info">
                        <?php if ($peran === 'penjual'): ?>
                            <?php if ($perluProses > 0): ?>
                                <strong><?= $perluProses ?> pesanan</strong> perlu diproses. <a href="dashboard.php">Buka dashboard</a>
                            <?php else: ?>
                                Belum ada pesanan yang perlu diproses.
                            <?php endif; ?>
                        <?php elseif ($pesananAktif): ?>
                            Pesanan <strong><?= htmlspecialchars($pesananAktif['no_antrean']) ?></strong>
                            <?= $labelStatus[$pesananAktif['status']] ?? '' ?>. <a href="riwayat.php">Lihat</a>
                        <?php else: ?>
                            Belum ada pesanan aktif. <a href="pesan.php">Pesan sekarang</a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-7">
                    <?php if ($rekomendasi): ?>
                        <ol class="papan">
                            <?php foreach ($rekomendasi as $i => $m): ?>
                                <li>
                                    <span class="no"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="nm">
                                        <?= htmlspecialchars($m['nama_menu']) ?>
                                        <small>
                                            <?= htmlspecialchars($m['nama_kategori']) ?>
                                            <?php if ($m['terjual'] > 0): ?> &middot; dipesan <?= (int) $m['terjual'] ?> kali<?php endif; ?>
                                        </small>
                                    </span>
                                    <span class="titik"></span>
                                    <span class="hg">Rp <?= number_format($m['harga'], 0, ',', '.') ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <p class="papan-ket">Menu belum tersedia.</p>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

    <script>
    (function () {
        /* --- Navbar: transparan di atas foto, berisi setelah halaman di-scroll --- */
        var nav = document.querySelector('.navbar-kantin');
        function cekScroll() { if (nav) nav.classList.toggle('terscroll', window.scrollY > 40); }
        cekScroll();
        addEventListener('scroll', cekScroll, { passive: true });

        /* --- Slider foto --- */
        var s = document.getElementById('slider');
        if (!s) return;
        var slides = [].slice.call(s.children);
        var dots   = [].slice.call(document.querySelectorAll('.titik button'));
        var n = slides.length, i = 0, timer = null, raf = 0, drag = null, terlihat = true;
        var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

        function ke(k) { i = (k + n) % n; s.scrollTo({ left: i * s.clientWidth, behavior: reduce ? 'auto' : 'smooth' }); }

        /* Tandai foto yang sedang tampil (untuk titik dan zoom pelan) */
        function tandai() {
            var k = Math.round(s.scrollLeft / s.clientWidth);
            i = k;
            slides.forEach(function (x, j) { x.classList.toggle('aktif', j === k); });
            dots.forEach(function (d, j) { d.classList.toggle('aktif', j === k); });
        }
        s.addEventListener('scroll', function () { cancelAnimationFrame(raf); raf = requestAnimationFrame(tandai); }, { passive: true });

        /* Jalan sendiri tiap 5 detik. Berhenti saat disentuh, tab tersembunyi, atau hero tidak terlihat. */
        function berhenti() { clearInterval(timer); timer = null; }
        function mulai() {
            berhenti();
            if (reduce || n < 2 || !terlihat || document.hidden) return;
            timer = setInterval(function () { ke(i + 1); }, 5000);
        }
        document.addEventListener('visibilitychange', mulai);
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (e) { terlihat = e[0].isIntersecting; mulai(); }, { threshold: 0.25 }).observe(s.parentNode);
        }
        s.addEventListener('pointerdown', berhenti);
        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) { s.addEventListener(ev, function () { setTimeout(mulai, 3000); }); });

        /* Di layar sentuh geseran sudah bawaan. Untuk mouse, geser dengan menyeret. */
        s.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            drag = { x: e.clientX, l: s.scrollLeft };
            s.classList.add('menyeret');
            s.setPointerCapture(e.pointerId);
        });
        s.addEventListener('pointermove', function (e) { if (drag) s.scrollLeft = drag.l - (e.clientX - drag.x); });
        function lepas() {
            if (!drag) return;
            drag = null;
            s.classList.remove('menyeret');
            ke(Math.round(s.scrollLeft / s.clientWidth));
        }
        s.addEventListener('pointerup', lepas);
        s.addEventListener('pointercancel', lepas);

        dots.forEach(function (d) { d.addEventListener('click', function () { ke(parseInt(d.dataset.ke, 10)); mulai(); }); });
        addEventListener('resize', function () { s.scrollTo({ left: i * s.clientWidth, behavior: 'auto' }); });
        mulai();
    })();
    </script>
</body>
</html>
