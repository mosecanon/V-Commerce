<?php
header('Content-Type: application/json');
if (php_sapi_name() !== 'cli') {
    $cronSecret = getenv('CRON_SECRET_KEY') ?: 'vcommerce_cron_sec_8f93';
    $authKey = $_GET['key'] ?? '';
    if (!hash_equals($cronSecret, $authKey)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Access denied: Invalid authorization key']);
        exit;
    }
}
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/sms.php';
require_once __DIR__ . '/../../inc/mailer.php';

global $pdo;

$processed = 0;
$emailCount = 0;
$smsCount = 0;
$errors = [];

try {
    // Find events whose reminder window is now open and hasn't been sent yet
    $stmt = $pdo->query("
        SELECT e.*, u.name as user_name, u.email as user_email, u.phone as user_phone, t.name as tenant_name
        FROM calendar_events e
        LEFT JOIN users u ON e.user_id = u.id
        LEFT JOIN tenants t ON e.tenant_id = t.id
        WHERE e.reminder_sent = 0
          AND e.reminder_channel IN ('email', 'sms', 'both')
          AND e.start_time <= DATE_ADD(NOW(), INTERVAL e.reminder_lead_minutes MINUTE)
          AND e.start_time >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
        ORDER BY e.start_time ASC
        LIMIT 50
    ");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($events as $ev) {
        $eventId = (int)$ev['id'];
        $tenantId = (int)$ev['tenant_id'];
        $channel = $ev['reminder_channel'];
        $title = $ev['title'];
        $startTime = date('D, d M Y \a\t h:i A', strtotime($ev['start_time']));
        $location = !empty($ev['location']) ? $ev['location'] : 'Online / Office';
        $desc = $ev['description'] ?: 'No additional notes provided.';

        // Collect recipient emails and phones
        $emails = [];
        $phones = [];

        if (!empty($ev['user_email']) && filter_var($ev['user_email'], FILTER_VALIDATE_EMAIL)) {
            $emails[] = $ev['user_email'];
        }
        if (!empty($ev['user_phone'])) {
            $phones[] = $ev['user_phone'];
        }

        // Parse attendees field (comma separated emails or phones)
        if (!empty($ev['attendees'])) {
            $rawAttendees = explode(',', $ev['attendees']);
            foreach ($rawAttendees as $att) {
                $att = trim($att);
                if (filter_var($att, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = $att;
                } else {
                    $cleanP = normalizePhoneNumber($att);
                    if (!empty($cleanP)) {
                        $phones[] = $cleanP;
                    }
                }
            }
        }

        $emails = array_unique($emails);
        $phones = array_unique($phones);

        // 1. Send Email Reminder
        if (($channel === 'email' || $channel === 'both') && !empty($emails)) {
            $subject = "Meeting Reminder: {$title} - {$startTime}";
            $html = "
            <div style='font-family: -apple-system, BlinkMacSystemFont, Roboto, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;'>
                <div style='background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); padding: 25px; text-align: center; color: #ffffff;'>
                    <span style='background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 20px; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; font-weight: bold;'>Upcoming Meeting Reminder</span>
                    <h2 style='margin: 12px 0 0; font-size: 22px; color: #ffffff;'>" . htmlspecialchars($title) . "</h2>
                </div>
                <div style='padding: 25px; color: #334155;'>
                    <p style='font-size: 15px; margin-top: 0;'>This is an automated reminder for your upcoming scheduled event on V-Commerce:</p>
                    <table style='width: 100%; border-collapse: collapse; margin: 15px 0; background: #f8fafc; border-radius: 8px;'>
                        <tr><td style='padding: 10px 14px; font-weight: bold; width: 120px;'>When:</td><td style='padding: 10px 14px; color: #1e1b4b; font-weight: 600;'>{$startTime}</td></tr>
                        <tr><td style='padding: 10px 14px; font-weight: bold;'>Location:</td><td style='padding: 10px 14px;'>" . htmlspecialchars($location) . "</td></tr>
                        <tr><td style='padding: 10px 14px; font-weight: bold;'>Details:</td><td style='padding: 10px 14px;'>" . nl2br(htmlspecialchars($desc)) . "</td></tr>
                    </table>
                    <p style='font-size: 13px; color: #64748b; margin-bottom: 0;'>Please ensure you are prepared on time.</p>
                </div>
                <div style='background: #f1f5f9; padding: 12px 25px; text-align: center; font-size: 12px; color: #94a3b8;'>
                    Powered by V-Commerce Workspace Calendar
                </div>
            </div>
            ";

            foreach ($emails as $toEmail) {
                $res = sendEmail($toEmail, $ev['user_name'] ?: 'Attendee', $subject, $html, '', [], $tenantId);
                if (!empty($res['success'])) {
                    $emailCount++;
                } else {
                    $errors[] = "Email to {$toEmail} failed: " . ($res['message'] ?? 'Unknown');
                }
            }
        }

        // 2. Send SMS Reminder
        if (($channel === 'sms' || $channel === 'both') && !empty($phones)) {
            $smsText = "Reminder: '{$title}' starts on {$startTime} at {$location}. (V-Commerce Calendar)";
            $smsRes = sendTenantSMS($tenantId, (int)$ev['user_id'], $phones, $smsText);
            if (!empty($smsRes['success'])) {
                $smsCount += ($smsRes['sent_count'] ?? 1);
            } else {
                $errors[] = "SMS for event #{$eventId} failed: " . ($smsRes['message'] ?? 'Unknown');
            }
        }

        // Mark as sent
        $upd = $pdo->prepare("UPDATE calendar_events SET reminder_sent = 1 WHERE id = ?");
        $upd->execute([$eventId]);
        $processed++;
    }

    echo json_encode([
        'success' => true,
        'processed_events' => $processed,
        'emails_sent' => $emailCount,
        'sms_sent' => $smsCount,
        'errors' => $errors
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
