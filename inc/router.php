<?php
class Router {
    private $routes = [];

    public function get($route, $file){
        $this->routes['GET'][$route] = $file;
    }

    public function post($route, $file){
        $this->routes['POST'][$route] = $file;
    }

    public function any($route, $file){
        $this->routes['GET'][$route] = $file;
        $this->routes['POST'][$route] = $file;
    }

    public function dispatch($url){
        global $pdo, $connection, $router;
        if (!isset($pdo) || !$pdo) {
            $pdo = function_exists('getPDO') ? getPDO() : null;
        }
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        // Handle empty URL
        if (empty($url)) {
            $url = '/';
        }
        
        // Ensure URL starts with /
        if ($url !== '/') {
            $url = '/' . ltrim($url, '/');
        }

        // If URL has redundant /pos/ prefix (e.g. /pos/dashboard, /pos/products) but is not the /pos terminal itself
        if (strpos($url, '/pos/') === 0) {
            $url = substr($url, 4); // strips leading /pos so /pos/dashboard becomes /dashboard
        }

        // Determine candidate routes: exact method routes, plus fallback to GET routes for POST/PUT
        $candidateMethods = [$method];
        if ($method !== 'GET') {
            $candidateMethods[] = 'GET';
        }

        foreach ($candidateMethods as $m) {
            if (!isset($this->routes[$m])) continue;

            foreach ($this->routes[$m] as $route => $file) {
                // Convert route pattern to regex
                $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route);
                $pattern = "#^" . $pattern . "$#";

                if (preg_match($pattern, $url, $matches)) {
                    // Check subscription expired guard for mutating write requests (POST/PUT/DELETE)
                    if (function_exists('is_subscription_expired') && is_subscription_expired()) {
                        if ($method === 'POST' || $method === 'PUT' || $method === 'DELETE') {
                            $cleanUrl = '/' . trim($url, '/');
                            $write_prefixes = [
                                '/add-', '/crm-invoices/create', '/crm-invoices/edit',
                                '/crm-quotes/create', '/crm-quotes/edit', '/crm-quotes/convert',
                                '/proposals/create', '/proposals/edit', '/projects/create',
                                '/stock-adjustment', '/edit-product'
                            ];
                            $is_blocked = false;
                            foreach ($write_prefixes as $prefix) {
                                if (strpos($cleanUrl, $prefix) === 0) {
                                    $is_blocked = true;
                                    break;
                                }
                            }
                            if ($is_blocked) {
                                header('Content-Type: application/json');
                                echo json_encode(['success' => false, 'message' => 'Action disabled. Your subscription has expired and the platform is in read-only mode. Please renew your plan to perform this action.']);
                                exit;
                            }
                        }
                    }

                    array_shift($matches);
                    $_GET['params'] = $matches;
                    $_SERVER['PHP_SELF'] = '/' . ltrim($file, '/');
                    $_SERVER['SCRIPT_NAME'] = '/' . ltrim($file, '/');
                    require $file;
                    return;
                }
            }
        }

        // Direct file fallback: serve by path when a matching file exists.
        // This makes the app robust when Apache's "-f" rewrite condition does
        // not short-circuit real files (e.g. /pos/ajax/*.php or /pos/assets/*),
        // which would otherwise be rewritten here and 404.
        $directFile = trim(urldecode((string)$url), '/');
        if ($directFile !== '' && strpos($directFile, '..') === false) {
            $appRoot = realpath(__DIR__ . '/..');
            $candidate = $directFile;
            $realCandidate = $appRoot ? realpath($appRoot . '/' . $candidate) : false;

            // Static assets (css/js/images/fonts): serve the real file.
            if ($realCandidate && is_file($realCandidate) && $appRoot && strpos($realCandidate, $appRoot) === 0) {
                $ext = strtolower(pathinfo($realCandidate, PATHINFO_EXTENSION));
                $staticExts = ['css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'webp' => 'image/webp', 'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'eot' => 'application/vnd.ms-fontobject', 'map' => 'application/json', 'txt' => 'text/plain; charset=utf-8'];
                if (isset($staticExts[$ext])) {
                    if (!headers_sent()) {
                        header('Content-Type: ' . $staticExts[$ext]);
                        header('Content-Length: ' . filesize($realCandidate));
                    }
                    readfile($realCandidate);
                    return;
                }
            }

            // PHP files by exact path (e.g. ajax/support_chat.php) or extension-less (fleet-management -> fleet-management.php).
            $phpCandidates = [];
            if (strtolower(substr($candidate, -4)) === '.php') $phpCandidates[] = $candidate;
            $phpCandidates[] = $candidate . '.php';
            foreach ($phpCandidates as $phpFile) {
                $realPhp = $appRoot ? realpath($appRoot . '/' . $phpFile) : false;
                if ($realPhp && is_file($realPhp) && $appRoot && strpos($realPhp, $appRoot) === 0) {
                    $_SERVER['PHP_SELF'] = '/' . str_replace('\\', '/', substr($realPhp, strlen($appRoot) + 1));
                    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'];
                    require $realPhp;
                    return;
                }
            }
        }

        http_response_code(404);
        if (file_exists('pages/errors/404.php')) {
            require 'pages/errors/404.php';
        } else {
            echo "<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>404 Not Found</h1><p>The requested URL was not found on this server.</p></body></html>";
        }
    }
}

$router = new Router();

/*
|--------------------------------------------------------------------------
| Web Routes (Laravel Style)
|--------------------------------------------------------------------------
*/
    
$router->get('/', 'dashboard.php');
$router->get('/dashboard', 'dashboard.php');

$router->get('/login', 'signin.php');
$router->get('/signin', 'signin.php');
$router->get('/signup', 'signup.php');
$router->get('/register', 'signup.php');
$router->get('/forgot-password', 'forgot-password.php');

// Google Authentication
$router->any('/auth/google', 'google-auth.php');
$router->any('/auth/google/callback', 'google-auth.php');
$router->any('/auth/google/signup', 'google-auth.php');

$router->get('/contact', 'contact.php');
$router->get('/corporate', 'corporate.php');

$router->get('/invoices', 'invoice.php');
$router->get('/view-invoice/{id}', 'invoice_pdf.php');
$router->get('/download-invoice/{id}', 'invoice_pdf.php');
$router->get('/invoice/thanks/{id}', 'invoice_thanks.php');
$router->get('/generate-invoice/edit/{id}', 'invoice.php');

$router->get('/sales-returns', 'sales-returns.php');
$router->get('/refunds', 'refunds.php');
$router->get('/quotations', 'quotation.php');

// Products & Inventory
$router->get('/products', 'products.php');
$router->get('/add-product', 'add-product.php');
$router->get('/edit-product/{id}', 'edit-product.php');
$router->get('/best-seller', 'best-seller.php');
$router->get('/low-stocks', 'low-stocks.php');
$router->get('/manage-stocks', 'manage-stocks.php');
$router->get('/barcode', 'barcode.php');
$router->get('/stock-adjustment', 'stock-adjustment.php');
$router->get('/product-details/{id}', 'product-details.php');

// Categories & Brands
$router->get('/categories', 'categories.php');
$router->get('/category-list', 'category-list.php');
$router->get('/add-category', 'add_category.php');
$router->get('/brands', 'brands.php');
$router->get('/add-brand', 'add_brand.php');
$router->get('/subcategories', 'subcategories.php');
$router->get('/add-subcategory', 'add_subcategory.php');

// Customers & Suppliers
$router->get('/customers', 'customers.php');
$router->get('/suppliers', 'suppliers.php');

// Reports
$router->get('/inventory-report', 'inventory-report.php');
$router->get('/product-report', 'product-report.php');
$router->get('/sales-report', 'sales-report.php');
$router->get('/product-expiry-report', 'product-expiry-report.php');
$router->get('/product-quantity-alert', 'product-quantity-alert.php');

// User Management
$router->get('/users', 'users.php');
$router->get('/add-user', 'add_user.php');
$router->get('/permissions', 'permissions.php');
$router->get('/permissions/{id}', 'permissions.php');
$router->get('/roles', 'roles.php');
$router->get('/roles-permissions', 'roles-permissions.php');
$router->get('/profile', 'profile.php');

// Branches & Warehouse
$router->get('/branches', 'branches.php');
$router->any('/switch_branch', 'switch_branch.php');
$router->any('/switch-branch', 'switch_branch.php');
$router->any('/switch_company', 'switch_company.php');
$router->any('/switch-company', 'switch_company.php');
$router->get('/warehouse', 'warehouse.php');
$router->get('/add-warehouse', 'add_warehouse.php');

// POS & Others
$router->get('/pos', 'pos.php');
$router->get('/receipt', 'receipt.php');
$router->get('/preview-invoice', 'preview_invoice.php');

// Authentication
$router->get('/logout', 'logout.php');
$router->get('/forgot-password', 'forgot-password.php');
$router->get('/register', 'register.php');
$router->get('/signup', 'signup.php');
$router->get('/verify', 'verify.php');
$router->get('/verify-otp', 'verify-otp.php');

// Settings & Configuration
$router->get('/mpesa-setup', 'mpesa-setup.php');

// Fallback routes (existing)
$router->get('/plan/{slug}/{id}', 'plan.php');
$router->get('/business-plans/download', 'business-plans/download.php');

$router->get('/project', 'project.php');
$router->get('/project/{slug}', 'project-view.php');

// ===== V-COMMERCE: CRM & Pipeline =====
$router->get('/leads', 'leads.php');
$router->get('/proposals', 'proposals.php');
$router->get('/proposals/create', 'proposal-create.php');
$router->get('/proposals/edit/{id}', 'proposal-edit.php');
$router->get('/proposals/view/{id}', 'proposal-view.php');

// ===== V-COMMERCE: Finance & Accounting =====
$router->get('/crm-invoices', 'crm-invoices.php');
$router->get('/crm-invoices/create', 'crm-invoice-create.php');
$router->any('/crm-invoices/edit/{id}', 'crm-invoice-edit.php');
$router->get('/crm-invoices/view/{id}', 'crm-invoice-view.php');
$router->get('/crm-receipts/view/{id}', 'crm-receipt-view.php');
$router->get('/crm-receipts/view/{uuid}', 'crm-receipt-view.php');
$router->get('/crm-receipt/{uuid}', 'crm-receipt-view.php');
$router->get('/receipt/{uuid}', 'crm-receipt-view.php');
$router->get('/pdf/invoice/{uuid}', 'download_pdf.php');
$router->get('/pdf/receipt/{uuid}', 'download_receipt_pdf.php');
$router->get('/pdf/quote/{uuid}', 'download_pdf.php');
$router->get('/crm-receipt-view', 'crm-receipt-view.php');
$router->get('/crm-quotes', 'crm-quotes.php');
$router->get('/crm-quotes/create', 'crm-quote-create.php');
$router->any('/crm-quotes/edit/{id}', 'crm-quote-edit.php');
$router->get('/crm-quotes/view/{id}', 'crm-quote-view.php');
$router->any('/crm-quotes/convert/{id}', 'crm-quote-convert.php');



$router->any('/transactions', 'transactions.php');
$router->any('/transactions.php', 'transactions.php');
$router->any('/transaction-categories', 'transaction-categories.php');
$router->any('/transaction-categories.php', 'transaction-categories.php');
$router->any('/taxes', 'taxes.php');
$router->any('/taxes.php', 'taxes.php');
$router->any('/expenditures', 'expenditures.php');
$router->any('/expenditures.php', 'expenditures.php');
$router->any('/expenses', 'expenditures.php');
$router->any('/expenses.php', 'expenditures.php');
$router->any('/api/expenditures/create', 'api/expenditures/create.php');
$router->any('/api/expenditures/create.php', 'api/expenditures/create.php');

// ===== V-COMMERCE: Services & Job Cards =====
$router->get('/service-dashboard', 'service-dashboard.php');
$router->get('/service-dashboard.php', 'service-dashboard.php');
$router->get('/job-cards', 'job-cards.php');
$router->get('/job-cards.php', 'job-cards.php');
$router->any('/create-job-card', 'create-job-card.php');
$router->any('/create-job-card/{id}', 'create-job-card.php');
$router->any('/create-job-card.php', 'create-job-card.php');
$router->any('/edit-job-card/{id}', 'edit-job-card.php');
$router->any('/edit-job-card.php', 'edit-job-card.php');
$router->get('/view-job-card/{id}', 'view-job-card.php');
$router->get('/view-job-card.php', 'view-job-card.php');
$router->get('/service-catalog', 'service-catalog.php');
$router->get('/service-catalog.php', 'service-catalog.php');
$router->get('/job-card-print', 'job-card-print.php');
$router->get('/job-card-print/{id}', 'job-card-print.php');
$router->get('/job-card-print.php', 'job-card-print.php');
$router->get('/service-reports', 'service-reports.php');
$router->get('/service-reports.php', 'service-reports.php');

// ===== V-COMMERCE: Logistics & Freight Management =====
$router->get('/logistics', 'logistics-dashboard.php');
$router->get('/logistics.php', 'logistics-dashboard.php');
$router->get('/logistics-dashboard', 'logistics-dashboard.php');
$router->get('/logistics-dashboard.php', 'logistics-dashboard.php');
$router->get('/shipments', 'shipments.php');
$router->get('/shipments.php', 'shipments.php');
$router->any('/create-shipment', 'create-shipment.php');
$router->any('/create-shipment/{id}', 'create-shipment.php');
$router->any('/create-shipment.php', 'create-shipment.php');
$router->any('/edit-shipment/{id}', 'create-shipment.php');
$router->any('/view-shipment/{id}', 'view-shipment.php');
$router->any('/view-shipment.php', 'view-shipment.php');
$router->get('/waybill-print', 'waybill-print.php');
$router->get('/waybill-print/{id}', 'waybill-print.php');
$router->get('/waybill-print.php', 'waybill-print.php');
$router->any('/track-shipment', 'track-shipment.php');
$router->any('/track-shipment/{id}', 'track-shipment.php');
$router->any('/track-shipment.php', 'track-shipment.php');
$router->get('/fleet-management', 'fleet-management.php');
$router->get('/fleet-management.php', 'fleet-management.php');
$router->get('/driver-management', 'driver-management.php');
$router->get('/driver-management.php', 'driver-management.php');
$router->get('/logistics-trips', 'logistics-trips.php');
$router->get('/logistics-trips.php', 'logistics-trips.php');
$router->any('/create-trip', 'create-trip.php');
$router->any('/create-trip.php', 'create-trip.php');
$router->get('/manifest-print', 'manifest-print.php');
$router->get('/manifest-print/{id}', 'manifest-print.php');
$router->get('/manifest-print.php', 'manifest-print.php');
$router->get('/logistics-rates', 'logistics-rates.php');
$router->get('/logistics-rates.php', 'logistics-rates.php');
$router->get('/logistics-reports', 'logistics-reports.php');
$router->get('/logistics-reports.php', 'logistics-reports.php');
$router->get('/logistics-consolidations', 'logistics-consolidations.php');
$router->get('/logistics-consolidations.php', 'logistics-consolidations.php');
$router->get('/master-manifest-print', 'master-manifest-print.php');
$router->get('/master-manifest-print/{id}', 'master-manifest-print.php');
$router->get('/master-manifest-print.php', 'master-manifest-print.php');
$router->get('/master-consolidation-print', 'master-manifest-print.php');
$router->get('/master-consolidation-print/{id}', 'master-manifest-print.php');
$router->get('/master-consolidation-print.php', 'master-manifest-print.php');
$router->get('/container-management', 'container-management.php');
$router->get('/container-management.php', 'container-management.php');
$router->get('/customs-compliance', 'customs-compliance.php');
$router->get('/customs-compliance.php', 'customs-compliance.php');

// ===== V-COMMERCE: Projects & Workspace =====
$router->get('/projects', 'projects.php');
$router->get('/projects/create', 'project-create.php');
$router->get('/projects/view/{id}', 'project-view-detail.php');
$router->get('/workspace-tasks', 'workspace-tasks.php');
$router->get('/file-storage', 'file-storage.php');
$router->get('/sticky-notes', 'sticky-notes.php');
$router->any('/calendar', 'calendar.php');

// ===== V-COMMERCE: Human Resources =====
$router->get('/employees', 'employees.php');
$router->get('/hr-salaries', 'hr-salaries.php');
$router->get('/hr-leaves', 'hr-leaves.php');
$router->get('/hr-timesheets', 'hr-timesheets.php');

// ===== V-COMMERCE: Support Centre & M-Pesa Connect =====
$router->any('/support', 'support.php');
$router->any('/support.php', 'support.php');
$router->any('/help', 'support.php');
$router->any('/mpesa-connect', 'mpesa-setup.php');
$router->any('/mpesa-setup', 'mpesa-setup.php');
$router->any('/mpesa-setup.php', 'mpesa-setup.php');
$router->any('/api/mpesa-callback', 'api/payments/mpesa-callback.php');

// ===== V-COMMERCE: Communications =====
$router->get('/email-box', 'email-box.php');
$router->get('/team-chat', 'team-chat.php');
$router->any('/bulk-sms', 'bulk-sms.php');

// ===== V-COMMERCE: Super Admin Master Control =====
$router->any('/super-admin', 'super-admin/index.php');
$router->any('/super-admin/', 'super-admin/index.php');
$router->any('/super-admin/tenants', 'super-admin/tenants.php');
$router->any('/super-admin/analytics', 'super-admin/analytics.php');
$router->any('/super-admin/sender-ids', 'super-admin/sender-ids.php');
$router->any('/super-admin/sms-management', 'super-admin/sms-management.php');
$router->any('/super-admin/troubleshoot', 'super-admin/troubleshoot.php');
$router->any('/super-admin/activity-logs', 'super-admin/activity-logs.php');
$router->any('/super-admin/messages', 'super-admin/messages.php');
$router->any('/super-admin/support', 'super-admin/support.php');
$router->any('/admin-panel', 'super-admin/index.php');

// ===== V-COMMERCE: Settings =====
$router->get('/company-profile', 'company-profile.php');

// ===== V-COMMERCE: Subscription & Billing =====
$router->get('/subscription', 'subscription.php');
$router->get('/subscription-status', 'subscription.php');

// ===== V-COMMERCE: PDF Downloads =====
$router->get('/download-pdf', 'download_pdf.php');
$router->get('/crm-invoices/pdf/{id}', 'download_pdf.php');
$router->get('/crm-quotes/pdf/{id}', 'download_pdf.php');

// ===== V-COMMERCE: Automated Scheduled Tasks =====
$router->any('/cron/abandoned-reminders', 'cron/abandoned_registration_reminder.php');