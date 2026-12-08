<?php
require_once __DIR__ . '/../../inc/dbconn.php';

function hasPermission($permission_name) {
    if (!isset($_SESSION['uid']) || !isset($_SESSION['tenant_id'])) {
        return false;
    }

    $user_id = (int)$_SESSION['uid'];
    $tenant_id = (int)$_SESSION['tenant_id'];

    // Superuser bypass
    if ($user_id === -1 || (isset($_SESSION['role']) && $_SESSION['role'] === 'superuser')) {
        return true;
    }

    // Static request-level cache
    static $user_perm_cache = [];
    $cache_key = "{$user_id}_{$tenant_id}";

    if (!isset($user_perm_cache[$cache_key])) {
        // Check Redis cache first
        $perm_version = function_exists('cache_get_version') ? cache_get_version('permissions', $tenant_id) : 1;
        $redis_key = "tenant:{$tenant_id}:v{$perm_version}:user_perm:{$user_id}";
        $cached_perms = function_exists('cache_get') ? cache_get($redis_key) : null;

        if (is_array($cached_perms)) {
            $user_perm_cache[$cache_key] = $cached_perms;
        } else {
            $user_perm_cache[$cache_key] = [];
            try {
                $pdo = $GLOBALS['pdo'] ?? null;
                if (!$pdo) {
                    return false;
                }

                // Get user role and role name
                $stmt = $pdo->prepare("SELECT u.role, r.name as role_name 
                                       FROM users u 
                                       LEFT JOIN roles r ON u.role = r.id 
                                       WHERE u.id = ? AND u.tenant_id = ? 
                                       LIMIT 1");
                $stmt->execute([$user_id, $tenant_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    return false;
                }

                // If owner or super admin, grant all permissions
                $role_name = strtolower(trim($user['role_name'] ?? ''));
                if ($role_name === 'owner' || $role_name === 'super admin' || $role_name === 'administrator' || $role_name === 'admin' || (int)($user['role'] ?? 0) === 1) {
                    $user_perm_cache[$cache_key]['__ALL__'] = true;
                    if (function_exists('cache_set')) {
                        cache_set($redis_key, $user_perm_cache[$cache_key], 900);
                    }
                    return true;
                }

                $role_id = (int)$user['role'];

                // Fetch all granted permission names for this role and tenant
                $sql = "SELECT p.name, p.module 
                        FROM role_permissions rp 
                        INNER JOIN permissions p ON p.id = rp.permission_id 
                        WHERE rp.role_id = ? AND (rp.tenant_id = ? OR rp.tenant_id = 0 OR rp.tenant_id IS NULL) AND rp.granted = 1";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$role_id, $tenant_id]);
                $perms = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($perms as $p) {
                    $user_perm_cache[$cache_key][$p['name']] = true;
                }

                // Cache in Redis for 15 minutes (900s)
                if (function_exists('cache_set')) {
                    cache_set($redis_key, $user_perm_cache[$cache_key], 900);
                }
            } catch (Exception $e) {
                error_log("Permission cache build error: " . $e->getMessage());
                return false;
            }
        }
    }

    // Check if user is full owner
    if (!empty($user_perm_cache[$cache_key]['__ALL__'])) {
        return true;
    }

    // Direct permission check
    if (!empty($user_perm_cache[$cache_key][$permission_name])) {
        return true;
    }

    // Check wildcard all_[module]
    // e.g. if checking 'read_employees' or 'edit_employees', check 'all_employees'
    $parts = explode('_', $permission_name, 2);
    if (count($parts) === 2) {
        $all_perm = 'all_' . $parts[1];
        if (!empty($user_perm_cache[$cache_key][$all_perm])) {
            return true;
        }
    }

    return false;
}

function requirePermission($permission_name, $redirect = null) {
    if (!hasPermission($permission_name)) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest'
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => "Access denied. You do not have permission: {$permission_name}."
            ]);
            exit;
        }

        $target = $redirect ?: url('dashboard');
        echo "<script>alert('Access Denied: You do not have permission to perform this action.'); window.location.href='{$target}';</script>";
        exit;
    }
}
?>