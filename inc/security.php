<?php
/**
 * Security & Rate Limiting Module for V-Commerce POS
 * Provides brute-force protection, account lockouts, CSRF guards, and audit logging.
 */

if (!defined('APP_SECURITY_LOADED')) {
    define('APP_SECURITY_LOADED', true);

    /**
     * Get real client IP address safely
     */
    function getClientIp(): string {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        // Check Cloudflare header if present
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $cfIp = trim($_SERVER['HTTP_CF_CONNECTING_IP']);
            if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
                return $cfIp;
            }
        }

        // Only trust X-Forwarded-For if REMOTE_ADDR is private/internal proxy range
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $isPrivateProxy = filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
            if ($isPrivateProxy) {
                $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
                $forwarded = trim($parts[0]);
                if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
                    return $forwarded;
                }
            }
        }

        return $remote;
    }

    /**
     * Check if client IP is currently rate-limited
     */
    function isIpRateLimited(PDO $pdo, string $ip, int $maxAttempts = 15, int $windowSeconds = 900): bool {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM login_attempts 
                WHERE ip_address = ? 
                  AND success = 0 
                  AND attempt_time >= DATE_SUB(NOW(), INTERVAL ? SECOND)
            ");
            $stmt->execute([$ip, $windowSeconds]);
            return (int)$stmt->fetchColumn() >= $maxAttempts;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Check if a specific user account is locked
     */
    function isAccountLocked(array $user): array {
        if (!empty($user['account_locked_until'])) {
            $lockedUntil = strtotime($user['account_locked_until']);
            $now = time();
            if ($lockedUntil > $now) {
                $minutesLeft = max(1, (int)ceil(($lockedUntil - $now) / 60));
                return [
                    'locked' => true,
                    'minutes' => $minutesLeft,
                    'message' => "Account is temporarily locked due to too many failed attempts. Try again in {$minutesLeft} minute(s) or reset your password."
                ];
            }
        }
        return ['locked' => false, 'minutes' => 0, 'message' => ''];
    }

    /**
     * Record a failed login attempt and increment lockout counter
     */
    function recordFailedLogin(PDO $pdo, string $email, ?array $user = null, string $reason = 'invalid_credentials'): void {
        $ip = getClientIp();
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $tenantId = $user ? (int)($user['tenant_id'] ?? 0) : 0;
        $userId   = $user ? (int)($user['id'] ?? 0) : null;

        try {
            $stmt = $pdo->prepare("
                INSERT INTO login_attempts (tenant_id, user_id, email, ip_address, user_agent, attempt_time, success, failure_reason)
                VALUES (?, ?, ?, ?, ?, NOW(), 0, ?)
            ");
            $stmt->execute([$tenantId, $userId, $email, $ip, $ua, $reason]);

            // Atomic lockout counter in SQL to prevent race conditions
            $lockStmt = $pdo->prepare("
                UPDATE users 
                SET login_attempts = login_attempts + 1,
                    account_locked_until = CASE 
                        WHEN login_attempts + 1 >= 5 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) 
                        ELSE account_locked_until 
                    END 
                WHERE email = ? AND deleted_at IS NULL
            ");
            $lockStmt->execute([$email]);
        } catch (Exception $e) {
            error_log("Failed to record login attempt: " . $e->getMessage());
        }
    }

    /**
     * Record a successful login attempt, reset lockouts, and regenerate session
     */
    function recordSuccessfulLogin(PDO $pdo, string $email, array $user): void {
        $ip = getClientIp();
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $tenantId = (int)($user['tenant_id'] ?? 0);
        $userId   = (int)($user['id'] ?? 0);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO login_attempts (tenant_id, user_id, email, ip_address, user_agent, attempt_time, success, failure_reason)
                VALUES (?, ?, ?, ?, ?, NOW(), 1, NULL)
            ");
            $stmt->execute([$tenantId, $userId, $email, $ip, $ua]);

            // Reset failed login counter and clear lockouts
            $rst = $pdo->prepare("
                UPDATE users 
                SET login_attempts = 0, 
                    account_locked_until = NULL, 
                    last_login_at = NOW() 
                WHERE id = ? OR email = ?
            ");
            $rst->execute([$userId, $email]);
        } catch (Exception $e) {
            error_log("Failed to update successful login: " . $e->getMessage());
        }

        // Prevent Session Fixation attacks
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    /**
     * Rate limit general public actions (registration, password reset, OTP requests)
     */
    function checkActionRateLimit(PDO $pdo, string $actionType, int $maxAttempts = 5, int $windowSeconds = 900): bool {
        $ip = getClientIp();
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM login_attempts 
                WHERE ip_address = ? 
                  AND failure_reason = ? 
                  AND attempt_time >= DATE_SUB(NOW(), INTERVAL ? SECOND)
            ");
            $stmt->execute([$ip, 'rate_limit_' . $actionType, $windowSeconds]);
            if ((int)$stmt->fetchColumn() >= $maxAttempts) {
                return false; // Exceeded limit
            }
            return true;
        } catch (Exception $e) {
            return true;
        }
    }

    /**
     * Record action rate limit event
     */
    function recordActionRateLimit(PDO $pdo, string $actionType, string $identifier = ''): void {
        $ip = getClientIp();
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        try {
            $stmt = $pdo->prepare("
                INSERT INTO login_attempts (tenant_id, user_id, email, ip_address, user_agent, attempt_time, success, failure_reason)
                VALUES (0, NULL, ?, ?, ?, NOW(), 0, ?)
            ");
            $stmt->execute([$identifier ?: $ip, $ip, $ua, 'rate_limit_' . $actionType]);
        } catch (Exception $e) {}
    }

    /**
     * CSRF token verification
     */
    function verifyCsrfToken(?string $token): bool {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
