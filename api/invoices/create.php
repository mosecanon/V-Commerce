<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$user_id = $_SESSION['user_id'];
$tenant_id = $_SESSION['tenant_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $status = $_POST['status'] ?? 'pending';

        // Check invoice entitlement
        if ($status !== 'draft') {
            $invCheck = EntitlementService::canCreateInvoice($tenant_id);
            if (!$invCheck['allowed']) {
                EntitlementService::respondLimitReached($invCheck);
            }
        }

        // Check customer entitlement if adding customer
        if (!empty($_POST['add_customer']) && $_POST['add_customer'] == '1') {
            $custCheck = EntitlementService::canCreateCustomer($tenant_id);
            if (!$custCheck['allowed']) {
                EntitlementService::respondLimitReached($custCheck);
            }
        }

        $pdo->beginTransaction();

        // Handle new customer creation if needed
        $customer_id = $_POST['customer_id'] ?? null;
        
        if (!empty($_POST['add_customer']) && $_POST['add_customer'] == '1') {
            // Generate customer code
            $customer_code = generateCustomerCode($pdo, $tenant_id);
            
            $customer_type = $_POST['customer_type'] ?? 'individual';
            
            $stmt = $pdo->prepare("
                INSERT INTO customers (
                    tenant_id, customer_code, customer_type, first_name, last_name,
                    business_name, email, phone, status, created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
            ");
            
            $stmt->execute([
                $tenant_id,
                $customer_code,
                $customer_type,
                $_POST['first_name'] ?? null,
                $_POST['last_name'] ?? null,
                $_POST['business_name'] ?? null,
                $_POST['customer_email'] ?? null,
                $_POST['customer_phone'] ?? null,
                $user_id
            ]);
            
            $customer_id = $pdo->lastInsertId();
        }

        // Prepare invoice data
        $invoice_number = $_POST['invoice_number'];
        $invoice_date = $_POST['invoice_date'];
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        $payment_terms = $_POST['payment_terms'] ?? 'net_30';
        $subtotal = floatval($_POST['subtotal']);
        $tax_amount = floatval($_POST['tax_amount']);
        $discount = floatval($_POST['discount'] ?? 0);
        $discount_type = $_POST['discount_type'] ?? 'fixed';
        $total_amount = floatval($_POST['total_amount']);
        $amount_paid = floatval($_POST['amount_paid'] ?? 0);
        $amount_due = $total_amount - $amount_paid;
        $status = $_POST['status'] ?? 'pending';
        $notes = $_POST['notes'] ?? null;
        $customer_name = $_POST['customer_name'] ?? null;

        // Insert invoice
        $stmt = $pdo->prepare("
            INSERT INTO invoices (
                tenant_id, customer_id, customer_name, invoice_number, invoice_date, due_date,
                payment_terms, subtotal, tax_amount, discount, discount_type, total_amount,
                amount_paid, amount_due, status, notes, created_by, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $tenant_id,
            $customer_id,
            $customer_name,
            $invoice_number,
            $invoice_date,
            $due_date,
            $payment_terms,
            $subtotal,
            $tax_amount,
            $discount,
            $discount_type,
            $total_amount,
            $amount_paid,
            $amount_due,
            $status,
            $notes,
            $user_id
        ]);
        
        $invoice_id = $pdo->lastInsertId();

        // Insert invoice items
        $items = json_decode($_POST['items'], true);
        
        if (!empty($items)) {
            $stmt = $pdo->prepare("
                INSERT INTO invoice_items (
                    invoice_id, description, quantity, unit_price, tax_rate, amount, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            foreach ($items as $item) {
                $stmt->execute([
                    $invoice_id,
                    $item['description'],
                    floatval($item['quantity']),
                    floatval($item['unit_price']),
                    floatval($item['tax_rate']),
                    floatval($item['amount'])
                ]);
            }
        }

        // Update customer balance if customer exists
        if ($customer_id) {
            $stmt = $pdo->prepare("
                UPDATE customers 
                SET current_balance = current_balance + ?,
                    total_spent = total_spent + ?,
                    last_purchase_date = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$amount_due, $total_amount, $customer_id]);
        }

        $pdo->commit();

        if ($status !== 'draft') {
            EntitlementService::incrementUsage($tenant_id, 'invoices', 1);
        }

        echo json_encode([
            'success' => true,
            'message' => $status === 'draft' ? 'Invoice saved as draft successfully' : 'Invoice created successfully',
            'invoice_id' => $invoice_id,
            'invoice_number' => $invoice_number
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Error creating invoice: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

function generateCustomerCode($pdo, $tenant_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE tenant_id = ?");
    $stmt->execute([$tenant_id]);
    $count = $stmt->fetchColumn();
    return 'CUST-' . str_pad($count + 1, 6, '0', STR_PAD_LEFT);
}