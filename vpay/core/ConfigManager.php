<?php
namespace Vpay\Core;

require_once '../../inc/dbconn.php';

class ConfigManager {
    private static $instance = null;
    private $configCache = [];
    private $encryptionKey = null;
    
    private function __construct() {
        $this->loadEncryptionKey();
        $this->loadAllConfig();
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Load encryption key from env or database
     */
    private function loadEncryptionKey(): void {
        global $pdo;
        
        // Try environment variable first
        $envKey = getenv('VPAY_ENCRYPTION_KEY');
        if ($envKey) {
            $this->encryptionKey = $envKey;
            return;
        }
        
        // Try database
        $stmt = $pdo->prepare("
            SELECT config_value FROM vpay_config 
            WHERE config_key = 'encryption_key' AND config_type = 'encrypted'
            LIMIT 1
        ");
        $stmt->execute();
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        if ($result && $result['config_value']) {
            $this->encryptionKey = $this->decryptValue($result['config_value']);
        } else {
            // Generate and store a new key
            $this->encryptionKey = bin2hex(random_bytes(32));
            $this->set('encryption_key', $this->encryptionKey, 'encrypted', 'security', false);
        }
    }
    
    /**
     * Load all configuration into cache
     */
    private function loadAllConfig(): void {
        global $pdo;
        
        $stmt = $pdo->query("
            SELECT config_key, config_value, config_type, category, tenant_id 
            FROM vpay_config 
            WHERE tenant_id IS NULL
        ");
        
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $key = $row['config_key'];
            $value = $row['config_value'];
            $type = $row['config_type'];
            
            // Decrypt if needed
            if ($type === 'encrypted' && $value) {
                $value = $this->decryptValue($value);
            }
            
            // Convert type
            $value = $this->convertType($value, $type);
            
            $this->configCache[$key] = $value;
        }
    }
    
    /**
     * Get configuration value
     */
    public function get(string $key, $default = null, ?int $tenantId = null) {
        // Check cache first
        if (isset($this->configCache[$key])) {
            return $this->configCache[$key];
        }
        
        global $pdo;
        
        // Build query
        $sql = "SELECT config_value, config_type FROM vpay_config WHERE config_key = ?";
        $params = [$key];
        
        if ($tenantId !== null) {
            $sql .= " AND (tenant_id = ? OR tenant_id IS NULL) ORDER BY tenant_id DESC LIMIT 1";
            $params[] = $tenantId;
        } else {
            $sql .= " AND tenant_id IS NULL LIMIT 1";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        if (!$result) {
            return $default;
        }
        
        $value = $result['config_value'];
        $type = $result['config_type'];
        
        // Decrypt if needed
        if ($type === 'encrypted' && $value) {
            $value = $this->decryptValue($value);
        }
        
        // Convert type
        $value = $this->convertType($value, $type);
        
        // Cache the result
        $this->configCache[$key] = $value;
        
        return $value;
    }
    
    /**
     * Set configuration value
     */
    public function set(string $key, $value, string $type = 'string', 
                       string $category = 'general', bool $isPublic = false, 
                       ?int $tenantId = null): bool {
        global $pdo;
        
        try {
            $pdo->beginTransaction();
            
            // Convert value to string for storage
            $storageValue = $this->prepareForStorage($value, $type);
            
            // Check if key exists
            $checkSql = "SELECT id FROM vpay_config WHERE config_key = ?";
            $checkParams = [$key];
            
            if ($tenantId !== null) {
                $checkSql .= " AND tenant_id = ?";
                $checkParams[] = $tenantId;
            } else {
                $checkSql .= " AND tenant_id IS NULL";
            }
            
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute($checkParams);
            $exists = $checkStmt->fetch();
            
            if ($exists) {
                // Update existing
                $sql = "UPDATE vpay_config SET 
                        config_value = ?, config_type = ?, category = ?, 
                        is_public = ?, updated_at = NOW() 
                        WHERE config_key = ?";
                $params = [$storageValue, $type, $category, $isPublic, $key];
                
                if ($tenantId !== null) {
                    $sql .= " AND tenant_id = ?";
                    $params[] = $tenantId;
                } else {
                    $sql .= " AND tenant_id IS NULL";
                }
            } else {
                // Insert new
                $sql = "INSERT INTO vpay_config 
                        (config_key, config_value, config_type, category, 
                         is_public, tenant_id, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
                $params = [$key, $storageValue, $type, $category, $isPublic, $tenantId];
            }
            
            $stmt = $pdo->prepare($sql);
            $success = $stmt->execute($params);
            
            // Update cache
            $this->configCache[$key] = $this->convertType($value, $type);
            
            $pdo->commit();
            return $success;
            
        } catch (\Exception $e) {
            $pdo->rollBack();
            error_log("Config set failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all configuration for a tenant
     */
    public function getAllForTenant(?int $tenantId = null): array {
        global $pdo;
        
        $sql = "SELECT config_key, config_value, config_type, category, is_public 
                FROM vpay_config 
                WHERE tenant_id = ? OR tenant_id IS NULL 
                ORDER BY tenant_id DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$tenantId]);
        $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        $config = [];
        foreach ($results as $row) {
            $key = $row['config_key'];
            
            // Skip if already set (tenant-specific overrides global)
            if (isset($config[$key])) {
                continue;
            }
            
            $value = $row['config_value'];
            $type = $row['config_type'];
            
            if ($type === 'encrypted' && $value) {
                $value = $this->decryptValue($value);
            }
            
            $config[$key] = $this->convertType($value, $type);
        }
        
        return $config;
    }
    
    /**
     * Get Daraja configuration
     */
    public function getDarajaConfig(?int $tenantId = null): array {
        $config = [];
        
        $keys = [
            'daraja_consumer_key',
            'daraja_consumer_secret',
            'daraja_shortcode',
            'daraja_passkey',
            'daraja_environment',
            'daraja_callback_url'
        ];
        
        foreach ($keys as $key) {
            $config[$key] = $this->get($key, null, $tenantId);
        }
        
        // Set defaults if not configured
        if (empty($config['daraja_environment'])) {
            $config['daraja_environment'] = 'sandbox';
        }
        
        return $config;
    }
    
    /**
     * Set Daraja configuration
     */
    public function setDarajaConfig(array $config, ?int $tenantId = null): bool {
        $success = true;
        
        $mapping = [
            'consumer_key' => ['daraja_consumer_key', 'encrypted'],
            'consumer_secret' => ['daraja_consumer_secret', 'encrypted'],
            'shortcode' => ['daraja_shortcode', 'string'],
            'passkey' => ['daraja_passkey', 'encrypted'],
            'environment' => ['daraja_environment', 'string'],
            'callback_url' => ['daraja_callback_url', 'string']
        ];
        
        foreach ($mapping as $inputKey => [$configKey, $type]) {
            if (isset($config[$inputKey])) {
                $result = $this->set($configKey, $config[$inputKey], $type, 'daraja', false, $tenantId);
                $success = $success && $result;
            }
        }
        
        return $success;
    }
    
    /**
     * Encrypt a value
     */
    public function encryptValue(string $value): string {
        if (empty($value)) {
            return '';
        }
        
        $method = 'aes-256-gcm';
        $iv = random_bytes(openssl_cipher_iv_length($method));
        
        $encrypted = openssl_encrypt(
            $value,
            $method,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        
        if ($encrypted === false) {
            throw new \RuntimeException('Encryption failed');
        }
        
        return base64_encode($iv . $tag . $encrypted);
    }
    
    /**
     * Decrypt a value
     */
    public function decryptValue(string $encrypted): string {
        if (empty($encrypted)) {
            return '';
        }
        
        $method = 'aes-256-gcm';
        $data = base64_decode($encrypted);
        
        $ivLength = openssl_cipher_iv_length($method);
        $tagLength = 16;
        
        $iv = substr($data, 0, $ivLength);
        $tag = substr($data, $ivLength, $tagLength);
        $ciphertext = substr($data, $ivLength + $tagLength);
        
        $decrypted = openssl_decrypt(
            $ciphertext,
            $method,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        
        if ($decrypted === false) {
            throw new \RuntimeException('Decryption failed');
        }
        
        return $decrypted;
    }
    
    /**
     * Convert value to appropriate type
     */
    private function convertType($value, string $type) {
        if ($value === null) {
            return null;
        }
        
        switch ($type) {
            case 'integer':
                return (int) $value;
            case 'boolean':
                return (bool) $value;
            case 'json':
                return json_decode($value, true) ?? $value;
            case 'encrypted':
            case 'string':
            default:
                return (string) $value;
        }
    }
    
    /**
     * Prepare value for storage
     */
    private function prepareForStorage($value, string $type): string {
        switch ($type) {
            case 'boolean':
                return $value ? '1' : '0';
            case 'json':
                return json_encode($value);
            case 'encrypted':
                return $this->encryptValue((string) $value);
            default:
                return (string) $value;
        }
    }
    
    /**
     * Clear configuration cache
     */
    public function clearCache(): void {
        $this->configCache = [];
    }
    
    /**
     * Reload configuration
     */
    public function reload(): void {
        $this->clearCache();
        $this->loadAllConfig();
    }
}