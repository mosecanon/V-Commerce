<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'] ?? 1;

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quotation ID required']);
    exit;
}

$quotation_id = $_GET['id'];

try {
    // Get tenant/company information
    $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
    $stmt->execute([$tenant_id]);
    $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tenant) {
        throw new Exception('Tenant information not found');
    }

    // Get quotation with customer details
    $stmt = $pdo->prepare("
        SELECT 
            q.*,
            c.customer_type,
            c.first_name,
            c.last_name,
            c.business_name,
            c.email as customer_email,
            c.phone as customer_phone,
            c.address_line1,
            c.address_line2,
            c.city,
            c.county,
            c.country,
            c.postal_code,
            c.tax_pin,
            c.id_number
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id
        WHERE q.id = ? AND q.tenant_id = ?
    ");
    
    $stmt->execute([$quotation_id, $tenant_id]);
    $quotation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quotation) {
        throw new Exception('Quotation not found');
    }

    // Get quotation items
    $stmt = $pdo->prepare("
        SELECT * FROM quotation_items 
        WHERE quotation_id = ? 
        ORDER BY sort_order, id
    ");
    $stmt->execute([$quotation_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Prepare response data
    $response = [
        'success' => true,
        'quotation' => $quotation,
        'items' => $items,
        'tenant' => [
            'name' => $tenant['name'] ?? 'Your Company',
            'logo_url' => $tenant['logo_url'] ?? null,
            'address' => $tenant['address'] ?? '',
            'city' => $tenant['city'] ?? '',
            'state' => $tenant['state'] ?? '',
            'postal_code' => $tenant['postal_code'] ?? '',
            'country' => $tenant['country'] ?? '',
            'email' => $tenant['email'] ?? '',
            'phone' => $tenant['phone'] ?? '',
            'website' => $tenant['website'] ?? '',
            'signature_url' => $tenant['signature_url'] ?? null
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}
?>