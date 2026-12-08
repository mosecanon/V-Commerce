<?php
/**
 * Veen Africa Invoice API
 * Processes invoice submissions via AJAX/JS fetch
 * Returns JSON response api/invoices/create-invoice.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once '../../inc/dbconn.php';

$response = ['success' => false, 'message' => ''];

try {
    // ─── HANDLE LOGO UPLOAD ───
    $companyLogo = '';
    $uploadDir = '../../uploads/logos/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK && is_uploaded_file($_FILES['company_logo']['tmp_name'])) {
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileSize = $_FILES['company_logo']['size'];
        $fileExt = strtolower(pathinfo($_FILES['company_logo']['name'], PATHINFO_EXTENSION));

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $fileType = finfo_file($finfo, $_FILES['company_logo']['tmp_name']);
        finfo_close($finfo);

        if (in_array($fileType, $allowedTypes, true) && in_array($fileExt, $allowedExts, true) && $fileSize <= 2097152) {
            $fileName = 'logo_' . uniqid('', true) . '.' . $fileExt;
            $filePath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $filePath)) {
                $newUploadDir = 'uploads/logos/';
                $companyLogo = $newUploadDir . $fileName;
            }
        }
    }

    // ─── GENERATE INVOICE NUMBER ───
    $prefix = !empty($_POST['invoice_prefix']) 
        ? strtoupper(substr(preg_replace('/[^A-Z]/', '', $_POST['invoice_prefix']), 0, 10)) 
        : 'VEEN';
    $year = date('Y');

    // Retry loop to handle race conditions and gaps from deleted invoices
    $invoiceNumber = null;
    $maxAttempts = 15;

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        
        // Use MAX() to find the actual highest sequence number (not COUNT)
        // This correctly handles gaps if an invoice was deleted
        $stmt = $pdo->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(invoice_number, '-', -1) AS UNSIGNED)), 0) as max_num
            FROM invoices 
            WHERE invoice_prefix = ? AND YEAR(created_at) = ?
        ");
        $stmt->execute([$prefix, $year]);
        $maxNum = (int) $stmt->fetchColumn();
        
        // On retry, offset by attempt number to skip any race-condition collision
        $nextNum = $maxNum + $attempt;
        $candidate = $prefix . '-' . $year . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
        
        // Verify this exact number is not already taken
        $check = $pdo->prepare("SELECT id FROM invoices WHERE invoice_number = ? LIMIT 1");
        $check->execute([$candidate]);
        
        if (!$check->fetch()) {
            $invoiceNumber = $candidate;
            break;
        }
        
        // Number taken — another request beat us to it. Wait and retry.
        usleep(100000); // 100ms
    }

    if (!$invoiceNumber) {
        throw new Exception('Unable to generate a unique invoice number after ' . $maxAttempts . ' attempts. Please refresh and try again.');
    }

    // ─── PARSE CURRENCY ───
    $currencyData = json_decode($_POST['currency'] ?? '{}', true);
    $currency = $currencyData['code'] ?? 'USD';
    $currencySymbol = $currencyData['symbol'] ?? '$';

    // ─── TEMPLATE ───
    $template = in_array($_POST['template'] ?? '', ['modern', 'premium', 'minimal', 'corporate', 'creative', 'african', 'classic', 'bold']) 
        ? $_POST['template'] 
        : 'modern';

    // ─── CALCULATE TOTALS ───
    $subtotal = 0;
    $totalTax = 0;
    $totalDiscount = 0;
    $items = [];

    if (isset($_POST['item_description']) && is_array($_POST['item_description'])) {
        foreach ($_POST['item_description'] as $index => $desc) {
            if (empty(trim($desc))) continue;

            $qty = floatval($_POST['item_quantity'][$index] ?? 1);
            $price = floatval($_POST['item_price'][$index] ?? 0);
            $itemTaxRate = floatval($_POST['item_tax_rate'][$index] ?? 0);
            $itemDiscount = floatval($_POST['item_discount'][$index] ?? 0);

            $lineSubtotal = $qty * $price;
            $lineTax = $lineSubtotal * ($itemTaxRate / 100);
            $lineTotal = $lineSubtotal + $lineTax - $itemDiscount;

            $subtotal += $lineSubtotal;
            $totalTax += $lineTax;
            $totalDiscount += $itemDiscount;

            $items[] = [
                'description' => $desc,
                'details' => $_POST['item_details'][$index] ?? '',
                'quantity' => $qty,
                'unit_price' => $price,
                'tax_rate' => $itemTaxRate,
                'tax_amount' => $lineTax,
                'discount_amount' => $itemDiscount,
                'line_total' => $lineTotal,
                'sort_order' => $index
            ];
        }
    }

    // Global discount
    $discountType = $_POST['discount_type'] ?? 'fixed';
    $discountValue = floatval($_POST['discount_value'] ?? 0);
    $globalDiscount = ($discountType === 'percentage') ? ($subtotal * $discountValue / 100) : $discountValue;

    $totalAmount = $subtotal + $totalTax - $globalDiscount - $totalDiscount;
    $totalAmount = max(0, $totalAmount);

    // ─── INSERT INVOICE ───
    $stmt = $pdo->prepare("
        INSERT INTO invoices (
            invoice_number, invoice_prefix, company_name, company_address, company_email, company_phone,
            company_logo, client_name, client_address, client_email, client_phone,
            invoice_date, due_date, currency, currency_symbol, subtotal, tax_rate, tax_amount,
            discount_type, discount_value, discount_amount, total_amount, amount_paid, balance_due,
            notes, payment_terms, payment_instructions, status, template, ip_address
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?)
    ");
    $balance = max(0, $totalAmount - floatval($_POST['amount_paid'] ?? 0));

    $stmt->execute([
        $invoiceNumber, $prefix,
        $_POST['company_name'] ?? '', $_POST['company_address'] ?? '',
        $_POST['company_email'] ?? '', $_POST['company_phone'] ?? '', $companyLogo,
        $_POST['client_name'] ?? '', $_POST['client_address'] ?? '',
        $_POST['client_email'] ?? '', $_POST['client_phone'] ?? '',
        $_POST['invoice_date'] ?? date('Y-m-d'), 
        $_POST['due_date'] ?? date('Y-m-d', strtotime('+30 days')),
        $currency, $currencySymbol, $subtotal, 
        floatval($_POST['tax_rate'] ?? 0), $totalTax,
        $discountType, $discountValue, $globalDiscount, 
        $totalAmount, floatval($_POST['amount_paid'] ?? 0), $balance,
        $_POST['notes'] ?? '', $_POST['payment_terms'] ?? '', 
        $_POST['payment_instructions'] ?? '',
        $_POST['status'] ?? 'draft', $template, $_SERVER['REMOTE_ADDR'] ?? ''
    ]);

    $invoiceId = $pdo->lastInsertId();

    // ─── INSERT ITEMS ───
    if (!empty($items) && $invoiceId) {
        $itemStmt = $pdo->prepare("
            INSERT INTO invoice_items (
                invoice_id, item_description, item_details, quantity, unit_price,
                tax_rate, tax_amount, discount_amount, line_total, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($items as $item) {
            $itemStmt->execute([
                $invoiceId, $item['description'], $item['details'], 
                $item['quantity'], $item['unit_price'], 
                $item['tax_rate'], $item['tax_amount'],
                $item['discount_amount'], $item['line_total'], 
                $item['sort_order']
            ]);
        }
    }

    // ─── LOG ACTIVITY ───
    $logStmt = $pdo->prepare("INSERT INTO invoice_activity (invoice_id, action, details) VALUES (?, ?, ?)");
    $logStmt->execute([$invoiceId, 'created', 'Invoice created via API']);

    $response = [
        'success' => true,
        'message' => 'Invoice #' . $invoiceNumber . ' generated successfully!',
        'invoice_id' => $invoiceId,
        'invoice_number' => $invoiceNumber,
        'total_amount' => $totalAmount,
        'currency_symbol' => $currencySymbol,
        'view_url' => 'invoice.php?view=' . $invoiceId,
        'pdf_url' => 'invoice_pdf.php?id=' . $invoiceId
    ];

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);