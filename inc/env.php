<?php
/**
 * Environment Configuration Loader
 */

class Environment {
    private static $loaded = false;
    
    /**
     * Load environment variables
     */
    public static function load($path = null): void {
        if (self::$loaded) {
            return;
        }
        
        if ($path === null) {
            $path = dirname(__DIR__) . '/.env';
        }
        
        if (file_exists($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            foreach ($lines as $line) {
                // Skip comments
                if (strpos(trim($line), '#') === 0) {
                    continue;
                }
                
                // Parse key=value
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    
                    // Remove quotes if present
                    if (preg_match('/^(["\'])(.*)\1$/', $value, $matches)) {
                        $value = $matches[2];
                    }
                    
                    // Set environment variable (putenv may be disabled on some hosts)
                    if (function_exists('putenv')) {
                        @putenv("$key=$value");
                    }
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
        
        self::$loaded = true;
    }
    
    /**
     * Get environment variable
     */
    public static function get($key, $default = null) {
        self::load();
        
        // Check $_ENV/$_SERVER first (works even when putenv is disabled)
        if (isset($_ENV[$key])) {
            $value = $_ENV[$key];
        } elseif (isset($_SERVER[$key])) {
            $value = $_SERVER[$key];
        } else {
            $value = getenv($key);
            if ($value === false) {
                return $default;
            }
        }
        
        // Convert string booleans
        if (strtolower($value) === 'true') {
            return true;
        }
        if (strtolower($value) === 'false') {
            return false;
        }
        
        // Convert numeric strings
        if (is_numeric($value)) {
            if (strpos($value, '.') !== false) {
                return (float) $value;
            }
            return (int) $value;
        }
        
        return $value;
    }
    
    /**
     * Check if environment is production
     */
    public static function isProduction(): bool {
        return self::get('APP_ENV') === 'production';
    }
    
    /**
     * Check if debugging is enabled
     */
    public static function isDebug(): bool {
        return self::get('APP_DEBUG') === true;
    }
}