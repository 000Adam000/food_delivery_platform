-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2025 at 12:00 PM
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
-- Database: `food_delivery_platform`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `create_notification` (IN `p_user_id` INT, IN `p_order_id` INT, IN `p_title` VARCHAR(100), IN `p_message` TEXT, IN `p_type` VARCHAR(20))   BEGIN
    INSERT INTO notifications (user_id, order_id, title, message, type)
    VALUES (p_user_id, p_order_id, p_title, p_message, p_type);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `update_order_status` (IN `p_order_id` INT, IN `p_new_status` VARCHAR(50), IN `p_changed_by` INT, IN `p_notes` TEXT)   BEGIN
    DECLARE v_old_status VARCHAR(50);
    
    -- Get current status
    SELECT status INTO v_old_status FROM orders WHERE order_id = p_order_id;
    
    -- Update order status
    UPDATE orders SET status = p_new_status, updated_at = NOW() WHERE order_id = p_order_id;
    
    -- Log status change
    INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, notes)
    VALUES (p_order_id, v_old_status, p_new_status, p_changed_by, p_notes);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `item_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `category` enum('Appetizer','Main Course','Dessert','Drink','Side Dish') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT 'default-food.png',
  `availability` tinyint(1) DEFAULT 1,
  `preparation_time` int(11) DEFAULT 15,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`item_id`, `item_name`, `description`, `category`, `price`, `image`, `availability`, `preparation_time`, `created_at`) VALUES
(1, 'Hummus', 'Creamy chickpea dip with olive oil', 'Appetizer', 3.50, 'default-food.png', 1, 5, '2025-12-15 20:59:15'),
(2, 'Baba Ghanoush', 'Roasted eggplant dip', 'Appetizer', 3.50, 'default-food.png', 1, 5, '2025-12-15 20:59:15'),
(3, 'Fattoush Salad', 'Fresh mixed salad with crispy bread', 'Appetizer', 4.00, 'default-food.png', 1, 10, '2025-12-15 20:59:15'),
(4, 'Caesar Salad', 'Romaine lettuce with Caesar dressing', 'Appetizer', 4.50, 'default-food.png', 1, 10, '2025-12-15 20:59:15'),
(5, 'Chicken Kebab', 'Grilled chicken skewers with rice', 'Main Course', 8.50, 'default-food.png', 1, 20, '2025-12-15 20:59:15'),
(6, 'Beef Kebab', 'Tender beef skewers with vegetables', 'Main Course', 9.50, 'default-food.png', 1, 25, '2025-12-15 20:59:15'),
(7, 'Mixed Grill', 'Assorted grilled meats platter', 'Main Course', 12.00, 'default-food.png', 1, 30, '2025-12-15 20:59:15'),
(8, 'Fish Fillet', 'Grilled fish with lemon butter sauce', 'Main Course', 10.00, 'default-food.png', 1, 20, '2025-12-15 20:59:15'),
(9, 'Chicken Shawarma', 'Marinated chicken wrap with garlic sauce', 'Main Course', 6.50, 'default-food.png', 1, 15, '2025-12-15 20:59:15'),
(10, 'Lamb Chops', 'Grilled lamb chops with herbs', 'Main Course', 14.00, 'default-food.png', 1, 25, '2025-12-15 20:59:15'),
(11, 'French Fries', 'Crispy golden fries', 'Side Dish', 2.50, 'default-food.png', 1, 10, '2025-12-15 20:59:15'),
(12, 'Rice Pilaf', 'Seasoned basmati rice', 'Side Dish', 2.00, 'default-food.png', 1, 10, '2025-12-15 20:59:15'),
(13, 'Grilled Vegetables', 'Mixed seasonal vegetables', 'Side Dish', 3.50, 'default-food.png', 1, 15, '2025-12-15 20:59:15'),
(14, 'Baklava', 'Sweet pastry with honey and nuts', 'Dessert', 3.00, 'default-food.png', 1, 5, '2025-12-15 20:59:15'),
(15, 'Kunafa', 'Cheese pastry with syrup', 'Dessert', 3.50, 'default-food.png', 1, 5, '2025-12-15 20:59:15'),
(16, 'Ice Cream', 'Vanilla, chocolate, or strawberry', 'Dessert', 2.50, 'default-food.png', 1, 2, '2025-12-15 20:59:15'),
(17, 'Fresh Orange Juice', 'Freshly squeezed orange juice', 'Drink', 2.50, 'default-food.png', 1, 5, '2025-12-15 20:59:15'),
(18, 'Lemonade', 'Fresh lemon juice with mint', 'Drink', 2.00, 'default-food.png', 1, 5, '2025-12-15 20:59:15'),
(19, 'Soft Drink', 'Cola, Sprite, or Fanta', 'Drink', 1.50, 'default-food.png', 1, 2, '2025-12-15 20:59:15'),
(20, 'Turkish Coffee', 'Traditional Turkish coffee', 'Drink', 1.50, 'default-food.png', 1, 5, '2025-12-15 20:59:15'),
(21, 'Mint Tea', 'Hot tea with fresh mint', 'Drink', 1.00, 'default-food.png', 1, 5, '2025-12-15 20:59:15');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `type` enum('order','delivery','system') DEFAULT 'order',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `order_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 6, 1, 'Order Placed', 'Your order #1 has been placed successfully and is waiting for confirmation.', 'order', 0, '2025-12-15 20:59:15'),
(2, 6, 1, 'Order Update', 'Your order has been confirmed and will be prepared soon.', 'order', 0, '2025-12-16 07:45:25'),
(3, 6, 1, 'Order Update', 'Chef has started preparing your order.', 'order', 0, '2025-12-16 07:46:52'),
(4, 6, 1, 'Order Update', 'Your order is ready for pickup!', 'order', 0, '2025-12-16 07:47:04'),
(5, 6, 1, 'Driver Assigned', 'Your order is out for delivery with Driver Ali Mohammed', 'delivery', 0, '2025-12-16 07:47:40'),
(6, 6, 2, 'Order Placed Successfully', 'Your order #2 has been placed and is waiting for confirmation.', 'order', 0, '2025-12-16 08:32:35');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `chef_id` int(11) DEFAULT NULL,
  `delivery_person_id` int(11) DEFAULT NULL,
  `order_date` date NOT NULL,
  `order_time` time NOT NULL,
  `status` enum('placed','confirmed','preparing','ready','out_for_delivery','delivered','cancelled') DEFAULT 'placed',
  `total_amount` decimal(10,2) NOT NULL,
  `delivery_address` text NOT NULL,
  `delivery_instructions` text DEFAULT NULL,
  `payment_method` enum('cash','card') DEFAULT 'cash',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `customer_id`, `chef_id`, `delivery_person_id`, `order_date`, `order_time`, `status`, `total_amount`, `delivery_address`, `delivery_instructions`, `payment_method`, `created_at`, `updated_at`) VALUES
(1, 6, 2, 4, '2025-12-15', '23:59:15', 'out_for_delivery', 24.50, 'Sulaymaniyah, Malik Mahmud St., Building 5', NULL, 'cash', '2025-12-15 20:59:15', '2025-12-16 07:47:40'),
(2, 6, NULL, NULL, '2025-12-16', '11:32:35', '', 15.00, 'Sulaymaniyah, Malik Mahmud St., Building 5', '', 'cash', '2025-12-16 08:32:35', '2025-12-16 08:32:35');

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `order_detail_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price_at_order` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`order_detail_id`, `order_id`, `item_id`, `quantity`, `price_at_order`, `subtotal`) VALUES
(1, 1, 5, 2, 8.50, 17.00),
(2, 1, 11, 1, 2.50, 2.50),
(3, 1, 14, 1, 3.00, 3.00),
(4, 1, 17, 1, 2.00, 2.00),
(5, 2, 2, 1, 3.50, 3.50),
(6, 2, 4, 1, 4.50, 4.50),
(7, 2, 3, 1, 4.00, 4.00),
(8, 2, 14, 1, 3.00, 3.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_status_history`
--

CREATE TABLE `order_status_history` (
  `history_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_status_history`
--

INSERT INTO `order_status_history` (`history_id`, `order_id`, `old_status`, `new_status`, `changed_by`, `changed_at`, `notes`) VALUES
(1, 1, 'confirmed', 'confirmed', 2, '2025-12-16 07:45:25', NULL),
(2, 1, 'preparing', 'preparing', 2, '2025-12-16 07:46:52', NULL),
(3, 1, 'ready', 'ready', 2, '2025-12-16 07:47:04', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','chef','delivery','admin') NOT NULL,
  `address` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'default-avatar.png',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone_number`, `password_hash`, `role`, `address`, `profile_image`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'Admin User', 'admin@fooddelivery.com', '07501111111', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'admin', 'Sulaymaniyah, Admin Office', 'default-avatar.png', 1, '2025-12-15 20:59:15', '2025-12-17 10:28:12'),
(2, 'Chef Omar Hassan', 'chef1@fooddelivery.com', '07502222222', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'chef', 'Sulaymaniyah, Kitchen 1', 'default-avatar.png', 1, '2025-12-15 20:59:15', '2025-12-17 10:26:27'),
(3, 'Chef Layla Ahmed', 'chef2@fooddelivery.com', '07502222223', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'chef', 'Sulaymaniyah, Kitchen 2', 'default-avatar.png', 1, '2025-12-15 20:59:15', NULL),
(4, 'Driver Ali Mohammed', 'driver1@fooddelivery.com', '07503333333', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'delivery', 'Sulaymaniyah', 'default-avatar.png', 1, '2025-12-15 20:59:15', '2025-12-16 07:47:28'),
(5, 'Driver Sara Karim', 'driver2@fooddelivery.com', '07503333334', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'delivery', 'Sulaymaniyah', 'default-avatar.png', 1, '2025-12-15 20:59:15', NULL),
(6, 'Ahmed Ali', 'customer1@test.com', '07504444444', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'customer', 'Sulaymaniyah, Malik Mahmud St., Building 5', 'default-avatar.png', 1, '2025-12-15 20:59:15', '2025-12-17 10:59:18'),
(7, 'Noor Hassan', 'customer2@test.com', '07504444445', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'customer', 'Sulaymaniyah, Salim St., Apartment 12', 'default-avatar.png', 1, '2025-12-15 20:59:15', '2025-12-15 22:00:54'),
(8, 'Yousif Ibrahim', 'customer3@test.com', '07504444446', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'customer', 'Sulaymaniyah, City Center, Floor 3', 'default-avatar.png', 1, '2025-12-15 20:59:15', NULL),
(9, 'Adam', 'Adam@gmail.com', '07700317591', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'admin', 'sulaymaniyah', 'default-avatar.png', 1, '2025-12-15 21:44:28', NULL),
(10, 'Test User', 'test@test.com', '07500000000', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'customer', 'Test Address', 'default-avatar.png', 1, '2025-12-16 06:51:31', NULL),
(11, 'aaa', 'aaa@gmail.com', '12345678', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'customer', 'tiu', 'default-avatar.png', 1, '2025-12-16 07:25:28', '2025-12-16 07:25:42'),
(12, 'hello', 'hello@gmail.com', '12345678', '$2y$10$My/KIH1oZp304d7dw8h03uaABXRr0rjJQnenCcFMN/8a6Zp2iUUIO', 'customer', 'kani ba', 'default-avatar.png', 1, '2025-12-17 10:21:36', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD UNIQUE KEY `unique_cart_item` (`customer_id`,`item_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_availability` (`availability`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_user_unread` (`user_id`,`is_read`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `chef_id` (`chef_id`),
  ADD KEY `delivery_person_id` (`delivery_person_id`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_date` (`order_date`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`order_detail_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `changed_by` (`changed_by`),
  ADD KEY `idx_order` (`order_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `order_detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `order_status_history`
--
ALTER TABLE `order_status_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `menu` (`item_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`chef_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`delivery_person_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `menu` (`item_id`);

--
-- Constraints for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
