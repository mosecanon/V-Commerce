<?php
/**
 * Cron Setup Script for V-Commerce Monitoring System
 * Run once to install cron jobs for monitoring and daily tests
 * 
 * Usage: php api/setup_cron.php
 */

echo "=== V-Commerce Cron Setup ===\n\n";

$phpPath = PHP_BINARY;
$projectRoot = realpath(__DIR__ . '/..');
$monitorScript = $projectRoot . '/api/system_monitor.php';
$dailyTestScript = $projectRoot . '/api/daily_performance_test.php';

echo "Project Root: {$projectRoot}\n";
echo "PHP Binary: {$phpPath}\n\n";

$cronEntries = [
    // System monitor every 2 hours
    "0 */2 * * * {$phpPath} {$monitorScript} >> /var/log/vcommerce_monitor.log 2>&1",
    
    // Daily performance test at 2 AM
    "0 2 * * * {$phpPath} {$dailyTestScript} >> /var/log/vcommerce_daily_test.log 2>&1",
    
    // Daily cleanup of old logs (keep 30 days)
    "0 3 * * * find /www/wwwroot/v-commerce.veenafrica.com/storage/logs -name '*.log' -mtime +30 -delete 2>/dev/null",
    
    // Weekly database optimization (Sunday 4 AM)
    "0 4 * * 0 /usr/bin/mysqlcheck -o --all-databases -u root 2>/dev/null || true",
];

echo "=== Proposed Cron Entries ===\n\n";
foreach ($cronEntries as $entry) {
    echo "{$entry}\n";
}

echo "\n";
echo "=== Installation Options ===\n\n";

$install = readline("Install these cron entries? (y/N): ");

if (strtolower($install) === 'y') {
    // Get current crontab
    $output = [];
    exec('crontab -l 2>/dev/null', $output);
    $currentCron = implode("\n", $output);
    
    // Remove any existing vcommerce entries
    $lines = explode("\n", $currentCron);
    $filtered = array_filter($lines, function($line) {
        return strpos($line, 'vcommerce') === false && 
               strpos($line, 'system_monitor') === false &&
               strpos($line, 'daily_performance') === false;
    });
    
    // Add new entries
    $newCron = implode("\n", array_filter(array_merge($filtered, $cronEntries))) . "\n";
    
    // Write new crontab
    $tmpFile = tempnam('/tmp', 'cron_');
    file_put_contents($tmpFile, $newCron);
    exec("crontab {$tmpFile} 2>&1", $output, $returnCode);
    unlink($tmpFile);
    
    if ($returnCode === 0) {
        echo "\n✅ Cron entries installed successfully!\n\n";
        echo "Current crontab:\n";
        system('crontab -l');
    } else {
        echo "\n❌ Failed to install cron. Try running manually:\n";
        echo "crontab -e\n\nThen add these lines:\n\n";
        foreach ($cronEntries as $entry) {
            echo "{$entry}\n";
        }
    }
} else {
    echo "\nSkipped installation. To install manually, run:\n";
    echo "crontab -e\n\nThen add:\n\n";
    foreach ($cronEntries as $entry) {
        echo "{$entry}\n";
    }
}

echo "\n=== Log Rotation Setup ===\n";
echo "Add to /etc/logrotate.d/vcommerce:\n\n";
$logrotateConfig = <<<CONFIG
/var/log/vcommerce_monitor.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
}

/var/log/vcommerce_daily_test.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
}
CONFIG;

echo $logrotateConfig;

echo "\n=== Systemd Service (Alternative to Cron) ===\n";
echo "For more robust monitoring, create a systemd service:\n\n";
$serviceConfig = <<<CONFIG
# /etc/systemd/system/vcommerce-monitor.service
[Unit]
Description=V-Commerce System Monitor
After=network.target mysql.service

[Service]
Type=oneshot
ExecStart=/usr/bin/php /www/wwwroot/v-commerce.veenafrica.com/api/system_monitor.php
User=www-data
WorkingDirectory=/www/wwwroot/v-commerce.veenafrica.com

# /etc/systemd/system/vcommerce-monitor.timer
[Unit]
Description=Run V-Commerce Monitor every 2 hours
Requires=vcommerce-monitor.service

[Timer]
OnCalendar=*:0/2
Persistent=true

[Install]
WantedBy=timers.target
CONFIG;

echo $serviceConfig;

echo "\n=== Setup Complete ===\n";
echo "Next steps:\n";
echo "1. Run the cron setup: php api/setup_cron.php\n";
echo "2. Test monitor: php api/system_monitor.php\n";
echo "3. Test daily test: php api/daily_performance_test.php\n";
echo "3. Check logs: tail -f /var/log/vcommerce_monitor.log\n";