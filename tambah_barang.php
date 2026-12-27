<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
include 'cek_login.php';

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// ----------------------------------------------------------
// VARIABEL AWAL
// ----------------------------------------------------------
$nama_barang = "";
$kategory    = "";
$stok        = "";
$satuan      = "";
$error       = "";

// ----------------------------------------------------------
// PROSES SIMPAN
// ----------------------------------------------------------
if (isset($_POST['simpan'])) {

    // Bersihkan spasi berlebih di awal, akhir, dan tengah nama barang
    $nama_barang = preg_replace('/\s+/', ' ', trim($_POST['nama_barang']));
    $kategory    = preg_replace('/\s+/', ' ', trim($_POST['kategory']));
    $stok        = (int) $_POST['stok'];
    $satuan      = preg_replace('/\s+/', ' ', trim($_POST['satuan']));

    // 1. Cek apakah ada barang dengan nama mirip (abaikan besar/kecil huruf)
    $cek = mysqli_prepare(
        $koneksi,
        "SELECT id_barang, nama_barang, stok FROM barang WHERE LOWER(TRIM(nama_barang)) = LOWER(?) ORDER BY id_barang ASC LIMIT 1"
    );
    mysqli_stmt_bind_param($cek, "s", $nama_barang);
    mysqli_stmt_execute($cek);
    $barang_terdaftar = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if ($stok <= 0) {
        $error = "Stok yang ditambahkan harus lebih dari 0.";
    } elseif ($barang_terdaftar) {
        // Barang sudah ada di database. Bandingkan besar-kecil hurufnya (case-sensitive)
        $nama_asli = trim($barang_terdaftar['nama_barang']);

        if ($nama_barang === $nama_asli) {
            // PENULISAN PERSIS SAMA (misal "Lem" === "Lem") -> TAMBAHKAN STOKNYA SAJA
            $id_lama    = $barang_terdaftar['id_barang'];
            $stok_total = $barang_terdaftar['stok'] + $stok;

            $stmt_update = mysqli_prepare($koneksi, "UPDATE barang SET stok = ? WHERE id_barang = ?");
            mysqli_stmt_bind_param($stmt_update, "ii", $stok_total, $id_lama);

            if (mysqli_stmt_execute($stmt_update)) {
                $_SESSION['pesan'] = "Stok barang \"$nama_asli\" berhasil ditambahkan (+$stok) menjadi $stok_total.";
                $_SESSION['tipe']  = "success";
                header("Location: barang.php");
                exit;
            } else {
                $error = "Gagal memperbarui stok barang. Silakan coba lagi.";
            }
        } else {
            // PENULISAN BEDA HURUF BESAR/KECIL (misal "lem" vs "Lem") -> TOLAK
            $error = "Barang sudah terdaftar dengan penulisan \"$nama_asli\". Untuk menambah stoknya, tulis persis \"$nama_asli\" (perhatikan huruf besar/kecil).";
        }
    } else {
        // BARANG BENAR-BENAR BARU -> BUAT DATA BARU
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO barang (nama_barang, kategory, stok, satuan) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "ssis", $nama_barang, $kategory, $stok, $satuan);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['pesan'] = "Barang baru \"$nama_barang\" berhasil ditambahkan.";
            $_SESSION['tipe']  = "success";
            header("Location: barang.php");
            exit;
        } else {
            $error = "Data gagal ditambahkan. Silakan coba lagi.";
        }
    }
}

// ----------------------------------------------------------
// DAFTAR KATEGORI & NAMA BARANG YANG SUDAH ADA (UNTUK SARAN KETIK)
// ----------------------------------------------------------
$query_kategori = mysqli_query($koneksi, "SELECT DISTINCT kategory FROM barang ORDER BY kategory ASC");
$query_nama     = mysqli_query($koneksi, "SELECT DISTINCT nama_barang FROM barang ORDER BY nama_barang ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - WMS</title>
    <link rel="icon" href="gudang.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        .judul-halaman {
            color: var(--warna-gelap);
            font-weight: 800;
        }

        .kotak-form {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 4px 14px rgba(26, 16, 51, 0.08);
        }

        .kotak-form .form-control:focus {
            border-color: var(--warna-utama);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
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
        .btn-wms:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(124, 58, 237, 0.4);
        }

        .btn-wms-garis {
            background-color: white;
            border: 2px solid var(--warna-utama);
            color: var(--warna-utama);
            border-radius: 50px;
            padding: 10px 32px;
            font-weight: 600;
            transition: background-color 0.2s, color 0.2s;
        }
        .btn-wms-garis:hover {
            background-color: var(--warna-utama);
            color: white;
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">
        <div class="row">
            <div class="col-lg-8">

                <h1 class="judul-halaman mb-4">Tambah Barang</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="kotak-form">

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label" for="nama_barang">Nama Barang</label>
                            <input type="text"
                                id="nama_barang"
                                name="nama_barang"
                                class="form-control"
                                list="daftar-nama-barang"
                                value="<?= htmlspecialchars($nama_barang); ?>"
                                required
                                autofocus>
                            <div class="form-text">Jika menambah stok barang lama, penulisan huruf besar/kecil harus persis sama dengan yang terdaftar.</div>

                            <!-- Saran otomatis nama barang yang sudah terdaftar -->
                            <datalist id="daftar-nama-barang">
                                <?php if ($query_nama): ?>
                                    <?php while ($n = mysqli_fetch_assoc($query_nama)): ?>
                                        <option value="<?= htmlspecialchars($n['nama_barang']); ?>">
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </datalist>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="kategory">Kategory</label>
                            <input type="text"
                                id="kategory"
                                name="kategory"
                                class="form-control"
                                list="daftar-kategori"
                                value="<?= htmlspecialchars($kategory); ?>"
                                required>

                            <datalist id="daftar-kategori">
                                <?php if ($query_kategori): ?>
                                    <?php while ($k = mysqli_fetch_assoc($query_kategori)): ?>
                                        <option value="<?= htmlspecialchars($k['kategory']); ?>">
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </datalist>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stok">Stok</label>
                            <input type="number"
                                id="stok"
                                name="stok"
                                class="form-control"
                                min="1"
                                value="<?= htmlspecialchars($stok); ?>"
                                required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="satuan">Satuan</label>
                            <input type="text"
                                id="satuan"
                                name="satuan"
                                class="form-control"
                                placeholder="contoh: pcs, botol, kaleng"
                                value="<?= htmlspecialchars($satuan); ?>"
                                required>
                        </div>

                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" name="simpan" class="btn btn-wms">Simpan</button>
                            <a href="barang.php" class="btn btn-wms-garis">Kembali</a>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>