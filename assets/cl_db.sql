-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 30, 2025 at 08:21 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `cl_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `lists`
--

CREATE TABLE `lists` (
  `ListID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `ListURL` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `lists`
--

INSERT INTO `lists` (`ListID`, `UserID`, `ListURL`, `created_at`) VALUES
(1, 1, '7b292fb06ea301cefb1e34966aed2a16', '2025-09-02 21:18:26'),
(2, 2, '8682008f516cc766bb8f505ca467af15', '2025-09-02 21:22:16'),
(3, 3, 'fcdb9b5acdbec3046d4b959b329727b4', '2025-09-27 18:41:35');

-- --------------------------------------------------------

--
-- Table structure for table `list_items`
--

CREATE TABLE `list_items` (
  `ListItemID` int(11) NOT NULL,
  `ListID` int(11) NOT NULL,
  `ListText` varchar(500) DEFAULT NULL,
  `ListItemDone` tinyint(4) NOT NULL DEFAULT 0,
  `ListItemPosition` int(11) NOT NULL DEFAULT 1,
  `ListItemColor` int(11) NOT NULL DEFAULT 5,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `list_items`
--

INSERT INTO `list_items` (`ListItemID`, `ListID`, `ListText`, `ListItemDone`, `ListItemPosition`, `ListItemColor`, `created_at`, `updated_at`) VALUES
(1, 1, 'play music', 0, 1, 1, '2025-09-02 21:19:13', '2025-09-03 09:13:11'),
(2, 2, 'play soccer', 0, 1, 5, '2025-09-02 21:22:33', '2025-09-02 21:22:33'),
(3, 1, 'play soccer', 0, 2, 6, '2025-09-03 09:13:19', '2025-09-03 09:13:34'),
(4, 1, 'places', 0, 3, 5, '2025-09-03 09:13:41', '2025-09-03 09:13:41');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `Username` varchar(150) NOT NULL,
  `Password` varchar(255) DEFAULT NULL,
  `ver_code` varchar(150) DEFAULT NULL,
  `verified` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `Username`, `Password`, `ver_code`, `verified`, `created_at`) VALUES
(1, 'lungubanda2000@gmail.com', '$2y$10$pyUyOp3wPkIWNbcgUmf5AuJWZz/KvwTfEnRRl5C8Kcn/vAVYhwdqm', 'd93e7ff43053fa097d99acb22cf9cb998d0a45bee24d80ba350cd60863463b03', 1, '2025-09-02 21:18:26'),
(2, 'sepomutoya09@gmail.com', '$2y$10$kzbCHPVtGZP3FUntXCQ3.uy2INqEeaVQU53mcSqFFe.ge8kKV.X9q', 'f043c037d65e6cd1a30ce3a22696e9a3a6e05e10b333f8ed0544d039b51707a0', 1, '2025-09-02 21:22:16'),
(3, 'jeffkabwe@gmail.com', '$2y$10$Xqa95Vg9x5BYOzyfrwSJSe2EZpqjS.b/GXTZQjCORzDodKMBVg87q', 'c56e46be51ebe6d8cfc917eeee36f2c2e89293934d78bcf6c0c38c94910241eb', 1, '2025-09-27 18:41:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `lists`
--
ALTER TABLE `lists`
  ADD PRIMARY KEY (`ListID`),
  ADD UNIQUE KEY `ListURL` (`ListURL`),
  ADD KEY `UserID` (`UserID`);

--
-- Indexes for table `list_items`
--
ALTER TABLE `list_items`
  ADD PRIMARY KEY (`ListItemID`),
  ADD KEY `idx_list_position` (`ListID`,`ListItemPosition`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `lists`
--
ALTER TABLE `lists`
  MODIFY `ListID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `list_items`
--
ALTER TABLE `list_items`
  MODIFY `ListItemID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `lists`
--
ALTER TABLE `lists`
  ADD CONSTRAINT `lists_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE;

--
-- Constraints for table `list_items`
--
ALTER TABLE `list_items`
  ADD CONSTRAINT `list_items_ibfk_1` FOREIGN KEY (`ListID`) REFERENCES `lists` (`ListID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
