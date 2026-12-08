-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 25, 2026 at 07:37 PM
-- Server version: 8.0.36
-- PHP Version: 8.4.24

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sytljfzg_v-pos`
--

-- --------------------------------------------------------

--
-- Table structure for table `action_logs`
--

CREATE TABLE `action_logs` (
  `id` bigint NOT NULL,
  `tenant_id` bigint NOT NULL,
  `user_id` bigint DEFAULT NULL,
  `action_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_table` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `target_id` bigint DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `logo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` int NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `tenant_id`, `is_default`, `name`, `address`, `phone`, `email`, `logo`, `status`, `created_at`) VALUES
(1, 1, 0, 'VPay', 'Nairobi', '0741575274', 'canoncode46@gmail.com', 'logo_68e4313b1ef47.png', 1, '2025-09-22 19:17:14'),
(3, 1, 0, 'Ruiru Branch', 'Nairobi', '0708470602', 'brucent50@gmail.com', '', 1, '2025-09-22 21:49:41'),
(4, 14, 0, 'A.J.M Branch', NULL, NULL, NULL, '', 1, '2026-09-09 09:15:42');

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `slug` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `status` tinyint(1) DEFAULT '1',
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id`, `tenant_id`, `name`, `slug`, `description`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 1, 'Huawei', 'huawei', '', 1, 0, '2025-09-28 18:18:06', '2025-09-28 18:18:06'),
(4, 1, 'Samsung', 'samsung-phones', '', 1, 0, '2025-09-28 18:20:19', '2025-09-28 18:20:19'),
(7, 1, 'Nike', 'nike', NULL, 1, 1, '2026-01-12 19:18:13', '2026-01-12 19:18:13'),
(8, 14, 'Castrol', '', '', 1, 0, '2026-09-09 09:11:49', '2026-09-09 09:11:49'),
(9, 14, 'Caltex', 'caltex', '', 1, 0, '2026-09-09 10:18:35', '2026-09-09 10:18:35'),
(10, 14, 'Havoline', 'havoline', '', 1, 0, '2026-09-09 10:45:01', '2026-09-09 10:45:01'),
(11, 14, 'GTX', 'gtx', '', 1, 0, '2026-09-09 10:46:25', '2026-09-09 10:46:25'),
(12, 14, 'SAE 40', 'sae-40', '', 1, 0, '2026-09-09 10:47:04', '2026-09-09 10:47:04'),
(13, 14, 'Protec X-Treme', 'protec-x-treme', '', 1, 0, '2026-09-09 11:56:41', '2026-09-09 12:34:44'),
(14, 14, 'Kuwa Supreme 9130', 'kuwa-supreme-9130', '', 1, 0, '2026-09-09 12:40:12', '2026-09-09 12:40:12'),
(15, 14, 'Total Clasic 51-40', 'total-classic-51-40', '', 1, 0, '2026-09-09 12:50:55', '2026-09-09 12:54:16'),
(18, 14, 'Toyota SN/CF GF-5', 'toyota-sncf-gf-5', '', 1, 0, '2026-09-09 13:03:51', '2026-09-09 13:03:51'),
(19, 14, 'Vulcan 770X-15W-40', 'vulcan-770x-15w-40', '', 1, 0, '2026-09-09 13:09:20', '2026-09-09 13:09:20'),
(20, 14, 'Shell Rimula-R4X-15W-40', 'shell-rimula-r4x-15w-40', '', 1, 0, '2026-09-09 13:47:22', '2026-09-09 13:47:22'),
(21, 14, 'Shell Helix ultra 5w-40', 'shell-helix-ultra-5w-40', '', 1, 0, '2026-09-09 14:46:11', '2026-09-09 14:46:11'),
(22, 14, 'Type T IV ATF Fluid', 'type-t-iv-atf-fluid', '', 1, 0, '2026-09-09 15:09:11', '2026-09-09 15:09:11'),
(23, 14, 'Havoline ATF III 1 Litre', 'havoline-atf-iii-1-litre', '', 1, 0, '2026-09-09 15:19:34', '2026-09-09 15:31:40'),
(24, 14, 'Havoline ATF III 1/2 Litre', 'havoline-atf-iii-1-2-litre', '', 1, 0, '2026-09-09 15:38:52', '2026-09-09 15:48:35'),
(25, 14, 'Gear Oil / CC 1/2 Litre', 'gear-oil-cc-12-litre', '', 1, 0, '2026-09-09 16:04:05', '2026-09-09 16:04:05'),
(26, 14, 'Gear Oil / CC 1 Litre', 'gear-oil-cc-1-litre', '', 1, 0, '2026-09-09 16:20:31', '2026-09-09 16:20:31'),
(27, 14, 'Water Pump 17400-85A00', 'water-pump-17400-85a00', '', 1, 0, '2026-09-09 16:28:20', '2026-09-09 16:28:20'),
(28, 14, 'Luxin GWS 43A', 'luxin-gws-43a', '', 1, 0, '2026-09-09 16:56:00', '2026-09-09 16:56:00'),
(29, 14, 'Luxin Water Pump 17400-50821', 'luxin-water-pump-17400-50821', '', 1, 0, '2026-09-09 17:07:32', '2026-09-09 17:07:32'),
(30, 14, 'Fuel Pump 23220-74021', 'fuel-pump-23220-74021', '', 1, 0, '2026-09-09 17:13:33', '2026-09-09 17:13:33'),
(31, 14, 'Hub Bearing 43402-77A01', 'hub-bearing-43402-77a01', '', 1, 0, '2026-09-09 17:29:28', '2026-09-09 17:29:28'),
(32, 14, 'Bearing Release 23265-64P00 Suzuki', 'bearing-release-23265-64p00-suzuki', '', 1, 0, '2026-09-10 08:37:32', '2026-09-10 08:37:32'),
(33, 14, 'Bearing Release 48RCT3303', 'bearing-release-48rct3303', '', 1, 0, '2026-09-10 08:44:14', '2026-09-10 08:44:14'),
(34, 14, 'Bearing Tensioner NSK 17540-68H00-908', 'bearing-tensioner-nsk-17540-68h00-908', '', 1, 0, '2026-09-10 08:50:50', '2026-09-10 08:50:50'),
(35, 14, 'Axel Bearing Koyo 32BCV07', 'axel-bearing-koyo-32bcv07', '', 1, 0, '2026-09-10 09:08:46', '2026-09-10 09:08:46'),
(36, 14, 'Axel Bearing Koyo M12649/10', 'axel-bearing-koyo-m1264910', '', 1, 0, '2026-09-10 09:09:46', '2026-09-10 09:09:46'),
(37, 14, 'Axel Bearing Koyo LM48548/10', 'axel-bearing-koyo-lm4854810', '', 1, 0, '2026-09-10 09:10:40', '2026-09-10 09:10:40'),
(38, 14, 'Axel Bearing JTEKT 6308-2RS (02409)', 'axel-bearing-jtekt-6308-2rs-02409', '', 1, 0, '2026-09-10 09:13:23', '2026-09-10 09:13:23'),
(39, 14, 'Axel Bearing Koyo 6306-2RS (R2212)', 'axel-bearing-koyo-6306-2rs-r2212', '', 1, 0, '2026-09-10 09:15:16', '2026-09-10 09:35:27'),
(40, 14, 'Axel Bearing  JTE.KT 6207-2RS', 'axel-bearing-jtekt-6207-2rs', '', 1, 0, '2026-09-10 09:16:35', '2026-09-10 09:16:35'),
(41, 14, 'Oil Filter 90915-1001/03001', 'oil-filter-90915-100103001', '', 1, 0, '2026-09-10 09:45:49', '2026-09-10 09:45:49'),
(42, 14, 'Oil Filter 04152-37010', 'oil-filter-04152-37010', '', 1, 0, '2026-09-10 09:46:45', '2026-09-10 09:46:45'),
(43, 14, 'Oil Filter 15208-65F00', 'oil-filter-15208-65f00', '', 1, 0, '2026-09-10 09:47:33', '2026-09-10 09:47:33'),
(44, 14, 'Total Brake fluid - HBF 4 - 250Ml', 'total-brake-fluid-hbf-4-250ml', '', 1, 0, '2026-09-10 10:13:18', '2026-09-10 10:13:18'),
(45, 14, 'Total Brake fluid - HBF 4 - 500Ml', 'total-brake-fluid-hbf-4-500ml', '', 1, 0, '2026-09-10 10:14:27', '2026-09-10 10:14:27'),
(46, 14, 'Carb/Choke  Cleaner 250Ml', 'carbchoke-cleaner-250ml', '', 1, 0, '2026-09-10 10:28:49', '2026-09-10 10:28:49'),
(47, 14, 'Carb/Choke  Cleaner 120Ml', 'carbchoke-cleaner-120ml', '', 1, 0, '2026-09-10 10:29:26', '2026-09-10 10:29:26'),
(48, 14, 'Radiator Coolant 1Litre', 'radiator-coolant-1litre', '', 1, 0, '2026-09-10 10:37:25', '2026-09-10 10:37:25'),
(49, 14, 'Radiator Coolant 5Litre', 'radiator-coolant-5litre', '', 1, 0, '2026-09-10 10:37:57', '2026-09-10 10:37:57'),
(50, 14, 'Radiator Coolant 443ml', 'radiator-coolant-443ml', '', 1, 0, '2026-09-10 10:38:37', '2026-09-10 10:38:37'),
(51, 14, 'Silicone Sealant 280Ml', 'silicone-sealant-280ml', '', 1, 0, '2026-09-10 10:47:14', '2026-09-10 10:47:14'),
(52, 14, 'P.T.F.E Thread Seal Tape 12Meters', 'ptfe-thread-seal-tape-12meters', '', 1, 0, '2026-09-10 10:54:18', '2026-09-10 10:54:18'),
(53, 14, 'PVC Electrical Insulating Tape 10 Yards', 'pvc-electrical-insulating-tape-10-yards', '', 1, 0, '2026-09-10 10:59:51', '2026-09-10 10:59:51'),
(54, 14, 'Hi Temp RTV Gasket Maker 17g', 'hi-temp-rtv-gasket-maker-17g', '', 1, 0, '2026-09-10 11:10:59', '2026-09-10 11:10:59'),
(55, 14, 'Grey HI- Temp RTV Silicone Maker 15g', 'grey-hi-temp-rtv-silicone-maker-15g', '', 1, 0, '2026-09-10 11:12:36', '2026-09-10 11:12:36'),
(56, 14, 'Luxin Lower Ball Joint 45201-68H00', 'luxin-lower-ball-joint-45201-68h00', '', 1, 0, '2026-09-10 12:02:10', '2026-09-10 12:02:10'),
(57, 14, 'Luxin Lower Ball Joint 45700-52R00', 'luxin-lower-ball-joint-45700-52r00', '', 1, 0, '2026-09-10 12:07:34', '2026-09-10 12:07:34'),
(58, 14, 'Luxin Front Arm Bushing 45540-68K00', 'luxin-front-arm-bushing-45540-68k00', '', 1, 0, '2026-09-10 12:30:45', '2026-09-10 12:30:45'),
(59, 14, 'RBI Arm Bushing 48654-0D040', 'rbi-arm-bushing-48654-0d040', '', 1, 0, '2026-09-10 12:32:37', '2026-09-10 12:32:37'),
(60, 14, 'RBI Arm Bushing 48655-12170', 'rbi-arm-bushing-48655-12170', '', 1, 0, '2026-09-10 12:34:32', '2026-09-10 12:34:32'),
(61, 14, 'RBI Arm Bushing 48655-0D060', 'rbi-arm-bushing-48655-0d060', '', 1, 0, '2026-09-10 12:37:42', '2026-09-10 12:37:42'),
(62, 14, 'Bushing 46202-68H50', 'bushing-46202-68h50', '', 1, 0, '2026-09-10 12:39:08', '2026-09-10 12:39:08'),
(63, 14, 'D -Bush', 'd-bush', '', 1, 0, '2026-09-10 12:40:41', '2026-09-10 12:40:41'),
(64, 14, 'Luxin Engine Mounting L 11610-68H00', 'luxin-engine-mounting-l-11610-68h00', '', 1, 0, '2026-09-10 21:30:54', '2026-09-10 21:30:54'),
(65, 14, 'Luxin Engine Mounting R 11610-68H00', 'luxin-engine-mounting-r-11610-68h00', '', 1, 0, '2026-09-10 21:32:25', '2026-09-10 21:32:25'),
(66, 14, 'Luxin Valve Cover Gasket 11189-67H12', 'luxin-valve-cover-gasket-11189-67h12', '', 1, 0, '2026-09-11 06:14:43', '2026-09-11 06:14:43'),
(67, 14, 'Luxin Top Cover Gasket 11189-67H12', 'luxin-top-cover-gasket-11189-67h12', '', 1, 0, '2026-09-11 06:15:42', '2026-09-11 06:15:42'),
(68, 14, 'Suzuki Full Gasket Set 11141-50MA0', 'suzuki-full-gasket-set-11141-50ma0', '', 1, 0, '2026-09-11 06:21:03', '2026-09-11 06:21:03'),
(69, 14, 'Tong Hong Engine Head Gasket KF-FE-QS9000', 'tong-hong-engine-head-gasket-kf-fe-qs9000', '', 1, 0, '2026-09-11 06:26:19', '2026-09-11 06:26:19'),
(70, 14, 'Suzuki Head Gasket 11141-78F00 (ModelK6A)', 'suzuki-head-gasket-11141-78f00-modelk6a', '', 1, 0, '2026-09-11 06:29:11', '2026-09-11 06:29:11'),
(72, 14, 'Radiator Cap', 'radiator-cap', '', 1, 0, '2026-09-11 06:41:42', '2026-09-11 06:41:42'),
(73, 14, 'Engine Cap', 'engine-cap', '', 1, 0, '2026-09-11 06:42:13', '2026-09-11 06:42:13'),
(74, 14, 'Finalike Brake Pad FL 1196', 'finalike-brake-pad-fl-1196', '', 1, 0, '2026-09-11 06:53:04', '2026-09-11 06:53:04'),
(75, 14, 'Lotas Brake Pad KD2540-GDB3219', 'lotas-brake-pad-kd2540-gdb3219', '', 1, 0, '2026-09-11 06:54:39', '2026-09-11 06:54:39'),
(76, 14, 'Lotas Brake Pad PN2002-D6159', 'lotas-brake-pad-pn2002-d6159', '', 1, 0, '2026-09-11 06:55:55', '2026-09-11 06:55:55'),
(77, 14, 'Lotas Brake Pad KD3755-D9027', 'lotas-brake-pad-kd3755-d9027', '', 1, 0, '2026-09-11 06:57:32', '2026-09-11 06:57:32'),
(78, 14, 'Sasco Brake Pad  MD9074', 'sasco-brake-pad-md9074', '', 1, 0, '2026-09-11 06:59:05', '2026-09-11 06:59:05'),
(79, 14, 'Asimco Brake Pad KD4731', 'asimco-brake-pad-kd4731', '', 1, 0, '2026-09-11 07:00:21', '2026-09-11 07:00:21'),
(80, 14, 'Sasco Brake Pad D9027', 'sasco-brake-pad-d9027', '', 1, 0, '2026-09-11 07:02:09', '2026-09-11 07:02:09'),
(81, 14, 'Finalike Brake Pad FL 2764', 'finalike-brake-pad-fl-2764', '', 1, 0, '2026-09-11 07:03:30', '2026-09-11 07:03:30'),
(82, 14, 'Finalike Brake Pad FL 1723', 'finalike-brake-pad-fl-1723', '', 1, 0, '2026-09-11 07:04:29', '2026-09-11 07:04:29'),
(83, 14, 'Finalike Brake Pad FL 2701', 'finalike-brake-pad-fl-2701', '', 1, 0, '2026-09-11 07:05:57', '2026-09-11 07:05:57'),
(84, 14, 'Finalike Brake Pad FL 2776', 'finalike-brake-pad-fl-2776', '', 1, 0, '2026-09-11 07:08:58', '2026-09-11 07:08:58'),
(85, 14, 'Finalike Brake Pad FL 2086', 'finalike-brake-pad-fl-2086', '', 1, 0, '2026-09-11 07:16:38', '2026-09-11 07:16:38'),
(86, 14, 'Finalike Brake Pad FL 2754', 'finalike-brake-pad-fl-2754', '', 1, 0, '2026-09-11 07:17:37', '2026-09-11 07:17:37'),
(87, 14, 'Finalike Brake Pad FL 2541', 'finalike-brake-pad-fl-2541', '', 1, 0, '2026-09-11 07:18:22', '2026-09-11 07:18:22'),
(88, 14, 'Finalike Brake Pad FL 1787', 'finalike-brake-pad-fl-1787', '', 1, 0, '2026-09-11 07:19:46', '2026-09-11 07:19:46'),
(89, 14, 'Finalike Brake Pad FL 2780', 'finalike-brake-pad-fl-2780', '', 1, 0, '2026-09-11 07:21:28', '2026-09-11 07:21:28'),
(90, 14, 'Varsani VBL Brake Pad 15220 AF FF', 'varsani-vbl-brake-pad-15220-af-ff', '', 1, 0, '2026-09-11 07:25:39', '2026-09-11 07:25:39'),
(91, 14, 'Lotas Brake Shoe K2342A', 'lotas-brake-shoe-k2342a', '', 1, 0, '2026-09-11 07:28:34', '2026-09-11 07:28:34'),
(92, 14, 'RBI  Link ASSY Stabilizer Link 54618-ED00A', 'rbi-link-assy-stabilizer-link-54618-ed00a', '', 1, 0, '2026-09-11 08:05:00', '2026-09-11 08:05:00'),
(93, 14, 'RBI  Link ASSY Stabilizer Link Small 48820-47010', 'rbi-link-assy-stabilizer-link-small-48820-47010', '', 1, 0, '2026-09-11 08:07:45', '2026-09-11 08:07:45'),
(94, 14, '555 Rack End', '555-rack-end', '', 1, 0, '2026-09-11 08:14:44', '2026-09-11 08:14:44'),
(95, 14, '555 Tie Rod End SE-3601R', '555-tie-rod-end-se-3601r', '', 1, 0, '2026-09-11 08:27:44', '2026-09-11 08:27:44'),
(96, 14, '555 Tie Rod End SE-3681', '555-tie-rod-end-se-3681', '', 1, 0, '2026-09-11 08:28:56', '2026-09-11 08:28:56'),
(97, 14, 'AISIN Clutch Cover/ Pressure Plate CTX066', 'aisin-clutch-cover-pressure-plate-ctx066', '', 1, 0, '2026-09-11 08:48:49', '2026-09-11 08:48:49'),
(98, 14, 'AISIN Clutch Cover/ Pressure Plate CTX064', 'aisin-clutch-cover-pressure-plate-ctx064', '', 1, 0, '2026-09-11 08:49:39', '2026-09-11 08:49:39'),
(99, 14, 'AJM Pressure Plate 22100-78A40', 'ajm-pressure-plate-22100-78a40', '', 1, 0, '2026-09-11 09:03:04', '2026-09-11 09:03:04'),
(100, 14, 'Clutch 22400-68H20', 'clutch-22400-68h20', '', 1, 0, '2026-09-11 09:14:48', '2026-09-11 09:14:48'),
(101, 14, 'Clutch Look DHDO07U', 'clutch-look-dhdo07u', '', 1, 0, '2026-09-11 09:15:48', '2026-09-11 09:15:48'),
(102, 14, 'AK Products Grease KP3K-30', 'ak-products-grease-kp3k-30', '', 1, 0, '2026-09-11 09:32:02', '2026-09-11 09:32:02'),
(103, 14, 'NLGL3 Grease Starplex- Ep3 500G', 'nlgl3-grease-starplex-ep3-500g', '', 1, 0, '2026-09-11 09:34:28', '2026-09-11 09:34:28'),
(104, 14, 'KOITO Auto Lamp Bulb H4 (Halogen)', 'koito-auto-lamp-bulb-h4-halogen', '', 1, 0, '2026-09-11 09:49:34', '2026-09-11 09:49:34'),
(105, 14, 'KOITO Brake Light 7443-347', 'koito-brake-light-7443-347', '', 1, 0, '2026-09-11 09:51:20', '2026-09-11 09:51:20'),
(106, 14, 'Parking Bulb T15', 'parking-bulb-t15', '', 1, 0, '2026-09-11 09:52:10', '2026-09-11 09:52:10'),
(107, 14, 'Parking Bulb T10', 'parking-bulb-t10', '', 1, 0, '2026-09-11 09:53:01', '2026-09-11 09:53:01'),
(108, 14, 'Oil Seal TCY 35-62-11/18', 'oil-seal-tcy-35-62-1118', '', 1, 0, '2026-09-11 12:09:30', '2026-09-11 12:09:30'),
(109, 14, 'Oil Seal TCR 25.5-37.5-6', 'oil-seal-tcr-255-375-6', '', 1, 0, '2026-09-11 12:10:54', '2026-09-11 12:10:54'),
(110, 14, 'Oil Seal HTCR 35-49-6', 'oil-seal-htcr-35-49-6', '', 1, 0, '2026-09-11 12:12:15', '2026-09-11 12:12:15'),
(111, 14, 'Oil Seal TC 44-56-8', 'oil-seal-tc-44-56-8', '', 1, 0, '2026-09-11 12:13:10', '2026-09-11 12:13:10'),
(112, 14, 'Oil Seal TCY 34-55-9/15', 'oil-seal-tcy-34-55-915', '', 1, 0, '2026-09-11 12:14:17', '2026-09-11 12:14:17');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` tinyint(1) DEFAULT '1',
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `tenant_id`, `name`, `slug`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'Smartphones', 'smartphones', 1, 0, '2025-09-28 11:03:04', '2025-09-28 11:03:04'),
(4, 1, 'Cooking Oil', 'cooking-oil', 1, 0, '2025-10-10 19:19:47', '2025-10-10 19:19:47'),
(5, 1, 'Electronics', 'electronics', 1, 1, '2026-01-12 19:12:32', '2026-01-12 19:12:32'),
(6, 1, 'Clothing', 'clothing', 1, 1, '2026-01-12 19:12:32', '2026-01-12 19:12:32'),
(7, 1, 'brake pads', 'brake-pads', 1, 0, '2026-06-28 10:57:55', '2026-06-28 10:57:55'),
(8, 14, 'Motor Oil', 'motor-oil', 1, 0, '2026-09-09 09:10:58', '2026-09-09 09:10:58'),
(9, 14, 'Air Filter', 'air-filter', 1, 0, '2026-09-09 09:19:20', '2026-09-09 09:19:20'),
(11, 14, 'canon', 'canon', 1, 0, '2026-09-09 10:38:16', '2026-09-09 10:38:16'),
(14, 14, 'Helix Ultra', 'helix-ultra', 1, 0, '2026-09-09 14:43:39', '2026-09-09 14:43:39'),
(15, 14, 'Fluid', 'fluid', 1, 0, '2026-09-09 15:04:50', '2026-09-10 09:59:24'),
(16, 14, 'Water Pump', 'water-pump', 1, 0, '2026-09-09 16:24:47', '2026-09-09 16:24:47'),
(17, 14, 'Fuel Pump', 'fuel-pump', 1, 0, '2026-09-09 17:10:49', '2026-09-09 17:10:49'),
(18, 14, 'Bearing', 'bearing', 1, 0, '2026-09-09 17:26:05', '2026-09-10 08:57:49'),
(20, 14, 'Cleaner', 'cleaner', 1, 0, '2026-09-10 10:26:23', '2026-09-10 10:26:23'),
(21, 14, 'Coolant', 'coolant', 1, 0, '2026-09-10 10:34:40', '2026-09-10 10:34:40'),
(22, 14, 'Sealant', 'sealant', 1, 0, '2026-09-10 10:45:12', '2026-09-10 10:45:12'),
(24, 14, 'Ball Joint', 'ball-joint', 1, 0, '2026-09-10 11:49:58', '2026-09-10 11:49:58'),
(25, 14, 'Bushing', 'bushing', 1, 0, '2026-09-10 12:19:14', '2026-09-10 12:19:14'),
(26, 14, 'Engine Components', 'engine-components', 1, 0, '2026-09-10 13:31:49', '2026-09-10 13:31:49'),
(28, 14, 'Gear Box', 'gear-box', 1, 0, '2026-09-10 13:32:09', '2026-09-10 13:32:09'),
(29, 14, 'Gear Components', 'gear-components', 1, 0, '2026-09-10 13:41:14', '2026-09-10 13:41:14'),
(30, 14, 'Car Accessories', 'car-accessories', 1, 0, '2026-09-10 13:44:34', '2026-09-10 13:44:34'),
(31, 14, 'Tools', 'tools', 1, 0, '2026-09-10 13:46:56', '2026-09-10 13:46:56'),
(32, 14, 'Gasket', 'gasket', 1, 0, '2026-09-10 21:39:56', '2026-09-10 21:39:56'),
(33, 14, 'Cap', 'cap', 1, 0, '2026-09-11 06:37:59', '2026-09-11 06:37:59'),
(34, 14, 'Brake', 'brake', 1, 0, '2026-09-11 06:49:08', '2026-09-11 06:49:08'),
(35, 14, 'Stabilizer', 'stabilizer', 1, 0, '2026-09-11 08:00:22', '2026-09-11 08:00:22'),
(36, 14, 'Rack', 'rack', 1, 0, '2026-09-11 08:13:28', '2026-09-11 08:13:28'),
(37, 14, 'Tie Rod', 'tie-rod', 1, 0, '2026-09-11 08:17:18', '2026-09-11 08:17:18'),
(38, 14, 'Clutch', 'clutch', 1, 0, '2026-09-11 08:45:34', '2026-09-11 08:45:34'),
(39, 14, 'Grease', 'grease', 1, 0, '2026-09-11 09:28:53', '2026-09-11 09:28:53'),
(40, 14, 'Bulb', 'bulb', 1, 0, '2026-09-11 09:42:28', '2026-09-11 09:42:28'),
(41, 14, 'Steering', 'steering', 1, 0, '2026-09-11 11:23:10', '2026-09-11 11:24:09');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` bigint UNSIGNED NOT NULL,
  `tenant_id` bigint UNSIGNED NOT NULL,
  `location_id` bigint UNSIGNED DEFAULT NULL,
  `customer_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_type` enum('individual','business') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'individual',
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alt_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `county` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line1` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line2` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `credit_limit` decimal(15,2) DEFAULT '0.00',
  `current_balance` decimal(15,2) DEFAULT '0.00',
  `points_balance` int DEFAULT '0',
  `total_spent` decimal(15,2) DEFAULT '0.00',
  `last_purchase_date` datetime DEFAULT NULL,
  `id_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_pin` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','blacklisted','deleted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `tenant_id`, `location_id`, `customer_code`, `customer_type`, `first_name`, `last_name`, `business_name`, `email`, `phone`, `alt_phone`, `country`, `county`, `city`, `address_line1`, `address_line2`, `postal_code`, `credit_limit`, `current_balance`, `points_balance`, `total_spent`, `last_purchase_date`, `id_number`, `tax_pin`, `date_of_birth`, `gender`, `profile_image`, `status`, `notes`, `deleted_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 1, NULL, 'CUST-000001', 'individual', 'Mose', 'Canon', '', 'mm@gmail.com', '0741575274', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 58760.00, 0, 58760.00, '2026-06-06 07:21:04', NULL, NULL, NULL, NULL, NULL, 'active', NULL, NULL, '2026-02-10 23:19:30', '2026-06-06 07:21:04', 1, NULL),
(3, 1, NULL, 'IND-202602-0001', 'individual', 'Mose', 'Canon', '', 'mm@gmail.com', '0741575274', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, 0, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, 'active', NULL, NULL, '2026-02-17 19:34:44', '2026-02-17 19:34:44', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `deletion_logs`
--

CREATE TABLE `deletion_logs` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `user_id` int NOT NULL,
  `entity_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `entity_id` int NOT NULL,
  `entity_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `deleted_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `restored` tinyint(1) DEFAULT '0',
  `deleted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `restored_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
(13, 1, 1, 'brand', 5, 'Rina', '{\"id\":5,\"tenant_id\":1,\"name\":\"Rina\",\"slug\":\"rina\",\"description\":\"\",\"status\":1,\"created_by\":0,\"created_at\":\"2025-10-10 22:23:04\",\"updated_at\":\"2025-10-10 22:23:04\"}', 0, '2026-01-13 10:27:31', NULL),
(14, 14, 21, 'category', 12, 'Caltex', '{\"id\":12,\"tenant_id\":14,\"name\":\"Caltex\",\"slug\":\"caltex\",\"status\":1,\"created_by\":0,\"created_at\":\"2026-09-09 10:40:09\",\"updated_at\":\"2026-09-09 10:40:09\"}', 0, '2026-09-09 10:41:55', NULL),
(15, 14, 21, 'category', 19, 'Oil Filter', '{\"id\":19,\"tenant_id\":14,\"name\":\"Oil Filter\",\"slug\":\"oil-filter\",\"status\":1,\"created_by\":0,\"created_at\":\"2026-09-10 09:39:42\",\"updated_at\":\"2026-09-10 09:39:42\"}', 0, '2026-09-10 09:42:40', NULL),
(16, 14, 21, 'category', 23, 'silicone', '{\"id\":23,\"tenant_id\":14,\"name\":\"silicone\",\"slug\":\"silicone\",\"status\":1,\"created_by\":0,\"created_at\":\"2026-09-10 11:03:42\",\"updated_at\":\"2026-09-10 11:03:42\"}', 0, '2026-09-10 11:07:15', NULL),
(17, 14, 21, 'category', 27, 'Engine', '{\"id\":27,\"tenant_id\":14,\"name\":\"Engine\",\"slug\":\"engine\",\"status\":1,\"created_by\":0,\"created_at\":\"2026-09-10 13:32:01\",\"updated_at\":\"2026-09-10 13:32:01\"}', 0, '2026-09-10 21:26:23', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `industries`
--

CREATE TABLE `industries` (
  `industry_id` int NOT NULL,
  `industry_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
  `id` bigint UNSIGNED NOT NULL,
  `tenant_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED DEFAULT NULL,
  `customer_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'For non-database customers',
  `invoice_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `payment_terms` enum('net_15','net_30','net_45','net_60','due_on_receipt') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'net_30',
  `subtotal` decimal(15,2) DEFAULT '0.00',
  `tax_amount` decimal(15,2) DEFAULT '0.00',
  `discount` decimal(15,2) DEFAULT '0.00',
  `discount_type` enum('fixed','percentage') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'fixed',
  `total_amount` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) DEFAULT '0.00',
  `amount_due` decimal(15,2) NOT NULL,
  `status` enum('draft','pending','paid','partial','overdue','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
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
(8, 1, NULL, 'James N', 'INV-2026-05-0001', '2026-05-31', '2026-06-30', 'net_30', 30000.00, 4800.00, 0.00, 'fixed', 34800.00, 0.00, 34800.00, 'pending', '', NULL, '2026-05-31 13:27:52', '2026-05-31 13:27:52', 1, NULL),
(9, 1, 1, 'Mose Canon', 'INV02027', '2026-06-06', '2026-07-06', 'net_30', 16000.00, 2560.00, 0.00, 'fixed', 18560.00, 0.00, 18560.00, 'pending', 'Ni mbaya', NULL, '2026-06-06 07:21:04', '2026-06-06 07:21:04', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` bigint UNSIGNED NOT NULL,
  `invoice_id` bigint UNSIGNED NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit_price` decimal(15,2) NOT NULL,
  `tax_rate` decimal(5,2) DEFAULT '0.00' COMMENT 'Tax percentage',
  `amount` decimal(15,2) NOT NULL COMMENT 'Total amount including tax',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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
(8, 8, 'Web Development', 1.00, 30000.00, 16.00, 34800.00, '2026-05-31 13:27:52', '2026-05-31 13:27:52'),
(9, 9, 'Web Development', 1.00, 16000.00, 16.00, 18560.00, '2026-06-06 07:21:04', '2026-06-06 07:21:04');

-- --------------------------------------------------------

--
-- Table structure for table `job_queue`
--

CREATE TABLE `job_queue` (
  `id` int NOT NULL,
  `job_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `status` enum('pending','processing','completed','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `tenant_id` int NOT NULL,
  `attempts` int DEFAULT '0',
  `max_attempts` int DEFAULT '3',
  `delay_until` datetime DEFAULT CURRENT_TIMESTAMP,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `processed_at` datetime DEFAULT NULL,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `type` enum('warehouse','branch','depot') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `contact_person` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` tinyint DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `logo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `tenant_id`, `name`, `code`, `type`, `address`, `contact_person`, `phone`, `email`, `status`, `created_at`, `updated_at`, `updated_by`, `logo`, `deleted_at`) VALUES
(1, 1, 'Main Branch', 'MAIN-507DAE', 'branch', 'Nairobi', NULL, '0741575274', 'canoncode46@gmail.com', 1, '2026-09-11 15:51:18', NULL, NULL, NULL, NULL),
(2, 13, 'Main Branch', 'MAIN-8A5494', 'branch', 'Nairobi, Kenya', NULL, '0704889676', 'kalexn2007@gmail.com', 1, '2026-09-11 15:51:18', NULL, NULL, NULL, NULL),
(3, 14, 'Main Branch', 'MAIN-DE4BE8', 'branch', 'Nairobi, Kawangware', NULL, '0793680833', 'ajmspares@gmail.com', 1, '2026-09-11 15:51:18', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `location_bins`
--

CREATE TABLE `location_bins` (
  `id` int NOT NULL,
  `location_id` int NOT NULL,
  `code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `attempt_time` datetime DEFAULT CURRENT_TIMESTAMP,
  `success` tinyint(1) DEFAULT '0',
  `failure_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mpesa_transactions`
--

CREATE TABLE `mpesa_transactions` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `order_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `transaction_type` enum('stk_push','manual_entry','callback') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'stk_push',
  `amount` decimal(10,2) NOT NULL,
  `phone_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `checkout_request_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `merchant_request_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_receipt` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `transaction_date` datetime DEFAULT NULL,
  `status` enum('pending','completed','failed','verified','unverified') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `verification_attempts` int DEFAULT '0',
  `last_verification_attempt` datetime DEFAULT NULL,
  `raw_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
(17, 1, 'ORD-6A8D8CD635C9A', 'stk_push', 1.00, '741575274', 'ws_CO_25082026153906036741575274', '7f63-4b9f-b126-60190dc009d1665333', NULL, NULL, 'pending', 0, NULL, NULL, '2026-08-25 12:39:01', '2026-08-25 12:39:01'),
(18, 1, 'ORD-6A8D8CFDAB095', 'stk_push', 1.00, '741575274', 'ws_CO_25082026154005293741575274', '3f24-47b2-bfd9-87c0b429d9e3971853', NULL, NULL, 'pending', 0, NULL, NULL, '2026-08-25 12:39:59', '2026-08-25 12:39:59');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `location_id` int NOT NULL,
  `order_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `tax` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','completed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'completed',
  `payment_id` int NOT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `tenant_id`, `location_id`, `order_no`, `subtotal`, `tax`, `total`, `status`, `payment_id`, `notes`, `paid_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'ORD-6964E1B896688', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-12 11:57:44', NULL),
(2, 1, 2, 'ORD-6964ECD1A0460', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-12 12:45:05', NULL),
(3, 1, 2, 'ORD-6964F1B058304', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-12 13:05:52', NULL),
(4, 1, 2, 'ORD-696B3381CE535', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-17 07:00:17', NULL),
(5, 1, 2, 'ORD-696DF828EB57D', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-19 09:23:52', NULL),
(6, 1, 2, 'ORD-69734D4C032FF', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-23 10:28:28', NULL),
(7, 1, 2, 'ORD-6977836CDFDC7', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-26 15:08:28', NULL),
(8, 1, 2, 'ORD-69778391A8586', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-01-26 15:09:05', NULL),
(9, 1, 2, 'ORD-6A1C0A74EB2B5', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-05-31 10:16:20', NULL),
(10, 1, 2, 'ORD-6A1C0AF82A7E6', 1.00, 0.00, 1.00, 'completed', 0, NULL, '2026-05-31 13:19:09', 1, '2026-05-31 10:18:32', NULL),
(11, 1, 2, 'ORD-6A1EE2BF61804', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-06-02 14:03:43', NULL),
(12, 1, 2, 'ORD-6A1EE3056870B', 6001.00, 0.00, 6001.00, 'completed', 0, NULL, '2026-06-02 17:05:16', 1, '2026-06-02 14:04:53', NULL),
(13, 1, 2, 'ORD-6A1EE33A582A7', 3000.00, 0.00, 3000.00, 'pending', 0, NULL, NULL, 1, '2026-06-02 14:05:46', NULL),
(14, 1, 2, 'ORD-6A1EE369CFAF7', 1.00, 0.00, 1.00, 'pending', 0, NULL, NULL, 1, '2026-06-02 14:06:33', NULL),
(15, 1, 2, 'ORD-6A1EE378440AC', 1.00, 0.00, 1.00, 'completed', 0, NULL, '2026-06-02 17:06:58', 1, '2026-06-02 14:06:48', NULL),
(16, 1, 2, 'ORD-6A1EEE7D503EF', 1.00, 0.00, 1.00, 'pending', 0, NULL, NULL, 1, '2026-06-02 14:53:49', NULL),
(17, 1, 2, 'ORD-6A1EEF0895F05', 1.00, 0.00, 1.00, 'pending', 0, NULL, NULL, 1, '2026-06-02 14:56:08', NULL),
(18, 1, 2, 'ORD-6A40F2E6A534E', 1.00, 0.00, 1.00, 'pending', 0, NULL, NULL, 1, '2026-06-28 10:09:42', NULL),
(19, 1, 2, 'ORD-6A40F31BAE86F', 1.00, 0.00, 1.00, 'completed', 0, NULL, '2026-06-28 10:30:37', 1, '2026-06-28 10:10:35', NULL),
(20, 1, 2, 'ORD-6A40F7FF9C1DF', 1.00, 0.00, 1.00, 'completed', 0, NULL, '2026-06-28 10:31:34', 1, '2026-06-28 10:31:27', NULL),
(21, 1, 2, 'ORD-6A4101C509933', 1.00, 0.00, 1.00, 'completed', 0, NULL, '2026-06-28 11:14:21', 1, '2026-06-28 11:13:09', NULL),
(22, 1, 2, 'ORD-6A8D8CD635C9A', 1.00, 0.00, 1.00, 'pending', 0, NULL, NULL, 1, '2026-08-25 12:38:46', NULL),
(23, 1, 2, 'ORD-6A8D8CFDAB095', 1.00, 0.00, 1.00, 'pending', 0, NULL, NULL, 1, '2026-08-25 12:39:25', NULL),
(24, 1, 2, 'ORD-6A9D4DDD0A126', 1.00, 0.00, 1.00, 'pending', 0, NULL, NULL, 1, '2026-09-06 11:26:21', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int NOT NULL,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `total`) VALUES
(1, 1, 1, 1, 5000.00, 5000.00),
(2, 2, 1, 1, 5000.00, 5000.00),
(3, 3, 1, 1, 5000.00, 5000.00),
(4, 4, 1, 1, 5000.00, 5000.00),
(5, 5, 1, 1, 5000.00, 5000.00),
(6, 6, 1, 1, 5000.00, 5000.00),
(7, 7, 1, 1, 5000.00, 5000.00),
(8, 8, 1, 1, 5000.00, 5000.00),
(9, 9, 1, 1, 5000.00, 5000.00),
(10, 10, 1, 5, 5000.00, 25000.00),
(11, 11, 1, 3, 5000.00, 15000.00),
(12, 12, 1, 1, 5000.00, 5000.00),
(13, 13, 1, 24, 5000.00, 120000.00),
(14, 14, 1, 1, 5000.00, 5000.00),
(15, 15, 1, 2, 5000.00, 10000.00),
(16, 15, 2, 1, 3000.00, 3000.00),
(17, 16, 1, 14, 5000.00, 70000.00),
(18, 17, 1, 14, 5000.00, 70000.00),
(19, 18, 1, 1, 5000.00, 5000.00),
(20, 19, 1, 1, 5000.00, 5000.00),
(21, 20, 1, 1, 5000.00, 5000.00),
(22, 21, 1, 1, 5000.00, 5000.00),
(23, 22, 1, 1, 5000.00, 5000.00),
(24, 23, 1, 1, 5000.00, 5000.00),
(25, 24, 1, 1, 5000.00, 5000.00),
(26, 25, 1, 1, 5000.00, 5000.00),
(27, 26, 1, 1, 5000.00, 5000.00),
(28, 27, 1, 1, 5000.00, 5000.00),
(29, 28, 1, 1, 5000.00, 5000.00),
(30, 29, 1, 1, 5000.00, 5000.00),
(31, 30, 1, 1, 5000.00, 5000.00),
(32, 31, 1, 1, 5000.00, 5000.00),
(33, 32, 1, 1, 5000.00, 5000.00),
(34, 33, 1, 1, 5000.00, 5000.00),
(35, 34, 1, 1, 5000.00, 5000.00),
(36, 35, 1, 1, 5000.00, 5000.00),
(37, 36, 1, 1, 5000.00, 5000.00),
(38, 37, 1, 1, 5000.00, 5000.00),
(39, 38, 1, 1, 5000.00, 5000.00),
(40, 39, 1, 1, 5000.00, 5000.00),
(41, 40, 1, 1, 5000.00, 5000.00),
(42, 41, 1, 1, 5000.00, 5000.00),
(43, 42, 1, 1, 5000.00, 5000.00),
(44, 43, 1, 2, 5000.00, 10000.00),
(45, 44, 1, 2, 5000.00, 10000.00),
(46, 45, 1, 1, 5000.00, 5000.00),
(47, 46, 1, 1, 5000.00, 5000.00),
(48, 47, 1, 1, 5000.00, 5000.00),
(49, 48, 1, 1, 5000.00, 5000.00),
(50, 49, 1, 1, 5000.00, 5000.00),
(51, 50, 1, 1, 5000.00, 5000.00),
(52, 51, 1, 1, 5000.00, 5000.00),
(53, 52, 1, 1, 5000.00, 5000.00),
(54, 53, 1, 1, 5000.00, 5000.00),
(55, 54, 1, 1, 5000.00, 5000.00),
(56, 55, 1, 1, 5000.00, 5000.00),
(57, 56, 1, 1, 5000.00, 5000.00),
(58, 57, 1, 1, 5000.00, 5000.00),
(59, 58, 1, 1, 5000.00, 5000.00),
(60, 59, 1, 1, 5000.00, 5000.00),
(61, 60, 1, 1, 5000.00, 5000.00),
(62, 61, 1, 1, 5000.00, 5000.00),
(63, 62, 1, 1, 5000.00, 5000.00),
(64, 63, 1, 1, 5000.00, 5000.00),
(65, 64, 2, 1, 3000.00, 3000.00),
(66, 65, 2, 1, 3000.00, 3000.00),
(67, 66, 1, 7, 5000.00, 35000.00),
(68, 67, 1, 1, 5000.00, 5000.00),
(69, 68, 1, 1, 5000.00, 5000.00),
(70, 69, 2, 1, 3000.00, 3000.00),
(71, 70, 1, 1, 5000.00, 5000.00),
(72, 71, 2, 1, 3000.00, 3000.00),
(73, 72, 2, 1, 3000.00, 3000.00),
(74, 73, 2, 1, 3000.00, 3000.00),
(75, 74, 2, 1, 3000.00, 3000.00),
(76, 75, 2, 1, 3000.00, 3000.00),
(77, 76, 2, 1, 3000.00, 3000.00),
(78, 77, 2, 1, 3000.00, 3000.00),
(79, 78, 2, 1, 3000.00, 3000.00),
(80, 79, 2, 1, 3000.00, 3000.00),
(81, 80, 2, 1, 3000.00, 3000.00),
(82, 81, 1, 1, 5000.00, 5000.00),
(83, 82, 1, 1, 1.00, 1.00),
(84, 83, 1, 1, 1.00, 1.00),
(85, 84, 2, 1, 3000.00, 3000.00),
(86, 85, 2, 1, 3000.00, 3000.00),
(87, 86, 2, 1, 3000.00, 3000.00),
(88, 87, 1, 1, 1.00, 1.00),
(89, 88, 1, 1, 1.00, 1.00),
(90, 89, 1, 1, 1.00, 1.00),
(91, 90, 1, 1, 1.00, 1.00),
(92, 91, 1, 1, 1.00, 1.00),
(93, 92, 1, 1, 1.00, 1.00),
(94, 93, 1, 1, 1.00, 1.00),
(95, 94, 1, 1, 1.00, 1.00),
(96, 95, 1, 1, 1.00, 1.00),
(97, 96, 1, 1, 1.00, 1.00),
(98, 97, 1, 1, 1.00, 1.00),
(99, 98, 1, 1, 1.00, 1.00),
(100, 99, 1, 1, 1.00, 1.00),
(101, 100, 1, 1, 1.00, 1.00),
(102, 101, 1, 1, 1.00, 1.00),
(103, 102, 1, 1, 1.00, 1.00),
(104, 103, 1, 1, 1.00, 1.00),
(105, 104, 1, 1, 1.00, 1.00),
(106, 105, 1, 1, 1.00, 1.00),
(107, 106, 1, 1, 1.00, 1.00),
(108, 107, 1, 1, 1.00, 1.00),
(109, 108, 1, 1, 1.00, 1.00),
(110, 109, 1, 1, 1.00, 1.00),
(111, 110, 1, 1, 1.00, 1.00),
(112, 111, 1, 1, 1.00, 1.00),
(113, 112, 1, 1, 1.00, 1.00),
(114, 113, 1, 1, 1.00, 1.00),
(115, 114, 1, 1, 1.00, 1.00),
(116, 1, 2, 1, 3000.00, 3000.00),
(117, 2, 2, 1, 3000.00, 3000.00),
(118, 3, 2, 1, 3000.00, 3000.00),
(119, 4, 2, 1, 3000.00, 3000.00),
(120, 5, 2, 1, 3000.00, 3000.00),
(121, 6, 2, 1, 3000.00, 3000.00),
(122, 7, 2, 1, 3000.00, 3000.00),
(123, 8, 2, 1, 3000.00, 3000.00),
(124, 9, 2, 1, 3000.00, 3000.00),
(125, 10, 1, 1, 1.00, 1.00),
(126, 11, 2, 1, 3000.00, 3000.00),
(127, 12, 1, 1, 1.00, 1.00),
(128, 12, 2, 2, 3000.00, 6000.00),
(129, 13, 2, 1, 3000.00, 3000.00),
(130, 14, 1, 1, 1.00, 1.00),
(131, 15, 1, 1, 1.00, 1.00),
(132, 16, 1, 1, 1.00, 1.00),
(133, 17, 1, 1, 1.00, 1.00),
(134, 18, 1, 1, 1.00, 1.00),
(135, 19, 1, 1, 1.00, 1.00),
(136, 20, 1, 1, 1.00, 1.00),
(137, 21, 1, 1, 1.00, 1.00),
(138, 22, 1, 1, 1.00, 1.00),
(139, 23, 1, 1, 1.00, 1.00),
(140, 24, 1, 1, 1.00, 1.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `order_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `cash_received` decimal(10,2) DEFAULT NULL,
  `change_due` decimal(10,2) DEFAULT NULL,
  `method` enum('cash','mpesa','paystack','card','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'cash',
  `processed_by` int DEFAULT NULL COMMENT 'User ID of the cashier who processed this payment',
  `reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `transaction_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `payment_status` enum('pending','pending_verification','success','failed') COLLATE utf8mb4_general_ci DEFAULT 'success',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `refunded_at` datetime DEFAULT NULL,
  `is_refund` tinyint(1) DEFAULT '0' COMMENT '1 if this is a refund payment, 0 if normal payment',
  `original_payment_id` int DEFAULT NULL COMMENT 'References the original payment if this is a refund',
  `refund_id` int DEFAULT NULL COMMENT 'References the refund record',
  `refund_status` enum('none','partial','full') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'none' COMMENT 'Refund status of this payment',
  `intent_reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ledger_reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mode` enum('managed','recorded') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'managed',
  `settlement_status` enum('pending','settled','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `settlement_reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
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
(80, 1, 'ORD-6A40F31BAE86F', 1.00, 100.00, 99.00, 'cash', NULL, NULL, NULL, 'success', '2026-06-28 10:30:37', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(81, 1, 'ORD-6A40F7FF9C1DF', 1.00, 100.00, 99.00, 'cash', NULL, NULL, NULL, 'success', '2026-06-28 10:31:34', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL),
(82, 1, 'ORD-6A4101C509933', 1.00, 100.00, 99.00, 'cash', NULL, NULL, NULL, 'success', '2026-06-28 11:14:21', NULL, 0, NULL, NULL, 'none', NULL, NULL, 'managed', 'pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payment_intents`
--

CREATE TABLE `payment_intents` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `intent_reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `order_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','mpesa','card','bank') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `mode` enum('managed','recorded') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('created','pending','processing','completed','failed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'created',
  `cash_received` decimal(10,2) DEFAULT NULL,
  `change_due` decimal(10,2) DEFAULT NULL,
  `external_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `daraja_request_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `daraja_checkout_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `checkout_request_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_receipt` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `initiated_by` int NOT NULL,
  `location_id` int DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expires_at` datetime DEFAULT ((now() + interval 15 minute))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `payment_intents`
--

INSERT INTO `payment_intents` (`id`, `tenant_id`, `intent_reference`, `order_no`, `amount`, `payment_method`, `mode`, `status`, `cash_received`, `change_due`, `external_reference`, `daraja_request_id`, `daraja_checkout_id`, `checkout_request_id`, `mpesa_receipt`, `phone_number`, `initiated_by`, `location_id`, `metadata`, `created_at`, `updated_at`, `expires_at`) VALUES
(1, 1, 'INT_1768219078_bd473ac2', 'ORD-6964E1B896688', 3000.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_12012026145854439741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"b82f-4bc3-84d3-23ca86e5964b1814674\"}', '2026-01-12 14:57:58', '2026-01-12 14:58:01', '2026-01-12 15:12:58'),
(2, 1, 'INT_1768633228_2f3c0337', 'ORD-696B3381CE535', 3000.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_17012026100137863741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"ea8d-4149-9f54-18efe52c96ec268326\"}', '2026-01-17 10:00:28', '2026-01-17 10:00:32', '2026-01-17 10:15:28'),
(3, 1, 'INT_1769164122_008e2615', 'ORD-69734D4C032FF', 3000.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_23012026133014971741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"e867-41f1-86e9-74362be8de4f545890\"}', '2026-01-23 13:28:42', '2026-01-23 13:28:46', '2026-01-23 13:43:42'),
(4, 1, 'INT_1780412046_6d618b4c', 'ORD-6A1EEE7D503EF', 1.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_02062026175409366741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"b210-43a7-adf8-45f3cd470cf01215817\"}', '2026-06-02 17:54:06', '2026-06-02 17:54:10', '2026-06-02 18:09:06'),
(5, 1, 'INT_1787661538_a83772c6', 'ORD-6A8D8CD635C9A', 1.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_25082026153906036741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"7f63-4b9f-b126-60190dc009d1665333\"}', '2026-08-25 12:38:58', '2026-08-25 12:39:01', '2026-08-25 12:53:58'),
(6, 1, 'INT_1787661596_f996792c', 'ORD-6A8D8CFDAB095', 1.00, '', 'managed', 'pending', NULL, NULL, NULL, NULL, NULL, 'ws_CO_25082026154005293741575274', NULL, '741575274', 1, 2, '{\"merchant_request_id\": \"3f24-47b2-bfd9-87c0b429d9e3971853\"}', '2026-08-25 12:39:56', '2026-08-25 12:39:59', '2026-08-25 12:54:56');

-- --------------------------------------------------------

--
-- Table structure for table `pending_stock_movements`
--

CREATE TABLE `pending_stock_movements` (
  `id` int NOT NULL,
  `idempotency_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `client_request_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tenant_id` int NOT NULL,
  `product_id` int NOT NULL,
  `location_id` int NOT NULL,
  `movement_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `qty` decimal(18,4) NOT NULL,
  `previous_stock` decimal(18,4) DEFAULT '0.0000',
  `new_stock` decimal(18,4) DEFAULT '0.0000',
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `selling_price` decimal(18,4) DEFAULT NULL,
  `reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reference_id` int DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `requested_by` int NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `sync_status` enum('pending','synced','conflict') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `approved_by` int DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `rejection_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `updated_by` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `request_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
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
(37, NULL, NULL, 1, 1, 2, 'sale', 2.0000, 8.0000, 6.0000, NULL, NULL, 'ORD-6A40F31BAE86F', 19, NULL, 1, '2026-06-28 10:30:37', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-28 10:30:37', '2026-06-28 10:30:37', NULL, NULL),
(38, NULL, NULL, 1, 1, 2, 'sale', 2.0000, 6.0000, 4.0000, NULL, NULL, 'ORD-6A40F7FF9C1DF', 20, NULL, 1, '2026-06-28 10:31:34', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-28 10:31:34', '2026-06-28 10:31:34', NULL, NULL),
(39, NULL, NULL, 1, 12, 1, 'purchase', 100.0000, 0.0000, 100.0000, 500.0000, NULL, NULL, NULL, '', 1, '2026-06-28 11:07:04', 'approved', 'pending', 1, '2026-06-28 11:07:51', NULL, NULL, 0, '2026-06-28 11:07:04', '2026-06-28 11:07:51', 'req_6a41005852bb62.42947788', NULL),
(40, NULL, NULL, 1, 1, 2, 'sale', 2.0000, 4.0000, 2.0000, NULL, NULL, 'ORD-6A4101C509933', 21, NULL, 1, '2026-06-28 11:14:21', 'approved', 'pending', NULL, NULL, NULL, NULL, 1, '2026-06-28 11:14:21', '2026-06-28 11:14:21', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `label` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `module` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
  `tier_id` int NOT NULL,
  `tier_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `price_monthly` decimal(10,2) NOT NULL,
  `price_yearly` decimal(10,2) DEFAULT NULL,
  `max_users` int NOT NULL,
  `features` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `is_trial` tinyint(1) DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `max_branches` int DEFAULT '1'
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
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `category_id` int DEFAULT NULL,
  `subcategory_id` int DEFAULT NULL,
  `brand_id` int DEFAULT NULL,
  `sku` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `unit` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pcs',
  `price` decimal(10,2) DEFAULT '0.00' COMMENT 'Global/base selling price (fallback when branch price is 0)',
  `cost` decimal(10,2) DEFAULT '0.00' COMMENT 'Global/base cost (fallback when branch cost is 0)',
  `quantity` int DEFAULT '0',
  `reorder_level` int DEFAULT '0',
  `discount_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'none',
  `discount_value` decimal(10,2) DEFAULT '0.00',
  `tax_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'exclusive',
  `tax_rate` decimal(5,2) DEFAULT '0.00',
  `barcode_symbology` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `barcode` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `images` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `warranty` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `manufacturer` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `manufactured_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `supplier_id` int DEFAULT NULL,
  `tags` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `weight` decimal(10,2) DEFAULT '0.00',
  `dimensions` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` tinyint(1) DEFAULT '1',
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `sales_channel` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'both'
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
(12, 1, 1, NULL, 2, 'SKU-20260628-T3J8L', 'Iphone 11', 'Iphone-11', 'Brake Pads', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '0R16V519BA', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 1, '2026-06-28 11:02:06', 0, '2026-06-28 11:02:06', 'both'),
(13, 14, 8, NULL, 8, 'SKU-20260909-HE59N', 'Castrol G7X 4L', 'castrol-g7x-4l', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '212CSOI4QL', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:15:42', 0, '2026-09-09 09:15:42', 'both'),
(14, 14, 9, NULL, 0, 'SKU-20260909-DGPQ9', 'Air filter 17801- 15070', 'air-filter-17801--15070', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', 'I9ATSGWXPQ', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:30:03', 0, '2026-09-09 09:30:03', 'both'),
(15, 14, 9, NULL, 0, 'SKU-20260909-PV2O4', 'Air Filter- 17801-BZ080', 'air-filter--17801-bz080', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:32:18', 0, '2026-09-09 09:32:18', 'both'),
(17, 14, 8, NULL, 8, 'SKU-20260909-GBWBO', 'Castrol G7X 4L', 'castrol-g7x-4l-1', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'QOHC30GSIM', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:35:29', 0, '2026-09-09 09:35:29', 'both'),
(19, 14, 9, NULL, 0, 'SKU-20260909-TFI7A', 'Air Filter 17801-21060', 'air-filter-17801-21060', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:37:23', 0, '2026-09-09 09:37:23', 'both'),
(20, 14, 9, NULL, 0, 'SKU-20260909-M35DW', 'Air Filter 16546-4AOOL', 'air-filter-16546-4aool', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:40:15', 0, '2026-09-09 09:40:15', 'both'),
(21, 14, 9, NULL, 0, 'SKU-20260909-K67T4', 'Air Filter 16546-ED500', 'air-filter-16546-ed500', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:41:59', 0, '2026-09-09 09:41:59', 'both'),
(22, 14, 9, NULL, 0, 'SKU-20260909-2NHMT', 'Air Filter 17801-21050', 'air-filter-17801-21050', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:42:54', 0, '2026-09-09 09:42:54', 'both'),
(23, 14, 9, NULL, 0, 'SKU-20260909-OB5CX', 'Air Filter 17801-22020', 'air-filter-17801-22020', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:52:52', 0, '2026-09-09 09:52:52', 'both'),
(24, 14, 9, NULL, 0, 'SKU-20260909-4TARH', 'Air Filter 17801-11090', 'air-filter-17801-11090', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:55:00', 0, '2026-09-09 09:55:00', 'both'),
(26, 14, 9, NULL, 0, 'SKU-20260909-7QZWM', 'Air Filter16546-V0100', 'air-filter16546-v0100', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 09:58:53', 0, '2026-09-09 09:58:53', 'both'),
(27, 14, 9, NULL, 0, 'SKU-20260909-10WZ8', 'Air Filter 17801-21030', 'air-filter-17801-21030', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 10:00:07', 0, '2026-09-09 10:00:07', 'both'),
(28, 14, 9, NULL, 0, 'SKU-20260909-MY9XW', 'Air Filter 13780-68H00', 'air-filter-13780-68h00', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 10:01:24', 0, '2026-09-09 10:01:24', 'both'),
(29, 14, 9, NULL, 0, 'SKU-20260909-JQCO4', 'Air Filter13780-85K00', 'air-filter13780-85k00', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 10:02:18', 0, '2026-09-09 10:02:18', 'both'),
(30, 14, 9, NULL, 0, 'SKU-20260909-3EVVT', 'Air Filter 16546-73C10', 'air-filter-16546-73c10', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 10:07:24', 0, '2026-09-09 10:07:24', 'both'),
(31, 14, 9, NULL, 0, 'SKU-20260909-JTFIY', 'Air Filter 16546-AA090', 'air-filter-16546-aa090', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 10:08:13', 0, '2026-09-09 10:08:13', 'both'),
(32, 14, 8, 0, 8, 'SKU-20260909-RGMUK', 'Castrol GTX', 'castrol-gtx', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 10:11:28', 21, '2026-09-09 10:13:20', 'both'),
(33, 14, 8, NULL, 8, 'SKU-20260909-UKXOM', 'Castrol  SAE40', 'castrol-sae40', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 10:12:44', 0, '2026-09-09 10:12:44', 'both'),
(34, 14, 8, NULL, 10, 'SKU-20260909-20W0A', 'Caltex SAE 40', 'caltex-sae-40', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 11:52:35', 0, '2026-09-09 11:52:35', 'both'),
(35, 14, 8, NULL, 13, 'SKU-20260909-CRQIJ', 'Enoc Protec X-Treme', 'enoc-protec-x-treme', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 12:35:40', 0, '2026-09-09 12:35:40', 'both'),
(36, 14, 8, NULL, 14, 'SKU-20260909-TBJ0Z', 'Enoc Kuwa Supreme 9130', 'enoc-kuwa-supreme-9130', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 12:44:47', 0, '2026-09-09 12:44:47', 'both'),
(37, 14, 8, NULL, 15, 'SKU-20260909-CUZ3A', 'Total Classic 51-40', 'total-classic-51-40', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 12:56:45', 0, '2026-09-09 12:56:45', 'both'),
(38, 14, 8, NULL, 18, 'SKU-20260909-RXGYD', 'Toyota SN/CF GF-5', 'toyota-sncf-gf-5', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 13:05:15', 0, '2026-09-09 13:05:15', 'both'),
(39, 14, 8, NULL, 19, 'SKU-20260909-I623L', 'Vulcan 770X 15W-40', 'vulcan-770x-15w-40', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 13:11:04', 0, '2026-09-09 13:11:04', 'both'),
(40, 14, 8, 15, 21, 'SKU-20260910-O8CWF', 'Shell Helix Ultra 5w-40', 'shell-helix-ultra-5w-40', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 14:48:34', 21, '2026-09-09 14:55:00', 'both'),
(41, 14, 15, NULL, 22, 'SKU-20260910-5ZOZJ', 'Type T ATF Fluid 08886-81015', 'type-t-atf-fluid-08886-81015', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 15:13:00', 0, '2026-09-09 15:13:00', 'both'),
(42, 14, 15, 0, 23, 'SKU-20260910-MJUQZ', 'Havoline Atf Fluid III 1Litre', 'havoline-atf-fluid-iii', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 15:22:41', 21, '2026-09-09 15:37:13', 'both'),
(43, 14, 15, 0, 24, 'SKU-20260910-DH92F', 'Havoline ATF III 1/2 Litre', 'havoline-atf-iii-12-litre', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 15:27:25', 21, '2026-09-09 15:40:47', 'both'),
(45, 14, 15, 0, 25, 'SKU-20260910-4Z4YA', 'Gear Oil / CC 1/2 Litre', 'gear-oil-cc', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 16:06:42', 21, '2026-09-09 16:39:30', 'both'),
(46, 14, 15, NULL, 26, 'SKU-20260910-X28KG', 'Gear Oil / CC 1 Litre', 'gear-oil-cc-1-litre', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 16:21:47', 0, '2026-09-09 16:21:47', 'both'),
(47, 14, 16, 0, 27, 'SKU-20260910-AP2S0', 'Water Pump 17400-85A00', 'water-pump-17400-85a00', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 16:30:15', 21, '2026-09-09 16:30:51', 'both'),
(48, 14, 9, NULL, 0, 'SKU-20260910-MXBGB', 'Air Filter 13780-B2050', 'air-filter-13780-b2050', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 16:45:49', 0, '2026-09-09 16:45:49', 'both'),
(49, 14, 16, NULL, 28, 'SKU-20260910-84ZQS', 'Luxin Water Pump GWS 43A ', 'luxin-water-pump-gws-43a-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 17:02:28', 0, '2026-09-09 17:02:28', 'both'),
(50, 14, 16, 0, 29, 'SKU-20260910-RWI37', 'Luxin Water Pump 17400-50821', 'luxin-water-pump-17400-50821', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 17:05:18', 21, '2026-09-09 17:09:32', 'both'),
(51, 14, 17, NULL, 30, 'SKU-20260910-LMIUC', 'Fuel Pump 23220-74021', 'fuel-pump-23220-74021', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-09 17:14:59', 0, '2026-09-09 17:14:59', 'both'),
(53, 14, 18, 0, 31, 'SKU-20260910-7EOJ9', 'Hub Bearing 43402-77A01', 'hub-bearing-43402-77A01', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-09 17:33:51', 21, '2026-09-09 17:40:07', 'both'),
(54, 14, 18, NULL, 32, 'SKU-20260910-S4B0T', 'Bearing Release 23265-64P00 Suzuki', 'bearing-release-23265-64p00-suzuki', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 08:40:07', 0, '2026-09-10 08:40:07', 'both'),
(55, 14, 18, NULL, 33, 'SKU-20260910-D3R22', 'Bearing Release 48 RCT3303', 'bearing-release-48-rct3303', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 08:47:13', 0, '2026-09-10 08:47:13', 'both'),
(56, 14, 18, NULL, 34, 'SKU-20260910-WGXBS', 'Bearing Tensioner NSK 17540-68H00-908', 'bearing-tensioner-nsk-17540-68h00-908', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 08:56:46', 0, '2026-09-10 08:56:46', 'both'),
(57, 14, 18, NULL, 0, 'SKU-20260910-RBTPR', 'Pivot Bearing', 'pivot-bearing', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:02:20', 0, '2026-09-10 09:02:20', 'both'),
(58, 14, 18, NULL, 35, 'SKU-20260910-D6599', 'Axel Bearing Koyo 32BCV07', 'axel-bearing-koyo-32bcv07', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:18:55', 0, '2026-09-10 09:18:55', 'both'),
(59, 14, 18, NULL, 36, 'SKU-20260910-0N07L', 'Axel Bearing Koyo M12649/10', 'axel-bearing-koyo-m1264910', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:29:14', 0, '2026-09-10 09:29:14', 'both'),
(60, 14, 18, NULL, 37, 'SKU-20260910-LZ0FT', 'Axel Bearing Koyo LM48548/10', 'axel-bearing-koyo-lm4854810', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:31:24', 0, '2026-09-10 09:31:24', 'both'),
(61, 14, 18, NULL, 38, 'SKU-20260910-FS3N2', 'Axel Bearing  JTEKT 6308-2RS (02409)', 'axel-bearing-jtekt-6308-2rs-02409', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:33:56', 0, '2026-09-10 09:33:56', 'both'),
(62, 14, 18, NULL, 39, 'SKU-20260910-UBI2U', 'Axel Bearing Koyo 6306-2RS (R2212)', 'axel-bearing-koyo-6306-2rs-r2212', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:36:02', 0, '2026-09-10 09:36:02', 'both'),
(63, 14, 18, NULL, 40, 'SKU-20260910-Q3UFE', 'Axel Bearing  JTE.KT 6207-2RS', 'axel-bearing-jtekt-6207-2rs', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:38:07', 0, '2026-09-10 09:38:07', 'both'),
(64, 14, 8, NULL, 41, 'SKU-20260910-PUALA', 'Oil Filter 90915-1001/03001', 'oil-filter-90915-100103001', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:49:16', 0, '2026-09-10 09:49:16', 'both'),
(65, 14, 8, NULL, 42, 'SKU-20260910-YKFO9', 'Oil Filter 04152-37010', 'oil-filter-04152-37010', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:50:31', 0, '2026-09-10 09:50:31', 'both'),
(66, 14, 8, NULL, 43, 'SKU-20260910-9TF37', 'Oil Filter 15208-65F00', 'oil-filter-15208-65f00', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 09:52:02', 0, '2026-09-10 09:52:02', 'both'),
(67, 14, 15, NULL, 44, 'SKU-20260910-P8QN7', 'Total Brake fluid - HBF 4 - 250Ml', 'total-brake-fluid---hbf-4---250ml', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:18:09', 0, '2026-09-10 10:18:09', 'both'),
(68, 14, 15, NULL, 45, 'SKU-20260910-GKAPL', 'Total Brake fluid - HBF 4 - 500Ml', 'total-brake-fluid-hbf-4-500ml', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:19:00', 0, '2026-09-10 10:19:00', 'both'),
(69, 14, 20, NULL, 46, 'SKU-20260910-S3OLS', 'Carb/Choke  Cleaner 250Ml', 'carbchoke-cleaner-250ml', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:31:27', 0, '2026-09-10 10:31:27', 'both'),
(70, 14, 20, NULL, 47, 'SKU-20260910-OC8JJ', 'Carb/Choke  Cleaner 120Ml', 'carbchoke-cleaner-120ml', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:32:35', 0, '2026-09-10 10:32:35', 'both'),
(71, 14, 21, NULL, 48, 'SKU-20260910-QFZ3K', 'Radiator Coolant 1Litre', 'radiator-coolant-1litre', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:41:25', 0, '2026-09-10 10:41:25', 'both'),
(72, 14, 21, NULL, 49, 'SKU-20260910-X7UEY', 'Radiator Coolant 5Litre', 'radiator-coolant-5litre', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:42:18', 0, '2026-09-10 10:42:18', 'both'),
(73, 14, 21, NULL, 50, 'SKU-20260910-KPR29', 'Radiator Coolant 443ML', 'radiator-coolant-443ml', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:43:20', 0, '2026-09-10 10:43:20', 'both'),
(74, 14, 22, NULL, 51, 'SKU-20260910-FBCUF', 'Silicone Sealant 280Ml', 'silicone-sealant-280ml', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:48:18', 0, '2026-09-10 10:48:18', 'both'),
(75, 14, 22, NULL, 52, 'SKU-20260910-I9QQV', 'P.T.F.E Thread Seal Tape 12Meters', 'ptfe-thread-seal-tape-12meters', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 10:56:22', 0, '2026-09-10 10:56:22', 'both'),
(76, 14, 22, NULL, 53, 'SKU-20260910-J6PC5', 'PVC Electrical Insulating Tape 10 Yards', 'pvc-electrical-insulating-tape-10-yards', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 11:00:59', 0, '2026-09-10 11:00:59', 'both'),
(77, 14, 22, NULL, 54, 'SKU-20260910-FUI1T', 'Hi Temp RTV Gasket Maker 17g', 'hi-temp-rtv-gasket-maker-17g', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 11:27:56', 0, '2026-09-10 11:27:56', 'both'),
(78, 14, 22, NULL, 55, 'SKU-20260910-Y1E1Y', 'Grey HI- Temp RTV Silicone Maker 15g', 'grey-hi-temp-rtv-silicone-maker-15g', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 11:41:37', 0, '2026-09-10 11:41:37', 'both'),
(79, 14, 24, NULL, 56, 'SKU-20260910-AUI60', 'Luxin Lower Ball Joint 45201-68H00', 'luxin-lower-ball-joint-45201-68h00', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 12:12:46', 0, '2026-09-10 12:12:46', 'both'),
(80, 14, 24, NULL, 57, 'SKU-20260910-ZQPAD', 'Luxin Lower Ball Joint 45700-52R00', 'luxin-lower-ball-joint-45700-52r00', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 12:16:05', 0, '2026-09-10 12:16:05', 'both'),
(81, 14, 25, 0, 58, 'SKU-20260910-55H9H', 'Luxin Front Arm Bushing 45540-68K00', 'luxin-front-arm-bushing-45540-68k00', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 13:17:37', 21, '2026-09-10 13:21:56', 'both'),
(82, 14, 26, NULL, 0, 'SKU-20260910-3CT6J', 'Fly Wheel - Manual', 'fly-wheel-manual', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'UJ099F27Y3', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:33:03', 0, '2026-09-10 13:33:03', 'both'),
(83, 14, 27, NULL, 0, 'SKU-20260910-66B87', 'Engine R06', 'engine-r06', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'R4BA2WNNC8', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:33:26', 0, '2026-09-10 13:33:26', 'both'),
(84, 14, 27, NULL, 0, 'SKU-20260910-Z9U4H', 'Engine K6A', 'engine-k6a', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '3JWIHEQ4U5', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:33:59', 0, '2026-09-10 13:33:59', 'both'),
(85, 14, 27, NULL, 0, 'SKU-20260910-RTQT0', 'Engine KF DAIHATSU', 'engine-kf-daihatsu', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'ZLKCDWPRZP', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:34:24', 0, '2026-09-10 13:34:24', 'both'),
(86, 14, 28, NULL, 0, 'SKU-20260910-2BKR3', 'R06 Automatic Gear Box', 'r06-automatic-gear-box', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DFO5SICBKE', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:35:16', 0, '2026-09-10 13:35:16', 'both'),
(87, 14, 28, NULL, 0, 'SKU-20260910-7OLX0', 'R06 Manual Gear Box', 'r06-manual-gear-box', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'TL2L0LJO4C', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:38:36', 0, '2026-09-10 13:38:36', 'both'),
(88, 14, 28, NULL, 0, 'SKU-20260910-K52PD', 'R06 Semi-Auto Gear Box', 'r06-semi-auto-gear-box', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'TDMSGSEZ3T', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:39:13', 0, '2026-09-10 13:39:13', 'both'),
(89, 14, 28, NULL, 0, 'SKU-20260910-AE1KJ', 'K6A Manual Gear Box', 'k6a-manual-gear-box', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'OO49OSNB2O', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:39:38', 0, '2026-09-10 13:39:38', 'both'),
(90, 14, 28, NULL, 0, 'SKU-20260910-JUGPH', 'K6A Automatic Gear Box', 'k6a-automatic-gear-box', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'P4KUUC93F7', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:40:05', 0, '2026-09-10 13:40:05', 'both'),
(91, 14, 28, NULL, 0, 'SKU-20260910-087KQ', 'KF Manual Gear Box', 'kf-manual-gear-box', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'AV4JD5K1PB', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:40:31', 0, '2026-09-10 13:40:31', 'both'),
(92, 14, 28, NULL, 0, 'SKU-20260910-MP3SW', 'KF Automatic Gear Box', 'kf-automatic-gear-box', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SU1C6IEHA1', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:40:48', 0, '2026-09-10 13:40:48', 'both'),
(93, 14, 29, NULL, 0, 'SKU-20260910-YWBS7', 'Gear Cable - Manual', 'gear-cable-manual', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'QXKQ5U6ZQP', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:41:47', 0, '2026-09-10 13:41:47', 'both'),
(94, 14, 29, NULL, 0, 'SKU-20260910-9HJT4', 'Gear Cable - Automatic', 'gear-cable-automatic', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '78FS3DCJP5', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:42:03', 0, '2026-09-10 13:42:03', 'both'),
(95, 14, 29, NULL, 0, 'SKU-20260910-NWFZU', 'Clutch Cable - Manual', 'clutch-cable-manual', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'MIOJE8JUXH', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:43:51', 0, '2026-09-10 13:43:51', 'both'),
(96, 14, 26, NULL, 0, 'SKU-20260910-1MEUL', 'Water Pipes', 'water-pipes', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '180UXLGFXY', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:44:09', 0, '2026-09-10 13:44:09', 'both'),
(97, 14, 30, NULL, 0, 'SKU-20260910-OBTVS', 'Door Locks', 'door-locks', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SRRJM0W0N0', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:45:51', 0, '2026-09-10 13:45:51', 'both'),
(98, 14, 30, NULL, 0, 'SKU-20260910-KFT4T', 'Boot Locks', 'boot-locks', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'FWTU75NPJ8', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:46:14', 0, '2026-09-10 13:46:14', 'both'),
(99, 14, 30, NULL, 0, 'SKU-20260910-1L7WY', 'Android Car System', 'android-car-system', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'KUXVLS8QQQ', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:46:34', 0, '2026-09-10 13:46:34', 'both'),
(100, 14, 31, NULL, 0, 'SKU-20260910-UEQWT', 'Car Jerk', 'car-jerk', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SOHK24WKQL', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:47:32', 0, '2026-09-10 13:47:32', 'both'),
(101, 14, 30, NULL, 0, 'SKU-20260910-G3BCA', 'Rear Reflectors', 'rear-reflectors', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'BPS9P88MG0', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:49:55', 0, '2026-09-10 13:49:55', 'both'),
(102, 14, 30, NULL, 0, 'SKU-20260910-1HD33', 'Front Reflectors', 'front-reflectors', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VTDXN377A1', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:50:18', 0, '2026-09-10 13:50:18', 'both'),
(103, 14, 30, NULL, 0, 'SKU-20260910-MBC74', 'Horn', 'horn', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'F2X2IPHJES', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:50:41', 0, '2026-09-10 13:50:41', 'both'),
(104, 14, 30, NULL, 0, 'SKU-20260910-C9VCQ', 'Side Mirror', 'side-mirror', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'LBGKC7ZMF8', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:51:04', 0, '2026-09-10 13:51:04', 'both'),
(105, 14, 30, 43, 0, 'SKU-20260910-0WVZY', 'DA17 Front WindScreen', 'front-windscreen', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 13:52:00', 21, '2026-09-10 13:52:54', 'both'),
(106, 14, 30, 43, 0, 'SKU-20260910-XE1KC', 'DA17 Rear WindScreen', 'da17-rear-windscreen', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '40W4ONYKQ3', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 13:53:43', 21, '2026-09-10 14:59:05', 'both'),
(107, 14, 30, 43, 0, 'SKU-20260910-VL37H', 'DA64 Rear WindScreen', 'da64-rear-windscreen', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'MA2YP7SXI0', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 13:54:27', 21, '2026-09-10 14:58:52', 'both'),
(108, 14, 30, 43, 0, 'SKU-20260910-3JAET', 'DA64 Front WindScreen', 'da64-front-windscreen', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '9O4QHZMF0N', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 13:54:50', 21, '2026-09-10 14:58:37', 'both'),
(109, 14, 30, 44, 0, 'SKU-20260910-CABG9', 'Front Car Window Screens (Door)', 'front-car-window-screens-door', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'K1Q7DR5VH3', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 13:56:40', 21, '2026-09-10 13:57:26', 'both'),
(110, 14, 30, 44, 0, 'SKU-20260910-XXC6V', 'Back Car Window Screens (Door)', 'back-car-window-screens-door', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '2XE8KKXASJ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 13:58:06', 21, '2026-09-10 14:58:18', 'both'),
(111, 14, 30, NULL, 0, 'SKU-20260910-3C86R', 'Side Fits', 'side-fits', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '77WVNFN3ZD', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:58:40', 0, '2026-09-10 13:58:40', 'both'),
(112, 14, 30, NULL, 0, 'SKU-20260910-EMT8Q', 'Wind Breaker', 'wind-breaker', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'COPK1CBNHM', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, NULL, 1, 21, '2026-09-10 13:59:30', 0, '2026-09-10 13:59:30', 'both'),
(113, 14, 26, 45, 0, 'SKU-20260910-7UDBV', 'DA17 - 64P01 Radiator', 'da17-64p01-radiator', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'Z9E82KGUQN', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:00:57', 21, '2026-09-10 14:01:36', 'both'),
(114, 14, 26, 45, 0, 'SKU-20260910-B8LVA', 'DA64 - 68H00 Radiator', 'da64-68h00-radiator', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XQ6TC9O312', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:02:22', 21, '2026-09-10 14:57:49', 'both'),
(115, 14, 26, 46, 0, 'SKU-20260910-Q9OZJ', '64P01 Differential', '64p01-differential', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'D6T1RPP4WH', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:03:26', 21, '2026-09-10 14:57:23', 'both'),
(116, 14, 26, 46, 0, 'SKU-20260910-C7VR8', '68H00 Differential', '68h00-differential', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'L65JX46WO0', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:03:50', 21, '2026-09-10 14:57:08', 'both'),
(117, 14, 26, 46, 0, 'SKU-20260910-ESFDL', 'DAIHATSU Differential', 'daihatsu-differential', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'RK9UM1TS7Y', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:04:13', 21, '2026-09-10 14:56:54', 'both'),
(118, 14, 26, 47, 0, 'SKU-20260910-05FSF', '64P01 Propeller', '64p01-propeller', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'D2X1HD3ZVJ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:05:15', 21, '2026-09-10 14:56:39', 'both'),
(119, 14, 26, 47, 0, 'SKU-20260910-JPQ7G', '68H00 Propeller', '68h00-propeller', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'R5DO1UTNHJ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:05:47', 21, '2026-09-10 14:56:25', 'both'),
(120, 14, 26, 47, 0, 'SKU-20260910-M94LD', 'DAIHATSU Propeller', 'daihatsu-propeller', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '1OMFGT368N', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:06:10', 21, '2026-09-10 14:56:10', 'both'),
(121, 14, 31, 48, 0, 'SKU-20260910-YZVPC', '8mm L Box Spanner', '8mm-l-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VFWP1LJ4HF', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:07:54', 21, '2026-09-10 14:55:50', 'both'),
(122, 14, 31, 48, 0, 'SKU-20260910-2ZP02', '10mm L Box Spanner', '10mm-l-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'EGPQETFA1C', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:08:21', 21, '2026-09-10 14:55:38', 'both'),
(123, 14, 31, 48, 0, 'SKU-20260910-VWLPV', '12mm L Box Spanner', '12mm-l-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '5Z85T13HQ1', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:08:41', 21, '2026-09-10 14:55:22', 'both'),
(124, 14, 31, 48, 0, 'SKU-20260910-F4UG7', '14mm L Box Spanner', '14mm-l-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '467MYL9I86', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:09:02', 21, '2026-09-10 14:55:11', 'both'),
(126, 14, 31, 48, 0, 'SKU-20260910-VW2A9', '17mm L Box Spanner', '17mm-l-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '5M33KSL1Y8', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:09:52', 21, '2026-09-10 14:54:54', 'both'),
(127, 14, 31, 48, 0, 'SKU-20260910-OJXQO', '19mm L Box Spanner', '19mm-l-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VYO2H1LM7E', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:10:15', 21, '2026-09-10 14:54:42', 'both'),
(128, 14, 31, 48, 0, 'SKU-20260910-J78CI', '21mm L Box Spanner', '21mm-l-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '6GIRUT92TC', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:10:34', 21, '2026-09-10 14:54:26', 'both'),
(129, 14, 31, 48, 0, 'SKU-20260910-YHMD4', 'Torx Ring Spanner Set', 'torx-ring-spanner-set', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'FD8H8AGMYT', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:18:35', 21, '2026-09-10 14:54:13', 'both'),
(130, 14, 31, 48, 0, 'SKU-20260910-GSH9Y', '8mm Box 1/2 Short Sleeve', '8mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'Q7PY82E6XH', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:19:15', 21, '2026-09-10 14:54:00', 'both'),
(131, 14, 31, 48, 0, 'SKU-20260910-C0V3F', '10mm Box 1/2 Short Sleeve', '10mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'ESNPPIYQXV', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:19:38', 21, '2026-09-10 14:53:49', 'both'),
(132, 14, 31, 48, 0, 'SKU-20260910-2UCAI', '12mm Box 1/2 Short Sleeve', '12mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'YEW6ZTKV33', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:19:56', 21, '2026-09-10 14:53:36', 'both'),
(133, 14, 31, 48, 0, 'SKU-20260910-3AACV', '13mm Box 1/2 Short Sleeve', '13mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'WG7WZJS1IJ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:20:14', 21, '2026-09-10 14:53:25', 'both'),
(134, 14, 31, 48, 0, 'SKU-20260910-NMTDZ', '14mm Box 1/2 Short Sleeve', '14mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'D9S6CG4NDZ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:20:39', 21, '2026-09-10 14:53:13', 'both'),
(135, 14, 31, 48, 0, 'SKU-20260910-H1H2H', '16mm Box 1/2 Short Sleeve', '16mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'EUODV5QHK2', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:20:57', 21, '2026-09-10 14:53:00', 'both'),
(136, 14, 31, 48, 0, 'SKU-20260910-JDM5X', '17mm Box 1/2 Short Sleeve', '17mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VCJ0L3ZGXF', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:21:16', 21, '2026-09-10 14:52:49', 'both'),
(137, 14, 31, 48, 0, 'SKU-20260910-9AK4P', '19mm Box 1/2 Short Sleeve', '19mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'UJHRV7LXN1', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:21:35', 21, '2026-09-10 14:52:38', 'both'),
(138, 14, 31, 48, 0, 'SKU-20260910-PKX4W', '21mm Box 1/2 Short Sleeve', '21mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '09ASYOHV6L', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:21:51', 21, '2026-09-10 14:52:25', 'both'),
(139, 14, 31, 48, 0, 'SKU-20260910-1WO6P', '22mm Box 1/2 Short Sleeve', '22mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '620AAFF095', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:22:10', 21, '2026-09-10 14:52:10', 'both'),
(140, 14, 31, 48, 0, 'SKU-20260910-EQXE1', '24mm Box 1/2 Short Sleeve', '24mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'JRFRRCMJI6', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:22:39', 21, '2026-09-10 14:51:47', 'both'),
(141, 14, 31, 48, 0, 'SKU-20260910-LR1MC', '27mm Box 1/2 Short Sleeve', '27mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'D6RANPEREG', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:22:56', 21, '2026-09-10 14:51:35', 'both'),
(142, 14, 31, 48, 0, 'SKU-20260910-CQ2ME', '30mm Box 1/2 Short Sleeve', '30mm-box-12-short-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '3ATAIHCJY4', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:23:15', 21, '2026-09-10 14:51:22', 'both'),
(143, 14, 31, 48, 0, 'SKU-20260910-IHR08', '8mm Box 1/2 Long Sleeve', '8mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DP8SSMDRCO', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:23:46', 21, '2026-09-10 14:51:10', 'both'),
(144, 14, 31, 48, 0, 'SKU-20260910-FZWOB', '10mm Box 1/2 Long Sleeve', '10mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '65D4GKSGFJ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:24:03', 21, '2026-09-10 14:51:00', 'both'),
(145, 14, 31, 48, 0, 'SKU-20260910-U16W9', '12mm Box 1/2 Long Sleeve', '12mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'NDV1W47CU6', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:24:26', 21, '2026-09-10 14:50:48', 'both'),
(146, 14, 31, 48, 0, 'SKU-20260910-SB15V', '13mm Box 1/2 Long Sleeve', '13mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'S4KQDHAFT1', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:24:47', 21, '2026-09-10 14:49:27', 'both'),
(147, 14, 31, 48, 0, 'SKU-20260910-FSTDG', '14mm Box 1/2 Long Sleeve', '14mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'E4ZJOW5AWX', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:25:05', 21, '2026-09-10 14:48:53', 'both'),
(148, 14, 31, 48, 0, 'SKU-20260910-11Y6D', '16mm Box 1/2 Long Sleeve', '16mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '31ET07TUZ5', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:25:26', 21, '2026-09-10 14:48:32', 'both'),
(149, 14, 31, 48, 0, 'SKU-20260910-ONY22', '17mm Box 1/2 Long Sleeve', '17mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '6JAUD3WOEX', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:25:49', 21, '2026-09-10 14:48:19', 'both'),
(150, 14, 31, 48, 0, 'SKU-20260910-HEUP2', '19mm Box 1/2 Long Sleeve', '19mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DA2AKHNO1A', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:26:08', 21, '2026-09-10 14:48:05', 'both'),
(151, 14, 31, 48, 0, 'SKU-20260910-JJ5UK', '21mm Box 1/2 Long Sleeve', '21mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'MNWZS419OO', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:26:28', 21, '2026-09-10 14:47:48', 'both'),
(152, 14, 31, 48, 0, 'SKU-20260910-AKTCQ', '22mm Box 1/2 Long Sleeve', '22mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '2UG2WV4WPS', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:26:46', 21, '2026-09-10 14:47:35', 'both'),
(153, 14, 31, 48, 0, 'SKU-20260910-02Z05', '24mm Box 1/2 Long Sleeve', '24mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'OLPYDKH0HC', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:27:04', 21, '2026-09-10 14:47:21', 'both'),
(154, 14, 31, 48, 0, 'SKU-20260910-IP119', '27mm Box 1/2 Long Sleeve', '27mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'IGM6T7NUU2', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:27:25', 21, '2026-09-10 14:47:04', 'both'),
(155, 14, 31, 48, 0, 'SKU-20260910-RYYFF', '30mm Box 1/2 Long Sleeve', '30mm-box-12-long-sleeve', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '60L4V3CWKL', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 14:27:49', 21, '2026-09-10 14:46:26', 'both'),
(156, 14, 31, 48, NULL, 'SKU-20260910-DFWS7', '8mm Box 1/4 Long Sleeve Spanner', '8mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '8A4GSCDOWG', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:01:49', 21, '2026-09-10 15:01:49', 'both'),
(157, 14, 31, 48, NULL, 'SKU-20260910-03DJJ', '10mm Box 1/4 Long Sleeve Spanner', '10mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'P531ZLG48Y', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:03:50', 21, '2026-09-10 15:03:50', 'both'),
(158, 14, 31, 48, NULL, 'SKU-20260910-X9FGX', '12mm Box 1/4 Long Sleeve Spanner', '12mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DZ19BVIP8P', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:04:14', 21, '2026-09-10 15:04:14', 'both'),
(159, 14, 31, 48, NULL, 'SKU-20260910-7PI5K', '14mm Box 1/4 Long Sleeve Spanner', '14mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'JEIHSKWMJU', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:04:43', 21, '2026-09-10 15:04:43', 'both'),
(160, 14, 31, 48, NULL, 'SKU-20260910-NCV1Q', '13mm Box 1/4 Long Sleeve Spanner', '13mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DAHGN9A15W', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:05:08', 21, '2026-09-10 15:05:08', 'both'),
(161, 14, 31, 48, NULL, 'SKU-20260910-2DZ9M', '16mm Box 1/4 Long Sleeve Spanner', '16mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'O6L0UNPLS9', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:05:34', 21, '2026-09-10 15:05:34', 'both'),
(162, 14, 31, 48, NULL, 'SKU-20260910-TEPI8', '17mm Box 1/4 Long Sleeve Spanner', '17mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SMKSUJXZ2W', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:07:29', 21, '2026-09-10 15:07:29', 'both'),
(163, 14, 31, 48, NULL, 'SKU-20260910-IV7GB', '19mm Box 1/4 Long Sleeve Spanner', '19mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '1BFMJU31B6', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:07:53', 21, '2026-09-10 15:07:53', 'both'),
(164, 14, 31, 48, NULL, 'SKU-20260910-I6T8M', '21mm Box 1/4 Long Sleeve Spanner', '21mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'QJ5K4CM0GZ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:08:14', 21, '2026-09-10 15:08:14', 'both'),
(165, 14, 31, 48, NULL, 'SKU-20260910-1I9PY', '22mm Box 1/4 Long Sleeve Spanner', '22mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'AS75SATC9Y', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:08:36', 21, '2026-09-10 15:08:36', 'both'),
(166, 14, 31, 48, NULL, 'SKU-20260910-9LCTQ', '24mm Box 1/4 Long Sleeve Spanner', '24mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'MCEH9YOBRJ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:08:59', 21, '2026-09-10 15:08:59', 'both'),
(167, 14, 31, 48, NULL, 'SKU-20260910-E47QN', '27mm Box 1/4 Long Sleeve Spanner', '27mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'M7LYWK4TQJ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:09:17', 21, '2026-09-10 15:09:17', 'both'),
(168, 14, 31, 48, NULL, 'SKU-20260910-IDURA', '30mm Box 1/4 Long Sleeve Spanner', '30mm-box-14-long-sleeve-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'Z3R1DFW8R1', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:09:38', 21, '2026-09-10 15:09:38', 'both'),
(169, 14, 31, 48, NULL, 'SKU-20260910-WEDLW', '8mm Box 1/2 Long Sleeve Spline Spanner', '8mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '6Z80NY769M', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:10:51', 21, '2026-09-10 15:10:51', 'both'),
(170, 14, 31, 48, NULL, 'SKU-20260910-0V4KI', '10mm Box 1/2 Long Sleeve Spline Spanner', '10mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'T9O1M5JEB7', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:11:06', 21, '2026-09-10 15:11:06', 'both');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `subcategory_id`, `brand_id`, `sku`, `name`, `slug`, `description`, `unit`, `price`, `cost`, `quantity`, `reorder_level`, `discount_type`, `discount_value`, `tax_type`, `tax_rate`, `barcode_symbology`, `barcode`, `images`, `warranty`, `manufacturer`, `manufactured_date`, `expiry_date`, `supplier_id`, `tags`, `weight`, `dimensions`, `status`, `created_by`, `created_at`, `updated_by`, `updated_at`, `sales_channel`) VALUES
(171, 14, 31, 48, NULL, 'SKU-20260910-26Z2L', '12mm Box 1/2 Long Sleeve Spline Spanner', '12mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'I1SQKBOFUF', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:11:27', 21, '2026-09-10 15:11:27', 'both'),
(172, 14, 31, 48, NULL, 'SKU-20260910-A95Q3', '13mm Box 1/2 Long Sleeve Spline Spanner', '13mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '2WPHIQPJ01', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:11:44', 21, '2026-09-10 15:11:44', 'both'),
(173, 14, 31, 48, NULL, 'SKU-20260910-RZ9ZE', '14mm Box 1/2 Long Sleeve Spline Spanner', '14mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '84R5SXWJFN', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:12:04', 21, '2026-09-10 15:12:04', 'both'),
(174, 14, 31, 48, NULL, 'SKU-20260910-AJBO8', '16mm Box 1/2 Long Sleeve Spline Spanner', '16mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '461441618245', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:12:28', 21, '2026-09-10 15:12:28', 'both'),
(175, 14, 31, 48, NULL, 'SKU-20260910-J5CSZ', '17mm Box 1/2 Long Sleeve Spline Spanner', '17mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'ean-13', '7441910884985', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:12:56', 21, '2026-09-10 15:12:56', 'both'),
(176, 14, 31, 48, NULL, 'SKU-20260910-QHAJH', '19mm Box 1/2 Long Sleeve Spline Spanner', '19mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YCD7UYPG0Z', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:13:16', 21, '2026-09-10 15:13:16', 'both'),
(177, 14, 31, 48, NULL, 'SKU-20260910-3HBF8', '21mm Box 1/2 Long Sleeve Spline Spanner', '21mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '7ENKHCHK2C', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:13:33', 21, '2026-09-10 15:13:33', 'both'),
(178, 14, 31, 48, NULL, 'SKU-20260910-DKT71', '22mm Box 1/2 Long Sleeve Spline Spanner', '22mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'DV5I4Q9X5N', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:14:04', 21, '2026-09-10 15:14:04', 'both'),
(179, 14, 31, 48, NULL, 'SKU-20260910-1OXVH', '24mm Box 1/2 Long Sleeve Spline Spanner', '24mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'MN9QJBENCO', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:14:27', 21, '2026-09-10 15:14:27', 'both'),
(180, 14, 31, 48, NULL, 'SKU-20260910-U1D1T', '27mm Box 1/2 Long Sleeve Spline Spanner', '27mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'X9XNXRQAKT', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:14:47', 21, '2026-09-10 15:14:47', 'both'),
(181, 14, 31, 48, NULL, 'SKU-20260910-W2UPZ', '30mm Box 1/2 Long Sleeve Spline Spanner', '30mm-box-12-long-sleeve-spline-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YLE7PKHG0W', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:15:13', 21, '2026-09-10 15:15:13', 'both'),
(182, 14, 31, 48, NULL, 'SKU-20260910-5NNMZ', '1/2 M-10 Box Spanner', '12-m-10-box-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'ean-13', '0416047563178', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:16:12', 21, '2026-09-10 15:16:12', 'both'),
(183, 14, 31, 48, NULL, 'SKU-20260910-M56XZ', '8mm Combine Fixed Spanner', '8mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'W48RH3HL9G', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:17:10', 21, '2026-09-10 15:17:10', 'both'),
(184, 14, 31, 48, NULL, 'SKU-20260910-02X42', '10mm Combine Fixed Spanner', '10mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'LHTAF7NAJQ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:17:28', 21, '2026-09-10 15:17:28', 'both'),
(185, 14, 31, 48, NULL, 'SKU-20260910-UQI8R', '12mm Combine Fixed Spanner', '12mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'C4KHOE4EAZ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:17:48', 21, '2026-09-10 15:17:48', 'both'),
(186, 14, 31, 48, NULL, 'SKU-20260910-I7VFL', '14mm Combine Fixed Spanner', '14mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'WYGDN1MGK9', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:18:05', 21, '2026-09-10 15:18:05', 'both'),
(187, 14, 31, 48, NULL, 'SKU-20260910-EZB6Y', '16mm Combine Fixed Spanner', '16mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '6KX18RFOGP', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:18:25', 21, '2026-09-10 15:18:25', 'both'),
(188, 14, 31, 48, NULL, 'SKU-20260910-ZKEQ8', '18mm Combine Fixed Spanner', '18mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'BFTV5R1AYV', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:18:50', 21, '2026-09-10 15:18:50', 'both'),
(189, 14, 31, 48, NULL, 'SKU-20260910-5VO7L', '20mm Combine Fixed Spanner', '20mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'CAFSRQLE1H', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:19:07', 21, '2026-09-10 15:19:07', 'both'),
(190, 14, 31, 48, NULL, 'SKU-20260910-67X36', '22mm Combine Fixed Spanner', '22mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '922115050889', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:19:29', 21, '2026-09-10 15:19:29', 'both'),
(191, 14, 31, 48, NULL, 'SKU-20260910-YSAF9', '24mm Combine Fixed Spanner', '24mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '2KPJG4N5Z9', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:19:48', 21, '2026-09-10 15:19:48', 'both'),
(192, 14, 31, 48, NULL, 'SKU-20260910-7KMB0', '25mm Combine Fixed Spanner', '25mm-combine-fixed-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'ean-13', '5087418555303', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:20:09', 21, '2026-09-10 15:20:09', 'both'),
(193, 14, 31, 48, NULL, 'SKU-20260910-HJ2PI', '8mm Ring Spanner', '8mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'UDQ93N6L2S', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:20:52', 21, '2026-09-10 15:20:52', 'both'),
(194, 14, 31, 48, NULL, 'SKU-20260910-252DX', '10mm Ring Spanner', '10mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'LM80TPNCG2', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:21:11', 21, '2026-09-10 15:21:11', 'both'),
(195, 14, 31, 48, NULL, 'SKU-20260910-54D01', '12mm Ring Spanner', '12mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'SK37BQ0JLV', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:21:33', 21, '2026-09-10 15:21:33', 'both'),
(196, 14, 31, 48, NULL, 'SKU-20260910-9MDVL', '14mm Ring Spanner', '14mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'L0KC87IN9L', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:22:01', 21, '2026-09-10 15:22:01', 'both'),
(197, 14, 31, 48, NULL, 'SKU-20260910-LI1FU', '16mm Ring Spanner', '16mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '6LUUSQPA9L', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:22:19', 21, '2026-09-10 15:22:19', 'both'),
(198, 14, 31, 48, NULL, 'SKU-20260910-NK0W4', '18mm Ring Spanner', '18mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'IZFCJC4LW6', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:22:36', 21, '2026-09-10 15:22:36', 'both'),
(199, 14, 31, 48, NULL, 'SKU-20260910-1IN38', '20mm Ring Spanner', '20mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'GWTTXLZCKX', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:22:55', 21, '2026-09-10 15:22:55', 'both'),
(200, 14, 31, 48, NULL, 'SKU-20260910-QH6I2', '22mm Ring Spanner', '22mm-ring-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'TM54COYKU4', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:23:12', 21, '2026-09-10 15:23:12', 'both'),
(201, 14, 31, 48, NULL, 'SKU-20260910-1IODJ', 'Handle 1/2 Spanner', 'handle-12-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '552724269817', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:24:37', 21, '2026-09-10 15:24:37', 'both'),
(202, 14, 31, 48, NULL, 'SKU-20260910-2BOAC', 'Handle 1/4 Spanner', 'handle-14-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '678676815985', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:24:55', 21, '2026-09-10 15:24:55', 'both'),
(203, 14, 31, 48, NULL, 'SKU-20260910-JHZH8', 'Ratchet Handle', 'ratchet-handle', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'ZUCULIMC8U', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:25:36', 21, '2026-09-10 15:25:36', 'both'),
(204, 14, 31, 48, NULL, 'SKU-20260910-6NWEQ', '1/2 Extension Handle (Small)', '12-extension-handle-small', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'T6JTNPYD4M', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:26:31', 21, '2026-09-10 15:26:31', 'both'),
(205, 14, 31, 48, NULL, 'SKU-20260910-78ZVX', '1/4 Extension Handle (Small)', '14-extension-handle-small', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '903656006306', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:26:51', 21, '2026-09-10 15:26:51', 'both'),
(206, 14, 31, 48, NULL, 'SKU-20260910-YY6U6', '1/2 Extension Handle (Long)', '12-extension-handle-long', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '47HD9FIIZK', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:27:27', 21, '2026-09-10 15:27:27', 'both'),
(207, 14, 31, 48, NULL, 'SKU-20260910-X2G7H', '1/4 Extension Handle (Long)', '14-extension-handle-long', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'OIWPTT43FH', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 15:28:00', 21, '2026-09-10 15:28:00', 'both'),
(208, 14, 31, 49, 0, 'SKU-20260910-05459', 'Nozzle Pliers', 'nozzle-pliers', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'D2R9MJN4ZW', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 15:29:26', 21, '2026-09-10 15:30:08', 'both'),
(209, 14, 31, 50, 0, 'SKU-20260910-GUMM9', 'RN Key Set', 'rn-key-set', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '5MDYX7TQWS', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-10 15:32:40', 21, '2026-09-10 15:34:23', 'both'),
(210, 14, 31, 50, NULL, 'SKU-20260910-JRW9B', '1.5mm RN Key', '15mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '6RMFXP5HAX', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:45:49', 21, '2026-09-10 17:45:49', 'both'),
(211, 14, 31, 50, NULL, 'SKU-20260910-VVX4F', '2.5mm RN Key', '25mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '66A5XRB6DI', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:46:06', 21, '2026-09-10 17:46:06', 'both'),
(212, 14, 31, 50, NULL, 'SKU-20260910-JQRCI', '2mm RN Key', '2mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XBB6OBRUMX', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:46:30', 21, '2026-09-10 17:46:30', 'both'),
(213, 14, 31, 50, NULL, 'SKU-20260910-M9AIJ', '3mm RN Key', '3mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'WL5CSJ9Y7A', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:46:58', 21, '2026-09-10 17:46:58', 'both'),
(214, 14, 31, 50, NULL, 'SKU-20260910-N910Y', '4mm RN Key', '4mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'PSZCBLDAO9', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:47:20', 21, '2026-09-10 17:47:20', 'both'),
(215, 14, 31, 50, NULL, 'SKU-20260910-MBRQA', '5mm RN Key', '5mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XV5RUTSCKK', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:47:39', 21, '2026-09-10 17:47:39', 'both'),
(216, 14, 31, 50, NULL, 'SKU-20260910-A8QNY', '6mm RN Key', '6mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '314130857800', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:48:06', 21, '2026-09-10 17:48:06', 'both'),
(217, 14, 31, 50, NULL, 'SKU-20260910-NNMD4', '8mm RN Key', '8mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '843666231384', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:48:25', 21, '2026-09-10 17:48:25', 'both'),
(218, 14, 31, 50, NULL, 'SKU-20260910-NJ5XF', '10mm RN Key', '10mm-rn-key', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'MB85SC2G0V', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:48:48', 21, '2026-09-10 17:48:48', 'both'),
(219, 14, 31, NULL, NULL, 'SKU-20260910-7TQA2', 'Sensor Box 22', 'sensor-box-22', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:50:17', 21, '2026-09-10 17:50:17', 'both'),
(220, 14, 31, NULL, NULL, 'SKU-20260910-GRT0N', 'Pipe Range LP-22', 'pipe-range-lp-22', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'ean-13', '8909086826981', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:50:44', 21, '2026-09-10 17:50:44', 'both'),
(221, 14, 31, 51, NULL, 'SKU-20260910-6Q4E3', 'Cable Tie 8 x 400mm', 'cable-tie-8-x-400mm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'PDRAANRZXI', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:52:20', 21, '2026-09-10 17:52:20', 'both'),
(222, 14, 31, 51, NULL, 'SKU-20260910-BVZZL', 'Cable Tie 5 x 200mm', 'cable-tie-5-x-200mm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'ean-13', '2277452838101', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:52:57', 21, '2026-09-10 17:52:57', 'both'),
(223, 14, 31, 51, NULL, 'SKU-20260910-SFRQM', 'Cable Tie 8 x 500mm', 'cable-tie-8-x-500mm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '7E4WVJLHOP', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 17:53:26', 21, '2026-09-10 17:53:26', 'both'),
(224, 14, 25, 37, 59, 'SKU-20260911-RMMAX', 'RBI Arm Bushing 48654-0D040', 'rbi-arm-bushing-48654-0d040', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 21:12:10', 21, '2026-09-10 21:12:10', 'both'),
(225, 14, 25, 37, 60, 'SKU-20260911-SMZ1M', 'RBI Arm Bushing 48655-12170', 'rbi-arm-bushing-48655-12170', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 21:17:13', 21, '2026-09-10 21:17:13', 'both'),
(226, 14, 25, 37, 61, 'SKU-20260911-3OOUL', 'RBI Arm Bushing 48655-0D060', 'rbi-arm-bushing-48655-0d060', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 21:19:00', 21, '2026-09-10 21:19:00', 'both'),
(227, 14, 25, 37, 62, 'SKU-20260911-RMB8S', 'Bushing 46202-68H50', 'bushing-46202-68h50', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 21:21:00', 21, '2026-09-10 21:21:00', 'both'),
(228, 14, 25, 37, 63, 'SKU-20260911-W1NUV', 'D-Bush', 'd-bush-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 21:22:10', 21, '2026-09-10 21:22:10', 'both'),
(229, 14, 26, 52, 64, 'SKU-20260911-U2TZT', 'Luxin Engine Mounting L 11610-68H00', 'luxin-engine-mounting-l-11610-68h00-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 21:34:38', 21, '2026-09-10 21:34:38', 'both'),
(230, 14, 26, 52, 65, 'SKU-20260911-CH0Y0', 'Luxin Engine Mounting R 11610-68H00', 'luxin-engine-mounting-r-11610-68h00-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-10 21:36:53', 21, '2026-09-10 21:36:53', 'both'),
(231, 14, 32, 53, 66, 'SKU-20260911-3JG8G', 'Luxin Valve Cover Gasket 11189-67H12', 'luxin-valve-cover-gasket-11189-67h12', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 06:16:42', 21, '2026-09-11 06:16:42', 'both'),
(232, 14, 32, 53, 67, 'SKU-20260911-QUR9J', 'Luxin Top Cover Gasket 11189-67H12', 'luxin-top-cover-gasket-11189-67h12', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 06:17:30', 21, '2026-09-11 06:17:30', 'both'),
(233, 14, 32, 54, 68, 'SKU-20260911-EOWIR', 'Suzuki Full Gasket Set 11141-50MA0', 'suzuki-full-gasket-set-11141-50ma0', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 06:21:56', 21, '2026-09-11 06:21:56', 'both'),
(234, 14, 32, 55, 69, 'SKU-20260911-CCNSB', 'Tong Hong Engine Head Gasket KF-FE-QS9000', 'tong-hong-engine-head-gasket-kf-fe-qs9000', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 06:30:07', 21, '2026-09-11 06:30:07', 'both'),
(235, 14, 32, 55, 70, 'SKU-20260911-FI570', 'Suzuki Head Gasket  11141-78F00 (ModelK6A)', 'suzuki-head-gasket-11141-78f00-modelk6a', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 06:34:52', 21, '2026-09-11 06:34:52', 'both'),
(236, 14, 33, 56, 72, 'SKU-20260911-JM9ON', 'Radiator Cap', 'radiator-cap', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 06:43:14', 21, '2026-09-11 06:43:14', 'both'),
(237, 14, 33, 57, 73, 'SKU-20260911-PJB8P', 'Engine Cap', 'engine-cap', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 06:44:55', 21, '2026-09-11 06:44:55', 'both'),
(238, 14, 34, 58, 74, 'SKU-20260911-9FGRP', 'Finalike Brake Pad FL 1196', 'finalike-brake-pad-fl-1196', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:31:22', 21, '2026-09-11 07:31:22', 'both'),
(239, 14, 34, 58, 75, 'SKU-20260911-79WPG', 'Lotas Brake Pad KD2540-GDB3219', 'lotas-brake-pad-kd2540-gdb3219', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:34:01', 21, '2026-09-11 07:34:01', 'both'),
(240, 14, 34, 58, 76, 'SKU-20260911-DLDHP', 'Lotas Brake Pad PN2002-D6159', 'lotas-brake-pad-pn2002-d6159', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:35:27', 21, '2026-09-11 07:35:27', 'both'),
(241, 14, 34, 58, 77, 'SKU-20260911-GW6PG', 'Lotas Brake Pad KD3755-D9027', 'lotas-brake-pad-kd3755-d9027', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:36:55', 21, '2026-09-11 07:36:55', 'both'),
(242, 14, 34, 58, 78, 'SKU-20260911-845K9', 'Sasco Brake Pad MD 9074', 'sasco-brake-pad-md-9074', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:39:07', 21, '2026-09-11 07:39:07', 'both'),
(243, 14, 34, 58, 79, 'SKU-20260911-288O7', 'Asimco Brake Pad KD 4731', 'asimco-brake-pad-kd-4731', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:41:06', 21, '2026-09-11 07:41:06', 'both'),
(244, 14, 34, 58, 80, 'SKU-20260911-BW9KT', 'Sasco Brake Pad  D9027', 'sasco-brake-pad-d9027', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:42:41', 21, '2026-09-11 07:42:41', 'both'),
(245, 14, 34, 58, 81, 'SKU-20260911-DIH88', 'Finalike Brake Pad FL 2764', 'finalike-brake-pad-fl-2764', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:44:15', 21, '2026-09-11 07:44:15', 'both'),
(246, 14, 34, 58, 82, 'SKU-20260911-WFSRH', 'Finalike Brake Pad FL 1723', 'finalike-brake-pad-fl-1723', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:45:22', 21, '2026-09-11 07:45:22', 'both'),
(247, 14, 34, 58, 83, 'SKU-20260911-LBKVN', 'Finalike Brake Pad FL 2701', 'finalike-brake-pad-fl-2701', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:46:29', 21, '2026-09-11 07:46:29', 'both'),
(248, 14, 34, 58, 84, 'SKU-20260911-CH4VQ', 'Finalike Brake Pad FL 2776', 'finalike-brake-pad-fl-2776', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:47:47', 21, '2026-09-11 07:47:47', 'both'),
(249, 14, 34, 58, 85, 'SKU-20260911-BDLN4', 'Finalike Brake Pad FL 2086', 'finalike-brake-pad-fl-2086', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:48:39', 21, '2026-09-11 07:48:39', 'both'),
(250, 14, 34, 58, 86, 'SKU-20260911-BZ0LW', 'Finalike Brake Pad FL 2754', 'finalike-brake-pad-fl-2754', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:49:35', 21, '2026-09-11 07:49:35', 'both'),
(251, 14, 34, 58, 87, 'SKU-20260911-F7Y16', 'Finalike Brake Pad FL 2541', 'finalike-brake-pad-fl-2541', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:50:33', 21, '2026-09-11 07:50:33', 'both'),
(252, 14, 34, 58, 88, 'SKU-20260911-CJ9D3', 'Finalike Brake Pad FL 1787', 'finalike-brake-pad-fl-1787', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:51:34', 21, '2026-09-11 07:51:34', 'both'),
(253, 14, 34, 58, 89, 'SKU-20260911-V0DWJ', 'Finalike Brake Pad FL 2780', 'finalike-brake-pad-fl-2780', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:52:58', 21, '2026-09-11 07:52:58', 'both'),
(254, 14, 34, 58, 90, 'SKU-20260911-4VGH1', 'Varsani VBL Brake Pad 15220 AF  FF', 'varsani-vbl-brake-pad-15220-af-ff', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:55:17', 21, '2026-09-11 07:55:17', 'both'),
(255, 14, 34, 59, 91, 'SKU-20260911-EM7M3', 'Lotas Brake Shoe K2342A', 'lotas-brake-shoe-k2342a', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 07:58:58', 21, '2026-09-11 07:58:58', 'both'),
(256, 14, 35, 60, 92, 'SKU-20260911-K36AM', 'RBI  Link ASSY Stabilizer Link 54618-ED00A', 'rbi-link-assy-stabilizer-link-54618-ed00a', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 08:09:27', 21, '2026-09-11 08:09:27', 'both'),
(257, 14, 35, 60, 93, 'SKU-20260911-ODHR1', 'RBI  Link ASSY Stabilizer Link  Small 48820-47010', 'rbi-link-assy-stabilizer-link-small-48820-47010', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 08:12:08', 21, '2026-09-11 08:12:08', 'both'),
(258, 14, 36, 61, 94, 'SKU-20260911-KBHCZ', '555 Rack End', '555-rack-end', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 08:15:58', 21, '2026-09-11 08:15:58', 'both'),
(259, 14, 37, 62, 95, 'SKU-20260911-M61EB', '555 Tie Rod End SE-3601R', '555-tie-rod-end-se-3601r', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 08:30:14', 21, '2026-09-11 08:30:14', 'both'),
(260, 14, 37, 62, 96, 'SKU-20260911-VLKU3', '555 Tie Rod End SE-3681', '555-tie-rod-end-se-3681', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 08:31:13', 21, '2026-09-11 08:31:13', 'both'),
(261, 14, 38, 63, 97, 'SKU-20260911-95EMY', 'AISIN Clutch Cover/ Pressure Plate CTX066', 'aisin-clutch-cover-pressure-plate-ctx066', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 08:58:04', 21, '2026-09-11 08:58:04', 'both'),
(262, 14, 38, 63, 98, 'SKU-20260911-3XHK5', 'AISIN Clutch Cover/ Pressure Plate CTX064', 'aisin-clutch-cover-pressure-plate-ctx064', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 08:59:38', 21, '2026-09-11 08:59:38', 'both'),
(263, 14, 38, 64, 99, 'SKU-20260911-RGUU8', 'AJM Pressure Plate 22100-78A40', 'ajm-pressure-plate-22100-78a40', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:05:56', 21, '2026-09-11 09:05:56', 'both'),
(264, 14, 38, 65, 100, 'SKU-20260911-WPJ3Y', 'Clutch 22400-68H20', 'clutch-22400-68h20', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:18:25', 21, '2026-09-11 09:18:25', 'both'),
(265, 14, 38, 65, 101, 'SKU-20260911-FHS4R', 'Clutch Look DHD007U', 'clutch-look-dhd007u', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:19:51', 21, '2026-09-11 09:19:51', 'both'),
(266, 14, 39, 66, 102, 'SKU-20260911-8AOQ5', 'AK Products Grease KP3K-30', 'ak-products-grease-kp3k-30', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:38:02', 21, '2026-09-11 09:38:02', 'both'),
(267, 14, 39, 66, 103, 'SKU-20260911-60DPR', 'NLGL3 Grease Starplex -Ep3 500G', 'nlgl3-grease-starplex-ep3-500g', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:41:02', 21, '2026-09-11 09:41:02', 'both'),
(268, 14, 40, 67, 104, 'SKU-20260911-KKM9P', 'KOITO Auto Lamp Bulb H4 (Halogen)', 'koito-auto-lamp-bulb-h4-halogen', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:54:33', 21, '2026-09-11 09:54:33', 'both'),
(269, 14, 40, 68, 105, 'SKU-20260911-3NCJ6', 'KOITO Brake Light  7443-347', 'koito-brake-light-7443-347', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:57:23', 21, '2026-09-11 09:57:23', 'both'),
(270, 14, 40, 69, 106, 'SKU-20260911-6KXSK', 'Parking Bulb T15', 'parking-bulb-t15', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 09:58:49', 21, '2026-09-11 09:58:49', 'both'),
(271, 14, 40, 69, 107, 'SKU-20260911-CSFVW', 'Parking Bulb T10', 'parking-bulb-t10', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 10:01:23', 21, '2026-09-11 10:01:23', 'both'),
(272, 14, 31, 48, NULL, 'SKU-20260911-DPD6L', 'T-8 Spanner', 't-8-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'ZUN7OV92LQ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:00:07', 21, '2026-09-11 11:00:07', 'both'),
(273, 14, 31, 48, NULL, 'SKU-20260911-9382Z', 'T-10 Spanner', 't-10-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'BVHP7F52CU', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:00:26', 21, '2026-09-11 11:00:26', 'both'),
(274, 14, 31, 48, 0, 'SKU-20260911-GFQM4', '8mm Combine Normal Spanner', '8mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'NG3JJZT9SJ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:01:15', 21, '2026-09-11 11:08:01', 'both'),
(275, 14, 31, 48, 0, 'SKU-20260911-JD7IJ', '10mm Combine Normal Spanner', '10mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '44D2K2XF7K', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:01:36', 21, '2026-09-11 11:07:50', 'both'),
(276, 14, 31, 48, 0, 'SKU-20260911-Y0CM1', '12mm Combine Normal Spanner', '12mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YN8CMS1DHZ', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:01:55', 21, '2026-09-11 11:07:40', 'both'),
(277, 14, 31, 48, 0, 'SKU-20260911-HKFQU', '14mm Combine Normal Spanner', '14mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '8DXMU0HA56', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:02:13', 21, '2026-09-11 11:07:29', 'both'),
(278, 14, 31, 48, 0, 'SKU-20260911-M3WTO', '13mm Combine Normal Spanner', '13mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'OSR99WCD99', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:02:47', 21, '2026-09-11 11:07:15', 'both'),
(279, 14, 31, 48, 0, 'SKU-20260911-SD67R', '17mm Combine Normal Spanner', '17mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'WMINNMKP34', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:03:09', 21, '2026-09-11 11:07:04', 'both'),
(280, 14, 31, 48, 0, 'SKU-20260911-EE28R', '19mm Combine Normal Spanner', '19mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '055141209430', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:03:30', 21, '2026-09-11 11:06:53', 'both'),
(281, 14, 31, 48, 0, 'SKU-20260911-D4RYR', '22mm Combine Normal Spanner', '22mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'IXS7X08PHK', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:03:45', 21, '2026-09-11 11:06:37', 'both'),
(282, 14, 31, 48, 0, 'SKU-20260911-ATBLU', '24mm Combine Normal Spanner', '24mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '043421187929', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:04:04', 21, '2026-09-11 11:06:25', 'both'),
(283, 14, 31, 48, 0, 'SKU-20260911-FP63A', '27mm Combine Normal Spanner', '27mm-combine-normal-spannner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'PDMYRC364Y', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:04:31', 21, '2026-09-11 11:06:13', 'both'),
(284, 14, 31, 48, 0, 'SKU-20260911-2UTD5', '8mm Combine Ratchet Spanner', '8mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '5TJ5DXK4Z9', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:05:07', 21, '2026-09-11 11:05:57', 'both'),
(285, 14, 31, 48, NULL, 'SKU-20260911-KMEWB', '10mm Combine Ratchet Spanner', '10mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'FW4T5DA3T0', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:05:34', 21, '2026-09-11 11:05:34', 'both'),
(286, 14, 31, 48, NULL, 'SKU-20260911-2QLA2', '12mm Combine Ratchet Spanner', '12mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VLR75LC4G1', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:08:33', 21, '2026-09-11 11:08:33', 'both'),
(287, 14, 31, 48, NULL, 'SKU-20260911-JZ4BH', '13mm Combine Ratchet Spanner', '13mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'W5USROD3O4', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:08:49', 21, '2026-09-11 11:08:49', 'both'),
(288, 14, 31, 48, NULL, 'SKU-20260911-CVHG5', '14mm Combine Ratchet Spanner', '14mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '513511226680', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:09:09', 21, '2026-09-11 11:09:09', 'both'),
(289, 14, 31, 48, NULL, 'SKU-20260911-IJI9H', '17mm Combine Ratchet Spanner', '17mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'Z1VWHTD3TX', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:09:27', 21, '2026-09-11 11:09:27', 'both'),
(290, 14, 31, 48, NULL, 'SKU-20260911-0MALS', '19mm Combine Ratchet Spanner', '19mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'OANHZPN6JU', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:09:49', 21, '2026-09-11 11:09:49', 'both'),
(291, 14, 31, 48, NULL, 'SKU-20260911-DROIK', '22mm Combine Ratchet Spanner', '22mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'HMNFDFPPWG', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:10:15', 21, '2026-09-11 11:10:15', 'both'),
(292, 14, 31, 48, NULL, 'SKU-20260911-6GCGO', '24mm Combine Ratchet Spanner', '24mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '439019197157', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:10:33', 21, '2026-09-11 11:10:33', 'both'),
(293, 14, 31, 48, NULL, 'SKU-20260911-UPLVZ', '27mm Combine Ratchet Spanner', '27mm-combine-ratchet-spanner', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'F1BUNLFBY1', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:10:54', 21, '2026-09-11 11:10:54', 'both'),
(294, 14, 26, 70, NULL, 'SKU-20260911-IAAEM', '11220-ED00 Engine Mount', '11220-ed00-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '2DOY20I037', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:14:24', 21, '2026-09-11 11:14:24', 'both'),
(295, 14, 26, 70, NULL, 'SKU-20260911-4ZOEQ', '12305-B1013 Engine Mount', '12305-b1013-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'X895TD5ZP5', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:14:55', 21, '2026-09-11 11:14:55', 'both'),
(296, 14, 26, 70, NULL, 'SKU-20260911-A5FNQ', '12371-0M030 Engine Mount', '12371-0m030-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VHXF37Z92J', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:15:31', 21, '2026-09-11 11:15:31', 'both'),
(297, 14, 26, 70, NULL, 'SKU-20260911-6YKW3', '12361-28100 Engine Mount', '12361-28100-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'UARR19XTTW', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:15:59', 21, '2026-09-11 11:15:59', 'both'),
(298, 14, 26, 70, NULL, 'SKU-20260911-8SD41', '12305-21130 Engine Mount', '12305-21130-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SCINDSLIS8', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:16:41', 21, '2026-09-11 11:16:41', 'both'),
(299, 14, 26, 70, NULL, 'SKU-20260911-65J9L', '11360-1H00A Engine Mount', '11360-1h00a-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DR1JE9UE8F', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:17:15', 21, '2026-09-11 11:17:15', 'both'),
(300, 14, 26, 70, NULL, 'SKU-20260911-JDUYG', '12305-37100 Engine Mount', '12305-37100-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'PL1T6R50V7', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:17:44', 21, '2026-09-11 11:17:44', 'both'),
(301, 14, 26, 70, NULL, 'SKU-20260911-2ESZB', '11220-27G00 Engine Mount', '11220-27g00-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'HX2RROFZNU', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:19:04', 21, '2026-09-11 11:19:04', 'both'),
(302, 14, 26, 70, NULL, 'SKU-20260911-9GF3E', '12372 - 0M030 Engine Mount', '12372-0m030-engine-mount', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '1VZAYYIDAP', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:19:43', 21, '2026-09-11 11:19:43', 'both'),
(303, 14, 26, 70, NULL, 'SKU-20260911-WKL6P', '12361-0D030', '12361-0d030', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'TJLQ7ZKFUP', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:20:12', 21, '2026-09-11 11:20:12', 'both'),
(304, 14, 26, 70, NULL, 'SKU-20260911-6FF31', '12305-0M020', '12305-0m020', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'KASQEWOO6T', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:20:44', 21, '2026-09-11 11:20:44', 'both'),
(305, 14, 26, 71, NULL, 'SKU-20260911-Y4AC7', 'Tenzo Spark Plugs', 'tenzo-spark-plugs', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '3NS7MVICIZ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:21:52', 21, '2026-09-11 11:21:52', 'both'),
(306, 14, 26, 71, NULL, 'SKU-20260911-VHZIF', 'NGK Spark Plugs', 'ngk-spark-plugs', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XEAMRJCTOT', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:22:23', 21, '2026-09-11 11:22:23', 'both'),
(307, 14, 41, NULL, NULL, 'SKU-20260911-I77R2', 'DA64 Steering Rack', 'da64-steering-rack', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'NS83H8VVJ6', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:23:59', 21, '2026-09-11 11:23:59', 'both'),
(308, 14, 30, 72, NULL, 'SKU-20260911-VCL9T', '19mm Nuts', '19mm-nuts', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'UUJP9OKKXP', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:26:31', 21, '2026-09-11 11:26:31', 'both'),
(309, 14, 30, 72, NULL, 'SKU-20260911-T6SN7', '21mm Nuts', '21mm-nuts', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'PUXJ84L5NV', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:26:50', 21, '2026-09-11 11:26:50', 'both'),
(310, 14, 31, NULL, NULL, 'SKU-20260911-XOEDD', 'Wheel Stand', 'wheel-stand', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:28:11', 21, '2026-09-11 11:28:11', 'both'),
(311, 14, 26, 73, NULL, 'SKU-20260911-Y7K9H', 'DAIHATSU Starter', 'daihatsu-starter', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '5PX52VPASO', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:30:11', 21, '2026-09-11 11:30:11', 'both'),
(312, 14, 26, 73, NULL, 'SKU-20260911-340DA', 'DA17 Starter', 'da17-starter', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VSQAU7NJQM', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:30:31', 21, '2026-09-11 11:30:31', 'both'),
(313, 14, 26, 73, NULL, 'SKU-20260911-UN9S3', 'DA64 Starter', 'da64-starter', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '638WQCWVNW', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:30:55', 21, '2026-09-11 11:30:55', 'both'),
(314, 14, 26, 74, NULL, 'SKU-20260911-E5AAG', 'DAIHATSU Alternator', 'daihatsu-alternator', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'J3UV810IA4', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:31:26', 21, '2026-09-11 11:31:26', 'both'),
(315, 14, 26, 74, NULL, 'SKU-20260911-IL7X7', 'DA17 Alternator', 'da17-alternator', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'EXB1XNUH32', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:31:47', 21, '2026-09-11 11:31:47', 'both'),
(316, 14, 26, 74, NULL, 'SKU-20260911-E52SG', 'DA64 Alternator', 'da64-alternator', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'O74W30PN1N', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:32:13', 21, '2026-09-11 11:32:13', 'both'),
(317, 14, 35, NULL, NULL, 'SKU-20260911-PPU4Q', 'D-Bush Clamp', 'd-bush-clamp', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'PKVN6H2F3Z', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:33:26', 21, '2026-09-11 11:33:26', 'both'),
(318, 14, 34, NULL, NULL, 'SKU-20260911-ZOGC2', 'Back Plate', 'back-plate', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SZPML9MZLE', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:34:21', 21, '2026-09-11 11:34:21', 'both'),
(319, 14, 26, NULL, NULL, 'SKU-20260911-C8E1D', 'Throttle', 'throttle', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '2C7BAM2PX4', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:34:58', 21, '2026-09-11 11:34:58', 'both'),
(320, 14, 26, NULL, NULL, 'SKU-20260911-2D6YX', 'Pulleys', 'pulleys-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SP2UDYGX4Z', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:35:21', 21, '2026-09-11 11:35:21', 'both'),
(321, 14, 26, 75, NULL, 'SKU-20260911-YASWZ', 'DAIHATSU Ignition Coil', 'daihatsu-ignition-coil', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'WMY9NI075X', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:36:23', 21, '2026-09-11 11:36:23', 'both'),
(322, 14, 26, 75, NULL, 'SKU-20260911-OOV7Z', 'DA17 Ignition Coil', 'da17-ignition-coil', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'AFUS38TGN6', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:36:50', 21, '2026-09-11 11:36:50', 'both'),
(323, 14, 26, 75, NULL, 'SKU-20260911-ZS986', 'DA64 Ignition Coil', 'da64-ignition-coil', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '0JTPWDT36E', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:37:19', 21, '2026-09-11 11:37:19', 'both'),
(324, 14, 26, 75, NULL, 'SKU-20260911-79T6B', 'Honda Ignition Coil', 'honda-ignition-coil', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'BBQO2U1S96', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:37:43', 21, '2026-09-11 11:37:43', 'both'),
(325, 14, 30, 76, NULL, 'SKU-20260911-NOZJ1', '41700 - 68H00 Rear Shocks', '41700-68h00-rear-shocks', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '2VT4B4SW8P', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:40:03', 21, '2026-09-11 11:40:03', 'both'),
(326, 14, 30, 76, 0, 'SKU-20260911-MG7W7', 'DA64 - 68H00 Front Shocks', 'da64-68h00-front-shocks', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '6A5B34MCPL', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:40:41', 21, '2026-09-11 11:41:17', 'both'),
(327, 14, 30, 76, NULL, 'SKU-20260911-YYH3Z', 'DA17 - 64P01 Front Shock', 'da17-64p01-front-shock', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YLLEO6XREP', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:42:09', 21, '2026-09-11 11:42:09', 'both'),
(328, 14, 30, 77, 0, 'SKU-20260911-654LE', 'DA17-64P00 Front Arm', 'da17-64p00-front-arm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'FMMDB9CDUO', NULL, '', '', '0000-00-00', '0000-00-00', 0, '', 0.00, '', 1, 21, '2026-09-11 11:44:27', 21, '2026-09-11 11:51:24', 'both'),
(329, 14, 30, 77, NULL, 'SKU-20260911-HZES2', 'DA64-68H00 Front Arm', 'da64-68h00-front-arm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '6BC6PK1FX5', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:44:56', 21, '2026-09-11 11:44:56', 'both'),
(330, 14, 30, 77, NULL, 'SKU-20260911-K2IUR', 'DAIHATSU Front Arm', 'daihatsu-front-arm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '00W9R2ONOA', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:45:25', 21, '2026-09-11 11:45:25', 'both'),
(331, 14, 30, 77, NULL, 'SKU-20260911-XFVYR', 'DA17-64P00 Rear Arm', 'da17-64p00-rear-arm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'G0GPMPAQBC', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:46:48', 21, '2026-09-11 11:46:48', 'both'),
(332, 14, 30, 77, NULL, 'SKU-20260911-8K7ZI', 'DA64-68H00  Rear Arm', 'da64-68h00-rear-arm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'upc-a', '334742598328', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:47:21', 21, '2026-09-11 11:47:21', 'both'),
(333, 14, 30, 77, NULL, 'SKU-20260911-WHUI1', 'DAIHATSU  Rear Arm', 'daihatsu-rear-arm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XGT8WEKHO8', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:47:54', 21, '2026-09-11 11:47:54', 'both'),
(334, 14, 30, 77, NULL, 'SKU-20260911-X1YHO', '54501-1HKOB Front Arm', '54501-1hkob-front-arm', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'S4LXWMXP5P', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:50:13', 21, '2026-09-11 11:50:13', 'both'),
(335, 14, 29, NULL, NULL, 'SKU-20260911-AGE6O', 'Gear Mounting', 'gear-mounting', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '9W6S8N2GYD', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 11:50:35', 21, '2026-09-11 11:50:35', 'both'),
(336, 14, 30, 39, NULL, 'SKU-20260911-RG884', 'Bonnet Lock', 'bonnet-lock', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'QSD8ILDOIH', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:00:28', 21, '2026-09-11 12:00:28', 'both'),
(337, 14, 26, NULL, NULL, 'SKU-20260911-132LF', 'Accelerator Inner Cable', 'accelerator-inner-cable', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'NPQVY7YIW2', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:01:14', 21, '2026-09-11 12:01:14', 'both');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `subcategory_id`, `brand_id`, `sku`, `name`, `slug`, `description`, `unit`, `price`, `cost`, `quantity`, `reorder_level`, `discount_type`, `discount_value`, `tax_type`, `tax_rate`, `barcode_symbology`, `barcode`, `images`, `warranty`, `manufacturer`, `manufactured_date`, `expiry_date`, `supplier_id`, `tags`, `weight`, `dimensions`, `status`, `created_by`, `created_at`, `updated_by`, `updated_at`, `sales_channel`) VALUES
(338, 14, 15, 29, NULL, 'SKU-20260911-QUW26', 'Brake Fluid Bottle', 'brake-fluid-bottle', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'FF1YW5CHR4', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:01:45', 21, '2026-09-11 12:01:45', 'both'),
(339, 14, 30, 78, NULL, 'SKU-20260911-VJQ3S', 'Front Bumper', 'front-bumper', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SA9E458JAH', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:02:45', 21, '2026-09-11 12:02:45', 'both'),
(340, 14, 30, 78, NULL, 'SKU-20260911-LV70O', 'Rear Bumper', 'rear-bumper', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '2PJP9LPBGY', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:03:04', 21, '2026-09-11 12:03:04', 'both'),
(341, 14, 30, NULL, NULL, 'SKU-20260911-VXVPH', 'Front Side Wing', 'front-side-wing', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'Q5AXFEUSBL', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:03:38', 21, '2026-09-11 12:03:38', 'both'),
(342, 14, 30, 79, NULL, 'SKU-20260911-MHF3C', '68H00 2020 Head Lights', '68h00-2020-head-lights', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'SJINR8GIK2', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:04:47', 21, '2026-09-11 12:04:47', 'both'),
(343, 14, 30, 79, NULL, 'SKU-20260911-8QPQS', '64P01 2020 Head Lights', '64p01-2020-head-lights', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'KCLJ40FXRS', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:05:18', 21, '2026-09-11 12:05:18', 'both'),
(344, 14, 30, 80, NULL, 'SKU-20260911-WO2MQ', 'Rear Spring Coils', 'rear-spring-coils', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '0Q9G331S9V', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:06:54', 21, '2026-09-11 12:06:54', 'both'),
(345, 14, 34, NULL, NULL, 'SKU-20260911-EOEHC', 'Front Wheel Disk', 'front-wheel-disk', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '4P60SLSX4S', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:07:41', 21, '2026-09-11 12:07:41', 'both'),
(346, 14, 34, NULL, NULL, 'SKU-20260911-IOUC6', 'Rear Drums', 'rear-drums', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XDR92ELMXY', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:08:02', 21, '2026-09-11 12:08:02', 'both'),
(347, 14, 31, 82, NULL, 'SKU-20260911-25WBV', '40-64mm Hose Clip', '40-64mm-hose-clip', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'VMP7RJ39QA', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:09:37', 21, '2026-09-11 12:09:37', 'both'),
(348, 14, 31, 82, NULL, 'SKU-20260911-HXYMI', '25-38mm Hose Clip', '25-38mm-hose-clip', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '0RTBCI8GHW', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:10:05', 21, '2026-09-11 12:10:05', 'both'),
(349, 14, 31, 82, NULL, 'SKU-20260911-TS44H', '16-32mm Hose Clip', '16-32mm-hose-clip', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '3VYN6R5G7L', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:10:27', 21, '2026-09-11 12:10:27', 'both'),
(350, 14, 31, 82, NULL, 'SKU-20260911-AT5B7', '1\" G Hose Clip', '1-g-hose-clip', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'G8E2S7NRND', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:11:06', 21, '2026-09-11 12:11:06', 'both'),
(351, 14, 31, 82, NULL, 'SKU-20260911-2TT8U', '21-38mm Hose Clip', '21-38mm-hose-clip', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '71L1R0YFBS', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:11:33', 21, '2026-09-11 12:11:33', 'both'),
(352, 14, 30, NULL, NULL, 'SKU-20260911-96P4D', 'KX027-96 Window Switch', 'kx027-96-window-switch', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'PBIHRF6Y2A', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:12:37', 21, '2026-09-11 12:12:37', 'both'),
(353, 14, 31, 50, NULL, 'SKU-20260911-127N5', '12 Pcs Socket Set', '12-pcs-socket-set', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'FKB30FRBXR', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:13:15', 21, '2026-09-11 12:13:15', 'both'),
(354, 14, 30, 83, NULL, 'SKU-20260911-Z8M5I', 'Top Door Slide', 'top-door-slide', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'YV4K115LGM', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:14:39', 21, '2026-09-11 12:14:39', 'both'),
(355, 14, 30, 83, NULL, 'SKU-20260911-34QZT', 'Middle Door Slide', 'middle-door-slide', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '5JIRSWNW9W', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:15:00', 21, '2026-09-11 12:15:00', 'both'),
(356, 14, 30, 84, NULL, 'SKU-20260911-BL4LQ', '14\" Wipers', '14-wipers', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'DNXLQVOEWU', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:15:54', 21, '2026-09-11 12:15:54', 'both'),
(357, 14, 30, 84, NULL, 'SKU-20260911-NSUJJ', '16\" Wipers', '16-wipers', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YTN7YAN0HI', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:16:12', 21, '2026-09-11 12:16:12', 'both'),
(358, 14, 30, 84, NULL, 'SKU-20260911-8T34S', '18\" Wipers', '18-wipers', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'XBCX3ZBVTE', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:16:34', 21, '2026-09-11 12:16:34', 'both'),
(359, 14, 26, 45, NULL, 'SKU-20260911-M0GIU', 'Radiator Cover (Bottom)', 'radiator-cover-bottom', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '9E854KU19U', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:17:08', 21, '2026-09-11 12:17:08', 'both'),
(360, 14, 26, 45, NULL, 'SKU-20260911-8X8IQ', 'Radiator Cover(Top)', 'radiator-covertop', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'CG12TDYPYV', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:17:39', 21, '2026-09-11 12:17:39', 'both'),
(361, 14, 22, 81, 108, 'SKU-20260911-K4ICU', 'Oil Seal TCY 35-62-11/18', 'oil-seal-tcy-35-62-1118', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '-- Select Symbology --', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:17:42', 21, '2026-09-11 12:17:42', 'both'),
(362, 14, 30, 85, NULL, 'SKU-20260911-C4RM9', 'Door Rail', 'door-rail', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'J9FX25ENVE', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:18:45', 21, '2026-09-11 12:18:45', 'both'),
(363, 14, 22, 81, 109, 'SKU-20260911-1YV3Q', 'Oil Seal TCR 25.5-37.5-6', 'oil-seal-tcr-255-375-6', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:19:50', 21, '2026-09-11 12:19:50', 'both'),
(364, 14, 22, 81, 110, 'SKU-20260911-RZG6N', 'Oil Seal HTCR 35-49-6', 'oil-seal-htcr-35-49-6', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:22:08', 21, '2026-09-11 12:22:08', 'both'),
(365, 14, 26, 86, NULL, 'SKU-20260911-3D98V', 'Bosch 5PK940 Fan Belt', 'bosch-5pk940-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'D4GJE8U011', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:22:34', 21, '2026-09-11 12:22:34', 'both'),
(366, 14, 26, 86, NULL, 'SKU-20260911-TAHHH', 'Bosch 5PK975 Fan Belt', 'bosch-5pk975-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'WBC3A4NOBR', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:23:00', 21, '2026-09-11 12:23:00', 'both'),
(367, 14, 26, 86, NULL, 'SKU-20260911-ZR775', 'Bosch 4PK900 Fan Belt', 'bosch-4pk900-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YSB7SELHVA', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:23:23', 21, '2026-09-11 12:23:23', 'both'),
(368, 14, 22, 81, 111, 'SKU-20260911-TCCIC', 'Oil Seal  TC 44-56-8', 'oil-seal-tc-44-56-8', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:23:32', 21, '2026-09-11 12:23:32', 'both'),
(369, 14, 26, 86, NULL, 'SKU-20260911-R96HB', 'Bosch 4PK910 Fan Belt', 'bosch-4pk910-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'D6YRJJQM93', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:23:45', 21, '2026-09-11 12:23:45', 'both'),
(370, 14, 26, 86, NULL, 'SKU-20260911-B86L2', 'Bosch 4PK850 Fan Belt', 'bosch-4pk850-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YXEE9XQLC2', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:24:11', 21, '2026-09-11 12:24:11', 'both'),
(371, 14, 26, 86, NULL, 'SKU-20260911-ACGL5', 'Bosch 5PK980 Fan Belt', 'bosch-5pk980-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'YBCYFLYYLS', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:24:32', 21, '2026-09-11 12:24:32', 'both'),
(372, 14, 26, 86, NULL, 'SKU-20260911-XTN6L', 'Bosch 4PK770 Fan Belt', 'bosch-4pk770-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'B9QRATE9NP', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:25:13', 21, '2026-09-11 12:25:13', 'both'),
(373, 14, 22, 81, 112, 'SKU-20260911-3K1BQ', 'Oil Seal TCY 34-55-9/15', 'oil-seal-tcy-34-55-915', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, '', '', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:25:25', 21, '2026-09-11 12:25:25', 'both'),
(374, 14, 26, 86, NULL, 'SKU-20260911-IWD1H', 'Bosch 4PK720 Fan Belt', 'bosch-4pk720-fan-belt-', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', '3XQ6WYVBYZ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:25:35', 21, '2026-09-11 12:25:35', 'both'),
(375, 14, 30, 87, NULL, 'SKU-20260911-4ZULV', 'Bonnet Cable', 'bonnet-cable', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'A71IUZEIX2', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:29:08', 21, '2026-09-11 12:29:08', 'both'),
(376, 14, 30, 76, NULL, 'SKU-20260911-8W76F', '81850/60 - 68810 Boot Shocks', '8185060-68810-boot-shocks', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'RAR48X6YHI', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:30:13', 21, '2026-09-11 12:30:13', 'both'),
(377, 14, 30, 76, NULL, 'SKU-20260911-9YSZU', '81850 - 64P10 Boot Shocks', '81850-64p10-boot-shocks', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code39', 'U8MNH2QZWY', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:30:40', 21, '2026-09-11 12:30:40', 'both'),
(378, 14, 30, 79, NULL, 'SKU-20260911-1TKOJ', 'Head Light Lens', 'head-light-lens', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', 'PCQ7LE6I5X', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:31:11', 21, '2026-09-11 12:31:11', 'both'),
(379, 14, 30, 79, NULL, 'SKU-20260911-54NEL', 'Tail Lights', 'tail-lights', '', 'pcs', 0.00, 0.00, 0, 0, 'none', 0.00, 'exclusive', 0.00, 'code128', '11UVO7AQKQ', NULL, '', '', NULL, NULL, NULL, '', 0.00, '', 1, 21, '2026-09-11 12:31:40', 21, '2026-09-11 12:31:40', 'both');

-- --------------------------------------------------------

--
-- Table structure for table `product_branch_stocks`
--

CREATE TABLE `product_branch_stocks` (
  `id` bigint NOT NULL,
  `tenant_id` int NOT NULL,
  `product_id` int NOT NULL,
  `location_id` int NOT NULL,
  `quantity` decimal(18,4) DEFAULT '0.0000',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int NOT NULL,
  `product_id` int NOT NULL,
  `filename` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
  `id` bigint NOT NULL,
  `tenant_id` int NOT NULL,
  `product_id` int NOT NULL,
  `location_id` int NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_stocks`
--

CREATE TABLE `product_stocks` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `product_id` int NOT NULL,
  `location_id` int NOT NULL,
  `opening_stock` decimal(18,4) DEFAULT '0.0000',
  `stock_in` decimal(18,4) DEFAULT '0.0000',
  `stock_out` decimal(18,4) DEFAULT '0.0000',
  `current_stock` decimal(18,4) GENERATED ALWAYS AS (((`opening_stock` + `stock_in`) - `stock_out`)) STORED,
  `reorder_level` decimal(18,4) DEFAULT '0.0000',
  `price` decimal(18,4) DEFAULT '0.0000' COMMENT 'Branch-specific selling price. 0 = fall back to products.price',
  `last_price_update` timestamp NULL DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `reserved` decimal(18,4) NOT NULL DEFAULT '0.0000' COMMENT 'Reserved for outstanding orders',
  `allocated` decimal(18,4) NOT NULL DEFAULT '0.0000' COMMENT 'Allocated but not yet shipped',
  `on_hold` decimal(18,4) NOT NULL DEFAULT '0.0000' COMMENT 'Quarantined or on hold',
  `last_cost` decimal(18,4) DEFAULT '0.0000' COMMENT 'Last wholesale cost captured at this branch',
  `valuation_method` enum('FIFO','LIFO','AVG') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'AVG',
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'KES',
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `version` int NOT NULL DEFAULT '1',
  `idempotency_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sync_status` enum('pending','synced','conflict') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'synced',
  `last_sync` timestamp NULL DEFAULT NULL,
  `lot_id` int DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_stocks`
--

INSERT INTO `product_stocks` (`id`, `tenant_id`, `product_id`, `location_id`, `opening_stock`, `stock_in`, `stock_out`, `reorder_level`, `price`, `last_price_update`, `last_updated`, `reserved`, `allocated`, `on_hold`, `last_cost`, `valuation_method`, `currency`, `created_by`, `updated_by`, `deleted_at`, `version`, `idempotency_key`, `sync_status`, `last_sync`, `lot_id`, `updated_at`) VALUES
(1, 1, 1, 2, 0.0000, 37.0000, 35.0000, 15.0000, 50000.0000, '2025-11-10 20:36:27', '2026-06-28 11:14:21', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 2, NULL, 'synced', NULL, NULL, '2026-06-28 11:14:21'),
(2, 1, 2, 2, 0.0000, 15.0000, 15.0000, 10.0000, 400.0000, '2025-10-10 18:40:29', '2026-06-02 14:06:58', 0.0000, 0.0000, 3.0000, 233.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-06-02 17:06:58'),
(5, 1, 8, 1, 0.0000, 80.0000, 0.0000, 0.0000, 20.0000, '2025-10-22 09:31:16', '2025-10-22 09:31:16', 0.0000, 0.0000, 0.0000, 100.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(6, 1, 1, 1, 0.0000, 100.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-01-07 20:38:53', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(7, 1, 1, 4, 0.0000, 100.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-05-31 10:15:49', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-05-31 13:15:49'),
(8, 1, 12, 1, 0.0000, 100.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-06-28 11:07:51', 0.0000, 0.0000, 0.0000, 500.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(9, 14, 47, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-09 16:30:51', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'dcf0536ad92309de', 'synced', NULL, NULL, '2026-09-09 16:30:51'),
(10, 14, 45, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-09 16:39:30', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'e9fe984f5c098065', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(11, 14, 50, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-09 17:09:32', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '382110406935b68c', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(12, 14, 53, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-09 17:40:07', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'da7f0eb8895735f0', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(13, 14, 81, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 13:21:56', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'daaad60fd3b1c3df', 'synced', NULL, NULL, '2026-09-10 13:21:56'),
(14, 14, 105, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 13:52:54', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '9d6839b5dc409812', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(15, 14, 109, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 13:57:26', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '133c8e6c9e265ce8', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(16, 14, 113, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:01:36', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '5ee2544b7bc44df2', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(17, 14, 155, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:46:26', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '82f65754a58e77f8', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(18, 14, 154, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:47:05', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd755659ebba686e2', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(19, 14, 153, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:47:21', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '5feb8ef1f8a7c55c', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(20, 14, 152, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:47:35', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'ed03111038087d1b', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(21, 14, 151, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:47:49', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '951eb275355374de', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(22, 14, 150, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:48:05', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd193a34e3d66cdcc', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(23, 14, 149, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:48:20', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'a41add721f4f9217', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(24, 14, 148, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:48:32', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd1ee211541dabdb2', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(25, 14, 147, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:48:53', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '57f42d70a91f4a53', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(26, 14, 146, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:49:27', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '43b3bb9ce16d7f4e', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(27, 14, 145, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:50:48', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd8cc71af05cd0f81', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(28, 14, 144, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:51:00', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'a1141b718352a930', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(29, 14, 143, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:51:10', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '9fc009b461033d3d', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(30, 14, 142, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:51:22', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '04fbd2fc3d0d6b18', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(31, 14, 141, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:51:35', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '038e6f3f60ed3006', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(32, 14, 140, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:51:47', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '78f160708b3d79a0', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(33, 14, 139, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:52:10', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '085b698684e3fa09', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(34, 14, 138, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:52:25', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '2894dcbf523c159f', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(35, 14, 137, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:52:38', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '2049afbb53a540fa', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(36, 14, 136, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:52:49', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '29413101e7ba0d98', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(37, 14, 135, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:53:00', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '63e8079970146db5', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(38, 14, 134, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:53:13', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '8a92659e84f4aae0', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(39, 14, 133, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:53:25', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '5ebabb413db9a713', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(40, 14, 132, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:53:36', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'bf5dd6f72338ec8c', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(41, 14, 131, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:53:49', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '105358ceabcaf3d0', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(42, 14, 130, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:54:00', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '143b1803954dd073', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(43, 14, 129, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:54:13', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '83ebc8f89d9f9690', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(44, 14, 128, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:54:26', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'e74233d70f915ccd', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(45, 14, 127, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:54:42', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'a1f4debf7183143d', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(46, 14, 126, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:54:54', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '10db7764dd15f1cf', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(47, 14, 124, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:55:11', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '2bfffde4ebc75ed8', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(48, 14, 123, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:55:22', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd0a38d543d0d1493', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(49, 14, 122, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:55:38', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '0283fc021b18af6f', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(50, 14, 121, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:55:50', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd386bc6a80c051cb', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(51, 14, 120, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:56:10', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'f12621aec003891c', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(52, 14, 119, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:56:25', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'c8a4297a46dcc9e4', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(53, 14, 118, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:56:39', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '2c393820cac762c5', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(54, 14, 117, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:56:54', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '99efc2beb9e13c44', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(55, 14, 116, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:57:08', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '70e8843f4fdad328', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(56, 14, 115, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:57:23', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '1312c4ff122f8689', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(57, 14, 114, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:57:49', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'c6a97bddeca8b1b0', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(58, 14, 110, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:58:18', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '328f964eb87b8b20', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(59, 14, 108, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:58:37', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd6eeda82d348b1cb', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(60, 14, 107, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:58:52', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '04130557c3622888', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(61, 14, 106, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 14:59:05', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'eda1a7fe8fc27e61', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(62, 14, 208, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 15:30:08', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'f31f36b15e038849', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(63, 14, 209, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-10 15:34:23', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '26990942808e90a1', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(64, 14, 284, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:05:57', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'b373fff21dd1b2d5', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(65, 14, 283, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:06:13', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '51096eba1524c8f4', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(66, 14, 282, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:06:25', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'f8f39ae39c87901e', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(67, 14, 281, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:06:37', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '7def80db1961c9ca', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(68, 14, 280, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:06:53', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '1f8f14ea43de6e63', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(69, 14, 279, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:07:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, 'd55e7aa937d993b2', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(70, 14, 278, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:07:15', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '323e3b5d6a3e3247', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(71, 14, 277, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:07:29', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '3d91f70aa5e17fcc', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(72, 14, 276, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:07:40', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '6495664052ea4c6b', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(73, 14, 275, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:07:50', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '893b431a566db04f', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(74, 14, 274, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:08:01', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '6b75c517b4d930b9', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(75, 14, 326, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:41:17', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '14661d11f46d294c', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(76, 14, 328, 4, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 11:51:24', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 21, NULL, NULL, 1, '331656f04445592f', 'synced', NULL, NULL, '0000-00-00 00:00:00'),
(77, 1, 5, 1, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(78, 1, 9, 1, 0.0000, 0.0000, 0.0000, 0.0000, 100.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 80.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(79, 1, 10, 1, 0.0000, 0.0000, 0.0000, 0.0000, 45.9900, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 35.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(80, 1, 2, 1, 0.0000, 0.0000, 0.0000, 0.0000, 3000.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(81, 1, 6, 1, 0.0000, 0.0000, 0.0000, 0.0000, 80.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 40.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(82, 1, 7, 1, 0.0000, 0.0000, 0.0000, 0.0000, 2500.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 2000.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(83, 1, 11, 1, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(84, 14, 27, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(85, 14, 34, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(86, 14, 22, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(87, 14, 30, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(88, 14, 24, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(89, 14, 26, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(90, 14, 35, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(91, 14, 37, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(92, 14, 14, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(93, 14, 17, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(94, 14, 13, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(95, 14, 39, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(96, 14, 29, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(97, 14, 31, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(98, 14, 21, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(99, 14, 20, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(100, 14, 28, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(101, 14, 23, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(102, 14, 15, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(103, 14, 32, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(104, 14, 38, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(105, 14, 36, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(106, 14, 19, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(107, 14, 33, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(108, 14, 184, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(109, 14, 153, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(110, 14, 157, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(111, 14, 208, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(112, 14, 118, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(113, 14, 91, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(114, 14, 59, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(115, 14, 170, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(116, 14, 105, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(117, 14, 148, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(118, 14, 102, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(119, 14, 165, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(120, 14, 199, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(121, 14, 201, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(122, 14, 99, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(123, 14, 96, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(124, 14, 179, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(125, 14, 139, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(126, 14, 194, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(127, 14, 171, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(128, 14, 86, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(129, 14, 202, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(130, 14, 161, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(131, 14, 132, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(132, 14, 122, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(133, 14, 133, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(134, 14, 111, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(135, 14, 82, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(136, 14, 177, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(137, 14, 108, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(138, 14, 45, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(139, 14, 195, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(140, 14, 81, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(141, 14, 182, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(142, 14, 189, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(143, 14, 41, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(144, 14, 83, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(145, 14, 190, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(146, 14, 204, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(147, 14, 221, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(148, 14, 205, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(149, 14, 53, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(150, 14, 192, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(151, 14, 87, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(152, 14, 159, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(153, 14, 219, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(154, 14, 113, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(155, 14, 49, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(156, 14, 137, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(157, 14, 94, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(158, 14, 166, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(159, 14, 196, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(160, 14, 66, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(161, 14, 216, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(162, 14, 172, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(163, 14, 89, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(164, 14, 174, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(165, 14, 152, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(166, 14, 47, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(167, 14, 79, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(168, 14, 114, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(169, 14, 222, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(170, 14, 131, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(171, 14, 116, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(172, 14, 104, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(173, 14, 109, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(174, 14, 142, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(175, 14, 55, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(176, 14, 58, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(177, 14, 156, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(178, 14, 43, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(179, 14, 178, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(180, 14, 167, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(181, 14, 112, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(182, 14, 140, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(183, 14, 117, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(184, 14, 187, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(185, 14, 124, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(186, 14, 74, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(187, 14, 61, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(188, 14, 147, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(189, 14, 77, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(190, 14, 144, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(191, 14, 101, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(192, 14, 68, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(193, 14, 220, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(194, 14, 130, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(195, 14, 209, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(196, 14, 135, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(197, 14, 150, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(198, 14, 193, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(199, 14, 164, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(200, 14, 186, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(201, 14, 75, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(202, 14, 168, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(203, 14, 143, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(204, 14, 154, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(205, 14, 163, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(206, 14, 175, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(207, 14, 76, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(208, 14, 128, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(209, 14, 136, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(210, 14, 203, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(211, 14, 151, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(212, 14, 119, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(213, 14, 212, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(214, 14, 210, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(215, 14, 90, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(216, 14, 88, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(217, 14, 98, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(218, 14, 73, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(219, 14, 197, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(220, 14, 51, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(221, 14, 141, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(222, 14, 60, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(223, 14, 183, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(224, 14, 120, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(225, 14, 213, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(226, 14, 103, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(227, 14, 215, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(228, 14, 42, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(229, 14, 92, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(230, 14, 48, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(231, 14, 214, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(232, 14, 160, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(233, 14, 218, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(234, 14, 198, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(235, 14, 134, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(236, 14, 217, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(237, 14, 95, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(238, 14, 40, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(239, 14, 97, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(240, 14, 70, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(241, 14, 127, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(242, 14, 149, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(243, 14, 67, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(244, 14, 138, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(245, 14, 64, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(246, 14, 63, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04');
INSERT INTO `product_stocks` (`id`, `tenant_id`, `product_id`, `location_id`, `opening_stock`, `stock_in`, `stock_out`, `reorder_level`, `price`, `last_price_update`, `last_updated`, `reserved`, `allocated`, `on_hold`, `last_cost`, `valuation_method`, `currency`, `created_by`, `updated_by`, `deleted_at`, `version`, `idempotency_key`, `sync_status`, `last_sync`, `lot_id`, `updated_at`) VALUES
(247, 14, 115, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(248, 14, 71, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(249, 14, 200, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(250, 14, 176, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(251, 14, 57, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(252, 14, 85, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(253, 14, 50, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(254, 14, 155, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(255, 14, 173, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(256, 14, 69, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(257, 14, 54, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(258, 14, 146, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(259, 14, 223, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(260, 14, 162, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(261, 14, 145, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(262, 14, 180, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(263, 14, 62, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(264, 14, 100, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(265, 14, 185, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(266, 14, 107, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(267, 14, 211, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(268, 14, 126, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(269, 14, 123, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(270, 14, 181, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(271, 14, 169, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(272, 14, 56, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(273, 14, 46, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(274, 14, 207, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(275, 14, 72, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(276, 14, 158, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(277, 14, 106, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(278, 14, 110, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(279, 14, 78, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(280, 14, 129, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(281, 14, 65, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(282, 14, 191, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(283, 14, 93, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(284, 14, 206, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(285, 14, 121, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(286, 14, 84, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(287, 14, 188, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(288, 14, 80, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(289, 14, 290, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(290, 14, 353, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(291, 14, 337, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(292, 14, 378, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(293, 14, 363, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(294, 14, 347, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(295, 14, 243, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(296, 14, 320, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(297, 14, 301, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(298, 14, 286, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(299, 14, 351, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(300, 14, 284, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(301, 14, 312, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(302, 14, 355, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(303, 14, 365, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(304, 14, 231, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(305, 14, 373, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(306, 14, 269, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(307, 14, 226, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(308, 14, 262, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(309, 14, 254, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(310, 14, 295, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(311, 14, 375, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(312, 14, 379, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(313, 14, 267, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(314, 14, 328, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(315, 14, 299, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(316, 14, 304, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(317, 14, 292, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(318, 14, 270, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(319, 14, 297, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(320, 14, 324, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(321, 14, 239, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(322, 14, 242, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(323, 14, 266, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(324, 14, 332, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(325, 14, 343, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(326, 14, 298, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(327, 14, 358, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(328, 14, 376, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(329, 14, 360, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(330, 14, 273, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(331, 14, 261, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(332, 14, 352, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(333, 14, 238, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(334, 14, 302, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(335, 14, 377, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(336, 14, 296, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(337, 14, 371, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(338, 14, 335, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(339, 14, 350, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(340, 14, 282, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(341, 14, 370, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(342, 14, 249, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(343, 14, 356, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(344, 14, 244, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(345, 14, 250, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(346, 14, 362, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(347, 14, 319, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(348, 14, 234, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(349, 14, 230, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(350, 14, 248, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(351, 14, 252, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(352, 14, 271, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(353, 14, 288, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(354, 14, 281, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(355, 14, 245, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(356, 14, 240, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(357, 14, 272, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(358, 14, 291, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(359, 14, 316, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(360, 14, 314, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(361, 14, 280, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(362, 14, 255, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(363, 14, 345, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(364, 14, 233, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(365, 14, 251, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(366, 14, 265, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(367, 14, 235, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(368, 14, 283, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(369, 14, 274, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(370, 14, 241, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(371, 14, 277, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(372, 14, 348, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(373, 14, 329, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(374, 14, 307, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(375, 14, 294, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(376, 14, 289, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(377, 14, 315, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(378, 14, 346, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(379, 14, 374, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(380, 14, 275, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(381, 14, 300, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(382, 14, 236, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(383, 14, 287, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(384, 14, 330, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(385, 14, 256, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(386, 14, 361, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(387, 14, 258, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(388, 14, 268, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(389, 14, 285, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(390, 14, 247, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(391, 14, 340, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(392, 14, 359, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(393, 14, 278, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(394, 14, 259, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(395, 14, 326, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(396, 14, 342, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(397, 14, 325, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(398, 14, 357, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(399, 14, 257, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(400, 14, 322, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(401, 14, 237, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(402, 14, 317, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(403, 14, 232, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(404, 14, 338, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(405, 14, 369, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(406, 14, 336, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(407, 14, 263, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(408, 14, 227, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(409, 14, 224, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(410, 14, 364, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(411, 14, 279, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(412, 14, 225, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(413, 14, 309, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(414, 14, 366, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(415, 14, 368, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(416, 14, 349, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(417, 14, 229, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(418, 14, 313, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(419, 14, 293, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(420, 14, 253, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(421, 14, 308, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(422, 14, 306, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(423, 14, 339, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(424, 14, 260, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(425, 14, 341, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(426, 14, 228, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(427, 14, 246, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(428, 14, 333, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(429, 14, 303, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(430, 14, 344, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(431, 14, 264, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(432, 14, 334, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(433, 14, 331, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(434, 14, 310, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(435, 14, 372, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(436, 14, 276, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(437, 14, 305, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(438, 14, 311, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(439, 14, 321, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(440, 14, 327, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(441, 14, 354, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(442, 14, 318, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(443, 14, 367, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04'),
(444, 14, 323, 3, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000, NULL, '2026-09-11 15:54:04', 0.0000, 0.0000, 0.0000, 0.0000, 'AVG', 'KES', 1, 1, NULL, 1, NULL, 'synced', NULL, NULL, '2026-09-11 15:54:04');

-- --------------------------------------------------------

--
-- Table structure for table `product_suppliers`
--

CREATE TABLE `product_suppliers` (
  `id` int NOT NULL,
  `product_id` int NOT NULL,
  `supplier_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `quotation_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quotation_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `payment_terms` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'net_30',
  `customer_id` int DEFAULT NULL,
  `customer_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `subtotal` decimal(15,2) DEFAULT '0.00',
  `tax_amount` decimal(15,2) DEFAULT '0.00',
  `discount` decimal(15,2) DEFAULT '0.00',
  `discount_type` enum('fixed','percentage') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'fixed',
  `total_amount` decimal(15,2) DEFAULT '0.00',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `terms_conditions` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','sent','accepted','rejected','expired','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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
  `id` int NOT NULL,
  `quotation_id` int NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(15,2) NOT NULL DEFAULT '1.00',
  `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tax_rate` decimal(5,2) DEFAULT '0.00',
  `tax_amount` decimal(15,2) DEFAULT '0.00',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `sort_order` int DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `payment_id` int NOT NULL,
  `order_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `refund_amount` decimal(10,2) NOT NULL,
  `refund_method` enum('cash','mpesa','paystack','card','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `processed_by` int DEFAULT NULL,
  `status` enum('pending','approved','completed','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `transaction_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejected_by` int DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `paystack_refund_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'Paystack refund ID',
  `paystack_status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'Paystack refund status',
  `paystack_response` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci COMMENT 'Full Paystack API response',
  `auto_processed` tinyint(1) DEFAULT '0' COMMENT '1 if automatically processed via Paystack'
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
  `id` bigint UNSIGNED NOT NULL,
  `tenant_id` bigint UNSIGNED NOT NULL,
  `location_id` bigint UNSIGNED NOT NULL,
  `return_no` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_no` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_id` bigint UNSIGNED DEFAULT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `product_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `return_qty` int NOT NULL DEFAULT '1',
  `return_condition` enum('damaged','defective','wrong-item','customer-remorse','expired','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'other',
  `return_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `unit_price` decimal(15,2) DEFAULT '0.00',
  `subtotal` decimal(15,2) DEFAULT '0.00',
  `tax` decimal(15,2) DEFAULT '0.00',
  `total` decimal(15,2) DEFAULT '0.00',
  `refund_method` enum('cash','mpesa','card','paystack','wallet','store_credit','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `refund_status` enum('pending','approved','rejected','completed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `processed_by` bigint UNSIGNED DEFAULT NULL,
  `status` enum('pending','approved','rejected','restocked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `restock_status` enum('pending','restocked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `restocked_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `restocked_by` int NOT NULL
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
  `id` bigint UNSIGNED NOT NULL,
  `return_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `product_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `return_qty` int DEFAULT '1',
  `unit_price` decimal(15,2) DEFAULT '0.00',
  `subtotal` decimal(15,2) DEFAULT '0.00',
  `condition` enum('damaged','defective','wrong-item','customer-remorse','expired','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'other'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `tenant_id`, `name`, `status`, `created_at`, `updated_at`) VALUES
(2, 1, 'Cashier', 'active', '2025-09-23 20:54:25', '2025-09-23 22:02:35'),
(5, 1, 'Store Manager', 'active', '2025-10-07 13:39:13', '2025-10-21 08:23:31'),
(6, 1, 'Supervisor', 'active', '2025-10-21 08:08:40', '2025-10-21 08:23:48'),
(7, 0, 'Super Admin', 'active', '2025-12-18 20:11:33', '2025-12-18 20:11:33'),
(12, 13, 'owner', 'active', '2026-06-24 15:27:50', '2026-06-24 15:27:50'),
(13, 1, 'Audit', 'active', '2026-06-28 11:28:21', '2026-06-28 11:28:21'),
(17, 14, 'owner', 'active', '2026-09-09 08:59:56', '2026-09-09 08:59:56');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int NOT NULL,
  `role_id` int NOT NULL,
  `permission_id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `granted` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
(245, 2, 51, 1, 0, '2026-01-26 15:07:45'),
(246, 2, 54, 1, 1, '2026-01-26 15:07:45'),
(247, 2, 55, 1, 0, '2026-01-26 15:07:45'),
(248, 2, 56, 1, 1, '2026-01-26 15:07:45'),
(249, 2, 61, 1, 1, '2026-01-26 15:07:45'),
(250, 2, 52, 1, 1, '2026-01-26 15:07:45'),
(251, 2, 53, 1, 1, '2026-01-26 15:07:45'),
(252, 2, 36, 1, 0, '2026-01-26 15:07:46'),
(253, 2, 39, 1, 1, '2026-01-26 15:07:47'),
(254, 2, 40, 1, 0, '2026-01-26 15:07:47'),
(255, 2, 42, 1, 1, '2026-01-26 15:07:47'),
(256, 2, 41, 1, 1, '2026-01-26 15:07:47'),
(257, 2, 37, 1, 1, '2026-01-26 15:07:47'),
(258, 2, 38, 1, 1, '2026-01-26 15:07:47'),
(259, 2, 20, 1, 0, '2026-01-26 15:07:48'),
(260, 2, 23, 1, 1, '2026-01-26 15:07:48'),
(261, 2, 24, 1, 0, '2026-01-26 15:07:48'),
(262, 2, 63, 1, 1, '2026-01-26 15:07:48'),
(263, 2, 62, 1, 1, '2026-01-26 15:07:48'),
(264, 2, 21, 1, 1, '2026-01-26 15:07:48'),
(265, 2, 22, 1, 1, '2026-01-26 15:07:48'),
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
(418, 12, 51, 13, 1, '2026-06-24 15:27:50'),
(419, 12, 36, 13, 1, '2026-06-24 15:27:50'),
(420, 12, 20, 13, 1, '2026-06-24 15:27:50'),
(421, 12, 114, 13, 1, '2026-06-24 15:27:50'),
(422, 12, 105, 13, 1, '2026-06-24 15:27:50'),
(423, 12, 13, 13, 1, '2026-06-24 15:27:50'),
(424, 12, 31, 13, 1, '2026-06-24 15:27:50'),
(425, 12, 48, 13, 1, '2026-06-24 15:27:50'),
(426, 12, 8, 13, 1, '2026-06-24 15:27:50'),
(427, 12, 25, 13, 1, '2026-06-24 15:27:50'),
(428, 12, 57, 13, 1, '2026-06-24 15:27:50'),
(429, 12, 118, 13, 1, '2026-06-24 15:27:50'),
(430, 12, 43, 13, 1, '2026-06-24 15:27:50'),
(431, 12, 1, 13, 1, '2026-06-24 15:27:50'),
(432, 12, 124, 13, 1, '2026-06-24 15:27:50'),
(433, 12, 81, 13, 1, '2026-06-24 15:27:50'),
(434, 12, 80, 13, 1, '2026-06-24 15:27:50'),
(435, 12, 54, 13, 1, '2026-06-24 15:27:50'),
(436, 12, 92, 13, 1, '2026-06-24 15:27:50'),
(437, 12, 84, 13, 1, '2026-06-24 15:27:50'),
(438, 12, 39, 13, 1, '2026-06-24 15:27:50'),
(439, 12, 23, 13, 1, '2026-06-24 15:27:50'),
(440, 12, 108, 13, 1, '2026-06-24 15:27:50'),
(441, 12, 16, 13, 1, '2026-06-24 15:27:50'),
(442, 12, 34, 13, 1, '2026-06-24 15:27:50'),
(443, 12, 98, 13, 1, '2026-06-24 15:27:50'),
(444, 12, 67, 13, 1, '2026-06-24 15:27:50'),
(445, 12, 11, 13, 1, '2026-06-24 15:27:50'),
(446, 12, 28, 13, 1, '2026-06-24 15:27:50'),
(447, 12, 73, 13, 1, '2026-06-24 15:27:50'),
(448, 12, 121, 13, 1, '2026-06-24 15:27:50'),
(449, 12, 88, 13, 1, '2026-06-24 15:27:50'),
(450, 12, 46, 13, 1, '2026-06-24 15:27:50'),
(451, 12, 4, 13, 1, '2026-06-24 15:27:50'),
(452, 12, 55, 13, 1, '2026-06-24 15:27:50'),
(453, 12, 93, 13, 1, '2026-06-24 15:27:50'),
(454, 12, 85, 13, 1, '2026-06-24 15:27:50'),
(455, 12, 40, 13, 1, '2026-06-24 15:27:50'),
(456, 12, 24, 13, 1, '2026-06-24 15:27:50'),
(457, 12, 109, 13, 1, '2026-06-24 15:27:50'),
(458, 12, 17, 13, 1, '2026-06-24 15:27:50'),
(459, 12, 35, 13, 1, '2026-06-24 15:27:50'),
(460, 12, 99, 13, 1, '2026-06-24 15:27:50'),
(461, 12, 68, 13, 1, '2026-06-24 15:27:50'),
(462, 12, 12, 13, 1, '2026-06-24 15:27:50'),
(463, 12, 29, 13, 1, '2026-06-24 15:27:50'),
(464, 12, 74, 13, 1, '2026-06-24 15:27:50'),
(465, 12, 89, 13, 1, '2026-06-24 15:27:50'),
(466, 12, 47, 13, 1, '2026-06-24 15:27:50'),
(467, 12, 5, 13, 1, '2026-06-24 15:27:50'),
(468, 12, 56, 13, 1, '2026-06-24 15:27:50'),
(469, 12, 42, 13, 1, '2026-06-24 15:27:50'),
(470, 12, 63, 13, 1, '2026-06-24 15:27:50'),
(471, 12, 117, 13, 1, '2026-06-24 15:27:50'),
(472, 12, 110, 13, 1, '2026-06-24 15:27:50'),
(473, 12, 19, 13, 1, '2026-06-24 15:27:50'),
(474, 12, 65, 13, 1, '2026-06-24 15:27:50'),
(475, 12, 50, 13, 1, '2026-06-24 15:27:50'),
(476, 12, 71, 13, 1, '2026-06-24 15:27:50'),
(477, 12, 30, 13, 1, '2026-06-24 15:27:50'),
(478, 12, 76, 13, 1, '2026-06-24 15:27:50'),
(479, 12, 123, 13, 1, '2026-06-24 15:27:50'),
(480, 12, 78, 13, 1, '2026-06-24 15:27:50'),
(481, 12, 7, 13, 1, '2026-06-24 15:27:50'),
(482, 12, 61, 13, 1, '2026-06-24 15:27:50'),
(483, 12, 41, 13, 1, '2026-06-24 15:27:50'),
(484, 12, 62, 13, 1, '2026-06-24 15:27:50'),
(485, 12, 18, 13, 1, '2026-06-24 15:27:50'),
(486, 12, 64, 13, 1, '2026-06-24 15:27:50'),
(487, 12, 69, 13, 1, '2026-06-24 15:27:50'),
(488, 12, 70, 13, 1, '2026-06-24 15:27:50'),
(489, 12, 72, 13, 1, '2026-06-24 15:27:50'),
(490, 12, 75, 13, 1, '2026-06-24 15:27:50'),
(491, 12, 77, 13, 1, '2026-06-24 15:27:50'),
(492, 12, 6, 13, 1, '2026-06-24 15:27:50'),
(493, 12, 134, 13, 1, '2026-06-24 15:27:50'),
(494, 12, 136, 13, 1, '2026-06-24 15:27:50'),
(495, 12, 128, 13, 1, '2026-06-24 15:27:50'),
(496, 12, 79, 13, 1, '2026-06-24 15:27:50'),
(497, 12, 94, 13, 1, '2026-06-24 15:27:50'),
(498, 12, 95, 13, 1, '2026-06-24 15:27:50'),
(499, 12, 133, 13, 1, '2026-06-24 15:27:50'),
(500, 12, 111, 13, 1, '2026-06-24 15:27:50'),
(501, 12, 131, 13, 1, '2026-06-24 15:27:50'),
(502, 12, 129, 13, 1, '2026-06-24 15:27:50'),
(503, 12, 122, 13, 1, '2026-06-24 15:27:50'),
(504, 12, 52, 13, 1, '2026-06-24 15:27:50'),
(505, 12, 90, 13, 1, '2026-06-24 15:27:50'),
(506, 12, 82, 13, 1, '2026-06-24 15:27:50'),
(507, 12, 37, 13, 1, '2026-06-24 15:27:50'),
(508, 12, 104, 13, 1, '2026-06-24 15:27:50'),
(509, 12, 21, 13, 1, '2026-06-24 15:27:50'),
(510, 12, 102, 13, 1, '2026-06-24 15:27:50'),
(511, 12, 115, 13, 1, '2026-06-24 15:27:50'),
(512, 12, 106, 13, 1, '2026-06-24 15:27:50'),
(513, 12, 14, 13, 1, '2026-06-24 15:27:50'),
(514, 12, 103, 13, 1, '2026-06-24 15:27:50'),
(515, 12, 32, 13, 1, '2026-06-24 15:27:50'),
(516, 12, 101, 13, 1, '2026-06-24 15:27:50'),
(517, 12, 96, 13, 1, '2026-06-24 15:27:50'),
(518, 12, 49, 13, 1, '2026-06-24 15:27:50'),
(519, 12, 9, 13, 1, '2026-06-24 15:27:50'),
(520, 12, 26, 13, 1, '2026-06-24 15:27:50'),
(521, 12, 100, 13, 1, '2026-06-24 15:27:50'),
(522, 12, 58, 13, 1, '2026-06-24 15:27:50'),
(523, 12, 119, 13, 1, '2026-06-24 15:27:50'),
(524, 12, 86, 13, 1, '2026-06-24 15:27:50'),
(525, 12, 44, 13, 1, '2026-06-24 15:27:50'),
(526, 12, 2, 13, 1, '2026-06-24 15:27:50'),
(527, 12, 125, 13, 1, '2026-06-24 15:27:50'),
(528, 12, 112, 13, 1, '2026-06-24 15:27:50'),
(529, 12, 60, 13, 1, '2026-06-24 15:27:50'),
(530, 12, 127, 13, 1, '2026-06-24 15:27:50'),
(531, 12, 113, 13, 1, '2026-06-24 15:27:50'),
(532, 12, 132, 13, 1, '2026-06-24 15:27:50'),
(533, 12, 135, 13, 1, '2026-06-24 15:27:50'),
(534, 12, 130, 13, 1, '2026-06-24 15:27:50'),
(535, 12, 53, 13, 1, '2026-06-24 15:27:50'),
(536, 12, 91, 13, 1, '2026-06-24 15:27:50'),
(537, 12, 83, 13, 1, '2026-06-24 15:27:50'),
(538, 12, 38, 13, 1, '2026-06-24 15:27:50'),
(539, 12, 22, 13, 1, '2026-06-24 15:27:50'),
(540, 12, 116, 13, 1, '2026-06-24 15:27:50'),
(541, 12, 107, 13, 1, '2026-06-24 15:27:50'),
(542, 12, 15, 13, 1, '2026-06-24 15:27:50'),
(543, 12, 33, 13, 1, '2026-06-24 15:27:50'),
(544, 12, 97, 13, 1, '2026-06-24 15:27:50'),
(545, 12, 66, 13, 1, '2026-06-24 15:27:50'),
(546, 12, 10, 13, 1, '2026-06-24 15:27:50'),
(547, 12, 27, 13, 1, '2026-06-24 15:27:50'),
(548, 12, 59, 13, 1, '2026-06-24 15:27:50'),
(549, 12, 120, 13, 1, '2026-06-24 15:27:50'),
(550, 12, 87, 13, 1, '2026-06-24 15:27:50'),
(551, 12, 45, 13, 1, '2026-06-24 15:27:50'),
(552, 12, 3, 13, 1, '2026-06-24 15:27:50'),
(553, 12, 126, 13, 1, '2026-06-24 15:27:50'),
(554, 2, 48, 1, 1, '2026-06-28 11:26:31'),
(576, 13, 51, 1, 0, '2026-06-28 11:28:39'),
(577, 13, 54, 1, 1, '2026-06-28 11:28:39'),
(578, 13, 55, 1, 0, '2026-06-28 11:28:39'),
(579, 13, 56, 1, 1, '2026-06-28 11:28:39'),
(580, 13, 61, 1, 1, '2026-06-28 11:28:39'),
(581, 13, 52, 1, 1, '2026-06-28 11:28:39'),
(582, 13, 53, 1, 1, '2026-06-28 11:28:39'),
(583, 13, 36, 1, 0, '2026-06-28 11:28:42'),
(584, 13, 39, 1, 1, '2026-06-28 11:28:42'),
(585, 13, 40, 1, 0, '2026-06-28 11:28:42'),
(586, 13, 42, 1, 1, '2026-06-28 11:28:42'),
(587, 13, 41, 1, 1, '2026-06-28 11:28:42'),
(588, 13, 37, 1, 1, '2026-06-28 11:28:42'),
(589, 13, 38, 1, 1, '2026-06-28 11:28:42'),
(604, 17, 51, 14, 1, '2026-09-09 08:59:56'),
(605, 17, 36, 14, 1, '2026-09-09 08:59:56'),
(606, 17, 20, 14, 1, '2026-09-09 08:59:56'),
(607, 17, 114, 14, 1, '2026-09-09 08:59:56'),
(608, 17, 105, 14, 1, '2026-09-09 08:59:56'),
(609, 17, 13, 14, 1, '2026-09-09 08:59:56'),
(610, 17, 31, 14, 1, '2026-09-09 08:59:56'),
(611, 17, 48, 14, 1, '2026-09-09 08:59:56'),
(612, 17, 8, 14, 1, '2026-09-09 08:59:56'),
(613, 17, 25, 14, 1, '2026-09-09 08:59:56'),
(614, 17, 57, 14, 1, '2026-09-09 08:59:56'),
(615, 17, 118, 14, 1, '2026-09-09 08:59:56'),
(616, 17, 43, 14, 1, '2026-09-09 08:59:56'),
(617, 17, 1, 14, 1, '2026-09-09 08:59:56'),
(618, 17, 124, 14, 1, '2026-09-09 08:59:56'),
(619, 17, 81, 14, 1, '2026-09-09 08:59:56'),
(620, 17, 80, 14, 1, '2026-09-09 08:59:56'),
(621, 17, 54, 14, 1, '2026-09-09 08:59:56'),
(622, 17, 92, 14, 1, '2026-09-09 08:59:56'),
(623, 17, 84, 14, 1, '2026-09-09 08:59:56'),
(624, 17, 39, 14, 1, '2026-09-09 08:59:56'),
(625, 17, 23, 14, 1, '2026-09-09 08:59:56'),
(626, 17, 108, 14, 1, '2026-09-09 08:59:56'),
(627, 17, 16, 14, 1, '2026-09-09 08:59:56'),
(628, 17, 34, 14, 1, '2026-09-09 08:59:56'),
(629, 17, 98, 14, 1, '2026-09-09 08:59:56'),
(630, 17, 67, 14, 1, '2026-09-09 08:59:56'),
(631, 17, 11, 14, 1, '2026-09-09 08:59:56'),
(632, 17, 28, 14, 1, '2026-09-09 08:59:56'),
(633, 17, 73, 14, 1, '2026-09-09 08:59:56'),
(634, 17, 121, 14, 1, '2026-09-09 08:59:56'),
(635, 17, 88, 14, 1, '2026-09-09 08:59:56'),
(636, 17, 46, 14, 1, '2026-09-09 08:59:56'),
(637, 17, 4, 14, 1, '2026-09-09 08:59:56'),
(638, 17, 55, 14, 1, '2026-09-09 08:59:56'),
(639, 17, 93, 14, 1, '2026-09-09 08:59:56'),
(640, 17, 85, 14, 1, '2026-09-09 08:59:56'),
(641, 17, 40, 14, 1, '2026-09-09 08:59:56'),
(642, 17, 24, 14, 1, '2026-09-09 08:59:56'),
(643, 17, 109, 14, 1, '2026-09-09 08:59:56'),
(644, 17, 17, 14, 1, '2026-09-09 08:59:56'),
(645, 17, 35, 14, 1, '2026-09-09 08:59:56'),
(646, 17, 99, 14, 1, '2026-09-09 08:59:56'),
(647, 17, 68, 14, 1, '2026-09-09 08:59:56'),
(648, 17, 12, 14, 1, '2026-09-09 08:59:56'),
(649, 17, 29, 14, 1, '2026-09-09 08:59:56'),
(650, 17, 74, 14, 1, '2026-09-09 08:59:56'),
(651, 17, 89, 14, 1, '2026-09-09 08:59:56'),
(652, 17, 47, 14, 1, '2026-09-09 08:59:56'),
(653, 17, 5, 14, 1, '2026-09-09 08:59:56'),
(654, 17, 56, 14, 1, '2026-09-09 08:59:56'),
(655, 17, 42, 14, 1, '2026-09-09 08:59:56'),
(656, 17, 63, 14, 1, '2026-09-09 08:59:56'),
(657, 17, 117, 14, 1, '2026-09-09 08:59:56'),
(658, 17, 110, 14, 1, '2026-09-09 08:59:56'),
(659, 17, 19, 14, 1, '2026-09-09 08:59:56'),
(660, 17, 65, 14, 1, '2026-09-09 08:59:56'),
(661, 17, 50, 14, 1, '2026-09-09 08:59:56'),
(662, 17, 71, 14, 1, '2026-09-09 08:59:56'),
(663, 17, 30, 14, 1, '2026-09-09 08:59:56'),
(664, 17, 76, 14, 1, '2026-09-09 08:59:56'),
(665, 17, 123, 14, 1, '2026-09-09 08:59:56'),
(666, 17, 78, 14, 1, '2026-09-09 08:59:56'),
(667, 17, 7, 14, 1, '2026-09-09 08:59:56'),
(668, 17, 61, 14, 1, '2026-09-09 08:59:56'),
(669, 17, 41, 14, 1, '2026-09-09 08:59:56'),
(670, 17, 62, 14, 1, '2026-09-09 08:59:56'),
(671, 17, 18, 14, 1, '2026-09-09 08:59:56'),
(672, 17, 64, 14, 1, '2026-09-09 08:59:56'),
(673, 17, 69, 14, 1, '2026-09-09 08:59:56'),
(674, 17, 70, 14, 1, '2026-09-09 08:59:56'),
(675, 17, 72, 14, 1, '2026-09-09 08:59:56'),
(676, 17, 75, 14, 1, '2026-09-09 08:59:56'),
(677, 17, 77, 14, 1, '2026-09-09 08:59:56'),
(678, 17, 6, 14, 1, '2026-09-09 08:59:56'),
(679, 17, 134, 14, 1, '2026-09-09 08:59:56'),
(680, 17, 136, 14, 1, '2026-09-09 08:59:56'),
(681, 17, 128, 14, 1, '2026-09-09 08:59:56'),
(682, 17, 79, 14, 1, '2026-09-09 08:59:56'),
(683, 17, 94, 14, 1, '2026-09-09 08:59:56'),
(684, 17, 95, 14, 1, '2026-09-09 08:59:56'),
(685, 17, 133, 14, 1, '2026-09-09 08:59:56'),
(686, 17, 111, 14, 1, '2026-09-09 08:59:56'),
(687, 17, 131, 14, 1, '2026-09-09 08:59:56'),
(688, 17, 129, 14, 1, '2026-09-09 08:59:56'),
(689, 17, 122, 14, 1, '2026-09-09 08:59:56'),
(690, 17, 52, 14, 1, '2026-09-09 08:59:56'),
(691, 17, 90, 14, 1, '2026-09-09 08:59:56'),
(692, 17, 82, 14, 1, '2026-09-09 08:59:56'),
(693, 17, 37, 14, 1, '2026-09-09 08:59:56'),
(694, 17, 104, 14, 1, '2026-09-09 08:59:56'),
(695, 17, 21, 14, 1, '2026-09-09 08:59:56'),
(696, 17, 102, 14, 1, '2026-09-09 08:59:56'),
(697, 17, 115, 14, 1, '2026-09-09 08:59:56'),
(698, 17, 106, 14, 1, '2026-09-09 08:59:56'),
(699, 17, 14, 14, 1, '2026-09-09 08:59:56'),
(700, 17, 103, 14, 1, '2026-09-09 08:59:56'),
(701, 17, 32, 14, 1, '2026-09-09 08:59:56'),
(702, 17, 101, 14, 1, '2026-09-09 08:59:56'),
(703, 17, 96, 14, 1, '2026-09-09 08:59:56'),
(704, 17, 49, 14, 1, '2026-09-09 08:59:56'),
(705, 17, 9, 14, 1, '2026-09-09 08:59:56'),
(706, 17, 26, 14, 1, '2026-09-09 08:59:56'),
(707, 17, 100, 14, 1, '2026-09-09 08:59:56'),
(708, 17, 58, 14, 1, '2026-09-09 08:59:56'),
(709, 17, 119, 14, 1, '2026-09-09 08:59:56'),
(710, 17, 86, 14, 1, '2026-09-09 08:59:57'),
(711, 17, 44, 14, 1, '2026-09-09 08:59:57'),
(712, 17, 2, 14, 1, '2026-09-09 08:59:57'),
(713, 17, 125, 14, 1, '2026-09-09 08:59:57'),
(714, 17, 112, 14, 1, '2026-09-09 08:59:57'),
(715, 17, 60, 14, 1, '2026-09-09 08:59:57'),
(716, 17, 127, 14, 1, '2026-09-09 08:59:57'),
(717, 17, 113, 14, 1, '2026-09-09 08:59:57'),
(718, 17, 132, 14, 1, '2026-09-09 08:59:57'),
(719, 17, 135, 14, 1, '2026-09-09 08:59:57'),
(720, 17, 130, 14, 1, '2026-09-09 08:59:57'),
(721, 17, 53, 14, 1, '2026-09-09 08:59:57'),
(722, 17, 91, 14, 1, '2026-09-09 08:59:57'),
(723, 17, 83, 14, 1, '2026-09-09 08:59:57'),
(724, 17, 38, 14, 1, '2026-09-09 08:59:57'),
(725, 17, 22, 14, 1, '2026-09-09 08:59:57'),
(726, 17, 116, 14, 1, '2026-09-09 08:59:57'),
(727, 17, 107, 14, 1, '2026-09-09 08:59:57'),
(728, 17, 15, 14, 1, '2026-09-09 08:59:57'),
(729, 17, 33, 14, 1, '2026-09-09 08:59:57'),
(730, 17, 97, 14, 1, '2026-09-09 08:59:57'),
(731, 17, 66, 14, 1, '2026-09-09 08:59:57'),
(732, 17, 10, 14, 1, '2026-09-09 08:59:57'),
(733, 17, 27, 14, 1, '2026-09-09 08:59:57'),
(734, 17, 59, 14, 1, '2026-09-09 08:59:57'),
(735, 17, 120, 14, 1, '2026-09-09 08:59:57'),
(736, 17, 87, 14, 1, '2026-09-09 08:59:57'),
(737, 17, 45, 14, 1, '2026-09-09 08:59:57'),
(738, 17, 3, 14, 1, '2026-09-09 08:59:57'),
(739, 17, 126, 14, 1, '2026-09-09 08:59:57');

-- --------------------------------------------------------

--
-- Table structure for table `settlements`
--

CREATE TABLE `settlements` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `settlement_reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `payout_account_id` int NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `fee_amount` decimal(10,2) DEFAULT '0.00',
  `net_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','completed','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `ledger_entries` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `mpesa_response` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `initiated_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int NOT NULL,
  `idempotency_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sync_status` enum('pending','synced','conflict') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'synced',
  `tenant_id` int NOT NULL,
  `product_id` int NOT NULL,
  `location_id` int NOT NULL,
  `movement_type` enum('opening','purchase','sale','adjustment','transfer_in','transfer_out','return','correction') COLLATE utf8mb4_general_ci NOT NULL,
  `qty` decimal(18,4) NOT NULL,
  `previous_stock` decimal(18,4) NOT NULL,
  `new_stock` decimal(18,4) NOT NULL,
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `reference_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reference_id` int DEFAULT NULL,
  `lot_id` int DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
(21, NULL, 'synced', 1, 12, 1, 'purchase', 100.0000, 0.0000, 100.0000, 500.0000, NULL, NULL, NULL, '', 1, '2026-06-28 11:07:51');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transfers`
--

CREATE TABLE `stock_transfers` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `transfer_no` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `from_location_id` int NOT NULL,
  `to_location_id` int NOT NULL,
  `status` enum('draft','requested','approved','shipped','received','cancelled','rejected') COLLATE utf8mb4_general_ci DEFAULT 'requested',
  `requested_by` int NOT NULL,
  `approved_by` int DEFAULT NULL,
  `shipped_by` int DEFAULT NULL,
  `received_by` int DEFAULT NULL,
  `requested_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `approved_at` datetime DEFAULT NULL,
  `shipped_at` datetime DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `notes` text COLLATE utf8mb4_general_ci,
  `reference` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_transfer_items`
--

CREATE TABLE `stock_transfer_items` (
  `id` int NOT NULL,
  `transfer_id` int NOT NULL,
  `product_id` int NOT NULL,
  `qty_requested` decimal(18,4) NOT NULL,
  `qty_shipped` decimal(18,4) DEFAULT '0.0000',
  `qty_received` decimal(18,4) DEFAULT '0.0000',
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subcategories`
--

CREATE TABLE `subcategories` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `category_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `status` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subcategories`
--

INSERT INTO `subcategories` (`id`, `tenant_id`, `category_id`, `name`, `description`, `status`, `created_at`) VALUES
(2, 1, 1, 'Budget Phones', '', 1, '2025-09-28 13:33:33'),
(3, 1, 1, 'Ex-UK', 'c', 1, '2025-09-28 13:34:38'),
(4, 1, 4, 'Salad Cooking Oil', '', 1, '2025-10-10 19:21:23'),
(5, 14, 8, 'Caltex', '', 1, '2026-09-09 10:43:34'),
(6, 14, 8, 'Castrol', '', 1, '2026-09-09 10:53:09'),
(7, 14, 8, 'Enoc', '', 1, '2026-09-09 11:55:47'),
(8, 14, 8, 'Protec', '', 1, '2026-09-09 12:31:04'),
(9, 14, 8, 'Kuwa', '', 1, '2026-09-09 12:43:30'),
(10, 14, 8, 'classic', '', 1, '2026-09-09 12:55:40'),
(11, 14, 8, 'SN/CF GF-5', '', 1, '2026-09-09 13:02:13'),
(12, 14, 8, '770X-15W-40', '', 1, '2026-09-09 13:08:07'),
(13, 14, 8, 'Rimula', '', 1, '2026-09-09 13:45:17'),
(14, 14, 8, 'shell', '', 1, '2026-09-09 14:44:40'),
(15, 14, 8, 'Helix Ultra', '', 1, '2026-09-09 14:52:48'),
(16, 14, 15, 'Type T IV', '', 1, '2026-09-09 15:07:50'),
(17, 14, 15, 'Havoline', '', 1, '2026-09-09 15:21:09'),
(18, 14, 15, 'Gear Oil / Cc', '', 1, '2026-09-09 16:02:32'),
(19, 14, 16, 'Water Pump', '', 1, '2026-09-09 16:29:33'),
(20, 14, 17, 'Fuel Pump', '', 1, '2026-09-09 17:11:51'),
(21, 14, 18, 'Hub Bearing', '', 1, '2026-09-09 17:28:22'),
(22, 14, 18, 'Bearing Release 23265-64P00', '', 1, '2026-09-10 08:38:59'),
(23, 14, 18, 'Bearing Release 48RCT3303', '', 1, '2026-09-10 08:45:38'),
(24, 14, 18, 'Bearing Tensioner', '', 1, '2026-09-10 08:48:57'),
(25, 14, 18, 'Pivot  Bearing', '', 1, '2026-09-10 09:00:01'),
(26, 14, 18, 'Axel Bearing', '', 1, '2026-09-10 09:04:30'),
(27, 14, 8, 'Oil Filter', '', 1, '2026-09-10 09:44:44'),
(28, 14, 15, 'Atf Fluid', '', 1, '2026-09-10 10:00:02'),
(29, 14, 15, 'Brake Fluid', '', 1, '2026-09-10 10:17:13'),
(30, 14, 20, 'Carb/Choke Cleaner', '', 1, '2026-09-10 10:27:26'),
(31, 14, 21, 'Radiator Coolant', '', 1, '2026-09-10 10:36:19'),
(32, 14, 22, 'Silicone Sealant', '', 1, '2026-09-10 10:46:02'),
(33, 14, 22, 'Thread Seal Tape', '', 1, '2026-09-10 10:51:57'),
(34, 14, 22, 'Insulating Tape', '', 1, '2026-09-10 10:58:03'),
(35, 14, 22, 'Silicone Maker', '', 1, '2026-09-10 11:09:09'),
(36, 14, 24, 'Lower Ball Joint', '', 1, '2026-09-10 11:52:53'),
(37, 14, 25, 'Arm Bushing', '', 1, '2026-09-10 12:20:20'),
(38, 14, 29, 'Clutch', '', 1, '2026-09-10 13:43:26'),
(39, 14, 30, 'Locks', '', 1, '2026-09-10 13:45:01'),
(40, 14, 30, 'Car System', '', 1, '2026-09-10 13:45:29'),
(41, 14, 30, 'Reflectors', '', 1, '2026-09-10 13:48:11'),
(42, 14, 30, 'Side Mirrors', '', 1, '2026-09-10 13:48:41'),
(43, 14, 30, 'Wind Screen', '', 1, '2026-09-10 13:49:24'),
(44, 14, 30, 'Window Screens (Door)', '', 1, '2026-09-10 13:57:08'),
(45, 14, 26, 'Radiator', '', 1, '2026-09-10 14:01:13'),
(46, 14, 26, 'Differential', '', 1, '2026-09-10 14:02:44'),
(47, 14, 26, 'Propeller', '', 1, '2026-09-10 14:04:34'),
(48, 14, 31, 'Spanner', '', 1, '2026-09-10 14:06:41'),
(49, 14, 31, 'Pliers', '', 1, '2026-09-10 15:29:49'),
(50, 14, 31, 'Screws', '', 1, '2026-09-10 15:34:06'),
(51, 14, 31, 'Cable Ties', '', 1, '2026-09-10 17:51:29'),
(52, 14, 26, 'engine mounting', '', 1, '2026-09-10 21:27:55'),
(53, 14, 32, 'Cover Gasket', '', 1, '2026-09-11 06:13:08'),
(54, 14, 32, 'Full Gasket Set', '', 1, '2026-09-11 06:18:39'),
(55, 14, 32, 'Head Gasket', '', 1, '2026-09-11 06:22:52'),
(56, 14, 33, 'Radiator Cap', '', 1, '2026-09-11 06:38:45'),
(57, 14, 33, 'Engine Cap', '', 1, '2026-09-11 06:39:20'),
(58, 14, 34, 'Brake Pad', '', 1, '2026-09-11 06:50:17'),
(59, 14, 34, 'Brake Shoe', '', 1, '2026-09-11 07:26:32'),
(60, 14, 35, 'Stabilizer Link', '', 1, '2026-09-11 08:01:28'),
(61, 14, 36, 'Rack End', '', 1, '2026-09-11 08:14:05'),
(62, 14, 37, 'Tie Rod End', '', 1, '2026-09-11 08:22:59'),
(63, 14, 38, 'Clutch Cover/ Pressure Plate', '', 1, '2026-09-11 08:46:57'),
(64, 14, 38, 'AJM Pressure Plate', '', 1, '2026-09-11 09:01:16'),
(65, 14, 38, 'Clutch', '', 1, '2026-09-11 09:13:16'),
(66, 14, 39, 'Grease', '', 1, '2026-09-11 09:30:33'),
(67, 14, 40, 'Auto Lamp Bulb', '', 1, '2026-09-11 09:43:52'),
(68, 14, 40, 'Brake light', '', 1, '2026-09-11 09:45:31'),
(69, 14, 40, 'Parking Bulb', '', 1, '2026-09-11 09:46:15'),
(70, 14, 26, 'Engine Mount', '', 1, '2026-09-11 11:12:05'),
(71, 14, 26, 'Spark Plugs', '', 1, '2026-09-11 11:21:19'),
(72, 14, 30, 'Nuts', '', 1, '2026-09-11 11:26:03'),
(73, 14, 26, 'Starter', '', 1, '2026-09-11 11:29:05'),
(74, 14, 26, 'Alternator', '', 1, '2026-09-11 11:29:30'),
(75, 14, 26, 'Ignition Coil', '', 1, '2026-09-11 11:35:48'),
(76, 14, 30, 'Shocks', '', 1, '2026-09-11 11:39:06'),
(77, 14, 30, 'Suspension Link', '', 1, '2026-09-11 11:43:44'),
(78, 14, 30, 'Bumper', '', 1, '2026-09-11 12:02:21'),
(79, 14, 30, 'Head Lights', '', 1, '2026-09-11 12:04:06'),
(80, 14, 30, 'Suspensions', '', 1, '2026-09-11 12:06:37'),
(81, 14, 22, 'Oil Seal', '', 1, '2026-09-11 12:07:15'),
(82, 14, 31, 'Clips', '', 1, '2026-09-11 12:09:08'),
(83, 14, 30, 'Slide', '', 1, '2026-09-11 12:13:56'),
(84, 14, 30, 'Wipers', '', 1, '2026-09-11 12:14:07'),
(85, 14, 30, 'Door', '', 1, '2026-09-11 12:18:32'),
(86, 14, 26, 'Fan Belt', '', 1, '2026-09-11 12:19:33'),
(87, 14, 30, 'Cables', '', 1, '2026-09-11 12:28:56');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `plan_id` int DEFAULT NULL,
  `status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `trial_end` date DEFAULT NULL,
  `next_billing_date` date DEFAULT NULL,
  `stripe_sub_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `tenant_id`, `plan_id`, `status`, `start_date`, `trial_end`, `next_billing_date`, `stripe_sub_id`, `created_at`) VALUES
(2, 1, 1, 'active', '2025-09-18', NULL, NULL, NULL, '2025-09-19 00:42:03'),
(3, 10, 1, 'active', '2026-02-10', NULL, NULL, NULL, '2026-02-10 22:09:22'),
(5, 12, 1, 'active', '2026-06-03', NULL, NULL, NULL, '2026-06-03 15:20:58'),
(6, 13, 1, 'active', '2026-06-24', NULL, NULL, NULL, '2026-06-24 15:28:26'),
(7, 14, 1, 'active', '2026-09-09', NULL, NULL, NULL, '2026-09-09 09:00:36'),
(8, 14, 1, 'active', '2026-09-09', NULL, NULL, NULL, '2026-09-09 09:00:37');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
  `id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `industry` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'KES',
  `default_tax_rate` decimal(6,2) DEFAULT '0.00',
  `receipt_prefix` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `activated_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `payment_mode` enum('managed','recorded') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'managed',
  `settlement_profile` enum('instant','near_instant','t_plus_1','t_plus_7','disabled') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'near_instant',
  `vpay_managed` tinyint(1) DEFAULT '1',
  `max_instant_settlement` decimal(10,2) DEFAULT '50000.00',
  `daraja_consumer_key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `daraja_consumer_secret` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `daraja_shortcode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `daraja_passkey` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_daraja_live` tinyint(1) DEFAULT '0',
  `daraja_tested` tinyint(1) DEFAULT '0',
  `mpesa_consumer_key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_consumer_secret` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_shortcode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_passkey` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_environment` enum('sandbox','production') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'sandbox',
  `mpesa_tested` tinyint(1) DEFAULT '0',
  `mpesa_callback_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_enabled` tinyint(1) DEFAULT '0',
  `mpesa_payment_type` enum('paybill','buygoods') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'paybill',
  `mpesa_till_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `name`, `slug`, `industry`, `phone`, `email`, `address`, `country`, `currency`, `default_tax_rate`, `receipt_prefix`, `status`, `activated_at`, `created_at`, `payment_mode`, `settlement_profile`, `vpay_managed`, `max_instant_settlement`, `daraja_consumer_key`, `daraja_consumer_secret`, `daraja_shortcode`, `daraja_passkey`, `is_daraja_live`, `daraja_tested`, `mpesa_consumer_key`, `mpesa_consumer_secret`, `mpesa_shortcode`, `mpesa_passkey`, `mpesa_environment`, `mpesa_tested`, `mpesa_callback_url`, `mpesa_enabled`, `mpesa_payment_type`, `mpesa_till_number`) VALUES
(1, 'Veen Africa', 'veen-africa', '1', '0741575274', 'canoncode46@gmail.com', 'Nairobi', 'Kenya', 'KES', 0.00, 'VN', 'active', '2025-09-19 00:42:03', '2025-09-19 00:41:40', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, 'NAhhoCoTxWJgJ0ZEycM7Bpu3Dxse3cJmPAs8tiJEUC7p2K1K', 'pJ91zILW48JVitUEGmBBp6TlgclseH5GpT3aANa5qNSgE6mWbyiYDPG7HeKRvUal', '7678929', '37efaf772d3a085580abb7e988dc481eb98bb9d4bc6596ff7a394e0062b6b6a6', 'production', 1, 'https://vpos.veen.africa/mpesa-callback.php', 1, 'buygoods', '6894228'),
(13, 'One Way Out', 'one-way-out', 'wholesale_retail', '0704889676', 'kalexn2007@gmail.com', 'Nairobi, Kenya', 'ke', 'kes', NULL, '', 'active', '2026-06-24 15:28:26', '2026-06-24 15:23:18', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL),
(14, 'A.J.M', 'a-j-m', 'other', '0793680833', 'ajmspares@gmail.com', 'Nairobi, Kawangware', 'ke', 'kes', NULL, 'AJN', 'active', '2026-09-09 09:00:37', '2026-09-09 08:47:04', 'managed', 'near_instant', 1, 50000.00, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, 'sandbox', 0, NULL, 0, 'paybill', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tenant_payout_accounts`
--

CREATE TABLE `tenant_payout_accounts` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `payout_type` enum('mpesa_till','mpesa_paybill','mpesa_phone','bank_account') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `account_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `account_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bank_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `location_id` int DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `profile_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'admin',
  `status` int NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `password_changed_at` datetime DEFAULT NULL,
  `password_reset_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password_reset_expires` datetime DEFAULT NULL,
  `login_attempts` int DEFAULT '0',
  `account_locked_until` datetime DEFAULT NULL,
  `two_factor_enabled` tinyint(1) DEFAULT '0',
  `two_factor_secret` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `session_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_activity` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `tenant_id`, `location_id`, `name`, `email`, `password`, `phone`, `profile_image`, `role`, `status`, `last_login_at`, `created_at`, `password_changed_at`, `password_reset_token`, `password_reset_expires`, `login_attempts`, `account_locked_until`, `two_factor_enabled`, `two_factor_secret`, `session_token`, `last_activity`, `updated_at`, `deleted_at`) VALUES
(1, 1, 2, 'Canon', 'mosecanon46@gmail.com', '$2y$10$dcQlvvhtOnHehdyaLBMiEeMLXCUhHDojHGC8aKESQo5YO7xwS63yS', '0741575274', 'uploads/profiles/user_1_1764017466.png', '6', 1, '2026-09-07 06:30:36', '2025-09-19 00:41:51', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-07 06:30:36', NULL),
(2, 1, NULL, 'Brucent', 'brucent50@gmail.com', '$2y$10$/8tvqMSOdXuEafhEnZK5ZO0m9sBzFbKkgQ0n.kQ4znWmlvEXNfskC', '0708470602', NULL, '2', 1, '2026-01-23 17:24:11', '2025-09-26 00:49:33', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-01-23 17:24:11', NULL),
(13, 1, NULL, 'canon', 'mosecanon98@gmail.com', '$2y$10$F2AGbMHSY0zadzRpdO3oXuctftVSbFUe.4rSUL5MdHyBn1mJ3KK8m', '0741575274', NULL, '2', 0, '2026-06-03 14:43:34', '2025-09-27 00:23:23', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-06-03 14:43:34', NULL),
(19, 12, NULL, 'Canon', 'info@veen.africa', '$2y$10$fRdJxPaa/CHa5Qkv3XlCauIsQrCe04HIiEJIdLE.ebtBKte68Ig7W', NULL, NULL, '9', 0, '2026-06-03 15:21:11', '2026-06-03 15:20:46', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-06-03 15:21:11', NULL),
(20, 13, NULL, 'Alex Karanja', 'kalexn2007@gmail.com', '$2y$10$/O2XzR0RmCeP6c835JNbWutBg8cH1LvZhLkGRJQMkouHn9xpOAwiq', NULL, NULL, '12', 0, '2026-09-18 05:56:54', '2026-06-24 15:27:50', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-18 05:56:54', NULL),
(21, 14, NULL, 'Maina', 'ajmspares@gmail.com', '$2y$10$dcQlvvhtOnHehdyaLBMiEeMLXCUhHDojHGC8aKESQo5YO7xwS63yS', NULL, NULL, '17', 0, '2026-09-17 06:59:37', '2026-09-09 08:59:57', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-09-17 06:59:37', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `user_id` int NOT NULL,
  `last_branch_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `session_id` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `tenant_id` int NOT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `login_time` datetime DEFAULT CURRENT_TIMESTAMP,
  `last_activity` datetime DEFAULT CURRENT_TIMESTAMP,
  `logout_time` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `session_data` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vpay_config`
--

CREATE TABLE `vpay_config` (
  `id` int NOT NULL,
  `config_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `config_value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `config_type` enum('string','integer','boolean','json','encrypted') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'string',
  `category` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'general',
  `is_public` tinyint(1) DEFAULT '0',
  `tenant_id` int DEFAULT NULL COMMENT 'NULL for global config, specific tenant_id for tenant-specific',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `ledger_reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `intent_reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `entry_type` enum('customer_debit','merchant_credit_pending','merchant_credit_settled','settlement_failure','reversal','cash_payment','external_recorded') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'KES',
  `status` enum('pending','completed','failed','reversed') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `payment_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `settlement_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mpesa_receipt` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
  `id` int NOT NULL,
  `tenant_id` int NOT NULL,
  `branch_id` int NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `contact_person` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `phone_work` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `state` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `postal_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1=Active, 0=Inactive',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `warehouse_branch_links`
--

CREATE TABLE `warehouse_branch_links` (
  `id` int NOT NULL,
  `warehouse_id` int NOT NULL,
  `branch_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  ADD UNIQUE KEY `slug` (`slug`);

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
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `deletion_logs`
--
ALTER TABLE `deletion_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `industries`
--
ALTER TABLE `industries`
  MODIFY `industry_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `job_queue`
--
ALTER TABLE `job_queue`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `location_bins`
--
ALTER TABLE `location_bins`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mpesa_transactions`
--
ALTER TABLE `mpesa_transactions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=141;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `payment_intents`
--
ALTER TABLE `payment_intents`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pending_stock_movements`
--
ALTER TABLE `pending_stock_movements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=137;

--
-- AUTO_INCREMENT for table `pricing_tiers`
--
ALTER TABLE `pricing_tiers`
  MODIFY `tier_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=380;

--
-- AUTO_INCREMENT for table `product_branch_stocks`
--
ALTER TABLE `product_branch_stocks`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `product_prices`
--
ALTER TABLE `product_prices`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_stocks`
--
ALTER TABLE `product_stocks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=588;

--
-- AUTO_INCREMENT for table `product_suppliers`
--
ALTER TABLE `product_suppliers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `quotation_items`
--
ALTER TABLE `quotation_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `returns`
--
ALTER TABLE `returns`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `return_items`
--
ALTER TABLE `return_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=740;

--
-- AUTO_INCREMENT for table `settlements`
--
ALTER TABLE `settlements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_transfer_items`
--
ALTER TABLE `stock_transfer_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subcategories`
--
ALTER TABLE `subcategories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tenant_payout_accounts`
--
ALTER TABLE `tenant_payout_accounts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vpay_config`
--
ALTER TABLE `vpay_config`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `vpay_ledger`
--
ALTER TABLE `vpay_ledger`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `warehouses`
--
ALTER TABLE `warehouses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `warehouse_branch_links`
--
ALTER TABLE `warehouse_branch_links`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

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
-- Constraints for table `stock_transfer_items`
--
ALTER TABLE `stock_transfer_items`
  ADD CONSTRAINT `fk_transfer_items_transfer` FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
