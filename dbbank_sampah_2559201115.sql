-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 22 Des 2026 pada 02.36
-- Versi server: 10.11.16-MariaDB
-- Versi PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `dbbank_sampah_2559201115`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_detail_storan_1115`
--

CREATE TABLE `tbl_detail_storan_1115` (
  `id_detail` varchar(10) NOT NULL,
  `id_storan` varchar(10) NOT NULL,
  `kode_sampah` varchar(10) NOT NULL,
  `berat_kg` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_detail_storan_1115`
--

INSERT INTO `tbl_detail_storan_1115` (`id_detail`, `id_storan`, `kode_sampah`, `berat_kg`) VALUES
('1', '1', 'SMP01', 2),
('2', '1', 'SMP02', 3);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_hadiah_1115`
--

CREATE TABLE `tbl_hadiah_1115` (
  `kode_hadiah` varchar(10) NOT NULL,
  `nama_hadiah` varchar(50) NOT NULL,
  `stok` decimal(10,2) NOT NULL,
  `poin_tukar` decimal(10,2) NOT NULL,
  `status` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_hadiah_1115`
--

INSERT INTO `tbl_hadiah_1115` (`kode_hadiah`, `nama_hadiah`, `stok`, `poin_tukar`, `status`) VALUES
('HDH01', 'Minyak Goreng 1L', 10.00, 2000.00, 'Tersedia'),
('HDH02', 'Gula Pasir 1Kg', 15.00, 1500.00, 'Habis');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_jenis_sampah_1115`
--

CREATE TABLE `tbl_jenis_sampah_1115` (
  `kode_sampah` varchar(10) NOT NULL,
  `nama_sampah` varchar(50) NOT NULL,
  `satuan` int(11) NOT NULL,
  `poin_per_kg` int(11) NOT NULL,
  `status` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_jenis_sampah_1115`
--

INSERT INTO `tbl_jenis_sampah_1115` (`kode_sampah`, `nama_sampah`, `satuan`, `poin_per_kg`, `status`) VALUES
('SMP01', 'Plastik Botol', 0, 2000, 'Aktif'),
('SMP02', 'Kardus Bekas', 0, 1500, 'Tidak Aktif');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_nasabah_1115`
--

CREATE TABLE `tbl_nasabah_1115` (
  `id_nasabah` varchar(10) NOT NULL,
  `nama_nasabah` varchar(50) NOT NULL,
  `alamat` varchar(100) NOT NULL,
  `no_hp` varchar(13) NOT NULL,
  `tgl_daftar` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_nasabah_1115`
--

INSERT INTO `tbl_nasabah_1115` (`id_nasabah`, `nama_nasabah`, `alamat`, `no_hp`, `tgl_daftar`) VALUES
('1', 'Alifa', 'Jl. Merdeka No. 1', '081234567890', '2026-11-11 00:00:00'),
('2', 'Alvin', 'Jl. Sudirman No. 2', '081298765432', '2026-11-11 00:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_penukaran_1115`
--

CREATE TABLE `tbl_penukaran_1115` (
  `id_tukar` varchar(10) NOT NULL,
  `id_nasabah` varchar(10) NOT NULL,
  `id_petugas` varchar(10) NOT NULL,
  `kode_hadiah` varchar(10) NOT NULL,
  `tgl_tukar` datetime NOT NULL,
  `jumlah_tukar` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_penukaran_1115`
--

INSERT INTO `tbl_penukaran_1115` (`id_tukar`, `id_nasabah`, `id_petugas`, `kode_hadiah`, `tgl_tukar`, `jumlah_tukar`) VALUES
('1', '1', '2', 'HDH01', '2026-11-11 00:00:00', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_petugas_1115`
--

CREATE TABLE `tbl_petugas_1115` (
  `id_petugas` varchar(10) NOT NULL,
  `nama_petugas` varchar(50) NOT NULL,
  `username` varchar(10) NOT NULL,
  `password` int(11) NOT NULL,
  `no_hp` varchar(13) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_petugas_1115`
--

INSERT INTO `tbl_petugas_1115` (`id_petugas`, `nama_petugas`, `username`, `password`, `no_hp`) VALUES
('1', 'Alifa', 'alifa', 12345, '081234567890'),
('2', 'Alvin', 'alvin', 12345, '081298765432');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_setoran_1115`
--

CREATE TABLE `tbl_setoran_1115` (
  `id_storan` varchar(10) NOT NULL,
  `id_nasabah` varchar(10) NOT NULL,
  `id_petugas` varchar(10) NOT NULL,
  `tgl_storan` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_setoran_1115`
--

INSERT INTO `tbl_setoran_1115` (`id_storan`, `id_nasabah`, `id_petugas`, `tgl_storan`) VALUES
('1', '1', '2', '2026-11-11 00:00:00'),
('2', '2', '1', '2026-11-11 00:00:00'),
('str01', '1', '2', '2026-09-05 09:50:00');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `tbl_detail_storan_1115`
--
ALTER TABLE `tbl_detail_storan_1115`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_storan` (`id_storan`),
  ADD KEY `kode_sampah` (`kode_sampah`);

--
-- Indeks untuk tabel `tbl_hadiah_1115`
--
ALTER TABLE `tbl_hadiah_1115`
  ADD PRIMARY KEY (`kode_hadiah`);

--
-- Indeks untuk tabel `tbl_jenis_sampah_1115`
--
ALTER TABLE `tbl_jenis_sampah_1115`
  ADD PRIMARY KEY (`kode_sampah`);

--
-- Indeks untuk tabel `tbl_nasabah_1115`
--
ALTER TABLE `tbl_nasabah_1115`
  ADD PRIMARY KEY (`id_nasabah`);

--
-- Indeks untuk tabel `tbl_penukaran_1115`
--
ALTER TABLE `tbl_penukaran_1115`
  ADD PRIMARY KEY (`id_tukar`),
  ADD KEY `id_nasabah` (`id_nasabah`),
  ADD KEY `id_petugas` (`id_petugas`),
  ADD KEY `kode_hadiah` (`kode_hadiah`);

--
-- Indeks untuk tabel `tbl_petugas_1115`
--
ALTER TABLE `tbl_petugas_1115`
  ADD PRIMARY KEY (`id_petugas`);

--
-- Indeks untuk tabel `tbl_setoran_1115`
--
ALTER TABLE `tbl_setoran_1115`
  ADD PRIMARY KEY (`id_storan`),
  ADD KEY `id_nasabah` (`id_nasabah`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tbl_detail_storan_1115`
--
ALTER TABLE `tbl_detail_storan_1115`
  ADD CONSTRAINT `tbl_detail_storan_1115_ibfk_1` FOREIGN KEY (`id_storan`) REFERENCES `tbl_setoran_1115` (`id_storan`),
  ADD CONSTRAINT `tbl_detail_storan_1115_ibfk_2` FOREIGN KEY (`kode_sampah`) REFERENCES `tbl_jenis_sampah_1115` (`kode_sampah`);

--
-- Ketidakleluasaan untuk tabel `tbl_penukaran_1115`
--
ALTER TABLE `tbl_penukaran_1115`
  ADD CONSTRAINT `tbl_penukaran_1115_ibfk_1` FOREIGN KEY (`id_nasabah`) REFERENCES `tbl_nasabah_1115` (`id_nasabah`),
  ADD CONSTRAINT `tbl_penukaran_1115_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_1115` (`id_petugas`),
  ADD CONSTRAINT `tbl_penukaran_1115_ibfk_3` FOREIGN KEY (`kode_hadiah`) REFERENCES `tbl_hadiah_1115` (`kode_hadiah`);

--
-- Ketidakleluasaan untuk tabel `tbl_setoran_1115`
--
ALTER TABLE `tbl_setoran_1115`
  ADD CONSTRAINT `tbl_setoran_1115_ibfk_1` FOREIGN KEY (`id_nasabah`) REFERENCES `tbl_nasabah_1115` (`id_nasabah`),
  ADD CONSTRAINT `tbl_setoran_1115_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_1115` (`id_petugas`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
