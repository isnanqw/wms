<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
// Harus di baris paling atas, sebelum ada tampilan HTML apa pun.
include 'cek_login.php';

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// ----------------------------------------------------------
// PESAN SUKSES / GAGAL
// Pesan disimpan di session supaya tidak terkirim ulang saat halaman di-refresh.
// Setelah dibaca, pesan langsung dihapus (unset) sehingga hanya tampil satu kali.
// ----------------------------------------------------------
$pesan = $_SESSION['pesan'] ?? "";
$tipe  = $_SESSION['tipe'] ?? "";
unset($_SESSION['pesan'], $_SESSION['tipe']);

// Jenis kotak pesan hanya boleh "success" (hijau) atau "danger" (merah).
// Nilai lain otomatis dianggap "danger" demi keamanan.
if (!in_array($tipe, ['success', 'danger'], true)) {
    $tipe = 'danger';
}

// ----------------------------------------------------------
// PROSES SIMPAN
// Jalan hanya ketika form dikirim (method POST).
// ----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // (int) memastikan nilainya angka bulat
    $id_barang = (int) $_POST['id_barang'];
    $jumlah    = (int) $_POST['jumlah'];
    $tanggal   = $_POST['tanggal'];

    // Validasi: barang harus dipilih, jumlah harus lebih dari 0, tanggal tidak boleh kosong
    if ($id_barang <= 0 || $jumlah <= 0 || $tanggal === '') {
        $_SESSION['pesan'] = "Data tidak valid. Jumlah harus lebih dari 0.";
        $_SESSION['tipe']  = "danger";
    } else {

        // TRANSAKSI: dua langkah di bawah harus berhasil KEDUANYA, atau batal KEDUANYA.
        // Tujuannya agar data tidak setengah-setengah (misalnya stok berkurang
        // tapi riwayat tidak tercatat).
        mysqli_begin_transaction($koneksi);
        try {

            // Langkah 1: kurangi stok, TAPI hanya kalau stok cukup (stok >= jumlah).
            // Pengecekan "AND stok >= ?" dilakukan di dalam query itu sendiri, jadi stok
            // tidak pernah bisa menjadi minus, bahkan kalau dua orang menyimpan bersamaan.
            // Kode "iii" = tiga angka: jumlah, id_barang, jumlah.
            $stmt = mysqli_prepare($koneksi, "UPDATE barang SET stok = stok - ? WHERE id_barang = ? AND stok >= ?");
            mysqli_stmt_bind_param($stmt, "iii", $jumlah, $id_barang, $jumlah);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Gagal mengurangi stok");
            }

            // Kalau tidak ada baris yang berubah, artinya stok tidak cukup
            // (atau barang dengan ID itu tidak ditemukan). Batalkan semuanya.
            if (mysqli_stmt_affected_rows($stmt) < 1) {
                mysqli_rollback($koneksi);
                $_SESSION['pesan'] = "Stok tidak cukup. Barang keluar dibatalkan.";
                $_SESSION['tipe']  = "danger";
            } else {

                // Langkah 2: catat di tabel barang_keluar (untuk halaman Riwayat).
                // Kode "iis" = i (angka) untuk id_barang, i (angka) untuk jumlah, s (teks) untuk tanggal.
                $stmt = mysqli_prepare($koneksi, "INSERT INTO barang_keluar (id_barang, jumlah, tanggal) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iis", $id_barang, $jumlah, $tanggal);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Gagal mencatat barang keluar");
                }

                // Semua langkah berhasil: simpan permanen
                mysqli_commit($koneksi);
                $_SESSION['pesan'] = "Barang keluar berhasil dicatat. Stok berkurang $jumlah.";
                $_SESSION['tipe']  = "success";
            }

        } catch (Throwable $e) {
            // Ada langkah yang gagal: batalkan semua perubahan
            mysqli_rollback($koneksi);
            $_SESSION['pesan'] = "Gagal menyimpan transaksi.";
            $_SESSION['tipe']  = "danger";
        }
    }

    // Pindah ke halaman ini lagi (Post/Redirect/Get). Dengan begitu, kalau user
    // menekan refresh, form tidak terkirim dua kali dan stok tidak berkurang dobel.
    header("Location: barang_keluar.php");
    exit;
}

// Daftar barang untuk pilihan dropdown, diurutkan sesuai abjad
$daftar = mysqli_query($koneksi, "SELECT id_barang, nama_barang, stok, satuan FROM barang ORDER BY nama_barang");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Agar huruf dan simbol tampil benar -->
    <meta charset="UTF-8">

    <!-- Agar tampilan menyesuaikan layar HP / laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul di tab browser -->
    <title>Barang Keluar - WMS</title>

    <!-- Ikon kecil di tab browser -->
    <link rel="icon" href="gudang.png">

    <!-- Bootstrap CSS dari internet (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font Arial, ukuran kolom input, dan variabel warna diatur di navbar.php.
           Di bawah ini hanya gaya khusus halaman ini. */

        /* Merah khusus Barang Keluar. Sama dengan label "Barang Keluar" di halaman Riwayat,
           jadi merah selalu berarti barang pergi (hijau di halaman Barang Masuk).
           Merah tua dipilih agar teks putih di atasnya tetap kontras. */
        :root {
            --warna-keluar: #b91c1c;
        }

        /* Lebar halaman dibatasi supaya form nyaman dibaca */
        .halaman-sempit {
            max-width: 640px;
        }

        /* Judul halaman: ungu gelap, tebal */
        .judul-halaman {
            color: var(--warna-gelap);
            font-weight: 800;
        }

        /* Kotak form: putih dengan garis merah tebal di atas */
        .kotak-form {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-keluar);
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 4px 14px rgba(26, 16, 51, 0.08);
        }

        /* Saat kolom diklik: garis merah supaya jelas kolom mana yang aktif */
        .kotak-form .form-control:focus,
        .kotak-form .form-select:focus {
            border-color: var(--warna-keluar);
            box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.2);
        }

        /* Tombol Simpan: merah, bulat, lebar penuh */
        .btn-keluar {
            background-color: var(--warna-keluar);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 32px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-keluar:hover {
            background-color: #991b1b;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(185, 28, 28, 0.4);
        }
    </style>
</head>
<body>

    <!-- Memanggil navbar bersama dari navbar.php -->
    <?php include 'navbar.php'; ?>

    <!-- container = konten di tengah. halaman-sempit = lebar dibatasi 640px -->
    <div class="container halaman-sempit mt-4 mb-5">

        <h1 class="judul-halaman mb-4">Barang Keluar</h1>

        <!-- Kotak pesan sukses / gagal. Tampil hanya kalau ada pesan.
             Jenis kotaknya (hijau atau merah) mengikuti nilai di variabel tipe.
             htmlspecialchars() mengamankan teks dari kode HTML berbahaya. -->
        <?php if ($pesan): ?>
            <div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <!-- Form. method POST = data dikirim tersembunyi ke halaman ini sendiri -->
        <form method="POST" class="kotak-form">

            <!-- Pilihan barang.
                 name="id_barang" dibaca PHP lewat $_POST['id_barang'].
                 Setiap pilihan membawa ID barang, tapi yang tampil nama barang beserta stok saat ini,
                 jadi user bisa melihat stok yang tersedia sebelum memasukkan jumlah. -->
            <div class="mb-3">
                <label class="form-label" for="id_barang">Barang</label>
                <select id="id_barang" name="id_barang" class="form-select" required>
                    <option value="">-- Pilih barang --</option>

                    <!-- Perulangan: satu pilihan untuk setiap barang di database -->
                    <?php while ($b = mysqli_fetch_assoc($daftar)): ?>
                        <option value="<?= (int) $b['id_barang'] ?>">
                            <?= htmlspecialchars($b['nama_barang']) ?> (stok: <?= (int) $b['stok'] ?> <?= htmlspecialchars($b['satuan']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Jumlah barang yang keluar. min="1" = tidak boleh 0 atau minus.
                 Kalau jumlah melebihi stok, PHP menolak dan menampilkan pesan merah. -->
            <div class="mb-3">
                <label class="form-label" for="jumlah">Jumlah keluar</label>
                <input type="number" id="jumlah" name="jumlah" class="form-control" min="1" required>
            </div>

            <!-- Tanggal. Otomatis terisi tanggal hari ini lewat fungsi date() milik PHP -->
            <div class="mb-4">
                <label class="form-label" for="tanggal">Tanggal</label>
                <input type="date" id="tanggal" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <!-- Tombol kirim. w-100 = lebar penuh -->
            <button type="submit" class="btn btn-keluar w-100">Simpan</button>
        </form>
    </div>

    <!-- JavaScript Bootstrap, ditaruh di bawah agar halaman tampil lebih dulu.
         Dipakai agar tombol hamburger di navbar bisa dibuka-tutup di HP -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
