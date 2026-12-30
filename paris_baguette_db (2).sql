-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 03:17 PM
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
-- Database: `paris_baguette_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `badges`
--

CREATE TABLE `badges` (
  `badge_id` int(11) NOT NULL,
  `badge_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `badges`
--

INSERT INTO `badges` (`badge_id`, `badge_name`, `description`, `image`) VALUES
(1, 'First Bite', 'Complete your first purchase.', 'images/firstbite.png'),
(2, 'Pastry Explorer', 'Purchase products from 3 different categories.', 'images/pastryexplorer.png'),
(3, 'Cake Lover', 'Purchase at least 3 cakes.', 'images/cakelover.png'),
(4, 'Loyal Customer', 'Complete 5 purchases to earn this badge.', 'images/loyalcustomer.png');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`) VALUES
(1, 'Breads'),
(2, 'Pastries'),
(3, 'Cakes'),
(4, 'Sandwiches'),
(5, 'Beverages');

-- --------------------------------------------------------

--
-- Table structure for table `challenges`
--

CREATE TABLE `challenges` (
  `challenge_id` int(11) NOT NULL,
  `challenge_name` varchar(150) NOT NULL,
  `challenge_type` enum('individual','squad') NOT NULL DEFAULT 'individual',
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `target_value` int(11) NOT NULL,
  `bonus_points` int(11) DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `challenges`
--

INSERT INTO `challenges` (`challenge_id`, `challenge_name`, `challenge_type`, `description`, `image`, `target_value`, `bonus_points`, `start_date`, `end_date`, `status`) VALUES
(2, 'Croissant Lover', 'individual', 'Buy 3 croissants to complete this challenge.', 'images/buttercroissant.png', 3, 40, '2026-12-23', '2027-02-28', 'active'),
(3, 'Coffee Addict', 'individual', 'Buy 4 beverages to complete this challenge.', 'images/icelatte.png', 4, 70, '2026-12-23', '2027-02-28', 'active'),
(4, 'Bread Collector', 'individual', 'Buy 5 bread or pastries to complete this challenge.', 'images/berriescreamtart.png', 5, 100, '2026-12-23', '2027-02-28', 'active'),
(6, 'Coffee Crew', 'squad', 'Purchase 8 beverages together with your squad!', 'images/coffee_crew.png', 8, 80, '2026-12-29', '2027-02-28', 'active'),
(7, 'Pastry Party', 'squad', 'Purchase 15 bakery products together with your squad!', 'images/pastry_party.png', 15, 150, '2026-12-29', '2027-02-28', 'active'),
(8, 'Breakfast Buddies', 'squad', 'Purchase 20 bakery products together with your squad!', 'images/breakfast_buddies.png', 20, 200, '2026-12-29', '2027-02-28', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `challenge_progress`
--

CREATE TABLE `challenge_progress` (
  `progress_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `current_progress` int(11) DEFAULT 0,
  `completed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `challenge_progress`
--

INSERT INTO `challenge_progress` (`progress_id`, `user_id`, `challenge_id`, `current_progress`, `completed`) VALUES
(1, 1, 2, 3, 1),
(2, 1, 3, 4, 1),
(3, 1, 4, 2, 0),
(4, 2, 2, 3, 1),
(5, 2, 4, 5, 1),
(6, 2, 3, 2, 0),
(7, 4, 2, 3, 1),
(8, 4, 3, 4, 1),
(9, 4, 4, 5, 1),
(10, 5, 3, 2, 0),
(11, 5, 2, 3, 1),
(12, 5, 4, 3, 0),
(13, 7, 3, 4, 1),
(14, 7, 2, 3, 1),
(15, 7, 4, 3, 0),
(16, 6, 2, 2, 0),
(17, 6, 4, 5, 1),
(18, 8, 3, 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `customer_badges`
--

CREATE TABLE `customer_badges` (
  `customer_badge_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `badge_id` int(11) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_badges`
--

INSERT INTO `customer_badges` (`customer_badge_id`, `user_id`, `badge_id`, `earned_at`) VALUES
(1, 1, 1, '2026-12-23 12:29:24'),
(2, 2, 1, '2026-12-23 12:29:24'),
(4, 1, 3, '2026-12-23 12:29:24'),
(5, 2, 3, '2026-12-23 12:29:24'),
(7, 1, 2, '2026-12-23 12:29:24'),
(9, 2, 2, '2026-12-23 13:06:31'),
(17, 2, 4, '2026-12-23 13:08:09'),
(18, 1, 4, '2026-12-23 13:31:00'),
(19, 4, 1, '2026-12-23 14:56:40'),
(20, 4, 2, '2026-12-23 14:56:40'),
(23, 5, 1, '2026-12-23 16:09:11'),
(24, 5, 3, '2026-12-23 16:09:11'),
(26, 5, 2, '2026-12-23 16:10:57'),
(38, 4, 4, '2026-12-29 10:18:55'),
(44, 7, 1, '2026-12-29 10:46:54'),
(48, 6, 1, '2026-12-30 07:46:50'),
(49, 6, 2, '2026-12-30 07:46:50'),
(50, 6, 3, '2026-12-30 07:46:50'),
(54, 8, 1, '2026-12-30 11:20:47');

-- --------------------------------------------------------

--
-- Table structure for table `points_history`
--

CREATE TABLE `points_history` (
  `points_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `transaction_id` int(11) DEFAULT NULL,
  `points` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `points_history`
--

INSERT INTO `points_history` (`points_id`, `user_id`, `transaction_id`, `points`, `activity_type`, `description`, `created_at`) VALUES
(19, 4, 20, 59, 'earned', 'Earned from order PB20261223225640360', '2026-12-23 14:56:40'),
(20, 4, 20, 40, 'challenge_bonus', 'Completed Croissant Lover challenge', '2026-12-23 14:56:40'),
(21, 4, 21, 44, 'earned', 'Earned from order PB20261224000237723', '2026-12-23 16:02:37'),
(22, 4, 21, 100, 'challenge_bonus', 'Completed Bread Collector challenge', '2026-12-23 16:02:37'),
(23, 5, 22, 66, 'earned', 'Earned from order PB20261224000911576', '2026-12-23 16:09:11'),
(24, 5, 23, 37, 'earned', 'Earned from order PB20261224001057579', '2026-12-23 16:10:57'),
(25, 5, 23, 40, 'challenge_bonus', 'Completed Croissant Lover challenge', '2026-12-23 16:10:57'),
(26, 1, 24, 35, 'earned', 'Earned from order PB20261225230004543', '2026-12-25 15:00:04'),
(27, 1, 25, 28, 'earned', 'Earned from order PB20261225231806158', '2026-12-25 15:18:06'),
(28, 4, 26, 65, 'earned', 'Earned from order PB20261229172922448', '2026-12-29 09:29:22'),
(29, 4, 27, 26, 'earned', 'Earned from order PB20261229173052348', '2026-12-29 09:30:52'),
(30, 4, 27, 70, 'challenge_bonus', 'Completed Coffee Addict challenge', '2026-12-29 09:30:52'),
(31, 4, 28, 35, 'earned', 'Earned from order PB20261229173641198', '2026-12-29 09:36:41'),
(32, 4, 29, 26, 'earned', 'Earned from order PB20261229173945868', '2026-12-29 09:39:45'),
(33, 4, 30, 35, 'earned', 'Earned from order PB20261229181955715', '2026-12-29 10:19:55'),
(34, 2, 30, 80, 'challenge_bonus', 'Squad completed Coffee Crew challenge', '2026-12-29 10:19:55'),
(35, 4, 30, 80, 'challenge_bonus', 'Squad completed Coffee Crew challenge', '2026-12-29 10:19:55'),
(36, 4, 31, 21, 'earned', 'Earned from order PB20261229182602378', '2026-12-29 10:26:02'),
(37, 2, 32, 10, 'earned', 'Earned from order PB20261229182849334', '2026-12-29 10:28:49'),
(38, 7, 33, 110, 'earned', 'Earned from order PB20261229184654515', '2026-12-29 10:46:54'),
(39, 7, 33, 70, 'challenge_bonus', 'Completed Coffee Addict challenge', '2026-12-29 10:46:54'),
(40, 6, 33, 80, 'challenge_bonus', 'Squad completed Coffee Crew challenge', '2026-12-29 10:46:54'),
(41, 7, 33, 80, 'challenge_bonus', 'Squad completed Coffee Crew challenge', '2026-12-29 10:46:54'),
(42, 7, 34, 26, 'earned', 'Earned from order PB20261229185543158', '2026-12-29 10:55:43'),
(43, 7, 34, 40, 'challenge_bonus', 'Completed Croissant Lover challenge', '2026-12-29 10:55:43'),
(44, 2, 35, 143, 'earned', 'Earned from order PB20261229192838191', '2026-12-29 11:28:38'),
(45, 2, 35, 150, 'challenge_bonus', 'Squad completed Pastry Party challenge', '2026-12-29 11:28:38'),
(46, 4, 35, 150, 'challenge_bonus', 'Squad completed Pastry Party challenge', '2026-12-29 11:28:38'),
(47, 2, 36, 21, 'earned', 'Earned from order PB20261230154258478', '2026-12-30 07:42:58'),
(48, 2, 36, 200, 'challenge_bonus', 'Squad completed Breakfast Buddies challenge', '2026-12-30 07:42:58'),
(49, 4, 36, 200, 'challenge_bonus', 'Squad completed Breakfast Buddies challenge', '2026-12-30 07:42:58'),
(50, 2, 36, 50, 'challenge_bonus', 'Mystery Squad Reward: 50 Mystery SweetQuest Points', '2026-12-30 07:42:58'),
(51, 4, 36, 50, 'challenge_bonus', 'Mystery Squad Reward: 50 Mystery SweetQuest Points', '2026-12-30 07:42:58'),
(52, 6, 37, 202, 'earned', 'Earned from order PB20261230154650573', '2026-12-30 07:46:50'),
(53, 6, 37, 100, 'challenge_bonus', 'Completed Bread Collector challenge', '2026-12-30 07:46:50'),
(54, 6, 38, 41, 'earned', 'Earned from order PB20261230154753726', '2026-12-30 07:47:53'),
(55, 6, 38, 200, 'challenge_bonus', 'Squad completed Breakfast Buddies challenge', '2026-12-30 07:47:53'),
(56, 7, 38, 200, 'challenge_bonus', 'Squad completed Breakfast Buddies challenge', '2026-12-30 07:47:53'),
(57, 6, 38, 100, 'challenge_bonus', 'Mystery Squad Reward: 100 Mystery SweetQuest Points', '2026-12-30 07:47:53'),
(58, 7, 38, 100, 'challenge_bonus', 'Mystery Squad Reward: 100 Mystery SweetQuest Points', '2026-12-30 07:47:53'),
(59, 8, 39, 85, 'earned', 'Earned from order PB20261230192047382', '2026-12-30 11:20:47'),
(60, 8, 39, 70, 'challenge_bonus', 'Completed Coffee Addict challenge', '2026-12-30 11:20:47'),
(61, 9, 39, 80, 'challenge_bonus', 'Squad completed Coffee Crew challenge', '2026-12-30 11:20:47'),
(62, 8, 39, 80, 'challenge_bonus', 'Squad completed Coffee Crew challenge', '2026-12-30 11:20:47'),
(63, 9, 39, 150, 'challenge_bonus', 'Mystery Squad Reward: 150 Mystery SweetQuest Points', '2026-12-30 11:20:47'),
(64, 8, 39, 150, 'challenge_bonus', 'Mystery Squad Reward: 150 Mystery SweetQuest Points', '2026-12-30 11:20:47');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `status` enum('available','unavailable') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `image`, `stock`, `status`) VALUES
(1, 2, 'Almond Croissant', 'Buttery croissant topped with sliced almonds.', 10.90, 'images/almondcroissant.png', 1, 'available'),
(2, 5, 'Americano', 'Rich espresso coffee with hot water.', 8.90, 'images/americano.png', 10, 'available'),
(3, 3, 'Berries Cream Tart', 'Delicate cream tart topped with fresh berries.', 13.90, 'images/berriescreamtart.png', 3, 'available'),
(4, 2, 'Butter Croissant', 'Classic French croissant with a golden flaky texture.', 8.90, 'images/buttercroissant.png', 8, 'available'),
(5, 1, 'Cheesy Sausage Bread', 'Soft bread filled with savoury sausage and cheese.', 10.90, 'images/cheesysausagebread.png', 17, 'available'),
(6, 1, 'Chicken Sausage Roll', 'Golden pastry roll filled with chicken sausage.', 9.90, 'images/chickensausageroll.png', 19, 'available'),
(7, 3, 'Chocolate Cake', 'Rich chocolate cake with smooth chocolate frosting.', 69.90, 'images/chocolatecake(whole).png', 9, 'available'),
(8, 3, 'Chocolate Cake Slice', 'Delicious slice of layered chocolate cake.', 16.90, 'images/chocolatecake.png', 11, 'available'),
(9, 3, 'Chocolate Mousse Cake', 'Smooth and creamy chocolate mousse cake.', 18.90, 'images/chocolatemoussecake.png', 10, 'available'),
(10, 1, 'Cream Cheese Bread', 'Soft freshly baked bread filled with cream cheese.', 9.90, 'images/creamcheesebread.png', 20, 'available'),
(11, 5, 'Earl Grey Tea', 'Classic aromatic Earl Grey tea.', 9.90, 'images/earlgreytea.png', 16, 'available'),
(13, 1, 'Garlic Bread', 'Freshly baked bread with savoury garlic butter.', 8.90, 'images/garlicbread.png', 20, 'available'),
(14, 5, 'Iced Chocolate', 'Rich chocolate drink served chilled.', 12.90, 'images/icechocolate.png', 29, 'available'),
(15, 5, 'Iced Latte', 'Espresso combined with fresh milk and ice.', 11.90, 'images/icelatte.png', 28, 'available'),
(16, 5, 'Matcha Latte', 'Creamy Japanese matcha blended with milk.', 13.90, 'images/matchalatte.png', 27, 'available'),
(17, 2, 'Pain au Chocolat', 'Flaky French pastry filled with chocolate.', 9.90, 'images/painauchocolat.png', 20, 'available'),
(18, 3, 'Strawberry Shortcake', 'Soft sponge cake layered with fresh strawberries and cream.', 18.90, 'images/strawberryshortcake.png', 10, 'available'),
(19, 3, 'Tiramisu', 'Classic Italian dessert with coffee and creamy layers.', 16.90, 'images/tiramisu.png', 15, 'available'),
(20, 3, 'Pistachio Cake', 'Delicate cake with smooth pistachio cream.', 18.90, 'images/pistachiocake.png', 11, 'available'),
(21, 1, 'Strawberry Cream Tart', 'Buttery crisp tart filled with Earl Grey cream and fresh strawberries.', 13.90, 'images/strawberrycreamtart.png', 8, 'available'),
(22, 2, 'Floral Tea', 'Refreshing tea with delicate floral notes.', 9.90, 'images/floraltea.png', 17, 'available');

-- --------------------------------------------------------

--
-- Table structure for table `redemptions`
--

CREATE TABLE `redemptions` (
  `redemption_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reward_id` int(11) NOT NULL,
  `points_used` int(11) NOT NULL,
  `redemption_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `redemptions`
--

INSERT INTO `redemptions` (`redemption_id`, `user_id`, `reward_id`, `points_used`, `redemption_date`, `status`) VALUES
(1, 1, 1, 80, '2026-12-22 11:13:47', 'approved'),
(2, 1, 1, 80, '2026-12-23 06:10:16', 'pending'),
(3, 2, 3, 150, '2026-12-23 13:10:15', 'rejected'),
(4, 2, 3, 150, '2026-12-23 13:10:28', 'rejected'),
(5, 5, 1, 100, '2026-12-23 16:11:15', 'pending'),
(6, 8, 3, 250, '2026-12-30 11:21:41', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `reward_id` int(11) NOT NULL,
  `reward_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `points_required` int(11) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `status` enum('available','unavailable') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`reward_id`, `reward_name`, `description`, `image`, `points_required`, `stock`, `status`) VALUES
(1, 'Free Butter Croissant', '', 'buttercroissant.png', 100, 30, 'available'),
(2, 'Iced Latte', '', 'icelatte.png', 150, 25, 'available'),
(3, 'Chocolate Cake Slice', '', 'chocolatecake.png', 250, 10, 'available'),
(4, 'Pastry Gift Set', '', 'pastrygiftset.png', 400, 5, 'available');

-- --------------------------------------------------------

--
-- Table structure for table `squads`
--

CREATE TABLE `squads` (
  `squad_id` int(11) NOT NULL,
  `squad_name` varchar(100) NOT NULL,
  `invite_code` varchar(20) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `squads`
--

INSERT INTO `squads` (`squad_id`, `squad_name`, `invite_code`, `created_by`, `created_at`) VALUES
(1, 'test', '91F82B306F57', 2, '2026-12-29 08:41:26'),
(2, 'Mek comei', '51C292B3387D', 6, '2026-12-29 10:39:49'),
(3, 'mek kelatey', '7F665326CDE0', 1, '2026-12-30 11:13:55'),
(4, 'mek comel', '60292256DC40', 9, '2026-12-30 11:19:21');

-- --------------------------------------------------------

--
-- Table structure for table `squad_challenge_progress`
--

CREATE TABLE `squad_challenge_progress` (
  `progress_id` int(11) NOT NULL,
  `squad_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `current_progress` int(11) NOT NULL DEFAULT 0,
  `completed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `squad_challenge_progress`
--

INSERT INTO `squad_challenge_progress` (`progress_id`, `squad_id`, `challenge_id`, `current_progress`, `completed`) VALUES
(1, 1, 6, 8, 1),
(2, 1, 7, 15, 1),
(3, 1, 8, 20, 1),
(4, 2, 6, 8, 1),
(5, 2, 7, 5, 0),
(6, 2, 8, 20, 1),
(7, 4, 6, 8, 1);

-- --------------------------------------------------------

--
-- Table structure for table `squad_members`
--

CREATE TABLE `squad_members` (
  `squad_member_id` int(11) NOT NULL,
  `squad_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `squad_members`
--

INSERT INTO `squad_members` (`squad_member_id`, `squad_id`, `user_id`) VALUES
(1, 1, 2),
(2, 1, 4),
(3, 2, 6),
(4, 2, 7),
(5, 3, 1),
(6, 4, 9),
(7, 4, 8);

-- --------------------------------------------------------

--
-- Table structure for table `squad_mystery_rewards`
--

CREATE TABLE `squad_mystery_rewards` (
  `mystery_reward_id` int(11) NOT NULL,
  `squad_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `reward_type` varchar(30) NOT NULL,
  `reward_value` int(11) NOT NULL,
  `reward_label` varchar(150) NOT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `squad_mystery_rewards`
--

INSERT INTO `squad_mystery_rewards` (`mystery_reward_id`, `squad_id`, `challenge_id`, `reward_type`, `reward_value`, `reward_label`, `awarded_at`) VALUES
(1, 1, 8, 'points', 50, '50 Mystery SweetQuest Points', '2026-12-30 07:42:58'),
(2, 2, 8, 'points', 100, '100 Mystery SweetQuest Points', '2026-12-30 07:47:53'),
(3, 4, 6, 'points', 150, '150 Mystery SweetQuest Points', '2026-12-30 11:20:47');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `transaction_number` varchar(30) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `transaction_date` datetime DEFAULT current_timestamp(),
  `subtotal` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `status` enum('completed','cancelled') DEFAULT 'completed',
  `delivery_name` varchar(100) NOT NULL,
  `delivery_phone` varchar(20) NOT NULL,
  `delivery_address` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_id`, `transaction_number`, `customer_id`, `staff_id`, `transaction_date`, `subtotal`, `total_amount`, `payment_method`, `status`, `delivery_name`, `delivery_phone`, `delivery_address`) VALUES
(20, 'PB20261223225640360', 4, NULL, '2026-12-23 22:56:40', 59.50, 59.50, 'Online Banking', 'completed', 'Alia Syazana', '01110904309', 'setapak, kuala lumpur'),
(21, 'PB20261224000237723', 4, NULL, '2026-12-24 00:02:37', 44.60, 44.60, 'Debit/Credit Card', 'completed', 'Alia Syazana', '0114567645', 'kampung datuk keramat, kuala lumpur'),
(22, 'PB20261224000911576', 5, NULL, '2026-12-24 00:09:11', 66.60, 66.60, 'Online Banking', 'completed', 'Aina Sofea', '0114567667', 'Setapak, Kuala Lumpur'),
(23, 'PB20261224001057579', 5, NULL, '2026-12-24 00:10:57', 37.60, 37.60, 'Debit/Credit Card', 'completed', 'Aina Sofea', '0114567667', 'Setapak, Kuala Lumpur'),
(24, 'PB20261225230004543', 1, NULL, '2026-12-25 23:00:04', 35.60, 35.60, 'Cash on Delivery', 'completed', 'ari', '0114567645', 'kl'),
(25, 'PB20261225231806158', 1, NULL, '2026-12-25 23:18:06', 28.70, 28.70, 'Online Banking', 'completed', 'ariyana aulia', '01110904309', 'kl'),
(26, 'PB20261229172922448', 4, NULL, '2026-12-29 17:29:22', 65.40, 65.40, 'Cash on Delivery', 'completed', 'Alia Syazana', '0114567667', 'kl'),
(27, 'PB20261229173052348', 4, NULL, '2026-12-29 17:30:52', 26.70, 26.70, 'Cash on Delivery', 'completed', 'Alia Syazana', '0176004356', 'kl'),
(28, 'PB20261229173641198', 4, NULL, '2026-12-29 17:36:41', 35.60, 35.60, 'Cash on Delivery', 'completed', 'Alia Syazana', '0114567645', 'kl'),
(29, 'PB20261229173945868', 4, NULL, '2026-12-29 17:39:45', 26.70, 26.70, 'Cash on Delivery', 'completed', 'Alia Syazana', '0176004356', 'kl'),
(30, 'PB20261229181955715', 4, NULL, '2026-12-29 18:19:55', 35.70, 35.70, 'Cash on Delivery', 'completed', 'Alia Syazana', '01110904309', 'kl'),
(31, 'PB20261229182602378', 4, NULL, '2026-12-29 18:26:02', 21.80, 21.80, 'Online Banking', 'completed', 'Alia Syazana', '0114567667', 'kl'),
(32, 'PB20261229182849334', 2, NULL, '2026-12-29 18:28:49', 10.90, 10.90, 'Debit/Credit Card', 'completed', 'ariyana aulia', '0114567645', 'kl'),
(33, 'PB20261229184654515', 7, NULL, '2026-12-29 18:46:54', 110.10, 110.10, 'Online Banking', 'completed', 'Farah Batrisyia', '0114567667', 'kl'),
(34, 'PB20261229185543158', 7, NULL, '2026-12-29 18:55:43', 26.70, 26.70, 'Online Banking', 'completed', 'Farah Batrisyia', '0114567667', 'kl'),
(35, 'PB20261229192838191', 2, NULL, '2026-12-29 19:28:38', 143.50, 143.50, 'Online Banking', 'completed', 'ariyana aulia', '0176004356', 'kl'),
(36, 'PB20261230154258478', 2, NULL, '2026-12-30 15:42:58', 21.80, 21.80, 'Online Banking', 'completed', 'ariyana aulia', '0114567667', 'kl'),
(37, 'PB20261230154650573', 6, NULL, '2026-12-30 15:46:50', 202.50, 202.50, 'Online Banking', 'completed', 'HANNAH SORFINA', '0114567667', 'kl'),
(38, 'PB20261230154753726', 6, NULL, '2026-12-30 15:47:53', 41.70, 41.70, 'Online Banking', 'completed', 'HANNAH SORFINA', '0114567667', 'kl'),
(39, 'PB20261230192047382', 8, NULL, '2026-12-30 19:20:47', 85.10, 85.10, 'Online Banking', 'completed', 'NUR HUDA', '0114567667', 'setapak, kl');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_items`
--

CREATE TABLE `transaction_items` (
  `item_id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaction_items`
--

INSERT INTO `transaction_items` (`item_id`, `transaction_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(41, 20, 1, 3, 10.90, 32.70),
(42, 20, 8, 1, 16.90, 16.90),
(43, 20, 11, 1, 9.90, 9.90),
(44, 21, 1, 1, 10.90, 10.90),
(45, 21, 2, 1, 8.90, 8.90),
(46, 21, 3, 1, 13.90, 13.90),
(47, 21, 5, 1, 10.90, 10.90),
(48, 22, 8, 1, 16.90, 16.90),
(49, 22, 9, 1, 18.90, 18.90),
(50, 22, 15, 1, 11.90, 11.90),
(51, 22, 18, 1, 18.90, 18.90),
(52, 23, 1, 1, 10.90, 10.90),
(53, 23, 2, 1, 8.90, 8.90),
(54, 23, 4, 2, 8.90, 17.80),
(55, 24, 2, 4, 8.90, 35.60),
(56, 25, 1, 1, 10.90, 10.90),
(57, 25, 2, 2, 8.90, 17.80),
(58, 26, 1, 6, 10.90, 65.40),
(59, 27, 2, 3, 8.90, 26.70),
(60, 28, 2, 4, 8.90, 35.60),
(61, 29, 2, 3, 8.90, 26.70),
(62, 30, 15, 3, 11.90, 35.70),
(63, 31, 1, 2, 10.90, 21.80),
(64, 32, 1, 1, 10.90, 10.90),
(65, 33, 2, 1, 8.90, 8.90),
(66, 33, 15, 5, 11.90, 59.50),
(67, 33, 16, 3, 13.90, 41.70),
(68, 34, 4, 3, 8.90, 26.70),
(69, 35, 1, 5, 10.90, 54.50),
(70, 35, 4, 10, 8.90, 89.00),
(71, 36, 1, 2, 10.90, 21.80),
(72, 37, 1, 2, 10.90, 21.80),
(73, 37, 3, 7, 13.90, 97.30),
(74, 37, 21, 6, 13.90, 83.40),
(75, 38, 3, 3, 13.90, 41.70),
(76, 39, 2, 4, 8.90, 35.60),
(77, 39, 11, 5, 9.90, 49.50);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','staff','customer') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `avatar` varchar(255) DEFAULT 'avatar1.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `phone`, `role`, `created_at`, `avatar`) VALUES
(1, 'ariyana aulia', 'aariyana.aulia@gmail.com', '$2y$10$.zkbClv5ps5KprBG55XO7.BvddGNBMLg.N8neoaCRbijaJIo4Xjke', '+60 11 1092 4356', 'admin', '2026-12-22 04:25:53', 'avatar1.jpg'),
(2, 'ariyana aulia', 'aariyana.auli@gmail.com', '$2y$10$dum3sb.ZU0oKHOhBXZaAHeAcEG.ik2CTVjDpCQuWmfk79n5zx6OG6', '+60 11 1092 4356', 'customer', '2026-12-22 04:30:39', 'avatar2.jpg'),
(3, 'farah', 'farah00@gmail.com', '$2y$10$fepNtF4io9jdq.LA7RmGjOrPgYv1oQNKARLo7SxlLdwM72SMnOqWa', '0135647890', 'customer', '2026-12-22 07:17:23', 'avatar1.jpg'),
(4, 'Alia Syazana', 'aliasyazana@gmail.com', '$2y$10$ylRTOcGj83mTnAdkHLgIa.1NEUhX/T.lvhuiY1Rwpxlw1pX7krXqC', '01110984609', 'customer', '2026-12-23 14:54:37', 'avatar1.jpg'),
(5, 'Aina Sofea', 'ainasofea@gmail.com', '$2y$10$h8LaXMboHws3VH8WoirJk.FkNlxBhfak5SFpMKsO8jDzq6WG/GaQi', '0119876756', 'customer', '2026-12-23 16:06:20', 'avatar1.jpg'),
(6, 'HANNAH SORFINA', 'hanasrfna@gmail.com', '$2y$10$kY4ufrd2tFGSpZfrwk2rJek60Uj8cMm2yqIKZVfDK4Efs.Pgp4qIC', '0176466447', 'customer', '2026-12-29 10:37:52', 'avatar1.jpg'),
(7, 'Farah Batrisyia', 'farahbatrisyia@gmail.com', '$2y$10$NSYOZtgHK3voE653RYMeFu8.bjuak2frKovj5yqno4KYmBtl70iO2', '0115469870', 'customer', '2026-12-29 10:41:48', 'avatar1.jpg'),
(8, 'NUR HUDA', 'nurhuda@gmail.com', '$2y$10$b0yQkVIF6V.n0RYledCkaOrDOBbUvaep8Wzl9CJGfWber7IhWOPbi', '0176466498', 'customer', '2026-12-30 11:16:26', 'avatar1.jpg'),
(9, 'NUR LIYANA', 'nurliyana@gmail.com', '$2y$10$TCVzbgxLwo92Evpp9JM8IOrSysAkX5AmWFPhXEctnX6fJDT3cHFa6', '0135647890', 'customer', '2026-12-30 11:17:47', 'avatar2.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `badges`
--
ALTER TABLE `badges`
  ADD PRIMARY KEY (`badge_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `challenges`
--
ALTER TABLE `challenges`
  ADD PRIMARY KEY (`challenge_id`),
  ADD KEY `idx_challenge_status` (`status`);

--
-- Indexes for table `challenge_progress`
--
ALTER TABLE `challenge_progress`
  ADD PRIMARY KEY (`progress_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `challenge_id` (`challenge_id`);

--
-- Indexes for table `customer_badges`
--
ALTER TABLE `customer_badges`
  ADD PRIMARY KEY (`customer_badge_id`),
  ADD UNIQUE KEY `unique_user_badge` (`user_id`,`badge_id`),
  ADD KEY `badge_id` (`badge_id`);

--
-- Indexes for table `points_history`
--
ALTER TABLE `points_history`
  ADD PRIMARY KEY (`points_id`),
  ADD KEY `transaction_id` (`transaction_id`),
  ADD KEY `idx_points_user` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_product_name` (`product_name`);

--
-- Indexes for table `redemptions`
--
ALTER TABLE `redemptions`
  ADD PRIMARY KEY (`redemption_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reward_id` (`reward_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`reward_id`);

--
-- Indexes for table `squads`
--
ALTER TABLE `squads`
  ADD PRIMARY KEY (`squad_id`),
  ADD UNIQUE KEY `invite_code` (`invite_code`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `squad_challenge_progress`
--
ALTER TABLE `squad_challenge_progress`
  ADD PRIMARY KEY (`progress_id`),
  ADD UNIQUE KEY `unique_squad_challenge` (`squad_id`,`challenge_id`),
  ADD KEY `challenge_id` (`challenge_id`);

--
-- Indexes for table `squad_members`
--
ALTER TABLE `squad_members`
  ADD PRIMARY KEY (`squad_member_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_squad_members_squad_id` (`squad_id`);

--
-- Indexes for table `squad_mystery_rewards`
--
ALTER TABLE `squad_mystery_rewards`
  ADD PRIMARY KEY (`mystery_reward_id`),
  ADD UNIQUE KEY `unique_squad_challenge` (`squad_id`,`challenge_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD UNIQUE KEY `transaction_number` (`transaction_number`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `idx_transaction_date` (`transaction_date`),
  ADD KEY `idx_customer_transaction` (`customer_id`);

--
-- Indexes for table `transaction_items`
--
ALTER TABLE `transaction_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `transaction_id` (`transaction_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `badges`
--
ALTER TABLE `badges`
  MODIFY `badge_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `challenges`
--
ALTER TABLE `challenges`
  MODIFY `challenge_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `challenge_progress`
--
ALTER TABLE `challenge_progress`
  MODIFY `progress_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `customer_badges`
--
ALTER TABLE `customer_badges`
  MODIFY `customer_badge_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `points_history`
--
ALTER TABLE `points_history`
  MODIFY `points_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `redemptions`
--
ALTER TABLE `redemptions`
  MODIFY `redemption_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `reward_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `squads`
--
ALTER TABLE `squads`
  MODIFY `squad_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `squad_challenge_progress`
--
ALTER TABLE `squad_challenge_progress`
  MODIFY `progress_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `squad_members`
--
ALTER TABLE `squad_members`
  MODIFY `squad_member_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `squad_mystery_rewards`
--
ALTER TABLE `squad_mystery_rewards`
  MODIFY `mystery_reward_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `transaction_items`
--
ALTER TABLE `transaction_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `challenge_progress`
--
ALTER TABLE `challenge_progress`
  ADD CONSTRAINT `challenge_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `challenge_progress_ibfk_2` FOREIGN KEY (`challenge_id`) REFERENCES `challenges` (`challenge_id`);

--
-- Constraints for table `customer_badges`
--
ALTER TABLE `customer_badges`
  ADD CONSTRAINT `customer_badges_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `customer_badges_ibfk_2` FOREIGN KEY (`badge_id`) REFERENCES `badges` (`badge_id`);

--
-- Constraints for table `points_history`
--
ALTER TABLE `points_history`
  ADD CONSTRAINT `points_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `points_history_ibfk_2` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`transaction_id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `redemptions`
--
ALTER TABLE `redemptions`
  ADD CONSTRAINT `redemptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `redemptions_ibfk_2` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`reward_id`);

--
-- Constraints for table `squads`
--
ALTER TABLE `squads`
  ADD CONSTRAINT `squads_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `squad_challenge_progress`
--
ALTER TABLE `squad_challenge_progress`
  ADD CONSTRAINT `squad_challenge_progress_ibfk_1` FOREIGN KEY (`squad_id`) REFERENCES `squads` (`squad_id`),
  ADD CONSTRAINT `squad_challenge_progress_ibfk_2` FOREIGN KEY (`challenge_id`) REFERENCES `challenges` (`challenge_id`);

--
-- Constraints for table `squad_members`
--
ALTER TABLE `squad_members`
  ADD CONSTRAINT `squad_members_ibfk_1` FOREIGN KEY (`squad_id`) REFERENCES `squads` (`squad_id`),
  ADD CONSTRAINT `squad_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `transaction_items`
--
ALTER TABLE `transaction_items`
  ADD CONSTRAINT `transaction_items_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`transaction_id`),
  ADD CONSTRAINT `transaction_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
