<?php
require_once '../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_POST['tenant_id'] ?? null;
$order_no = trim($_POST['order_no'] ?? '');
$product_code = trim($_POST['product_code'] ?? '');
$product_name = trim($_POST['product_name'] ?? '');
$return_qty = (int)($_POST['return_qty'] ?? 1);
$return_condition = trim($_POST['return_condition'] ?? '');
$return_reason = trim($_POST['return_reason'] ?? '');
$processed_by = $_POST['processed_by'] ?? ($_SESSION['uid'] ?? null);
$location_id = $_SESSION['location_id'] ?? 1; // default to 1 if not set

if (!$tenant_id || !$product_code) {
  echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
  exit;
}

try {
  // 🔹 Validate product existence
  $productCheck = $pdo->prepare("
    SELECT id, name 
    FROM products 
    WHERE (sku = ? OR barcode = ?) 
      AND tenant_id = ? 
    LIMIT 1
  ");
  $productCheck->execute([$product_code, $product_code, $tenant_id]);
  $product = $productCheck->fetch(PDO::FETCH_ASSOC);

  if (!$product) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid product code or barcode. Product not found.']);
    exit;
  }

  // Auto-fill product name if not provided
  if (empty($product_name)) {
    $product_name = $product['name'];
  }

  // 🔹 Fetch product price from product_stocks
  $priceStmt = $pdo->prepare("
    SELECT price 
    FROM product_stocks 
    WHERE tenant_id = ? AND product_id = ? AND location_id = ? 
    LIMIT 1
  ");
  $priceStmt->execute([$tenant_id, $product['id'], $location_id]);
  $stock = $priceStmt->fetch(PDO::FETCH_ASSOC);

  $price = $stock['price'] ?? 0;
  $total = $price * $return_qty;

  // 🔹 Case 1: Order number provided → verify it
  if (!empty($order_no)) {
    $check = $pdo->prepare("SELECT id FROM orders WHERE order_no = ? AND tenant_id = ? LIMIT 1");
    $check->execute([$order_no, $tenant_id]);
    $order = $check->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
      echo json_encode(['status' => 'error', 'message' => 'Invalid order number or unauthorized access.']);
      exit;
    }
  } 
  // 🔹 Case 2: No order number → must include reason
  else {
    if (strlen($return_reason) < 10) {
      echo json_encode(['status' => 'error', 'message' => 'Please provide a clear reason if receipt is lost.']);
      exit;
    }
    $order_no = 'NO-RECEIPT-' . strtoupper(uniqid());
  }

  // 🔹 Insert record
  $stmt = $pdo->prepare("
    INSERT INTO returns (
      tenant_id, location_id, return_no, order_no, product_id, product_code, product_name,
      return_qty, return_condition, return_reason, refund_status, status, created_by, unit_price, total
    )
    VALUES (?, ?, CONCAT('RET', UNIX_TIMESTAMP()), ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', ?, ?, ?)
  ");
  $stmt->execute([
    $tenant_id, $location_id, $order_no, $product['id'], $product_code, $product_name,
    $return_qty, $return_condition, $return_reason, $processed_by, $price, $total
  ]);

  echo json_encode(['status' => 'success', 'message' => 'Return recorded successfully and pending approval.']);

} catch (Exception $e) {
  echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
