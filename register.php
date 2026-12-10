<?php
include_once 'inc/dbconn.php';
require_once 'inc/security.php';
require_once 'inc/helpers.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

global $pdo;
if (!$pdo && function_exists('getPDO')) {
    $pdo = getPDO();
}

// Rate limiting on registration actions (prevents spamming and bot registration)
if (!checkActionRateLimit($pdo, 'register_action', 12, 600)) {
    echo json_encode(['success' => false, 'error' => 'Too many registration requests from this network. Please wait a few minutes.']);
    exit;
}

$action = $_POST['action'] ?? '';

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8','us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    if (empty($text)) return 'tenant-'.bin2hex(random_bytes(4));
    return $text;
}

/**
 * Auto-create a Main Branch for a tenant if none exists.
 */
function ensureDefaultBranch(PDO $pdo, int $tenant_id): int {
    $stmt = $pdo->prepare("
        SELECT id FROM locations 
        WHERE tenant_id = ? AND type = 'branch' AND status = 1 
        LIMIT 1
    ");
    $stmt->execute([$tenant_id]);
    if ($existing = $stmt->fetchColumn()) {
        return (int)$existing;
    }

    // Pull tenant info for defaults
    $t = $pdo->prepare("SELECT name, address, phone, email FROM tenants WHERE id = ? LIMIT 1");
    $t->execute([$tenant_id]);
    $tenant = $t->fetch(PDO::FETCH_ASSOC) ?: [];

    $code = 'MAIN-' . strtoupper(substr(md5($tenant_id . microtime()), 0, 6));

    $ins = $pdo->prepare("
        INSERT INTO locations 
            (tenant_id, name, code, type, address, phone, email, status, created_at)
        VALUES 
            (:tid, 'Main Branch', :code, 'branch', :address, :phone, :email, 1, NOW())
    ");
    $ins->execute([
        'tid'     => $tenant_id,
        'code'    => $code,
        'address' => $tenant['address'] ?? null,
        'phone'   => $tenant['phone'] ?? null,
        'email'   => $tenant['email'] ?? null,
    ]);

    return (int)$pdo->lastInsertId();
}

try {
    if ($action === 'create_tenant') {
        $company_name = trim($_POST['company_name'] ?? '');
        if (empty($company_name)) throw new Exception('Business name is required.');

        $industry = trim($_POST['industry'] ?? '');
        // Industry "Other": the business tells us, in their own words, what it does.
        if ($industry === 'other') {
            $industryCustom = trim((string)($_POST['industry_other'] ?? ''));
            if ($industryCustom === '') {
                throw new Exception('Please tell us what your business does (under Industry → Other), or choose a category from the list.');
            }
            $industry = mb_substr($industryCustom, 0, 255);
        } else {
            $industry = mb_substr($industry, 0, 255);
        }
        $phone    = trim($_POST['company_phone'] ?? '');
        $email    = trim($_POST['company_email'] ?? '');
        $address  = trim($_POST['company_address'] ?? '');
        $country  = trim($_POST['country'] ?? '');
        $currency = trim($_POST['currency'] ?? 'KES');
        $viaGoogle = !empty($_POST['via_google']);

        if (empty($email)) {
            throw new Exception('Business email is compulsory.');
        }

        $stmt = $pdo->prepare("SELECT id, status FROM tenants WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $existingTenant = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existingTenant) {
            // Check if this tenant already has registered active users
            $uChk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND deleted_at IS NULL");
            $uChk->execute([$existingTenant['id']]);
            $userCount = (int)$uChk->fetchColumn();

            if ($userCount > 0 && $existingTenant['status'] !== 'pending') {
                throw new Exception('This company email is already registered. Try using another email or sign in instead.');
            }

            // Abandoned registration found (no user account created yet): Resume and update this tenant
            $tenant_id = (int)$existingTenant['id'];
            $pdo->beginTransaction();

            $token = bin2hex(random_bytes(24));
            $updT = $pdo->prepare("
                UPDATE tenants SET 
                    name = :name, 
                    industry = :industry, 
                    phone = :phone, 
                    address = :address, 
                    country = :country, 
                    currency = :currency, 
                    status = 'pending',
                    abandoned_resume_token = :token,
                    created_at = NOW()
                WHERE id = :id
            ");
            $updT->execute([
                ':name'     => $company_name,
                ':industry' => $industry,
                ':phone'    => $phone,
                ':address'  => $address,
                ':country'  => $country,
                ':currency' => $currency,
                ':token'    => $token,
                ':id'       => $tenant_id
            ]);

            $main_branch_id = ensureDefaultBranch($pdo, $tenant_id);

            $pdo->commit();

            echo json_encode([
                'success'        => true,
                'tenant_id'      => $tenant_id,
                'user_id'        => null,
                'main_branch_id' => $main_branch_id,
                'via_google'     => $viaGoogle,
                'resumed'        => true
            ]);
            exit;
        }

        $existingUserId = (int)($_SESSION['existing_user_id'] ?? $_SESSION['unlinked_user_id'] ?? 0);
        if (!$existingUserId) {
            $chkUser = $pdo->prepare("SELECT id, tenant_id FROM users WHERE email = ? LIMIT 1");
            $chkUser->execute([$email]);
            $foundU = $chkUser->fetch(PDO::FETCH_ASSOC);
            if ($foundU) {
                if (!empty($foundU['tenant_id'])) {
                    $tCheck = $pdo->prepare("SELECT id FROM tenants WHERE id = ? AND (status IS NULL OR status != 'deleted') LIMIT 1");
                    $tCheck->execute([$foundU['tenant_id']]);
                    if ($tCheck->fetchColumn()) {
                        throw new Exception('This email is already registered with an active company. Please sign in instead.');
                    }
                }
                $existingUserId = (int)$foundU['id'];
            }
        }

        $slugBase = slugify($company_name);
        $slug = $slugBase;
        $i = 1;
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE slug = ?");
        while (true) {
            $stmt->execute([$slug]);
            if ($stmt->fetchColumn() == 0) break;
            $slug = $slugBase . '-' . $i++;
        }

        $pdo->beginTransaction();

        $token = bin2hex(random_bytes(24));
        $stmt = $pdo->prepare("
            INSERT INTO tenants (name, slug, industry, phone, email, address, country, currency, status, abandoned_resume_token, created_at)
            VALUES (:name, :slug, :industry, :phone, :email, :address, :country, :currency, 'pending', :token, NOW())
        ");
        $stmt->execute([
            ':name'     => $company_name,
            ':slug'     => $slug,
            ':industry' => $industry,
            ':phone'    => $phone,
            ':email'    => $email,
            ':address'  => $address,
            ':country'  => $country,
            ':currency' => $currency,
            ':token'    => $token
        ]);
        $tenant_id = (int)$pdo->lastInsertId();

        // 🌱 Auto-create the Main Branch
        $main_branch_id = ensureDefaultBranch($pdo, $tenant_id);

        $user_id = null;
        if ($viaGoogle || $existingUserId) {
            $admin_name = !empty($_POST['google_name']) ? trim($_POST['google_name']) : (!empty($_SESSION['unlinked_name']) ? $_SESSION['unlinked_name'] : 'Account Owner');
            $password_hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO roles (tenant_id, name, status, created_at) VALUES (:tenant_id, 'owner', 'active', NOW())");
            $stmt->execute([':tenant_id' => $tenant_id]);
            $role_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("SELECT id FROM permissions");
            $stmt->execute();
            $allPermissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($allPermissions)) {
                $stmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted, created_at) VALUES (:role_id, :permission_id, :tenant_id, 1, NOW())");
                foreach ($allPermissions as $permission_id) {
                    $stmt->execute([':role_id' => $role_id, ':permission_id' => $permission_id, ':tenant_id' => $tenant_id]);
                }
            }

            // Seed common industry roles (Cashier, Sales Rep, Inventory Manager, Accountant, Admin)
            seedTenantDefaultRoles($pdo, $tenant_id);

            if ($existingUserId) {
                // Link the existing user account to this newly created company tenant
                $updUser = $pdo->prepare("UPDATE users SET tenant_id = :tenant_id, role = :role_id, status = 1, is_email_verified = 1 WHERE id = :id");
                $updUser->execute([
                    ':tenant_id' => $tenant_id,
                    ':role_id'   => $role_id,
                    ':id'        => $existingUserId
                ]);
                $user_id = (int)$existingUserId;
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (tenant_id, name, email, password, role, status, is_email_verified, created_at) VALUES (:tenant_id, :name, :email, :password, :role_id, 1, 1, NOW())");
                $stmt->execute([
                    ':tenant_id' => $tenant_id,
                    ':name'      => $admin_name,
                    ':email'     => $email,
                    ':password'  => $password_hash,
                    ':role_id'   => $role_id
                ]);
                $user_id = (int)$pdo->lastInsertId();
            }
        }

        $pdo->commit();

        echo json_encode([
            'success'        => true,
            'tenant_id'      => $tenant_id,
            'user_id'        => $user_id,
            'main_branch_id' => $main_branch_id,
            'via_google'     => $viaGoogle
        ]);
        exit;
    }

    if ($action === 'create_user') {
        $tenant_id = intval($_POST['tenant_id'] ?? 0);
        $name      = trim($_POST['admin_name'] ?? '');
        $email     = trim($_POST['admin_email'] ?? '');
        $password  = $_POST['admin_password'] ?? '';

        if (!$tenant_id) throw new Exception('Missing tenant_id.');
        if (!$name || !$email || !$password) throw new Exception('Name, email and password are required.');

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND tenant_id = ? AND deleted_at IS NULL");
        $stmt->execute([$email, $tenant_id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('An account with this email is already registered for this business. Try signing in or use another email.');
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO roles (tenant_id, name, status, created_at)
            VALUES (:tenant_id, 'owner', 'active', NOW())
        ");
        $stmt->execute([':tenant_id' => $tenant_id]);
        $role_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("SELECT id FROM permissions");
        $stmt->execute();
        $allPermissions = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($allPermissions)) {
            $stmt = $pdo->prepare("
                INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted, created_at)
                VALUES (:role_id, :permission_id, :tenant_id, 1, NOW())
            ");
            foreach ($allPermissions as $permission_id) {
                $stmt->execute([
                    ':role_id'       => $role_id,
                    ':permission_id' => $permission_id,
                    ':tenant_id'     => $tenant_id
                ]);
            }
        }

        // Seed common industry roles (Cashier, Sales Rep, Inventory Manager, Accountant, Admin)
        seedTenantDefaultRoles($pdo, $tenant_id);

        $stmt = $pdo->prepare("
            INSERT INTO users (tenant_id, name, email, password, role, status, is_email_verified, created_at)
            VALUES (:tenant_id, :name, :email, :password, :role_id, 1, 1, NOW())
        ");
        $stmt->execute([
            ':tenant_id' => $tenant_id,
            ':name'      => $name,
            ':email'     => $email,
            ':password'  => $password_hash,
            ':role_id'   => $role_id
        ]);
        $user_id = $pdo->lastInsertId();

        // Activate tenant and clear abandoned resume token
        $pdo->prepare("UPDATE tenants SET status = 'active', abandoned_resume_token = NULL WHERE id = ?")->execute([$tenant_id]);

        // Safety: ensure branch exists for this tenant too
        ensureDefaultBranch($pdo, $tenant_id);

        echo json_encode(['success' => true, 'user_id' => (int)$user_id]);
        exit;
    }

    if ($action === 'save_settings') {
        $tenant_id = intval($_POST['tenant_id'] ?? 0);
        if (!$tenant_id) throw new Exception('Missing tenant_id.');

        $default_tax    = is_numeric($_POST['default_tax'] ?? '') ? floatval($_POST['default_tax']) : null;
        $receipt_prefix = trim($_POST['receipt_prefix'] ?? '');

        $stmt = $pdo->prepare("UPDATE tenants SET default_tax_rate = :tax, receipt_prefix = :prefix WHERE id = :id");
        $stmt->execute([
            ':tax'    => $default_tax,
            ':prefix' => $receipt_prefix,
            ':id'     => $tenant_id
        ]);

        // Save onboarding goal preferences
        $features = $_POST['features'] ?? $_POST['selected_features'] ?? null;
        if (!empty($features)) {
            $featJson = is_array($features) ? json_encode(array_values($features)) : (string)$features;
            try {
                $prefStmt = $pdo->prepare("
                    INSERT INTO business_onboarding_preferences (business_id, selected_features, business_type, created_at, updated_at)
                    VALUES (?, ?, ?, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE selected_features = VALUES(selected_features), updated_at = NOW()
                ");
                $prefStmt->execute([$tenant_id, $featJson, $_POST['business_type'] ?? null]);
            } catch (Exception $e) {
                error_log("Failed to save onboarding preferences: " . $e->getMessage());
            }
        }

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'complete_registration') {
        $tenant_id     = intval($_POST['tenant_id'] ?? 0);
        $plan_id       = intval($_POST['plan'] ?? 0);
        $billing_cycle = trim($_POST['billing_cycle'] ?? 'monthly');
        if ($billing_cycle !== 'yearly') $billing_cycle = 'monthly';

        if (!$tenant_id) throw new Exception('Missing tenant_id.');
        if (!$plan_id)   throw new Exception('Please select a plan.');

        $stmt = $pdo->prepare("SELECT tier_id, tier_name, price_monthly, price_yearly, max_users, is_trial, trial_days 
                            FROM pricing_tiers 
                            WHERE tier_id = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$plan_id]);
        $planRow = $stmt->fetch();

        if (!$planRow) {
            throw new Exception('Selected plan not found or inactive.');
        }

        $status     = $planRow['is_trial'] ? 'trialing' : 'active';
        $start_date = date('Y-m-d');
        if ($planRow['is_trial']) {
            $trialDays = !empty($planRow['trial_days']) ? (int)$planRow['trial_days'] : (function_exists('get_system_trial_days') ? get_system_trial_days($pdo) : 30);
            $trial_end = date('Y-m-d', strtotime("+{$trialDays} days"));
            $end_date  = $trial_end;
        } elseif ($billing_cycle === 'yearly') {
            $trial_end = null;
            $end_date  = date('Y-m-d', strtotime('+1 year'));
        } else {
            $trial_end = null;
            $end_date  = date('Y-m-d', strtotime('+1 month'));
        }

        // Mark old subscriptions as void for this tenant to prevent confusion
        $pdo->prepare("UPDATE subscriptions SET status = 'void' WHERE tenant_id = ?")->execute([$tenant_id]);

        $stmt = $pdo->prepare("
            INSERT INTO subscriptions 
                (tenant_id, plan_id, status, start_date, end_date, trial_end, billing_cycle, created_at) 
            VALUES 
                (:tenant_id, :plan_id, :status, :start_date, :end_date, :trial_end, :cycle, NOW())
        ");
        $stmt->execute([
            ':tenant_id'  => $tenant_id,
            ':plan_id'    => $planRow['tier_id'],
            ':status'     => $status,
            ':start_date' => $start_date,
            ':end_date'   => $end_date,
            ':trial_end'  => $trial_end,
            ':cycle'      => $billing_cycle
        ]);

        $stmt = $pdo->prepare("UPDATE tenants SET status = 'active', activated_at = NOW() WHERE id = ?");
        $stmt->execute([$tenant_id]);

        // Safety: ensure default branch
        $branchId = ensureDefaultBranch($pdo, $tenant_id);

        // Auto-login registered user
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE tenant_id = ? ORDER BY id ASC LIMIT 1");
        $uStmt->execute([$tenant_id]);
        $registeredUser = $uStmt->fetch(PDO::FETCH_ASSOC);

        if ($registeredUser) {
            $_SESSION['uid']          = (int)$registeredUser['id'];
            $_SESSION['user_id']      = (int)$registeredUser['id'];
            $_SESSION['tenant_id']    = (int)$tenant_id;
            $_SESSION['user_email']   = $registeredUser['email'];
            $_SESSION['user_name']    = $registeredUser['name'];
            $_SESSION['role']         = $registeredUser['role'];
            $_SESSION['logged_in']    = true;
            $_SESSION['branch_id']    = $branchId;
            $_SESSION['subscription_expired'] = false;
        }

        echo json_encode([
            'success'      => true,
            'subscription' => true,
            'plan'         => $planRow['tier_name'],
            'max_users'    => $planRow['max_users'],
            'redirect'     => 'dashboard'
        ]);
        exit;
    }

    if ($action === 'initiate_payment') {
        $tenant_id = intval($_POST['tenant_id'] ?? 0);
        $plan_id   = intval($_POST['plan_id'] ?? 0);
        $amount    = floatval($_POST['amount'] ?? 0);
        $email     = trim($_POST['email'] ?? '');
        $name      = trim($_POST['name'] ?? '');
        $company   = trim($_POST['company'] ?? '');
        $cycle     = trim($_POST['billing_cycle'] ?? 'monthly');
        $method    = trim($_POST['payment_method'] ?? 'card');

        if (!$tenant_id || !$plan_id || !$email) {
            throw new Exception('Missing required payment information');
        }

        $payment_reference = 'SUB_' . strtoupper(uniqid() . bin2hex(random_bytes(6)));

        $stmt = $pdo->prepare("
            INSERT INTO payments (tenant_id, plan_id, amount, email, name, company, reference, method, status, payment_status, created_at)
            VALUES (:tenant_id, :plan_id, :amount, :email, :name, :company, :reference, :method, 'pending', 'pending', NOW())
        ");
        $stmt->execute([
            ':tenant_id' => $tenant_id,
            ':plan_id'   => $plan_id,
            ':amount'    => $amount,
            ':email'     => $email,
            ':name'      => $name,
            ':company'   => $company,
            ':reference' => $payment_reference,
            ':method'    => $method
        ]);

        $paystackKey = defined('PAYSTACK_PUBLIC_KEY') ? PAYSTACK_PUBLIC_KEY : (getenv('PAYSTACK_PUBLIC_KEY') ?: 'pk_test_simulate');

        echo json_encode([
            'success'             => true,
            'payment_reference'   => $payment_reference,
            'amount'              => $amount,
            'email'               => $email,
            'tenant_id'           => $tenant_id,
            'plan_id'             => $plan_id,
            'billing_cycle'       => $cycle,
            'payment_method'      => $method,
            'paystack_public_key' => $paystackKey
        ]);
        exit;
    }

    if ($action === 'verify_payment') {
        $reference = trim($_POST['reference'] ?? '');
        $tenant_id = intval($_POST['tenant_id'] ?? 0);
        $plan_id   = intval($_POST['plan_id'] ?? 0);
        $cycle     = trim($_POST['billing_cycle'] ?? 'monthly');
        $method    = trim($_POST['payment_method'] ?? 'card');

        if (!$reference || !$tenant_id || !$plan_id) {
            throw new Exception('Missing verification information');
        }

        $transaction_id = $reference;

        // Verify payment with PayStack API for card transactions
        if ($method === 'card' && defined('PAYSTACK_SECRET_KEY') && PAYSTACK_SECRET_KEY && strpos(PAYSTACK_SECRET_KEY, 'sk_') === 0 && strpos($reference, 'SUB_SIM_') !== 0) {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . rawurlencode($reference),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
                    "Cache-Control: no-cache"
                ),
            ));
            
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            
            if ($err) {
                error_log("Paystack verification curl error: " . $err);
            } else if ($response) {
                $paystackRes = json_decode($response, true);
                if ($paystackRes && isset($paystackRes['data'])) {
                    if (($paystackRes['data']['status'] ?? '') === 'success') {
                        $transaction_id = (string)($paystackRes['data']['id'] ?? $reference);
                    } else {
                        throw new Exception('Payment verification failed: ' . ($paystackRes['data']['gateway_response'] ?? 'Transaction was not successful'));
                    }
                }
            }
        }

        // Update payment record
        $stmt = $pdo->prepare("
            UPDATE payments 
            SET status = 'completed', payment_status = 'success', method = :method, transaction_id = :txn_id, paid_at = NOW()
            WHERE reference = :reference OR (tenant_id = :tenant_id AND plan_id = :plan_id AND status = 'pending')
        ");
        $stmt->execute([
            ':reference' => $reference,
            ':tenant_id' => $tenant_id,
            ':plan_id'   => $plan_id,
            ':method'    => $method,
            ':txn_id'    => $transaction_id
        ]);

        $end_interval = ($cycle === 'yearly') ? '+1 year' : '+1 month';
        $end_date     = date('Y-m-d', strtotime($end_interval));

        // Mark old subscriptions as void for this tenant to prevent confusion
        $pdo->prepare("UPDATE subscriptions SET status = 'void' WHERE tenant_id = ?")->execute([$tenant_id]);

        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (tenant_id, plan_id, status, start_date, end_date, billing_cycle, payment_reference, created_at)
            VALUES (:tenant_id, :plan_id, 'active', NOW(), :end_date, :cycle, :reference, NOW())
        ");
        $stmt->execute([
            ':tenant_id' => $tenant_id,
            ':plan_id'   => $plan_id,
            ':end_date'  => $end_date,
            ':cycle'     => $cycle,
            ':reference' => $reference
        ]);

        $_SESSION['subscription_expired'] = false;
        if (function_exists('cache_bump')) {
            cache_bump('subscriptions', $tenant_id);
        }

        echo json_encode([
            'success'  => true,
            'message'  => 'Subscription successfully activated!',
            'redirect' => 'subscription'
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Unknown action']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}