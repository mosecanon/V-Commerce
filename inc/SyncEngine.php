<?php
// ======================================================================
// V-COMMERCE OFFLINE & CLOUD SYNC ENGINE
// Handles local transaction queuing, cloud push/pull, and sync status
// ======================================================================

class SyncEngine {
    
    /**
     * Get a setting for a tenant
     */
    public static function getSetting(PDO $pdo, int $tenantId, string $key, $default = null) {
        $stmt = $pdo->prepare("SELECT setting_value FROM sync_settings WHERE tenant_id = ? AND setting_key = ? LIMIT 1");
        $stmt->execute([$tenantId, $key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? $val : $default;
    }

    /**
     * Save a setting for a tenant
     */
    public static function setSetting(PDO $pdo, int $tenantId, string $key, $value): bool {
        $stmt = $pdo->prepare("
            INSERT INTO sync_settings (tenant_id, setting_key, setting_value)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");
        return $stmt->execute([$tenantId, $key, (string)$value]);
    }

    /**
     * Enqueue a completed order and its payments into the offline sync queue
     */
    public static function enqueueOrder(PDO $pdo, int $tenantId, string $orderNo): bool {
        try {
            // 1. Fetch order header
            $orderStmt = $pdo->prepare("SELECT * FROM orders WHERE order_no = ? AND tenant_id = ? LIMIT 1");
            $orderStmt->execute([$orderNo, $tenantId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                return false;
            }

            // 2. Fetch order items
            $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$order['id']]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Fetch payments
            $payStmt = $pdo->prepare("SELECT * FROM payments WHERE order_no = ? AND tenant_id = ?");
            $payStmt->execute([$orderNo, $tenantId]);
            $payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);

            // 4. Construct sync payload
            $payload = [
                'type'       => 'order_sale',
                'order'      => $order,
                'items'      => $items,
                'payments'   => $payments,
                'queued_at'  => date('Y-m-d H:i:s'),
                'device_id'  => self::getDeviceId($pdo, $tenantId)
            ];

            $json = json_encode($payload, JSON_UNESCAPED_UNICODE);

            // 5. Upsert into sync_queue
            $stmt = $pdo->prepare("
                INSERT INTO sync_queue (tenant_id, action_type, record_ref, payload, status, created_at)
                VALUES (:tid, 'order_sale', :ref, :payload, 'pending', NOW())
                ON DUPLICATE KEY UPDATE 
                    payload = VALUES(payload),
                    status = 'pending',
                    retry_count = 0,
                    last_error = NULL
            ");

            return $stmt->execute([
                'tid'     => $tenantId,
                'ref'     => $orderNo,
                'payload' => $json
            ]);
        } catch (Exception $e) {
            error_log("[SyncEngine] Failed to enqueue order {$orderNo}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Enqueue a stock adjustment / deduction into the offline sync queue
     */
    public static function enqueueStockMovement(PDO $pdo, int $tenantId, int $movementId): bool {
        try {
            $mStmt = $pdo->prepare("SELECT * FROM stock_movements WHERE id = ? AND tenant_id = ? LIMIT 1");
            $mStmt->execute([$movementId, $tenantId]);
            $movement = $mStmt->fetch(PDO::FETCH_ASSOC);

            if (!$movement) return false;

            $recordRef = 'MOV-' . $movementId . '-' . ($movement['created_at'] ? strtotime($movement['created_at']) : time());
            $payload = [
                'type'       => 'stock_movement',
                'movement'   => $movement,
                'queued_at'  => date('Y-m-d H:i:s'),
                'device_id'  => self::getDeviceId($pdo, $tenantId)
            ];

            $stmt = $pdo->prepare("
                INSERT INTO sync_queue (tenant_id, action_type, record_ref, payload, status, created_at)
                VALUES (:tid, 'stock_movement', :ref, :payload, 'pending', NOW())
                ON DUPLICATE KEY UPDATE 
                    payload = VALUES(payload),
                    status = 'pending',
                    retry_count = 0,
                    last_error = NULL
            ");

            return $stmt->execute([
                'tid'     => $tenantId,
                'ref'     => $recordRef,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE)
            ]);
        } catch (Exception $e) {
            error_log("[SyncEngine] Failed to enqueue stock movement {$movementId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get or generate a persistent unique ID for this local POS machine
     */
    public static function getDeviceId(PDO $pdo, int $tenantId): string {
        $devId = self::getSetting($pdo, $tenantId, 'device_id');
        if (!$devId) {
            $devId = 'POS-' . strtoupper(substr(md5(gethostname() . php_uname() . uniqid()), 0, 10));
            self::setSetting($pdo, $tenantId, 'device_id', $devId);
        }
        return $devId;
    }

    /**
     * Retrieve status metrics for UI and background workers
     */
    public static function getStatus(PDO $pdo, int $tenantId): array {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM sync_queue WHERE tenant_id = ? AND status = 'pending'");
        $countStmt->execute([$tenantId]);
        $pendingCount = (int)$countStmt->fetchColumn();

        $lastSync = self::getSetting($pdo, $tenantId, 'last_sync_timestamp', 'Never');
        $cloudUrl = self::getSetting($pdo, $tenantId, 'cloud_api_url', 'https://v-commerce.veen.africa/api/sync');
        $syncKey  = self::getSetting($pdo, $tenantId, 'cloud_sync_key', '');
        $deviceId = self::getDeviceId($pdo, $tenantId);

        return [
            'pending_count' => $pendingCount,
            'last_sync'     => $lastSync,
            'cloud_url'     => $cloudUrl,
            'has_sync_key'  => !empty($syncKey),
            'device_id'     => $deviceId
        ];
    }
}
