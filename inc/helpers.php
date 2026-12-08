<?php
/**
 * Logs critical user actions for audit trail.
 *
 * @param PDO $pdo            Database connection
 * @param int $tenant_id       Tenant performing the action
 * @param int|null $user_id    User performing the action
 * @param string $action_type  Short name, e.g. 'return_approved'
 * @param string|null $target_table Table name affected (e.g., 'returns')
 * @param int|null $target_id  ID of the affected record
 * @param string|null $description  Human-readable summary
 * @param array|null $old_values  Previous values (optional)
 * @param array|null $new_values  New values (optional)
 */
if (!function_exists('log_action')) {
    function log_action(
        PDO $pdo,
        int $tenant_id,
        ?int $user_id,
        string $action_type,
        ?string $target_table = null,
        ?int $target_id = null,
        ?string $description = null,
        ?array $old_values = null,
        ?array $new_values = null
    ) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO action_logs (
                tenant_id,
                user_id,
                action_type,
                target_table,
                target_id,
                description,
                old_values,
                new_values,
                ip_address,
                user_agent
            ) VALUES (
                :tenant_id,
                :user_id,
                :action_type,
                :target_table,
                :target_id,
                :description,
                :old_values,
                :new_values,
                :ip_address,
                :user_agent
            )
        ");

        $stmt->execute([
            'tenant_id'   => $tenant_id,
            'user_id'     => $user_id,
            'action_type' => $action_type,
            'target_table'=> $target_table,
            'target_id'   => $target_id,
            'description' => $description,
            'old_values'  => $old_values ? json_encode($old_values, JSON_UNESCAPED_UNICODE) : null,
            'new_values'  => $new_values ? json_encode($new_values, JSON_UNESCAPED_UNICODE) : null,
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent'  => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (PDOException $e) {
        error_log("Action log failed: " . $e->getMessage());
        // You could also silently ignore logging errors if you don't want to break main flow
    }
}
}

/**
 * Supported Continental African & Global Currencies
 */
if (!function_exists('get_supported_currencies')) {
function get_supported_currencies() {
    return [
        'KES' => ['name' => 'Kenyan Shilling', 'symbol' => 'KSh', 'decimals' => 2],
        'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'decimals' => 2],
        'EUR' => ['name' => 'Euro', 'symbol' => '€', 'decimals' => 2],
        'GBP' => ['name' => 'British Pound', 'symbol' => '£', 'decimals' => 2],
        'NGN' => ['name' => 'Nigerian Naira', 'symbol' => '₦', 'decimals' => 2],
        'GHS' => ['name' => 'Ghanaian Cedi', 'symbol' => 'GH₵', 'decimals' => 2],
        'ZAR' => ['name' => 'South African Rand', 'symbol' => 'R', 'decimals' => 2],
        'TZS' => ['name' => 'Tanzanian Shilling', 'symbol' => 'TSh', 'decimals' => 2],
        'UGX' => ['name' => 'Ugandan Shilling', 'symbol' => 'USh', 'decimals' => 0],
        'RWF' => ['name' => 'Rwandan Franc', 'symbol' => 'FRw', 'decimals' => 0],
        'ETB' => ['name' => 'Ethiopian Birr', 'symbol' => 'Br', 'decimals' => 2],
        'EGP' => ['name' => 'Egyptian Pound', 'symbol' => 'E£', 'decimals' => 2],
        'ZMW' => ['name' => 'Zambian Kwacha', 'symbol' => 'ZK', 'decimals' => 2],
        'MAD' => ['name' => 'Moroccan Dirham', 'symbol' => 'DH', 'decimals' => 2],
        'XOF' => ['name' => 'West African CFA Franc', 'symbol' => 'CFA', 'decimals' => 0],
        'XAF' => ['name' => 'Central African CFA Franc', 'symbol' => 'FCFA', 'decimals' => 0],
    ];
}
}

/**
 * Get tenant active currency code and symbol
 */
if (!function_exists('get_tenant_currency')) {
function get_tenant_currency($tenant_id = null) {
    global $pdo, $connection;
    if (!$tenant_id && isset($_SESSION['tenant_id'])) {
        $tenant_id = (int)$_SESSION['tenant_id'];
    }
    
    static $currency_cache = [];
    if ($tenant_id && isset($currency_cache[$tenant_id])) {
        return $currency_cache[$tenant_id];
    }

    if ($tenant_id && function_exists('cache_remember')) {
        $redisVal = cache_remember("tenant_currency_{$tenant_id}", 300, function() use ($tenant_id, $pdo, $connection) {
            $c = 'KES';
            $s = 'KSh';
            try {
                if ($pdo) {
                    $stmt = $pdo->prepare("SELECT currency, currency_symbol FROM tenants WHERE id = ? LIMIT 1");
                    $stmt->execute([$tenant_id]);
                    if ($row = $stmt->fetch()) {
                        $c = !empty($row['currency']) ? strtoupper(trim($row['currency'])) : 'KES';
                        $s = !empty($row['currency_symbol']) ? $row['currency_symbol'] : '';
                    }
                } elseif ($connection) {
                    $res = $connection->query("SELECT currency, currency_symbol FROM tenants WHERE id = " . (int)$tenant_id . " LIMIT 1");
                    if ($res && $row = $res->fetch_assoc()) {
                        $c = !empty($row['currency']) ? strtoupper(trim($row['currency'])) : 'KES';
                        $s = !empty($row['currency_symbol']) ? $row['currency_symbol'] : '';
                    }
                }
            } catch (\Exception $e) {}
            return ['code' => $c, 'symbol' => $s];
        });
        if (!empty($redisVal['code'])) {
            $supported = get_supported_currencies();
            if (empty($redisVal['symbol'])) {
                $redisVal['symbol'] = $supported[$redisVal['code']]['symbol'] ?? $redisVal['code'];
            }
            $currency_cache[$tenant_id] = $redisVal;
            return $redisVal;
        }
    }
    
    $code = 'KES';
    $symbol = 'KSh';
    
    if ($tenant_id) {
        try {
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT currency, currency_symbol FROM tenants WHERE id = ? LIMIT 1");
                $stmt->execute([$tenant_id]);
                if ($row = $stmt->fetch()) {
                    $code = !empty($row['currency']) ? strtoupper(trim($row['currency'])) : 'KES';
                    $symbol = !empty($row['currency_symbol']) ? $row['currency_symbol'] : '';
                }
            } elseif ($connection) {
                $res = $connection->query("SELECT currency, currency_symbol FROM tenants WHERE id = " . (int)$tenant_id . " LIMIT 1");
                if ($res && $row = $res->fetch_assoc()) {
                    $code = !empty($row['currency']) ? strtoupper(trim($row['currency'])) : 'KES';
                    $symbol = !empty($row['currency_symbol']) ? $row['currency_symbol'] : '';
                }
            }
        } catch (\Exception $e) {}
    }
    
    $supported = get_supported_currencies();
    if (empty($symbol)) {
        $symbol = $supported[$code]['symbol'] ?? $code;
    }
    
    $result = ['code' => $code, 'symbol' => $symbol];
    if ($tenant_id) {
        $currency_cache[$tenant_id] = $result;
    }
    return $result;
}
}

/**
 * Format currency amount dynamically
 */
if (!function_exists('format_currency')) {
function format_currency($amount, $currency = null, $with_code = false) {
    if (!$currency) {
        $curr_info = get_tenant_currency();
        $code = $curr_info['code'];
        $symbol = $curr_info['symbol'];
    } else {
        $code = strtoupper(trim($currency));
        $supported = get_supported_currencies();
        $symbol = $supported[$code]['symbol'] ?? $code;
    }
    
    $supported = get_supported_currencies();
    $decimals = $supported[$code]['decimals'] ?? 2;
    $formatted = number_format((float)$amount, $decimals, '.', ',');
    
    if ($with_code) {
        return $symbol . ' ' . $formatted . ' ' . $code;
    }
    return $symbol . ' ' . $formatted;
}
}

/**
 * Checks if the current tenant's subscription is expired or inactive.
 * Under V-Commerce Free-Forever model, tenants without a paid subscription
 * automatically fall back to the Free plan with usage limits, rather than
 * being locked into a read-only expired state.
 */
if (!function_exists('is_subscription_expired')) {
function is_subscription_expired(): bool {
    // Under Free-Forever model, the business never hard-expires into total lockout.
    // Limits are enforced per-feature via EntitlementService.
    $_SESSION['subscription_expired'] = false;
    return false;
}
}

/**
 * Checks if current tenant has an active paid subscription.
 */
if (!function_exists('has_active_paid_subscription')) {
function has_active_paid_subscription(): bool {
    $tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
    if ($tenant_id <= 0) return false;
    if (class_exists('EntitlementService')) {
        $info = EntitlementService::getTenantPlanInfo($tenant_id);
        return !empty($info['is_paid']);
    }
    return false;
}
}

/**
 * Automatically seeds default industry-standard roles and granular permissions for a tenant.
 *
 * @param PDO $pdo
 * @param int $tenant_id
 */
if (!function_exists('seedTenantDefaultRoles')) {
function seedTenantDefaultRoles(PDO $pdo, int $tenant_id): void {
    if ($tenant_id <= 0) {
        return;
    }

    try {
        // Fetch all available permissions
        $stmt = $pdo->query("SELECT id, name, module FROM permissions");
        $allPermRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($allPermRows)) {
            return;
        }

        $permMap = [];
        $allPermIds = [];
        foreach ($allPermRows as $p) {
            $permMap[$p['name']] = (int)$p['id'];
            $allPermIds[] = (int)$p['id'];
        }

        // Define the standard roles
        $rolesToSeed = [
            'Admin' => [
                'all' => true,
            ],
            'Cashier' => [
                'perms' => [
                    'pos_access', 'print_receipts', 'process_refunds', 'process_sales', 'view_receipts', 'void_sales',
                    'read_products', 'read_categories', 'read_brands', 'read_subcategories', 'print_barcode', 'print_qrcode',
                    'read_customers', 'create_customers',
                    'read_quotations', 'create_quotations',
                    'read_sales', 'create_sales', 'approve_returns',
                    'read_payments', 'create_payments', 'process_payments',
                    'read_branches'
                ]
            ],
            'Sales Representative' => [
                'perms' => [
                    'pos_access', 'print_receipts', 'process_sales', 'view_receipts', 'read_sales', 'create_sales',
                    'read_quotations', 'create_quotations', 'write_quotations',
                    'read_invoices', 'create_invoices', 'print_invoices',
                    'read_customers', 'create_customers', 'write_customers',
                    'read_leads', 'create_leads', 'edit_leads',
                    'read_proposals', 'create_proposals', 'edit_proposals',
                    'read_products', 'read_categories', 'read_brands', 'read_subcategories',
                    'read_branches'
                ]
            ],
            'Inventory Manager' => [
                'perms' => [
                    'read_products', 'create_products', 'write_products', 'delete_products',
                    'read_categories', 'create_categories', 'write_categories', 'delete_categories',
                    'read_brands', 'create_brands', 'write_brands', 'delete_brands',
                    'read_subcategories', 'create_subcategories', 'write_subcategories', 'delete_subcategories',
                    'print_barcode', 'print_qrcode', 'export_products', 'import_products',
                    'read_inventory', 'create_inventory', 'write_inventory', 'export_inventory', 'import_inventory',
                    'read_suppliers', 'create_suppliers', 'write_suppliers', 'export_suppliers',
                    'read_purchases', 'create_purchases', 'write_purchases', 'export_purchases',
                    'read_inventory_reports', 'read_product_reports',
                    'read_branches'
                ]
            ],
            'Accountant' => [
                'perms' => [
                    'read_invoices', 'create_invoices', 'edit_invoices', 'export_invoices', 'print_invoices',
                    'read_payments', 'create_payments', 'process_payments', 'export_payments', 'view_payment_reports',
                    'read_expenditures', 'create_expenditures', 'edit_expenditures', 'export_expenditures',
                    'read_ledger', 'write_ledger', 'export_ledger',
                    'read_transactions', 'create_transactions', 'edit_transactions', 'export_transactions',
                    'read_taxes', 'create_taxes', 'edit_taxes',
                    'read_settlements', 'process_settlements', 'export_settlements',
                    'read_accounting', 'create_accounting', 'write_accounting', 'export_accounting',
                    'read_financial_reports', 'read_sales_reports', 'read_reports'
                ]
            ]
        ];

        // Fetch existing role names for this tenant (case-insensitive check)
        $rStmt = $pdo->prepare("SELECT LOWER(TRIM(name)) FROM roles WHERE tenant_id = ?");
        $rStmt->execute([$tenant_id]);
        $existingRoleNames = $rStmt->fetchAll(PDO::FETCH_COLUMN);

        $insertRole = $pdo->prepare("INSERT INTO roles (tenant_id, name, status, created_at) VALUES (?, ?, 'active', NOW())");
        $insertPerm = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted, created_at) VALUES (?, ?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE granted = 1");

        foreach ($rolesToSeed as $rName => $cfg) {
            if (in_array(strtolower(trim($rName)), $existingRoleNames)) {
                continue; // Do not overwrite or duplicate existing roles
            }

            $insertRole->execute([$tenant_id, $rName]);
            $roleId = (int)$pdo->lastInsertId();

            if (!empty($cfg['all'])) {
                foreach ($allPermIds as $pId) {
                    $insertPerm->execute([$roleId, $pId, $tenant_id]);
                }
            } elseif (!empty($cfg['perms'])) {
                foreach ($cfg['perms'] as $permIdentifier) {
                    if (isset($permMap[$permIdentifier])) {
                        $insertPerm->execute([$roleId, $permMap[$permIdentifier], $tenant_id]);
                    }
                }
            }
        }
    } catch (Exception $e) {
        error_log("Failed to seed default roles for tenant {$tenant_id}: " . $e->getMessage());
    }
}
}

/**
 * Get dynamic system trial duration in days from pricing_tiers table.
 * Single source of truth across the whole application.
 *
 * @param PDO|null $pdo Database connection (optional)
 * @return int Number of trial days (defaults to 30)
 */
if (!function_exists('get_system_trial_days')) {
function get_system_trial_days(?PDO $pdo = null): int {
    static $cachedTrialDays = null;
    if ($cachedTrialDays !== null) {
        return $cachedTrialDays;
    }

    try {
        if (!$pdo) {
            global $pdo;
            if (!$pdo && function_exists('getPDO')) {
                $pdo = getPDO();
            }
        }
        if ($pdo instanceof PDO) {
            $stmt = $pdo->query("SELECT trial_days FROM pricing_tiers WHERE is_trial = 1 AND is_active = 1 LIMIT 1");
            $val = $stmt ? $stmt->fetchColumn() : null;
            if ($val !== false && $val !== null && (int)$val > 0) {
                $cachedTrialDays = (int)$val;
                return $cachedTrialDays;
            }
        }
    } catch (Throwable $e) {
        // Fallback if column not yet added or DB error
    }

    $cachedTrialDays = 30;
    return $cachedTrialDays;
}
}

if (!function_exists('get_trial_days')) {
function get_trial_days(?PDO $pdo = null): int {
    return get_system_trial_days($pdo);
}
}

if (!function_exists('isSuperAdmin')) {
function isSuperAdmin(): bool {
    if (!isset($_SESSION['uid']) && !isset($_SESSION['user_id'])) return false;
    $uid = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
    if ($uid === -1) return true;
    if (!empty($_SESSION['is_super_admin'])) return true;

    $email = strtolower(trim((string)($_SESSION['user_email'] ?? $_SESSION['email'] ?? '')));
    $superEmails = [
        'info@veen.africa', 
        'mosecanon46@gmail.com', 
        'brucent50@gmail.com', 
        'support@veen.africa', 
        'canoncode46@gmail.com', 
        'sales@veen.africa',
        'veenafrica@gmail.com'
    ];
    if (!empty($email) && in_array($email, $superEmails)) {
        $_SESSION['is_super_admin'] = true;
        return true;
    }

    $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
    if (in_array($role, ['superuser', 'superadmin', 'super_admin'])) {
        $_SESSION['is_super_admin'] = true;
        return true;
    }

    // Check database role name if role is numeric ID
    global $pdo;
    if (!$pdo && function_exists('getPDO')) $pdo = getPDO();
    if ($pdo && $uid > 0) {
        try {
            $stmt = $pdo->prepare("SELECT r.name, u.email FROM users u LEFT JOIN roles r ON u.role = r.id WHERE u.id = ? LIMIT 1");
            $stmt->execute([$uid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $dbEmail = strtolower(trim((string)($row['email'] ?? '')));
                if (in_array($dbEmail, $superEmails)) {
                    $_SESSION['is_super_admin'] = true;
                    return true;
                }
                $roleName = strtolower(trim((string)($row['name'] ?? '')));
                if (in_array($roleName, ['super admin', 'superadmin', 'superuser', 'super_admin'])) {
                    $_SESSION['is_super_admin'] = true;
                    return true;
                }
            }
        } catch (Exception $e) {}
    }

    if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] === 0 && ($role === 'admin' || $role === '1')) {
        $_SESSION['is_super_admin'] = true;
        return true;
    }

    return false;
}
}
?>
