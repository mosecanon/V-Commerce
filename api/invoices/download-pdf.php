<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    http_response_code(401);
    die('Unauthorized: Please log in to download invoices.');
}
$tenant_id = (int)$_SESSION['tenant_id'];

if (isset($_GET['id'])) {
    $invoice_id = $_GET['id'];
    
    try {
        // Get tenant/company information
        $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
        $stmt->execute([$tenant_id]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tenant) {
            die('Tenant information not found');
        }

        // Get invoice with customer details
        $stmt = $pdo->prepare("
            SELECT 
                i.*,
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
                c.postal_code
            FROM invoices i
            LEFT JOIN customers c ON i.customer_id = c.id
            WHERE i.id = ? AND i.tenant_id = ?
        ");
        
        $stmt->execute([$invoice_id, $tenant_id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$invoice) {
            die('Invoice not found');
        }

        // Get invoice items
        $stmt = $pdo->prepare("
            SELECT * FROM invoice_items 
            WHERE invoice_id = ? 
            ORDER BY id
        ");
        $stmt->execute([$invoice_id]);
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
        $html = generateClassyInvoiceHTML($invoice, $items, $tenant);
        
        // Load HTML
        $dompdf->loadHtml($html);
        
        // Set paper size
        $dompdf->setPaper('A4', 'portrait');
        
        // Render PDF
        $dompdf->render();
        
        // Output PDF for PREVIEW (not download)
        $filename = 'Invoice_' . $invoice['invoice_number'] . '.pdf';

        // Clear any previous output
        if (ob_get_length()) ob_clean();
        
        // Set headers to force browser preview instead of download
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        
        // Output the PDF
        echo $dompdf->output();
        exit;

    } catch (Exception $e) {
        die('Error generating PDF: ' . $e->getMessage());
    }
} else {
    die('Invoice ID required');
}

function generateClassyInvoiceHTML($invoice, $items, $tenant) {
    // Prepare customer information
    $customerName = $invoice['customer_type'] === 'business' 
        ? $invoice['business_name'] 
        : trim($invoice['first_name'] . ' ' . $invoice['last_name']);
    
    if (empty($customerName)) {
        $customerName = $invoice['customer_name'] ?? 'Valued Customer';
    }

    $customerAddress = [];
    if (!empty($invoice['address_line1'])) $customerAddress[] = htmlspecialchars($invoice['address_line1']);
    if (!empty($invoice['address_line2'])) $customerAddress[] = htmlspecialchars($invoice['address_line2']);
    
    $cityLine = '';
    if (!empty($invoice['city'])) $cityLine .= $invoice['city'];
    if (!empty($invoice['county'])) $cityLine .= (!empty($cityLine) ? ', ' : '') . $invoice['county'];
    if (!empty($invoice['postal_code'])) $cityLine .= (!empty($cityLine) ? ' ' : '') . $invoice['postal_code'];
    if (!empty($cityLine)) $customerAddress[] = htmlspecialchars($cityLine);
    if (!empty($invoice['country'])) $customerAddress[] = htmlspecialchars($invoice['country']);
    
    $customerAddressHTML = !empty($customerAddress) ? '<br>' . implode('<br>', $customerAddress) : '';
    $customerEmail = !empty($invoice['customer_email']) ? '<br>' . htmlspecialchars($invoice['customer_email']) : '';
    $customerPhone = !empty($invoice['customer_phone']) ? '<br>' . htmlspecialchars($invoice['customer_phone']) : '';

    // Prepare tenant information
    $tenantName = $tenant['name'] ?? 'Your Company';
    $tenantAddress = [];
    if (!empty($tenant['address'])) $tenantAddress[] = htmlspecialchars($tenant['address']);
    
    $tenantCityLine = '';
    if (!empty($tenant['city'])) $tenantCityLine .= $tenant['city'];
    if (!empty($tenant['adress'])) $tenantCityLine .= (!empty($tenantCityLine) ? ', ' : '') . $tenant['adress'];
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
    $subtotal = $invoice['subtotal'] ?? 0;
    $discount = $invoice['discount'] ?? 0;
    $tax = $invoice['tax_amount'] ?? 0;
    $total = $invoice['total_amount'] ?? 0;
    $amountPaid = $invoice['amount_paid'] ?? 0;
    $amountDue = $invoice['amount_due'] ?? $total;
    $taxRate = $invoice['tax_rate'] ?? 0;

    // Status color mapping
    $statusClass = 'status-' . $invoice['status'];
    $statusText = ucwords($invoice['status'] ?? 'Pending');

    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Invoice ' . htmlspecialchars($invoice['invoice_number']) . '</title>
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
            
            /* Header Section - Float based layout for DomPDF compatibility */
            .cs-header {
                width: 100%;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 1px solid #eaeaea;
                overflow: hidden;
            }
            
            /* Company Info - Left Column */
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
            
            /* Invoice Details - Right Column */
            .cs-invoice-details {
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
            
            .status-paid {
                background-color: #2ad19d;
            }
            
            .status-pending {
                background-color: #fbbf24;
            }
            
            .status-overdue {
                background-color: #ef4444;
            }
            
            .status-cancelled {
                background-color: #6b7280;
            }
            
            .status-draft {
                background-color: #9ca3af;
            }
            
            .invoice-meta {
                margin-bottom: 5px;
            }
            
            .invoice-meta .label {
                font-weight: 600;
                color: #111111;
                display: inline-block;
                min-width: 80px;
            }
            
            .invoice-meta .value {
                color: #555555;
            }
            
            /* Billing Section - Float based */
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
            
            /* Table - DomPDF compatible */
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
            
            /* Totals - Right aligned */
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
            
            .cs-secondary_color {
                color: #6b7280;
            }
            
            .cs-semi_bold {
                font-weight: 600;
            }
            
            .cs-primary_color {
                color: #111111;
            }
            
                        /* Clear fix - essential for DomPDF float clearing */
            .clearfix:after {
                content: "";
                display: table;
                clear: both;
            }
            
            /* Force clear both */
            .clear-both {
                clear: both;
            }
            
            /* Ensure header has min-height to contain floated elements */
            .cs-header {
                width: 100%;
                margin-bottom: 20px;
                padding-bottom: 20px;
                border-bottom: 1px solid #eaeaea;
                min-height: 120px; /* Add this to ensure header has height */
            }
            
            /* Fix for company info column */
            .cs-company-info {
                float: left;
                width: 50%;
                min-height: 100px; /* Ensure minimum height */
            }
            
            /* Fix for invoice details column */
            .cs-invoice-details {
                float: right;
                width: 45%;
                text-align: right;
                min-height: 100px; /* Ensure minimum height */
            }
        </style>
    </head>
    <body>
        <!-- INVOICE TITLE - Centered H1 -->
        <div style="text-align: center; margin-bottom: 20px;">
            <h1 style="font-size: 32px; color: #333333; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0; padding: 0;">INVOICE</h1>
            <div style="width: 80px; height: 3px; background-color: #2ad19d; margin: 10px auto 0 auto;"></div>
        </div>
        
        <div class="cs-invoice">
            <!-- HEADER: Company Info Left, Invoice Details Right -->
                       <!-- HEADER: Company Info Left, Invoice Details Right -->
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
                
                <!-- Right Column: Invoice Details -->
                <div class="cs-invoice-details">
                    <div style="margin-bottom: 10px;">
                        <span class="status-badge ' . htmlspecialchars($statusClass) . '">' . $statusText . '</span>
                    </div>
                    <div class="invoice-meta">
                        <span class="label">Invoice No:</span>
                        <span class="value">' . htmlspecialchars($invoice['invoice_number']) . '</span>
                    </div>
                    <div class="invoice-meta">
                        <span class="label">Date:</span>
                        <span class="value">' . date('d.m.Y', strtotime($invoice['invoice_date'])) . '</span>
                    </div>
                    <div class="invoice-meta">
                        <span class="label">Due Date:</span>
                        <span class="value">' . date('d.m.Y', strtotime($invoice['due_date'])) . '</span>
                    </div>
                </div>
            </div>
            
            <div style="clear: both;"></div>
            
            <!-- BILLING SECTION: Bill To -->
            <div class="cs-billing-section clearfix">
                <div class="cs-billing-col-left">
                    <span class="cs-section-title">Bill To:</span>
                    <p style="margin-top: 5px;">
                        <strong>' . htmlspecialchars($customerName) . '</strong>
                        ' . $customerAddressHTML . '
                        ' . $customerEmail . '
                        ' . $customerPhone . '
                    </p>
                </div>
                <div class="cs-billing-col-right">
                    <!-- Optional: Additional billing info can go here -->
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
        $html .= '<tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Discount:</td>
                        <td class="amount">-$' . number_format($discount, 2) . '</td>
                    </tr>';
    }
    
    if ($tax > 0) {
        $html .= '<tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Tax (' . $taxRate . '%):</td>
                        <td class="amount">$' . number_format($tax, 2) . '</td>
                    </tr>';
    }
    
    $html .= '<tr class="total-row">
                        <td style="width: 70%;"></td>
                        <td class="label cs-semi_bold">Total:</td>
                        <td class="amount cs-semi_bold">$' . number_format($total, 2) . '</td>
                    </tr>';
                    
    if ($amountPaid > 0) {
        $html .= '<tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Amount Paid:</td>
                        <td class="amount">-$' . number_format($amountPaid, 2) . '</td>
                    </tr>';
    }
    
    if ($amountDue > 0 && $amountDue < $total) {
        $html .= '<tr>
                        <td style="width: 70%;"></td>
                        <td class="label cs-semi_bold">Amount Due:</td>
                        <td class="amount cs-semi_bold">$' . number_format($amountDue, 2) . '</td>
                    </tr>';
    }
    
    $html .= '</table>
            </div>';
            
    // NOTES
    if (!empty($invoice['notes'])) {
        $html .= '<div class="cs-notes">
                    <span class="cs-semi_bold cs-primary_color">Notes:</span><br>
                    <span class="cs-secondary_color">' . nl2br(htmlspecialchars($invoice['notes'])) . '</span>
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
                <p>Thank you for your business!</p>
                <p style="font-size: 10px; margin-top: 5px;">This is a computer generated invoice. No signature is required.</p>
            </div>
        </div>
    </body>
    </html>';

    return $html;
}
?>