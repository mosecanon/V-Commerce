<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

try {
    $stmt = $pdo->prepare("
        SELECT 
            w.id,
            w.branch_id,
            b.name AS branch_name,
            w.name AS warehouse_name,
            w.phone,
            w.created_at,
            w.status,
            u.name AS contact_name,
            u.id AS contact_id,
            COUNT(DISTINCT pi.product_id) AS total_products,
            COALESCE(SUM(pi.quantity), 0) AS total_stock,
            COALESCE(SUM(pi.max_stock), 0) AS total_qty
        FROM warehouses w
        LEFT JOIN branches b ON b.id = w.branch_id
        LEFT JOIN users u ON u.id = w.contact_person
        LEFT JOIN product_inventory pi ON pi.warehouse_id = w.id
        WHERE w.tenant_id = ? 
        GROUP BY 
            w.id, w.branch_id, b.name, w.name, w.phone, w.created_at, w.status, u.name, u.id
        ORDER BY w.created_at DESC
    ");
    $stmt->execute([$tenant_id]);

    $warehouses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $warehouses
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
