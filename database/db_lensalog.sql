-- Database: `db_lensalog`
-- Struktur tabel kosong siap import untuk LensaLog Studio Ops

CREATE DATABASE IF NOT EXISTS `db_lensalog` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_lensalog`;

-- --------------------------------------------------------

-- 1. Struktur Tabel Inventaris Peralatan (`gear_items`)
CREATE TABLE IF NOT EXISTS `gear_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_gear` varchar(100) NOT NULL,
  `kategori` enum('Kamera','Lensa','Audio','Lighting') NOT NULL,
  `kode_aset` varchar(30) NOT NULL,
  `status` enum('Tersedia','Dipinjam','Maintenance') DEFAULT 'Tersedia',
  `peminjam` varchar(100) DEFAULT '-',
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_aset` (`kode_aset`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- 2. Struktur Tabel Riwayat Sirkulasi Peminjaman (`riwayat_peminjaman`)
CREATE TABLE IF NOT EXISTS `riwayat_peminjaman` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `gear_id` int(11) NOT NULL,
  `kode_aset` varchar(30) NOT NULL,
  `nama_gear` varchar(100) NOT NULL,
  `peminjam` varchar(100) NOT NULL,
  `waktu_pinjam` datetime NOT NULL,
  `waktu_kembali` datetime DEFAULT NULL,
  `keterangan` varchar(100) DEFAULT 'Dipinjam',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- 3. Struktur Tabel Pengguna (`users`)
-- Catatan: Akun default 'admin' dan 'petugas' (password: 123456) otomatis dibuat saat login.php dibuka.
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Petugas') NOT NULL DEFAULT 'Petugas',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
