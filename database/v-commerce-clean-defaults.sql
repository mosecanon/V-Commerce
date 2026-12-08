-- ============================================================================
-- V-COMMERCE - LIVE CLEAN SQL (all tables retained, test data removed)
-- ============================================================================
-- Generated from database/v-commerce.sql (full structure dump).
--
-- HOW TO IMPORT (phpMyAdmin on the VPS):
--   1. Create/select the target database for v-commerce.veenafrica.com.
--   2. Open that database -> Import -> choose THIS file -> Go.
--   NOTE: This file intentionally has NO CREATE DATABASE / USE statement,
--   so it imports into whichever database you selected. That matters on
--   shared hosting where the DB name is not literally "v-commerce".
--
-- WHAT REMAINS:
--   * ALL table structures (every CREATE TABLE is kept verbatim).
--   * Default data only: industries, locations (Main Branch), permission +
--     permissions, roles + role_permissions, plan_entitlements,
--     pricing_tiers, taxes (VAT + Withholding only), tenants (id 1),
--     users (default admin id 1) and vpay_config defaults.
--
-- WHAT WAS REMOVED:
--   * Every other table is created EMPTY (no products, customers, orders,
--     invoices, quotations, payments, stock, messages, logs, etc.).
--   * sync_settings device row and test taxes ("Payee"/"mpya", tenant 2).
--   * Daraja consumer key/secret/passkey and the vpay encryption key are
--     BLANKED - set them again in the VPS admin settings. The Daraja
--     callback URL now points to the live domain.
--
-- WARNING: The dump uses DROP TABLE IF EXISTS, so existing tables/data in
-- the target database WILL be replaced. Back up first.
-- ============================================================================

SET NAMES utf8mb4;
-- Save session values restored by the dump footer (mysqldump-style header).
SET @OLD_CHARACTER_SET_CLIENT = @@CHARACTER_SET_CLIENT;
SET @OLD_CHARACTER_SET_RESULTS = @@CHARACTER_SET_RESULTS;
SET @OLD_COLLATION_CONNECTION = @@COLLATION_CONNECTION;
SET @OLD_TIME_ZONE = @@TIME_ZONE;
SET @OLD_UNIQUE_CHECKS = @@UNIQUE_CHECKS;
SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET @OLD_SQL_MODE = @@SQL_MODE;
SET @OLD_SQL_NOTES = @@SQL_NOTES;
SET FOREIGN_KEY_CHECKS = 0;
SET UNIQUE_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET SQL_NOTES = 0;
SET TIME_ZONE = '+00:00';


-- Table structure for table `about`
--

DROP TABLE IF EXISTS `about`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `about` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `header` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `type` varchar(100) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `about`
--

LOCK TABLES `about` WRITE;
/*!40000 ALTER TABLE `about` DISABLE KEYS */;
/*!40000 ALTER TABLE `about` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `action_logs`
--

DROP TABLE IF EXISTS `action_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `action_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `action_logs`
--

LOCK TABLES `action_logs` WRITE;
/*!40000 ALTER TABLE `action_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `action_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `rank` varchar(200) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(25) NOT NULL,
  `password` varchar(255) NOT NULL,
  `privileges` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `time` int(11) NOT NULL,
  `login_time` int(11) NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blog`
--

DROP TABLE IF EXISTS `blog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blog` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `blog_title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `blog` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `blog_image` text NOT NULL,
  `publish_status` varchar(200) NOT NULL DEFAULT '1',
  `meta_title` varchar(255) NOT NULL,
  `meta_description` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `category_id` int(11) NOT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `views` int(11) NOT NULL DEFAULT 0,
  `likes` int(11) NOT NULL DEFAULT 0,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `og_image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blog`
--

LOCK TABLES `blog` WRITE;
/*!40000 ALTER TABLE `blog` DISABLE KEYS */;
/*!40000 ALTER TABLE `blog` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blog_categories`
--

DROP TABLE IF EXISTS `blog_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blog_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blog_categories`
--

LOCK TABLES `blog_categories` WRITE;
/*!40000 ALTER TABLE `blog_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `blog_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `logo` varchar(255) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `brands` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business_onboarding_preferences`
--

DROP TABLE IF EXISTS `business_onboarding_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business_onboarding_preferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `business_id` int(11) NOT NULL,
  `selected_features` text DEFAULT NULL,
  `business_type` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_biz` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_onboarding_preferences`
--

LOCK TABLES `business_onboarding_preferences` WRITE;
/*!40000 ALTER TABLE `business_onboarding_preferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `business_onboarding_preferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `calendar_events`
--

DROP TABLE IF EXISTS `calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calendar_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `color` varchar(30) DEFAULT '#0d6efd',
  `reminder_channel` enum('none','email','sms','both') DEFAULT 'none',
  `reminder_lead_minutes` int(11) DEFAULT 15,
  `reminder_sent` tinyint(1) DEFAULT 0,
  `attendees` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`,`start_time`),
  KEY `reminder_sent` (`reminder_sent`,`start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calendar_events`
--

LOCK TABLES `calendar_events` WRITE;
/*!40000 ALTER TABLE `calendar_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `calendar_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cart`
--

DROP TABLE IF EXISTS `cart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(255) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_title` varchar(255) NOT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `color` varchar(50) DEFAULT NULL,
  `size` varchar(50) DEFAULT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cart`
--

LOCK TABLES `cart` WRITE;
/*!40000 ALTER TABLE `cart` DISABLE KEYS */;
/*!40000 ALTER TABLE `cart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat_announcement_reads`
--

DROP TABLE IF EXISTS `chat_announcement_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_announcement_reads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT 0,
  `user_id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_msg` (`user_id`,`message_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat_announcement_reads`
--

LOCK TABLES `chat_announcement_reads` WRITE;
/*!40000 ALTER TABLE `chat_announcement_reads` DISABLE KEYS */;
/*!40000 ALTER TABLE `chat_announcement_reads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat_messages`
--

DROP TABLE IF EXISTS `chat_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `room` varchar(100) DEFAULT 'general',
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat_messages`
--

LOCK TABLES `chat_messages` WRITE;
/*!40000 ALTER TABLE `chat_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `chat_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `rating` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_profile`
--

DROP TABLE IF EXISTS `company_profile`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_profile` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `company_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `website` varchar(255) DEFAULT NULL,
  `address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'Kenya',
  `currency` varchar(10) DEFAULT 'KES',
  `tax_pin` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_profile`
--

LOCK TABLES `company_profile` WRITE;
/*!40000 ALTER TABLE `company_profile` DISABLE KEYS */;
/*!40000 ALTER TABLE `company_profile` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_submissions`
--

DROP TABLE IF EXISTS `contact_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `company` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `service` varchar(100) DEFAULT NULL,
  `budget` varchar(50) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_submissions`
--

LOCK TABLES `contact_submissions` WRITE;
/*!40000 ALTER TABLE `contact_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_submissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `location_id` bigint(20) unsigned DEFAULT NULL,
  `customer_code` varchar(100) DEFAULT NULL,
  `customer_type` enum('individual','business') DEFAULT 'individual',
  `name` varchar(255) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `designation` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `alt_phone` varchar(50) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `county` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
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
  `about` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `phone` (`phone`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `deals`
--

DROP TABLE IF EXISTS `deals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deals` (
  `pay_id` int(11) NOT NULL,
  `CheckoutRequestID` varchar(255) NOT NULL,
  `ResultCode` varchar(200) NOT NULL,
  `ResultDesc` text NOT NULL,
  `amount` varchar(255) NOT NULL,
  `MpesaReceiptNumber` varchar(10) NOT NULL,
  `PhoneNumber` varchar(255) NOT NULL,
  `entry_date` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deals`
--

LOCK TABLES `deals` WRITE;
/*!40000 ALTER TABLE `deals` DISABLE KEYS */;
/*!40000 ALTER TABLE `deals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `delete_password`
--

DROP TABLE IF EXISTS `delete_password`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `delete_password` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `password` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `updated_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `delete_password`
--

LOCK TABLES `delete_password` WRITE;
/*!40000 ALTER TABLE `delete_password` DISABLE KEYS */;
/*!40000 ALTER TABLE `delete_password` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `deleted_emails`
--

DROP TABLE IF EXISTS `deleted_emails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deleted_emails` (
  `uid` varchar(255) NOT NULL,
  `email_account` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deleted_emails`
--

LOCK TABLES `deleted_emails` WRITE;
/*!40000 ALTER TABLE `deleted_emails` DISABLE KEYS */;
/*!40000 ALTER TABLE `deleted_emails` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `deletion_logs`
--

DROP TABLE IF EXISTS `deletion_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deletion_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `entity_name` varchar(255) NOT NULL,
  `deleted_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`deleted_data`)),
  `restored` tinyint(1) DEFAULT 0,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `restored_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deletion_logs`
--

LOCK TABLES `deletion_logs` WRITE;
/*!40000 ALTER TABLE `deletion_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `deletion_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donations`
--

DROP TABLE IF EXISTS `donations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `donations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(100) NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'KES',
  `status` varchar(50) DEFAULT 'pending',
  `gateway_response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donations`
--

LOCK TABLES `donations` WRITE;
/*!40000 ALTER TABLE `donations` DISABLE KEYS */;
/*!40000 ALTER TABLE `donations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `draft_messages`
--

DROP TABLE IF EXISTS `draft_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `draft_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `draft_messages`
--

LOCK TABLES `draft_messages` WRITE;
/*!40000 ALTER TABLE `draft_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `draft_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_attachments`
--

DROP TABLE IF EXISTS `email_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email_uid` varchar(255) DEFAULT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `filepath` varchar(255) DEFAULT NULL,
  `mimetype` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_attachments`
--

LOCK TABLES `email_attachments` WRITE;
/*!40000 ALTER TABLE `email_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_logs`
--

DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('sent','failed','error') DEFAULT 'sent',
  `recipient_type` varchar(255) NOT NULL,
  `error` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_logs`
--

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_messages`
--

DROP TABLE IF EXISTS `email_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_messages` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `folder` enum('inbox','sent','drafts','trash','starred') NOT NULL DEFAULT 'inbox',
  `message_id` varchar(255) DEFAULT NULL,
  `reply_to_id` varchar(255) DEFAULT NULL,
  `from_name` varchar(150) DEFAULT NULL,
  `from_email` varchar(191) NOT NULL,
  `to_emails` text NOT NULL,
  `cc_emails` text DEFAULT NULL,
  `bcc_emails` text DEFAULT NULL,
  `subject` varchar(255) DEFAULT '(No Subject)',
  `snippet` varchar(255) DEFAULT NULL,
  `body_html` longtext DEFAULT NULL,
  `body_text` longtext DEFAULT NULL,
  `has_attachments` tinyint(1) NOT NULL DEFAULT 0,
  `attachments_data` text DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_starred` tinyint(1) NOT NULL DEFAULT 0,
  `date_sent` datetime DEFAULT NULL,
  `date_received` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_unique_email_msg` (`tenant_id`,`user_id`,`account_id`,`message_id`(191)),
  KEY `idx_tenant_folder` (`tenant_id`,`folder`),
  KEY `idx_user_folder` (`user_id`,`folder`),
  KEY `idx_date_received` (`date_received`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_messages`
--

LOCK TABLES `email_messages` WRITE;
/*!40000 ALTER TABLE `email_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_settings`
--

DROP TABLE IF EXISTS `email_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT 'Primary Account',
  `account_type` enum('smtp_imap','gmail','pop3') NOT NULL DEFAULT 'gmail',
  `sender_name` varchar(150) NOT NULL,
  `email_address` varchar(191) NOT NULL,
  `smtp_host` varchar(191) DEFAULT 'smtp.gmail.com',
  `smtp_port` int(11) DEFAULT 587,
  `smtp_username` varchar(191) DEFAULT NULL,
  `smtp_password` varchar(255) DEFAULT NULL,
  `smtp_encryption` enum('tls','ssl','none') NOT NULL DEFAULT 'tls',
  `incoming_type` enum('imap','pop3') NOT NULL DEFAULT 'imap',
  `incoming_host` varchar(191) DEFAULT 'imap.gmail.com',
  `incoming_port` int(11) DEFAULT 993,
  `incoming_username` varchar(191) DEFAULT NULL,
  `incoming_password` varchar(255) DEFAULT NULL,
  `incoming_encryption` enum('ssl','tls','none') NOT NULL DEFAULT 'ssl',
  `signature` text DEFAULT NULL,
  `auto_append_signature` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_synced_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tenant_user` (`tenant_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_settings`
--

LOCK TABLES `email_settings` WRITE;
/*!40000 ALTER TABLE `email_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `emails`
--

DROP TABLE IF EXISTS `emails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `emails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(255) DEFAULT NULL,
  `subject` text DEFAULT NULL,
  `sender` varchar(255) DEFAULT NULL,
  `recipient` varchar(255) DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `body` text DEFAULT NULL,
  `seen` tinyint(1) DEFAULT 0,
  `folder` varchar(100) DEFAULT NULL,
  `email_account` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `emails`
--

LOCK TABLES `emails` WRITE;
/*!40000 ALTER TABLE `emails` DISABLE KEYS */;
/*!40000 ALTER TABLE `emails` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT 0,
  `employee_code` varchar(50) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `date_hired` date DEFAULT NULL,
  `salary` decimal(15,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `enrollments`
--

DROP TABLE IF EXISTS `enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `course` enum('cma','abp','mm') NOT NULL,
  `source` enum('social','friend','online','event','other') DEFAULT NULL,
  `message` text DEFAULT NULL,
  `newsletter` tinyint(1) DEFAULT 0,
  `submitted_at` datetime NOT NULL,
  `status` enum('pending','contacted','enrolled','rejected') DEFAULT 'pending',
  `contacted_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enrollments`
--

LOCK TABLES `enrollments` WRITE;
/*!40000 ALTER TABLE `enrollments` DISABLE KEYS */;
/*!40000 ALTER TABLE `enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `event_title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `location` varchar(255) NOT NULL,
  `event_content` varchar(255) NOT NULL,
  `event_image` text DEFAULT NULL,
  `publish_status` tinyint(1) NOT NULL DEFAULT 0,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `event_video` varchar(255) DEFAULT NULL,
  `organizer` varchar(255) DEFAULT NULL,
  `author` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenditures`
--

DROP TABLE IF EXISTS `expenditures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expenditures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT 0,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT 'General',
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(100) DEFAULT 'Cash',
  `expense_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tenant` (`tenant_id`),
  KEY `idx_expense_date` (`expense_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenditures`
--

LOCK TABLES `expenditures` WRITE;
/*!40000 ALTER TABLE `expenditures` DISABLE KEYS */;
/*!40000 ALTER TABLE `expenditures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feature_activations`
--

DROP TABLE IF EXISTS `feature_activations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feature_activations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `business_id` int(11) NOT NULL,
  `feature_key` varchar(100) NOT NULL,
  `activated_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `status` enum('active','expired') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_biz_feat` (`business_id`,`feature_key`),
  KEY `idx_biz_status` (`business_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feature_activations`
--

LOCK TABLES `feature_activations` WRITE;
/*!40000 ALTER TABLE `feature_activations` DISABLE KEYS */;
/*!40000 ALTER TABLE `feature_activations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `featured_content`
--

DROP TABLE IF EXISTS `featured_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `featured_content` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `button_label` varchar(50) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `featured_content`
--

LOCK TABLES `featured_content` WRITE;
/*!40000 ALTER TABLE `featured_content` DISABLE KEYS */;
/*!40000 ALTER TABLE `featured_content` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `file_storage`
--

DROP TABLE IF EXISTS `file_storage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `file_storage` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT 0,
  `uploaded_by` int(11) DEFAULT 0,
  `original_name` varchar(500) DEFAULT NULL,
  `stored_name` varchar(500) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` bigint(20) DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `file_storage`
--

LOCK TABLES `file_storage` WRITE;
/*!40000 ALTER TABLE `file_storage` DISABLE KEYS */;
/*!40000 ALTER TABLE `file_storage` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `groups`
--

DROP TABLE IF EXISTS `groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `groups` (
  `group_id` int(11) NOT NULL,
  `group_name` varchar(255) NOT NULL,
  `group_file_name` text NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groups`
--

LOCK TABLES `groups` WRITE;
/*!40000 ALTER TABLE `groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `guest_orders`
--

DROP TABLE IF EXISTS `guest_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `guest_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `guest_id` varchar(50) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `guest_orders`
--

LOCK TABLES `guest_orders` WRITE;
/*!40000 ALTER TABLE `guest_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `guest_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hero_banners`
--

DROP TABLE IF EXISTS `hero_banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hero_banners` (
  `banner_id` int(11) NOT NULL,
  `banner_title` varchar(100) NOT NULL,
  `banner_description` varchar(255) DEFAULT NULL,
  `button_label` varchar(50) DEFAULT NULL,
  `button_link` varchar(255) DEFAULT NULL,
  `banner_image` varchar(255) NOT NULL,
  `display_order` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hero_banners`
--

LOCK TABLES `hero_banners` WRITE;
/*!40000 ALTER TABLE `hero_banners` DISABLE KEYS */;
/*!40000 ALTER TABLE `hero_banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `home_top_content`
--

DROP TABLE IF EXISTS `home_top_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `home_top_content` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `header` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `home_top_content`
--

LOCK TABLES `home_top_content` WRITE;
/*!40000 ALTER TABLE `home_top_content` DISABLE KEYS */;
/*!40000 ALTER TABLE `home_top_content` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `homepage_media`
--

DROP TABLE IF EXISTS `homepage_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `homepage_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `media_type` enum('image','video') NOT NULL DEFAULT 'image',
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `homepage_media`
--

LOCK TABLES `homepage_media` WRITE;
/*!40000 ALTER TABLE `homepage_media` DISABLE KEYS */;
/*!40000 ALTER TABLE `homepage_media` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `house_plans`
--

DROP TABLE IF EXISTS `house_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `house_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `short_description` text NOT NULL,
  `base_price` decimal(10,2) NOT NULL,
  `estimated_build_cost` decimal(10,2) DEFAULT NULL,
  `bedrooms` int(11) NOT NULL DEFAULT 0,
  `bathrooms` decimal(3,1) NOT NULL DEFAULT 0.0,
  `floors` varchar(50) NOT NULL,
  `garage_spaces` varchar(50) NOT NULL,
  `square_feet` int(11) DEFAULT NULL,
  `square_meters` decimal(10,2) DEFAULT NULL,
  `plan_style` enum('modern','contemporary','traditional','rustic','farmhouse','colonial','custom') DEFAULT 'modern',
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `main_image` varchar(255) NOT NULL,
  `thumb_image` varchar(255) NOT NULL,
  `additional_images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_images`)),
  `additional_thumbs` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_thumbs`)),
  `architectural_pdf` varchar(255) NOT NULL,
  `structural_details` varchar(255) DEFAULT NULL,
  `civil_details` varchar(255) DEFAULT NULL,
  `mechanical_details` varchar(255) DEFAULT NULL,
  `electrical_details` varchar(255) DEFAULT NULL,
  `plumbing_details` varchar(255) DEFAULT NULL,
  `interior_details` varchar(255) DEFAULT NULL,
  `cost_estimates` varchar(255) DEFAULT NULL,
  `bills_materials` varchar(255) NOT NULL,
  `engineering_drawings` varchar(255) NOT NULL,
  `status` enum('active','draft') DEFAULT 'draft',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `house_plans`
--

LOCK TABLES `house_plans` WRITE;
/*!40000 ALTER TABLE `house_plans` DISABLE KEYS */;
/*!40000 ALTER TABLE `house_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `image_likes`
--

DROP TABLE IF EXISTS `image_likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `image_likes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `image_name` varchar(255) NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `image_likes`
--

LOCK TABLES `image_likes` WRITE;
/*!40000 ALTER TABLE `image_likes` DISABLE KEYS */;
/*!40000 ALTER TABLE `image_likes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `industries`
--

DROP TABLE IF EXISTS `industries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `industries` (
  `industry_id` int(11) NOT NULL,
  `industry_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `industries`
--

LOCK TABLES `industries` WRITE;
/*!40000 ALTER TABLE `industries` DISABLE KEYS */;
INSERT INTO `industries` VALUES (1,'Supermarket','Supermarket',1,'2025-09-18 21:23:23'),(2,'Pharmacy','Chemist',1,'2025-09-18 21:29:03');
/*!40000 ALTER TABLE `industries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product` varchar(255) DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `qty` decimal(10,2) DEFAULT 1.00,
  `quantity` decimal(10,2) DEFAULT 1.00,
  `price` decimal(15,2) DEFAULT 0.00,
  `unit_price` decimal(15,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_per_item` decimal(15,2) DEFAULT 0.00,
  `amount` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `item_description` varchar(255) DEFAULT NULL,
  `item_details` text DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_payments`
--

DROP TABLE IF EXISTS `invoice_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `invoice_id` int(11) NOT NULL,
  `amount_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `mode_of_payment` varchar(100) NOT NULL,
  `payment_submode` varchar(100) DEFAULT NULL,
  `transaction_details` text DEFAULT NULL,
  `extra_info` text DEFAULT NULL,
  `created_by` int(11) NOT NULL DEFAULT 1,
  `paid_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_payments`
--

LOCK TABLES `invoice_payments` WRITE;
/*!40000 ALTER TABLE `invoice_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uuid` char(36) DEFAULT NULL,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `customer_id` int(11) DEFAULT NULL,
  `client_id` int(11) DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `invoice_number` varchar(100) NOT NULL,
  `invoice_date` date DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `purchase_order` varchar(100) DEFAULT NULL,
  `invoice_product` varchar(255) DEFAULT NULL,
  `brand_image` varchar(255) DEFAULT NULL,
  `from_name` varchar(100) DEFAULT NULL,
  `from_email` varchar(100) DEFAULT NULL,
  `from_phone` varchar(20) DEFAULT NULL,
  `from_address` text DEFAULT NULL,
  `to_name` varchar(100) DEFAULT NULL,
  `to_email` varchar(100) DEFAULT NULL,
  `to_phone` varchar(20) DEFAULT NULL,
  `to_address` text DEFAULT NULL,
  `payment_terms` varchar(50) DEFAULT 'due_on_receipt',
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `sub_total` decimal(15,2) DEFAULT 0.00,
  `tax` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `discount` decimal(15,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `discount_type` enum('fixed','percentage') DEFAULT 'fixed',
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `amount_paid` decimal(15,2) DEFAULT 0.00,
  `paid_amount` decimal(15,2) DEFAULT 0.00,
  `amount_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remaining_balance` decimal(15,2) DEFAULT 0.00,
  `status` varchar(50) DEFAULT 'unpaid',
  `mode_of_payment` varchar(100) DEFAULT NULL,
  `payment_submode` varchar(100) DEFAULT NULL,
  `transaction_details` text DEFAULT NULL,
  `extra_info` text DEFAULT NULL,
  `deduct_stock` tinyint(1) DEFAULT 0 COMMENT '1 if invoice deducts inventory stock',
  `recurring` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `note` text DEFAULT NULL,
  `payment_instructions` text DEFAULT NULL,
  `pdf_name` varchar(255) DEFAULT NULL,
  `is_deleted` int(11) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_by` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `template` varchar(50) DEFAULT 'modern',
  `currency_symbol` varchar(10) DEFAULT '$',
  `client_name` varchar(255) DEFAULT NULL,
  `client_email` varchar(255) DEFAULT NULL,
  `client_phone` varchar(50) DEFAULT NULL,
  `client_address` text DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `company_email` varchar(255) DEFAULT NULL,
  `company_phone` varchar(50) DEFAULT NULL,
  `company_address` text DEFAULT NULL,
  `company_logo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `customer_id` (`customer_id`),
  KEY `invoice_number` (`invoice_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip`
--

DROP TABLE IF EXISTS `ip`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ip` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(200) NOT NULL,
  `browser` varchar(200) NOT NULL,
  `os` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `time` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip`
--

LOCK TABLES `ip` WRITE;
/*!40000 ALTER TABLE `ip` DISABLE KEYS */;
/*!40000 ALTER TABLE `ip` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_queue`
--

DROP TABLE IF EXISTS `job_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_queue` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_type` varchar(50) NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `tenant_id` int(11) NOT NULL,
  `attempts` int(11) DEFAULT 0,
  `max_attempts` int(11) DEFAULT 3,
  `delay_until` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_queue`
--

LOCK TABLES `job_queue` WRITE;
/*!40000 ALTER TABLE `job_queue` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_queue` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leads`
--

DROP TABLE IF EXISTS `leads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(100) DEFAULT 'New',
  `source` varchar(100) DEFAULT 'Web',
  `owner_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leads`
--

LOCK TABLES `leads` WRITE;
/*!40000 ALTER TABLE `leads` DISABLE KEYS */;
/*!40000 ALTER TABLE `leads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leaves`
--

DROP TABLE IF EXISTS `leaves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leaves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `employee_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `leave_type` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `reason` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `days` int(11) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leaves`
--

LOCK TABLES `leaves` WRITE;
/*!40000 ALTER TABLE `leaves` DISABLE KEYS */;
/*!40000 ALTER TABLE `leaves` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `location_bins`
--

DROP TABLE IF EXISTS `location_bins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `location_bins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `location_id` int(11) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `location_bins`
--

LOCK TABLES `location_bins` WRITE;
/*!40000 ALTER TABLE `location_bins` DISABLE KEYS */;
/*!40000 ALTER TABLE `location_bins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `locations`
--

DROP TABLE IF EXISTS `locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `locations`
--

LOCK TABLES `locations` WRITE;
/*!40000 ALTER TABLE `locations` DISABLE KEYS */;
INSERT INTO `locations` VALUES (1,1,'Main Branch','MAIN-01','branch','Main Street',NULL,'+254 700 000 000','store@v-commerce.com',1,'2026-10-30 16:45:28',NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `locations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `attempt_time` datetime DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0,
  `failure_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_time` (`ip_address`,`attempt_time`),
  KEY `idx_email_time` (`email`,`attempt_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_logs`
--

DROP TABLE IF EXISTS `login_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `status` enum('success','failed') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_logs`
--

LOCK TABLES `login_logs` WRITE;
/*!40000 ALTER TABLE `login_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mpesa_transactions`
--

DROP TABLE IF EXISTS `mpesa_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mpesa_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mpesa_transactions`
--

LOCK TABLES `mpesa_transactions` WRITE;
/*!40000 ALTER TABLE `mpesa_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `mpesa_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mwanacare_enrollment`
--

DROP TABLE IF EXISTS `mwanacare_enrollment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mwanacare_enrollment` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `school_name` varchar(150) DEFAULT NULL,
  `student_name` varchar(150) DEFAULT NULL,
  `insurance_type` varchar(100) DEFAULT 'Student Coverage',
  `message` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mwanacare_enrollment`
--

LOCK TABLES `mwanacare_enrollment` WRITE;
/*!40000 ALTER TABLE `mwanacare_enrollment` DISABLE KEYS */;
/*!40000 ALTER TABLE `mwanacare_enrollment` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `newsletter_subscribers`
--

DROP TABLE IF EXISTS `newsletter_subscribers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `discount_code` varchar(20) NOT NULL,
  `status` enum('active','unsubscribed','bounced') DEFAULT 'active',
  `subscribed_at` datetime NOT NULL,
  `unsubscribed_at` datetime DEFAULT NULL,
  `last_notified` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `newsletter_subscribers`
--

LOCK TABLES `newsletter_subscribers` WRITE;
/*!40000 ALTER TABLE `newsletter_subscribers` DISABLE KEYS */;
/*!40000 ALTER TABLE `newsletter_subscribers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notes`
--

DROP TABLE IF EXISTS `notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `color` varchar(50) DEFAULT 'bg-primary',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notes`
--

LOCK TABLES `notes` WRITE;
/*!40000 ALTER TABLE `notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(15,2) DEFAULT 0.00,
  `tax` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `user_id` int(11) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `order_no` varchar(50) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(15,2) DEFAULT 0.00,
  `tax` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `shipping_cost` decimal(15,2) DEFAULT 0.00,
  `payment_method` varchar(50) DEFAULT 'cash',
  `payment_id` int(11) DEFAULT NULL,
  `reference` varchar(200) DEFAULT NULL,
  `mpesa_receipt_number` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'completed',
  `delivery_status` varchar(50) DEFAULT 'delivered',
  `notes` text DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `order_no` (`order_no`),
  KEY `location_id` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `partners`
--

DROP TABLE IF EXISTS `partners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `partners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `website_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `partners`
--

LOCK TABLES `partners` WRITE;
/*!40000 ALTER TABLE `partners` DISABLE KEYS */;
/*!40000 ALTER TABLE `partners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_intents`
--

DROP TABLE IF EXISTS `payment_intents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_intents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `expires_at` datetime DEFAULT (current_timestamp() + interval 15 minute),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_intents`
--

LOCK TABLES `payment_intents` WRITE;
/*!40000 ALTER TABLE `payment_intents` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_intents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `order_no` varchar(50) DEFAULT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cash_received` decimal(15,2) DEFAULT NULL,
  `change_due` decimal(15,2) DEFAULT NULL,
  `method` varchar(50) NOT NULL DEFAULT 'cash',
  `processed_by` int(11) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'success',
  `status` varchar(50) DEFAULT 'completed',
  `created_at` datetime DEFAULT current_timestamp(),
  `paid_at` datetime DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `is_refund` tinyint(1) DEFAULT 0,
  `original_payment_id` int(11) DEFAULT NULL,
  `refund_id` int(11) DEFAULT NULL,
  `refund_status` enum('none','partial','full') DEFAULT 'none',
  `intent_reference` varchar(50) DEFAULT NULL,
  `ledger_reference` varchar(50) DEFAULT NULL,
  `mode` enum('managed','recorded') DEFAULT 'managed',
  `settlement_status` enum('pending','settled','failed') DEFAULT 'pending',
  `settlement_reference` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `order_no` (`order_no`),
  KEY `reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paystack_payments`
--

DROP TABLE IF EXISTS `paystack_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paystack_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` int(11) NOT NULL,
  `status` varchar(255) NOT NULL,
  `transaction` varchar(200) NOT NULL,
  `reference` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  `checkout_type` varchar(20) DEFAULT 'registered',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paystack_payments`
--

LOCK TABLES `paystack_payments` WRITE;
/*!40000 ALTER TABLE `paystack_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `paystack_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pending_stock_movements`
--

DROP TABLE IF EXISTS `pending_stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pending_stock_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `synced_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pending_stock_movements`
--

LOCK TABLES `pending_stock_movements` WRITE;
/*!40000 ALTER TABLE `pending_stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `pending_stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permission`
--

DROP TABLE IF EXISTS `permission`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permission` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `permission` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permission`
--

LOCK TABLES `permission` WRITE;
/*!40000 ALTER TABLE `permission` DISABLE KEYS */;
INSERT INTO `permission` VALUES (1,'add_product',9,'2023-08-29 12:54:13'),(2,'edit_product',9,'2023-08-29 12:54:16'),(3,'add_users',9,'2023-08-29 12:54:19'),(4,'delete_category',9,'2023-08-29 12:54:29'),(5,'delete_groups',9,'2023-08-29 12:54:33'),(6,'delete_product',9,'2023-08-29 12:54:38'),(7,'add_category',9,'2023-08-29 12:54:50'),(9,'add_groups',9,'2023-08-29 12:55:03'),(10,'set-delete-password',9,'2023-08-29 12:55:12'),(11,'send_messages',9,'2023-08-29 12:55:32'),(12,'add-rights',9,'2023-08-29 12:56:21'),(13,'delete-user',9,'2023-08-29 12:57:34'),(14,'edit-user',9,'2023-08-29 12:57:43'),(15,'create_invoice',1,'2025-05-30 09:34:28'),(16,'create_quote',1,'2025-05-30 09:37:13'),(17,'send_email',-1,'2025-05-30 10:12:35'),(19,'create_project',-1,'2025-05-30 10:13:20'),(20,'edit_project',-1,'2025-05-30 10:13:40'),(21,'delete_project',-1,'2025-05-30 10:13:49'),(22,'view_report',-1,'2025-05-30 10:14:04'),(23,'customers',-1,'2025-05-30 10:14:18'),(24,'create_customer',-1,'2025-05-30 10:14:27'),(25,'edit_customer',-1,'2025-05-30 10:14:35'),(26,'delete_customer',-1,'2025-05-30 10:14:42'),(27,'view_customer',-1,'2025-05-30 10:15:12'),(28,'view_projects',-1,'2025-05-30 10:15:30'),(29,'create_debit',-1,'2025-05-30 10:15:48'),(30,'transaction_categories',-1,'2025-05-30 10:16:12'),(31,'settings',-1,'2025-05-30 10:16:33'),(32,'create_privileges',-1,'2025-05-30 10:17:05'),(33,'taxes',-1,'2025-07-26 12:01:31'),(34,'company_profile',-1,'2026-07-23 15:17:13');
/*!40000 ALTER TABLE `permission` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `label` varchar(150) NOT NULL,
  `module` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'all_users','Allow All Users','users','2025-09-23 23:31:58'),(2,'read_users','Read Users','users','2025-09-23 23:31:58'),(3,'write_users','Write Users','users','2025-09-23 23:31:58'),(4,'create_users','Create Users','users','2025-09-23 23:31:58'),(5,'delete_users','Delete Users','users','2025-09-23 23:31:58'),(6,'import_users','Import Users','users','2025-09-23 23:31:58'),(7,'export_users','Export Users','users','2025-09-23 23:31:58'),(8,'all_roles','Allow All Roles','roles','2025-09-23 23:31:58'),(9,'read_roles','Read Roles','roles','2025-09-23 23:31:58'),(10,'write_roles','Write Roles','roles','2025-09-23 23:31:58'),(11,'create_roles','Create Roles','roles','2025-09-23 23:31:58'),(12,'delete_roles','Delete Roles','roles','2025-09-23 23:31:58'),(13,'all_products','Allow All Products','products','2025-09-23 23:31:58'),(14,'read_products','Read Products','products','2025-09-23 23:31:58'),(15,'write_products','Write Products','products','2025-09-23 23:31:58'),(16,'create_products','Create Products','products','2025-09-23 23:31:58'),(17,'delete_products','Delete Products','products','2025-09-23 23:31:58'),(18,'import_products','Import Products','products','2025-09-23 23:31:58'),(19,'export_products','Export Products','products','2025-09-23 23:31:58'),(20,'all_inventory','Allow All Inventory','inventory','2025-09-23 23:31:58'),(21,'read_inventory','Read Inventory','inventory','2025-09-23 23:31:58'),(22,'write_inventory','Write Inventory','inventory','2025-09-23 23:31:58'),(23,'create_inventory','Create Inventory','inventory','2025-09-23 23:31:58'),(24,'delete_inventory','Delete Inventory','inventory','2025-09-23 23:31:58'),(25,'all_sales','Allow All Sales','sales','2025-09-23 23:31:58'),(26,'read_sales','Read Sales','sales','2025-09-23 23:31:58'),(27,'write_sales','Write Sales','sales','2025-09-23 23:31:58'),(28,'create_sales','Create Sales','sales','2025-09-23 23:31:58'),(29,'delete_sales','Delete Sales','sales','2025-09-23 23:31:58'),(30,'export_sales','Export Sales','sales','2025-09-23 23:31:58'),(31,'all_purchases','Allow All Purchases','purchases','2025-09-23 23:31:58'),(32,'read_purchases','Read Purchases','purchases','2025-09-23 23:31:58'),(33,'write_purchases','Write Purchases','purchases','2025-09-23 23:31:58'),(34,'create_purchases','Create Purchases','purchases','2025-09-23 23:31:58'),(35,'delete_purchases','Delete Purchases','purchases','2025-09-23 23:31:58'),(36,'all_customers','Allow All Customers','customers','2025-09-23 23:31:58'),(37,'read_customers','Read Customers','customers','2025-09-23 23:31:58'),(38,'write_customers','Write Customers','customers','2025-09-23 23:31:58'),(39,'create_customers','Create Customers','customers','2025-09-23 23:31:58'),(40,'delete_customers','Delete Customers','customers','2025-09-23 23:31:58'),(41,'import_customers','Import Customers','customers','2025-09-23 23:31:58'),(42,'export_customers','Export Customers','customers','2025-09-23 23:31:58'),(43,'all_suppliers','Allow All Suppliers','suppliers','2025-09-23 23:31:58'),(44,'read_suppliers','Read Suppliers','suppliers','2025-09-23 23:31:58'),(45,'write_suppliers','Write Suppliers','suppliers','2025-09-23 23:31:58'),(46,'create_suppliers','Create Suppliers','suppliers','2025-09-23 23:31:58'),(47,'delete_suppliers','Delete Suppliers','suppliers','2025-09-23 23:31:58'),(48,'all_reports','Allow All Reports','reports','2025-09-23 23:31:58'),(49,'read_reports','Read Reports','reports','2025-09-23 23:31:58'),(50,'export_reports','Export Reports','reports','2025-09-23 23:31:58'),(51,'all_accounting','Allow All Accounting','accounting','2025-09-23 23:31:58'),(52,'read_accounting','Read Accounting','accounting','2025-09-23 23:31:58'),(53,'write_accounting','Write Accounting','accounting','2025-09-23 23:31:58'),(54,'create_accounting','Create Accounting','accounting','2025-09-23 23:31:58'),(55,'delete_accounting','Delete Accounting','accounting','2025-09-23 23:31:58'),(56,'export_accounting','Export Accounting','accounting','2025-09-23 23:31:58'),(57,'all_settings','Allow All Settings','settings','2025-09-23 23:31:58'),(58,'read_settings','Read Settings','settings','2025-09-23 23:31:58'),(59,'write_settings','Write Settings','settings','2025-09-23 23:31:58'),(60,'update_settings','Update Settings','settings','2025-09-23 23:31:58'),(61,'import_accounting','Import Accounting','accounting','2025-09-23 23:32:41'),(62,'import_inventory','Import Inventory','inventory','2025-09-23 23:32:41'),(63,'export_inventory','Export Inventory','inventory','2025-09-23 23:32:41'),(64,'import_purchases','Import Purchases','purchases','2025-09-23 23:32:41'),(65,'export_purchases','Export Purchases','purchases','2025-09-23 23:32:41'),(66,'write_reports','Write Reports','reports','2025-09-23 23:32:41'),(67,'create_reports','Create Reports','reports','2025-09-23 23:32:41'),(68,'delete_reports','Delete Reports','reports','2025-09-23 23:32:41'),(69,'import_reports','Import Reports','reports','2025-09-23 23:32:41'),(70,'import_roles','Import Roles','roles','2025-09-23 23:32:41'),(71,'export_roles','Export Roles','roles','2025-09-23 23:32:42'),(72,'import_sales','Import Sales','sales','2025-09-23 23:32:42'),(73,'create_settings','Create Settings','settings','2025-09-23 23:32:42'),(74,'delete_settings','Delete Settings','settings','2025-09-23 23:32:42'),(75,'import_settings','Import Settings','settings','2025-09-23 23:32:42'),(76,'export_settings','Export Settings','settings','2025-09-23 23:32:42'),(77,'import_suppliers','Import Suppliers','suppliers','2025-09-23 23:32:42'),(78,'export_suppliers','Export Suppliers','suppliers','2025-09-23 23:32:42'),(79,'pos_settings_access','POS Settings','settings','2025-10-21 08:11:01'),(80,'approve_returns','Approve Sale Returns','sales','2025-10-22 16:01:04'),(81,'approve_refunds','Approve Refunds','sales','2025-10-31 22:57:10'),(82,'read_categories','Read Categories','products','2025-11-24 07:45:44'),(83,'write_categories','Write Categories','products','2025-11-24 07:45:44'),(84,'create_categories','Create Categories','products','2025-11-24 07:45:44'),(85,'delete_categories','Delete Categories','products','2025-11-24 07:45:44'),(86,'read_subcategories','Read Sub Categories','products','2025-11-24 07:45:44'),(87,'write_subcategories','Write Sub Categories','products','2025-11-24 07:45:44'),(88,'create_subcategories','Create Sub Categories','products','2025-11-24 07:45:44'),(89,'delete_subcategories','Delete Sub Categories','products','2025-11-24 07:45:44'),(90,'read_brands','Read Brands','products','2025-11-24 07:45:44'),(91,'write_brands','Write Brands','products','2025-11-24 07:45:44'),(92,'create_brands','Create Brands','products','2025-11-24 07:45:44'),(93,'delete_brands','Delete Brands','products','2025-11-24 07:45:44'),(94,'print_barcode','Print Barcode','products','2025-11-24 07:45:44'),(95,'print_qrcode','Print QR Code','products','2025-11-24 07:45:44'),(96,'read_quotations','Read Quotations','sales','2025-11-24 07:47:59'),(97,'write_quotations','Write Quotations','sales','2025-11-24 07:47:59'),(98,'create_quotations','Create Quotations','sales','2025-11-24 07:47:59'),(99,'delete_quotations','Delete Quotations','sales','2025-11-24 07:47:59'),(100,'read_sales_reports','Read Sales Reports','reports','2025-11-24 07:51:21'),(101,'read_purchase_reports','Read Purchase Reports','reports','2025-11-24 07:51:21'),(102,'read_inventory_reports','Read Inventory Reports','reports','2025-11-24 07:51:21'),(103,'read_product_reports','Read Product Reports','reports','2025-11-24 07:51:21'),(104,'read_financial_reports','Read Financial Reports','reports','2025-11-24 07:51:21'),(105,'all_payments','Allow All Payments','payments','2025-12-18 20:11:33'),(106,'read_payments','Read Payments','payments','2025-12-18 20:11:33'),(107,'write_payments','Write Payments','payments','2025-12-18 20:11:33'),(108,'create_payments','Create Payments','payments','2025-12-18 20:11:33'),(109,'delete_payments','Delete Payments','payments','2025-12-18 20:11:33'),(110,'export_payments','Export Payments','payments','2025-12-18 20:11:33'),(111,'process_payments','Process Payments','payments','2025-12-18 20:11:33'),(112,'refund_payments','Refund Payments','payments','2025-12-18 20:11:33'),(113,'view_payment_reports','View Payment Reports','payments','2025-12-18 20:11:33'),(114,'all_ledger','Allow All Ledger','ledger','2025-12-18 20:11:33'),(115,'read_ledger','Read Ledger','ledger','2025-12-18 20:11:33'),(116,'write_ledger','Write Ledger','ledger','2025-12-18 20:11:33'),(117,'export_ledger','Export Ledger','ledger','2025-12-18 20:11:33'),(118,'all_settlements','Allow All Settlements','settlements','2025-12-18 20:11:33'),(119,'read_settlements','Read Settlements','settlements','2025-12-18 20:11:33'),(120,'write_settlements','Write Settlements','settlements','2025-12-18 20:11:33'),(121,'create_settlements','Create Settlements','settlements','2025-12-18 20:11:33'),(122,'process_settlements','Process Settlements','settlements','2025-12-18 20:11:33'),(123,'export_settlements','Export Settlements','settlements','2025-12-18 20:11:33'),(124,'all_vpay_config','Allow All VPAY Config','vpay_config','2025-12-18 20:11:33'),(125,'read_vpay_config','Read VPAY Config','vpay_config','2025-12-18 20:11:33'),(126,'write_vpay_config','Write VPAY Config','vpay_config','2025-12-18 20:11:33'),(127,'update_vpay_config','Update VPAY Config','vpay_config','2025-12-18 20:11:33'),(128,'pos_access','POS Access','pos','2025-12-18 20:11:33'),(129,'process_sales','Process Sales','pos','2025-12-18 20:11:33'),(130,'void_sales','Void Sales','pos','2025-12-18 20:11:33'),(131,'process_refunds','Process Refunds','pos','2025-12-18 20:11:33'),(132,'view_receipts','View Receipts','pos','2025-12-18 20:11:33'),(133,'print_receipts','Print Receipts','pos','2025-12-18 20:11:33'),(134,'manage_tenant_settings','Manage Tenant Settings','tenant','2025-12-18 20:11:33'),(135,'view_tenant_reports','View Tenant Reports','tenant','2025-12-18 20:11:33'),(136,'manage_tenant_users','Manage Tenant Users','tenant','2025-12-18 20:11:33'),(137,'all_leads','Allow All Leads','leads','2026-09-24 18:08:38'),(138,'read_leads','Read Leads','leads','2026-09-24 18:08:39'),(139,'create_leads','Create Leads','leads','2026-09-24 18:08:39'),(140,'edit_leads','Edit Leads','leads','2026-09-24 18:08:39'),(141,'delete_leads','Delete Leads','leads','2026-09-24 18:08:39'),(142,'export_leads','Export Leads','leads','2026-09-24 18:08:39'),(143,'all_proposals','Allow All Proposals','proposals','2026-09-24 18:08:39'),(144,'read_proposals','Read Proposals','proposals','2026-09-24 18:08:39'),(145,'create_proposals','Create Proposals','proposals','2026-09-24 18:08:39'),(146,'edit_proposals','Edit Proposals','proposals','2026-09-24 18:08:39'),(147,'delete_proposals','Delete Proposals','proposals','2026-09-24 18:08:39'),(148,'export_proposals','Export Proposals','proposals','2026-09-24 18:08:39'),(149,'all_invoices','Allow All Invoices','invoices','2026-09-24 18:08:39'),(150,'read_invoices','Read Invoices','invoices','2026-09-24 18:08:39'),(151,'create_invoices','Create Invoices','invoices','2026-09-24 18:08:39'),(152,'edit_invoices','Edit Invoices','invoices','2026-09-24 18:08:39'),(153,'delete_invoices','Delete Invoices','invoices','2026-09-24 18:08:39'),(154,'export_invoices','Export Invoices','invoices','2026-09-24 18:08:39'),(155,'print_invoices','Print Invoices','invoices','2026-09-24 18:08:39'),(156,'all_transactions','Allow All Transactions','transactions','2026-09-24 18:08:39'),(157,'read_transactions','Read Transactions','transactions','2026-09-24 18:08:40'),(158,'create_transactions','Create Transactions','transactions','2026-09-24 18:08:40'),(159,'edit_transactions','Edit Transactions','transactions','2026-09-24 18:08:40'),(160,'delete_transactions','Delete Transactions','transactions','2026-09-24 18:08:40'),(161,'export_transactions','Export Transactions','transactions','2026-09-24 18:08:40'),(162,'all_taxes','Allow All Taxes','taxes','2026-09-24 18:08:40'),(163,'read_taxes','Read Taxes','taxes','2026-09-24 18:08:40'),(164,'create_taxes','Create Taxes','taxes','2026-09-24 18:08:40'),(165,'edit_taxes','Edit Taxes','taxes','2026-09-24 18:08:40'),(166,'delete_taxes','Delete Taxes','taxes','2026-09-24 18:08:40'),(167,'all_expenditures','Allow All Expenditures','expenditures','2026-09-24 18:08:40'),(168,'read_expenditures','Read Expenditures','expenditures','2026-09-24 18:08:40'),(169,'create_expenditures','Create Expenditures','expenditures','2026-09-24 18:08:40'),(170,'edit_expenditures','Edit Expenditures','expenditures','2026-09-24 18:08:40'),(171,'delete_expenditures','Delete Expenditures','expenditures','2026-09-24 18:08:40'),(172,'export_expenditures','Export Expenditures','expenditures','2026-09-24 18:08:40'),(173,'all_projects','Allow All Projects','projects','2026-09-24 18:08:40'),(174,'read_projects','Read Projects','projects','2026-09-24 18:08:40'),(175,'create_projects','Create Projects','projects','2026-09-24 18:08:40'),(176,'edit_projects','Edit Projects','projects','2026-09-24 18:08:40'),(177,'delete_projects','Delete Projects','projects','2026-09-24 18:08:41'),(178,'all_tasks','Allow All Tasks','tasks','2026-09-24 18:08:41'),(179,'read_tasks','Read Tasks','tasks','2026-09-24 18:08:41'),(180,'create_tasks','Create Tasks','tasks','2026-09-24 18:08:41'),(181,'edit_tasks','Edit Tasks','tasks','2026-09-24 18:08:41'),(182,'delete_tasks','Delete Tasks','tasks','2026-09-24 18:08:41'),(183,'all_file_storage','Allow All File Storage','file_storage','2026-09-24 18:08:41'),(184,'read_file_storage','Read Files','file_storage','2026-09-24 18:08:41'),(185,'upload_file_storage','Upload Files','file_storage','2026-09-24 18:08:41'),(186,'delete_file_storage','Delete Files','file_storage','2026-09-24 18:08:41'),(187,'all_sticky_notes','Allow All Sticky Notes','sticky_notes','2026-09-24 18:08:41'),(188,'read_sticky_notes','Read Sticky Notes','sticky_notes','2026-09-24 18:08:41'),(189,'create_sticky_notes','Create Sticky Notes','sticky_notes','2026-09-24 18:08:41'),(190,'delete_sticky_notes','Delete Sticky Notes','sticky_notes','2026-09-24 18:08:41'),(191,'all_employees','Allow All Employees','employees','2026-09-24 18:08:41'),(192,'read_employees','Read Employees','employees','2026-09-24 18:08:41'),(193,'create_employees','Create Employees','employees','2026-09-24 18:08:41'),(194,'edit_employees','Edit Employees','employees','2026-09-24 18:08:41'),(195,'delete_employees','Delete Employees','employees','2026-09-24 18:08:42'),(196,'export_employees','Export Employees','employees','2026-09-24 18:08:42'),(197,'all_salaries','Allow All Payroll','salaries','2026-09-24 18:08:42'),(198,'read_salaries','Read Payroll','salaries','2026-09-24 18:08:42'),(199,'create_salaries','Generate Payroll','salaries','2026-09-24 18:08:42'),(200,'edit_salaries','Edit Payroll','salaries','2026-09-24 18:08:42'),(201,'delete_salaries','Delete Payroll','salaries','2026-09-24 18:08:42'),(202,'export_salaries','Export Payroll','salaries','2026-09-24 18:08:42'),(203,'all_leaves','Allow All Leaves','leaves','2026-09-24 18:08:42'),(204,'read_leaves','Read Leaves','leaves','2026-09-24 18:08:42'),(205,'create_leaves','Apply Leaves','leaves','2026-09-24 18:08:42'),(206,'approve_leaves','Approve Leaves','leaves','2026-09-24 18:08:42'),(207,'reject_leaves','Reject Leaves','leaves','2026-09-24 18:08:42'),(208,'edit_leaves','Edit Leaves','leaves','2026-09-24 18:08:42'),(209,'delete_leaves','Delete Leaves','leaves','2026-09-24 18:08:42'),(210,'all_timesheets','Allow All Timesheets','timesheets','2026-09-24 18:08:42'),(211,'read_timesheets','Read Timesheets','timesheets','2026-09-24 18:08:42'),(212,'create_timesheets','Log Timesheets','timesheets','2026-09-24 18:08:42'),(213,'approve_timesheets','Approve Timesheets','timesheets','2026-09-24 18:08:42'),(214,'reject_timesheets','Reject Timesheets','timesheets','2026-09-24 18:08:42'),(215,'edit_timesheets','Edit Timesheets','timesheets','2026-09-24 18:08:42'),(216,'delete_timesheets','Delete Timesheets','timesheets','2026-09-24 18:08:42'),(217,'all_email_box','Allow All Email Box','communications','2026-09-24 18:08:42'),(218,'read_email_box','Read Emails','communications','2026-09-24 18:08:42'),(219,'send_email_box','Send Emails','communications','2026-09-24 18:08:43'),(220,'all_team_chat','Allow All Team Chat','communications','2026-09-24 18:08:43'),(221,'read_team_chat','Access Chat','communications','2026-09-24 18:08:43'),(222,'send_team_chat','Send Chat Messages','communications','2026-09-24 18:08:43'),(223,'read_company_profile','Read Company Profile','company','2026-09-24 18:08:43'),(224,'edit_company_profile','Edit Company Profile','company','2026-09-24 18:08:43'),(225,'read_subscription','View Subscription','company','2026-09-24 18:08:43'),(226,'manage_subscription','Manage Subscription','company','2026-09-24 18:08:43'),(227,'read_mpesa_setup','View M-Pesa Setup','company','2026-09-24 18:08:43'),(228,'edit_mpesa_setup','Configure M-Pesa','company','2026-09-24 18:08:43'),(229,'all_branches','Allow All Branches','branches','2026-10-03 13:53:03'),(230,'read_branches','Read Branches','branches','2026-10-03 13:53:03'),(231,'create_branches','Create Branches','branches','2026-10-03 13:53:03'),(232,'edit_branches','Edit Branches','branches','2026-10-03 13:53:03'),(233,'delete_branches','Delete Branches','branches','2026-10-03 13:53:04'),(234,'export_branches','Export Branches','branches','2026-10-03 13:53:04'),(235,'switch_branches','Switch Branches','branches','2026-10-03 13:53:04');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plan_downloads`
--

DROP TABLE IF EXISTS `plan_downloads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_downloads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `downloaded_at` datetime DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plan_downloads`
--

LOCK TABLES `plan_downloads` WRITE;
/*!40000 ALTER TABLE `plan_downloads` DISABLE KEYS */;
/*!40000 ALTER TABLE `plan_downloads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plan_entitlements`
--

DROP TABLE IF EXISTS `plan_entitlements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_entitlements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plan_key` varchar(50) NOT NULL DEFAULT 'FREE',
  `feature_key` varchar(100) NOT NULL,
  `limit_type` enum('usage','resource','storage','trial','unlimited','restricted') NOT NULL,
  `limit_value` bigint(20) DEFAULT NULL,
  `reset_period` enum('monthly','none','once') NOT NULL DEFAULT 'none',
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_plan_feature` (`plan_key`,`feature_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plan_entitlements`
--

LOCK TABLES `plan_entitlements` WRITE;
/*!40000 ALTER TABLE `plan_entitlements` DISABLE KEYS */;
INSERT INTO `plan_entitlements` VALUES (1,'FREE','invoices','usage',30,'monthly',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(2,'FREE','quotations','usage',20,'monthly',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(3,'FREE','customers','resource',15,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(4,'FREE','products','resource',50,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(5,'FREE','expenses','usage',30,'monthly',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(6,'FREE','pos_transactions','usage',100,'monthly',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(7,'FREE','branches','resource',1,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(8,'FREE','workspace_projects','resource',10,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(9,'FREE','file_storage','storage',15728640,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(10,'FREE','sticky_notes','unlimited',NULL,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(11,'FREE','tasks','unlimited',NULL,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(12,'FREE','hr','trial',14,'once',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(13,'FREE','communication','trial',14,'once',1,'2026-10-02 11:51:48','2026-10-02 11:51:48'),(14,'FREE','additional_roles','restricted',0,'none',1,'2026-10-02 11:51:48','2026-10-02 11:51:48');
/*!40000 ALTER TABLE `plan_entitlements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portfolio`
--

DROP TABLE IF EXISTS `portfolio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portfolio` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `images` text NOT NULL,
  `video_link` varchar(255) DEFAULT NULL,
  `publish_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolio`
--

LOCK TABLES `portfolio` WRITE;
/*!40000 ALTER TABLE `portfolio` DISABLE KEYS */;
/*!40000 ALTER TABLE `portfolio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portfolio_projects`
--

DROP TABLE IF EXISTS `portfolio_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portfolio_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `description_file` varchar(255) NOT NULL,
  `image_files` text DEFAULT NULL,
  `publish_status` tinyint(1) DEFAULT 1,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description_file` varchar(255) DEFAULT NULL,
  `client` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolio_projects`
--

LOCK TABLES `portfolio_projects` WRITE;
/*!40000 ALTER TABLE `portfolio_projects` DISABLE KEYS */;
/*!40000 ALTER TABLE `portfolio_projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pricing_tiers`
--

DROP TABLE IF EXISTS `pricing_tiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pricing_tiers` (
  `tier_id` int(11) NOT NULL,
  `tier_name` varchar(100) NOT NULL,
  `price_monthly` decimal(10,2) NOT NULL,
  `price_yearly` decimal(10,2) DEFAULT NULL,
  `max_users` int(11) NOT NULL,
  `features` text DEFAULT NULL,
  `is_trial` tinyint(1) DEFAULT 0,
  `trial_days` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `max_branches` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pricing_tiers`
--

LOCK TABLES `pricing_tiers` WRITE;
/*!40000 ALTER TABLE `pricing_tiers` DISABLE KEYS */;
INSERT INTO `pricing_tiers` VALUES (1,'Free Trial',0.00,0.00,1,'30-day free trial|POS|Invoicing|Receipts|Product management|Customer management|Expense tracking|Basic inventory|Basic reports|Payment recording|Business dashboard|Email support',1,30,1,'2026-09-24 11:47:21',1),(2,'Basic',398.00,3980.00,1,'POS|Invoicing|Receipts|Product management|Customer management|Expense tracking|Basic sales reports|Payment recording|Business dashboard|Email support',0,0,1,'2026-09-24 11:47:21',1),(3,'Business',1624.00,16240.00,5,'Everything in Basic|Up to 5 users|Up to 2 branches|Full inventory management|Purchasing|Supplier management|Customer balances|Profit and loss reports|Advanced sales reports|Inventory reports|Low-stock alerts|User permissions|Multiple payment methods|Customer statements|Data export|Automated backups|AI business analytics|Priority support',0,0,1,'2026-09-24 11:47:21',2),(4,'Professional',4998.00,49980.00,15,'Everything in Business|Up to 15 users|Up to 5 branches|Multiple warehouses|Advanced inventory management|Advanced purchasing|Advanced user permissions|Advanced analytics|AI business insights|Sales forecasting|Branch performance analysis|Inventory valuation|Advanced financial reports|API access|Business integrations|Priority support',0,0,1,'2026-09-24 11:47:21',5),(5,'Enterprise',0.00,0.00,999,'Everything in Professional|Unlimited users|Custom branches|Multiple warehouses|Custom workflows|Custom integrations|API integrations|Custom reporting|Data migration|Dedicated onboarding|Dedicated support|Enterprise solutions',0,0,1,'2026-09-24 11:47:21',999);
/*!40000 ALTER TABLE `pricing_tiers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_branch_stocks`
--

DROP TABLE IF EXISTS `product_branch_stocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_branch_stocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `quantity` decimal(18,4) DEFAULT 0.0000,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_branch_stocks`
--

LOCK TABLES `product_branch_stocks` WRITE;
/*!40000 ALTER TABLE `product_branch_stocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_branch_stocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_images`
--

DROP TABLE IF EXISTS `product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_images`
--

LOCK TABLES `product_images` WRITE;
/*!40000 ALTER TABLE `product_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_prices`
--

DROP TABLE IF EXISTS `product_prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_prices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_prices`
--

LOCK TABLES `product_prices` WRITE;
/*!40000 ALTER TABLE `product_prices` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_prices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_stocks`
--

DROP TABLE IF EXISTS `product_stocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_stocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_stocks`
--

LOCK TABLES `product_stocks` WRITE;
/*!40000 ALTER TABLE `product_stocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_stocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_suppliers`
--

DROP TABLE IF EXISTS `product_suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_suppliers`
--

LOCK TABLES `product_suppliers` WRITE;
/*!40000 ALTER TABLE `product_suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `category_id` int(11) DEFAULT NULL,
  `subcategory_id` int(11) DEFAULT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `sku` varchar(100) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `unit` varchar(50) DEFAULT 'pcs',
  `price` decimal(15,2) DEFAULT 0.00,
  `cost` decimal(15,2) DEFAULT 0.00,
  `quantity` decimal(10,2) DEFAULT 0.00,
  `reorder_level` decimal(10,2) DEFAULT 0.00,
  `discount_type` varchar(20) DEFAULT 'none',
  `discount_value` decimal(15,2) DEFAULT 0.00,
  `tax_type` varchar(20) DEFAULT 'exclusive',
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `barcode_symbology` varchar(50) DEFAULT 'code128',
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
  `sales_channel` varchar(50) DEFAULT 'pos',
  `created_by` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `sku` (`sku`),
  KEY `barcode` (`barcode`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_expenditure_subtasks`
--

DROP TABLE IF EXISTS `project_expenditure_subtasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_expenditure_subtasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `expenditure_id` int(11) NOT NULL,
  `description` text NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `unit_cost` decimal(12,2) NOT NULL,
  `tax` decimal(12,2) DEFAULT 0.00,
  `total_cost` decimal(14,2) GENERATED ALWAYS AS (`quantity` * `unit_cost`) STORED,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_expenditure_subtasks`
--

LOCK TABLES `project_expenditure_subtasks` WRITE;
/*!40000 ALTER TABLE `project_expenditure_subtasks` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_expenditure_subtasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_expenditures`
--

DROP TABLE IF EXISTS `project_expenditures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_expenditures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `description` text NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_taxable` tinyint(1) DEFAULT 0,
  `status` varchar(50) DEFAULT 'Pending',
  `expenditure_date` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_expenditures`
--

LOCK TABLES `project_expenditures` WRITE;
/*!40000 ALTER TABLE `project_expenditures` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_expenditures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `customer_id` int(11) NOT NULL,
  `client` varchar(255) DEFAULT NULL,
  `project_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(255) DEFAULT 'Not Started',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `budget` decimal(12,2) DEFAULT NULL,
  `progress` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) NOT NULL,
  `amount_spent` decimal(10,2) DEFAULT 0.00,
  `location` varchar(255) DEFAULT NULL,
  `type_of_project` varchar(255) DEFAULT NULL,
  `project_manager_id` int(11) DEFAULT NULL,
  `team_members` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promotional_banners`
--

DROP TABLE IF EXISTS `promotional_banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `promotional_banners` (
  `banner_id` int(11) NOT NULL,
  `banner_title` varchar(100) NOT NULL,
  `banner_location` varchar(50) NOT NULL,
  `button_link` varchar(255) DEFAULT NULL,
  `banner_image` varchar(255) NOT NULL,
  `display_order` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promotional_banners`
--

LOCK TABLES `promotional_banners` WRITE;
/*!40000 ALTER TABLE `promotional_banners` DISABLE KEYS */;
/*!40000 ALTER TABLE `promotional_banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proposal_items`
--

DROP TABLE IF EXISTS `proposal_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proposal_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proposal_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proposal_items`
--

LOCK TABLES `proposal_items` WRITE;
/*!40000 ALTER TABLE `proposal_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `proposal_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proposals`
--

DROP TABLE IF EXISTS `proposals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proposals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `proposal_number` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `lead_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(50) DEFAULT 'Draft',
  `issue_date` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proposals`
--

LOCK TABLES `proposals` WRITE;
/*!40000 ALTER TABLE `proposals` DISABLE KEYS */;
/*!40000 ALTER TABLE `proposals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quotation_items`
--

DROP TABLE IF EXISTS `quotation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quotation_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quotation_id` int(11) NOT NULL,
  `tenant_id` int(11) DEFAULT 0,
  `item_description` varchar(255) DEFAULT NULL,
  `item_details` text DEFAULT NULL,
  `description` text NOT NULL,
  `quantity` decimal(15,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(15,2) DEFAULT 0.00,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quotation_items`
--

LOCK TABLES `quotation_items` WRITE;
/*!40000 ALTER TABLE `quotation_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `quotation_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quotations`
--

DROP TABLE IF EXISTS `quotations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quotations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `discount` decimal(15,2) DEFAULT 0.00,
  `discount_type` enum('fixed','percentage') DEFAULT 'fixed',
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `terms_conditions` text DEFAULT NULL,
  `status` enum('draft','sent','accepted','rejected','expired','cancelled') DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `template` varchar(50) DEFAULT 'modern',
  `quotation_prefix` varchar(20) DEFAULT 'QTN',
  `client_name` varchar(255) DEFAULT NULL,
  `client_email` varchar(255) DEFAULT NULL,
  `client_phone` varchar(50) DEFAULT NULL,
  `client_address` text DEFAULT NULL,
  `currency_symbol` varchar(10) DEFAULT '$',
  `payment_instructions` text DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `view_count` int(11) DEFAULT 0,
  `last_viewed` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quotations`
--

LOCK TABLES `quotations` WRITE;
/*!40000 ALTER TABLE `quotations` DISABLE KEYS */;
/*!40000 ALTER TABLE `quotations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quote_items`
--

DROP TABLE IF EXISTS `quote_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quote_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quote_id` int(11) NOT NULL,
  `product` varchar(255) DEFAULT NULL,
  `item_description` text DEFAULT NULL,
  `qty` int(11) DEFAULT 1,
  `price` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) GENERATED ALWAYS AS (`qty` * `price`) STORED,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quote_items`
--

LOCK TABLES `quote_items` WRITE;
/*!40000 ALTER TABLE `quote_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `quote_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quotes`
--

DROP TABLE IF EXISTS `quotes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quotes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `quote_number` varchar(50) NOT NULL,
  `quote_label` varchar(255) NOT NULL,
  `brand_image` varchar(255) NOT NULL,
  `quote_product` varchar(255) NOT NULL,
  `to_name` varchar(255) NOT NULL,
  `to_email` varchar(255) DEFAULT NULL,
  `to_phone` varchar(50) DEFAULT NULL,
  `to_company` varchar(255) DEFAULT NULL,
  `to_address` text DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `quote_notes` text DEFAULT NULL,
  `issue_date` datetime DEFAULT current_timestamp(),
  `valid_until` datetime DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(50) DEFAULT 'Draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `from_name` varchar(255) DEFAULT NULL,
  `from_email` varchar(255) DEFAULT NULL,
  `from_phone` varchar(50) DEFAULT NULL,
  `from_address` text DEFAULT NULL,
  `sub_total` decimal(10,2) DEFAULT NULL,
  `tax` varchar(50) DEFAULT NULL,
  `tax_amount` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `pdf_name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quotes`
--

LOCK TABLES `quotes` WRITE;
/*!40000 ALTER TABLE `quotes` DISABLE KEYS */;
/*!40000 ALTER TABLE `quotes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `receipts`
--

DROP TABLE IF EXISTS `receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receipts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `user_id` int(11) NOT NULL,
  `phone` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `receipt_name` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `receipts`
--

LOCK TABLES `receipts` WRITE;
/*!40000 ALTER TABLE `receipts` DISABLE KEYS */;
/*!40000 ALTER TABLE `receipts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refunds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `auto_processed` tinyint(1) DEFAULT 0 COMMENT '1 if automatically processed via Paystack',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refunds`
--

LOCK TABLES `refunds` WRITE;
/*!40000 ALTER TABLE `refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `refunds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `return_items`
--

DROP TABLE IF EXISTS `return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `return_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `product_code` varchar(100) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `return_qty` int(11) DEFAULT 1,
  `unit_price` decimal(15,2) DEFAULT 0.00,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `condition` enum('damaged','defective','wrong-item','customer-remorse','expired','other') DEFAULT 'other',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `return_items`
--

LOCK TABLES `return_items` WRITE;
/*!40000 ALTER TABLE `return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `returns`
--

DROP TABLE IF EXISTS `returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `location_id` bigint(20) unsigned NOT NULL,
  `return_no` varchar(100) NOT NULL,
  `order_no` varchar(100) DEFAULT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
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
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `status` enum('pending','approved','rejected','restocked') DEFAULT 'pending',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `restock_status` enum('pending','restocked') DEFAULT 'pending',
  `restocked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `restocked_by` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `returns`
--

LOCK TABLES `returns` WRITE;
/*!40000 ALTER TABLE `returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `rating` int(11) NOT NULL,
  `comment` longtext NOT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `granted` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1,1,0,1,'2026-10-30 16:45:16'),(2,1,2,0,1,'2026-10-30 16:45:16'),(3,1,3,0,1,'2026-10-30 16:45:16'),(4,1,4,0,1,'2026-10-30 16:45:16'),(5,1,5,0,1,'2026-10-30 16:45:16'),(6,1,6,0,1,'2026-10-30 16:45:16'),(7,1,7,0,1,'2026-10-30 16:45:17'),(8,1,8,0,1,'2026-10-30 16:45:17'),(9,1,9,0,1,'2026-10-30 16:45:17'),(10,1,10,0,1,'2026-10-30 16:45:17'),(11,1,11,0,1,'2026-10-30 16:45:17'),(12,1,12,0,1,'2026-10-30 16:45:17'),(13,1,13,0,1,'2026-10-30 16:45:17'),(14,1,14,0,1,'2026-10-30 16:45:17'),(15,1,15,0,1,'2026-10-30 16:45:17'),(16,1,16,0,1,'2026-10-30 16:45:17'),(17,1,17,0,1,'2026-10-30 16:45:17'),(18,1,18,0,1,'2026-10-30 16:45:17'),(19,1,19,0,1,'2026-10-30 16:45:17'),(20,1,20,0,1,'2026-10-30 16:45:17'),(21,1,21,0,1,'2026-10-30 16:45:17'),(22,1,22,0,1,'2026-10-30 16:45:17'),(23,1,23,0,1,'2026-10-30 16:45:17'),(24,1,24,0,1,'2026-10-30 16:45:18'),(25,1,25,0,1,'2026-10-30 16:45:18'),(26,1,26,0,1,'2026-10-30 16:45:18'),(27,1,27,0,1,'2026-10-30 16:45:18'),(28,1,28,0,1,'2026-10-30 16:45:18'),(29,1,29,0,1,'2026-10-30 16:45:18'),(30,1,30,0,1,'2026-10-30 16:45:18'),(31,1,31,0,1,'2026-10-30 16:45:18'),(32,1,32,0,1,'2026-10-30 16:45:18'),(33,1,33,0,1,'2026-10-30 16:45:18'),(34,1,34,0,1,'2026-10-30 16:45:18'),(35,1,35,0,1,'2026-10-30 16:45:18'),(36,1,36,0,1,'2026-10-30 16:45:18'),(37,1,37,0,1,'2026-10-30 16:45:19'),(38,1,38,0,1,'2026-10-30 16:45:19'),(39,1,39,0,1,'2026-10-30 16:45:19'),(40,1,40,0,1,'2026-10-30 16:45:19'),(41,1,41,0,1,'2026-10-30 16:45:19'),(42,1,42,0,1,'2026-10-30 16:45:19'),(43,1,43,0,1,'2026-10-30 16:45:19'),(44,1,44,0,1,'2026-10-30 16:45:19'),(45,1,45,0,1,'2026-10-30 16:45:19'),(46,1,46,0,1,'2026-10-30 16:45:19'),(47,1,47,0,1,'2026-10-30 16:45:19'),(48,1,48,0,1,'2026-10-30 16:45:19'),(49,1,49,0,1,'2026-10-30 16:45:19'),(50,1,50,0,1,'2026-10-30 16:45:19'),(51,1,51,0,1,'2026-10-30 16:45:19'),(52,1,52,0,1,'2026-10-30 16:45:19'),(53,1,53,0,1,'2026-10-30 16:45:20'),(54,1,54,0,1,'2026-10-30 16:45:20'),(55,1,55,0,1,'2026-10-30 16:45:20'),(56,1,56,0,1,'2026-10-30 16:45:20'),(57,1,57,0,1,'2026-10-30 16:45:20'),(58,1,58,0,1,'2026-10-30 16:45:20'),(59,1,59,0,1,'2026-10-30 16:45:20'),(60,1,60,0,1,'2026-10-30 16:45:20'),(61,1,61,0,1,'2026-10-30 16:45:20'),(62,1,62,0,1,'2026-10-30 16:45:20'),(63,1,63,0,1,'2026-10-30 16:45:20'),(64,1,64,0,1,'2026-10-30 16:45:20'),(65,1,65,0,1,'2026-10-30 16:45:20'),(66,1,66,0,1,'2026-10-30 16:45:20'),(67,1,67,0,1,'2026-10-30 16:45:20'),(68,1,68,0,1,'2026-10-30 16:45:20'),(69,1,69,0,1,'2026-10-30 16:45:20'),(70,1,70,0,1,'2026-10-30 16:45:20'),(71,1,71,0,1,'2026-10-30 16:45:20'),(72,1,72,0,1,'2026-10-30 16:45:20'),(73,1,73,0,1,'2026-10-30 16:45:20'),(74,1,74,0,1,'2026-10-30 16:45:21'),(75,1,75,0,1,'2026-10-30 16:45:21'),(76,1,76,0,1,'2026-10-30 16:45:21'),(77,1,77,0,1,'2026-10-30 16:45:21'),(78,1,78,0,1,'2026-10-30 16:45:21'),(79,1,79,0,1,'2026-10-30 16:45:21'),(80,1,80,0,1,'2026-10-30 16:45:21'),(81,1,81,0,1,'2026-10-30 16:45:21'),(82,1,82,0,1,'2026-10-30 16:45:21'),(83,1,83,0,1,'2026-10-30 16:45:21'),(84,1,84,0,1,'2026-10-30 16:45:21'),(85,1,85,0,1,'2026-10-30 16:45:21'),(86,1,86,0,1,'2026-10-30 16:45:21'),(87,1,87,0,1,'2026-10-30 16:45:21'),(88,1,88,0,1,'2026-10-30 16:45:21'),(89,1,89,0,1,'2026-10-30 16:45:21'),(90,1,90,0,1,'2026-10-30 16:45:21'),(91,1,91,0,1,'2026-10-30 16:45:21'),(92,1,92,0,1,'2026-10-30 16:45:21'),(93,1,93,0,1,'2026-10-30 16:45:21'),(94,1,94,0,1,'2026-10-30 16:45:21'),(95,1,95,0,1,'2026-10-30 16:45:21'),(96,1,96,0,1,'2026-10-30 16:45:21'),(97,1,97,0,1,'2026-10-30 16:45:21'),(98,1,98,0,1,'2026-10-30 16:45:21'),(99,1,99,0,1,'2026-10-30 16:45:21'),(100,1,100,0,1,'2026-10-30 16:45:21'),(101,1,101,0,1,'2026-10-30 16:45:22'),(102,1,102,0,1,'2026-10-30 16:45:22'),(103,1,103,0,1,'2026-10-30 16:45:22'),(104,1,104,0,1,'2026-10-30 16:45:22'),(105,1,105,0,1,'2026-10-30 16:45:22'),(106,1,106,0,1,'2026-10-30 16:45:22'),(107,1,107,0,1,'2026-10-30 16:45:22'),(108,1,108,0,1,'2026-10-30 16:45:22'),(109,1,109,0,1,'2026-10-30 16:45:22'),(110,1,110,0,1,'2026-10-30 16:45:22'),(111,1,111,0,1,'2026-10-30 16:45:22'),(112,1,112,0,1,'2026-10-30 16:45:22'),(113,1,113,0,1,'2026-10-30 16:45:22'),(114,1,114,0,1,'2026-10-30 16:45:22'),(115,1,115,0,1,'2026-10-30 16:45:22'),(116,1,116,0,1,'2026-10-30 16:45:22'),(117,1,117,0,1,'2026-10-30 16:45:22'),(118,1,118,0,1,'2026-10-30 16:45:22'),(119,1,119,0,1,'2026-10-30 16:45:22'),(120,1,120,0,1,'2026-10-30 16:45:22'),(121,1,121,0,1,'2026-10-30 16:45:22'),(122,1,122,0,1,'2026-10-30 16:45:22'),(123,1,123,0,1,'2026-10-30 16:45:22'),(124,1,124,0,1,'2026-10-30 16:45:22'),(125,1,125,0,1,'2026-10-30 16:45:23'),(126,1,126,0,1,'2026-10-30 16:45:23'),(127,1,127,0,1,'2026-10-30 16:45:23'),(128,1,128,0,1,'2026-10-30 16:45:23'),(129,1,129,0,1,'2026-10-30 16:45:23'),(130,1,130,0,1,'2026-10-30 16:45:23'),(131,1,131,0,1,'2026-10-30 16:45:23'),(132,1,132,0,1,'2026-10-30 16:45:23'),(133,1,133,0,1,'2026-10-30 16:45:23'),(134,1,134,0,1,'2026-10-30 16:45:23'),(135,1,135,0,1,'2026-10-30 16:45:23'),(136,1,136,0,1,'2026-10-30 16:45:23'),(137,1,137,0,1,'2026-10-30 16:45:23'),(138,1,138,0,1,'2026-10-30 16:45:23'),(139,1,139,0,1,'2026-10-30 16:45:23'),(140,1,140,0,1,'2026-10-30 16:45:23'),(141,1,141,0,1,'2026-10-30 16:45:23'),(142,1,142,0,1,'2026-10-30 16:45:23'),(143,1,143,0,1,'2026-10-30 16:45:23'),(144,1,144,0,1,'2026-10-30 16:45:23'),(145,1,145,0,1,'2026-10-30 16:45:23'),(146,1,146,0,1,'2026-10-30 16:45:23'),(147,1,147,0,1,'2026-10-30 16:45:23'),(148,1,148,0,1,'2026-10-30 16:45:23'),(149,1,149,0,1,'2026-10-30 16:45:23'),(150,1,150,0,1,'2026-10-30 16:45:23'),(151,1,151,0,1,'2026-10-30 16:45:23'),(152,1,152,0,1,'2026-10-30 16:45:23'),(153,1,153,0,1,'2026-10-30 16:45:23'),(154,1,154,0,1,'2026-10-30 16:45:23'),(155,1,155,0,1,'2026-10-30 16:45:23'),(156,1,156,0,1,'2026-10-30 16:45:23'),(157,1,157,0,1,'2026-10-30 16:45:23'),(158,1,158,0,1,'2026-10-30 16:45:24'),(159,1,159,0,1,'2026-10-30 16:45:24'),(160,1,160,0,1,'2026-10-30 16:45:24'),(161,1,161,0,1,'2026-10-30 16:45:24'),(162,1,162,0,1,'2026-10-30 16:45:24'),(163,1,163,0,1,'2026-10-30 16:45:24'),(164,1,164,0,1,'2026-10-30 16:45:24'),(165,1,165,0,1,'2026-10-30 16:45:24'),(166,1,166,0,1,'2026-10-30 16:45:24'),(167,1,167,0,1,'2026-10-30 16:45:24'),(168,1,168,0,1,'2026-10-30 16:45:24'),(169,1,169,0,1,'2026-10-30 16:45:24'),(170,1,170,0,1,'2026-10-30 16:45:24'),(171,1,171,0,1,'2026-10-30 16:45:24'),(172,1,172,0,1,'2026-10-30 16:45:24'),(173,1,173,0,1,'2026-10-30 16:45:24'),(174,1,174,0,1,'2026-10-30 16:45:24'),(175,1,175,0,1,'2026-10-30 16:45:24'),(176,1,176,0,1,'2026-10-30 16:45:24'),(177,1,177,0,1,'2026-10-30 16:45:24'),(178,1,178,0,1,'2026-10-30 16:45:24'),(179,1,179,0,1,'2026-10-30 16:45:24'),(180,1,180,0,1,'2026-10-30 16:45:24'),(181,1,181,0,1,'2026-10-30 16:45:24'),(182,1,182,0,1,'2026-10-30 16:45:24'),(183,1,183,0,1,'2026-10-30 16:45:25'),(184,1,184,0,1,'2026-10-30 16:45:25'),(185,1,185,0,1,'2026-10-30 16:45:25'),(186,1,186,0,1,'2026-10-30 16:45:25'),(187,1,187,0,1,'2026-10-30 16:45:25'),(188,1,188,0,1,'2026-10-30 16:45:25'),(189,1,189,0,1,'2026-10-30 16:45:25'),(190,1,190,0,1,'2026-10-30 16:45:25'),(191,1,191,0,1,'2026-10-30 16:45:25'),(192,1,192,0,1,'2026-10-30 16:45:25'),(193,1,193,0,1,'2026-10-30 16:45:25'),(194,1,194,0,1,'2026-10-30 16:45:25'),(195,1,195,0,1,'2026-10-30 16:45:25'),(196,1,196,0,1,'2026-10-30 16:45:25'),(197,1,197,0,1,'2026-10-30 16:45:25'),(198,1,198,0,1,'2026-10-30 16:45:25'),(199,1,199,0,1,'2026-10-30 16:45:25'),(200,1,200,0,1,'2026-10-30 16:45:25'),(201,1,201,0,1,'2026-10-30 16:45:25'),(202,1,202,0,1,'2026-10-30 16:45:25'),(203,1,203,0,1,'2026-10-30 16:45:25'),(204,1,204,0,1,'2026-10-30 16:45:25'),(205,1,205,0,1,'2026-10-30 16:45:25'),(206,1,206,0,1,'2026-10-30 16:45:25'),(207,1,207,0,1,'2026-10-30 16:45:25'),(208,1,208,0,1,'2026-10-30 16:45:25'),(209,1,209,0,1,'2026-10-30 16:45:26'),(210,1,210,0,1,'2026-10-30 16:45:26'),(211,1,211,0,1,'2026-10-30 16:45:26'),(212,1,212,0,1,'2026-10-30 16:45:26'),(213,1,213,0,1,'2026-10-30 16:45:26'),(214,1,214,0,1,'2026-10-30 16:45:26'),(215,1,215,0,1,'2026-10-30 16:45:26'),(216,1,216,0,1,'2026-10-30 16:45:26'),(217,1,217,0,1,'2026-10-30 16:45:26'),(218,1,218,0,1,'2026-10-30 16:45:26'),(219,1,219,0,1,'2026-10-30 16:45:26'),(220,1,220,0,1,'2026-10-30 16:45:26'),(221,1,221,0,1,'2026-10-30 16:45:26'),(222,1,222,0,1,'2026-10-30 16:45:26'),(223,1,223,0,1,'2026-10-30 16:45:26'),(224,1,224,0,1,'2026-10-30 16:45:26'),(225,1,225,0,1,'2026-10-30 16:45:26'),(226,1,226,0,1,'2026-10-30 16:45:26'),(227,1,227,0,1,'2026-10-30 16:45:26'),(228,1,228,0,1,'2026-10-30 16:45:26'),(229,1,229,0,1,'2026-10-30 16:45:26'),(230,1,230,0,1,'2026-10-30 16:45:26'),(231,1,231,0,1,'2026-10-30 16:45:26'),(232,1,232,0,1,'2026-10-30 16:45:26'),(233,1,233,0,1,'2026-10-30 16:45:26'),(234,1,234,0,1,'2026-10-30 16:45:26'),(235,1,235,0,1,'2026-10-30 16:45:26');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,1,'Administrator','active','2026-10-30 16:45:15','2026-10-30 16:45:15'),(2,1,'Cashier','active','2026-10-30 16:45:15','2026-10-30 16:45:15'),(3,1,'Store Manager','active','2026-10-30 16:45:15','2026-10-30 16:45:15'),(4,1,'Supervisor','active','2026-10-30 16:45:16','2026-10-30 16:45:16'),(5,1,'Accountant','active','2026-10-30 16:45:16','2026-10-30 16:45:16'),(6,1,'Inventory Manager','active','2026-10-30 16:45:16','2026-10-30 16:45:16'),(7,1,'Sales Representative','active','2026-10-30 16:45:16','2026-10-30 16:45:16');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `salaries`
--

DROP TABLE IF EXISTS `salaries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salaries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `employee_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `base_salary` decimal(15,2) NOT NULL DEFAULT 0.00,
  `allowances` decimal(15,2) NOT NULL DEFAULT 0.00,
  `deductions` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_frequency` varchar(50) DEFAULT 'Monthly',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `net_salary` decimal(15,2) DEFAULT 0.00,
  `pay_date` date DEFAULT NULL,
  `pay_month` varchar(50) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'paid',
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salaries`
--

LOCK TABLES `salaries` WRITE;
/*!40000 ALTER TABLE `salaries` DISABLE KEYS */;
/*!40000 ALTER TABLE `salaries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sent_emails`
--

DROP TABLE IF EXISTS `sent_emails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sent_emails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `filename` varchar(255) NOT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sent_emails`
--

LOCK TABLES `sent_emails` WRITE;
/*!40000 ALTER TABLE `sent_emails` DISABLE KEYS */;
/*!40000 ALTER TABLE `sent_emails` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settlements`
--

DROP TABLE IF EXISTS `settlements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settlements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settlements`
--

LOCK TABLES `settlements` WRITE;
/*!40000 ALTER TABLE `settlements` DISABLE KEYS */;
/*!40000 ALTER TABLE `settlements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipping`
--

DROP TABLE IF EXISTS `shipping`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shipping` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` longtext NOT NULL,
  `city` varchar(100) NOT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipping`
--

LOCK TABLES `shipping` WRITE;
/*!40000 ALTER TABLE `shipping` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipping` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `showcase`
--

DROP TABLE IF EXISTS `showcase`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `showcase` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `sub_title` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `imagename` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `showcase`
--

LOCK TABLES `showcase` WRITE;
/*!40000 ALTER TABLE `showcase` DISABLE KEYS */;
/*!40000 ALTER TABLE `showcase` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_credits`
--

DROP TABLE IF EXISTS `sms_credits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_credits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `balance` int(11) NOT NULL DEFAULT 10,
  `total_purchased` int(11) NOT NULL DEFAULT 0,
  `total_sent` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_credits`
--

LOCK TABLES `sms_credits` WRITE;
/*!40000 ALTER TABLE `sms_credits` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_credits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_logs`
--

DROP TABLE IF EXISTS `sms_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sender_id` varchar(20) NOT NULL,
  `recipient` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `network` varchar(50) DEFAULT 'other',
  `units_deducted` int(11) NOT NULL DEFAULT 1,
  `cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gateway_message_id` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Sent',
  `error_message` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_logs`
--

LOCK TABLES `sms_logs` WRITE;
/*!40000 ALTER TABLE `sms_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_pricing`
--

DROP TABLE IF EXISTS `sms_pricing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_pricing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `network` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `price_per_unit` decimal(10,2) NOT NULL DEFAULT 0.80,
  `currency` varchar(10) NOT NULL DEFAULT 'KES',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `network` (`network`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_pricing`
--

LOCK TABLES `sms_pricing` WRITE;
/*!40000 ALTER TABLE `sms_pricing` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_pricing` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_sender_ids`
--

DROP TABLE IF EXISTS `sms_sender_ids`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_sender_ids` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sender_id` varchar(11) NOT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `sample_content` text DEFAULT NULL,
  `certificate_file` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `requested_at` datetime DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_sender_ids`
--

LOCK TABLES `sms_sender_ids` WRITE;
/*!40000 ALTER TABLE `sms_sender_ids` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_sender_ids` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `speakers`
--

DROP TABLE IF EXISTS `speakers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `speakers` (
  `speaker_id` int(11) NOT NULL,
  `speaker_name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `designation` varchar(255) DEFAULT NULL,
  `organization` varchar(255) DEFAULT NULL,
  `session_topic` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `photo` text DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `social_facebook` varchar(255) DEFAULT NULL,
  `social_twitter` varchar(255) DEFAULT NULL,
  `social_linkedin` varchar(255) DEFAULT NULL,
  `date_created` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `speakers`
--

LOCK TABLES `speakers` WRITE;
/*!40000 ALTER TABLE `speakers` DISABLE KEYS */;
/*!40000 ALTER TABLE `speakers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sticky_notes`
--

DROP TABLE IF EXISTS `sticky_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sticky_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `color` varchar(20) DEFAULT 'warning',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sticky_notes`
--

LOCK TABLES `sticky_notes` WRITE;
/*!40000 ALTER TABLE `sticky_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `sticky_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfer_items`
--

DROP TABLE IF EXISTS `stock_transfer_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transfer_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty_requested` decimal(18,4) NOT NULL,
  `qty_shipped` decimal(18,4) DEFAULT 0.0000,
  `qty_received` decimal(18,4) DEFAULT 0.0000,
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfer_items`
--

LOCK TABLES `stock_transfer_items` WRITE;
/*!40000 ALTER TABLE `stock_transfer_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transfer_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfers`
--

DROP TABLE IF EXISTS `stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfers`
--

LOCK TABLES `stock_transfers` WRITE;
/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `storage_files`
--

DROP TABLE IF EXISTS `storage_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `storage_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `storage_files`
--

LOCK TABLES `storage_files` WRITE;
/*!40000 ALTER TABLE `storage_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `storage_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subcategories`
--

DROP TABLE IF EXISTS `subcategories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subcategories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subcategories`
--

LOCK TABLES `subcategories` WRITE;
/*!40000 ALTER TABLE `subcategories` DISABLE KEYS */;
/*!40000 ALTER TABLE `subcategories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `trial_end` date DEFAULT NULL,
  `next_billing_date` date DEFAULT NULL,
  `stripe_sub_id` varchar(255) DEFAULT NULL,
  `billing_cycle` varchar(20) DEFAULT 'monthly',
  `payment_reference` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriptions`
--

LOCK TABLES `subscriptions` WRITE;
/*!40000 ALTER TABLE `subscriptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sync_queue`
--

DROP TABLE IF EXISTS `sync_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sync_queue` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `record_ref` varchar(100) NOT NULL,
  `payload` longtext NOT NULL,
  `status` enum('pending','synced','failed') DEFAULT 'pending',
  `retry_count` int(11) DEFAULT 0,
  `last_error` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `synced_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_status` (`tenant_id`,`status`),
  KEY `idx_record_ref` (`record_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sync_queue`
--

LOCK TABLES `sync_queue` WRITE;
/*!40000 ALTER TABLE `sync_queue` DISABLE KEYS */;
/*!40000 ALTER TABLE `sync_queue` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sync_settings`
--

DROP TABLE IF EXISTS `sync_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sync_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tenant_key` (`tenant_id`,`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sync_settings`
--

LOCK TABLES `sync_settings` WRITE;
/*!40000 ALTER TABLE `sync_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `sync_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tasks`
--

DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `project_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `task_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `due_date` date DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `priority` varchar(50) DEFAULT 'medium',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tasks`
--

LOCK TABLES `tasks` WRITE;
/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `taxes`
--

DROP TABLE IF EXISTS `taxes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `taxes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `name` varchar(100) DEFAULT NULL,
  `tax_name` varchar(100) NOT NULL,
  `rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `type` enum('percentage','fixed') DEFAULT 'percentage',
  `status` varchar(50) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `taxes`
--

LOCK TABLES `taxes` WRITE;
/*!40000 ALTER TABLE `taxes` DISABLE KEYS */;
INSERT INTO `taxes` VALUES (1,0,'VAT','VAT',0.00,'percentage','active','2025-07-24 14:23:48'),(2,0,'Withholding Tax','Withholding Tax',0.00,'percentage','active','2025-07-24 14:26:22'); -- ids 3-4 (test rows for a deleted tenant) removed
/*!40000 ALTER TABLE `taxes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenant_payout_accounts`
--

DROP TABLE IF EXISTS `tenant_payout_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenant_payout_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `payout_type` enum('mpesa_till','mpesa_paybill','mpesa_phone','bank_account') NOT NULL,
  `account_name` varchar(255) DEFAULT NULL,
  `account_number` varchar(100) DEFAULT NULL,
  `bank_code` varchar(50) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenant_payout_accounts`
--

LOCK TABLES `tenant_payout_accounts` WRITE;
/*!40000 ALTER TABLE `tenant_payout_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `tenant_payout_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenants`
--

DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `country` varchar(100) DEFAULT 'Kenya',
  `currency` varchar(10) DEFAULT 'KES',
  `currency_symbol` varchar(10) DEFAULT 'KSh',
  `default_tax_rate` decimal(6,2) DEFAULT 0.00,
  `receipt_prefix` varchar(50) DEFAULT 'REC-',
  `invoice_prefix` varchar(50) DEFAULT 'INV-',
  `status` varchar(50) DEFAULT 'active',
  `activated_at` datetime DEFAULT NULL,
  `abandoned_reminder_sent_at` datetime DEFAULT NULL,
  `abandoned_resume_token` varchar(64) DEFAULT NULL,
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
  `onboarding_source` varchar(30) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `tax_pin` varchar(50) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_resume_token` (`abandoned_resume_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenants`
--

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES (1,'V-Commerce Store','v-commerce-store','wholesale_retail','+254 700 000 000','admin@v-commerce.com','Nairobi, Kenya','Kenya','KES','KSh',16.00,'RCP-','INV-','active',NULL,NULL,NULL,'2026-10-30 19:45:27','managed','near_instant',1,50000.00,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,'sandbox',0,NULL,0,'paybill',NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `timesheets`
--

DROP TABLE IF EXISTS `timesheets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timesheets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 0,
  `employee_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `task_name` varchar(255) NOT NULL,
  `hours_logged` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hours_worked` decimal(5,2) DEFAULT 0.00,
  `work_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'submitted',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `timesheets`
--

LOCK TABLES `timesheets` WRITE;
/*!40000 ALTER TABLE `timesheets` DISABLE KEYS */;
/*!40000 ALTER TABLE `timesheets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaction_categories`
--

DROP TABLE IF EXISTS `transaction_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaction_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `name` varchar(255) DEFAULT NULL,
  `category_name` varchar(255) NOT NULL,
  `type` enum('Credit','Debit') NOT NULL DEFAULT 'Credit',
  `description` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaction_categories`
--

LOCK TABLES `transaction_categories` WRITE;
/*!40000 ALTER TABLE `transaction_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaction_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `category_id` int(11) DEFAULT NULL,
  `transaction_category_id` int(11) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `mode_of_payment` varchar(100) DEFAULT NULL,
  `payment_method` varchar(100) DEFAULT NULL,
  `account` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `reference_no` (`reference_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usage_records`
--

DROP TABLE IF EXISTS `usage_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usage_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `business_id` int(11) NOT NULL,
  `feature_key` varchar(100) NOT NULL,
  `usage_count` int(11) NOT NULL DEFAULT 0,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_biz_feat_period` (`business_id`,`feature_key`,`period_start`),
  KEY `idx_biz_feat` (`business_id`,`feature_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usage_records`
--

LOCK TABLES `usage_records` WRITE;
/*!40000 ALTER TABLE `usage_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `usage_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_edit_logs`
--

DROP TABLE IF EXISTS `user_edit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_edit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `changes` text NOT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_edit_logs`
--

LOCK TABLES `user_edit_logs` WRITE;
/*!40000 ALTER TABLE `user_edit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_edit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_info`
--

DROP TABLE IF EXISTS `user_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_info` (
  `user_id` int(10) NOT NULL,
  `first_name` varchar(200) NOT NULL,
  `email` varchar(300) NOT NULL,
  `password` varchar(300) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `country` varchar(255) NOT NULL,
  `time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_info`
--

LOCK TABLES `user_info` WRITE;
/*!40000 ALTER TABLE `user_info` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_preferences`
--

DROP TABLE IF EXISTS `user_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_preferences` (
  `user_id` int(11) NOT NULL,
  `last_branch_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_preferences`
--

LOCK TABLES `user_preferences` WRITE;
/*!40000 ALTER TABLE `user_preferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_preferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_sessions`
--

DROP TABLE IF EXISTS `user_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` datetime DEFAULT current_timestamp(),
  `last_activity` datetime DEFAULT current_timestamp(),
  `logout_time` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `session_data` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_sessions`
--

LOCK TABLES `user_sessions` WRITE;
/*!40000 ALTER TABLE `user_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_tokens`
--

DROP TABLE IF EXISTS `user_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_tokens`
--

LOCK TABLES `user_tokens` WRITE;
/*!40000 ALTER TABLE `user_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL DEFAULT 1,
  `location_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL DEFAULT '',
  `username` varchar(255) DEFAULT '',
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'admin',
  `privileges` text DEFAULT NULL,
  `imap_password` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `password_changed_at` datetime DEFAULT NULL,
  `password_reset_token` varchar(100) DEFAULT NULL,
  `password_reset_expires` datetime DEFAULT NULL,
  `reset_code` varchar(10) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `login_attempts` int(11) DEFAULT 0,
  `account_locked_until` datetime DEFAULT NULL,
  `two_factor_enabled` tinyint(1) DEFAULT 0,
  `two_factor_secret` varchar(255) DEFAULT NULL,
  `session_token` varchar(100) DEFAULT NULL,
  `last_activity` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `is_email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,1,'Store Administrator','admin','admin@v-commerce.com','$2y$10$1zIIM7za66SOtQP8TOqJ0eJi0Y45.3zoYiB2MI5t7s1oh2prS2INm','+254 700 000 000',NULL,'1',NULL,NULL,'1',NULL,'2026-10-30 19:45:28',NULL,NULL,NULL,NULL,NULL,0,NULL,0,NULL,NULL,NULL,'2026-10-30 19:45:28',NULL,1,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users_table`
--

DROP TABLE IF EXISTS `users_table`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users_table` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `role` enum('admin','editor','viewer') NOT NULL DEFAULT 'editor',
  `theme_preference` enum('dark','light','auto') NOT NULL DEFAULT 'dark',
  `primary_color` varchar(7) DEFAULT '#1A237E',
  `accent_color` varchar(7) DEFAULT '#FBC02D',
  `last_login` timestamp NULL DEFAULT NULL,
  `login_attempts` int(11) DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=active, 0=suspended',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users_table`
--

LOCK TABLES `users_table` WRITE;
/*!40000 ALTER TABLE `users_table` DISABLE KEYS */;
/*!40000 ALTER TABLE `users_table` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vpay_config`
--

DROP TABLE IF EXISTS `vpay_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vpay_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `config_key` varchar(100) NOT NULL,
  `config_value` text DEFAULT NULL,
  `config_type` enum('string','integer','boolean','json','encrypted') DEFAULT 'string',
  `category` varchar(50) DEFAULT 'general',
  `is_public` tinyint(1) DEFAULT 0,
  `tenant_id` int(11) DEFAULT NULL COMMENT 'NULL for global config, specific tenant_id for tenant-specific',
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vpay_config`
--

LOCK TABLES `vpay_config` WRITE;
/*!40000 ALTER TABLE `vpay_config` DISABLE KEYS */;
INSERT INTO `vpay_config` VALUES (1,'daraja_consumer_key','','encrypted','daraja',0,NULL,'M-Pesa Daraja API Consumer Key','2025-12-18 22:32:13','2025-12-18 23:47:40'),(2,'daraja_consumer_secret','','encrypted','daraja',0,NULL,'M-Pesa Daraja API Consumer Secret','2025-12-18 22:32:13','2025-12-18 23:47:52'),(3,'daraja_shortcode','174379','string','daraja',0,NULL,'M-Pesa Business Shortcode','2025-12-18 22:32:13','2025-12-18 23:48:15'),(4,'daraja_passkey','','encrypted','daraja',0,NULL,'M-Pesa Daraja Passkey','2025-12-18 22:32:13','2025-12-18 23:48:22'),(5,'daraja_environment','sandbox','string','daraja',0,NULL,'Environment: sandbox or production','2025-12-18 22:32:13','2025-12-18 22:32:13'),(6,'daraja_callback_url','https://v-commerce.veenafrica.com/api/vpay/daraja-callback.php','string','daraja',0,NULL,'Daraja Callback URL','2025-12-18 22:32:13','2025-12-18 23:48:35'),(7,'vpay_version','1.0.0','string','system',1,NULL,'VPAY System Version','2025-12-18 22:32:13','2025-12-18 22:32:13'),(8,'vpay_minimum_app_version','1.0.0','string','system',1,NULL,'Minimum App Version Required','2025-12-18 22:32:13','2025-12-18 22:32:13'),(9,'vpay_maintenance_mode','0','boolean','system',1,NULL,'System Maintenance Mode','2025-12-18 22:32:13','2025-12-18 22:32:13'),(10,'vpay_default_currency','KES','string','system',1,NULL,'Default Currency','2025-12-18 22:32:13','2025-12-18 22:32:13'),(11,'settlement_instant_limit','50000','integer','settlement',0,NULL,'Maximum amount for instant settlement','2025-12-18 22:32:13','2025-12-18 22:32:13'),(12,'settlement_near_instant_delay','5','integer','settlement',0,NULL,'Delay in minutes for near-instant settlement','2025-12-18 22:32:13','2025-12-18 22:32:13'),(13,'settlement_processing_fee_percent','1.5','string','settlement',0,NULL,'Settlement processing fee percentage','2025-12-18 22:32:13','2025-12-18 22:32:13'),(14,'settlement_minimum_amount','100','integer','settlement',0,NULL,'Minimum settlement amount','2025-12-18 22:32:13','2025-12-18 22:32:13'),(15,'encryption_key','','encrypted','security',0,NULL,'Encryption key for sensitive data','2025-12-18 22:32:13','2025-12-18 23:53:08'),(16,'api_rate_limit','100','integer','security',0,NULL,'API requests per minute per IP','2025-12-18 22:32:13','2025-12-18 22:32:13'),(17,'session_timeout','30','integer','security',0,NULL,'Session timeout in minutes','2025-12-18 22:32:13','2025-12-18 22:32:13'),(18,'notification_webhook_url','','string','notifications',0,NULL,'Webhook URL for payment notifications','2025-12-18 22:32:13','2025-12-18 22:32:13'),(19,'notification_email_from','noreply@vpay.veen.africa','string','notifications',0,NULL,'Default email sender','2025-12-18 22:32:13','2025-12-18 22:32:13'),(20,'notification_sms_enabled','0','boolean','notifications',0,NULL,'Enable SMS notifications','2025-12-18 22:32:13','2025-12-18 22:32:13'),(21,'queue_max_attempts','3','integer','queue',0,NULL,'Maximum job retry attempts','2025-12-18 22:32:13','2025-12-18 22:32:13'),(22,'queue_retry_delay','60','integer','queue',0,NULL,'Retry delay in seconds','2025-12-18 22:32:13','2025-12-18 22:32:13'),(23,'queue_max_jobs_per_run','1000','integer','queue',0,NULL,'Maximum jobs per worker run','2025-12-18 22:32:13','2025-12-18 22:32:13');
/*!40000 ALTER TABLE `vpay_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vpay_ledger`
--

DROP TABLE IF EXISTS `vpay_ledger`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vpay_ledger` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vpay_ledger`
--

LOCK TABLES `vpay_ledger` WRITE;
/*!40000 ALTER TABLE `vpay_ledger` DISABLE KEYS */;
/*!40000 ALTER TABLE `vpay_ledger` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_branch_links`
--

DROP TABLE IF EXISTS `warehouse_branch_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warehouse_branch_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `warehouse_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_branch_links`
--

LOCK TABLES `warehouse_branch_links` WRITE;
/*!40000 ALTER TABLE `warehouse_branch_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `warehouse_branch_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouses`
--

DROP TABLE IF EXISTS `warehouses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warehouses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouses`
--

LOCK TABLES `warehouses` WRITE;
/*!40000 ALTER TABLE `warehouses` DISABLE KEYS */;
/*!40000 ALTER TABLE `warehouses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `whatsapp_messages`
--

DROP TABLE IF EXISTS `whatsapp_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `whatsapp_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `message_sid` varchar(100) DEFAULT NULL,
  `status` enum('sent','delivered','read','failed') DEFAULT 'sent',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `delivered_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `whatsapp_messages`
--

LOCK TABLES `whatsapp_messages` WRITE;
/*!40000 ALTER TABLE `whatsapp_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `whatsapp_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wishlist`
--

DROP TABLE IF EXISTS `wishlist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wishlist`
--

LOCK TABLES `wishlist` WRITE;
/*!40000 ALTER TABLE `wishlist` DISABLE KEYS */;
/*!40000 ALTER TABLE `wishlist` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-30 19:46:01

-- --------------------------------------------------------

-- --------------------------------------------------------
-- Services & Job Cards Management Schema
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `service_categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tenant_id` INT NOT NULL DEFAULT 1,
  `name` VARCHAR(150) NOT NULL,
  `icon` VARCHAR(60) DEFAULT 'ti-tool',
  `description` TEXT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`tenant_id`),
  INDEX (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tenant_id` INT NOT NULL DEFAULT 1,
  `category_id` INT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(50) NULL,
  `pricing_type` ENUM('fixed', 'unit', 'hourly', 'custom') DEFAULT 'fixed',
  `unit_name` VARCHAR(50) DEFAULT 'service',
  `price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `estimated_duration` VARCHAR(100) NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`tenant_id`),
  INDEX (`category_id`),
  INDEX (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_stages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tenant_id` INT NOT NULL DEFAULT 1,
  `stage_key` VARCHAR(50) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `color` VARCHAR(30) DEFAULT '#0284c7',
  `bg_color` VARCHAR(30) DEFAULT '#e0f2fe',
  `icon` VARCHAR(50) DEFAULT 'ti-circle',
  `sort_order` INT DEFAULT 0,
  `send_sms_on_enter` TINYINT(1) DEFAULT 0,
  `sms_template` TEXT NULL,
  `is_final` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`tenant_id`),
  INDEX (`stage_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_cards` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tenant_id` INT NOT NULL DEFAULT 1,
  `location_id` INT NOT NULL DEFAULT 1,
  `job_number` VARCHAR(50) NOT NULL,
  `customer_id` INT NOT NULL,
  `item_name` VARCHAR(255) NOT NULL,
  `item_identifier` VARCHAR(100) NULL,
  `brand_model` VARCHAR(150) NULL,
  `color` VARCHAR(100) NULL,
  `intake_condition` TEXT NULL,
  `special_instructions` TEXT NULL,
  `priority` ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
  `status` ENUM('received', 'in_progress', 'quality_check', 'ready', 'delivered', 'cancelled') DEFAULT 'received',
  `stage_id` INT NULL,
  `assigned_to` INT NULL,
  `intake_date` DATETIME NOT NULL,
  `promised_date` DATETIME NULL,
  `completed_date` DATETIME NULL,
  `delivered_date` DATETIME NULL,
  `total_services_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `total_parts_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `deposit_paid` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `balance_due` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
  `payment_method` VARCHAR(50) DEFAULT 'cash',
  `pos_order_id` INT NULL,
  `pos_invoice_id` INT NULL,
  `created_by` INT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`tenant_id`),
  INDEX (`location_id`),
  INDEX (`job_number`),
  INDEX (`customer_id`),
  INDEX (`status`),
  INDEX (`priority`),
  INDEX (`assigned_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_card_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_card_id` INT NOT NULL,
  `item_type` ENUM('service', 'part') DEFAULT 'service',
  `service_id` INT NULL,
  `product_id` INT NULL,
  `name` VARCHAR(255) NOT NULL,
  `quantity` DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
  `unit_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `notes` TEXT NULL,
  INDEX (`job_card_id`),
  INDEX (`service_id`),
  INDEX (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_card_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_card_id` INT NOT NULL,
  `from_status` VARCHAR(50) NULL,
  `to_status` VARCHAR(50) NOT NULL,
  `user_id` INT NULL,
  `action` VARCHAR(255) NOT NULL,
  `notes` TEXT NULL,
  `sms_sent` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`job_card_id`),
  INDEX (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions
INSERT IGNORE INTO `permissions` (`name`, `label`, `module`) VALUES
('read_services', 'View Service Catalog & Rates', 'services'),
('create_services', 'Create New Services', 'services'),
('edit_services', 'Edit Services & Rates', 'services'),
('delete_services', 'Delete Services', 'services'),
('read_job_cards', 'View Job Cards & Work Orders', 'job_cards'),
('create_job_cards', 'Create New Service Job Cards', 'job_cards'),
('edit_job_cards', 'Edit Job Card Details & Items', 'job_cards'),
('update_job_status', 'Advance Job Status & Send SMS Alerts', 'job_cards'),
('delete_job_cards', 'Cancel / Delete Job Cards', 'job_cards');

-- ============================================================================
-- END OF LIVE CLEAN SQL
-- Default admin login:  username "admin" / email admin@v-commerce.com
-- (password unchanged from local default - change it after first login)
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 1;

