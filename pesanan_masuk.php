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

// ----------------------------------------------------------
// PESAN SUKSES / GAGAL (disimpan di session, tampil satu kali)
// ----------------------------------------------------------
$pesan = $_SESSION['pesan'] ?? "";
$tipe  = $_SESSION['tipe'] ?? "";
unset($_SESSION['pesan'], $_SESSION['tipe']);

if (!in_array($tipe, ['success', 'danger'], true)) {
    $tipe = 'danger';
}

// Urutan proses satu pesanan: menunggu -> disiapkan -> siap -> selesai.
// Status tujuan SELALU dihitung di sini (server), bukan diambil dari form,
// supaya tidak bisa dipalsukan.
$status_berikut = ['menunggu' => 'disiapkan', 'disiapkan' => 'siap', 'siap' => 'selesai'];

// Kalimat notifikasi untuk pembeli di setiap tahap
$teks_notif = [
    'disiapkan' => 'sedang disiapkan.',
    'siap'      => 'siap diambil. Silakan ambil di kantin.',
    'selesai'   => 'selesai. Terima kasih sudah memesan!',
];

// ----------------------------------------------------------
// PROSES UBAH STATUS
// Jalan hanya ketika tombol di salah satu pesanan ditekan (method POST).
// ----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_pesanan  = (int) ($_POST['id_pesanan'] ?? 0);
    $status_lama = $_POST['status_lama'] ?? '';

    if ($id_pesanan <= 0 || !isset($status_berikut[$status_lama])) {
        $_SESSION['pesan'] = "Data tidak valid.";
        $_SESSION['tipe']  = "danger";
    } else {

        // TRANSAKSI: ubah status dan kirim notifikasi harus berhasil KEDUANYA, atau batal KEDUANYA.
        mysqli_begin_transaction($koneksi);
        try {

            // Ambil pesanan dan kunci barisnya (FOR UPDATE) supaya tidak bentrok
            // kalau dua orang menekan tombol di saat yang sama.
            $stmt = mysqli_prepare($koneksi, "SELECT status, id_user, no_antrean FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
            mysqli_stmt_execute($stmt);
            $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$pesanan) {
                throw new Exception("tidak_ada");
            }
            // Status di database sudah beda dari yang tampil di layar (sudah diubah orang lain / klik dobel)
            if ($pesanan['status'] !== $status_lama) {
                throw new Exception("berubah");
            }

            $baru = $status_berikut[$status_lama];

            // Langkah 1: ubah status. Kalau selesai, pesanan tunai dianggap sudah dibayar di kasir.
            $stmt = mysqli_prepare($koneksi, "UPDATE pesanan SET status = ?, status_bayar = IF(? = 'selesai', 'lunas', status_bayar) WHERE id_pesanan = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $baru, $baru, $id_pesanan);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("gagal_update");
            }

            // Langkah 2: kirim notifikasi ke pembeli pemilik pesanan
            $kalimat = "Pesanan " . $pesanan['no_antrean'] . " " . $teks_notif[$baru];
            $stmt = mysqli_prepare($koneksi, "INSERT INTO notifikasi (id_user, id_pesanan, pesan) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iis", $pesanan['id_user'], $id_pesanan, $kalimat);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("gagal_notif");
            }

            mysqli_commit($koneksi);
            $_SESSION['pesan'] = "Pesanan " . $pesanan['no_antrean'] . " diperbarui. Pembeli sudah diberi kabar.";
            $_SESSION['tipe']  = "success";

        } catch (Throwable $e) {
            mysqli_rollback($koneksi);
            if ($e->getMessage() === "berubah") {
                $_SESSION['pesan'] = "Status pesanan sudah berubah. Daftar sudah dimuat ulang.";
            } elseif ($e->getMessage() === "tidak_ada") {
                $_SESSION['pesan'] = "Pesanan tidak ditemukan.";
            } else {
                $_SESSION['pesan'] = "Gagal memperbarui status pesanan.";
            }
            $_SESSION['tipe'] = "danger";
        }
    }

    // Post/Redirect/Get: kalau halaman di-refresh, tombol tidak terkirim dua kali
    header("Location: pesanan_masuk.php");
    exit;
}

// ----------------------------------------------------------
// DATA YANG DITAMPILKAN: semua pesanan yang belum selesai, yang paling lama di atas (urutan antrean)
// ----------------------------------------------------------
$q_pesanan = mysqli_query($koneksi, "
    SELECT p.id_pesanan, p.no_antrean, p.total, p.metode_bayar, p.status_bayar, p.status, p.created_at, u.nama
    FROM pesanan p
    JOIN users u ON u.id_user = p.id_user
    WHERE p.status <> 'selesai'
    ORDER BY p.created_at ASC, p.id_pesanan ASC");
if (!$q_pesanan) {
    die("Terjadi kesalahan saat mengambil data pesanan.");
}

// Dikelompokkan per status: $per_status['menunggu'] = [pesanan, pesanan, ...]
$per_status = [];
$total_aktif = 0;
while ($r = mysqli_fetch_assoc($q_pesanan)) {
    $per_status[$r['status']][] = $r;
    $total_aktif++;
}

// Isi pesanan (menu yang dipesan), dikelompokkan per pesanan
$item_per_pesanan = [];
$q_item = mysqli_query($koneksi, "
    SELECT d.id_pesanan, d.nama_menu, d.jumlah
    FROM detail_pesanan d
    JOIN pesanan p ON p.id_pesanan = d.id_pesanan
    WHERE p.status <> 'selesai'
    ORDER BY d.id_detail");
while ($i = mysqli_fetch_assoc($q_item)) {
    $item_per_pesanan[$i['id_pesanan']][] = $i;
}

// Judul kelompok, label tombol, dan label metode bayar
$kelompok     = ['menunggu' => 'Menunggu diproses', 'disiapkan' => 'Sedang disiapkan', 'siap' => 'Siap diambil'];
$label_tombol = ['menunggu' => 'Mulai siapkan', 'disiapkan' => 'Tandai siap diambil', 'siap' => 'Selesaikan'];
$label_metode = ['tunai' => 'Tunai di kasir', 'qris' => 'QRIS', 'ewallet' => 'E-wallet'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Pesanan Masuk - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font, ukuran tombol kecil, dan variabel warna diatur di navbar.php. */

        :root { --warna-siap: #15803d; }   /* hijau = pesanan siap diambil */

        .halaman-sedang { max-width: 760px; }

        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        /* Judul tiap kelompok (Menunggu / Disiapkan / Siap) */
        .judul-kelompok {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--warna-gelap);
            margin: 28px 0 10px;
        }
        .judul-kelompok span { color: #4b5563; font-weight: 400; }

        /* Kartu satu pesanan: garis tebal di kiri, warnanya mengikuti tahap */
        .kartu-pesanan {
            background: white;
            border: 1px solid #e5e7eb;
            border-left: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 12px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }
        .kartu-pesanan.siap { border-left-color: var(--warna-siap); }

        .no-antrean { font-size: 1.35rem; font-weight: 800; color: var(--warna-gelap); }
        .daftar-item { margin: 10px 0; padding: 0; list-style: none; }
        .daftar-item li { padding: 2px 0; }
        .daftar-item b { display: inline-block; min-width: 2.2rem; color: var(--warna-utama); }

        /* Tombol proses: oranye, bulat. Pesanan siap diambil memakai hijau */
        .btn-proses {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 24px;
            min-height: 44px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-proses:hover { color: white; transform: translateY(-2px); box-shadow: 0 8px 18px rgba(194, 65, 12, 0.4); }
        .btn-proses.siap { background-color: var(--warna-siap); }
        .btn-proses.siap:hover { box-shadow: 0 8px 18px rgba(21, 128, 61, 0.4); }

        .kosong { padding: 36px 0; text-align: center; color: #4b5563; }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container halaman-sedang mt-4 mb-5">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h1 class="judul-halaman mb-0">Pesanan Masuk</h1>
            <!-- Muat ulang untuk melihat pesanan baru -->
            <a href="pesanan_masuk.php" class="btn btn-outline-secondary btn-sm">Muat ulang</a>
        </div>
        <p style="color: #4b5563;">
            <?= $total_aktif ?> pesanan sedang berjalan. Tekan tombol di tiap pesanan untuk memajukan tahapnya, pembeli otomatis dapat notifikasi.
        </p>

        <?php if ($pesan): ?>
            <div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <?php if ($total_aktif === 0): ?>
            <div class="kosong">Belum ada pesanan yang perlu diproses.</div>
        <?php endif; ?>

        <!-- Satu kelompok per tahap. Kelompok yang kosong tidak ditampilkan. -->
        <?php foreach ($kelompok as $kode => $judul): ?>
            <?php if (empty($per_status[$kode])) continue; ?>

            <h2 class="judul-kelompok"><?= $judul ?> <span>(<?= count($per_status[$kode]) ?>)</span></h2>

            <?php foreach ($per_status[$kode] as $p): ?>
                <div class="kartu-pesanan <?= $kode === 'siap' ? 'siap' : '' ?>">

                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <div class="no-antrean"><?= htmlspecialchars($p['no_antrean']) ?></div>
                            <div style="color: #4b5563;">
                                <?= htmlspecialchars($p['nama']) ?> &middot; <?= date('H.i', strtotime($p['created_at'])) ?>
                            </div>
                        </div>

                        <!-- Info pembayaran: tulisan DAN warna -->
                        <div class="text-end">
                            <div class="fw-bold">Rp <?= number_format($p['total'], 0, ',', '.') ?></div>
                            <div style="color: #4b5563; font-size: 0.9rem;"><?= $label_metode[$p['metode_bayar']] ?? '' ?></div>
                            <?php if ($p['status_bayar'] === 'lunas'): ?>
                                <span class="badge text-bg-success">Lunas</span>
                            <?php else: ?>
                                <span class="badge text-bg-warning">Belum dibayar</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Menu yang dipesan -->
                    <ul class="daftar-item">
                        <?php foreach ($item_per_pesanan[$p['id_pesanan']] ?? [] as $it): ?>
                            <li><b><?= (int) $it['jumlah'] ?>&times;</b> <?= htmlspecialchars($it['nama_menu']) ?></li>
                        <?php endforeach; ?>
                    </ul>

                    <!-- status_lama dikirim supaya server tahu tahap mana yang sedang dilihat penjual -->
                    <form method="POST">
                        <input type="hidden" name="id_pesanan" value="<?= (int) $p['id_pesanan'] ?>">
                        <input type="hidden" name="status_lama" value="<?= htmlspecialchars($kode) ?>">
                        <button type="submit" class="btn btn-proses <?= $kode === 'siap' ? 'siap' : '' ?>">
                            <?= $label_tombol[$kode] ?>
                        </button>
                    </form>

                </div>
            <?php endforeach; ?>

        <?php endforeach; ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
