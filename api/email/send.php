<?php
/**
 * API: Send Email (Modern Dispatcher with CKEditor HTML, Signatures & Attachments)
 */
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/mailer.php';
require_once __DIR__ . '/../../inc/EntitlementService.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Check communication entitlement (introductory trial on Free, unlimited on Paid)
$commCheck = EntitlementService::canUseCommunication($tenant_id, true);
if (!$commCheck['allowed']) {
    EntitlementService::respondLimitReached($commCheck);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $toInput      = trim($_POST['to'] ?? '');
    $ccInput      = trim($_POST['cc'] ?? '');
    $bccInput     = trim($_POST['bcc'] ?? '');
    $subject      = trim($_POST['subject'] ?? '(No Subject)');
    $bodyHtml     = $_POST['body_html'] ?? '';
    $includeSig   = !empty($_POST['include_signature']);

    if (empty($toInput)) {
        throw new Exception('Please specify at least one recipient email address.');
    }

    // Parse recipient emails (robust Outlook/Gmail style: extracts pure emails from "Name <email@domain.com>", angle brackets, commas, semicolons)
    $parseEmails = function($str) {
        if (empty($str) || !is_string($str)) return [];
        if (preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $str, $matches)) {
            $clean = [];
            foreach ($matches[0] as $email) {
                $email = strtolower(trim($email));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $clean[] = $email;
                }
            }
            return array_values(array_unique($clean));
        }
        return [];
    };

    $toEmails  = $parseEmails($toInput);
    $ccEmails  = $parseEmails($ccInput);
    $bccEmails = $parseEmails($bccInput);

    if (empty($toEmails)) {
        throw new Exception('None of the provided recipient addresses are valid.');
    }

    $accountId = !empty($_POST['account_id']) ? (int)$_POST['account_id'] : null;

    // Load tenant mailer config (scoped to account if specified)
    $config = getMailerConfig($tenant_id, $user_id, $accountId);

    // Append signature if requested
    if ($includeSig && !empty($config['signature'])) {
        $bodyHtml .= "<br><br><div class='email-signature'>" . $config['signature'] . "</div>";
    }

    // Process file attachments if any
    $attachments = [];
    $attachmentsData = [];
    $uploadDir = __DIR__ . '/../../uploads/email_attachments/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    if (!empty($_FILES['attachments']['name'])) {
        $files = $_FILES['attachments'];
        $count = is_array($files['name']) ? count($files['name']) : 1;

        for ($i = 0; $i < $count; $i++) {
            $origName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
            $tmpPath  = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
            $error    = is_array($files['error']) ? $files['error'][$i] : $files['error'];
            $size     = is_array($files['size']) ? $files['size'][$i] : $files['size'];

            if ($error === UPLOAD_ERR_OK && is_uploaded_file($tmpPath)) {
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
                $destPath = $uploadDir . $safeName;

                if (move_uploaded_file($tmpPath, $destPath)) {
                    $attachments[] = [
                        'path' => $destPath,
                        'name' => $origName,
                        'size' => $size
                    ];
                    $attachmentsData[] = [
                        'name' => $origName,
                        'file' => 'uploads/email_attachments/' . $safeName,
                        'size' => $size
                    ];
                }
            }
        }
    }

    $primaryTo = $toEmails[0];
    $additionalTo = array_slice($toEmails, 1);
    $allCc = array_merge($additionalTo, $ccEmails);

    // Send email via PHPMailer with chosen account
    $sendResult = sendEmail(
        $primaryTo,
        $primaryTo,
        $subject,
        $bodyHtml,
        '',
        $attachments,
        $tenant_id,
        $user_id,
        $allCc,
        $bccEmails,
        null,
        $accountId
    );

    // Compute snippet for list view
    $snippet = substr(trim(strip_tags(str_replace(['<br>', '<p>'], ' ', $bodyHtml))), 0, 150);

    // Save copy in `email_messages` under folder 'sent' with account_id
    $insStmt = $pdo->prepare("
        INSERT INTO email_messages (
            tenant_id, user_id, account_id, folder, from_name, from_email,
            to_emails, cc_emails, bcc_emails, subject, snippet,
            body_html, has_attachments, attachments_data,
            is_read, date_sent, date_received, created_at
        ) VALUES (
            ?, ?, ?, 'sent', ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?,
            1, NOW(), NOW(), NOW()
        )
    ");
    $insStmt->execute([
        $tenant_id,
        $user_id,
        $accountId ?: ($config['account_id'] ?? null),
        $config['from_name'] ?: ($config['from_email'] ?: 'Me'),
        $config['from_email'] ?: 'me@example.com',
        implode(', ', $toEmails),
        implode(', ', $ccEmails),
        implode(', ', $bccEmails),
        $subject,
        $snippet,
        $bodyHtml,
        !empty($attachmentsData) ? 1 : 0,
        !empty($attachmentsData) ? json_encode($attachmentsData) : null
    ]);
    $messageId = $pdo->lastInsertId();

    echo json_encode([
        'success'    => true,
        'message'    => 'Email dispatched successfully!',
        'message_id' => $messageId,
        'recipients' => count($toEmails)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}
