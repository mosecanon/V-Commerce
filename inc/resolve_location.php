<?php
/**
 * Resolve the working location (branch) for the current user.
 *
 * Priority:
 *   1. users.location_id           → the user's assigned branch
 *   2. user_preferences.last_branch_id → the user's last manually-selected branch
 *   3. locations where is_default=1 for this tenant (if such a column exists)
 *   4. First 'branch' type location for this tenant (usually "Main Branch")
 *   5. Any location for this tenant (last resort)
 *
 * Returns an associative array:
 *   [
 *     'location_id' => int,
 *     'name'        => string,
 *     'type'        => string,
 *     'source'      => 'user' | 'preference' | 'default' | 'first_branch' | 'any' | 'none'
 *   ]
 * or null if the tenant truly has zero locations.
 */
function resolveWorkingLocation(PDO $pdo, int $tenant_id, int $user_id = 0): ?array
{
    if ($tenant_id <= 0) return null;

    // 1. User's assigned location
    if ($user_id > 0) {
        $stmt = $pdo->prepare("
            SELECT l.id, l.name, l.type
            FROM users u
            INNER JOIN locations l ON l.id = u.location_id
            WHERE u.id = ?
              AND u.tenant_id = ?
              AND l.tenant_id = ?
              AND l.status = 1
              AND l.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$user_id, $tenant_id, $tenant_id]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            return [
                'location_id' => (int)$row['id'],
                'name'        => $row['name'],
                'type'        => $row['type'],
                'source'      => 'user',
            ];
        }

        // 2. Last branch preference
        $stmt = $pdo->prepare("
            SELECT l.id, l.name, l.type
            FROM user_preferences up
            INNER JOIN locations l ON l.id = up.last_branch_id
            WHERE up.user_id = ?
              AND l.tenant_id = ?
              AND l.status = 1
              AND l.deleted_at IS NULL
            LIMIT 1
        ");
        try {
            $stmt->execute([$user_id, $tenant_id]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                return [
                    'location_id' => (int)$row['id'],
                    'name'        => $row['name'],
                    'type'        => $row['type'],
                    'source'      => 'preference',
                ];
            }
        } catch (PDOException $e) {
            // user_preferences may not exist on very old installs — ignore
        }
    }

    // 3. Branch named "Main Branch" (case-insensitive) if present
    $stmt = $pdo->prepare("
        SELECT id, name, type
        FROM locations
        WHERE tenant_id = ?
          AND status = 1
          AND deleted_at IS NULL
          AND type = 'branch'
          AND LOWER(name) = 'main branch'
        LIMIT 1
    ");
    $stmt->execute([$tenant_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return [
            'location_id' => (int)$row['id'],
            'name'        => $row['name'],
            'type'        => $row['type'],
            'source'      => 'default',
        ];
    }

    // 4. First branch for this tenant
    $stmt = $pdo->prepare("
        SELECT id, name, type
        FROM locations
        WHERE tenant_id = ?
          AND status = 1
          AND deleted_at IS NULL
          AND type = 'branch'
        ORDER BY id ASC
        LIMIT 1
    ");
    $stmt->execute([$tenant_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return [
            'location_id' => (int)$row['id'],
            'name'        => $row['name'],
            'type'        => $row['type'],
            'source'      => 'first_branch',
        ];
    }

    // 5. Last resort — any active location
    $stmt = $pdo->prepare("
        SELECT id, name, type
        FROM locations
        WHERE tenant_id = ?
          AND status = 1
          AND deleted_at IS NULL
        ORDER BY id ASC
        LIMIT 1
    ");
    $stmt->execute([$tenant_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return [
            'location_id' => (int)$row['id'],
            'name'        => $row['name'],
            'type'        => $row['type'],
            'source'      => 'any',
        ];
    }

    return null;
}

/**
 * Convenience: throw an HTTP error as JSON, for API endpoints.
 */
function failJson(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}