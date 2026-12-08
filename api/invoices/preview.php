<?php
//require_once '../../inc/dbconn.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = $_SESSION['tenant_id'] ?? 1;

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

        // Generate and display HTML directly
        echo generateInvoiceHTML($invoice, $items, $tenant);
        exit;

    } catch (Exception $e) {
        die('Error loading invoice: ' . $e->getMessage());
    }
} else {
    die('Invoice ID required');
}

function generateInvoiceHTML($invoice, $items, $tenant) {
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
            <title>Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</title>
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                body {
                    font-family: "Helvetica", "Arial", sans-serif;
                    font-size: 14px;
                    color: #333333;
                    line-height: 1.6;
                    background: #f5f7fa;
                    margin: 0;
                    padding: 30px 20px;
                }
                
                .invoice-wrapper {
                    max-width: 1100px;
                    margin: 0 auto;
                }
                
                .action-bar {
                    display: flex;
                    justify-content: flex-end;
                    gap: 12px;
                    margin-bottom: 25px;
                }
                
                .btn {
                    padding: 12px 24px;
                    border: none;
                    border-radius: 8px;
                    font-size: 14px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                    text-decoration: none;
                    font-family: inherit;
                }
                
                .btn-print {
                    background: #ffffff;
                    color: #2c3e50;
                    border: 1px solid #e0e7ef;
                }
                
                .btn-print:hover {
                    background: #f8fafc;
                    transform: translateY(-2px);
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                }
                
                .btn-close {
                    background: #ffffff;
                    color: #2c3e50;
                    border: 1px solid #e0e7ef;
                }
                
                .btn-close:hover {
                    background: #f8fafc;
                    transform: translateY(-2px);
                }
                
                .cs-invoice {
                    max-width: 1000px;
                    margin: 0 auto;
                    background: #ffffff;
                    border: 1px solid #eaeef2;
                    border-radius: 16px;
                    padding: 40px;
                    box-shadow: 0 20px 40px rgba(0,0,0,0.08);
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
                    border-bottom: 2px solid #f0f4f8;
                    overflow: hidden;
                    min-height: 120px;
                }
                
                /* Company Info - Left Column */
                .cs-company-info {
                    float: left;
                    width: 50%;
                    min-height: 100px;
                }
                
                .cs-logo {
                    margin-bottom: 12px;
                }
                
                .cs-logo img {
                    max-height: 70px;
                    max-width: 220px;
                    object-fit: contain;
                }
                
                .cs-company-details {
                    color: #4a5a6e;
                    font-size: 13px;
                    line-height: 1.7;
                }
                
                /* Invoice Details - Right Column */
                .cs-invoice-details {
                    float: right;
                    width: 45%;
                    text-align: right;
                    min-height: 100px;
                }
                
                .status-badge {
                    display: inline-block;
                    padding: 8px 20px;
                    background-color: #2ad19d;
                    color: #ffffff;
                    font-weight: 700;
                    text-transform: uppercase;
                    border-radius: 40px;
                    font-size: 12px;
                    letter-spacing: 0.8px;
                    margin-bottom: 15px;
                    border: none;
                }
                
                .status-paid {
                    background-color: #2ad19d;
                }
                
                .status-pending {
                    background-color: #fbbf24;
                    color: #1e293b;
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
                    margin-bottom: 8px;
                }
                
                .invoice-meta .label {
                    font-weight: 600;
                    color: #1e293b;
                    display: inline-block;
                    min-width: 85px;
                    font-size: 13px;
                }
                
                .invoice-meta .value {
                    color: #4a5a6e;
                    font-size: 13px;
                }
                
                /* Billing Section */
                .cs-billing-section {
                    width: 100%;
                    margin-bottom: 30px;
                    padding-bottom: 20px;
                    border-bottom: 2px solid #f0f4f8;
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
                    margin-top: 8px;
                    color: #4a5a6e;
                    font-size: 13px;
                    line-height: 1.7;
                }
                
                .cs-section-title {
                    font-weight: 700;
                    color: #1e293b;
                    font-size: 14px;
                    margin-bottom: 8px;
                    display: block;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                
                /* Table */
                .cs-table {
                    width: 100%;
                    margin-bottom: 30px;
                }
                
                .cs-table table {
                    width: 100%;
                    border-collapse: collapse;
                }
                
                .cs-table th {
                    background: #f8fafd;
                    padding: 15px 12px;
                    text-align: left;
                    font-weight: 700;
                    color: #1e293b;
                    border-bottom: 2px solid #e2e8f0;
                    font-size: 12px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                
                .cs-table td {
                    padding: 14px 12px;
                    border-bottom: 1px solid #edf2f7;
                    color: #4a5a6e;
                    font-size: 13px;
                }
                
                .cs-focus_bg {
                    background-color: #f8fafd;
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
                    margin-bottom: 30px;
                    padding-top: 10px;
                    overflow: hidden;
                }
                
                .cs-totals table {
                    width: 100%;
                    border-collapse: collapse;
                }
                
                .cs-totals td {
                    padding: 8px 0;
                }
                
                .cs-totals .label {
                    text-align: right;
                    padding-right: 25px;
                    font-weight: 600;
                    color: #1e293b;
                    font-size: 13px;
                }
                
                .cs-totals .amount {
                    text-align: right;
                    width: 130px;
                    font-weight: 600;
                    color: #1e293b;
                    font-size: 13px;
                }
                
                .cs-totals .total-row {
                    border-top: 2px solid #e2e8f0;
                }
                
                .cs-totals .total-row td {
                    padding-top: 15px;
                    font-size: 16px;
                }
                
                .cs-totals .total-row .label,
                .cs-totals .total-row .amount {
                    font-weight: 800;
                    color: #0f172a;
                    font-size: 16px;
                }
                
                /* Signature Section */
                .cs-signature-section {
                    width: 100%;
                    margin-top: 30px;
                    padding-top: 25px;
                    border-top: 2px solid #f0f4f8;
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
                    max-width: 160px;
                    margin-bottom: 8px;
                }
                
                .signature-img img {
                    max-width: 100%;
                    max-height: 60px;
                    object-fit: contain;
                }
                
                /* Footer */
                .cs-footer {
                    text-align: center;
                    margin-top: 30px;
                    padding-top: 25px;
                    border-top: 2px solid #f0f4f8;
                    color: #7e8b9c;
                    font-size: 12px;
                }
                
                /* Notes */
                .cs-notes {
                    margin-top: 20px;
                    padding: 20px;
                    background-color: #f8fafd;
                    border-radius: 10px;
                    color: #4a5a6e;
                    border-left: 4px solid #2ad19d;
                }
                
                .cs-secondary_color {
                    color: #6b7a8f;
                }
                
                .cs-semi_bold {
                    font-weight: 600;
                }
                
                .cs-primary_color {
                    color: #1e293b;
                }
                
                .clear-both {
                    clear: both;
                }
                
                /* Invoice Title */
                .invoice-main-title {
                    text-align: center;
                    margin-bottom: 25px;
                }
                
                .invoice-main-title h1 {
                    font-size: 36px;
                    color: #1e293b;
                    font-weight: 800;
                    letter-spacing: 2px;
                    text-transform: uppercase;
                    margin: 0;
                    padding: 0;
                }
                
                .title-underline {
                    width: 100px;
                    height: 4px;
                    background: linear-gradient(90deg, #2ad19d, #667eea);
                    margin: 12px auto 0 auto;
                    border-radius: 4px;
                }
                
                @media print {
                    body {
                        background: white;
                        padding: 0;
                    }
                    .action-bar {
                        display: none;
                    }
                    .cs-invoice {
                        box-shadow: none;
                        border: 1px solid #ddd;
                    }
                }
            </style>
        </head>
        <body>
            <div class="invoice-wrapper mt-4 mb-4">
                <!-- Action Buttons for Browser -->
                <div class="action-bar">
                    <button class="btn btn-print" onclick="window.print()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <path d="M6 9V3h12v6"/>
                            <rect x="6" y="15" width="12" height="6" rx="2"/>
                        </svg>
                        Print Invoice
                    </button>
                    <a class="btn btn-close" href="invoice.php">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"/>
                            <line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                        Back
                    </a>
                </div>
                
                <!-- INVOICE TITLE - Centered H1 -->
                <div class="invoice-main-title">
                    <h1>INVOICE</h1>
                    <div class="title-underline"></div>
                </div>
                
                <div class="cs-invoice">
                    <!-- HEADER: Company Info Left, Invoice Details Right -->
                    <div class="cs-header clearfix">
                        <!-- Left Column: Company Info -->
                        <div class="cs-company-info">
                            <div class="cs-logo">
                                ' . (!empty($tenant['logo_url']) ? 
                                    '<img src="' . htmlspecialchars($tenant['logo_url']) . '" alt="' . htmlspecialchars($tenantName) . ' Logo">' : 
                                    '<h2 style="font-size: 24px; color: #1e293b; margin: 0 0 5px 0;">' . htmlspecialchars($tenantName) . '</h2>'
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

        // Add discount row if discount exists
        if ($discount > 0) {
            $html .= '<tr>
                                <td style="width: 70%;"></td>
                                <td class="label">Discount:</td>
                                <td class="amount">-$' . number_format($discount, 2) . '</td>
                            </tr>';
        }
        
        // Add tax row if tax exists
        if ($tax > 0) {
            $html .= '<tr>
                                <td style="width: 70%;"></td>
                                <td class="label">Tax (' . $taxRate . '%):</td>
                                <td class="amount">$' . number_format($tax, 2) . '</td>
                            </tr>';
        }
        
        // Always add total row
        $html .= '<tr class="total-row">
                                <td style="width: 70%;"></td>
                                <td class="label cs-semi_bold">Total:</td>
                                <td class="amount cs-semi_bold">$' . number_format($total, 2) . '</td>
                            </tr>';
        
        // Add payment rows if amount paid exists
        if ($amountPaid > 0) {
            $html .= '<tr>
                                <td style="width: 70%;"></td>
                                <td class="label">Amount Paid:</td>
                                <td class="amount">-$' . number_format($amountPaid, 2) . '</td>
                            </tr>';
            
            if ($amountDue > 0 && $amountDue < $total) {
                $html .= '<tr>
                                    <td style="width: 70%;"></td>
                                    <td class="label cs-semi_bold">Amount Due:</td>
                                    <td class="amount cs-semi_bold">$' . number_format($amountDue, 2) . '</td>
                                </tr>';
            }
        }

        // Close the totals table
        $html .= '</table>
                    </div>';
        
        // Add notes if they exist
        if (!empty($invoice['notes'])) {
            $html .= '<div class="cs-notes">
                            <span class="cs-semi_bold cs-primary_color">Notes:</span><br>
                            <span class="cs-secondary_color">' . nl2br(htmlspecialchars($invoice['notes'])) . '</span>
                        </div>';
        }
        
        // Add signature section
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
                        <p style="font-size: 11px; margin-top: 6px;">This is a computer generated invoice. No signature is required.</p>
                    </div>
                </div>
            </div>
            
            <script>
                // Add keyboard shortcut for printing (Ctrl+P)
                document.addEventListener(\'keydown\', function(e) {
                    if ((e.ctrlKey || e.metaKey) && e.key === \'p\') {
                        e.preventDefault();
                        window.print();
                    }
                });
            </script>
        </body>
        </html>';
        return $html;
}
?>