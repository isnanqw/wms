<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
include 'cek_login.php';

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

$id_user = (int) $_SESSION['user_id'];
$penjual = (($_SESSION['peran'] ?? 'pembeli') === 'penjual');

// Ambil 100 notifikasi terbaru milik user ini
$stmt = mysqli_prepare($koneksi, "
    SELECT id_notifikasi, pesan, sudah_dibaca, created_at
    FROM notifikasi
    WHERE id_user = ?
    ORDER BY created_at DESC, id_notifikasi DESC
    LIMIT 100");
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$jumlah_baru = 0;
foreach ($daftar as $n) {
    if (!$n['sudah_dibaca']) {
        $jumlah_baru++;
    }
}

// Setelah daftar diambil (supaya yang baru masih bisa ditandai "Baru"),
// semua notifikasi dianggap sudah dibaca. Ini dilakukan SEBELUM navbar dimuat,
// jadi angka di menu Notifikasi langsung hilang.
if ($jumlah_baru > 0) {
    $stmt = mysqli_prepare($koneksi, "UPDATE notifikasi SET sudah_dibaca = 1 WHERE id_user = ? AND sudah_dibaca = 0");
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
}

// Tujuan tombol "Lihat pesanan"
$tujuan = $penjual ? 'pesanan_masuk.php' : 'riwayat.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Notifikasi - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font dan variabel warna diatur di navbar.php. */
        .halaman-sedang { max-width: 760px; }
        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        .kartu-notif {
            background: white;
            border: 1px solid #e5e7eb;
            border-left: 5px solid #d1d5db;
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 10px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.06);
        }
        .kartu-notif.baru { border-left-color: var(--warna-aksen); background: #fffbeb; }
        .kartu-notif .waktu { color: #4b5563; font-size: 0.9rem; }

        .btn-wms {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 28px;
            font-weight: 600;
        }
        .btn-wms:hover { color: white; box-shadow: 0 8px 18px rgba(194, 65, 12, 0.4); }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container halaman-sedang mt-4 mb-5">

        <h1 class="judul-halaman mb-1">Notifikasi</h1>
        <p class="mb-4" style="color: #4b5563;">
            <?= $jumlah_baru > 0 ? $jumlah_baru . ' notifikasi baru.' : 'Tidak ada notifikasi baru.' ?>
        </p>

        <?php foreach ($daftar as $n): ?>
            <div class="kartu-notif<?= $n['sudah_dibaca'] ? '' : ' baru' ?>">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="fw-bold"><?= htmlspecialchars($n['pesan']) ?></div>
                    <?php if (!$n['sudah_dibaca']): ?>
                        <span class="badge text-bg-warning">Baru</span>
                    <?php endif; ?>
                </div>
                <div class="waktu"><?= date('d-m-Y H.i', strtotime($n['created_at'])) ?></div>
            </div>
        <?php endforeach; ?>

        <?php if (!$daftar): ?>
            <p class="text-center py-4" style="color: #4b5563;">Belum ada notifikasi.</p>
        <?php else: ?>
            <a href="<?= $tujuan ?>" class="btn btn-wms mt-2"><?= $penjual ? 'Buka pesanan masuk' : 'Lihat pesanan saya' ?></a>
        <?php endif; ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
