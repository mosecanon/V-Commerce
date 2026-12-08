-- =======================================================================
-- V-COMMERCE FREE USAGE & MONETIZATION ENTITLEMENTS MIGRATION
-- Run this SQL on your local or production database
-- =======================================================================

-- 1. Plan Entitlements Table
CREATE TABLE IF NOT EXISTS `plan_entitlements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plan_key` varchar(50) NOT NULL DEFAULT 'FREE',
  `feature_key` varchar(100) NOT NULL,
  `limit_type` enum('usage','resource','storage','trial','unlimited','restricted') NOT NULL,
  `limit_value` bigint(20) DEFAULT NULL,
  `reset_period` enum('monthly','none','once') NOT NULL DEFAULT 'none',
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_plan_feature` (`plan_key`, `feature_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed the initial FREE plan entitlements according to specification
INSERT INTO `plan_entitlements` (`plan_key`, `feature_key`, `limit_type`, `limit_value`, `reset_period`, `is_enabled`)
VALUES
  ('FREE', 'invoices', 'usage', 30, 'monthly', 1),
  ('FREE', 'quotations', 'usage', 20, 'monthly', 1),
  ('FREE', 'customers', 'resource', 15, 'none', 1),
  ('FREE', 'products', 'resource', 50, 'none', 1),
  ('FREE', 'expenses', 'usage', 30, 'monthly', 1),
  ('FREE', 'pos_transactions', 'usage', 100, 'monthly', 1),
  ('FREE', 'branches', 'resource', 1, 'none', 1),
  ('FREE', 'workspace_projects', 'resource', 10, 'none', 1),
  ('FREE', 'file_storage', 'storage', 15728640, 'none', 1),
  ('FREE', 'sticky_notes', 'unlimited', NULL, 'none', 1),
  ('FREE', 'tasks', 'unlimited', NULL, 'none', 1),
  ('FREE', 'hr', 'trial', 14, 'once', 1),
  ('FREE', 'communication', 'trial', 14, 'once', 1),
  ('FREE', 'additional_roles', 'restricted', 0, 'none', 1)
ON DUPLICATE KEY UPDATE
  `limit_type` = VALUES(`limit_type`),
  `limit_value` = VALUES(`limit_value`),
  `reset_period` = VALUES(`reset_period`),
  `is_enabled` = VALUES(`is_enabled`);

-- 2. Centralized Usage Records Table (Monthly Counters)
CREATE TABLE IF NOT EXISTS `usage_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `business_id` int(11) NOT NULL,
  `feature_key` varchar(100) NOT NULL,
  `usage_count` int(11) NOT NULL DEFAULT 0,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_biz_feat_period` (`business_id`, `feature_key`, `period_start`),
  KEY `idx_biz_feat` (`business_id`, `feature_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Feature Activations Table (14-day Introductory trials for HR & Communication)
CREATE TABLE IF NOT EXISTS `feature_activations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `business_id` int(11) NOT NULL,
  `feature_key` varchar(100) NOT NULL,
  `activated_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `status` enum('active','expired') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_biz_feat` (`business_id`, `feature_key`),
  KEY `idx_biz_status` (`business_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Business Onboarding Preferences
CREATE TABLE IF NOT EXISTS `business_onboarding_preferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `business_id` int(11) NOT NULL,
  `selected_features` text DEFAULT NULL,
  `business_type` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_biz` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
