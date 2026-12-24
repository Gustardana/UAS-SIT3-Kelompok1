-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 21 Des 2026 pada 03.42
-- Versi server: 10.4.28-MariaDB
-- Versi PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_gudang`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `integration_logs`
--

CREATE TABLE `integration_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `request_id` varchar(64) NOT NULL,
  `direction` enum('INBOUND_API','OUTBOUND_WEBHOOK') NOT NULL,
  `endpoint` varchar(255) NOT NULL,
  `method` varchar(10) NOT NULL,
  `http_status` int(11) NOT NULL,
  `duration_ms` int(11) NOT NULL DEFAULT 0,
  `summary` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_kategori` varchar(30) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id`, `kode_kategori`, `nama_kategori`, `created_at`, `updated_at`) VALUES
(1, 'KAT-MNM', 'Minuman & Kopi', '2026-12-21 09:38:46', '2026-12-21 09:38:46'),
(2, 'KAT-MKN', 'Makanan Ringan', '2026-12-21 09:38:46', '2026-12-21 09:38:46'),
(3, 'KAT-BHN', 'Bahan Pokok', '2026-12-21 09:38:46', '2026-12-21 09:38:46'),
(4, 'KAT-KBR', 'Kebutuhan Rumah Tangga', '2026-12-21 09:38:46', '2026-12-21 09:38:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `version`, `class`, `group`, `namespace`, `time`, `batch`) VALUES
(73, '2026-12-19-000001', 'App\\Database\\Migrations\\CreateUsersTable', 'default', 'App', 1797820725, 1),
(74, '2026-12-19-000002', 'App\\Database\\Migrations\\CreateUserTokensTable', 'default', 'App', 1797820725, 1),
(75, '2026-12-19-000003', 'App\\Database\\Migrations\\CreateKategoriTable', 'default', 'App', 1797820725, 1),
(76, '2026-12-19-000004', 'App\\Database\\Migrations\\CreateProdukTable', 'default', 'App', 1797820725, 1),
(77, '2026-12-19-000005', 'App\\Database\\Migrations\\CreateTransaksiHeaderTable', 'default', 'App', 1797820725, 1),
(78, '2026-12-19-000006', 'App\\Database\\Migrations\\CreateTransaksiDetailTable', 'default', 'App', 1797820725, 1),
(79, '2026-12-19-000007', 'App\\Database\\Migrations\\CreateStokMutasiTable', 'default', 'App', 1797820725, 1),
(80, '2026-12-19-000008', 'App\\Database\\Migrations\\CreateIntegrationLogsTable', 'default', 'App', 1797820725, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `id` int(10) UNSIGNED NOT NULL,
  `kategori_id` int(10) UNSIGNED NOT NULL,
  `kode_produk` varchar(50) NOT NULL,
  `nama_produk` varchar(200) NOT NULL,
  `harga_beli` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `harga_jual` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `stok` int(11) NOT NULL DEFAULT 0,
  `min_stok` int(11) NOT NULL DEFAULT 5,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id`, `kategori_id`, `kode_produk`, `nama_produk`, `harga_beli`, `harga_jual`, `stok`, `min_stok`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'PRD-001', 'Kopi Arabika Gayo 250g', 45000, 65000, 24, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(2, 1, 'PRD-002', 'Teh Hijau Melati Kotak 50s', 14000, 21000, 30, 6, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(3, 1, 'PRD-003', 'Susu UHT Full Cream 1L', 15500, 22000, 18, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(4, 1, 'PRD-004', 'Sirup Gula Aren 500ml', 18000, 28000, 3, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(5, 2, 'PRD-005', 'Keripik Singkong Balado 200g', 10000, 16000, 25, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(6, 2, 'PRD-006', 'Biskuit Gandum Cokelat 150g', 11000, 17500, 20, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(7, 2, 'PRD-007', 'Kacang Almond Panggang 100g', 22000, 34000, 2, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(8, 2, 'PRD-008', 'Wafer Krim Vanila 120g', 7500, 12000, 35, 8, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(9, 3, 'PRD-009', 'Beras Premium Pandan Wangi 5kg', 68000, 82000, 15, 4, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(10, 3, 'PRD-010', 'Minyak Goreng Sawit 2L', 31000, 38500, 22, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(11, 3, 'PRD-011', 'Gula Pasir Kristal Putih 1kg', 14500, 18000, 4, 6, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(12, 3, 'PRD-012', 'Tepung Terigu Serbaguna 1kg', 10500, 14500, 28, 6, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(13, 4, 'PRD-013', 'Sabun Cuci Piring Jeruk Nipis 750ml', 12000, 18500, 19, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(14, 4, 'PRD-014', 'Deterjen Cair Konsentrat 800ml', 16500, 24000, 5, 5, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL),
(15, 4, 'PRD-015', 'Tisu Wajah 2 Ply 250 Sheets', 9500, 15000, 40, 8, 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stok_mutasi`
--

CREATE TABLE `stok_mutasi` (
  `id` int(10) UNSIGNED NOT NULL,
  `produk_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `tipe` enum('IN','OUT','ADJUSTMENT','VOID_RETURN') NOT NULL,
  `qty_perubahan` int(11) NOT NULL,
  `stok_sebelum` int(11) NOT NULL,
  `stok_sesudah` int(11) NOT NULL,
  `referensi_kode` varchar(64) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stok_mutasi`
--

INSERT INTO `stok_mutasi` (`id`, `produk_id`, `user_id`, `tipe`, `qty_perubahan`, `stok_sebelum`, `stok_sesudah`, `referensi_kode`, `keterangan`, `created_at`) VALUES
(1, 1, 2, 'IN', 24, 0, 24, 'INIT-PRD-001', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(2, 2, 2, 'IN', 30, 0, 30, 'INIT-PRD-002', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(3, 3, 2, 'IN', 18, 0, 18, 'INIT-PRD-003', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(4, 4, 2, 'IN', 3, 0, 3, 'INIT-PRD-004', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(5, 5, 2, 'IN', 25, 0, 25, 'INIT-PRD-005', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(6, 6, 2, 'IN', 20, 0, 20, 'INIT-PRD-006', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(7, 7, 2, 'IN', 2, 0, 2, 'INIT-PRD-007', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(8, 8, 2, 'IN', 35, 0, 35, 'INIT-PRD-008', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(9, 9, 2, 'IN', 15, 0, 15, 'INIT-PRD-009', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(10, 10, 2, 'IN', 22, 0, 22, 'INIT-PRD-010', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(11, 11, 2, 'IN', 4, 0, 4, 'INIT-PRD-011', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(12, 12, 2, 'IN', 28, 0, 28, 'INIT-PRD-012', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(13, 13, 2, 'IN', 19, 0, 19, 'INIT-PRD-013', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(14, 14, 2, 'IN', 5, 0, 5, 'INIT-PRD-014', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46'),
(15, 15, 2, 'IN', 40, 0, 40, 'INIT-PRD-015', 'Stok awal produk (DemoSeeder)', '2026-12-21 09:38:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi_detail`
--

CREATE TABLE `transaksi_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaksi_id` int(10) UNSIGNED NOT NULL,
  `produk_id` int(10) UNSIGNED NOT NULL,
  `nama_produk_snapshot` varchar(200) NOT NULL,
  `harga_satuan` int(10) UNSIGNED NOT NULL,
  `qty` int(10) UNSIGNED NOT NULL,
  `subtotal` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi_header`
--

CREATE TABLE `transaksi_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_transaksi` varchar(50) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `idempotency_key` varchar(64) NOT NULL,
  `total_item` int(11) NOT NULL,
  `total_harga` bigint(20) UNSIGNED NOT NULL,
  `bayar` bigint(20) UNSIGNED NOT NULL,
  `kembalian` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `metode_bayar` enum('TUNAI','QRIS','TRANSFER') NOT NULL DEFAULT 'TUNAI',
  `status` enum('PAID','VOID') NOT NULL DEFAULT 'PAID',
  `tanggal` datetime NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin_gudang','kasir','supervisor') NOT NULL DEFAULT 'kasir',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Supervisor Operasional', 'supervisor@gudang.com', '$2y$10$HXNYEF8i6d7R/To4MYya2OEKfGpW8j51cw4oFjT2cDZWcwlhLwomK', 'supervisor', 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46'),
(2, 'Admin Gudang', 'admin@gudang.com', '$2y$10$HXNYEF8i6d7R/To4MYya2OEKfGpW8j51cw4oFjT2cDZWcwlhLwomK', 'admin_gudang', 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46'),
(3, 'Kasir Toko', 'kasir@gudang.com', '$2y$10$HXNYEF8i6d7R/To4MYya2OEKfGpW8j51cw4oFjT2cDZWcwlhLwomK', 'kasir', 1, '2026-12-21 09:38:46', '2026-12-21 09:38:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_tokens`
--

CREATE TABLE `user_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `auth_key` varchar(128) NOT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `expired_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `integration_logs`
--
ALTER TABLE `integration_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_integration_logs_dir_created` (`direction`,`created_at`),
  ADD KEY `idx_integration_logs_request_id` (`request_id`),
  ADD KEY `idx_integration_logs_status` (`http_status`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kategori_kode` (`kode_kategori`),
  ADD KEY `idx_kategori_nama` (`nama_kategori`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_produk_kode` (`kode_produk`),
  ADD KEY `idx_produk_kategori_id` (`kategori_id`),
  ADD KEY `idx_produk_nama` (`nama_produk`),
  ADD KEY `idx_produk_low_stock` (`stok`,`min_stok`),
  ADD KEY `idx_produk_deleted_at` (`deleted_at`);

--
-- Indeks untuk tabel `stok_mutasi`
--
ALTER TABLE `stok_mutasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stok_mutasi_produk_created` (`produk_id`,`created_at`),
  ADD KEY `idx_stok_mutasi_user_id` (`user_id`),
  ADD KEY `idx_stok_mutasi_tipe` (`tipe`),
  ADD KEY `idx_stok_mutasi_ref` (`referensi_kode`);

--
-- Indeks untuk tabel `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_trx_detail_transaksi_id` (`transaksi_id`),
  ADD KEY `idx_trx_detail_produk_id` (`produk_id`);

--
-- Indeks untuk tabel `transaksi_header`
--
ALTER TABLE `transaksi_header`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_transaksi_kode` (`kode_transaksi`),
  ADD UNIQUE KEY `uq_transaksi_idempotency_key` (`idempotency_key`),
  ADD KEY `idx_transaksi_user_id` (`user_id`),
  ADD KEY `idx_transaksi_tanggal_status` (`tanggal`,`status`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_active` (`is_active`);

--
-- Indeks untuk tabel `user_tokens`
--
ALTER TABLE `user_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_tokens_auth_key` (`auth_key`),
  ADD KEY `idx_user_tokens_user_id` (`user_id`),
  ADD KEY `idx_user_tokens_lookup` (`auth_key`,`revoked_at`,`expired_at`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `integration_logs`
--
ALTER TABLE `integration_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `stok_mutasi`
--
ALTER TABLE `stok_mutasi`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `transaksi_header`
--
ALTER TABLE `transaksi_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `user_tokens`
--
ALTER TABLE `user_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `stok_mutasi`
--
ALTER TABLE `stok_mutasi`
  ADD CONSTRAINT `fk_stok_mutasi_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stok_mutasi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  ADD CONSTRAINT `fk_trx_detail_header` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi_header` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_trx_detail_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi_header`
--
ALTER TABLE `transaksi_header`
  ADD CONSTRAINT `fk_transaksi_header_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `user_tokens`
--
ALTER TABLE `user_tokens`
  ADD CONSTRAINT `fk_user_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
