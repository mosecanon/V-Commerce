<?php
require_once '../../inc/dbconn.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class InvoiceHandler {
    private $pdo;
    private $tenant_id;
    
    public function __construct($pdo, $tenant_id = null) {
        $this->pdo = $pdo;
        $this->tenant_id = $tenant_id ?? ($_SESSION['tenant_id'] ?? 1);
    }
    
    /**
     * Get invoice data with all related information
     */
    public function getInvoiceData($invoice_id) {
        // Get tenant/company information
        $stmt = $this->pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
        $stmt->execute([$this->tenant_id]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tenant) {
            throw new Exception('Tenant information not found');
        }

        // Get invoice with customer details
        $stmt = $this->pdo->prepare("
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
        
        $stmt->execute([$invoice_id, $this->tenant_id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$invoice) {
            throw new Exception('Invoice not found');
        }

        // Get invoice items
        $stmt = $this->pdo->prepare("
            SELECT * FROM invoice_items 
            WHERE invoice_id = ? 
            ORDER BY id
        ");
        $stmt->execute([$invoice_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'tenant' => $tenant,
            'invoice' => $invoice,
            'items' => $items
        ];
    }
    
    /**
     * Generate stunning HTML for invoice (used for both preview and PDF)
     */
    public function generateStunningHTML($invoice, $items, $tenant) {
        // Prepare customer information
        $customerName = $invoice['customer_type'] === 'business' 
            ? $invoice['business_name'] 
            : trim($invoice['first_name'] . ' ' . $invoice['last_name']);
        
        if (empty($customerName)) {
            $customerName = $invoice['customer_name'] ?? 'Valued Customer';
        }

        // Build customer address
        $customerAddress = [];
        if (!empty($invoice['address_line1'])) $customerAddress[] = htmlspecialchars($invoice['address_line1']);
        if (!empty($invoice['address_line2'])) $customerAddress[] = htmlspecialchars($invoice['address_line2']);
        
        $cityLine = '';
        if (!empty($invoice['city'])) $cityLine .= $invoice['city'];
        if (!empty($invoice['county'])) $cityLine .= (!empty($cityLine) ? ', ' : '') . $invoice['county'];
        if (!empty($invoice['postal_code'])) $cityLine .= (!empty($cityLine) ? ' ' : '') . $invoice['postal_code'];
        if (!empty($cityLine)) $customerAddress[] = htmlspecialchars($cityLine);
        if (!empty($invoice['country'])) $customerAddress[] = htmlspecialchars($invoice['country']);
        
        $customerAddressHTML = !empty($customerAddress) ? implode('<br>', $customerAddress) : '';
        
        // Prepare tenant information
        $tenantName = $tenant['company_name'] ?? $tenant['name'] ?? 'Your Company';
        $tenantAddress = [];
        if (!empty($tenant['address'])) $tenantAddress[] = htmlspecialchars($tenant['address']);
        
        $tenantCityLine = '';
        if (!empty($tenant['city'])) $tenantCityLine .= $tenant['city'];
        if (!empty($tenant['state']) || !empty($tenant['adress'])) {
            $state = $tenant['state'] ?? $tenant['adress'] ?? '';
            $tenantCityLine .= (!empty($tenantCityLine) ? ', ' : '') . $state;
        }
        if (!empty($tenant['postal_code'])) $tenantCityLine .= (!empty($tenantCityLine) ? ' ' : '') . $tenant['postal_code'];
        if (!empty($tenantCityLine)) $tenantAddress[] = htmlspecialchars($tenantCityLine);
        if (!empty($tenant['country'])) $tenantAddress[] = htmlspecialchars($tenant['country']);
        
        $tenantAddressHTML = !empty($tenantAddress) ? implode('<br>', $tenantAddress) : '';
        
        // Generate items HTML
        $itemsHTML = '';
        foreach ($items as $index => $item) {
            $rowBg = $index % 2 === 0 ? '#fafbfc' : '#ffffff';
            $itemsHTML .= "
                <tr style='background-color: {$rowBg};'>
                    <td style='padding: 16px; border-bottom: 1px solid #e8eaed; font-size: 14px;'>" . htmlspecialchars($item['description']) . "</td>
                    <td style='padding: 16px; border-bottom: 1px solid #e8eaed; text-align: center; font-size: 14px; color: #5f6368;'>{$item['quantity']}</td>
                    <td style='padding: 16px; border-bottom: 1px solid #e8eaed; text-align: right; font-size: 14px; color: #5f6368;'>$" . number_format($item['unit_price'], 2) . "</td>
                    <td style='padding: 16px; border-bottom: 1px solid #e8eaed; text-align: center; font-size: 14px; color: #5f6368;'>{$item['tax_rate']}%</td>
                    <td style='padding: 16px; border-bottom: 1px solid #e8eaed; text-align: right; font-weight: 600; font-size: 14px; color: #202124;'>$" . number_format($item['amount'], 2) . "</td>
                </tr>
            ";
        }

        // Status colors
        $statusColors = [
            'paid' => ['bg' => '#e6f4ea', 'text' => '#137333'],
            'pending' => ['bg' => '#fef7e0', 'text' => '#ea8600'],
            'overdue' => ['bg' => '#fce8e6', 'text' => '#c5221f'],
            'draft' => ['bg' => '#f1f3f4', 'text' => '#5f6368'],
            'cancelled' => ['bg' => '#f1f3f4', 'text' => '#5f6368'],
            'partial' => ['bg' => '#e8f0fe', 'text' => '#1967d2']
        ];
        $statusColor = $statusColors[$invoice['status']] ?? $statusColors['pending'];

        // Generate the complete HTML
        $html = '
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</title>
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                    background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
                    min-height: 100vh;
                    padding: 40px 20px;
                    color: #202124;
                    line-height: 1.6;
                }
                
                .invoice-wrapper {
                    max-width: 1000px;
                    margin: 0 auto;
                }
                
                .invoice-container {
                    background: white;
                    border-radius: 24px;
                    overflow: hidden;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
                }
                
                /* Header with Gradient */
                .invoice-header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    padding: 48px 40px;
                    border-radius: 24px 24px 0 0;
                    box-shadow: 0 4px 20px rgba(102, 126, 234, 0.15);
                }
                
                .header-content {
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-start;
                }
                
                .invoice-title h1 {
                    margin: 0;
                    font-size: 48px;
                    font-weight: 700;
                    color: white;
                    letter-spacing: -0.03em;
                }
                
                .invoice-title p {
                    margin: 10px 0 0 0;
                    color: rgba(255,255,255,0.95);
                    font-size: 18px;
                    font-weight: 500;
                }
                
                .date-box {
                    background: rgba(255,255,255,0.15);
                    backdrop-filter: blur(10px);
                    padding: 20px 24px;
                    border-radius: 16px;
                    display: inline-block;
                    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
                }
                
                .date-box p {
                    margin: 0;
                    color: rgba(255,255,255,0.85);
                    font-size: 11px;
                    font-weight: 600;
                    text-transform: uppercase;
                    letter-spacing: 0.05em;
                }
                
                .date-box .date-value {
                    margin: 6px 0 16px 0;
                    color: white;
                    font-size: 16px;
                    font-weight: 600;
                }
                
                .date-box .date-value:last-child {
                    margin-bottom: 0;
                }
                
                /* Main Content */
                .invoice-content {
                    padding: 48px 40px;
                }
                
                /* Info Grid */
                .info-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 32px;
                    margin-bottom: 48px;
                }
                
                .info-card {
                    background: linear-gradient(135deg, #f8f9fa 0%, #e8eaed 100%);
                    padding: 28px;
                    border-radius: 16px;
                    border-left: 5px solid;
                    box-shadow: 0 2px 12px rgba(0,0,0,0.04);
                }
                
                .info-card.from {
                    border-left-color: #667eea;
                }
                
                .info-card.to {
                    border-left-color: #764ba2;
                }
                
                .info-label {
                    margin: 0 0 16px 0;
                    font-size: 11px;
                    text-transform: uppercase;
                    letter-spacing: 0.1em;
                    color: #5f6368;
                    font-weight: 700;
                }
                
                .info-name {
                    margin: 0 0 12px 0;
                    font-size: 20px;
                    color: #202124;
                    font-weight: 700;
                }
                
                .info-details {
                    margin: 0;
                    font-size: 14px;
                    line-height: 1.8;
                    color: #5f6368;
                }
                
                .info-contact {
                    margin: 12px 0 0 0;
                    font-size: 14px;
                }
                
                .info-contact.email {
                    color: #667eea;
                    font-weight: 500;
                }
                
                .info-contact.phone {
                    color: #5f6368;
                }
                
                /* Table */
                .table-container {
                    border-radius: 16px;
                    overflow: hidden;
                    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
                    margin-bottom: 40px;
                }
                
                table {
                    width: 100%;
                    border-collapse: collapse;
                }
                
                th {
                    background: linear-gradient(180deg, #f8f9fa 0%, #e8eaed 100%);
                    padding: 20px 16px;
                    text-align: left;
                    font-size: 12px;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.08em;
                    color: #5f6368;
                    border-bottom: 3px solid #667eea;
                }
                
                th.text-right {
                    text-align: right;
                }
                
                th.text-center {
                    text-align: center;
                }
                
                /* Totals */
                .totals-wrapper {
                    display: flex;
                    justify-content: flex-end;
                    margin-bottom: 40px;
                }
                
                .totals-box {
                    width: 400px;
                    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
                    padding: 32px;
                    border-radius: 16px;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
                }
                
                .total-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 10px 0;
                    font-size: 15px;
                    border-bottom: 1px solid #e8eaed;
                }
                
                .total-label {
                    color: #5f6368;
                    font-weight: 500;
                }
                
                .total-value {
                    font-weight: 600;
                    color: #202124;
                }
                
                .total-row.discount .total-value {
                    color: #c5221f;
                }
                
                .grand-total {
                    margin-top: 16px;
                    padding-top: 16px;
                    border-top: 3px solid #667eea;
                }
                
                .grand-total .total-label {
                    font-weight: 700;
                    color: #202124;
                    font-size: 18px;
                }
                
                .grand-total .total-value {
                    font-weight: 700;
                    color: #667eea;
                    font-size: 28px;
                }
                
                .payment-row {
                    margin-top: 16px;
                    padding-top: 16px;
                    border-top: 1px solid #e8eaed;
                }
                
                .payment-row .total-value.paid {
                    color: #137333;
                }
                
                .payment-row .total-value.due {
                    color: #ea8600;
                    font-size: 22px;
                }
                
                /* Notes */
                .notes-section {
                    margin-bottom: 32px;
                    padding: 24px 28px;
                    background: linear-gradient(135deg, #f8f9fa 0%, #e8eaed 100%);
                    border-left: 5px solid #667eea;
                    border-radius: 12px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
                }
                
                .notes-title {
                    margin: 0 0 12px 0;
                    font-size: 12px;
                    text-transform: uppercase;
                    color: #5f6368;
                    font-weight: 700;
                    letter-spacing: 0.08em;
                }
                
                .notes-content {
                    margin: 0;
                    font-size: 14px;
                    line-height: 1.8;
                    color: #202124;
                }
                
                /* Payment Terms & Status */
                .info-footer {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 24px;
                    margin-bottom: 32px;
                }
                
                .term-box {
                    padding: 20px;
                    background: #ffffff;
                    border: 2px solid #e8eaed;
                    border-radius: 12px;
                }
                
                .term-label {
                    margin: 0 0 8px 0;
                    font-size: 11px;
                    text-transform: uppercase;
                    letter-spacing: 0.08em;
                    color: #5f6368;
                    font-weight: 700;
                }
                
                .term-value {
                    margin: 0;
                    font-size: 15px;
                    color: #202124;
                    font-weight: 600;
                }
                
                .status-box {
                    padding: 20px;
                    border-radius: 12px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
                }
                
                .status-label {
                    margin: 0 0 8px 0;
                    font-size: 11px;
                    text-transform: uppercase;
                    letter-spacing: 0.08em;
                    font-weight: 700;
                    opacity: 0.8;
                }
                
                .status-value {
                    margin: 0;
                    font-size: 16px;
                    font-weight: 700;
                    text-transform: uppercase;
                }
                
                /* Footer */
                .invoice-footer {
                    margin-top: 48px;
                    padding-top: 32px;
                    border-top: 2px solid #e8eaed;
                    text-align: center;
                }
                
                .footer-text {
                    margin: 0;
                    font-size: 14px;
                    color: #5f6368;
                    line-height: 1.8;
                    font-weight: 500;
                }
                
                .footer-small {
                    font-size: 12px;
                    color: #9aa0a6;
                }
                
                /* Utilities */
                .text-right { text-align: right; }
                .text-center { text-align: center; }
                
                @media print {
                    body {
                        background: white;
                        padding: 0;
                    }
                    .invoice-wrapper {
                        max-width: 100%;
                    }
                    .invoice-header {
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                }
            </style>
        </head>
        <body>
            <div class="invoice-wrapper">
                <div class="invoice-container">
                    
                    <!-- Header with Gradient -->
                    <div class="invoice-header">
                        <div class="header-content">
                            <div class="invoice-title">
                                <h1>INVOICE</h1>
                                <p>Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</p>
                            </div>
                            <div class="date-box">
                                <p>Issue Date</p>
                                <p class="date-value">' . date('M d, Y', strtotime($invoice['invoice_date'])) . '</p>
                                <p>Due Date</p>
                                <p class="date-value">' . date('M d, Y', strtotime($invoice['due_date'])) . '</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Main Content -->
                    <div class="invoice-content">
                        
                        <!-- Company and Customer Information -->
                        <div class="info-grid">
                            <div class="info-card from">
                                <p class="info-label">From</p>
                                <h3 class="info-name">' . htmlspecialchars($tenantName) . '</h3>
                                <p class="info-details">' . $tenantAddressHTML . '</p>
                                ' . (!empty($tenant['email']) ? '<p class="info-contact email"><strong>Email:</strong> ' . htmlspecialchars($tenant['email']) . '</p>' : '') . '
                                ' . (!empty($tenant['phone']) ? '<p class="info-contact phone"><strong>Phone:</strong> ' . htmlspecialchars($tenant['phone']) . '</p>' : '') . '
                                ' . (!empty($tenant['website']) ? '<p class="info-contact phone"><strong>Website:</strong> ' . htmlspecialchars($tenant['website']) . '</p>' : '') . '
                            </div>
                            <div class="info-card to">
                                <p class="info-label">Bill To</p>
                                <h3 class="info-name">' . htmlspecialchars($customerName) . '</h3>
                                ' . ($customerAddressHTML ? '<p class="info-details">' . $customerAddressHTML . '</p>' : '') . '
                                ' . (!empty($invoice['customer_email']) ? '<p class="info-contact email"><strong>Email:</strong> ' . htmlspecialchars($invoice['customer_email']) . '</p>' : '') . '
                                ' . (!empty($invoice['customer_phone']) ? '<p class="info-contact phone"><strong>Phone:</strong> ' . htmlspecialchars($invoice['customer_phone']) . '</p>' : '') . '
                            </div>
                        </div>
                        
                        <!-- Line Items Table -->
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Description</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-right">Unit Price</th>
                                        <th class="text-center">Tax</th>
                                        <th class="text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ' . $itemsHTML . '
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Totals Section -->
                        <div class="totals-wrapper">
                            <div class="totals-box">
                                <div class="total-row">
                                    <span class="total-label">Subtotal</span>
                                    <span class="total-value">$' . number_format($invoice['subtotal'] ?? 0, 2) . '</span>
                                </div>
                                <div class="total-row">
                                    <span class="total-label">Tax</span>
                                    <span class="total-value">$' . number_format($invoice['tax_amount'] ?? 0, 2) . '</span>
                                </div>';
                                
        if (($invoice['discount'] ?? 0) > 0) {
            $html .= '<div class="total-row discount">
                                    <span class="total-label">Discount</span>
                                    <span class="total-value">-$' . number_format($invoice['discount'], 2) . '</span>
                                </div>';
        }
        
        $html .= '<div class="grand-total">
                                    <div class="total-row">
                                        <span class="total-label">Total</span>
                                        <span class="total-value">$' . number_format($invoice['total_amount'] ?? 0, 2) . '</span>
                                    </div>
                                </div>';
                                
        if (($invoice['amount_paid'] ?? 0) > 0) {
            $html .= '<div class="payment-row">
                                    <div class="total-row">
                                        <span class="total-label">Amount Paid</span>
                                        <span class="total-value paid">-$' . number_format($invoice['amount_paid'], 2) . '</span>
                                    </div>
                                    <div class="total-row">
                                        <span class="total-label">Amount Due</span>
                                        <span class="total-value due">$' . number_format($invoice['amount_due'] ?? $invoice['total_amount'], 2) . '</span>
                                    </div>
                                </div>';
        }
        
        $html .= '</div>
                        </div>
                        
                        <!-- Notes -->
                        ' . (!empty($invoice['notes']) ? '
                        <div class="notes-section">
                            <h4 class="notes-title">Notes</h4>
                            <p class="notes-content">' . nl2br(htmlspecialchars($invoice['notes'])) . '</p>
                        </div>
                        ' : '') . '
                        
                        <!-- Payment Terms & Status -->
                        <div class="info-footer">
                            <div class="term-box">
                                <p class="term-label">Payment Terms</p>
                                <p class="term-value">' . ucwords(str_replace('_', ' ', $invoice['payment_terms'] ?? 'N/A')) . '</p>
                            </div>
                            <div class="status-box" style="background: ' . $statusColor['bg'] . ';">
                                <p class="status-label" style="color: ' . $statusColor['text'] . ';">Status</p>
                                <p class="status-value" style="color: ' . $statusColor['text'] . ';">' . strtoupper($invoice['status'] ?? 'PENDING') . '</p>
                            </div>
                        </div>
                        
                        <!-- Footer -->
                        <div class="invoice-footer">
                            <p class="footer-text">
                                Thank you for your business!<br>
                                <span class="footer-small">This invoice was generated on ' . date('M d, Y') . '</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>';
        
        return $html;
    }
}
?>