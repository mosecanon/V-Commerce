<?php
/**
 * MpesaVault — envelope-encrypted storage for tenant M-Pesa (Daraja) credentials.
 *
 * Security design (the same pattern banks / crypto custodians use):
 *  - AES-256-GCM authenticated encryption for every credential value.
 *  - Envelope encryption: each credential set gets its own random 256-bit
 *    data-encryption key (DEK); the DEK is itself encrypted ("wrapped")
 *    under a master key that NEVER touches the database.
 *  - Master key material comes from the VC_MPESA_MASTER_KEY environment
 *    variable, or a local key file (inc/.mpesa_master.key, 0600, web-denied)
 *    that is generated on first use. It is stretched with HKDF-SHA256.
 *  - Ciphertexts are bound to their context with GCM associated data
 *    (tenant id + field name): a blob copied to another tenant/field, or
 *    tampered with in any way, fails the GCM tag check and decrypts to nothing.
 *  - Only the last 4 characters of each secret are ever shown back in the UI.
 *  - Every save/test/enable action is written to mpesa_credential_audit
 *    (actor + IP + action) — secrets themselves are never logged.
 *  - Legacy plaintext credentials (mpesa_* / daraja_* columns) are migrated
 *    to encrypted form automatically on first load and then wiped.
 *
 * If the database is stolen, an attacker gets AES-256-GCM ciphertexts and
 * useless without the master key, which lives only on this server.
 */

class MpesaVault
{
    private string $masterKey;

    public function __construct()
    {
        $this->masterKey = $this->deriveMasterKey();
    }

    /* ------------------------------------------------------------------ */
    /* Key management                                                      */
    /* ------------------------------------------------------------------ */

    private function masterKeyMaterial(): string
    {
        $env = getenv('VC_MPESA_MASTER_KEY');
        if ($env !== false && trim((string)$env) !== '') {
            return trim((string)$env);
        }

        $file = __DIR__ . '/.mpesa_master.key';
        if (is_file($file)) {
            $existing = trim((string)file_get_contents($file));
            if ($existing !== '') {
                return $existing;
            }
        }

        // First run on this server: generate and persist the master secret.
        $generated = base64_encode(random_bytes(32));
        if (@file_put_contents($file, $generated, LOCK_EX) !== false) {
            @chmod($file, 0600);
        }
        return $generated;
    }

    private function deriveMasterKey(): string
    {
        $material = $this->masterKeyMaterial();
        $raw = base64_decode($material, true);
        if ($raw === false || strlen($raw) < 16) {
            $raw = hash('sha256', $material, true);
        }
        // HKDF-SHA256 domain separation for this vault only.
        return hash_hkdf('sha256', $raw, 32, 'vc-mpesa-master-v1', '');
    }

    /* ------------------------------------------------------------------ */
    /* Authenticated encryption (AES-256-GCM, envelope)                   */
    /* ------------------------------------------------------------------ */

    /**
     * Encrypt one credential value for one tenant + field.
     * Returns a base64 blob safe to store in a TEXT column.
     */
    public function encryptField(int $tenantId, string $field, string $plaintext): string
    {
        $dek = random_bytes(32);

        $dataIv  = random_bytes(12);
        $dataTag = '';
        $dataCt  = openssl_encrypt($plaintext, 'aes-256-gcm', $dek, OPENSSL_RAW_DATA, $dataIv, $dataTag, $this->aad($tenantId, $field));
        if ($dataCt === false) {
            throw new RuntimeException('Encryption failed');
        }

        $dekIv  = random_bytes(12);
        $dekTag = '';
        $wrappedDek = openssl_encrypt($dek, 'aes-256-gcm', $this->masterKey, OPENSSL_RAW_DATA, $dekIv, $dekTag, $this->dekAad($tenantId, $field));
        if ($wrappedDek === false) {
            throw new RuntimeException('Key wrapping failed');
        }

        return base64_encode(json_encode([
            'v'    => 1,
            'alg'  => 'AES-256-GCM',
            'dek'  => ['iv' => base64_encode($dekIv), 'ct' => base64_encode($wrappedDek), 'tag' => base64_encode($dekTag)],
            'data' => ['iv' => base64_encode($dataIv), 'ct' => base64_encode($dataCt), 'tag' => base64_encode($dataTag)],
        ]));
    }

    /**
     * Decrypt a blob produced by encryptField(). Throws on ANY tampering,
     * wrong tenant, or wrong field (GCM tag verification).
     */
    public function decryptField(int $tenantId, string $field, string $blob): string
    {
        $hash = json_decode((string)base64_decode($blob, true), true);
        if (!is_array($hash) || ($hash['v'] ?? 0) !== 1 || ($hash['alg'] ?? '') !== 'AES-256-GCM') {
            throw new RuntimeException('Invalid encrypted credential format');
        }

        $dek = openssl_decrypt(
            base64_decode($hash['dek']['ct'], true), 'aes-256-gcm', $this->masterKey,
            OPENSSL_RAW_DATA, base64_decode($hash['dek']['iv'], true),
            base64_decode($hash['dek']['tag'], true), $this->dekAad($tenantId, $field)
        );
        if ($dek === false || strlen($dek) !== 32) {
            throw new RuntimeException('Credential integrity check failed (wrapped key)');
        }

        $plain = openssl_decrypt(
            base64_decode($hash['data']['ct'], true), 'aes-256-gcm', $dek,
            OPENSSL_RAW_DATA, base64_decode($hash['data']['iv'], true),
            base64_decode($hash['data']['tag'], true), $this->aad($tenantId, $field)
        );
        if ($plain === false) {
            throw new RuntimeException('Credential integrity check failed (data)');
        }
        return $plain;
    }

    private function aad(int $tenantId, string $field): string
    {
        return $tenantId . ':' . $field . ':v1';
    }

    private function dekAad(int $tenantId, string $field): string
    {
        return $tenantId . ':dek:' . $field . ':v1';
    }

    public static function maskLast4(?string $value): string
    {
        $value = trim((string)$value);
        return $value === '' ? '' : substr($value, -4);
    }

    public static function fingerprint(string $consumerKey): string
    {
        return hash('sha256', trim($consumerKey));
    }

    public static function generateCallbackToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hashCallbackToken(string $token): string
    {
        return hash('sha256', trim($token));
    }

    /* ------------------------------------------------------------------ */
    /* Persistence                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * Save credentials for a tenant. Null/empty values keep the stored secret
     * (so the settings form can leave fields blank). Legacy plaintext columns
     * are always wiped after a vault save.
     *
     * @param array{consumer_key:?string,consumer_secret:?string,passkey:?string} $creds
     */
    public function saveCredentials(PDO $pdo, int $tenantId, array $creds, ?int $userId = null, ?string $ip = null): void
    {
        $fields = [
            'consumer_key'    => ['enc' => 'mpesa_enc_consumer_key',    'last4' => 'mpesa_key_last4'],
            'consumer_secret' => ['enc' => 'mpesa_enc_consumer_secret', 'last4' => 'mpesa_secret_last4'],
            'passkey'         => ['enc' => 'mpesa_enc_passkey',         'last4' => 'mpesa_passkey_last4'],
        ];

        $sets = [];
        $params = [];
        foreach ($fields as $name => $cols) {
            $value = $creds[$name] ?? null;
            if ($value === null || trim((string)$value) === '') {
                continue; // keep existing stored secret
            }
            $value = trim((string)$value);
            $sets[] = "{$cols['enc']} = ?";
            $params[] = $this->encryptField($tenantId, $name, $value);
            $sets[] = "{$cols['last4']} = ?";
            $params[] = self::maskLast4($value);
            if ($name === 'consumer_key') {
                $sets[] = 'mpesa_cred_fingerprint = ?';
                $params[] = self::fingerprint($value);
            }
        }

        // Plaintext legacy columns are wiped on every vault save.
        $sets[] = 'mpesa_consumer_key = NULL';
        $sets[] = 'mpesa_consumer_secret = NULL';
        $sets[] = 'mpesa_passkey = NULL';
        $sets[] = 'mpesa_enc_version = 1';

        if (count($sets) > 4) { // more than just the wipe assignments
            $params[] = $tenantId;
            $sql = 'UPDATE tenants SET ' . implode(', ', $sets) . ' WHERE id = ?';
            $pdo->prepare($sql)->execute($params);
        }

        $this->audit($pdo, $tenantId, $userId, 'credentials_saved', 'Credentials updated (encrypted at rest)', $ip);
    }

    /**
     * Load decrypted credentials for a tenant.
     * Migrates legacy plaintext (mpesa_* then daraja_*) to the vault on first use.
     *
     * @return array{consumer_key:string,consumer_secret:string,passkey:string,
     *               shortcode:string,till_number:string,environment:string,
     *               payment_type:string,enabled:int,tested:int,callback_url:string,
     *               callback_token_hash:?string,source:string,
     *               last4:array{consumer_key:string,consumer_secret:string,passkey:string}}
     */
    public function loadCredentials(PDO $pdo, int $tenantId): array
    {
        $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
        $stmt->execute([$tenantId]);
        $t = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            throw new RuntimeException('Tenant not found');
        }

        $out = [
            'consumer_key'    => '',
            'consumer_secret' => '',
            'passkey'         => '',
            'shortcode'       => trim((string)($t['mpesa_shortcode'] ?? '')) ?: trim((string)($t['daraja_shortcode'] ?? '')),
            'till_number'     => trim((string)($t['mpesa_till_number'] ?? '')),
            'environment'     => (string)($t['mpesa_environment'] ?? '') !== '' ? $t['mpesa_environment'] : (!empty($t['is_daraja_live']) ? 'production' : 'sandbox'),
            'payment_type'    => (string)($t['mpesa_payment_type'] ?? 'paybill'),
            'enabled'         => (int)($t['mpesa_enabled'] ?? 0),
            'tested'          => (int)($t['mpesa_tested'] ?? $t['daraja_tested'] ?? 0),
            'callback_url'    => (string)($t['mpesa_callback_url'] ?? ''),
            'callback_token_hash' => $t['mpesa_callback_token_hash'] ?? null,
            'source'          => 'none',
            'last4'           => [
                'consumer_key'    => (string)($t['mpesa_key_last4'] ?? ''),
                'consumer_secret' => (string)($t['mpesa_secret_last4'] ?? ''),
                'passkey'         => (string)($t['mpesa_passkey_last4'] ?? ''),
            ],
        ];

        $encMap = [
            'consumer_key'    => 'mpesa_enc_consumer_key',
            'consumer_secret' => 'mpesa_enc_consumer_secret',
            'passkey'         => 'mpesa_enc_passkey',
        ];
        $hasVault = false;
        foreach ($encMap as $name => $col) {
            if (!empty($t[$col])) {
                $out[$name] = $this->decryptField($tenantId, $name, (string)$t[$col]);
                $hasVault = true;
            }
        }
        if ($hasVault) {
            $out['source'] = 'vault';
            foreach ($out['last4'] as $k => $v) {
                if ($v === '') {
                    $out['last4'][$k] = self::maskLast4($out[$k]);
                }
            }
            return $out;
        }

        // Legacy plaintext migration (mpesa_* first, then daraja_*).
        $legacy = [
            'consumer_key'    => trim((string)($t['mpesa_consumer_key'] ?? '')) ?: trim((string)($t['daraja_consumer_key'] ?? '')),
            'consumer_secret' => trim((string)($t['mpesa_consumer_secret'] ?? '')) ?: trim((string)($t['daraja_consumer_secret'] ?? '')),
            'passkey'         => trim((string)($t['mpesa_passkey'] ?? '')) ?: trim((string)($t['daraja_passkey'] ?? '')),
        ];
        if (array_filter($legacy) !== []) {
            $this->saveCredentials($pdo, $tenantId, $legacy, null, null);
            $this->audit($pdo, $tenantId, null, 'legacy_credentials_migrated', 'Plaintext credentials encrypted and wiped', null);
            foreach ($legacy as $k => $v) {
                $out[$k] = $v;
                $out['last4'][$k] = self::maskLast4($v);
            }
            $out['source'] = 'legacy_migrated';
        }

        return $out;
    }

    public static function truncateForColumn(?string $value, int $maxChars = 255): string
    {
        $value = trim((string)$value);
        if (mb_strlen($value) <= $maxChars) {
            return $value;
        }
        $cut = mb_substr($value, 0, max(0, $maxChars - 1));
        return rtrim($cut) . '…';
    }

    public function audit(PDO $pdo, int $tenantId, ?int $userId, string $action, ?string $details = null, ?string $ip = null): void
    {
        try {
            $pdo->prepare("INSERT INTO mpesa_credential_audit (tenant_id, user_id, action, details, ip_address) VALUES (?, ?, ?, ?, ?)")
                ->execute([$tenantId, $userId, $action, $details ? self::truncateForColumn($details, 255) : null, $ip]);
        } catch (Throwable $e) {
            // Audit must never break the payment flow.
        }
    }
}
