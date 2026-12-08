<?php
/**
 * Veen Africa Quotation API
 * Processes quotation submissions via AJAX/JS fetch
 * Returns JSON response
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

    // ─── GENERATE QUOTATION NUMBER ───
    $prefix = !empty($_POST['quotation_prefix']) 
        ? strtoupper(substr(preg_replace('/[^A-Z]/', '', $_POST['quotation_prefix']), 0, 10)) 
        : 'QTN';
    $year = date('Y');

    $quotationNumber = null;
    $maxAttempts = 15;

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        $stmt = $pdo->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(quotation_number, '-', -1) AS UNSIGNED)), 0) as max_num
            FROM quotations 
            WHERE quotation_prefix = ? AND YEAR(created_at) = ?
        ");
        $stmt->execute([$prefix, $year]);
        $maxNum = (int) $stmt->fetchColumn();
        
        $nextNum = $maxNum + $attempt;
        $candidate = $prefix . '-' . $year . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
        
        $check = $pdo->prepare("SELECT id FROM quotations WHERE quotation_number = ? LIMIT 1");
        $check->execute([$candidate]);
        
        if (!$check->fetch()) {
            $quotationNumber = $candidate;
            break;
        }
        usleep(100000);
    }

    if (!$quotationNumber) {
        throw new Exception('Unable to generate a unique quotation number after ' . $maxAttempts . ' attempts.');
    }

    // ─── PARSE CURRENCY ───
    $currencyData = json_decode($_POST['currency'] ?? '{}', true);
    $currency = $currencyData['code'] ?? 'USD';
    $currencySymbol = $currencyData['symbol'] ?? '$';

    // ─── TEMPLATE ───
    $template = in_array($_POST['template'] ?? '', ['modern','premium','minimal','corporate','creative','african']) 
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
    $shippingCost = floatval($_POST['shipping_cost'] ?? 0);

    $totalAmount = $subtotal + $totalTax - $globalDiscount - $totalDiscount + $shippingCost;
    $totalAmount = max(0, $totalAmount);

    // ─── INSERT QUOTATION ───
    $stmt = $pdo->prepare("
        INSERT INTO quotations (
            quotation_number, quotation_prefix, 
            company_name, company_address, company_email, company_phone, company_logo, company_website, company_tax_id,
            client_name, client_address, client_email, client_phone, client_tax_id,
            quotation_date, expiry_date, currency, currency_symbol, 
            subtotal, tax_rate, tax_amount,
            discount_type, discount_value, discount_amount,
            shipping_cost, total_amount,
            notes, terms_conditions, payment_terms, valid_until,
            status, template, ip_address, session_id, user_agent
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $quotationNumber, $prefix,
        $_POST['company_name'] ?? '', $_POST['company_address'] ?? '',
        $_POST['company_email'] ?? '', $_POST['company_phone'] ?? '', $companyLogo,
        $_POST['company_website'] ?? '', $_POST['company_tax_id'] ?? '',
        $_POST['client_name'] ?? '', $_POST['client_address'] ?? '',
        $_POST['client_email'] ?? '', $_POST['client_phone'] ?? '', $_POST['client_tax_id'] ?? '',
        $_POST['quotation_date'] ?? date('Y-m-d'), 
        $_POST['expiry_date'] ?? date('Y-m-d', strtotime('+30 days')),
        $currency, $currencySymbol,
        $subtotal, floatval($_POST['tax_rate'] ?? 0), $totalTax,
        $discountType, $discountValue, $globalDiscount,
        $shippingCost, $totalAmount,
        $_POST['notes'] ?? '', $_POST['terms_conditions'] ?? '',
        $_POST['payment_terms'] ?? 'Net 15', $_POST['valid_until'] ?? date('Y-m-d', strtotime('+30 days')),
        $_POST['status'] ?? 'draft', $template,
        $_SERVER['REMOTE_ADDR'] ?? '', session_id(), $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);

    $quotationId = $pdo->lastInsertId();

    // ─── INSERT ITEMS ───
    if (!empty($items) && $quotationId) {
        $itemStmt = $pdo->prepare("
            INSERT INTO quotation_items (
                quotation_id, item_description, item_details, 
                quantity, unit_price, tax_rate, tax_amount, 
                discount_amount, line_total, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($items as $item) {
            $itemStmt->execute([
                $quotationId, $item['description'], $item['details'],
                $item['quantity'], $item['unit_price'],
                $item['tax_rate'], $item['tax_amount'],
                $item['discount_amount'], $item['line_total'],
                $item['sort_order']
            ]);
        }
    }

    // ─── LOG ACTIVITY ───
    $logStmt = $pdo->prepare("INSERT INTO quotation_activity (quotation_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $logStmt->execute([$quotationId, 'created', 'Quotation created via API', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);

    // ─── TRACK ANALYTICS ───
    $analyticsStmt = $pdo->prepare("INSERT INTO quotation_analytics (quotation_id, event_type, event_data, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $analyticsStmt->execute([$quotationId, 'created', json_encode(['source' => 'api']), $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);

    $response = [
        'success' => true,
        'message' => 'Quotation #' . $quotationNumber . ' generated successfully!',
        'quotation_id' => $quotationId,
        'quotation_number' => $quotationNumber,
        'total_amount' => $totalAmount,
        'currency_symbol' => $currencySymbol,
        'view_url' => 'quotation.php?view=' . $quotationId,
        'pdf_url' => 'quotation_pdf.php?id=' . $quotationId
    ];

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);