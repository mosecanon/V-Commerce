<?php
/**
 * V-COMMERCE ENTITLEMENT & MONETIZATION SERVICE
 * 
 * Centralized service managing Free plan limits, monthly usage counters,
 * permanent resource quotas, dynamic introductory trials, and paid plan inheritance.
 */

if (!defined('ENTITLEMENT_SERVICE_LOADED')) {
    define('ENTITLEMENT_SERVICE_LOADED', true);
}

class EntitlementService {
    private static ?PDO $pdo = null;
    private static array $planCache = [];
    private static array $entitlementCache = [];

    public static function setPDO(PDO $pdoInstance): void {
        self::$pdo = $pdoInstance;
    }

    private static function getDB(): PDO {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        global $pdo;
        if ($pdo instanceof PDO) {
            self::$pdo = $pdo;
            return self::$pdo;
        }
        if (function_exists('getPDO')) {
            self::$pdo = getPDO();
            return self::$pdo;
        }
        throw new RuntimeException("EntitlementService: PDO connection is not initialized.");
    }

    /**
     * Get system trial duration in days (dynamic source of truth)
     */
    public static function getTrialDays(): int {
        try {
            $db = self::getDB();
            if (function_exists('get_system_trial_days')) {
                return get_system_trial_days($db);
            }
            $stmt = $db->query("SELECT trial_days FROM pricing_tiers WHERE is_trial = 1 AND is_active = 1 LIMIT 1");
            $val = $stmt ? $stmt->fetchColumn() : null;
            if ($val !== false && $val !== null && (int)$val > 0) {
                return (int)$val;
            }
        } catch (Throwable $e) {}
        return 30;
    }

    /**
     * Normalize feature key aliases
     */
    public static function normalizeFeature(string $feature): string {
        $feature = strtolower(trim($feature));
        $aliasMap = [
            'pos'              => 'pos_transactions',
            'pos_sale'         => 'pos_transactions',
            'pos_order'        => 'pos_transactions',
            'projects'         => 'workspace_projects',
            'project'          => 'workspace_projects',
            'storage'          => 'file_storage',
            'files'            => 'file_storage',
            'file'             => 'file_storage',
            'notes'            => 'sticky_notes',
            'sticky_note'      => 'sticky_notes',
            'task'             => 'tasks',
            'roles'            => 'additional_roles',
            'role'             => 'additional_roles',
            'expenditure'      => 'expenses',
            'expenditures'     => 'expenses',
            'invoice'          => 'invoices',
            'quotation'        => 'quotations',
            'customer'         => 'customers',
            'product'          => 'products',
            'branch'           => 'branches',
            'locations'        => 'branches',
            'chat'             => 'communication',
            'email'            => 'communication',
            'comms'            => 'communication',
            'hrm'              => 'hr',
            'employee'         => 'hr',
            'employees'        => 'hr',
        ];
        return $aliasMap[$feature] ?? $feature;
    }

    /**
     * Clear memoized plan and entitlement caches
     */
    public static function clearCache(?int $businessId = null): void {
        if ($businessId !== null) {
            unset(self::$planCache[$businessId], self::$entitlementCache[$businessId]);
        } else {
            self::$planCache = [];
            self::$entitlementCache = [];
        }
    }

    /**
     * Determines whether the tenant is on an active paid plan or on the Free plan.
     */
    public static function getTenantPlanInfo(int $businessId, bool $fresh = false): array {
        if ($businessId <= 0) {
            return [
                'is_paid'          => false,
                'tier_id'          => 0,
                'plan_key'         => 'FREE',
                'plan_name'        => 'Free Plan',
                'status'           => 'FREE',
                'max_users'        => 1,
                'max_branches'     => 1,
                'subscription_id'  => null,
                'end_date'         => null,
                'is_superuser'     => false,
            ];
        }

        // Check superuser session bypass
        if ((isset($_SESSION['uid']) && $_SESSION['uid'] == -1) || (isset($_SESSION['role']) && $_SESSION['role'] === 'superuser')) {
            return [
                'is_paid'          => true,
                'tier_id'          => 999,
                'plan_key'         => 'SUPERUSER',
                'plan_name'        => 'Super Administrator',
                'status'           => 'ACTIVE',
                'max_users'        => 9999,
                'max_branches'     => 9999,
                'subscription_id'  => null,
                'end_date'         => null,
                'is_superuser'     => true,
            ];
        }

        if (!$fresh && isset(self::$planCache[$businessId])) {
            return self::$planCache[$businessId];
        }

        $db = self::getDB();
        try {
            $stmt = $db->prepare("
                SELECT s.*, pt.tier_id, pt.tier_name, pt.max_users, pt.max_branches, pt.features, pt.is_trial
                FROM subscriptions s
                LEFT JOIN pricing_tiers pt ON s.plan_id = pt.tier_id
                WHERE s.tenant_id = ? AND s.status != 'void'
                ORDER BY (s.status = 'active' OR s.status = 'trialing') DESC, s.created_at DESC, s.id DESC
                LIMIT 1
            ");
            $stmt->execute([$businessId]);
            $sub = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($sub) {
                $status   = strtolower($sub['status'] ?? '');
                $tierId   = (int)($sub['tier_id'] ?? $sub['plan_id'] ?? 0);
                $isTrial  = (!empty($sub['is_trial']) || $tierId === 1);
                $endDate  = $sub['end_date'] ?: $sub['trial_end'];

                $isExpired = ($status !== 'active' && $status !== 'trialing');
                if ($endDate !== null) {
                    $expTs = strtotime($endDate . (strlen($endDate) === 10 ? ' 23:59:59' : ''));
                    if ($expTs < time()) {
                        $isExpired = true;
                    }
                }

                // A subscription is a valid active PAID plan only if:
                // 1) Not expired
                // 2) Active/trialing status
                // 3) Not the legacy 'Free Trial' tier (tier_id > 1 and is_trial = 0)
                if (!$isExpired && ($status === 'active' || $status === 'trialing') && !$isTrial && $tierId > 1) {
                    $planInfo = [
                        'is_paid'          => true,
                        'tier_id'          => $tierId,
                        'plan_key'         => strtoupper($sub['tier_name'] ?: 'PAID'),
                        'plan_name'        => $sub['tier_name'] ?: 'Paid Plan',
                        'status'           => 'ACTIVE',
                        'max_users'        => (int)($sub['max_users'] ?? 1),
                        'max_branches'     => (int)($sub['max_branches'] ?? 1),
                        'subscription_id'  => (int)$sub['id'],
                        'end_date'         => $endDate,
                        'is_superuser'     => false,
                    ];
                    self::$planCache[$businessId] = $planInfo;
                    return $planInfo;
                }
            }
        } catch (Exception $e) {
            error_log("EntitlementService::getTenantPlanInfo error: " . $e->getMessage());
        }

        // Fallback: Business is FREE (free-forever)
        $freePlan = [
            'is_paid'          => false,
            'tier_id'          => 0,
            'plan_key'         => 'FREE',
            'plan_name'        => 'Free Plan',
            'status'           => 'FREE',
            'max_users'        => 1,
            'max_branches'     => 1,
            'subscription_id'  => null,
            'end_date'         => null,
            'is_superuser'     => false,
        ];
        self::$planCache[$businessId] = $freePlan;
        return $freePlan;
    }

    public static function isFreePlan(int $businessId): bool {
        $info = self::getTenantPlanInfo($businessId);
        return !$info['is_paid'];
    }

    /**
     * Fetch entitlement rule from plan_entitlements
     */
    public static function getPlanEntitlement(string $planKey, string $featureKey): ?array {
        $featureKey = self::normalizeFeature($featureKey);
        $cacheKey   = "{$planKey}:{$featureKey}";

        if (isset(self::$entitlementCache[$cacheKey])) {
            return self::$entitlementCache[$cacheKey];
        }

        $db = self::getDB();
        try {
            $stmt = $db->prepare("SELECT * FROM plan_entitlements WHERE plan_key = ? AND feature_key = ? AND is_enabled = 1 LIMIT 1");
            $stmt->execute([$planKey, $featureKey]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                self::$entitlementCache[$cacheKey] = $row;
                return $row;
            }
        } catch (Exception $e) {
            error_log("EntitlementService::getPlanEntitlement error: " . $e->getMessage());
        }

        // Hardcoded defaults fallback if database table not reachable
        $trialDays = self::getTrialDays();
        $defaults = [
            'invoices'           => ['limit_type' => 'usage', 'limit_value' => 30, 'reset_period' => 'monthly'],
            'quotations'         => ['limit_type' => 'usage', 'limit_value' => 20, 'reset_period' => 'monthly'],
            'customers'          => ['limit_type' => 'resource', 'limit_value' => 15, 'reset_period' => 'none'],
            'products'           => ['limit_type' => 'resource', 'limit_value' => 50, 'reset_period' => 'none'],
            'expenses'           => ['limit_type' => 'usage', 'limit_value' => 30, 'reset_period' => 'monthly'],
            'pos_transactions'   => ['limit_type' => 'usage', 'limit_value' => 100, 'reset_period' => 'monthly'],
            'branches'           => ['limit_type' => 'resource', 'limit_value' => 1, 'reset_period' => 'none'],
            'workspace_projects' => ['limit_type' => 'resource', 'limit_value' => 10, 'reset_period' => 'none'],
            'file_storage'       => ['limit_type' => 'storage', 'limit_value' => 15728640, 'reset_period' => 'none'],
            'sticky_notes'       => ['limit_type' => 'unlimited', 'limit_value' => null, 'reset_period' => 'none'],
            'tasks'              => ['limit_type' => 'unlimited', 'limit_value' => null, 'reset_period' => 'none'],
            'hr'                 => ['limit_type' => 'trial', 'limit_value' => $trialDays, 'reset_period' => 'once'],
            'communication'      => ['limit_type' => 'trial', 'limit_value' => $trialDays, 'reset_period' => 'once'],
            'additional_roles'   => ['limit_type' => 'restricted', 'limit_value' => 0, 'reset_period' => 'none'],
        ];

        return $defaults[$featureKey] ?? null;
    }

    /**
     * Current monthly period date boundaries
     */
    public static function getCurrentMonthlyPeriod(): array {
        return [
            'start'      => date('Y-m-01'),
            'end'        => date('Y-m-t'),
            'reset_date' => date('Y-m-01', strtotime('+1 month')),
            'month_name' => date('F Y'),
        ];
    }

    /**
     * Get usage count for a feature in the current period / table
     */
    public static function getCurrentUsage(int $businessId, string $featureKey): int|float {
        $featureKey = self::normalizeFeature($featureKey);
        $db = self::getDB();

        switch ($featureKey) {
            case 'invoices':
            case 'quotations':
            case 'expenses':
            case 'pos_transactions':
                $period = self::getCurrentMonthlyPeriod();
                $stmt = $db->prepare("
                    SELECT usage_count 
                    FROM usage_records 
                    WHERE business_id = ? AND feature_key = ? AND period_start = ?
                    LIMIT 1
                ");
                $stmt->execute([$businessId, $featureKey, $period['start']]);
                return (int)($stmt->fetchColumn() ?: 0);

            case 'customers':
                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM customers 
                    WHERE tenant_id = ? AND (status != 'deleted' OR status IS NULL)
                ");
                $stmt->execute([$businessId]);
                return (int)$stmt->fetchColumn();

            case 'products':
                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM products 
                    WHERE tenant_id = ? AND (status != 0 OR status IS NULL)
                ");
                $stmt->execute([$businessId]);
                return (int)$stmt->fetchColumn();

            case 'branches':
                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM locations 
                    WHERE tenant_id = ? AND type = 'branch' AND (status != 0 OR status IS NULL)
                ");
                $stmt->execute([$businessId]);
                return (int)$stmt->fetchColumn();

            case 'workspace_projects':
                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM projects 
                    WHERE tenant_id = ?
                ");
                $stmt->execute([$businessId]);
                return (int)$stmt->fetchColumn();

            case 'file_storage':
                $stmt = $db->prepare("
                    SELECT COALESCE(SUM(file_size), 0) 
                    FROM file_storage 
                    WHERE tenant_id = ?
                ");
                $stmt->execute([$businessId]);
                return (float)$stmt->fetchColumn();

            case 'tasks':
                $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE tenant_id = ?");
                $stmt->execute([$businessId]);
                return (int)$stmt->fetchColumn();

            case 'sticky_notes':
                $stmt = $db->prepare("SELECT COUNT(*) FROM sticky_notes WHERE tenant_id = ?");
                $stmt->execute([$businessId]);
                return (int)$stmt->fetchColumn();

            default:
                return 0;
        }
    }

    /**
     * Check/activate dynamic introductory trial for HR and Communication
     */
    public static function getFeatureTrialStatus(int $businessId, string $featureKey, bool $autoActivate = false): array {
        $featureKey = self::normalizeFeature($featureKey);
        $plan = self::getTenantPlanInfo($businessId);

        // Paid users always have full introductory/permanent access
        if ($plan['is_paid']) {
            return [
                'allowed'        => true,
                'is_trial'       => false,
                'remaining_days' => 999,
                'expires_at'     => null,
                'expired'        => false,
                'status'         => 'active',
            ];
        }

        $db = self::getDB();
        $stmt = $db->prepare("SELECT * FROM feature_activations WHERE business_id = ? AND feature_key = ? LIMIT 1");
        $stmt->execute([$businessId, $featureKey]);
        $act = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$act) {
            $trialDays = self::getTrialDays();
            if ($autoActivate) {
                // First activation - start dynamic introductory trial
                $actStmt = $db->prepare("
                    INSERT INTO feature_activations (business_id, feature_key, activated_at, expires_at, status, created_at)
                    VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), 'active', NOW())
                ");
                $actStmt->execute([$businessId, $featureKey, $trialDays]);
                return [
                    'allowed'        => true,
                    'is_trial'       => true,
                    'remaining_days' => $trialDays,
                    'expires_at'     => date('Y-m-d H:i:s', strtotime("+{$trialDays} days")),
                    'expired'        => false,
                    'status'         => 'active',
                    'just_activated' => true,
                ];
            } else {
                // Not activated yet, introductory access ready to be activated on first use
                return [
                    'allowed'        => true,
                    'is_trial'       => true,
                    'remaining_days' => $trialDays,
                    'expires_at'     => null,
                    'expired'        => false,
                    'status'         => 'not_started',
                ];
            }
        }

        $expiryTs = strtotime($act['expires_at']);
        $now = time();
        if ($now <= $expiryTs) {
            $daysLeft = max(1, (int)ceil(($expiryTs - $now) / 86400));
            return [
                'allowed'        => true,
                'is_trial'       => true,
                'remaining_days' => $daysLeft,
                'expires_at'     => $act['expires_at'],
                'expired'        => false,
                'status'         => 'active',
            ];
        } else {
            // Expired
            if ($act['status'] !== 'expired') {
                $db->prepare("UPDATE feature_activations SET status = 'expired' WHERE id = ?")->execute([$act['id']]);
            }
            return [
                'allowed'        => false,
                'is_trial'       => true,
                'remaining_days' => 0,
                'expires_at'     => $act['expires_at'],
                'expired'        => true,
                'status'         => 'expired',
            ];
        }
    }

    /**
     * Primary Check Method: Checks if a tenant can consume/access a feature.
     */
    public static function checkEntitlement(int $businessId, string $featureKey, float|int $requestedAmount = 1, array $extra = []): array {
        $featureKey = self::normalizeFeature($featureKey);
        $plan = self::getTenantPlanInfo($businessId);
        $period = self::getCurrentMonthlyPeriod();

        // 1. Unlimited Free Features
        if (in_array($featureKey, ['sticky_notes', 'tasks'])) {
            return [
                'allowed'          => true,
                'plan'             => $plan['plan_name'],
                'is_paid'          => $plan['is_paid'],
                'feature'          => $featureKey,
                'limit_type'       => 'unlimited',
                'limit'            => null,
                'used'             => self::getCurrentUsage($businessId, $featureKey),
                'remaining'        => null,
                'reset_at'         => null,
                'upgrade_required' => false,
            ];
        }

        // 2. Paid Plan Overrides
        if ($plan['is_paid']) {
            if ($featureKey === 'branches' && $plan['max_branches'] > 0) {
                $used = self::getCurrentUsage($businessId, 'branches');
                if ($used + $requestedAmount > $plan['max_branches']) {
                    return [
                        'allowed'          => false,
                        'plan'             => $plan['plan_name'],
                        'is_paid'          => true,
                        'feature'          => $featureKey,
                        'limit_type'       => 'resource',
                        'limit'            => $plan['max_branches'],
                        'used'             => $used,
                        'remaining'        => 0,
                        'reset_at'         => null,
                        'error'            => 'LIMIT_REACHED',
                        'message'          => "You have reached your {$plan['plan_name']} branch limit ({$plan['max_branches']}). Please upgrade your plan for more branches.",
                        'upgrade_required' => true,
                    ];
                }
            }
            if ($featureKey === 'additional_roles' && $plan['max_users'] > 0) {
                // Paid plans allow roles according to user allowances
                return [
                    'allowed'          => true,
                    'plan'             => $plan['plan_name'],
                    'is_paid'          => true,
                    'feature'          => $featureKey,
                    'limit_type'       => 'paid_feature',
                    'limit'            => $plan['max_users'],
                    'used'             => 0,
                    'remaining'        => $plan['max_users'],
                    'reset_at'         => null,
                    'upgrade_required' => false,
                ];
            }

            return [
                'allowed'          => true,
                'plan'             => $plan['plan_name'],
                'is_paid'          => true,
                'feature'          => $featureKey,
                'limit_type'       => 'paid_unlimited',
                'limit'            => null,
                'used'             => self::getCurrentUsage($businessId, $featureKey),
                'remaining'        => null,
                'reset_at'         => null,
                'upgrade_required' => false,
            ];
        }

        // 3. Free Plan Checks
        $entitlement = self::getPlanEntitlement('FREE', $featureKey);
        if (!$entitlement) {
            return [
                'allowed'          => true,
                'plan'             => 'Free Plan',
                'is_paid'          => false,
                'feature'          => $featureKey,
                'limit_type'       => 'none',
                'limit'            => null,
                'used'             => 0,
                'remaining'        => null,
                'reset_at'         => null,
                'upgrade_required' => false,
            ];
        }

        $limitType  = $entitlement['limit_type'];
        $limitValue = $entitlement['limit_value'];

        // --- Type C: Introductory Trials (HR & Communication) ---
        if ($limitType === 'trial') {
            $autoActivate = $extra['auto_activate'] ?? false;
            $trial = self::getFeatureTrialStatus($businessId, $featureKey, $autoActivate);
            $trialDays = self::getTrialDays();
            if (!$trial['allowed']) {
                $featureName = ($featureKey === 'hr') ? 'HR management' : 'Communication tools';
                return [
                    'allowed'          => false,
                    'plan'             => 'Free Plan',
                    'is_paid'          => false,
                    'feature'          => $featureKey,
                    'limit_type'       => 'trial',
                    'limit'            => $trialDays,
                    'used'             => $trialDays,
                    'remaining'        => 0,
                    'reset_at'         => null,
                    'error'            => 'UPGRADE_REQUIRED',
                    'message'          => ($featureKey === 'hr') 
                        ? 'Your HR access period has ended. Upgrade your V-Commerce plan to continue using HR.'
                        : 'Communication tools are available on paid plans.',
                    'upgrade_required' => true,
                ];
            }
            return [
                'allowed'          => true,
                'plan'             => 'Free Plan',
                'is_paid'          => false,
                'feature'          => $featureKey,
                'limit_type'       => 'trial',
                'limit'            => $trialDays,
                'used'             => max(0, $trialDays - ($trial['remaining_days'] ?? $trialDays)),
                'remaining'        => $trial['remaining_days'] ?? $trialDays,
                'reset_at'         => null,
                'upgrade_required' => false,
                'trial_status'     => $trial,
            ];
        }

        // --- Type C: Restricted Features (Additional Roles) ---
        if ($limitType === 'restricted') {
            return [
                'allowed'          => false,
                'plan'             => 'Free Plan',
                'is_paid'          => false,
                'feature'          => $featureKey,
                'limit_type'       => 'restricted',
                'limit'            => 0,
                'used'             => 0,
                'remaining'        => 0,
                'reset_at'         => null,
                'error'            => 'UPGRADE_REQUIRED',
                'message'          => 'Additional roles are available on paid plans.',
                'upgrade_required' => true,
            ];
        }

        // --- Type B: Storage Limits ---
        if ($limitType === 'storage') {
            $currentBytes = self::getCurrentUsage($businessId, 'file_storage');
            $uploadBytes  = (float)$requestedAmount;
            $limitBytes   = (float)$limitValue; // 15728640 bytes (15 MB)

            if ($currentBytes + $uploadBytes > $limitBytes) {
                return [
                    'allowed'          => false,
                    'plan'             => 'Free Plan',
                    'is_paid'          => false,
                    'feature'          => 'file_storage',
                    'limit_type'       => 'storage',
                    'limit'            => $limitBytes,
                    'used'             => $currentBytes,
                    'remaining'        => max(0, $limitBytes - $currentBytes),
                    'reset_at'         => null,
                    'error'            => 'LIMIT_REACHED',
                    'message'          => "You've reached your 15 MB Free storage limit.",
                    'upgrade_required' => true,
                ];
            }
            return [
                'allowed'          => true,
                'plan'             => 'Free Plan',
                'is_paid'          => false,
                'feature'          => 'file_storage',
                'limit_type'       => 'storage',
                'limit'            => $limitBytes,
                'used'             => $currentBytes,
                'remaining'        => max(0, $limitBytes - $currentBytes),
                'reset_at'         => null,
                'upgrade_required' => false,
            ];
        }

        // --- Type B: Permanent Resource Limits (Customers, Products, Branches, Projects) ---
        if ($limitType === 'resource') {
            $used = self::getCurrentUsage($businessId, $featureKey);
            $limit = (int)$limitValue;

            if ($used + $requestedAmount > $limit) {
                $messages = [
                    'customers'          => "You've reached your Free plan customer limit of {$limit}.",
                    'products'           => "You've reached the Free plan product limit of {$limit}.",
                    'branches'           => "Multiple branches are available on paid plans.",
                    'workspace_projects' => "You've reached your Free plan project limit of {$limit}.",
                ];
                return [
                    'allowed'          => false,
                    'plan'             => 'Free Plan',
                    'is_paid'          => false,
                    'feature'          => $featureKey,
                    'limit_type'       => 'resource',
                    'limit'            => $limit,
                    'used'             => $used,
                    'remaining'        => 0,
                    'reset_at'         => null,
                    'error'            => 'LIMIT_REACHED',
                    'message'          => $messages[$featureKey] ?? "You've reached your Free plan {$featureKey} limit.",
                    'upgrade_required' => true,
                ];
            }
            return [
                'allowed'          => true,
                'plan'             => 'Free Plan',
                'is_paid'          => false,
                'feature'          => $featureKey,
                'limit_type'       => 'resource',
                'limit'            => $limit,
                'used'             => $used,
                'remaining'        => max(0, $limit - $used),
                'reset_at'         => null,
                'upgrade_required' => false,
            ];
        }

        // --- Type A: Monthly Usage Limits (Invoices, Quotations, Expenses, POS) ---
        if ($limitType === 'usage') {
            $used = self::getCurrentUsage($businessId, $featureKey);
            $limit = (int)$limitValue;

            if ($used + $requestedAmount > $limit) {
                $messages = [
                    'invoices'         => "You've reached your Free plan invoice limit of {$limit} this month.",
                    'quotations'       => "You've reached your Free plan quotation limit of {$limit} this month.",
                    'expenses'         => "You've reached your Free plan expense limit of {$limit} this month.",
                    'pos_transactions' => "You've reached your Free plan POS limit of {$limit} transactions this month.",
                ];
                return [
                    'allowed'          => false,
                    'plan'             => 'Free Plan',
                    'is_paid'          => false,
                    'feature'          => $featureKey,
                    'limit_type'       => 'monthly',
                    'limit'            => $limit,
                    'used'             => $used,
                    'remaining'        => 0,
                    'reset_at'         => $period['reset_date'],
                    'error'            => 'LIMIT_REACHED',
                    'message'          => $messages[$featureKey] ?? "You've reached your Free plan {$featureKey} limit this month.",
                    'upgrade_required' => true,
                ];
            }
            return [
                'allowed'          => true,
                'plan'             => 'Free Plan',
                'is_paid'          => false,
                'feature'          => $featureKey,
                'limit_type'       => 'monthly',
                'limit'            => $limit,
                'used'             => $used,
                'remaining'        => max(0, $limit - $used),
                'reset_at'         => $period['reset_date'],
                'upgrade_required' => false,
            ];
        }

        return [
            'allowed'          => true,
            'plan'             => 'Free Plan',
            'is_paid'          => false,
            'feature'          => $featureKey,
            'limit_type'       => 'unknown',
            'limit'            => null,
            'used'             => 0,
            'remaining'        => null,
            'reset_at'         => null,
            'upgrade_required' => false,
        ];
    }

    /**
     * Increment usage count atomically ONLY after successful transaction completion.
     */
    public static function incrementUsage(int $businessId, string $featureKey, int $count = 1): bool {
        $featureKey = self::normalizeFeature($featureKey);
        $plan = self::getTenantPlanInfo($businessId);

        // Only monthly features maintain counters in usage_records table
        if (!in_array($featureKey, ['invoices', 'quotations', 'expenses', 'pos_transactions'])) {
            return true;
        }

        $period = self::getCurrentMonthlyPeriod();
        $db = self::getDB();

        try {
            $stmt = $db->prepare("
                INSERT INTO usage_records (business_id, feature_key, usage_count, period_start, period_end, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE usage_count = usage_count + ?, updated_at = NOW()
            ");
            return $stmt->execute([
                $businessId,
                $featureKey,
                $count,
                $period['start'],
                $period['end'],
                $count
            ]);
        } catch (Exception $e) {
            error_log("EntitlementService::incrementUsage error: " . $e->getMessage());
            return false;
        }
    }

    // Direct convenience methods
    public static function canCreateInvoice(int $businessId): array {
        return self::checkEntitlement($businessId, 'invoices');
    }
    public static function canCreateQuotation(int $businessId): array {
        return self::checkEntitlement($businessId, 'quotations');
    }
    public static function canCreateCustomer(int $businessId): array {
        return self::checkEntitlement($businessId, 'customers');
    }
    public static function canCreateProduct(int $businessId): array {
        return self::checkEntitlement($businessId, 'products');
    }
    public static function canCreateExpense(int $businessId): array {
        return self::checkEntitlement($businessId, 'expenses');
    }
    public static function canUsePOS(int $businessId): array {
        return self::checkEntitlement($businessId, 'pos_transactions');
    }
    public static function canCreateBranch(int $businessId): array {
        return self::checkEntitlement($businessId, 'branches');
    }
    public static function canCreateProject(int $businessId): array {
        return self::checkEntitlement($businessId, 'workspace_projects');
    }
    public static function canUploadFile(int $businessId, float|int $fileSize): array {
        return self::checkEntitlement($businessId, 'file_storage', $fileSize);
    }
    public static function canCreateRole(int $businessId): array {
        return self::checkEntitlement($businessId, 'additional_roles');
    }
    public static function canUseHR(int $businessId, bool $autoActivate = false): array {
        return self::checkEntitlement($businessId, 'hr', 1, ['auto_activate' => $autoActivate]);
    }
    public static function canUseCommunication(int $businessId, bool $autoActivate = false): array {
        return self::checkEntitlement($businessId, 'communication', 1, ['auto_activate' => $autoActivate]);
    }

    /**
     * Comprehensive usage summary for dashboard and account settings
     */
    public static function getAllUsageSummary(int $businessId): array {
        $features = [
            'invoices'           => ['label' => 'Invoices', 'type' => 'monthly', 'icon' => 'ti ti-file-invoice'],
            'quotations'         => ['label' => 'Quotations', 'type' => 'monthly', 'icon' => 'ti ti-clipboard-list'],
            'customers'          => ['label' => 'Customers', 'type' => 'resource', 'icon' => 'ti ti-users'],
            'products'           => ['label' => 'Products', 'type' => 'resource', 'icon' => 'ti ti-package'],
            'expenses'           => ['label' => 'Expenses', 'type' => 'monthly', 'icon' => 'ti ti-receipt-2'],
            'pos_transactions'   => ['label' => 'POS Transactions', 'type' => 'monthly', 'icon' => 'ti ti-cash-banknote'],
            'file_storage'       => ['label' => 'Storage', 'type' => 'storage', 'icon' => 'ti ti-server-2'],
            'workspace_projects' => ['label' => 'Projects', 'type' => 'resource', 'icon' => 'ti ti-folder'],
            'branches'           => ['label' => 'Branches', 'type' => 'resource', 'icon' => 'ti ti-building'],
            'hr'                 => ['label' => 'HR Management', 'type' => 'trial', 'icon' => 'ti ti-id-badge'],
            'communication'      => ['label' => 'Communication', 'type' => 'trial', 'icon' => 'ti ti-message-circle'],
            'sticky_notes'       => ['label' => 'Sticky Notes', 'type' => 'unlimited', 'icon' => 'ti ti-note'],
            'tasks'              => ['label' => 'Tasks', 'type' => 'unlimited', 'icon' => 'ti ti-checkup-list'],
        ];

        $summary = [];
        $plan = self::getTenantPlanInfo($businessId);

        foreach ($features as $fKey => $meta) {
            $check = self::checkEntitlement($businessId, $fKey);
            $used  = $check['used'] ?? 0;
            $limit = $check['limit'] ?? 0;

            $pct = 0;
            if ($limit > 0) {
                $pct = min(100, round(($used / $limit) * 100));
            }

            $state = 'normal';
            if ($pct >= 100 || ($check['allowed'] === false)) {
                $state = 'limit_reached';
            } elseif ($pct >= 80) {
                $state = 'approaching';
            }

            // Display formatting
            if ($meta['type'] === 'storage') {
                $usedFormatted = round($used / (1024 * 1024), 1) . ' MB';
                $limitFormatted = ($limit > 0) ? round($limit / (1024 * 1024), 0) . ' MB' : 'Unlimited';
                $displayText = "{$usedFormatted} / {$limitFormatted}";
            } elseif ($meta['type'] === 'trial') {
                $rem = $check['remaining'] ?? 0;
                $displayText = ($rem > 0) ? "{$rem} days remaining" : "Trial expired";
                if ($rem <= 0) $state = 'limit_reached';
                elseif ($rem <= 3) $state = 'approaching';
            } elseif ($meta['type'] === 'unlimited') {
                $displayText = "{$used} used (Unlimited Free)";
            } else {
                $displayText = ($limit > 0) ? "{$used} / {$limit}" : "{$used} used";
            }

            $summary[$fKey] = [
                'key'          => $fKey,
                'label'        => $meta['label'],
                'type'         => $meta['type'],
                'icon'         => $meta['icon'],
                'used'         => $used,
                'limit'        => $limit,
                'percentage'   => $pct,
                'state'        => $state,
                'allowed'      => $check['allowed'],
                'display_text' => $displayText,
                'reset_at'     => $check['reset_at'] ?? null,
                'upgrade_req'  => $check['upgrade_required'] ?? false,
            ];
        }

        return [
            'plan'    => $plan,
            'period'  => self::getCurrentMonthlyPeriod(),
            'summary' => $summary,
        ];
    }

    /**
     * Output standard JSON response when a limit is reached
     */
    public static function respondLimitReached(array $checkResult): void {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode([
            'success'          => false,
            'error'            => $checkResult['error'] ?? 'LIMIT_REACHED',
            'feature'          => $checkResult['feature'],
            'limit_type'       => $checkResult['limit_type'],
            'limit'            => $checkResult['limit'],
            'used'             => $checkResult['used'],
            'remaining'        => $checkResult['remaining'] ?? 0,
            'reset_at'         => $checkResult['reset_at'] ?? null,
            'message'          => $checkResult['message'] ?? 'Usage limit reached.',
            'upgrade_required' => true,
        ]);
        exit;
    }
}
