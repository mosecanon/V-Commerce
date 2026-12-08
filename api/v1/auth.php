<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/**
 * Shared auth helpers matched to the superpos schema:
 *  - users.role            varchar(50) role NAME ('owner'/'admin'...) -> string compare
 *  - users.status          int (1=active, 0=disabled)
 *  - roles.name            GLOBALLY UNIQUE -> one shared 'owner' role row,
 *                          per-tenant grants live in role_permissions
 *  - user_sessions         audit row per login
 */

function is_privileged(array $user): bool {
    return in_array(strtolower(trim((string)($user['role'] ?? ''))), ['admin', 'owner', 'superadmin'], true);
}

/**
 * Fetch-or-create the globally shared 'owner' role.
 * roles.name is UNIQUE across the whole table, so we never insert a
 * second 'owner' row — and a creation race is handled by re-reading.
 */
function owner_role_id(PDO $pdo): int {
    $s = $pdo->prepare("SELECT id FROM roles WHERE name = 'owner' LIMIT 1");
    $s->execute();
    $id = $s->fetchColumn();
    if ($id) return (int)$id;
    try {
        $pdo->prepare("INSERT INTO roles (tenant_id, name, status) VALUES (0, 'owner', 'active')")->execute();
        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        $s->execute();                              // concurrent request won the race
        $id = $s->fetchColumn();
        if ($id) return (int)$id;
        throw $e;
    }
}

/** Grant every permission to this tenant's owner grant-set. Idempotent. */
function grant_owner_permissions(PDO $pdo, int $tenantId): void {
    $roleId = owner_role_id($pdo);
    $s = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id, tenant_id, granted, created_at)
                        SELECT ?, p.id, ?, 1, NOW() FROM permissions p");
    $s->execute([$roleId, $tenantId]);
}

/** Establish the fully authenticated session (call only after all checks pass). */
function establish_session(PDO $pdo, array $user): void {
    session_regenerate_id(true);                    // stop session fixation

    $_SESSION['uid']         = (int)$user['id'];
    $_SESSION['user_id']     = (int)$user['id'];
    $_SESSION['tenant_id']   = (int)$user['tenant_id'];
    $_SESSION['user_email']  = $user['email'];
    $_SESSION['user_name']   = $user['name'];
    $_SESSION['role']        = $user['role'];
    $_SESSION['location_id'] = $user['location_id'] ?? null;
    $_SESSION['logged_in']   = true;
    unset($_SESSION['pre_2fa_uid'], $_SESSION['pending_2fa_email']);

    /* audit trail (user_sessions table) */
    $s = $pdo->prepare("INSERT INTO user_sessions (user_id, session_id, tenant_id, ip_address, user_agent, login_time, last_activity, is_active)
                        VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 1)");
    $s->execute([
        (int)$user['id'], session_id(), (int)$user['tenant_id'],
        client_ip(), (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
    ]);
}

function resolve_branch(PDO $pdo, array $user): void {
    $pref = $pdo->prepare('SELECT last_branch_id FROM user_preferences WHERE user_id = ?');
    $pref->execute([(int)$user['id']]);
    $last = $pref->fetchColumn();
    if ($last) { $_SESSION['branch_id'] = (int)$last; return; }
    $s = $pdo->prepare('SELECT id FROM branches WHERE tenant_id = ? ORDER BY is_default DESC, id ASC LIMIT 1');
    $s->execute([(int)$user['tenant_id']]);
    $id = $s->fetchColumn();
    $_SESSION['branch_id'] = $id ? (int)$id : null;
}

/**
 * The single funnel every login path ends in:
 * privileged users get an emailed OTP (verify.php), everyone else gets a session.
 */
function finish_login(PDO $pdo, array $user): never {
    $s = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
    $s->execute([(int)$user['id']]);

    if (is_privileged($user)) {
        $_SESSION['pre_2fa_uid']       = (int)$user['id'];
        $_SESSION['pending_2fa_email'] = $user['email'];
        $code = otp_issue('login', 'u' . $user['id'], $user['email']);
        email_otp($user['email'], $code, 'login', (int)$user['tenant_id']);
        json_ok(['status' => '2fa']);
    }

    establish_session($pdo, $user);
    resolve_branch($pdo, $user);
    json_ok(['status' => 'success']);
}