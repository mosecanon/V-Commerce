<?php
// ======================================================================
// V-COMMERCE CLOUD BACKUP RECEIVER
// Deployed on the Cloud server to accept offline POS backups & syncs
// ======================================================================
require_once __DIR__ . '/../../inc/dbconn.php';
header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!$body || empty($body['tenant_id']) || empty($body['batch'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid or empty sync batch payload']);
    exit;
}

$tenantId = (int)$body['tenant_id'];
$deviceId = trim($body['device_id'] ?? 'UNKNOWN');
$syncKey  = trim($body['sync_key'] ?? '');
$batch    = $body['batch'];

// Verify tenant exists
$tStmt = $pdo->prepare("SELECT id FROM tenants WHERE id = ? LIMIT 1");
$tStmt->execute([$tenantId]);
if (!$tStmt->fetchColumn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid tenant ID']);
    exit;
}

// Enforce sync authentication key verification
$kStmt = $pdo->prepare("SELECT setting_value FROM sync_settings WHERE tenant_id = ? AND setting_key = 'cloud_sync_key' LIMIT 1");
$kStmt->execute([$tenantId]);
$configuredKey = $kStmt->fetchColumn();

if (!empty($configuredKey)) {
    if (empty($syncKey) || !hash_equals((string)$configuredKey, (string)$syncKey)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized: Invalid cloud sync authorization key']);
        exit;
    }
}

$processedRefs = [];
$errors = [];

foreach ($batch as $item) {
    $actionType = $item['action_type'] ?? '';
    $recordRef  = $item['record_ref'] ?? '';
    $data       = $item['data'] ?? [];

    if ($actionType === 'order_sale' && !empty($recordRef)) {
        try {
            $pdo->beginTransaction();

            $order = $data['order'] ?? [];
            $items = $data['items'] ?? [];
            $pays  = $data['payments'] ?? [];

            // 1. Idempotency Check: does order_no already exist in cloud DB?
            $chk = $pdo->prepare("SELECT id FROM orders WHERE order_no = ? AND tenant_id = ? LIMIT 1");
            $chk->execute([$recordRef, $tenantId]);
            $existingId = $chk->fetchColumn();

            if ($existingId) {
                // Already backed up previously
                $processedRefs[] = $recordRef;
                $pdo->commit();
                continue;
            }

            // 2. Insert Order Header
            $insOrder = $pdo->prepare("
                INSERT INTO orders (
                    tenant_id, user_id, location_id, customer_id, order_no,
                    subtotal, tax, discount, total, payment_method,
                    status, notes, paid_at, created_by, created_at, updated_at
                ) VALUES (
                    :tid, :uid, :lid, :cid, :ord,
                    :sub, :tax, :disc, :tot, :pm,
                    :status, :notes, :paid, :cb, :ca, NOW()
                )
            ");
            $insOrder->execute([
                'tid'    => $tenantId,
                'uid'    => $order['user_id'] ?? ($order['created_by'] ?? 1),
                'lid'    => $order['location_id'] ?? null,
                'cid'    => $order['customer_id'] ?? null,
                'ord'    => $recordRef,
                'sub'    => (float)($order['subtotal'] ?? 0),
                'tax'    => (float)($order['tax'] ?? 0),
                'disc'   => (float)($order['discount'] ?? 0),
                'tot'    => (float)($order['total'] ?? 0),
                'pm'     => $order['payment_method'] ?? 'cash',
                'status' => $order['status'] ?? 'completed',
                'notes'  => ($order['notes'] ?? '') . " [Synced from {$deviceId}]",
                'paid'   => $order['paid_at'] ?? ($order['created_at'] ?? date('Y-m-d H:i:s')),
                'cb'     => $order['created_by'] ?? 1,
                'ca'     => $order['created_at'] ?? date('Y-m-d H:i:s')
            ]);
            $cloudOrderId = (int)$pdo->lastInsertId();

            // 3. Insert Order Items
            if (!empty($items)) {
                $insItem = $pdo->prepare("
                    INSERT INTO order_items (
                        order_id, product_id, quantity, price, total, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?)
                ");
                foreach ($items as $line) {
                    $insItem->execute([
                        $cloudOrderId,
                        $line['product_id'],
                        $line['quantity'],
                        $line['price'],
                        $line['total'] ?? ($line['quantity'] * $line['price']),
                        $line['created_at'] ?? date('Y-m-d H:i:s')
                    ]);
                }
            }

            // 4. Insert Payments
            if (!empty($pays)) {
                $insPay = $pdo->prepare("
                    INSERT INTO payments (
                        tenant_id, order_no, amount, cash_received, change_due,
                        method, reference, payment_status, status, created_at, paid_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($pays as $p) {
                    $insPay->execute([
                        $tenantId,
                        $recordRef,
                        $p['amount'] ?? 0,
                        $p['cash_received'] ?? null,
                        $p['change_due'] ?? null,
                        $p['method'] ?? 'cash',
                        $p['reference'] ?? ('SYNC-' . $recordRef),
                        $p['payment_status'] ?? 'completed',
                        $p['status'] ?? 'completed',
                        $p['created_at'] ?? date('Y-m-d H:i:s'),
                        $p['paid_at'] ?? date('Y-m-d H:i:s')
                    ]);
                }
            }

            // 5. Update Cloud Stock: deduct sold items on cloud
            foreach ($items as $line) {
                $pid = (int)($line['product_id'] ?? 0);
                $qty = (float)($line['quantity'] ?? 0);
                $lid = (int)($order['location_id'] ?? 1);

                if ($pid > 0 && $qty > 0) {
                    $pdo->prepare("
                        UPDATE product_stocks
                        SET stock_out = stock_out + :qty,
                            last_updated = NOW(),
                            updated_at = NOW()
                        WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid
                    ")->execute(['qty' => $qty, 'tid' => $tenantId, 'pid' => $pid, 'lid' => $lid]);
                }
            }

            $pdo->commit();
            $processedRefs[] = $recordRef;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Error processing {$recordRef}: " . $e->getMessage();
        }
    } elseif ($actionType === 'stock_movement' && !empty($recordRef)) {
        try {
            $pdo->beginTransaction();
            $mov = $data['movement'] ?? [];

            // Idempotency: check if already received
            $chk = $pdo->prepare("SELECT id FROM stock_movements WHERE notes LIKE :noteRef AND tenant_id = :tid LIMIT 1");
            $chk->execute(['noteRef' => "%[Ref: {$recordRef}]%", 'tid' => $tenantId]);
            if ($chk->fetchColumn()) {
                $processedRefs[] = $recordRef;
                $pdo->commit();
                continue;
            }

            $pid = (int)($mov['product_id'] ?? 0);
            $lid = (int)($mov['location_id'] ?? 1);
            $qty = (float)($mov['qty'] ?? 0);
            $mType = strtolower($mov['movement_type'] ?? 'adjustment');

            $inbound = in_array($mType, ['opening','purchase','transfer_in','return','add','in','receive']);

            if ($inbound) {
                $pdo->prepare("
                    UPDATE product_stocks 
                    SET stock_in = stock_in + :qty, last_updated = NOW(), updated_at = NOW()
                    WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid
                ")->execute(['qty' => $qty, 'tid' => $tenantId, 'pid' => $pid, 'lid' => $lid]);
            } else {
                $pdo->prepare("
                    UPDATE product_stocks 
                    SET stock_out = stock_out + :qty, last_updated = NOW(), updated_at = NOW()
                    WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid
                ")->execute(['qty' => $qty, 'tid' => $tenantId, 'pid' => $pid, 'lid' => $lid]);
            }

            // Insert into cloud stock_movements ledger
            $insMov = $pdo->prepare("
                INSERT INTO stock_movements (
                    tenant_id, product_id, location_id, movement_type, qty,
                    previous_stock, new_stock, cost_per_unit, reference_type, reference_id,
                    notes, created_by, created_at
                ) VALUES (
                    :tid, :pid, :lid, :mt, :qty,
                    :prev, :new, :cost, 'offline_sync', :refid,
                    :notes, :cb, :ca
                )
            ");
            $insMov->execute([
                'tid'   => $tenantId,
                'pid'   => $pid,
                'lid'   => $lid,
                'mt'    => $mov['movement_type'] ?? 'adjustment',
                'qty'   => $qty,
                'prev'  => (float)($mov['previous_stock'] ?? 0),
                'new'   => (float)($mov['new_stock'] ?? 0),
                'cost'  => (float)($mov['cost_per_unit'] ?? 0),
                'refid' => (int)($mov['reference_id'] ?? 0),
                'notes' => ($mov['notes'] ?? '') . " [Ref: {$recordRef}] [Synced from {$deviceId}]",
                'cb'    => (int)($mov['created_by'] ?? 1),
                'ca'    => $mov['created_at'] ?? date('Y-m-d H:i:s')
            ]);

            $pdo->commit();
            $processedRefs[] = $recordRef;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Error processing stock movement {$recordRef}: " . $e->getMessage();
        }
    }
}

echo json_encode([
    'success'        => true,
    'processed_refs' => $processedRefs,
    'count'          => count($processedRefs),
    'errors'         => $errors
]);
