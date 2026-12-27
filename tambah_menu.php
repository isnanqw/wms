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
// VARIABEL AWAL
// ----------------------------------------------------------
$nama_menu   = "";
$id_kategori = 0;
$harga       = "";
$ikon        = "";
$tersedia    = 1;
$error       = "";

// Daftar kategori untuk pilihan dropdown (Makanan, Minuman, Camilan)
$kategori = mysqli_fetch_all(
    mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori ASC"),
    MYSQLI_ASSOC
);

// ----------------------------------------------------------
// PROSES SIMPAN
// ----------------------------------------------------------
if (isset($_POST['simpan'])) {

    // Bersihkan spasi berlebih di awal, akhir, dan tengah nama menu
    $nama_menu   = preg_replace('/\s+/', ' ', trim($_POST['nama_menu'] ?? ''));
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $harga       = (int) ($_POST['harga'] ?? 0);
    $tersedia    = isset($_POST['tersedia']) ? 1 : 0;

    // Ikon (emoji) dibatasi 8 karakter. Kalau dikosongkan, dipakai ikon piring.
    $ikon = mb_substr(trim($_POST['ikon'] ?? ''), 0, 8, 'UTF-8');
    $ikon_simpan = ($ikon === '') ? '🍽️' : $ikon;

    // Kategori yang dikirim harus benar-benar ada di tabel kategori
    $kategori_valid = false;
    foreach ($kategori as $k) {
        if ((int) $k['id_kategori'] === $id_kategori) {
            $kategori_valid = true;
        }
    }

    // Cek nama ganda: apakah menu dengan nama ini sudah ada? (abaikan besar/kecil huruf)
    $cek = mysqli_prepare($koneksi, "SELECT id_menu FROM menu WHERE LOWER(TRIM(nama_menu)) = LOWER(?) LIMIT 1");
    mysqli_stmt_bind_param($cek, "s", $nama_menu);
    mysqli_stmt_execute($cek);
    $sudah_ada = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if ($nama_menu === '' || mb_strlen($nama_menu, 'UTF-8') > 100) {
        $error = "Nama menu wajib diisi dan maksimal 100 huruf.";
    } elseif (!$kategori_valid) {
        $error = "Pilih kategori terlebih dahulu.";
    } elseif ($harga <= 0 || $harga > 1000000) {
        $error = "Harga harus antara Rp 1 dan Rp 1.000.000.";
    } elseif ($sudah_ada) {
        $error = "Menu \"" . $nama_menu . "\" sudah ada. Untuk mengubahnya, gunakan tombol Edit di daftar menu.";
    } else {
        try {
            // Kode "isisi" = i (kategori), s (nama), i (harga), s (ikon), i (tersedia)
            $stmt = mysqli_prepare($koneksi, "INSERT INTO menu (id_kategori, nama_menu, harga, ikon, tersedia) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isisi", $id_kategori, $nama_menu, $harga, $ikon_simpan, $tersedia);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['pesan'] = "Menu \"$nama_menu\" berhasil ditambahkan.";
                $_SESSION['tipe']  = "success";
                header("Location: kelola_menu.php");
                exit;
            }
            $error = "Data gagal ditambahkan. Silakan coba lagi.";
        } catch (Throwable $e) {
            $error = "Data gagal ditambahkan. Silakan coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Menu - My-Kantin</title>
    <link rel="icon" href="kampus-pagi.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font, ukuran kolom input, dan variabel warna diatur di navbar.php. */
        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        .kotak-form {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }
        .kotak-form .form-control:focus,
        .kotak-form .form-select:focus {
            border-color: var(--warna-utama);
            box-shadow: 0 0 0 3px rgba(194, 65, 12, 0.2);
        }

        .btn-wms {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 32px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-wms:hover { color: white; transform: translateY(-2px); box-shadow: 0 8px 18px rgba(194, 65, 12, 0.4); }

        .btn-wms-garis {
            background-color: white;
            border: 2px solid var(--warna-utama);
            color: var(--warna-utama);
            border-radius: 50px;
            padding: 10px 32px;
            font-weight: 600;
            transition: background-color 0.2s, color 0.2s;
        }
        .btn-wms-garis:hover { background-color: var(--warna-utama); color: white; }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">
        <div class="row">
            <div class="col-lg-8">

                <h1 class="judul-halaman mb-4">Tambah Menu</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="kotak-form">

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label" for="nama_menu">Nama Menu</label>
                            <input type="text" id="nama_menu" name="nama_menu" class="form-control"
                                   maxlength="100" value="<?= htmlspecialchars($nama_menu); ?>" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="id_kategori">Kategori</label>
                            <select id="id_kategori" name="id_kategori" class="form-select" required>
                                <option value="">-- Pilih kategori --</option>
                                <?php foreach ($kategori as $k): ?>
                                    <option value="<?= (int) $k['id_kategori'] ?>"<?= (int) $k['id_kategori'] === $id_kategori ? ' selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kategori']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="harga">Harga (Rp)</label>
                            <input type="number" id="harga" name="harga" class="form-control"
                                   min="100" step="100" inputmode="numeric" value="<?= $harga ? (int) $harga : '' ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="ikon">Ikon (emoji)</label>
                            <input type="text" id="ikon" name="ikon" class="form-control" maxlength="8"
                                   placeholder="contoh: 🍛" value="<?= htmlspecialchars($ikon); ?>">
                            <div class="form-text">Boleh dikosongkan. Nanti bisa diganti foto makanan.</div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="tersedia" name="tersedia" value="1"<?= $tersedia ? ' checked' : '' ?>>
                            <label class="form-check-label" for="tersedia">Tampilkan di daftar pesan (tersedia)</label>
                        </div>

                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" name="simpan" class="btn btn-wms">Simpan</button>
                            <a href="kelola_menu.php" class="btn btn-wms-garis">Kembali</a>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
