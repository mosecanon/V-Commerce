<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

$response = ['success' => false, 'message' => '', 'supplier' => []];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_SESSION['tenant_id']) || empty($_SESSION['tenant_id'])) {
        throw new Exception('User not authenticated');
    }

    $tenant_id = $_SESSION['tenant_id'];
    $supplier_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $action = $_POST['action'] ?? '';

    if ($action !== 'get_supplier') {
        throw new Exception('Invalid action');
    }

    if ($supplier_id <= 0) {
        throw new Exception('Invalid supplier ID');
    }

    // Get supplier data
    $sql = "SELECT 
                id,
                name,
                email,
                phone,
                address,
                created_at
            FROM suppliers 
            WHERE id = ? AND tenant_id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$supplier_id, $tenant_id]);
    $supplier = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$supplier) {
        throw new Exception('Supplier not found');
    }

    // Add the fields that don't exist in the table but are expected by frontend
    $supplier['code'] = 'SU' . str_pad($supplier['id'], 4, '0', STR_PAD_LEFT);
    $supplier['country'] = 'Kenya'; // Default value
    $supplier['city'] = 'Nairobi'; // Default value
    $supplier['status'] = 1; // Default active status

    $response['success'] = true;
    $response['supplier'] = $supplier;

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $response['message'] = 'A database error occurred';
}

echo json_encode($response);
?>