<?php
require_once '../inc/dbconn.php';
header('Content-Type: application/json');

$search = trim($_GET['sku'] ?? ''); // Can be SKU or barcode
$tenant_id = $_SESSION['tenant_id'] ?? null;

if (!$search || !$tenant_id) {
  echo json_encode(['status' => 'error', 'message' => 'Missing SKU/Barcode or tenant ID.']);
  exit;
}

try {
  $query = "
    SELECT 
      id, name, sku, barcode, price, quantity 
    FROM products 
    WHERE tenant_id = ? 
      AND (sku = ? OR barcode = ?)
    LIMIT 1
  ";

  $stmt = $pdo->prepare($query);
  $stmt->execute([$tenant_id, $search, $search]);
  $product = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($product) {
    echo json_encode([
      'status' => 'success',
      'product' => [
        'id' => $product['id'],
        'name' => $product['name'],
        'sku' => $product['sku'],
        'barcode' => $product['barcode'],
        'price' => number_format($product['price'], 2),
        'quantity' => $product['quantity']
      ]
    ]);
  } else {
    echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
  }

} catch (Exception $e) {
  echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
