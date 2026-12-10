-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 10, 2026
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_simba`
--

-- --------------------------------------------------------

--
-- Table structure for table `beasiswa`
--

CREATE TABLE `beasiswa` (
  `id_beasiswa` int NOT NULL,
  `id_provider` int DEFAULT NULL,
  `nama_beasiswa` varchar(150) NOT NULL,
  `penyelenggara` varchar(150) DEFAULT 'SIMBA Foundation',
  `benefit` varchar(255) DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `persyaratan` text,
  `jenjang` varchar(50) DEFAULT 'S1 / D3',
  `jurusan` varchar(100) DEFAULT 'Semua Jurusan',
  `kuota` int NOT NULL,
  `deadline` date DEFAULT NULL,
  `batas_waktu` date DEFAULT NULL,
  `status` varchar(30) DEFAULT 'Aktif',
  `status_review` varchar(30) NOT NULL DEFAULT 'disetujui',
  `catatan_review` text,
  `is_unggulan` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `beasiswa`
--

INSERT INTO `beasiswa` (`id_beasiswa`, `id_provider`, `nama_beasiswa`, `penyelenggara`, `benefit`, `deskripsi`, `persyaratan`, `jenjang`, `jurusan`, `kuota`, `deadline`, `batas_waktu`, `status`, `status_review`, `catatan_review`, `is_unggulan`, `created_at`) VALUES
(1, NULL, 'Beasiswa Prestasi', 'SIMBA Foundation', 'Bebas UKT hingga 100% + tunjangan buku & riset', 'Ditujukan bagi mahasiswa dengan rekam jejak akademik gemilang (IPK minimal 3.50) maupun juara kompetisi tingkat regional, nasional, dan internasional. Bebas UKT hingga 100% + tunjangan buku & riset.', 'KTM aktif, Transkrip Nilai terakhir (IPK >= 3.50), dan sertifikat prestasi (opsional).', 'S1 / D3', 'Semua Jurusan', 50, '2026-12-19', NULL, 'Aktif', 'disetujui', NULL, 1, '2026-11-22 17:44:05'),
(2, NULL, 'Beasiswa Peduli Pendidikan (Tidak Mampu)', 'SIMBA Foundation', 'Bebas UKT 100% + uang saku bulanan', 'Program bantuan biaya pendidikan penuh (UKT 100% + uang saku bulanan) bagi pelajar berpotensi tinggi pemegang KIP / SKTM resmi yang memiliki keterbatasan ekonomi keluarga.', 'KTM aktif, Transkrip Nilai terakhir, dan KIP/SKTM resmi (dokumen pendukung).', 'S1 / D3', 'Semua Jurusan', 100, '2026-12-19', NULL, 'Aktif', 'disetujui', NULL, 0, '2026-11-22 17:45:47'),
(3, NULL, 'Beasiswa Talenta Digital & Kepemimpinan', 'SIMBA Foundation', 'Subsidi UKT 75% + dana inkubasi & mentoring', 'Dikhususkan bagi aktivis organisasi kemahasiswaan, penggerak komunitas sosial, serta kreator inovasi teknologi. Subsidi UKT 75% + dana inkubasi dan mentoring praktisi industri.', 'KTM aktif, Transkrip Nilai terakhir, serta portofolio/bukti keaktifan organisasi.', 'S1 / D3', 'Semua Jurusan', 40, '2026-12-19', NULL, 'Aktif', 'disetujui', NULL, 0, '2026-11-22 17:46:11');

-- --------------------------------------------------------

--
-- Table structure for table `beasiswa_tahap`
--

CREATE TABLE `beasiswa_tahap` (
  `id_tahap` int NOT NULL,
  `id_beasiswa` int NOT NULL,
  `urutan` int NOT NULL,
  `nama_tahap` varchar(120) NOT NULL,
  `jadwal` varchar(100) DEFAULT NULL,
  `deskripsi_tahap` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_verifikasi`
--

CREATE TABLE `log_verifikasi` (
  `id_log` int NOT NULL,
  `id_pendaftaran` int NOT NULL,
  `id_admin` int DEFAULT NULL,
  `tahap_sebelum` varchar(40) DEFAULT NULL,
  `tahap_sesudah` varchar(40) NOT NULL,
  `status_sebelum` varchar(30) DEFAULT NULL,
  `status_sesudah` varchar(30) NOT NULL,
  `catatan` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id_pendaftaran` int NOT NULL,
  `id_user` int NOT NULL,
  `id_beasiswa` int NOT NULL,
  `ipk` decimal(3,2) DEFAULT NULL,
  `semester` tinyint unsigned DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `universitas` varchar(120) DEFAULT NULL,
  `alasan_mendaftar` text,
  `file_ktm` varchar(255) DEFAULT NULL,
  `file_transkrip` varchar(255) DEFAULT NULL,
  `file_pendukung` varchar(255) DEFAULT NULL,
  `status_ktm` varchar(30) NOT NULL DEFAULT 'menunggu',
  `status_transkrip` varchar(30) NOT NULL DEFAULT 'menunggu',
  `catatan_ktm` varchar(255) DEFAULT NULL,
  `catatan_transkrip` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','revisi','diterima','ditolak') DEFAULT 'menunggu',
  `tahap_verifikasi` varchar(40) NOT NULL DEFAULT 'screening',
  `catatan_admin` text,
  `tanggal_daftar` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pendaftaran`
--

INSERT INTO `pendaftaran` (`id_pendaftaran`, `id_user`, `id_beasiswa`, `ipk`, `semester`, `no_hp`, `universitas`, `alasan_mendaftar`, `file_ktm`, `file_transkrip`, `file_pendukung`, `status_ktm`, `status_transkrip`, `catatan_ktm`, `catatan_transkrip`, `status`, `tahap_verifikasi`, `catatan_admin`, `tanggal_daftar`) VALUES
(1, 1, 3, '3.45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'menunggu', 'menunggu', NULL, NULL, 'menunggu', 'screening', NULL, '2026-11-22 18:03:58'),
(2, 1, 2, '3.45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'menunggu', 'menunggu', NULL, NULL, 'ditolak', 'pengumuman', NULL, '2026-11-22 18:13:56'),
(3, 1, 1, '3.45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'menunggu', 'menunggu', NULL, NULL, 'menunggu', 'screening', NULL, '2026-11-22 18:26:51');

-- --------------------------------------------------------

--
-- Table structure for table `provider_paket_orders`
--

CREATE TABLE `provider_paket_orders` (
  `id_order` int NOT NULL,
  `id_provider` int NOT NULL,
  `kode_paket` varchar(30) NOT NULL,
  `nama_paket` varchar(120) NOT NULL,
  `harga` int NOT NULL,
  `status_order` varchar(30) NOT NULL DEFAULT 'menunggu_konfirmasi',
  `catatan_provider` text,
  `catatan_admin` text,
  `id_admin_verifikator` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `provider_profiles`
--

CREATE TABLE `provider_profiles` (
  `id_profile` int NOT NULL,
  `id_user` int NOT NULL,
  `nama_instansi` varchar(150) DEFAULT NULL,
  `jenis_instansi` varchar(80) DEFAULT NULL,
  `no_legalitas` varchar(120) DEFAULT NULL,
  `website` varchar(200) DEFAULT NULL,
  `media_sosial` varchar(150) DEFAULT NULL,
  `email_resmi` varchar(120) DEFAULT NULL,
  `no_telp_instansi` varchar(40) DEFAULT NULL,
  `alamat_instansi` text,
  `nama_pic` varchar(120) DEFAULT NULL,
  `jabatan_pic` varchar(100) DEFAULT NULL,
  `no_hp_pic` varchar(30) DEFAULT NULL,
  `deskripsi_instansi` text,
  `file_legalitas` varchar(255) DEFAULT NULL,
  `status_verifikasi` varchar(30) NOT NULL DEFAULT 'belum_lengkap',
  `catatan_verifikasi` text,
  `verified_at` timestamp NULL DEFAULT NULL,
  `paket_aktif` varchar(30) NOT NULL DEFAULT 'belum_aktif',
  `paket_aktif_sejak` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_profiles`
--

INSERT INTO `provider_profiles` (`id_profile`, `id_user`, `nama_instansi`, `jenis_instansi`, `email_resmi`, `nama_pic`, `status_verifikasi`, `paket_aktif`) VALUES
(1, 3, 'GoIndonesia Foundation', 'Yayasan Pendidikan', 'goindonesia@gmail.com', 'Tim Beasiswa GoIndonesia', 'belum_lengkap', 'belum_aktif');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `google_id` varchar(100) DEFAULT NULL,
  `role` enum('pendaftar','provider','admin') DEFAULT 'pendaftar',
  `nim` varchar(30) DEFAULT NULL,
  `universitas` varchar(120) DEFAULT NULL,
  `jenjang` varchar(20) DEFAULT NULL,
  `jurusan` varchar(100) DEFAULT NULL,
  `ipk` decimal(3,2) DEFAULT NULL,
  `semester` tinyint unsigned DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `email`, `password`, `google_id`, `role`, `nim`, `universitas`, `jenjang`, `jurusan`, `ipk`, `created_at`) VALUES
(1, 'Grace Josephine', 'gracejo@gmail.com', '$2y$10$gaJuK/cjqvUA.pJaRaxFy.le8B0AvN6Q6BmiOGt332cWEoEPAnjda', NULL, 'pendaftar', NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:03:31'),
(2, 'Admin SIMBA', 'admin@simba.com', '$2y$10$abbgpx/j.yTyubiT9gcr/.G9t0yofF3Dxr2qYabo7DAhybvLeUkkK', NULL, 'admin', NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:26:45'),
(3, 'Tim Beasiswa GoIndonesia', 'goindonesia@gmail.com', '$2y$10$cHKvZgGhuwSnSLYKnC.mBOOANCW1MUc5/Owh5X3loLcHjUq6MsvPu', NULL, 'provider', NULL, NULL, NULL, NULL, NULL, '2026-12-10 06:00:00');

--
-- Indexes for dumped tables
--

ALTER TABLE `beasiswa`
  ADD PRIMARY KEY (`id_beasiswa`),
  ADD KEY `idx_beasiswa_provider` (`id_provider`);

ALTER TABLE `beasiswa_tahap`
  ADD PRIMARY KEY (`id_tahap`),
  ADD KEY `idx_beasiswa_tahap` (`id_beasiswa`, `urutan`);

ALTER TABLE `log_verifikasi`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_pendaftaran` (`id_pendaftaran`),
  ADD KEY `id_admin` (`id_admin`);

ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id_pendaftaran`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_beasiswa` (`id_beasiswa`);

ALTER TABLE `provider_paket_orders`
  ADD PRIMARY KEY (`id_order`),
  ADD KEY `idx_order_provider` (`id_provider`, `status_order`),
  ADD KEY `idx_order_admin` (`id_admin_verifikator`);

ALTER TABLE `provider_profiles`
  ADD PRIMARY KEY (`id_profile`),
  ADD UNIQUE KEY `uniq_provider_user` (`id_user`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

ALTER TABLE `beasiswa`
  MODIFY `id_beasiswa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `beasiswa_tahap`
  MODIFY `id_tahap` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `log_verifikasi`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `pendaftaran`
  MODIFY `id_pendaftaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `provider_paket_orders`
  MODIFY `id_order` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `provider_profiles`
  MODIFY `id_profile` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

ALTER TABLE `beasiswa`
  ADD CONSTRAINT `beasiswa_ibfk_provider` FOREIGN KEY (`id_provider`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

ALTER TABLE `beasiswa_tahap`
  ADD CONSTRAINT `beasiswa_tahap_ibfk_1` FOREIGN KEY (`id_beasiswa`) REFERENCES `beasiswa` (`id_beasiswa`) ON DELETE CASCADE;

ALTER TABLE `log_verifikasi`
  ADD CONSTRAINT `log_verifikasi_ibfk_1` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE,
  ADD CONSTRAINT `log_verifikasi_ibfk_2` FOREIGN KEY (`id_admin`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `pendaftaran_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `pendaftaran_ibfk_2` FOREIGN KEY (`id_beasiswa`) REFERENCES `beasiswa` (`id_beasiswa`) ON DELETE CASCADE;

ALTER TABLE `provider_paket_orders`
  ADD CONSTRAINT `provider_paket_orders_ibfk_1` FOREIGN KEY (`id_provider`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `provider_paket_orders_ibfk_2` FOREIGN KEY (`id_admin_verifikator`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

ALTER TABLE `provider_profiles`
  ADD CONSTRAINT `provider_profiles_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
