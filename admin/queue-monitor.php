<?php
require_once '../inc/dbconn.php';
require_once '../vpay/queue/QueueManager.php';

header('Content-Type: application/json');

//conf.d for production, /etc/supervisor/conf.d/vpay-queue.conf

/* 
[program:vpay-queue-worker]
command=php /var/www/vpay/queue-worker.php
process_name=%(program_name)s_%(process_num)02d
numprocs=4
directory=/var/www/vpay
autostart=true
autorestart=true
startretries=3
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/vpay/queue-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=10
stderr_logfile=/var/log/vpay/queue-worker-error.log
stderr_logfile_maxbytes=10MB
stderr_logfile_backups=10
*/
try {
    $queueManager = new \Vpay\Queue\QueueManager();
    
    // Get queue stats
    $statsStmt = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count,
            AVG(TIMESTAMPDIFF(SECOND, created_at, NOW())) as avg_age_seconds
        FROM job_queue
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY status
    ");
    $stats = $statsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent jobs
    $recentStmt = $pdo->prepare("
        SELECT 
            job_type,
            status,
            attempts,
            TIMESTAMPDIFF(SECOND, created_at, NOW()) as age_seconds,
            created_at
        FROM job_queue
        WHERE tenant_id = ?
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $recentStmt->execute([$_SESSION['tenant_id'] ?? 1]);
    $recentJobs = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'recent_jobs' => $recentJobs,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}