<?php
/**
 * Paystack Configuration for VPOS
 * Handles M-Pesa payments and refunds via Paystack
 * Veen Africa - 2025
 */

// Paystack API Configuration
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_b381e5bdf39d23cb3d41450fae2a0393a44053d0');
define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: 'pk_test_0774cd5e36bcb153ba28be267332ee798068c826');
define('PAYSTACK_API_URL', 'https://api.paystack.co');

/**
 * Initialize Paystack payment
 * @param array $data Payment data
 * @return array Response from Paystack
 */
function initializePaystackPayment($data) {
    $url = PAYSTACK_API_URL . '/transaction/initialize';
    
    $fields = [
        'email' => $data['email'],
        'amount' => $data['amount'] * 100, // Convert to kobo/cents
        'currency' => $data['currency'] ?? 'KES',
        'reference' => $data['reference'] ?? generatePaystackReference(),
        'callback_url' => $data['callback_url'] ?? '',
        'metadata' => [
            'tenant_id' => $data['tenant_id'],
            'order_no' => $data['order_no'],
            'payment_method' => $data['payment_method'] ?? 'mpesa'
        ]
    ];

    // Add mobile money channel for M-Pesa
    if (isset($data['payment_method']) && $data['payment_method'] === 'mpesa') {
        $fields['channels'] = ['mobile_money'];
    }

    return makePaystackRequest($url, $fields, 'POST');
}

/**
 * Verify Paystack payment
 * @param string $reference Payment reference
 * @return array Response from Paystack
 */
function verifyPaystackPayment($reference) {
    $url = PAYSTACK_API_URL . '/transaction/verify/' . $reference;
    return makePaystackRequest($url, null, 'GET');
}

/**
 * Process Paystack refund
 * @param array $data Refund data
 * @return array Response from Paystack
 */
function processPaystackRefund($data) {
    $url = PAYSTACK_API_URL . '/refund';
    
    $fields = [
        'transaction' => $data['transaction_reference'], // Original transaction reference
        'amount' => isset($data['amount']) ? $data['amount'] * 100 : null, // Partial refund if specified
        'currency' => $data['currency'] ?? 'KES',
        'customer_note' => $data['reason'] ?? 'Refund processed',
        'merchant_note' => $data['merchant_note'] ?? 'VPOS Refund'
    ];

    // Remove null amount for full refund
    if ($fields['amount'] === null) {
        unset($fields['amount']);
    }

    return makePaystackRequest($url, $fields, 'POST');
}

/**
 * Get refund status from Paystack
 * @param string $reference Refund reference
 * @return array Response from Paystack
 */
function getPaystackRefundStatus($reference) {
    $url = PAYSTACK_API_URL . '/refund/' . $reference;
    return makePaystackRequest($url, null, 'GET');
}

/**
 * Make HTTP request to Paystack API
 * @param string $url API endpoint
 * @param array|null $data Request data
 * @param string $method HTTP method
 * @return array Response
 */
function makePaystackRequest($url, $data = null, $method = 'POST') {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
        'Cache-Control: no-cache'
    ]);

    if ($method === 'POST' && $data) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } elseif ($method === 'GET') {
        curl_setopt($ch, CURLOPT_HTTPGET, true);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return [
            'status' => false,
            'message' => 'cURL Error: ' . $error
        ];
    }

    $result = json_decode($response, true);
    
    return [
        'status' => $result['status'] ?? false,
        'message' => $result['message'] ?? 'Unknown error',
        'data' => $result['data'] ?? null,
        'http_code' => $httpCode
    ];
}

/**
 * Generate unique Paystack reference
 * @return string Reference
 */
function generatePaystackReference() {
    return 'VPOS_' . time() . '_' . bin2hex(random_bytes(5));
}

/**
 * Webhook handler for Paystack events
 * @param string $payload Webhook payload
 * @param string $signature Paystack signature
 * @return array Response
 */
function handlePaystackWebhook($payload, $signature) {
    // Verify webhook signature
    $computedSignature = hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY);
    
    if ($signature !== $computedSignature) {
        return [
            'status' => false,
            'message' => 'Invalid signature'
        ];
    }

    $event = json_decode($payload, true);
    
    return [
        'status' => true,
        'event' => $event['event'] ?? null,
        'data' => $event['data'] ?? null
    ];
}

/**
 * Format amount for display
 * @param float $amount Amount in major currency unit
 * @param string $currency Currency code
 * @return string Formatted amount
 */
function formatPaystackAmount($amount, $currency = 'KES') {
    return number_format($amount, 2) . ' ' . $currency;
}

/**
 * Convert Paystack amount (kobo/cents) to major currency unit
 * @param int $amount Amount in kobo/cents
 * @return float Amount in major unit
 */
function convertFromPaystackAmount($amount) {
    return $amount / 100;
}

/**
 * Get Paystack transaction details
 * @param int $transactionId Transaction ID
 * @return array Response
 */
function getPaystackTransaction($transactionId) {
    $url = PAYSTACK_API_URL . '/transaction/' . $transactionId;
    return makePaystackRequest($url, null, 'GET');
}

/**
 * List all refunds for a transaction
 * @param string $reference Transaction reference
 * @return array Response
 */
function listPaystackRefunds($reference) {
    $url = PAYSTACK_API_URL . '/refund?reference=' . $reference;
    return makePaystackRequest($url, null, 'GET');
}

