<?php
namespace Vpay\Services;

use Vpay\Core\ConfigManager;

class DarajaService {
    private $tenant_id;
    private $config;
    private $configManager;
    private $pdo;
    
    public function __construct($tenant_id = null) {
        global $pdo;
        $this->pdo = $pdo;
        $this->tenant_id = $tenant_id;
        $this->configManager = ConfigManager::getInstance();
        $this->loadConfig();
    }
    
    /**
     * Load Daraja configuration
     * Priority: 1. Tenant table 2. VPAY config table 3. Environment variables
     */
    private function loadConfig(): void {
        $config = [];
        
        // If we have a tenant ID, check their credentials first
        if ($this->tenant_id) {
            $tenantConfig = $this->getTenantDarajaCredentials($this->tenant_id);
            
            // If tenant has own Daraja credentials, use them
            if (!empty($tenantConfig['daraja_consumer_key']) && 
                !empty($tenantConfig['daraja_consumer_secret'])) {
                $config = array_merge($config, $tenantConfig);
                $config['source'] = 'tenant_table';
            } else {
                // Tenant doesn't have own credentials, use global VPAY config
                $globalConfig = $this->configManager->getDarajaConfig();
                $config = array_merge($config, $globalConfig);
                $config['source'] = 'vpay_config';
            }
        } else {
            // No tenant ID, use global VPAY config
            $globalConfig = $this->configManager->getDarajaConfig();
            $config = array_merge($config, $globalConfig);
            $config['source'] = 'vpay_config';
        }
        
        // Set defaults
        $config['daraja_environment'] = $config['daraja_environment'] ?? 'sandbox';
        $config['is_live'] = $config['daraja_environment'] === 'production';
        $config['is_tenant_managed'] = ($config['source'] === 'tenant_table');
        
        $this->config = $config;
    }
    
    /**
     * Get Daraja credentials from tenants table
     */
    private function getTenantDarajaCredentials(int $tenantId): array {
        // Preferred source: the encrypted M-Pesa vault (AES-256-GCM at rest).
        try {
            $vaultFile = __DIR__ . '/../../inc/MpesaVault.php';
            if (is_file($vaultFile)) {
                require_once $vaultFile;
                $vault = new \MpesaVault();
                $creds = $vault->loadCredentials($this->pdo, $tenantId);
                if (!empty($creds['consumer_key']) && !empty($creds['consumer_secret']) && (int)($creds['tested'] ?? 0) === 1) {
                    return [
                        'daraja_consumer_key'    => $creds['consumer_key'],
                        'daraja_consumer_secret' => $creds['consumer_secret'],
                        'daraja_shortcode'       => $creds['shortcode'],
                        'daraja_passkey'         => $creds['passkey'],
                        'daraja_environment'     => $creds['environment'] === 'production' ? 'production' : 'sandbox',
                        'payment_mode'           => 'managed',
                        'vpay_managed'           => true,
                    ];
                }
            }
        } catch (\Throwable $e) {
            error_log("MpesaVault load failed for tenant $tenantId: " . $e->getMessage());
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    daraja_consumer_key,
                    daraja_consumer_secret,
                    daraja_shortcode,
                    daraja_passkey,
                    is_daraja_live,
                    payment_mode,
                    vpay_managed
                FROM tenants 
                WHERE id = ? AND daraja_tested = 1
            ");
            $stmt->execute([$tenantId]);
            $tenant = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if (!$tenant) {
                return [];
            }
            
            // Decrypt the credentials if they're encrypted
            $configManager = ConfigManager::getInstance();
            
            $credentials = [
                'daraja_consumer_key' => $tenant['daraja_consumer_key'] ?? '',
                'daraja_consumer_secret' => $tenant['daraja_consumer_secret'] ?? '',
                'daraja_shortcode' => $tenant['daraja_shortcode'] ?? '',
                'daraja_passkey' => $tenant['daraja_passkey'] ?? '',
                'daraja_environment' => $tenant['is_daraja_live'] ? 'production' : 'sandbox',
                'payment_mode' => $tenant['payment_mode'] ?? 'managed',
                'vpay_managed' => (bool)($tenant['vpay_managed'] ?? true)
            ];
            
            // Try to decrypt if they appear to be encrypted
            foreach (['daraja_consumer_key', 'daraja_consumer_secret', 'daraja_passkey'] as $key) {
                if (!empty($credentials[$key]) && $this->isEncrypted($credentials[$key])) {
                    try {
                        $credentials[$key] = $configManager->decryptValue($credentials[$key]);
                    } catch (\Exception $e) {
                        // If decryption fails, use as-is (might be plain text)
                        error_log("Failed to decrypt $key for tenant $tenantId: " . $e->getMessage());
                    }
                }
            }
            
            return $credentials;
            
        } catch (\Exception $e) {
            error_log("Failed to get tenant Daraja credentials: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Check if a value appears to be encrypted
     */
    private function isEncrypted(string $value): bool {
        // Basic check: encrypted values are base64 encoded and have specific length
        if (base64_encode(base64_decode($value, true)) === $value) {
            $decoded = base64_decode($value, true);
            return $decoded !== false && strlen($decoded) > 16;
        }
        return false;
    }
    
    /**
     * Get access token from Daraja
     */
    private function getAccessToken(): string {
        $consumerKey = $this->config['daraja_consumer_key'] ?? '';
        $consumerSecret = $this->config['daraja_consumer_secret'] ?? '';
        
        if (empty($consumerKey) || empty($consumerSecret)) {
            throw new \RuntimeException('Daraja credentials not configured');
        }
        
        $url = $this->config['is_live'] 
            ? 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
            : 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        
        $credentials = base64_encode($consumerKey . ':' . $consumerSecret);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . $credentials
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->config['is_live']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        
        if ($httpCode !== 200) {
            throw new \RuntimeException('Failed to get Daraja access token. HTTP Code: ' . $httpCode);
        }
        
        $data = json_decode($response, true);
        return $data['access_token'] ?? '';
    }
    
    /**
     * Get configuration source info
     */
    public function getConfigSource(): array {
        return [
            'source' => $this->config['source'] ?? 'unknown',
            'is_tenant_managed' => $this->config['is_tenant_managed'] ?? false,
            'tenant_id' => $this->tenant_id,
            'environment' => $this->config['daraja_environment'] ?? 'sandbox',
            'payment_mode' => $this->config['payment_mode'] ?? 'managed',
            'vpay_managed' => $this->config['vpay_managed'] ?? true
        ];
    }
    
    /**
     * Initiate STK Push
     */
    public function initiateSTKPush($intent_reference, $phone_number, $amount): array {
        try {
            $access_token = $this->getAccessToken();
            if (!$access_token) {
                throw new \RuntimeException('Failed to get Daraja access token');
            }
            
            $shortcode = $this->config['daraja_shortcode'] ?? '';
            $passkey = $this->config['daraja_passkey'] ?? '';
            
            if (empty($shortcode) || empty($passkey)) {
                throw new \RuntimeException('Daraja shortcode or passkey not configured');
            }
            
            // Log which credentials are being used
            error_log("Daraja STK Push for intent $intent_reference using source: " . 
                     ($this->config['source'] ?? 'unknown'));
            
            $timestamp = date('YmdHis');
            $password = base64_encode($shortcode . $passkey . $timestamp);
            
            $callbackUrl = $this->getCallbackUrl();
            if (!$this->isCallbackUrlPubliclyReachableUrl($callbackUrl)) {
                return [
                    'success' => false,
                    'error' => 'Invalid CallBackURL: Safaricom requires a public HTTPS callback URL reachable from the internet, but the configured URL is "' . $callbackUrl . '". Localhost/private addresses cannot receive Safaricom callbacks. Configure a public HTTPS domain (or expose this host through a secure tunnel for testing), then try again.',
                    'error_code' => 'invalid_callback_url',
                    'callback_url' => $callbackUrl,
                    'source' => $this->config['source'] ?? 'unknown'
                ];
            }

            $payload = [
                'BusinessShortCode' => $shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => $amount,
                'PartyA' => $phone_number,
                'PartyB' => $shortcode,
                'PhoneNumber' => $phone_number,
                'CallBackURL' => $callbackUrl,
                'AccountReference' => $intent_reference,
                'TransactionDesc' => 'VPOS Payment via VPAY'
            ];
            
            $url = $this->config['is_live']
                ? 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
                : 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->config['is_live']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            
            $data = json_decode($response, true);
            
            if ($httpCode === 200 && isset($data['ResponseCode']) && $data['ResponseCode'] === '0') {
                return [
                    'success' => true,
                    'checkout_id' => $data['CheckoutRequestID'] ?? '',
                    'checkout_request_id' => $data['CheckoutRequestID'] ?? '',
                    'merchant_request_id' => $data['MerchantRequestID'] ?? '',
                    'source' => $this->config['source'] ?? 'unknown'
                ];
            } else {
                $error = $data['errorMessage'] ?? ($data['ResponseDescription'] ?? 'Unknown Daraja error');
                throw new \RuntimeException($error);
            }
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'STK Push failed: ' . $e->getMessage(),
                'source' => $this->config['source'] ?? 'unknown'
            ];
        }
    }
    
    /**
     * Verify STK Push transaction
     */
    public function verifyTransaction($checkout_request_id): array {
        try {
            $access_token = $this->getAccessToken();
            if (!$access_token) {
                throw new \RuntimeException('Failed to get access token');
            }
            
            $shortcode = $this->config['daraja_shortcode'] ?? '';
            $passkey = $this->config['daraja_passkey'] ?? '';
            
            $payload = [
                'BusinessShortCode' => $shortcode,
                'Password' => base64_encode($shortcode . $passkey . date('YmdHis')),
                'Timestamp' => date('YmdHis'),
                'CheckoutRequestID' => $checkout_request_id
            ];
            
            $url = $this->config['is_live']
                ? 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query'
                : 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query';
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->config['is_live']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            
            
            $data = json_decode($response, true);
            
            if (isset($data['ResultCode']) && $data['ResultCode'] === '0') {
                return [
                    'success' => true,
                    'mpesa_receipt' => $data['MpesaReceiptNumber'] ?? '',
                    'amount' => $data['Amount'] ?? 0,
                    'phone' => $data['PhoneNumber'] ?? '',
                    'source' => $this->config['source'] ?? 'unknown'
                ];
            } else {
                $error = $data['ResultDesc'] ?? 'Transaction verification failed';
                throw new \RuntimeException($error);
            }
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Verification failed: ' . $e->getMessage(),
                'source' => $this->config['source'] ?? 'unknown'
            ];
        }
    }
    
    /**
     * Get callback URL for Daraja
     */
    private function getCallbackUrl(): string {
        // Use configured callback URL if set
        if (!empty($this->config['daraja_callback_url'])) {
            return $this->config['daraja_callback_url'];
        }
        
        // Auto-detect based on environment
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $base_url = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $base_url . '/api/vpay/daraja-callback.php';
    }

    public function getCallbackUrlPublic(): string {
        return $this->getCallbackUrl();
    }

    public function isCallbackUrlPubliclyReachableUrl(?string $url = null): bool {
        $url = $url ?: $this->getCallbackUrl();
        $parts = parse_url((string)$url);
        if (($parts['scheme'] ?? '') !== 'https') {
            return false;
        }
        $host = strtolower((string)($parts['host'] ?? ''));
        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
            return false;
        }
        if (preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|169\.254\.|100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.)/', $host)) {
            return false;
        }
        if (preg_match('/\.(local|internal|lan|home)$/', $host)) {
            return false;
        }
        if (!empty($parts['port']) && !in_array((int)$parts['port'], [443, 80], true)) {
            return false;
        }
        return true;
    }
    
    /**
     * Test Daraja credentials
     */
    public function testCredentials(): array {
        try {
            $token = $this->getAccessToken();
            return [
                'success' => true,
                'message' => 'Credentials are valid',
                'environment' => $this->config['is_live'] ? 'production' : 'sandbox',
                'source' => $this->config['source'] ?? 'unknown',
                'is_tenant_managed' => $this->config['is_tenant_managed'] ?? false
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Credentials test failed: ' . $e->getMessage(),
                'source' => $this->config['source'] ?? 'unknown'
            ];
        }
    }
}