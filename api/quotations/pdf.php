<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'] ?? 1;

if (isset($_GET['id'])) {
    $quotation_id = $_GET['id'];
    $is_download = isset($_GET['download']) && $_GET['download'] == 1;
    $is_print = isset($_GET['print']) && $_GET['print'] == 1;
    $is_preview = isset($_GET['preview']) && $_GET['preview'] == 1;
    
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

        // Configure DomPDF
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Helvetica');
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        
        $dompdf = new Dompdf($options);
        
        // Generate HTML
        $html = generateQuotationPDFHTML($quotation, $items, $tenant);
        
        // Load HTML
        $dompdf->loadHtml($html);
        
        // Set paper size
        $dompdf->setPaper('A4', 'portrait');
        
        // Render PDF
        $dompdf->render();
        
        // Output PDF
        $filename = 'Quotation_' . $quotation['quotation_number'] . '.pdf';

        // Clear any previous output
        if (ob_get_length()) ob_clean();
        
        // Set headers based on request type
        if ($is_download) {
            // Force download
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
        } else {
            // Preview in browser
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
        }
        
        // Output the PDF
        echo $dompdf->output();
        exit;

    } catch (Exception $e) {
        if ($is_preview) {
            die('Error generating PDF: ' . $e->getMessage());
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
} else {
    if (isset($_GET['preview'])) {
        die('Quotation ID required');
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Quotation ID required']);
        exit;
    }
}

function generateQuotationPDFHTML($quotation, $items, $tenant) {
    // Prepare customer information
    $customerName = '';
    if (!empty($quotation['customer_id'])) {
        $customerName = $quotation['customer_type'] === 'business' 
            ? $quotation['business_name'] 
            : trim($quotation['first_name'] . ' ' . $quotation['last_name']);
    }
    
    if (empty($customerName)) {
        $customerName = $quotation['customer_name'] ?? 'Valued Customer';
    }

    // Build customer address
    $customerAddress = [];
    if (!empty($quotation['address_line1'])) $customerAddress[] = htmlspecialchars($quotation['address_line1']);
    if (!empty($quotation['address_line2'])) $customerAddress[] = htmlspecialchars($quotation['address_line2']);
    
    $cityLine = '';
    if (!empty($quotation['city'])) $cityLine .= $quotation['city'];
    if (!empty($quotation['county'])) $cityLine .= (!empty($cityLine) ? ', ' : '') . $quotation['county'];
    if (!empty($quotation['postal_code'])) $cityLine .= (!empty($cityLine) ? ' ' : '') . $quotation['postal_code'];
    if (!empty($cityLine)) $customerAddress[] = htmlspecialchars($cityLine);
    if (!empty($quotation['country'])) $customerAddress[] = htmlspecialchars($quotation['country']);
    
    $customerAddressHTML = !empty($customerAddress) ? '<br>' . implode('<br>', $customerAddress) : '';
    $customerEmail = !empty($quotation['customer_email']) ? '<br>' . htmlspecialchars($quotation['customer_email']) : '';
    $customerPhone = !empty($quotation['customer_phone']) ? '<br>' . htmlspecialchars($quotation['customer_phone']) : '';
    $customerTaxPin = !empty($quotation['tax_pin']) ? '<br>PIN: ' . htmlspecialchars($quotation['tax_pin']) : '';

    // Prepare tenant information
    $tenantName = $tenant['name'] ?? 'Your Company';
    $tenantAddress = [];
    if (!empty($tenant['address'])) $tenantAddress[] = htmlspecialchars($tenant['address']);
    
    $tenantCityLine = '';
    if (!empty($tenant['city'])) $tenantCityLine .= $tenant['city'];
    if (!empty($tenant['state'])) $tenantCityLine .= (!empty($tenantCityLine) ? ', ' : '') . $tenant['state'];
    if (!empty($tenant['postal_code'])) $tenantCityLine .= (!empty($tenantCityLine) ? ' ' : '') . $tenant['postal_code'];
    if (!empty($tenantCityLine)) $tenantAddress[] = htmlspecialchars($tenantCityLine);
    if (!empty($tenant['country'])) $tenantAddress[] = htmlspecialchars($tenant['country']);
    
    $tenantAddressHTML = !empty($tenantAddress) ? '<br>' . implode('<br>', $tenantAddress) : '';
    $tenantEmail = !empty($tenant['email']) ? '<br>' . htmlspecialchars($tenant['email']) : '';
    $tenantPhone = !empty($tenant['phone']) ? '<br>' . htmlspecialchars($tenant['phone']) : '';
    $tenantWebsite = !empty($tenant['website']) ? '<br>' . htmlspecialchars($tenant['website']) : '';

    // Generate line items
    $itemsHTML = '';
    $counter = 1;
    foreach ($items as $item) {
        $rowClass = $counter % 2 == 0 ? 'cs-focus_bg' : '';
        $unitText = $item['quantity'] == 1 ? 'Unit' : 'Units';
        $itemsHTML .= '
            <tr class="' . $rowClass . '">
                <td class="cs-width_1">' . str_pad($counter, 2, '0', STR_PAD_LEFT) . '</td>
                <td class="cs-width_3">' . htmlspecialchars($item['description']) . '</td>
                <td class="cs-width_1">' . $unitText . '</td>
                <td class="cs-width_1">$' . number_format($item['unit_price'], 2) . '</td>
                <td class="cs-width_1">' . $item['quantity'] . '</td>
                <td class="cs-width_1 cs-text_right">$' . number_format($item['amount'], 2) . '</td>
            </tr>
        ';
        $counter++;
    }

    // Calculate totals
    $subtotal = $quotation['subtotal'] ?? 0;
    $discount = $quotation['discount'] ?? 0;
    $tax = $quotation['tax_amount'] ?? 0;
    $total = $quotation['total_amount'] ?? 0;

    // Status color mapping
    $statusClass = 'status-' . $quotation['status'];
    $statusText = ucwords($quotation['status'] ?? 'Draft');

    // Format dates
    $quotationDate = !empty($quotation['quotation_date']) ? date('d.m.Y', strtotime($quotation['quotation_date'])) : date('d.m.Y');
    $validUntil = !empty($quotation['valid_until']) ? date('d.m.Y', strtotime($quotation['valid_until'])) : '';

    // Payment terms mapping
    $paymentTerms = [
        'net_15' => 'Net 15 Days',
        'net_30' => 'Net 30 Days',
        'net_45' => 'Net 45 Days',
        'net_60' => 'Net 60 Days',
        'due_on_receipt' => 'Due on Receipt'
    ];
    $paymentTermText = $paymentTerms[$quotation['payment_terms']] ?? $quotation['payment_terms'] ?? 'Net 30 Days';

    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Quotation ' . htmlspecialchars($quotation['quotation_number']) . '</title>
        <style>
            * {
                margin: 0;
                padding: 0;
            }
            
            body {
                font-family: "Helvetica", "Arial", sans-serif;
                font-size: 12px;
                color: #333333;
                line-height: 1.5;
                background: #ffffff;
                margin: 0;
                padding: 20px;
            }
            
            .cs-invoice {
                max-width: 1000px;
                margin: 0 auto;
                background: #fff;
                border: 1px solid #eaeaea;
                border-radius: 8px;
                padding: 30px;
            }
            
            /* Clear fix */
            .clearfix:after {
                content: "";
                display: table;
                clear: both;
            }
            
            /* Header Section */
            .cs-header {
                width: 100%;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 1px solid #eaeaea;
                overflow: hidden;
            }
            
            .cs-company-info {
                float: left;
                width: 50%;
            }
            
            .cs-logo {
                margin-bottom: 10px;
            }
            
            .cs-logo img {
                max-height: 60px;
                max-width: 200px;
            }
            
            .cs-company-details {
                color: #555555;
                font-size: 11px;
                line-height: 1.6;
            }
            
            .cs-quotation-details {
                float: right;
                width: 45%;
                text-align: right;
            }
            
            .status-badge {
                display: inline-block;
                padding: 6px 15px;
                background-color: #2ad19d;
                color: #ffffff;
                font-weight: 600;
                text-transform: uppercase;
                border-radius: 30px;
                font-size: 11px;
                letter-spacing: 0.5px;
                margin-bottom: 15px;
            }
            
            .status-draft {
                background-color: #9ca3af;
            }
            
            .status-sent {
                background-color: #3b82f6;
            }
            
            .status-accepted {
                background-color: #2ad19d;
            }
            
            .status-rejected {
                background-color: #ef4444;
            }
            
            .status-expired {
                background-color: #f59e0b;
            }
            
            .status-cancelled {
                background-color: #6b7280;
            }
            
            .quotation-meta {
                margin-bottom: 5px;
            }
            
            .quotation-meta .label {
                font-weight: 600;
                color: #111111;
                display: inline-block;
                min-width: 80px;
            }
            
            .quotation-meta .value {
                color: #555555;
            }
            
            /* Billing Section */
            .cs-billing-section {
                width: 100%;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 1px solid #eaeaea;
                overflow: hidden;
            }
            
            .cs-billing-col-left {
                float: left;
                width: 48%;
            }
            
            .cs-billing-col-right {
                float: right;
                width: 48%;
                text-align: right;
            }
            
            .cs-billing-col-left p, .cs-billing-col-right p {
                margin-top: 5px;
                color: #555555;
                font-size: 11px;
                line-height: 1.6;
            }
            
            .cs-section-title {
                font-weight: 600;
                color: #111111;
                font-size: 12px;
                margin-bottom: 5px;
                display: block;
            }
            
            /* Table */
            .cs-table {
                width: 100%;
                margin-bottom: 25px;
            }
            
            .cs-table table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .cs-table th {
                background: #f8fafc;
                padding: 12px 8px;
                text-align: left;
                font-weight: 600;
                color: #111111;
                border-bottom: 2px solid #eaeaea;
                font-size: 11px;
            }
            
            .cs-table td {
                padding: 10px 8px;
                border-bottom: 1px solid #f3f4f6;
                color: #555555;
                font-size: 11px;
            }
            
            .cs-focus_bg {
                background-color: #f8fafc;
            }
            
            .cs-text_right {
                text-align: right;
            }
            
            .cs-width_1 { width: 8%; }
            .cs-width_2 { width: 12%; }
            .cs-width_3 { width: 35%; }
            
            /* Totals */
            .cs-totals {
                width: 100%;
                margin-bottom: 25px;
                padding-top: 10px;
                overflow: hidden;
            }
            
            .cs-totals table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .cs-totals td {
                padding: 6px 0;
            }
            
            .cs-totals .label {
                text-align: right;
                padding-right: 20px;
                font-weight: 600;
                color: #111111;
            }
            
            .cs-totals .amount {
                text-align: right;
                width: 120px;
                font-weight: 600;
                color: #111111;
            }
            
            .cs-totals .total-row {
                border-top: 1px solid #eaeaea;
            }
            
            .cs-totals .total-row td {
                padding-top: 10px;
                font-size: 14px;
            }
            
            /* Signature Section */
            .cs-signature-section {
                width: 100%;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #eaeaea;
                overflow: hidden;
            }
            
            .cs-signature-left {
                float: left;
                width: 50%;
            }
            
            .cs-signature-right {
                float: right;
                width: 50%;
                text-align: right;
            }
            
            .signature-img {
                max-width: 150px;
                margin-bottom: 5px;
            }
            
            .signature-img img {
                max-width: 100%;
                max-height: 50px;
            }
            
            /* Footer */
            .cs-footer {
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #eaeaea;
                color: #888888;
                font-size: 11px;
            }
            
            /* Notes */
            .cs-notes {
                margin-top: 20px;
                padding: 15px;
                background-color: #f9fafb;
                border-radius: 6px;
                color: #555555;
            }
            
            /* Validity Notice */
            .cs-validity {
                margin-top: 15px;
                padding: 10px;
                background-color: #fff3cd;
                border: 1px solid #ffe69c;
                border-radius: 4px;
                color: #856404;
                font-size: 11px;
            }
            
            .cs-secondary_color {
                color: #6b7280;
            }
            
            .cs-semi_bold {
                font-weight: 600;
            }
            
            .cs-primary_color {
                color: #111111;
            }
            
            .clear-both {
                clear: both;
            }
        </style>
    </head>
    <body>
        <!-- QUOTATION TITLE -->
        <div style="text-align: center; margin-bottom: 20px;">
            <h1 style="font-size: 32px; color: #333333; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0; padding: 0;">QUOTATION</h1>
            <div style="width: 80px; height: 3px; background-color: #2ad19d; margin: 10px auto 0 auto;"></div>
        </div>
        
        <div class="cs-invoice">
            <!-- HEADER: Company Info Left, Quotation Details Right -->
            <div class="cs-header clearfix">
                <!-- Left Column: Company Info -->
                <div class="cs-company-info">
                    <div class="cs-logo">
                        ' . (!empty($tenant['logo_url']) ? 
                            '<img src="' . htmlspecialchars($tenant['logo_url']) . '" alt="' . htmlspecialchars($tenantName) . ' Logo">' : 
                            '<h1 style="font-size: 24px; color: #111111; margin: 0 0 5px 0;">' . htmlspecialchars($tenantName) . '</h1>'
                        ) . '
                    </div>
                    <div class="cs-company-details">
                        ' . $tenantAddressHTML . '
                        ' . $tenantEmail . '
                        ' . $tenantPhone . '
                        ' . $tenantWebsite . '
                    </div>
                </div>
                
                <!-- Right Column: Quotation Details -->
                <div class="cs-quotation-details">
                    <div style="margin-bottom: 10px;">
                        <span class="status-badge ' . htmlspecialchars($statusClass) . '">' . $statusText . '</span>
                    </div>
                    <div class="quotation-meta">
                        <span class="label">Quotation No:</span>
                        <span class="value">' . htmlspecialchars($quotation['quotation_number']) . '</span>
                    </div>
                    <div class="quotation-meta">
                        <span class="label">Date:</span>
                        <span class="value">' . $quotationDate . '</span>
                    </div>
                    <div class="quotation-meta">
                        <span class="label">Valid Until:</span>
                        <span class="value">' . $validUntil . '</span>
                    </div>
                    <div class="quotation-meta">
                        <span class="label">Payment Terms:</span>
                        <span class="value">' . $paymentTermText . '</span>
                    </div>
                </div>
            </div>
            
            <div style="clear: both;"></div>
            
            <!-- BILLING SECTION: Bill To -->
            <div class="cs-billing-section clearfix">
                <div class="cs-billing-col-left">
                    <span class="cs-section-title">Prepared For:</span>
                    <p style="margin-top: 5px;">
                        <strong>' . htmlspecialchars($customerName) . '</strong>
                        ' . $customerAddressHTML . '
                        ' . $customerEmail . '
                        ' . $customerPhone . '
                        ' . $customerTaxPin . '
                    </p>
                </div>
                <div class="cs-billing-col-right">
                    <!-- Optional: Additional information -->
                    <span class="cs-section-title">Quotation Details:</span>
                    <p style="margin-top: 5px;">
                        <strong>Prepared by:</strong> ' . htmlspecialchars($quotation['created_by'] ?? 'System') . '<br>
                        <strong>Valid for:</strong> ' . (isset($quotation['valid_until']) ? floor((strtotime($quotation['valid_until']) - strtotime($quotation['quotation_date'])) / (60 * 60 * 24)) . ' days' : '30 days') . '
                    </p>
                </div>
            </div>
            
            <div style="clear: both;"></div>
            
            <!-- ITEMS TABLE -->
            <div class="cs-table">
                <table>
                    <thead>
                        <tr>
                            <th class="cs-width_1">#</th>
                            <th class="cs-width_3">Description</th>
                            <th class="cs-width_1">Unit</th>
                            <th class="cs-width_1">Rate</th>
                            <th class="cs-width_1">Qty</th>
                            <th class="cs-width_1 cs-text_right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        ' . $itemsHTML . '
                    </tbody>
                </table>
            </div>
            
            <!-- TOTALS -->
            <div class="cs-totals">
                <table>
                    <tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Subtotal:</td>
                        <td class="amount">$' . number_format($subtotal, 2) . '</td>
                    </tr>';
                    
    if ($discount > 0) {
        $discountDisplay = $quotation['discount_type'] === 'percentage' 
            ? number_format($discount, 2) . '%' 
            : '$' . number_format($discount, 2);
        $html .= '<tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Discount (' . $discountDisplay . '):</td>
                        <td class="amount">-$' . number_format($discount, 2) . '</td>
                    </tr>';
    }
    
    if ($tax > 0) {
        $html .= '<tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Tax:</td>
                        <td class="amount">$' . number_format($tax, 2) . '</td>
                    </tr>';
    }
    
    $html .= '<tr class="total-row">
                        <td style="width: 70%;"></td>
                        <td class="label cs-semi_bold">Total:</td>
                        <td class="amount cs-semi_bold">$' . number_format($total, 2) . '</td>
                    </tr>
                </table>
            </div>';
            
    // VALIDITY NOTICE
    if (!empty($quotation['valid_until'])) {
        $today = new DateTime();
        $validUntil = new DateTime($quotation['valid_until']);
        $daysValid = $today->diff($validUntil)->days;
        
        if ($validUntil < $today) {
            $validityClass = 'cs-validity expired';
            $validityMessage = 'This quotation has expired. Please contact us for a new quotation.';
        } else {
            $validityClass = 'cs-validity';
            $validityMessage = 'This quotation is valid until ' . date('F d, Y', strtotime($quotation['valid_until'])) . ' (' . $daysValid . ' days remaining).';
        }
        
        $html .= '<div class="' . $validityClass . '">
                    <span class="cs-semi_bold">Validity Notice:</span><br>
                    <span>' . $validityMessage . '</span>
                  </div>';
    }
    
    // NOTES
    if (!empty($quotation['notes'])) {
        $html .= '<div class="cs-notes">
                    <span class="cs-semi_bold cs-primary_color">Notes:</span><br>
                    <span class="cs-secondary_color">' . nl2br(htmlspecialchars($quotation['notes'])) . '</span>
                  </div>';
    }
    
    // TERMS AND CONDITIONS
    if (!empty($quotation['terms_conditions'])) {
        $html .= '<div class="cs-notes" style="margin-top: 10px;">
                    <span class="cs-semi_bold cs-primary_color">Terms & Conditions:</span><br>
                    <span class="cs-secondary_color">' . nl2br(htmlspecialchars($quotation['terms_conditions'])) . '</span>
                  </div>';
    }
    
    // SIGNATURE AND FOOTER
    $html .= '<div class="cs-signature-section">
                <div class="cs-signature-left">';
    
    if (!empty($tenant['signature_url'])) {
        $html .= '<div class="signature-img">
                        <img src="' . htmlspecialchars($tenant['signature_url']) . '" alt="Signature">
                      </div>';
    }
    
    $html .= '<span class="cs-secondary_color">Authorized Signature</span>
                </div>
                <div class="cs-signature-right">
                    <span class="cs-secondary_color">Generated on ' . date('F d, Y') . '</span>
                </div>
              </div>
            
            <div class="cs-footer">
                <p>Thank you for considering our quotation!</p>
                <p style="font-size: 10px; margin-top: 5px;">This is a computer generated quotation. No signature is required.</p>
            </div>
        </div>
    </body>
    </html>';

    return $html;
}
?>