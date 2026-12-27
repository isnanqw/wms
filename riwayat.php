<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
// Harus di baris paling atas, sebelum ada tampilan HTML apa pun.
include 'cek_login.php';

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// Pesan sukses dari pesan.php (tampil satu kali)
$pesan = $_SESSION['pesan'] ?? "";
$tipe  = ($_SESSION['tipe'] ?? '') === 'success' ? 'success' : 'danger';
unset($_SESSION['pesan'], $_SESSION['tipe']);

// Penjual melihat SEMUA transaksi. Pembeli hanya melihat pesanannya sendiri.
$penjual = (($_SESSION['peran'] ?? 'pembeli') === 'penjual');
$id_user = (int) $_SESSION['user_id'];

// ----------------------------------------------------------
// MENGAMBIL RIWAYAT PESANAN
// JOIN = menyambungkan dengan tabel users supaya yang tampil nama pembeli, bukan hanya ID.
// Untuk pembeli ditambahkan syarat WHERE id_user = ? (diisi aman oleh bind_param).
// LIMIT 300 = hanya 300 transaksi terbaru, supaya halaman tetap ringan.
// ----------------------------------------------------------
$syarat = $penjual ? "" : "WHERE p.id_user = ?";

$stmt = mysqli_prepare($koneksi, "
    SELECT p.id_pesanan, p.no_antrean, p.total, p.metode_bayar, p.status_bayar, p.status, p.created_at, u.nama
    FROM pesanan p
    JOIN users u ON u.id_user = p.id_user
    $syarat
    ORDER BY p.created_at DESC, p.id_pesanan DESC
    LIMIT 300");
if (!$penjual) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
}
mysqli_stmt_execute($stmt);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Isi tiap pesanan (menu yang dipesan), dikelompokkan per pesanan
$stmt = mysqli_prepare($koneksi, "
    SELECT d.id_pesanan, d.nama_menu, d.jumlah
    FROM detail_pesanan d
    JOIN pesanan p ON p.id_pesanan = d.id_pesanan
    $syarat
    ORDER BY d.id_detail");
if (!$penjual) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
}
mysqli_stmt_execute($stmt);
$item_per_pesanan = [];
foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC) as $i) {
    $item_per_pesanan[$i['id_pesanan']][] = $i['jumlah'] . '× ' . $i['nama_menu'];
}

// Label dan warna status. Tulisan DAN warna, supaya jelas juga untuk orang yang sulit membedakan warna.
$label_status = [
    'menunggu'  => ['Menunggu',      'text-bg-warning'],
    'disiapkan' => ['Disiapkan',     'text-bg-info'],
    'siap'      => ['Siap diambil',  'text-bg-success'],
    'selesai'   => ['Selesai',       'text-bg-secondary'],
];
$label_metode = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'ewallet' => 'E-wallet'];

// Jumlah kolom tabel (penjual punya kolom tambahan "Pembeli"), dipakai untuk colspan
$jumlah_kolom = $penjual ? 8 : 7;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title><?= $penjual ? 'Riwayat Transaksi' : 'Pesanan Saya' ?> - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font, ukuran tabel, dan variabel warna diatur di navbar.php. */

        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        /* Kotak pembungkus tabel: putih dengan garis oranye tebal di atas */
        .kotak-tabel {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }

        /* Header tabel: hijau gelap dengan teks putih */
        .kotak-tabel thead th {
            background-color: var(--warna-gelap);
            color: white;
            border-color: var(--warna-gelap);
        }

        /* Baris yang disorot kursor diberi latar krem muda */
        .kotak-tabel tbody tr:hover > * { background-color: #fdebd9; }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">

        <h1 class="judul-halaman mb-4"><?= $penjual ? 'Riwayat Transaksi' : 'Pesanan Saya' ?></h1>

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
                            <th>Tanggal</th>
                            <th>Antrean</th>
                            <?php if ($penjual): ?><th>Pembeli</th><?php endif; ?>
                            <th>Isi Pesanan</th>
                            <th>Bayar</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php $no = 1; ?>

                    <!-- Perulangan: satu baris tabel untuk setiap pesanan -->
                    <?php foreach ($daftar as $p): ?>

                        <tr>
                            <td><?= $no++; ?></td>

                            <!-- Tanggal diubah dari format database menjadi format Indonesia (11-10-2026 14.30) -->
                            <td><?= date('d-m-Y H.i', strtotime($p['created_at'])); ?></td>

                            <td class="fw-bold"><?= htmlspecialchars($p['no_antrean']); ?></td>

                            <?php if ($penjual): ?>
                                <td><?= htmlspecialchars($p['nama']); ?></td>
                            <?php endif; ?>

                            <td><?= htmlspecialchars(implode(', ', $item_per_pesanan[$p['id_pesanan']] ?? [])); ?></td>

                            <td>
                                <?= $label_metode[$p['metode_bayar']] ?? ''; ?>
                                <?php if ($p['status_bayar'] === 'lunas'): ?>
                                    <span class="badge text-bg-success">Lunas</span>
                                <?php else: ?>
                                    <span class="badge text-bg-warning">Belum</span>
                                <?php endif; ?>
                            </td>

                            <td class="fw-bold">Rp <?= number_format($p['total'], 0, ',', '.'); ?></td>

                            <td>
                                <?php $st = $label_status[$p['status']] ?? [$p['status'], 'text-bg-secondary']; ?>
                                <span class="badge <?= $st[1] ?>"><?= htmlspecialchars($st[0]); ?></span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <!-- Kalau belum ada pesanan sama sekali, tampilkan pesan satu baris penuh. -->
                    <?php if (!$daftar): ?>
                        <tr>
                            <td colspan="<?= $jumlah_kolom ?>" class="text-center py-4" style="color: #4b5563;">
                                Belum ada pesanan.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
