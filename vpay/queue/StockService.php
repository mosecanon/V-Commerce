<?php
namespace Vpay\Queue;

require_once '../../inc/dbconn.php';

class StockService {
    private $pdo;
    private $tenantId;
    
    public function __construct(int $tenantId) {
        global $pdo;
        $this->pdo = $pdo;
        $this->tenantId = $tenantId;
    }
    
    /**
     * Update stock from order - Optimized for bulk operations
     */
    public function updateStockFromOrder(string $orderNo, int $locationId): bool {
        $this->pdo->beginTransaction();
        
        try {
            // Get order and items with FOR UPDATE to lock
            $order = $this->getOrderWithItems($orderNo);
            
            if (!$order) {
                throw new \Exception("Order not found: {$orderNo}");
            }
            
            // Prepare bulk update data
            $productUpdates = [];
            $stockMovements = [];
            
            foreach ($order['items'] as $item) {
                $productId = $item['product_id'];
                $quantity = $item['quantity'];
                
                // Get current stock with lock
                $currentStock = $this->getProductStock($productId, $locationId, true);
                
                if ($currentStock === null) {
                    throw new \Exception("Stock record not found for product ID: {$productId}");
                }
                
                if ($currentStock['current_stock'] < $quantity) {
                    throw new \Exception("Insufficient stock for product ID: {$productId}");
                }
                
                // Prepare stock update
                $productUpdates[] = [
                    'stock_id' => $currentStock['id'],
                    'quantity' => $quantity,
                    'previous_stock' => $currentStock['current_stock'],
                    'new_stock' => $currentStock['current_stock'] - $quantity
                ];
                
                // Prepare stock movement record
                $stockMovements[] = [
                    'tenant_id' => $this->tenantId,
                    'product_id' => $productId,
                    'location_id' => $locationId,
                    'movement_type' => 'sale',
                    'qty' => $quantity,
                    'previous_stock' => $currentStock['current_stock'],
                    'new_stock' => $currentStock['current_stock'] - $quantity,
                    'reference' => $orderNo,
                    'reference_id' => $order['id'],
                    'requested_by' => $order['created_by'],
                    'updated_by' => $order['created_by']
                ];
            }
            
            // Bulk update stocks (using CASE for performance)
            $this->bulkUpdateStocks($productUpdates);
            
            // Bulk insert stock movements
            $this->bulkInsertStockMovements($stockMovements);
            
            $this->pdo->commit();
            
            // Log success
            error_log("Stock updated successfully for order: {$orderNo}");
            return true;
            
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            error_log("Stock update failed for order {$orderNo}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get order with items (optimized single query)
     */
    private function getOrderWithItems(string $orderNo): ?array {
        // Get order
        $orderStmt = $this->pdo->prepare("
            SELECT id, total, status, created_by, location_id 
            FROM orders 
            WHERE order_no = ? AND tenant_id = ?
            FOR UPDATE
        ");
        $orderStmt->execute([$orderNo, $this->tenantId]);
        $order = $orderStmt->fetch(\PDO::FETCH_ASSOC);
        
        if (!$order) {
            return null;
        }
        
        // Get order items
        $itemsStmt = $this->pdo->prepare("
            SELECT product_id, SUM(quantity) as quantity 
            FROM order_items 
            WHERE order_id = ? 
            GROUP BY product_id
        ");
        $itemsStmt->execute([$order['id']]);
        $items = $itemsStmt->fetchAll(\PDO::FETCH_ASSOC);
        
        return [
            'id' => $order['id'],
            'total' => $order['total'],
            'created_by' => $order['created_by'],
            'location_id' => $order['location_id'],
            'items' => $items
        ];
    }
    
    /**
     * Get product stock with optional lock
     */
    private function getProductStock(int $productId, int $locationId, bool $lockForUpdate = false): ?array {
        $sql = "
            SELECT id, current_stock, stock_out, stock_in 
            FROM product_stocks 
            WHERE tenant_id = ? AND location_id = ? AND product_id = ?
        ";
        
        if ($lockForUpdate) {
            $sql .= " FOR UPDATE";
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->tenantId, $locationId, $productId]);
        
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }
    
    /**
     * Bulk update stocks using CASE statement (optimized)
     */
    private function bulkUpdateStocks(array $updates): void {
        if (empty($updates)) {
            return;
        }
        
        // Build dynamic CASE statements
        $stockIds = [];
        $caseStockOut = [];
        $caseCurrentStock = [];
        
        foreach ($updates as $update) {
            $stockId = (int)$update['stock_id'];
            $quantity = (float)$update['quantity'];
            $newStock = (float)$update['new_stock'];
            
            $stockIds[] = $stockId;
            $caseStockOut[] = "WHEN {$stockId} THEN stock_out + {$quantity}";
            $caseCurrentStock[] = "WHEN {$stockId} THEN {$newStock}";
        }
        
        $stockIdsStr = implode(',', $stockIds);
        $caseStockOutStr = implode(' ', $caseStockOut);
        $caseCurrentStockStr = implode(' ', $caseCurrentStock);
        
        // Execute single update query
        $sql = "
            UPDATE product_stocks 
            SET stock_out = CASE id {$caseStockOutStr} END,
                current_stock = CASE id {$caseCurrentStockStr} END,
                updated_at = NOW()
            WHERE id IN ({$stockIdsStr}) AND tenant_id = ?
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->tenantId]);
    }
    
    /**
     * Bulk insert stock movements
     */
    private function bulkInsertStockMovements(array $movements): void {
        if (empty($movements)) {
            return;
        }
        
        // Prepare values placeholders
        $placeholders = [];
        $values = [];
        
        foreach ($movements as $movement) {
            $placeholders[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', NOW())";
            $values = array_merge($values, [
                $movement['tenant_id'],
                $movement['product_id'],
                $movement['location_id'],
                $movement['movement_type'],
                $movement['qty'],
                $movement['previous_stock'],
                $movement['new_stock'],
                $movement['reference'],
                $movement['reference_id'],
                $movement['requested_by'],
                $movement['updated_by']
            ]);
        }
        
        $sql = "
            INSERT INTO pending_stock_movements 
            (tenant_id, product_id, location_id, movement_type, qty, previous_stock, new_stock, 
             reference, reference_id, requested_by, updated_by, status, created_at)
            VALUES " . implode(', ', $placeholders);
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($values);
    }
    
    /**
     * Get stock levels for multiple products (batch query)
     */
    public function getBatchStockLevels(array $productIds, int $locationId): array {
        if (empty($productIds)) {
            return [];
        }
        
        $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
        
        $stmt = $this->pdo->prepare("
            SELECT product_id, current_stock 
            FROM product_stocks 
            WHERE tenant_id = ? AND location_id = ? AND product_id IN ({$placeholders})
        ");
        
        $params = array_merge([$this->tenantId, $locationId], $productIds);
        $stmt->execute($params);
        
        $result = [];
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $result[$row['product_id']] = $row['current_stock'];
        }
        
        return $result;
    }
}