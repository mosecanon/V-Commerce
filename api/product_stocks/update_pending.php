<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/cache.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id   = $_SESSION['uid'];

// --- Collect & Validate Input ---
$id                = (int)($_POST['id'] ?? 0);
$product_id        = (int)($_POST['product_id'] ?? 0);
$location_id       = (int)($_POST['location_id'] ?? 0);
$quantity          = (float)($_POST['quantity'] ?? 0);
$movement_type     = trim($_POST['movement_type'] ?? '');
$cost_per_unit     = isset($_POST['cost_per_unit']) && $_POST['cost_per_unit'] !== '' 
                     ? (float)$_POST['cost_per_unit'] : null;
$selling_price     = isset($_POST['selling_price']) && $_POST['selling_price'] !== '' 
                     ? (float)$_POST['selling_price'] : null;
$reference         = trim($_POST['reference'] ?? '');
$notes             = trim($_POST['notes'] ?? '');
$idempotency_key   = trim($_POST['idempotency_key'] ?? '');
$client_request_id = trim($_POST['client_request_id'] ?? '');

if ($id <= 0 || $product_id <= 0 || $location_id <= 0 || $quantity <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid fields.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 🧩 Step 1: Check if this idempotency key already processed
    if ($idempotency_key !== '') {
        $checkKey = $pdo->prepare("
            SELECT id FROM pending_stock_movements 
            WHERE tenant_id = :tid AND idempotency_key = :ikey
        ");
        $checkKey->execute(['tid' => $tenant_id, 'ikey' => $idempotency_key]);
        $existing = $checkKey->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Idempotent replay — safe to return success
            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Duplicate request ignored (idempotent).']);
            exit;
        }
    }

    // 🧱 Step 2: Lock and check record
    $check = $pdo->prepare("
        SELECT id, status 
        FROM pending_stock_movements 
        WHERE id = :id AND tenant_id = :tid FOR UPDATE
    ");
    $check->execute(['id' => $id, 'tid' => $tenant_id]);
    $row = $check->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new Exception('Record not found.');
    }

    if ($row['status'] === 'approved' || $row['status'] !== 'pending') {
        throw new Exception('Approved stock adjustments cannot be edited.');
    }

    // 🧮 Step 3: Compute stock preview
    $stockStmt = $pdo->prepare("
        SELECT current_stock 
        FROM product_stocks 
        WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid
        LIMIT 1
    ");
    $stockStmt->execute(['tid' => $tenant_id, 'pid' => $product_id, 'lid' => $location_id]);
    $current_stock = (float)($stockStmt->fetchColumn() ?? 0);

    switch (strtolower($movement_type)) {
        case 'sale':
        case 'transfer_out':
        case 'remove':
        case 'out':
        case 'issue':
            $new_stock = $current_stock - $quantity;
            break;
        default:
            $new_stock = $current_stock + $quantity;
            break;
    }

    // 🧮 Step 4: Apply update
    $update = $pdo->prepare("
        UPDATE pending_stock_movements
        SET 
            product_id       = :pid,
            location_id      = :lid,
            qty              = :qty,
            previous_stock   = :prev,
            new_stock        = :new,
            movement_type    = :mt,
            cost_per_unit    = :cpu,
            selling_price    = :sp,
            reference        = :ref,
            notes            = :notes,
            idempotency_key  = :ikey,
            client_request_id= :crid,
            updated_by       = :uid,
            updated_at       = NOW(),
            sync_status      = 'pending'
        WHERE id = :id AND tenant_id = :tid
    ");

    $update->execute([
        'pid'  => $product_id,
        'lid'  => $location_id,
        'qty'  => $quantity,
        'prev' => $current_stock,
        'new'  => $new_stock,
        'mt'   => $movement_type,
        'cpu'  => $cost_per_unit,
        'sp'   => $selling_price,
        'ref'  => $reference,
        'notes'=> $notes,
        'ikey' => $idempotency_key ?: null,
        'crid' => $client_request_id ?: null,
        'uid'  => $user_id,
        'id'   => $id,
        'tid'  => $tenant_id
    ]);

    if (function_exists('cache_bump')) {
        cache_bump('pending_stocks', $tenant_id);
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Pending stock updated successfully.',
        'idempotency_key' => $idempotency_key
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
