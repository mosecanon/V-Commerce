-- ============================================
-- Add Refund Audit Columns to Payments Table
-- This allows tracking of refund payments and their original payments
-- ============================================

-- Add columns to payments table for refund tracking
ALTER TABLE `payments` 
  ADD COLUMN IF NOT EXISTS `is_refund` TINYINT(1) DEFAULT 0 COMMENT '1 if this is a refund payment, 0 if normal payment',
  ADD COLUMN IF NOT EXISTS `original_payment_id` INT(11) DEFAULT NULL COMMENT 'References the original payment if this is a refund',
  ADD COLUMN IF NOT EXISTS `refund_id` INT(11) DEFAULT NULL COMMENT 'References the refund record',
  ADD COLUMN IF NOT EXISTS `refund_status` ENUM('none','partial','full') DEFAULT 'none' COMMENT 'Refund status of this payment';

-- Add index for faster queries on refund-related columns
CREATE INDEX IF NOT EXISTS `idx_is_refund` ON `payments` (`is_refund`);
CREATE INDEX IF NOT EXISTS `idx_original_payment_id` ON `payments` (`original_payment_id`);
CREATE INDEX IF NOT EXISTS `idx_refund_id` ON `payments` (`refund_id`);
CREATE INDEX IF NOT EXISTS `idx_refund_status` ON `payments` (`refund_status`);

-- Add foreign key constraint for original_payment_id
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_original_payment` 
  FOREIGN KEY (`original_payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL;

-- Add indexes to refunds table for performance with 20k+ rows
CREATE INDEX IF NOT EXISTS `idx_refunds_tenant_status` ON `refunds` (`tenant_id`, `status`);
CREATE INDEX IF NOT EXISTS `idx_refunds_created_at_desc` ON `refunds` (`created_at` DESC);
CREATE INDEX IF NOT EXISTS `idx_refunds_refund_method` ON `refunds` (`refund_method`);
CREATE INDEX IF NOT EXISTS `idx_refunds_refund_amount` ON `refunds` (`refund_amount`);

-- Add full-text search index for fast searching
ALTER TABLE `refunds` ADD FULLTEXT INDEX `ft_search` (`order_no`, `reason`, `reference`, `transaction_id`);

-- Add Paystack-specific columns to refunds table
ALTER TABLE `refunds`
  ADD COLUMN IF NOT EXISTS `paystack_refund_id` VARCHAR(100) DEFAULT NULL COMMENT 'Paystack refund ID',
  ADD COLUMN IF NOT EXISTS `paystack_status` VARCHAR(50) DEFAULT NULL COMMENT 'Paystack refund status',
  ADD COLUMN IF NOT EXISTS `paystack_response` TEXT DEFAULT NULL COMMENT 'Full Paystack API response',
  ADD COLUMN IF NOT EXISTS `auto_processed` TINYINT(1) DEFAULT 0 COMMENT '1 if automatically processed via Paystack';

-- Add index for Paystack refund ID
CREATE INDEX IF NOT EXISTS `idx_paystack_refund_id` ON `refunds` (`paystack_refund_id`);

-- Update existing payments that have been refunded
UPDATE payments p
INNER JOIN refunds r ON p.id = r.payment_id
SET p.refund_status = 'full',
    p.refund_id = r.id
WHERE r.status = 'completed'
  AND p.refund_status = 'none';

