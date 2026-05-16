-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql201.byethost31.com
-- Generation Time: Jan 10, 2026 at 02:29 AM
-- Server version: 11.4.9-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `b31_40642904_smartqueue`
--

-- --------------------------------------------------------

--
-- Table structure for table `queue_dtls`
--

CREATE TABLE `queue_dtls` (
  `Id` int(11) NOT NULL,
  `User_Id` int(11) NOT NULL,
  `Queue_Id` int(11) NOT NULL,
  `Queue_number` varchar(100) NOT NULL,
  `CreatedAt` datetime DEFAULT NULL,
  `ProgressAt` datetime DEFAULT NULL,
  `FinishedAt` datetime DEFAULT NULL,
  `CancelledAt` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue_dtls`
--

INSERT INTO `queue_dtls` (`Id`, `User_Id`, `Queue_Id`, `Queue_number`, `CreatedAt`, `ProgressAt`, `FinishedAt`, `CancelledAt`) VALUES
(9, 1, 1, 'C-12202025-1', '2025-12-20 14:03:40', '2025-12-20 14:10:35', '2025-12-20 14:10:35', NULL),
(10, 1, 1, 'C-12202025-2', '2025-12-20 14:08:01', '2025-12-20 14:10:34', '2025-12-20 14:10:35', NULL),
(11, 1, 1, 'C-12202025-3', '2025-12-20 14:08:04', '2025-12-20 14:10:35', '2025-12-20 14:10:36', NULL),
(12, 1, 2, 'R-12202025-1', '2025-12-20 14:08:11', '2025-12-20 14:09:43', '2025-12-20 14:09:45', NULL),
(13, 1, 1, 'C-12202025-4', '2025-12-20 14:09:05', '2025-12-20 14:10:36', '2025-12-20 14:10:37', NULL),
(14, 1, 1, 'C-12202025-5', '2025-12-20 14:09:08', '2025-12-20 14:10:37', '2025-12-20 14:10:37', NULL),
(15, 1, 1, 'C-12202025-6', '2025-12-20 14:12:04', '2025-12-20 14:29:46', '2025-12-20 14:29:48', NULL),
(16, 1, 2, 'R-12202025-2', '2025-12-20 14:12:13', '2025-12-20 14:16:59', '2025-12-20 14:17:00', NULL),
(17, 1, 2, 'R-12202025-3', '2025-12-20 14:21:09', '2025-12-20 14:59:07', '2025-12-20 14:59:08', NULL),
(18, 1, 1, 'C-12202025-7', '2025-12-20 15:05:11', '2025-12-20 15:07:36', '2025-12-20 15:07:36', NULL),
(19, 1, 2, 'R-12202025-4', '2025-12-20 15:05:12', '2025-12-20 15:47:48', '2025-12-20 15:47:48', NULL),
(20, 1, 1, 'C-12202025-8', '2025-12-20 15:48:05', '2025-12-20 15:51:33', '2025-12-20 15:51:34', NULL),
(21, 1, 2, 'R-12202025-5', '2025-12-20 15:48:06', '2025-12-20 15:51:14', '2025-12-20 15:51:15', NULL),
(22, 1, 1, 'C-12212025-1', '2025-12-21 11:03:03', '2025-12-21 11:07:09', '2025-12-21 11:07:11', NULL),
(23, 1, 2, 'R-12212025-1', '2025-12-21 11:03:04', '2025-12-21 11:04:43', '2025-12-21 11:05:00', NULL),
(24, 6, 1, 'C-12212025-2', '2025-12-21 11:03:28', '2025-12-21 11:07:12', '2025-12-21 11:07:13', NULL),
(25, 6, 2, 'R-12212025-2', '2025-12-21 11:03:29', '2025-12-21 11:05:00', '2025-12-21 11:05:17', NULL),
(26, 7, 1, 'C-12212025-3', '2025-12-21 11:04:16', '2025-12-21 11:07:11', '2025-12-21 11:07:12', NULL),
(27, 7, 2, 'R-12212025-3', '2025-12-21 11:04:17', '2025-12-21 11:05:17', '2025-12-21 11:05:27', NULL),
(33, 1, 1, 'C-12212025-4', '2025-12-21 16:56:17', '2025-12-21 16:56:56', '2025-12-21 16:56:58', NULL),
(34, 1, 2, 'R-12212025-4', '2025-12-21 16:56:20', '2025-12-21 16:56:38', '2025-12-21 16:56:43', NULL),
(35, 1, 1, 'C-12212025-5', '2025-12-21 17:29:55', '2025-12-21 17:30:36', '2025-12-21 17:30:39', NULL),
(36, 1, 2, 'R-12212025-5', '2025-12-21 17:29:58', '2025-12-21 17:30:17', '2025-12-21 17:30:20', NULL),
(37, 1, 1, 'C-12282025-1', '2025-12-28 15:13:14', '2026-01-08 13:38:58', NULL, '2025-12-28 15:15:12'),
(38, 1, 1, 'C-12282025-1', '2025-12-28 15:46:29', NULL, NULL, '2025-12-28 15:46:31'),
(39, 1, 2, 'R-12282025-1', '2025-12-28 15:47:54', '2026-01-09 17:00:14', NULL, '2025-12-28 15:47:56'),
(40, 1, 1, 'C-12282025-1', '2025-12-28 15:52:15', '2025-12-28 16:02:04', '2025-12-28 16:06:53', NULL),
(41, 7, 1, 'C-12282025-2', '2025-12-28 15:52:28', NULL, NULL, '2025-12-28 15:53:16'),
(42, 7, 2, 'R-12282025-1', '2025-12-28 16:04:06', '2025-12-28 16:05:00', '2025-12-28 16:06:44', NULL),
(43, 1, 1, 'C-12282025-2', '2025-12-28 16:57:40', '2025-12-28 16:57:50', '2025-12-28 16:57:52', NULL),
(44, 1, 1, 'C-12282025-3', '2025-12-28 17:00:08', NULL, NULL, '2025-12-28 01:01:08'),
(45, 1, 2, 'R-12282025-2', '2025-12-28 17:00:28', NULL, NULL, '2025-12-28 01:00:50'),
(46, 1, 2, 'R-01042026-1', '2026-01-04 17:27:42', NULL, NULL, '2026-01-04 01:27:52'),
(47, 1, 2, 'R-01042026-1', '2026-01-04 17:27:59', '2026-01-04 17:28:35', '2026-01-04 17:28:36', NULL),
(48, 8, 2, 'R-01042026-2', '2026-01-04 17:33:36', '2026-01-04 17:34:06', '2026-01-04 17:34:22', NULL),
(49, 7, 2, 'R-01042026-3', '2026-01-04 17:33:36', '2026-01-04 17:34:28', '2026-01-04 17:34:30', NULL),
(50, 8, 2, 'R-01042026-4', '2026-01-04 17:36:53', '2026-01-04 17:56:25', '2026-01-04 17:56:26', NULL),
(51, 7, 2, 'R-01042026-5', '2026-01-04 17:36:53', '2026-01-04 17:37:12', '2026-01-04 17:56:23', NULL),
(52, 1, 2, 'R-01042026-6', '2026-01-04 18:31:12', '2026-01-04 18:31:44', '2026-01-04 18:34:14', NULL),
(53, 8, 2, 'R-01042026-7', '2026-01-04 18:32:53', '2026-01-04 18:34:15', '2026-01-04 18:34:17', NULL),
(54, 1, 2, 'R-01052026-1', '2026-01-05 13:56:47', '2026-01-05 13:58:50', '2026-01-05 14:00:08', NULL),
(56, 1, 1, 'C-01082026-1', '2026-01-08 12:26:10', '2026-01-08 12:27:17', '2026-01-08 12:27:25', NULL),
(57, 1, 1, 'C-01082026-2', '2026-01-08 12:51:12', '2026-01-08 12:52:21', '2026-01-08 12:52:25', NULL),
(58, 1, 2, 'R-01082026-1', '2026-01-08 13:09:09', '2026-01-08 13:09:56', '2026-01-08 13:10:00', NULL),
(59, 1, 1, 'C-01082026-3', '2026-01-08 13:28:18', '2026-01-08 13:38:55', '2026-01-08 13:38:58', NULL),
(60, 12, 2, 'R-01082026-2', '2026-01-08 13:31:08', '2026-01-08 13:31:30', '2026-01-08 13:32:15', NULL),
(61, 1, 1, 'C-01082026-4', '2026-01-08 13:39:52', NULL, NULL, '2026-01-07 21:44:59'),
(62, 1, 2, 'R-01082026-3', '2026-01-08 13:45:05', '2026-01-08 13:46:45', '2026-01-08 13:46:48', NULL),
(63, 1, 2, 'R-01082026-4', '2026-01-08 19:17:20', '2026-01-08 19:17:27', '2026-01-08 19:17:39', NULL),
(64, 1, 2, 'R-01092026-1', '2026-01-09 16:52:37', '2026-01-09 16:54:25', '2026-01-09 16:54:35', NULL),
(65, 1, 2, 'R-01092026-2', '2026-01-09 16:58:57', '2026-01-09 17:00:05', '2026-01-09 17:00:14', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `queue_tbl`
--

CREATE TABLE `queue_tbl` (
  `Id` int(255) NOT NULL,
  `Department` varchar(255) NOT NULL,
  `OpenStart` time NOT NULL,
  `OpenEnd` time NOT NULL,
  `OpenIn` varchar(255) NOT NULL,
  `IsActive` int(255) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue_tbl`
--

INSERT INTO `queue_tbl` (`Id`, `Department`, `OpenStart`, `OpenEnd`, `OpenIn`, `IsActive`) VALUES
(1, 'Cashier', '08:00:00', '20:00:00', 'Mon,Tue,Wed,Thu', 1),
(2, 'Registrar', '08:00:00', '20:00:00', 'Mon,Tue,Wed,Thu,Fri,Sat,Sun', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` enum('student','staff','admin') NOT NULL,
  `office` varchar(100) DEFAULT NULL,
  `enc_password` varbinary(512) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `username`, `password`, `role`, `office`, `enc_password`) VALUES
(1, 'John Paul Lintag', 'johnpaul', 'student1', 'student', 'none', NULL),
(2, 'John Rudolph Ultra', 'rudolph', 'registrar1', 'staff', 'registrar', NULL),
(3, 'Christian Jae Remulla', 'christian', 'cashier1', 'staff', 'cashier', NULL),
(4, 'Ricky Tepora', 'ricky', 'Admin1', 'admin', 'none', NULL),
(6, 'John Lloyd Precia', 'johnlloyd', 'student2', 'student', 'none', NULL),
(7, 'Luyhien Chauncey Sidlacan', 'luyhien', 'student3', 'student', 'none', NULL),
(8, 'Vash Myk Flordeliz', 'vash', 'student4', 'student', 'none', NULL),
(9, 'sample', 'sample12345', 'sample', 'student', 'none', NULL),
(12, 'sam', 'sam', '123', 'student', 'none', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `queue_dtls`
--
ALTER TABLE `queue_dtls`
  ADD PRIMARY KEY (`Id`),
  ADD KEY `fk_user` (`User_Id`),
  ADD KEY `fk_queue` (`Queue_Id`);

--
-- Indexes for table `queue_tbl`
--
ALTER TABLE `queue_tbl`
  ADD PRIMARY KEY (`Id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `queue_dtls`
--
ALTER TABLE `queue_dtls`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `queue_tbl`
--
ALTER TABLE `queue_tbl`
  MODIFY `Id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `queue_dtls`
--
ALTER TABLE `queue_dtls`
  ADD CONSTRAINT `fk_queue` FOREIGN KEY (`Queue_Id`) REFERENCES `queue_tbl` (`Id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`User_Id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
