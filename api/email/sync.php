<?php
/**
 * API: Email Sync (IMAP / POP3 Fetching & Universal MIME Ingestion)
 * Supports both native PHP ext-imap AND pure-PHP stream sockets fallback
 * (Never requires extension=imap to be enabled in php.ini)
 */
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/mailer.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

// Ensure execution has enough time for larger syncs
@set_time_limit(180);

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Close session immediately so other concurrent user requests and navigation are NEVER blocked
session_write_close();
@ignore_user_abort(true);

// Helper: Decode MIME encoded-word strings (RFC 2047)
function decodeMimeHeaderStr($str) {
    if (empty($str)) return '';
    $decoded = @iconv_mime_decode($str, 0, 'UTF-8');
    if ($decoded === false || empty($decoded)) {
        $decoded = @mb_decode_mimeheader($str);
    }
    return $decoded ?: $str;
}

// Helper: Parse raw email header block into associative array
function parseRawHeaders($headerText) {
    $lines = preg_split("/\r\n|\n|\r/", $headerText);
    $headers = [];
    $lastKey = '';

    foreach ($lines as $line) {
        if (preg_match('/^\s+(.*)$/', $line, $m) && $lastKey !== '') {
            $headers[$lastKey] .= ' ' . trim($m[1]);
        } elseif (preg_match('/^([a-zA-Z0-9\-]+):\s*(.*)$/', $line, $m)) {
            $key = strtolower($m[1]);
            $headers[$key] = trim($m[2]);
            $lastKey = $key;
        }
    }
    return $headers;
}

// Helper: Recursively parse raw MIME body string into HTML, plain text, and attachments
function parseRawMimeBody($bodyText, $contentType, $transferEncoding, &$result, $uploadDir) {
    if (preg_match('/boundary="?([^";\s]+)"?/i', $contentType, $bm)) {
        $boundary = $bm[1];
        $delimiter = '--' . $boundary;
        $parts = explode($delimiter, $bodyText);

        foreach ($parts as $p) {
            $p = trim($p);
            if (empty($p) || $p === '--') continue;

            $split = preg_split("/\r?\n\r?\n/", $p, 2);
            $subHeadersText = $split[0] ?? '';
            $subBody = $split[1] ?? '';

            $subHeaders = parseRawHeaders($subHeadersText);
            $subContentType = $subHeaders['content-type'] ?? 'text/plain';
            $subEncoding = strtolower($subHeaders['content-transfer-encoding'] ?? '');
            $subDisp = $subHeaders['content-disposition'] ?? '';

            // Check if attachment
            $filename = '';
            if (preg_match('/filename\*?="?(?:UTF-8\'\')?([^";\r\n]+)"?/i', $subDisp . ' ' . $subContentType, $fm)) {
                $filename = decodeMimeHeaderStr(trim($fm[1]));
            } elseif (preg_match('/name="?([^";\r\n]+)"?/i', $subContentType, $fm)) {
                $filename = decodeMimeHeaderStr(trim($fm[1]));
            }

            if (!empty($filename) || (strpos(strtolower($subDisp), 'attachment') !== false)) {
                if (empty($filename)) $filename = 'attachment_' . uniqid() . '.bin';

                $decodedData = $subBody;
                if ($subEncoding === 'base64') {
                    $decodedData = base64_decode($subBody);
                } elseif ($subEncoding === 'quoted-printable') {
                    $decodedData = quoted_printable_decode($subBody);
                }

                $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
                $uniqueName = time() . '_' . uniqid() . '_' . $safeName;
                $savedPath = '';
                if ($uploadDir && is_dir($uploadDir)) {
                    file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $uniqueName, $decodedData);
                    $savedPath = 'uploads/email_attachments/' . $uniqueName;
                }

                $mimeOnly = explode(';', $subContentType)[0];
                $result['attachments'][] = [
                    'name' => $filename,
                    'file' => $savedPath,
                    'size' => strlen($decodedData),
                    'type' => trim($mimeOnly)
                ];
                continue;
            }

            if (stripos($subContentType, 'multipart/') !== false) {
                parseRawMimeBody($subBody, $subContentType, $subEncoding, $result, $uploadDir);
            } else {
                $decoded = $subBody;
                if ($subEncoding === 'base64') {
                    $decoded = base64_decode($subBody);
                } elseif ($subEncoding === 'quoted-printable') {
                    $decoded = quoted_printable_decode($subBody);
                }

                if (preg_match('/charset="?([^";\s]+)"?/i', $subContentType, $cm)) {
                    $charset = strtoupper($cm[1]);
                    if ($charset !== 'UTF-8' && $charset !== 'US-ASCII') {
                        $converted = @mb_convert_encoding($decoded, 'UTF-8', $charset);
                        if (!empty($converted)) $decoded = $converted;
                    }
                }

                if (stripos($subContentType, 'text/html') !== false) {
                    $result['html'] .= $decoded;
                } else {
                    $result['text'] .= $decoded;
                }
            }
        }
    } else {
        // Non-multipart body
        $decoded = $bodyText;
        if ($transferEncoding === 'base64') {
            $decoded = base64_decode($bodyText);
        } elseif ($transferEncoding === 'quoted-printable') {
            $decoded = quoted_printable_decode($bodyText);
        }

        if (preg_match('/charset="?([^";\s]+)"?/i', $contentType, $cm)) {
            $charset = strtoupper($cm[1]);
            if ($charset !== 'UTF-8' && $charset !== 'US-ASCII') {
                $converted = @mb_convert_encoding($decoded, 'UTF-8', $charset);
                if (!empty($converted)) $decoded = $converted;
            }
        }

        if (stripos($contentType, 'text/html') !== false) {
            $result['html'] .= $decoded;
        } else {
            $result['text'] .= $decoded;
        }
    }
}

// Universal Pure-PHP Socket Synchronizer (Works without ext-imap)
function syncViaPureSockets($account, $tenant_id, $user_id, &$existingMessageIds, $attachDir, $syncAll = false) {
    global $pdo;

    $host = trim($account['incoming_host']);
    $port = (int)$account['incoming_port'];
    $enc  = strtolower($account['incoming_encryption']);
    $user = trim($account['incoming_username'] ?: $account['email_address']);
    $pass = $account['incoming_password'];
    $type = strtolower($account['incoming_type'] ?? 'imap');

    $protocolPrefix = ($enc === 'ssl') ? 'ssl://' : (($enc === 'tls') ? 'tls://' : 'tcp://');
    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
            'allow_self_signed'=> true
        ]
    ]);

    $socket = @stream_socket_client($protocolPrefix . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$socket) {
        throw new Exception("Mailbox server connection failed: {$errstr} ({$errno}). Check host and port.");
    }

    stream_set_timeout($socket, 20);
    $greeting = fgets($socket, 1024);

    $syncedCount = 0;

    if ($type === 'pop3') {
        // POP3 Socket Protocol
        fwrite($socket, "USER {$user}\r\n");
        $uResp = fgets($socket, 1024);
        fwrite($socket, "PASS {$pass}\r\n");
        $pResp = fgets($socket, 1024);
        if (strpos($pResp, '+OK') !== 0) {
            fwrite($socket, "QUIT\r\n");
            fclose($socket);
            throw new Exception("POP3 authentication failed: " . trim($pResp));
        }

        fwrite($socket, "STAT\r\n");
        $stat = fgets($socket, 1024);
        $totalMsgs = 0;
        if (preg_match('/\+OK\s+(\d+)/i', $stat, $sm)) {
            $totalMsgs = (int)$sm[1];
        }

        $limit = $syncAll ? $totalMsgs : min($totalMsgs, 50);
        for ($msgNum = $totalMsgs; $msgNum >= max(1, $totalMsgs - $limit + 1); $msgNum--) {
            fwrite($socket, "RETR {$msgNum}\r\n");
            $retrHeader = fgets($socket, 1024);
            if (strpos($retrHeader, '+OK') !== 0) continue;

            $raw = '';
            while ($line = fgets($socket, 4096)) {
                if ($line === ".\r\n" || $line === ".\n") break;
                $raw .= $line;
            }

            $parts = preg_split("/\r?\n\r?\n/", $raw, 2);
            $headers = parseRawHeaders($parts[0] ?? '');
            $body = $parts[1] ?? '';

            $msgId = !empty($headers['message-id']) ? trim($headers['message-id']) : "pop_{$account['id']}_{$msgNum}_" . strtotime($headers['date'] ?? 'now');
            if (isset($existingMessageIds[$msgId])) continue;

            $subject = decodeMimeHeaderStr($headers['subject'] ?? '(No Subject)');
            $fromRaw = $headers['from'] ?? 'Unknown';
            $fromName = 'Unknown';
            $fromEmail = 'unknown@domain.com';

            if (preg_match('/^(.*?)(?:<([^>]+)>)?$/', $fromRaw, $fm)) {
                $fromName = trim($fm[1], ' "\'');
                $fromEmail = !empty($fm[2]) ? trim($fm[2]) : (filter_var($fromName, FILTER_VALIDATE_EMAIL) ? $fromName : 'unknown@domain.com');
                if (empty($fromName)) $fromName = $fromEmail;
                $fromName = decodeMimeHeaderStr($fromName);
            }

            $dateReceived = !empty($headers['date']) ? date('Y-m-d H:i:s', strtotime($headers['date'])) : date('Y-m-d H:i:s');

            $res = ['html' => '', 'text' => '', 'attachments' => []];
            parseRawMimeBody($body, $headers['content-type'] ?? 'text/plain', strtolower($headers['content-transfer-encoding'] ?? ''), $res, $attachDir);

            $bodyHtml = $res['html'];
            $bodyText = $res['text'];
            if (empty($bodyHtml) && !empty($bodyText)) {
                $bodyHtml = nl2br(htmlspecialchars($bodyText));
            }
            $snippetSource = !empty($bodyText) ? $bodyText : strip_tags($bodyHtml);
            $snippet = substr(trim(preg_replace('/\s+/', ' ', $snippetSource)), 0, 150);

            $hasAtt = !empty($res['attachments']) ? 1 : 0;
            $attJson = $hasAtt ? json_encode($res['attachments']) : null;

            $ins = $pdo->prepare("
                INSERT INTO email_messages (
                    tenant_id, user_id, account_id, folder, message_id, from_name, from_email,
                    to_emails, subject, snippet, body_html, body_text,
                    has_attachments, attachments_data,
                    is_read, date_received, created_at
                ) VALUES (
                    ?, ?, ?, 'inbox', ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?,
                    0, ?, NOW()
                ) ON DUPLICATE KEY UPDATE
                    is_read = IF(VALUES(is_read) = 1, 1, is_read)
            ");
            $ins->execute([
                $tenant_id, $user_id, $account['id'], $msgId, $fromName, $fromEmail,
                $account['email_address'], $subject, $snippet, $bodyHtml, $bodyText,
                $hasAtt, $attJson,
                $dateReceived
            ]);

            $existingMessageIds[$msgId] = 0;
            $syncedCount++;
        }

        fwrite($socket, "QUIT\r\n");
        fclose($socket);
    } else {
        // IMAP Socket Protocol
        $loginTag = "A01";
        fwrite($socket, "{$loginTag} LOGIN \"{$user}\" \"{$pass}\"\r\n");
        $loginOk = false;
        $loginErr = '';

        while ($l = fgets($socket, 1024)) {
            if (strpos($l, "{$loginTag} OK") === 0) {
                $loginOk = true;
                break;
            } elseif (strpos($l, "{$loginTag} NO") === 0 || strpos($l, "{$loginTag} BAD") === 0) {
                $loginErr = trim($l);
                break;
            }
        }

        if (!$loginOk) {
            fclose($socket);
            throw new Exception("IMAP login failed: " . ($loginErr ?: 'Invalid username or password'));
        }

        // Select INBOX
        fwrite($socket, "A02 SELECT INBOX\r\n");
        while ($l = fgets($socket, 1024)) {
            if (strpos($l, "A02 ") === 0) break;
        }

        // Search messages
        fwrite($socket, "A03 SEARCH ALL\r\n");
        $msgNums = [];
        while ($resp = fgets($socket, 1024)) {
            if (strpos($resp, "* SEARCH") === 0) {
                $parts = explode(' ', trim($resp));
                array_shift($parts); // remove '*'
                array_shift($parts); // remove 'SEARCH'
                $msgNums = array_filter($parts);
            }
            if (strpos($resp, "A03 ") === 0) break;
        }

        $nums = array_reverse($msgNums);
        $batch = $syncAll ? $nums : array_slice($nums, 0, 75);

        foreach ($batch as $seq) {
            $seq = (int)$seq;
            if ($seq <= 0) continue;

            fwrite($socket, "TAGF FETCH {$seq} (UID FLAGS BODY.PEEK[])\r\n");
            $rawMsg = '';
            $msgUid = $seq;
            $isSeen = false;

            while ($line = fgets($socket, 4096)) {
                if (preg_match('/UID\s+(\d+)/i', $line, $um)) {
                    $msgUid = (int)$um[1];
                }
                if (preg_match('/FLAGS\s*\([^)]*\\\\Seen[^)]*\)/i', $line)) {
                    $isSeen = true;
                }
                if (preg_match('/\{(\d+)\}\r?$/', $line, $lm)) {
                    $remaining = (int)$lm[1];
                    while ($remaining > 0 && !feof($socket)) {
                        $chunk = fread($socket, min($remaining, 8192));
                        if ($chunk === false || strlen($chunk) === 0) break;
                        $rawMsg .= $chunk;
                        $remaining -= strlen($chunk);
                    }
                    break;
                }
                if (strpos($line, "TAGF ") === 0) break;
            }
            while ($cl = fgets($socket, 1024)) {
                if (preg_match('/FLAGS\s*\([^)]*\\\\Seen[^)]*\)/i', $cl)) {
                    $isSeen = true;
                }
                if (strpos($cl, "TAGF ") === 0) break;
            }

            $parts = preg_split("/\r?\n\r?\n/", $rawMsg, 2);
            $headers = parseRawHeaders($parts[0] ?? '');
            $body = $parts[1] ?? '';

            $msgId = !empty($headers['message-id']) ? trim($headers['message-id']) : "uid_{$account['id']}_{$msgUid}";
            if (isset($existingMessageIds[$msgId])) {
                $localRead = (int)$existingMessageIds[$msgId];
                if ($isSeen && $localRead === 0) {
                    // Marked as read on webmail, update local database
                    $updSeen = $pdo->prepare("UPDATE email_messages SET is_read = 1 WHERE tenant_id = ? AND user_id = ? AND account_id = ? AND message_id = ?");
                    $updSeen->execute([$tenant_id, $user_id, $account['id'], $msgId]);
                    $existingMessageIds[$msgId] = 1;
                } elseif (!$isSeen && $localRead === 1) {
                    // Was read in POS, sync flag to mail server so webmail also marks as read
                    fwrite($socket, "TAGS STORE {$seq} +FLAGS (\\Seen)\r\n");
                    while ($sl = fgets($socket, 512)) {
                        if (strpos($sl, "TAGS ") === 0) break;
                    }
                }
                continue;
            }

            $subject = decodeMimeHeaderStr($headers['subject'] ?? '(No Subject)');
            $fromRaw = $headers['from'] ?? 'Unknown';
            $fromName = 'Unknown';
            $fromEmail = 'unknown@domain.com';

            if (preg_match('/^(.*?)(?:<([^>]+)>)?$/', $fromRaw, $fm)) {
                $fromName = trim($fm[1], ' "\'');
                $fromEmail = !empty($fm[2]) ? trim($fm[2]) : (filter_var($fromName, FILTER_VALIDATE_EMAIL) ? $fromName : 'unknown@domain.com');
                if (empty($fromName)) $fromName = $fromEmail;
                $fromName = decodeMimeHeaderStr($fromName);
            }

            $dateRaw = $headers['date'] ?? 'now';
            $dateReceived = date('Y-m-d H:i:s', strtotime($dateRaw));

            $res = ['html' => '', 'text' => '', 'attachments' => []];
            parseRawMimeBody($body, $headers['content-type'] ?? 'text/plain', strtolower($headers['content-transfer-encoding'] ?? ''), $res, $attachDir);

            $bodyHtml = $res['html'];
            $bodyText = $res['text'];
            if (empty($bodyHtml) && !empty($bodyText)) {
                $bodyHtml = nl2br(htmlspecialchars($bodyText));
            }
            $snippetSource = !empty($bodyText) ? $bodyText : strip_tags($bodyHtml);
            $snippet = substr(trim(preg_replace('/\s+/', ' ', $snippetSource)), 0, 150);

            $hasAtt = !empty($res['attachments']) ? 1 : 0;
            $attJson = $hasAtt ? json_encode($res['attachments']) : null;

            $initialRead = $isSeen ? 1 : 0;
            $ins = $pdo->prepare("
                INSERT INTO email_messages (
                    tenant_id, user_id, account_id, folder, message_id, from_name, from_email,
                    to_emails, subject, snippet, body_html, body_text,
                    has_attachments, attachments_data,
                    is_read, date_received, created_at
                ) VALUES (
                    ?, ?, ?, 'inbox', ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?,
                    ?, ?, NOW()
                ) ON DUPLICATE KEY UPDATE
                    is_read = IF(VALUES(is_read) = 1, 1, is_read)
            ");
            $ins->execute([
                $tenant_id, $user_id, $account['id'], $msgId, $fromName, $fromEmail,
                $account['email_address'], $subject, $snippet, $bodyHtml, $bodyText,
                $hasAtt, $attJson,
                $initialRead, $dateReceived
            ]);

            $existingMessageIds[$msgId] = $initialRead;
            $syncedCount++;
        }

        fwrite($socket, "A99 LOGOUT\r\n");
        fclose($socket);
    }

    return $syncedCount;
}

function syncSingleAccount(array $account, int $tenant_id, int $user_id, array &$existingMessageIds, string $attachDir, bool $syncAll, PDO $pdo): int {
    if (empty($account['incoming_host']) || empty($account['incoming_password'])) {
        return 0;
    }

    $syncedCount = 0;
    $syncSuccess = false;

    // Check if ext-imap is available in PHP
    if (function_exists('imap_open')) {
        try {
            $host     = trim($account['incoming_host']);
            $port     = (int)$account['incoming_port'];
            $enc      = strtolower($account['incoming_encryption']);
            $username = trim($account['incoming_username'] ?: $account['email_address']);
            $password = $account['incoming_password'];
            $type     = strtolower($account['incoming_type'] ?? 'imap');

            $flags = ($enc === 'ssl') ? '/ssl/novalidate-cert' : (($enc === 'tls') ? '/tls/novalidate-cert' : '/notls');
            $proto = ($type === 'pop3') ? '/pop3' : '/imap';
            $mailboxStr = "{" . "{$host}:{$port}{$proto}{$flags}" . "}INBOX";

            @imap_errors();
            @imap_alerts();
            $mbox = @imap_open($mailboxStr, $username, $password, 0, 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);

            if ($mbox) {
                // Fetch using imap extension
                $emails = @imap_search($mbox, 'ALL', SE_UID);
                if ($emails) {
                    rsort($emails);
                    $batchLimit = $syncAll ? count($emails) : min(count($emails), 75);
                    $processUids = array_slice($emails, 0, $batchLimit);

                    foreach ($processUids as $uid) {
                        $msgno = @imap_msgno($mbox, $uid);
                        if (!$msgno) continue;
                        $header = @imap_headerinfo($mbox, $msgno);
                        if (!$header) continue;

                        $isSeen = false;
                        if (isset($header->Unseen) && trim($header->Unseen) === '') {
                            $isSeen = true;
                        } else {
                            $overview = @imap_fetch_overview($mbox, (string)$uid, FT_UID);
                            if (!empty($overview[0]->seen)) {
                                $isSeen = true;
                            }
                        }

                        $messageId = !empty($header->message_id) ? trim($header->message_id) : "uid_{$account['id']}_{$uid}";
                        if (isset($existingMessageIds[$messageId])) {
                            $localRead = (int)$existingMessageIds[$messageId];
                            if ($isSeen && $localRead === 0) {
                                $updSeen = $pdo->prepare("UPDATE email_messages SET is_read = 1 WHERE tenant_id = ? AND user_id = ? AND account_id = ? AND message_id = ?");
                                $updSeen->execute([$tenant_id, $user_id, (int)$account['id'], $messageId]);
                                $existingMessageIds[$messageId] = 1;
                            } elseif (!$isSeen && $localRead === 1) {
                                @imap_setflag_full($mbox, (string)$uid, "\\Seen", ST_UID);
                            }
                            continue;
                        }

                        $fromObj = $header->from[0] ?? null;
                        $fromName = $fromObj ? decodeMimeHeaderStr($fromObj->personal ?? $fromObj->mailbox) : 'Unknown';
                        $fromEmail = $fromObj ? ($fromObj->mailbox . '@' . $fromObj->host) : 'unknown@domain.com';
                        $subject = !empty($header->subject) ? decodeMimeHeaderStr($header->subject) : '(No Subject)';
                        $date = !empty($header->date) ? date('Y-m-d H:i:s', strtotime($header->date)) : date('Y-m-d H:i:s');

                        $rawBody = @imap_body($mbox, $msgno);
                        $res = ['html' => '', 'text' => '', 'attachments' => []];
                        parseRawMimeBody($rawBody, $header->content_type ?? 'text/plain', '', $res, $attachDir);

                        $bodyHtml = $res['html'];
                        $bodyText = $res['text'];
                        if (empty($bodyHtml) && !empty($bodyText)) {
                            $bodyHtml = nl2br(htmlspecialchars($bodyText));
                        }
                        if (empty($bodyHtml) && empty($bodyText)) {
                            $bodyHtml = nl2br(htmlspecialchars($rawBody));
                            $bodyText = $rawBody;
                        }
                        $snippetSource = !empty($bodyText) ? $bodyText : strip_tags($bodyHtml);
                        $snippet = substr(trim(preg_replace('/\s+/', ' ', $snippetSource)), 0, 150);

                        $hasAtt = !empty($res['attachments']) ? 1 : 0;
                        $attJson = $hasAtt ? json_encode($res['attachments']) : null;

                        $initialRead = $isSeen ? 1 : 0;
                        $ins = $pdo->prepare("
                            INSERT INTO email_messages (
                                tenant_id, user_id, account_id, folder, message_id, from_name, from_email,
                                to_emails, subject, snippet, body_html, body_text,
                                has_attachments, attachments_data,
                                is_read, date_received, created_at
                            ) VALUES (
                                ?, ?, ?, 'inbox', ?, ?, ?,
                                ?, ?, ?, ?, ?,
                                ?, ?,
                                ?, ?, NOW()
                            ) ON DUPLICATE KEY UPDATE
                                is_read = IF(VALUES(is_read) = 1, 1, is_read)
                        ");
                        $ins->execute([
                            $tenant_id, $user_id, (int)$account['id'], $messageId, $fromName, $fromEmail,
                            $account['email_address'], $subject, $snippet, $bodyHtml, $bodyText,
                            $hasAtt, $attJson,
                            $initialRead,
                            $date
                        ]);

                        $existingMessageIds[$messageId] = $initialRead;
                        $syncedCount++;
                    }
                }
                @imap_close($mbox);
                $syncSuccess = true;
            }
        } catch (Exception $e) {
            // Fallback to pure socket
        }
    }

    // If imap_open was unavailable or did not connect, use pure PHP socket stream
    if (!$syncSuccess) {
        $syncedCount = syncViaPureSockets($account, $tenant_id, $user_id, $existingMessageIds, $attachDir, $syncAll);
    }

    // Update last sync timestamp
    $pdo->prepare("UPDATE email_settings SET last_synced_at = NOW() WHERE id = ?")->execute([$account['id']]);

    return $syncedCount;
}

try {
    $syncAll = isset($_GET['all']) && $_GET['all'] == 1;
    $targetAccountId = 0;
    if (isset($_REQUEST['account_id']) && $_REQUEST['account_id'] !== 'all' && $_REQUEST['account_id'] !== '') {
        $targetAccountId = (int)$_REQUEST['account_id'];
    }

    // Setup attachments directory
    $attachDir = __DIR__ . '/../../uploads/email_attachments';
    if (!is_dir($attachDir)) {
        @mkdir($attachDir, 0777, true);
    }

    // Pre-cache all existing message_ids with their local is_read status to make duplicate detection and flag syncing fast
    $existingStmt = $pdo->prepare("SELECT message_id, is_read FROM email_messages WHERE tenant_id = ? AND user_id = ? AND message_id IS NOT NULL AND message_id != ''");
    $existingStmt->execute([$tenant_id, $user_id]);
    $existingRows = $existingStmt->fetchAll(PDO::FETCH_ASSOC);
    $existingMessageIds = [];
    foreach ($existingRows as $row) {
        $existingMessageIds[$row['message_id']] = (int)$row['is_read'];
    }

    if ($targetAccountId > 0) {
        // Sync single targeted account
        $stmt = $pdo->prepare("SELECT * FROM email_settings WHERE tenant_id = ? AND user_id = ? AND id = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$tenant_id, $user_id, $targetAccountId]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$account || empty($account['incoming_host']) || empty($account['incoming_password'])) {
            echo json_encode([
                'success'      => false,
                'needs_config' => true,
                'message'      => 'Please configure incoming server and password for this account before syncing.'
            ]);
            exit;
        }

        $syncedCount = syncSingleAccount($account, $tenant_id, $user_id, $existingMessageIds, $attachDir, $syncAll, $pdo);
        $accountsCount = 1;
    } else {
        // Sync all active accounts for user and tenant
        $stmt = $pdo->prepare("SELECT * FROM email_settings WHERE tenant_id = ? AND user_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC");
        $stmt->execute([$tenant_id, $user_id]);
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($accounts)) {
            echo json_encode([
                'success'      => false,
                'needs_config' => true,
                'message'      => 'Please configure your email accounts in Settings before syncing.'
            ]);
            exit;
        }

        $syncedCount = 0;
        $accountsCount = 0;
        foreach ($accounts as $account) {
            if (empty($account['incoming_host']) || empty($account['incoming_password'])) {
                continue;
            }
            try {
                $syncedCount += syncSingleAccount($account, $tenant_id, $user_id, $existingMessageIds, $attachDir, $syncAll, $pdo);
                $accountsCount++;
            } catch (Exception $accEx) {
                // Continue syncing other accounts even if one fails
            }
        }
    }

    echo json_encode([
        'success'         => true,
        'synced_count'    => $syncedCount,
        'accounts_synced' => $accountsCount,
        'last_synced'     => date('Y-m-d H:i:s'),
        'message'         => $syncedCount > 0 ? "Synced {$syncedCount} new email(s) across {$accountsCount} account(s)!" : "Mailboxes are up to date."
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}
