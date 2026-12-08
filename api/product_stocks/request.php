<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id   = $_SESSION['uid'];

$product_id    = (int)($_POST['product_id'] ?? 0);
$location_id   = (int)($_POST['location_id'] ?? 0);
$quantity      = (float)($_POST['quantity'] ?? 0);
$movement_type = $_POST['movement_type'] ?? 'adjustment';
$cost_per_unit = isset($_POST['cost_per_unit']) && $_POST['cost_per_unit'] !== '' 
                 ? (float)$_POST['cost_per_unit'] : null;
$selling_price = isset($_POST['selling_price']) && $_POST['selling_price'] !== '' 
                 ? (float)$_POST['selling_price'] : null;
$reference     = trim($_POST['reference'] ?? '');
$notes         = $_POST['notes'] ?? null;
$request_id    = trim($_POST['request_id'] ?? '');
$offline_sync  = isset($_POST['offline_sync']) ? (bool)$_POST['offline_sync'] : false;

// ✅ Validation
if ($product_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing product_id']);
    exit;
}
if ($location_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please select a branch/location']);
    exit;
}
if ($quantity <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Quantity must be > 0']);
    exit;
}

// Validate location belongs to this tenant
$checkLoc = $pdo->prepare("SELECT id FROM locations WHERE id = ? AND tenant_id = ? AND status = 1 LIMIT 1");
$checkLoc->execute([$location_id, $tenant_id]);
if (!$checkLoc->fetchColumn()) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid branch/location for this tenant']);
    exit;
}

if (empty($request_id)) {
    $request_id = uniqid("req_", true);
}

// 🔍 Idempotency check
$check = $pdo->prepare("
    SELECT id, status, previous_stock, new_stock 
    FROM pending_stock_movements
    WHERE tenant_id = :tid AND request_id = :rid
    LIMIT 1
");
$check->execute(['tid' => $tenant_id, 'rid' => $request_id]);
$existing = $check->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    echo json_encode([
        'status'  => $existing['status'],
        'message' => 'Duplicate request ignored (idempotent)',
        'previous_stock' => $existing['previous_stock'],
        'new_stock' => $existing['new_stock'],
        'request_id' => $request_id
    ]);
    exit;
}

// 🔢 Get current stock
$stmt = $pdo->prepare("
    SELECT current_stock 
    FROM product_stocks 
    WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid
    LIMIT 1
");
$stmt->execute(['tid' => $tenant_id, 'pid' => $product_id, 'lid' => $location_id]);
$current_stock = (float)($stmt->fetchColumn() ?? 0);

// 🧮 Compute new stock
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

// 📝 Insert into pending movements
$stmt = $pdo->prepare("
    INSERT INTO pending_stock_movements
      (tenant_id, product_id, location_id, movement_type, qty, cost_per_unit, 
       selling_price, notes, reference, requested_by, previous_stock, new_stock, 
       request_id, synced_at)
    VALUES
      (:tid, :pid, :lid, :mt, :qty, :cost, :sp, :notes, :ref, :uid, :prev, :new, 
       :rid, :synced)
");
$stmt->execute([
    'tid'   => $tenant_id,
    'pid'   => $product_id,
    'lid'   => $location_id,
    'mt'    => $movement_type,
    'qty'   => $quantity,
    'cost'  => $cost_per_unit,
    'sp'    => $selling_price,   
    'notes' => $notes,
    'ref'   => $reference ?: null,
    'uid'   => $user_id,
    'prev'  => $current_stock,
    'new'   => $new_stock,
    'rid'   => $request_id,
    'synced'=> $offline_sync ? date('Y-m-d H:i:s') : null
]);

$pending_id = (int)$pdo->lastInsertId();

cache_bump('pending_stocks', $tenant_id);

echo json_encode([
    'status'  => 'pending',
    'message' => 'Stock update submitted for approval',
    'pending_id' => $pending_id,
    'previous_stock' => $current_stock,
    'new_stock' => $new_stock,
    'request_id' => $request_id
]);