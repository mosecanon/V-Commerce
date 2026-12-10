<?php

require_once 'dbconn.php';

class Auth {
    private $pdo;
    private $sessionTimeout = 1800; // 30 minutes
    private $maxLoginAttempts = 5;
    private $lockoutTime = 900; // 15 minutes
    private $passwordMinLength = 8;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->initSession();
    }
    
    /**
     * Initialize session
     */
    private function initSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('VPAY_SESSION');
            
            session_set_cookie_params([
                'lifetime' => $this->sessionTimeout,
                'path' => '/',
                'domain' => '',
                'secure' => $this->isHttps(),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
            
            session_start();
            
            // Regenerate session ID to prevent fixation
            if (!isset($_SESSION['created'])) {
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
            
            // Check session timeout
            $this->checkSessionTimeout();
            
            // Update session activity
            $_SESSION['last_activity'] = time();
        }
    }
    
    /**
     * Check if using HTTPS
     */
    private function isHttps(): bool {
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
            return true;
        }
        return false;
    }
    
    /**
     * Check session timeout
     */
    private function checkSessionTimeout(): void {
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > $this->sessionTimeout)) {
            $this->logout(false);
            header('Location: login.php?timeout=1');
            exit;
        }
    }
    
    /**
     * Authenticate user
     */
    public function login(string $email, string $password, ?int $tenantId = null): array {
        try {
            // Validate input
            if (empty($email) || empty($password)) {
                return ['success' => false, 'error' => 'Email and password are required'];
            }
            
            // Check if account is locked
            if ($this->isAccountLocked($email, $tenantId)) {
                return [
                    'success' => false, 
                    'error' => 'Account is locked. Please try again later or contact administrator.'
                ];
            }
            
            // Get user by email and tenant
            $user = $this->getUserByEmail($email, $tenantId);
            
            if (!$user) {
                $this->recordLoginAttempt(null, $email, $tenantId, false, 'User not found');
                return ['success' => false, 'error_code' => 'email_not_found', 'error' => 'No account was found with this email address. Please check the spelling — or create an account if you\'re new here.'];
            }
            
            // Check if user is active
            if ($user['status'] != 1) {
                $this->recordLoginAttempt($user['id'], $email, $tenantId, false, 'Account inactive');
                return ['success' => false, 'error' => 'Account is deactivated'];
            }
            
            // Verify password
            if (!password_verify($password, $user['password'])) {
                $this->recordLoginAttempt($user['id'], $email, $tenantId, false, 'Invalid password');
                $this->incrementLoginAttempts($user['id']);
                return ['success' => false, 'error_code' => 'wrong_password', 'error' => 'Incorrect password for this account. Please try again — if you\'ve forgotten it, use Forgot Password.'];
            }
            
            // Check if password needs to be changed
            $passwordAge = $user['password_changed_at'] ? 
                strtotime($user['password_changed_at']) : 0;
            $passwordExpiryDays = 90; // 90 days
            $passwordExpiryTime = $passwordAge + ($passwordExpiryDays * 24 * 3600);
            
            if ($passwordExpiryTime < time()) {
                // Password expired, but allow login with warning
                $_SESSION['password_expired'] = true;
            }
            
            // Check if password reset is required
            if ($user['password_reset_token']) {
                $_SESSION['password_reset_required'] = true;
            }
            
            // Get user permissions
            $permissions = $this->getUserPermissions($user['id'], $user['tenant_id']);
            
            // Create session
            $this->createUserSession($user, $permissions);
            
            // Record successful login
            $this->recordLoginAttempt($user['id'], $email, $tenantId, true, 'Success');
            $this->updateUserLogin($user['id']);
            
            // Clear login attempts
            $this->clearLoginAttempts($user['id']);
            
            return [
                'success' => true,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ],
                'permissions' => $permissions,
                'redirect' => $this->getRedirectUrl($user['role'])
            ];
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Authentication failed. Please try again.'];
        }
    }
    
    /**
     * Get user by email and tenant
     */
    private function getUserByEmail(string $email, ?int $tenantId = null): ?array {
        $sql = "SELECT u.*, t.name as tenant_name, t.status as tenant_status 
                FROM users u 
                LEFT JOIN tenants t ON u.tenant_id = t.id 
                WHERE u.email = ? AND u.deleted_at IS NULL";
        
        $params = [$email];
        
        if ($tenantId !== null) {
            $sql .= " AND u.tenant_id = ?";
            $params[] = $tenantId;
        } else {
            // If no tenant specified, get the first matching user
            $sql .= " ORDER BY u.tenant_id LIMIT 1";
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    
    /**
     * Get user permissions based on role
     */
    private function getUserPermissions(int $userId, int $tenantId): array {
        // First get user's role
        $stmt = $this->pdo->prepare("
            SELECT role FROM users WHERE id = ? AND tenant_id = ?
        ");
        $stmt->execute([$userId, $tenantId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !$user['role']) {
            return [];
        }
        
        // Get role ID
        $roleStmt = $this->pdo->prepare("
            SELECT id FROM roles 
            WHERE name = ? AND tenant_id = ? AND status = 'active'
        ");
        $roleStmt->execute([$user['role'], $tenantId]);
        $role = $roleStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$role) {
            return [];
        }
        
        // Get permissions for this role
        $permStmt = $this->pdo->prepare("
            SELECT p.name 
            FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = ? AND rp.tenant_id = ? AND rp.granted = 1
        ");
        $permStmt->execute([$role['id'], $tenantId]);
        $permissions = $permStmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        return $permissions ?: [];
    }
    
    /**
     * Create user session
     */
    private function createUserSession(array $user, array $permissions): void {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_avatar'] = $user['profile_image'] ?? '';
        $_SESSION['user_phone'] = $user['phone'] ?? '';
        
        $_SESSION['tenant_id'] = $user['tenant_id'];
        $_SESSION['tenant_name'] = $user['tenant_name'] ?? '';
        
        $_SESSION['location_id'] = $user['location_id'] ?? null;
        $_SESSION['location_name'] = $this->getLocationName($user['location_id']);
        
        $_SESSION['permissions'] = $permissions;
        $_SESSION['login_time'] = time();
        $_SESSION['session_id'] = session_id();
        
        // VPAY specific session data
        $_SESSION['vpay_managed'] = $this->isVpayManaged($user['tenant_id']);
        $_SESSION['payment_mode'] = $this->getPaymentMode($user['tenant_id']);
        
        // Create session record in database
        $this->createSessionRecord($user['id'], $user['tenant_id']);
    }
    
    /**
     * Get location name
     */
    private function getLocationName(?int $locationId): string {
        if (!$locationId) return 'Main';
        
        $stmt = $this->pdo->prepare("
            SELECT name FROM locations WHERE id = ?
        ");
        $stmt->execute([$locationId]);
        $location = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $location['name'] ?? 'Main';
    }
    
    /**
     * Check if tenant is VPAY managed
     */
    private function isVpayManaged(int $tenantId): bool {
        $stmt = $this->pdo->prepare("
            SELECT vpay_managed FROM tenants WHERE id = ?
        ");
        $stmt->execute([$tenantId]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return (bool)($tenant['vpay_managed'] ?? true);
    }
    
    /**
     * Get tenant payment mode
     */
    private function getPaymentMode(int $tenantId): string {
        $stmt = $this->pdo->prepare("
            SELECT payment_mode FROM tenants WHERE id = ?
        ");
        $stmt->execute([$tenantId]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $tenant['payment_mode'] ?? 'managed';
    }
    
    /**
     * Create session record in database
     */
    private function createSessionRecord(int $userId, int $tenantId): void {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO user_sessions 
                (user_id, session_id, tenant_id, ip_address, user_agent, 
                 login_time, last_activity, is_active)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 1)
            ");
            
            $stmt->execute([
                $userId,
                session_id(),
                $tenantId,
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ]);
        } catch (Exception $e) {
            error_log("Failed to create session record: " . $e->getMessage());
        }
    }
    
    /**
     * Check if account is locked
     */
    private function isAccountLocked(string $email, ?int $tenantId): bool {
        // Check login attempts in last lockout period
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as attempts 
            FROM login_attempts 
            WHERE email = ? AND success = 0 
            AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        
        $stmt->execute([$email, $this->lockoutTime]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return ($result && $result['attempts'] >= $this->maxLoginAttempts);
    }
    
    /**
     * Record login attempt
     */
    private function recordLoginAttempt(?int $userId, string $email, ?int $tenantId, 
                                       bool $success, string $reason = ''): void {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO login_attempts 
                (tenant_id, user_id, email, ip_address, user_agent, 
                 success, failure_reason, attempt_time)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $tenantId,
                $userId,
                $email,
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                $success ? 1 : 0,
                $success ? null : $reason
            ]);
        } catch (Exception $e) {
            error_log("Failed to record login attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Increment login attempts for user
     */
    private function incrementLoginAttempts(int $userId): void {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET login_attempts = login_attempts + 1,
                    account_locked_until = CASE 
                        WHEN login_attempts + 1 >= ? THEN DATE_ADD(NOW(), INTERVAL ? SECOND)
                        ELSE account_locked_until
                    END
                WHERE id = ?
            ");
            
            $stmt->execute([
                $this->maxLoginAttempts,
                $this->lockoutTime,
                $userId
            ]);
        } catch (Exception $e) {
            error_log("Failed to increment login attempts: " . $e->getMessage());
        }
    }
    
    /**
     * Clear login attempts
     */
    private function clearLoginAttempts(int $userId): void {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET login_attempts = 0, 
                    account_locked_until = NULL 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
        } catch (Exception $e) {
            error_log("Failed to clear login attempts: " . $e->getMessage());
        }
    }
    
    /**
     * Update user login info
     */
    private function updateUserLogin(int $userId): void {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET last_login_at = NOW(), 
                    last_activity = NOW(),
                    session_token = ?
                WHERE id = ?
            ");
            
            $sessionToken = bin2hex(random_bytes(32));
            $stmt->execute([$sessionToken, $userId]);
            
            $_SESSION['session_token'] = $sessionToken;
            
        } catch (Exception $e) {
            error_log("Failed to update user login: " . $e->getMessage());
        }
    }
    
    /**
     * Get redirect URL based on role
     */
    private function getRedirectUrl(string $role): string {
        switch (strtolower($role)) {
            case 'admin':
            case 'super admin':
                return '/admin/dashboard.php';
            case 'manager':
                return '/manager/dashboard.php';
            case 'cashier':
                return '/pos/index.php';
            case 'accountant':
                return '/accounts/dashboard.php';
            default:
                return '/dashboard.php';
        }
    }
    
    /**
     * Logout user
     */
    public function logout(bool $redirect = true): void {
        // Update session record
        if (isset($_SESSION['user_id'], $_SESSION['session_id'])) {
            try {
                $stmt = $this->pdo->prepare("
                    UPDATE user_sessions 
                    SET logout_time = NOW(), is_active = 0 
                    WHERE user_id = ? AND session_id = ? AND is_active = 1
                ");
                $stmt->execute([$_SESSION['user_id'], session_id()]);
            } catch (Exception $e) {
                error_log("Failed to update session logout: " . $e->getMessage());
            }
        }
        
        // Clear session
        $_SESSION = [];
        
        // Destroy session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
        
        if ($redirect) {
            header('Location: login.php?logout=1');
            exit;
        }
    }
    
    /**
     * Check if user is authenticated
     */
    public function isAuthenticated(): bool {
        if (!isset($_SESSION['user_id'], $_SESSION['session_token'])) {
            return false;
        }
        
        // Verify session token
        try {
            $stmt = $this->pdo->prepare("
                SELECT session_token FROM users 
                WHERE id = ? AND session_token = ? AND status = 1
            ");
            $stmt->execute([$_SESSION['user_id'], $_SESSION['session_token']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return false;
            }
        } catch (Exception $e) {
            error_log("Session verification failed: " . $e->getMessage());
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > $this->sessionTimeout)) {
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        
        // Update session record
        $this->updateSessionActivity();
        
        return true;
    }
    
    /**
     * Update session activity in database
     */
    private function updateSessionActivity(): void {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE user_sessions 
                SET last_activity = NOW() 
                WHERE session_id = ? AND is_active = 1
            ");
            $stmt->execute([session_id()]);
        } catch (Exception $e) {
            // Silent fail
        }
    }
    
    /**
     * Require authentication
     */
    public function requireAuth(): void {
        if (!$this->isAuthenticated()) {
            $returnUrl = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: login.php?return=' . urlencode($returnUrl));
            exit;
        }
    }
    
    /**
     * Require specific role
     */
    public function requireRole($allowedRoles): void {
        $this->requireAuth();
        
        if (!isset($_SESSION['user_role'])) {
            $this->redirectToLogin();
        }
        
        if (is_string($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }
        
        $userRole = strtolower($_SESSION['user_role']);
        $allowedRoles = array_map('strtolower', $allowedRoles);
        
        if (!in_array($userRole, $allowedRoles)) {
            $this->redirectToForbidden();
        }
    }
    
    /**
     * Require specific permission
     */
    public function requirePermission($requiredPermissions): void {
        $this->requireAuth();
        
        if (!isset($_SESSION['permissions'])) {
            $this->redirectToForbidden();
        }
        
        if (is_string($requiredPermissions)) {
            $requiredPermissions = [$requiredPermissions];
        }
        
        $hasPermission = false;
        foreach ($requiredPermissions as $permission) {
            if (in_array($permission, $_SESSION['permissions'])) {
                $hasPermission = true;
                break;
            }
        }
        
        if (!$hasPermission) {
            $this->redirectToForbidden();
        }
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission($permission): bool {
        if (!isset($_SESSION['permissions'])) {
            return false;
        }
        
        if (is_string($permission)) {
            return in_array($permission, $_SESSION['permissions']);
        }
        
        foreach ($permission as $perm) {
            if (in_array($perm, $_SESSION['permissions'])) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Redirect to login
     */
    private function redirectToLogin(): void {
        $returnUrl = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: login.php?return=' . urlencode($returnUrl));
        exit;
    }
    
    /**
     * Redirect to forbidden
     */
    private function redirectToForbidden(): void {
        header('Location: /403.php');
        exit;
    }
    
    /**
     * Get current user ID
     */
    public function getUserId(): ?int {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user info
     */
    public function getUser(): ?array {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'role' => $_SESSION['user_role'],
            'avatar' => $_SESSION['user_avatar'],
            'phone' => $_SESSION['user_phone']
        ];
    }
    
    /**
     * Get current tenant ID
     */
    public function getTenantId(): ?int {
        return $_SESSION['tenant_id'] ?? null;
    }
    
    /**
     * Get current tenant info
     */
    public function getTenant(): ?array {
        if (!isset($_SESSION['tenant_id'])) {
            return null;
        }
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, slug, currency, timezone, 
                       payment_mode, vpay_managed
                FROM tenants WHERE id = ?
            ");
            $stmt->execute([$_SESSION['tenant_id']]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to get tenant: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get current user role
     */
    public function getUserRole(): ?string {
        return $_SESSION['user_role'] ?? null;
    }
    
    /**
     * Get current user permissions
     */
    public function getPermissions(): array {
        return $_SESSION['permissions'] ?? [];
    }
    
    /**
     * Update session location (for POS)
     */
    public function setLocation(int $locationId, string $locationName): void {
        $_SESSION['location_id'] = $locationId;
        $_SESSION['location_name'] = $locationName;
        
        // Update in database
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users SET location_id = ? WHERE id = ?
            ");
            $stmt->execute([$locationId, $this->getUserId()]);
        } catch (Exception $e) {
            error_log("Failed to update user location: " . $e->getMessage());
        }
    }
    
    /**
     * Get current location
     */
    public function getLocation(): array {
        return [
            'id' => $_SESSION['location_id'] ?? null,
            'name' => $_SESSION['location_name'] ?? 'Main'
        ];
    }
    
    /**
     * Change user password
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array {
        try {
            // Get current password
            $stmt = $this->pdo->prepare("
                SELECT password FROM users WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return ['success' => false, 'error' => 'User not found'];
            }
            
            // Verify current password
            if (!password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'error' => 'Current password is incorrect'];
            }
            
            // Validate new password
            if (strlen($newPassword) < $this->passwordMinLength) {
                return [
                    'success' => false, 
                    'error' => "Password must be at least {$this->passwordMinLength} characters"
                ];
            }
            
            // Update password
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $this->pdo->prepare("
                UPDATE users 
                SET password = ?, password_changed_at = NOW(),
                    password_reset_token = NULL, password_reset_expires = NULL,
                    login_attempts = 0, account_locked_until = NULL
                WHERE id = ?
            ");
            $update->execute([$newHash, $userId]);
            
            // Update session token to invalidate other sessions
            $sessionToken = bin2hex(random_bytes(32));
            $tokenUpdate = $this->pdo->prepare("
                UPDATE users SET session_token = ? WHERE id = ?
            ");
            $tokenUpdate->execute([$sessionToken, $userId]);
            
            $_SESSION['session_token'] = $sessionToken;
            
            return ['success' => true, 'message' => 'Password changed successfully'];
            
        } catch (Exception $e) {
            error_log("Password change error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to change password'];
        }
    }
    
    /**
     * Reset user password (admin function)
     */
    public function resetPassword(int $userId): array {
        try {
            // Generate temporary password
            $tempPassword = bin2hex(random_bytes(8));
            $hash = password_hash($tempPassword, PASSWORD_DEFAULT);
            
            // Generate reset token
            $resetToken = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET password = ?, 
                    password_reset_token = ?,
                    password_reset_expires = ?,
                    password_changed_at = NULL,
                    login_attempts = 0,
                    account_locked_until = NULL
                WHERE id = ?
            ");
            $stmt->execute([$hash, $resetToken, $expires, $userId]);
            
            return [
                'success' => true,
                'temp_password' => $tempPassword,
                'reset_token' => $resetToken,
                'message' => 'Password reset successful'
            ];
            
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to reset password'];
        }
    }
    
    /**
     * Create new user
     */
    public function createUser(array $userData): array {
        try {
            $this->pdo->beginTransaction();
            
            // Check if email exists in this tenant
            $check = $this->pdo->prepare("
                SELECT id FROM users 
                WHERE email = ? AND tenant_id = ? AND deleted_at IS NULL
            ");
            $check->execute([$userData['email'], $userData['tenant_id']]);
            
            if ($check->fetch()) {
                throw new Exception('Email already exists for this tenant');
            }
            
            // Hash password
            if (strlen($userData['password']) < $this->passwordMinLength) {
                throw new Exception("Password must be at least {$this->passwordMinLength} characters");
            }
            $passwordHash = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $this->pdo->prepare("
                INSERT INTO users 
                (tenant_id, location_id, name, email, password, phone, 
                 profile_image, role, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $userData['tenant_id'],
                $userData['location_id'] ?? null,
                $userData['name'],
                $userData['email'],
                $passwordHash,
                $userData['phone'] ?? null,
                $userData['profile_image'] ?? null,
                $userData['role'] ?? 'cashier',
                $userData['status'] ?? 1
            ]);
            
            $userId = $this->pdo->lastInsertId();
            
            // If role is specified, assign default permissions for that role
            if (isset($userData['role'])) {
                $this->assignRolePermissions($userId, $userData['tenant_id'], $userData['role']);
            }
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'user_id' => $userId,
                'message' => 'User created successfully'
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Create user error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Assign role permissions to user
     */
    private function assignRolePermissions(int $userId, int $tenantId, string $roleName): void {
        // Get role ID
        $roleStmt = $this->pdo->prepare("
            SELECT id FROM roles 
            WHERE name = ? AND tenant_id = ? AND status = 'active'
        ");
        $roleStmt->execute([$roleName, $tenantId]);
        $role = $roleStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$role) {
            return;
        }
        
        // Get role permissions
        $permStmt = $this->pdo->prepare("
            SELECT permission_id FROM role_permissions 
            WHERE role_id = ? AND tenant_id = ? AND granted = 1
        ");
        $permStmt->execute([$role['id'], $tenantId]);
        $permissions = $permStmt->fetchAll(PDO::FETCH_COLUMN, 0);
    }
    
    /**
     * Clean up expired sessions
     */
    public function cleanupExpiredSessions(): void {
        try {
            // Delete sessions older than 30 days
            $stmt = $this->pdo->prepare("
                DELETE FROM user_sessions 
                WHERE last_activity < DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
            $stmt->execute();
            
            // Delete old login attempts
            $stmt = $this->pdo->prepare("
                DELETE FROM login_attempts 
                WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 90 DAY)
            ");
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Session cleanup error: " . $e->getMessage());
        }
    }
    
    /**
     * Get login statistics
     */
    public function getLoginStats(int $tenantId, int $days = 30): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    DATE(attempt_time) as date,
                    COUNT(*) as total_attempts,
                    SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful_logins,
                    SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) as failed_logins
                FROM login_attempts 
                WHERE tenant_id = ? 
                AND attempt_time >= DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY DATE(attempt_time)
                ORDER BY date DESC
            ");
            $stmt->execute([$tenantId, $days]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to get login stats: " . $e->getMessage());
            return [];
        }
    }
}