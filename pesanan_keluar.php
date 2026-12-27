<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
include 'cek_login.php';

// Halaman ini khusus penjual.
if (($_SESSION['peran'] ?? '') !== 'penjual') {
    header("Location: menu.php");
    exit;
}

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// Fungsi kecil untuk menjalankan query aman (prepared statement). Hasilnya berupa array.
function ambil_semua($koneksi, $sql, $tipe, ...$param) {
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

// Memastikan tanggal dari alamat halaman benar-benar berbentuk YYYY-MM-DD.
// Kalau salah atau kosong, dipakai tanggal cadangan (hari ini).
function tanggal_valid($teks, $cadangan) {
    $d = DateTime::createFromFormat('Y-m-d', $teks);
    return ($d && $d->format('Y-m-d') === $teks) ? $teks : $cadangan;
}

// ----------------------------------------------------------
// FILTER TANGGAL
// Dikirim lewat alamat halaman (method GET): pesanan_keluar.php?dari=...&sampai=...
// Kalau belum dipilih, otomatis menampilkan hari ini.
// ----------------------------------------------------------
$hari_ini = date('Y-m-d');
$dari     = tanggal_valid($_GET['dari'] ?? '', $hari_ini);
$sampai   = tanggal_valid($_GET['sampai'] ?? '', $hari_ini);

// Kalau tanggal terbalik (dari lebih besar dari sampai), tukar saja
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

// ----------------------------------------------------------
// DATA
// "Pesanan keluar" = pesanan yang sudah selesai (sudah diambil pembeli).
// Waktu selesai diambil dari kolom updated_at (terisi otomatis saat status jadi selesai).
// ----------------------------------------------------------

// Ringkasan: jumlah pesanan dan total uang yang masuk
$ringkas = ambil_semua($koneksi, "
    SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS pendapatan
    FROM pesanan
    WHERE status = 'selesai' AND DATE(updated_at) BETWEEN ? AND ?", "ss", $dari, $sampai)[0];

// Daftar pesanan, yang terbaru di atas. LIMIT 200 supaya halaman tetap ringan.
$daftar = ambil_semua($koneksi, "
    SELECT p.id_pesanan, p.no_antrean, p.total, p.metode_bayar, p.updated_at, u.nama
    FROM pesanan p
    JOIN users u ON u.id_user = p.id_user
    WHERE p.status = 'selesai' AND DATE(p.updated_at) BETWEEN ? AND ?
    ORDER BY p.updated_at DESC, p.id_pesanan DESC
    LIMIT 200", "ss", $dari, $sampai);

// Isi tiap pesanan, dikelompokkan per pesanan
$item_per_pesanan = [];
$item = ambil_semua($koneksi, "
    SELECT d.id_pesanan, d.nama_menu, d.jumlah
    FROM detail_pesanan d
    JOIN pesanan p ON p.id_pesanan = d.id_pesanan
    WHERE p.status = 'selesai' AND DATE(p.updated_at) BETWEEN ? AND ?
    ORDER BY d.id_detail", "ss", $dari, $sampai);
foreach ($item as $i) {
    $item_per_pesanan[$i['id_pesanan']][] = $i['jumlah'] . '× ' . $i['nama_menu'];
}

$label_metode = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'ewallet' => 'E-wallet'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Pesanan Keluar - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font, ukuran tabel, dan variabel warna diatur di navbar.php. */

        /* Merah khusus "keluar", sama seperti di halaman barang keluar sebelumnya */
        :root {
            --warna-keluar: #b91c1c;
        }

        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        /* Dua kotak ringkasan: jumlah pesanan dan pendapatan */
        .kotak-ringkas {
            background: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-keluar);
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }
        .kotak-ringkas .angka { font-size: 1.7rem; font-weight: 800; color: var(--warna-gelap); }

        /* Form filter tanggal */
        .kotak-filter {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 20px;
        }
        .kotak-filter .form-control:focus {
            border-color: var(--warna-keluar);
            box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.2);
        }

        /* Tombol Tampilkan: merah, bulat */
        .btn-keluar {
            background-color: var(--warna-keluar);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 28px;
            min-height: 44px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-keluar:hover {
            background-color: #991b1b;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(185, 28, 28, 0.4);
        }

        /* Kotak pembungkus tabel */
        .kotak-tabel {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-keluar);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }
        .kotak-tabel thead th {
            background-color: var(--warna-gelap);
            color: white;
            border-color: var(--warna-gelap);
        }
        .kotak-tabel tbody tr:hover > * { background-color: #fdebd9; }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">

        <h1 class="judul-halaman mb-1">Pesanan Keluar</h1>
        <p class="mb-4" style="color: #4b5563;">
            Pesanan yang sudah selesai dan diambil pembeli. Yang masih berjalan ada di
            <a href="pesanan_masuk.php">Pesanan Masuk</a>.
        </p>

        <!-- Filter tanggal. method GET = tanggal ikut tampil di alamat halaman,
             jadi hasilnya bisa di-bookmark atau dikirim ke orang lain. -->
        <form method="GET" class="kotak-filter mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-4">
                    <label class="form-label" for="dari">Dari tanggal</label>
                    <input type="date" id="dari" name="dari" class="form-control" value="<?= htmlspecialchars($dari) ?>" required>
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label" for="sampai">Sampai tanggal</label>
                    <input type="date" id="sampai" name="sampai" class="form-control" value="<?= htmlspecialchars($sampai) ?>" required>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2 align-items-center">
                    <button type="submit" class="btn btn-keluar">Tampilkan</button>
                    <a href="pesanan_keluar.php" class="btn btn-link">Hari ini</a>
                </div>
            </div>
        </form>

        <!-- Ringkasan untuk rentang tanggal yang dipilih -->
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="kotak-ringkas">
                    <div style="color: #4b5563;">Pesanan selesai</div>
                    <div class="angka"><?= (int) $ringkas['jumlah'] ?></div>
                </div>
            </div>
            <div class="col-6">
                <div class="kotak-ringkas">
                    <div style="color: #4b5563;">Uang masuk</div>
                    <div class="angka">Rp <?= number_format($ringkas['pendapatan'], 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="kotak-tabel">
            <div class="table-responsive">

                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Antrean</th>
                            <th>Pembeli</th>
                            <th>Isi pesanan</th>
                            <th>Bayar</th>
                            <th>Total</th>
                            <th>Selesai pada</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($daftar as $p): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($p['no_antrean']) ?></td>
                            <td><?= htmlspecialchars($p['nama']) ?></td>
                            <td><?= htmlspecialchars(implode(', ', $item_per_pesanan[$p['id_pesanan']] ?? [])) ?></td>
                            <td><?= $label_metode[$p['metode_bayar']] ?? '' ?></td>
                            <td class="fw-bold">Rp <?= number_format($p['total'], 0, ',', '.') ?></td>
                            <td><?= date('d/m/Y H.i', strtotime($p['updated_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <!-- Kalau tidak ada pesanan di rentang tanggal itu. colspan="6" = selebar 6 kolom. -->
                    <?php if (!$daftar): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4" style="color: #4b5563;">
                                Tidak ada pesanan selesai pada tanggal ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>

            </div>

            <?php if ((int) $ringkas['jumlah'] > count($daftar)): ?>
                <p class="mt-3 mb-0" style="color: #4b5563;">
                    Menampilkan <?= count($daftar) ?> pesanan terbaru dari <?= (int) $ringkas['jumlah'] ?>. Persempit rentang tanggal untuk melihat sisanya.
                </p>
            <?php endif; ?>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
