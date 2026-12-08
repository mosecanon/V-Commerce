<?php
/**
 * V-Commerce Redis Caching Layer powered by Predis
 * High performance caching with graceful fallback & lazy connection
 */

global $redis, $redisAvailable;
$redis = null;
$redisAvailable = null; // null = uninitialized, true = connected, false = unavailable

/**
 * Lazily initialize Redis client on first actual cache call
 * Prevents 40ms+ blocking TCP connect and ping on every non-cached request
 */
function init_redis_client() {
    global $redis, $redisAvailable;
    if ($redisAvailable !== null) {
        return $redis;
    }

    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
        if (class_exists('Predis\Client')) {
            try {
                $redis = new Predis\Client([
                    'scheme' => 'tcp',
                    'host'   => '127.0.0.1',
                    'port'   => 6379,
                    'timeout'=> 0.5,
                    'read_write_timeout' => 0.5,
                ]);
                $redis->ping();
                $redisAvailable = true;
                return $redis;
            } catch (Exception $e) {
                $redisAvailable = false;
                $redis = null;
            }
        } else {
            $redisAvailable = false;
        }
    } else {
        $redisAvailable = false;
    }
    return null;
}

/**
 * Remember a value in cache, or execute the callback and store it.
 *
 * @param string   $key      Cache key
 * @param int      $ttl      Time-to-live in seconds
 * @param callable $callback Fallback closure returning the data
 * @return mixed
 */
if (!function_exists('cache_remember')) {
    function cache_remember($key, $ttl, $callback) {
        $r = init_redis_client();
        if ($r !== null) {
            try {
                $cached = $r->get($key);
                if ($cached !== null) {
                    return unserialize($cached);
                }
            } catch (Exception $e) {}
        }

        $value = $callback();

        if ($r !== null && $value !== false && $value !== null) {
            try {
                $r->setex($key, $ttl, serialize($value));
            } catch (Exception $e) {}
        }

        return $value;
    }
}

if (!function_exists('cache_forget')) {
    function cache_forget($pattern) {
        $r = init_redis_client();
        if ($r !== null) {
            try {
                if (strpos($pattern, '*') !== false) {
                    $keys = $r->keys($pattern);
                    if (!empty($keys)) {
                        $r->del($keys);
                    }
                } else {
                    $r->del([$pattern]);
                }
            } catch (Exception $e) {}
        }
    }
}

if (!function_exists('cache_is_live')) {
    function cache_is_live() {
        global $redisAvailable;
        if ($redisAvailable === null) {
            init_redis_client();
        }
        return (bool)$redisAvailable;
    }
}

if (!function_exists('get_redis_client')) {
    function get_redis_client() {
        return init_redis_client();
    }
}

if (!function_exists('cache_client')) {
    function cache_client() {
        return init_redis_client();
    }
}

if (!function_exists('cache_bump')) {
    function cache_bump($entity, $tenant_id = null) {
        $r = init_redis_client();
        if ($r !== null) {
            try {
                if ($tenant_id !== null) {
                    return $r->incr("tenant:{$tenant_id}:{$entity}:version");
                } else {
                    return $r->incr($entity);
                }
            } catch (Exception $e) {}
        }
        return 1;
    }
}

if (!function_exists('cache_get_version')) {
    function cache_get_version($entity, $tenant_id) {
        $r = init_redis_client();
        if ($r !== null) {
            try {
                $v = $r->get("tenant:{$tenant_id}:{$entity}:version");
                return $v !== null ? (int)$v : 1;
            } catch (Exception $e) {}
        }
        return 1;
    }
}

if (!function_exists('cache_get')) {
    function cache_get($key, $default = null) {
        $r = init_redis_client();
        if ($r !== null) {
            try {
                $val = $r->get($key);
                if ($val !== null) {
                    return unserialize($val);
                }
            } catch (Exception $e) {}
        }
        return $default;
    }
}

if (!function_exists('cache_set')) {
    function cache_set($key, $value, $ttl = 300) {
        $r = init_redis_client();
        if ($r !== null && $value !== null) {
            try {
                $r->setex($key, $ttl, serialize($value));
                return true;
            } catch (Exception $e) {}
        }
        return false;
    }
}

if (!function_exists('cache_delete')) {
    function cache_delete($key) {
        return cache_forget($key);
    }
}