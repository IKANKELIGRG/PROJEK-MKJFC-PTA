-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 08, 2026 at 12:58 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.3.31

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mkjfc_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbl_jadual_latihan`
--

CREATE TABLE `tbl_jadual_latihan` (
  `id_jadual` int(11) NOT NULL,
  `id_pengurusan` int(11) NOT NULL,
  `id_jurulatih` int(11) NOT NULL,
  `tarikh` date DEFAULT NULL,
  `masa_mula` time DEFAULT NULL,
  `masa_tamat` time DEFAULT NULL,
  `nama_padang` varchar(50) DEFAULT NULL,
  `kumpulan_umur` varchar(10) DEFAULT NULL,
  `nota` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_jadual_latihan`
--

INSERT INTO `tbl_jadual_latihan` (`id_jadual`, `id_pengurusan`, `id_jurulatih`, `tarikh`, `masa_mula`, `masa_tamat`, `nama_padang`, `kumpulan_umur`, `nota`, `status`) VALUES
(1, 1, 1, '2026-10-31', '17:00:00', '18:30:00', 'Padang 1', 'U12', NULL, 'Completed'),
(2, 1, 1, '2026-11-01', '17:00:00', '18:30:00', 'Padang 1', 'U12', 'ajar anak anak orang supaya padu', 'Scheduled'),
(3, 1, 1, '2026-11-02', '17:00:00', '18:30:00', 'Padang 2', 'U12', NULL, 'Scheduled'),
(4, 1, 1, '2026-10-31', '16:00:00', '17:30:00', 'Padang 2', 'U8', NULL, 'Completed'),
(5, 1, 1, '2026-11-01', '16:00:00', '17:30:00', 'Padang 2', 'U8', NULL, 'Scheduled'),
(6, 1, 1, '2026-11-01', '18:30:00', '20:00:00', 'Padang 1', 'U15', NULL, 'Scheduled'),
(7, 1, 1, '2026-11-03', '16:30:00', '18:00:00', 'Padang 1', 'U10', NULL, 'Scheduled'),
(8, 1, 1, '2026-11-04', '17:00:00', '18:30:00', 'Padang 1', 'U12', NULL, 'Scheduled'),
(9, 1, 1, '2026-11-05', '17:00:00', '18:30:00', 'Padang 2', 'U12', NULL, 'Scheduled'),
(10, 1, 1, '2026-11-06', '16:30:00', '18:00:00', 'Padang 1', 'U10', 'mantapkan lagi training', 'Scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_jurulatih`
--

CREATE TABLE `tbl_jurulatih` (
  `id_jurulatih` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `kata_laluan` varchar(255) NOT NULL,
  `peranan` varchar(50) DEFAULT NULL,
  `no_telefon` varchar(20) DEFAULT NULL,
  `lesen` varchar(50) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Active',
  `tarikh_daftar` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_jurulatih`
--

INSERT INTO `tbl_jurulatih` (`id_jurulatih`, `nama`, `username`, `email`, `kata_laluan`, `peranan`, `no_telefon`, `lesen`, `status`, `tarikh_daftar`) VALUES
(1, 'Coach Padhli', 'coach_padhli', 'padhli@mkjfc.com', '$2y$10$0u/uVvzU2LtWD1DeIIuwEO9zhxJnYF5F9WTBA6QY/Qo2CsQjWmeAq', 'Ketua Jurulatih', '019-699-7084', 'License C', 'Active', '2026-10-11');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_kehadiran`
--

CREATE TABLE `tbl_kehadiran` (
  `id_kehadiran` int(11) NOT NULL,
  `id_pemain` int(11) NOT NULL,
  `id_jadual` int(11) NOT NULL,
  `id_jurulatih` int(11) NOT NULL,
  `tarikh` date DEFAULT NULL,
  `status` varchar(10) DEFAULT NULL,
  `nota` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_kehadiran`
--

INSERT INTO `tbl_kehadiran` (`id_kehadiran`, `id_pemain`, `id_jadual`, `id_jurulatih`, `tarikh`, `status`, `nota`) VALUES
(5, 2, 6, 1, '2026-11-01', 'Present', ''),
(6, 17, 6, 1, '2026-11-01', 'Present', ''),
(7, 1, 6, 1, '2026-11-01', 'Present', ''),
(8, 16, 6, 1, '2026-11-01', 'Present', ''),
(9, 5, 7, 1, '2026-11-03', 'Present', ''),
(10, 10, 7, 1, '2026-11-03', 'Present', ''),
(11, 11, 7, 1, '2026-11-03', 'Present', '');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_kewangan`
--

CREATE TABLE `tbl_kewangan` (
  `id_kewangan` int(11) NOT NULL,
  `id_pengurusan` int(11) NOT NULL,
  `jenis` varchar(10) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `jumlah` decimal(10,2) DEFAULT NULL,
  `cara_bayaran` varchar(30) DEFAULT NULL,
  `penerangan` text DEFAULT NULL,
  `tarikh` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_kewangan`
--

INSERT INTO `tbl_kewangan` (`id_kewangan`, `id_pengurusan`, `jenis`, `kategori`, `jumlah`, `cara_bayaran`, `penerangan`, `tarikh`) VALUES
(1, 1, 'Income', 'Yuran', 500.00, 'Tunai', 'Yuran bulan ini', '2026-11-06'),
(2, 1, 'Income', 'Penajaan', 250.50, 'Bank', 'Tajaan', '2026-11-06'),
(3, 1, 'Expense', 'Peralatan', 200.00, 'Tunai', 'Bola latihan', '2026-11-06');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_lineup`
--

CREATE TABLE `tbl_lineup` (
  `id_lineup` int(11) NOT NULL,
  `id_taktikal` int(11) NOT NULL,
  `id_pemain` int(11) NOT NULL,
  `posisi_lineup` varchar(20) DEFAULT NULL,
  `jenis` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_modul_latihan`
--

CREATE TABLE `tbl_modul_latihan` (
  `id_modul` int(11) NOT NULL,
  `id_jadual` int(11) NOT NULL,
  `nama_modul` varchar(100) DEFAULT NULL,
  `penerangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_modul_latihan`
--

INSERT INTO `tbl_modul_latihan` (`id_modul`, `id_jadual`, `nama_modul`, `penerangan`) VALUES
(2, 2, 'Physical Fitness', 'Agility, Sprinting, Plyometrics'),
(3, 2, 'Dynamic Warm-up', 'Mobility, Light cardio, Activation'),
(4, 2, 'Ball Control', 'Dribbling, Close touch, Juggling'),
(5, 2, 'Passing Drill', 'One-touch, Accuracy, Long passing'),
(6, 2, 'Shooting & Finishing', 'Volleys, Penalties, Clinical finishing'),
(7, 2, 'Tactical Small Sided', '5v5 Positional focus, Scrimmage'),
(11, 10, 'Shooting & Finishing', 'Volleys, Penalties, Clinical finishing'),
(12, 10, 'Tactical Small Sided', '5v5 Positional focus, Scrimmage');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pemain`
--

CREATE TABLE `tbl_pemain` (
  `id_pemain` int(11) NOT NULL,
  `id_pengurusan` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `no_ic` varchar(20) DEFAULT NULL,
  `tarikh_lahir` date DEFAULT NULL,
  `kumpulan_umur` varchar(10) DEFAULT NULL,
  `posisi` varchar(50) DEFAULT NULL,
  `no_jersi` int(11) DEFAULT NULL,
  `nama_penjaga` varchar(100) DEFAULT NULL,
  `no_telefon_penjaga` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `nota_perubatan` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Active',
  `tarikh_daftar` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pemain`
--

INSERT INTO `tbl_pemain` (`id_pemain`, `id_pengurusan`, `nama`, `no_ic`, `tarikh_lahir`, `kumpulan_umur`, `posisi`, `no_jersi`, `nama_penjaga`, `no_telefon_penjaga`, `alamat`, `nota_perubatan`, `status`, `tarikh_daftar`) VALUES
(1, 1, 'Adam Mikail', '120101-01-0001', NULL, 'U15', 'Center Mid (CM)', 8, NULL, NULL, NULL, NULL, 'Active', '2026-11-01'),
(2, 1, 'Haziq Danial', '120202-02-0002', NULL, 'U15', 'Defender (CB)', 4, NULL, NULL, NULL, NULL, 'Active', '2026-11-01'),
(3, 1, 'Irfan Hakim', '140303-03-0003', NULL, 'U12', 'Striker (ST)', 9, NULL, NULL, NULL, NULL, 'Active', '2026-11-01'),
(4, 1, 'Syafiq Aiman', '140404-04-0004', NULL, 'U12', 'Goalkeeper (GK)', 1, NULL, NULL, NULL, NULL, 'Active', '2026-11-01'),
(5, 1, 'Danish Rayyan', '160505-05-0005', NULL, 'U10', 'Winger (RW)', 7, NULL, NULL, NULL, NULL, 'Active', '2026-11-01'),
(6, 1, 'Ariff Zikri', '180606-06-0006', NULL, 'U8', 'Midfielder', 10, NULL, NULL, NULL, NULL, 'Inactive', '2026-11-01'),
(7, 1, 'Ariff Zikri', '180612-10-0101', '2018-06-12', 'U8', 'Midfielder (CM)', 10, 'Zulkifli Hassan', '012-3456781', NULL, NULL, 'Active', '2026-11-01'),
(8, 1, 'Hafiz Rayyan', '190305-10-0102', '2019-03-05', 'U8', 'Goalkeeper (GK)', 1, 'Norhayati Ismail', '012-3456782', NULL, NULL, 'Active', '2026-11-01'),
(9, 1, 'Aidy Ilham', '181120-10-0103', '2018-11-20', 'U8', 'Defender (CB)', 4, 'Mohd Yusof', '012-3456783', NULL, NULL, 'Suspended', '2026-11-01'),
(10, 1, 'Danish Rayyan', '160505-10-0201', '2016-05-05', 'U10', 'Winger (RW)', 7, 'Azman Rahim', '013-4567891', NULL, NULL, 'Active', '2026-11-01'),
(11, 1, 'Wafiy Hamizan', '170818-10-0202', '2017-08-18', 'U10', 'Winger (LW)', 11, 'Salmah Abdullah', '013-4567892', NULL, NULL, 'Active', '2026-11-01'),
(12, 1, 'Irfan Hakim', '140303-10-0301', '2014-03-03', 'U12', 'Striker (ST)', 9, 'Hakimi Omar', '014-5678901', NULL, NULL, 'Active', '2026-11-01'),
(13, 1, 'Syafiq Aiman', '140914-10-0302', '2014-09-14', 'U12', 'Goalkeeper (GK)', 1, 'Aminah Jaafar', '014-5678902', NULL, NULL, 'Active', '2026-11-01'),
(14, 1, 'Zaid Ridzuan', '150227-10-0303', '2015-02-27', 'U12', 'Midfielder (CM)', 8, 'Ridzuan Ali', '014-5678903', NULL, NULL, 'Active', '2026-11-01'),
(15, 1, 'Naim Fitri', '141130-10-0304', '2014-11-30', 'U12', 'Defender (CB)', 4, 'Fitri Mahmud', '014-5678904', NULL, NULL, 'Inactive', '2026-11-01'),
(16, 1, 'Adam Mikail', '120101-10-0401', '2012-01-01', 'U15', 'Midfielder (CM)', 8, 'Mikail Daud', '016-6789011', NULL, NULL, 'Active', '2026-11-01'),
(17, 1, 'Haziq Danial', '120716-10-0402', '2012-07-16', 'U15', 'Defender (CB)', 4, 'Danial Samad', '016-6789012', NULL, NULL, 'Active', '2026-11-01'),
(18, 1, 'Luqman Hakim', '110422-10-0403', '2011-04-22', 'U15', 'Defender (RB)', 2, 'Hakim Ariffin', '016-6789013', NULL, NULL, 'Injured', '2026-11-01');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pengurusan`
--

CREATE TABLE `tbl_pengurusan` (
  `id_pengurusan` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `kata_laluan` varchar(255) NOT NULL,
  `jawatan` varchar(50) DEFAULT NULL,
  `no_telefon` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pengurusan`
--

INSERT INTO `tbl_pengurusan` (`id_pengurusan`, `nama`, `email`, `kata_laluan`, `jawatan`, `no_telefon`) VALUES
(1, 'Admin MKJ', 'admin@mkjfc.com', '$2y$10$vuNTU0WkMKcIDSKlvPUd9uX45ZkCXpLVbM3AaEhOPyROyWtIVYFqa', 'Pengurus', '019-699-7084');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_statistik`
--

CREATE TABLE `tbl_statistik` (
  `id_statistik` int(11) NOT NULL,
  `id_pemain` int(11) NOT NULL,
  `id_jurulatih` int(11) NOT NULL,
  `perlawanan` int(11) DEFAULT 0,
  `gol` int(11) DEFAULT 0,
  `assist` int(11) DEFAULT 0,
  `shooting` tinyint(4) DEFAULT 0,
  `passing` tinyint(4) DEFAULT 0,
  `ball_control` tinyint(4) DEFAULT 0,
  `tactical` tinyint(4) DEFAULT 0,
  `stamina` tinyint(4) DEFAULT 0,
  `kekuatan` text DEFAULT NULL,
  `kelemahan` text DEFAULT NULL,
  `komen_jurulatih` text DEFAULT NULL,
  `tarikh_kemaskini` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_taktikal`
--

CREATE TABLE `tbl_taktikal` (
  `id_taktikal` int(11) NOT NULL,
  `id_jurulatih` int(11) NOT NULL,
  `nama_perlawanan` varchar(100) DEFAULT NULL,
  `kumpulan_umur` varchar(10) DEFAULT NULL,
  `formasi` varchar(20) DEFAULT NULL,
  `nota_taktikal` text DEFAULT NULL,
  `tarikh` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_jadual_latihan`
--
ALTER TABLE `tbl_jadual_latihan`
  ADD PRIMARY KEY (`id_jadual`),
  ADD KEY `id_pengurusan` (`id_pengurusan`),
  ADD KEY `id_jurulatih` (`id_jurulatih`);

--
-- Indexes for table `tbl_jurulatih`
--
ALTER TABLE `tbl_jurulatih`
  ADD PRIMARY KEY (`id_jurulatih`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `tbl_kehadiran`
--
ALTER TABLE `tbl_kehadiran`
  ADD PRIMARY KEY (`id_kehadiran`),
  ADD KEY `id_pemain` (`id_pemain`),
  ADD KEY `id_jadual` (`id_jadual`),
  ADD KEY `id_jurulatih` (`id_jurulatih`);

--
-- Indexes for table `tbl_kewangan`
--
ALTER TABLE `tbl_kewangan`
  ADD PRIMARY KEY (`id_kewangan`),
  ADD KEY `id_pengurusan` (`id_pengurusan`);

--
-- Indexes for table `tbl_lineup`
--
ALTER TABLE `tbl_lineup`
  ADD PRIMARY KEY (`id_lineup`),
  ADD KEY `id_taktikal` (`id_taktikal`),
  ADD KEY `id_pemain` (`id_pemain`);

--
-- Indexes for table `tbl_modul_latihan`
--
ALTER TABLE `tbl_modul_latihan`
  ADD PRIMARY KEY (`id_modul`),
  ADD KEY `id_jadual` (`id_jadual`);

--
-- Indexes for table `tbl_pemain`
--
ALTER TABLE `tbl_pemain`
  ADD PRIMARY KEY (`id_pemain`),
  ADD KEY `id_pengurusan` (`id_pengurusan`);

--
-- Indexes for table `tbl_pengurusan`
--
ALTER TABLE `tbl_pengurusan`
  ADD PRIMARY KEY (`id_pengurusan`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `tbl_statistik`
--
ALTER TABLE `tbl_statistik`
  ADD PRIMARY KEY (`id_statistik`),
  ADD KEY `id_pemain` (`id_pemain`),
  ADD KEY `id_jurulatih` (`id_jurulatih`);

--
-- Indexes for table `tbl_taktikal`
--
ALTER TABLE `tbl_taktikal`
  ADD PRIMARY KEY (`id_taktikal`),
  ADD KEY `id_jurulatih` (`id_jurulatih`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tbl_jadual_latihan`
--
ALTER TABLE `tbl_jadual_latihan`
  MODIFY `id_jadual` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `tbl_jurulatih`
--
ALTER TABLE `tbl_jurulatih`
  MODIFY `id_jurulatih` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tbl_kehadiran`
--
ALTER TABLE `tbl_kehadiran`
  MODIFY `id_kehadiran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `tbl_kewangan`
--
ALTER TABLE `tbl_kewangan`
  MODIFY `id_kewangan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tbl_lineup`
--
ALTER TABLE `tbl_lineup`
  MODIFY `id_lineup` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_modul_latihan`
--
ALTER TABLE `tbl_modul_latihan`
  MODIFY `id_modul` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `tbl_pemain`
--
ALTER TABLE `tbl_pemain`
  MODIFY `id_pemain` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `tbl_pengurusan`
--
ALTER TABLE `tbl_pengurusan`
  MODIFY `id_pengurusan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tbl_statistik`
--
ALTER TABLE `tbl_statistik`
  MODIFY `id_statistik` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_taktikal`
--
ALTER TABLE `tbl_taktikal`
  MODIFY `id_taktikal` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tbl_jadual_latihan`
--
ALTER TABLE `tbl_jadual_latihan`
  ADD CONSTRAINT `tbl_jadual_latihan_ibfk_1` FOREIGN KEY (`id_pengurusan`) REFERENCES `tbl_pengurusan` (`id_pengurusan`),
  ADD CONSTRAINT `tbl_jadual_latihan_ibfk_2` FOREIGN KEY (`id_jurulatih`) REFERENCES `tbl_jurulatih` (`id_jurulatih`);

--
-- Constraints for table `tbl_kehadiran`
--
ALTER TABLE `tbl_kehadiran`
  ADD CONSTRAINT `tbl_kehadiran_ibfk_1` FOREIGN KEY (`id_pemain`) REFERENCES `tbl_pemain` (`id_pemain`),
  ADD CONSTRAINT `tbl_kehadiran_ibfk_2` FOREIGN KEY (`id_jadual`) REFERENCES `tbl_jadual_latihan` (`id_jadual`),
  ADD CONSTRAINT `tbl_kehadiran_ibfk_3` FOREIGN KEY (`id_jurulatih`) REFERENCES `tbl_jurulatih` (`id_jurulatih`);

--
-- Constraints for table `tbl_kewangan`
--
ALTER TABLE `tbl_kewangan`
  ADD CONSTRAINT `tbl_kewangan_ibfk_1` FOREIGN KEY (`id_pengurusan`) REFERENCES `tbl_pengurusan` (`id_pengurusan`);

--
-- Constraints for table `tbl_lineup`
--
ALTER TABLE `tbl_lineup`
  ADD CONSTRAINT `tbl_lineup_ibfk_1` FOREIGN KEY (`id_taktikal`) REFERENCES `tbl_taktikal` (`id_taktikal`),
  ADD CONSTRAINT `tbl_lineup_ibfk_2` FOREIGN KEY (`id_pemain`) REFERENCES `tbl_pemain` (`id_pemain`);

--
-- Constraints for table `tbl_modul_latihan`
--
ALTER TABLE `tbl_modul_latihan`
  ADD CONSTRAINT `tbl_modul_latihan_ibfk_1` FOREIGN KEY (`id_jadual`) REFERENCES `tbl_jadual_latihan` (`id_jadual`);

--
-- Constraints for table `tbl_pemain`
--
ALTER TABLE `tbl_pemain`
  ADD CONSTRAINT `tbl_pemain_ibfk_1` FOREIGN KEY (`id_pengurusan`) REFERENCES `tbl_pengurusan` (`id_pengurusan`);

--
-- Constraints for table `tbl_statistik`
--
ALTER TABLE `tbl_statistik`
  ADD CONSTRAINT `tbl_statistik_ibfk_1` FOREIGN KEY (`id_pemain`) REFERENCES `tbl_pemain` (`id_pemain`),
  ADD CONSTRAINT `tbl_statistik_ibfk_2` FOREIGN KEY (`id_jurulatih`) REFERENCES `tbl_jurulatih` (`id_jurulatih`);

--
-- Constraints for table `tbl_taktikal`
--
ALTER TABLE `tbl_taktikal`
  ADD CONSTRAINT `tbl_taktikal_ibfk_1` FOREIGN KEY (`id_jurulatih`) REFERENCES `tbl_jurulatih` (`id_jurulatih`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
