<?php
require '../inc/dbconn.php';
$tenantId = $_SESSION['tenant_id'];

$response = [
  'categories' => [],
  'brands' => [],
  'users' => []
];

// categories
$stmt = $pdo->prepare("SELECT id, name FROM categories WHERE tenant_id=? ORDER BY name");
$stmt->execute([$tenantId]);
$response['categories'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// brands
$stmt = $pdo->prepare("SELECT id, name FROM brands WHERE tenant_id=? ORDER BY name");
$stmt->execute([$tenantId]);
$response['brands'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// users
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE tenant_id=? ORDER BY name");
$stmt->execute([$tenantId]);
$response['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($response);
