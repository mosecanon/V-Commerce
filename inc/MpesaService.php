<?php
class MpesaService {
    private $tenantId;
    private $consumerKey;
    private $consumerSecret;
    private $shortcode;
    private $tillNumber;
    private $passkey;
    private $environment;
    private $paymentType;
    private $callbackUrl;
    private $isLive;
    private $isEnabled;
    
    public function __construct($tenantId, $allowDisabled = false) {
        global $pdo;
        $this->tenantId = $tenantId;

        // Load credentials from the encrypted vault (migrates legacy
        // plaintext to encrypted form on first use, then wipes it).
        require_once __DIR__ . '/MpesaVault.php';
        try {
            $vault = new MpesaVault();
            $config = $vault->loadCredentials($pdo, (int)$tenantId);
        } catch (Throwable $e) {
            throw new Exception('M-Pesa credentials could not be loaded securely: ' . $e->getMessage());
        }

        $this->consumerKey = $config['consumer_key'];
        $this->consumerSecret = $config['consumer_secret'];
        $this->shortcode = $config['shortcode'];
        $this->tillNumber = $config['till_number'];
        $this->passkey = $config['passkey'];
        $this->environment = $config['environment'];
        $this->paymentType = $config['payment_type'];
        $this->callbackUrl = $config['callback_url'];
        $this->isEnabled = $config['enabled'];
        $this->isLive = $config['environment'] === 'production';

        if (!$this->isEnabled && !$allowDisabled) {
            throw new Exception('M-Pesa is not enabled for this tenant');
        }

        // Validate required fields based on payment type
        $this->validateConfiguration();
    }
    
    /**
     * Validate configuration based on payment type
     */
    private function validateConfiguration() {
        if (empty($this->consumerKey) || empty($this->consumerSecret) || empty($this->passkey)) {
            throw new Exception('M-Pesa credentials are incomplete');
        }
        
        if ($this->paymentType === 'paybill') {
            if (empty($this->shortcode)) {
                throw new Exception('PayBill number is required');
            }
        } elseif ($this->paymentType === 'buygoods') {
            if (empty($this->shortcode)) {
                throw new Exception('Shortcode (PartyA) is required for Buy Goods');
            }
            if (empty($this->tillNumber)) {
                throw new Exception('Till number is required for Buy Goods');
            }
        } else {
            throw new Exception('Invalid payment type configured');
        }
    }
    
    /**
     * Get access token
     */
    private function getAccessToken() {
        $url = $this->isLive 
            ? 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
            : 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        
        if (trim((string)$this->consumerKey) === '' || trim((string)$this->consumerSecret) === '') {
            throw new Exception('M-Pesa consumer credentials are incomplete. Re-enter the Consumer Key and Consumer Secret for the selected environment, then test again.');
        }

        $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . $credentials,
            'Accept: application/json',
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->isLive);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        if ($response === false || $curlError !== '') {
            throw new Exception('Could not reach Safaricom to obtain an access token (HTTP ' . (int)$httpCode . ($curlError !== '' ? ': ' . $curlError : '') . '). Check the server internet connection and try again.');
        }

        $data = json_decode((string)$response, true);
        $token = is_array($data) ? trim((string)($data['access_token'] ?? '')) : '';

        if ($httpCode !== 200 || $token === '') {
            $detail = '';
            if (is_array($data)) {
                $detail = trim((string)(($data['errorMessage'] ?? '') . ' ' . ($data['error_description'] ?? '') . ' ' . ($data['error'] ?? '')));
            }
            if ($detail === '') {
                $detail = trim((string)preg_replace('/\s+/', ' ', (string)$response));
            }
            $hint = $this->isLive
                ? 'The saved Consumer Key/Secret were rejected by PRODUCTION Daraja. This usually means sandbox credentials are still saved, or one production credential field was left blank and an old sandbox secret was kept. Re-enter all three production values (Consumer Key, Consumer Secret and Passkey) from the production app, save, and test again.'
                : 'The saved Consumer Key/Secret were rejected by SANDBOX Daraja. Re-enter all three sandbox values from the sandbox app, save, and test again.';
            throw new Exception('Failed to get access token (HTTP ' . (int)$httpCode . '). ' . $hint . ($detail !== '' ? ' Safaricom response: ' . mb_substr($detail, 0, 300) : ''));
        }

        return $token;
    }

    private function isInvalidAccessTokenResponse($httpCode, $data) {
        if (!is_array($data)) return false;
        $message = strtolower(trim((string)(($data['errorMessage'] ?? '') . ' ' . ($data['error_description'] ?? '') . ' ' . ($data['ResultDesc'] ?? ''))));
        return strpos($message, 'invalid access token') !== false || strpos($message, 'invalid accesstoken') !== false;
    }
    
    /**
     * Initiate STK Push
     */
    public function initiateSTKPush($phoneNumber, $amount, $accountReference, $description = 'Payment') {
        try {
            $accessToken = $this->getAccessToken();
            
            $timestamp = date('YmdHis');
            $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
            
            // Format phone number (2547XXXXXXXX)
            $phone = $this->formatPhoneNumber($phoneNumber);
            
            // Determine transaction type based on payment type
            $transactionType = $this->paymentType === 'paybill' 
                ? 'CustomerPayBillOnline' 
                : 'CustomerBuyGoodsOnline';
            
            // Determine PartyB (receiver)
            $partyB = $this->paymentType === 'paybill' 
                ? $this->shortcode 
                : $this->tillNumber;
            
            $callbackUrl = $this->getCallbackUrl();
            if (!$this->isCallbackUrlPubliclyReachableUrl($callbackUrl)) {
                return [
                    'success' => false,
                    'error' => 'Invalid CallBackURL: Safaricom requires a public HTTPS callback URL reachable from the internet, but the configured URL is "' . $callbackUrl . '". Localhost/private addresses cannot receive Safaricom callbacks. Configure APP_URL/MPESA_CALLBACK_URL to a public HTTPS domain (or expose this host through a secure tunnel for testing), then try again.',
                    'payment_type' => $this->paymentType,
                    'error_code' => 'invalid_callback_url',
                    'callback_url' => $callbackUrl,
                ];
            }

            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => $transactionType,
                'Amount' => $amount,
                'PartyA' => $phone,
                'PartyB' => $partyB,
                'PhoneNumber' => $phone,
                'CallBackURL' => $callbackUrl,
                'AccountReference' => $accountReference,
                'TransactionDesc' => $description
            ];
            
            // For Buy Goods, remove AccountReference if empty (it's optional for Buy Goods)
            if ($this->paymentType === 'buygoods' && empty($accountReference)) {
                unset($payload['AccountReference']);
            }
            
            $url = $this->isLive
                ? 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
                : 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

            $sendStk = function ($token) use ($url, $payload) {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . $token,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->isLive);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                return [$httpCode, json_decode((string)$response, true)];
            };

            list($httpCode, $data) = $sendStk($accessToken);

            // Safaricom tokens can expire between generation and use (or a
            // stale token can be rejected after an environment switch).
            // Refresh once and retry before surfacing "Invalid Access Token".
            if ($this->isInvalidAccessTokenResponse($httpCode, $data)) {
                $freshToken = $this->getAccessToken();
                if ($freshToken !== '' && $freshToken !== $accessToken) {
                    list($httpCode, $data) = $sendStk($freshToken);
                }
            }
            
            if ($httpCode === 200 && isset($data['ResponseCode']) && $data['ResponseCode'] === '0') {
                return [
                    'success' => true,
                    'checkout_request_id' => $data['CheckoutRequestID'],
                    'merchant_request_id' => $data['MerchantRequestID'],
                    'customer_message' => $data['CustomerMessage'] ?? 'STK Push sent successfully',
                    'payment_type' => $this->paymentType,
                    'party_b' => $partyB
                ];
            } else {
                $error = $data['errorMessage'] ?? ($data['ResponseDescription'] ?? 'Unknown error');
                if ($this->isInvalidAccessTokenResponse($httpCode, $data)) {
                    $error .= ' — Safaricom rejected the access token for the ' . ($this->isLive ? 'PRODUCTION' : 'SANDBOX') . ' credentials currently saved. If you switched Environment to Production, re-enter the production Consumer Key, Consumer Secret and Passkey (all three; blank fields keep the old sandbox secret), save, run Test Connection, then try again. Sandbox credentials cannot be used on the production endpoint.';
                }
                return [
                    'success' => false,
                    'error' => $error,
                    'payment_type' => $this->paymentType,
                    'error_code' => $this->isInvalidAccessTokenResponse($httpCode, $data) ? 'invalid_access_token' : null,
                    'http_code' => $httpCode,
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false, 
                'error' => $e->getMessage(),
                'payment_type' => $this->paymentType
            ];
        }
    }
    
    /**
     * Verify transaction using checkout request ID
     */
    public function verifyTransaction($checkoutRequestId) {
        try {
            $accessToken = $this->getAccessToken();
            
            $timestamp = date('YmdHis');
            $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
            
            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId
            ];
            
            $url = $this->isLive
                ? 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query'
                : 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query';
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->isLive);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            
            
            $data = json_decode($response, true);
            
            if (isset($data['ResultCode']) && $data['ResultCode'] === '0') {
                return [
                    'success' => true,
                    'mpesa_receipt' => $data['MpesaReceiptNumber'] ?? '',
                    'amount' => $data['Amount'] ?? 0,
                    'phone' => $data['PhoneNumber'] ?? '',
                    'transaction_date' => $data['TransactionDate'] ?? '',
                    'result_desc' => $data['ResultDesc'] ?? 'Success',
                    'payment_type' => $this->paymentType
                ];
            } else {
                $error = $data['ResultDesc'] ?? 'Transaction verification failed';
                return [
                    'success' => false, 
                    'error' => $error,
                    'payment_type' => $this->paymentType
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false, 
                'error' => $e->getMessage(),
                'payment_type' => $this->paymentType
            ];
        }
    }
    
    /**
     * Query transaction by M-Pesa receipt
     */
    public function queryTransaction($mpesaReceipt) {
        try {
            $accessToken = $this->getAccessToken();
            
            // For TransactionStatusQuery, use PartyA as shortcode regardless of payment type
            $payload = [
                'CommandID' => 'TransactionStatusQuery',
                'PartyA' => $this->shortcode,
                'IdentifierType' => 4, // 4 for MSISDN
                'Remarks' => 'Transaction Query',
                'Initiator' => 'testapi',
                'SecurityCredential' => $this->getSecurityCredential(),
                'QueueTimeOutURL' => $this->getCallbackUrl(),
                'ResultURL' => $this->getCallbackUrl(),
                'TransactionID' => $mpesaReceipt,
                'Occasion' => 'Transaction Query'
            ];
            
            $url = $this->isLive
                ? 'https://api.safaricom.co.ke/mpesa/transactionstatus/v1/query'
                : 'https://sandbox.safaricom.co.ke/mpesa/transactionstatus/v1/query';
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->isLive);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            
            
            $data = json_decode($response, true);
            
            $data['payment_type'] = $this->paymentType;
            return $data;
            
        } catch (Exception $e) {
            return [
                'error' => $e->getMessage(),
                'payment_type' => $this->paymentType
            ];
        }
    }
    
    /**
     * Test credentials
     */
    public function testCredentials() {
        try {
            $token = $this->getAccessToken();
            return [
                'success' => true,
                'message' => 'Credentials are valid',
                'environment' => $this->environment,
                'payment_type' => $this->paymentType,
                'shortcode' => $this->shortcode,
                'till_number' => $this->tillNumber
            ];
        } catch (Exception $e) {
            return [
                'success' => false, 
                'error' => $e->getMessage(),
                'payment_type' => $this->paymentType
            ];
        }
    }
    
    /**
     * Get current configuration
     */
    public function getConfiguration() {
        return [
            'payment_type' => $this->paymentType,
            'environment' => $this->environment,
            'shortcode' => $this->shortcode,
            'till_number' => $this->tillNumber,
            'is_live' => $this->isLive,
            'is_enabled' => $this->isEnabled,
            'callback_url' => $this->getCallbackUrl()
        ];
    }
    
    /**
     * Format phone number to 2547XXXXXXXX
     */
    private function formatPhoneNumber($phone) {
        $phone = preg_replace('/\D/', '', $phone);
        
        if (strlen($phone) === 9 && substr($phone, 0, 1) === '7') {
            return '254' . $phone;
        } elseif (strlen($phone) === 10 && substr($phone, 0, 2) === '07') {
            return '254' . substr($phone, 1);
        } elseif (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
            return $phone;
        }
        
        return $phone;
    }
    
    /**
     * Get callback URL
     */
    private function getCallbackUrl() {
        if (!empty($this->callbackUrl)) {
            return $this->callbackUrl;
        }
        
        if (function_exists('url')) {
            return rtrim(url('api/mpesa-callback'), '/');
        }
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $baseUrl = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $baseUrl . '/api/mpesa-callback';
    }

    public function getCallbackUrlPublic() {
        return $this->getCallbackUrl();
    }

    public function isCallbackUrlPubliclyReachableUrl($url = null) {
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
     * Register C2B confirmation/validation URLs with Safaricom for this
     * tenant's shortcode (PayBill number or Till). This is what makes
     * customer payments to the PayBill/Till arrive as webhooks instantly.
     * $confirmationUrl/$validationUrl should include the tenant callback
     * token (?t=...) so the webhook endpoint can authenticate the tenant.
     */
    public function registerCallbackUrls($confirmationUrl, $validationUrl = null) {
        if (!$this->isCallbackUrlPubliclyReachableUrl($confirmationUrl)) {
            return ['success' => false, 'error_code' => 'invalid_callback_url', 'error' => 'Invalid ValidationURL/ConfirmationURL: Safaricom requires a public HTTPS URL reachable from the internet, but received "' . $confirmationUrl . '". Localhost/private callback URLs cannot be registered. Configure a public HTTPS domain first.'];
        }
        try {
            $accessToken = $this->getAccessToken();
            $url = $this->isLive
                ? 'https://api.safaricom.co.ke/mpesa/c2b/v1/registerurl'
                : 'https://sandbox.safaricom.co.ke/mpesa/c2b/v1/registerurl';

            $payload = [
                'ShortCode'       => $this->shortcode,
                'ResponseType'    => 'Completed',
                'ConfirmationURL' => $confirmationUrl,
                'ValidationURL'   => $validationUrl ?: $confirmationUrl,
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->isLive);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            

            $data = json_decode((string)$response, true);
            if ($httpCode === 200 && isset($data['ConversationID'])) {
                return ['success' => true, 'conversation_id' => $data['ConversationID'], 'originator_conversation_id' => $data['OriginatorConversationID'] ?? ''];
            }
            return ['success' => false, 'error' => trim(($data['errorMessage'] ?? '') . ' ' . ($data['ResponseDescription'] ?? '')) ?: ('HTTP ' . $httpCode)];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get security credential (encrypted passkey)
     */
    private function getSecurityCredential() {
        // In production, encrypt the passkey with the certificate
        return $this->passkey;
    }
}

// Helper function to use MpesaService anywhere in your code
function getMpesaService($tenantId = null) {
    global $pdo;
    
    if (!$tenantId) {
        // Get tenant ID from session if not provided
        session_start();
        if (!isset($_SESSION['tenant_id'])) {
            throw new Exception('Tenant ID not found in session');
        }
        $tenantId = $_SESSION['tenant_id'];
    }
    
    return new MpesaService($tenantId);
}