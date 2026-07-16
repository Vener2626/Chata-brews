-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 14, 2026 at 08:40 AM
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
-- Database: `chata_brews`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Owner','Cashier','Employee') NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `full_name`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(7, 'Chata Brews', 'chatabrews@gmail.com', '$2y$10$5IEnFKsQ8S/ZRq6mh1QP3eRe7nIINIKRhWXv5/6dd.JOtVk7Orkg2', 'Owner', 'Active', '2026-03-20 12:45:11');

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_name` varchar(100) NOT NULL,
  `action` enum('ADD','EDIT','DELETE','SALE','EXPORT') NOT NULL,
  `module` enum('Inventory','User','Category','UOM','Profile','Sales','Reports') NOT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`) VALUES
(3, 'Cookies'),
(1, 'Horchata'),
(2, 'Nachos');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL,
  `image_url` varchar(255) DEFAULT 'https://i.ibb.co/L5rC30s/coffee-mug.png',
  `description` text DEFAULT NULL,
  `quality` varchar(20) DEFAULT 'Good',
  `alert_level` int(11) DEFAULT 10,
  `category` varchar(50) DEFAULT NULL,
  `item_type` enum('cookie','ingredient','made_to_order') NOT NULL DEFAULT 'cookie',
  `serving_unit` varchar(10) DEFAULT NULL,
  `uom` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `stock`, `image_url`, `description`, `quality`, `alert_level`, `category`, `item_type`, `serving_unit`, `uom`) VALUES
(1, 'Classic Horchata', 65.00, 38, 'https://i.ibb.co/L5rC30s/coffee-mug.png', NULL, 'Good', 10, 'Horchata', 'made_to_order', NULL, 'Medium'),
(2, 'Strawberry Horchata', 75.00, 39, 'https://i.ibb.co/L5rC30s/coffee-mug.png', NULL, 'Good', 10, 'Horchata', 'made_to_order', NULL, 'Medium'),
(3, 'Chocolate Horchata', 80.00, 36, 'https://i.ibb.co/L5rC30s/coffee-mug.png', NULL, 'Good', 10, 'Horchata', 'made_to_order', NULL, 'Medium'),
(4, 'Loaded Nachos', 95.00, 29, 'https://i.ibb.co/L5rC30s/coffee-mug.png', NULL, 'Good', 10, 'Nachos', 'made_to_order', NULL, 'PCS'),
(5, 'Chocolate Cookies', 35.00, 23, 'https://i.ibb.co/L5rC30s/coffee-mug.png', '', 'Excellent', 10, 'Cookies', 'cookie', NULL, 'PCS'),
(6, 'Oatmeal Cookie', 40.00, 14, 'https://i.ibb.co/L5rC30s/coffee-mug.png', NULL, 'Good', 10, 'Cookies', 'cookie', NULL, 'Medium'),
(11, 'Strawberry Cookies', 45.00, 30, 'https://i.ibb.co/L5rC30s/coffee-mug.png', 'strawberry cookies with deliciousness', 'Good', 10, 'Cookies', 'cookie', NULL, 'PCS'),
(20, 'Selecta Farm Fresh Milk', 500.00, 5, 'https://i.ibb.co/L5rC30s/coffee-mug.png', 'No description.', 'Good', 10, 'Horchata', 'made_to_order', 'ml', 'Large'),
(21, 'macha powder', 100.00, 5, 'https://i.ibb.co/L5rC30s/coffee-mug.png', 'No description.', 'Good', 10, 'Horchata', 'ingredient', 'ml', 'Medium');

-- --------------------------------------------------------

--
-- Table structure for table `recipes`
--

CREATE TABLE `recipes` (
  `id` int(11) NOT NULL,
  `coffee_product_id` int(11) NOT NULL,
  `ingredient_product_id` int(11) NOT NULL,
  `quantity_used` decimal(10,2) NOT NULL,
  `unit` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sales_transactions`
--

CREATE TABLE `sales_transactions` (
  `id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `cart_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`cart_json`)),
  `date_of_sale` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `uoms`
--

CREATE TABLE `uoms` (
  `id` int(11) NOT NULL,
  `uom_name` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `uoms`
--

INSERT INTO `uoms` (`id`, `uom_name`) VALUES
(2, 'Large'),
(1, 'Medium'),
(3, 'PCS'),
(7, 'Small');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_id` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `recipes`
--
ALTER TABLE `recipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_recipe_item` (`coffee_product_id`,`ingredient_product_id`),
  ADD UNIQUE KEY `uq_recipe_line` (`coffee_product_id`,`ingredient_product_id`),
  ADD KEY `ingredient_product_id` (`ingredient_product_id`);

--
-- Indexes for table `sales_transactions`
--
ALTER TABLE `sales_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `uoms`
--
ALTER TABLE `uoms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uom_name` (`uom_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `recipes`
--
ALTER TABLE `recipes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sales_transactions`
--
ALTER TABLE `sales_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `uoms`
--
ALTER TABLE `uoms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `recipes`
--
ALTER TABLE `recipes`
  ADD CONSTRAINT `recipes_ibfk_1` FOREIGN KEY (`coffee_product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recipes_ibfk_2` FOREIGN KEY (`ingredient_product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
