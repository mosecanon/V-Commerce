<?php
require_once 'inc/dbconn.php';
require_once 'vpay/queue/QueueManager.php';

// Configure error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/queue-error.log');

// Prevent web access
if (php_sapi_name() !== 'cli') {
    die("Queue worker can only be run from command line");
}

echo "Starting VPAY Queue Worker...\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "PID: " . getmypid() . "\n\n";

$queueManager = new \Vpay\Queue\QueueManager();

// Run as daemon
$maxJobsPerRun = 1000;
$sleepNoJobs = 5; // seconds
$sleepAfterBatch = 1; // seconds

$processedTotal = 0;
$batches = 0;

while (true) {
    try {
        echo "[" . date('Y-m-d H:i:s') . "] Processing batch " . ($batches + 1) . "...\n";
        
        $processed = 0;
        $hasJobs = true;
        
        // Process up to maxJobsPerRun
        while ($processed < $maxJobsPerRun && $hasJobs) {
            $hasJobs = $queueManager->processNext();
            
            if ($hasJobs) {
                $processed++;
                $processedTotal++;
                
                // Progress indicator
                if ($processed % 10 === 0) {
                    echo ".";
                }
                if ($processed % 100 === 0) {
                    echo " " . $processed . "\n";
                }
            } else {
                // No more jobs, sleep
                echo "\nNo more jobs, sleeping for {$sleepNoJobs} seconds...\n";
                sleep($sleepNoJobs);
            }
        }
        
        $batches++;
        echo "\nBatch {$batches} complete. Processed: {$processed} jobs. Total: {$processedTotal}\n";
        
        // Sleep between batches
        sleep($sleepAfterBatch);
        
        // Check for termination signal
        if (function_exists('pcntl_signal_dispatch')) {
            pcntl_signal_dispatch();
        }
        
        // Memory management
        if ($batches % 10 === 0) {
            gc_collect_cycles();
            $memory = round(memory_get_usage(true) / 1024 / 1024, 2);
            echo "Memory usage: {$memory} MB\n";
        }
        
    } catch (Exception $e) {
        error_log("Queue worker error: " . $e->getMessage());
        echo "Error: " . $e->getMessage() . "\n";
        sleep(10); // Wait before retrying
    }
}