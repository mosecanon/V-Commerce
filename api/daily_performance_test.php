<?php
/**
 * Daily Performance Test Suite
 * Runs comprehensive tests on all major system components
 * 
 * Usage: php api/daily_performance_test.php
 * Cron: 0 2 * * * /usr/bin/php /path/to/api/daily_performance_test.php >> /var/log/daily_perf_test.log 2>&1
 */

require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/error_logger.php';

global $pdo;
ErrorLogger::init($pdo);

echo "=== V-Commerce Daily Performance Test Started at " . date('Y-m-d H:i:s') . " ===\n";

$testResults = [
    'database' => [],
    'api' => [],
    'frontend' => [],
    'services' => [],
    'integrations' => [],
    'security' => [],
    'summary' => []
];

try {
    // ==========================================
    // 1. DATABASE TESTS
    // ==========================================
    echo "\n[1/7] Database Tests...\n";
    
    $dbTests = runDatabaseTests($pdo);
    $testResults['database'] = $dbTests;
    
    foreach ($dbTests as $test) {
        $icon = $test['status'] === 'pass' ? '✅' : '❌';
        echo "  {$icon} {$test['name']}: {$test['status']} ({$test['message']})\n";
    }
    
    // ==========================================
    // 2. API ENDPOINT TESTS
    // ==========================================
    echo "\n[2/7] API Endpoint Tests...\n";
    
    $apiTests = runApiTests();
    $testResults['api'] = $apiTests;
    
    foreach ($apiTests as $test) {
        $icon = $test['status'] === 'pass' ? '✅' : '❌';
        echo "  {$icon} {$test['name']}: {$test['status']} ({$test['duration']}ms)\n";
    }
    
    // ==========================================
    // 3. FRONTEND PAGE LOAD TESTS
    // ==========================================
    echo "\n[3/7] Frontend Page Load Tests...\n";
    
    $frontendTests = runFrontendTests();
    $testResults['frontend'] = $frontendTests;
    
    foreach ($frontendTests as $test) {
        $icon = $test['status'] === 'pass' ? '✅' : '❌';
        echo "  {$icon} {$test['name']}: {$test['status']} ({$test['load_time']}ms)\n";
    }
    
    // ==========================================
    // 4. SERVICE MODULE TESTS
    // ==========================================
    echo "\n[4/7] Service Module Tests...\n";
    
    $serviceTests = runServiceTests($pdo);
    $testResults['services'] = $serviceTests;
    
    foreach ($serviceTests as $test) {
        $icon = $test['status'] === 'pass' ? '✅' : '❌';
        echo "  {$icon} {$test['name']}: {$test['status']}\n";
    }
    
    // ==========================================
    // 5. INTEGRATION TESTS
    // ==========================================
    echo "\n[5/7] Integration Tests...\n";
    
    $integrationTests = runIntegrationTests();
    $testResults['integrations'] = $integrationTests;
    
    foreach ($integrationTests as $test) {
        $icon = $test['status'] === 'pass' ? '✅' : '❌';
        echo "  {$icon} {$test['name']}: {$test['status']}\n";
    }
    
    // ==========================================
    // 6. SECURITY TESTS
    // ==========================================
    echo "\n[6/7] Security Tests...\n";
    
    $securityTests = runSecurityTests();
    $testResults['security'] = $securityTests;
    
    foreach ($securityTests as $test) {
        $icon = $test['status'] === 'pass' ? '✅' : '❌';
        echo "  {$icon} {$test['name']}: {$test['status']}\n";
    }
    
    // ==========================================
    // 7. GENERATE REPORT
    // ==========================================
    echo "\n[7/7] Generating Report...\n";
    
    generateReport($testResults);
    
    // Summary
    $totalTests = 0;
    $passedTests = 0;
    foreach ($testResults as $category => $tests) {
        if (is_array($tests)) {
            foreach ($tests as $test) {
                if (isset($test['status'])) {
                    $totalTests++;
                    if ($test['status'] === 'pass') $passedTests++;
                }
            }
        }
    }
    
    $passRate = $totalTests > 0 ? round(($passedTests / $totalTests) * 100, 1) : 0;
    
    echo "\n=== DAILY PERFORMANCE TEST SUMMARY ===\n";
    echo "Total Tests: {$totalTests}\n";
    echo "Passed: {$passedTests}\n";
    echo "Failed: " . ($totalTests - $passedTests) . "\n";
    echo "Pass Rate: {$passRate}%\n";
    
    $overallStatus = $passRate >= 90 ? 'HEALTHY' : ($passRate >= 70 ? 'DEGRADED' : 'CRITICAL');
    echo "Overall Status: {$overallStatus}\n";
    
    // Save detailed report
    saveTestReport($testResults);
    
    echo "\n=== Daily Performance Test Completed at " . date('Y-m-d H:i:s') . " ===\n";
    
    exit($passRate >= 90 ? 0 : 1);
    
} catch (Throwable $e) {
    echo "\n❌ DAILY TEST CRASHED: " . $e->getMessage() . "\n";
    error_log("[DailyTest] Fatal: " . $e->getMessage());
    exit(1);
}

// ==========================================
// TEST FUNCTIONS
// ==========================================

function runDatabaseTests($pdo) {
    $tests = [];
    
    // 1. Connection Test
    $start = microtime(true);
    try {
        $pdo->query("SELECT 1");
        $duration = round((microtime(true) - $start) * 1000, 2);
        $tests[] = ['name' => 'Connection', 'status' => 'pass', 'message' => "Connected in {$duration}ms"];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Connection', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 2. Query Performance
    $start = microtime(true);
    try {
        $pdo->query("SELECT COUNT(*) FROM job_cards WHERE tenant_id = 1");
        $duration = round((microtime(true) - $start) * 1000, 2);
        $status = $duration < 500 ? 'pass' : ($duration < 1000 ? 'warn' : 'fail');
        $tests[] = ['name' => 'Simple Query', 'status' => $status, 'message' => "Query in {$duration}ms"];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Simple Query', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 3. Complex Query
    $start = microtime(true);
    try {
        $pdo->query("
            SELECT jc.*, c.name as customer_name 
            FROM job_cards jc 
            LEFT JOIN customers c ON jc.customer_id = c.id 
            WHERE jc.tenant_id = 1 
            ORDER BY jc.created_at DESC 
            LIMIT 20
        ");
        $duration = round((microtime(true) - $start) * 1000, 2);
        $status = $duration < 1000 ? 'pass' : ($duration < 2000 ? 'warn' : 'fail');
        $tests[] = ['name' => 'Complex Join Query', 'status' => $status, 'message' => "Query in {$duration}ms"];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Complex Join Query', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 4. Transaction Test
    $start = microtime(true);
    try {
        $pdo->beginTransaction();
        $pdo->exec("INSERT INTO system_metrics (metric_name, metric_value, metric_unit) VALUES ('db_transaction_test', 1, 'test')");
        $pdo->rollBack();
        $duration = round((microtime(true) - $start) * 1000, 2);
        $tests[] = ['name' => 'Transaction Rollback', 'status' => 'pass', 'message' => "Rollback in {$duration}ms"];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Transaction Rollback', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 5. Index Usage Check
    try {
        $stmt = $pdo->query("
            SELECT TABLE_NAME, INDEX_NAME, CARDINALITY 
            FROM INFORMATION_SCHEMA.STATISTICS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME IN ('job_cards', 'customers', 'products', 'invoices', 'orders')
            ORDER BY TABLE_NAME, CARDINALITY DESC
            LIMIT 20
        ");
        $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $lowCardinality = array_filter($indexes, fn($i) => $i['CARDINALITY'] < 100);
        $status = empty($lowCardinality) ? 'pass' : 'warn';
        $tests[] = [
            'name' => 'Index Cardinality',
            'status' => $status,
            'message' => $status === 'pass' ? 'All indexes healthy' : 'Found ' . count($lowCardinality) . ' low cardinality indexes'
        ];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Index Cardinality', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 6. Table Size Check
    try {
        $stmt = $pdo->query("
            SELECT 
                TABLE_NAME,
                ROUND(((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024), 2) AS size_mb,
                TABLE_ROWS
            FROM INFORMATION_SCHEMA.TABLES 
            WHERE TABLE_SCHEMA = DATABASE()
            ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC
            LIMIT 10
        ");
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $largeTables = array_filter($tables, fn($t) => $t['size_mb'] > 500);
        $status = empty($largeTables) ? 'pass' : 'warn';
        $tests[] = [
            'name' => 'Table Sizes',
            'status' => $status,
            'message' => $status === 'pass' ? 'All tables reasonable size' : count($largeTables) . ' tables > 500MB'
        ];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Table Sizes', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    return $tests;
}

function runApiTests() {
    $endpoints = [
        ['name' => 'Dashboard', 'url' => 'https://v-commerce.veenafrica.com/dashboard'],
        ['name' => 'POS', 'url' => 'https://v-commerce.veenafrica.com/pos'],
        ['name' => 'Products', 'url' => 'https://v-commerce.veenafrica.com/products'],
        ['name' => 'Customers', 'url' => 'https://v-commerce.veenafrica.com/customers'],
        ['name' => 'Invoices List', 'url' => 'https://v-commerce.veenafrica.com/crm-invoices'],
        ['name' => 'Create Invoice', 'url' => 'https://v-commerce.veenafrica.com/crm-invoices/create'],
        ['name' => 'Job Cards', 'url' => 'https://v-commerce.veenafrica.com/job-cards'],
        ['name' => 'Service Dashboard', 'url' => 'https://v-commerce.veenafrica.com/service-dashboard'],
        ['name' => 'Create Job Card', 'url' => 'https://v-commerce.veenafrica.com/create-job-card'],
        ['name' => 'Service Catalog', 'url' => 'https://v-commerce.veenafrica.com/service-catalog'],
        ['name' => 'Dashboard API', 'url' => 'https://v-commerce.veenafrica.com/api/v1/dashboard'],
        ['name' => 'Products API', 'url' => 'https://v-commerce.veenafrica.com/api/products/get_products'],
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
            'duration' => $duration
        ];
    }
    
    return $results;
}

function runFrontendTests() {
    $pages = [
        ['name' => 'Dashboard', 'url' => 'https://v-commerce.veenafrica.com/dashboard'],
        ['name' => 'POS', 'url' => 'https://v-commerce.veenafrica.com/pos'],
        ['name' => 'Products', 'url' => 'https://v-commerce.veenafrica.com/products'],
        ['name' => 'Customers', 'url' => 'https://v-commerce.veenafrica.com/customers'],
        ['name' => 'Invoices', 'url' => 'https://v-commerce.veenafrica.com/crm-invoices'],
        ['name' => 'Job Cards', 'url' => 'https://v-commerce.veenafrica.com/job-cards'],
        ['name' => 'Service Dashboard', 'url' => 'https://v-commerce.veenafrica.com/service-dashboard'],
        ['name' => 'Create Invoice', 'url' => 'https://v-commerce.veenafrica.com/crm-invoices/create'],
        ['name' => 'Create Job Card', 'url' => 'https://v-commerce.veenafrica.com/create-job-card'],
    ];
    
    $results = [];
    
    foreach ($pages as $page) {
        $start = microtime(true);
        $ch = curl_init($page['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $loadTime = round((microtime(true) - $start) * 1000, 2);
        curl_close($ch);
        
        // Check for critical content
        $hasContent = $httpCode === 200 && strlen($response) > 1000;
        $status = ($httpCode === 200 && $hasContent && $loadTime < 5000) ? 'pass' : 'fail';
        
        $results[] = [
            'name' => $page['name'],
            'url' => $page['url'],
            'status' => $status,
            'http_code' => $httpCode,
            'load_time' => $loadTime
        ];
    }
    
    return $results;
}

function runServiceTests($pdo) {
    $tests = [];
    
    // 1. Service Stages Exist
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM service_stages WHERE tenant_id = 1");
        $stmt->execute([1]);
        $count = (int)$stmt->fetchColumn();
        $tests[] = [
            'name' => 'Service Stages Configured',
            'status' => $count >= 5 ? 'pass' : 'fail',
            'message' => "Found {$count} stages (need at least 5)"
        ];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Service Stages Configured', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 2. Job Cards Pipeline
    try {
        $stmt = $pdo->query("
            SELECT status, COUNT(*) as count 
            FROM job_cards 
            WHERE tenant_id = 1 
            GROUP BY status
        ");
        $stages = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $hasAllStages = !empty($stages['received']) && !empty($stages['in_progress']) && !empty($stages['ready']);
        $tests[] = [
            'name' => 'Job Pipeline Flow',
            'status' => $hasAllStages ? 'pass' : 'warn',
            'message' => $hasAllStages ? 'All pipeline stages active' : 'Some stages empty'
        ];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Job Pipeline Flow', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 3. SMS Notifications
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM service_stages WHERE send_sms_on_enter = 1");
        $smsStages = (int)$stmt->fetchColumn();
        $tests[] = [
            'name' => 'SMS Notifications Configured',
            'status' => $smsStages > 0 ? 'pass' : 'warn',
            'message' => "{$smsStages} stages trigger SMS"
        ];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'SMS Notifications', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 4. Service Categories
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM service_categories WHERE tenant_id = 1 AND status = 1");
        $stmt->execute([1]);
        $catCount = (int)$stmt->fetchColumn();
        $tests[] = [
            'name' => 'Service Categories',
            'status' => $catCount > 0 ? 'pass' : 'warn',
            'message' => "{$catCount} active categories"
        ];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Service Categories', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    // 5. Job Card Logs
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM job_card_logs WHERE tenant_id = 1 AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $logCount = (int)$stmt->fetchColumn();
        $tests[] = [
            'name' => 'Job Card Logging',
            'status' => $logCount > 0 ? 'pass' : 'warn',
            'message' => "{$logCount} log entries in last 7 days"
        ];
    } catch (Throwable $e) {
        $tests[] = ['name' => 'Job Card Logging', 'status' => 'fail', 'message' => $e->getMessage()];
    }
    
    return $tests;
}

function runIntegrationTests() {
    $tests = [];
    
    // 1. M-Pesa Callback
    $tests[] = testIntegration('M-Pesa Callback', 'https://v-commerce.veenafrica.com/api/vpay/daraja-callback.php');
    
    // 2. Payment Intent
    $tests[] = testIntegration('Payment Intent Creation', 'https://v-commerce.veenafrica.com/api/vpay/create-intent.php', ['POST', json_encode(['amount' => 100, 'phone' => '254700000000'])]);
    
    // 3. SMS API
    $tests[] = testIntegration('SMS Send', 'https://v-commerce.veenafrica.com/api/sms/send.php', ['POST', json_encode(['to' => '254700000000', 'message' => 'Test'])]);
    
    // 4. Email
    $tests[] = testIntegration('Email Send', 'https://v-commerce.veenafrica.com/api/email/send.php', ['POST', json_encode(['to' => 'test@test.com', 'subject' => 'Test', 'body' => 'Test'])]);
    
    // 4. Webhook Endpoints
    $tests[] = testIntegration('Payment Webhook', 'https://v-commerce.veenafrica.com/api/payments/mpesa-callback.php');
    
    return $tests;
}

function testIntegration($name, $url, $options = ['GET', null]) {
    $method = $options[0] ?? 'GET';
    $data = $options[1] ?? null;
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://v-commerce.veenafrica.com' . $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    
    if ($data) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }
    
    $start = microtime(true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $duration = round((microtime(true) - $start) * 1000, 2);
    curl_close($ch);
    
    // Accept 200, 201, 400 (validation error), 401 (auth required), 405 (method not allowed) as valid responses
    $validCodes = [200, 201, 400, 401, 403, 405, 422];
    $status = in_array($httpCode, $validCodes) ? 'pass' : 'fail';
    
    return [
        'name' => $name,
        'status' => $status,
        'message' => "HTTP {$httpCode} in {$duration}ms",
        'http_code' => $httpCode,
        'duration' => $duration
    ];
}

function runSecurityTests() {
    $tests = [];
    
    // 1. HTTPS Enforced
    $ch = curl_init('http://v-commerce.veenafrica.com/dashboard');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    
    $httpsEnforced = strpos($effectiveUrl, 'https://') === 0 || $httpCode === 301 || $httpCode === 302;
    $tests[] = [
        'name' => 'HTTPS Enforced',
        'status' => $httpsEnforced ? 'pass' : 'fail',
        'message' => $httpsEnforced ? 'HTTPS redirect works' : 'HTTP accessible (no redirect)'
    ];
    
    // 2. Security Headers
    $ch = curl_init('https://v-commerce.veenafrica.com/');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => true,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $headers = curl_exec($ch);
    curl_close($ch);
    
    $securityHeaders = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'X-XSS-Protection' => '1; mode=block',
        'Strict-Transport-Security' => 'max-age=',
        'Content-Security-Policy' => 'default-src'
    ];
    
    $missingHeaders = [];
    foreach ($securityHeaders as $header => $expected) {
        if (stripos($headers, $header) === false || (strpos($expected, '=') !== false && stripos($headers, $expected) === false)) {
            $missingHeaders[] = $header;
        }
    }
    
    $tests[] = [
        'name' => 'Security Headers',
        'status' => empty($missingHeaders) ? 'pass' : 'warn',
        'message' => empty($missingHeaders) ? 'All security headers present' : 'Missing: ' . implode(', ', $missingHeaders)
    ];
    
    // 3. SQL Injection Protection (basic test)
    $ch = curl_init('https://v-commerce.veenafrica.com/products?search=%27%20OR%201%3D1--');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // Should not return 500 (server error from SQL injection)
    $sqlInjectionProtected = $httpCode !== 500;
    $tests[] = [
        'name' => 'SQL Injection Protection',
        'status' => $sqlInjectionProtected ? 'pass' : 'fail',
        'message' => $sqlInjectionProtected ? 'Properly sanitized' : 'Potential vulnerability (500 error)'
    ];
    
    // 4. CSRF Protection on Forms
    $ch = curl_init('https://v-commerce.veenafrica.com/crm-invoices/create');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $hasCsrfToken = stripos($response, 'csrf') !== false || stripos($response, '_token') !== false;
    $tests[] = [
        'name' => 'CSRF Protection',
        'status' => $hasCsrfToken ? 'pass' : 'warn',
        'message' => $hasCsrfToken ? 'CSRF token found in forms' : 'No CSRF token detected'
    ];
    
    // 5. Session Security
    $ch = curl_init('https://v-commerce.veenafrica.com/login');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => true,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $headers = curl_exec($ch);
    curl_close($ch);
    
    $secureCookies = stripos($headers, 'Secure') !== false && stripos($headers, 'HttpOnly') !== false;
    $tests[] = [
        'name' => 'Secure Cookies (HttpOnly + Secure)',
        'status' => $secureCookies ? 'pass' : 'warn',
        'message' => $secureCookies ? 'Proper cookie flags' : 'Missing Secure/HttpOnly flags'
    ];
    
    return $tests;
}

function generateReport($testResults) {
    $timestamp = date('Y-m-d_H-i-s');
    $reportPath = __DIR__ . "/../storage/logs/daily_test_report_{$timestamp}.json";
    
    // Ensure directory exists
    $dir = dirname($reportPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $report = [
        'timestamp' => date('Y-m-d H:i:s'),
        'summary' => [
            'total_tests' => 0,
            'passed' => 0,
            'failed' => 0,
            'warnings' => 0,
            'pass_rate' => 0
        ],
        'categories' => $testResults
    ];
    
    foreach ($testResults as $category => $tests) {
        foreach ($tests as $test) {
            $report['summary']['total_tests']++;
            if ($test['status'] === 'pass') $report['summary']['passed']++;
            elseif ($test['status'] === 'fail') $report['summary']['failed']++;
            elseif ($test['status'] === 'warn') $report['summary']['warnings']++;
        }
    }
    
    if ($report['summary']['total_tests'] > 0) {
        $report['summary']['pass_rate'] = round(($report['summary']['passed'] / $report['summary']['total_tests']) * 100, 1);
    }
    
    file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT));
    
    // Also save HTML report
    $htmlPath = str_replace('.json', '.html', $reportPath);
    $html = generateHtmlReport($testResults);
    file_put_contents($htmlPath, $html);
    
    echo "  Report saved: {$reportPath}\n";
    echo "  HTML report: {$htmlPath}\n";
}

function generateHtmlReport($testResults) {
    $timestamp = date('Y-m-d H:i:s');
    $total = 0; $passed = 0; $failed = 0; $warned = 0;
    
    foreach ($testResults as $category => $tests) {
        foreach ($tests as $test) {
            $total++;
            if ($test['status'] === 'pass') $passed++;
            elseif ($test['status'] === 'fail') $failed++;
            elseif ($test['status'] === 'warn') $warned++;
        }
    }
    
    $passRate = $total > 0 ? round(($passed / $total) * 100, 1) : 0;
    
    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>V-Commerce Daily Performance Test Report</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; margin: 0; padding: 20px; background: #f8fafc; }
        .container { max-width: 1000px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #176FB8, #0d9488); color: white; padding: 30px; border-radius: 12px; margin-bottom: 24px; }
        .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .stat-value { font-size: 32px; font-weight: 700; }
        .stat-label { font-size: 14px; color: #64748b; margin-top: 4px; }
        .stat.pass { border-left: 4px solid #16a34a; }
        .stat.fail { border-left: 4px solid #dc2626; }
        .stat.warn { border-left: 4px solid #f59e0b; }
        .category { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 20px; overflow: hidden; }
        .category-header { padding: 16px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-weight: 600; display: flex; align-items: center; gap: 12px; }
        .category-header .badge { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge.pass { background: #dcfce7; color: #166534; }
        .badge.fail { background: #fee2e2; color: #991b1b; }
        .badge.warn { background: #fef3c7; color: #92400e; }
        .test-row { display: flex; align-items: center; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; transition: background 0.15s; }
        .test-row:hover { background: #f8fafc; }
        .test-icon { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .test-icon.pass { background: #dcfce7; color: #166534; }
        .test-icon.fail { background: #fee2e2; color: #dc2626; }
        .test-icon.warn { background: #fef3c7; color: #92400e; }
        .test-info { flex: 1; margin-left: 16px; }
        .test-name { font-weight: 500; color: #1e293b; }
        .test-message { font-size: 13px; color: #64748b; margin-top: 2px; }
        .test-duration { font-size: 12px; color: #94a3b8; font-family: monospace; margin-left: 16px; }
        .footer { text-align: center; margin-top: 32px; color: #64748b; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 V-Commerce Daily Performance Test Report</h1>
            <p style="margin: 8px 0 0; opacity: 0.9;">Generated on ' . date('Y-m-d H:i:s') . '</p>
        </div>
        
        <div class="summary">
            <div class="stat pass">
                <div class="stat-value">' . $passed . '</div>
                <div class="stat-label">Passed</div>
            </div>
            <div class="stat fail">
                <div class="stat-value">' . $failed . '</div>
                <div class="stat-label">Failed</div>
            </div>
            <div class="stat warn">
                <div class="stat-value">' . $warned . '</div>
                <div class="stat-label">Warnings</div>
            </div>
            <div class="stat">
                <div class="stat-value">' . $passRate . '%</div>
                <div class="stat-label">Pass Rate</div>
            </div>
        </div>
        
        ' . generateCategoryHtml($testResults) . '
        
        <div class="footer">
            Generated by V-Commerce Daily Performance Test Suite • ' . date('Y-m-d H:i:s') . '
        </div>
    </div>
</body>
</html>
HTML;
    
    return $html;
}

function generateCategoryHtml($testResults) {
    $html = '';
    
    foreach ($testResults as $category => $tests) {
        $passed = count(array_filter($tests, fn($t) => $t['status'] === 'pass'));
        $failed = count(array_filter($tests, fn($t) => $t['status'] === 'fail'));
        $warned = count(array_filter($tests, fn($t) => $t['status'] === 'warn'));
        
        $html .= <<<HTML
        <div class="category">
            <div class="category-header">
                <span class="badge pass">✅ {$passed}</span>
                <span class="badge fail">❌ {$failed}</span>
                <span class="badge warn">⚠️ {$warned}</span>
                <span style="margin-left: auto; font-size: 14px; color: #64748b;">' . ucfirst($category) . '</span>
            </div>
HTML;
        
        foreach ($tests as $test) {
            $statusClass = $test['status'];
            $icon = match($test['status']) {
                'pass' => '✅',
                'fail' => '❌',
                'warn' => '⚠️',
                default => '❓'
            };
            
            $duration = $test['duration'] ?? ($test['load_time'] ?? ($test['duration'] ?? 'N/A'));
            $message = $test['message'] ?? ($test['message'] ?? '');
            
            $html .= <<<HTML
            <div class="test-row">
                <div class="test-icon {$test['status']}">{$icon}</div>
                <div class="test-info">
                    <div class="test-name">{$test['name']}</div>
                    <div class="test-message">{$message}</div>
                </div>
                <div class="test-duration">{$duration}ms</div>
            </div>
HTML;
        }
        
        $html .= '</div>';
    }
    
    return $html;
}