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
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_name` varchar(120) NOT NULL DEFAULT '',
  `size` varchar(30) DEFAULT NULL,
  `color` varchar(30) DEFAULT NULL,
  `sku` varchar(60) NOT NULL,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `variant_name`, `size`, `color`, `sku`, `stock`, `price`, `created_at`) VALUES
(26, 8, 'Unisex - L', 'L', 'Unisex', 'UNI-U-L-792', 6, 200.00, '2026-05-04 14:49:19'),
(27, 17, 'Unisex - XS', 'XS', 'Unisex', 'VAR-U-XS-415', 10, 200.00, '2026-05-04 14:59:36'),
(28, 17, 'Unisex - S', 'S', 'Unisex', 'VAR-U-S-833', 10, 200.00, '2026-05-04 14:59:36'),
(29, 17, 'Unisex - M', 'M', 'Unisex', 'VAR-U-M-263', 10, 200.00, '2026-05-04 14:59:36'),
(30, 17, 'Unisex - L', 'L', 'Unisex', 'VAR-U-L-682', 10, 200.00, '2026-05-04 14:59:36'),
(31, 17, 'Unisex - XL', 'XL', 'Unisex', 'VAR-U-XL-477', 10, 200.00, '2026-05-04 14:59:36'),
(32, 17, 'Unisex - XXL', 'XXL', 'Unisex', 'VAR-U-XXL-393', 10, 200.00, '2026-05-04 14:59:36'),
(33, 16, 'Unisex - XS', 'XS', 'Unisex', 'CHM-U-XS-256', 10, 300.00, '2026-05-04 15:00:09'),
(34, 16, 'Unisex - S', 'S', 'Unisex', 'CHM-U-S-842', 10, 300.00, '2026-05-04 15:00:09'),
(35, 16, 'Unisex - M', 'M', 'Unisex', 'CHM-U-M-477', 10, 300.00, '2026-05-04 15:00:09'),
(36, 16, 'Unisex - L', 'L', 'Unisex', 'CHM-U-L-766', 10, 300.00, '2026-05-04 15:00:09'),
(37, 16, 'Unisex - XL', 'XL', 'Unisex', 'CHM-U-XL-300', 10, 300.00, '2026-05-04 15:00:09'),
(38, 16, 'Unisex - XXL', 'XXL', 'Unisex', 'CHM-U-XXL-783', 10, 300.00, '2026-05-04 15:00:09'),
(39, 15, 'Unisex - XS', 'XS', 'Unisex', 'OFF-U-XS-242', 10, 400.00, '2026-05-04 15:00:48'),
(40, 15, 'Unisex - S', 'S', 'Unisex', 'OFF-U-S-761', 10, 400.00, '2026-05-04 15:00:48'),
(41, 15, 'Unisex - M', 'M', 'Unisex', 'OFF-U-M-120', 10, 400.00, '2026-05-04 15:00:48'),
(42, 15, 'Unisex - L', 'L', 'Unisex', 'OFF-U-L-796', 10, 400.00, '2026-05-04 15:00:48'),
(43, 15, 'Unisex - XL', 'XL', 'Unisex', 'OFF-U-XL-360', 10, 400.00, '2026-05-04 15:00:48'),
(44, 15, 'Unisex - XXL', 'XXL', 'Unisex', 'OFF-U-XXL-642', 10, 400.00, '2026-05-04 15:00:48'),
(45, 14, 'Unisex - XS', 'XS', 'Unisex', 'OFF-U-XS-467', 10, 350.00, '2026-05-04 15:01:17'),
(46, 14, 'Unisex - S', 'S', 'Unisex', 'OFF-U-S-176', 10, 350.00, '2026-05-04 15:01:17'),
(47, 14, 'Unisex - M', 'M', 'Unisex', 'OFF-U-M-353', 10, 350.00, '2026-05-04 15:01:17'),
(48, 14, 'Unisex - L', 'L', 'Unisex', 'OFF-U-L-185', 10, 350.00, '2026-05-04 15:01:17'),
(49, 14, 'Unisex - XL', 'XL', 'Unisex', 'OFF-U-XL-898', 10, 350.00, '2026-05-04 15:01:17'),
(50, 14, 'Unisex - XXL', 'XXL', 'Unisex', 'OFF-U-XXL-466', 10, 350.00, '2026-05-04 15:01:17'),
(51, 13, 'Unisex - XS', 'XS', 'Unisex', 'OFF-U-XS-911', 10, 400.00, '2026-05-04 15:01:38'),
(52, 13, 'Unisex - S', 'S', 'Unisex', 'OFF-U-S-575', 10, 400.00, '2026-05-04 15:01:38'),
(53, 13, 'Unisex - M', 'M', 'Unisex', 'OFF-U-M-635', 10, 400.00, '2026-05-04 15:01:38'),
(54, 13, 'Unisex - L', 'L', 'Unisex', 'OFF-U-L-150', 10, 400.00, '2026-05-04 15:01:38'),
(55, 13, 'Unisex - XL', 'XL', 'Unisex', 'OFF-U-XL-197', 10, 400.00, '2026-05-04 15:01:38'),
(56, 13, 'Unisex - XXL', 'XXL', 'Unisex', 'OFF-U-XXL-297', 10, 400.00, '2026-05-04 15:01:38'),
(57, 12, 'Unisex - XS', 'XS', 'Unisex', 'CIV-U-XS-957', 10, 400.00, '2026-05-04 15:02:06'),
(58, 12, 'Unisex - S', 'S', 'Unisex', 'CIV-U-S-159', 10, 400.00, '2026-05-04 15:02:06'),
(59, 12, 'Unisex - M', 'M', 'Unisex', 'CIV-U-M-981', 10, 400.00, '2026-05-04 15:02:06'),
(60, 12, 'Unisex - L', 'L', 'Unisex', 'CIV-U-L-554', 10, 400.00, '2026-05-04 15:02:06'),
(61, 12, 'Unisex - XL', 'XL', 'Unisex', 'CIV-U-XL-330', 10, 400.00, '2026-05-04 15:02:06'),
(62, 12, 'Unisex - XXL', 'XXL', 'Unisex', 'CIV-U-XXL-154', 10, 400.00, '2026-05-04 15:02:06'),
(63, 11, 'Unisex - XS', 'XS', 'Unisex', 'COE-U-XS-799', 10, 400.00, '2026-05-04 15:02:24'),
(64, 11, 'Unisex - S', 'S', 'Unisex', 'COE-U-S-980', 10, 400.00, '2026-05-04 15:02:24'),
(65, 11, 'Unisex - M', 'M', 'Unisex', 'COE-U-M-257', 10, 400.00, '2026-05-04 15:02:24'),
(66, 11, 'Unisex - L', 'L', 'Unisex', 'COE-U-L-445', 10, 400.00, '2026-05-04 15:02:24'),
(67, 11, 'Unisex - XL', 'XL', 'Unisex', 'COE-U-XL-718', 10, 400.00, '2026-05-04 15:02:24'),
(68, 11, 'Unisex - XXL', 'XXL', 'Unisex', 'COE-U-XXL-126', 10, 400.00, '2026-05-04 15:02:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `idx_product` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `fk_variant_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
