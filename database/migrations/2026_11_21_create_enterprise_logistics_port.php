<?php
/**
 * Migration: Enterprise Logistics, Multi-Modal Consolidations, Port Terminal & Customs
 * File: database/migrations/2026_11_21_create_enterprise_logistics_port.php
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== Running Enterprise Logistics & Port Authority Migration ===\n";

try {
    // 1. Table: logistics_consolidations (MAWB / MBL / Intermodal Master Manifests)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS logistics_consolidations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            master_manifest_no VARCHAR(100) NOT NULL UNIQUE,
            type ENUM('air_freight', 'ocean_freight', 'rail_freight', 'road_convoy') NOT NULL DEFAULT 'ocean_freight',
            carrier_code VARCHAR(30) NULL,
            carrier_name VARCHAR(150) NOT NULL,
            vessel_or_flight VARCHAR(150) NULL,
            voyage_or_flight_no VARCHAR(50) NULL,
            origin_port_code VARCHAR(50) NOT NULL,
            origin_port_name VARCHAR(150) NULL,
            destination_port_code VARCHAR(50) NOT NULL,
            destination_port_name VARCHAR(150) NULL,
            transshipment_port VARCHAR(100) NULL,
            departure_date DATETIME NULL,
            eta_date DATETIME NULL,
            ata_date DATETIME NULL,
            status ENUM('draft', 'booked', 'departed', 'in_transit', 'arrived', 'customs_hold', 'cleared', 'deconsolidated', 'closed') NOT NULL DEFAULT 'booked',
            customs_manifest_no VARCHAR(100) NULL,
            customs_status ENUM('pending', 'green_channel', 'yellow_channel', 'red_channel', 'released') NOT NULL DEFAULT 'pending',
            total_pieces INT NOT NULL DEFAULT 0,
            total_weight_kg DECIMAL(12, 3) NOT NULL DEFAULT 0.000,
            total_volume_cbm DECIMAL(12, 3) NOT NULL DEFAULT 0.000,
            notes TEXT NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tenant (tenant_id),
            INDEX idx_type (type),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'logistics_consolidations' ready.\n";

    // 2. Table: logistics_containers (ISO Container Fleet, Yard Bay-Row-Tier Slots, EIR, Demurrage)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS logistics_containers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            container_no VARCHAR(20) NOT NULL UNIQUE,
            iso_type ENUM('20GP', '40GP', '40HC', '45HC', '20RF', '40RF', 'FlatRack', 'OpenTop', 'Tank') NOT NULL DEFAULT '40HC',
            shipping_line VARCHAR(100) NOT NULL,
            consolidation_id INT NULL,
            seal_no_1 VARCHAR(50) NULL,
            seal_no_2 VARCHAR(50) NULL,
            tare_weight_kg DECIMAL(10, 2) NOT NULL DEFAULT 3800.00,
            payload_capacity_kg DECIMAL(10, 2) NOT NULL DEFAULT 28000.00,
            vgm_weight_kg DECIMAL(10, 2) NULL,
            vgm_method ENUM('Method_1_Weighing', 'Method_2_Calculation') DEFAULT 'Method_1_Weighing',
            vgm_verifier VARCHAR(150) NULL,
            terminal_name VARCHAR(150) DEFAULT 'KPA Container Terminal 2',
            yard_block VARCHAR(10) DEFAULT 'B3',
            yard_bay VARCHAR(10) DEFAULT '14',
            yard_row VARCHAR(10) DEFAULT '04',
            yard_tier VARCHAR(10) DEFAULT '02',
            gate_in_date DATETIME NULL,
            gate_out_date DATETIME NULL,
            eir_in_no VARCHAR(50) NULL,
            eir_out_no VARCHAR(50) NULL,
            free_days INT NOT NULL DEFAULT 7,
            demurrage_daily_rate DECIMAL(10, 2) NOT NULL DEFAULT 45.00,
            currency VARCHAR(10) NOT NULL DEFAULT 'USD',
            demurrage_start_date DATE NULL,
            demurrage_incurred DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
            is_reefer TINYINT(1) NOT NULL DEFAULT 0,
            reefer_temp_setpoint DECIMAL(5, 2) NULL,
            reefer_temp_current DECIMAL(5, 2) NULL,
            reefer_status ENUM('normal', 'warning', 'alarm', 'off') DEFAULT 'off',
            status ENUM('expected', 'berthed', 'discharged', 'yard_stowed', 'customs_held', 'gate_out_transit', 'empty_returned') NOT NULL DEFAULT 'yard_stowed',
            damage_inspection_notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tenant (tenant_id),
            INDEX idx_consolidation (consolidation_id),
            INDEX idx_status (status),
            INDEX idx_yard_pos (yard_block, yard_bay, yard_row)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'logistics_containers' ready.\n";

    // 3. Table: logistics_hs_codes (Harmonized System Customs Tariff & Duty Classification)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS logistics_hs_codes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            hs_code VARCHAR(30) NOT NULL UNIQUE,
            description VARCHAR(255) NOT NULL,
            duty_rate_percent DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
            vat_rate_percent DECIMAL(5, 2) NOT NULL DEFAULT 16.00,
            excise_rate_percent DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
            idf_fee_percent DECIMAL(5, 2) NOT NULL DEFAULT 3.50,
            rdl_fee_percent DECIMAL(5, 2) NOT NULL DEFAULT 2.00,
            category VARCHAR(100) NULL,
            is_prohibited TINYINT(1) NOT NULL DEFAULT 0,
            requires_permit TINYINT(1) NOT NULL DEFAULT 0,
            permit_issuing_agency VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_code (hs_code),
            INDEX idx_cat (category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'logistics_hs_codes' ready.\n";

    // 4. Alter logistics_shipments to support Master Consolidations, Containers & Customs
    $colsToAdd = [
        "master_consolidation_id INT NULL AFTER trip_id",
        "container_id INT NULL AFTER master_consolidation_id",
        "hs_code VARCHAR(30) NULL AFTER cargo_type",
        "incoterms ENUM('EXW', 'FCA', 'CPT', 'CIP', 'DAP', 'DPU', 'DDP', 'FAS', 'FOB', 'CFR', 'CIF') DEFAULT 'DAP' AFTER hs_code",
        "customs_declared_value DECIMAL(12, 2) NULL DEFAULT 0.00 AFTER incoterms",
        "customs_currency VARCHAR(10) DEFAULT 'USD' AFTER customs_declared_value",
        "customs_channel ENUM('green', 'yellow', 'red', 'exempt') DEFAULT 'green' AFTER customs_currency",
        "customs_entry_no VARCHAR(100) NULL AFTER customs_channel",
        "duty_payable DECIMAL(12, 2) DEFAULT 0.00 AFTER customs_entry_no",
        "temp_min DECIMAL(5, 2) NULL AFTER fragile",
        "temp_max DECIMAL(5, 2) NULL AFTER temp_min",
        "temp_actual DECIMAL(5, 2) NULL AFTER temp_max"
    ];

    foreach ($colsToAdd as $colDef) {
        $colName = explode(' ', trim($colDef))[0];
        try {
            $checkCol = $pdo->query("SHOW COLUMNS FROM logistics_shipments LIKE '$colName'");
            if (!$checkCol->fetch()) {
                $pdo->exec("ALTER TABLE logistics_shipments ADD $colDef");
                echo "  [OK] Added column '$colName' to logistics_shipments.\n";
            }
        } catch (Exception $e) {
            // Already exists or harmless
        }
    }

    // 5. Seed Enterprise Permissions
    $enterprisePermissions = [
        ['name' => 'manage_consolidations',     'label' => 'Manage Master Consolidations & Bills of Lading', 'module' => 'logistics'],
        ['name' => 'manage_containers',         'label' => 'Manage ISO Containers, Yard Slots & EIR',        'module' => 'logistics'],
        ['name' => 'manage_customs_compliance', 'label' => 'Manage Customs HS Codes & Tariff Compliance',    'module' => 'logistics'],
        ['name' => 'manage_terminal_yard',      'label' => 'Port Authority Terminal & Demurrage Billing',    'module' => 'logistics']
    ];

    foreach ($enterprisePermissions as $perm) {
        $chk = $pdo->prepare("SELECT id FROM permissions WHERE name = ?");
        $chk->execute([$perm['name']]);
        if (!$chk->fetch()) {
            $ins = $pdo->prepare("INSERT INTO permissions (name, label, module, created_at) VALUES (?, ?, ?, NOW())");
            $ins->execute([$perm['name'], $perm['label'], $perm['module']]);
            $permId = $pdo->lastInsertId();

            // Auto-grant to admin role (id 1)
            $pdo->exec("INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted) VALUES (1, $permId, 1, 1) ON DUPLICATE KEY UPDATE granted = 1");
            echo "  [OK] Created & granted permission '{$perm['name']}'.\n";
        }
    }

    // 6. Seed Common HS Codes
    $sampleHSCodes = [
        ['8471.30.00', 'Laptops & Portable Automatic Data Processing Machines', 0.00, 16.00, 0.00, 'Information Technology', 0, 0, ''],
        ['8517.13.00', 'Smartphones and Cellular Network Handsets', 10.00, 16.00, 10.00, 'Telecommunications', 0, 1, 'Communications Authority'],
        ['3004.90.00', 'Medicaments & Pharmaceutical Formulations', 0.00, 0.00, 0.00, 'Healthcare & Medical', 0, 1, 'Pharmacy & Poisons Board'],
        ['8703.23.90', 'Motor Vehicles & Passenger Station Wagons (> 1500cc)', 25.00, 16.00, 25.00, 'Automotive', 0, 1, 'National Transport Authority'],
        ['0901.11.00', 'Coffee, Not Roasted, Not Decaffeinated (Green Beans)', 0.00, 0.00, 0.00, 'Agriculture & Commodity', 0, 1, 'Agriculture & Food Authority'],
        ['6203.42.00', 'Men\'s or Boys\' Trousers & Breeches of Cotton', 35.00, 16.00, 0.00, 'Textiles & Apparel', 0, 0, '']
    ];

    $hsStmt = $pdo->prepare("
        INSERT INTO logistics_hs_codes 
        (hs_code, description, duty_rate_percent, vat_rate_percent, excise_rate_percent, category, is_prohibited, requires_permit, permit_issuing_agency)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE description = VALUES(description), duty_rate_percent = VALUES(duty_rate_percent)
    ");

    foreach ($sampleHSCodes as $hs) {
        $hsStmt->execute($hs);
    }
    echo "  [OK] Seeded international Harmonized System (HS) codes.\n";

    // 7. Seed Starter Master Consolidations (Air Cargo & Ocean Container Vessel)
    $sampleConsolidations = [
        [
            'MAWB-706-92819402',
            'air_freight',
            'KQ',
            'Kenya Airways Cargo Express',
            'Boeing 737-800F (KQ-CARGO-1)',
            'KQ8720',
            'NBO (Jomo Kenyatta Intl, Nairobi)',
            'Jomo Kenyatta Intl Air Cargo Center',
            'DXB (Dubai International Cargo Village)',
            'Dubai Cargo Gateway',
            NULL,
            date('Y-m-d H:i:s', strtotime('-1 day')),
            date('Y-m-d H:i:s', strtotime('+6 hours')),
            NULL,
            'in_transit',
            'KRA-AIR-2026-99120',
            'green_channel',
            84,
            1420.50,
            8.65,
            'High-velocity air freight consolidation: express tech parts, cold chain samples and courier satchels.'
        ],
        [
            'MBL-MSKU-2026-88310',
            'ocean_freight',
            'MSK',
            'Maersk Line Intermodal',
            'M/V Maersk Mc-Kinney Moller (IMO 9619907)',
            'VOY-2611-EAST',
            'JEA (Jebel Ali Freezone Port, Dubai)',
            'Jebel Ali Terminal 3',
            'MBA (Kilindini Port of Mombasa, Kenya)',
            'Mombasa Container Terminal 2 (Berth 21)',
            'Salalah Transshipment Hub',
            date('Y-m-d H:i:s', strtotime('-7 days')),
            date('Y-m-d H:i:s', strtotime('+2 days')),
            NULL,
            'booked',
            'KPA-PORT-MANIFEST-4401',
            'yellow_channel',
            540,
            28600.00,
            138.40,
            'Deep-sea commercial container consolidation under multimodal through bill of lading.'
        ]
    ];

    $conStmt = $pdo->prepare("
        INSERT INTO logistics_consolidations 
        (master_manifest_no, type, carrier_code, carrier_name, vessel_or_flight, voyage_or_flight_no, origin_port_code, origin_port_name, destination_port_code, destination_port_name, transshipment_port, departure_date, eta_date, ata_date, status, customs_manifest_no, customs_status, total_pieces, total_weight_kg, total_volume_cbm, notes, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE carrier_name = VALUES(carrier_name), status = VALUES(status)
    ");

    foreach ($sampleConsolidations as $sc) {
        $conStmt->execute($sc);
    }
    echo "  [OK] Seeded Master Consolidations (MAWB & Ocean Bill of Lading).\n";

    // 8. Seed Starter ISO Containers & Yard Slots
    $sampleContainers = [
        [
            'MSKU7829104',
            '40HC',
            'Maersk Line',
            2,
            'SEAL-MSK-99214',
            'SEAL-KRA-BOND-401',
            3880.00,
            28620.00,
            24500.00,
            'SGS Intertek Marine Inspection',
            'Kilindini Container Terminal 2',
            'B2', '12', '03', '02',
            date('Y-m-d H:i:s', strtotime('-3 days')),
            NULL,
            'EIR-IN-MBA-2026-0819',
            NULL,
            7,
            55.00,
            'USD',
            date('Y-m-d', strtotime('+4 days')),
            0.00,
            0,
            NULL, NULL, 'off',
            'yard_stowed',
            'Intact tamper-evident seals verified; sound container floor.'
        ],
        [
            'CMAU4192801',
            '40RF',
            'CMA CGM Logistics',
            2,
            'SEAL-CMA-77401',
            NULL,
            4400.00,
            27500.00,
            21800.00,
            'Bureau Veritas Marine Inspector',
            'Kilindini Reefer Terminal Yard',
            'R1', '06', '01', '01',
            date('Y-m-d H:i:s', strtotime('-5 days')),
            NULL,
            'EIR-IN-MBA-2026-0711',
            NULL,
            5,
            90.00,
            'USD',
            date('Y-m-d', strtotime('+1 day')),
            0.00,
            1,
            -18.00, -17.80, 'normal',
            'yard_stowed',
            'Reefer genset plugged to terminal power grid slot R1-06-01-01; steady temperature at -17.8°C.'
        ]
    ];

    $cntStmt = $pdo->prepare("
        INSERT INTO logistics_containers
        (container_no, iso_type, shipping_line, consolidation_id, seal_no_1, seal_no_2, tare_weight_kg, payload_capacity_kg, vgm_weight_kg, vgm_verifier, terminal_name, yard_block, yard_bay, yard_row, yard_tier, gate_in_date, gate_out_date, eir_in_no, eir_out_no, free_days, demurrage_daily_rate, currency, demurrage_start_date, demurrage_incurred, is_reefer, reefer_temp_setpoint, reefer_temp_current, reefer_status, status, damage_inspection_notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), yard_block = VALUES(yard_block)
    ");

    foreach ($sampleContainers as $c) {
        $cntStmt->execute($c);
    }
    echo "  [OK] Seeded ISO Containers with Yard Coordinates & Reefer Telemetry.\n";

    echo "=== Enterprise Migration Complete ===\n";

} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
    exit(1);
}
