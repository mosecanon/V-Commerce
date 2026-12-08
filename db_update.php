<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=superpos;charset=utf8mb4', 'root', '');
    $pdo->exec(<<<SQL

CREATE TABLE IF NOT EXISTS `stock_transfers` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `from_location_id` int(11) NOT NULL,
  `to_location_id` int(11) NOT NULL,
  `qty` decimal(18,4) NOT NULL,
  `status` enum('pending','shipped','received','cancelled') DEFAULT 'pending',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `received_at` timestamp NULL DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SQL
);
    echo 'Success';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>