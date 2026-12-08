-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 23, 2026 at 05:26 PM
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
-- Database: `superpos`
--

-- --------------------------------------------------------

--
-- Table structure for table `action_logs`
--

CREATE TABLE `action_logs` (
  `id` bigint(20) NOT NULL,
  `tenant_id` bigint(20) NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `action_type` varchar(100) NOT NULL,
  `target_table` varchar(100) DEFAULT NULL,
  `target_id` bigint(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `action_logs`
--

INSERT INTO `action_logs` (`id`, `tenant_id`, `user_id`, `action_type`, `target_table`, `target_id`, `description`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 1, 'return_restocked', 'returns', 6, 'User #1 restocked Return #6 (Product #0, Qty 2, Location #2)', '{\"stock_before\":false}', '{\"stock_after\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 21:10:16'),
(2, 1, 1, 'return_restocked', 'returns', 7, 'User #1 restocked Return #7 (Product #2, Qty 5, Location #2)', '{\"stock_before\":{\"current_stock\":\"7.0000\",\"on_hold\":\"5.0000\"}}', '{\"stock_after\":{\"current_stock\":\"7.0000\",\"on_hold\":\"0.0000\"}}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 21:18:13'),
(3, 1, 1, 'return_restocked', 'returns', 7, 'User #1 restocked Return #7 (Product #2, Qty 5, Location #2)', '{\"stock_before\":{\"current_stock\":\"7.0000\",\"on_hold\":\"0.0000\"}}', '{\"stock_after\":{\"current_stock\":\"7.0000\",\"on_hold\":\"0.0000\"}}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 21:24:49'),
(4, 1, 1, 'return_restocked', 'returns', 7, 'User #1 restocked Return #7 (Product #2, Qty 5, Location #2)', '{\"stock_before\":{\"current_stock\":\"7.0000\",\"on_hold\":\"0.0000\"}}', '{\"stock_after\":{\"current_stock\":\"12.0000\",\"on_hold\":\"0.0000\"}}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 22:52:09'),
(5, 1, 1, 'return_restocked', 'returns', 7, 'User #1 restocked Return #7 (Product #2, Qty 5, Location #2)', '{\"stock_before\":{\"current_stock\":\"12.0000\",\"on_hold\":\"5.0000\"}}', '{\"stock_after\":{\"current_stock\":\"17.0000\",\"on_hold\":\"0.0000\"}}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 23:03:39'),
(6, 1, 1, 'return_restocked', 'returns', 7, 'User #1 restocked Return #7 (Product #2, Qty 5, Location #2)', '{\"stock_before\":{\"current_stock\":\"12.0000\",\"on_hold\":\"5.0000\"}}', '{\"stock_after\":{\"current_stock\":\"17.0000\",\"on_hold\":\"0.0000\"}}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 23:08:36'),
(7, 1, 1, 'user_deactivated', 'users', 13, 'Deactivated user: canon (mosecanon98@gmail.com)', '{\"status\":1,\"updated_at\":null}', '{\"status\":0,\"updated_at\":\"2026-01-22 13:45:00\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-22 15:45:00');

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `logo` varchar(255) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `tenant_id`, `is_default`, `name`, `address`, `phone`, `email`, `logo`, `status`, `created_at`) VALUES
(1, 1, 1, 'Veen Africa Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(2, 2, 1, 'Flosphy Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(3, 5, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(4, 6, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(5, 7, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(6, 8, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(7, 9, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(8, 10, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(9, 12, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04'),
(10, 13, 1, 'Veen Group Main Branch', NULL, NULL, NULL, '', 1, '2026-09-11 14:06:04');

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id`, `tenant_id`, `name`, `slug`, `description`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 1, 'Huawei', 'huawei', '', 1, 0, '2025-09-28 18:18:06', '2025-09-28 18:18:06'),
(4, 1, 'Samsung', 'samsung-phones', '', 1, 0, '2025-09-28 18:20:19', '2025-09-28 18:20:19'),
(7, 1, 'Nike', 'nike', NULL, 1, 1, '2026-01-12 19:18:13', '2026-01-12 19:18:13'),
(8, 13, 'Apple', 'apple', '', 1, 0, '2026-09-15 09:26:05', '2026-09-15 09:26:05');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `tenant_id`, `name`, `slug`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'Smartphones', 'smartphones', 1, 0, '2025-09-28 11:03:04', '2025-09-28 11:03:04'),
(4, 1, 'Cooking Oil', 'cooking-oil', 1, 0, '2025-10-10 19:19:47', '2025-10-10 19:19:47'),
(5, 1, 'Electronics', 'electronics', 1, 1, '2026-01-12 19:12:32', '2026-01-12 19:12:32'),
(6, 1, 'Clothing', 'clothing', 1, 1, '2026-01-12 19:12:32', '2026-01-12 19:12:32'),
(7, 1, 'canon', 'canon', 1, 0, '2026-09-09 10:37:48', '2026-09-09 10:37:48'),
(11, 13, 'Smartphones', 'smartphones', 1, 0, '2026-09-10 11:07:58', '2026-09-10 11:36:48'),
(12, 13, 'Laptops', 'laptops', 1, 0, '2026-09-10 11:26:32', '2026-09-10 11:26:32');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tenant_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_code` varchar(100) NOT NULL,
  `customer_type` enum('individual','business') DEFAULT 'individual',
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `alt_phone` varchar(50) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `county` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address_line1` varchar(255) DEFAULT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `credit_limit` decimal(15,2) DEFAULT 0.00,
  `current_balance` decimal(15,2) DEFAULT 0.00,
  `points_balance` int(11) DEFAULT 0,
  `total_spent` decimal(15,2) DEFAULT 0.00,
  `last_purchase_date` datetime DEFAULT NULL,
  `id_number` varchar(100) DEFAULT NULL,
  `tax_pin` varchar(100) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','blacklisted','deleted') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `tenant_id`, `location_id`, `customer_code`, `customer_type`, `first_name`, `last_name`, `business_name`, `email`, `phone`, `alt_phone`, `country`, `county`, `city`, `address_line1`, `address_line2`, `postal_code`, `credit_limit`, `current_balance`, `points_balance`, `total_spent`, `last_purchase_date`, `id_number`, `tax_pin`, `date_of_birth`, `gender`, `profile_image`, `status`, `notes`, `deleted_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 1, NULL, 'CUST-000001', 'individual', 'Mose', 'Canon', '', 'mm@gmail.com', '0741575274', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 40200.00, 0, 40200.00, '2026-02-12 20:18:11', NULL, NULL, NULL, NULL, NULL, 'active', NULL, NULL, '2026-02-10 23:19:30', '2026-02-12 20:18:11', 1, NULL),
(3, 1, NULL, 'IND-202602-0001', 'individual', 'Mose', 'Canon', '', 'mm@gmail.com', '0741575274', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, 0, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, 'active', NULL, NULL, '2026-02-17 19:34:44', '2026-02-17 19:34:44', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `deletion_logs`
--

CREATE TABLE `deletion_logs` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `entity_name` varchar(255) NOT NULL,
  `deleted_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`deleted_data`)),
  `restored` tinyint(1) DEFAULT 0,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `restored_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deletion_logs`
--

INSERT INTO `deletion_logs` (`id`, `tenant_id`, `user_id`, `entity_type`, `entity_id`, `entity_name`, `deleted_data`, `restored`, `deleted_at`, `restored_at`) VALUES
(1, 1, 1, 'category', 3, 'Wheat Flour', '{\"id\":3,\"tenant_id\":1,\"name\":\"Wheat Flour\",\"slug\":\"wheat-flour\",\"status\":1,\"created_at\":\"2025-09-28 14:20:09\",\"updated_at\":\"2025-09-28 14:29:14\"}', 0, '2025-09-28 11:43:13', NULL),
(2, 1, 1, 'subcategory', 1, 'Budget Phones', '{\"id\":1,\"tenant_id\":1,\"category_id\":1,\"name\":\"Budget Phones\",\"description\":\"s\",\"status\":1,\"created_at\":\"2025-09-28 16:12:59\"}', 0, '2025-09-28 13:31:04', NULL),
(3, 1, 1, 'brand', 1, 'Huawei', '{\"id\":1,\"tenant_id\":1,\"name\":\"Huawei\",\"slug\":\"huawei\",\"description\":\"s\",\"status\":1,\"created_at\":\"2025-09-28 21:02:24\",\"updated_at\":\"2025-09-28 21:14:56\"}', 0, '2025-09-28 18:17:54', NULL),
(4, 1, 1, 'brand', 3, 'Versman', '{\"id\":3,\"tenant_id\":1,\"name\":\"Versman\",\"slug\":\"versman-cool\",\"description\":\"\",\"status\":1,\"created_at\":\"2025-09-28 21:18:30\",\"updated_at\":\"2025-09-28 21:21:03\"}', 0, '2025-09-28 18:21:15', NULL),
(5, 1, 1, 'location', 3, 'Veen Moi', '{\"id\":3,\"tenant_id\":1,\"name\":\"Veen Moi\",\"code\":\"6F722E40\",\"type\":\"deport\",\"address\":\"Nakuru\",\"contact_person\":\"Canon\",\"phone\":\"0741575274\",\"email\":\"mosecanon46@gmail.com\",\"status\":1,\"created_at\":\"2025-10-07 00:10:17\",\"updated_at\":\"2025-10-07 00:50:49\",\"updated_by\":1,\"logo\":\"uploads\\/logos\\/logo_68e439b9f059d.png\",\"deleted_at\":null}', 1, '2025-10-06 22:04:28', '2025-10-06 22:17:50'),
(6, 1, 1, 'location', 3, 'Veen Moi', '{\"id\":3,\"tenant_id\":1,\"name\":\"Veen Moi\",\"code\":\"6F722E40\",\"type\":\"deport\",\"address\":\"Nakuru\",\"contact_person\":\"Canon\",\"phone\":\"0741575274\",\"email\":\"mosecanon46@gmail.com\",\"status\":1,\"created_at\":\"2025-10-07 00:10:17\",\"updated_at\":\"2025-10-07 01:17:50\",\"updated_by\":1,\"logo\":\"uploads\\/logos\\/logo_68e439b9f059d.png\",\"deleted_at\":null}', 1, '2025-10-06 22:18:54', '2025-10-06 22:19:01'),
(7, 1, 1, 'location', 3, 'Veen Moi', '{\"id\":3,\"tenant_id\":1,\"name\":\"Veen Moi\",\"code\":\"6F722E40\",\"type\":\"deport\",\"address\":\"Nakuru\",\"contact_person\":\"Canon\",\"phone\":\"0741575274\",\"email\":\"mosecanon46@gmail.com\",\"status\":1,\"created_at\":\"2025-10-07 00:10:17\",\"updated_at\":\"2025-10-07 01:19:01\",\"updated_by\":1,\"logo\":\"uploads\\/logos\\/logo_68e439b9f059d.png\",\"deleted_at\":null}', 1, '2025-10-06 22:20:20', '2025-10-06 22:20:25'),
(8, 1, 1, 'location', 3, 'Veen Moi', '{\"id\":3,\"tenant_id\":1,\"name\":\"Veen Moi\",\"code\":\"6F722E40\",\"type\":\"deport\",\"address\":\"Nakuru\",\"contact_person\":\"Canon\",\"phone\":\"0741575274\",\"email\":\"mosecanon46@gmail.com\",\"status\":1,\"created_at\":\"2025-10-07 00:10:17\",\"updated_at\":\"2025-10-07 01:20:25\",\"updated_by\":1,\"logo\":\"uploads\\/logos\\/logo_68e439b9f059d.png\",\"deleted_at\":null}', 1, '2025-10-06 22:22:30', '2025-10-06 22:22:38'),
(9, 1, 1, 'location', 3, 'Veen Moi', '{\"id\":3,\"tenant_id\":1,\"name\":\"Veen Moi\",\"code\":\"6F722E40\",\"type\":\"deport\",\"address\":\"Nakuru\",\"contact_person\":\"Canon\",\"phone\":\"0741575274\",\"email\":\"mosecanon46@gmail.com\",\"status\":1,\"created_at\":\"2025-10-07 00:10:17\",\"updated_at\":\"2025-10-07 01:22:38\",\"updated_by\":1,\"logo\":\"uploads\\/logos\\/logo_68e439b9f059d.png\",\"deleted_at\":null}', 1, '2025-10-06 22:23:35', '2025-10-06 22:23:43'),
(10, 1, 1, 'location', 3, 'Veen Moi', '{\"id\":3,\"tenant_id\":1,\"name\":\"Veen Moi\",\"code\":\"6F722E40\",\"type\":\"deport\",\"address\":\"Nakuru\",\"contact_person\":\"Canon\",\"phone\":\"0741575274\",\"email\":\"mosecanon46@gmail.com\",\"status\":1,\"created_at\":\"2025-10-07 00:10:17\",\"updated_at\":\"2025-10-07 01:23:43\",\"updated_by\":1,\"logo\":\"uploads\\/logos\\/logo_68e439b9f059d.png\",\"deleted_at\":null}', 1, '2025-10-06 22:25:04', '2025-10-06 22:25:20'),
(11, 1, 1, 'location', 3, 'Veen Moi', '{\"id\":3,\"tenant_id\":1,\"name\":\"Veen Moi\",\"code\":\"6F722E40\",\"type\":\"deport\",\"address\":\"Nakuru\",\"contact_person\":\"Canon\",\"phone\":\"0741575274\",\"email\":\"mosecanon46@gmail.com\",\"status\":1,\"created_at\":\"2025-10-07 00:10:17\",\"updated_at\":\"2025-10-07 01:25:20\",\"updated_by\":1,\"logo\":\"uploads\\/logos\\/logo_68e439b9f059d.png\",\"deleted_at\":null}', 1, '2025-10-06 22:26:12', '2025-10-06 22:26:20'),
(12, 1, 1, 'supplier', 1, 'canon', '{\n    \"supplier\": {\n        \"id\": 1,\n        \"tenant_id\": 1,\n        \"name\": \"canon\",\n        \"email\": \"mosecanon46@gmail.com\",\n        \"phone\": \"0741575274\",\n        \"address\": \"Nairobi\",\n        \"city\": \"Nairobi\",\n        \"country\": \"Kenya\",\n        \"status\": 1,\n        \"created_at\": \"2025-11-23 00:37:27\"\n    },\n    \"deleted_by_user_id\": 1,\n    \"deleted_by_user_name\": \"Canon\",\n    \"deletion_time\": \"2025-11-23 11:39:17\"\n}', 0, '2025-11-23 10:39:17', NULL),
(13, 1, 1, 'brand', 5, 'Rina', '{\"id\":5,\"tenant_id\":1,\"name\":\"Rina\",\"slug\":\"rina\",\"description\":\"\",\"status\":1,\"created_by\":0,\"created_at\":\"2025-10-10 22:23:04\",\"updated_at\":\"2025-10-10 22:23:04\"}', 0, '2026-01-13 10:27:31', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `industries`
--

CREATE TABLE `industries` (
  `industry_id` int(11) NOT NULL,
  `industry_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `industries`
--

INSERT INTO `industries` (`industry_id`, `industry_name`, `description`, `is_active`, `created_at`) VALUES
(1, 'Supermarket', 'Supermarket', 1, '2025-09-18 21:23:23'),
(2, 'Pharmacy', 'Chemist', 1, '2025-09-18 21:29:03');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tenant_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(255) DEFAULT NULL COMMENT 'For non-database customers',
  `invoice_number` varchar(100) NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `payment_terms` enum('net_15','net_30','net_45','net_60','due_on_receipt') DEFAULT 'net_30',
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `discount` decimal(15,2) DEFAULT 0.00,
  `discount_type` enum('fixed','percentage') DEFAULT 'fixed',
  `total_amount` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) DEFAULT 0.00,
  `amount_due` decimal(15,2) NOT NULL,
  `status` enum('draft','pending','paid','partial','overdue','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `tenant_id`, `customer_id`, `customer_name`, `invoice_number`, `invoice_date`, `due_date`, `payment_terms`, `subtotal`, `tax_amount`, `discount`, `discount_type`, `total_amount`, `amount_paid`, `amount_due`, `status`, `notes`, `deleted_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 1, 1, 'Mose Canon', 'INV00001', '2026-02-10', '2026-03-12', 'net_30', 38000.00, 3200.00, 2000.00, 'fixed', 39200.00, 0.00, 39200.00, 'pending', 'This is a new invoice', NULL, '2026-02-10 23:19:30', '2026-02-10 23:19:30', 1, NULL),
(3, 1, 1, 'Mose Canon', 'INV00002', '2026-02-10', '2026-03-12', 'net_30', 1000.00, 0.00, 0.00, 'fixed', 1000.00, 0.00, 1000.00, 'draft', 'ss', NULL, '2026-02-12 20:18:11', '2026-02-12 20:18:11', 1, NULL),
(5, 1, 3, 'Mose Canon', 'INV-2026-02-0001', '2026-02-19', '2026-03-21', 'net_30', 45500.00, 7280.00, 0.00, 'fixed', 52780.00, 0.00, 52780.00, 'pending', 'waah', NULL, '2026-02-19 13:30:36', '2026-02-19 13:30:36', 1, NULL),
(6, 1, 3, 'Mose Canon', 'INV-2026-02-0002', '2026-02-19', '2026-03-21', 'net_30', 45500.00, 7280.00, 0.00, 'fixed', 52780.00, 0.00, 52780.00, 'pending', 'waah', NULL, '2026-02-19 13:34:16', '2026-02-19 13:34:16', 1, NULL),
(7, 1, NULL, 'Brazil ', 'INV-2026-02-0003', '2026-02-27', '2026-03-29', 'due_on_receipt', 280.00, 0.00, 0.00, 'fixed', 280.00, 0.00, 280.00, 'pending', 'Veen Africa\nContact: +254 741 575274\nEmail: info@veen.africa\n', NULL, '2026-02-27 15:29:45', '2026-02-27 15:29:45', 1, NULL),
(8, 1, NULL, 'James N', 'INV-2026-05-0001', '2026-05-31', '2026-06-30', 'net_30', 30000.00, 4800.00, 0.00, 'fixed', 34800.00, 0.00, 34800.00, 'pending', '', NULL, '2026-05-31 13:27:52', '2026-05-31 13:27:52', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `description` text NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(15,2) NOT NULL,
  `tax_rate` decimal(5,2) DEFAULT 0.00 COMMENT 'Tax percentage',
  `amount` decimal(15,2) NOT NULL COMMENT 'Total amount including tax',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`id`, `invoice_id`, `description`, `quantity`, `unit_price`, `tax_rate`, `amount`, `created_at`, `updated_at`) VALUES
(1, 1, 'Web Development', 1.00, 20000.00, 16.00, 23200.00, '2026-02-10 23:19:30', '2026-02-10 23:19:30'),
(2, 1, 'Digital Marketing', 1.00, 18000.00, 0.00, 18000.00, '2026-02-10 23:19:30', '2026-02-10 23:19:30'),
(3, 3, 'airtime', 1.00, 1000.00, 0.00, 1000.00, '2026-02-12 20:18:11', '2026-02-12 20:18:11'),
(4, 5, 'Web Development New', 1.00, 45500.00, 16.00, 45500.00, '2026-02-19 13:30:36', '2026-02-19 13:30:36'),
(5, 6, 'Web Development New', 1.00, 45500.00, 16.00, 45500.00, '2026-02-19 13:34:16', '2026-02-19 13:34:16'),
(6, 7, 'Bulk SMS System', 1.00, 200.00, 0.00, 200.00, '2026-02-27 15:29:45', '2026-02-27 15:29:45'),
(7, 7, 'Sender ID Registration', 1.00, 80.00, 0.00, 80.00, '2026-02-27 15:29:45', '2026-02-27 15:29:45'),
(8, 8, 'Web Development', 1.00, 30000.00, 16.00, 34800.00, '2026-05-31 13:27:52', '2026-05-31 13:27:52');

-- --------------------------------------------------------

--
-- Table structure for table `job_queue`
--

CREATE TABLE `job_queue` (
  `id` int(11) NOT NULL,
  `job_type` varchar(50) NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `tenant_id` int(11) NOT NULL,
  `attempts` int(11) DEFAULT 0,
  `max_attempts` int(11) DEFAULT 3,
  `delay_until` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL,
  `error_message` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `type` enum('warehouse','branch','depot') NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `tenant_id`, `name`, `code`, `type`, `address`, `contact_person`, `phone`, `email`, `status`, `created_at`, `updated_at`, `updated_by`, `logo`, `deleted_at`) VALUES
(1, 1, 'Veen Africa', '30D1954A', 'branch', 'Nairobi', 'Canon', '0741575274', 'canoncode46@gmail.com', 1, '2025-10-06 21:05:06', NULL, NULL, NULL, NULL),
(2, 1, 'V Store', '6BA16407', 'warehouse', 'Nairobi', 'Canon', '0741575274', 'canoncode46@gmail.com', 1, '2025-10-06 21:09:06', NULL, NULL, NULL, NULL),
(3, 1, 'Veen Moi', '6F722E40', 'depot', 'Nakuru', 'Canon', '0741575274', 'mosecanon46@gmail.com', 1, '2025-10-06 21:10:17', '2026-01-22 11:42:40', 1, 'uploads/logos/logo_68e439b9f059d.png', NULL),
(4, 1, 'V.Luthuli', 'F6C00A45', 'branch', 'Nairobi', 'Canon', '0741575274', 'canoncode46@gmail.com', 1, '2025-10-06 21:14:35', '2025-10-06 21:50:28', 1, 'uploads/logos/logo_68e4313b1ef47.png', NULL),
(5, 1, 'Brucent M', 'BA7B2293', 'branch', 'Nairobi', 'Canon', '0708470602', 'brucent50@gmail.com', 1, '2025-10-07 19:23:23', '2026-01-22 11:39:40', 1, 'uploads/logos/logo_68e568ab06d79.png', NULL),
(6, 2, 'Main Branch', 'MAIN-DF3109', 'branch', 'Nairobi', NULL, '0741575274', 'ss@gmail.com', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(7, 5, 'Main Branch', 'MAIN-F55361', 'branch', 'ws', NULL, '0741575274', 'canoncode98@gmail.com', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(8, 6, 'Main Branch', 'MAIN-1994F4', 'branch', 'hg', NULL, '0741575274', 'canoncode54@gmail.com', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(9, 7, 'Main Branch', 'MAIN-F50E3A', 'branch', 'klk', NULL, '0741575274', 'canoncode4@gmail.com', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(10, 8, 'Main Branch', 'MAIN-8642BE', 'branch', 'klk', NULL, '0741575274', 'canoncode5@gmail.com', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(11, 9, 'Main Branch', 'MAIN-4C840B', 'branch', 'ssa', NULL, '0741575274', 'canoncode59@gmail.com', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(12, 10, 'Main Branch', 'MAIN-1A0A37', 'branch', 'd', NULL, '0741575274', 'canoncode41@gmail.com', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(13, 12, 'Main Branch', 'MAIN-CD11BE', 'branch', 'Nairobi, Kenya', NULL, '+254 713 985 393', 'info@veen.africa', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(14, 13, 'Main Branch', 'MAIN-CB33B5', 'branch', 'Nairobi', NULL, '+254 713 985 393', 'sales@veen.africa', 1, '2026-09-11 15:49:30', NULL, NULL, NULL, NULL),
(21, 1, 'Veen Africa Main Branch', 'BR-1', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(22, 2, 'Flosphy Main Branch', 'BR-2', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(23, 5, 'Veen Group Main Branch', 'BR-3', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(24, 6, 'Veen Group Main Branch', 'BR-4', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(25, 7, 'Veen Group Main Branch', 'BR-5', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(26, 8, 'Veen Group Main Branch', 'BR-6', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(27, 9, 'Veen Group Main Branch', 'BR-7', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(28, 10, 'Veen Group Main Branch', 'BR-8', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(29, 12, 'Veen Group Main Branch', 'BR-9', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(30, 13, 'Veen Group Main Branch', 'BR-10', 'branch', NULL, NULL, NULL, NULL, 1, '2026-09-11 14:06:04', NULL, NULL, NULL, NULL),
(36, 1, 'Veen Luthuli Warehouse', 'WH-7', 'warehouse', 'Nairobi', NULL, '0741575274', 'canoncode46@gmail.com', 1, '2025-09-27 21:41:53', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `location_bins`
--

CREATE TABLE `location_bins` (
  `id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `attempt_time` datetime DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0,
  `failure_reason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mpesa_transactions`
--

CREATE TABLE `mpesa_transactions` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `transaction_type` enum('stk_push','manual_entry','callback') DEFAULT 'stk_push',
  `amount` decimal(10,2) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `checkout_request_id` varchar(100) DEFAULT NULL,
  `merchant_request_id` varchar(100) DEFAULT NULL,
  `mpesa_receipt` varchar(50) DEFAULT NULL,
  `transaction_date` datetime DEFAULT NULL,
  `status` enum('pending','completed','failed','verified','unverified') DEFAULT 'pending',
  `verification_attempts` int(11) DEFAULT 0,
  `last_verification_attempt` datetime DEFAULT NULL,
  `raw_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_response`)),
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mpesa_transactions`
--

INSERT INTO `mpesa_transactions` (`id`, `tenant_id`, `order_no`, `transaction_type`, `amount`, `phone_number`, `checkout_request_id`, `merchant_request_id`, `mpesa_receipt`, `transaction_date`, `status`, `verification_attempts`, `last_verification_attempt`, `raw_response`, `created_at`, `updated_at`) VALUES
(1, 1, 'ORD-695D8FFC5C18F', 'stk_push', 1.00, '741575274', 'ws_CO_07012026014406050741575274', 'b1f7-4d42-bee8-82f01bb43f2016217736', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-07 01:43:35', '2026-01-07 01:43:35'),
(2, 1, 'ORD-695D8FFC5C18F', 'stk_push', 1.00, '741575274', 'ws_CO_07012026014408647741575274', '9e3b-4ed7-bd9c-8696080e72af3359598', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-07 01:43:38', '2026-01-07 01:43:38'),
(3, 1, 'ORD-695D90E1C3B6B', 'stk_push', 1.00, '254741575274', 'ws_CO_07012026014740763741575274', 'f569-4944-9f69-cda3e36c89ab5375494', 'UA7PV2X7KP', '2026-01-07 00:55:59', 'completed', 0, NULL, '{\"MerchantRequestID\":\"d95d-49a2-9d76-ea0acf7ebd6b5343054\",\"CheckoutRequestID\":\"ws_CO_07012026014740763741575274\",\"ResultCode\":0,\"ResultDesc\":\"The service request is processed successfully.\",\"CallbackMetadata\":{\"Item\":[{\"Name\":\"Amount\",\"Value\":1},{\"Name\":\"MpesaReceiptNumber\",\"Value\":\"UA7PV2X7KP\"},{\"Name\":\"TransactionDate\",\"Value\":20260107005559},{\"Name\":\"PhoneNumber\",\"Value\":254741575274}]}}', '2026-01-07 01:47:09', '2026-01-07 01:48:33'),
(4, 1, 'ORD-695D92186ABCD', 'stk_push', 1.00, '254741575274', 'ws_CO_07012026015302960741575274', '5250-462c-bb79-0ac79be790393930694', 'UA7PV2X7NJ', '2026-01-07 01:53:16', 'completed', 0, NULL, '{\"MerchantRequestID\":\"5250-462c-bb79-0ac79be790393930694\",\"CheckoutRequestID\":\"ws_CO_07012026015302960741575274\",\"ResultCode\":0,\"ResultDesc\":\"The service request is processed successfully.\",\"CallbackMetadata\":{\"Item\":[{\"Name\":\"Amount\",\"Value\":1},{\"Name\":\"MpesaReceiptNumber\",\"Value\":\"UA7PV2X7NJ\"},{\"Name\":\"TransactionDate\",\"Value\":20260107015316},{\"Name\":\"PhoneNumber\",\"Value\":254741575274}]}}', '2026-01-07 01:52:32', '2026-01-07 01:54:47'),
(5, 1, 'ORD-695D94146DA67', 'stk_push', 1.00, '741575274', 'ws_CO_07012026020118308741575274', 'ef88-44d9-976a-12b551816c50747905', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-07 02:00:49', '2026-01-07 02:00:49'),
(6, 1, 'ORD-695D952C8B505', 'stk_push', 1.00, '741575274', 'ws_CO_07012026020559594741575274', '94cf-4f6e-8122-9a8e9d6c3ebd17285768', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-07 02:05:29', '2026-01-07 02:05:29'),
(7, 1, 'ORD-695D95F15F181', 'stk_push', 1.00, '741575274', 'ws_CO_07012026020914834741575274', '0761-4836-89b7-ccac771a526c37521863', NULL, NULL, 'failed', 0, NULL, '{\"error\": \"Request Cancelled by user.\", \"result_code\": \"1032\", \"result_desc\": \"Request Cancelled by user.\", \"error_message\": \"Request cancelled by user\", \"callback_time\": \"2026-01-07 02:09:37\"}', '2026-01-07 02:08:45', '2026-01-07 02:09:37'),
(8, 1, 'ORD-695D97729FE52', 'stk_push', 1.00, '741575274', 'ws_CO_07012026021544213741575274', 'a686-48cc-96d2-5c95f2a2d87b3406087', NULL, NULL, 'failed', 0, NULL, '{\"error\": \"Request Cancelled by user.\", \"result_code\": \"1032\", \"result_desc\": \"Request Cancelled by user.\", \"error_message\": \"Request cancelled by user\", \"callback_time\": \"2026-01-07 02:15:50\"}', '2026-01-07 02:15:13', '2026-01-07 02:15:50'),
(9, 1, 'ORD-695D97729FE52', 'stk_push', 1.00, '741575274', 'ws_CO_07012026021638384741575274', 'ef88-44d9-976a-12b551816c50756154', NULL, NULL, 'failed', 0, NULL, '{\"error\": \"No response from user.\", \"result_code\": \"1037\", \"result_desc\": \"No response from user.\", \"error_message\": \"Request timeout - User cannot be reached\", \"callback_time\": \"2026-01-07 02:19:07\"}', '2026-01-07 02:16:08', '2026-01-07 02:19:07'),
(10, 1, 'ORD-695D987C21CC8', 'stk_push', 1.00, '741575274', 'ws_CO_07012026022004485741575274', '9e3b-4ed7-bd9c-8696080e72af3379406', NULL, NULL, 'failed', 0, NULL, '{\"error\": \"No response from user.\", \"result_code\": \"1037\", \"result_desc\": \"No response from user.\", \"error_message\": \"Request timeout - User cannot be reached\", \"callback_time\": \"2026-01-07 02:20:02\"}', '2026-01-07 02:19:34', '2026-01-07 02:20:02'),
(11, 1, 'ORD-695D9A49D0504', 'stk_push', 1.00, '741575274', 'ws_CO_07012026022751783741575274', '9e3b-4ed7-bd9c-8696080e72af3383393', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-07 02:27:21', '2026-01-07 02:27:21'),
(12, 1, 'ORD-695D9B61E3A8D', 'stk_push', 1.00, '254741575274', 'ws_CO_07012026023228192741575274', 'd95d-49a2-9d76-ea0acf7ebd6b5403112', 'UA7PV2X7KP', '2026-01-07 00:55:59', 'completed', 0, NULL, '{\"MerchantRequestID\":\"d95d-49a2-9d76-ea0acf7ebd6b5343054\",\"CheckoutRequestID\":\"ws_CO_07012026023228192741575274\",\"ResultCode\":0,\"ResultDesc\":\"The service request is processed successfully.\",\"CallbackMetadata\":{\"Item\":[{\"Name\":\"Amount\",\"Value\":1},{\"Name\":\"MpesaReceiptNumber\",\"Value\":\"UA7PV2X7KP\"},{\"Name\":\"TransactionDate\",\"Value\":20260107005559},{\"Name\":\"PhoneNumber\",\"Value\":254741575274}]}}', '2026-01-07 02:31:58', '2026-01-07 02:32:19'),
(13, 1, 'ORD-6964E1B896688', 'stk_push', 3000.00, '741575274', 'ws_CO_12012026145854439741575274', 'b82f-4bc3-84d3-23ca86e5964b1814674', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-12 14:58:01', '2026-01-12 14:58:01'),
(14, 1, 'ORD-696B3381CE535', 'stk_push', 3000.00, '741575274', 'ws_CO_17012026100137863741575274', 'ea8d-4149-9f54-18efe52c96ec268326', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-17 10:00:32', '2026-01-17 10:00:32'),
(15, 1, 'ORD-69734D4C032FF', 'stk_push', 3000.00, '741575274', 'ws_CO_23012026133014971741575274', 'e867-41f1-86e9-74362be8de4f545890', NULL, NULL, 'pending', 0, NULL, NULL, '2026-01-23 13:28:46', '2026-01-23 13:28:46'),
(16, 1, 'ORD-6A1EEE7D503EF', 'stk_push', 1.00, '741575274', 'ws_CO_02062026175409366741575274', 'b210-43a7-adf8-45f3cd470cf01215817', NULL, NULL, 'pending', 0, NULL, NULL, '2026-06-02 17:54:10', '2026-06-02 17:54:10'),
(18, 13, 'ORD-6AA528EDBDA8B', 'manual_entry', 42000.00, NULL, NULL, NULL, 'KDGH64VGS4', NULL, 'unverified', 0, NULL, '{\"customer_name\":\"Felistus\",\"api_error\":\"M-Pesa is not enabled for this tenant\"}', '2026-09-12 13:27:17', '2026-09-12 13:27:17'),
(19, 13, 'ORD-6AA52B8518CB8', 'manual_entry', 42000.00, NULL, NULL, NULL, 'KDGH64VGS6', NULL, 'unverified', 0, NULL, '{\"customer_name\":\"Felistus\",\"api_error\":\"M-Pesa is not enabled for this tenant\"}', '2026-09-12 13:38:10', '2026-09-12 13:38:10'),
(20, 13, 'ORD-6AA52CE68FC2D', 'manual_entry', 42000.00, NULL, NULL, NULL, 'GBDT5446HS', NULL, 'unverified', 0, NULL, '{\"customer_name\":\"Canon\",\"api_verified\":false,\"api_error\":\"M-Pesa is not enabled for this tenant\",\"actual_amount\":42000}', '2026-09-12 13:44:13', '2026-09-12 13:44:13');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','completed','cancelled') DEFAULT 'completed',
  `payment_id` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `tenant_id`, `location_id`, `order_no`, `subtotal`, `tax`, `total`, `status`, `payment_id`, `notes`, `paid_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 13, 14, 'ORD-6AA523CC228BD', 36000.00, 0.00, 36000.00, 'completed', 0, NULL, '2026-09-12 13:05:08', 20, '2026-09-12 10:05:00', NULL),
(2, 13, 14, 'ORD-6AA528EDBDA8B', 42000.00, 0.00, 42000.00, 'completed', 0, NULL, '2026-09-12 13:27:17', 20, '2026-09-12 10:26:53', NULL),
(3, 13, 14, 'ORD-6AA52B8518CB8', 42000.00, 0.00, 42000.00, 'completed', 0, NULL, '2026-09-12 13:38:10', 20, '2026-09-12 10:37:57', NULL),
(4, 13, 14, 'ORD-6AA52CE68FC2D', 42000.00, 0.00, 42000.00, 'completed', 0, NULL, '2026-09-12 13:44:13', 20, '2026-09-12 10:43:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `total`) VALUES
(1, 1, 22, 1, 36000.00, 36000.00),
(2, 2, 23, 1, 42000.00, 42000.00),
(3, 3, 23, 1, 42000.00, 42000.00),
(4, 4, 23, 1, 42000.00, 42000.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `cash_received` decimal(10,2) DEFAULT NULL,
  `change_due` decimal(10,2) DEFAULT NULL,
  `method` enum('cash','mpesa','paystack','card','other') NOT NULL DEFAULT 'cash',
  `processed_by` int(11) DEFAULT NULL COMMENT 'User ID of the cashier who processed this payment',
  `reference` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_status` enum('pending','pending_verification','success','failed') DEFAULT 'success',
  `created_at` datetime DEFAULT current_timestamp(),
  `refunded_at` datetime DEFAULT NULL,
  `is_refund` tinyint(1) DEFAULT 0 COMMENT '1 if this is a refund payment, 0 if normal payment',
  `original_payment_id` int(11) DEFAULT NULL COMMENT 'References the original payment if this is a refund',
  `refund_id` int(11) DEFAULT NULL COMMENT 'References the refund record',
  `refund_status` enum('none','partial','full') DEFAULT 'none' COMMENT 'Refund status of this payment',
  `intent_reference` varchar(50) DEFAULT NULL,
  `ledger_reference` varchar(50) DEFAULT NULL,
  `mode` enum('managed','recorded') DEFAULT 'managed',
  `settlement_status` enum('pending','settled','failed') DEFAULT 'pending',
  `settlement_reference` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `tenant_id`, `order_no`, `amount`, `cash_received`, `change_due`, `method`, `processed_by`, `reference`, `transaction_id`, `payment_status`, `created_at`, `refunded_at`, `is_refund`, `original_payment_id`, `refund_id`, `refund_status`, `intent_reference`, `ledger_reference`, `mode`, `settlement_status`, `settlement_reference`) VALUES
(1, 0, 'ORD-68F221615A445', 5800.00, NULL, NULL, 'paystack', NULL, '1', NULL, 'success', '2025-10-17 13:58:58', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(2, 0, 'ORD-68F222AFCFE03', 5800.00, NULL, NULL, 'paystack', NULL, '1', NULL, 'success', '2025-10-17 14:04:46', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(3, 1, 'ORD-68F238D1ECFA6', 5800.00, NULL, NULL, 'paystack', NULL, 'T071822770913323', NULL, 'success', '2025-10-17 15:38:59', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(4, 1, 'ORD-68F23943951F5', 5800.00, NULL, NULL, 'paystack', NULL, 'T700779234561685', NULL, 'success', '2025-10-17 15:41:04', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(5, 1, 'ORD-68F23A9E3343D', 5800.00, NULL, NULL, 'paystack', NULL, 'T557196227667014', NULL, 'success', '2025-10-17 15:46:41', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(6, 1, 'ORD-68F23B890DE1B', 5800.00, NULL, NULL, 'paystack', NULL, 'T228193763711621', NULL, 'success', '2025-10-17 15:50:33', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(7, 1, 'ORD-68F23D0E6C3DE', 5800.00, NULL, NULL, 'paystack', NULL, 'T188062100437702', NULL, 'success', '2025-10-17 15:57:00', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(8, 1, 'ORD-68F23D5721A9E', 5800.00, NULL, NULL, 'paystack', NULL, 'T065070522336344', NULL, 'success', '2025-10-17 15:58:14', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(9, 1, 'ORD-68F23F4686F4B', 5800.00, NULL, NULL, 'paystack', NULL, 'T439100459873619', NULL, 'success', '2025-10-17 16:06:30', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(10, 1, 'ORD-68F2902B53A91', 5800.00, NULL, NULL, 'paystack', NULL, 'T439100266572945', NULL, 'success', '2025-10-17 21:51:39', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(11, 1, 'ORD-68F2949032A1D', 5800.00, NULL, NULL, 'paystack', NULL, 'T295209327417216', NULL, 'success', '2025-10-17 22:10:23', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(12, 1, 'ORD-68F294CC2EF2B', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:11:40', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(13, 1, 'ORD-68F294CC2EF2B', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:11:40', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(14, 1, 'ORD-68F2960D32414', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:16:36', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(15, 1, 'ORD-68F2960D32414', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:16:37', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(16, 1, 'ORD-68F29668EDB78', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:18:09', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(17, 1, 'ORD-68F29668EDB78', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:18:09', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(18, 1, 'ORD-68F29A7CCBE6E', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:35:35', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(19, 1, 'ORD-68F29A7CCBE6E', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:35:35', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(20, 1, 'ORD-68F29C8D5492B', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:44:21', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(21, 1, 'ORD-68F29C8D5492B', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 22:44:21', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(22, 1, 'ORD-68F29CA95C095', 5800.00, NULL, NULL, 'paystack', NULL, 'T489366750019072', NULL, 'success', '2025-10-17 22:45:01', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(23, 1, 'ORD-68F2A17407FBD', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 23:05:27', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(24, 1, 'ORD-68F2A17407FBD', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 23:05:27', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(25, 1, 'ORD-68F2A278B32E0', 5800.00, NULL, NULL, 'paystack', NULL, 'T394295889953527', NULL, 'success', '2025-10-17 23:09:43', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(26, 1, 'ORD-68F2A8A61676D', 29000.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 23:35:59', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(27, 1, 'ORD-68F2A8A61676D', 29000.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 23:35:59', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(28, 1, 'ORD-68F2A945477A7', 17400.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 23:38:41', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(29, 1, 'ORD-68F2A945477A7', 17400.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-17 23:38:41', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(30, 1, 'ORD-68F2B7B8D6681', 15080.00, NULL, NULL, 'paystack', NULL, 'T772055116758899', NULL, 'success', '2025-10-18 00:40:25', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(31, 1, 'ORD-68F542FB764BC', 5800.00, NULL, NULL, 'paystack', NULL, 'T176217752111754', NULL, 'success', '2025-10-19 22:59:10', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(32, 1, 'ORD-68F543B0A2236', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:02:01', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(33, 1, 'ORD-68F543B0A2236', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:02:01', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(34, 1, 'ORD-68F543CC6F101', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:02:27', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(35, 1, 'ORD-68F543CC6F101', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:02:27', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(36, 1, 'ORD-68F5442DE1CE4', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:04:09', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(37, 1, 'ORD-68F5442DE1CE4', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:04:09', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(38, 1, 'ORD-68F546BB72FE5', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:14:59', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(39, 1, 'ORD-68F546BB72FE5', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:14:59', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(40, 1, 'ORD-68F5485ABDC91', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-19 23:21:56', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(41, 1, 'ORD-68F54A0BB7418', 5800.00, NULL, NULL, 'paystack', NULL, 'T179118354682316', NULL, 'success', '2025-10-19 23:29:24', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(42, 1, 'ORD-68F682A32CD44', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-20 21:43:26', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(43, 1, 'ORD-68F6845388F6B', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-20 21:50:01', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(44, 1, 'ORD-68F68A7B76065', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-20 22:16:19', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(45, 1, 'ORD-68F68AA0EA9EF', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-20 22:16:56', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(46, 1, 'ORD-68F68B43AA635', 5800.00, NULL, NULL, 'paystack', NULL, 'T136282923821187', NULL, 'success', '2025-10-20 22:19:50', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(47, 1, 'ORD-68F6A4750F787', 5800.00, NULL, NULL, 'paystack', NULL, 'T346875205229552', NULL, 'success', '2025-10-21 00:07:16', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(48, 1, 'ORD-68F6ABEACD81C', 5800.00, NULL, NULL, 'cash', NULL, NULL, NULL, 'success', '2025-10-21 00:38:59', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(49, 1, 'ORD-68F73740D199D', 5800.00, 6000.00, 200.00, 'cash', NULL, NULL, NULL, 'success', '2025-10-21 10:33:28', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(50, 1, 'ORD-68F8A1AA394DC', 3480.00, NULL, NULL, 'paystack', NULL, 'T903528078517550', NULL, 'success', '2025-10-22 12:19:54', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(51, 1, 'ORD-68F8B4989979E', 3480.00, NULL, NULL, 'paystack', NULL, 'T901014587628610', NULL, 'success', '2025-10-22 13:40:51', '2025-11-01 03:32:21', 0, NULL, 1, 'full', NULL, NULL, 'managed', 'pending', NULL),
(52, 1, 'ORD-68F8B4989979E', -3480.00, NULL, NULL, 'mpesa', NULL, 'REFUND_1', '15683125', 'success', '2025-11-01 03:32:21', NULL, 1, 51, 1, 'none', NULL, NULL, 'managed', 'pending', NULL),
(53, 1, 'ORD-691C66DDCF9D5', 5800.00, NULL, NULL, 'paystack', NULL, 'T022600965627604', NULL, 'success', '2025-11-18 15:30:38', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(54, 1, 'ORD-691C8EF901401', 3480.00, NULL, NULL, 'paystack', NULL, 'T362353376405370', NULL, 'success', '2025-11-18 18:21:43', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(55, 1, 'ORD-691C90C2507F5', 5800.00, NULL, NULL, 'paystack', NULL, 'T273957426152064', NULL, 'success', '2025-11-18 18:29:19', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(56, 1, 'ORD-6924D80480654', 3480.00, 4000.00, 520.00, 'cash', NULL, NULL, NULL, 'success', '2025-11-25 01:11:27', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(64, 1, 'ORD-695D89175F913', 1.00, NULL, NULL, 'mpesa', NULL, 'UA7PV2X7KP', 'UA7PV2X7KP', 'success', '2026-01-07 01:37:52', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(65, 1, 'ORD-695D8EE3CAB55', 1.00, NULL, NULL, 'mpesa', NULL, 'UA7PV2X7KP', 'UA7PV2X7KP', 'success', '2026-01-07 01:39:56', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(66, 1, 'ORD-695D90E1C3B6B', 1.00, NULL, NULL, 'mpesa', NULL, 'UA7PV2X7KP', 'UA7PV2X7KP', 'success', '2026-01-07 01:48:33', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(67, 1, 'ORD-695D92186ABCD', 1.00, NULL, NULL, 'mpesa', NULL, 'UA7PV2X7NJ', 'UA7PV2X7NJ', 'success', '2026-01-07 01:54:47', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(68, 1, 'ORD-695D987C21CC8', 1.00, 100.00, 99.00, 'cash', NULL, NULL, NULL, 'success', '2026-01-07 02:20:40', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(69, 1, 'ORD-695D9B61E3A8D', 1.00, NULL, NULL, 'mpesa', NULL, 'UA7PV2X7KP', 'UA7PV2X7KP', 'success', '2026-01-07 02:32:19', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(74, 1, 'ORD-6A1C0AF82A7E6', 1.00, 100.00, 99.00, 'cash', NULL, NULL, NULL, 'success', '2026-05-31 13:19:09', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(75, 1, 'ORD-6A1EE3056870B', 6001.00, 7000.00, 999.00, 'cash', NULL, NULL, NULL, 'success', '2026-06-02 17:05:16', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(77, 1, 'ORD-6A1EE378440AC', 1.00, 1000.00, 999.00, 'cash', NULL, NULL, NULL, 'success', '2026-06-02 17:06:58', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(78, 1, 'ORD-6A40F40265C09', 1.00, 900.00, 899.00, 'cash', NULL, NULL, NULL, 'success', '2026-06-28 13:14:34', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(79, 1, 'ORD-6A40F89025F0E', 1.00, 500.00, 499.00, 'cash', NULL, NULL, NULL, 'success', '2026-06-28 13:34:00', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(84, 13, 'ORD-6AA523CC228BD', 36000.00, 40000.00, 4000.00, 'cash', 20, NULL, NULL, 'success', '2026-09-12 13:05:08', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(85, 13, 'ORD-6AA528EDBDA8B', 42000.00, NULL, NULL, 'mpesa', 20, 'KDGH64VGS4', 'KDGH64VGS4', '', '2026-09-12 13:27:17', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(86, 13, 'ORD-6AA52B8518CB8', 42000.00, NULL, NULL, 'mpesa', 20, 'KDGH64VGS6', 'KDGH64VGS6', 'pending_verification', '2026-09-12 13:38:10', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(87, 13, 'ORD-6AA52CE68FC2D', 42000.00, NULL, NULL, 'mpesa', 20, 'GBDT5446HS', 'GBDT5446HS', 'success', '2026-09-12 13:44:13', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payment_intents`
--

CREATE TABLE `payment_intents` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `intent_reference` varchar(50) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','mpesa','card','bank') NOT NULL,
  `mode` enum('managed','recorded') NOT NULL,
  `status` enum('created','pending','processing','completed','failed','cancelled') DEFAULT 'created',
  `cash_received` decimal(10,2) DEFAULT NULL,
  `change_due` decimal(10,2) DEFAULT NULL,
  `external_reference` varchar(100) DEFAULT NULL,
  `daraja_request_id` varchar(100) DEFAULT NULL,
  `daraja_checkout_id` varchar(100) DEFAULT NULL,
  `checkout_request_id` varchar(100) DEFAULT NULL,
  `mpesa_receipt` varchar(50) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `initiated_by` int(11) NOT NULL,
  `location_id` int(11) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `expires_at` datetime DEFAULT (current_timestamp() + interval 15 minute)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_intents`
--

INSERT INTO `payment_intents` (`id`, `tenant_id`, `intent_reference`, `order_no`, `amount`, `payment_method`, `mode`, `status`, `cash_received`, `change_due`, `external_reference`, `daraja_request_id`, `daraja_checkout_id`, `checkout_request_id`, `mpesa_receipt`, `phone_number`, `initiated_by`, `location_id`, `metadata`, `created_at`, `updated_at`, `expires_at`) VALUES
(1, 1, 'INT_1768219078_bd473ac2', 'ORD-6964E1B896688', 3000.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_12012026145854439741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"b82f-4bc3-84d3-23ca86e5964b1814674\"}', '2026-01-12 14:57:58', '2026-01-12 14:58:01', '2026-01-12 15:12:58'),
(2, 1, 'INT_1768633228_2f3c0337', 'ORD-696B3381CE535', 3000.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_17012026100137863741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"ea8d-4149-9f54-18efe52c96ec268326\"}', '2026-01-17 10:00:28', '2026-01-17 10:00:32', '2026-01-17 10:15:28'),
(3, 1, 'INT_1769164122_008e2615', 'ORD-69734D4C032FF', 3000.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_23012026133014971741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"e867-41f1-86e9-74362be8de4f545890\"}', '2026-01-23 13:28:42', '2026-01-23 13:28:46', '2026-01-23 13:43:42'),
(4, 1, 'INT_1780412046_6d618b4c', 'ORD-6A1EEE7D503EF', 1.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_02062026175409366741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"b210-43a7-adf8-45f3cd470cf01215817\"}', '2026-06-02 17:54:06', '2026-06-02 17:54:10', '2026-06-02 18:09:06'),
(5, 13, 'INT_1789205297_907c5145', 'ORD-6AA51B21675F4', 36000.00, '', 'managed', 'created', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20, NULL, NULL, '2026-09-12 12:28:17', '2026-09-12 12:28:17', '2026-09-12 12:43:17'),
(6, 13, 'INT_1789208823_a46724f0', 'ORD-6AA528EDBDA8B', 42000.00, '', 'managed', 'created', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20, NULL, NULL, '2026-09-12 13:27:03', '2026-09-12 13:27:03', '2026-09-12 13:42:03');

-- --------------------------------------------------------

--
-- Table structure for table `pending_stock_movements`
--

CREATE TABLE `pending_stock_movements` (
  `id` int(11) NOT NULL,
  `idempotency_key` varchar(100) DEFAULT NULL,
  `client_request_id` varchar(100) DEFAULT NULL,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `movement_type` varchar(50) NOT NULL,
  `qty` decimal(18,4) NOT NULL,
  `previous_stock` decimal(18,4) DEFAULT 0.0000,
  `new_stock` decimal(18,4) DEFAULT 0.0000,
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `selling_price` decimal(18,4) DEFAULT NULL,
  `reference` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `requested_by` int(11) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `sync_status` enum('pending','synced','conflict') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `updated_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `request_id` varchar(100) DEFAULT NULL,
  `synced_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pending_stock_movements`
--

INSERT INTO `pending_stock_movements` (`id`, `idempotency_key`, `client_request_id`, `tenant_id`, `product_id`, `location_id`, `movement_type`, `qty`, `previous_stock`, `new_stock`, `cost_per_unit`, `selling_price`, `reference`, `reference_id`, `notes`, `requested_by`, `requested_at`, `status`, `sync_status`, `approved_by`, `approved_at`, `applied_at`, `rejection_reason`, `updated_by`, `created_at`, `updated_at`, `request_id`, `synced_at`) VALUES
(1, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 9.0000, 8.0000, NULL, NULL, 'ORD-68F5442DE1CE4', 21, NULL, 1, '2025-10-19 20:04:09', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-19 23:04:09', NULL, NULL),
(2, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 8.0000, 7.0000, NULL, NULL, 'ORD-68F5442DE1CE4', 21, NULL, 1, '2025-10-19 20:04:09', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-19 23:04:09', NULL, NULL),
(3, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 7.0000, 6.0000, NULL, NULL, 'ORD-68F546BB72FE5', 23, NULL, 1, '2025-10-19 20:14:59', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-19 23:14:59', NULL, NULL),
(4, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 6.0000, 5.0000, NULL, NULL, 'ORD-68F546BB72FE5', 23, NULL, 1, '2025-10-19 20:14:59', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-19 23:14:59', NULL, NULL),
(5, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 5.0000, 4.0000, NULL, NULL, 'ORD-68F5485ABDC91', 24, NULL, 1, '2025-10-19 20:21:57', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-19 23:21:57', NULL, NULL),
(6, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 4.0000, 3.0000, NULL, NULL, 'ORD-68F54A0BB7418', 26, NULL, 1, '2025-10-19 20:29:24', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-19 23:29:24', NULL, NULL),
(7, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 3.0000, 2.0000, NULL, NULL, 'ORD-68F682A32CD44', 45, NULL, 1, '2025-10-20 18:43:26', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-20 21:43:26', NULL, NULL),
(8, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 2.0000, 1.0000, NULL, NULL, 'ORD-68F6845388F6B', 47, NULL, 1, '2025-10-20 18:50:01', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-20 21:50:01', NULL, NULL),
(9, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 18.0000, 17.0000, NULL, NULL, 'ORD-68F68A7B76065', 50, NULL, 1, '2025-10-20 19:16:19', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-20 22:16:19', NULL, NULL),
(10, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 17.0000, 16.0000, NULL, NULL, 'ORD-68F68AA0EA9EF', 51, NULL, 1, '2025-10-20 19:16:56', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-20 22:16:56', NULL, NULL),
(11, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 16.0000, 15.0000, NULL, NULL, 'ORD-68F68B43AA635', 53, NULL, 1, '2025-10-20 19:19:50', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-20 22:19:50', NULL, NULL),
(12, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 15.0000, 14.0000, NULL, NULL, 'ORD-68F6A4750F787', 57, NULL, 1, '2025-10-20 21:07:16', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-21 00:07:16', NULL, NULL),
(13, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 14.0000, 13.0000, NULL, NULL, 'ORD-68F6ABEACD81C', 58, NULL, 1, '2025-10-20 21:38:59', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-21 00:38:59', NULL, NULL),
(14, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 13.0000, 12.0000, NULL, NULL, 'ORD-68F73740D199D', 61, NULL, 1, '2025-10-21 07:33:28', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-21 10:33:28', NULL, NULL),
(15, NULL, NULL, 1, 2, 2, 'sale', 1.0000, 9.0000, 8.0000, NULL, NULL, 'ORD-68F8A1AA394DC', 64, NULL, 1, '2025-10-22 09:19:54', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-22 12:19:54', NULL, NULL),
(16, NULL, NULL, 1, 2, 2, 'sale', 1.0000, 8.0000, 7.0000, NULL, NULL, 'ORD-68F8B4989979E', 65, NULL, 1, '2025-10-22 10:40:51', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-10-22 13:40:51', NULL, NULL),
(17, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 8.0000, 7.0000, NULL, NULL, 'ORD-691C66DDCF9D5', 68, NULL, 1, '2025-11-18 12:30:39', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-11-18 15:30:39', NULL, NULL),
(18, NULL, NULL, 1, 2, 2, 'sale', 1.0000, 5.0000, 4.0000, NULL, NULL, 'ORD-691C8EF901401', 69, NULL, 1, '2025-11-18 15:21:44', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-11-18 18:21:44', NULL, NULL),
(19, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 7.0000, 6.0000, NULL, NULL, 'ORD-691C90C2507F5', 70, NULL, 1, '2025-11-18 15:29:19', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-11-18 18:29:19', NULL, NULL),
(20, NULL, NULL, 1, 1, 4, 'purchase', 5.0000, 0.0000, 5.0000, 10000.0000, NULL, NULL, NULL, 'wed', 1, '2025-11-22 21:00:52', 'pending', 'pending', NULL, NULL, NULL, NULL, 0, '2026-01-07 01:37:47', '2025-11-23 00:00:52', 'req_692224847ec4a2.62131838', NULL),
(21, NULL, NULL, 1, 2, 2, 'sale', 1.0000, 4.0000, 3.0000, NULL, NULL, 'ORD-6924D80480654', 71, NULL, 1, '2025-11-24 22:11:27', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:47', '2025-11-25 01:11:27', NULL, NULL),
(22, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 6.0000, 5.0000, NULL, NULL, 'ORD-695D89175F913', 101, NULL, 1, '2026-01-06 22:37:53', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:37:53', '2026-01-07 01:37:53', NULL, NULL),
(23, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 5.0000, 4.0000, NULL, NULL, 'ORD-695D8EE3CAB55', 102, NULL, 1, '2026-01-06 22:39:56', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:39:56', '2026-01-07 01:39:56', NULL, NULL),
(24, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 4.0000, 3.0000, NULL, NULL, 'ORD-695D90E1C3B6B', 104, NULL, 1, '2026-01-06 22:48:33', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:48:33', '2026-01-07 01:48:33', NULL, NULL),
(25, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 3.0000, 2.0000, NULL, NULL, 'ORD-695D92186ABCD', 105, NULL, 1, '2026-01-06 22:54:47', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 01:54:47', '2026-01-07 01:54:47', NULL, NULL),
(26, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 2.0000, 1.0000, NULL, NULL, 'ORD-695D987C21CC8', 110, NULL, 1, '2026-01-06 23:20:40', 'pending', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 02:20:40', '2026-01-17 13:55:08', NULL, NULL),
(27, NULL, NULL, 1, 1, 2, 'sale', 1.0000, 1.0000, 0.0000, NULL, NULL, 'ORD-695D9B61E3A8D', 114, NULL, 1, '2026-01-06 23:32:19', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-01-07 02:32:19', '2026-01-07 02:32:19', NULL, NULL),
(28, NULL, NULL, 1, 1, 1, 'purchase', 100.0000, 0.0000, 100.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-01-07 20:38:42', 'approved', 'pending', 1, '2026-01-07 20:38:53', NULL, NULL, 0, '2026-01-07 23:38:42', '2026-01-07 23:38:53', 'req_695ec4527d7762.97887274', NULL),
(29, NULL, NULL, 1, 1, 4, 'purchase', 100.0000, 0.0000, 100.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-01-07 20:41:22', 'approved', 'pending', 1, '2026-01-07 20:41:55', NULL, NULL, 0, '2026-01-07 23:41:22', '2026-01-07 23:41:55', 'req_695ec4f2de93e4.96382900', NULL),
(30, NULL, NULL, 1, 1, 4, 'purchase', 10.0000, 100.0000, 110.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-05-31 10:15:04', 'pending', 'pending', NULL, NULL, NULL, NULL, 0, '2026-05-31 13:15:04', '2026-05-31 13:15:49', 'req_6a1c0a28d84d48.91488397', NULL),
(31, NULL, NULL, 1, 1, 2, 'purchase', 20.0000, -1.0000, 19.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-05-31 10:17:57', 'approved', 'pending', 1, '2026-05-31 10:18:12', NULL, NULL, 0, '2026-05-31 13:17:57', '2026-05-31 13:18:12', 'req_6a1c0ad5bfd5d9.69853509', NULL),
(32, NULL, NULL, 1, 1, 2, 'sale', 6.0000, 19.0000, 13.0000, NULL, NULL, 'ORD-6A1C0AF82A7E6', 10, NULL, 1, '2026-05-31 10:19:09', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-05-31 13:19:09', '2026-05-31 13:19:09', NULL, NULL),
(33, NULL, NULL, 1, 1, 2, 'sale', 2.0000, 13.0000, 11.0000, NULL, NULL, 'ORD-6A1EE3056870B', 12, NULL, 1, '2026-06-02 14:05:16', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-02 17:05:16', '2026-06-02 17:05:16', NULL, NULL),
(34, NULL, NULL, 1, 2, 2, 'sale', 2.0000, 3.0000, 1.0000, NULL, NULL, 'ORD-6A1EE3056870B', 12, NULL, 1, '2026-06-02 14:05:16', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-02 17:05:16', '2026-06-02 17:05:16', NULL, NULL),
(35, NULL, NULL, 1, 1, 2, 'sale', 3.0000, 11.0000, 8.0000, NULL, NULL, 'ORD-6A1EE378440AC', 15, NULL, 1, '2026-06-02 14:06:58', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-02 17:06:58', '2026-06-02 17:06:58', NULL, NULL),
(36, NULL, NULL, 1, 2, 2, 'sale', 1.0000, 1.0000, 0.0000, NULL, NULL, 'ORD-6A1EE378440AC', 15, NULL, 1, '2026-06-02 14:06:58', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-02 17:06:58', '2026-06-02 17:06:58', NULL, NULL),
(37, NULL, NULL, 1, 1, 2, 'sale', 2.0000, 8.0000, 6.0000, NULL, NULL, 'ORD-6A40F40265C09', 18, NULL, 1, '2026-06-28 10:14:35', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-28 13:14:35', '2026-06-28 13:14:35', NULL, NULL),
(38, NULL, NULL, 1, 1, 2, 'sale', 2.0000, 6.0000, 4.0000, NULL, NULL, 'ORD-6A40F89025F0E', 19, NULL, 1, '2026-06-28 10:34:00', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-28 13:34:00', '2026-06-28 13:34:00', NULL, NULL),
(39, NULL, NULL, 1, 1, 1, 'opening', 10.0000, 100.0000, 110.0000, 300.0000, NULL, NULL, NULL, '', 1, '2026-06-28 11:44:39', 'pending', 'pending', NULL, NULL, NULL, NULL, 0, '2026-06-28 14:44:39', '2026-06-28 14:44:39', 'req_6a410927198883.33765409', NULL),
(41, NULL, NULL, 13, 22, 10, 'purchase', 5.0000, 0.0000, 5.0000, 2000.0000, NULL, NULL, NULL, '', 20, '2026-09-11 15:09:41', 'pending', 'pending', NULL, NULL, NULL, NULL, 0, '2026-09-11 18:09:41', '2026-09-11 18:09:41', 'req_6aa419b55ae5b1.75977309', NULL),
(42, NULL, NULL, 13, 22, 30, 'purchase', 10.0000, 0.0000, 10.0000, 20000.0000, NULL, '#IN562', NULL, '', 20, '2026-09-11 16:08:41', 'approved', 'pending', 20, '2026-09-11 16:08:49', '2026-09-11 19:08:49', NULL, 0, '2026-09-11 19:08:41', '2026-09-11 19:08:49', 'req_6aa427890dc378.22109223', NULL),
(43, NULL, NULL, 13, 23, 30, 'opening', 20.0000, 0.0000, 20.0000, 30000.0000, NULL, '#IN562', NULL, '', 20, '2026-09-11 16:40:10', 'approved', 'pending', 20, '2026-09-11 16:41:09', '2026-09-11 19:41:09', NULL, 0, '2026-09-11 19:40:10', '2026-09-11 19:41:09', 'req_6aa42eeaf23e71.30108178', NULL),
(44, NULL, NULL, 13, 23, 30, 'purchase', 38.0000, 20.0000, 58.0000, 30000.0000, 390000.0000, NULL, NULL, '', 20, '2026-09-11 16:58:00', 'approved', 'pending', 20, '2026-09-11 16:58:11', '2026-09-11 19:58:11', NULL, 0, '2026-09-11 19:58:00', '2026-09-11 19:58:11', 'req_6aa43318c1ceb3.22914605', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `label` varchar(150) NOT NULL,
  `module` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `label`, `module`, `created_at`) VALUES
(1, 'all_users', 'Allow All Users', 'users', '2025-09-23 23:31:58'),
(2, 'read_users', 'Read Users', 'users', '2025-09-23 23:31:58'),
(3, 'write_users', 'Write Users', 'users', '2025-09-23 23:31:58'),
(4, 'create_users', 'Create Users', 'users', '2025-09-23 23:31:58'),
(5, 'delete_users', 'Delete Users', 'users', '2025-09-23 23:31:58'),
(6, 'import_users', 'Import Users', 'users', '2025-09-23 23:31:58'),
(7, 'export_users', 'Export Users', 'users', '2025-09-23 23:31:58'),
(8, 'all_roles', 'Allow All Roles', 'roles', '2025-09-23 23:31:58'),
(9, 'read_roles', 'Read Roles', 'roles', '2025-09-23 23:31:58'),
(10, 'write_roles', 'Write Roles', 'roles', '2025-09-23 23:31:58'),
(11, 'create_roles', 'Create Roles', 'roles', '2025-09-23 23:31:58'),
(12, 'delete_roles', 'Delete Roles', 'roles', '2025-09-23 23:31:58'),
(13, 'all_products', 'Allow All Products', 'products', '2025-09-23 23:31:58'),
(14, 'read_products', 'Read Products', 'products', '2025-09-23 23:31:58'),
(15, 'write_products', 'Write Products', 'products', '2025-09-23 23:31:58'),
(16, 'create_products', 'Create Products', 'products', '2025-09-23 23:31:58'),
(17, 'delete_products', 'Delete Products', 'products', '2025-09-23 23:31:58'),
(18, 'import_products', 'Import Products', 'products', '2025-09-23 23:31:58'),
(19, 'export_products', 'Export Products', 'products', '2025-09-23 23:31:58'),
(20, 'all_inventory', 'Allow All Inventory', 'inventory', '2025-09-23 23:31:58'),
(21, 'read_inventory', 'Read Inventory', 'inventory', '2025-09-23 23:31:58'),
(22, 'write_inventory', 'Write Inventory', 'inventory', '2025-09-23 23:31:58'),
(23, 'create_inventory', 'Create Inventory', 'inventory', '2025-09-23 23:31:58'),
(24, 'delete_inventory', 'Delete Inventory', 'inventory', '2025-09-23 23:31:58'),
(25, 'all_sales', 'Allow All Sales', 'sales', '2025-09-23 23:31:58'),
(26, 'read_sales', 'Read Sales', 'sales', '2025-09-23 23:31:58'),
(27, 'write_sales', 'Write Sales', 'sales', '2025-09-23 23:31:58'),
(28, 'create_sales', 'Create Sales', 'sales', '2025-09-23 23:31:58'),
(29, 'delete_sales', 'Delete Sales', 'sales', '2025-09-23 23:31:58'),
(30, 'export_sales', 'Export Sales', 'sales', '2025-09-23 23:31:58'),
(31, 'all_purchases', 'Allow All Purchases', 'purchases', '2025-09-23 23:31:58'),
(32, 'read_purchases', 'Read Purchases', 'purchases', '2025-09-23 23:31:58'),
(33, 'write_purchases', 'Write Purchases', 'purchases', '2025-09-23 23:31:58'),
(34, 'create_purchases', 'Create Purchases', 'purchases', '2025-09-23 23:31:58'),
(35, 'delete_purchases', 'Delete Purchases', 'purchases', '2025-09-23 23:31:58'),
(36, 'all_customers', 'Allow All Customers', 'customers', '2025-09-23 23:31:58'),
(37, 'read_customers', 'Read Customers', 'customers', '2025-09-23 23:31:58'),
(38, 'write_customers', 'Write Customers', 'customers', '2025-09-23 23:31:58'),
(39, 'create_customers', 'Create Customers', 'customers', '2025-09-23 23:31:58'),
(40, 'delete_customers', 'Delete Customers', 'customers', '2025-09-23 23:31:58'),
(41, 'import_customers', 'Import Customers', 'customers', '2025-09-23 23:31:58'),
(42, 'export_customers', 'Export Customers', 'customers', '2025-09-23 23:31:58'),
(43, 'all_suppliers', 'Allow All Suppliers', 'suppliers', '2025-09-23 23:31:58'),
(44, 'read_suppliers', 'Read Suppliers', 'suppliers', '2025-09-23 23:31:58'),
(45, 'write_suppliers', 'Write Suppliers', 'suppliers', '2025-09-23 23:31:58'),
(46, 'create_suppliers', 'Create Suppliers', 'suppliers', '2025-09-23 23:31:58'),
(47, 'delete_suppliers', 'Delete Suppliers', 'suppliers', '2025-09-23 23:31:58'),
(48, 'all_reports', 'Allow All Reports', 'reports', '2025-09-23 23:31:58'),
(49, 'read_reports', 'Read Reports', 'reports', '2025-09-23 23:31:58'),
(50, 'export_reports', 'Export Reports', 'reports', '2025-09-23 23:31:58'),
(51, 'all_accounting', 'Allow All Accounting', 'accounting', '2025-09-23 23:31:58'),
(52, 'read_accounting', 'Read Accounting', 'accounting', '2025-09-23 23:31:58'),
(53, 'write_accounting', 'Write Accounting', 'accounting', '2025-09-23 23:31:58'),
(54, 'create_accounting', 'Create Accounting', 'accounting', '2025-09-23 23:31:58'),
(55, 'delete_accounting', 'Delete Accounting', 'accounting', '2025-09-23 23:31:58'),
(56, 'export_accounting', 'Export Accounting', 'accounting', '2025-09-23 23:31:58'),
(57, 'all_settings', 'Allow All Settings', 'settings', '2025-09-23 23:31:58'),
(58, 'read_settings', 'Read Settings', 'settings', '2025-09-23 23:31:58'),
(59, 'write_settings', 'Write Settings', 'settings', '2025-09-23 23:31:58'),
(60, 'update_settings', 'Update Settings', 'settings', '2025-09-23 23:31:58'),
(61, 'import_accounting', 'Import Accounting', 'accounting', '2025-09-23 23:32:41'),
(62, 'import_inventory', 'Import Inventory', 'inventory', '2025-09-23 23:32:41'),
(63, 'export_inventory', 'Export Inventory', 'inventory', '2025-09-23 23:32:41'),
(64, 'import_purchases', 'Import Purchases', 'purchases', '2025-09-23 23:32:41'),
(65, 'export_purchases', 'Export Purchases', 'purchases', '2025-09-23 23:32:41'),
(66, 'write_reports', 'Write Reports', 'reports', '2025-09-23 23:32:41'),
(67, 'create_reports', 'Create Reports', 'reports', '2025-09-23 23:32:41'),
(68, 'delete_reports', 'Delete Reports', 'reports', '2025-09-23 23:32:41'),
(69, 'import_reports', 'Import Reports', 'reports', '2025-09-23 23:32:41'),
(70, 'import_roles', 'Import Roles', 'roles', '2025-09-23 23:32:41'),
(71, 'export_roles', 'Export Roles', 'roles', '2025-09-23 23:32:42'),
(72, 'import_sales', 'Import Sales', 'sales', '2025-09-23 23:32:42'),
(73, 'create_settings', 'Create Settings', 'settings', '2025-09-23 23:32:42'),
(74, 'delete_settings', 'Delete Settings', 'settings', '2025-09-23 23:32:42'),
(75, 'import_settings', 'Import Settings', 'settings', '2025-09-23 23:32:42'),
(76, 'export_settings', 'Export Settings', 'settings', '2025-09-23 23:32:42'),
(77, 'import_suppliers', 'Import Suppliers', 'suppliers', '2025-09-23 23:32:42'),
(78, 'export_suppliers', 'Export Suppliers', 'suppliers', '2025-09-23 23:32:42'),
(79, 'pos_settings_access', 'POS Settings', 'settings', '2025-10-21 08:11:01'),
(80, 'approve_returns', 'Approve Sale Returns', 'sales', '2025-10-22 16:01:04'),
(81, 'approve_refunds', 'Approve Refunds', 'sales', '2025-10-31 22:57:10'),
(82, 'read_categories', 'Read Categories', 'products', '2025-11-24 07:45:44'),
(83, 'write_categories', 'Write Categories', 'products', '2025-11-24 07:45:44'),
(84, 'create_categories', 'Create Categories', 'products', '2025-11-24 07:45:44'),
(85, 'delete_categories', 'Delete Categories', 'products', '2025-11-24 07:45:44'),
(86, 'read_subcategories', 'Read Sub Categories', 'products', '2025-11-24 07:45:44'),
(87, 'write_subcategories', 'Write Sub Categories', 'products', '2025-11-24 07:45:44'),
(88, 'create_subcategories', 'Create Sub Categories', 'products', '2025-11-24 07:45:44'),
(89, 'delete_subcategories', 'Delete Sub Categories', 'products', '2025-11-24 07:45:44'),
(90, 'read_brands', 'Read Brands', 'products', '2025-11-24 07:45:44'),
(91, 'write_brands', 'Write Brands', 'products', '2025-11-24 07:45:44'),
(92, 'create_brands', 'Create Brands', 'products', '2025-11-24 07:45:44'),
(93, 'delete_brands', 'Delete Brands', 'products', '2025-11-24 07:45:44'),
(94, 'print_barcode', 'Print Barcode', 'products', '2025-11-24 07:45:44'),
(95, 'print_qrcode', 'Print QR Code', 'products', '2025-11-24 07:45:44'),
(96, 'read_quotations', 'Read Quotations', 'sales', '2025-11-24 07:47:59'),
(97, 'write_quotations', 'Write Quotations', 'sales', '2025-11-24 07:47:59'),
(98, 'create_quotations', 'Create Quotations', 'sales', '2025-11-24 07:47:59'),
(99, 'delete_quotations', 'Delete Quotations', 'sales', '2025-11-24 07:47:59'),
(100, 'read_sales_reports', 'Read Sales Reports', 'reports', '2025-11-24 07:51:21'),
(101, 'read_purchase_reports', 'Read Purchase Reports', 'reports', '2025-11-24 07:51:21'),
(102, 'read_inventory_reports', 'Read Inventory Reports', 'reports', '2025-11-24 07:51:21'),
(103, 'read_product_reports', 'Read Product Reports', 'reports', '2025-11-24 07:51:21'),
(104, 'read_financial_reports', 'Read Financial Reports', 'reports', '2025-11-24 07:51:21'),
(105, 'all_payments', 'Allow All Payments', 'payments', '2025-12-18 20:11:33'),
(106, 'read_payments', 'Read Payments', 'payments', '2025-12-18 20:11:33'),
(107, 'write_payments', 'Write Payments', 'payments', '2025-12-18 20:11:33'),
(108, 'create_payments', 'Create Payments', 'payments', '2025-12-18 20:11:33'),
(109, 'delete_payments', 'Delete Payments', 'payments', '2025-12-18 20:11:33'),
(110, 'export_payments', 'Export Payments', 'payments', '2025-12-18 20:11:33'),
(111, 'process_payments', 'Process Payments', 'payments', '2025-12-18 20:11:33'),
(112, 'refund_payments', 'Refund Payments', 'payments', '2025-12-18 20:11:33'),
(113, 'view_payment_reports', 'View Payment Reports', 'payments', '2025-12-18 20:11:33'),
(114, 'all_ledger', 'Allow All Ledger', 'ledger', '2025-12-18 20:11:33'),
(115, 'read_ledger', 'Read Ledger', 'ledger', '2025-12-18 20:11:33'),
(116, 'write_ledger', 'Write Ledger', 'ledger', '2025-12-18 20:11:33'),
(117, 'export_ledger', 'Export Ledger', 'ledger', '2025-12-18 20:11:33'),
(118, 'all_settlements', 'Allow All Settlements', 'settlements', '2025-12-18 20:11:33'),
(119, 'read_settlements', 'Read Settlements', 'settlements', '2025-12-18 20:11:33'),
(120, 'write_settlements', 'Write Settlements', 'settlements', '2025-12-18 20:11:33'),
(121, 'create_settlements', 'Create Settlements', 'settlements', '2025-12-18 20:11:33'),
(122, 'process_settlements', 'Process Settlements', 'settlements', '2025-12-18 20:11:33'),
(123, 'export_settlements', 'Export Settlements', 'settlements', '2025-12-18 20:11:33'),
(124, 'all_vpay_config', 'Allow All VPAY Config', 'vpay_config', '2025-12-18 20:11:33'),
(125, 'read_vpay_config', 'Read VPAY Config', 'vpay_config', '2025-12-18 20:11:33'),
(126, 'write_vpay_config', 'Write VPAY Config', 'vpay_config', '2025-12-18 20:11:33'),
(127, 'update_vpay_config', 'Update VPAY Config', 'vpay_config', '2025-12-18 20:11:33'),
(128, 'pos_access', 'POS Access', 'pos', '2025-12-18 20:11:33'),
(129, 'process_sales', 'Process Sales', 'pos', '2025-12-18 20:11:33'),
(130, 'void_sales', 'Void Sales', 'pos', '2025-12-18 20:11:33'),
(131, 'process_refunds', 'Process Refunds', 'pos', '2025-12-18 20:11:33'),
(132, 'view_receipts', 'View Receipts', 'pos', '2025-12-18 20:11:33'),
(133, 'print_receipts', 'Print Receipts', 'pos', '2025-12-18 20:11:33'),
(134, 'manage_tenant_settings', 'Manage Tenant Settings', 'tenant', '2025-12-18 20:11:33'),
(135, 'view_tenant_reports', 'View Tenant Reports', 'tenant', '2025-12-18 20:11:33'),
(136, 'manage_tenant_users', 'Manage Tenant Users', 'tenant', '2025-12-18 20:11:33');

-- --------------------------------------------------------

--
-- Table structure for table `pricing_tiers`
--

CREATE TABLE `pricing_tiers` (
  `tier_id` int(11) NOT NULL,
  `tier_name` varchar(100) NOT NULL,
  `price_monthly` decimal(10,2) NOT NULL,
  `price_yearly` decimal(10,2) DEFAULT NULL,
  `max_users` int(11) NOT NULL,
  `features` text DEFAULT NULL,
  `is_trial` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `max_branches` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pricing_tiers`
--

INSERT INTO `pricing_tiers` (`tier_id`, `tier_name`, `price_monthly`, `price_yearly`, `max_users`, `features`, `is_trial`, `is_active`, `created_at`, `max_branches`) VALUES
(1, 'Pro Plan', 1500.00, 9000.00, 10, 'zote', 0, 1, '2025-09-18 21:21:42', 1);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `subcategory_id` int(11) DEFAULT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `sku` varchar(100) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `unit` varchar(50) DEFAULT 'pcs',
  `price` decimal(10,2) DEFAULT 0.00 COMMENT 'Global/base selling price (fallback when branch price is 0)',
  `cost` decimal(10,2) DEFAULT 0.00 COMMENT 'Global/base cost (fallback when branch cost is 0)',
  `quantity` int(11) DEFAULT 0,
  `reorder_level` int(11) DEFAULT 0,
  `discount_type` varchar(20) DEFAULT 'none',
  `discount_value` decimal(10,2) DEFAULT 0.00,
  `tax_type` varchar(20) DEFAULT 'exclusive',
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `barcode_symbology` varchar(50) DEFAULT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `images` text DEFAULT NULL,
  `warranty` varchar(255) DEFAULT NULL,
  `manufacturer` varchar(255) DEFAULT NULL,
  `manufactured_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `tags` text DEFAULT NULL,
  `weight` decimal(10,2) DEFAULT 0.00,
  `dimensions` varchar(50) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_by` int(11) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `sales_channel` varchar(20) DEFAULT 'both'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `subcategory_id`, `brand_id`, `sku`, `name`, `slug`, `description`, `unit`, `price`, `cost`, `quantity`, `reorder_level`, `discount_type`, `discount_value`, `tax_type`, `tax_rate`, `barcode_symbology`, `barcode`, `images`, `warranty`, `manufacturer`, `manufactured_date`, `expiry_date`, `supplier_id`, `tags`, `weight`, `dimensions`, `status`, `created_by`, `created_at`, `updated_by`, `updated_at`, `sales_channel`) VALUES
(1, 1, NULL, NULL, NULL, 'SKU-20250928-IEDLA', 'iPhone 12 Pro', 'iPhone 12 Pro', 'ss', 'pcs', 1.00, 4000.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 0, '2025-09-28 19:34:53', 1, '2025-12-19 10:14:53', 'both'),
(2, 1, 1, 3, 2, 'SKU-20250928-8Z1BK', 'Neon Kicka', 'Neon Kicka', 'Neon K', 'pcs', 3000.00, 2000.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, NULL, 'PRD-KND4TEYL', NULL, '', 'Tecno', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 0, '2025-09-28 19:41:44', 1, '2025-10-05 14:29:51', 'both'),
(5, 1, 1, NULL, NULL, 'NEO-3859', 'Neon', 'neon', 'Neon K', 'pcs', 3000.00, 2000.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XKFK0E3EOE', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 0, '2025-09-28 19:48:49', 0, '2025-10-05 11:51:11', 'both'),
(6, 1, 1, NULL, 2, 'SKU-20251010-5DEYR', 'Broadways Bread 400g', 'Broadways Bread 400g', 'Broadways Bread 400g', 'pcs', 80.00, 40.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'H1FIA7ZOF2', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2025-10-10 19:09:54', 0, '2025-10-10 22:09:54', 'both'),
(7, 1, 4, NULL, 5, 'SKU-20251010-DV7MA', 'Rina Cooking Oil 10L', 'Rina Cooking Oil 10L', 'Rina Cooking Oil 10L', 'l', 2500.00, 2000.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '561203207967', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2025-10-10 19:25:56', 0, '2025-10-10 22:25:56', 'both'),
(8, 1, 4, NULL, 5, 'SKU-20251010-3CZIE', 'Mara Moja Tablets', 'Mara Moja Tablets', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'MURTEU7RT2', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2025-10-10 20:07:53', 0, '2025-10-10 23:07:53', 'both'),
(9, 1, 5, NULL, 4, 'SKU-001', 'Sample Product 1', 'sample-product-1-696547a0645fc', 'Sample description', 'pcs', 100.00, 80.00, 200, 10, 'none', 0.00, 'exclusive', 16.00, NULL, '123456789012', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-01-12 19:12:32', 1, '2026-01-12 22:18:13', 'both'),
(10, 1, 6, NULL, 7, 'SKU-002', 'Sample Product 2', 'sample-product-2-6965480c15d74', 'Another sample', 'pcs', 45.99, 35.00, 300, 20, 'none', 0.00, 'exclusive', 8.00, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-01-12 19:14:20', 1, '2026-01-12 22:18:13', 'both'),
(11, 1, 1, NULL, 2, 'SKU-20260603-BLC0B', 'Samsung S23 Ultra', 'Samsung S23 Ultra', 'Samsung S23 Ultra', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '5ZGNGMHGSL', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-06-03 09:27:55', 0, '2026-06-03 12:27:55', 'both'),
(12, 1, 4, NULL, 0, 'SKU-20260909-203BY', 'Smartphones', 'smartphones', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-09-09 09:22:41', 0, '2026-09-09 12:22:41', 'both'),
(13, 1, 4, NULL, 0, 'SKU-20260909-PCW4L', 'Refining Oil', 'refining-oil', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-09-09 09:45:42', 0, '2026-09-09 12:45:42', 'both'),
(14, 1, 6, NULL, 0, 'SKU-20260909-ML3ND', 'canon', 'canon', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '267181932470', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-09-09 10:08:44', 0, '2026-09-09 13:08:44', 'both'),
(15, 1, 6, NULL, 0, 'SKU-20260909-JZX7M', 'Smartphones', 'smartphones-1', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DJKCYDAW0E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-09-09 10:11:21', 0, '2026-09-09 13:11:21', 'both'),
(16, 1, 4, 0, 4, 'SKU-20260909-EA1U2', 'canon', 'canon-1', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'LJIRPJ7DKS', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 1, '2026-09-09 10:14:28', 1, '2026-09-09 19:22:21', 'both'),
(17, 1, 6, NULL, 0, 'SKU-20260909-037DL', 'Brucent', 'brucent', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-09-09 10:22:08', 0, '2026-09-09 13:22:08', 'both'),
(22, 13, 11, NULL, 0, 'SKU-20260910-4WTK9', 'iPhone 18 Dual', 'iphone-18-dual', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DMS8P74KAD', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 20, '2026-09-10 11:37:59', 0, '2026-09-10 14:37:59', 'both'),
(23, 13, 11, NULL, 0, 'SKU-20260910-PEPMM', 'Samsung S23 Ultra', 'samsung-s23-ultra', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'RIQZCLHE3I', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 20, '2026-09-10 11:38:28', 0, '2026-09-10 14:38:28', 'both');

-- --------------------------------------------------------

--
-- Table structure for table `product_branch_stocks`
--

CREATE TABLE `product_branch_stocks` (
  `id` bigint(20) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `quantity` decimal(18,4) DEFAULT 0.0000,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `filename`, `created_at`) VALUES
(1, 2, '68d98f78b7694.png', '2025-09-28 19:41:44'),
(2, 5, '68d9912190018.png', '2025-09-28 19:48:49'),
(3, 2, 'img_68e256af74559.png', '2025-10-05 11:29:51');

-- --------------------------------------------------------

--
-- Table structure for table `product_prices`
--

CREATE TABLE `product_prices` (
  `id` bigint(20) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_stocks`
--

CREATE TABLE `product_stocks` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `opening_stock` decimal(18,4) DEFAULT 0.0000,
  `stock_in` decimal(18,4) DEFAULT 0.0000,
  `stock_out` decimal(18,4) DEFAULT 0.0000,
  `current_stock` decimal(18,4) GENERATED ALWAYS AS (`opening_stock` + `stock_in` - `stock_out`) STORED,
  `reorder_level` decimal(18,4) DEFAULT 0.0000,
  `price` decimal(18,4) DEFAULT 0.0000 COMMENT 'Branch-specific selling price. 0 = fall back to products.price',
  `last_price_update` timestamp NULL DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reserved` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT 'Reserved for outstanding orders',
  `allocated` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT 'Allocated but not yet shipped',
  `on_hold` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT 'Quarantined or on hold',
  `last_cost` decimal(18,4) DEFAULT 0.0000 COMMENT 'Last wholesale cost captured at this branch',
  `valuation_method` enum('FIFO','LIFO','AVG') NOT NULL DEFAULT 'AVG',
  `currency` varchar(10) DEFAULT 'KES',
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `idempotency_key` varchar(100) DEFAULT NULL,
  `sync_status` enum('pending','synced','conflict') DEFAULT 'synced',
  `last_sync` timestamp NULL DEFAULT NULL,
  `lot_id` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_stocks`
--

INSERT INTO `product_stocks` (`id`, `tenant_id`, `product_id`, `location_id`, `opening_stock`, `stock_in`, `stock_out`, `reorder_level`, `price`, `last_price_update`, `last_updated`, `reserved`, `allocated`, `on_hold`, `last_cost`, `valuation_method`, `currency`, `created_by`, `updated_by`, `deleted_at`, `version`, `idempotency_key`, `sync_status`, `last_sync`, `lot_id`, `updated_at`) VALUES
(1, 1, 1, 2, 0.0000, 37.0000, 33.0000, 15.0000, 3000.0000, '2026-06-28 11:43:18', '2026-06-28 11:43:18', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 2, NULL, 'synced', NULL, NULL, '2026-06-28 14:43:18'),
(2, 1, 2, 2, 0.0000, 15.0000, 15.0000, 10.0000, 400.0000, '2025-10-10 18:40:29', '2026-06-02 14:06:58', 0.0000, 0.0000, 3.0000, 233.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-06-02 17:06:58'),
(5, 1, 8, 1, 0.0000, 80.0000, 0.0000, 0.0000, 20.0000, '2025-10-22 09:31:16', '2025-10-22 09:31:16', 0.0000, 0.0000, 0.0000, 100.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(6, 1, 1, 1, 0.0000, 100.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-01-07 20:38:53', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(7, 1, 1, 4, 0.0000, 100.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-05-31 10:15:49', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-05-31 13:15:49'),
(8, 1, 16, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-09 16:22:21', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, NULL, NULL, 1, 'd2ef303fd24ebf7d', 'synced', NULL, NULL, '2026-09-09 19:22:21'),
(9, 1, 1, 36, 0.0000, 0.0000, 0.0000, 0.0000, 1.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 4000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(10, 1, 1, 5, 0.0000, 0.0000, 0.0000, 0.0000, 1.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 4000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(11, 1, 1, 21, 0.0000, 0.0000, 0.0000, 0.0000, 1.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 4000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(12, 1, 1, 3, 0.0000, 0.0000, 0.0000, 0.0000, 1.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 4000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(13, 1, 2, 36, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(14, 1, 2, 1, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(15, 1, 2, 4, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(16, 1, 2, 5, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(17, 1, 2, 21, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(18, 1, 2, 3, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(19, 1, 5, 2, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(20, 1, 5, 36, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(21, 1, 5, 1, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(22, 1, 5, 4, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(23, 1, 5, 5, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(24, 1, 5, 21, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(25, 1, 5, 3, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(26, 1, 6, 2, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(27, 1, 6, 36, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(28, 1, 6, 1, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(29, 1, 6, 4, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(30, 1, 6, 5, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(31, 1, 6, 21, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(32, 1, 6, 3, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(33, 1, 7, 2, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(34, 1, 7, 36, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(35, 1, 7, 1, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(36, 1, 7, 4, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(37, 1, 7, 5, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(38, 1, 7, 21, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(39, 1, 7, 3, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(40, 1, 8, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(41, 1, 8, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(42, 1, 8, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(43, 1, 8, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(44, 1, 8, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(45, 1, 8, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(46, 1, 9, 2, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(47, 1, 9, 36, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(48, 1, 9, 1, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(49, 1, 9, 4, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(50, 1, 9, 5, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(51, 1, 9, 21, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(52, 1, 9, 3, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(53, 1, 10, 2, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(54, 1, 10, 36, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(55, 1, 10, 1, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(56, 1, 10, 4, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(57, 1, 10, 5, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(58, 1, 10, 21, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(59, 1, 10, 3, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(60, 1, 11, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(61, 1, 11, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(62, 1, 11, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(63, 1, 11, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(64, 1, 11, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(65, 1, 11, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(66, 1, 11, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(67, 1, 12, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(68, 1, 12, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(69, 1, 12, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(70, 1, 12, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(71, 1, 12, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(72, 1, 12, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(73, 1, 12, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(74, 1, 13, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(75, 1, 13, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(76, 1, 13, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(77, 1, 13, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(78, 1, 13, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(79, 1, 13, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(80, 1, 13, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(81, 1, 14, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(82, 1, 14, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(83, 1, 14, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(84, 1, 14, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(85, 1, 14, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(86, 1, 14, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(87, 1, 14, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(88, 1, 15, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(89, 1, 15, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(90, 1, 15, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(91, 1, 15, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(92, 1, 15, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(93, 1, 15, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(94, 1, 15, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(95, 1, 16, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(96, 1, 16, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(97, 1, 16, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(98, 1, 16, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(99, 1, 16, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(100, 1, 16, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(101, 1, 17, 2, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(102, 1, 17, 36, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(103, 1, 17, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(104, 1, 17, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(105, 1, 17, 5, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(106, 1, 17, 21, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(107, 1, 17, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:14', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 18:54:14'),
(108, 13, 22, 14, 0.0000, 6.0000, 5.0000, 0.0000, 36000.0000, '2026-09-12 09:27:03', '2026-09-12 10:05:08', 0.0000, 0.0000, 0.0000, 20000.0000, 'AVG', 'KES', 1, 20, NULL, 7, NULL, 'synced', NULL, NULL, '2026-09-12 13:05:08'),
(109, 13, 22, 30, 0.0000, 14.0000, 6.0000, 0.0000, 30000.0000, '2026-09-11 16:38:52', '2026-09-11 18:00:36', 0.0000, 0.0000, 0.0000, 20000.0000, 'AVG', 'KES', 1, 20, NULL, 7, NULL, 'synced', NULL, NULL, '2026-09-11 21:00:36'),
(110, 13, 23, 14, 0.0000, 20.0000, 3.0000, 0.0000, 42000.0000, '2026-09-12 10:26:42', '2026-09-12 10:44:13', 0.0000, 0.0000, 0.0000, 30000.0000, 'AVG', 'KES', 1, 20, NULL, 4, NULL, 'synced', NULL, NULL, '2026-09-12 13:44:13'),
(111, 13, 23, 30, 0.0000, 58.0000, 20.0000, 0.0000, 39000.0000, '2026-09-11 16:58:47', '2026-09-12 10:25:12', 0.0000, 0.0000, 0.0000, 30000.0000, 'AVG', 'KES', 1, 20, NULL, 5, NULL, 'synced', NULL, NULL, '2026-09-12 13:25:12');

-- --------------------------------------------------------

--
-- Table structure for table `product_suppliers`
--

CREATE TABLE `product_suppliers` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `quotation_number` varchar(50) NOT NULL,
  `quotation_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `payment_terms` varchar(50) DEFAULT 'net_30',
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_email` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(50) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `discount` decimal(15,2) DEFAULT 0.00,
  `discount_type` enum('fixed','percentage') DEFAULT 'fixed',
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `terms_conditions` text DEFAULT NULL,
  `status` enum('draft','sent','accepted','rejected','expired','cancelled') DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotations`
--

INSERT INTO `quotations` (`id`, `tenant_id`, `quotation_number`, `quotation_date`, `valid_until`, `payment_terms`, `customer_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `subtotal`, `tax_amount`, `discount`, `discount_type`, `total_amount`, `notes`, `terms_conditions`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'Q-2026-02-0001', '2026-02-14', '2026-03-16', 'net_30', 1, 'Mose Canon', 'mm@gmail.com', '0741575274', NULL, 40000.00, 0.00, 0.00, 'fixed', 40000.00, '', 'Quotation valid for 30 days. Subject to our standard terms and conditions.', 'sent', 1, '2026-02-14 11:32:36', '2026-02-14 11:32:36'),
(2, 1, 'Q-2026-02-0002', '2026-02-14', '2026-03-16', 'net_30', 1, 'Mose Canon', 'mm@gmail.com', '0741575274', NULL, 45000.00, 0.00, 0.00, 'fixed', 45000.00, 'Ndo hii', 'Quotation valid for 30 days. Subject to our standard terms and conditions.', 'sent', 1, '2026-02-14 11:37:15', '2026-02-17 16:18:55'),
(3, 1, 'Q-2026-02-0003', '2026-02-17', '2026-03-19', 'net_30', 1, 'Mose Canon', 'mm@gmail.com', '0741575274', NULL, 115000.00, 11200.00, 0.00, 'fixed', 126200.00, '', 'Quotation valid for 30 days. Subject to our standard terms and conditions.', 'draft', 1, '2026-02-17 16:31:22', '2026-02-17 16:31:22'),
(4, 1, 'Q-2026-02-0004', '2026-02-17', '2026-03-19', 'net_30', 3, 'Mose Canon', 'mm@gmail.com', '0741575274', NULL, 45500.00, 7280.00, 0.00, 'fixed', 52780.00, 'waah', 'Quotation valid for 30 days. Subject to our standard terms and conditions.', 'accepted', 1, '2026-02-17 16:34:44', '2026-02-19 10:34:16'),
(5, 1, 'Q-2026-02-0005', '2026-02-27', '2026-03-29', 'due_on_receipt', 0, 'Brazil ', '', '+5511980735008', NULL, 280.00, 0.00, 0.00, 'fixed', 280.00, 'Veen Africa\nContact: +254 741 575274\nEmail: info@veen.africa\n', 'Quotation valid for 30 days. Subject to our standard terms and conditions.', 'accepted', 1, '2026-02-27 08:33:38', '2026-02-27 12:29:45'),
(6, 1, 'Q-2026-05-0001', '2026-05-31', '2026-06-30', 'net_30', 0, 'James N', '', '0715369759', NULL, 30000.00, 4800.00, 0.00, 'fixed', 34800.00, '', 'Quotation valid for 30 days. Subject to our standard terms and conditions.', 'accepted', 1, '2026-05-31 10:26:33', '2026-05-31 10:27:52');

-- --------------------------------------------------------

--
-- Table structure for table `quotation_items`
--

CREATE TABLE `quotation_items` (
  `id` int(11) NOT NULL,
  `quotation_id` int(11) NOT NULL,
  `description` text NOT NULL,
  `quantity` decimal(15,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotation_items`
--

INSERT INTO `quotation_items` (`id`, `quotation_id`, `description`, `quantity`, `unit_price`, `tax_rate`, `tax_amount`, `amount`, `sort_order`, `created_at`) VALUES
(1, 1, 'Website Development', 1.00, 30000.00, 0.00, 0.00, 30000.00, 0, '2026-02-14 11:32:37'),
(2, 1, 'SEO ', 1.00, 10000.00, 0.00, 0.00, 10000.00, 1, '2026-02-14 11:32:37'),
(5, 2, 'Web Development', 1.00, 30000.00, 0.00, 0.00, 30000.00, 0, '2026-02-17 16:18:56'),
(6, 2, 'SEO & Digital Marketing', 1.00, 15000.00, 0.00, 0.00, 15000.00, 1, '2026-02-17 16:18:56'),
(7, 3, 'App Development', 1.00, 70000.00, 16.00, 0.00, 81200.00, 0, '2026-02-17 16:31:22'),
(8, 3, 'Web Development', 1.00, 30000.00, 0.00, 0.00, 30000.00, 1, '2026-02-17 16:31:22'),
(9, 3, 'SEO & Digital Marketing', 1.00, 15000.00, 0.00, 0.00, 15000.00, 2, '2026-02-17 16:31:22'),
(12, 4, 'Web Development New', 1.00, 45500.00, 16.00, 7280.00, 45500.00, 0, '2026-02-17 17:11:41'),
(13, 5, 'Bulk SMS System', 1.00, 200.00, 0.00, 0.00, 200.00, 0, '2026-02-27 08:33:38'),
(14, 5, 'Sender ID Registration', 1.00, 80.00, 0.00, 0.00, 80.00, 1, '2026-02-27 08:33:38'),
(15, 6, 'Web Development', 1.00, 30000.00, 16.00, 0.00, 34800.00, 0, '2026-05-31 10:26:34');

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `refund_amount` decimal(10,2) NOT NULL,
  `refund_method` enum('cash','mpesa','paystack','card','other') NOT NULL,
  `reason` text NOT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `status` enum('pending','approved','completed','rejected') DEFAULT 'pending',
  `reference` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejected_by` int(11) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `paystack_refund_id` varchar(100) DEFAULT NULL COMMENT 'Paystack refund ID',
  `paystack_status` varchar(50) DEFAULT NULL COMMENT 'Paystack refund status',
  `paystack_response` text DEFAULT NULL COMMENT 'Full Paystack API response',
  `auto_processed` tinyint(1) DEFAULT 0 COMMENT '1 if automatically processed via Paystack'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `refunds`
--

INSERT INTO `refunds` (`id`, `tenant_id`, `payment_id`, `order_no`, `refund_amount`, `refund_method`, `reason`, `processed_by`, `status`, `reference`, `transaction_id`, `approved_at`, `approved_by`, `rejected_at`, `rejected_by`, `completed_at`, `completed_by`, `created_at`, `paystack_refund_id`, `paystack_status`, `paystack_response`, `auto_processed`) VALUES
(1, 1, 51, 'ORD-68F8B4989979E', 3480.00, 'mpesa', 'Wrong product', 1, 'completed', NULL, '', '2025-11-01 03:31:53', 1, NULL, NULL, '2025-11-01 03:32:21', 1, '2025-11-01 02:23:32', '15683125', 'processed', '{\"integration\":1059611,\"transaction\":{\"id\":5454403124,\"domain\":\"test\",\"reference\":\"T901014587628610\",\"receipt_number\":\"10101\",\"amount\":348000,\"paid_at\":\"2025-10-22T10:40:35.000Z\",\"channel\":\"mobile_money\",\"currency\":\"KES\",\"metadata\":\"{\\\"referrer\\\":\\\"http:\\/\\/localhost\\/pos\\/pos.php#\\\"}\",\"authorization\":{\"exp_month\":null,\"exp_year\":null,\"account_name\":null,\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"international_format_phone\":null},\"plan\":[],\"subaccount\":{\"currency\":null,\"is_verified\":false},\"split\":[],\"order_id\":null,\"paidAt\":\"2025-10-22T10:40:35.000Z\",\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null},\"id\":15683125,\"domain\":\"test\",\"currency\":\"KES\",\"amount\":348000,\"status\":\"processed\",\"expected_at\":\"2025-11-11T00:32:22.648Z\",\"channel\":\"mpesa_ken\",\"refunded_by\":\"gmail\",\"customer_note\":\"Wrong product\",\"merchant_note\":\"VPOS Refund #1\",\"deducted_amount\":348000,\"fully_deducted\":true,\"reason\":\"PROCESSED\",\"customer\":null,\"initiated_by\":\"gmail\",\"session_id\":null}', 1);

-- --------------------------------------------------------

--
-- Table structure for table `returns`
--

CREATE TABLE `returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tenant_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `return_no` varchar(100) NOT NULL,
  `order_no` varchar(100) DEFAULT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_code` varchar(100) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `return_qty` int(11) NOT NULL DEFAULT 1,
  `return_condition` enum('damaged','defective','wrong-item','customer-remorse','expired','other') DEFAULT 'other',
  `return_reason` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `unit_price` decimal(15,2) DEFAULT 0.00,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `tax` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) DEFAULT 0.00,
  `refund_method` enum('cash','mpesa','card','paystack','wallet','store_credit','other') DEFAULT 'cash',
  `refund_status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('pending','approved','rejected','restocked') DEFAULT 'pending',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `restock_status` enum('pending','restocked') DEFAULT 'pending',
  `restocked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `restocked_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `returns`
--

INSERT INTO `returns` (`id`, `tenant_id`, `location_id`, `return_no`, `order_no`, `reference`, `customer_id`, `product_id`, `product_code`, `product_name`, `return_qty`, `return_condition`, `return_reason`, `notes`, `unit_price`, `subtotal`, `tax`, `total`, `refund_method`, `refund_status`, `created_by`, `approved_by`, `approved_at`, `processed_by`, `status`, `deleted_at`, `created_at`, `updated_at`, `restock_status`, `restocked_at`, `restocked_by`) VALUES
(1, 1, 1, 'RET1761082227', 'ccvvc', NULL, NULL, 0, '561203207967', 'Rina Cooking Oil 10L', 2, 'defective', 'Expired', NULL, 0.00, 0.00, 0.00, 0.00, 'cash', 'pending', 1, NULL, NULL, NULL, 'pending', NULL, '2025-10-22 00:30:27', '2025-10-22 00:30:27', 'pending', '2025-10-22 21:08:43', 0),
(2, 1, 1, 'RET1761082787', 'NO-RECEIPT-68F7FDA33B912', NULL, NULL, 0, '561203207967', 'Rina Cooking Oil 10L', 2, 'defective', 'Expired product', NULL, 0.00, 0.00, 0.00, 0.00, 'cash', 'pending', 1, NULL, NULL, NULL, 'pending', NULL, '2025-10-22 00:39:47', '2025-10-22 00:39:47', 'pending', '2025-10-22 21:08:43', 0),
(3, 1, 1, 'RET1761083243', 'NO-RECEIPT-68F7FF6B6301E', NULL, NULL, 0, '561203207967', 'Rina Cooking Oil 10L', 55, 'defective', 'Expired product', NULL, 0.00, 0.00, 0.00, 0.00, 'cash', 'pending', 1, NULL, NULL, NULL, 'pending', NULL, '2025-10-22 00:47:23', '2025-10-22 00:47:23', 'pending', '2025-10-22 21:08:43', 0),
(4, 1, 2, 'RET1761083317', 'NO-RECEIPT-68F7FFB5668C0', NULL, NULL, 0, '561203207967', 'Rina Cooking Oil 10L', 2, 'defective', 'defective pro', NULL, 0.00, 0.00, 0.00, 0.00, 'cash', 'pending', 1, NULL, NULL, NULL, 'pending', NULL, '2025-10-22 00:48:37', '2025-10-22 15:50:05', 'pending', '2025-10-22 21:08:43', 0),
(5, 1, 2, 'RET1761138263', 'ORD-68F8B4989979E', NULL, NULL, 0, 'SKU-20251010-3CZIE', 'Mara Moja Tablets', 2, 'damaged', 'ddd', NULL, 0.00, 0.00, 0.00, 0.00, 'cash', 'rejected', 1, 1, '2025-10-22 18:07:42', NULL, 'rejected', NULL, '2025-10-22 16:04:23', '2025-10-22 18:07:42', 'pending', '2025-10-22 21:08:43', 0),
(6, 1, 2, 'RET1761141044', 'NO-RECEIPT-68F8E1344EE91', NULL, NULL, 0, 'SKU-20250928-8Z1BK', 'Neon Kicka', 2, 'damaged', 'Defective product', NULL, 400.00, 0.00, 0.00, 800.00, 'cash', 'approved', 1, 1, '2025-10-22 20:59:06', NULL, 'approved', NULL, '2025-10-22 16:50:44', '2025-10-22 21:10:16', 'restocked', '2025-10-22 21:10:16', 1),
(7, 1, 2, 'RET1761156961', 'NO-RECEIPT-68F91F61B8E02', NULL, NULL, 2, 'SKU-20250928-8Z1BK', 'Neon Kicka', 5, 'wrong-item', 'Wrong Item delivered', NULL, 400.00, 0.00, 0.00, 2000.00, 'cash', 'pending', 1, 1, '2025-10-28 11:11:59', NULL, 'approved', NULL, '2025-10-22 21:16:01', '2025-10-28 11:11:59', 'restocked', '2025-10-22 23:08:36', 1),
(8, 1, 2, 'RET1761165771', 'NO-RECEIPT-68F941CB5B96F', NULL, NULL, 2, 'SKU-20250928-8Z1BK', 'Neon Kicka', 3, 'defective', 'defective product', NULL, 400.00, 0.00, 0.00, 1200.00, 'cash', 'pending', 1, NULL, NULL, NULL, 'pending', NULL, '2025-10-22 23:42:51', '2025-10-22 23:42:51', 'pending', '2025-10-22 23:42:51', 0);

-- --------------------------------------------------------

--
-- Table structure for table `return_items`
--

CREATE TABLE `return_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `return_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_code` varchar(100) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `return_qty` int(11) DEFAULT 1,
  `unit_price` decimal(15,2) DEFAULT 0.00,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `condition` enum('damaged','defective','wrong-item','customer-remorse','expired','other') DEFAULT 'other'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `tenant_id`, `name`, `status`, `created_at`, `updated_at`) VALUES
(2, 1, 'Cashier', 'active', '2025-09-23 20:54:25', '2025-09-23 22:02:35'),
(5, 1, 'Store Manager', 'active', '2025-10-07 13:39:13', '2025-10-21 08:23:31'),
(6, 1, 'Supervisor', 'active', '2025-10-21 08:08:40', '2025-10-21 08:23:48'),
(7, 0, 'Super Admin', 'active', '2025-12-18 20:11:33', '2025-12-18 20:11:33'),
(9, 12, 'owner', 'active', '2026-06-03 12:20:41', '2026-06-03 12:20:41'),
(12, 13, 'owner', 'active', '2026-09-10 10:50:56', '2026-09-10 10:50:56');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `granted` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `tenant_id`, `granted`, `created_at`) VALUES
(16, 2, 13, 1, 0, '2025-10-22 15:39:20'),
(17, 5, 25, 1, 0, '2025-10-22 16:12:05'),
(18, 5, 51, 1, 0, '2025-10-22 16:12:12'),
(19, 5, 36, 1, 0, '2025-10-22 16:12:12'),
(20, 5, 20, 1, 1, '2025-10-22 16:12:13'),
(21, 5, 13, 1, 1, '2025-10-22 16:12:14'),
(22, 5, 31, 1, 0, '2025-10-22 16:12:15'),
(23, 5, 48, 1, 0, '2025-10-22 16:12:15'),
(24, 2, 25, 1, 0, '2025-10-22 17:04:57'),
(25, 5, 54, 1, 1, '2025-10-22 17:20:33'),
(26, 5, 71, 1, 0, '2025-10-22 17:20:42'),
(29, 5, 39, 1, 0, '2025-10-22 17:25:14'),
(30, 5, 40, 1, 0, '2025-10-22 17:25:14'),
(31, 5, 42, 1, 0, '2025-10-22 17:25:14'),
(32, 5, 41, 1, 0, '2025-10-22 17:25:14'),
(33, 5, 37, 1, 0, '2025-10-22 17:25:14'),
(34, 5, 38, 1, 0, '2025-10-22 17:25:14'),
(58, 5, 23, 1, 1, '2025-10-22 17:27:39'),
(59, 5, 24, 1, 1, '2025-10-22 17:27:39'),
(60, 5, 63, 1, 1, '2025-10-22 17:27:39'),
(61, 5, 62, 1, 1, '2025-10-22 17:27:39'),
(62, 5, 21, 1, 1, '2025-10-22 17:27:39'),
(63, 5, 22, 1, 1, '2025-10-22 17:27:39'),
(65, 5, 16, 1, 1, '2025-10-22 17:27:42'),
(66, 5, 17, 1, 1, '2025-10-22 17:27:42'),
(67, 5, 19, 1, 1, '2025-10-22 17:27:42'),
(68, 5, 18, 1, 1, '2025-10-22 17:27:42'),
(69, 5, 14, 1, 1, '2025-10-22 17:27:42'),
(70, 5, 15, 1, 1, '2025-10-22 17:27:42'),
(71, 5, 80, 1, 1, '2025-10-22 17:27:53'),
(72, 5, 26, 1, 1, '2025-10-22 17:27:55'),
(73, 5, 27, 1, 1, '2025-10-22 17:27:55'),
(74, 5, 28, 1, 1, '2025-10-22 17:27:55'),
(75, 5, 29, 1, 1, '2025-10-22 17:27:55'),
(76, 5, 30, 1, 1, '2025-10-22 17:27:55'),
(77, 5, 72, 1, 1, '2025-10-22 17:27:55'),
(81, 2, 81, 1, 0, '2025-10-31 22:58:45'),
(82, 2, 26, 1, 1, '2025-10-31 22:58:46'),
(83, 2, 27, 1, 1, '2025-10-31 22:58:46'),
(84, 2, 28, 1, 1, '2025-10-31 22:58:46'),
(85, 2, 29, 1, 1, '2025-10-31 22:58:46'),
(86, 2, 30, 1, 1, '2025-10-31 22:58:46'),
(87, 2, 72, 1, 1, '2025-10-31 22:58:46'),
(88, 2, 80, 1, 1, '2025-10-31 22:58:46'),
(91, 6, 36, 1, 1, '2025-10-31 22:59:01'),
(92, 6, 39, 1, 1, '2025-10-31 22:59:01'),
(93, 6, 40, 1, 1, '2025-10-31 22:59:01'),
(94, 6, 42, 1, 1, '2025-10-31 22:59:01'),
(95, 6, 41, 1, 1, '2025-10-31 22:59:01'),
(96, 6, 37, 1, 1, '2025-10-31 22:59:01'),
(97, 6, 38, 1, 1, '2025-10-31 22:59:01'),
(98, 6, 20, 1, 1, '2025-10-31 22:59:07'),
(99, 6, 23, 1, 1, '2025-10-31 22:59:07'),
(100, 6, 24, 1, 1, '2025-10-31 22:59:07'),
(101, 6, 63, 1, 1, '2025-10-31 22:59:07'),
(102, 6, 62, 1, 1, '2025-10-31 22:59:07'),
(103, 6, 21, 1, 1, '2025-10-31 22:59:07'),
(104, 6, 22, 1, 1, '2025-10-31 22:59:07'),
(105, 6, 13, 1, 1, '2025-10-31 22:59:10'),
(106, 6, 16, 1, 1, '2025-10-31 22:59:10'),
(107, 6, 17, 1, 1, '2025-10-31 22:59:10'),
(108, 6, 19, 1, 1, '2025-10-31 22:59:10'),
(109, 6, 18, 1, 1, '2025-10-31 22:59:10'),
(110, 6, 14, 1, 1, '2025-10-31 22:59:10'),
(111, 6, 15, 1, 1, '2025-10-31 22:59:10'),
(112, 6, 51, 1, 1, '2025-10-31 22:59:14'),
(113, 6, 54, 1, 1, '2025-10-31 22:59:14'),
(114, 6, 55, 1, 1, '2025-10-31 22:59:14'),
(115, 6, 56, 1, 1, '2025-10-31 22:59:14'),
(116, 6, 61, 1, 1, '2025-10-31 22:59:14'),
(117, 6, 52, 1, 1, '2025-10-31 22:59:14'),
(118, 6, 53, 1, 1, '2025-10-31 22:59:14'),
(119, 6, 31, 1, 1, '2025-10-31 22:59:14'),
(120, 6, 34, 1, 1, '2025-10-31 22:59:14'),
(121, 6, 35, 1, 1, '2025-10-31 22:59:14'),
(122, 6, 65, 1, 1, '2025-10-31 22:59:14'),
(123, 6, 64, 1, 1, '2025-10-31 22:59:14'),
(124, 6, 32, 1, 1, '2025-10-31 22:59:14'),
(125, 6, 33, 1, 1, '2025-10-31 22:59:14'),
(126, 6, 48, 1, 1, '2025-10-31 22:59:15'),
(127, 6, 67, 1, 1, '2025-10-31 22:59:15'),
(128, 6, 68, 1, 1, '2025-10-31 22:59:15'),
(129, 6, 50, 1, 1, '2025-10-31 22:59:15'),
(130, 6, 69, 1, 1, '2025-10-31 22:59:15'),
(131, 6, 49, 1, 1, '2025-10-31 22:59:15'),
(132, 6, 66, 1, 1, '2025-10-31 22:59:15'),
(133, 6, 8, 1, 1, '2025-10-31 22:59:17'),
(134, 6, 11, 1, 1, '2025-10-31 22:59:17'),
(135, 6, 12, 1, 1, '2025-10-31 22:59:17'),
(136, 6, 71, 1, 1, '2025-10-31 22:59:17'),
(137, 6, 70, 1, 1, '2025-10-31 22:59:17'),
(138, 6, 9, 1, 1, '2025-10-31 22:59:17'),
(139, 6, 10, 1, 1, '2025-10-31 22:59:17'),
(140, 6, 25, 1, 1, '2025-10-31 22:59:17'),
(141, 6, 81, 1, 1, '2025-10-31 22:59:17'),
(142, 6, 80, 1, 1, '2025-10-31 22:59:17'),
(143, 6, 28, 1, 1, '2025-10-31 22:59:17'),
(144, 6, 29, 1, 1, '2025-10-31 22:59:17'),
(145, 6, 30, 1, 1, '2025-10-31 22:59:17'),
(146, 6, 72, 1, 1, '2025-10-31 22:59:17'),
(147, 6, 26, 1, 1, '2025-10-31 22:59:17'),
(148, 6, 27, 1, 1, '2025-10-31 22:59:17'),
(149, 6, 57, 1, 1, '2025-10-31 22:59:20'),
(150, 6, 73, 1, 1, '2025-10-31 22:59:20'),
(151, 6, 74, 1, 1, '2025-10-31 22:59:20'),
(152, 6, 76, 1, 1, '2025-10-31 22:59:20'),
(153, 6, 75, 1, 1, '2025-10-31 22:59:20'),
(154, 6, 79, 1, 1, '2025-10-31 22:59:20'),
(155, 6, 58, 1, 1, '2025-10-31 22:59:20'),
(156, 6, 60, 1, 1, '2025-10-31 22:59:20'),
(157, 6, 59, 1, 1, '2025-10-31 22:59:20'),
(158, 6, 43, 1, 1, '2025-10-31 22:59:21'),
(159, 6, 46, 1, 1, '2025-10-31 22:59:21'),
(160, 6, 47, 1, 1, '2025-10-31 22:59:21'),
(161, 6, 78, 1, 1, '2025-10-31 22:59:21'),
(162, 6, 77, 1, 1, '2025-10-31 22:59:21'),
(163, 6, 44, 1, 1, '2025-10-31 22:59:21'),
(164, 6, 45, 1, 1, '2025-10-31 22:59:21'),
(165, 6, 1, 1, 1, '2025-10-31 22:59:25'),
(166, 6, 4, 1, 1, '2025-10-31 22:59:25'),
(167, 6, 5, 1, 1, '2025-10-31 22:59:25'),
(168, 6, 7, 1, 1, '2025-10-31 22:59:25'),
(169, 6, 6, 1, 1, '2025-10-31 22:59:25'),
(170, 6, 2, 1, 1, '2025-10-31 22:59:25'),
(171, 6, 3, 1, 1, '2025-10-31 22:59:25'),
(178, 6, 82, 1, 1, '2025-11-24 08:05:53'),
(179, 6, 83, 1, 1, '2025-11-24 08:05:53'),
(180, 6, 84, 1, 1, '2025-11-24 08:05:53'),
(181, 6, 85, 1, 1, '2025-11-24 08:05:53'),
(182, 6, 86, 1, 1, '2025-11-24 08:05:53'),
(183, 6, 87, 1, 1, '2025-11-24 08:05:53'),
(184, 6, 88, 1, 1, '2025-11-24 08:05:53'),
(185, 6, 89, 1, 1, '2025-11-24 08:05:53'),
(186, 6, 90, 1, 1, '2025-11-24 08:05:53'),
(187, 6, 91, 1, 1, '2025-11-24 08:05:53'),
(188, 6, 92, 1, 1, '2025-11-24 08:05:53'),
(189, 6, 93, 1, 1, '2025-11-24 08:05:53'),
(190, 6, 94, 1, 1, '2025-11-24 08:05:53'),
(191, 6, 95, 1, 1, '2025-11-24 08:05:53'),
(201, 6, 100, 1, 1, '2025-11-24 08:06:10'),
(202, 6, 101, 1, 1, '2025-11-24 08:06:10'),
(203, 6, 102, 1, 1, '2025-11-24 08:06:10'),
(204, 6, 103, 1, 1, '2025-11-24 08:06:10'),
(205, 6, 104, 1, 1, '2025-11-24 08:06:10'),
(235, 6, 98, 1, 1, '2025-11-24 08:06:22'),
(237, 6, 99, 1, 1, '2025-11-24 08:06:22'),
(241, 6, 96, 1, 1, '2025-11-24 08:06:22'),
(243, 6, 97, 1, 1, '2025-11-24 08:06:22'),
(245, 2, 51, 1, 1, '2026-01-26 15:07:45'),
(246, 2, 54, 1, 1, '2026-01-26 15:07:45'),
(247, 2, 55, 1, 1, '2026-01-26 15:07:45'),
(248, 2, 56, 1, 1, '2026-01-26 15:07:45'),
(249, 2, 61, 1, 1, '2026-01-26 15:07:45'),
(250, 2, 52, 1, 1, '2026-01-26 15:07:45'),
(251, 2, 53, 1, 1, '2026-01-26 15:07:45'),
(252, 2, 36, 1, 1, '2026-01-26 15:07:46'),
(253, 2, 39, 1, 1, '2026-01-26 15:07:47'),
(254, 2, 40, 1, 1, '2026-01-26 15:07:47'),
(255, 2, 42, 1, 1, '2026-01-26 15:07:47'),
(256, 2, 41, 1, 1, '2026-01-26 15:07:47'),
(257, 2, 37, 1, 1, '2026-01-26 15:07:47'),
(258, 2, 38, 1, 1, '2026-01-26 15:07:47'),
(259, 2, 20, 1, 0, '2026-01-26 15:07:48'),
(260, 2, 23, 1, 0, '2026-01-26 15:07:48'),
(261, 2, 24, 1, 1, '2026-01-26 15:07:48'),
(262, 2, 63, 1, 0, '2026-01-26 15:07:48'),
(263, 2, 62, 1, 0, '2026-01-26 15:07:48'),
(264, 2, 21, 1, 0, '2026-01-26 15:07:48'),
(265, 2, 22, 1, 0, '2026-01-26 15:07:48'),
(266, 2, 114, 1, 0, '2026-01-26 15:07:49'),
(267, 2, 117, 1, 0, '2026-01-26 15:07:49'),
(268, 2, 115, 1, 0, '2026-01-26 15:07:49'),
(269, 2, 116, 1, 0, '2026-01-26 15:07:49'),
(282, 9, 51, 12, 1, '2026-06-03 12:20:41'),
(283, 9, 36, 12, 1, '2026-06-03 12:20:41'),
(284, 9, 20, 12, 1, '2026-06-03 12:20:41'),
(285, 9, 114, 12, 1, '2026-06-03 12:20:41'),
(286, 9, 105, 12, 1, '2026-06-03 12:20:41'),
(287, 9, 13, 12, 1, '2026-06-03 12:20:41'),
(288, 9, 31, 12, 1, '2026-06-03 12:20:41'),
(289, 9, 48, 12, 1, '2026-06-03 12:20:41'),
(290, 9, 8, 12, 1, '2026-06-03 12:20:42'),
(291, 9, 25, 12, 1, '2026-06-03 12:20:42'),
(292, 9, 57, 12, 1, '2026-06-03 12:20:42'),
(293, 9, 118, 12, 1, '2026-06-03 12:20:42'),
(294, 9, 43, 12, 1, '2026-06-03 12:20:42'),
(295, 9, 1, 12, 1, '2026-06-03 12:20:42'),
(296, 9, 124, 12, 1, '2026-06-03 12:20:42'),
(297, 9, 81, 12, 1, '2026-06-03 12:20:42'),
(298, 9, 80, 12, 1, '2026-06-03 12:20:42'),
(299, 9, 54, 12, 1, '2026-06-03 12:20:42'),
(300, 9, 92, 12, 1, '2026-06-03 12:20:42'),
(301, 9, 84, 12, 1, '2026-06-03 12:20:42'),
(302, 9, 39, 12, 1, '2026-06-03 12:20:42'),
(303, 9, 23, 12, 1, '2026-06-03 12:20:42'),
(304, 9, 108, 12, 1, '2026-06-03 12:20:42'),
(305, 9, 16, 12, 1, '2026-06-03 12:20:42'),
(306, 9, 34, 12, 1, '2026-06-03 12:20:42'),
(307, 9, 98, 12, 1, '2026-06-03 12:20:42'),
(308, 9, 67, 12, 1, '2026-06-03 12:20:42'),
(309, 9, 11, 12, 1, '2026-06-03 12:20:43'),
(310, 9, 28, 12, 1, '2026-06-03 12:20:43'),
(311, 9, 73, 12, 1, '2026-06-03 12:20:43'),
(312, 9, 121, 12, 1, '2026-06-03 12:20:43'),
(313, 9, 88, 12, 1, '2026-06-03 12:20:43'),
(314, 9, 46, 12, 1, '2026-06-03 12:20:43'),
(315, 9, 4, 12, 1, '2026-06-03 12:20:43'),
(316, 9, 55, 12, 1, '2026-06-03 12:20:43'),
(317, 9, 93, 12, 1, '2026-06-03 12:20:43'),
(318, 9, 85, 12, 1, '2026-06-03 12:20:43'),
(319, 9, 40, 12, 1, '2026-06-03 12:20:43'),
(320, 9, 24, 12, 1, '2026-06-03 12:20:43'),
(321, 9, 109, 12, 1, '2026-06-03 12:20:43'),
(322, 9, 17, 12, 1, '2026-06-03 12:20:43'),
(323, 9, 35, 12, 1, '2026-06-03 12:20:43'),
(324, 9, 99, 12, 1, '2026-06-03 12:20:43'),
(325, 9, 68, 12, 1, '2026-06-03 12:20:43'),
(326, 9, 12, 12, 1, '2026-06-03 12:20:43'),
(327, 9, 29, 12, 1, '2026-06-03 12:20:43'),
(328, 9, 74, 12, 1, '2026-06-03 12:20:43'),
(329, 9, 89, 12, 1, '2026-06-03 12:20:43'),
(330, 9, 47, 12, 1, '2026-06-03 12:20:43'),
(331, 9, 5, 12, 1, '2026-06-03 12:20:43'),
(332, 9, 56, 12, 1, '2026-06-03 12:20:43'),
(333, 9, 42, 12, 1, '2026-06-03 12:20:43'),
(334, 9, 63, 12, 1, '2026-06-03 12:20:43'),
(335, 9, 117, 12, 1, '2026-06-03 12:20:43'),
(336, 9, 110, 12, 1, '2026-06-03 12:20:43'),
(337, 9, 19, 12, 1, '2026-06-03 12:20:43'),
(338, 9, 65, 12, 1, '2026-06-03 12:20:43'),
(339, 9, 50, 12, 1, '2026-06-03 12:20:44'),
(340, 9, 71, 12, 1, '2026-06-03 12:20:44'),
(341, 9, 30, 12, 1, '2026-06-03 12:20:44'),
(342, 9, 76, 12, 1, '2026-06-03 12:20:44'),
(343, 9, 123, 12, 1, '2026-06-03 12:20:44'),
(344, 9, 78, 12, 1, '2026-06-03 12:20:44'),
(345, 9, 7, 12, 1, '2026-06-03 12:20:44'),
(346, 9, 61, 12, 1, '2026-06-03 12:20:44'),
(347, 9, 41, 12, 1, '2026-06-03 12:20:44'),
(348, 9, 62, 12, 1, '2026-06-03 12:20:44'),
(349, 9, 18, 12, 1, '2026-06-03 12:20:44'),
(350, 9, 64, 12, 1, '2026-06-03 12:20:44'),
(351, 9, 69, 12, 1, '2026-06-03 12:20:44'),
(352, 9, 70, 12, 1, '2026-06-03 12:20:44'),
(353, 9, 72, 12, 1, '2026-06-03 12:20:44'),
(354, 9, 75, 12, 1, '2026-06-03 12:20:44'),
(355, 9, 77, 12, 1, '2026-06-03 12:20:44'),
(356, 9, 6, 12, 1, '2026-06-03 12:20:44'),
(357, 9, 134, 12, 1, '2026-06-03 12:20:44'),
(358, 9, 136, 12, 1, '2026-06-03 12:20:44'),
(359, 9, 128, 12, 1, '2026-06-03 12:20:44'),
(360, 9, 79, 12, 1, '2026-06-03 12:20:44'),
(361, 9, 94, 12, 1, '2026-06-03 12:20:44'),
(362, 9, 95, 12, 1, '2026-06-03 12:20:44'),
(363, 9, 133, 12, 1, '2026-06-03 12:20:44'),
(364, 9, 111, 12, 1, '2026-06-03 12:20:44'),
(365, 9, 131, 12, 1, '2026-06-03 12:20:44'),
(366, 9, 129, 12, 1, '2026-06-03 12:20:44'),
(367, 9, 122, 12, 1, '2026-06-03 12:20:44'),
(368, 9, 52, 12, 1, '2026-06-03 12:20:44'),
(369, 9, 90, 12, 1, '2026-06-03 12:20:44'),
(370, 9, 82, 12, 1, '2026-06-03 12:20:44'),
(371, 9, 37, 12, 1, '2026-06-03 12:20:45'),
(372, 9, 104, 12, 1, '2026-06-03 12:20:45'),
(373, 9, 21, 12, 1, '2026-06-03 12:20:45'),
(374, 9, 102, 12, 1, '2026-06-03 12:20:45'),
(375, 9, 115, 12, 1, '2026-06-03 12:20:45'),
(376, 9, 106, 12, 1, '2026-06-03 12:20:45'),
(377, 9, 14, 12, 1, '2026-06-03 12:20:45'),
(378, 9, 103, 12, 1, '2026-06-03 12:20:45'),
(379, 9, 32, 12, 1, '2026-06-03 12:20:45'),
(380, 9, 101, 12, 1, '2026-06-03 12:20:45'),
(381, 9, 96, 12, 1, '2026-06-03 12:20:45'),
(382, 9, 49, 12, 1, '2026-06-03 12:20:45'),
(383, 9, 9, 12, 1, '2026-06-03 12:20:45'),
(384, 9, 26, 12, 1, '2026-06-03 12:20:45'),
(385, 9, 100, 12, 1, '2026-06-03 12:20:45'),
(386, 9, 58, 12, 1, '2026-06-03 12:20:45'),
(387, 9, 119, 12, 1, '2026-06-03 12:20:45'),
(388, 9, 86, 12, 1, '2026-06-03 12:20:45'),
(389, 9, 44, 12, 1, '2026-06-03 12:20:45'),
(390, 9, 2, 12, 1, '2026-06-03 12:20:45'),
(391, 9, 125, 12, 1, '2026-06-03 12:20:45'),
(392, 9, 112, 12, 1, '2026-06-03 12:20:45'),
(393, 9, 60, 12, 1, '2026-06-03 12:20:46'),
(394, 9, 127, 12, 1, '2026-06-03 12:20:46'),
(395, 9, 113, 12, 1, '2026-06-03 12:20:46'),
(396, 9, 132, 12, 1, '2026-06-03 12:20:46'),
(397, 9, 135, 12, 1, '2026-06-03 12:20:46'),
(398, 9, 130, 12, 1, '2026-06-03 12:20:46'),
(399, 9, 53, 12, 1, '2026-06-03 12:20:46'),
(400, 9, 91, 12, 1, '2026-06-03 12:20:46'),
(401, 9, 83, 12, 1, '2026-06-03 12:20:46'),
(402, 9, 38, 12, 1, '2026-06-03 12:20:46'),
(403, 9, 22, 12, 1, '2026-06-03 12:20:46'),
(404, 9, 116, 12, 1, '2026-06-03 12:20:46'),
(405, 9, 107, 12, 1, '2026-06-03 12:20:46'),
(406, 9, 15, 12, 1, '2026-06-03 12:20:46'),
(407, 9, 33, 12, 1, '2026-06-03 12:20:46'),
(408, 9, 97, 12, 1, '2026-06-03 12:20:46'),
(409, 9, 66, 12, 1, '2026-06-03 12:20:46'),
(410, 9, 10, 12, 1, '2026-06-03 12:20:46'),
(411, 9, 27, 12, 1, '2026-06-03 12:20:46'),
(412, 9, 59, 12, 1, '2026-06-03 12:20:46'),
(413, 9, 120, 12, 1, '2026-06-03 12:20:46'),
(414, 9, 87, 12, 1, '2026-06-03 12:20:46'),
(415, 9, 45, 12, 1, '2026-06-03 12:20:46'),
(416, 9, 3, 12, 1, '2026-06-03 12:20:46'),
(417, 9, 126, 12, 1, '2026-06-03 12:20:46'),
(418, 12, 51, 13, 1, '2026-09-10 10:50:56'),
(419, 12, 36, 13, 1, '2026-09-10 10:50:56'),
(420, 12, 20, 13, 1, '2026-09-10 10:50:56'),
(421, 12, 114, 13, 1, '2026-09-10 10:50:56'),
(422, 12, 105, 13, 1, '2026-09-10 10:50:56'),
(423, 12, 13, 13, 1, '2026-09-10 10:50:56'),
(424, 12, 31, 13, 1, '2026-09-10 10:50:56'),
(425, 12, 48, 13, 1, '2026-09-10 10:50:56'),
(426, 12, 8, 13, 1, '2026-09-10 10:50:56'),
(427, 12, 25, 13, 1, '2026-09-10 10:50:56'),
(428, 12, 57, 13, 1, '2026-09-10 10:50:56'),
(429, 12, 118, 13, 1, '2026-09-10 10:50:56'),
(430, 12, 43, 13, 1, '2026-09-10 10:50:56'),
(431, 12, 1, 13, 1, '2026-09-10 10:50:56'),
(432, 12, 124, 13, 1, '2026-09-10 10:50:56'),
(433, 12, 81, 13, 1, '2026-09-10 10:50:56'),
(434, 12, 80, 13, 1, '2026-09-10 10:50:56'),
(435, 12, 54, 13, 1, '2026-09-10 10:50:57'),
(436, 12, 92, 13, 1, '2026-09-10 10:50:57'),
(437, 12, 84, 13, 1, '2026-09-10 10:50:57'),
(438, 12, 39, 13, 1, '2026-09-10 10:50:57'),
(439, 12, 23, 13, 1, '2026-09-10 10:50:57'),
(440, 12, 108, 13, 1, '2026-09-10 10:50:57'),
(441, 12, 16, 13, 1, '2026-09-10 10:50:57'),
(442, 12, 34, 13, 1, '2026-09-10 10:50:57'),
(443, 12, 98, 13, 1, '2026-09-10 10:50:57'),
(444, 12, 67, 13, 1, '2026-09-10 10:50:57'),
(445, 12, 11, 13, 1, '2026-09-10 10:50:57'),
(446, 12, 28, 13, 1, '2026-09-10 10:50:57'),
(447, 12, 73, 13, 1, '2026-09-10 10:50:57'),
(448, 12, 121, 13, 1, '2026-09-10 10:50:57'),
(449, 12, 88, 13, 1, '2026-09-10 10:50:57'),
(450, 12, 46, 13, 1, '2026-09-10 10:50:57'),
(451, 12, 4, 13, 1, '2026-09-10 10:50:57'),
(452, 12, 55, 13, 1, '2026-09-10 10:50:57'),
(453, 12, 93, 13, 1, '2026-09-10 10:50:57'),
(454, 12, 85, 13, 1, '2026-09-10 10:50:57'),
(455, 12, 40, 13, 1, '2026-09-10 10:50:57'),
(456, 12, 24, 13, 1, '2026-09-10 10:50:58'),
(457, 12, 109, 13, 1, '2026-09-10 10:50:58'),
(458, 12, 17, 13, 1, '2026-09-10 10:50:58'),
(459, 12, 35, 13, 1, '2026-09-10 10:50:58'),
(460, 12, 99, 13, 1, '2026-09-10 10:50:58'),
(461, 12, 68, 13, 1, '2026-09-10 10:50:58'),
(462, 12, 12, 13, 1, '2026-09-10 10:50:58'),
(463, 12, 29, 13, 1, '2026-09-10 10:50:58'),
(464, 12, 74, 13, 1, '2026-09-10 10:50:58'),
(465, 12, 89, 13, 1, '2026-09-10 10:50:58'),
(466, 12, 47, 13, 1, '2026-09-10 10:50:58'),
(467, 12, 5, 13, 1, '2026-09-10 10:50:58'),
(468, 12, 56, 13, 1, '2026-09-10 10:50:58'),
(469, 12, 42, 13, 1, '2026-09-10 10:50:58'),
(470, 12, 63, 13, 1, '2026-09-10 10:50:58'),
(471, 12, 117, 13, 1, '2026-09-10 10:50:58'),
(472, 12, 110, 13, 1, '2026-09-10 10:50:58'),
(473, 12, 19, 13, 1, '2026-09-10 10:50:58'),
(474, 12, 65, 13, 1, '2026-09-10 10:50:58'),
(475, 12, 50, 13, 1, '2026-09-10 10:50:58'),
(476, 12, 71, 13, 1, '2026-09-10 10:50:58'),
(477, 12, 30, 13, 1, '2026-09-10 10:50:58'),
(478, 12, 76, 13, 1, '2026-09-10 10:50:58'),
(479, 12, 123, 13, 1, '2026-09-10 10:50:58'),
(480, 12, 78, 13, 1, '2026-09-10 10:50:58'),
(481, 12, 7, 13, 1, '2026-09-10 10:50:58'),
(482, 12, 61, 13, 1, '2026-09-10 10:50:58'),
(483, 12, 41, 13, 1, '2026-09-10 10:50:58'),
(484, 12, 62, 13, 1, '2026-09-10 10:50:58'),
(485, 12, 18, 13, 1, '2026-09-10 10:50:58'),
(486, 12, 64, 13, 1, '2026-09-10 10:50:58'),
(487, 12, 69, 13, 1, '2026-09-10 10:50:59'),
(488, 12, 70, 13, 1, '2026-09-10 10:50:59'),
(489, 12, 72, 13, 1, '2026-09-10 10:50:59'),
(490, 12, 75, 13, 1, '2026-09-10 10:50:59'),
(491, 12, 77, 13, 1, '2026-09-10 10:50:59'),
(492, 12, 6, 13, 1, '2026-09-10 10:50:59'),
(493, 12, 134, 13, 1, '2026-09-10 10:50:59'),
(494, 12, 136, 13, 1, '2026-09-10 10:50:59'),
(495, 12, 128, 13, 1, '2026-09-10 10:50:59'),
(496, 12, 79, 13, 1, '2026-09-10 10:50:59'),
(497, 12, 94, 13, 1, '2026-09-10 10:50:59'),
(498, 12, 95, 13, 1, '2026-09-10 10:50:59'),
(499, 12, 133, 13, 1, '2026-09-10 10:50:59'),
(500, 12, 111, 13, 1, '2026-09-10 10:50:59'),
(501, 12, 131, 13, 1, '2026-09-10 10:50:59'),
(502, 12, 129, 13, 1, '2026-09-10 10:50:59'),
(503, 12, 122, 13, 1, '2026-09-10 10:50:59'),
(504, 12, 52, 13, 1, '2026-09-10 10:50:59'),
(505, 12, 90, 13, 1, '2026-09-10 10:50:59'),
(506, 12, 82, 13, 1, '2026-09-10 10:50:59'),
(507, 12, 37, 13, 1, '2026-09-10 10:50:59'),
(508, 12, 104, 13, 1, '2026-09-10 10:50:59'),
(509, 12, 21, 13, 1, '2026-09-10 10:50:59'),
(510, 12, 102, 13, 1, '2026-09-10 10:50:59'),
(511, 12, 115, 13, 1, '2026-09-10 10:50:59'),
(512, 12, 106, 13, 1, '2026-09-10 10:50:59'),
(513, 12, 14, 13, 1, '2026-09-10 10:51:00'),
(514, 12, 103, 13, 1, '2026-09-10 10:51:00'),
(515, 12, 32, 13, 1, '2026-09-10 10:51:00'),
(516, 12, 101, 13, 1, '2026-09-10 10:51:00'),
(517, 12, 96, 13, 1, '2026-09-10 10:51:00'),
(518, 12, 49, 13, 1, '2026-09-10 10:51:00'),
(519, 12, 9, 13, 1, '2026-09-10 10:51:00'),
(520, 12, 26, 13, 1, '2026-09-10 10:51:00'),
(521, 12, 100, 13, 1, '2026-09-10 10:51:00'),
(522, 12, 58, 13, 1, '2026-09-10 10:51:00'),
(523, 12, 119, 13, 1, '2026-09-10 10:51:00'),
(524, 12, 86, 13, 1, '2026-09-10 10:51:00'),
(525, 12, 44, 13, 1, '2026-09-10 10:51:00'),
(526, 12, 2, 13, 1, '2026-09-10 10:51:01'),
(527, 12, 125, 13, 1, '2026-09-10 10:51:01'),
(528, 12, 112, 13, 1, '2026-09-10 10:51:01'),
(529, 12, 60, 13, 1, '2026-09-10 10:51:01'),
(530, 12, 127, 13, 1, '2026-09-10 10:51:01'),
(531, 12, 113, 13, 1, '2026-09-10 10:51:01'),
(532, 12, 132, 13, 1, '2026-09-10 10:51:01'),
(533, 12, 135, 13, 1, '2026-09-10 10:51:01'),
(534, 12, 130, 13, 1, '2026-09-10 10:51:01'),
(535, 12, 53, 13, 1, '2026-09-10 10:51:01'),
(536, 12, 91, 13, 1, '2026-09-10 10:51:01'),
(537, 12, 83, 13, 1, '2026-09-10 10:51:01'),
(538, 12, 38, 13, 1, '2026-09-10 10:51:01'),
(539, 12, 22, 13, 1, '2026-09-10 10:51:01'),
(540, 12, 116, 13, 1, '2026-09-10 10:51:01'),
(541, 12, 107, 13, 1, '2026-09-10 10:51:01'),
(542, 12, 15, 13, 1, '2026-09-10 10:51:01'),
(543, 12, 33, 13, 1, '2026-09-10 10:51:01'),
(544, 12, 97, 13, 1, '2026-09-10 10:51:01'),
(545, 12, 66, 13, 1, '2026-09-10 10:51:01'),
(546, 12, 10, 13, 1, '2026-09-10 10:51:01'),
(547, 12, 27, 13, 1, '2026-09-10 10:51:01'),
(548, 12, 59, 13, 1, '2026-09-10 10:51:01'),
(549, 12, 120, 13, 1, '2026-09-10 10:51:02'),
(550, 12, 87, 13, 1, '2026-09-10 10:51:02'),
(551, 12, 45, 13, 1, '2026-09-10 10:51:02'),
(552, 12, 3, 13, 1, '2026-09-10 10:51:02'),
(553, 12, 126, 13, 1, '2026-09-10 10:51:02');

-- --------------------------------------------------------

--
-- Table structure for table `settlements`
--

CREATE TABLE `settlements` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `settlement_reference` varchar(50) NOT NULL,
  `payout_account_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `fee_amount` decimal(10,2) DEFAULT 0.00,
  `net_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `ledger_entries` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`ledger_entries`)),
  `mpesa_response` text DEFAULT NULL,
  `initiated_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL,
  `idempotency_key` varchar(100) DEFAULT NULL,
  `sync_status` enum('pending','synced','conflict') DEFAULT 'synced',
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `movement_type` enum('opening','purchase','sale','adjustment','transfer_in','transfer_out','return','correction') NOT NULL,
  `qty` decimal(18,4) NOT NULL,
  `previous_stock` decimal(18,4) NOT NULL,
  `new_stock` decimal(18,4) NOT NULL,
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `lot_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `idempotency_key`, `sync_status`, `tenant_id`, `product_id`, `location_id`, `movement_type`, `qty`, `previous_stock`, `new_stock`, `cost_per_unit`, `reference_type`, `reference_id`, `lot_id`, `notes`, `created_by`, `created_at`) VALUES
(1, NULL, 'synced', 1, 1, 2, 'purchase', 12.0000, 0.0000, 12.0000, 122.0000, 'manual', NULL, NULL, 'aaa', 1, '2025-10-07 14:41:37'),
(2, NULL, 'synced', 1, 2, 2, 'purchase', 5.0000, 0.0000, 5.0000, 233.0000, 'manual', NULL, NULL, 'dd', 1, '2025-10-07 14:42:53'),
(3, NULL, 'synced', 1, 1, 2, 'purchase', 2.0000, 12.0000, 14.0000, 112.0000, 'manual', NULL, NULL, 'ew', 1, '2025-10-07 15:45:51'),
(4, NULL, 'synced', 1, 2, 2, 'purchase', 5.0000, 0.0000, 0.0000, 5.0000, NULL, NULL, NULL, '', 1, '2025-10-07 17:36:03'),
(5, NULL, 'synced', 1, 1, 2, 'purchase', 12.0000, 0.0000, 0.0000, 12.0000, NULL, NULL, NULL, 'ss', 1, '2025-10-07 17:37:37'),
(6, NULL, 'synced', 1, 2, 2, 'purchase', 34.0000, 0.0000, 0.0000, 12.0000, NULL, NULL, NULL, 's', 1, '2025-10-07 17:40:01'),
(7, NULL, 'synced', 1, 2, 2, 'purchase', 50.0000, 44.0000, 94.0000, 0.0000, NULL, NULL, NULL, 'x', 1, '2025-10-07 17:48:53'),
(8, NULL, 'synced', 1, 1, 2, 'purchase', 13.0000, 26.0000, 26.0000, 135.0000, NULL, NULL, NULL, '', 1, '2025-10-07 18:01:22'),
(9, NULL, 'synced', 1, 2, 2, 'purchase', 34.0000, 0.0000, 0.0000, 12.0000, NULL, NULL, NULL, 's', 1, '2025-10-07 18:36:57'),
(10, NULL, 'synced', 1, 7, 4, 'opening', 15.0000, 0.0000, 15.0000, 0.0000, NULL, NULL, NULL, '', 1, '2025-10-10 19:31:27'),
(11, NULL, 'synced', 1, 7, 4, 'opening', 15.0000, 0.0000, 15.0000, 0.0000, NULL, NULL, NULL, '', 1, '2025-10-10 19:36:55'),
(12, NULL, 'synced', 1, 7, 4, 'opening', 15.0000, 0.0000, 15.0000, 0.0000, NULL, NULL, NULL, '', 1, '2025-10-10 19:46:31'),
(13, NULL, 'synced', 1, 7, 4, 'opening', 15.0000, 0.0000, 15.0000, 0.0000, NULL, NULL, NULL, '', 1, '2025-10-10 19:48:00'),
(14, NULL, 'synced', 1, 7, 5, 'opening', 20.0000, 0.0000, 20.0000, 1800.0000, NULL, NULL, NULL, '', 1, '2025-10-10 19:52:27'),
(15, NULL, 'synced', 1, 8, 1, 'purchase', 80.0000, 0.0000, 80.0000, 25.0000, NULL, NULL, NULL, '', 1, '2025-10-10 20:10:44'),
(16, NULL, 'synced', 1, 8, 1, 'purchase', 20.0000, 80.0000, 100.0000, 100.0000, NULL, NULL, NULL, '', 1, '2025-10-10 20:12:03'),
(17, NULL, 'synced', 1, 1, 1, 'purchase', 100.0000, 0.0000, 100.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-01-07 20:38:53'),
(18, NULL, 'synced', 1, 1, 4, 'purchase', 100.0000, 0.0000, 100.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-01-07 20:41:55'),
(19, NULL, 'synced', 1, 1, 4, 'purchase', 10.0000, 100.0000, 110.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-05-31 10:15:28'),
(20, NULL, 'synced', 1, 1, 2, 'purchase', 20.0000, -1.0000, 19.0000, 0.0000, NULL, NULL, NULL, '', 1, '2026-05-31 10:18:12'),
(21, NULL, 'synced', 13, 22, 30, 'purchase', 10.0000, 0.0000, 10.0000, 20000.0000, 'pending_movement', 42, NULL, '', 20, '2026-09-11 16:08:49'),
(22, NULL, 'synced', 13, 23, 30, 'opening', 20.0000, 0.0000, 20.0000, 30000.0000, 'pending_movement', 43, NULL, '', 20, '2026-09-11 16:41:09'),
(23, NULL, 'synced', 13, 23, 30, 'purchase', 38.0000, 20.0000, 58.0000, 30000.0000, 'pending_movement', 44, NULL, '', 20, '2026-09-11 16:58:11'),
(24, NULL, 'synced', 13, 22, 30, 'transfer_out', 6.0000, 10.0000, 4.0000, 20000.0000, 'stock_transfer', 1, NULL, 'Transfer out to 14 (TRF-20260911-5491)', 20, '2026-09-11 17:26:59'),
(25, NULL, 'synced', 13, 22, 14, 'transfer_in', 6.0000, 0.0000, 6.0000, 20000.0000, 'stock_transfer', 1, NULL, 'Transfer in (TRF-20260911-5491)', 20, '2026-09-11 17:44:58'),
(26, NULL, 'synced', 13, 22, 14, 'transfer_out', 4.0000, 6.0000, 2.0000, 20000.0000, 'stock_transfer', 2, NULL, 'Transfer out to 30 (TRF-20260911-8538)', 20, '2026-09-11 17:53:17'),
(27, NULL, 'synced', 13, 22, 14, 'correction', 4.0000, 2.0000, 6.0000, 20000.0000, 'transfer_reject', 2, NULL, 'Rejected transfer (TRF-20260911-8538): Wrong product shipped', 20, '2026-09-11 17:58:45'),
(28, NULL, 'synced', 13, 22, 14, 'transfer_out', 4.0000, 6.0000, 2.0000, 20000.0000, 'stock_transfer', 3, NULL, 'Transfer out to 30 (TRF-20260911-2819)', 20, '2026-09-11 17:59:17'),
(29, NULL, 'synced', 13, 22, 30, 'transfer_in', 4.0000, 4.0000, 8.0000, 20000.0000, 'stock_transfer', 3, NULL, 'Transfer in (TRF-20260911-2819)', 20, '2026-09-11 17:59:33'),
(30, NULL, 'synced', 13, 22, 30, 'transfer_out', 3.0000, 8.0000, 5.0000, 20000.0000, 'stock_transfer', 4, NULL, 'Transfer out to 14 (TRF-20260911-3957)', 20, '2026-09-11 18:00:22'),
(31, NULL, 'synced', 13, 22, 30, 'correction', 3.0000, 5.0000, 8.0000, 20000.0000, 'transfer_reject', 4, NULL, 'Rejected transfer (TRF-20260911-3957): Wrong product shipped', 20, '2026-09-11 18:00:36'),
(32, NULL, 'synced', 13, 22, 14, 'sale', 1.0000, 2.0000, 1.0000, NULL, 'order', 1, NULL, 'Sale via cash (Order ORD-6AA523CC228BD)', 20, '2026-09-12 10:05:08'),
(33, NULL, 'synced', 13, 23, 30, 'transfer_out', 20.0000, 58.0000, 38.0000, 30000.0000, 'stock_transfer', 5, NULL, 'Transfer out to 14 (TRF-20260912-3563)', 20, '2026-09-12 10:25:12'),
(34, NULL, 'synced', 13, 23, 14, 'transfer_in', 20.0000, 0.0000, 20.0000, 30000.0000, 'stock_transfer', 5, NULL, 'Transfer in (TRF-20260912-3563)', 20, '2026-09-12 10:25:56'),
(35, NULL, 'synced', 13, 23, 14, 'sale', 1.0000, 20.0000, 19.0000, NULL, 'order', 2, NULL, 'Sale via M-Pesa manual (KDGH64VGS4)', 20, '2026-09-12 10:27:17'),
(36, NULL, 'synced', 13, 23, 14, 'sale', 1.0000, 19.0000, 18.0000, NULL, 'order', 3, NULL, 'Sale via M-Pesa manual (KDGH64VGS6)', 20, '2026-09-12 10:38:10'),
(37, NULL, 'synced', 13, 23, 14, 'sale', 1.0000, 18.0000, 17.0000, NULL, 'order', 4, NULL, 'Sale via M-Pesa manual (GBDT5446HS)', 20, '2026-09-12 10:44:13');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transfers`
--

CREATE TABLE `stock_transfers` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `transfer_no` varchar(50) NOT NULL,
  `from_location_id` int(11) NOT NULL,
  `to_location_id` int(11) NOT NULL,
  `status` enum('draft','requested','approved','shipped','received','cancelled','rejected') DEFAULT 'requested',
  `requested_by` int(11) NOT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `shipped_by` int(11) DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `requested_at` datetime DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `shipped_at` datetime DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_transfers`
--

INSERT INTO `stock_transfers` (`id`, `tenant_id`, `transfer_no`, `from_location_id`, `to_location_id`, `status`, `requested_by`, `approved_by`, `shipped_by`, `received_by`, `requested_at`, `approved_at`, `shipped_at`, `received_at`, `notes`, `reference`, `created_at`, `updated_at`) VALUES
(1, 13, 'TRF-20260911-5491', 30, 14, 'received', 20, NULL, NULL, 20, '2026-09-11 20:26:58', NULL, NULL, '2026-09-11 20:44:58', 'More stock incoming', NULL, '2026-09-11 20:26:58', '2026-09-11 20:44:58'),
(2, 13, 'TRF-20260911-8538', 14, 30, 'rejected', 20, NULL, NULL, 20, '2026-09-11 20:53:17', NULL, NULL, '2026-09-11 20:58:45', '\n[REJECTED] Wrong product shipped', NULL, '2026-09-11 20:53:17', '2026-09-11 20:58:45'),
(3, 13, 'TRF-20260911-2819', 14, 30, 'received', 20, NULL, NULL, 20, '2026-09-11 20:59:16', NULL, NULL, '2026-09-11 20:59:33', NULL, NULL, '2026-09-11 20:59:16', '2026-09-11 20:59:33'),
(4, 13, 'TRF-20260911-3957', 30, 14, 'rejected', 20, NULL, NULL, 20, '2026-09-11 21:00:22', NULL, NULL, '2026-09-11 21:00:36', '\n[REJECTED] Wrong product shipped', NULL, '2026-09-11 21:00:22', '2026-09-11 21:00:36'),
(5, 13, 'TRF-20260912-3563', 30, 14, 'received', 20, NULL, NULL, 20, '2026-09-12 13:25:12', NULL, NULL, '2026-09-12 13:25:56', NULL, NULL, '2026-09-12 13:25:12', '2026-09-12 13:25:56');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transfer_items`
--

CREATE TABLE `stock_transfer_items` (
  `id` int(11) NOT NULL,
  `transfer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty_requested` decimal(18,4) NOT NULL,
  `qty_shipped` decimal(18,4) DEFAULT 0.0000,
  `qty_received` decimal(18,4) DEFAULT 0.0000,
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_transfer_items`
--

INSERT INTO `stock_transfer_items` (`id`, `transfer_id`, `product_id`, `qty_requested`, `qty_shipped`, `qty_received`, `cost_per_unit`, `notes`, `created_at`) VALUES
(1, 1, 22, 6.0000, 6.0000, 6.0000, 20000.0000, NULL, '2026-09-11 20:26:59'),
(2, 2, 22, 4.0000, 4.0000, 0.0000, 20000.0000, NULL, '2026-09-11 20:53:17'),
(3, 3, 22, 4.0000, 4.0000, 4.0000, 20000.0000, NULL, '2026-09-11 20:59:17'),
(4, 4, 22, 3.0000, 3.0000, 0.0000, 20000.0000, NULL, '2026-09-11 21:00:22'),
(5, 5, 23, 20.0000, 20.0000, 20.0000, 30000.0000, NULL, '2026-09-12 13:25:12');

-- --------------------------------------------------------

--
-- Table structure for table `subcategories`
--

CREATE TABLE `subcategories` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subcategories`
--

INSERT INTO `subcategories` (`id`, `tenant_id`, `category_id`, `name`, `description`, `status`, `created_at`) VALUES
(2, 1, 1, 'Budget Phones', '', 1, '2025-09-28 13:33:33'),
(3, 1, 1, 'Ex-UK', 'c', 1, '2025-09-28 13:34:38'),
(4, 1, 4, 'Salad Cooking Oil', '', 1, '2025-10-10 19:21:23'),
(5, 13, 12, 'Ex-UK', '', 1, '2026-09-10 18:10:48');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `trial_end` date DEFAULT NULL,
  `next_billing_date` date DEFAULT NULL,
  `stripe_sub_id` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `tenant_id`, `plan_id`, `status`, `start_date`, `end_date`, `trial_end`, `next_billing_date`, `stripe_sub_id`, `created_at`) VALUES
(2, 1, 1, 'active', '2025-09-18', NULL, NULL, NULL, NULL, '2025-09-19 00:42:03'),
(3, 10, 1, 'active', '2026-02-10', NULL, NULL, NULL, NULL, '2026-02-10 22:09:22'),
(5, 12, 1, 'active', '2026-06-03', NULL, NULL, NULL, NULL, '2026-06-03 15:20:58'),
(6, 13, 1, 'active', '2026-09-10', NULL, NULL, NULL, NULL, '2026-09-10 13:51:11');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `tenant_id`, `name`, `email`, `phone`, `address`, `city`, `country`, `status`, `created_at`) VALUES
(2, 1, 'canon', 'mosecanon46@gmail.com', '0741575274', 'Nairobi', 'Nairobi', 'Kenya', 1, '2025-11-23 10:46:13'),
(3, 1, 'Brucent', 'brucent50@gmail.com', '0708470602', 'Nairobi', 'Nairobi', 'Kenya', 1, '2025-11-23 10:47:35');

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

CREATE TABLE `tenants` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `currency` varchar(10) DEFAULT 'KES',
  `default_tax_rate` decimal(6,2) DEFAULT 0.00,
  `receipt_prefix` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `activated_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `payment_mode` enum('managed','recorded') DEFAULT 'managed',
  `settlement_profile` enum('instant','near_instant','t_plus_1','t_plus_7','disabled') DEFAULT 'near_instant',
  `vpay_managed` tinyint(1) DEFAULT 1,
  `max_instant_settlement` decimal(10,2) DEFAULT 50000.00,
  `daraja_consumer_key` varchar(255) DEFAULT NULL,
  `daraja_consumer_secret` varchar(255) DEFAULT NULL,
  `daraja_shortcode` varchar(20) DEFAULT NULL,
  `daraja_passkey` varchar(255) DEFAULT NULL,
  `is_daraja_live` tinyint(1) DEFAULT 0,
  `daraja_tested` tinyint(1) DEFAULT 0,
  `mpesa_consumer_key` varchar(255) DEFAULT NULL,
  `mpesa_consumer_secret` varchar(255) DEFAULT NULL,
  `mpesa_shortcode` varchar(20) DEFAULT NULL,
  `mpesa_passkey` varchar(255) DEFAULT NULL,
  `mpesa_environment` enum('sandbox','production') DEFAULT 'sandbox',
  `mpesa_tested` tinyint(1) DEFAULT 0,
  `mpesa_callback_url` varchar(500) DEFAULT NULL,
  `mpesa_enabled` tinyint(1) DEFAULT 0,
  `mpesa_payment_type` enum('paybill','buygoods') DEFAULT 'paybill',
  `mpesa_till_number` varchar(20) DEFAULT NULL,
  `onboarding_source` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `name`, `slug`, `industry`, `phone`, `email`, `address`, `country`, `currency`, `default_tax_rate`, `receipt_prefix`, `status`, `activated_at`, `created_at`, `payment_mode`, `settlement_profile`, `vpay_managed`, `max_instant_settlement`, `daraja_consumer_key`, `daraja_consumer_secret`, `daraja_shortcode`, `daraja_passkey`, `is_daraja_live`, `daraja_tested`, `mpesa_consumer_key`, `mpesa_consumer_secret`, `mpesa_shortcode`, `mpesa_passkey`, `mpesa_environment`, `mpesa_tested`, `mpesa_callback_url`, `mpesa_enabled`, `mpesa_payment_type`, `mpesa_till_number`, `onboarding_source`) VALUES
(1, 'Veen Africa', 'veen-africa', '1', '0741575274', 'canoncode46@gmail.com', 'Nairobi', 'Kenya', 'KES', 0.00, 'VN', 'active', '2025-09-19 00:42:03', '2025-09-19 00:41:40', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, 'NAhhoCoTxWJgJ0ZEycM7Bpu3Dxse3cJmPAs8tiJEUC7p2K1K', 'pJ91zILW48JVitUEGmBBp6TlgclseH5GpT3aANa5qNSgE6mWbyiYDPG7HeKRvUal', '7678929', '37efaf772d3a085580abb7e988dc481eb98bb9d4bc6596ff7a394e0062b6b6a6', 'production', 1, 'https://vpos.veen.africa/mpesa-callback.php', 1, 'buygoods', '6894228', NULL),
(2, 'Flosphy', 'flosphy', 'other', '0741575274', 'ss@gmail.com', 'Nairobi', 'Kenya', 'KES', 0.00, '', 'pending', NULL, '2026-01-26 18:16:59', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(5, 'Veen Group', 'veen-group', 'other', '0741575274', 'canoncode98@gmail.com', 'ws', 'ke', 'usd', 0.00, NULL, 'pending', NULL, '2026-02-10 21:39:50', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(6, 'Veen Group', 'veen-group-1', 'other', '0741575274', 'canoncode54@gmail.com', 'hg', 'ke', 'usd', 0.00, NULL, 'pending', NULL, '2026-02-10 21:41:49', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(7, 'Veen Group', 'veen-group-2', 'other', '0741575274', 'canoncode4@gmail.com', 'klk', 'ke', 'usd', 0.00, NULL, 'pending', NULL, '2026-02-10 21:45:58', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(8, 'Veen Group', 'veen-group-3', 'other', '0741575274', 'canoncode5@gmail.com', 'klk', 'ke', 'usd', 16.00, '', 'pending', NULL, '2026-02-10 21:52:34', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(9, 'Veen Group', 'veen-group-4', 'other', '0741575274', 'canoncode59@gmail.com', 'ssa', 'ke', 'usd', 16.00, 'VN', 'pending', NULL, '2026-02-10 22:02:20', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(10, 'Veen Group', 'veen-group-5', 'other', '0741575274', 'canoncode41@gmail.com', 'd', 'ke', 'usd', 16.00, '', 'active', '2026-02-10 22:09:23', '2026-02-10 22:08:57', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(12, 'Veen Group', 'veen-group-6', 'technology', '+254 713 985 393', 'info@veen.africa', 'Nairobi, Kenya', 'ke', 'kes', NULL, 'VN', 'active', '2026-06-03 15:20:58', '2026-06-03 15:20:25', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL),
(13, 'Veen Group', 'veen-group-7', 'technology', '+254 713 985 393', 'sales@veen.africa', 'Nairobi', 'ke', 'kes', NULL, 'VN', 'active', '2026-09-10 13:51:11', '2026-09-10 13:47:05', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tenant_payout_accounts`
--

CREATE TABLE `tenant_payout_accounts` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `payout_type` enum('mpesa_till','mpesa_paybill','mpesa_phone','bank_account') NOT NULL,
  `account_name` varchar(255) DEFAULT NULL,
  `account_number` varchar(100) DEFAULT NULL,
  `bank_code` varchar(50) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `location_id` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'admin',
  `status` int(11) NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `password_changed_at` datetime DEFAULT NULL,
  `password_reset_token` varchar(100) DEFAULT NULL,
  `password_reset_expires` datetime DEFAULT NULL,
  `login_attempts` int(11) DEFAULT 0,
  `account_locked_until` datetime DEFAULT NULL,
  `two_factor_enabled` tinyint(1) DEFAULT 0,
  `two_factor_secret` varchar(255) DEFAULT NULL,
  `session_token` varchar(100) DEFAULT NULL,
  `last_activity` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `is_email_verified` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `tenant_id`, `location_id`, `name`, `email`, `password`, `phone`, `profile_image`, `role`, `status`, `last_login_at`, `created_at`, `password_changed_at`, `password_reset_token`, `password_reset_expires`, `login_attempts`, `account_locked_until`, `two_factor_enabled`, `two_factor_secret`, `session_token`, `last_activity`, `updated_at`, `deleted_at`, `is_email_verified`) VALUES
(1, 1, 2, 'Canon', 'mosecanon46@gmail.com', '$2y$10$dcQlvvhtOnHehdyaLBMiEeMLXCUhHDojHGC8aKESQo5YO7xwS63yS', '0741575274', 'uploads/profiles/user_1_1764017466.png', '6', 1, '2026-09-15 11:55:49', '2025-09-19 00:41:51', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-15 11:55:49', NULL, 1),
(2, 1, NULL, 'Brucent', 'brucent50@gmail.com', '$2y$10$/8tvqMSOdXuEafhEnZK5ZO0m9sBzFbKkgQ0n.kQ4znWmlvEXNfskC', '0708470602', NULL, '2', 1, '2026-01-23 17:24:11', '2025-09-26 00:49:33', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-09 10:13:44', NULL, 1),
(13, 1, NULL, 'canon', 'mosecanon98@gmail.com', '$2y$10$F2AGbMHSY0zadzRpdO3oXuctftVSbFUe.4rSUL5MdHyBn1mJ3KK8m', '0741575274', NULL, '2', 0, '2026-06-03 14:43:34', '2025-09-27 00:23:23', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-09 10:13:44', NULL, 1),
(19, 12, NULL, 'Canon', 'info@veen.africa', '$2y$10$fRdJxPaa/CHa5Qkv3XlCauIsQrCe04HIiEJIdLE.ebtBKte68Ig7W', NULL, NULL, '9', 0, '2026-06-03 15:21:11', '2026-06-03 15:20:46', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-09 10:13:44', NULL, 1),
(20, 13, NULL, 'Canon', 'sales@veen.africa', '$2y$10$r0Ye3o3s0g55SozSsJXaTO1xmBMhcCpyqb2FMdSl83NGmjn0N0wWm', NULL, NULL, '12', 0, '2026-09-15 11:56:21', '2026-09-10 13:51:02', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-15 11:56:21', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `user_id` int(11) NOT NULL,
  `last_branch_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` datetime DEFAULT current_timestamp(),
  `last_activity` datetime DEFAULT current_timestamp(),
  `logout_time` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `session_data` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vpay_config`
--

CREATE TABLE `vpay_config` (
  `id` int(11) NOT NULL,
  `config_key` varchar(100) NOT NULL,
  `config_value` text DEFAULT NULL,
  `config_type` enum('string','integer','boolean','json','encrypted') DEFAULT 'string',
  `category` varchar(50) DEFAULT 'general',
  `is_public` tinyint(1) DEFAULT 0,
  `tenant_id` int(11) DEFAULT NULL COMMENT 'NULL for global config, specific tenant_id for tenant-specific',
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vpay_config`
--

INSERT INTO `vpay_config` (`id`, `config_key`, `config_value`, `config_type`, `category`, `is_public`, `tenant_id`, `description`, `created_at`, `updated_at`) VALUES
(1, 'daraja_consumer_key', 'Kv9BFGVTGr592rPT7L4CfGiLhgqata9ctMXRf8hQRtK4GCQo', 'encrypted', 'daraja', 0, NULL, 'M-Pesa Daraja API Consumer Key', '2025-12-18 22:32:13', '2025-12-18 23:47:40'),
(2, 'daraja_consumer_secret', 'vrGMI9VHAk4zBWpoY1xMlxJK3YGezfDe7yzT6lpKAEwKopzUDFzo0dzwfHzh6Bht', 'encrypted', 'daraja', 0, NULL, 'M-Pesa Daraja API Consumer Secret', '2025-12-18 22:32:13', '2025-12-18 23:47:52'),
(3, 'daraja_shortcode', '174379', 'string', 'daraja', 0, NULL, 'M-Pesa Business Shortcode', '2025-12-18 22:32:13', '2025-12-18 23:48:15'),
(4, 'daraja_passkey', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919', 'encrypted', 'daraja', 0, NULL, 'M-Pesa Daraja Passkey', '2025-12-18 22:32:13', '2025-12-18 23:48:22'),
(5, 'daraja_environment', 'sandbox', 'string', 'daraja', 0, NULL, 'Environment: sandbox or production', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(6, 'daraja_callback_url', 'https://test.veen.africa/daraja/callback.php', 'string', 'daraja', 0, NULL, 'Daraja Callback URL', '2025-12-18 22:32:13', '2025-12-18 23:48:35'),
(7, 'vpay_version', '1.0.0', 'string', 'system', 1, NULL, 'VPAY System Version', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(8, 'vpay_minimum_app_version', '1.0.0', 'string', 'system', 1, NULL, 'Minimum App Version Required', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(9, 'vpay_maintenance_mode', '0', 'boolean', 'system', 1, NULL, 'System Maintenance Mode', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(10, 'vpay_default_currency', 'KES', 'string', 'system', 1, NULL, 'Default Currency', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(11, 'settlement_instant_limit', '50000', 'integer', 'settlement', 0, NULL, 'Maximum amount for instant settlement', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(12, 'settlement_near_instant_delay', '5', 'integer', 'settlement', 0, NULL, 'Delay in minutes for near-instant settlement', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(13, 'settlement_processing_fee_percent', '1.5', 'string', 'settlement', 0, NULL, 'Settlement processing fee percentage', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(14, 'settlement_minimum_amount', '100', 'integer', 'settlement', 0, NULL, 'Minimum settlement amount', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(15, 'encryption_key', 'buCJC5opavVfbbGADUDTHUifBQS0JGEuPOE0PJotWWB42n2MiswvPZX73pgHnbbIJa8F/zrnjD9EK2xJRPbIjHmMYJ5E/v44LmRi21+Lx5H/8JTjQLJ31lIAbe4=', 'encrypted', 'security', 0, NULL, 'Encryption key for sensitive data', '2025-12-18 22:32:13', '2025-12-18 23:53:08'),
(16, 'api_rate_limit', '100', 'integer', 'security', 0, NULL, 'API requests per minute per IP', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(17, 'session_timeout', '30', 'integer', 'security', 0, NULL, 'Session timeout in minutes', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(18, 'notification_webhook_url', '', 'string', 'notifications', 0, NULL, 'Webhook URL for payment notifications', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(19, 'notification_email_from', 'noreply@vpay.veen.africa', 'string', 'notifications', 0, NULL, 'Default email sender', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(20, 'notification_sms_enabled', '0', 'boolean', 'notifications', 0, NULL, 'Enable SMS notifications', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(21, 'queue_max_attempts', '3', 'integer', 'queue', 0, NULL, 'Maximum job retry attempts', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(22, 'queue_retry_delay', '60', 'integer', 'queue', 0, NULL, 'Retry delay in seconds', '2025-12-18 22:32:13', '2025-12-18 22:32:13'),
(23, 'queue_max_jobs_per_run', '1000', 'integer', 'queue', 0, NULL, 'Maximum jobs per worker run', '2025-12-18 22:32:13', '2025-12-18 22:32:13');

-- --------------------------------------------------------

--
-- Table structure for table `vpay_ledger`
--

CREATE TABLE `vpay_ledger` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `ledger_reference` varchar(50) NOT NULL,
  `intent_reference` varchar(50) NOT NULL,
  `entry_type` enum('customer_debit','merchant_credit_pending','merchant_credit_settled','settlement_failure','reversal','cash_payment','external_recorded') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'KES',
  `status` enum('pending','completed','failed','reversed') DEFAULT 'pending',
  `payment_reference` varchar(100) DEFAULT NULL,
  `settlement_reference` varchar(100) DEFAULT NULL,
  `mpesa_receipt` varchar(50) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vpay_ledger`
--

INSERT INTO `vpay_ledger` (`id`, `tenant_id`, `ledger_reference`, `intent_reference`, `entry_type`, `amount`, `currency`, `status`, `payment_reference`, `settlement_reference`, `mpesa_receipt`, `metadata`, `created_at`, `completed_at`) VALUES
(1, 1, 'LED_20251218_bd14eb2691ad', 'INT_1766085334_f5ea5d24', 'customer_debit', 3480.00, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-18 22:15:34', NULL),
(2, 1, 'LED_20251218_e1c1b5baa8f6', 'INT_1766085465_0dc6c397', 'customer_debit', 3480.00, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-18 22:17:45', NULL),
(3, 1, 'LED_20251218_ec530fcf0c10', 'INT_1766085521_c95c1acd', 'customer_debit', 3480.00, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-18 22:18:41', NULL),
(4, 1, 'LED_20251218_4aa73b595806', 'INT_1766085534_1fd47d39', 'customer_debit', 3480.00, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-18 22:18:54', NULL),
(5, 1, 'LED_20251218_86b90252dce8', 'INT_1766091641_8cfd2157', 'customer_debit', 3480.00, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-19 00:00:41', NULL),
(6, 1, 'LED_20251219_1c9029aedb55', 'INT_1766128437_a4e25311', 'customer_debit', 5800.00, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-19 10:13:57', NULL),
(7, 1, 'LED_20251219_2db7f5256bd7', 'INT_1766128514_cc575f1f', 'customer_debit', 1.16, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-19 10:15:14', NULL),
(8, 1, 'LED_20251219_7f19b200521f', 'INT_1766128630_25f9a3f1', 'cash_payment', 1.16, 'KES', 'pending', NULL, NULL, NULL, NULL, '2025-12-19 10:17:10', NULL),
(9, 1, 'LED_20260105_2c0def6bb9f6', 'INT_1767638697_6fc44bd4', 'customer_debit', 3480.00, 'KES', 'pending', NULL, NULL, NULL, NULL, '2026-01-05 21:44:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `warehouses`
--

CREATE TABLE `warehouses` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `contact_person` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `phone_work` varchar(50) DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `country` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=Active, 0=Inactive',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `warehouses`
--

INSERT INTO `warehouses` (`id`, `tenant_id`, `branch_id`, `name`, `contact_person`, `email`, `phone`, `phone_work`, `address`, `city`, `state`, `country`, `postal_code`, `status`, `created_at`, `updated_at`) VALUES
(7, 1, 3, 'Veen Luthuli Warehouse', '13', 'canoncode46@gmail.com', '0741575274', '0709875564', 'Nairobi', 'Nairobi', 'Kenya', 'Kenya', '432', 1, '2025-09-27 21:41:53', '2025-09-27 21:41:53');

-- --------------------------------------------------------

--
-- Table structure for table `warehouse_branch_links`
--

CREATE TABLE `warehouse_branch_links` (
  `id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `warehouse_branch_links`
--

INSERT INTO `warehouse_branch_links` (`id`, `warehouse_id`, `branch_id`) VALUES
(1, 2, 3),
(2, 2, 4),
(3, 2, 5);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `action_logs`
--
ALTER TABLE `action_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action_type` (`action_type`),
  ADD KEY `target_table` (`target_table`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_branches_tenant_id` (`tenant_id`),
  ADD KEY `idx_branches_name` (`name`),
  ADD KEY `idx_branches_email` (`email`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tenant_brand_unique` (`tenant_id`,`name`),
  ADD UNIQUE KEY `tenant_slug_unique` (`tenant_id`,`slug`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_tenant_name` (`tenant_id`,`name`),
  ADD UNIQUE KEY `uniq_tenant_slug` (`tenant_id`,`slug`),
  ADD KEY `idx_tenant_status` (`tenant_id`,`status`),
  ADD KEY `idx_categories_tenant` (`tenant_id`),
  ADD KEY `idx_categories_search` (`name`,`slug`),
  ADD KEY `idx_categories_status` (`status`),
  ADD KEY `idx_categories_created` (`created_at`),
  ADD KEY `idx_categories_filter` (`tenant_id`,`status`,`created_at`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_customer_code` (`tenant_id`,`customer_code`),
  ADD KEY `idx_tenant` (`tenant_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_phone` (`phone`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_customer_type` (`customer_type`),
  ADD KEY `idx_name` (`first_name`,`last_name`),
  ADD KEY `idx_business_name` (`business_name`);

--
-- Indexes for table `deletion_logs`
--
ALTER TABLE `deletion_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_entity_type` (`entity_type`),
  ADD KEY `idx_entity_id` (`entity_id`);

--
-- Indexes for table `industries`
--
ALTER TABLE `industries`
  ADD PRIMARY KEY (`industry_id`),
  ADD UNIQUE KEY `industry_name` (`industry_name`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_invoice_number` (`tenant_id`,`invoice_number`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_tenant` (`tenant_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `idx_invoice_date` (`invoice_date`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_deleted_at` (`deleted_at`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice` (`invoice_id`);

--
-- Indexes for table `job_queue`
--
ALTER TABLE `job_queue`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_type` (`status`,`job_type`),
  ADD KEY `idx_delay_tenant` (`delay_until`,`tenant_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_tenant_type` (`tenant_id`,`type`),
  ADD KEY `idx_locations_tenant_status` (`tenant_id`,`status`);

--
-- Indexes for table `location_bins`
--
ALTER TABLE `location_bins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_time` (`email`,`attempt_time`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempt_time`),
  ADD KEY `idx_tenant_success` (`tenant_id`,`success`,`attempt_time`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `mpesa_transactions`
--
ALTER TABLE `mpesa_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_order` (`tenant_id`,`order_no`),
  ADD KEY `idx_checkout_id` (`checkout_request_id`),
  ADD KEY `idx_mpesa_receipt` (`mpesa_receipt`),
  ADD KEY `idx_status_created` (`status`,`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_orders_tenant_status` (`tenant_id`,`status`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order_id` (`order_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_order` (`tenant_id`,`order_no`),
  ADD KEY `idx_is_refund` (`is_refund`),
  ADD KEY `idx_original_payment_id` (`original_payment_id`),
  ADD KEY `idx_refund_id` (`refund_id`),
  ADD KEY `idx_refund_status` (`refund_status`),
  ADD KEY `idx_payments_tenant_status` (`tenant_id`,`payment_status`),
  ADD KEY `idx_intent_ref` (`intent_reference`),
  ADD KEY `idx_ledger_ref` (`ledger_reference`),
  ADD KEY `idx_payments_processed_by` (`tenant_id`,`processed_by`,`created_at`);

--
-- Indexes for table `payment_intents`
--
ALTER TABLE `payment_intents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `intent_reference` (`intent_reference`),
  ADD KEY `idx_tenant_intent` (`tenant_id`,`intent_reference`),
  ADD KEY `idx_status_expires` (`status`,`expires_at`),
  ADD KEY `idx_order_tenant` (`order_no`,`tenant_id`);

--
-- Indexes for table `pending_stock_movements`
--
ALTER TABLE `pending_stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_tenant_idempotency` (`tenant_id`,`idempotency_key`),
  ADD UNIQUE KEY `request_id` (`request_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `pricing_tiers`
--
ALTER TABLE `pricing_tiers`
  ADD PRIMARY KEY (`tier_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_tenant_sku` (`tenant_id`,`sku`),
  ADD KEY `idx_tenant_category` (`tenant_id`,`category_id`),
  ADD KEY `idx_products_tenant_status` (`tenant_id`,`status`);

--
-- Indexes for table `product_branch_stocks`
--
ALTER TABLE `product_branch_stocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `prod_loc` (`product_id`,`location_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id_idx` (`product_id`);

--
-- Indexes for table `product_prices`
--
ALTER TABLE `product_prices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `prod_loc_price` (`product_id`,`location_id`);

--
-- Indexes for table `product_stocks`
--
ALTER TABLE `product_stocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_id` (`product_id`,`location_id`),
  ADD UNIQUE KEY `ux_tenant_product_location` (`tenant_id`,`product_id`,`location_id`),
  ADD KEY `idx_tenant_product_location` (`tenant_id`,`product_id`,`location_id`),
  ADD KEY `idx_tenant_location_product` (`tenant_id`,`location_id`,`product_id`),
  ADD KEY `idx_updated` (`last_updated`),
  ADD KEY `idx_stock` (`current_stock`),
  ADD KEY `idx_tenant` (`tenant_id`),
  ADD KEY `idx_version` (`version`),
  ADD KEY `idx_idempotency` (`idempotency_key`),
  ADD KEY `idx_product_stocks_tenant` (`tenant_id`),
  ADD KEY `idx_product_stocks_updated_by` (`updated_by`),
  ADD KEY `idx_product_stocks_last_updated` (`last_updated`),
  ADD KEY `idx_tenant_stock_alert` (`tenant_id`,`current_stock`,`reorder_level`),
  ADD KEY `idx_tenant_location` (`tenant_id`,`location_id`),
  ADD KEY `idx_tenant_product` (`tenant_id`,`product_id`),
  ADD KEY `idx_prod_loc` (`product_id`,`location_id`),
  ADD KEY `idx_location_stock_product` (`tenant_id`,`location_id`,`current_stock`,`product_id`);

--
-- Indexes for table `product_suppliers`
--
ALTER TABLE `product_suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `quotations`
--
ALTER TABLE `quotations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `quotation_number` (`quotation_number`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `quotation_items`
--
ALTER TABLE `quotation_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quotation_id` (`quotation_id`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_payment_id` (`payment_id`),
  ADD KEY `idx_order_no` (`order_no`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `fk_refunds_processed_by` (`processed_by`),
  ADD KEY `fk_refunds_approved_by` (`approved_by`),
  ADD KEY `fk_refunds_rejected_by` (`rejected_by`),
  ADD KEY `fk_refunds_completed_by` (`completed_by`),
  ADD KEY `idx_refunds_tenant_status` (`tenant_id`,`status`),
  ADD KEY `idx_refunds_created_at_desc` (`created_at`),
  ADD KEY `idx_refunds_refund_method` (`refund_method`),
  ADD KEY `idx_refunds_refund_amount` (`refund_amount`),
  ADD KEY `idx_paystack_refund_id` (`paystack_refund_id`);
ALTER TABLE `refunds` ADD FULLTEXT KEY `ft_search` (`order_no`,`reason`,`reference`,`transaction_id`);

--
-- Indexes for table `returns`
--
ALTER TABLE `returns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `return_no` (`return_no`),
  ADD KEY `tenant_idx` (`tenant_id`),
  ADD KEY `product_idx` (`product_id`),
  ADD KEY `order_idx` (`order_no`);

--
-- Indexes for table `return_items`
--
ALTER TABLE `return_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `return_id` (`return_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_tenant_role` (`tenant_id`,`name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_role_perm_tenant` (`role_id`,`permission_id`,`tenant_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `settlements`
--
ALTER TABLE `settlements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settlement_reference` (`settlement_reference`),
  ADD KEY `payout_account_id` (`payout_account_id`),
  ADD KEY `idx_tenant_status` (`tenant_id`,`status`),
  ADD KEY `idx_created` (`initiated_at`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_tenant_idempotency_ledger` (`tenant_id`,`idempotency_key`),
  ADD KEY `idx_tenant_product` (`tenant_id`,`product_id`),
  ADD KEY `idx_location` (`location_id`);

--
-- Indexes for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_transfer_no` (`tenant_id`,`transfer_no`),
  ADD KEY `idx_tenant_status` (`tenant_id`,`status`),
  ADD KEY `idx_from` (`from_location_id`),
  ADD KEY `idx_to` (`to_location_id`);

--
-- Indexes for table `stock_transfer_items`
--
ALTER TABLE `stock_transfer_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transfer` (`transfer_id`),
  ADD KEY `idx_product` (`product_id`);

--
-- Indexes for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `tenants`
--
ALTER TABLE `tenants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD UNIQUE KEY `uq_tenants_email` (`email`);

--
-- Indexes for table `tenant_payout_accounts`
--
ALTER TABLE `tenant_payout_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_active` (`tenant_id`,`is_active`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `unique_tenant_email` (`tenant_id`,`email`),
  ADD KEY `idx_tenant_status` (`tenant_id`,`status`),
  ADD KEY `idx_email_password` (`email`,`password`),
  ADD KEY `idx_last_login` (`last_login_at`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_session` (`session_id`),
  ADD KEY `idx_user_active` (`user_id`,`is_active`),
  ADD KEY `idx_tenant_user` (`tenant_id`,`user_id`),
  ADD KEY `idx_last_activity` (`last_activity`);

--
-- Indexes for table `vpay_config`
--
ALTER TABLE `vpay_config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `config_key` (`config_key`),
  ADD KEY `idx_key_tenant` (`config_key`,`tenant_id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_tenant_category` (`tenant_id`,`category`);

--
-- Indexes for table `vpay_ledger`
--
ALTER TABLE `vpay_ledger`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ledger_reference` (`ledger_reference`),
  ADD KEY `idx_tenant_entry` (`tenant_id`,`entry_type`),
  ADD KEY `idx_intent_ref` (`intent_reference`),
  ADD KEY `idx_status_created` (`status`,`created_at`),
  ADD KEY `idx_ledger_ref` (`ledger_reference`);

--
-- Indexes for table `warehouses`
--
ALTER TABLE `warehouses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_warehouse_tenant` (`tenant_id`),
  ADD KEY `fk_warehouse_branch` (`branch_id`);

--
-- Indexes for table `warehouse_branch_links`
--
ALTER TABLE `warehouse_branch_links`
  ADD PRIMARY KEY (`id`),
  ADD KEY `warehouse_id` (`warehouse_id`),
  ADD KEY `branch_id` (`branch_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `action_logs`
--
ALTER TABLE `action_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `deletion_logs`
--
ALTER TABLE `deletion_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `industries`
--
ALTER TABLE `industries`
  MODIFY `industry_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `job_queue`
--
ALTER TABLE `job_queue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `location_bins`
--
ALTER TABLE `location_bins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mpesa_transactions`
--
ALTER TABLE `mpesa_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `payment_intents`
--
ALTER TABLE `payment_intents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pending_stock_movements`
--
ALTER TABLE `pending_stock_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=137;

--
-- AUTO_INCREMENT for table `pricing_tiers`
--
ALTER TABLE `pricing_tiers`
  MODIFY `tier_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `product_branch_stocks`
--
ALTER TABLE `product_branch_stocks`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `product_prices`
--
ALTER TABLE `product_prices`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_stocks`
--
ALTER TABLE `product_stocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=140;

--
-- AUTO_INCREMENT for table `product_suppliers`
--
ALTER TABLE `product_suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `quotation_items`
--
ALTER TABLE `quotation_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `returns`
--
ALTER TABLE `returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `return_items`
--
ALTER TABLE `return_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=554;

--
-- AUTO_INCREMENT for table `settlements`
--
ALTER TABLE `settlements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `stock_transfer_items`
--
ALTER TABLE `stock_transfer_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subcategories`
--
ALTER TABLE `subcategories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `tenant_payout_accounts`
--
ALTER TABLE `tenant_payout_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vpay_config`
--
ALTER TABLE `vpay_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `vpay_ledger`
--
ALTER TABLE `vpay_ledger`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `warehouses`
--
ALTER TABLE `warehouses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `warehouse_branch_links`
--
ALTER TABLE `warehouse_branch_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `branches`
--
ALTER TABLE `branches`
  ADD CONSTRAINT `branches_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `brands`
--
ALTER TABLE `brands`
  ADD CONSTRAINT `brands_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `fk_invoice_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD CONSTRAINT `login_attempts_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `login_attempts_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `mpesa_transactions`
--
ALTER TABLE `mpesa_transactions`
  ADD CONSTRAINT `mpesa_transactions_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_original_payment` FOREIGN KEY (`original_payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_suppliers`
--
ALTER TABLE `product_suppliers`
  ADD CONSTRAINT `product_suppliers_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_suppliers_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quotation_items`
--
ALTER TABLE `quotation_items`
  ADD CONSTRAINT `fk_quotation_items_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `fk_refunds_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_refunds_completed_by` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_refunds_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_refunds_processed_by` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_refunds_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_refunds_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `return_items`
--
ALTER TABLE `return_items`
  ADD CONSTRAINT `return_items_ibfk_1` FOREIGN KEY (`return_id`) REFERENCES `returns` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `settlements`
--
ALTER TABLE `settlements`
  ADD CONSTRAINT `settlements_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `settlements_ibfk_2` FOREIGN KEY (`payout_account_id`) REFERENCES `tenant_payout_accounts` (`id`);

--
-- Constraints for table `stock_transfer_items`
--
ALTER TABLE `stock_transfer_items`
  ADD CONSTRAINT `fk_transfer_items_transfer` FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD CONSTRAINT `subcategories_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tenant_payout_accounts`
--
ALTER TABLE `tenant_payout_accounts`
  ADD CONSTRAINT `tenant_payout_accounts_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `user_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_sessions_ibfk_2` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `warehouses`
--
ALTER TABLE `warehouses`
  ADD CONSTRAINT `fk_warehouse_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_warehouse_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `warehouse_branch_links`
--
ALTER TABLE `warehouse_branch_links`
  ADD CONSTRAINT `warehouse_branch_links_ibfk_1` FOREIGN KEY (`warehouse_id`) REFERENCES `locations` (`id`),
  ADD CONSTRAINT `warehouse_branch_links_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `locations` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
