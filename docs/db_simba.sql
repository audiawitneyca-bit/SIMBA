-- SIMBA Database Dump (3 Aktor: Admin, Provider, Pendaftar + Data Demo 4 Instansi & 20 Pendaftar)
-- Kompatibel dengan MySQL 5.7+/8.0+ dan MariaDB 10.4+ (MAMP macOS & Laragon/XAMPP Windows)
-- Password semua akun demo (Provider & Mahasiswa Dummy): beasiswa

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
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
  `semester` tinyint(3) unsigned DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id_user`, `nama_lengkap`, `email`, `password`, `google_id`, `role`, `nim`, `universitas`, `jenjang`, `jurusan`, `ipk`, `semester`, `no_hp`, `created_at`) VALUES
('1', 'Grace Josephine', 'gracejo@gmail.com', '$2y$10$gaJuK/cjqvUA.pJaRaxFy.le8B0AvN6Q6BmiOGt332cWEoEPAnjda', NULL, 'pendaftar', '24N10001', 'Universitas Katolik Soegijapranata', 'S1', 'Sistem Informasi', '3.82', '5', '081234500001', '2026-11-23 00:03:31'),
('2', 'Admin SIMBA', 'admin@simba.com', '$2y$10$abbgpx/j.yTyubiT9gcr/.G9t0yofF3Dxr2qYabo7DAhybvLeUkkK', NULL, 'admin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-23 00:26:45'),
('3', 'kele', 'febriantiarini127@gmail.com', '$2y$10$xSlKyvK68ks1XNMz2OyI.OiEqw7P9ZJWDlBiWzf7op4frl0QkzFeq', '113897073865443731453', 'pendaftar', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 15:34:30'),
('4', 'kele', 'kele127@gmail.com', '$2y$10$VGCYSrbaxN49MCr5daKSuesTSAhcc3t01fMg1qFXcK0ALdun5otbu', NULL, 'pendaftar', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 15:35:35'),
('5', 'fourleaf clover', 'fourleafclover605@gmail.com', '$2y$10$LVPMqyfrea9QbsGbCesZluAAZmVh9T7BddnhovLBqGLrjRvBU9Kaq', '113273534385791796991', 'pendaftar', '24n90007', 'Universitas Katolik Soegijapranata', 'S1', 'Sistem Informasi', '3.75', '5', '0912345678726', '2026-11-27 16:03:12'),
('6', 'FEBRIANTI ARINI', '24n10007@student.unika.ac.id', '$2y$10$X.1QpmWKTldN.RKutZHBaejNUY1ik3ljr8AqonDEp5ETiilQ0tOs.', NULL, 'pendaftar', '24N10007', 'Universitas Katolik Soegijapranata', 'S1', 'Sistem Informasi', '3.78', '5', '081234500006', '2026-12-04 09:59:39'),
('7', 'Tim Beasiswa GoIndonesia', 'goindonesia@gmail.com', '$2y$10$cHKvZgGhuwSnSLYKnC.mBOOANCW1MUc5/Owh5X3loLcHjUq6MsvPu', NULL, 'provider', NULL, NULL, NULL, NULL, NULL, NULL, '081234567890', '2026-12-10 13:36:38'),
('8', 'Dr. Hendra Wijaya (Yayasan Cendekia)', 'cendekia.nusantara@gmail.com', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'provider', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-10 18:25:38'),
('9', 'Siti Rahmawati (Harapan Bangsa)', 'harapanbangsa.csr@gmail.com', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'provider', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-10 18:25:38'),
('10', 'Budi Santoso (Karya Teknologi Mandiri)', 'csr.karyatekno@gmail.com', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'provider', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-10 18:25:38'),
('11', 'Nadia Putri Maharani', 'nadia.maharani@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2301011042', 'Universitas Diponegoro', 'S1', 'Teknik Informatika', '3.91', '5', '081211002201', '2026-12-10 18:25:39'),
('12', 'Rafi Pratama Putra', 'rafi.pratama@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2302015019', 'Universitas Gadjah Mada', 'S1', 'Ilmu Komputer', '3.86', '5', '081211002202', '2026-12-10 18:25:39'),
('13', 'Alya Salsabila', 'alya.salsabila@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2403022088', 'Institut Teknologi Bandung', 'S1', 'Sistem & Teknologi Info', '3.74', '3', '081211002203', '2026-12-10 18:25:39'),
('14', 'Dimas Arya Nugroho', 'dimas.nugroho@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2204011075', 'Universitas Indonesia', 'S1', 'Akuntansi', '3.42', '7', '081211002204', '2026-12-10 18:25:39'),
('15', 'Siti Nurhaliza', 'siti.nurhaliza@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2305023011', 'Universitas Negeri Semarang', 'S1', 'Pendidikan Matematika', '3.68', '5', '081211002205', '2026-12-10 18:25:39'),
('16', 'Bagas Kurniawan', 'bagas.kurniawan@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2406014062', 'Universitas Brawijaya', 'S1', 'Agribisnis', '3.55', '3', '081211002206', '2026-12-10 18:25:39'),
('17', 'Citra Dewi Anggraini', 'citra.anggraini@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2307031094', 'Universitas Sebelas Maret', 'D3', 'Manajemen Bisnis', '3.61', '5', '081211002207', '2026-12-10 18:25:39'),
('18', 'Farhan Maulana Hakim', 'farhan.hakim@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2208012033', 'Universitas Airlangga', 'S1', 'Ekonomi Pembangunan', '3.31', '7', '081211002208', '2026-12-10 18:25:39'),
('19', 'Kevin Wijaya Kusuma', 'kevin.kusuma@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2309041017', 'Institut Teknologi Sepuluh Nopember', 'S1', 'Teknik Elektro', '3.88', '5', '081211002209', '2026-12-10 18:25:39'),
('20', 'Tari Wulandari', 'tari.wulandari@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2410025054', 'Universitas Padjadjaran', 'S1', 'Ilmu Komunikasi', '3.79', '3', '081211002210', '2026-12-10 18:25:39'),
('21', 'Fajar Ramadhan', 'fajar.ramadhan@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2311018029', 'Telkom University', 'S1', 'Rekayasa Perangkat Lunak', '3.71', '5', '081211002211', '2026-12-10 18:25:39'),
('22', 'Intan Permata Sari', 'intan.permata@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2412011066', 'Universitas Katolik Soegijapranata', 'S1', 'Desain Komunikasi Visual', '3.64', '3', '081211002212', '2026-12-10 18:25:39'),
('23', 'Reza Aditya Mahendra', 'reza.mahendra@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2313019081', 'Universitas Hasanuddin', 'S1', 'Teknik Sipil', '3.83', '5', '081211002213', '2026-12-10 18:25:39'),
('24', 'Melati Ayu Puspita', 'melati.puspita@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2414021048', 'Universitas Udayana', 'S1', 'Teknologi Informasi', '3.69', '3', '081211002214', '2026-12-10 18:25:39'),
('25', 'Ilham Syahputra', 'ilham.syahputra@student.ac.id', '$2y$10$/h3C7O7L2FALVkJS5u6yBedzXrE4jdTTY2GITt9LyBGsCZoTUBhWe', NULL, 'pendaftar', '2215014092', 'Universitas Sumatera Utara', 'S1', 'Statistika', '3.28', '7', '081211002215', '2026-12-10 18:25:39');

-- --------------------------------------------------------
-- Table structure for table `provider_profiles`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `provider_profiles`;
CREATE TABLE `provider_profiles` (
  `id_profile` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `nama_instansi` varchar(150) DEFAULT NULL,
  `jenis_instansi` varchar(80) DEFAULT NULL,
  `no_legalitas` varchar(120) DEFAULT NULL,
  `website` varchar(200) DEFAULT NULL,
  `media_sosial` varchar(150) DEFAULT NULL,
  `email_resmi` varchar(120) DEFAULT NULL,
  `no_telp_instansi` varchar(40) DEFAULT NULL,
  `alamat_instansi` text DEFAULT NULL,
  `nama_pic` varchar(120) DEFAULT NULL,
  `jabatan_pic` varchar(100) DEFAULT NULL,
  `no_hp_pic` varchar(30) DEFAULT NULL,
  `deskripsi_instansi` text DEFAULT NULL,
  `file_legalitas` varchar(255) DEFAULT NULL,
  `status_verifikasi` varchar(30) NOT NULL DEFAULT 'belum_lengkap',
  `catatan_verifikasi` text DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `paket_aktif` varchar(30) NOT NULL DEFAULT 'belum_aktif',
  `paket_aktif_sejak` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_profile`),
  UNIQUE KEY `uniq_provider_user` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `provider_profiles` (`id_profile`, `id_user`, `nama_instansi`, `jenis_instansi`, `no_legalitas`, `website`, `media_sosial`, `email_resmi`, `no_telp_instansi`, `alamat_instansi`, `nama_pic`, `jabatan_pic`, `no_hp_pic`, `deskripsi_instansi`, `file_legalitas`, `status_verifikasi`, `catatan_verifikasi`, `verified_at`, `paket_aktif`, `paket_aktif_sejak`, `updated_at`) VALUES
('1', '7', 'GoIndonesia Foundation', 'Yayasan Pendidikan', 'AHU-0018429.AH.01.04.Tahun 2023', 'https://www.goindonesia.or.id', '@goindonesia.foundation', 'goindonesia@gmail.com', '(024) 844-1234', 'Jl. Pemuda No. 118, Kec. Semarang Tengah, Kota Semarang, Jawa Tengah 50132', 'Tim Beasiswa GoIndonesia', 'Manajer Program Beasiswa', '081234567890', 'GoIndonesia Foundation adalah yayasan nirlaba di bidang pengembangan talenta digital dan akses pendidikan tinggi di Indonesia. Sejak 2023, kami telah menyalurkan bantuan UKT dan program mentoring karier kepada lebih dari 300 mahasiswa berprestasi dari berbagai perguruan tinggi.', 'uploads/legalitas/legalitas_p7_1796888001_cde5113e.pdf', 'terverifikasi', NULL, '2026-12-10 14:36:20', 'unggulan', '2026-12-10 15:00:30', '2026-12-10 15:00:30'),
('6', '8', 'Yayasan Cendekia Nusantara', 'Yayasan Pendidikan', 'AHU-0041821.AH.01.04.Tahun 2022 | NPWP 02.845.192.4-504.000', 'https://cendekianusantara.or.id', '@cendekia.nusantara', 'cendekia.nusantara@gmail.com', '(024) 8412990', 'Jl. Pemuda No. 142, Semarang Tengah, Kota Semarang, Jawa Tengah', 'Dr. Hendra Wijaya', 'Direktur Program Beasiswa', '081228910455', 'Yayasan pendidikan nasional yang berkomitmen mendukung mahasiswa berprestasi akademik dan riset inovasi di seluruh perguruan tinggi Indonesia.', 'uploads/legalitas/legalitas_p7_1796888001_cde5113e.pdf', 'terverifikasi', 'Dokumen legalitas dan profil instansi terverifikasi resmi oleh Admin SIMBA.', '2026-12-10 18:25:38', 'unggulan', '2026-12-10 18:25:38', '2026-12-10 18:25:38'),
('7', '9', 'Lembaga Filantropi Harapan Bangsa', 'Lembaga Filantropi / CSR', 'AHU-0019304.AH.01.04.Tahun 2021 | NPWP 03.412.780.9-504.000', 'https://harapanbangsa.org', '@harapanbangsa.peduli', 'harapanbangsa.csr@gmail.com', '(021) 52904411', 'Jl. HR Rasuna Said Kav. B-12, Kuningan, Jakarta Selatan', 'Siti Rahmawati, M.Sos', 'Kepala Divisi Penyaluran Beasiswa', '081390442218', 'Lembaga filantropi independen yang fokus pada pemerataan akses pendidikan tinggi bagi mahasiswa prasejahtera berprestasi.', 'uploads/legalitas/legalitas_p7_1796888001_cde5113e.pdf', 'terverifikasi', 'Dokumen legalitas dan profil instansi terverifikasi resmi oleh Admin SIMBA.', '2026-12-10 18:25:38', 'reguler', '2026-12-10 18:25:38', '2026-12-10 18:25:38'),
('8', '10', 'PT Karya Teknologi Mandiri', 'Perusahaan Swasta (CSR)', 'NIB 9120308412756 | NPWP 01.928.374.6-062.000', 'https://karyatekno.co.id/csr', '@karyatekno.id', 'csr.karyatekno@gmail.com', '(021) 29408800', 'Menara Karya Tech Lt. 18, Jl. Jend. Sudirman Kav. 52, Jakarta Selatan', 'Budi Santoso', 'VP People & Community Impact', '08119203847', 'Program CSR pendidikan dari PT Karya Teknologi Mandiri untuk mencetak talenta digital dan pemimpin muda inovatif di Indonesia.', 'uploads/legalitas/legalitas_p7_1796888001_cde5113e.pdf', 'terverifikasi', 'Dokumen legalitas dan profil instansi terverifikasi resmi oleh Admin SIMBA.', '2026-12-10 18:25:38', 'reguler', '2026-12-10 18:25:38', '2026-12-10 18:25:38');

-- --------------------------------------------------------
-- Table structure for table `provider_paket_orders`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `provider_paket_orders`;
CREATE TABLE `provider_paket_orders` (
  `id_order` int(11) NOT NULL AUTO_INCREMENT,
  `id_provider` int(11) NOT NULL,
  `kode_paket` varchar(30) NOT NULL,
  `nama_paket` varchar(120) NOT NULL,
  `harga` int(11) NOT NULL,
  `status_order` varchar(30) NOT NULL DEFAULT 'menunggu_konfirmasi',
  `catatan_provider` text DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `id_admin_verifikator` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_order`),
  KEY `idx_order_provider` (`id_provider`,`status_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `provider_paket_orders` (`id_order`, `id_provider`, `kode_paket`, `nama_paket`, `harga`, `status_order`, `catatan_provider`, `catatan_admin`, `id_admin_verifikator`, `created_at`, `updated_at`) VALUES
('1', '7', 'unggulan', 'Paket Unggulan Batch (All-In)', '200000', 'aktif', NULL, NULL, '2', '2026-12-10 14:45:46', '2026-12-10 14:59:46'),
('2', '8', 'unggulan', 'Paket Unggulan Batch (All-In)', '200000', 'aktif', 'Pengajuan aktivasi paket batch resmi instansi.', 'Administrasi MOU & pembayaran paket telah dikonfirmasi Admin SIMBA.', '2', '2026-12-10 18:25:38', '2026-12-10 18:25:38'),
('3', '9', 'reguler', 'Paket Reguler Batch', '100000', 'aktif', 'Pengajuan aktivasi paket batch resmi instansi.', 'Administrasi MOU & pembayaran paket telah dikonfirmasi Admin SIMBA.', '2', '2026-12-10 18:25:38', '2026-12-10 18:25:38'),
('4', '10', 'reguler', 'Paket Reguler Batch', '100000', 'aktif', 'Pengajuan aktivasi paket batch resmi instansi.', 'Administrasi MOU & pembayaran paket telah dikonfirmasi Admin SIMBA.', '2', '2026-12-10 18:25:38', '2026-12-10 18:25:38');

-- --------------------------------------------------------
-- Table structure for table `beasiswa`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `beasiswa`;
CREATE TABLE `beasiswa` (
  `id_beasiswa` int(11) NOT NULL AUTO_INCREMENT,
  `id_provider` int(11) DEFAULT NULL,
  `nama_beasiswa` varchar(150) NOT NULL,
  `penyelenggara` varchar(150) DEFAULT 'SIMBA Foundation',
  `benefit` varchar(255) DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `persyaratan` text DEFAULT NULL,
  `jenjang` varchar(50) DEFAULT 'S1 / D3',
  `jurusan` varchar(100) DEFAULT 'Semua Jurusan',
  `kuota` int(11) NOT NULL,
  `deadline` date DEFAULT NULL,
  `batas_waktu` date DEFAULT NULL,
  `status` varchar(30) DEFAULT 'Aktif',
  `status_review` varchar(30) NOT NULL DEFAULT 'disetujui',
  `catatan_review` text DEFAULT NULL,
  `is_unggulan` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_beasiswa`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `beasiswa` (`id_beasiswa`, `id_provider`, `nama_beasiswa`, `penyelenggara`, `benefit`, `deskripsi`, `persyaratan`, `jenjang`, `jurusan`, `kuota`, `deadline`, `batas_waktu`, `status`, `status_review`, `catatan_review`, `is_unggulan`, `created_at`) VALUES
('1', '8', 'Beasiswa Prestasi', 'Yayasan Cendekia Nusantara', 'Bebas UKT 100% + Tunjangan Buku & Riset Rp 1.500.000/semester', 'Ditujukan bagi mahasiswa dengan rekam jejak akademik gemilang (IPK minimal 3.50) maupun juara kompetisi tingkat regional, nasional, dan internasional. Bebas UKT hingga 100% + tunjangan buku & riset.', 'Mahasiswa aktif S1/D3 minimal semester 3, IPK minimal 3.50, melampirkan KTM, Transkrip Nilai terbaru, dan sertifikat prestasi.', 'S1 / D3', 'Semua Jurusan', '50', '2026-12-19', NULL, 'Aktif', 'disetujui', NULL, '1', '2026-11-23 00:44:05'),
('2', '9', 'Beasiswa Peduli Pendidikan (Tidak Mampu)', 'Lembaga Filantropi Harapan Bangsa', 'UKT 100% + Uang Saku Bulanan Rp 1.000.000/bulan hingga lulus', 'Program bantuan biaya pendidikan penuh (UKT 100% + uang saku bulanan) bagi pelajar berpotensi tinggi pemegang KIP / SKTM resmi yang memiliki keterbatasan ekonomi keluarga.', 'Mahasiswa aktif S1/D3, IPK minimal 3.00, memiliki KIP/SKTM resmi, melampirkan KTM dan Transkrip Nilai terbaru.', 'S1 / D3', 'Semua Jurusan', '100', '2026-12-19', NULL, 'Aktif', 'disetujui', NULL, '0', '2026-11-23 00:45:47'),
('3', '10', 'Beasiswa Talenta Digital & Kepemimpinan', 'PT Karya Teknologi Mandiri', 'Subsidi UKT 75% + Dana Inkubasi Proyek Rp 5.000.000 + Mentoring Industri', 'Dikhususkan bagi aktivis organisasi kemahasiswaan, penggerak komunitas sosial, serta kreator inovasi teknologi. Subsidi UKT 75% + dana inkubasi dan mentoring praktisi industri.', 'Mahasiswa aktif S1/D3 semua jurusan, IPK minimal 3.25, aktif organisasi/proyek digital, unggah KTM & Transkrip Nilai.', 'S1 / D3', 'Semua Jurusan', '40', '2026-12-19', NULL, 'Aktif', 'disetujui', NULL, '0', '2026-11-23 00:46:11'),
('4', '7', 'Beasiswa GoIndonesia Digital Scholars 2026', 'GoIndonesia Foundation', 'Bebas UKT 100% + Uang Saku Rp 1.500.000/bulan + Mentoring Karier', 'Program beasiswa penuh dari GoIndonesia Foundation bagi mahasiswa aktif S1/D3 berprestasi yang memiliki minat kuat di bidang teknologi digital, inovasi sosial, dan kepemimpinan kampus.', 'Minimal IPK 3.25, mahasiswa aktif semester 3 s/d 7, wajib melampirkan KTM aktif, Transkrip Nilai terakhir, dan CV/sertifikat prestasi pada kolom Dokumen Pendukung.', 'S1 / D3', 'Semua Jurusan', '15', '2026-12-31', NULL, 'Aktif', 'disetujui', NULL, '1', '2026-12-10 14:56:07');

-- --------------------------------------------------------
-- Table structure for table `beasiswa_tahap`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `beasiswa_tahap`;
CREATE TABLE `beasiswa_tahap` (
  `id_tahap` int(11) NOT NULL AUTO_INCREMENT,
  `id_beasiswa` int(11) NOT NULL,
  `urutan` int(11) NOT NULL,
  `nama_tahap` varchar(120) NOT NULL,
  `jadwal` varchar(100) DEFAULT NULL,
  `deskripsi_tahap` text DEFAULT NULL,
  PRIMARY KEY (`id_tahap`),
  KEY `idx_beasiswa_tahap` (`id_beasiswa`,`urutan`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `beasiswa_tahap` (`id_tahap`, `id_beasiswa`, `urutan`, `nama_tahap`, `jadwal`, `deskripsi_tahap`) VALUES
('1', '4', '1', 'Screening Administrasi & Berkas', '1 – 7 Jan 2027', 'Pemeriksaan kelengkapan dan keabsahan KTM, Transkrip Nilai, IPK, serta dokumen pendukung pelamar.'),
('2', '4', '2', 'Wawancara & Uji Potensi', '10 – 15 Jan 2027', 'Sesi wawancara daring bersama tim seleksi GoIndonesia Foundation untuk menilai motivasi dan rencana kontribusi.'),
('3', '4', '3', 'Penetapan & Pengumuman Penerima', '20 Jan 2027', 'Pengumuman hasil akhir seleksi penerima beasiswa dan penerbitan Bukti Lolos Seleksi melalui portal SIMBA.'),
('5', '1', '1', 'Seleksi Administrasi & Prestasi', '1 – 10 Jan 2027', 'Verifikasi keabsahan KTM, Transkrip Nilai, IPK minimal 3.50, serta rekam jejak prestasi akademik.'),
('6', '1', '2', 'Wawancara Akademik & Riset', '15 – 20 Jan 2027', 'Sesi wawancara daring bersama panel akademisi Yayasan Cendekia Nusantara terkait rencana kontribusi riset.'),
('7', '1', '3', 'Penetapan & Pengumuman Penerima', '28 Jan 2027', 'Penetapan resmi penerima Beasiswa Prestasi dan penerbitan Bukti Lolos Seleksi melalui portal SIMBA.'),
('8', '2', '1', 'Verifikasi Berkas & SKTM/KIP', '1 – 12 Jan 2027', 'Pemeriksaan kelengkapan KTM, Transkrip Nilai, dan dokumen pendukung kondisi ekonomi keluarga.'),
('9', '2', '2', 'Validasi Ekonomi & Wawancara Daring', '16 – 22 Jan 2027', 'Sesi konfirmasi kondisi ekonomi serta komitmen studi bersama tim sosial Lembaga Filantropi Harapan Bangsa.'),
('10', '2', '3', 'Pengumuman Penerima Bantuan', '30 Jan 2027', 'Pengumuman resmi penerima bantuan pendidikan penuh dan jadwal pencairan semester berjalan.'),
('11', '3', '1', 'Screening Administrasi & Portofolio', '2 – 10 Jan 2027', 'Pemeriksaan kelengkapan KTM, Transkrip Nilai, dan kesesuaian profil kepemimpinan/inovasi digital.'),
('12', '3', '2', 'Tes Logika Digital & Studi Kasus', '14 – 18 Jan 2027', 'Uji pemecahan masalah berbasis studi kasus teknologi dan dampak sosial secara daring.'),
('13', '3', '3', 'Wawancara Panel Praktisi', '22 – 26 Jan 2027', 'Wawancara bersama praktisi industri PT Karya Teknologi Mandiri untuk menilai visi inovasi pelamar.'),
('14', '3', '4', 'Pengumuman Awardee Final', '2 Feb 2027', 'Penetapan final penerima Beasiswa Talenta Digital & Kepemimpinan beserta jadwal onboarding.');

-- --------------------------------------------------------
-- Table structure for table `pendaftaran`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `pendaftaran`;
CREATE TABLE `pendaftaran` (
  `id_pendaftaran` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `id_beasiswa` int(11) NOT NULL,
  `ipk` decimal(3,2) DEFAULT NULL,
  `semester` tinyint(3) unsigned DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `universitas` varchar(120) DEFAULT NULL,
  `alasan_mendaftar` text DEFAULT NULL,
  `file_ktm` varchar(255) DEFAULT NULL,
  `file_transkrip` varchar(255) DEFAULT NULL,
  `file_pendukung` varchar(255) DEFAULT NULL,
  `status_ktm` varchar(30) NOT NULL DEFAULT 'menunggu',
  `status_transkrip` varchar(30) NOT NULL DEFAULT 'menunggu',
  `catatan_ktm` varchar(255) DEFAULT NULL,
  `catatan_transkrip` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','revisi','diterima','ditolak') DEFAULT 'menunggu',
  `tahap_verifikasi` varchar(40) NOT NULL DEFAULT 'screening',
  `catatan_admin` text DEFAULT NULL,
  `tanggal_daftar` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_pendaftaran`),
  KEY `id_user` (`id_user`),
  KEY `id_beasiswa` (`id_beasiswa`),
  CONSTRAINT `pendaftaran_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `pendaftaran_ibfk_2` FOREIGN KEY (`id_beasiswa`) REFERENCES `beasiswa` (`id_beasiswa`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pendaftaran` (`id_pendaftaran`, `id_user`, `id_beasiswa`, `ipk`, `semester`, `no_hp`, `universitas`, `alasan_mendaftar`, `file_ktm`, `file_transkrip`, `file_pendukung`, `status_ktm`, `status_transkrip`, `catatan_ktm`, `catatan_transkrip`, `status`, `tahap_verifikasi`, `catatan_admin`, `tanggal_daftar`, `updated_at`) VALUES
('1', '1', '3', '3.45', '5', '081234500001', 'Universitas Katolik Soegijapranata', 'Ingin mengembangkan kompetensi akademik dan berkontribusi aktif di kampus serta masyarakat.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid dan terbaca jelas.', 'Transkrip nilai resmi sesuai dengan profil IPK.', 'menunggu', 'tahap_12', 'Berkas administrasi sesuai. Silakan bersiap mengikuti Tes Logika Digital & Studi Kasus.', '2026-11-23 01:03:58', '2026-12-10 18:25:39'),
('2', '1', '2', '3.45', '5', '081234500001', 'Universitas Katolik Soegijapranata', 'Ingin mengembangkan kompetensi akademik dan berkontribusi aktif di kampus serta masyarakat.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid dan terbaca jelas.', 'Transkrip nilai resmi sesuai dengan profil IPK.', 'ditolak', 'tahap_10', 'Terima kasih telah mendaftar. Berdasarkan hasil validasi ekonomi, kuota diprioritaskan untuk pemegang KIP/SKTM aktif.', '2026-11-23 01:13:56', '2026-12-10 18:25:39'),
('3', '1', '1', '3.45', '5', '081234500001', 'Universitas Katolik Soegijapranata', 'Ingin mengembangkan kompetensi akademik dan berkontribusi aktif di kampus serta masyarakat.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid dan terbaca jelas.', 'Transkrip nilai resmi sesuai dengan profil IPK.', 'menunggu', 'tahap_6', 'Lolos seleksi administrasi! Jadwal wawancara akademik akan diinformasikan via email.', '2026-11-23 01:26:51', '2026-12-10 18:25:39'),
('4', '5', '3', '4.00', '5', '081234500001', 'Universitas Katolik Soegijapranata', 'Ingin mengembangkan kompetensi akademik dan berkontribusi aktif di kampus serta masyarakat.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'revisi', 'sesuai', 'Foto KTM kurang tajam, mohon unggah ulang.', 'Transkrip nilai resmi sesuai dengan profil IPK.', 'revisi', 'tahap_11', 'Mohon unggah ulang scan KTM yang lebih tajam agar NIM dan masa berlaku terbaca jelas.', '2026-11-27 16:10:24', '2026-12-10 18:25:39'),
('5', '5', '4', '3.75', '5', '0912345678726', 'universitas katolik', 'pernha mengikuyi kegiatan senat', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'menunggu', 'menunggu', 'Mohon unggah ulang KTM & Transkrip yang lebih jelas\"', NULL, 'diterima', 'tahap_3', '\"Selamat! Harap bawa Bukti Lolos SIMBA ke kantor GoIndonesia Foundation maks 7 hari kerja untuk daftar ulang.', '2026-12-10 15:06:02', '2026-12-10 18:25:39'),
('6', '11', '1', '3.91', '5', '081211002201', 'Universitas Diponegoro', 'Saya aktif meneliti di laboratorium AI kampus dan pernah menjuarai GEMASTIK tingkat nasional. Beasiswa ini akan membantu pendanaan skripsi dan publikasi ilmiah saya.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM aktif terverifikasi.', 'IPK 3.91 memenuhi syarat unggulan.', 'diterima', 'tahap_7', 'Selamat! Anda dinyatakan LOLOS Beasiswa Prestasi Yayasan Cendekia Nusantara. Harap unduh Bukti Lolos SIMBA dan hadir pada sesi onboarding daring 5 Februari 2027.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('7', '12', '1', '3.86', '5', '081211002202', 'Universitas Gadjah Mada', 'Dengan beasiswa ini saya berkomitmen menyelesaikan riset keamanan siber dan membimbing adik tingkat di komunitas riset kampus.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid.', 'Transkrip resmi dengan IPK 3.86 terverifikasi.', 'diterima', 'tahap_7', 'Selamat! Anda diterima sebagai Awardee Beasiswa Prestasi 2026. Bawa Bukti Lolos Seleksi SIMBA untuk proses verifikasi rekening pencairan UKT.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('8', '13', '1', '3.74', '3', '081211002203', 'Institut Teknologi Bandung', 'Saya memiliki target lulus dengan predikat cumlaude dan mengembangkan aplikasi edukasi inklusif.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'revisi', 'KTM aktif sesuai.', 'Transkrip belum memuat nilai semester terakhir.', 'revisi', 'tahap_5', 'Mohon unggah ulang Transkrip Nilai terbaru yang sudah distempel akademik untuk melanjutkan ke tahap wawancara.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('9', '14', '1', '3.42', '7', '081211002204', 'Universitas Indonesia', 'Saya ingin mendapatkan dukungan biaya kuliah pada semester akhir untuk menyelesaikan tugas akhir.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'tidak_valid', 'KTM sesuai.', 'IPK 3.42 belum memenuhi ambang minimal 3.50.', 'ditolak', 'tahap_7', 'Mohon maaf, IPK saat ini (3.42) belum memenuhi syarat minimal Beasiswa Prestasi (3.50). Silakan coba jalur beasiswa lain yang sesuai di SIMBA.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('10', '15', '2', '3.68', '5', '081211002205', 'Universitas Negeri Semarang', 'Orang tua saya bekerja sebagai buruh tani. Bantuan UKT dan uang saku ini sangat berarti agar saya dapat terus berkuliah dan menjadi guru matematika di daerah asal.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM aktif terverifikasi.', 'Transkrip nilai resmi IPK 3.68 sesuai.', 'diterima', 'tahap_10', 'Selamat! Anda resmi diterima sebagai Penerima Beasiswa Peduli Pendidikan Harapan Bangsa. Cetak Bukti Lolos untuk daftar ulang pencairan.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('11', '16', '2', '3.55', '3', '081211002206', 'Universitas Brawijaya', 'Saya pemegang KIP aktif dan ingin fokus menyelesaikan studi agribisnis untuk membantu koperasi petani desa.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid.', 'Transkrip semester 3 sesuai.', 'diterima', 'tahap_10', 'Selamat! Anda lolos seleksi penuh Lembaga Filantropi Harapan Bangsa. Silakan unduh Bukti Lolos Seleksi SIMBA sebagai syarat pencairan UKT.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('12', '17', '2', '3.61', '5', '081211002207', 'Universitas Sebelas Maret', 'Saya kuliah sambil bekerja paruh waktu untuk membiayai UKT dan berharap beasiswa ini meringankan beban keluarga.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid.', 'Transkrip nilai sesuai.', 'menunggu', 'tahap_9', 'Berkas administrasi & SKTM lolos verifikasi. Tim sosial akan menghubungi Anda untuk jadwal wawancara daring.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('13', '18', '2', '3.31', '7', '081211002208', 'Universitas Airlangga', 'Saya membutuhkan bantuan biaya pendidikan di semester akhir agar dapat menyelesaikan skripsi tepat waktu.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'revisi', 'sesuai', 'Scan KTM terpotong di bagian NIM.', 'Transkrip nilai jelas dan sesuai.', 'revisi', 'tahap_8', 'Mohon unggah ulang scan KTM utuh (tidak terpotong) agar proses verifikasi administrasi dapat dilanjutkan.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('14', '19', '3', '3.88', '5', '081211002209', 'Institut Teknologi Sepuluh Nopember', 'Saya memimpin komunitas robotika & IoT kampus dan sedang mengembangkan perangkat smart-farming untuk UMKM lokal.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM aktif sesuai.', 'IPK 3.88 terverifikasi.', 'diterima', 'tahap_14', 'Selamat! Anda terpilih sebagai Awardee Beasiswa Talenta Digital PT Karya Teknologi Mandiri. Bawa Bukti Lolos SIMBA untuk onboarding program inkubasi.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('15', '20', '3', '3.79', '3', '081211002210', 'Universitas Padjadjaran', 'Saya aktif menginisiasi kampanye literasi digital untuk pelajar SMA di Jawa Barat dan ingin memperluas dampaknya melalui mentoring industri.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid.', 'Transkrip semester 3 valid.', 'diterima', 'tahap_14', 'Selamat! Anda lolos seluruh tahapan seleksi PT Karya Teknologi Mandiri. Silakan cetak Bukti Lolos Seleksi melalui dasbor SIMBA.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('16', '21', '3', '3.71', '5', '081211002211', 'Telkom University', 'Saya mengembangkan aplikasi manajemen bank sampah berbasis web bersama tim BEM fakultas.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid.', 'Transkrip valid.', 'menunggu', 'tahap_13', 'Lolos Tes Logika Digital! Anda dijadwalkan masuk tahap Wawancara Panel Praktisi minggu depan.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('17', '23', '4', '3.83', '5', '081211002213', 'Universitas Hasanuddin', 'Saya ingin menggabungkan ilmu teknik sipil dengan pemetaan digital berbasis GIS untuk mitigasi bencana daerah pesisir.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM aktif terverifikasi.', 'Transkrip nilai IPK 3.83 terverifikasi.', 'diterima', 'tahap_3', 'Selamat! Anda resmi diterima pada program GoIndonesia Digital Scholars 2026. Unduh Bukti Lolos SIMBA untuk daftar ulang sebelum 25 Januari 2027.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('18', '24', '4', '3.69', '3', '081211002214', 'Universitas Udayana', 'Saya aktif di komunitas perempuan di bidang teknologi dan ingin membangun platform mentoring coding gratis.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM aktif valid.', 'Transkrip nilai valid.', 'menunggu', 'tahap_2', 'Berkas administrasi lengkap! Anda melaju ke Tahap 2: Wawancara & Uji Potensi bersama tim GoIndonesia Foundation.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('19', '22', '4', '3.64', '3', '081211002212', 'Universitas Katolik Soegijapranata', 'Saya ingin berkontribusi merancang antarmuka produk digital ramah disabilitas untuk pendidikan Indonesia.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'revisi', 'KTM terbaca jelas.', 'File transkrip belum mencantumkan tanda tangan/stempel kaprodi.', 'revisi', 'tahap_1', 'Mohon unggah ulang Transkrip Nilai resmi yang memuat stempel akademik agar dapat segera masuk tahap wawancara.', '2026-12-10 18:25:39', '2026-12-10 18:25:39'),
('20', '25', '4', '3.28', '7', '081211002215', 'Universitas Sumatera Utara', 'Saya tertarik pada analisis data sosial dan berharap dapat bergabung dalam program GoIndonesia Digital Scholars.', 'uploads/ktm/ktm_u5_1796891492_ce371676.jpeg', 'uploads/transkrip/transkrip_u5_1796891492_cbfa15c9.pdf', 'uploads/pendukung/pendukung_u5_1796889962_b04bf5d4.pdf', 'sesuai', 'sesuai', 'KTM valid.', 'Transkrip sesuai (IPK 3.28).', 'ditolak', 'tahap_3', 'Terima kasih atas partisipasi Anda. Saat ini Anda belum terpilih karena keterbatasan kuota tahap wawancara. Tetap semangat dan silakan melamar program mitra lain di SIMBA.', '2026-12-10 18:25:39', '2026-12-10 18:25:39');

-- --------------------------------------------------------
-- Table structure for table `log_verifikasi`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `log_verifikasi`;
CREATE TABLE `log_verifikasi` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_pendaftaran` int(11) NOT NULL,
  `id_admin` int(11) DEFAULT NULL,
  `tahap_sebelum` varchar(40) DEFAULT NULL,
  `tahap_sesudah` varchar(40) NOT NULL,
  `status_sebelum` varchar(30) DEFAULT NULL,
  `status_sesudah` varchar(30) NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_log`),
  KEY `id_pendaftaran` (`id_pendaftaran`),
  KEY `id_admin` (`id_admin`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `log_verifikasi` (`id_log`, `id_pendaftaran`, `id_admin`, `tahap_sebelum`, `tahap_sesudah`, `status_sebelum`, `status_sesudah`, `catatan`, `created_at`) VALUES
('1', '5', '7', 'tahap_1', 'tahap_1', 'menunggu', 'menunggu', NULL, '2026-12-10 15:10:10'),
('2', '5', '7', 'tahap_1', 'tahap_1', 'menunggu', 'menunggu', 'KTM (revisi): Mohon unggah ulang KTM & Transkrip yang lebih jelas\"', '2026-12-10 15:22:47'),
('3', '5', '7', 'tahap_1', 'tahap_1', 'menunggu', 'revisi', 'KTM (revisi): Mohon unggah ulang KTM & Transkrip yang lebih jelas\"', '2026-12-10 15:29:42'),
('4', '5', '7', 'tahap_1', 'tahap_4', 'menunggu', 'diterima', '\"Selamat! Harap bawa Bukti Lolos SIMBA ke kantor GoIndonesia Foundation maks 7 hari kerja untuk daftar ulang. | KTM (menunggu): Mohon unggah ulang KTM & Transkrip yang lebih jelas\"', '2026-12-10 15:32:43'),
('5', '6', '8', 'tahap_5', 'tahap_7', 'menunggu', 'diterima', 'Selamat! Anda dinyatakan LOLOS Beasiswa Prestasi Yayasan Cendekia Nusantara. Harap unduh Bukti Lolos SIMBA dan hadir pada sesi onboarding daring 5 Februari 2027.', '2026-12-10 18:25:39'),
('6', '7', '8', 'tahap_5', 'tahap_7', 'menunggu', 'diterima', 'Selamat! Anda diterima sebagai Awardee Beasiswa Prestasi 2026. Bawa Bukti Lolos Seleksi SIMBA untuk proses verifikasi rekening pencairan UKT.', '2026-12-10 18:25:39'),
('7', '8', '8', 'tahap_5', 'tahap_5', 'menunggu', 'revisi', 'Mohon unggah ulang Transkrip Nilai terbaru yang sudah distempel akademik untuk melanjutkan ke tahap wawancara.', '2026-12-10 18:25:39'),
('8', '9', '8', 'tahap_5', 'tahap_7', 'menunggu', 'ditolak', 'Mohon maaf, IPK saat ini (3.42) belum memenuhi syarat minimal Beasiswa Prestasi (3.50). Silakan coba jalur beasiswa lain yang sesuai di SIMBA.', '2026-12-10 18:25:39'),
('9', '10', '9', 'tahap_8', 'tahap_10', 'menunggu', 'diterima', 'Selamat! Anda resmi diterima sebagai Penerima Beasiswa Peduli Pendidikan Harapan Bangsa. Cetak Bukti Lolos untuk daftar ulang pencairan.', '2026-12-10 18:25:39'),
('10', '11', '9', 'tahap_8', 'tahap_10', 'menunggu', 'diterima', 'Selamat! Anda lolos seleksi penuh Lembaga Filantropi Harapan Bangsa. Silakan unduh Bukti Lolos Seleksi SIMBA sebagai syarat pencairan UKT.', '2026-12-10 18:25:39'),
('11', '12', '9', 'tahap_8', 'tahap_9', 'menunggu', 'menunggu', 'Berkas administrasi & SKTM lolos verifikasi. Tim sosial akan menghubungi Anda untuk jadwal wawancara daring.', '2026-12-10 18:25:39'),
('12', '13', '9', 'tahap_8', 'tahap_8', 'menunggu', 'revisi', 'Mohon unggah ulang scan KTM utuh (tidak terpotong) agar proses verifikasi administrasi dapat dilanjutkan.', '2026-12-10 18:25:39'),
('13', '14', '10', 'tahap_11', 'tahap_14', 'menunggu', 'diterima', 'Selamat! Anda terpilih sebagai Awardee Beasiswa Talenta Digital PT Karya Teknologi Mandiri. Bawa Bukti Lolos SIMBA untuk onboarding program inkubasi.', '2026-12-10 18:25:39'),
('14', '15', '10', 'tahap_11', 'tahap_14', 'menunggu', 'diterima', 'Selamat! Anda lolos seluruh tahapan seleksi PT Karya Teknologi Mandiri. Silakan cetak Bukti Lolos Seleksi melalui dasbor SIMBA.', '2026-12-10 18:25:39'),
('15', '16', '10', 'tahap_11', 'tahap_13', 'menunggu', 'menunggu', 'Lolos Tes Logika Digital! Anda dijadwalkan masuk tahap Wawancara Panel Praktisi minggu depan.', '2026-12-10 18:25:39'),
('16', '17', '7', 'tahap_1', 'tahap_3', 'menunggu', 'diterima', 'Selamat! Anda resmi diterima pada program GoIndonesia Digital Scholars 2026. Unduh Bukti Lolos SIMBA untuk daftar ulang sebelum 25 Januari 2027.', '2026-12-10 18:25:39'),
('17', '18', '7', 'tahap_1', 'tahap_2', 'menunggu', 'menunggu', 'Berkas administrasi lengkap! Anda melaju ke Tahap 2: Wawancara & Uji Potensi bersama tim GoIndonesia Foundation.', '2026-12-10 18:25:39'),
('18', '19', '7', 'tahap_1', 'tahap_1', 'menunggu', 'revisi', 'Mohon unggah ulang Transkrip Nilai resmi yang memuat stempel akademik agar dapat segera masuk tahap wawancara.', '2026-12-10 18:25:39'),
('19', '20', '7', 'tahap_1', 'tahap_3', 'menunggu', 'ditolak', 'Terima kasih atas partisipasi Anda. Saat ini Anda belum terpilih karena keterbatasan kuota tahap wawancara. Tetap semangat dan silakan melamar program mitra lain di SIMBA.', '2026-12-10 18:25:39');

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
