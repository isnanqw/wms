<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
include 'cek_login.php';

// Halaman ini khusus pembeli. Penjual dikembalikan ke menu.php.
if (($_SESSION['peran'] ?? '') !== 'pembeli') {
    header("Location: menu.php");
    exit;
}

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

$id_user       = (int) $_SESSION['user_id'];
$biaya_layanan = 1000;   // biaya layanan per pesanan (sama dengan default di tabel pesanan)
$maks_per_menu = 20;     // batas jumlah satu menu dalam satu pesanan
$error         = "";

// Menu yang tersedia, dikelompokkan per kategori
$menu = mysqli_fetch_all(mysqli_query($koneksi, "
    SELECT m.id_menu, m.nama_menu, m.harga, m.ikon, k.nama_kategori
    FROM menu m
    JOIN kategori k ON k.id_kategori = m.id_kategori
    WHERE m.tersedia = 1
    ORDER BY k.id_kategori ASC, m.nama_menu ASC"), MYSQLI_ASSOC);

$menu_per_id = [];
$per_kategori = [];
foreach ($menu as $m) {
    $menu_per_id[(int) $m['id_menu']] = $m;
    $per_kategori[$m['nama_kategori']][] = $m;
}

$dipilih = [];        // id_menu => jumlah, untuk mengisi ulang form kalau ada error
$metode  = 'tunai';

// ----------------------------------------------------------
// PROSES PEMESANAN
// Nama dan harga SELALU diambil dari database, bukan dari form,
// supaya harga tidak bisa dipalsukan dari browser.
// ----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $metode = $_POST['metode'] ?? '';
    $input  = is_array($_POST['jumlah'] ?? null) ? $_POST['jumlah'] : [];

    $keranjang = [];
    $subtotal  = 0;
    $diminta   = 0;   // berapa menu yang diminta pembeli
    foreach ($input as $id => $qty) {
        $id  = (int) $id;
        $qty = (int) $qty;
        if ($qty <= 0) {
            continue;
        }
        $diminta++;
        if (!isset($menu_per_id[$id])) {
            continue;   // menu sudah dihapus / tidak tersedia lagi
        }
        $qty = min($qty, $maks_per_menu);
        $keranjang[$id] = $qty;
        $subtotal += (int) $menu_per_id[$id]['harga'] * $qty;
    }
    $dipilih = $keranjang;

    if (!in_array($metode, ['tunai', 'qris', 'ewallet'], true)) {
        $metode = 'tunai';
        $error  = "Pilih cara pembayaran.";
    } elseif ($diminta === 0) {
        $error = "Pilih minimal satu menu.";
    } elseif ($diminta !== count($keranjang)) {
        $error = "Ada menu yang baru saja tidak tersedia. Daftar sudah diperbarui, silakan cek lagi.";
    } else {

        $total        = $subtotal + $biaya_layanan;
        $status_bayar = ($metode === 'tunai') ? 'belum' : 'lunas';

        // TRANSAKSI: pesanan, isinya, dan notifikasi ke penjual harus berhasil SEMUANYA atau batal SEMUANYA.
        mysqli_begin_transaction($koneksi);
        try {

            // Nomor antrean berikutnya (A-001, A-002, ...). FOR UPDATE mengunci supaya
            // dua pembeli yang memesan bersamaan tidak mendapat nomor yang sama.
            $r = mysqli_query($koneksi, "SELECT COALESCE(MAX(CAST(SUBSTRING(no_antrean, 3) AS UNSIGNED)), 0) + 1 AS n FROM pesanan FOR UPDATE");
            $no_antrean = 'A-' . str_pad((string) mysqli_fetch_assoc($r)['n'], 3, '0', STR_PAD_LEFT);

            // Kode "siiiiss" = s (no antrean), i (user), i (subtotal), i (biaya), i (total), s (metode), s (status bayar)
            $stmt = mysqli_prepare($koneksi, "INSERT INTO pesanan (no_antrean, id_user, subtotal, biaya_layanan, total, metode_bayar, status_bayar) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "siiiiss", $no_antrean, $id_user, $subtotal, $biaya_layanan, $total, $metode, $status_bayar);
            mysqli_stmt_execute($stmt);
            $id_pesanan = mysqli_insert_id($koneksi);

            // Isi pesanan: nama dan harga disalin (snapshot) supaya riwayat tetap benar
            // walau menu nanti diedit atau dihapus.
            $stmt = mysqli_prepare($koneksi, "INSERT INTO detail_pesanan (id_pesanan, id_menu, nama_menu, harga, jumlah) VALUES (?, ?, ?, ?, ?)");
            foreach ($keranjang as $id => $qty) {
                $d_menu  = $id;
                $d_nama  = $menu_per_id[$id]['nama_menu'];
                $d_harga = (int) $menu_per_id[$id]['harga'];
                $d_qty   = $qty;
                mysqli_stmt_bind_param($stmt, "iisii", $id_pesanan, $d_menu, $d_nama, $d_harga, $d_qty);
                mysqli_stmt_execute($stmt);
            }

            // Kirim notifikasi ke setiap penjual
            $kalimat = "Pesanan baru " . $no_antrean . " dari " . ($_SESSION['nama'] ?? $_SESSION['username']) . ".";
            $penjual = mysqli_fetch_all(mysqli_query($koneksi, "SELECT id_user FROM users WHERE peran = 'penjual'"), MYSQLI_ASSOC);
            $stmt = mysqli_prepare($koneksi, "INSERT INTO notifikasi (id_user, id_pesanan, pesan) VALUES (?, ?, ?)");
            foreach ($penjual as $pj) {
                $id_penjual = (int) $pj['id_user'];
                mysqli_stmt_bind_param($stmt, "iis", $id_penjual, $id_pesanan, $kalimat);
                mysqli_stmt_execute($stmt);
            }

            mysqli_commit($koneksi);

            $_SESSION['pesan'] = "Pesanan " . $no_antrean . " berhasil dibuat. "
                . ($metode === 'tunai' ? "Bayar di kasir saat mengambil pesanan." : "Pembayaran tercatat lunas.")
                . " Kamu akan dapat notifikasi saat pesanan siap diambil.";
            $_SESSION['tipe'] = "success";
            header("Location: riwayat.php");
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($koneksi);
            $error = "Pesanan gagal dibuat. Silakan coba lagi.";
        }
    }
}

$label_metode = [
    'tunai'   => 'Tunai di kasir',
    'qris'    => 'QRIS',
    'ewallet' => 'E-wallet',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Pesan - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font dan variabel warna diatur di navbar.php. */
        .halaman-sedang { max-width: 760px; }
        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        .judul-kategori {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--warna-gelap);
            margin: 26px 0 10px;
        }

        /* Satu baris menu: ikon, nama + harga, tombol jumlah */
        .baris-menu {
            display: flex;
            align-items: center;
            gap: 14px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 12px 16px;
            margin-bottom: 10px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.06);
        }
        .baris-menu .ikon { font-size: 1.9rem; width: 2.6rem; text-align: center; }
        .baris-menu .info { flex: 1; min-width: 0; }
        .baris-menu .nama { font-weight: 700; }
        .baris-menu .harga { color: #4b5563; }

        .stepper { display: flex; align-items: center; gap: 6px; }
        .stepper button {
            width: 44px; height: 44px;
            border-radius: 50%;
            border: 2px solid var(--warna-utama);
            background: white;
            color: var(--warna-utama);
            font-size: 1.4rem;
            font-weight: 700;
            line-height: 1;
        }
        .stepper button:hover { background: var(--warna-utama); color: white; }
        .stepper input {
            width: 3.2rem;
            height: 44px;
            text-align: center;
            font-weight: 700;
            border: 1px solid #d1d5db;
            border-radius: 10px;
        }

        .kotak-bayar {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 18px;
            margin-top: 22px;
        }
        .form-check-input:checked { background-color: var(--warna-utama); border-color: var(--warna-utama); }

        /* Ringkasan menempel di bawah layar supaya total selalu kelihatan */
        .ringkasan {
            position: sticky;
            bottom: 0;
            z-index: 5;
            background: white;
            border-top: 3px solid var(--warna-utama);
            border-radius: 14px 14px 0 0;
            padding: 14px 18px;
            margin-top: 22px;
            box-shadow: 0 -6px 18px rgba(16, 38, 31, 0.12);
        }
        .ringkasan .total { font-size: 1.4rem; font-weight: 800; color: var(--warna-gelap); }

        .btn-pesan {
            background-color: var(--warna-aksen);
            color: var(--warna-gelap);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            min-height: 48px;
            font-weight: 700;
        }
        .btn-pesan:hover { background-color: var(--warna-aksen); color: var(--warna-gelap); box-shadow: 0 8px 20px rgba(244, 185, 66, 0.4); }
        .btn-pesan:disabled { opacity: 0.5; }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container halaman-sedang mt-4">

        <h1 class="judul-halaman mb-1">Pesan Makanan</h1>
        <p class="mb-3" style="color: #4b5563;">Pilih menu, lalu ambil di kantin saat nomor antreanmu dipanggil.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!$menu): ?>
            <p class="text-center py-4" style="color: #4b5563;">Menu belum tersedia.</p>
        <?php else: ?>

        <form method="POST" id="formPesan">

            <?php foreach ($per_kategori as $nama_kat => $daftar): ?>
                <h2 class="judul-kategori"><?= htmlspecialchars($nama_kat) ?></h2>

                <?php foreach ($daftar as $m): ?>
                    <div class="baris-menu">
                        <div class="ikon" aria-hidden="true"><?= htmlspecialchars($m['ikon'] ?? '') ?></div>
                        <div class="info">
                            <div class="nama"><?= htmlspecialchars($m['nama_menu']) ?></div>
                            <div class="harga">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                        </div>
                        <div class="stepper">
                            <button type="button" data-aksi="kurang" aria-label="Kurangi <?= htmlspecialchars($m['nama_menu']) ?>">&minus;</button>
                            <input type="number" name="jumlah[<?= (int) $m['id_menu'] ?>]"
                                   value="<?= (int) ($dipilih[(int) $m['id_menu']] ?? 0) ?>"
                                   min="0" max="<?= $maks_per_menu ?>" inputmode="numeric"
                                   data-harga="<?= (int) $m['harga'] ?>"
                                   aria-label="Jumlah <?= htmlspecialchars($m['nama_menu']) ?>">
                            <button type="button" data-aksi="tambah" aria-label="Tambah <?= htmlspecialchars($m['nama_menu']) ?>">+</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <div class="kotak-bayar">
                <div class="fw-bold mb-2">Cara pembayaran</div>
                <?php foreach ($label_metode as $kode => $label): ?>
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="radio" name="metode" id="metode_<?= $kode ?>" value="<?= $kode ?>"<?= $metode === $kode ? ' checked' : '' ?>>
                        <label class="form-check-label" for="metode_<?= $kode ?>"><?= $label ?></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="ringkasan">
                <div class="d-flex justify-content-between"><span>Subtotal</span><span id="subtotal">Rp 0</span></div>
                <div class="d-flex justify-content-between"><span>Biaya layanan</span><span>Rp <?= number_format($biaya_layanan, 0, ',', '.') ?></span></div>
                <div class="d-flex justify-content-between align-items-center mt-2 gap-3">
                    <div>
                        <div style="color: #4b5563;">Total</div>
                        <div class="total" id="total">Rp <?= number_format($biaya_layanan, 0, ',', '.') ?></div>
                    </div>
                    <button type="submit" class="btn btn-pesan" id="tombolPesan" disabled>Pesan sekarang</button>
                </div>
            </div>

        </form>

        <?php endif; ?>

    </div>

    <script>
        var BIAYA = <?= (int) $biaya_layanan ?>;
        var MAKS  = <?= (int) $maks_per_menu ?>;
        var kolom = document.querySelectorAll('.stepper input');

        function rupiah(n) { return 'Rp ' + n.toLocaleString('id-ID'); }

        function hitung() {
            var sub = 0;
            kolom.forEach(function (k) {
                var q = parseInt(k.value, 10);
                if (isNaN(q) || q < 0) q = 0;
                if (q > MAKS) q = MAKS;
                sub += q * parseInt(k.dataset.harga, 10);
            });
            document.getElementById('subtotal').textContent = rupiah(sub);
            document.getElementById('total').textContent = rupiah(sub + BIAYA);
            document.getElementById('tombolPesan').disabled = (sub === 0);
        }

        document.querySelectorAll('.stepper button').forEach(function (b) {
            b.addEventListener('click', function () {
                var k = b.parentNode.querySelector('input');
                var q = parseInt(k.value, 10) || 0;
                q += (b.dataset.aksi === 'tambah') ? 1 : -1;
                k.value = Math.max(0, Math.min(MAKS, q));
                hitung();
            });
        });
        kolom.forEach(function (k) { k.addEventListener('input', hitung); });
        hitung();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
