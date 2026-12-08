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
    
    public function __construct($tenantId) {
        global $pdo;
        $this->tenantId = $tenantId;
        
        // Load credentials from database
        $stmt = $pdo->prepare("
            SELECT mpesa_consumer_key, mpesa_consumer_secret, mpesa_shortcode, 
                   mpesa_passkey, mpesa_environment, mpesa_callback_url, 
                   mpesa_enabled, mpesa_payment_type, mpesa_till_number
            FROM tenants WHERE id = ?
        ");
        $stmt->execute([$tenantId]);
        $config = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($config) {
            $this->consumerKey = $config['mpesa_consumer_key'];
            $this->consumerSecret = $config['mpesa_consumer_secret'];
            $this->shortcode = $config['mpesa_shortcode'];
            $this->tillNumber = $config['mpesa_till_number'];
            $this->passkey = $config['mpesa_passkey'];
            $this->environment = $config['mpesa_environment'];
            $this->paymentType = $config['mpesa_payment_type'];
            $this->callbackUrl = $config['mpesa_callback_url'];
            $this->isEnabled = $config['mpesa_enabled'];
            $this->isLive = $config['mpesa_environment'] === 'production';
        } else {
            throw new Exception('Tenant configuration not found');
        }
        
        if (!$this->isEnabled) {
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
        
        $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . $credentials
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->isLive);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception('Failed to get access token. HTTP Code: ' . $httpCode);
        }
        
        $data = json_decode($response, true);
        return $data['access_token'] ?? '';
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
            
            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => $transactionType,
                'Amount' => $amount,
                'PartyA' => $phone,
                'PartyB' => $partyB,
                'PhoneNumber' => $phone,
                'CallBackURL' => $this->getCallbackUrl(),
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
            curl_close($ch);
            
            $data = json_decode($response, true);
            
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
            curl_close($ch);
            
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
            curl_close($ch);
            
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
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $baseUrl = $protocol . '://' . $_SERVER['HTTP_HOST'];
        return $baseUrl . '/api/mpesa-callback.php';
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