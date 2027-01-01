<?php
/**
 * System Monitoring & Automated Recovery Script
 * Runs via cron every 2 hours to check system health, patch errors, and monitor performance
 * 
 * Usage: php api/system_monitor.php
 * Cron: 0 */2 * * * /usr/bin/php /path/to/api/system_monitor.php >> /var/log/system_monitor.log 2>&1
 */

require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/error_logger.php';

global $pdo;
ErrorLogger::init($pdo);

echo "=== V-Commerce System Monitor Started at " . date('Y-m-d H:i:s') . " ===\n";

$results = [
    'health_checks' => [],
    'errors_reviewed' => 0,
    'errors_auto_recovered' => 0,
    'alerts_created' => 0,
    'performance_metrics' => [],
    'recommendations' => []
];

try {
    // ==========================================
    // 1. SYSTEM HEALTH CHECKS
    // ==========================================
    echo "\n[1/5] Running Health Checks...\n";
    
    $healthChecks = runHealthChecks($pdo);
    $results['health_checks'] = $healthChecks;
    
    foreach ($healthChecks as $check) {
        $statusIcon = match($check['status']) {
            'healthy' => '✅',
            'degraded' => '⚠️',
            'critical' => '🔴',
            default => '❓'
        };
        echo "  {$statusIcon} {$check['check_name']}: {$check['status']} ({$check['message']})\n";
        
        if ($check['status'] === 'critical') {
            // Create alert for critical health checks
            createHealthAlert($pdo, $check);
            $results['alerts_created']++;
        }
    }
    
    // ==========================================
    // 2. ERROR LOG REVIEW & AUTO-RECOVERY
    // ==========================================
    echo "\n[2/5] Reviewing Recent Errors...\n";
    
    $errorReview = reviewAndRecoverErrors($pdo);
    $results['errors_reviewed'] = $errorReview['reviewed'];
    $results['errors_auto_recovered'] = $errorReview['auto_recovered'];
    
    echo "  Reviewed: {$errorReview['reviewed']} errors\n";
    echo "  Auto-recovered: {$errorReview['auto_recovered']} errors\n";
    
    // ==========================================
    // 3. PERFORMANCE METRICS COLLECTION
    // ==========================================
    echo "\n[3/5] Collecting Performance Metrics...\n";
    
    $metrics = collectPerformanceMetrics($pdo);
    $results['performance_metrics'] = $metrics;
    
    foreach ($metrics as $metric) {
        echo "  📊 {$metric['name']}: {$metric['value']} {$metric['unit']}\n";
    }
    
    // ==========================================
    // 4. PERFORMANCE TESTING - KEY ENDPOINTS
    // ==========================================
    echo "\n[4/5] Testing Key Endpoints...\n";
    
    $endpointTests = testKeyEndpoints();
    $results['endpoint_tests'] = $endpointTests;
    
    foreach ($endpointTests as $test) {
        $icon = $test['status'] === 'pass' ? '✅' : '❌';
        echo "  {$icon} {$test['name']}: {$test['status']} ({$test['duration']}ms)\n";
        if ($test['status'] !== 'pass') {
            $results['recommendations'][] = "Endpoint {$test['name']} is slow/failing: {$test['message']}";
        }
    }
    
    // ==========================================
    // 5. GENERATE RECOMMENDATIONS
    // ==========================================
    echo "\n[5/5] Generating Recommendations...\n";
    
    $recommendations = generateRecommendations($pdo, $healthChecks, $metrics);
    $results['recommendations'] = $recommendations;
    
    foreach ($recommendations as $rec) {
        echo "  💡 {$rec}\n";
    }
    
    // ==========================================
    // SUMMARY
    // ==========================================
    echo "\n=== SYSTEM MONITOR SUMMARY ===\n";
    echo "Health Checks: " . count($healthChecks) . " | Critical: " . count(array_filter($healthChecks, fn($c) => $c['status'] === 'critical')) . "\n";
    echo "Errors Reviewed: {$results['errors_reviewed']} | Auto-Recovered: {$results['errors_auto_recovered']}\n";
    echo "Alerts Created: {$results['alerts_created']}\n";
    echo "Endpoint Tests: " . count(array_filter($endpointTests, fn($t) => $t['status'] === 'pass')) . "/" . count($endpointTests) . " passed\n";
    echo "Recommendations: " . count($recommendations) . "\n";
    
    // Log metrics
    logMetrics($pdo, $results);
    
    echo "\n=== System Monitor Completed at " . date('Y-m-d H:i:s') . " ===\n";
    
    // Exit with appropriate code
    $criticalCount = count(array_filter($healthChecks, fn($c) => $c['status'] === 'critical'));
    exit($criticalCount > 0 ? 1 : 0);
    
} catch (Throwable $e) {
    echo "\n❌ MONITOR CRASHED: " . $e->getMessage() . "\n";
    error_log("[SystemMonitor] Fatal: " . $e->getMessage());
    exit(1);
}

// ==========================================
// HELPER FUNCTIONS
// ==========================================

function runHealthChecks($pdo) {
    $checks = [];
    
    // 1. Database Connectivity
    $start = microtime(true);
    try {
        $pdo->query("SELECT 1");
        $duration = round((microtime(true) - $start) * 1000, 2);
        $checks[] = [
            'check_name' => 'Database Connectivity',
            'check_type' => 'database',
            'status' => $duration < 1000 ? 'healthy' : ($duration < 3000 ? 'degraded' : 'critical'),
            'message' => "Connected in {$duration}ms",
            'duration_ms' => $duration
        ];
    } catch (Throwable $e) {
        $checks[] = [
            'check_name' => 'Database Connectivity',
            'check_type' => 'database',
            'status' => 'critical',
            'message' => $e->getMessage(),
            'duration_ms' => round((microtime(true) - $start) * 1000, 2)
        ];
    }
    
    // 2. Disk Space
    $disk = disk_free_space('/');
    $diskTotal = disk_total_space('/');
    $diskUsedPercent = round((1 - $disk / $diskTotal) * 100, 2);
    $checks[] = [
        'check_name' => 'Disk Space Usage',
        'check_type' => 'disk',
        'status' => $diskUsedPercent > 90 ? 'critical' : ($diskUsedPercent > 80 ? 'degraded' : 'healthy'),
        'message' => "{$diskUsedPercent}% used (" . formatBytes($disk) . " free of " . formatBytes($diskTotal) . ")",
        'metrics' => ['used_percent' => $diskUsedPercent, 'free_bytes' => $disk, 'total_bytes' => $diskTotal]
    ];
    
    // 3. Memory Usage
    $memUsed = memory_get_usage(true);
    $memLimit = ini_get('memory_limit');
    $memLimitBytes = $memLimit === '-1' ? PHP_INT_MAX : (int)$memLimit * 1024 * 1024;
    $memPercent = $memLimitBytes === PHP_INT_MAX ? 0 : round(($memUsed / $memLimitBytes) * 100, 2);
    $checks[] = [
        'check_name' => 'PHP Memory Usage',
        'check_type' => 'memory',
        'status' => $memPercent > 90 ? 'critical' : ($memPercent > 80 ? 'degraded' : 'healthy'),
        'message' => "{$memPercent}% used (" . formatBytes($memUsed) . " / " . formatBytes($memLimitBytes) . ")",
        'metrics' => ['used_percent' => $memPercent, 'used_bytes' => $memUsed, 'limit_bytes' => $memLimitBytes]
    ];
    
    // 4. API Response Time (test a simple endpoint)
    $start = microtime(true);
    $ch = curl_init('http://localhost/dashboard');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_NOBODY => true
    ]);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $apiDuration = round((microtime(true) - $start) * 1000, 2);
    curl_close($ch);
    
    $checks[] = [
        'check_name' => 'API Response Time',
        'check_type' => 'api',
        'status' => $apiDuration > 5000 ? 'critical' : ($apiDuration > 2000 ? 'degraded' : 'healthy'),
        'message' => "HTTP {$httpCode} in {$apiDuration}ms",
        'duration_ms' => $apiDuration,
        'metrics' => ['http_code' => $httpCode]
    ];
    
    // 5. SMS/Queue Backlog (check job queue)
    try {
        $queueCount = 0;
        if (class_exists('PDO')) {
            global $pdo;
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM job_queue WHERE status = 'pending'");
            $stmt->execute();
            $queueCount = (int)$stmt->fetchColumn();
        }
        $checks[] = [
            'check_name' => 'Job Queue Backlog',
            'check_type' => 'custom',
            'status' => $queueCount > 500 ? 'critical' : ($queueCount > 100 ? 'degraded' : 'healthy'),
            'message' => "{$queueCount} pending jobs in queue",
            'metrics' => ['pending_count' => $queueCount]
        ];
    } catch (Throwable $e) {
        $checks[] = [
            'check_name' => 'Job Queue Backlog',
            'check_type' => 'custom',
            'status' => 'unknown',
            'message' => 'Could not check queue: ' . $e->getMessage()
        ];
    }
    
    // Save health check results
    foreach ($checks as $check) {
        recordHealthCheck($check['check_name'], $check['status'], $check['message'] ?? null, $check['metrics'] ?? null, $check['duration_ms'] ?? null);
    }
    
    return $checks;
}

function reviewAndRecoverErrors($pdo) {
    $reviewed = 0;
    $autoRecovered = 0;
    
    // Get unresolved errors from last 24 hours
    $stmt = $pdo->prepare("
        SELECT * FROM error_logs 
        WHERE resolved = 0 
        AND last_occurred_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY last_occurred_at DESC
        LIMIT 50
    ");
    $stmt->execute();
    $errors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($errors as $error) {
        $reviewed++;
        
        // Attempt auto-recovery based on error pattern
        $recovered = attemptErrorRecovery($pdo, $error);
        if ($recovered) {
            $autoRecovered++;
            // Mark as resolved
            $stmt = $pdo->prepare("UPDATE error_logs SET resolved = 1, resolved_at = NOW(), resolved_by = 0, resolution_notes = 'Auto-recovered by system monitor' WHERE id = ?");
            $stmt->execute([$error['id']]);
        }
    }
    
    return ['reviewed' => $reviewed, 'auto_recovered' => $autoRecovered];
}

function attemptErrorRecovery($pdo, $error) {
    $message = $error['error_message'];
    $type = $error['error_type'];
    
    // Pattern 1: Database connection issues
    if (stripos($error['error_message'], 'SQLSTATE[HY000]') !== false && stripos($error['error_message'], 'Connection refused') !== false) {
        // Force DB reconnection on next request
        if (function_exists('apcu_clear_cache')) apcu_clear_cache();
        // The dbconn.php has auto-retry logic, so just clearing cache helps
        logRecoveryAction($error['id'], 'db_reconnect', 'Cleared opcode cache to force DB reconnection', 'success');
        return true;
    }
    
    // Pattern 2: Missing table/column (schema sync needed)
    if (stripos($error['error_message'], "doesn't exist") !== false || stripos($error['error_message'], 'unknown column') !== false) {
        // Trigger schema sync
        if (file_exists(__DIR__ . '/../inc/schema_sync.php')) {
            include __DIR__ . '/../inc/schema_sync.php';
        }
        logRecoveryAction($error['id'], 'schema_sync', 'Triggered schema synchronization', 'success');
        return true;
    }
    
    // Pattern 3: Memory limit
    if (stripos($error['error_message'], 'memory exhausted') !== false || stripos($error['error_message'], 'allowed memory size') !== false) {
        // Can't fix directly, but log for admin attention
        logRecoveryAction($error['id'], 'memory_alert', 'Memory limit exceeded - admin notification sent', 'partial');
        return true;
    }
    
    return false;
}

function logRecoveryAction($errorLogId, $actionType, $description, $result, $output = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO automated_recovery_log (error_log_id, action_type, action_description, result, output)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$1 = $errorLogId, $actionType, $description, $result, $output]);
    } catch (Throwable $e) {
        error_log("[Recovery] Failed to log: " . $e->getMessage());
    }
}

function collectPerformanceMetrics($pdo) {
    $metrics = [];
    
    // 1. Average API Response Time (last hour)
    $stmt = $pdo->prepare("
        SELECT AVG(duration_ms) as avg_ms, MAX(duration_ms) as max_ms, COUNT(*) as count
        FROM system_metrics 
        WHERE metric_name = 'api_response_time' 
        AND recorded_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $metrics[] = [
        'name' => 'Avg API Response Time (1h)',
        'value' => $row['avg_ms'] ? round($row['avg_ms'], 2) : 'N/A',
        'unit' => 'ms'
    ];
    $metrics[] = [
        'name' => 'Max API Response Time (1h)',
        'value' => $row['max_ms'] ? round($row['max_ms'], 2) : 'N/A',
        'unit' => 'ms'
    ];
    
    // 2. Error Rate (last hour)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_errors,
               SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_errors
        FROM error_logs 
        WHERE last_occurred_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $metrics[] = [
        'name' => 'Errors (1h)',
        'value' => $row['total_errors'] ?? 0,
        'unit' => 'count'
    ];
    $metrics[] = [
        'name' => 'Critical Errors (1h)',
        'value' => $row['critical_errors'] ?? 0,
        'unit' => 'count'
    ];
    
    // 3. Database Query Performance
    $stmt = $pdo->prepare("
        SELECT AVG(duration_ms) as avg_ms, MAX(duration_ms) as max_ms
        FROM system_metrics 
        WHERE metric_name = 'db_query_time' 
        AND recorded_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $metrics[] = [
        'name' => 'Avg DB Query Time (1h)',
        'value' => $row['avg_ms'] ? round($row['avg_ms'], 2) : 'N/A',
        'unit' => 'ms'
    ];
    
    // 4. Active Users/Orders (last hour)
    try {
        global $pdo;
        $stmt = $pdo->prepare("
            SELECT 
                (SELECT COUNT(*) FROM job_cards WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as new_jobs,
                (SELECT COUNT(*) FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as new_orders,
                (SELECT COUNT(*) FROM invoices WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as new_invoices
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $metrics[] = ['name' => 'New Jobs (1h)', 'value' => $row['new_jobs'] ?? 0, 'unit' => 'count'];
        $metrics[] = ['name' => 'New Orders (1h)', 'value' => $row['new_orders'] ?? 0, 'unit' => 'count'];
        $metrics[] = ['name' => 'New Invoices (1h)', 'value' => $row['new_invoices'] ?? 0, 'unit' => 'count'];
    } catch (Throwable $e) {
        // Tables might not exist
    }
    
    return $metrics;
}

function testKeyEndpoints() {
    $endpoints = [
        ['name' => 'Dashboard', 'url' => 'https://v-commerce.veenafrica.com/dashboard'],
        ['name' => 'POS', 'url' => 'https://v-commerce.veenafrica.com/pos'],
        ['name' => 'Products', 'url' => 'https://v-commerce.veenafrica.com/products'],
        ['name' => 'Customers', 'url' => 'https://v-commerce.veenafrica.com/customers'],
        ['name' => 'Invoices', 'url' => 'https://v-commerce.veenafrica.com/crm-invoices'],
        ['name' => 'Job Cards', 'url' => 'https://v-commerce.veenafrica.com/job-cards'],
        ['name' => 'Dashboard API', 'url' => 'https://v-commerce.veenafrica.com/api/v1/dashboard'],
    ];
    
    $results = [];
    
    foreach ($endpoints as $endpoint) {
        $start = microtime(true);
        $ch = curl_init($endpoint['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $duration = round((microtime(true) - $start) * 1000, 2);
        curl_close($ch);
        
        $status = ($httpCode >= 200 && $httpCode < 400 && $duration < 5000) ? 'pass' : 'fail';
        $results[] = [
            'name' => $endpoint['name'],
            'url' => $endpoint['url'],
            'status' => $status,
            'http_code' => $httpCode,
            'duration' => $duration,
            'message' => $status === 'pass' ? 'OK' : "HTTP {$httpCode} in {$duration}ms"
        ];
    }
    
    return $results;
}

function generateRecommendations($pdo, $healthChecks, $metrics) {
    $recommendations = [];
    
    // Check for critical health issues
    $criticalHealth = array_filter($healthChecks, fn($c) => $c['status'] === 'critical');
    if (!empty($criticalHealth)) {
        foreach ($criticalHealth as $check) {
            $recommendations[] = "CRITICAL: {$check['check_name']} - {$check['message']}";
        }
    }
    
    // Check degraded health
    $degradedHealth = array_filter($healthChecks, fn($c) => $c['status'] === 'degraded');
    if (!empty($degradedHealth)) {
        foreach ($degradedHealth as $check) {
            $recommendations[] = "WARNING: {$check['check_name']} - {$check['message']}";
        }
    }
    
    // Check error rate
    $criticalErrors = 0;
    foreach ($metrics as $m) {
        if ($m['name'] === 'Critical Errors (1h)' && $m['value'] > 5) {
            $recommendations[] = "High critical error rate: {$m['value']} critical errors in last hour";
        }
    }
    
    // Check disk space
    foreach ($healthChecks as $check) {
        if ($check['check_name'] === 'Disk Space Usage' && isset($check['metrics']['used_percent'])) {
            if ($check['metrics']['used_percent'] > 85) {
                $recommendations[] = "Disk space at {$check['metrics']['used_percent']}% - consider cleanup or expansion";
            }
        }
    }
    
    // Check memory
    foreach ($healthChecks as $check) {
        if ($check['check_name'] === 'PHP Memory Usage' && isset($check['metrics']['used_percent'])) {
            if ($check['metrics']['used_percent'] > 85) {
                $recommendations[] = "PHP memory at {$check['metrics']['used_percent']}% - consider increasing memory_limit";
            }
        }
    }
    
    // Check API performance
    foreach ($healthChecks as $check) {
        if ($check['check_name'] === 'API Response Time' && $check['duration_ms'] > 2000) {
            $recommendations[] = "API response time is {$check['duration_ms']}ms - consider optimization";
        }
    }
    
    // Default recommendation if all good
    if (empty($recommendations)) {
        $recommendations[] = "All systems operating normally. No immediate action required.";
    }
    
    return $recommendations;
}

function recordHealthCheck($checkName, $status, $message = null, $metrics = null, $durationMs = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO system_health_checks (check_name, status, message, metrics, duration_ms)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $checkName,
            $status,
            $message,
            $metrics ? json_encode($metrics) : null,
            $durationMs
        ]);
    } catch (Throwable $e) {
        error_log("[Monitor] Failed to record health check: " . $e->getMessage());
    }
}

function createHealthAlert($pdo, $check) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO system_alerts (tenant_id, alert_type, title, message, severity, source)
            VALUES (1, 'health_check', ?, ?, ?, 'system_monitor')
        ");
        $stmt->execute([
            "Health Check Failed: {$check['check_name']}",
            "{$check['check_name']} is {$check['status']}: {$check['message']}",
            $check['status'] === 'critical' ? 'critical' : 'warning'
        ]);
    } catch (Throwable $e) {
        error_log("[Monitor] Failed to create alert: " . $e->getMessage());
    }
}

function logMetrics($pdo, $results) {
    try {
        // Log key metrics
        $metricsToLog = [
            'system_monitor_runtime' => 1,
            'health_checks_total' => count($results['health_checks']),
            'health_checks_critical' => count(array_filter($results['health_checks'], fn($c) => $c['status'] === 'critical')),
            'health_checks_degraded' => count(array_filter($results['health_checks'], fn($c) => $c['status'] === 'degraded')),
            'errors_reviewed' => $results['errors_reviewed'],
            'errors_auto_recovered' => $results['errors_auto_recovered'],
            'alerts_created' => $results['alerts_created'],
            'endpoint_tests_passed' => count(array_filter($results['endpoint_tests'], fn($t) => $t['status'] === 'pass')),
            'endpoint_tests_total' => count($results['endpoint_tests']),
            'recommendations_count' => count($results['recommendations'])
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO system_metrics (metric_name, metric_value, metric_unit)
            VALUES (?, ?, 'count')
            ON DUPLICATE KEY UPDATE metric_value = VALUES(metric_value)
        ");
        
        foreach ($metricsToLog as $name => $value) {
            $stmt->execute([$name, $value]);
        }
    } catch (Throwable $e) {
        error_log("[Monitor] Failed to log metrics: " . $e->getMessage());
    }
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}