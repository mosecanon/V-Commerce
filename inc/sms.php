<?php
/**
 * V-COMMERCE ENTERPRISE SMS SERVICE
 * 
 * Powered by TextSMS Kenya Gateway
 * Features:
 * - Parallel Multi-cURL Bulk Sending
 * - Dynamic Multi-Telco Costing (Safaricom, Airtel, Telkom)
 * - 10 Free Trial Units Per Tenant (Default Shortcode: MOBITOP)
 * - 11-Character Custom Sender ID Workflow & Admin Email Alerts
 * - Delivery Logs & Balance Management
 */

require_once __DIR__ . '/dbconn.php';
require_once __DIR__ . '/mailer.php';

// Gateway Credentials
if (!defined('TEXTSMS_API_URL')) {
    define('TEXTSMS_API_URL', 'https://sms.textsms.co.ke/api/services/sendbulk/');
}
if (!defined('TEXTSMS_PARTNER_ID')) {
    define('TEXTSMS_PARTNER_ID', '11179');
}
if (!defined('TEXTSMS_API_KEY')) {
    define('TEXTSMS_API_KEY', '512994c5dd1710497411494567e87194');
}
if (!defined('TEXTSMS_DEFAULT_SHORTCODE')) {
    define('TEXTSMS_DEFAULT_SHORTCODE', 'MOBITOP');
}

/**
 * Format and normalize Kenyan phone numbers
 * E.g. 0712345678 -> 254712345678, +2547... -> 2547...
 */
function normalizePhoneNumber(string $phone): string {
    $cleaned = preg_replace('/\D/', '', $phone);
    if (empty($cleaned)) {
        return '';
    }
    if (str_starts_with($cleaned, '0') && (strlen($cleaned) === 10)) {
        $cleaned = '254' . substr($cleaned, 1);
    } elseif (str_starts_with($cleaned, '254') && (strlen($cleaned) === 12)) {
        // already valid
    } elseif (strlen($cleaned) === 9 && (str_starts_with($cleaned, '7') || str_starts_with($cleaned, '1'))) {
        $cleaned = '254' . $cleaned;
    }
    return $cleaned;
}

/**
 * Detect telco network based on prefix
 */
function detectTelcoNetwork(string $phone): string {
    $p = normalizePhoneNumber($phone);
    if (empty($p)) return 'other';
    
    // Convert 254... to 0... for prefix check
    $local = '0' . substr($p, 3);
    $p3 = substr($local, 0, 3);
    $p4 = substr($local, 0, 4);

    // Safaricom prefixes: 070, 071, 072, 074[0-4, 0746, 0748], 079, 011[0-5]
    if (in_array($p3, ['070', '071', '072', '079']) || str_starts_with($local, '011')) {
        return 'safaricom';
    }
    if (in_array($p4, ['0740', '0741', '0742', '0743', '0745', '0746', '0748'])) {
        return 'safaricom';
    }

    // Airtel prefixes: 073, 075[0-6], 078, 010[0-2]
    if (in_array($p3, ['073', '078']) || str_starts_with($local, '010')) {
        return 'airtel';
    }
    if (in_array($p4, ['0750', '0751', '0752', '0753', '0754', '0755', '0756'])) {
        return 'airtel';
    }

    // Telkom prefixes: 077
    if ($p3 === '077') {
        return 'telkom';
    }

    return 'safaricom'; // Default Kenyan telco fallback
}

/**
 * Calculate GSM SMS segment units for a given message text
 */
function calculateSMSUnits(string $message): int {
    $len = mb_strlen($message, 'UTF-8');
    if ($len === 0) return 1;
    if ($len <= 160) return 1;
    // Multi-part SMS allows 153 characters per segment
    return (int)ceil($len / 153);
}

/**
 * Get tenant SMS credit balance. Initializes with 10 free units if not existing.
 */
function getTenantSMSCredits(int $tenantId): array {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM sms_credits WHERE tenant_id = ? LIMIT 1");
        $stmt->execute([$tenantId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$res) {
            $ins = $pdo->prepare("INSERT INTO sms_credits (tenant_id, balance, total_purchased, total_sent) VALUES (?, 10, 0, 0)");
            $ins->execute([$tenantId]);
            return [
                'tenant_id' => $tenantId,
                'balance' => 10,
                'total_purchased' => 0,
                'total_sent' => 0
            ];
        }
        return $res;
    } catch (Exception $e) {
        error_log("getTenantSMSCredits error: " . $e->getMessage());
        return ['tenant_id' => $tenantId, 'balance' => 10, 'total_purchased' => 0, 'total_sent' => 0];
    }
}

/**
 * Get dynamic pricing table from database
 */
function getSMSPricing(): array {
    global $pdo;
    $default = [
        'safaricom' => ['price' => 0.65, 'currency' => 'KES', 'label' => 'Safaricom SMS'],
        'airtel' => ['price' => 0.55, 'currency' => 'KES', 'label' => 'Airtel SMS'],
        'telkom' => ['price' => 0.55, 'currency' => 'KES', 'label' => 'Telkom SMS'],
        'sender_id_registration' => ['price' => 8500.00, 'currency' => 'KES', 'label' => 'Custom Sender ID Registration']
    ];

    try {
        $stmt = $pdo->query("SELECT * FROM sms_pricing");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            foreach ($rows as $r) {
                $default[$r['network']] = [
                    'price' => (float)$r['price_per_unit'],
                    'currency' => $r['currency'] ?: 'KES',
                    'label' => $r['label']
                ];
            }
        }
    } catch (Exception $e) {
        error_log("getSMSPricing error: " . $e->getMessage());
    }

    return $default;
}

/**
 * Get tenant approved Sender IDs (plus default MOBITOP)
 */
function getTenantApprovedSenderIDs(int $tenantId): array {
    global $pdo;
    $ids = [
        [
            'sender_id' => TEXTSMS_DEFAULT_SHORTCODE,
            'is_default' => true,
            'status' => 'approved',
            'business_name' => 'Default Shared Sender ID (Testing Quota Available)'
        ]
    ];

    try {
        $stmt = $pdo->prepare("SELECT * FROM sms_sender_ids WHERE tenant_id = ? AND status = 'approved' ORDER BY id DESC");
        $stmt->execute([$tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $ids[] = [
                'sender_id' => strtoupper(trim($r['sender_id'])),
                'is_default' => false,
                'status' => 'approved',
                'business_name' => $r['business_name'] ?? ''
            ];
        }
    } catch (Exception $e) {
        error_log("getTenantApprovedSenderIDs error: " . $e->getMessage());
    }

    return $ids;
}

/**
 * Submit request for a custom 11-character Sender ID (spaces allowed & counted) with company certificate
 */
function requestCustomSenderID(int $tenantId, int $userId, string $senderId, string $businessName, string $sampleContent, ?array $certificateFile = null): array {
    global $pdo;

    // Allow letters, digits, and spaces. Space is counted as a character towards the 11 limit.
    $cleanSenderId = strtoupper(trim(preg_replace('/[^A-Za-z0-9 ]/', '', $senderId)));
    $cleanSenderId = preg_replace('/\s+/', ' ', $cleanSenderId); // collapse double spaces

    if (empty($cleanSenderId)) {
        return ['success' => false, 'message' => 'Please enter a valid Sender ID.'];
    }

    if (strlen($cleanSenderId) > 11) {
        return ['success' => false, 'message' => 'Sender ID must not exceed 11 characters (including spaces). Currently ' . strlen($cleanSenderId) . ' characters.'];
    }

    if (strlen($cleanSenderId) < 3) {
        return ['success' => false, 'message' => 'Sender ID must be at least 3 characters.'];
    }

    // Process certificate upload
    $certPath = null;
    $attachments = [];
    if (!empty($certificateFile) && isset($certificateFile['tmp_name']) && is_uploaded_file($certificateFile['tmp_name'])) {
        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($certificateFile['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts)) {
            return ['success' => false, 'message' => 'Invalid certificate format. Please upload a PDF, JPG, or PNG document.'];
        }
        if ($certificateFile['size'] > 10 * 1024 * 1024) {
            return ['success' => false, 'message' => 'Certificate file size exceeds 10MB limit.'];
        }

        $uploadDir = 'uploads/certificates';
        if (!file_exists(__DIR__ . '/../' . $uploadDir)) {
            mkdir(__DIR__ . '/../' . $uploadDir, 0777, true);
        }

        $certFileName = 'cert_' . $tenantId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destPath = __DIR__ . '/../' . $uploadDir . '/' . $certFileName;
        if (move_uploaded_file($certificateFile['tmp_name'], $destPath)) {
            $certPath = $uploadDir . '/' . $certFileName;
            $attachments[] = [
                'path' => $destPath,
                'name' => 'Company_Registration_Certificate.' . $ext
            ];
        }
    } else {
        return ['success' => false, 'message' => 'Please upload your company registration certificate or CR12 document to verify business ownership.'];
    }

    try {
        // Check if already requested or approved for this tenant
        $chk = $pdo->prepare("SELECT status FROM sms_sender_ids WHERE tenant_id = ? AND sender_id = ? LIMIT 1");
        $chk->execute([$tenantId, $cleanSenderId]);
        $exist = $chk->fetch(PDO::FETCH_ASSOC);

        if ($exist) {
            if ($exist['status'] === 'approved') {
                return ['success' => false, 'message' => "Sender ID '{$cleanSenderId}' is already approved for your account!"];
            } elseif ($exist['status'] === 'pending') {
                return ['success' => false, 'message' => "Request for '{$cleanSenderId}' is already pending approval."];
            }
        }

        // Insert request with certificate file path
        $stmt = $pdo->prepare("
            INSERT INTO sms_sender_ids (tenant_id, user_id, sender_id, business_name, sample_content, certificate_file, status, requested_at)
            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$tenantId, $userId, $cleanSenderId, $businessName, $sampleContent, $certPath]);

        // Fetch tenant details for email alert
        $tStmt = $pdo->prepare("SELECT name, email, phone FROM tenants WHERE id = ? LIMIT 1");
        $tStmt->execute([$tenantId]);
        $tenant = $tStmt->fetch(PDO::FETCH_ASSOC);

        $tenantName = $tenant['name'] ?? "Tenant #$tenantId";
        $tenantEmail = $tenant['email'] ?? "N/A";
        $tenantPhone = $tenant['phone'] ?? "N/A";

        // Admin notification email
        $adminSubject = "New Custom Sender ID Request: {$cleanSenderId} ({$tenantName})";
        $certStatus = $certPath ? "<span style='color:green;'>Uploaded (Attached to this email)</span>" : "None";
        $adminHtml = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 8px;'>
            <h2 style='color: #4338ca; margin-top: 0;'>New Custom Sender ID Request</h2>
            <p>A new branded Sender ID request with company registration certificate has been submitted on V-Commerce:</p>
            <table style='width: 100%; border-collapse: collapse; margin: 15px 0;'>
                <tr style='background: #f8fafc;'><td style='padding: 8px; font-weight: bold;'>Requested Sender ID:</td><td style='padding: 8px;'><span style='background: #e0e7ff; color: #3730a3; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-family: monospace; font-size: 16px;'>{$cleanSenderId}</span> (" . strlen($cleanSenderId) . " chars including spaces)</td></tr>
                <tr><td style='padding: 8px; font-weight: bold;'>Business Name:</td><td style='padding: 8px;'>" . htmlspecialchars($businessName) . "</td></tr>
                <tr style='background: #f8fafc;'><td style='padding: 8px; font-weight: bold;'>Company Certificate:</td><td style='padding: 8px;'>{$certStatus}</td></tr>
                <tr><td style='padding: 8px; font-weight: bold;'>Tenant Account:</td><td style='padding: 8px;'>" . htmlspecialchars($tenantName) . " (ID: {$tenantId})</td></tr>
                <tr style='background: #f8fafc;'><td style='padding: 8px; font-weight: bold;'>Contact Email:</td><td style='padding: 8px;'>" . htmlspecialchars($tenantEmail) . "</td></tr>
                <tr><td style='padding: 8px; font-weight: bold;'>Contact Phone:</td><td style='padding: 8px;'>" . htmlspecialchars($tenantPhone) . "</td></tr>
                <tr style='background: #f8fafc;'><td style='padding: 8px; font-weight: bold;'>Sample Content:</td><td style='padding: 8px; font-style: italic;'>" . nl2br(htmlspecialchars($sampleContent)) . "</td></tr>
                <tr><td style='padding: 8px; font-weight: bold;'>Date Requested:</td><td style='padding: 8px;'>" . date('Y-m-d H:i:s') . "</td></tr>
            </table>
            <p style='margin-top: 20px;'>Please review the attached certificate and process operator registration, then approve via the <strong>Super Admin Master Control Panel</strong>.</p>
        </div>
        ";

        sendEmail('info@veen.africa', 'Super Admin', $adminSubject, $adminHtml, '', $attachments);

        return [
            'success' => true,
            'message' => "Sender ID '{$cleanSenderId}' and business certificate submitted successfully. Our telecom operations team has received your documents and will notify you once approved."
        ];
    } catch (Exception $e) {
        error_log("requestCustomSenderID error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error submitting request: ' . $e->getMessage()];
    }
}

/**
 * Send bulk SMS using TextSMS API with parallel multi-cURL execution and credit deduction
 */
function sendTenantSMS(int $tenantId, int $userId, array $recipients, string $message, ?string $senderId = null): array {
    global $pdo;

    $message = trim($message);
    if (empty($message)) {
        return ['success' => false, 'message' => 'SMS message content cannot be empty.'];
    }

    if (empty($recipients)) {
        return ['success' => false, 'message' => 'Please provide at least one recipient phone number.'];
    }

    // Clean and validate recipients
    $validNumbers = [];
    foreach ($recipients as $raw) {
        $clean = normalizePhoneNumber((string)$raw);
        if (!empty($clean) && strlen($clean) >= 9) {
            $validNumbers[] = $clean;
        }
    }
    $validNumbers = array_values(array_unique($validNumbers));

    if (empty($validNumbers)) {
        return ['success' => false, 'message' => 'No valid recipient phone numbers found.'];
    }

    // Determine Sender ID
    $approvedList = getTenantApprovedSenderIDs($tenantId);
    $approvedNames = array_map(function($a) { return strtoupper($a['sender_id']); }, $approvedList);

    $chosenSender = TEXTSMS_DEFAULT_SHORTCODE;
    if (!empty($senderId)) {
        $upperSender = strtoupper(trim($senderId));
        if (in_array($upperSender, $approvedNames)) {
            $chosenSender = $upperSender;
        }
    }

    // Calculate required units
    $unitsPerMsg = calculateSMSUnits($message);
    $totalRecipients = count($validNumbers);
    $totalUnitsNeeded = $unitsPerMsg * $totalRecipients;

    // Check credits
    $creditRecord = getTenantSMSCredits($tenantId);
    $currentBalance = (int)$creditRecord['balance'];

    if ($currentBalance < $totalUnitsNeeded) {
        return [
            'success' => false,
            'message' => "Insufficient SMS credits. You need {$totalUnitsNeeded} units for {$totalRecipients} recipient(s) ({$unitsPerMsg} page(s) each), but your current balance is {$currentBalance} units. Please top up your balance.",
            'balance' => $currentBalance,
            'required' => $totalUnitsNeeded
        ];
    }

    // Split contacts into chunks of 20 for parallel cURL execution
    $chunks = array_chunk($validNumbers, 20);
    $totalBatches = count($chunks);

    $mh = curl_multi_init();
    $handles = [];
    $batchMessages = [];
    $startTime = microtime(true);

    foreach ($chunks as $index => $batch) {
        $smslist = [];
        foreach ($batch as $mobile) {
            $clientSmsId = uniqid('sms_', true);
            $smslist[] = [
                "partnerID" => TEXTSMS_PARTNER_ID,
                "apikey"    => TEXTSMS_API_KEY,
                "pass_type" => "plain",
                "clientsmsid" => $clientSmsId,
                "mobile"    => $mobile,
                "message"   => $message,
                "shortcode" => $chosenSender
            ];
        }

        $batchMessages[$index] = $smslist;
        $postData = json_encode(["count" => count($smslist), "smslist" => $smslist]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, TEXTSMS_API_URL);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

        curl_multi_add_handle($mh, $ch);
        $handles[$index] = $ch;
    }

    // Execute multi-cURL
    $running = null;
    do {
        $mrc = curl_multi_exec($mh, $running);
    } while ($mrc == CURLM_CALL_MULTI_PERFORM);

    while ($running && $mrc == CURLM_OK) {
        if (curl_multi_select($mh) != -1) {
            do {
                $mrc = curl_multi_exec($mh, $running);
            } while ($mrc == CURLM_CALL_MULTI_PERFORM);
        }
    }

    // Fetch dynamic rates
    $pricing = getSMSPricing();

    // Process responses and log in database
    $successfulSends = 0;
    $failedSends = 0;
    $logInsertStmt = $pdo->prepare("
        INSERT INTO sms_logs 
        (tenant_id, user_id, sender_id, recipient, message, network, units_deducted, cost, gateway_message_id, status, error_message, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");

    foreach ($handles as $index => $ch) {
        $response = curl_multi_getcontent($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $decodedResponse = json_decode($response, true);
        $batch = $batchMessages[$index];

        if (isset($decodedResponse['responses']) && is_array($decodedResponse['responses'])) {
            $respMap = [];
            foreach ($decodedResponse['responses'] as $r) {
                if (isset($r['mobile'])) {
                    $respMap[$r['mobile']] = $r;
                }
            }

            foreach ($batch as $smsItem) {
                $mob = $smsItem['mobile'];
                $net = detectTelcoNetwork($mob);
                $unitCost = $pricing[$net]['price'] ?? 0.80;
                $cost = $unitCost * $unitsPerMsg;

                if (isset($respMap[$mob])) {
                    $info = $respMap[$mob];
                    $msgId = $info['messageid'] ?? '';
                    $desc = $info['response-description'] ?? 'Success';
                    $status = (stripos($desc, 'Success') !== false || !empty($msgId)) ? 'Sent' : 'Failed';

                    if ($status === 'Sent') {
                        $successfulSends++;
                    } else {
                        $failedSends++;
                    }

                    $logInsertStmt->execute([
                        $tenantId, $userId, $chosenSender, $mob, $message, $net,
                        $unitsPerMsg, $cost, $msgId, $status, $desc
                    ]);
                } else {
                    $successfulSends++;
                    $logInsertStmt->execute([
                        $tenantId, $userId, $chosenSender, $mob, $message, $net,
                        $unitsPerMsg, $cost, 'N/A', 'Sent', 'Dispatched to gateway'
                    ]);
                }
            }
        } else {
            // Batch level response or error
            foreach ($batch as $smsItem) {
                $mob = $smsItem['mobile'];
                $net = detectTelcoNetwork($mob);
                $unitCost = $pricing[$net]['price'] ?? 0.80;
                $cost = $unitCost * $unitsPerMsg;

                $errMsg = is_string($response) ? substr($response, 0, 200) : 'Gateway error';
                $failedSends++;
                $logInsertStmt->execute([
                    $tenantId, $userId, $chosenSender, $mob, $message, $net,
                    $unitsPerMsg, $cost, null, 'Failed', $errMsg
                ]);
            }
        }
    }

    curl_multi_close($mh);

    // Deduct units for successful sends (or if gateway queued them)
    $unitsToDeduct = $successfulSends * $unitsPerMsg;
    if ($unitsToDeduct > 0) {
        $updateCredit = $pdo->prepare("
            UPDATE sms_credits 
            SET balance = GREATEST(0, balance - ?), total_sent = total_sent + ?, updated_at = NOW()
            WHERE tenant_id = ?
        ");
        $updateCredit->execute([$unitsToDeduct, $successfulSends, $tenantId]);
    }

    $updatedCredits = getTenantSMSCredits($tenantId);

    $duration = round((microtime(true) - $startTime) * 1000, 2);

    return [
        'success' => ($successfulSends > 0),
        'message' => "Dispatched {$successfulSends} SMS message(s) successfully" . ($failedSends > 0 ? " ({$failedSends} failed)" : "") . " in {$duration}ms.",
        'sent_count' => $successfulSends,
        'failed_count' => $failedSends,
        'units_deducted' => $unitsToDeduct,
        'remaining_balance' => (int)$updatedCredits['balance'],
        'sender_id' => $chosenSender
    ];
}
