-- Jadual baru untuk fungsi Lupa / Reset Kata Laluan.
-- Jalankan sekali dalam phpMyAdmin (database mkjfc_db) > tab SQL.
-- Token sebenar TIDAK disimpan; hanya hash SHA-256 dia, supaya kalau database bocor
-- pautan reset tak boleh digunakan.
CREATE TABLE `tbl_reset_kata_laluan` (
  `id_reset` int(11) NOT NULL AUTO_INCREMENT,
  `peranan` varchar(20) NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `tamat_tempoh` datetime NOT NULL,
  `dicipta` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_reset`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `pengguna` (`peranan`,`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
