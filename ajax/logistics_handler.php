<?php
/**
 * V-Commerce - Logistics & Freight Operations AJAX Handler
 * Handles Consignments, Waybills, Fleet, Drivers, Trips/Manifests, Tariffs & Tracking.
 */

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/functions.php';
if (file_exists(__DIR__ . '/../api/auth/permission_helper.php')) {
    require_once __DIR__ . '/../api/auth/permission_helper.php';
}

function json_response($data) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    echo json_encode($data);
    exit;
}

function generate_uuid4() {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

function generate_waybill_number($pdo, $tenant_id) {
    $prefix = 'WB-' . date('Ym') . '-';
    $stmt = $pdo->prepare("SELECT waybill_number FROM logistics_shipments WHERE tenant_id = ? AND waybill_number LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$tenant_id, $prefix . '%']);
    $last = $stmt->fetchColumn();

    $seq = 1;
    if ($last) {
        $parts = explode('-', $last);
        $numPart = end($parts);
        if (is_numeric($numPart)) {
            $seq = (int)$numPart + 1;
        }
    }
    return $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT);
}

function generate_trip_number($pdo, $tenant_id) {
    $prefix = 'TRIP-' . date('Ym') . '-';
    $stmt = $pdo->prepare("SELECT trip_number FROM logistics_trips WHERE tenant_id = ? AND trip_number LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$tenant_id, $prefix . '%']);
    $last = $stmt->fetchColumn();

    $seq = 1;
    if ($last) {
        $parts = explode('-', $last);
        $numPart = end($parts);
        if (is_numeric($numPart)) {
            $seq = (int)$numPart + 1;
        }
    }
    return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
}

/**
 * Generate a unique Master Manifest / Waybill number (MAWB / MBL / road / rail).
 *
 * Format:  {PREFIX}[-{CARRIER_CODE}]-{YYYY}-{SEQ6}
 *   air_freight   -> MAWB-KQ-2026-000042
 *   ocean_freight -> MBL-MSK-2026-000042
 *   road_convoy   -> ROAD-2026-000042
 *   rail_freight  -> RAIL-2026-000042
 * The carrier segment is omitted when no IATA/SCAC code is supplied.
 * master_manifest_no is globally UNIQUE, so the sequence is advanced until
 * the candidate is free across all tenants (not just the current one).
 */
function generate_master_manifest_number($pdo, $tenant_id, $type = 'ocean_freight', $carrier_code = '') {
    $prefixes = [
        'air_freight'   => 'MAWB',
        'ocean_freight' => 'MBL',
        'road_convoy'   => 'ROAD',
        'rail_freight'  => 'RAIL',
    ];
    $type = isset($prefixes[$type]) ? $type : 'ocean_freight';

    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$carrier_code));
    $code = substr($code, 0, 6);

    $base = $prefixes[$type] . ($code !== '' ? '-' . $code : '') . '-' . date('Y') . '-';

    // Continue after this tenant's highest sequence for the same series.
    $seq = 1;
    $stmt = $pdo->prepare("SELECT master_manifest_no FROM logistics_consolidations WHERE tenant_id = ? AND master_manifest_no LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([(int)$tenant_id, $base . '%']);
    $last = $stmt->fetchColumn();
    if ($last) {
        $parts = explode('-', $last);
        $numPart = end($parts);
        if (is_numeric($numPart)) {
            $seq = (int)$numPart + 1;
        }
    }

    // master_manifest_no is UNIQUE — skip any candidate already taken anywhere.
    $existsStmt = $pdo->prepare("SELECT COUNT(*) FROM logistics_consolidations WHERE master_manifest_no = ?");
    do {
        $candidate = $base . str_pad($seq, 6, '0', STR_PAD_LEFT);
        $existsStmt->execute([$candidate]);
        $taken = (int)$existsStmt->fetchColumn() > 0;
        $seq++;
    } while ($taken);

    return $candidate;
}

$action = trim($_POST['action'] ?? $_GET['action'] ?? '');

// Public tracking does not require staff login
if ($action === 'track_public') {
    $query = trim($_POST['query'] ?? $_GET['query'] ?? '');
    if (empty($query)) {
        json_response(['success' => false, 'message' => 'Please provide a valid tracking number or waybill number.']);
    }

    $stmt = $pdo->prepare("
        SELECT s.*, 
               oz.name as origin_zone_name, dz.name as dest_zone_name,
               ob.name as origin_branch_name, db.name as dest_branch_name
        FROM logistics_shipments s
        LEFT JOIN logistics_zones oz ON s.origin_zone_id = oz.id
        LEFT JOIN logistics_zones dz ON s.dest_zone_id = dz.id
        LEFT JOIN branches ob ON s.origin_branch_id = ob.id
        LEFT JOIN branches db ON s.dest_branch_id = db.id
        WHERE (s.waybill_number = ? OR s.uuid = ?)
        LIMIT 1
    ");
    $stmt->execute([$query, $query]);
    $shipment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$shipment) {
        json_response(['success' => false, 'message' => 'No shipment found matching tracking number: ' . htmlspecialchars($query)]);
    }

    // Fetch tracking milestone logs
    $lStmt = $pdo->prepare("SELECT * FROM logistics_shipment_logs WHERE shipment_id = ? ORDER BY id ASC");
    $lStmt->execute([(int)$shipment['id']]);
    $logs = $lStmt->fetchAll(PDO::FETCH_ASSOC);

    // Mask sensitive details for public view
    $publicShipment = [
        'waybill_number'    => $shipment['waybill_number'],
        'service_type'      => $shipment['service_type'],
        'current_status'    => $shipment['current_status'],
        'current_location'  => $shipment['current_location'],
        'piece_count'       => $shipment['piece_count'],
        'chargeable_weight_kg' => $shipment['chargeable_weight_kg'],
        'sender_city'       => $shipment['sender_city'] ?: ($shipment['origin_branch_name'] ?: 'Origin Hub'),
        'receiver_city'     => $shipment['receiver_city'] ?: ($shipment['dest_branch_name'] ?: 'Destination Hub'),
        'booked_at'         => $shipment['booked_at'] ?: $shipment['created_at'],
        'delivered_at'      => $shipment['delivered_at'],
        'pod_recipient_name'=> $shipment['pod_recipient_name'] ? substr($shipment['pod_recipient_name'], 0, 1) . '***' : null
    ];

    json_response([
        'success'  => true,
        'shipment' => $publicShipment,
        'logs'     => $logs
    ]);
}

// Auth Guard for staff operations
if (!isset($_SESSION['uid']) || empty($_SESSION['tenant_id'])) {
    json_response(['success' => false, 'message' => 'Unauthorized session. Please login to continue.']);
}

$tenant_id   = (int)$_SESSION['tenant_id'];
$user_id     = (int)$_SESSION['uid'];
$user_name   = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Staff';
$location_id = (int)($_SESSION['location_id'] ?? 1);

try {
    switch ($action) {

        // ==========================================
        // 1. DYNAMIC FREIGHT TARIFF CALCULATOR
        // ==========================================
        case 'calculate_freight':
            $origin_zone_id   = (int)($_POST['origin_zone_id'] ?? 0);
            $dest_zone_id     = (int)($_POST['dest_zone_id'] ?? 0);
            $service_type     = trim($_POST['service_type'] ?? 'standard');
            $actual_weight_kg = (float)($_POST['actual_weight_kg'] ?? 1.0);
            $length_cm        = (float)($_POST['length_cm'] ?? 0.0);
            $width_cm         = (float)($_POST['width_cm'] ?? 0.0);
            $height_cm        = (float)($_POST['height_cm'] ?? 0.0);
            $piece_count      = max(1, (int)($_POST['piece_count'] ?? 1));
            $declared_value   = (float)($_POST['declared_value'] ?? 0.0);
            $cod_amount       = (float)($_POST['cod_amount'] ?? 0.0);

            // Compute Volumetric Weight (L x W x H / 5000)
            $volumetric_weight = 0.0;
            if ($length_cm > 0 && $width_cm > 0 && $height_cm > 0) {
                $volumetric_weight = round(($length_cm * $width_cm * $height_cm) / 5000.0, 2);
            }

            // Chargeable weight is higher of actual vs volumetric
            $chargeable_weight = max($actual_weight_kg, $volumetric_weight, 0.5);

            // Lookup rate matrix
            $rateStmt = $pdo->prepare("
                SELECT * FROM logistics_rates 
                WHERE tenant_id = ? 
                  AND origin_zone_id = ? 
                  AND dest_zone_id = ? 
                  AND service_type = ? 
                  AND is_active = 1
                LIMIT 1
            ");
            $rateStmt->execute([$tenant_id, $origin_zone_id, $dest_zone_id, $service_type]);
            $rate = $rateStmt->fetch(PDO::FETCH_ASSOC);

            // Fallback: look for generic origin/dest match or standard defaults
            if (!$rate) {
                $rateStmt2 = $pdo->prepare("
                    SELECT * FROM logistics_rates 
                    WHERE tenant_id = ? 
                      AND origin_zone_id = ? 
                      AND dest_zone_id = ? 
                      AND is_active = 1
                    ORDER BY id ASC LIMIT 1
                ");
                $rateStmt2->execute([$tenant_id, $origin_zone_id, $dest_zone_id]);
                $rate = $rateStmt2->fetch(PDO::FETCH_ASSOC);
            }

            $base_weight = $rate ? (float)$rate['base_weight_kg'] : 2.0;
            $base_rate   = $rate ? (float)$rate['base_rate'] : 250.0;
            $per_kg_rate = $rate ? (float)$rate['per_kg_rate'] : 35.0;
            $cod_fee_pct = $rate ? (float)$rate['cod_fee_percent'] : 2.0;
            $ins_pct     = $rate ? (float)$rate['insurance_percent'] : 1.0;

            // Speed multiplier if rate wasn't specific
            if (!$rate || $rate['service_type'] !== $service_type) {
                if ($service_type === 'express') {
                    $base_rate   *= 1.5;
                    $per_kg_rate *= 1.4;
                } elseif ($service_type === 'same_day') {
                    $base_rate   *= 2.0;
                    $per_kg_rate *= 1.8;
                } elseif ($service_type === 'economy') {
                    $base_rate   *= 0.85;
                    $per_kg_rate *= 0.85;
                }
            }

            // Calculate freight cost
            $extra_weight = max(0.0, $chargeable_weight - $base_weight);
            $freight_amount = round($base_rate + ($extra_weight * $per_kg_rate), 2);

            // Insurance calculation
            $insurance_amount = 0.0;
            if ($declared_value > 0) {
                $insurance_amount = round(($declared_value * ($ins_pct / 100.0)), 2);
            }

            // COD handling fee
            $handling_fee = 0.0;
            if ($cod_amount > 0) {
                $handling_fee = round(($cod_amount * ($cod_fee_pct / 100.0)), 2);
                if ($handling_fee < 50.0) $handling_fee = 50.0; // Minimum COD fee
            }

            $total_charges = $freight_amount + $insurance_amount + $handling_fee;

            json_response([
                'success' => true,
                'data' => [
                    'volumetric_weight_kg' => $volumetric_weight,
                    'chargeable_weight_kg' => $chargeable_weight,
                    'base_weight_kg'       => $base_weight,
                    'base_rate'            => round($base_rate, 2),
                    'extra_weight_kg'      => round($extra_weight, 2),
                    'per_kg_rate'          => round($per_kg_rate, 2),
                    'freight_amount'       => $freight_amount,
                    'insurance_amount'     => $insurance_amount,
                    'handling_fee'         => $handling_fee,
                    'total_charges'        => round($total_charges, 2),
                    'service_type'         => $service_type
                ]
            ]);
            break;

        // ==========================================
        // 2. CONSIGNMENT & WAYBILL CREATION / UPDATE
        // ==========================================
        case 'save_shipment':
            $shipment_id = (int)($_POST['shipment_id'] ?? 0);

            // Sender details
            $sender_name    = trim($_POST['sender_name'] ?? '');
            $sender_phone   = trim($_POST['sender_phone'] ?? '');
            $sender_email   = trim($_POST['sender_email'] ?? '');
            $sender_address = trim($_POST['sender_address'] ?? '');
            $sender_city    = trim($_POST['sender_city'] ?? '');
            $sender_cust_id = !empty($_POST['sender_customer_id']) ? (int)$_POST['sender_customer_id'] : null;

            // Receiver details
            $receiver_name    = trim($_POST['receiver_name'] ?? '');
            $receiver_phone   = trim($_POST['receiver_phone'] ?? '');
            $receiver_email   = trim($_POST['receiver_email'] ?? '');
            $receiver_address = trim($_POST['receiver_address'] ?? '');
            $receiver_city    = trim($_POST['receiver_city'] ?? '');
            $receiver_cust_id = !empty($_POST['receiver_customer_id']) ? (int)$_POST['receiver_customer_id'] : null;

            // Route & Branches
            $origin_branch_id = !empty($_POST['origin_branch_id']) ? (int)$_POST['origin_branch_id'] : null;
            $dest_branch_id   = !empty($_POST['dest_branch_id']) ? (int)$_POST['dest_branch_id'] : null;
            $origin_zone_id   = !empty($_POST['origin_zone_id']) ? (int)$_POST['origin_zone_id'] : null;
            $dest_zone_id     = !empty($_POST['dest_zone_id']) ? (int)$_POST['dest_zone_id'] : null;
            $service_type     = trim($_POST['service_type'] ?? 'standard');

            // Cargo metrics
            $package_type         = trim($_POST['package_type'] ?? 'parcel');
            $item_description     = trim($_POST['item_description'] ?? '');
            $piece_count          = max(1, (int)($_POST['piece_count'] ?? 1));
            $actual_weight_kg     = max(0.1, (float)($_POST['actual_weight_kg'] ?? 1.0));
            $length_cm            = (float)($_POST['length_cm'] ?? 0.0);
            $width_cm             = (float)($_POST['width_cm'] ?? 0.0);
            $height_cm            = (float)($_POST['height_cm'] ?? 0.0);
            $volumetric_weight_kg = (float)($_POST['volumetric_weight_kg'] ?? 0.0);
            $chargeable_weight_kg = max(0.1, (float)($_POST['chargeable_weight_kg'] ?? $actual_weight_kg));

            // Financials
            $declared_value   = (float)($_POST['declared_value'] ?? 0.0);
            $freight_amount   = (float)($_POST['freight_amount'] ?? 0.0);
            $insurance_amount = (float)($_POST['insurance_amount'] ?? 0.0);
            $handling_fee     = (float)($_POST['handling_fee'] ?? 0.0);
            $cod_amount       = (float)($_POST['cod_amount'] ?? 0.0);
            $total_charges    = (float)($_POST['total_charges'] ?? ($freight_amount + $insurance_amount + $handling_fee));
            $payment_mode     = trim($_POST['payment_mode'] ?? 'prepaid');
            $payment_status   = trim($_POST['payment_status'] ?? 'unpaid');
            $payment_method   = trim($_POST['payment_method'] ?? 'cash');
            $special_inst     = trim($_POST['special_instructions'] ?? '');

            if (empty($sender_name) || empty($sender_phone)) {
                json_response(['success' => false, 'message' => 'Sender name and phone number are required.']);
            }
            if (empty($receiver_name) || empty($receiver_phone)) {
                json_response(['success' => false, 'message' => 'Receiver name and phone number are required.']);
            }

            if ($shipment_id > 0) {
                // Update existing shipment
                $upStmt = $pdo->prepare("
                    UPDATE logistics_shipments SET
                        sender_name = ?, sender_phone = ?, sender_email = ?, sender_address = ?, sender_city = ?, sender_customer_id = ?,
                        receiver_name = ?, receiver_phone = ?, receiver_email = ?, receiver_address = ?, receiver_city = ?, receiver_customer_id = ?,
                        origin_branch_id = ?, dest_branch_id = ?, origin_zone_id = ?, dest_zone_id = ?, service_type = ?,
                        package_type = ?, item_description = ?, piece_count = ?, actual_weight_kg = ?, length_cm = ?, width_cm = ?, height_cm = ?,
                        volumetric_weight_kg = ?, chargeable_weight_kg = ?, declared_value = ?, freight_amount = ?, insurance_amount = ?,
                        handling_fee = ?, cod_amount = ?, total_charges = ?, payment_mode = ?, payment_status = ?, payment_method = ?,
                        special_instructions = ?
                    WHERE id = ? AND tenant_id = ?
                ");
                $upStmt->execute([
                    $sender_name, $sender_phone, $sender_email, $sender_address, $sender_city, $sender_cust_id,
                    $receiver_name, $receiver_phone, $receiver_email, $receiver_address, $receiver_city, $receiver_cust_id,
                    $origin_branch_id, $dest_branch_id, $origin_zone_id, $dest_zone_id, $service_type,
                    $package_type, $item_description, $piece_count, $actual_weight_kg, $length_cm, $width_cm, $height_cm,
                    $volumetric_weight_kg, $chargeable_weight_kg, $declared_value, $freight_amount, $insurance_amount,
                    $handling_fee, $cod_amount, $total_charges, $payment_mode, $payment_status, $payment_method,
                    $special_inst,
                    $shipment_id, $tenant_id
                ]);

                // Log audit
                $logStmt = $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $logStmt->execute([$shipment_id, $tenant_id, 'updated', $sender_city, $user_id, $user_name, 'Consignment information updated by staff']);

                json_response([
                    'success' => true,
                    'message' => 'Shipment updated successfully!',
                    'id'      => $shipment_id
                ]);
            } else {
                // Create brand new consignment
                $uuid = generate_uuid4();
                $waybill_number = generate_waybill_number($pdo, $tenant_id);

                $insStmt = $pdo->prepare("
                    INSERT INTO logistics_shipments (
                        uuid, tenant_id, waybill_number,
                        origin_branch_id, dest_branch_id, origin_zone_id, dest_zone_id, service_type,
                        sender_customer_id, sender_name, sender_phone, sender_email, sender_address, sender_city,
                        receiver_customer_id, receiver_name, receiver_phone, receiver_email, receiver_address, receiver_city,
                        package_type, item_description, piece_count, actual_weight_kg, length_cm, width_cm, height_cm,
                        volumetric_weight_kg, chargeable_weight_kg, declared_value, freight_amount, insurance_amount,
                        handling_fee, cod_amount, total_charges, payment_mode, payment_status, payment_method,
                        current_status, current_location, special_instructions, booked_at, created_by
                    ) VALUES (
                        ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?,
                        'booked', ?, ?, NOW(), ?
                    )
                ");

                $insStmt->execute([
                    $uuid, $tenant_id, $waybill_number,
                    $origin_branch_id, $dest_branch_id, $origin_zone_id, $dest_zone_id, $service_type,
                    $sender_cust_id, $sender_name, $sender_phone, $sender_email, $sender_address, $sender_city,
                    $receiver_cust_id, $receiver_name, $receiver_phone, $receiver_email, $receiver_address, $receiver_city,
                    $package_type, $item_description, $piece_count, $actual_weight_kg, $length_cm, $width_cm, $height_cm,
                    $volumetric_weight_kg, $chargeable_weight_kg, $declared_value, $freight_amount, $insurance_amount,
                    $handling_fee, $cod_amount, $total_charges, $payment_mode, $payment_status, $payment_method,
                    $sender_city ?: 'Intake Hub', $special_inst, $user_id
                ]);
                $newId = (int)$pdo->lastInsertId();

                // Initial milestone log
                $logStmt = $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $logStmt->execute([
                    $newId, $tenant_id, 'booked', $sender_city ?: 'Intake Hub', $user_id, $user_name,
                    "Consignment booked. Waybill generated: {$waybill_number}. Service: " . strtoupper($service_type)
                ]);

                json_response([
                    'success'        => true,
                    'message'        => "Shipment booked successfully! Waybill: {$waybill_number}",
                    'id'             => $newId,
                    'uuid'           => $uuid,
                    'waybill_number' => $waybill_number
                ]);
            }
            break;

        // ==========================================
        // 3. GET SHIPMENT DETAILS & LOGS
        // ==========================================
        case 'get_shipment_details':
            $param = trim($_GET['id'] ?? $_POST['id'] ?? '');
            if (empty($param)) {
                json_response(['success' => false, 'message' => 'No shipment specified.']);
            }

            $whereClause = is_numeric($param) ? "s.id = ?" : "(s.uuid = ? OR s.waybill_number = ?)";
            $params = is_numeric($param) ? [(int)$param, $tenant_id] : [$param, $param, $tenant_id];

            $stmt = $pdo->prepare("
                SELECT s.*, 
                       oz.name as origin_zone_name, dz.name as dest_zone_name,
                       ob.name as origin_branch_name, db.name as dest_branch_name,
                       d.name as driver_name, d.phone as driver_phone,
                       v.plate_number, v.make_model as vehicle_model, v.vehicle_type,
                       t.trip_number
                FROM logistics_shipments s
                LEFT JOIN logistics_zones oz ON s.origin_zone_id = oz.id
                LEFT JOIN logistics_zones dz ON s.dest_zone_id = dz.id
                LEFT JOIN branches ob ON s.origin_branch_id = ob.id
                LEFT JOIN branches db ON s.dest_branch_id = db.id
                LEFT JOIN logistics_drivers d ON s.assigned_driver_id = d.id
                LEFT JOIN logistics_vehicles v ON s.assigned_vehicle_id = v.id
                LEFT JOIN logistics_trips t ON s.trip_id = t.id
                WHERE {$whereClause} AND s.tenant_id = ?
                LIMIT 1
            ");
            $stmt->execute($params);
            $shipment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$shipment) {
                json_response(['success' => false, 'message' => 'Shipment not found.']);
            }

            // Tracking events
            $lStmt = $pdo->prepare("SELECT * FROM logistics_shipment_logs WHERE shipment_id = ? ORDER BY id ASC");
            $lStmt->execute([(int)$shipment['id']]);
            $logs = $lStmt->fetchAll(PDO::FETCH_ASSOC);

            json_response([
                'success'  => true,
                'shipment' => $shipment,
                'logs'     => $logs
            ]);
            break;

        // ==========================================
        // 4. UPDATE SHIPMENT STATUS / MILESTONE
        // ==========================================
        case 'update_shipment_status':
            $shipment_id = (int)($_POST['shipment_id'] ?? 0);
            $new_status  = trim($_POST['status'] ?? '');
            $location    = trim($_POST['location'] ?? '');
            $notes       = trim($_POST['notes'] ?? '');
            $driver_id   = !empty($_POST['assigned_driver_id']) ? (int)$_POST['assigned_driver_id'] : null;
            $vehicle_id  = !empty($_POST['assigned_vehicle_id']) ? (int)$_POST['assigned_vehicle_id'] : null;

            if ($shipment_id <= 0 || empty($new_status)) {
                json_response(['success' => false, 'message' => 'Invalid shipment or status.']);
            }

            // Fetch current shipment
            $curStmt = $pdo->prepare("SELECT * FROM logistics_shipments WHERE id = ? AND tenant_id = ?");
            $curStmt->execute([$shipment_id, $tenant_id]);
            $shipment = $curStmt->fetch(PDO::FETCH_ASSOC);

            if (!$shipment) {
                json_response(['success' => false, 'message' => 'Shipment not found.']);
            }

            $fields = [
                'current_status = ?',
                'updated_at = NOW()'
            ];
            $vals = [$new_status];

            if (!empty($location)) {
                $fields[] = 'current_location = ?';
                $vals[] = $location;
            }
            if ($driver_id) {
                $fields[] = 'assigned_driver_id = ?';
                $vals[] = $driver_id;
            }
            if ($vehicle_id) {
                $fields[] = 'assigned_vehicle_id = ?';
                $vals[] = $vehicle_id;
            }
            if ($new_status === 'delivered') {
                $fields[] = 'delivered_at = NOW()';
            } elseif ($new_status === 'in_transit' && empty($shipment['dispatched_at'])) {
                $fields[] = 'dispatched_at = NOW()';
            }

            $vals[] = $shipment_id;
            $vals[] = $tenant_id;

            $upQuery = "UPDATE logistics_shipments SET " . implode(', ', $fields) . " WHERE id = ? AND tenant_id = ?";
            $upStmt = $pdo->prepare($upQuery);
            $upStmt->execute($vals);

            // Log milestone event
            $statusLabel = ucwords(str_replace('_', ' ', $new_status));
            $logNote = !empty($notes) ? $notes : "Status updated to {$statusLabel}";
            $lStmt = $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $lStmt->execute([$shipment_id, $tenant_id, $new_status, $location ?: $shipment['current_location'], $user_id, $user_name, $logNote]);

            json_response([
                'success' => true,
                'message' => "Shipment {$shipment['waybill_number']} updated to: {$statusLabel}"
            ]);
            break;

        // ==========================================
        // 5. RECORD PROOF OF DELIVERY (POD)
        // ==========================================
        case 'record_pod':
            $shipment_id         = (int)($_POST['shipment_id'] ?? 0);
            $recipient_name      = trim($_POST['pod_recipient_name'] ?? '');
            $recipient_phone     = trim($_POST['pod_recipient_phone'] ?? '');
            $recipient_id_no     = trim($_POST['pod_recipient_id_no'] ?? '');
            $signature_image     = trim($_POST['pod_signature_image'] ?? '');
            $pod_notes           = trim($_POST['pod_notes'] ?? '');
            $cod_collected       = isset($_POST['cod_collected']) ? (float)$_POST['cod_collected'] : null;

            if ($shipment_id <= 0 || empty($recipient_name)) {
                json_response(['success' => false, 'message' => 'Recipient name is required for Proof of Delivery.']);
            }

            $fetchStmt = $pdo->prepare("SELECT * FROM logistics_shipments WHERE id = ? AND tenant_id = ?");
            $fetchStmt->execute([$shipment_id, $tenant_id]);
            $shipment = $fetchStmt->fetch(PDO::FETCH_ASSOC);

            if (!$shipment) {
                json_response(['success' => false, 'message' => 'Shipment not found.']);
            }

            $paymentStatus = $shipment['payment_status'];
            if ($shipment['payment_mode'] === 'cod' && $cod_collected !== null && $cod_collected >= (float)$shipment['cod_amount']) {
                $paymentStatus = 'paid';
            }

            $podStmt = $pdo->prepare("
                UPDATE logistics_shipments SET
                    current_status = 'delivered',
                    delivered_at = NOW(),
                    pod_recipient_name = ?,
                    pod_recipient_phone = ?,
                    pod_recipient_id_no = ?,
                    pod_signature_image = ?,
                    pod_notes = ?,
                    payment_status = ?,
                    updated_at = NOW()
                WHERE id = ? AND tenant_id = ?
            ");
            $podStmt->execute([
                $recipient_name, $recipient_phone, $recipient_id_no,
                $signature_image ?: null, $pod_notes, $paymentStatus,
                $shipment_id, $tenant_id
            ]);

            // Milestone log
            $logStmt = $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, 'delivered', ?, ?, ?, ?)");
            $recDesc = "Delivered to {$recipient_name}" . ($recipient_phone ? " ({$recipient_phone})" : "") . ($recipient_id_no ? " ID: {$recipient_id_no}" : "");
            if ($cod_collected !== null && $cod_collected > 0) {
                $recDesc .= ". COD Collected: KES " . number_format($cod_collected, 2);
            }
            $logStmt->execute([$shipment_id, $tenant_id, $shipment['receiver_city'] ?: 'Destination', $user_id, $user_name, $recDesc]);

            json_response([
                'success' => true,
                'message' => "Proof of Delivery recorded! Shipment {$shipment['waybill_number']} marked as Delivered."
            ]);
            break;

        // ==========================================
        // 6. RAPID BARCODE HUB SCANNER
        // ==========================================
        case 'scan_barcode':
            $barcode = trim($_POST['barcode'] ?? '');
            $action_type = trim($_POST['action_type'] ?? 'receive_hub'); // receive_hub, dispatch_trip, deliver, out_for_delivery
            $hub_location = trim($_POST['hub_location'] ?? 'Central Hub');

            if (empty($barcode)) {
                json_response(['success' => false, 'message' => 'Please scan or enter a barcode.']);
            }

            $sStmt = $pdo->prepare("SELECT * FROM logistics_shipments WHERE (waybill_number = ? OR uuid = ?) AND tenant_id = ? LIMIT 1");
            $sStmt->execute([$barcode, $barcode, $tenant_id]);
            $shipment = $sStmt->fetch(PDO::FETCH_ASSOC);

            if (!$shipment) {
                json_response(['success' => false, 'message' => 'No consignment found matching code: ' . htmlspecialchars($barcode)]);
            }

            $newStatus = 'received_at_hub';
            $logAction = "Scanned at hub: {$hub_location}";

            if ($action_type === 'out_for_delivery') {
                $newStatus = 'out_for_delivery';
                $logAction = "Scanned out for final-mile delivery";
            } elseif ($action_type === 'receive_hub') {
                $newStatus = 'received_at_hub';
                $logAction = "Scanned into sorting facility: {$hub_location}";
            }

            $up = $pdo->prepare("UPDATE logistics_shipments SET current_status = ?, current_location = ?, updated_at = NOW() WHERE id = ?");
            $up->execute([$newStatus, $hub_location, $shipment['id']]);

            $l = $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $l->execute([$shipment['id'], $tenant_id, $newStatus, $hub_location, $user_id, $user_name, $logAction]);

            json_response([
                'success' => true,
                'message' => "Scanned successfully! {$shipment['waybill_number']} status updated to: " . strtoupper($newStatus),
                'shipment' => [
                    'waybill_number' => $shipment['waybill_number'],
                    'receiver_name'  => $shipment['receiver_name'],
                    'destination'    => $shipment['receiver_city'] ?: 'Destination Hub',
                    'pieces'         => $shipment['piece_count'],
                    'weight'         => $shipment['chargeable_weight_kg']
                ]
            ]);
            break;

        // ==========================================
        // 7. FLEET VEHICLES CRUD
        // ==========================================
        case 'save_vehicle':
            $v_id        = (int)($_POST['vehicle_id'] ?? 0);
            $plate_no    = strtoupper(trim($_POST['plate_number'] ?? ''));
            $v_type      = trim($_POST['vehicle_type'] ?? 'van');

            // "Others" in the category dropdown: use the category the user typed.
            if ($v_type === 'other') {
                $v_type = trim($_POST['vehicle_type_custom'] ?? '');
                if ($v_type === '') {
                    json_response(['success' => false, 'message' => 'Please type the vehicle category, or choose one from the list.']);
                }
            }
            // Normalize to the same snake_case keys as the preset categories
            // (e.g. "Reefer Van" -> reefer_van) so it can be reused/filtered.
            $v_type = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $v_type));
            $v_type = substr(trim($v_type, '_'), 0, 50);
            if ($v_type === '' || $v_type === 'other') {
                $v_type = 'van';
            }

            $make_model  = trim($_POST['make_model'] ?? '');
            $max_payload = max(10, (float)($_POST['max_payload_kg'] ?? 1000.0));
            $cargo_vol   = max(0.1, (float)($_POST['cargo_volume_m3'] ?? 10.0));
            $status      = trim($_POST['status'] ?? 'available');
            if (!in_array($status, ['available', 'on_trip', 'maintenance'], true)) {
                $status = 'available';
            }
            $branch_id   = !empty($_POST['current_branch_id']) ? (int)$_POST['current_branch_id'] : null;
            $ins_exp     = !empty($_POST['insurance_expiry']) ? $_POST['insurance_expiry'] : null;
            $insp_exp    = !empty($_POST['inspection_expiry']) ? $_POST['inspection_expiry'] : null;
            $odometer    = (float)($_POST['odometer_km'] ?? 0.0);
            $notes       = trim($_POST['notes'] ?? '');

            if (empty($plate_no)) {
                json_response(['success' => false, 'message' => 'Vehicle plate/registration number is required.']);
            }

            if ($v_id > 0) {
                // Friendly duplicate guard when the plate is changed on edit.
                $dupChk = $pdo->prepare("SELECT id FROM logistics_vehicles WHERE tenant_id = ? AND plate_number = ? AND id <> ? LIMIT 1");
                $dupChk->execute([$tenant_id, $plate_no, $v_id]);
                if ($dupChk->fetchColumn()) {
                    json_response(['success' => false, 'message' => "A different vehicle with plate number {$plate_no} already exists."]);
                }

                $stmt = $pdo->prepare("
                    UPDATE logistics_vehicles SET
                        plate_number = ?, vehicle_type = ?, make_model = ?, max_payload_kg = ?, cargo_volume_m3 = ?,
                        status = ?, current_branch_id = ?, insurance_expiry = ?, inspection_expiry = ?, odometer_km = ?, notes = ?
                    WHERE id = ? AND tenant_id = ?
                ");
                $stmt->execute([
                    $plate_no, $v_type, $make_model, $max_payload, $cargo_vol,
                    $status, $branch_id, $ins_exp, $insp_exp, $odometer, $notes,
                    $v_id, $tenant_id
                ]);
                json_response(['success' => true, 'message' => "Vehicle {$plate_no} updated successfully!"]);
            } else {
                $chk = $pdo->prepare("SELECT id FROM logistics_vehicles WHERE tenant_id = ? AND plate_number = ? LIMIT 1");
                $chk->execute([$tenant_id, $plate_no]);
                if ($chk->fetchColumn()) {
                    json_response(['success' => false, 'message' => "A vehicle with plate number {$plate_no} already exists."]);
                }

                $stmt = $pdo->prepare("
                    INSERT INTO logistics_vehicles (
                        tenant_id, plate_number, vehicle_type, make_model, max_payload_kg, cargo_volume_m3,
                        status, current_branch_id, insurance_expiry, inspection_expiry, odometer_km, notes
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $tenant_id, $plate_no, $v_type, $make_model, $max_payload, $cargo_vol,
                    $status, $branch_id, $ins_exp, $insp_exp, $odometer, $notes
                ]);
                json_response(['success' => true, 'message' => "Vehicle {$plate_no} registered successfully!"]);
            }
            break;

        case 'delete_vehicle':
            $v_id = (int)($_POST['vehicle_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE logistics_vehicles SET status = 'out_of_service' WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$v_id, $tenant_id]);
            json_response(['success' => true, 'message' => 'Vehicle marked as Out of Service.']);
            break;

        // ==========================================
        // 8. DRIVERS & COURIERS CRUD
        // ==========================================
        case 'save_driver':
            $d_id        = (int)($_POST['driver_id'] ?? 0);
            $name        = trim($_POST['name'] ?? '');
            $phone       = trim($_POST['phone'] ?? '');
            $email       = trim($_POST['email'] ?? '');
            $national_id = trim($_POST['national_id'] ?? '');
            $lic_no      = trim($_POST['license_number'] ?? '');
            $lic_cls     = trim($_POST['license_classes'] ?? '');
            $def_veh     = !empty($_POST['default_vehicle_id']) ? (int)$_POST['default_vehicle_id'] : null;
            $home_br     = !empty($_POST['home_branch_id']) ? (int)$_POST['home_branch_id'] : null;
            $status      = trim($_POST['status'] ?? 'available');

            if (empty($name) || empty($phone)) {
                json_response(['success' => false, 'message' => 'Driver name and phone number are required.']);
            }

            if ($d_id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE logistics_drivers SET
                        name = ?, phone = ?, email = ?, national_id = ?, license_number = ?,
                        license_classes = ?, default_vehicle_id = ?, home_branch_id = ?, status = ?
                    WHERE id = ? AND tenant_id = ?
                ");
                $stmt->execute([
                    $name, $phone, $email, $national_id, $lic_no,
                    $lic_cls, $def_veh, $home_br, $status,
                    $d_id, $tenant_id
                ]);
                json_response(['success' => true, 'message' => "Driver {$name} updated successfully!"]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO logistics_drivers (
                        tenant_id, name, phone, email, national_id, license_number,
                        license_classes, default_vehicle_id, home_branch_id, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $tenant_id, $name, $phone, $email, $national_id, $lic_no,
                    $lic_cls, $def_veh, $home_br, $status
                ]);
                json_response(['success' => true, 'message' => "Driver {$name} registered successfully!"]);
            }
            break;

        case 'delete_driver':
            $d_id = (int)($_POST['driver_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE logistics_drivers SET status = 'off_duty' WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$d_id, $tenant_id]);
            json_response(['success' => true, 'message' => 'Driver status set to Off Duty.']);
            break;

        // ==========================================
        // 9. TRIPS & CARGO MANIFESTS
        // ==========================================
        case 'create_trip':
            $origin_hub   = trim($_POST['origin_hub_name'] ?? '');
            $dest_hub     = trim($_POST['dest_hub_name'] ?? '');
            $origin_br_id = !empty($_POST['origin_branch_id']) ? (int)$_POST['origin_branch_id'] : null;
            $dest_br_id   = !empty($_POST['dest_branch_id']) ? (int)$_POST['dest_branch_id'] : null;
            $vehicle_id   = !empty($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : null;
            $driver_id    = !empty($_POST['driver_id']) ? (int)$_POST['driver_id'] : null;
            $sched_dep    = !empty($_POST['scheduled_departure']) ? $_POST['scheduled_departure'] : date('Y-m-d H:i:s');
            $notes        = trim($_POST['notes'] ?? '');
            $shipment_ids = $_POST['shipment_ids'] ?? [];

            if (empty($origin_hub) || empty($dest_hub)) {
                json_response(['success' => false, 'message' => 'Origin hub and destination hub are required.']);
            }
            if (empty($shipment_ids) || !is_array($shipment_ids)) {
                json_response(['success' => false, 'message' => 'Please select at least one consignment to manifest on this trip.']);
            }

            // Calculate total weight and pieces
            $inClause = implode(',', array_map('intval', $shipment_ids));
            $wStmt = $pdo->prepare("
                SELECT COUNT(*) as total_shipments,
                       COALESCE(SUM(piece_count), 0) as total_pieces,
                       COALESCE(SUM(chargeable_weight_kg), 0) as total_weight
                FROM logistics_shipments
                WHERE id IN ({$inClause}) AND tenant_id = ?
            ");
            $wStmt->execute([$tenant_id]);
            $totals = $wStmt->fetch(PDO::FETCH_ASSOC);

            // Check vehicle payload capacity
            if ($vehicle_id) {
                $vCheck = $pdo->prepare("SELECT plate_number, max_payload_kg FROM logistics_vehicles WHERE id = ? AND tenant_id = ?");
                $vCheck->execute([$vehicle_id, $tenant_id]);
                $veh = $vCheck->fetch(PDO::FETCH_ASSOC);
                if ($veh && (float)$totals['total_weight'] > (float)$veh['max_payload_kg']) {
                    json_response([
                        'success' => false,
                        'message' => "Manifest payload ({$totals['total_weight']} KG) exceeds vehicle max capacity ({$veh['max_payload_kg']} KG) for {$veh['plate_number']}."
                    ]);
                }
            }

            $uuid = generate_uuid4();
            $trip_number = generate_trip_number($pdo, $tenant_id);

            $insTrip = $pdo->prepare("
                INSERT INTO logistics_trips (
                    uuid, tenant_id, trip_number, origin_branch_id, dest_branch_id,
                    origin_hub_name, dest_hub_name, vehicle_id, driver_id, status,
                    scheduled_departure, total_shipments, total_pieces, total_weight_kg,
                    notes, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, ?)
            ");
            $insTrip->execute([
                $uuid, $tenant_id, $trip_number, $origin_br_id, $dest_br_id,
                $origin_hub, $dest_hub, $vehicle_id, $driver_id,
                $sched_dep, (int)$totals['total_shipments'], (int)$totals['total_pieces'], (float)$totals['total_weight'],
                $notes, $user_id
            ]);
            $tripId = (int)$pdo->lastInsertId();

            // Link shipments to trip and set status to 'manifested'
            $tsIns = $pdo->prepare("INSERT IGNORE INTO logistics_trip_shipments (trip_id, shipment_id, status) VALUES (?, ?, 'loaded')");
            $upShip = $pdo->prepare("UPDATE logistics_shipments SET trip_id = ?, assigned_driver_id = ?, assigned_vehicle_id = ?, current_status = 'manifested', current_location = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
            $logShip = $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, 'manifested', ?, ?, ?, ?)");

            foreach ($shipment_ids as $sid) {
                $sid = (int)$sid;
                $tsIns->execute([$tripId, $sid]);
                $upShip->execute([$tripId, $driver_id, $vehicle_id, $origin_hub, $sid, $tenant_id]);
                $logShip->execute([$sid, $tenant_id, 'manifested', $origin_hub, $user_id, $user_name, "Loaded onto trip manifest {$trip_number} ({$origin_hub} -> {$dest_hub})"]);
            }

            json_response([
                'success'     => true,
                'message'     => "Trip Manifest {$trip_number} created with " . count($shipment_ids) . " consignments!",
                'trip_id'     => $tripId,
                'trip_number' => $trip_number,
                'uuid'        => $uuid
            ]);
            break;

        case 'update_trip_status':
            $trip_id    = (int)($_POST['trip_id'] ?? 0);
            $new_status = trim($_POST['status'] ?? ''); // dispatched, in_transit, arrived, closed, cancelled

            if ($trip_id <= 0 || empty($new_status)) {
                json_response(['success' => false, 'message' => 'Invalid trip ID or status.']);
            }

            $tStmt = $pdo->prepare("SELECT * FROM logistics_trips WHERE id = ? AND tenant_id = ?");
            $tStmt->execute([$trip_id, $tenant_id]);
            $trip = $tStmt->fetch(PDO::FETCH_ASSOC);

            if (!$trip) {
                json_response(['success' => false, 'message' => 'Trip not found.']);
            }

            // Get manifested shipment IDs
            $tsStmt = $pdo->prepare("SELECT shipment_id FROM logistics_trip_shipments WHERE trip_id = ?");
            $tsStmt->execute([$trip_id]);
            $sids = $tsStmt->fetchAll(PDO::FETCH_COLUMN);

            if ($new_status === 'dispatched' || $new_status === 'in_transit') {
                $pdo->prepare("UPDATE logistics_trips SET status = 'in_transit', actual_departure = NOW(), updated_at = NOW() WHERE id = ?")->execute([$trip_id]);
                if ($trip['vehicle_id']) {
                    $pdo->prepare("UPDATE logistics_vehicles SET status = 'on_trip' WHERE id = ?")->execute([$trip['vehicle_id']]);
                }
                if ($trip['driver_id']) {
                    $pdo->prepare("UPDATE logistics_drivers SET status = 'on_trip' WHERE id = ?")->execute([$trip['driver_id']]);
                }

                // Update all shipments to in_transit
                foreach ($sids as $sid) {
                    $pdo->prepare("UPDATE logistics_shipments SET current_status = 'in_transit', dispatched_at = NOW(), current_location = ?, updated_at = NOW() WHERE id = ?")->execute(["En Route to " . $trip['dest_hub_name'], $sid]);
                    $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, 'in_transit', ?, ?, ?, ?)")->execute([$sid, $tenant_id, 'in_transit', 'En Route', $user_id, $user_name, "Trip {$trip['trip_number']} departed {$trip['origin_hub_name']}"]);
                }
                json_response(['success' => true, 'message' => "Trip {$trip['trip_number']} marked as Dispatched & In Transit!"]);
            } elseif ($new_status === 'arrived') {
                $pdo->prepare("UPDATE logistics_trips SET status = 'arrived', actual_arrival = NOW(), updated_at = NOW() WHERE id = ?")->execute([$trip_id]);
                if ($trip['vehicle_id']) {
                    $pdo->prepare("UPDATE logistics_vehicles SET status = 'available' WHERE id = ?")->execute([$trip['vehicle_id']]);
                }
                if ($trip['driver_id']) {
                    $pdo->prepare("UPDATE logistics_drivers SET status = 'available' WHERE id = ?")->execute([$trip['driver_id']]);
                }

                // Batch arrival: all manifested shipments become received_at_dest_hub
                foreach ($sids as $sid) {
                    $pdo->prepare("UPDATE logistics_shipments SET current_status = 'at_destination_hub', current_location = ?, updated_at = NOW() WHERE id = ?")->execute([$trip['dest_hub_name'], $sid]);
                    $pdo->prepare("INSERT INTO logistics_shipment_logs (shipment_id, tenant_id, status, location, actor_id, actor_name, notes) VALUES (?, ?, 'at_destination_hub', ?, ?, ?, ?)")->execute([$sid, $tenant_id, 'at_destination_hub', $trip['dest_hub_name'], $user_id, $user_name, "Arrived at destination hub via trip {$trip['trip_number']}"]);
                }
                json_response(['success' => true, 'message' => "Trip {$trip['trip_number']} arrived! " . count($sids) . " consignments checked into {$trip['dest_hub_name']}."]);
            } elseif ($new_status === 'closed') {
                $pdo->prepare("UPDATE logistics_trips SET status = 'closed', updated_at = NOW() WHERE id = ?")->execute([$trip_id]);
                json_response(['success' => true, 'message' => "Trip {$trip['trip_number']} closed."]);
            }
            break;

        // ==========================================
        // 10. ZONES & RATE CARDS CONFIGURATION
        // ==========================================
        case 'save_zone':
            $zone_id = (int)($_POST['zone_id'] ?? 0);
            $name    = trim($_POST['name'] ?? '');
            $code    = strtoupper(trim($_POST['code'] ?? ''));
            $desc    = trim($_POST['description'] ?? '');

            if (empty($name) || empty($code)) {
                json_response(['success' => false, 'message' => 'Zone name and code are required.']);
            }

            if ($zone_id > 0) {
                $stmt = $pdo->prepare("UPDATE logistics_zones SET name = ?, code = ?, description = ? WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$name, $code, $desc, $zone_id, $tenant_id]);
                json_response(['success' => true, 'message' => "Zone {$name} updated successfully!", 'id' => $zone_id, 'name' => $name, 'code' => $code]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO logistics_zones (tenant_id, name, code, description) VALUES (?, ?, ?, ?)");
                $stmt->execute([$tenant_id, $name, $code, $desc]);
                $newZoneId = (int)$pdo->lastInsertId();
                json_response(['success' => true, 'message' => "Zone {$name} created successfully!", 'id' => $newZoneId, 'name' => $name, 'code' => $code]);
            }
            break;

        case 'save_customer':
            $name    = trim($_POST['name'] ?? '');
            $phone   = trim($_POST['phone'] ?? '');
            $email   = trim($_POST['email'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $city    = trim($_POST['city'] ?? '');

            if (empty($name) || empty($phone)) {
                json_response(['success' => false, 'message' => 'Customer name and phone number are required.']);
            }

            $stmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, phone, email, address, city, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$tenant_id, $name, $phone, $email, $address, $city]);
            $newCustId = (int)$pdo->lastInsertId();
            json_response([
                'success' => true,
                'message' => "Customer {$name} created successfully!",
                'id'      => $newCustId,
                'name'    => $name,
                'phone'   => $phone,
                'email'   => $email,
                'address' => $address,
                'city'    => $city
            ]);
            break;

        case 'save_rate':
            $rate_id     = (int)($_POST['rate_id'] ?? 0);
            $orig_z      = (int)($_POST['origin_zone_id'] ?? 0);
            $dest_z      = (int)($_POST['dest_zone_id'] ?? 0);
            $serv_type   = trim($_POST['service_type'] ?? 'standard');
            $base_wt     = max(0.1, (float)($_POST['base_weight_kg'] ?? 1.0));
            $base_rt     = max(0.0, (float)($_POST['base_rate'] ?? 0.0));
            $per_kg      = max(0.0, (float)($_POST['per_kg_rate'] ?? 0.0));
            $cod_pct     = max(0.0, (float)($_POST['cod_fee_percent'] ?? 2.0));
            $ins_pct     = max(0.0, (float)($_POST['insurance_percent'] ?? 1.0));
            $est_hrs     = max(1, (int)($_POST['estimated_delivery_hours'] ?? 24));

            if ($orig_z <= 0 || $dest_z <= 0) {
                json_response(['success' => false, 'message' => 'Origin and destination zones are required.']);
            }

            if ($rate_id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE logistics_rates SET
                        origin_zone_id = ?, dest_zone_id = ?, service_type = ?, base_weight_kg = ?,
                        base_rate = ?, per_kg_rate = ?, cod_fee_percent = ?, insurance_percent = ?, estimated_delivery_hours = ?
                    WHERE id = ? AND tenant_id = ?
                ");
                $stmt->execute([
                    $orig_z, $dest_z, $serv_type, $base_wt,
                    $base_rt, $per_kg, $cod_pct, $ins_pct, $est_hrs,
                    $rate_id, $tenant_id
                ]);
                json_response(['success' => true, 'message' => 'Tariff rate updated successfully!']);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO logistics_rates (
                        tenant_id, origin_zone_id, dest_zone_id, service_type, base_weight_kg,
                        base_rate, per_kg_rate, cod_fee_percent, insurance_percent, estimated_delivery_hours
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $tenant_id, $orig_z, $dest_z, $serv_type, $base_wt,
                    $base_rt, $per_kg, $cod_pct, $ins_pct, $est_hrs
                ]);
                json_response(['success' => true, 'message' => 'Tariff rate created successfully!']);
            }
            break;

        /* =========================================================================
         * ENTERPRISE LOGISTICS, MULTI-MODAL & PORT AUTHORITY HANDLERS
         * ========================================================================= */
        case 'generate_consolidation_number':
            $genType = trim($_POST['type'] ?? 'ocean_freight');
            $genCode = trim($_POST['carrier_code'] ?? '');
            $generated = generate_master_manifest_number($pdo, $tenant_id, $genType, $genCode);
            json_response([
                'success' => true,
                'message' => "Generated master manifest number: {$generated}",
                'master_manifest_no' => $generated
            ]);
            break;

        case 'save_consolidation':
            $cid = (int)($_POST['consolidation_id'] ?? 0);
            $type = trim($_POST['type'] ?? 'ocean_freight');
            $manifest_no = trim($_POST['master_manifest_no'] ?? '');
            $carrier_code = trim($_POST['carrier_code'] ?? '');
            $carrier_name = trim($_POST['carrier_name'] ?? '');
            $vessel_flight = trim($_POST['vessel_or_flight'] ?? '');
            $voyage_flight = trim($_POST['voyage_or_flight_no'] ?? '');
            $orig_code = trim($_POST['origin_port_code'] ?? '');
            $dest_code = trim($_POST['destination_port_code'] ?? '');
            $dep_date = !empty($_POST['departure_date']) ? $_POST['departure_date'] : null;
            $eta_date = !empty($_POST['eta_date']) ? $_POST['eta_date'] : null;
            $c_manifest = trim($_POST['customs_manifest_no'] ?? '');
            $c_status = trim($_POST['customs_status'] ?? 'pending');
            $status = trim($_POST['status'] ?? 'booked');
            $notes = trim($_POST['notes'] ?? '');

            // Auto-generate when the user left the number blank (the modal's
            // "Auto-generate" button simply fills the same field up front).
            if (empty($manifest_no)) {
                $manifest_no = generate_master_manifest_number($pdo, $tenant_id, $type, $carrier_code);
            }

            if (empty($carrier_name) || empty($orig_code) || empty($dest_code)) {
                json_response(['success' => false, 'message' => 'Carrier, Origin and Destination ports are required.']);
            }

            // Friendly duplicate guard (master_manifest_no is UNIQUE) instead of a raw DB error.
            $dupStmt = $pdo->prepare("SELECT id FROM logistics_consolidations WHERE master_manifest_no = ? AND id <> ? LIMIT 1");
            $dupStmt->execute([$manifest_no, $cid]);
            if ($dupStmt->fetch()) {
                json_response(['success' => false, 'message' => "Master Manifest / Waybill # {$manifest_no} is already registered. Please use the Auto-generate button for a unique number."]);
            }

            if ($cid > 0) {
                $stmt = $pdo->prepare("
                    UPDATE logistics_consolidations SET
                        master_manifest_no = ?, type = ?, carrier_code = ?, carrier_name = ?,
                        vessel_or_flight = ?, voyage_or_flight_no = ?, origin_port_code = ?, destination_port_code = ?,
                        departure_date = ?, eta_date = ?, customs_manifest_no = ?, customs_status = ?, status = ?, notes = ?
                    WHERE id = ? AND tenant_id = ?
                ");
                $stmt->execute([
                    $manifest_no, $type, $carrier_code, $carrier_name,
                    $vessel_flight, $voyage_flight, $orig_code, $dest_code,
                    $dep_date, $eta_date, $c_manifest, $c_status, $status, $notes,
                    $cid, $tenant_id
                ]);
                json_response(['success' => true, 'message' => "Master Manifest {$manifest_no} updated successfully!"]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO logistics_consolidations (
                        tenant_id, master_manifest_no, type, carrier_code, carrier_name,
                        vessel_or_flight, voyage_or_flight_no, origin_port_code, destination_port_code,
                        departure_date, eta_date, customs_manifest_no, customs_status, status, notes, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $tenant_id, $manifest_no, $type, $carrier_code, $carrier_name,
                    $vessel_flight, $voyage_flight, $orig_code, $dest_code,
                    $dep_date, $eta_date, $c_manifest, $c_status, $status, $notes,
                    $uid
                ]);
                $cid = $pdo->lastInsertId();
                json_response(['success' => true, 'message' => "Master Manifest {$manifest_no} registered successfully!", 'consolidation_id' => $cid]);
            }
            break;

        case 'assign_to_consolidation':
            $cid = (int)($_POST['consolidation_id'] ?? 0);
            $shipment_ids = $_POST['shipment_ids'] ?? [];

            if ($cid <= 0 || empty($shipment_ids) || !is_array($shipment_ids)) {
                json_response(['success' => false, 'message' => 'Please select at least one shipment to consolidate.']);
            }

            // Assign shipments
            $inClause = implode(',', array_map('intval', $shipment_ids));
            $pdo->exec("UPDATE logistics_shipments SET master_consolidation_id = {$cid} WHERE id IN ({$inClause}) AND tenant_id = {$tenant_id}");

            // Recalculate totals on master consolidation
            $totStmt = $pdo->prepare("
                SELECT
                    COUNT(*) as cnt,
                    COALESCE(SUM(piece_count), 0) as tot_pieces,
                    COALESCE(SUM(chargeable_weight_kg), 0) as tot_weight,
                    COALESCE(SUM((length_cm * width_cm * height_cm) / 1000000), 0) as tot_cbm
                FROM logistics_shipments
                WHERE master_consolidation_id = ? AND tenant_id = ?
            ");
            $totStmt->execute([$cid, $tenant_id]);
            $tot = $totStmt->fetch(PDO::FETCH_ASSOC);

            $updStmt = $pdo->prepare("
                UPDATE logistics_consolidations SET
                    total_pieces = ?, total_weight_kg = ?, total_volume_cbm = ?
                WHERE id = ? AND tenant_id = ?
            ");
            $updStmt->execute([
                $tot['tot_pieces'] ?? $tot['cnt'] ?? 0,
                $tot['tot_weight'] ?? 0,
                $tot['tot_cbm'] ?? 0,
                $cid,
                $tenant_id
            ]);

            json_response([
                'success' => true,
                'message' => count($shipment_ids) . " house waybill(s) bundled under Master Consolidation!",
                'totals'  => $tot
            ]);
            break;

        case 'deconsolidate_master':
            $cid = (int)($_POST['consolidation_id'] ?? 0);
            if ($cid <= 0) {
                json_response(['success' => false, 'message' => 'Invalid Master Consolidation ID.']);
            }

            // Mark master as deconsolidated
            $pdo->prepare("UPDATE logistics_consolidations SET status = 'deconsolidated', ata_date = NOW() WHERE id = ? AND tenant_id = ?")->execute([$cid, $tenant_id]);

            // Release shipments to arrived / customs_cleared
            $pdo->prepare("UPDATE logistics_shipments SET current_status = 'arrived', current_location = 'Destination Hub / Sorting Cross-Dock' WHERE master_consolidation_id = ? AND tenant_id = ?")->execute([$cid, $tenant_id]);

            json_response(['success' => true, 'message' => 'Master Manifest broken down and all house consignments released to sorting cross-dock!']);
            break;

        case 'save_container':
            $cnt_id = (int)($_POST['container_id'] ?? 0);
            $cnt_no = strtoupper(trim($_POST['container_no'] ?? ''));
            $iso_type = trim($_POST['iso_type'] ?? '40HC');
            $line = trim($_POST['shipping_line'] ?? '');
            $cons_id = !empty($_POST['consolidation_id']) ? (int)$_POST['consolidation_id'] : null;
            $seal1 = trim($_POST['seal_no_1'] ?? '');
            $seal2 = trim($_POST['seal_no_2'] ?? '');
            $tare = (float)($_POST['tare_weight_kg'] ?? 3800.0);
            $payload = (float)($_POST['payload_capacity_kg'] ?? 28000.0);
            $vgm = !empty($_POST['vgm_weight_kg']) ? (float)$_POST['vgm_weight_kg'] : null;
            $vgm_ver = trim($_POST['vgm_verifier'] ?? '');
            $terminal = trim($_POST['terminal_name'] ?? 'Kilindini Container Terminal 2');
            $block = trim($_POST['yard_block'] ?? 'B1');
            $bay = trim($_POST['yard_bay'] ?? '01');
            $row = trim($_POST['yard_row'] ?? '01');
            $tier = trim($_POST['yard_tier'] ?? '01');
            $status = trim($_POST['status'] ?? 'yard_stowed');
            $free_days = (int)($_POST['free_days'] ?? 7);
            $dem_rate = (float)($_POST['demurrage_daily_rate'] ?? 45.0);
            $is_reefer = !empty($_POST['is_reefer']) ? 1 : 0;
            $r_set = !empty($_POST['reefer_temp_setpoint']) ? (float)$_POST['reefer_temp_setpoint'] : null;
            $r_cur = !empty($_POST['reefer_temp_current']) ? (float)$_POST['reefer_temp_current'] : null;
            $r_status = trim($_POST['reefer_status'] ?? 'off');

            if (empty($cnt_no) || empty($line)) {
                json_response(['success' => false, 'message' => 'Container number and shipping line are required.']);
            }

            if ($cnt_id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE logistics_containers SET
                        container_no = ?, iso_type = ?, shipping_line = ?, consolidation_id = ?,
                        seal_no_1 = ?, seal_no_2 = ?, tare_weight_kg = ?, payload_capacity_kg = ?,
                        vgm_weight_kg = ?, vgm_verifier = ?, terminal_name = ?,
                        yard_block = ?, yard_bay = ?, yard_row = ?, yard_tier = ?,
                        free_days = ?, demurrage_daily_rate = ?, is_reefer = ?,
                        reefer_temp_setpoint = ?, reefer_temp_current = ?, reefer_status = ?, status = ?
                    WHERE id = ? AND tenant_id = ?
                ");
                $stmt->execute([
                    $cnt_no, $iso_type, $line, $cons_id,
                    $seal1, $seal2, $tare, $payload,
                    $vgm, $vgm_ver, $terminal,
                    $block, $bay, $row, $tier,
                    $free_days, $dem_rate, $is_reefer,
                    $r_set, $r_cur, $r_status, $status,
                    $cnt_id, $tenant_id
                ]);
                json_response(['success' => true, 'message' => "Container {$cnt_no} updated in Yard slot {$block}-{$bay}-{$row}-{$tier}!"]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO logistics_containers (
                        tenant_id, container_no, iso_type, shipping_line, consolidation_id,
                        seal_no_1, seal_no_2, tare_weight_kg, payload_capacity_kg,
                        vgm_weight_kg, vgm_verifier, terminal_name,
                        yard_block, yard_bay, yard_row, yard_tier,
                        free_days, demurrage_daily_rate, is_reefer,
                        reefer_temp_setpoint, reefer_temp_current, reefer_status, status,
                        gate_in_date, demurrage_start_date
                    ) VALUES (
                        ?, ?, ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, ?, ?,
                        ?, ?, ?, ?,
                        NOW(), DATE_ADD(NOW(), INTERVAL ? DAY)
                    )
                ");
                $stmt->execute([
                    $tenant_id, $cnt_no, $iso_type, $line, $cons_id,
                    $seal1, $seal2, $tare, $payload,
                    $vgm, $vgm_ver, $terminal,
                    $block, $bay, $row, $tier,
                    $free_days, $dem_rate, $is_reefer,
                    $r_set, $r_cur, $r_status, $status,
                    $free_days
                ]);
                json_response(['success' => true, 'message' => "Container {$cnt_no} gated into slot {$block}-{$bay}-{$row}-{$tier}!"]);
            }
            break;

        case 'calculate_customs_duty':
            $hs_code = trim($_POST['hs_code'] ?? '');
            $cif_value = max(0.0, (float)($_POST['cif_value'] ?? 0.0));

            $hsStmt = $pdo->prepare("SELECT * FROM logistics_hs_codes WHERE hs_code = ? LIMIT 1");
            $hsStmt->execute([$hs_code]);
            $hs = $hsStmt->fetch(PDO::FETCH_ASSOC);

            if (!$hs) {
                json_response(['success' => false, 'message' => 'HS Code not found in tariff directory.']);
            }

            $duty_rate   = (float)$hs['duty_rate_percent'];
            $vat_rate    = (float)$hs['vat_rate_percent'];
            $excise_rate = (float)$hs['excise_rate_percent'];
            $idf_rate    = (float)$hs['idf_fee_percent'];
            $rdl_rate    = (float)$hs['rdl_fee_percent'];

            $import_duty = round(($cif_value * $duty_rate) / 100, 2);
            $idf_amount  = round(($cif_value * $idf_rate) / 100, 2);
            $rdl_amount  = round(($cif_value * $rdl_rate) / 100, 2);
            $excise_base = $cif_value + $import_duty;
            $excise_tax  = round(($excise_base * $excise_rate) / 100, 2);
            $vat_base    = $cif_value + $import_duty + $excise_tax;
            $vat_amount  = round(($vat_base * $vat_rate) / 100, 2);

            $total_taxes = $import_duty + $idf_amount + $rdl_amount + $excise_tax + $vat_amount;

            json_response([
                'success' => true,
                'data' => [
                    'hs_code'       => $hs['hs_code'],
                    'description'   => $hs['description'],
                    'cif_value'     => $cif_value,
                    'import_duty'   => $import_duty,
                    'duty_rate'     => $duty_rate,
                    'idf_amount'    => $idf_amount,
                    'rdl_amount'    => $rdl_amount,
                    'excise_tax'    => $excise_tax,
                    'vat_amount'    => $vat_amount,
                    'vat_rate'      => $vat_rate,
                    'total_payable' => $total_taxes,
                    'is_prohibited' => (bool)$hs['is_prohibited'],
                    'requires_permit' => (bool)$hs['requires_permit'],
                    'permit_agency' => $hs['permit_issuing_agency'] ?? ''
                ]
            ]);
            break;

        case 'search_hs_codes':
            $q = trim($_GET['q'] ?? $_POST['q'] ?? '');
            if (strlen($q) < 2) {
                json_response(['success' => true, 'items' => []]);
            }
            $stmt = $pdo->prepare("SELECT hs_code, description, duty_rate_percent, vat_rate_percent, category FROM logistics_hs_codes WHERE hs_code LIKE ? OR description LIKE ? OR category LIKE ? LIMIT 15");
            $like = "%{$q}%";
            $stmt->execute([$like, $like, $like]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            json_response(['success' => true, 'items' => $items]);
            break;

        default:
            json_response(['success' => false, 'message' => 'Unknown action: ' . htmlspecialchars($action)]);
            break;
    }
} catch (Exception $e) {
    json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
