<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = $_SESSION['tenant_id'] ?? 1;

try {
    // Get the latest invoice number
    $stmt = $pdo->prepare("
        SELECT invoice_number 
        FROM invoices 
        WHERE tenant_id = ? 
        ORDER BY id DESC 
        LIMIT 1
    ");
    
    $stmt->execute([$tenant_id]);
    $lastInvoice = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastInvoice) {
        // Extract number from format like INV001
        preg_match('/\d+/', $lastInvoice['invoice_number'], $matches);
        $number = isset($matches[0]) ? intval($matches[0]) + 1 : 1;
    } else {
        $number = 1;
    }

    $invoice_number = 'INV' . str_pad($number, 5, '0', STR_PAD_LEFT);

    echo json_encode([
        'success' => true,
        'invoice_number' => $invoice_number
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error generating invoice number: ' . $e->getMessage(),
        'invoice_number' => 'INV00001' // Fallback
    ]);
}