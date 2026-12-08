<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id = $_SESSION['user_id'] ?? null;

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

// Check quotation entitlement
$quoteCheck = EntitlementService::canCreateQuotation($tenant_id);
if (!$quoteCheck['allowed']) {
    EntitlementService::respondLimitReached($quoteCheck);
}

// Check customer entitlement if creating new customer
if (isset($input['new_customer']) && !empty($input['new_customer']['email'])) {
    $custCheck = EntitlementService::canCreateCustomer($tenant_id);
    if (!$custCheck['allowed']) {
        EntitlementService::respondLimitReached($custCheck);
    }
}

try {
    $pdo->beginTransaction();
    
    // Handle new customer if provided
    if (isset($input['new_customer']) && !empty($input['new_customer']['email'])) {
        $newCustomer = $input['new_customer'];
        
        // Generate customer code if not provided
        if (empty($newCustomer['code'])) {
            $prefix = ($newCustomer['type'] === 'business') ? 'BUS' : 'IND';
            $year = date('Y');
            $month = date('m');
            
            // Get the last customer code for this prefix
            $codeSql = "SELECT customer_code FROM customers 
                        WHERE tenant_id = :tenant_id 
                        AND customer_code LIKE :pattern 
                        ORDER BY id DESC LIMIT 1";
            $codeStmt = $pdo->prepare($codeSql);
            $codePattern = $prefix . '-' . $year . $month . '-%';
            $codeStmt->execute([
                ':tenant_id' => $tenant_id,
                ':pattern' => $codePattern
            ]);
            
            $lastCode = $codeStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($lastCode) {
                $parts = explode('-', $lastCode['customer_code']);
                $lastNumber = intval(end($parts));
                $newNumber = $lastNumber + 1;
            } else {
                $newNumber = 1;
            }
            
            $newCustomer['code'] = sprintf("%s-%s%s-%04d", $prefix, $year, $month, $newNumber);
        }
        
        $customerSql = "INSERT INTO customers (
            tenant_id, customer_code, customer_type, 
            first_name, last_name, business_name, 
            email, phone, status, created_by, created_at
        ) VALUES (
            :tenant_id, :customer_code, :customer_type,
            :first_name, :last_name, :business_name,
            :email, :phone, 'active', :created_by, NOW()
        )";
        
        $customerStmt = $pdo->prepare($customerSql);
        $customerStmt->execute([
            ':tenant_id' => $tenant_id,
            ':customer_code' => $newCustomer['code'],
            ':customer_type' => $newCustomer['type'],
            ':first_name' => $newCustomer['first_name'] ?? null,
            ':last_name' => $newCustomer['last_name'] ?? null,
            ':business_name' => $newCustomer['business_name'] ?? null,
            ':email' => $newCustomer['email'],
            ':phone' => $newCustomer['phone'] ?? null,
            ':created_by' => $user_id
        ]);
        
        $input['customer_id'] = $pdo->lastInsertId();
    }
    
    // Insert quotation
    $sql = "INSERT INTO quotations (
        tenant_id, quotation_number, quotation_date, valid_until, payment_terms,
        customer_id, customer_name, customer_email, customer_phone,
        subtotal, tax_amount, discount, discount_type, total_amount,
        notes, terms_conditions, status, created_by
    ) VALUES (
        :tenant_id, :quotation_number, :quotation_date, :valid_until, :payment_terms,
        :customer_id, :customer_name, :customer_email, :customer_phone,
        :subtotal, :tax_amount, :discount, :discount_type, :total_amount,
        :notes, :terms_conditions, :status, :created_by
    )";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':tenant_id' => $tenant_id,
        ':quotation_number' => $input['quotation_number'],
        ':quotation_date' => $input['quotation_date'],
        ':valid_until' => $input['valid_until'],
        ':payment_terms' => $input['payment_terms'],
        ':customer_id' => $input['customer_id'] ?? null,
        ':customer_name' => $input['customer_name'],
        ':customer_email' => $input['customer_email'] ?? null,
        ':customer_phone' => $input['customer_phone'] ?? null,
        ':subtotal' => $input['subtotal'],
        ':tax_amount' => $input['tax_amount'],
        ':discount' => $input['discount'],
        ':discount_type' => $input['discount_type'],
        ':total_amount' => $input['total_amount'],
        ':notes' => $input['notes'] ?? null,
        ':terms_conditions' => $input['terms_conditions'] ?? null,
        ':status' => $input['status'],
        ':created_by' => $user_id
    ]);
    
    $quotation_id = $pdo->lastInsertId();
    
    // Insert quotation items
    $itemSql = "INSERT INTO quotation_items (quotation_id, description, quantity, unit_price, tax_rate, amount, sort_order) 
                VALUES (:quotation_id, :description, :quantity, :unit_price, :tax_rate, :amount, :sort_order)";
    $itemStmt = $pdo->prepare($itemSql);
    
    foreach ($input['items'] as $index => $item) {
        $itemStmt->execute([
            ':quotation_id' => $quotation_id,
            ':description' => $item['description'],
            ':quantity' => $item['quantity'],
            ':unit_price' => $item['unit_price'],
            ':tax_rate' => $item['tax_rate'] ?? 0,
            ':amount' => $item['amount'],
            ':sort_order' => $index
        ]);
    }
    
    $pdo->commit();

    EntitlementService::incrementUsage($tenant_id, 'quotations', 1);

    // Prepare success message based on status
    $message = ($input['status'] === 'draft') 
        ? 'Quotation saved as draft successfully.' 
        : 'Quotation created and ready to send.';
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'quotation_id' => $quotation_id,
        'quotation_number' => $input['quotation_number']
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>