<?php
/**
 * Error Logger & System Monitoring Handler
 * Provides centralized error logging, system monitoring, and automated recovery
 */

if (!defined('VCOMMERCE_ERROR_LOGGER')) {
    define('VCOMMERCE_ERROR_LOGGER', true);
}

class ErrorLogger {
    private static $pdo = null;
    private static $initialized = false;

    /**
     * Initialize the logger with PDO connection
     */
    public static function init($pdo = null) {
        if (self::$initialized) return;
        
        if ($pdo) {
            self::$pdo = $pdo;
        } else {
            global $pdo;
            if (isset($pdo) && $pdo instanceof PDO) {
                self::$pdo = $pdo;
            }
        }
        self::$initialized = true;
    }

    /**
     * Log an error with full context
     */
    public static function log($error, $context = []) {
        if (!self::$pdo) {
            self::init();
        }
        
        if (!self::$pdo) {
            // Fallback to error_log if no DB connection
            error_log("[ErrorLogger] " . json_encode(array_merge(['error' => $error], $context)));
            return false;
        }

        try {
            $tenant_id = $context['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 1);
            $user_id = $context['user_id'] ?? ($_SESSION['uid'] ?? null);
            
            // Extract error details
            $error_type = $context['type'] ?? 'Exception';
            $error_message = $error instanceof Throwable ? $error->getMessage() : (string)$error;
            $error_code = $error instanceof Throwable ? $error->getCode() : ($context['code'] ?? null);
            $file = $context['file'] ?? ($error instanceof Throwable ? $error->getFile() : null);
            $line = $context['line'] ?? ($error instanceof Throwable ? $error->getLine() : null);
            $trace = $error instanceof Throwable ? $error->getTraceAsString() : ($context['trace'] ?? null);
            
            // Request context
            $request_url = $context['url'] ?? ($_SERVER['REQUEST_URI'] ?? null);
            $request_method = $context['method'] ?? ($_SERVER['REQUEST_METHOD'] ?? null);
            $request_data = !empty($context['data']) ? $context['data'] : 
                           (!empty($_POST) ? $_POST : (!empty($_GET) ? $_GET : null));
            $request_data_json = $request_data ? json_encode($request_data) : null;
            
            // Client context
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
            
            // Determine severity
            $severity = self::determineSeverity($error, $context);
            
            // Check if this error already exists (for deduplication)
            $error_hash = md5($error_type . '|' . $error_message . '|' . $file . '|' . $line);
            
            $stmt = self::$pdo->prepare("
                INSERT INTO `error_logs` 
                (`tenant_id`, `error_type`, `error_message`, `error_code`, `file`, `line`, `trace`,
                 `request_url`, `request_method`, `request_data`, `user_id`, `user_agent`, `ip_address`,
                 `severity`, `first_occurred_at`, `last_occurred_at`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE 
                    `occurrence_count` = `occurrence_count` + 1,
                    `last_occurred_at` = NOW(),
                    `trace` = VALUES(`trace`),
                    `request_data` = VALUES(`request_data`)
            ");
            
            $stmt->execute([
                $tenant_id,
                $error_type,
                $error_message,
                $error_code,
                $file,
                $line,
                $trace,
                $request_url,
                $request_method,
                $request_data_json,
                $user_id,
                $user_agent,
                $ip_address,
                $severity
            ]);
            
            $error_log_id = self::$pdo->lastInsertId();
            
            // Trigger alert for critical errors
            if (in_array($severity, ['error', 'critical'])) {
                self::createAlert($tenant_id, $severity, $error_message, $context);
            }
            
            // Attempt automated recovery for known error patterns
            self::attemptAutoRecovery($error_log_id, $error, $context);
            
            return $error_log_id;
            
        } catch (Throwable $e) {
            // Fallback to error_log
            error_log("[ErrorLogger] Failed to log to DB: " . $e->getMessage());
            error_log("[ErrorLogger] Original error: " . ($error instanceof Throwable ? $error->getMessage() : (string)$error));
            return false;
        }
    }
    
    /**
     * Determine error severity based on error type and context
     */
    private static function determineSeverity($error, $context) {
        if ($error instanceof Throwable) {
            $class = get_class($error);
            $message = $error->getMessage();
            
            // Critical errors
            if (strpos($class, 'PDOException') !== false) return 'critical';
            if (strpos($class, 'ErrorException') !== false) return 'critical';
            if (strpos($message, 'SQLSTATE') !== false) return 'critical';
            if (strpos($message, 'Connection refused') !== false) return 'critical';
            if (strpos($message, 'Connection timed out') !== false) return 'critical';
            
            // Warnings
            if (strpos($class, 'Warning') !== false) return 'warning';
            if (strpos($class, 'Notice') !== false) return 'info';
        }
        
        // Check context for severity hints
        if (!empty($context['severity'])) {
            return $context['severity'];
        }
        
        return 'error';
    }
    
    /**
     * Create system alert for critical errors
     */
    private static function createAlert($tenant_id, $severity, $message, $context) {
        if (!self::$pdo) return;
        
        try {
            $title = "Error Alert: " . ($context['type'] ?? 'Exception');
            $message_text = "Severity: " . strtoupper($severity) . "\n" . $context['file'] ?? '' . ":" . ($context['line'] ?? '') . "\n\n" . $message;
            
            $stmt = self::$pdo->prepare("
                INSERT INTO `system_alerts` 
                (`tenant_id`, `alert_type`, `title`, `message`, `severity`, `source`)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $tenant_id,
                'error',
                $title,
                $message_text,
                $severity,
                $context['file'] ?? 'unknown'
            ]);
        } catch (Throwable $e) {
            error_log("[ErrorLogger] Failed to create alert: " . $e->getMessage());
        }
    }
    
    /**
     * Attempt automated recovery for known error patterns
     */
    private static function attemptAutoRecovery($error_log_id, $error, $context) {
        if (!self::$pdo) return;
        
        try {
            $error_message = $error instanceof Throwable ? $error->getMessage() : (string)$error;
            $action_taken = null;
            $result = 'failed';
            $output = null;
            
            // Pattern: Database connection issues
            if (stripos($error_message, 'SQLSTATE[HY000]') !== false && stripos($error_message, 'Connection refused') !== false) {
                // Try to reconnect
                global $pdo;
                if (isset($pdo)) {
                    try {
                        $pdo = null; // Force reconnection
                        // The next request will trigger reconnection via dbconn.php
                        $action_taken = 'Triggered database reconnection';
                        $result = 'success';
                    } catch (Throwable $e) {
                        $output = $e->getMessage();
                    }
                }
            }
            // Pattern: Disk space issues
            elseif (stripos($error_message, 'disk full') !== false || stripos($error_message, 'no space left') !== false) {
                $action_taken = 'Disk space alert sent to administrators';
                $result = 'partial';
            }
            // Pattern: Memory issues
            elseif (stripos($error_message, 'memory exhausted') !== false || stripos($error_message, 'out of memory') !== false) {
                $action_taken = 'Memory limit alert sent; consider increasing PHP memory_limit';
                $result = 'partial';
            }
            
            if ($action_taken) {
                $stmt = self::$pdo->prepare("
                    INSERT INTO `automated_recovery_log` 
                    (`error_log_id`, `action_type`, `action_description`, `result`, `output`)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $error_log_id,
                    'auto_recovery',
                    $action_taken,
                    $result,
                    $output
                ]);
            }
        } catch (Throwable $e) {
            error_log("[ErrorLogger] Auto-recovery failed: " . $e->getMessage());
        }
    }
    
    /**
     * Log a custom event/metric
     */
    public static function logMetric($name, $value, $unit = null, $tags = []) {
        if (!self::$pdo) self::init();
        if (!self::$pdo) return false;
        
        try {
            $stmt = self::$pdo->prepare("
                INSERT INTO `system_metrics` (`metric_name`, `metric_value`, `metric_unit`, `tags`)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $name,
                $value,
                $unit,
                empty($tags) ? null : json_encode($tags)
            ]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
    
    /**
     * Record a system health check result
     */
    public static function recordHealthCheck($check_name, $status, $message = null, $metrics = [], $duration_ms = null) {
        if (!self::$pdo) self::init();
        if (!self::$pdo) return false;
        
        try {
            $stmt = self::$pdo->prepare("
                INSERT INTO `system_health_checks` 
                (`check_name`, `status`, `message`, `metrics`, `duration_ms`)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $check_name,
                $status,
                $message,
                empty($metrics) ? null : json_encode($metrics),
                $duration_ms
            ]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

/**
 * Global error handler - catches unhandled exceptions and errors
 */
function vcommerce_error_handler($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false; // Not reported
    }
    
    ErrorLogger::log(new ErrorException($errstr, 0, $errno, $errfile, $errline), [
        'type' => 'PHP Error',
        'severity' => in_array($errno, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR]) ? 'critical' : 'error'
    ]);
    
    return false; // Don't execute internal handler
}

function vcommerce_exception_handler($exception) {
    ErrorLogger::log($exception, [
        'type' => get_class($exception),
        'severity' => 'critical'
    ]);
    
    // Don't expose stack trace in production
    if (defined('APP_ENV') && getenv('APP_ENV') === 'production') {
        // Log only, don't display
    } else {
        // Display in development
        echo "<pre>";
        echo "Uncaught Exception: " . get_class($exception) . "\n";
        echo "Message: " . $exception->getMessage() . "\n";
        echo "File: " . $exception->getFile() . ":" . $exception->getLine() . "\n";
        echo "Trace:\n" . $exception->getTraceAsString() . "\n";
        echo "</pre>";
    }
}

function vcommerce_shutdown_handler() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
        ErrorLogger::log(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']), [
            'type' => 'Fatal Error',
            'severity' => 'critical'
        ]);
    }
}

// Register handlers if not already registered
if (!defined('VCOMMERCE_HANDLERS_REGISTERED')) {
    define('VCOMMERCE_HANDLERS_REGISTERED', true);
    set_error_handler('vcommerce_error_handler');
    set_exception_handler('vcommerce_exception_handler');
    register_shutdown_function('vcommerce_shutdown_handler');
}