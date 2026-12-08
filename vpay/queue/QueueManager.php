<?php
namespace Vpay\Queue;

require_once '../../inc/dbconn.php';

class QueueManager {
    private $pdo;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
    
    /**
     * Enqueue a job
     */
    public function enqueue(string $jobType, array $payload, int $tenantId, int $delaySeconds = 0): string {
        try {
            $jobId = uniqid('job_', true);
            
            $stmt = $this->pdo->prepare("
                INSERT INTO job_queue 
                (job_type, payload, tenant_id, delay_until, created_at)
                VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())
            ");
            
            $stmt->execute([
                $jobType,
                json_encode(array_merge($payload, ['job_id' => $jobId])),
                $tenantId,
                $delaySeconds
            ]);
            
            return $jobId;
        } catch (\Exception $e) {
            // Fallback to immediate processing if queue fails
            error_log("Queue failed: " . $e->getMessage());
            return '';
        }
    }
    
    /**
     * Process next available job
     */
    public function processNext(): bool {
        $this->pdo->beginTransaction();
        
        try {
            // Lock and get next job
            $stmt = $this->pdo->prepare("
                SELECT * FROM job_queue 
                WHERE status = 'pending' 
                AND delay_until <= NOW()
                ORDER BY created_at ASC 
                LIMIT 1 
                FOR UPDATE SKIP LOCKED
            ");
            $stmt->execute();
            $job = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if (!$job) {
                $this->pdo->commit();
                return false;
            }
            
            // Mark as processing
            $update = $this->pdo->prepare("
                UPDATE job_queue 
                SET status = 'processing', attempts = attempts + 1
                WHERE id = ?
            ");
            $update->execute([$job['id']]);
            
            $this->pdo->commit();
            
            // Process the job
            $success = $this->processJob($job);
            
            // Update job status
            $this->markJobCompleted($job['id'], $success);
            
            return true;
            
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            error_log("Job processing failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Process specific job type
     */
    private function processJob(array $job): bool {
        $payload = json_decode($job['payload'], true);
        
        switch ($job['job_type']) {
            case 'stock_update':
                return $this->processStockUpdate($payload, $job['tenant_id']);
                
            case 'settlement':
                return $this->processSettlement($payload, $job['tenant_id']);
                
            case 'receipt_generation':
                return $this->processReceiptGeneration($payload, $job['tenant_id']);
                
            default:
                error_log("Unknown job type: " . $job['job_type']);
                return false;
        }
    }
    
    /**
     * Process stock update job
     */
    private function processStockUpdate(array $payload, int $tenantId): bool {
        try {
            $orderNo = $payload['order_no'];
            $locationId = $payload['location_id'];
            
            // Get stock service
            $stockService = new StockService($tenantId);
            return $stockService->updateStockFromOrder($orderNo, $locationId);
            
        } catch (\Exception $e) {
            error_log("Stock update failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mark job as completed or failed
     */
    private function markJobCompleted(int $jobId, bool $success): void {
        $stmt = $this->pdo->prepare("
            UPDATE job_queue 
            SET status = ?, processed_at = NOW(), 
                error_message = CASE WHEN ? = 1 THEN NULL ELSE 'Job failed after max attempts' END
            WHERE id = ?
        ");
        $stmt->execute([
            $success ? 'completed' : 'failed',
            $success,
            $jobId
        ]);
    }
    
    /**
     * Worker process (to be run as cron/daemon)
     */
    public function runWorker(int $maxJobs = 100, int $sleepSeconds = 1): void {
        $processed = 0;
        
        while ($processed < $maxJobs) {
            $hasJob = $this->processNext();
            
            if (!$hasJob) {
                // No more jobs, sleep a bit
                sleep($sleepSeconds);
            } else {
                $processed++;
            }
            
            // Prevent infinite loops in web context
            if (php_sapi_name() !== 'cli') {
                break;
            }
        }
    }
}