-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2025 at 06:56 AM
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
-- Database: `mini_assignment`
--

-- --------------------------------------------------------

--
-- Table structure for table `contact_form`
--

CREATE TABLE `contact_form` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_form`
--

INSERT INTO `contact_form` (`id`, `name`, `email`, `phone`, `message`, `created_at`) VALUES
(3, 'Suteerth', 'suteerthkerakalamatti@gmail.com', '08125227252', 'wwwwwwwwwwwwwwwwwwwwwwwwwwwwwwww', '2025-12-05 14:07:38'),
(4, 'Suteerth', 'suteerthkerakalamatti@wwww.com', '08125227252', 'wwwwwwwwwww', '2025-12-05 14:10:15'),
(5, 'Suteerth', '2024eb02051@online.bits-pilani.ac.in', '08125227252', 'wwwwwwwwwwwwwwwwwww', '2025-12-05 14:10:51'),
(6, 'Suteerth', '2024eb02051@online.bits-pilani.ac.in', '08125227252', 'wwwwwwwwwww', '2025-12-06 04:42:45'),
(7, 'Suteerth', 'suteerthkerakalamatti@gmail.com', '08125227252', 'wwwwwwww', '2025-12-06 04:44:46'),
(8, 'Suteerth', 'suteerthkerakalamatti@gmail.com', '08125227252', 'wwwwwwwwww', '2025-12-06 04:51:13'),
(9, 'Suteerth', 'suteerthkerakalamatti@gmail.com', '08125227252', 'wwwwwwwwwwwwww', '2025-12-06 05:09:25'),
(12, 'Suteerth', 'suteerth275@gmail.com', '08125227252', 'wwwwwwwww', '2025-12-06 05:54:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contact_form`
--
ALTER TABLE `contact_form`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contact_form`
--
ALTER TABLE `contact_form`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
