<?php
/**
 * Helper Functions and Constants
 *
 * @package IPInsight
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get plugin instance
 */
function ipinsight() {
    try {
        return IPInsight\Plugin::get_instance();
    } catch (\Exception $e) {
        error_log('IP Insight: Failed to get plugin instance: ' . $e->getMessage());
        return null;
    }
}

/**
 * Log message
 */
function ipinsight_log($message, $level = 'info', $context = []) {
    $plugin = ipinsight();
    if ($plugin) {
        $logger = $plugin->get_service('logger');
        if ($logger) {
            $logger->log($level, $message, $context);
            return;
        }
    }

    // Fallback to WordPress error log for critical messages
    if (in_array($level, ['emergency', 'alert', 'critical', 'error'])) {
        error_log('[IP Insight] ' . $level . ': ' . $message);
    }
}

/**
 * Validate IP address
 */
function ipinsight_is_valid_ip($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP) !== false;
}

/**
 * Check if IP is private
 */
function ipinsight_is_private_ip($ip) {
    return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}

/**
 * Convert IP to integer (IPv4 only)
 */
function ipinsight_ip_to_int($ip) {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return ip2long($ip);
    }
    return false;
}

/**
 * Convert IPv6 to binary
 */
function ipinsight_ipv6_to_bin($ip) {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return inet_pton($ip);
    }
    return false;
}

/**
 * Get IP version
 */
function ipinsight_get_ip_version($ip) {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return 4;
    } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return 6;
    }
    return false;
}

/**
 * Sanitize IP input
 */
function ipinsight_sanitize_ip($ip) {
    return sanitize_text_field(trim($ip));
}

/**
 * Get client IP address
 */
function ipinsight_get_client_ip() {
    $ip_keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];

    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = sanitize_text_field($_SERVER[$key]);
            // Handle comma-separated IPs (X-Forwarded-For)
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            if (ipinsight_is_valid_ip($ip)) {
                return $ip;
            }
        }
    }

    return '127.0.0.1';
}

/**
 * Format bytes to human readable
 */
function ipinsight_format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];

    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }

    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Check if rate limit exceeded
 */
function ipinsight_check_rate_limit($key, $limit = 60, $window = 60) {
    $transient_key = 'ipinsight_rate_' . md5($key);
    $requests = get_transient($transient_key);

    if ($requests === false) {
        set_transient($transient_key, 1, $window);
        return false;
    }

    if ($requests >= $limit) {
        return true;
    }

    set_transient($transient_key, $requests + 1, $window);
    return false;
}

/**
 * Get database file path
 */
function ipinsight_get_db_path() {
    $db_path = IPINSIGHT_DB_PATH;
    $db_dir = dirname($db_path);

    if (!file_exists($db_dir)) {
        wp_mkdir_p($db_dir);
    }

    return $db_path;
}

/**
 * Create database directory with security
 */
function ipinsight_secure_db_directory() {
    $db_dir = dirname(IPINSIGHT_DB_PATH);

    if (!file_exists($db_dir)) {
        wp_mkdir_p($db_dir);
    }

    // Create .htaccess to deny access
    $htaccess_file = $db_dir . '/.htaccess';
    if (!file_exists($htaccess_file)) {
        $htaccess_content = "# IP Insight Database Protection\nDeny from all";
        file_put_contents($htaccess_file, $htaccess_content);
    }

    // Create index.php to prevent directory listing
    $index_file = $db_dir . '/index.php';
    if (!file_exists($index_file)) {
        file_put_contents($index_file, '<?php // Silence is golden');
    }
}

/**
 * Get plugin option with default
 */
function ipinsight_get_option($key, $default = null) {
    $options = get_option('ipinsight_options', []);
    return isset($options[$key]) ? $options[$key] : $default;
}

/**
 * Get all plugin options
 */
function ipinsight_get_options() {
    return get_option('ipinsight_options', []);
}

/**
 * Update plugin option
 */
function ipinsight_update_option($key, $value) {
    $options = get_option('ipinsight_options', []);
    $options[$key] = $value;
    return update_option('ipinsight_options', $options);
}

/**
 * Delete plugin option
 */
function ipinsight_delete_option($key) {
    $options = get_option('ipinsight_options', []);
    if (isset($options[$key])) {
        unset($options[$key]);
        return update_option('ipinsight_options', $options);
    }
    return false;
}

/**
 * Check if debug mode is enabled
 */
function ipinsight_is_debug() {
    return defined('IPINSIGHT_DEBUG') && IPINSIGHT_DEBUG;
}

/**
 * Get current timestamp
 */
function ipinsight_time() {
    return current_time('timestamp', true);
}

/**
 * Format timestamp for display
 */
function ipinsight_format_time($timestamp, $format = null) {
    if ($format === null) {
        $format = get_option('date_format') . ' ' . get_option('time_format');
    }
    return wp_date($format, $timestamp);
}

/**
 * Constants for plugin
 */
define('IPINSIGHT_API_NAMESPACE', 'ipinsight/v1');
define('IPINSIGHT_CACHE_GROUP', 'ip_insight');
define('IPINSIGHT_MIN_PHP_VERSION', '8.0');
define('IPINSIGHT_MIN_WP_VERSION', '5.9');

// Database table names
define('IPINSIGHT_TABLE_IP_DATA', 'ipinsight_ip_data');
define('IPINSIGHT_TABLE_IP_RANGE', 'ipinsight_ip_range');
define('IPINSIGHT_TABLE_SOURCES', 'ipinsight_sources');
define('IPINSIGHT_TABLE_PROVIDERS', 'ipinsight_providers');
define('IPINSIGHT_TABLE_JOBS', 'ipinsight_jobs');
define('IPINSIGHT_TABLE_STATS', 'ipinsight_stats_daily');
define('IPINSIGHT_TABLE_RATE_LIMITS', 'ipinsight_rate_limits');
define('IPINSIGHT_TABLE_CACHE', 'ipinsight_cache');

// Job types
define('IPINSIGHT_JOB_INGEST', 'ingest');
define('IPINSIGHT_JOB_ENRICH', 'enrich');
define('IPINSIGHT_JOB_VACUUM', 'vacuum');
define('IPINSIGHT_JOB_CLEANUP', 'cleanup');

// Job statuses
define('IPINSIGHT_JOB_PENDING', 'pending');
define('IPINSIGHT_JOB_RUNNING', 'running');
define('IPINSIGHT_JOB_COMPLETED', 'completed');
define('IPINSIGHT_JOB_FAILED', 'failed');
define('IPINSIGHT_JOB_CANCELLED', 'cancelled');

// Job statuses with STATUS prefix (used throughout codebase)
define('IPINSIGHT_JOB_STATUS_PENDING', 'pending');
define('IPINSIGHT_JOB_STATUS_RUNNING', 'running');
define('IPINSIGHT_JOB_STATUS_COMPLETED', 'completed');
define('IPINSIGHT_JOB_STATUS_FAILED', 'failed');
define('IPINSIGHT_JOB_STATUS_CANCELLED', 'cancelled');

// Job types with TYPE prefix (used throughout codebase)
define('IPINSIGHT_JOB_TYPE_IMPORT', 'ingest');
define('IPINSIGHT_JOB_TYPE_ENRICH', 'enrich');
define('IPINSIGHT_JOB_TYPE_VACUUM', 'vacuum');
define('IPINSIGHT_JOB_TYPE_CLEANUP', 'cleanup');

// Provider types
define('IPINSIGHT_PROVIDER_IPAPI', 'ipapi');
define('IPINSIGHT_PROVIDER_LOCALCSV', 'localcsv');

// Cache keys
define('IPINSIGHT_CACHE_IP_PREFIX', 'ip_');
define('IPINSIGHT_CACHE_STATS_KEY', 'stats_daily');
define('IPINSIGHT_CACHE_PROVIDERS_KEY', 'providers_active');