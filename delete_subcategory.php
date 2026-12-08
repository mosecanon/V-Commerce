<?php
require 'inc/dbconn.php';
require_once __DIR__ . '/inc/cache.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? null;
$user_id   = $_SESSION['uid']       ?? null;

if (!$tenant_id || !$user_id) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$id       = (int)($_POST['id'] ?? 0);
$password = $_POST['password'] ?? '';

if (!$id || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Subcategory ID and password are required']);
    exit;
}

try {
    // Verify the subcategory belongs to this tenant
    $stmt = $pdo->prepare("SELECT id, name FROM subcategories WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);
    $sub = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sub) {
        echo json_encode(['success' => false, 'message' => 'Subcategory not found']);
        exit;
    }

    // Verify user password
    $u = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
    $u->execute([$user_id, $tenant_id]);
    $user = $u->fetch(PDO::FETCH_ASSOC);
    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Incorrect password']);
        exit;
    }

    // Block if products still reference this subcategory
    $inUse = $pdo->prepare("SELECT COUNT(*) FROM products WHERE subcategory_id = ? AND tenant_id = ?");
    $inUse->execute([$id, $tenant_id]);
    if ((int)$inUse->fetchColumn() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete: products are still assigned to this subcategory.'
        ]);
        exit;
    }

    $pdo->prepare("DELETE FROM subcategories WHERE id = ? AND tenant_id = ?")
        ->execute([$id, $tenant_id]);

    cache_bump('subcategories', (int)$tenant_id);

    echo json_encode([
        'success' => true,
        'message' => 'Subcategory "' . $sub['name'] . '" deleted successfully'
    ]);

} catch (PDOException $e) {
    error_log("delete_subcategory error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}