<?php
/**
 * Veen Africa Invoice Generator
 * Dark Theme — Centered Layout — Redis Cached — Auto-Save — Analytics
 */

require_once 'inc/dbconn.php';
require_once 'inc/redis.php';
require_once 'inc/analytics.php';

// Session required for analytics tracking
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Track page view
$analytics = new InvoiceAnalytics($pdo);
$analytics->track('page_view', [
    'page'     => 'invoice_generator',
    'referrer' => $_SERVER['HTTP_REFERER'] ?? ''
]);

// ─── FETCH RECENT INVOICES (Redis Cached, max 5) ───
$recentInvoices = [];
$user_ip = $_SERVER['REMOTE_ADDR'];
$cacheKey = 'recent_invoices:' . md5($user_ip);

// Try Redis first
$recentInvoices = VeenRedis::get($cacheKey);

if ($recentInvoices === null) {
    try {
        $stmt = $pdo->prepare("SELECT id, invoice_number, client_name, total_amount, currency_symbol, status, invoice_date, created_at 
                    FROM invoices WHERE ip_address = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_ip]);
        $recentInvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Cache for 1 hour
        VeenRedis::set($cacheKey, $recentInvoices, 3600);
        
        // Auto-cleanup: keep only 5 in database for this IP
        $pdo->prepare("DELETE FROM invoices WHERE ip_address = ? AND id NOT IN (
            SELECT id FROM (SELECT id FROM invoices WHERE ip_address = ? ORDER BY created_at DESC LIMIT 5) as tmp
        )")->execute([$user_ip, $user_ip]);
        
    } catch (PDOException $e) {
        $recentInvoices = [];
    }
}

// ─── FETCH INVOICE FOR MODAL VIEW (if ID provided) ───
$previewInvoice = null;
$previewItems = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $viewId = intval($_GET['view']);
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $stmt->execute([$viewId]);
    $previewInvoice = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($previewInvoice) {
        $itemStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order");
        $itemStmt->execute([$viewId]);
        $previewItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<?php include 'inc/navigation.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="canonical" href="<?= htmlspecialchars($site_url . 'generate-invoice') ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Free Invoice Generator Online | Create & Download PDF Invoices">
    <meta property="og:description" content="Create professional invoices online for free. Add your business details, calculate taxes and totals, choose a professional template, and download your PDF invoice instantly.">
    <meta property="og:url" content="<?= htmlspecialchars($site_url . 'generate-invoice') ?>">
    <meta property="og:image" content="https://veen.africa/images/invoice-generator-og-image.webp">
    <meta property="og:site_name" content="Veen Africa">
    <meta property="og:locale" content="en_US">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Free Invoice Generator Online | Create PDF Invoices">
    <meta name="twitter:description" content="Create professional invoices online for free and download them as PDF instantly. Built for businesses across Africa and beyond.">
    <meta name="twitter:image" content="https://veen.africa/images/invoice-generator-og-image.webp">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "WebApplication",
            "name": "Veen Africa Free Invoice Generator",
            "url": "<?= htmlspecialchars($site_url . 'generate-invoice') ?>",
            "description": "Free online invoice generator for creating professional PDF invoices for businesses across Africa and beyond.",
            "applicationCategory": "BusinessApplication",
            "operatingSystem": "Web",
            "offers": {
                "@type": "Offer",
                "price": "0",
                "priceCurrency": "USD"
            },
            "publisher": {
                "@type": "Organization",
                "name": "Veen Africa",
                "url": "https://veen.africa/"
            }
        }
    </script>
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "FAQPage",
            "mainEntity": [
                {
                    "@type": "Question",
                    "name": "Is the invoice generator free?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Yes. Veen Africa's invoice generator allows you to create professional invoices online for free and download them as PDF files."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Can I add my company logo?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Yes. You can upload your business logo and include it on your invoice."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Can I create a PDF invoice online?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Yes. You can create an invoice online and download the completed invoice as a PDF."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Does the invoice generator support different currencies?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Yes. The invoice generator supports multiple currencies for businesses serving customers in different markets."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Can businesses across Africa use the invoice generator?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Yes. The tool is designed for businesses across Africa and beyond."
                    }
                }
            ]
        }
        </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="../assets/js/modern-alerts.js?v=20261209"></script>
</head>
<body>

<!-- ==================== PAGE HEADER ==================== -->
<section class="section-dark page-header-section" style="margin-top: 60px !important; padding-top:120px;padding-bottom:30px;background:var(--bg-dark);">
    <div class="container">
        <div class="page-header animate-on-scroll">
            <div class="section-label">
                <i class="fas fa-file-invoice"></i> Free Invoicing Tool
            </div>
           <h1 style="color:#fff;">
                Free <span class="text-gradient">Invoice Generator</span>
            </h1>
            <p style="color:var(--text-secondary);max-width:560px;margin-top:12px">
                Create professional invoices online for free. Add your business and customer details,
                calculate taxes and totals, add your logo, choose a professional template, and download
                your invoice as a PDF in seconds. Built for businesses across Africa and beyond.
            </p>
        </div>
    </div>
    <br>
    <div class="invoice-trust-strip mt-8">
        <div class="trust-item">
            <i class="fas fa-check-circle"></i>
            <span>Free to Use</span>
        </div>

        <div class="trust-divider"></div>

        <div class="trust-item">
            <i class="fas fa-file-pdf"></i>
            <span>PDF Ready</span>
        </div>

        <div class="trust-divider"></div>

        <div class="trust-item">
            <i class="fas fa-globe"></i>
            <span>Multiple Currencies</span>
        </div>

        <div class="trust-divider"></div>

        <div class="trust-item">
            <i class="fas fa-user-slash"></i>
            <span>No Sign-Up</span>
        </div>
    </div>
</section>

<!-- ==================== ALERT CONTAINER ==================== -->
<div class="container" id="alertContainer" style="margin-bottom:20px;display:none">
    <div class="alert" id="alertBox">
        <i class="fas" id="alertIcon"></i>
        <div>
            <span id="alertMessage"></span>
            <div id="alertActions" style="margin-top:12px;display:flex;gap:12px;flex-wrap:wrap"></div>
        </div>
    </div>
</div>

<!-- ==================== LOADING OVERLAY ==================== -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner">
        <div class="spinner"></div>
        <p>Generating Invoice...</p>
    </div>
</div>




<!-- ==================== INVOICE GENERATOR ==================== -->
<section class="section-dark" style="padding-top:30px;padding-bottom:60px;background:var(--bg-dark);" id="createInvoice">
    <div class="container">
        <div class="invoice-layout">
            <!-- ─── FORM PANEL (Centered, Full Width Max 900px) ─── -->
            <div class="invoice-form-panel animate-on-scroll form-panel-visible">
                <form id="invoiceForm" enctype="multipart/form-data">

                    <!-- Company Details -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-building"></i> Your Company
                        </div>

                        <div class="form-grid">
                            <div class="form-group form-group-full">
                                <label>Company Logo</label>
                                <div class="logo-upload" id="logoUpload">
                                    <input type="file"
                                        name="company_logo"
                                        id="companyLogo"
                                        accept="image/*"
                                        style="display:none">
                                    <div class="logo-upload-inner"
                                        id="logoUploadInner"
                                        onclick="document.getElementById('companyLogo').click()">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <span>Click to upload logo</span>
                                        <small>JPG, PNG, GIF, WebP (max 2MB)</small>
                                    </div>
                                    <div class="logo-preview"
                                        id="logoPreview"
                                        style="display:none">
                                        <img src="" alt="Logo preview" id="logoPreviewImg">
                                        <button type="button" class="logo-remove" onclick="removeLogo()">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="companyName">Company Name *</label>
                                <input type="text"
                                    name="company_name"
                                    id="companyName"
                                    required
                                    placeholder="e.g. Veen Africa">
                            </div>

                            <div class="form-group">
                                <label for="invoicePrefix">Invoice Prefix</label>
                                <input type="text"
                                    name="invoice_prefix"
                                    id="invoicePrefix"
                                    maxlength="10"
                                    placeholder="e.g. VEEN">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="companyAddress">Business Address</label>
                                <textarea name="company_address"
                                        id="companyAddress"
                                        rows="2"
                                        placeholder="e.g. Nairobi, Kenya"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="companyEmail">Email</label>
                                <input type="email"
                                    name="company_email"
                                    id="companyEmail"
                                    placeholder="e.g. billing@company.com">
                            </div>

                            <div class="form-group">
                                <label for="companyPhone">Phone</label>
                                <input type="tel"
                                    name="company_phone"
                                    id="companyPhone"
                                    placeholder="e.g. +254 712 345 678">
                            </div>
                        </div>
                    </div>

                    <!-- Client Details -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-user"></i> Bill To
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="clientName">Client Name *</label>
                                <input type="text"
                                    name="client_name"
                                    id="clientName"
                                    required
                                    placeholder="e.g. ABC Company Ltd">
                            </div>

                            <div class="form-group">
                                <label for="clientEmail">Client Email</label>
                                <input type="email"
                                    name="client_email"
                                    id="clientEmail"
                                    placeholder="e.g. client@example.com">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="clientAddress">Client Address</label>
                                <textarea name="client_address"
                                        id="clientAddress"
                                        rows="2"
                                        placeholder="e.g. Client billing address"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="clientPhone">Client Phone</label>
                                <input type="tel"
                                    name="client_phone"
                                    id="clientPhone"
                                    placeholder="e.g. +254 700 000 000">
                            </div>
                        </div>
                    </div>

                    <!-- Invoice Details -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-file-invoice"></i> Invoice Details
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="invoiceDate">Invoice Date *</label>
                                <input type="date" name="invoice_date" id="invoiceDate" required value="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <div class="form-group">
                                <label for="dueDate">Due Date *</label>
                                <input type="date" name="due_date" id="dueDate" required value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                            </div>

                            <div class="form-group">
                                <label for="currency">Currency</label>
                                <select name="currency" id="currency">
                                    <option value='{"code":"USD","symbol":"$"}'>USD ($)</option>
                                    <option value='{"code":"KES","symbol":"KSh"}'>Kenyan Shilling (KSh)</option>
                                    <option value='{"code":"NGN","symbol":"₦"}'>Nigerian Naira (₦)</option>
                                    <option value='{"code":"ZAR","symbol":"R"}'>South African Rand (R)</option>
                                    <option value='{"code":"UGX","symbol":"USh"}'>Ugandan Shilling (USh)</option>
                                    <option value='{"code":"TZS","symbol":"TSh"}'>Tanzanian Shilling (TSh)</option>
                                    <option value='{"code":"GHS","symbol":"GH₵"}'>Ghana Cedi (GH₵)</option>
                                    <option value='{"code":"EUR","symbol":"€"}'>Euro (€)</option>
                                    <option value='{"code":"GBP","symbol":"£"}'>British Pound (£)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status">
                                    <option value="draft">Draft</option>
                                    <option value="sent">Sent</option>
                                    <option value="paid">Paid</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Invoice Items - Mobile-Friendly Block Layout -->
                    <div class="form-section" id="itemsSection">
                        <div class="form-section-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                            <span>
                                <i class="fas fa-list"></i> Items
                            </span>
                            <button type="button" class="btn btn-sm btn-primary" onclick="addItemRow()">
                                <i class="fas fa-plus"></i> Add Item
                            </button>
                        </div>

                        <div class="items-container" id="itemsContainer">
                            <!-- Initial item row -->
                            <div class="item-row-block" data-item-index="1">
                                <div class="item-row-header">
                                    <span class="item-row-number">Item #1</span>
                                    <button type="button" class="btn-icon-remove" onclick="removeItemRow(this)" title="Remove item">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                                <div class="item-row-body">
                                    <div class="item-field-group">
                                        <label>Description</label>
                                        <input type="text" name="item_description[]" placeholder="e.g. Website Design" class="item-desc">
                                    </div>
                                    <div class="item-field-group">
                                        <label>Details</label>
                                        <input type="text" name="item_details[]" placeholder="e.g. Full responsive website" class="item-detail">
                                    </div>
                                    <div class="item-row-grid">
                                        <div class="item-field-group">
                                            <label>Qty</label>
                                            <input type="number" name="item_quantity[]" value="1" min="1" step="1" class="item-qty" onchange="calculateRow(this)">
                                        </div>
                                        <div class="item-field-group">
                                            <label>Price</label>
                                            <input type="number" name="item_price[]" placeholder="0.00" min="0" step="0.01" class="item-price" onchange="calculateRow(this)">
                                        </div>
                                        <div class="item-field-group">
                                            <label>Tax %</label>
                                            <input type="number" name="item_tax_rate[]" placeholder="0" min="0" max="100" step="0.01" class="item-tax" onchange="calculateRow(this)">
                                        </div>
                                        <div class="item-field-group">
                                            <label>Discount</label>
                                            <input type="number" name="item_discount[]" placeholder="0" min="0" step="0.01" class="item-disc" onchange="calculateRow(this)">
                                        </div>
                                    </div>
                                    <div class="item-total-display">
                                        <span>Total:</span>
                                        <strong class="item-total">0.00</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Add Item Button at Bottom -->
                        <div style="text-align:center; margin-top:16px;">
                            <button type="button" class="btn btn-primary btn-add-item-bottom" onclick="addItemRow()">
                                <i class="fas fa-plus"></i> Add Another Item
                            </button>
                            <p style="font-size:0.75rem; color:var(--text-muted); margin-top:8px;">
                                <i class="fas fa-info-circle"></i> Add all your items below
                            </p>
                        </div>
                    </div>

                    <!-- Totals & Discounts -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-calculator"></i> Totals & Discounts
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="taxRate">Global Tax/VAT Rate (%)</label>
                                <input type="number"
                                    name="tax_rate"
                                    id="taxRate"
                                    placeholder="e.g. 16"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    onchange="calculateTotals()">
                            </div>

                            <div class="form-group">
                                <label for="discountType">Discount Type</label>
                                <select name="discount_type"
                                        id="discountType"
                                        onchange="calculateTotals()">
                                    <option value="fixed">Fixed Amount</option>
                                    <option value="percentage">Percentage (%)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="discountValue">Discount Value</label>
                                <input type="number"
                                    name="discount_value"
                                    id="discountValue"
                                    placeholder="e.g. 0"
                                    min="0"
                                    step="0.01"
                                    onchange="calculateTotals()">
                            </div>
                        </div>
                    </div>

                    <!-- Amount Paid -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-calculator"></i> Amount Paid
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="amountPaid">Amount Paid</label>
                                <input type="number"
                                    name="amount_paid"
                                    id="amountPaid"
                                    placeholder="e.g. 1000"
                                    min="0"
                                    step="0.01"
                                    onchange="calculateTotals()">
                            </div>
                        </div>
                    </div>

                    <!-- Notes & Payment -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-sticky-note"></i> Notes & Payment
                        </div>

                        <div class="form-grid">
                            <div class="form-group form-group-full">
                                <label for="notes">Invoice Notes</label>
                                <textarea name="notes"
                                        id="notes"
                                        rows="3"
                                        placeholder="Add additional notes for the client"></textarea>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="paymentTerms">Payment Terms</label>
                                <input type="text"
                                    name="payment_terms"
                                    id="paymentTerms"
                                    placeholder="e.g. Net 30">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="paymentInstructions">Payment Instructions</label>
                                <textarea name="payment_instructions"
                                        id="paymentInstructions"
                                        rows="2"
                                        placeholder="e.g. Bank transfer details, M-Pesa Paybill, account number"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Invoice Template -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-palette"></i> Choose Invoice Template
                        </div>
                        <div class="template-grid" id="templateGrid">
                            <label class="template-card active" data-template="modern">
                                <input type="radio" name="template" value="modern" checked hidden>
                                <div class="template-preview">
                                    <div class="tp-header" style="background:#176FB8;height:24px;border-radius:6px 6px 0 0;"></div>
                                    <div class="tp-body" style="padding:6px;background:#ffffff;">
                                        <div style="height:3px;background:#e2e8f0;border-radius:2px;margin-bottom:4px;width:60%"></div>
                                        <div style="height:3px;background:#e2e8f0;border-radius:2px;margin-bottom:4px;width:40%"></div>
                                        <div style="height:3px;background:#176FB8;border-radius:2px;width:75%;opacity:0.4;"></div>
                                    </div>
                                </div>
                                <span class="template-name">Modern</span>
                                <span class="template-desc">Clean & Corporate Cyan</span>
                            </label>

                            <label class="template-card" data-template="premium">
                                <input type="radio" name="template" value="premium" hidden>
                                <div class="template-preview">
                                    <div class="tp-header" style="background:#0F172A;height:24px;border-radius:6px 6px 0 0;display:flex;align-items:center;justify-content:center;">
                                        <div style="height:2px;background:#B45309;width:70%;"></div>
                                    </div>
                                    <div class="tp-body" style="padding:6px;background:#FFFDF7;">
                                        <div style="height:3px;background:#B45309;border-radius:2px;margin-bottom:4px;width:55%;"></div>
                                        <div style="height:3px;background:#e2e8f0;border-radius:2px;margin-bottom:4px;width:40%"></div>
                                        <div style="height:3px;background:#B45309;border-radius:2px;width:80%;opacity:0.3;"></div>
                                    </div>
                                </div>
                                <span class="template-name">Premium</span>
                                <span class="template-desc">Executive Gold & Slate</span>
                            </label>

                            <label class="template-card" data-template="minimal">
                                <input type="radio" name="template" value="minimal" hidden>
                                <div class="template-preview">
                                    <div class="tp-body" style="padding:8px;height:100%;background:#ffffff;">
                                        <div style="height:2px;background:#334155;margin-bottom:6px;"></div>
                                        <div style="height:3px;background:#cbd5e1;border-radius:1px;margin-bottom:4px;width:60%"></div>
                                        <div style="height:3px;background:#e2e8f0;border-radius:1px;width:80%"></div>
                                    </div>
                                </div>
                                <span class="template-name">Minimal</span>
                                <span class="template-desc">Clean Monochrome & Slate</span>
                            </label>

                            <label class="template-card" data-template="corporate">
                                <input type="radio" name="template" value="corporate" hidden>
                                <div class="template-preview">
                                    <div class="tp-header" style="background:#1E3A8A;height:24px;border-radius:6px 6px 0 0;"></div>
                                    <div class="tp-body" style="padding:6px;background:#F8FAFC;border:1px solid #E2E8F0;border-top:none;height:calc(100% - 24px);">
                                        <div style="height:3px;background:#1E3A8A;border-radius:1px;margin-bottom:4px;width:50%;opacity:0.6;"></div>
                                        <div style="height:3px;background:#cbd5e1;border-radius:1px;width:70%"></div>
                                    </div>
                                </div>
                                <span class="template-name">Corporate</span>
                                <span class="template-desc">Formal Deep Navy</span>
                            </label>

                            <label class="template-card" data-template="creative">
                                <input type="radio" name="template" value="creative" hidden>
                                <div class="template-preview">
                                    <div class="tp-header" style="background:#7C3AED;height:24px;border-radius:6px 6px 0 0;"></div>
                                    <div class="tp-body" style="padding:6px;background:#FAF5FF;">
                                        <div style="height:3px;background:#7C3AED;border-radius:2px;margin-bottom:4px;width:65%;opacity:0.5;"></div>
                                        <div style="height:3px;background:#DDD6FE;border-radius:2px;width:80%"></div>
                                    </div>
                                </div>
                                <span class="template-name">Creative</span>
                                <span class="template-desc">Vibrant Purple Accent</span>
                            </label>

                            <label class="template-card" data-template="african">
                                <input type="radio" name="template" value="african" hidden>
                                <div class="template-preview">
                                    <div class="tp-header" style="background:#C2410C;height:24px;border-radius:6px 6px 0 0;"></div>
                                    <div class="tp-body" style="padding:6px;background:#FFF7ED;">
                                        <div style="height:3px;background:#C2410C;border-radius:2px;margin-bottom:4px;width:60%;opacity:0.5;"></div>
                                        <div style="height:3px;background:#FED7AA;border-radius:2px;width:75%"></div>
                                    </div>
                                </div>
                                <span class="template-name">African</span>
                                <span class="template-desc">Warm Earth & Amber</span>
                            </label>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="button" class="btn btn-glow btn-large" onclick="submitInvoice()">
                            <i class="fas fa-file-invoice"></i> Generate Invoice
                        </button>

                        <a href="<?= url('generate-quotation') ?>" target="_blank" class="quotation-cta">
                            <i class="fas fa-file-pdf"></i>
                            <span>Or create a <strong>Free Quotation PDF</strong></span>
                            <i class="fas fa-arrow-up-right-from-square" style="font-size:10px;opacity:0.5;"></i>
                        </a>

                        <button type="button" class="btn btn-secondary btn-large" onclick="loadDraft()">
                            <i class="fas fa-folder-open"></i> Load Draft
                        </button>

                        <button type="button" class="btn btn-danger btn-large" onclick="clearDraft()">
                            <i class="fas fa-trash"></i> Clear Draft
                        </button>

                        <button type="button" class="btn btn-secondary btn-large" onclick="resetForm()">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</section>




<!-- ==================== ONLINE INVOICING ==================== -->
<section class="invoice-seo-section invoice-benefits-section">
    <div class="container invoice-content-container">

        <div class="seo-heading">
            <div class="section-label">
                <i class="fas fa-bolt"></i> Online Invoicing
            </div>

            <h2>
                Create Professional Invoices
                <span class="text-gradient">In Seconds</span>
            </h2>

            <p class="seo-intro">
                Simple, professional invoicing for businesses, freelancers and
                entrepreneurs across Africa and beyond.
            </p>
        </div>

        <div class="invoice-benefit-grid">

            <div class="invoice-benefit-card">
                <div class="benefit-icon">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <h3>Professional Invoices</h3>
                <p>
                    Create clean, professional invoices with your company details,
                    customer information, products, services, taxes and payment terms.
                </p>
            </div>

            <div class="invoice-benefit-card">
                <div class="benefit-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <h3>Download PDF Invoices</h3>
                <p>
                    Generate your invoice online and download a polished PDF that
                    is ready to send to your customer or keep for your records.
                </p>
            </div>

            <div class="invoice-benefit-card">
                <div class="benefit-icon">
                    <i class="fas fa-coins"></i>
                </div>
                <h3>Multiple Currencies</h3>
                <p>
                    Create invoices using currencies including KSh, USD, NGN, ZAR,
                    UGX, TZS, GHS, EUR and GBP for customers in different markets.
                </p>
            </div>

            <div class="invoice-benefit-card">
                <div class="benefit-icon">
                    <i class="fas fa-calculator"></i>
                </div>
                <h3>Taxes & Discounts</h3>
                <p>
                    Add taxes, VAT, discounts and payments while the invoice totals
                    are calculated automatically as you build your invoice.
                </p>
            </div>

            <div class="invoice-benefit-card">
                <div class="benefit-icon">
                    <i class="fas fa-cloud-arrow-up"></i>
                </div>
                <h3>Save Your Draft</h3>
                <p>
                    Your invoice information can be saved as a draft in your browser
                    so you can continue working without starting again.
                </p>
            </div>

            <div class="invoice-benefit-card">
                <div class="benefit-icon">
                    <i class="fas fa-globe-africa"></i>
                </div>
                <h3>Built for African Businesses</h3>
                <p>
                    Designed for freelancers, consultants, agencies, retailers,
                    service providers and growing businesses across Africa.
                </p>
            </div>

        </div>

        <div class="seo-description">
            <p>
                Veen Africa's free invoice generator makes it easy to create
                professional invoices online without complicated accounting software.
                Add your business information, customer details, products or services,
                taxes, discounts, payment terms and payment instructions, then generate
                a professional PDF invoice in seconds.
            </p>

            <p>
                Whether you are a freelancer sending your first invoice, a consultant
                billing a client, a retailer selling products, an agency managing
                projects or an established business serving customers across Africa,
                the invoice generator provides a simple way to prepare professional
                invoices online.
            </p>
        </div>

    </div>
</section>

<!-- ==================== RECENT INVOICES ==================== -->
<?php if (!empty($recentInvoices)): ?>
<section class="section-dark" style="padding-top:40px;padding-bottom:60px;background:var(--bg-dark-alt);" id="recentInvoices">
    <div class="container">
        <div class="section-header animate-on-scroll" style="margin-bottom:32px">
            <div class="section-label"><i class="fas fa-history"></i> Recent</div>
            <h2 style="color:#fff;">Recently Generated <span class="text-gradient">Invoices</span></h2>
        </div>
        <div class="recent-invoices animate-on-scroll">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>Invoice #</th><th>Client</th><th>Date</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentInvoices as $inv): ?>
                        <tr>
                            <td><strong style="color:#fff;"><?php echo htmlspecialchars($inv['invoice_number']); ?></strong></td>
                            <td style="color:var(--text-secondary);"><?php echo htmlspecialchars($inv['client_name']); ?></td>
                            <td style="color:var(--text-secondary);"><?php echo date('M d, Y', strtotime($inv['invoice_date'])); ?></td>
                            <td><strong style="color:#fff;"><?php echo $inv['currency_symbol'] . number_format($inv['total_amount'], 2); ?></strong></td>
                            <td><span class="status-badge status-<?php echo $inv['status']; ?>"><?php echo ucfirst($inv['status']); ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= url('view-invoice/' . $inv['id'] . '?view=true') ?>" class="btn-icon-sm" title="View"><i class="fas fa-eye"></i></a>
                                    <a href="<?= url('view-invoice/' . $inv['id'] . '?download=true') ?>" class="btn-icon-sm" title="PDF" target="_blank"><i class="fas fa-file-pdf"></i></a>
                                    <button type="button" class="btn-icon-sm" onclick="copyInvoiceLink(<?php echo $inv['id']; ?>)" title="Copy Link"><i class="fas fa-link"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ==================== FAQ SECTION ==================== -->
<section class="invoice-seo-section invoice-faq-section">
    <div class="container invoice-content-container">

        <div class="seo-heading">
            <div class="section-label">
                <i class="fas fa-circle-question"></i> Frequently Asked Questions
            </div>

            <h2>
                Invoice Generator
                <span class="text-gradient">FAQs</span>
            </h2>

            <p class="seo-intro">
                Everything you need to know about creating professional invoices online.
            </p>
        </div>

        <div class="faq-list">

            <div class="faq-item active">
                <button type="button" class="faq-question">
                    <span>
                        <i class="fas fa-question-circle"></i>
                        Is the invoice generator free?
                    </span>
                    <i class="fas fa-chevron-down faq-chevron"></i>
                </button>

                <div class="faq-answer">
                    <p>
                        Yes. Veen Africa's invoice generator allows you to create
                        professional invoices online for free and download them as
                        PDF files.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>
                        <i class="fas fa-image"></i>
                        Can I add my company logo?
                    </span>
                    <i class="fas fa-chevron-down faq-chevron"></i>
                </button>

                <div class="faq-answer">
                    <p>
                        Yes. You can upload your business logo and include it on
                        your invoice to create a more professional and branded
                        document.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>
                        <i class="fas fa-file-pdf"></i>
                        Can I create a PDF invoice online?
                    </span>
                    <i class="fas fa-chevron-down faq-chevron"></i>
                </button>

                <div class="faq-answer">
                    <p>
                        Yes. Enter your invoice information using the online generator,
                        choose your preferred template and download the completed
                        invoice as a PDF.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>
                        <i class="fas fa-coins"></i>
                        Does the invoice generator support different currencies?
                    </span>
                    <i class="fas fa-chevron-down faq-chevron"></i>
                </button>

                <div class="faq-answer">
                    <p>
                        Yes. The generator supports multiple currencies, making it
                        suitable for businesses working with customers in Kenya,
                        Africa and international markets.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>
                        <i class="fas fa-globe-africa"></i>
                        Can businesses across Africa use the invoice generator?
                    </span>
                    <i class="fas fa-chevron-down faq-chevron"></i>
                </button>

                <div class="faq-answer">
                    <p>
                        Yes. The tool is designed for businesses across Africa and
                        beyond, including freelancers, agencies, retailers,
                        consultants, service providers and entrepreneurs.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>
                        <i class="fas fa-calculator"></i>
                        Can I add tax and discounts to an invoice?
                    </span>
                    <i class="fas fa-chevron-down faq-chevron"></i>
                </button>

                <div class="faq-answer">
                    <p>
                        Yes. You can add tax rates, item-level discounts and an
                        overall invoice discount. The generator automatically
                        calculates the invoice totals.
                    </p>
                </div>
            </div>

        </div>

    </div>
</section>



<?php include 'inc/footer.php'; ?>

<style>
    /* ─── DARK THEME VARIABLES ─── */
    :root {
        --bg-dark: #0A0A0F;
        --bg-dark-alt: #0f0f16;
        --bg-card: rgba(255,255,255,0.03);
        --border-light: rgba(255,255,255,0.08);
        --border-light-hover: rgba(255,255,255,0.15);
        --text-primary: #F0F0F5;
        --text-secondary: #A0A0B0;
        --text-muted: #606070;
        --shadow-card-light: 0 4px 24px rgba(0,0,0,0.3);
        --gradient-primary: linear-gradient(135deg, #6A47ED 0%, #8B6CF6 100%);
        --gradient-accent: linear-gradient(135deg, #00D4AA 0%, #00B894 100%);
    }

    /* ─── PAGE HEADER ─── */
    .page-header { text-align: center; max-width: 640px; margin: 0 auto; }

    /* ─── ALERTS ─── */
    .alert {
        padding: 16px 20px;
        border-radius: 12px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 0.9375rem;
        line-height: 1.5;
    }
    .alert-success {
        background: rgba(0, 212, 170, 0.1);
        border: 1px solid rgba(0, 212, 170, 0.2);
        color: var(--accent);
    }
    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid rgba(239, 68, 68, 0.2);
        color: #EF4444;
    }
    .alert i { font-size: 1.25rem; flex-shrink: 0; margin-top: 2px; }
    .btn-sm { padding: 8px 16px; font-size: 0.8125rem; }

    /* ─── LOADING OVERLAY ─── */
    .loading-overlay {
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: rgba(10, 10, 15, 0.9);
        backdrop-filter: blur(12px);
        display: none;
        align-items: center;
        justify-content: center;
        flex-direction: column;
    }
    .loading-overlay.active { display: flex; }
    .loading-spinner {
        text-align: center;
        color: var(--text-primary);
    }
    .spinner {
        width: 48px;
        height: 48px;
        border: 3px solid rgba(106, 71, 237, 0.2);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
        margin: 0 auto 16px;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
    .loading-spinner p {
        font-family: 'Space Grotesk', sans-serif;
        font-size: 1rem;
        color: var(--text-primary);
    }

    /* ─── INVOICE LAYOUT — CENTERED ─── */
    .invoice-layout {
        max-width: 900px;
        margin: 0 auto;
        width: 100%;
    }
    .invoice-form-panel { min-width: 0; width: 100%; }

    /* ─── FORM SECTIONS ─── */
    .form-section {
        background: var(--bg-card);
        border: 1px solid var(--border-light);
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 16px;
        transition: all 0.3s ease;
    }
    .form-section:hover {
        border-color: var(--border-light-hover);
        box-shadow: var(--shadow-card-light);
    }
    .form-section-title {
        font-family: 'Space Grotesk', sans-serif;
        font-size: 1rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--border-light);
    }
    .form-section-title i { color: var(--primary); }

    /* ─── FORM GRID ─── */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
    }
    .form-group { display: flex; flex-direction: column; gap: 4px; }
    .form-group-full { grid-column: 1 / -1; }
    .form-group label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 12px 14px;
        border: 1px solid var(--border-light);
        border-radius: 10px;
        font-size: 0.95rem;
        font-family: inherit;
        background: rgba(255,255,255,0.03);
        color: var(--text-primary);
        transition: all 0.2s ease;
        outline: none;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(106, 71, 237, 0.15);
    }
    .form-group input::placeholder,
    .form-group textarea::placeholder {
        color: var(--text-muted);
    }
    .form-group select {
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23606070' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 36px;
    }

    /* FIX: Select dropdown options visibility */
    select option {
        background: #1a1a2e;
        color: #F0F0F5;
        padding: 8px;
    }

    /* ─── LOGO UPLOAD ─── */
    .logo-upload { position: relative; }
    .logo-upload-inner {
        border: 2px dashed var(--border-light);
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        color: var(--text-muted);
    }
    .logo-upload-inner:hover {
        border-color: var(--primary);
        background: rgba(106, 71, 237, 0.05);
        color: var(--primary);
    }
    .logo-upload-inner i { font-size: 1.5rem; margin-bottom: 8px; display: block; }
    .logo-upload-inner span { font-size: 0.9rem; font-weight: 500; display: block; }
    .logo-upload-inner small { font-size: 0.75rem; display: block; margin-top: 4px; }
    .logo-preview {
        position: relative;
        display: inline-block;
        border: 1px solid var(--border-light);
        border-radius: 10px;
        padding: 8px;
        background: rgba(255,255,255,0.03);
    }
    .logo-preview img { max-width: 120px; max-height: 80px; object-fit: contain; border-radius: 6px; }
    .logo-remove {
        position: absolute;
        top: -8px;
        right: -8px;
        width: 24px;
        height: 24px;
        background: #EF4444;
        border: none;
        border-radius: 50%;
        color: white;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.625rem;
        transition: transform 0.2s;
    }
    .logo-remove:hover { transform: scale(1.1); }

    /* ─── ITEMS CONTAINER - BLOCK LAYOUT ─── */
    .items-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .item-row-block {
        background: rgba(255,255,255,0.02);
        border: 1px solid var(--border-light);
        border-radius: 12px;
        padding: 16px;
        transition: all 0.3s ease;
    }
    .item-row-block:hover {
        border-color: var(--border-light-hover);
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .item-row-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--border-light);
    }
    .item-row-number {
        font-weight: 600;
        font-size: 0.85rem;
        color: var(--text-secondary);
    }
    .btn-icon-remove {
        width: 32px;
        height: 32px;
        background: transparent;
        border: 1px solid var(--border-light);
        border-radius: 8px;
        color: #EF4444;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        font-size: 0.8rem;
    }
    .btn-icon-remove:hover {
        background: rgba(239, 68, 68, 0.15);
        border-color: #EF4444;
    }

    .item-row-body {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .item-field-group {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .item-field-group label {
        font-size: 0.7rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .item-field-group input {
        padding: 10px 12px;
        border: 1px solid var(--border-light);
        border-radius: 8px;
        font-size: 0.9rem;
        font-family: inherit;
        background: rgba(255,255,255,0.02);
        color: var(--text-primary);
        outline: none;
        transition: all 0.2s;
        width: 100%;
    }
    .item-field-group input:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(106, 71, 237, 0.12);
    }
    .item-field-group input::placeholder {
        color: var(--text-muted);
        font-size: 0.85rem;
    }

    .item-row-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr 1fr;
        gap: 10px;
    }

    .item-total-display {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        padding-top: 10px;
        margin-top: 6px;
        border-top: 1px solid var(--border-light);
    }
    .item-total-display span {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--text-secondary);
    }
    .item-total-display strong {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--accent);
    }

    .btn-add-item-bottom {
        width: 100%;
        justify-content: center;
        padding: 14px;
        font-size: 0.95rem;
    }

    /* ─── FORM ACTIONS ─── */
    .form-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        padding-top: 8px;
    }
    .btn {
        padding: 12px 24px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        font-family: inherit;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        text-decoration: none;
    }
    .btn-primary {
        background: var(--gradient-primary);
        color: white;
        box-shadow: 0 4px 16px rgba(106, 71, 237, 0.3);
    }
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(106, 71, 237, 0.4);
    }
    .btn-secondary {
        background: rgba(255,255,255,0.05);
        border: 1px solid var(--border-light);
        color: var(--text-primary);
    }
    .btn-secondary:hover {
        background: rgba(255,255,255,0.08);
        border-color: var(--border-light-hover);
    }
    .btn-danger {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid rgba(239, 68, 68, 0.2);
        color: #EF4444;
    }
    .btn-danger:hover {
        background: rgba(239, 68, 68, 0.2);
    }
    .btn-large {
        padding: 14px 32px;
        font-size: 1rem;
    }
    .btn-sm {
        padding: 8px 16px;
        font-size: 0.8125rem;
    }

    /* ─── GLOW CTA BUTTON ─── */
    .btn-glow {
        background: linear-gradient(135deg, #FF6B6B 0%, #FF8E53 100%);
        color: white;
        box-shadow: 0 0 20px rgba(255, 107, 107, 0.4), 0 4px 16px rgba(255, 107, 107, 0.3);
        animation: glowPulse 2.5s ease-in-out infinite;
        position: relative;
        overflow: hidden;
    }
    .btn-glow:hover {
        transform: translateY(-2px);
        box-shadow: 0 0 30px rgba(255, 107, 107, 0.6), 0 8px 24px rgba(255, 107, 107, 0.5);
    }
    .btn-glow::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255,255,255,0.15), transparent);
        transform: rotate(45deg);
        animation: shimmer 3s infinite;
    }
    @keyframes glowPulse {
        0%, 100% { box-shadow: 0 0 20px rgba(255, 107, 107, 0.4), 0 4px 16px rgba(255, 107, 107, 0.3); }
        50% { box-shadow: 0 0 35px rgba(255, 107, 107, 0.7), 0 4px 24px rgba(255, 107, 107, 0.5); }
    }
    @keyframes shimmer {
        0% { transform: translateX(-100%) rotate(45deg); }
        100% { transform: translateX(100%) rotate(45deg); }
    }

    /* ─── INVOICE PREVIEW CARD (Modal only) ─── */
    .invoice-preview-card {
        background: #1a1a2e;
        border: 1px solid var(--border-light);
        border-radius: 16px;
        padding: 32px;
        box-shadow: var(--shadow-card-light);
        font-family: 'Inter', sans-serif;
        color: #e8e8f0;
        max-width: 100%;
        overflow: hidden;
    }
    .inv-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 32px;
        padding-bottom: 20px;
        border-bottom: 2px solid rgba(255,255,255,0.06);
    }
    .inv-company { display: flex; gap: 14px; align-items: flex-start; }
    .inv-logo {
        width: 56px;
        height: 56px;
        background: var(--gradient-primary);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.3rem;
        flex-shrink: 0;
        overflow: hidden;
    }
    .inv-logo-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; }
    .inv-logo img { width: 100%; height: 100%; object-fit: cover; }
    .inv-company-info h2 {
        font-family: 'Space Grotesk', sans-serif;
        font-size: 1.1rem;
        font-weight: 700;
        color: #fff;
        margin-bottom: 2px;
    }
    .inv-company-info p {
        font-size: 0.75rem;
        color: #9a9ab0;
        line-height: 1.4;
        margin: 0;
    }
    .inv-meta { text-align: right; }
    .inv-title {
        font-family: 'Space Grotesk', sans-serif;
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--primary-light);
        letter-spacing: 2px;
        line-height: 1;
    }
    .inv-number {
        font-size: 0.85rem;
        color: #9a9ab0;
        margin-top: 6px;
        font-weight: 500;
    }
    .inv-status {
        display: inline-block;
        margin-top: 6px;
        padding: 3px 10px;
        background: rgba(106, 71, 237, 0.15);
        border: 1px solid rgba(106, 71, 237, 0.2);
        border-radius: 100px;
        font-size: 0.625rem;
        font-weight: 700;
        color: var(--primary-light);
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .inv-status.paid { background: rgba(0, 212, 170, 0.15); border-color: rgba(0, 212, 170, 0.2); color: var(--accent); }
    .inv-status.overdue { background: rgba(239, 68, 68, 0.15); border-color: rgba(239, 68, 68, 0.2); color: #EF4444; }

    .inv-client-section {
        display: flex;
        justify-content: space-between;
        margin-bottom: 24px;
        gap: 24px;
    }
    .inv-bill-to label {
        font-size: 0.625rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #9a9ab0;
        font-weight: 600;
        margin-bottom: 6px;
        display: block;
    }
    .inv-bill-to h4 {
        font-size: 1rem;
        font-weight: 600;
        color: #fff;
        margin-bottom: 4px;
    }
    .inv-bill-to p {
        font-size: 0.75rem;
        color: #9a9ab0;
        line-height: 1.4;
        margin: 0;
    }
    .inv-dates { min-width: 160px; }
    .inv-date-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 6px 0;
        border-bottom: 1px solid rgba(255,255,255,0.06);
    }
    .inv-date-row:last-child { border-bottom: none; }
    .inv-date-row span { font-size: 0.75rem; color: #9a9ab0; }
    .inv-date-row strong { font-size: 0.8rem; color: #fff; font-weight: 600; }

    .inv-items-section { margin-bottom: 24px; }
    .inv-items-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
    }
    .inv-items-table th {
        background: rgba(255,255,255,0.04);
        padding: 10px 12px;
        text-align: left;
        font-weight: 600;
        color: #9a9ab0;
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid rgba(255,255,255,0.06);
    }
    .inv-items-table td {
        padding: 10px 12px;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        color: #e8e8f0;
    }
    .inv-items-table .text-right { text-align: right; }

    .inv-totals-section {
        margin-left: auto;
        max-width: 260px;
        margin-bottom: 24px;
        padding-top: 12px;
        border-top: 2px solid rgba(255,255,255,0.06);
    }
    .inv-totals-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 6px 0;
    }
    .inv-totals-row span { font-size: 0.85rem; color: #9a9ab0; }
    .inv-totals-row strong { font-size: 0.85rem; color: #fff; font-weight: 600; }
    .inv-total-row {
        padding: 12px 0;
        margin-top: 6px;
        border-top: 2px solid rgba(255,255,255,0.08);
    }
    .inv-total-row span { font-size: 1rem; font-weight: 700; color: #fff; }
    .inv-total-row strong { font-size: 1.1rem; font-weight: 700; color: var(--primary-light); }

    .inv-notes-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
        padding-top: 20px;
        border-top: 1px solid rgba(255,255,255,0.06);
        margin-bottom: 24px;
    }
    .inv-notes label, .inv-payment label {
        font-size: 0.625rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #9a9ab0;
        font-weight: 600;
        margin-bottom: 6px;
        display: block;
    }
    .inv-notes p, .inv-payment p {
        font-size: 0.75rem;
        color: #9a9ab0;
        line-height: 1.5;
        margin: 0;
    }

    .inv-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 20px;
        border-top: 2px solid rgba(255,255,255,0.06);
    }
    .inv-qr-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
        color: #9a9ab0;
        font-size: 0.7rem;
    }
    .inv-qr-placeholder i { font-size: 2rem; color: rgba(255,255,255,0.1); }
    .inv-powered {
        font-size: 0.75rem;
        color: #9a9ab0;
    }
    .inv-powered i { color: var(--accent); margin-right: 4px; }
    .inv-powered strong { color: var(--primary-light); }

    /* ─── DATA TABLE ─── */
    .table-wrapper {
        overflow-x: auto;
        border: 1px solid var(--border-light);
        border-radius: 16px;
        background: var(--bg-card);
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.875rem;
    }
    .data-table th {
        background: rgba(255,255,255,0.03);
        padding: 12px 14px;
        text-align: left;
        font-weight: 600;
        color: var(--text-secondary);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border-light);
        white-space: nowrap;
    }
    .data-table td {
        padding: 12px 14px;
        border-bottom: 1px solid var(--border-light);
        color: var(--text-primary);
        vertical-align: middle;
    }
    .data-table tr:last-child td { border-bottom: none; }
    .data-table tr:hover td { background: rgba(106, 71, 237, 0.05); }
    .status-badge {
        display: inline-flex;
        padding: 3px 10px;
        border-radius: 100px;
        font-size: 0.625rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .status-draft { background: rgba(107, 107, 123, 0.15); color: var(--text-muted); }
    .status-sent { background: rgba(106, 71, 237, 0.15); color: var(--primary-light); }
    .status-paid { background: rgba(0, 212, 170, 0.15); color: var(--accent); }
    .status-overdue { background: rgba(239, 68, 68, 0.15); color: #EF4444; }
    .status-cancelled { background: rgba(107, 107, 123, 0.15); color: var(--text-muted); }
    .table-actions {
        display: flex;
        gap: 6px;
    }
    .btn-icon-sm {
        width: 30px;
        height: 30px;
        background: transparent;
        border: 1px solid var(--border-light);
        border-radius: 6px;
        color: var(--text-secondary);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.2s;
        font-size: 0.8rem;
    }
    .btn-icon-sm:hover {
        background: var(--gradient-primary);
        border-color: transparent;
        color: white;
    }

    /* ─── MODAL ─── */
    .modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(0, 0, 0, 0.8);
        backdrop-filter: blur(12px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        overflow-y: auto;
    }
    .modal-overlay.active { display: flex; }
    .modal-container {
        background: var(--bg-dark-alt);
        border: 1px solid var(--border-light);
        border-radius: 20px;
        width: 100%;
        max-width: 900px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        animation: modalIn 0.3s ease-out;
    }
    @keyframes modalIn {
        from { opacity: 0; transform: translateY(20px) scale(0.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 24px;
        border-bottom: 1px solid var(--border-light);
        position: sticky;
        top: 0;
        background: var(--bg-dark-alt);
        z-index: 10;
        border-radius: 20px 20px 0 0;
    }
    .modal-header h3 {
        font-size: 1rem;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .modal-header h3 i { color: var(--primary); }
    .modal-close {
        width: 32px;
        height: 32px;
        background: rgba(255,255,255,0.05);
        border: 1px solid var(--border-light);
        border-radius: 8px;
        color: var(--text-secondary);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        font-size: 0.9rem;
    }
    .modal-close:hover {
        background: #EF4444;
        border-color: #EF4444;
        color: white;
    }
    .modal-body { padding: 24px; }
    .modal-footer {
        display: flex;
        gap: 10px;
        padding: 16px 24px;
        border-top: 1px solid var(--border-light);
        position: sticky;
        bottom: 0;
        background: var(--bg-dark-alt);
        border-radius: 0 0 20px 20px;
        flex-wrap: wrap;
    }

    /* ─── ANIMATE ON SCROLL ─── */
    .animate-on-scroll {
        opacity: 0;
        transform: translateY(30px);
        transition: opacity 0.7s cubic-bezier(0.4, 0, 0.2, 1), transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .animate-on-scroll.visible {
        opacity: 1;
        transform: translateY(0);
    }

    /* ─── TOAST NOTIFICATIONS ─── */
    .toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 99999;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .toast {
        min-width: 280px;
        max-width: 420px;
        background: var(--bg-dark-alt);
        border: 1px solid var(--border-light);
        border-radius: 12px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
        padding: 14px 18px;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideInRight 0.3s ease-out;
        position: relative;
        overflow: hidden;
        border-left: 4px solid;
    }
    .toast.success { border-left-color: #10B981; }
    .toast.error { border-left-color: #EF4444; }
    .toast.warning { border-left-color: #F59E0B; }
    .toast.info { border-left-color: #3B82F6; }
    .toast-icon { font-size: 1.25rem; flex-shrink: 0; }
    .toast.success .toast-icon { color: #10B981; }
    .toast.error .toast-icon { color: #EF4444; }
    .toast.warning .toast-icon { color: #F59E0B; }
    .toast.info .toast-icon { color: #3B82F6; }
    .toast-content { flex: 1; }
    .toast-title { font-weight: 700; font-size: 0.85rem; color: var(--text-primary); margin-bottom: 2px; }
    .toast-message { font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; }
    .toast-close {
        background: none;
        border: none;
        cursor: pointer;
        color: var(--text-muted);
        font-size: 1rem;
        padding: 0 4px;
        flex-shrink: 0;
    }
    .toast-close:hover { color: var(--text-primary); }
    .toast-progress { position: absolute; bottom: 0; left: 0; height: 3px; width: 100%; background: rgba(255,255,255,0.05); }
    .toast-progress-bar { height: 100%; width: 100%; animation: shrink 3s linear forwards; transform-origin: left; }
    .toast.success .toast-progress-bar { background: #10B981; }
    .toast.error .toast-progress-bar { background: #EF4444; }
    .toast.warning .toast-progress-bar { background: #F59E0B; }
    .toast.info .toast-progress-bar { background: #3B82F6; }
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    @keyframes shrink {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }
    .toast.hide { animation: slideOutRight 0.3s ease-out forwards; }

    /* ─── RESPONSIVE ─── */
    @media (max-width: 1024px) {
        .invoice-layout {
            max-width: 100%;
            padding: 0 16px;
        }
        .item-row-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
        .form-section {
            padding: 16px;
        }
        .form-actions {
            flex-direction: column;
        }
        .form-actions .btn {
            width: 100%;
            justify-content: center;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            font-size: 16px;
            padding: 12px;
        }
        .item-row-grid {
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .item-field-group input {
            font-size: 16px;
            padding: 10px;
        }
        .invoice-preview-card {
            padding: 16px;
        }
        .inv-header {
            flex-direction: column;
            gap: 16px;
        }
        .inv-meta {
            text-align: left;
        }
        .inv-client-section {
            flex-direction: column;
            gap: 16px;
        }
        .inv-notes-section {
            grid-template-columns: 1fr;
            gap: 16px;
        }
        .inv-totals-section {
            max-width: 100%;
        }
        .modal-footer {
            flex-direction: column;
        }
        .modal-footer .btn {
            width: 100%;
            justify-content: center;
        }
        .data-table {
            min-width: 600px;
        }
        .toast-container {
            top: 10px;
            right: 10px;
            left: 10px;
        }
        .toast {
            min-width: unset;
            max-width: unset;
            width: 100%;
        }
        .btn-large {
            padding: 12px 20px;
            font-size: 0.9rem;
        }
        .page-header h1 {
            font-size: 1.6rem;
        }
        .item-total-display {
            justify-content: flex-start;
        }
    }

    @media (max-width: 480px) {
        .item-row-grid {
            grid-template-columns: 1fr 1fr;
            gap: 6px;
        }
        .item-row-block {
            padding: 12px;
        }
        .item-field-group label {
            font-size: 0.6rem;
        }
        .item-field-group input {
            font-size: 15px;
            padding: 8px 10px;
        }
        .form-section-title {
            font-size: 0.9rem;
        }
        .section-label {
            font-size: 0.7rem;
            padding: 4px 12px;
        }
        .inv-title {
            font-size: 1.2rem;
        }
    }

    /* ─── TEMPLATE SELECTOR ─── */
    .template-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }
    .template-card {
        position: relative;
        background: rgba(255,255,255,0.02);
        border: 2px solid var(--border-light);
        border-radius: 14px;
        padding: 14px;
        cursor: pointer;
        text-align: center;
        transition: all 0.3s ease;
    }
    .template-card:hover {
        border-color: var(--border-light-hover);
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.2);
    }
    .template-card.active {
        border-color: var(--primary);
        background: rgba(106, 71, 237, 0.06);
        box-shadow: 0 0 0 3px rgba(106, 71, 237, 0.15);
    }
    .template-preview {
        width: 100%;
        height: 70px;
        background: #fff;
        border-radius: 8px;
        margin-bottom: 10px;
        overflow: hidden;
        border: 1px solid rgba(0,0,0,0.06);
    }
    .template-name {
        display: block;
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 2px;
    }
    .template-desc {
        display: block;
        font-size: 0.7rem;
        color: var(--text-muted);
    }

    @media (max-width: 768px) {
        .template-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        .template-card {
            padding: 10px;
        }
        .template-preview {
            height: 60px;
        }
    }

    /* ─── SECONDARY QUOTATION CTA ─── */
    .quotation-cta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--text-secondary);
        text-decoration: none;
        background: transparent;
        border: 1px solid var(--border-light);
        transition: all 0.3s ease;
        width: fit-content;
    }

    .quotation-cta:hover {
        color: var(--primary-light);
        border-color: var(--primary);
        background: rgba(106, 71, 237, 0.05);
        transform: translateY(-1px);
    }

    .quotation-cta i {
        color: var(--primary);
        font-size: 0.9rem;
    }

    .quotation-cta strong {
        color: var(--text-primary);
        font-weight: 600;
    }

    /* Mobile: make it full width but keep it subtle */
    @media (max-width: 768px) {
        .quotation-cta {
            width: 100%;
            justify-content: center;
            padding: 12px;
            font-size: 0.8rem;
        }
    }
    /* ─── FIX: Immediate visibility on small devices ─── */
    @media (max-width: 768px) {
        /* Reduce header padding on mobile */
        .section-dark[style*="padding-top:120px"] {
            padding-top: 80px !important;
            padding-bottom: 16px !important;
        }
        
        /* Make the form panel visible immediately */
        .invoice-form-panel.animate-on-scroll {
            opacity: 1 !important;
            transform: translateY(0) !important;
        }
        
        /* Also ensure the page header is visible */
        .page-header.animate-on-scroll {
            opacity: 1 !important;
            transform: translateY(0) !important;
        }
    }

    /* For very small screens */
    @media (max-width: 480px) {
        .section-dark[style*="padding-top:120px"] {
            padding-top: 70px !important;
            padding-bottom: 12px !important;
        }
    }

    /* ─── Ensure form panel is visible on load ─── */
    .invoice-form-panel.animate-on-scroll {
        opacity: 1;
        transform: translateY(0);
    }

    /* Only apply animation if JS hasn't marked it visible yet */
    .invoice-form-panel.animate-on-scroll:not(.visible) {
        opacity: 0;
        transform: translateY(30px);
        transition: opacity 0.7s cubic-bezier(0.4, 0, 0.2, 1), transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* On mobile, override to always visible */
    @media (max-width: 768px) {
        .invoice-form-panel.animate-on-scroll:not(.visible) {
            opacity: 1 !important;
            transform: translateY(0) !important;
        }
    }

    /* =========================================================
    INVOICE SEO CONTENT SECTIONS
    ========================================================= */

    .invoice-seo-section {
        position: relative;
        padding: 90px 0;
        overflow: hidden;
    }

    .invoice-benefits-section {
        background:
            radial-gradient(circle at 10% 20%, rgba(106,71,237,0.08), transparent 35%),
            var(--bg-dark-alt);
        border-top: 1px solid rgba(255,255,255,0.04);
        border-bottom: 1px solid rgba(255,255,255,0.04);
    }

    .invoice-faq-section {
        background:
            radial-gradient(circle at 90% 30%, rgba(0,212,170,0.05), transparent 35%),
            var(--bg-dark);
    }

    .invoice-content-container {
        max-width: 1000px;
        margin: 0 auto;
    }

    .seo-heading {
        text-align: center;
        max-width: 720px;
        margin: 0 auto 42px;
    }

    .seo-heading h2 {
        color: #fff;
        font-family: 'Space Grotesk', sans-serif;
        font-size: clamp(1.8rem, 4vw, 2.6rem);
        line-height: 1.15;
        margin: 12px 0;
    }

    .seo-intro {
        color: var(--text-secondary);
        font-size: 1rem;
        line-height: 1.7;
        max-width: 620px;
        margin: 0 auto;
    }


    /* =========================================================
    BENEFIT CARDS
    ========================================================= */

    .invoice-benefit-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 42px;
    }

    .invoice-benefit-card {
        position: relative;
        padding: 26px;
        min-height: 210px;

        background:
            linear-gradient(
                145deg,
                rgba(255,255,255,0.045),
                rgba(255,255,255,0.015)
            );

        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 18px;

        transition:
            transform 0.3s ease,
            border-color 0.3s ease,
            box-shadow 0.3s ease;

        overflow: hidden;
    }

    .invoice-benefit-card::before {
        content: '';
        position: absolute;
        width: 120px;
        height: 120px;
        top: -60px;
        right: -60px;
        border-radius: 50%;
        background: rgba(106,71,237,0.08);
        transition: transform 0.4s ease;
    }

    .invoice-benefit-card:hover {
        transform: translateY(-6px);
        border-color: rgba(106,71,237,0.35);
        box-shadow:
            0 15px 40px rgba(0,0,0,0.25),
            0 0 30px rgba(106,71,237,0.06);
    }

    .invoice-benefit-card:hover::before {
        transform: scale(1.5);
    }

    .benefit-icon {
        width: 46px;
        height: 46px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 12px;

        background: linear-gradient(
            135deg,
            rgba(106,71,237,0.18),
            rgba(139,108,246,0.08)
        );

        border: 1px solid rgba(106,71,237,0.2);

        color: var(--primary-light);
        font-size: 1.1rem;

        margin-bottom: 18px;
    }

    .invoice-benefit-card h3 {
        color: #fff;
        font-family: 'Space Grotesk', sans-serif;
        font-size: 1rem;
        margin: 0 0 9px;
    }

    .invoice-benefit-card p {
        color: var(--text-secondary);
        font-size: 0.84rem;
        line-height: 1.65;
        margin: 0;
    }

    .seo-description {
        max-width: 850px;
        margin: 0 auto;
        padding: 26px 30px;

        background: rgba(255,255,255,0.025);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 16px;

        position: relative;
    }

    .seo-description::before {
        content: '';
        position: absolute;
        left: 0;
        top: 18px;
        bottom: 18px;
        width: 3px;
        border-radius: 10px;
        background: var(--gradient-primary);
    }

    .seo-description p {
        color: var(--text-secondary);
        font-size: 0.9rem;
        line-height: 1.8;
        margin: 0;
    }

    .seo-description p + p {
        margin-top: 14px;
    }


    /* =========================================================
    FAQ ACCORDION
    ========================================================= */

    .faq-list {
        max-width: 820px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .faq-item {
        background: rgba(255,255,255,0.025);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 14px;
        overflow: hidden;
        transition:
            border-color 0.3s ease,
            background 0.3s ease,
            box-shadow 0.3s ease;
    }

    .faq-item:hover {
        border-color: rgba(255,255,255,0.15);
    }

    .faq-item.active {
        background: rgba(106,71,237,0.045);
        border-color: rgba(106,71,237,0.28);
        box-shadow: 0 8px 30px rgba(0,0,0,0.15);
    }

    .faq-question {
        width: 100%;
        border: none;
        background: transparent;
        color: #fff;

        padding: 20px 22px;

        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;

        text-align: left;
        cursor: pointer;

        font-family: 'Space Grotesk', sans-serif;
        font-size: 0.95rem;
        font-weight: 600;
    }

    .faq-question > span {
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .faq-question > span > i {
        color: var(--primary-light);
        font-size: 0.9rem;
        width: 20px;
        text-align: center;
    }

    .faq-chevron {
        color: var(--text-muted);
        font-size: 0.75rem;
        transition: transform 0.3s ease, color 0.3s ease;
        flex-shrink: 0;
    }

    .faq-item.active .faq-chevron {
        transform: rotate(180deg);
        color: var(--primary-light);
    }

    .faq-answer {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows 0.35s ease;
    }

    .faq-answer p {
        overflow: hidden;
        color: var(--text-secondary);
        font-size: 0.88rem;
        line-height: 1.75;

        padding: 0 22px;
        margin: 0;
    }

    .faq-item.active .faq-answer {
        grid-template-rows: 1fr;
    }

    .faq-item.active .faq-answer p {
        padding-bottom: 21px;
    }


    /* =========================================================
    RESPONSIVE
    ========================================================= */

    @media (max-width: 900px) {

        .invoice-benefit-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .invoice-seo-section {
            padding: 70px 0;
        }
    }

    @media (max-width: 600px) {

        .invoice-seo-section {
            padding: 55px 0;
        }

        .invoice-benefit-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .invoice-benefit-card {
            min-height: auto;
            padding: 22px;
        }

        .seo-heading {
            margin-bottom: 30px;
        }

        .seo-heading h2 {
            font-size: 1.75rem;
        }

        .seo-intro {
            font-size: 0.9rem;
        }

        .seo-description {
            padding: 22px;
        }

        .faq-question {
            padding: 17px;
            font-size: 0.87rem;
        }

        .faq-question > span {
            gap: 10px;
        }

        .faq-answer p {
            padding-left: 17px;
            padding-right: 17px;
            font-size: 0.84rem;
        }

        .faq-item.active .faq-answer p {
            padding-bottom: 18px;
        }
    }

    .invoice-trust-strip {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 20px;

        width: fit-content;
        max-width: 100%;
        margin: 0 auto 30px;
        padding: 10px 18px;

        background: rgba(255, 255, 255, 0.035);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 999px;

        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
    }

    .trust-item {
        display: flex;
        align-items: center;
        gap: 8px;

        color: var(--text-secondary);
        font-size: 0.78rem;
        font-weight: 500;
        white-space: nowrap;
    }

    .trust-item i {
        color: var(--primary-light);
        font-size: 0.72rem;
    }

    .trust-divider {
        width: 1px;
        height: 16px;
        background: rgba(255, 255, 255, 0.12);
    }

    @media (max-width: 700px) {
        .invoice-trust-strip {
            width: 100%;
            border-radius: 16px;
            padding: 14px;
            gap: 10px;
            flex-wrap: wrap;
        }

        .trust-divider {
            display: none;
        }

        .trust-item {
            flex: 1 1 calc(50% - 10px);
            justify-content: center;
            padding: 5px;
        }
    }




</style>

<script>
// ─── API CONFIG ───
const API_URL = 'api/invoices/create-invoice.php';
let itemCounter = 1;
window.invoiceCompleted = false;

// ─── TOAST FUNCTIONS ───
function showToast(message, type = 'success', title = '', duration = 3000) {
    // Central modern system (assets/js/modern-alerts.js): keep generator feedback
    // non-blocking (auto-save etc.) as a small modern toast; falls back to the
    // local toast UI below if the central system did not load.
    if (window.__vcShowToast) {
        return window.__vcShowToast(message, type, title, Math.min(duration || 2500, 2500));
    }
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    const titles = { success: 'Success!', error: 'Error!', warning: 'Warning!', info: 'Information' };
    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    const finalTitle = title || titles[type] || 'Notification';
    const icon = icons[type] || '✓';
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${icon}</div>
        <div class="toast-content">
            <div class="toast-title">${finalTitle}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="this.closest('.toast').remove()">×</button>
        <div class="toast-progress"><div class="toast-progress-bar"></div></div>
    `;
    container.appendChild(toast);
    
    setTimeout(() => {
        if (toast.parentNode) {
            toast.classList.add('hide');
            setTimeout(() => { if (toast.parentNode) toast.remove(); }, 300);
        }
    }, duration);
}

function toastSuccess(message, title = '') { showToast(message, 'success', title); }
function toastError(message, title = '') { showToast(message, 'error', title); }
function toastWarning(message, title = '') { showToast(message, 'warning', title); }
function toastInfo(message, title = '') { showToast(message, 'info', title); }

// ─── SUBMIT INVOICE VIA FETCH ───
async function submitInvoice() {
    const form = document.getElementById('invoiceForm');
    const loading = document.getElementById('loadingOverlay');

    const companyName = document.getElementById('companyName').value.trim();
    const clientName = document.getElementById('clientName').value.trim();

    if (!companyName) {
        toastError('Company name is required');
        document.getElementById('companyName').focus();
        return;
    }
    if (!clientName) {
        toastError('Client name is required');
        document.getElementById('clientName').focus();
        return;
    }

    const itemDescs = document.querySelectorAll('.item-desc');
    let hasItem = false;
    itemDescs.forEach(input => { if (input.value.trim()) hasItem = true; });
    if (!hasItem) {
        toastError('Please add at least one invoice item');
        itemDescs[0].focus();
        return;
    }

    loading.classList.add('active');
    const formData = new FormData(form);

    try {
        const response = await fetch(API_URL, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        });
        const result = await response.json();

        if (result.success) {
            window.invoiceCompleted = true;
            // Track completion
            fetch('api/analytics/track.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    session_id: '<?php echo session_id(); ?>',
                    action: 'completed_invoice',
                    invoice_id: result.invoice_id
                })
            }).catch(()=>{});
            
            // Clear auto-saved draft on success
            localStorage.removeItem('invoiceDraft');
            localStorage.removeItem('invoiceDraftTime');
            
            window.location.href = 'invoice/thanks/' + result.invoice_id;
        } else {
            toastError(result.message || 'Failed to generate invoice');
            loading.classList.remove('active');
        }
    } catch (error) {
        console.error('Submit error:', error);
        toastError('Network error. Please check your connection and try again.');
        loading.classList.remove('active');
    }
}

// ─── ITEM ROWS - BLOCK LAYOUT ───
function addItemRow() {
    const container = document.getElementById('itemsContainer');
    const rows = container.querySelectorAll('.item-row-block');
    const newIndex = rows.length + 1;
    
    // Build fresh row HTML instead of cloning to avoid event listener issues
    const rowHTML = `
        <div class="item-row-block" data-item-index="${newIndex}">
            <div class="item-row-header">
                <span class="item-row-number">Item #${newIndex}</span>
                <button type="button" class="btn-icon-remove" onclick="removeItemRow(this)" title="Remove item">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
            <div class="item-row-body">
                <div class="item-field-group">
                    <label>Description</label>
                    <input type="text" name="item_description[]" placeholder="e.g. Website Design" class="item-desc">
                </div>
                <div class="item-field-group">
                    <label>Details</label>
                    <input type="text" name="item_details[]" placeholder="e.g. Full responsive website" class="item-detail">
                </div>
                <div class="item-row-grid">
                    <div class="item-field-group">
                        <label>Qty</label>
                        <input type="number" name="item_quantity[]" value="1" min="1" step="1" class="item-qty" onchange="calculateRow(this)">
                    </div>
                    <div class="item-field-group">
                        <label>Price</label>
                        <input type="number" name="item_price[]" placeholder="0.00" min="0" step="0.01" class="item-price" onchange="calculateRow(this)">
                    </div>
                    <div class="item-field-group">
                        <label>Tax %</label>
                        <input type="number" name="item_tax_rate[]" placeholder="0" min="0" max="100" step="0.01" class="item-tax" onchange="calculateRow(this)">
                    </div>
                    <div class="item-field-group">
                        <label>Discount</label>
                        <input type="number" name="item_discount[]" placeholder="0" min="0" step="0.01" class="item-disc" onchange="calculateRow(this)">
                    </div>
                </div>
                <div class="item-total-display">
                    <span>Total:</span>
                    <strong class="item-total">0.00</strong>
                </div>
            </div>
        </div>
    `;
    
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = rowHTML.trim();
    const newRow = tempDiv.firstChild;
    container.appendChild(newRow);
    
    // Attach auto-save listeners to new inputs
    attachAutoSaveListeners(newRow);
    
    // Scroll and focus
    setTimeout(() => {
        newRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const firstInput = newRow.querySelector('.item-desc');
        if (firstInput) firstInput.focus();
    }, 100);
    
    calculateTotals();
}

function removeItemRow(btn) {
    const rows = document.querySelectorAll('.item-row-block');
    if (rows.length > 1) {
        btn.closest('.item-row-block').remove();
        // Renumber remaining items
        document.querySelectorAll('.item-row-block').forEach((row, index) => {
            const numSpan = row.querySelector('.item-row-number');
            if (numSpan) numSpan.textContent = 'Item #' + (index + 1);
        });
        calculateTotals();
        autoSaveDraft();
    } else {
        // Clear the last row instead of removing
        const row = btn.closest('.item-row-block');
        row.querySelectorAll('input').forEach(input => {
            if (input.type === 'number') {
                input.value = input.classList.contains('item-qty') ? '1' : '0';
            } else {
                input.value = '';
            }
        });
        const totalSpan = row.querySelector('.item-total');
        if (totalSpan) totalSpan.textContent = '0.00';
        calculateTotals();
        autoSaveDraft();
        toastInfo('Keep at least one item row');
    }
}

function calculateRow(input) {
    const row = input.closest('.item-row-block');
    const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
    const price = parseFloat(row.querySelector('.item-price').value) || 0;
    const taxRate = parseFloat(row.querySelector('.item-tax').value) || 0;
    const discount = parseFloat(row.querySelector('.item-disc').value) || 0;

    const subtotal = qty * price;
    const tax = subtotal * (taxRate / 100);
    const total = subtotal + tax - discount;

    const totalSpan = row.querySelector('.item-total');
    if (totalSpan) totalSpan.textContent = total.toFixed(2);
    calculateTotals();
}

function calculateTotals() {
    let subtotal = 0;
    let totalTax = 0;
    let totalDiscount = 0;

    document.querySelectorAll('.item-row-block').forEach(row => {
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const taxRate = parseFloat(row.querySelector('.item-tax').value) || 0;
        const discount = parseFloat(row.querySelector('.item-disc').value) || 0;

        const lineSubtotal = qty * price;
        const lineTax = lineSubtotal * (taxRate / 100);
        const lineTotal = lineSubtotal + lineTax - discount;

        subtotal += lineSubtotal;
        totalTax += lineTax;
        totalDiscount += discount;

        const totalSpan = row.querySelector('.item-total');
        if (totalSpan) totalSpan.textContent = lineTotal.toFixed(2);
    });

    const discountType = document.getElementById('discountType').value;
    const discountValue = parseFloat(document.getElementById('discountValue').value) || 0;
    const globalDiscount = discountType === 'percentage' ? (subtotal * discountValue / 100) : discountValue;

    const total = subtotal + totalTax - globalDiscount - totalDiscount;
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    const balance = Math.max(0, total - amountPaid);

    // Get currency symbol
    const currencySelect = document.getElementById('currency');
    let symbol = '$';
    try {
        const currencyData = JSON.parse(currencySelect.value);
        symbol = currencyData.symbol || '$';
    } catch(e) {}
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ─── LOGO UPLOAD ───
document.getElementById('companyLogo')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logoPreviewImg').src = e.target.result;
            document.getElementById('logoPreview').style.display = 'block';
            document.getElementById('logoUploadInner').style.display = 'none';
            
            let hiddenInput = document.querySelector('input[name="company_logo_base64"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'company_logo_base64';
                document.getElementById('invoiceForm').appendChild(hiddenInput);
            }
            hiddenInput.value = e.target.result;
            autoSaveDraft();
        };
        reader.readAsDataURL(file);
    }
});

function removeLogo() {
    document.getElementById('companyLogo').value = '';
    document.getElementById('logoPreview').style.display = 'none';
    document.getElementById('logoUploadInner').style.display = 'block';
    const hiddenInput = document.querySelector('input[name="company_logo_base64"]');
    if (hiddenInput) hiddenInput.value = '';
    autoSaveDraft();
}

// ─── AUTO-SAVE DRAFT ON KEYUP ───
let autoSaveTimeout;
function autoSaveDraft() {
    clearTimeout(autoSaveTimeout);
    autoSaveTimeout = setTimeout(() => {
        performSaveDraft(false);
    }, 800);
}

function performSaveDraft(showToastNotification = true) {
    const form = document.getElementById('invoiceForm');
    const formData = new FormData(form);
    const draft = {};
    
    formData.forEach((value, key) => {
        if (key === 'company_logo' && value instanceof File && value.size > 0) {
            return; // Skip file object, base64 is handled separately
        }
        
        if (draft[key]) {
            if (Array.isArray(draft[key])) {
                draft[key].push(value);
            } else {
                draft[key] = [draft[key], value];
            }
        } else {
            draft[key] = value;
        }
    });
    
    // Include base64 logo if present
    const base64Logo = document.querySelector('input[name="company_logo_base64"]');
    if (base64Logo && base64Logo.value) {
        draft['company_logo_base64'] = base64Logo.value;
    }
    
    localStorage.setItem('invoiceDraft', JSON.stringify(draft));
    localStorage.setItem('invoiceDraftTime', new Date().toISOString());
    
    if (showToastNotification) {
        showToast('Draft auto-saved', 'success', '✓ Auto-Saved', 1500);
    }
}

function attachAutoSaveListeners(container = document) {
    const inputs = container.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        if (input.type === 'file') return;
        input.removeEventListener('keyup', autoSaveDraft);
        input.removeEventListener('change', autoSaveDraft);
        input.addEventListener('keyup', autoSaveDraft);
        input.addEventListener('change', autoSaveDraft);
    });
}

function loadDraft() {
    const savedDraft = localStorage.getItem('invoiceDraft');
    if (!savedDraft) {
        toastWarning('No saved draft found.', 'No Draft');
        return false;
    }
    
    try {
        const draft = JSON.parse(savedDraft);
        
        for (const [key, value] of Object.entries(draft)) {
            if (key === 'company_logo_base64') {
                displaySavedLogo(value);
                continue;
            }
            if (key === 'company_logo') continue;
            
            if (Array.isArray(value)) {
                if (key === 'item_description[]') {
                    const container = document.getElementById('itemsContainer');
                    const existingRows = container.querySelectorAll('.item-row-block');
                    
                    // Remove extra rows
                    if (existingRows.length > 1) {
                        for (let i = 1; i < existingRows.length; i++) {
                            existingRows[i].remove();
                        }
                    }
                    
                    const maxLength = Math.max(
                        value.length,
                        draft['item_details[]']?.length || 0,
                        draft['item_quantity[]']?.length || 0,
                        draft['item_price[]']?.length || 0,
                        draft['item_tax_rate[]']?.length || 0,
                        draft['item_discount[]']?.length || 0
                    );
                    
                    for (let i = 0; i < maxLength; i++) {
                        if (i > 0) {
                            addItemRow();
                        }
                        
                        const rows = document.querySelectorAll('.item-row-block');
                        const currentRow = rows[i];
                        
                        if (currentRow) {
                            const descInput = currentRow.querySelector('input[name="item_description[]"]');
                            const detailsInput = currentRow.querySelector('input[name="item_details[]"]');
                            const qtyInput = currentRow.querySelector('input[name="item_quantity[]"]');
                            const priceInput = currentRow.querySelector('input[name="item_price[]"]');
                            const taxInput = currentRow.querySelector('input[name="item_tax_rate[]"]');
                            const discInput = currentRow.querySelector('input[name="item_discount[]"]');
                            
                            if (descInput && value[i]) descInput.value = value[i];
                            if (detailsInput && draft['item_details[]']?.[i]) detailsInput.value = draft['item_details[]'][i];
                            if (qtyInput && draft['item_quantity[]']?.[i]) qtyInput.value = draft['item_quantity[]'][i];
                            if (priceInput && draft['item_price[]']?.[i]) priceInput.value = draft['item_price[]'][i];
                            if (taxInput && draft['item_tax_rate[]']?.[i]) taxInput.value = draft['item_tax_rate[]'][i];
                            if (discInput && draft['item_discount[]']?.[i]) discInput.value = draft['item_discount[]'][i];
                            
                            if (qtyInput) calculateRow(qtyInput);
                        }
                    }
                }
                continue;
            }
            
            if (key === 'template') {
                const radio = document.querySelector(`input[name="template"][value="${value}"]`);
                if (radio) {
                    radio.checked = true;
                    document.querySelectorAll('.template-card').forEach(c => c.classList.remove('active'));
                    const card = radio.closest('.template-card');
                    if (card) card.classList.add('active');
                }
                continue;
            }
            
            const element = document.querySelector(`[name="${key}"]`);
            if (element) {
                if (element.type === 'checkbox' || element.type === 'radio') {
                    element.checked = value === 'on' || value === true;
                } else {
                    element.value = value;
                }
            }
        }
        
        calculateTotals();
        attachAutoSaveListeners();
        toastSuccess('Draft loaded successfully!', 'Draft Loaded ✓');
        return true;
        
    } catch (error) {
        console.error('Error loading draft:', error);
        toastError('Failed to load draft.', 'Load Failed');
        return false;
    }
}

function displaySavedLogo(base64Data) {
    const preview = document.getElementById('logoPreview');
    const previewImg = document.getElementById('logoPreviewImg');
    const uploadInner = document.getElementById('logoUploadInner');
    
    if (preview && previewImg && base64Data) {
        previewImg.src = base64Data;
        uploadInner.style.display = 'none';
        preview.style.display = 'block';
        
        let hiddenInput = document.querySelector('input[name="company_logo_base64"]');
        if (!hiddenInput) {
            hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'company_logo_base64';
            document.getElementById('invoiceForm').appendChild(hiddenInput);
        }
        hiddenInput.value = base64Data;
    }
}

function clearDraft() {
    const doClear = () => {
        localStorage.removeItem('invoiceDraft');
        localStorage.removeItem('invoiceDraftTime');
        toastSuccess('Draft cleared!', 'Draft Cleared ✓');
        resetForm();
    };
    if (window.AppConfirm) {
        window.AppConfirm('Are you sure you want to clear the saved draft?').then(function (ok) { if (ok) doClear(); });
    } else if (window.__vcNativeConfirm && window.__vcNativeConfirm('Are you sure you want to clear the saved draft?')) {
        doClear();
    }
}

function checkForDraft() {
    const draft = localStorage.getItem('invoiceDraft');
    if (draft) {
        const draftTime = localStorage.getItem('invoiceDraftTime');
        let timeText = '';
        if (draftTime) {
            const diff = Math.floor((new Date() - new Date(draftTime)) / 60000);
            if (diff < 60) timeText = ` (saved ${diff} min ago)`;
            else timeText = ` (saved ${Math.floor(diff/60)}h ago)`;
        }
        loadDraft();
        attachAutoSaveListeners();
    } else {
        attachAutoSaveListeners();
    }
}

function resetForm() {
    const doReset = () => {
        localStorage.removeItem('invoiceDraft');
        localStorage.removeItem('invoiceDraftTime');
        document.getElementById('invoiceForm').reset();
        removeLogo();

        // Reset all item rows to one empty row
        const container = document.getElementById('itemsContainer');
        const rows = container.querySelectorAll('.item-row-block');
        rows.forEach((row, index) => {
            if (index === 0) {
                row.querySelectorAll('input').forEach(input => {
                    if (input.type === 'number') {
                        input.value = input.classList.contains('item-qty') ? '1' : '0';
                    } else {
                        input.value = '';
                    }
                });
                const totalSpan = row.querySelector('.item-total');
                if (totalSpan) totalSpan.textContent = '0.00';
            } else {
                row.remove();
            }
        });

        calculateTotals();
        document.getElementById('alertContainer').style.display = 'none';
        toastSuccess('Form reset and draft cleared!', 'Reset Complete');
    };
    if (window.AppConfirm) {
        window.AppConfirm('Are you sure you want to reset the form? All data will be cleared.').then(function (ok) { if (ok) doReset(); });
    } else if (window.__vcNativeConfirm && window.__vcNativeConfirm('Are you sure you want to reset the form? All data will be cleared.')) {
        doReset();
    }
}

function printInvoice() {
    const preview = document.querySelector('.invoice-preview-card');
    if (!preview) return;
    const clone = preview.cloneNode(true);
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html><head><title>Invoice</title>
        <style>
            body { font-family: Inter, sans-serif; margin: 0; padding: 40px; background: #1a1a2e; color: #e8e8f0; }
            .invoice-preview-card { max-width: 800px; margin: 0 auto; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 32px; }
            ${document.querySelector('style').textContent}
        </style></head><body>
        <div class="invoice-preview-card">${clone.innerHTML}</div>
        </body></html>
    `);
    printWindow.document.close();
    printWindow.print();
}

function copyInvoiceLink(id) {
    const url = window.location.origin + window.location.pathname.replace('generate-invoice', '') + 'view-invoice/' + id;
    navigator.clipboard.writeText(url).then(() => {
        toastSuccess('Invoice link copied to clipboard!');
    }).catch(() => {
        prompt('Copy this link:', url);
    });
}

function closeModal() {
    document.getElementById('viewModal')?.classList.remove('active');
    const url = new URL(window.location);
    url.searchParams.delete('view');
    window.history.replaceState({}, '', url);
}

// ─── ANALYTICS: CAPTURE EMAIL/PHONE ON KEYUP ───
function initAnalyticsCapture() {
    const emailFields = ['companyEmail', 'clientEmail'];
    const phoneFields = ['companyPhone', 'clientPhone'];
    let emailCaptured = false;
    let phoneCaptured = false;
    
    emailFields.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('keyup', debounce(function() {
            if (this.value.includes('@') && !emailCaptured) {
                emailCaptured = true;
                fetch('api/analytics/update-contact.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        session_id: '<?php echo session_id(); ?>',
                        email: this.value.trim()
                    })
                }).catch(()=>{});
            }
        }, 1000));
    });
    
    phoneFields.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('keyup', debounce(function() {
            if (this.value.length > 7 && !phoneCaptured) {
                phoneCaptured = true;
                fetch('api/analytics/update-contact.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        session_id: '<?php echo session_id(); ?>',
                        phone: this.value.trim()
                    })
                }).catch(()=>{});
            }
        }, 1000));
    });
}

function debounce(func, wait) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

// ─── ABANDONED INVOICE TRACKING ───
window.addEventListener('beforeunload', function(e) {
    if (!window.invoiceCompleted && localStorage.getItem('invoiceDraft')) {
        navigator.sendBeacon('api/analytics/abandoned.php', JSON.stringify({
            session_id: '<?php echo session_id(); ?>'
        }));
    }
});

// ─── INTERSECTION OBSERVER ───
const scrollObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) entry.target.classList.add('visible');
    });
}, { threshold: 0.1 });

document.querySelectorAll('.animate-on-scroll').forEach(el => scrollObserver.observe(el));

// ─── INIT ───
document.addEventListener('DOMContentLoaded', function() {
    // Expose globals
    window.addItemRow = addItemRow;
    window.removeItemRow = removeItemRow;
    window.calculateRow = calculateRow;
    window.calculateTotals = calculateTotals;
    window.submitInvoice = submitInvoice;
    window.loadDraft = loadDraft;
    window.clearDraft = clearDraft;
    window.resetForm = resetForm;
    window.printInvoice = printInvoice;
    window.copyInvoiceLink = copyInvoiceLink;
    window.closeModal = closeModal;
    window.removeLogo = removeLogo;
    
    calculateTotals();
    initAnalyticsCapture();
    
    // Check for draft after short delay
    setTimeout(() => {
        checkForDraft();
    }, 600);

    // Focus first empty field
    const companyName = document.getElementById('companyName');
    if (companyName && !companyName.value.trim()) {
        //companyName.focus();
    }

    // Template selector
    document.querySelectorAll('.template-card').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.template-card').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            this.querySelector('input[type="radio"]').checked = true;
            autoSaveDraft();
        });
    });

    // ─── FAQ ACCORDION ───
    document.querySelectorAll('.faq-question').forEach(button => {
        button.addEventListener('click', function () {

            const currentItem = this.closest('.faq-item');
            const isActive = currentItem.classList.contains('active');

            // Close all FAQs
            document.querySelectorAll('.faq-item').forEach(item => {
                item.classList.remove('active');
            });

            // Open clicked FAQ if it was previously closed
            if (!isActive) {
                currentItem.classList.add('active');
            }
        });
    });
});


</script>

</body>
</html>