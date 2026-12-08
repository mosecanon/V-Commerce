<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$year = date('Y');
$month = date('m');

try {
    // Get the last quotation number for this tenant and year
    $sql = "SELECT quotation_number FROM quotations 
            WHERE tenant_id = :tenant_id 
            AND quotation_number LIKE :pattern 
            ORDER BY id DESC LIMIT 1";
    
    $pattern = "Q-$year-$month-%";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':tenant_id' => $tenant_id, ':pattern' => $pattern]);
    $lastQuotation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($lastQuotation) {
        // Extract the sequential number and increment
        $parts = explode('-', $lastQuotation['quotation_number']);
        $lastNumber = intval(end($parts));
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1;
    }
    
    $quotationNumber = sprintf("Q-%s-%s-%04d", $year, $month, $newNumber);
    
    echo json_encode([
        'success' => true,
        'quotation_number' => $quotationNumber
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error generating quotation number'
    ]);
}
?>