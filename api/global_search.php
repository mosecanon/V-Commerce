<?php
/**
 * Global Search API
 * Asynchronously searches across tenant's products, customers, invoices, and quotations.
 */
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);

if ($user_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/functions.php';

$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) {
    echo json_encode(['success' => true, 'records' => []]);
    exit;
}

$searchTerm = '%' . $q . '%';
$records = [];

try {
    // 1. Search Products
    $stmt = $pdo->prepare("
        SELECT id, name, sku, price, quantity 
        FROM products 
        WHERE tenant_id = ? AND status = 1 
          AND (name LIKE ? OR sku LIKE ?)
        ORDER BY name ASC 
        LIMIT 4
    ");
    $stmt->execute([$tenant_id, $searchTerm, $searchTerm]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $p) {
        $skuText = !empty($p['sku']) ? 'SKU: ' . $p['sku'] : '';
        $qtyText = 'Stock: ' . (int)$p['quantity'];
        $priceText = function_exists('format_currency') ? format_currency((float)$p['price']) : number_format((float)$p['price'], 2);
        $sub = array_filter([$skuText, $qtyText, $priceText]);

        $records[] = [
            'title'    => $p['name'],
            'subtitle' => implode(' • ', $sub),
            'url'      => url('products') . '?search=' . urlencode(!empty($p['sku']) ? $p['sku'] : $p['name']),
            'icon'     => 'ti ti-box',
            'category' => 'Product',
            'badge'    => 'Inventory'
        ];
    }

    // 2. Search Customers
    $stmt = $pdo->prepare("
        SELECT id, customer_type, first_name, last_name, business_name, email, phone 
        FROM customers 
        WHERE tenant_id = ? AND status = 'active'
          AND (first_name LIKE ? OR last_name LIKE ? OR business_name LIKE ? OR phone LIKE ?)
        ORDER BY id DESC 
        LIMIT 4
    ");
    $stmt->execute([$tenant_id, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($customers as $c) {
        $name = ($c['customer_type'] === 'business' && !empty($c['business_name'])) 
            ? $c['business_name'] 
            : trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
        if (empty($name)) {
            $name = 'Customer #' . $c['id'];
        }

        $info = !empty($c['phone']) ? $c['phone'] : (!empty($c['email']) ? $c['email'] : 'Active Customer');

        $records[] = [
            'title'    => $name,
            'subtitle' => $info,
            'url'      => url('customers') . '?search=' . urlencode($name),
            'icon'     => 'ti ti-user',
            'category' => 'Customer',
            'badge'    => 'CRM'
        ];
    }

    // 3. Search Invoices
    $stmt = $pdo->prepare("
        SELECT id, invoice_number, customer_name, total_amount, status 
        FROM invoices 
        WHERE tenant_id = ? AND (deleted_at IS NULL OR deleted_at = '')
          AND (invoice_number LIKE ? OR customer_name LIKE ?)
        ORDER BY id DESC 
        LIMIT 3
    ");
    $stmt->execute([$tenant_id, $searchTerm, $searchTerm]);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($invoices as $inv) {
        $invNum = !empty($inv['invoice_number']) ? $inv['invoice_number'] : ('INV-' . $inv['id']);
        $custName = !empty($inv['customer_name']) ? $inv['customer_name'] : 'Client';
        $status = ucfirst(strtolower($inv['status'] ?? 'Draft'));
        $amt = number_format((float)($inv['total_amount'] ?? 0), 2);

        $records[] = [
            'title'    => $invNum . ' — ' . $custName,
            'subtitle' => 'Status: ' . $status . ' • Amount: ' . $amt,
            'url'      => url('crm-invoices/view/' . $inv['id']),
            'icon'     => 'ti ti-receipt',
            'category' => 'Invoice',
            'badge'    => 'Sales'
        ];
    }

    // 4. Search Quotations
    $stmt = $pdo->prepare("
        SELECT id, quotation_number, customer_name, total_amount, status 
        FROM quotations 
        WHERE tenant_id = ? 
          AND (quotation_number LIKE ? OR customer_name LIKE ?)
        ORDER BY id DESC 
        LIMIT 3
    ");
    $stmt->execute([$tenant_id, $searchTerm, $searchTerm]);
    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as $qRow) {
        $qNum = !empty($qRow['quotation_number']) ? $qRow['quotation_number'] : ('QT-' . $qRow['id']);
        $custName = !empty($qRow['customer_name']) ? $qRow['customer_name'] : 'Client';
        $status = ucfirst(strtolower($qRow['status'] ?? 'Draft'));
        $amt = number_format((float)($qRow['total_amount'] ?? 0), 2);

        $records[] = [
            'title'    => $qNum . ' — ' . $custName,
            'subtitle' => 'Status: ' . $status . ' • Amount: ' . $amt,
            'url'      => url('crm-quotes/view/' . $qRow['id']),
            'icon'     => 'ti ti-file-dollar',
            'category' => 'Quotation',
            'badge'    => 'Sales'
        ];
    }

} catch (Exception $e) {
    error_log("Global Search API Error: " . $e->getMessage());
}

echo json_encode([
    'success' => true,
    'query'   => $q,
    'records' => $records
]);
