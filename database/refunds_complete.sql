-- ============================================
-- VPOS Refunds System - Complete SQL Setup
-- Veen Africa - 2025
-- ============================================

-- Create refunds table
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
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_refunds_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_refunds_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_refunds_processed_by` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_refunds_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_refunds_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_refunds_completed_by` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add permission for approving refunds
INSERT IGNORE INTO `permissions` (`name`, `label`, `module`) 
VALUES ('approve_refunds', 'Can approve or reject refund requests', 'refunds');

-- Grant approve_refunds permission to owner role (adjust role names as needed)
-- You may need to adjust this based on your actual role structure
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`, `tenant_id`, `granted`)
SELECT 
    r.id as role_id,
    p.id as permission_id,
    r.tenant_id,
    1 as granted
FROM roles r
CROSS JOIN permissions p
WHERE p.name = 'approve_refunds'
  AND r.name IN ('owner', 'admin', 'manager')
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp 
    WHERE rp.role_id = r.id 
      AND rp.permission_id = p.id 
      AND rp.tenant_id = r.tenant_id
  );

-- Note: Your payments table already has the refunded_at column
-- Your orders table structure:
-- - id, tenant_id, location_id, order_no, subtotal, tax, total
-- - status: enum('pending','completed','cancelled')
-- - paid_at, created_by, created_at

-- When a refund is completed:
-- 1. payments.refunded_at is set to NOW()
-- 2. orders.status is set to 'cancelled'

