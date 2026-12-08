<?php
/**
 * AJAX Endpoint: Send Document (Invoice, Receipt, Quote) with PDF Attachment via Email
 * Strictly attaches the real generated PDF file and avoids sending web download links.
 */

require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/mailer.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if ($tenant_id <= 0 || $user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$type      = trim($_POST['type'] ?? 'invoice');
$ref       = trim($_POST['id'] ?? ($_POST['uuid'] ?? ''));
$recipient = trim($_POST['recipient'] ?? '');
$subject   = trim($_POST['subject'] ?? '');
$customMsg = trim($_POST['message'] ?? '');

if (empty($ref)) {
    echo json_encode(['success' => false, 'message' => 'Missing document identifier.']);
    exit;
}

if (empty($recipient) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid recipient email address.']);
    exit;
}

// Generate PDF binary
$returnPdfBinary = true;
$_GET['uuid'] = $ref;
$_GET['id']   = $ref;
$_GET['type'] = $type;

$pdfResult = null;

try {
    if ($type === 'receipt') {
        $pdfResult = require __DIR__ . '/../download_receipt_pdf.php';
    } elseif ($type === 'quote' || $type === 'quotation') {
        $pdfResult = require __DIR__ . '/../templates/quotation_pdf.php';
    } else {
        $pdfResult = require __DIR__ . '/../templates/invoice_pdf.php';
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to generate PDF: ' . $e->getMessage()]);
    exit;
}

if (!is_array($pdfResult) || empty($pdfResult['binary'])) {
    echo json_encode(['success' => false, 'message' => 'Unable to generate document PDF.']);
    exit;
}

$binary   = $pdfResult['binary'];
$filename = $pdfResult['filename'] ?? (ucfirst($type) . '_' . date('Ymd_His') . '.pdf');

// Fetch company details for branding
$compStmt = $pdo->prepare("SELECT company_name, email, phone FROM company_profile WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
$compStmt->execute([$tenant_id]);
$comp = $compStmt->fetch(PDO::FETCH_ASSOC);
$companyName = !empty($comp['company_name']) ? $comp['company_name'] : 'V-Commerce';

if (empty($subject)) {
    $subject = "Official " . ucfirst($type) . " from {$companyName}";
}

// Save PDF binary to temp file for PHPMailer attachment
$tempDir = sys_get_temp_dir();
$tempPath = $tempDir . DIRECTORY_SEPARATOR . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $filename);
file_put_contents($tempPath, $binary);

// Build clean HTML email body without web download links
$formattedMsg = nl2br(htmlspecialchars($customMsg));

$htmlBody = <<<HTML
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 20px; }
    .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    .email-header { background: #0f172a; padding: 24px 30px; color: #ffffff; }
    .email-header h2 { margin: 0; font-size: 20px; color: #ffffff; }
    .email-body { padding: 30px; font-size: 14.5px; line-height: 1.6; }
    .attachment-card { margin-top: 24px; padding: 14px 18px; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; color: #166534; display: flex; align-items: center; }
    .attachment-name { font-weight: 700; font-size: 14px; margin-bottom: 2px; }
    .attachment-desc { font-size: 12px; color: #15803d; }
    .email-footer { background: #f1f5f9; padding: 16px 30px; font-size: 12px; color: #64748b; text-align: center; border-top: 1px solid #e2e8f0; }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <h2>{$companyName}</h2>
    </div>
    <div class="email-body">
      {$formattedMsg}

      <div class="attachment-card">
        <div>
          <div class="attachment-name">&#128206; Attached: {$filename}</div>
          <div class="attachment-desc">Your official document is attached directly to this email as a PDF.</div>
        </div>
      </div>
    </div>
    <div class="email-footer">
      This is an official communication from {$companyName}. All rights reserved.
    </div>
  </div>
</body>
</html>
HTML;

$plainBody = strip_tags($customMsg) . "\n\n[Attached: {$filename}]\n\nOfficial document from {$companyName}";

// Send Email with attachment
$mailRes = sendEmail(
    $recipient,
    $recipient,
    $subject,
    $htmlBody,
    $plainBody,
    [['path' => $tempPath, 'name' => $filename]],
    $tenant_id,
    $user_id
);

// Delete temporary PDF file
if (file_exists($tempPath)) {
    @unlink($tempPath);
}

if (!empty($mailRes['success'])) {
    echo json_encode([
        'success' => true,
        'message' => "Official PDF ({$filename}) sent successfully to {$recipient}!"
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $mailRes['message'] ?? 'Could not send email. Please check your SMTP settings.'
    ]);
}
exit;
