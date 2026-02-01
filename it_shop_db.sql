-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 01, 2026 at 06:00 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `it_shop_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cus_name` varchar(255) NOT NULL,
  `cus_address` text NOT NULL,
  `cus_phone` varchar(20) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `order_date` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `slip_image` varchar(255) DEFAULT NULL,
  `pay_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `cus_name`, `cus_address`, `cus_phone`, `total_price`, `status`, `order_date`, `created_at`, `slip_image`, `pay_date`) VALUES
(1, 1, 'Siwat', '3/42 ม2 ตะเคียนเตี้ย บางละมุง ชลบุรี 20150', '0942693168', 4780.00, 'cancelled', '2026-01-25 08:24:50', '2026-01-25 18:41:10', 'slip_1_1769454329.webp', '2026-01-27 02:05:00'),
(2, 2, 'Warit', 'afafewq', '080xxxxxxx', 7500.00, 'cancelled', '2026-01-25 18:47:08', '2026-01-25 18:47:08', 'slip_2_1769454358.webp', '2026-01-27 02:05:00'),
(3, 1, '', '', '', 4780.00, 'cancelled', '2026-01-25 19:58:00', '2026-01-25 19:58:00', 'slip_3_1769454389.jpg', '2026-01-27 02:06:00'),
(4, 1, '', '', '', 4780.00, 'cancelled', '2026-01-26 16:02:16', '2026-01-26 16:02:16', 'slip_4_1769454481.webp', '2026-01-27 02:07:00'),
(5, 1, '', '', '', 4780.00, 'cancelled', '2026-01-26 20:14:27', '2026-01-26 20:14:27', 'slip_5_1769454498.webp', '2026-01-27 02:08:00'),
(6, 1, '', '', '', 4780.00, 'cancelled', '2026-01-26 20:19:11', '2026-01-26 20:19:11', 'slip_6_1769454521.webp', '2026-01-27 02:08:00'),
(7, 1, '', '', '', 4780.00, 'cancelled', '2026-01-26 20:20:18', '2026-01-26 20:20:18', 'slip_7_1769454537.webp', '2026-01-27 02:08:00'),
(8, 1, '', '', '', 7500.00, 'cancelled', '2026-01-27 06:41:49', '2026-01-27 06:41:49', 'slip_8_1769454556.webp', '2026-01-27 02:09:00'),
(9, 1, '', '', '', 4780.00, 'paid', '2026-01-27 06:55:19', '2026-01-27 06:55:19', 'slip_9_1769454574.webp', '2026-01-27 02:09:00'),
(10, 1, '', '', '', 4780.00, 'paid', '2026-01-27 06:59:11', '2026-01-27 06:59:11', 'slip_10_1769450729.webp', '2026-01-27 01:05:00'),
(11, 1, '', '', '', 3290.00, 'cancelled', '2026-01-27 07:31:38', '2026-01-27 07:31:38', 'slip_11_1769454614.webp', '2026-01-27 02:10:00'),
(12, 1, '', '', '', 5290.00, 'paid', '2026-01-27 07:33:47', '2026-01-27 07:33:47', 'slip_12_1769454629.webp', '2026-01-27 02:10:00'),
(13, 1, 'ญนืเหฟะนพื', '5/75 พัทยา ชลบรุี ', '090xxxxxxx', 5290.00, 'paid', '2026-01-27 01:42:55', '2026-01-27 01:42:55', 'slip_13_1769453265.webp', '2026-01-27 01:47:00'),
(14, 1, 'Pongsatorn', '4/57 afajfwaojf;a', '094xxxxxxx', 8390.00, 'paid', '2026-01-27 21:09:29', '2026-01-27 21:09:29', 'slip_14_1769522984.webp', '2026-01-27 21:09:00'),
(15, 1, 'Kantapol', '0/0 1 สดฟยเบำ วดทฟดย าฟดาวฟ', '064xxxxxxx', 8390.00, 'paid', '2026-01-27 21:37:24', '2026-01-27 21:37:24', 'slip_15_1769524656.webp', '2026-01-27 21:37:00'),
(16, 1, 'Siwat', '123/56', '0942693168', 9560.00, 'cancelled', '2026-01-29 14:58:27', '2026-01-29 14:58:27', 'slip_16_20260129_183458.webp', '2026-01-29 18:34:00'),
(17, 1, '๋jo', '8/456 25', '050xxxxxxx', 5490.00, 'cancelled', '2026-01-29 15:32:53', '2026-01-29 15:32:53', 'slip_17_20260129_183444.png', '2026-01-29 18:34:00'),
(18, 2, 'Warit', '123/45', '0942693168', 5490.00, 'paid', '2026-01-29 16:01:02', '2026-01-29 16:01:02', 'slip_18_20260129_100146.webp', '2026-01-29 16:01:00'),
(19, 1, 'Siwat', '23456', '0942693168', 37500.00, 'cancelled', '2026-01-29 16:03:48', '2026-01-29 16:03:48', NULL, NULL),
(20, 2, 'Warit', '123456\r\n', '080xxxxxxx', 3890.00, 'paid', '2026-01-29 16:22:25', '2026-01-29 16:22:25', 'slip_20_20260129_102248.webp', '2026-01-29 16:22:00'),
(21, 3, 'joe', '[บ้านหลู', '080xxxxxxx', 5290.00, 'cancelled', '2026-01-29 16:32:29', '2026-01-29 16:32:29', 'slip_21_20260129_103249.png', '2026-01-29 16:32:00'),
(22, 3, 'joe', 'บ้านนัท', '080xxxxxxx', 4780.00, 'cancelled', '2026-01-29 16:33:37', '2026-01-29 16:33:37', 'slip_22_20260129_103347.png', '2026-01-29 16:33:00'),
(23, 3, 'joe', 'บ้านบิว', '080xxxxxxx', 3890.00, 'cancelled', '2026-01-29 16:35:25', '2026-01-29 16:35:25', 'slip_23_20260129_103534.webp', '2026-01-29 16:35:00'),
(24, 3, 'joe', 'บ้านใคร', '080xxxxxxx', 3890.00, 'cancelled', '2026-01-29 16:40:13', '2026-01-29 16:40:13', 'slip_24_20260129_104020.webp', '2026-01-29 16:40:00'),
(25, 2, 'Warit', 'บ้านคน', '064xxxxxxx', 3890.00, 'cancelled', '2026-01-29 16:41:23', '2026-01-29 16:41:23', 'slip_25_20260129_104337.webp', '2026-01-29 16:41:00'),
(26, 2, 'Warit', 'บ้านโซฟา', '080xxxxxxx', 3890.00, 'cancelled', '2026-01-29 16:48:09', '2026-01-29 16:48:09', 'slip_26_20260129_104823.webp', '2026-01-29 16:48:00'),
(27, 1, 'Siwat', 'บ้านเคน', '0942693168', 8390.00, 'cancelled', '2026-01-29 10:52:40', '2026-01-29 10:52:40', 'slip_27_20260129_105248.png', '2026-01-29 16:52:00'),
(28, 1, 'Siwat', 'บ้านเคน', '0942693168', 3890.00, 'cancelled', '2026-01-29 10:53:26', '2026-01-29 10:53:26', 'slip_28_20260129_105335.webp', '2026-01-29 16:53:00'),
(29, 1, 'Siwat', 'บ้านเคน', '0942693168', 3890.00, 'paid', '2026-01-29 18:11:17', '2026-01-29 18:11:17', 'slip_29_20260129_181143.png', '2026-01-29 00:11:00'),
(30, 1, 'Siwat', 'บ้านเคน', '0942693168', 7500.00, 'cancelled', '2026-01-30 00:30:14', '2026-01-30 00:30:14', 'slip_30_20260129_183030.webp', '2026-01-29 00:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 5, 1, 4780.00),
(2, 2, 4, 1, 7500.00),
(3, 3, 5, 1, 4780.00),
(4, 4, 5, 1, 4780.00),
(5, 5, 5, 1, 4780.00),
(6, 6, 5, 1, 4780.00),
(7, 7, 5, 1, 4780.00),
(8, 8, 4, 1, 7500.00),
(9, 9, 5, 1, 4780.00),
(10, 10, 5, 1, 4780.00),
(11, 11, 3, 1, 3290.00),
(12, 12, 2, 1, 5290.00),
(13, 15, 6, 1, 8390.00),
(14, 29, 8, 1, 3890.00),
(15, 30, 4, 1, 7500.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `detail` text DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'mouse',
  `amount` int(11) NOT NULL DEFAULT 0,
  `preorder_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('ready','preorder') NOT NULL DEFAULT 'ready'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `detail`, `image`, `type`, `amount`, `preorder_date`, `created_at`, `status`) VALUES
(1, 'Logitech G Pro X', NULL, 4990.00, 'Sensor: HERO 25K\r\nWeight: <63 g\r\nBattery Life: 70h\r\nConnection: LIGHTSPEED Wireless', 'Gproxsuper.png', 'mouse', 50, NULL, '2026-01-19 06:33:11', 'ready'),
(2, 'Razer BlackWidow', NULL, 5290.00, 'Switch Type: Razer Green Mechanical\r\nLighting: Razer Chroma RGB\r\nKeycaps: Doubleshot ABS\r\nMedia Keys: Dedicated Roller', 'RazerBW.png', 'keyboard', 6, NULL, '2026-01-19 06:33:11', 'ready'),
(3, 'HyperX Cloud II', NULL, 3290.00, 'Driver: Dynamic 53mm\r\nFrame Type: Aluminum\r\nAudio Connection: 3.5mm / USB 7.1\r\nMicrophone: Noise Cancelling', 'hyperx_cloud 2 remove.png', 'headphone', 10, NULL, '2026-01-19 06:33:11', 'ready'),
(4, 'Asus TUF Gaming', NULL, 7500.00, 'Panel Size: 24.5-inch\r\nResolution: 1920x1080\r\nRefresh Rate: 144Hz\r\nResponse Time: 1ms (MPRT)', 'Asus144hz.png', 'monitor', 8, NULL, '2026-01-19 06:33:11', 'ready'),
(5, 'Lamzu maya X', NULL, 4780.00, 'Sensor: Pixart 3395\r\nWeight: 45g Ultra-lightweight\r\nPoling Rate: 4K Hz Supported\r\nShape: Symmetrical', 'maya x remove.png', 'mouse', 8, NULL, '2026-01-22 10:20:33', 'ready'),
(6, 'Final mouse THE FROST LORD', NULL, 8390.00, 'Limited Edition: Frost Lord Blue\r\nChassis: Magnesium Alloy\r\nWeight: 37g\r\nConnection: Tournament Wireless', 'final fostlord.png', 'mouse', 0, NULL, '2026-01-22 10:31:57', 'preorder'),
(8, 'Keychron V5 Max QMK/VIA Wireless Custom Mechanical Keyboard', NULL, 3890.00, 'Switch Type: Gateron Jupiter\r\nLighting: South-facing RGB\r\nKeycaps: OSA Profile Double-shot PBT\r\nMedia Keys: Programmable Knob', 'V5M.png', 'keyboard', 7, NULL, '2026-01-29 09:14:10', 'ready');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` varchar(20) DEFAULT 'member',
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `role`, `address`, `phone`) VALUES
(1, 'Siwat', 'siwatken2500@gmail.com', '$2y$10$02ewWjJbJVguuZ1AmizNGeXrn4V2MMGV39l62aqe8RnefRhtC3yYm', '2026-01-19 03:19:10', 'admin', NULL, NULL),
(2, 'Warit', 'Warit@gmail.com', '$2y$10$rwTQ9kBVwt33Y9TrAD.GO.4FhTR5cqYS1tUC6WiH1ynbWiELIPAP6', '2026-01-25 05:46:24', 'member', NULL, NULL),
(3, 'joe', 'jo@gmail.com', '$2y$10$WoJVC20TXqbqKC.Zg.cheu1ruYpD2/Q1kFiXFucKWSKX6dUkXg8be', '2026-01-29 09:30:06', 'member', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
