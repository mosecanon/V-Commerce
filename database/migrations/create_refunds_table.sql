-- Create refunds table with all necessary columns
CREATE TABLE IF NOT EXISTS `refunds` (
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
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_payment_id` (`payment_id`),
  KEY `idx_order_no` (`order_no`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add foreign key constraints
ALTER TABLE `refunds`
  ADD CONSTRAINT `fk_refunds_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_refunds_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_refunds_processed_by` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_refunds_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_refunds_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_refunds_completed_by` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- If table already exists, add missing columns
ALTER TABLE `refunds` 
  ADD COLUMN IF NOT EXISTS `approved_at` datetime DEFAULT NULL AFTER `created_at`,
  ADD COLUMN IF NOT EXISTS `approved_by` int(11) DEFAULT NULL AFTER `approved_at`,
  ADD COLUMN IF NOT EXISTS `rejected_at` datetime DEFAULT NULL AFTER `approved_by`,
  ADD COLUMN IF NOT EXISTS `rejected_by` int(11) DEFAULT NULL AFTER `rejected_at`,
  ADD COLUMN IF NOT EXISTS `completed_at` datetime DEFAULT NULL AFTER `rejected_by`,
  ADD COLUMN IF NOT EXISTS `completed_by` int(11) DEFAULT NULL AFTER `completed_at`;

-- Add indexes if they don't exist
CREATE INDEX IF NOT EXISTS `idx_tenant_id` ON `refunds` (`tenant_id`);
CREATE INDEX IF NOT EXISTS `idx_payment_id` ON `refunds` (`payment_id`);
CREATE INDEX IF NOT EXISTS `idx_order_no` ON `refunds` (`order_no`);
CREATE INDEX IF NOT EXISTS `idx_status` ON `refunds` (`status`);
CREATE INDEX IF NOT EXISTS `idx_created_at` ON `refunds` (`created_at`);

-- Note: payments table already has refunded_at column in your schema
-- No need to add it again

-- Add permission for approving refunds
INSERT IGNORE INTO `permissions` (`name`, `description`, `category`)
VALUES ('approve_refunds', 'Can approve or reject refund requests', 'refunds');

