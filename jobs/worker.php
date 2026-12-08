<?php
declare(strict_types=1);

/**
 * Background email worker — consumes the durable job_queue table.
 *
 * Usage:  php jobs/worker.php
 * Run under supervisor/systemd so it restarts on failure, e.g.:
 *   [program:vcommerce-mail]
 *   command=php /var/www/superpos/jobs/worker.php
 *   autorestart=true
 *
 * Claiming uses SELECT ... FOR UPDATE inside a transaction (atomic on
 * MariaDB 10.4). Run a single worker instance; a second one would just
 * block briefly on the row lock.
 */

require __DIR__ . '/../inc/dbconn.php';            // provides $pdo

$candidates = [
    dirname(__DIR__) . '/../vendor/autoload.php',  // project/../vendor (matches your login.php layout)
    dirname(__DIR__) . '/vendor/autoload.php',     // project/vendor
];
foreach ($candidates as $c) { if (is_file($c)) { require $c; break; } }

if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    fwrite(STDERR, "PHPMailer missing: composer require phpmailer/phpmailer\n"); exit(1);
}

use PHPMailer\PHPMailer\PHPMailer;

echo "[worker] polling job_queue for send_email jobs\n";

while (true) {
    /* ---- atomically claim the oldest due job ---- */
    $pdo->beginTransaction();
    $job = $pdo->query("SELECT * FROM job_queue
                        WHERE job_type = 'send_email' AND status = 'pending' AND delay_until <= NOW()
                        ORDER BY id ASC LIMIT 1 FOR UPDATE")->fetch(PDO::FETCH_ASSOC);
    if (!$job) {
        $pdo->rollBack();
        sleep(2);
        continue;
    }
    $pdo->prepare("UPDATE job_queue SET status = 'processing' WHERE id = ?")->execute([(int)$job['id']]);
    $pdo->commit();

    /* ---- send ---- */
    $data = json_decode((string)$job['payload'], true);
    try {
        if (!is_array($data) || empty($data['to'])) throw new RuntimeException('Malformed job payload');

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = getenv('SMTP_HOST') ?: 'crownbeauty.ke';
        $mail->SMTPAuth   = true;
        $mail->Username   = getenv('SMTP_USER') ?: 'mobitopk';
        $mail->Password   = getenv('SMTP_PASS') ?: '';      // set via env — never hardcode
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)(getenv('SMTP_PORT') ?: 587);

        $mail->setFrom(getenv('SMTP_FROM') ?: 'info@crownbeauty.ke', getenv('SMTP_FROM_NAME') ?: 'V-Commerce');
        $mail->addAddress($data['to']);
        $mail->isHTML(true);
        $mail->Subject = $data['subject'];
        $mail->Body    = $data['html'];
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $data['html']));

        $mail->send();
        $pdo->prepare("UPDATE job_queue SET status = 'completed', processed_at = NOW() WHERE id = ?")
            ->execute([(int)$job['id']]);
        echo '[worker] sent -> ' . $data['to'] . "\n";
    } catch (Throwable $e) {
        $attempts = (int)$job['attempts'] + 1;
        $err      = substr($e->getMessage(), 0, 500);
        if ($attempts < (int)$job['max_attempts']) {
            $backoff = (int)min(2 ** $attempts, 300);
            $pdo->prepare("UPDATE job_queue SET status = 'pending', attempts = ?, delay_until = DATE_ADD(NOW(), INTERVAL ? SECOND), error_message = ? WHERE id = ?")
                ->execute([$attempts, $backoff, $err, (int)$job['id']]);
            echo "[worker] retry #{$attempts} for {$data['to']} in {$backoff}s\n";
        } else {
            $pdo->prepare("UPDATE job_queue SET status = 'failed', attempts = ?, error_message = ? WHERE id = ?")
                ->execute([$attempts, $err, (int)$job['id']]);
            fwrite(STDERR, "[worker] GIVING UP on {$data['to']}: {$err}\n");
        }
    }
}