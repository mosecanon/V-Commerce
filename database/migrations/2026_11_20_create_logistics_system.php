<?php
/**
 * Migration: Create Logistics Management System Tables & Permissions
 * V-Commerce 2.0 Business Suite
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

if (!$pdo) {
    try {
        $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=v-commerce;charset=utf8mb4", 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
    } catch (Exception $e) {
        die("Database connection failed: " . $e->getMessage() . "\n");
    }
}

echo "=== V-COMMERCE LOGISTICS MODULE MIGRATION START ===\n\n";

// 1. Create logistics_zones table
echo "1. Creating `logistics_zones` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_zones` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` INT(11) NOT NULL DEFAULT 1,
  `name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_zone_tenant` (`tenant_id`, `code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 2. Create logistics_rates table
echo "2. Creating `logistics_rates` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_rates` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` INT(11) NOT NULL DEFAULT 1,
  `origin_zone_id` INT(11) NOT NULL,
  `dest_zone_id` INT(11) NOT NULL,
  `service_type` VARCHAR(50) NOT NULL DEFAULT 'standard',
  `base_weight_kg` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `base_rate` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `per_kg_rate` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cod_fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 2.00,
  `insurance_percent` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  `estimated_delivery_hours` INT(11) NOT NULL DEFAULT 24,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rate_tenant` (`tenant_id`, `origin_zone_id`, `dest_zone_id`, `service_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 3. Create logistics_vehicles table
echo "3. Creating `logistics_vehicles` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_vehicles` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` INT(11) NOT NULL DEFAULT 1,
  `plate_number` VARCHAR(50) NOT NULL,
  `vehicle_type` VARCHAR(50) NOT NULL DEFAULT 'van',
  `make_model` VARCHAR(100) NULL,
  `max_payload_kg` DECIMAL(10,2) NOT NULL DEFAULT 1000.00,
  `cargo_volume_m3` DECIMAL(10,2) NOT NULL DEFAULT 10.00,
  `current_branch_id` INT(11) NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'available',
  `insurance_expiry` DATE NULL,
  `inspection_expiry` DATE NULL,
  `odometer_km` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_veh_tenant` (`tenant_id`, `status`),
  KEY `idx_veh_plate` (`tenant_id`, `plate_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 4. Create logistics_drivers table
echo "4. Creating `logistics_drivers` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_drivers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` INT(11) NOT NULL DEFAULT 1,
  `user_id` INT(11) NULL,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NULL,
  `national_id` VARCHAR(50) NULL,
  `license_number` VARCHAR(50) NULL,
  `license_classes` VARCHAR(50) NULL,
  `default_vehicle_id` INT(11) NULL,
  `home_branch_id` INT(11) NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'available',
  `rating` DECIMAL(3,2) NOT NULL DEFAULT 5.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_drv_tenant` (`tenant_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 5. Create logistics_shipments table
echo "5. Creating `logistics_shipments` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_shipments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(64) NOT NULL,
  `tenant_id` INT(11) NOT NULL DEFAULT 1,
  `waybill_number` VARCHAR(60) NOT NULL,
  `origin_branch_id` INT(11) NULL,
  `dest_branch_id` INT(11) NULL,
  `origin_zone_id` INT(11) NULL,
  `dest_zone_id` INT(11) NULL,
  `service_type` VARCHAR(50) NOT NULL DEFAULT 'standard',
  `sender_customer_id` INT(11) NULL,
  `sender_name` VARCHAR(150) NOT NULL,
  `sender_phone` VARCHAR(50) NOT NULL,
  `sender_email` VARCHAR(150) NULL,
  `sender_address` TEXT NULL,
  `sender_city` VARCHAR(100) NULL,
  `receiver_customer_id` INT(11) NULL,
  `receiver_name` VARCHAR(150) NOT NULL,
  `receiver_phone` VARCHAR(50) NOT NULL,
  `receiver_email` VARCHAR(150) NULL,
  `receiver_address` TEXT NULL,
  `receiver_city` VARCHAR(100) NULL,
  `package_type` VARCHAR(50) NOT NULL DEFAULT 'parcel',
  `item_description` TEXT NULL,
  `piece_count` INT(11) NOT NULL DEFAULT 1,
  `actual_weight_kg` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `length_cm` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `width_cm` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `height_cm` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `volumetric_weight_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `chargeable_weight_kg` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `declared_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `freight_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `insurance_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `handling_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cod_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_charges` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_mode` VARCHAR(50) NOT NULL DEFAULT 'prepaid',
  `payment_status` VARCHAR(50) NOT NULL DEFAULT 'unpaid',
  `payment_method` VARCHAR(50) NULL,
  `current_status` VARCHAR(50) NOT NULL DEFAULT 'booked',
  `current_location` VARCHAR(150) NULL,
  `assigned_driver_id` INT(11) NULL,
  `assigned_vehicle_id` INT(11) NULL,
  `trip_id` INT(11) NULL,
  `special_instructions` TEXT NULL,
  `pod_recipient_name` VARCHAR(150) NULL,
  `pod_recipient_phone` VARCHAR(50) NULL,
  `pod_recipient_id_no` VARCHAR(50) NULL,
  `pod_signature_image` LONGTEXT NULL,
  `pod_photo_path` VARCHAR(255) NULL,
  `pod_notes` TEXT NULL,
  `booked_at` DATETIME NULL,
  `dispatched_at` DATETIME NULL,
  `delivered_at` DATETIME NULL,
  `created_by` INT(11) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_ship_uuid` (`uuid`),
  UNIQUE KEY `idx_ship_wb` (`waybill_number`),
  KEY `idx_ship_tenant` (`tenant_id`, `current_status`),
  KEY `idx_ship_route` (`origin_branch_id`, `dest_branch_id`),
  KEY `idx_ship_driver` (`assigned_driver_id`),
  KEY `idx_ship_trip` (`trip_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 6. Create logistics_shipment_logs table
echo "6. Creating `logistics_shipment_logs` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_shipment_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `shipment_id` INT(11) NOT NULL,
  `tenant_id` INT(11) NOT NULL DEFAULT 1,
  `status` VARCHAR(50) NOT NULL,
  `location` VARCHAR(150) NULL,
  `actor_id` INT(11) NULL,
  `actor_name` VARCHAR(100) NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_shipment` (`shipment_id`),
  KEY `idx_log_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 7. Create logistics_trips table
echo "7. Creating `logistics_trips` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_trips` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(64) NOT NULL,
  `tenant_id` INT(11) NOT NULL DEFAULT 1,
  `trip_number` VARCHAR(60) NOT NULL,
  `origin_branch_id` INT(11) NULL,
  `dest_branch_id` INT(11) NULL,
  `origin_hub_name` VARCHAR(150) NULL,
  `dest_hub_name` VARCHAR(150) NULL,
  `vehicle_id` INT(11) NULL,
  `driver_id` INT(11) NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'draft',
  `scheduled_departure` DATETIME NULL,
  `actual_departure` DATETIME NULL,
  `actual_arrival` DATETIME NULL,
  `total_shipments` INT(11) NOT NULL DEFAULT 0,
  `total_pieces` INT(11) NOT NULL DEFAULT 0,
  `total_weight_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT NULL,
  `created_by` INT(11) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_trip_uuid` (`uuid`),
  UNIQUE KEY `idx_trip_num` (`trip_number`),
  KEY `idx_trip_tenant` (`tenant_id`, `status`),
  KEY `idx_trip_veh` (`vehicle_id`),
  KEY `idx_trip_drv` (`driver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 8. Create logistics_trip_shipments table
echo "8. Creating `logistics_trip_shipments` table...\n";
$pdo->exec("
CREATE TABLE IF NOT EXISTS `logistics_trip_shipments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `trip_id` INT(11) NOT NULL,
  `shipment_id` INT(11) NOT NULL,
  `loaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `received_at` DATETIME NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'loaded',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_trip_shipment` (`trip_id`, `shipment_id`),
  KEY `idx_ts_shipment` (`shipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 9. Seed Logistics Permissions
echo "9. Seeding Logistics Permissions...\n";
$permissions = [
    ['name' => 'read_logistics',          'label' => 'View Logistics Dashboard & Tracking', 'module' => 'logistics'],
    ['name' => 'create_shipments',        'label' => 'Create & Book Consignments',          'module' => 'logistics'],
    ['name' => 'edit_shipments',          'label' => 'Edit Consignments & Waybills',        'module' => 'logistics'],
    ['name' => 'delete_shipments',        'label' => 'Cancel / Void Consignments',          'module' => 'logistics'],
    ['name' => 'manage_fleet',            'label' => 'Manage Vehicles & Fleet Registry',    'module' => 'logistics'],
    ['name' => 'manage_drivers',          'label' => 'Manage Couriers & Drivers',           'module' => 'logistics'],
    ['name' => 'manage_trips',            'label' => 'Create & Dispatch Trip Manifests',    'module' => 'logistics'],
    ['name' => 'manage_tariffs',          'label' => 'Configure Zones & Rate Matrices',     'module' => 'logistics'],
    ['name' => 'manage_pod',              'label' => 'Capture POD & COD Settlements',       'module' => 'logistics'],
    ['name' => 'read_logistics_reports',  'label' => 'View Logistics Analytics & Reports',  'module' => 'logistics']
];

$pCheck = $pdo->prepare("SELECT id FROM permissions WHERE name = ? LIMIT 1");
$pInsert = $pdo->prepare("INSERT INTO permissions (name, label, module) VALUES (?, ?, ?)");
$rPermInsert = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id, tenant_id, granted) VALUES (?, ?, ?, 1)");

// Get admin/owner roles to grant by default
$adminRoles = $pdo->query("SELECT id, tenant_id FROM roles WHERE LOWER(name) IN ('admin', 'administrator', 'owner', 'super admin', 'manager')")->fetchAll(PDO::FETCH_ASSOC);

foreach ($permissions as $perm) {
    $pCheck->execute([$perm['name']]);
    $pId = $pCheck->fetchColumn();
    if (!$pId) {
        $pInsert->execute([$perm['name'], $perm['label'], $perm['module']]);
        $pId = $pdo->lastInsertId();
        echo "   + Added permission: {$perm['name']}\n";
    } else {
        echo "   - Permission exists: {$perm['name']}\n";
    }

    // Grant to admin roles
    foreach ($adminRoles as $role) {
        $rPermInsert->execute([$role['id'], $pId, $role['tenant_id']]);
    }
}

// 10. Seed Default Zones and Rates if empty for active tenants
echo "10. Seeding Default Logistics Zones and Rate Cards...\n";
$tenants = $pdo->query("SELECT id FROM tenants")->fetchAll(PDO::FETCH_COLUMN);
if (empty($tenants)) {
    $tenants = [1];
}

foreach ($tenants as $tid) {
    $zCount = $pdo->query("SELECT COUNT(*) FROM logistics_zones WHERE tenant_id = " . (int)$tid)->fetchColumn();
    if ($zCount == 0) {
        echo "   + Seeding starter zones for Tenant #{$tid}...\n";
        $defaultZones = [
            ['name' => 'Metro Core / Central Hub',   'code' => 'ZONE-A', 'description' => 'Local city center and immediate metro area.'],
            ['name' => 'Greater Metro / Outer Ring', 'code' => 'ZONE-B', 'description' => 'Suburbs, satellite towns, and surrounding municipalities.'],
            ['name' => 'Major Regional Corridor',    'code' => 'ZONE-C', 'description' => 'Direct highway trunk lines and regional distribution hubs.'],
            ['name' => 'Remote / Upcountry Frontier','code' => 'ZONE-D', 'description' => 'Extended delivery zones, rural hubs, and long-tail outposts.']
        ];
        $zIns = $pdo->prepare("INSERT INTO logistics_zones (tenant_id, name, code, description) VALUES (?, ?, ?, ?)");
        $zoneIds = [];
        foreach ($defaultZones as $dz) {
            $zIns->execute([$tid, $dz['name'], $dz['code'], $dz['description']]);
            $zoneIds[$dz['code']] = $pdo->lastInsertId();
        }

        // Seed Rate Matrix
        echo "   + Seeding starter rate matrix for Tenant #{$tid}...\n";
        $rIns = $pdo->prepare("INSERT INTO logistics_rates (tenant_id, origin_zone_id, dest_zone_id, service_type, base_weight_kg, base_rate, per_kg_rate, cod_fee_percent, insurance_percent, estimated_delivery_hours) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $zA = $zoneIds['ZONE-A'] ?? 1;
        $zB = $zoneIds['ZONE-B'] ?? 2;
        $zC = $zoneIds['ZONE-C'] ?? 3;
        $zD = $zoneIds['ZONE-D'] ?? 4;

        // Intra-Metro (Zone A -> Zone A)
        $rIns->execute([$tid, $zA, $zA, 'standard', 2.00, 250.00, 30.00, 2.00, 1.00, 24]);
        $rIns->execute([$tid, $zA, $zA, 'express',  2.00, 450.00, 50.00, 2.00, 1.00, 6]);
        $rIns->execute([$tid, $zA, $zA, 'same_day', 2.00, 600.00, 70.00, 2.00, 1.00, 4]);

        // Zone A -> Zone B
        $rIns->execute([$tid, $zA, $zB, 'standard', 2.00, 350.00, 40.00, 2.00, 1.00, 24]);
        $rIns->execute([$tid, $zA, $zB, 'express',  2.00, 550.00, 60.00, 2.00, 1.00, 12]);

        // Zone A -> Zone C (Regional)
        $rIns->execute([$tid, $zA, $zC, 'standard', 3.00, 500.00, 50.00, 2.50, 1.00, 48]);
        $rIns->execute([$tid, $zA, $zC, 'express',  3.00, 850.00, 80.00, 2.50, 1.00, 24]);

        // Zone A -> Zone D (Remote)
        $rIns->execute([$tid, $zA, $zD, 'standard', 3.00, 800.00, 75.00, 3.00, 1.50, 72]);
    }
}

// 11. Seed Starter Fleet & Drivers if none exist
echo "11. Checking Fleet & Drivers for active tenants...\n";
foreach ($tenants as $tid) {
    $vCount = $pdo->query("SELECT COUNT(*) FROM logistics_vehicles WHERE tenant_id = " . (int)$tid)->fetchColumn();
    if ($vCount == 0) {
        echo "   + Seeding starter fleet for Tenant #{$tid}...\n";
        $pdo->exec("
            INSERT INTO logistics_vehicles (tenant_id, plate_number, vehicle_type, make_model, max_payload_kg, cargo_volume_m3, status, notes) VALUES
            ({$tid}, 'KDD 401A', 'van', 'Toyota Hiace Cargo Van', 1200.00, 9.50, 'available', 'Metro Express route unit'),
            ({$tid}, 'KCP 812T', 'motorbike', 'Bajaj Boxer 150', 50.00, 0.40, 'available', 'Rapid dispatch courier bike'),
            ({$tid}, 'KBZ 990M', 'truck_small', 'Isuzu NPR 4.5 Ton', 4500.00, 24.00, 'available', 'Regional trunk line haul'),
            ({$tid}, 'KDG 117X', 'pickup', 'Toyota Hilux Single Cab', 1000.00, 4.00, 'available', 'Bulk distribution pickup')
        ");
    }

    $dCount = $pdo->query("SELECT COUNT(*) FROM logistics_drivers WHERE tenant_id = " . (int)$tid)->fetchColumn();
    if ($dCount == 0) {
        echo "   + Seeding starter drivers for Tenant #{$tid}...\n";
        $v1 = $pdo->query("SELECT id FROM logistics_vehicles WHERE tenant_id = {$tid} LIMIT 1")->fetchColumn() ?: null;
        $v1Str = $v1 ? (int)$v1 : 'NULL';
        $pdo->exec("
            INSERT INTO logistics_drivers (tenant_id, name, phone, email, national_id, license_number, license_classes, default_vehicle_id, status) VALUES
            ({$tid}, 'Samuel Maina', '+254712345678', 'samuel.maina@courier.local', '28472910', 'DL-772819', 'B, C, E', {$v1Str}, 'available'),
            ({$tid}, 'John Kipkorir', '+254722987654', 'john.kip@courier.local', '31908234', 'DL-889102', 'A, B', NULL, 'available')
        ");
    }
}

echo "\n=== MIGRATION COMPLETED SUCCESSFULLY! ===\n";
