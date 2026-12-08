<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Please log in to view invoices']);
    exit;
}
$tenant_id = (int)$_SESSION['tenant_id'];

if (isset($_GET['id'])) {
    $invoice_id = $_GET['id'];
    
    try {
        // Get invoice with customer details
        $stmt = $pdo->prepare("
            SELECT 
                i.*,
                c.customer_type,
                c.first_name,
                c.last_name,
                c.business_name,
                c.email as customer_email,
                c.phone as customer_phone
            FROM invoices i
            LEFT JOIN customers c ON i.customer_id = c.id
            WHERE i.id = ? AND i.tenant_id = ?
        ");
        
        $stmt->execute([$invoice_id, $tenant_id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$invoice) {
            echo json_encode(['success' => false, 'message' => 'Invoice not found']);
            exit;
        }

        // Get invoice items
        $stmt = $pdo->prepare("
            SELECT * FROM invoice_items 
            WHERE invoice_id = ? 
            ORDER BY id
        ");
        $stmt->execute([$invoice_id]);
        $invoice['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'invoice' => $invoice
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error loading invoice: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invoice ID required'
    ]);
}