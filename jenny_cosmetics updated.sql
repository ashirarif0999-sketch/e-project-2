-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 10, 2026 at 01:25 AM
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
-- Database: `jenny_cosmetics`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `password`, `full_name`, `created_at`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'Jenny Admin', '2026-04-08 07:12:39');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `cat_id` int(11) NOT NULL,
  `cat_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`cat_id`, `cat_name`, `description`, `created_at`) VALUES
(1, 'Lipsticks', 'All shades of lipsticks and gloss', '2026-04-08 07:12:39'),
(2, 'Foundation', 'Liquid and powder foundations', '2026-04-08 07:12:39'),
(3, 'Imitation Jewelry', 'Necklaces, earrings, bangles', '2026-04-08 07:12:39');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `cust_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `address` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `work_phone` varchar(20) DEFAULT NULL,
  `cell_no` varchar(20) NOT NULL,
  `dob` date DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `cust_id` int(11) NOT NULL,
  `order_date` datetime DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `prod_id` int(11) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `price_at_purchase` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `prod_id` int(11) NOT NULL,
  `cat_id` int(11) NOT NULL,
  `prod_name` varchar(150) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT 'no-image.jpg',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`prod_id`, `cat_id`, `prod_name`, `price`, `stock`, `image`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Matte Red Lipstick', 450.00, 50, 'https://media.naheed.pk/catalog/product/cache/2f2d0cb0c5f92580479e8350be94f387/1/1/1163091-1.jpg', 'Long lasting matte finish', '2026-04-08 07:12:39', '2026-04-09 14:05:06'),
(3, 1, 'Red Velvet Lipstick', 15.99, 50, 'https://highfy.pk/cdn/shop/files/Untitled_147fb467-caa0-4389-9232-fe9abf7c4ee9.png?v=1728544213&width=1445', 'Smooth and creamy red lipstick for all-day wear.', '2026-04-09 13:35:33', '2026-04-09 14:04:22'),
(4, 1, 'Nude Matte Lipstick', 12.99, 45, 'https://www.makeupcityshop.com/cdn/shop/products/maybelline---color-sensational-liquid-matte-lipstick---the-nudes-collection---nu-08---nude-shot.jpg?v=1651132915', 'Matte finish nude lipstick perfect for everyday look.', '2026-04-09 13:35:33', '2026-04-09 14:04:01'),
(5, 1, 'Berry Gloss Lipstick', 14.50, 40, 'https://revolutionbeauty.pk/cdn/shop/files/RevolutionPoutLipGlossStickSourBerry.webp?v=1759573274&width=1200', 'Shiny berry gloss for a playful vibe.', '2026-04-09 13:35:33', '2026-04-09 14:03:44'),
(6, 1, 'Classic Red Lipstick', 16.00, 55, 'https://www.herlan.com/wp-content/uploads/2023/07/Velvetin-Matt-Lipstick-Classic-Red.jpg', 'Timeless classic red shade.', '2026-04-09 13:35:33', '2026-04-09 14:03:19'),
(7, 1, 'Pink Blush Lipstick', 13.75, 35, 'https://missrose.com.pk/cdn/shop/files/Miss_Rose_Blush_and_Lipstick_Filter_-_Miss_Rose_Com_Pk.png?v=1748259058&width=1445', 'Soft pink with a hint of blush.', '2026-04-09 13:35:33', '2026-04-09 14:02:52'),
(8, 2, 'Light Coverage Foundation', 25.99, 30, 'https://discountstore.pk/cdn/shop/files/61o3vlAxq-L_grande.jpg?v=1724417263', 'Natural light coverage foundation for flawless skin.', '2026-04-09 13:35:49', '2026-04-09 14:02:34'),
(9, 2, 'Medium Coverage Foundation', 27.50, 25, 'https://www.thesmallthingsblog.com/wp-content/uploads/2020/03/medium-foundations-3.jpg', 'Buildable medium coverage for various skin types.', '2026-04-09 13:35:49', '2026-04-09 13:57:24'),
(10, 2, 'Full Coverage Foundation', 29.99, 20, 'https://cdn.mos.cms.futurecdn.net/v2/t:0,l:240,cw:1440,ch:1080,q:80,w:1440/xrUfTARbrMZYFeUxF2WfoW.jpg', 'Heavy duty full coverage foundation.', '2026-04-09 13:35:49', '2026-04-09 13:56:55'),
(11, 2, 'Matte Finish Foundation', 26.00, 28, 'https://www.facescanada.com/cdn/shop/files/1_285fd80f-cdb0-4566-9226-30f9a49357c5_1400x.jpg?v=1713171058', 'Oil-free matte foundation that lasts all day.', '2026-04-09 13:35:49', '2026-04-09 13:56:32'),
(12, 2, 'Hydrating Foundation', 28.75, 22, 'https://m.media-amazon.com/images/I/51bju8uqA6L._AC_UF1000,1000_QL80_.jpg', 'Moisturizing foundation with SPF protection.', '2026-04-09 13:35:49', '2026-04-09 13:56:08'),
(13, 3, 'Gold Necklace Set', 45.99, 15, 'https://nayabjewellery.com/cdn/shop/files/Zarcon-Necklace-Set-NJ-1555-G-Nayab-Jewellery-19809563.jpg?v=1764327838&width=1200', 'Elegant gold plated necklace with matching earrings.', '2026-04-09 13:35:53', '2026-04-09 13:53:35'),
(14, 3, 'Silver Bracelet', 22.50, 20, 'https://caratsutra.in/cdn/shop/products/Screenshot_2022-03-05-21-03-38-56_1c337646f29875672b5a61192b9010f9.jpg?v=1761472034', 'Delicate silver bracelet for everyday wear.', '2026-04-09 13:35:53', '2026-04-09 13:54:08'),
(15, 3, 'Pearl Earrings', 18.00, 25, 'https://natashaschweitzer.com/cdn/shop/products/Natasha-Schweitzer-Stella-Baroque-Pearl-Earrings-YG_836a1d80-9b3b-489a-b0a3-d479631f1524_1000x.jpg?v=1768281505', 'Classic pearl stud earrings.', '2026-04-09 13:35:53', '2026-04-09 13:54:40'),
(16, 3, 'Crystal Ring', 32.99, 12, 'https://asavir.pk/wp-content/uploads/2024/02/IMG_20220906_170020.jpg', 'Sparkling crystal ring for special occasions.', '2026-04-09 13:35:53', '2026-04-09 13:51:20'),
(17, 3, 'Beaded Anklet', 14.75, 30, 'https://silverlinings.in/cdn/shop/products/AN001_1.JPG?v=1757269407', 'Colorful beaded anklet for summer.', '2026-04-09 13:35:53', '2026-04-09 13:50:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`cat_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`cust_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `cust_id` (`cust_id`),
  ADD KEY `idx_order_date` (`order_date`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `prod_id` (`prod_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`prod_id`),
  ADD KEY `cat_id` (`cat_id`),
  ADD KEY `idx_product_name` (`prod_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `cat_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `cust_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `prod_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`cust_id`) REFERENCES `customers` (`cust_id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`prod_id`) REFERENCES `products` (`prod_id`) ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`cat_id`) REFERENCES `categories` (`cat_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
