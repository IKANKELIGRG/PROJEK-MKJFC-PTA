-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 09:01 AM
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
(10, 1, 1, '2026-11-06', '16:30:00', '18:00:00', 'Padang 1', 'U10', 'mantapkan lagi training', 'Scheduled'),
(11, 1, 1, '2026-11-17', '17:00:00', '18:00:00', 'Padang 1', 'U12', 'Untuk game nnti', 'Scheduled'),
(12, 1, 1, '2026-11-19', '17:00:00', '18:30:00', 'Padang 1', 'U10', '', 'Scheduled'),
(13, 1, 2, '2026-11-20', '17:00:00', '18:30:00', 'Padang 2', 'U12', '', 'Scheduled');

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
(1, 'Coach Padhli', 'coach_padhli', 'padhli@mkjfc.com', '$2y$10$0u/uVvzU2LtWD1DeIIuwEO9zhxJnYF5F9WTBA6QY/Qo2CsQjWmeAq', 'Ketua Jurulatih', '019-699-7084', 'License C', 'Active', '2026-10-11'),
(2, 'Muhammad Bazli Syahmi Bin Padhli', 'baz_keli', 'bazlisyahmi23@gmail.com', '$2y$10$phcEBkWIwFU6ZFlsPDLABePvn0EGNNzx7Tbd1gyV2025gJ5wCEhtC', 'Assistant Coach', '019-699-7084', 'license c', 'Active', '2026-11-11');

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
(12, 28, 5, 1, '2026-11-01', 'Present', ''),
(13, 31, 5, 1, '2026-11-01', 'Present', ''),
(14, 26, 5, 1, '2026-11-01', 'Present', ''),
(15, 21, 5, 1, '2026-11-01', 'Present', ''),
(16, 25, 5, 1, '2026-11-01', 'Present', ''),
(17, 32, 5, 1, '2026-11-01', 'Present', ''),
(18, 27, 5, 1, '2026-11-01', 'Present', ''),
(19, 33, 5, 1, '2026-11-01', 'Present', ''),
(20, 30, 5, 1, '2026-11-01', 'Present', ''),
(21, 23, 5, 1, '2026-11-01', 'Present', ''),
(22, 22, 5, 1, '2026-11-01', 'Present', ''),
(23, 24, 5, 1, '2026-11-01', 'Present', ''),
(24, 29, 5, 1, '2026-11-01', 'Present', ''),
(25, 38, 7, 1, '2026-11-03', 'Absent', ''),
(26, 37, 7, 1, '2026-11-03', 'Present', ''),
(27, 45, 7, 1, '2026-11-03', 'Present', ''),
(28, 48, 7, 1, '2026-11-03', 'Present', ''),
(29, 41, 7, 1, '2026-11-03', 'Present', ''),
(30, 43, 7, 1, '2026-11-03', 'Present', ''),
(31, 44, 7, 1, '2026-11-03', 'Present', ''),
(32, 56, 7, 1, '2026-11-03', 'Present', ''),
(33, 34, 7, 1, '2026-11-03', 'Present', ''),
(34, 54, 7, 1, '2026-11-03', 'Present', ''),
(35, 53, 7, 1, '2026-11-03', 'Present', ''),
(36, 52, 7, 1, '2026-11-03', 'Present', ''),
(37, 46, 7, 1, '2026-11-03', 'Present', ''),
(38, 47, 7, 1, '2026-11-03', 'Present', ''),
(39, 36, 7, 1, '2026-11-03', 'Present', ''),
(40, 55, 7, 1, '2026-11-03', 'Present', ''),
(41, 40, 7, 1, '2026-11-03', 'Present', ''),
(42, 35, 7, 1, '2026-11-03', 'Present', ''),
(43, 51, 7, 1, '2026-11-03', 'Present', ''),
(44, 42, 7, 1, '2026-11-03', 'Present', ''),
(45, 49, 7, 1, '2026-11-03', 'Present', ''),
(46, 39, 7, 1, '2026-11-03', 'Present', ''),
(47, 50, 7, 1, '2026-11-03', 'Present', '');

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
(3, 1, 'Expense', 'Peralatan', 200.00, 'Tunai', 'Bola latihan', '2026-11-06'),
(4, 1, 'Income', 'Yuran', 50.00, 'Tunai', 'ayah naim', '2026-11-13'),
(5, 1, 'Expense', 'Lain-lain', 20.00, 'Tunai', 'bayar duit makan', '2026-11-13'),
(6, 1, 'Income', 'Yuran', 30.00, 'Tunai', 'yuran', '2026-11-16'),
(7, 1, 'Expense', 'Peralatan', 100.00, 'Tunai', 'beli bola', '2026-11-16');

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
(12, 10, 'Tactical Small Sided', '5v5 Positional focus, Scrimmage'),
(15, 11, 'Physical Fitness', 'Agility, Sprinting, Plyometrics'),
(16, 11, 'Passing Drill', 'One-touch, Accuracy, Long passing'),
(17, 11, 'Shooting & Finishing', 'Volleys, Penalties, Clinical finishing'),
(18, 13, 'Physical Fitness', 'Agility, Sprinting, Plyometrics'),
(19, 13, 'Passing Drill', 'One-touch, Accuracy, Long passing'),
(20, 13, 'Shooting & Finishing', 'Volleys, Penalties, Clinical finishing');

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
(21, 1, 'HAFIZ MUHAMMAD AALI BIN HANAFI', NULL, NULL, 'U8', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(22, 1, 'MUHAMMAD SYAHMIE RIFQI BIN FAINIZAM', NULL, NULL, 'U8', 'Left Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(23, 1, 'MUHAMMAD NAUFAL MIKAIL BIN MOHAMAD RAHIM', NULL, NULL, 'U8', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(24, 1, 'MUHAMMAD UWAIS FAHRI BIN FAIZ', NULL, NULL, 'U8', 'Goalkeeper', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(25, 1, 'MOHD NAHIZ BIN ZAMRI', NULL, NULL, 'U8', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(26, 1, 'AMMAR ZHAFRAN BIN MUHAMMAD EFFANDY', NULL, NULL, 'U8', 'Right Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(27, 1, 'MUHAMMAD DANISH ISYRAF BIN MOHD FAIRU', NULL, NULL, 'U8', 'Left Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(28, 1, 'ADAM YUSUF BIN MUHAMMAD HARIZ', NULL, NULL, 'U8', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(29, 1, 'SUFI RAYYAN BIN MUHAMMAD HARIZ', NULL, NULL, 'U8', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(30, 1, 'MUHAMMAD MUSA ALAUDDIN BIN ABDUL HALIM', NULL, NULL, 'U8', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(31, 1, 'AHMAD DILFIY DARWISY BIN RAZLAN', NULL, NULL, 'U8', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(32, 1, 'MUHAMMAD AISH ARYAN BIN IFFINDI', NULL, NULL, 'U8', 'Right Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(33, 1, 'MUHAMMAD HARRAZ BIN MUHAMMAD HAFIZUDDIN', NULL, NULL, 'U8', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(34, 1, 'MUHAMMAD AIMAN RIZQIN B. JALUDIN', NULL, NULL, 'U10', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(35, 1, 'MUHAMMAD IRFAN AMSYAR BIN MUHD AZMAN', NULL, NULL, 'U10', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(36, 1, 'MUHAMMAD ARMAN ARYAN BIN MOHD IRFAN FAYYADH', NULL, NULL, 'U10', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(37, 1, 'IKLIL AMZAR BIN ZARDANUSSA', NULL, NULL, 'U10', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(38, 1, 'AHMAD ADAM BIN AHMAD FARIS', NULL, NULL, 'U10', 'Goalkeeper', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(39, 1, 'WAN AHMAD ADIB ALHAQQ', NULL, NULL, 'U10', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(40, 1, 'MUHAMMAD HARRAZ NAUFAL BIN MOHD BAHARIN', NULL, NULL, 'U10', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(41, 1, 'MOHD SAFWAN WASIH BIN ABDUL WAHAB', NULL, NULL, 'U10', 'Right Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(42, 1, 'SYED KHALEEF BIN SYED BADRUL IKHWAN', NULL, NULL, 'U10', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(43, 1, 'MOHD SYAHMI IRHAM BIN MOHD SAIFULLAH', NULL, NULL, 'U10', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(44, 1, 'MOHD SYAHMIL IRHAM BIN MOHD SAIFULLAH', NULL, NULL, 'U10', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(45, 1, 'MOHAMAD IZZUE FIRMAN BIN MOHD FAIZAL', NULL, NULL, 'U10', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(46, 1, 'MUHAMMAD AQID ASYRAF BIN ABDULLAH', NULL, NULL, 'U10', 'Goalkeeper', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(47, 1, 'MUHAMMAD AQIL HADIF BIN MOHAMMAD TARMIZI', NULL, NULL, 'U10', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(48, 1, 'MOHD HAFIZ IMAN BIN MOHD AZHAR', NULL, NULL, 'U10', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(49, 1, 'TAHAAM AHMAD BIN MOHAMMAD AZEEM', NULL, NULL, 'U10', 'Goalkeeper', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(50, 1, 'WAN MUHAMMAD UMAR BIN WAN MAYAMINAZMI', NULL, NULL, 'U10', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(51, 1, 'MUHAMMAD KHAIRIL HARRAZ BIN ZAMZURI', NULL, NULL, 'U10', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(52, 1, 'MUHAMMAD AMIRUL ARSYAD', NULL, NULL, 'U10', 'Left Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(53, 1, 'MUHAMMAD AMIRUL ARSYAD', NULL, NULL, 'U10', 'Left Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(54, 1, 'MUHAMMAD AISH LUTFI BIN IFFINDI', NULL, NULL, 'U10', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(55, 1, 'MUHAMMAD FAZROY BIN MUHD YADIY', NULL, NULL, 'U10', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(56, 1, 'MUHAMAD HARRAZ MIKAEL BIN MOHD KAMARUZAMAN', NULL, NULL, 'U10', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(57, 1, 'MUHAMMAD NAUFAL RAYQAL BIN MOHAMED SAIFUL', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(58, 1, 'MUHAMMAD AFIQ DARWISY BIN NORHAZIMI', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(59, 1, 'MUHAMMAD ADAM MUQHRIZ BIN MOHAMAD NAWI', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(60, 1, 'MUHAMMAD AMMAR DANIAL BIN JOHARI', NULL, NULL, 'U12', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(61, 1, 'ABDUL MUIZ BIN MOHD FAISAL', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(62, 1, 'MUHAMAD HADIF AMSYAR BIN MOHD IRFAN FITRI', NULL, NULL, 'U12', 'Right Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(63, 1, 'MUHAMMAD WAFIY HAMIZAN BIN PADHLI', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(64, 1, 'MUHAMMAD RAFAIE WAFIY BIN FAINIZAM', NULL, NULL, 'U12', 'Right Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(65, 1, 'MUHAMMAD AMMAR BIN MOHD NORISAM', NULL, NULL, 'U12', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(66, 1, 'MUHAMMAD ZARIF BIN MOHD KHAIRUDIN', NULL, NULL, 'U12', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(67, 1, 'MUHAMMAD SHAQIF IMAN BIN MD ROSMIZI', NULL, NULL, 'U12', 'Left Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(68, 1, 'AHMAD AQIL ZIQRI BIN SAMSUL@YUSSOF', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(69, 1, 'MUHAMMAD AR RAYYAN MIKAIL BIN YAPAISAL', NULL, NULL, 'U12', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(70, 1, 'MUHAMMAD ATTAULLAH BIN MOHD ZAKUAN', NULL, NULL, 'U12', 'Right Winger', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(71, 1, 'ABDULLAH MUIZ BIN MOHD FADLY', NULL, NULL, 'U12', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(72, 1, 'AMMAR MUHAYMEEN BIN CHE MOHD AZMIZI', NULL, NULL, 'U12', 'Goalkeeper', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(73, 1, 'MUHAMMAD IRFAN NAUFAL BIN MOHD HAFIZ', NULL, NULL, 'U12', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(74, 1, 'WAN MOHD RAMADHAN', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(75, 1, 'MUHAMMAD IFFAQ FIRDAUS BIN MOHD IKQWAN FAIZ', NULL, NULL, 'U12', 'Midfielder', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(76, 1, 'MUHAMMAD ADAM IRSYAD B. MUHAMMAD ANUWAR', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(77, 1, 'SHAHUSNI', NULL, NULL, 'U12', 'Defender', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(78, 1, 'MOHAMAD ZARIF BIN MOHD ZAID', NULL, NULL, 'U12', 'Striker', NULL, NULL, NULL, NULL, NULL, 'Active', '2026-11-14'),
(79, 1, 'CHUCHANO', NULL, NULL, 'U12', 'Striker', 7, 'AIDY', NULL, 'SUNGAI BESI', 'CACAT', 'Active', '2026-11-16');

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
  MODIFY `id_jadual` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `tbl_jurulatih`
--
ALTER TABLE `tbl_jurulatih`
  MODIFY `id_jurulatih` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tbl_kehadiran`
--
ALTER TABLE `tbl_kehadiran`
  MODIFY `id_kehadiran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `tbl_kewangan`
--
ALTER TABLE `tbl_kewangan`
  MODIFY `id_kewangan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tbl_lineup`
--
ALTER TABLE `tbl_lineup`
  MODIFY `id_lineup` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_modul_latihan`
--
ALTER TABLE `tbl_modul_latihan`
  MODIFY `id_modul` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `tbl_pemain`
--
ALTER TABLE `tbl_pemain`
  MODIFY `id_pemain` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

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
