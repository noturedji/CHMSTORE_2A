-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 04, 2026 at 06:41 PM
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
-- Database: `chmstoretest`
--

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(80) NOT NULL DEFAULT 'Uniforms',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT '../assets/images/uniformnobg.png',
  `status` enum('published','unpublished','archived') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `category`, `price`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 'BSIT Polo Shirt', 'Official BSIT white polo w/ embroidered seal.', 'Uniforms', 350.00, '../assets/images/uniformnobg.png', 'archived', '2026-05-01 17:12:16', '2026-05-04 14:33:17'),
(2, 'BSIT Jacket', 'Warm uniform jacket with school seal.', 'Uniforms', 650.00, '../assets/images/uniformnobg.png', 'archived', '2026-05-01 17:12:16', '2026-05-04 14:33:12'),
(3, 'PE Uniform Set', 'Complete PE set (shirt + shorts).', 'PE Attire', 480.00, '../assets/images/uniformnobg.png', 'archived', '2026-05-01 17:12:16', '2026-05-04 14:33:10'),
(4, 'PE Shorts', 'Dry-fit PE shorts.', 'PE Attire', 180.00, '../assets/images/uniformnobg.png', 'archived', '2026-05-01 17:12:16', '2026-05-04 14:33:09'),
(5, 'ID Lace', 'Official ID lace / lanyard.', 'Lanyards', 25.00, '../assets/images/uniformnobg.png', 'archived', '2026-05-01 17:12:16', '2026-05-04 14:33:07'),
(6, 'CHM Notebook', '80-page CHM branded notebook.', 'Uniforms', 65.00, '../assets/images/uniformnobg.png', 'archived', '2026-05-01 17:12:16', '2026-05-04 14:33:04'),
(7, 'test', 'admin', 'Uniforms', 200.00, '../assets/uploads/p_20260501_194529_0f92a5.jpg', 'archived', '2026-05-01 17:45:29', '2026-05-04 14:33:30'),
(8, 'Chmsu Uniform', 'Chmsu Uniform', 'Uniforms', 450.00, '../assets/uploads/p_20260501_194616_1ee5eb.png', 'published', '2026-05-01 17:46:16', '2026-05-04 14:49:19'),
(9, 'unif2', 'unif2', 'Uniforms', 200.00, '../assets/uploads/p_20260502_052110_5d5b66.png', 'archived', '2026-05-02 03:21:10', '2026-05-04 14:33:26'),
(11, 'COE Shirt', 'COE Shirt', 'Uniforms', 400.00, '../assets/uploads/p_20260504_165434_d52d13.png', 'published', '2026-05-04 14:54:34', '2026-05-04 14:54:34'),
(12, 'Civil Engineer Shirt', 'Civil Engineer Shirt', 'Uniforms', 400.00, '../assets/uploads/p_20260504_165644_32fecf.png', 'published', '2026-05-04 14:55:35', '2026-05-04 14:56:44'),
(13, 'Official COE Shirt', 'Official COE Shirt', 'Uniforms', 400.00, '../assets/uploads/p_20260504_165633_54a0f1.png', 'published', '2026-05-04 14:56:08', '2026-05-04 14:56:33'),
(14, 'Official PE Shirt', 'Official PE Shirt', 'PE Attire', 350.00, '../assets/uploads/p_20260504_165717_6b07e8.png', 'published', '2026-05-04 14:57:17', '2026-05-04 14:57:17'),
(15, 'Official RCY Shirt', 'Official RCY Shirt', 'Uniforms', 400.00, '../assets/uploads/p_20260504_165734_0b4118.png', 'published', '2026-05-04 14:57:34', '2026-05-04 14:57:34'),
(16, 'CHMSU Savers Shirt', 'CHMSU Savers Shirt', 'Uniforms', 300.00, '../assets/uploads/p_20260504_165816_1884ed.png', 'published', '2026-05-04 14:58:16', '2026-05-04 14:58:16'),
(17, 'Variation Shirt', 'Variation Shirt', 'Uniforms', 200.00, '../assets/uploads/p_20260504_165846_5eaaf9.png', 'published', '2026-05-04 14:58:46', '2026-05-04 14:58:46');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
