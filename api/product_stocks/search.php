<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($tenant_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized tenant']);
    exit;
}

if (strlen($q) < 2) {
    echo json_encode(['success' => false, 'message' => 'Query too short']);
    exit;
}

try {
    // SQL with optional category and brand join
    $sql = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.unit,
            p.price,
            p.cost,
            p.category_id,
            p.brand_id,
            p.images,
            c.name AS category_name,
            b.name AS brand_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE p.tenant_id = ?
          AND (
                p.name LIKE ?
             OR p.sku LIKE ?
             OR p.description LIKE ?
          )
        ORDER BY p.name ASC
        LIMIT 20
    ";

    $like = "%$q%";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tenant_id, $like, $like, $like]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format results
    $formatted = array_map(function($p) {
        // Pick first image from comma-separated list
        $firstImg = 'placeholder.webp';
        if (!empty($p['images'])) {
            $imgs = explode(',', $p['images']);
            $firstImg = trim($imgs[0]);
        }

        return [
            'id' => (int)$p['id'],
            'sku' => $p['sku'],
            'name' => $p['name'],
            'unit' => $p['unit'] ?? 'pcs',
            'price' => (float)$p['price'],
            'cost' => (float)$p['cost'],
            'category' => $p['category_name'] ?? null,
            'brand' => $p['brand_name'] ?? null,
            'image' => $firstImg
        ];
    }, $products);

    echo json_encode([
        'success' => true,
        'count' => count($formatted),
        'data' => $formatted
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
