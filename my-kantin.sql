-- --------------------------------------------------------
-- Database : my_kantin (Kampus Pelita Bangsa)
-- Server   : MySQL 8.0 (sama dengan warehouse.sql)
-- Isi      : users, kategori, menu, pesanan, detail_pesanan, notifikasi
-- Akun contoh : admin / admin123 (penjual), mahasiswa / 123456 (pembeli)
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!50503 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;

-- Hapus database lama (kalau ada) supaya script ini aman dijalankan berulang kali.
-- PERHATIAN: semua data lama ikut terhapus dan kembali ke data contoh.
DROP DATABASE IF EXISTS `my_kantin`;

CREATE DATABASE IF NOT EXISTS `my_kantin` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */;
USE `my_kantin`;

-- ---------------------------------------------------------
-- Pengguna (login). Password disimpan sebagai hash bcrypt, bukan teks biasa.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id_user`    int NOT NULL AUTO_INCREMENT,
  `username`   varchar(50)  NOT NULL,
  `password`   varchar(255) NOT NULL,
  `nama`       varchar(100) NOT NULL,
  `peran`      enum('pembeli','penjual') NOT NULL DEFAULT 'pembeli',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `users` (`id_user`, `username`, `password`, `nama`, `peran`) VALUES
	(1, 'admin',     '$2y$10$neQvJdsQjkRINrlOSm2aguEZpJNAsWxwg2CTR5qPqH3F4X5cRUVgG', 'Admin Kantin', 'penjual'),
	(2, 'mahasiswa', '$2y$10$1Op5MxiTMlJ1xYyTBeVB2.O3VAypi07kQHqooMonbjjZ59/DsWDHS', 'Mahasiswa',    'pembeli');

-- ---------------------------------------------------------
-- Kategori menu
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kategori` (
  `id_kategori`   int NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(50) NOT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_nama_kategori` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
	(1, 'Makanan'),
	(2, 'Minuman'),
	(3, 'Camilan');

-- ---------------------------------------------------------
-- Menu makanan & minuman
-- ikon = emoji sementara, foto = nama file gambar (nanti, boleh kosong)
-- tersedia = 0 untuk menyembunyikan menu tanpa menghapusnya
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `menu` (
  `id_menu`     int NOT NULL AUTO_INCREMENT,
  `id_kategori` int NOT NULL,
  `nama_menu`   varchar(100) NOT NULL,
  `harga`       int unsigned NOT NULL,
  `ikon`        varchar(16)  DEFAULT NULL,
  `foto`        varchar(255) DEFAULT NULL,
  `tersedia`    tinyint(1) NOT NULL DEFAULT 1,
  `created_at`  timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_menu`),
  KEY `id_kategori` (`id_kategori`),
  CONSTRAINT `menu_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `menu` (`id_menu`, `id_kategori`, `nama_menu`, `harga`, `ikon`) VALUES
	(1,  1, 'Nasi Goreng Spesial', 15000, '🍛'),
	(2,  1, 'Mie Ayam Bakso',      13000, '🍜'),
	(3,  1, 'Ayam Geprek',         14000, '🍗'),
	(4,  1, 'Soto Ayam',           12000, '🍲'),
	(5,  2, 'Es Teh Manis',         4000, '🧋'),
	(6,  2, 'Es Jeruk',             6000, '🍊'),
	(7,  2, 'Kopi Susu',           10000, '☕'),
	(8,  3, 'Pisang Goreng',        8000, '🍌'),
	(9,  3, 'Batagor',             10000, '🥟'),
	(10, 3, 'Gorengan (3 pcs)',     5000, '🍤');

-- ---------------------------------------------------------
-- Pesanan (satu baris per transaksi)
-- status       : urutan yang diproses penjual
-- status_bayar : tunai = 'belum' sampai dibayar di kasir; QRIS / e-wallet = 'lunas'
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pesanan` (
  `id_pesanan`    int NOT NULL AUTO_INCREMENT,
  `no_antrean`    varchar(10) NOT NULL,
  `id_user`       int NOT NULL,
  `subtotal`      int unsigned NOT NULL,
  `biaya_layanan` int unsigned NOT NULL DEFAULT 1000,
  `total`         int unsigned NOT NULL,
  `metode_bayar`  enum('tunai','qris','ewallet') NOT NULL DEFAULT 'tunai',
  `status_bayar`  enum('belum','lunas') NOT NULL DEFAULT 'belum',
  `status`        enum('menunggu','disiapkan','siap','selesai') NOT NULL DEFAULT 'menunggu',
  `created_at`    timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pesanan`),
  UNIQUE KEY `uq_no_antrean` (`no_antrean`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Isi pesanan. nama_menu dan harga disalin saat memesan (snapshot),
-- jadi riwayat tetap benar walau menu nanti diedit harganya atau dihapus.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `detail_pesanan` (
  `id_detail`  int NOT NULL AUTO_INCREMENT,
  `id_pesanan` int NOT NULL,
  `id_menu`    int DEFAULT NULL,
  `nama_menu`  varchar(100) NOT NULL,
  `harga`      int unsigned NOT NULL,
  `jumlah`     int unsigned NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `id_pesanan` (`id_pesanan`),
  KEY `id_menu` (`id_menu`),
  CONSTRAINT `detail_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE,
  CONSTRAINT `detail_ibfk_2` FOREIGN KEY (`id_menu`)    REFERENCES `menu` (`id_menu`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `pesanan` (`id_pesanan`, `no_antrean`, `id_user`, `subtotal`, `biaya_layanan`, `total`, `metode_bayar`, `status_bayar`, `status`, `created_at`) VALUES
	(1, 'A-013', 2, 25000, 1000, 26000, 'tunai', 'lunas', 'selesai', '2026-12-14 09:45:00'),
	(2, 'A-014', 2, 18000, 1000, 19000, 'qris',  'lunas', 'selesai', '2026-12-14 12:10:00');

INSERT INTO `detail_pesanan` (`id_pesanan`, `id_menu`, `nama_menu`, `harga`, `jumlah`) VALUES
	(1, 1, 'Nasi Goreng Spesial', 15000, 1),
	(1, 7, 'Kopi Susu',           10000, 1),
	(2, 3, 'Ayam Geprek',         14000, 1),
	(2, 5, 'Es Teh Manis',         4000, 1);

-- ---------------------------------------------------------
-- Notifikasi. Satu baris per penerima: pesanan baru dikirim ke setiap
-- user penjual, perubahan status dikirim ke pembeli pemilik pesanan.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id_notifikasi` int NOT NULL AUTO_INCREMENT,
  `id_user`       int NOT NULL,
  `id_pesanan`    int DEFAULT NULL,
  `pesan`         varchar(255) NOT NULL,
  `sudah_dibaca`  tinyint(1) NOT NULL DEFAULT 0,
  `created_at`    timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  KEY `id_user` (`id_user`),
  KEY `id_pesanan` (`id_pesanan`),
  CONSTRAINT `notif_ibfk_1` FOREIGN KEY (`id_user`)    REFERENCES `users` (`id_user`)       ON DELETE CASCADE,
  CONSTRAINT `notif_ibfk_2` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;

-- =========================================================
-- CONTOH QUERY (untuk halaman di aplikasi)
-- =========================================================
-- Cek login (cocokkan hash di kode, mis. password_verify di PHP):
--   SELECT id_user, nama, peran, password FROM users WHERE username = ?;
--
-- Daftar menu di beranda:
--   SELECT m.id_menu, m.nama_menu, m.harga, m.ikon, k.nama_kategori
--   FROM menu m JOIN kategori k USING (id_kategori) WHERE m.tersedia = 1;
--
-- Dashboard penjual:
--   SELECT COUNT(*) AS pesanan, COALESCE(SUM(total),0) AS pendapatan,
--          SUM(status <> 'selesai') AS perlu_diproses FROM pesanan;
--   SELECT COALESCE(SUM(jumlah),0) AS menu_terjual FROM detail_pesanan;
--
-- Menu terlaris:
--   SELECT nama_menu, SUM(jumlah) AS terjual FROM detail_pesanan
--   GROUP BY nama_menu ORDER BY terjual DESC LIMIT 5;
--
-- Badge notifikasi belum dibaca:
--   SELECT COUNT(*) FROM notifikasi WHERE id_user = ? AND sudah_dibaca = 0;
