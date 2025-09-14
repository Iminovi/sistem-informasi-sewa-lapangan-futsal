-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 25, 2025 at 04:07 PM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `debe`
--

-- --------------------------------------------------------

--
-- Table structure for table `lapangan`
--

CREATE TABLE `lapangan` (
  `id` int(11) NOT NULL,
  `nama_lapangan` varchar(50) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_per_jam` decimal(10,2) NOT NULL,
  `status` enum('tersedia','tidak_tersedia') DEFAULT 'tersedia',
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lapangan`
--

INSERT INTO `lapangan` (`id`, `nama_lapangan`, `deskripsi`, `harga_per_jam`, `status`, `gambar`) VALUES
(1, 'Lapangan A', 'Lapangan sintetis indoor', '100000.00', 'tersedia', 'Screenshot_2025-06-01-15-11-24-196_com.facebook.lite.jpg'),
(2, 'Lapangan B', 'Lapangan outdoor', '120000.00', 'tersedia', '165589181882791.image_cropper_97735C2B-26B5-421C-9E4A-7128A7112E3A-37880-000006F883353C2A_large.jpg'),
(7, 'lapangan rumput', 'lapangan rumput', '100000.00', 'tersedia', 'images (1).jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `penyewaan_id` int(11) NOT NULL,
  `order_id` varchar(50) NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `status_pembayaran` enum('pending','settlement','expire','cancel') DEFAULT 'pending',
  `midtrans_transaction_id` varchar(100) DEFAULT NULL,
  `payment_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `snap_token` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `penyewaan_id`, `order_id`, `jumlah`, `status_pembayaran`, `midtrans_transaction_id`, `payment_type`, `created_at`, `updated_at`, `snap_token`) VALUES
(24, 30, 'ORDER-30-1742869261-8644', '120000.00', 'settlement', '5d2794d0-0736-4349-b95b-a4f6afd41779', 'credit_card', '2025-03-25 02:21:02', '2025-03-25 02:22:34', 'c6318d2e-1eea-4f53-8ecb-b8da506f4a04'),
(25, 31, 'ORDER-31-1742869821-7247', '100000.00', 'settlement', '51b9b0de-154b-46b1-b764-7f95da1e03dc', 'credit_card', '2025-03-25 02:30:22', '2025-03-25 02:30:48', '3e24b3d9-0d35-4fe8-b41f-383cd447eb0a'),
(26, 32, 'ORDER-32-1742869875-4014', '100000.00', 'settlement', '32c00935-5d85-41b3-a1fa-46edce210486', 'credit_card', '2025-03-25 02:31:15', '2025-03-25 02:32:32', '723288b9-fe18-41db-b3d6-ee2cbc9e2f1c'),
(28, 34, 'ORDER-34-1742873047-4014', '200000.00', 'settlement', '1a96de31-b825-43d6-b225-c5031266d569', 'credit_card', '2025-03-25 03:24:07', '2025-03-25 03:24:37', '696e7505-3c68-4753-a347-2e380804c0e1'),
(30, 36, 'ORDER-36-1742900959-1664', '100000.00', 'settlement', NULL, 'credit_card', '2025-03-25 11:09:19', '2025-03-25 11:11:57', '36ab5620-b2b8-4725-a8ea-825ee6cc14b5'),
(31, 37, 'ORDER-37-1743501869-9022', '200000.00', 'pending', NULL, NULL, '2025-04-01 10:04:29', '2025-04-01 10:04:29', '2f967813-c817-48a4-a786-dfc6683483eb');

-- --------------------------------------------------------

--
-- Table structure for table `penyewaan`
--

CREATE TABLE `penyewaan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `lapangan_id` int(11) NOT NULL,
  `tanggal_sewa` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `total_harga` decimal(10,2) NOT NULL,
  `status` enum('pending','dibayar','selesai','dibatalkan') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penyewaan`
--

INSERT INTO `penyewaan` (`id`, `user_id`, `lapangan_id`, `tanggal_sewa`, `jam_mulai`, `jam_selesai`, `total_harga`, `status`, `created_at`) VALUES
(30, 3, 2, '2025-03-25', '10:00:00', '11:00:00', '120000.00', 'dibayar', '2025-03-25 02:21:01'),
(31, 2, 1, '2025-04-04', '10:00:00', '11:00:00', '100000.00', 'dibayar', '2025-03-25 02:29:50'),
(32, 2, 1, '2025-03-31', '08:00:00', '09:00:00', '100000.00', 'dibatalkan', '2025-03-25 02:31:15'),
(34, 3, 1, '2025-03-25', '19:00:00', '21:00:00', '200000.00', 'selesai', '2025-03-25 03:24:07'),
(36, 3, 1, '2025-03-31', '18:00:00', '19:00:00', '100000.00', 'dibayar', '2025-03-25 11:09:18'),
(37, 2, 1, '2025-04-02', '16:00:00', '18:00:00', '200000.00', '', '2025-04-01 10:04:28');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','customer') DEFAULT 'customer',
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telepon` varchar(15) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `nama`, `email`, `telepon`, `created_at`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'admin', 'Admin Futsal', 'admin@futsal.com', '08123456789', '2025-03-24 18:07:48'),
(2, 'user1', '6ad14ba9986e3615423dfca256d04e3f', 'customer', 'bujang', 'user1@futsal.com', '08123456789', '2025-03-24 18:16:36'),
(3, 'peung', '202cb962ac59075b964b07152d234b70', 'customer', 'joko', 'Yminato617@gmail.com', '0895385246738', '2025-03-24 18:57:48');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `lapangan`
--
ALTER TABLE `lapangan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `penyewaan_id` (`penyewaan_id`);

--
-- Indexes for table `penyewaan`
--
ALTER TABLE `penyewaan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `lapangan_id` (`lapangan_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `lapangan`
--
ALTER TABLE `lapangan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `penyewaan`
--
ALTER TABLE `penyewaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`penyewaan_id`) REFERENCES `penyewaan` (`id`);

--
-- Constraints for table `penyewaan`
--
ALTER TABLE `penyewaan`
  ADD CONSTRAINT `penyewaan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `penyewaan_ibfk_2` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
