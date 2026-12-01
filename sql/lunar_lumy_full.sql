-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 07:25 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lunar_lumy`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_sales_report` (IN `p_from` DATE, IN `p_to` DATE)   BEGIN
    SELECT status, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS amount
    FROM orders WHERE DATE(order_date) BETWEEN p_from AND p_to GROUP BY status;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_set_order_status` (IN `p_order_id` INT, IN `p_status` VARCHAR(50))   BEGIN
    IF p_status NOT IN ('Pending','Processing','Shipped','Delivered','Cancelled') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid order status';
    END IF;
    UPDATE orders SET status = p_status WHERE order_id = p_order_id;
    IF p_status = 'Delivered' THEN
        UPDATE payments SET status = 'Paid' WHERE order_id = p_order_id AND status = 'Pending';
    END IF;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_customer_total` (`p_user_id` INT) RETURNS DECIMAL(10,2) READS SQL DATA BEGIN
    DECLARE v DECIMAL(10,2);
    SELECT COALESCE(SUM(total_amount),0) INTO v FROM orders WHERE user_id = p_user_id AND status <> 'Cancelled';
    RETURN v;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(1, 'Necklaces', 'Fashion necklaces'),
(2, 'Bracelets', 'Fashion bracelets'),
(3, 'Accessories', 'Other fashion accessories');

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `inventory_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity_available` int(11) NOT NULL DEFAULT 0,
  `last_updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`inventory_id`, `product_id`, `quantity_available`, `last_updated`) VALUES
(1, 1, 15, '2026-12-01 11:09:02'),
(2, 2, 11, '2026-12-01 10:32:21'),
(3, 3, 13, '2026-12-01 10:16:16'),
(4, 4, 14, '2026-12-01 10:58:08'),
(5, 5, 10, '2026-12-01 10:16:16');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `shipping_address` varchar(255) NOT NULL
) ;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `order_date`, `total_amount`, `status`, `shipping_address`) VALUES
(1, 2, '2026-11-01 10:30:00', 380.00, 'Delivered', 'Mirpur, Dhaka'),
(2, 3, '2026-11-03 14:00:00', 220.00, 'Processing', 'Uttara, Dhaka'),
(3, 2, '2026-11-05 16:15:00', 430.00, 'Processing', 'Mirpur, Dhaka'),
(4, 5, '2026-12-01 10:31:19', 630.00, 'Pending', 'dhaka'),
(5, 5, '2026-12-01 10:32:21', 440.00, 'Pending', 'dhaka'),
(6, 5, '2026-12-01 10:58:08', 180.00, 'Delivered', 'dhaka');

--
-- Triggers `orders`
--
DELIMITER $$
CREATE TRIGGER `trg_restore_stock_on_cancel` AFTER UPDATE ON `orders` FOR EACH ROW BEGIN
    IF NEW.status = 'Cancelled' AND OLD.status <> 'Cancelled' THEN
        UPDATE inventory i JOIN order_items oi ON oi.product_id = i.product_id
        SET i.quantity_available = i.quantity_available + oi.quantity
        WHERE oi.order_id = NEW.order_id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 1, 2, 190.00, 380.00),
(2, 2, 3, 1, 220.00, 220.00),
(3, 3, 4, 1, 180.00, 180.00),
(4, 3, 2, 1, 250.00, 250.00),
(5, 4, 1, 2, 190.00, 380.00),
(6, 4, 2, 1, 250.00, 250.00),
(7, 5, 1, 1, 190.00, 190.00),
(8, 5, 2, 1, 250.00, 250.00),
(9, 6, 4, 1, 180.00, 180.00);

--
-- Triggers `order_items`
--
DELIMITER $$
CREATE TRIGGER `trg_reduce_stock` AFTER INSERT ON `order_items` FOR EACH ROW BEGIN
    UPDATE inventory
    SET quantity_available = quantity_available - NEW.quantity
    WHERE product_id = NEW.product_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_date` datetime NOT NULL DEFAULT current_timestamp(),
  `payment_method` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(50) NOT NULL
) ;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `order_id`, `payment_date`, `payment_method`, `amount`, `status`) VALUES
(1, 1, '2026-11-01 11:00:00', 'bKash', 380.00, 'Paid'),
(2, 3, '2026-11-05 16:30:00', 'Nagad', 430.00, 'Paid'),
(3, 4, '2026-12-01 10:31:19', 'Cash on Delivery', 630.00, 'Pending'),
(4, 5, '2026-12-01 10:32:21', 'bKash', 440.00, 'Paid'),
(5, 6, '2026-12-01 10:58:24', 'bKash', 180.00, 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `image_url`) VALUES
(1, 1, 'Wings of Lumy', 'Elegant necklace', 190.00, NULL),
(2, 1, 'Lumy Paws', 'Silver kitty-face necklace', 250.00, NULL),
(3, 2, 'Lunar Azure', 'Oval bracelet', 220.00, NULL),
(4, 2, 'Lumea Bracelet', 'Everyday bracelet', 180.00, 'assets/img/products/b36629600f4b49fe.jpg'),
(5, 3, 'Lumy Charm', 'Decorative accessory', 150.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES
(1, 'Admin', 'Manages the entire store'),
(2, 'Customer', 'Browses and purchases products'),
(3, 'Staff', 'Processes orders and updates their status');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `username`, `email`, `password`, `full_name`, `phone`, `address`) VALUES
(1, 1, 'admin', 'admin@lunarlumy.com', '$2y$12$LbbTBy4mUkwvwtT7GqPoeeFLKziGR2Vh5moY/mOXpLwLsneVMNG9a', 'Store Admin', '01700000001', 'Dhaka'),
(2, 2, 'customer1', 'customer1@example.com', 'demo_1', 'Nusrat Jahan', '01700000002', 'Mirpur, Dhaka'),
(3, 2, 'customer2', 'customer2@example.com', 'demo_2', 'Ayesha Rahman', '01700000003', 'Uttara, Dhaka'),
(4, 2, 'customer3', 'customer3@example.com', 'demo_3', 'Maliha Islam', '01700000004', 'Dhanmondi, Dhaka'),
(5, 2, 'Sini', 'sinthia.binodpur@gmail.com', '$2y$12$o4Nptu0xqeGTFIkDI6GH8O.iQyQVehQSN.Ivq0LiYHv7eY9ziouvq', 'Sinthia', '01727744688', 'bd'),
(6, 3, 'staff1', 'staff1@lunarlumy.com', '$2y$12$vgTM0BvTvUnHiAgdY4sDGutvT1iT/71LDD5j.ZcM7PkGgc4AcpTqS', 'Store Staff', '01700000005', 'Dhaka');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`inventory_id`),
  ADD UNIQUE KEY `product_id` (`product_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `fk_order_user` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD UNIQUE KEY `uq_order_product` (`order_id`,`product_id`),
  ADD KEY `fk_item_product` (`product_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `fk_product_category` (`category_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_user_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `inventory_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `fk_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
