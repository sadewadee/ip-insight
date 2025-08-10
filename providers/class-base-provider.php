<?php
/**
 * Base Provider Class
 * 
 * @package IPInsight
 */

namespace IPInsight\Providers;

if (!defined('ABSPATH')) {
    exit;
}

abstract class BaseProvider {
    
    protected $config;
    protected $repository;
    protected $type;
    protected $name;
    protected $priority;
    protected $daily_limit;
    protected $rate_limit;
    
    public function __construct($config) {
        $this->config = $config;
        $this->repository = ipinsight()->get_service('repository');
        $this->type = $config['type'];
        $this->name = $config['name'] ?? $this->type;
        $this->priority = $config['priority'] ?? 10;
        $this->daily_limit = $config['daily_limit'] ?? 1000;
        $this->rate_limit = $config['rate_limit'] ?? 60; // per minute
        
        $this->init();
    }
    
    /**
     * Initialize provider-specific settings
     */
    protected function init() {
        // Override in child classes
    }
    
    /**
     * Lookup IP address
     */
    abstract public function lookup_ip($ip);
    
    /**
     * Get provider name
     */
    public function get_name() {
        return $this->name;
    }
    
    /**
     * Get provider type
     */
    public function get_type() {
        return $this->type;
    }
    
    /**
     * Get provider priority
     */
    public function get_priority() {
        return $this->priority;
    }
    
    /**
     * Check if provider is enabled
     */
    public function is_enabled() {
        return !empty($this->config['enabled']) && $this->has_required_config();
    }
    
    /**
     * Check if provider has required configuration
     */
    abstract protected function has_required_config();
    
    /**
     * Check if provider has quota remaining
     */
    public function has_quota() {
        if (!$this->is_enabled()) {
            return false;
        }
        
        $daily_requests = $this->get_daily_requests();
        return $daily_requests < $this->daily_limit;
    }
    
    /**
     * Get daily request count
     */
    public function get_daily_requests() {
        $today = current_time('Y-m-d');
        $stats = $this->repository->get_daily_stats($today);
        
        return $stats["enrichments_{$this->type}"] ?? 0;
    }
    
    /**
     * Get daily limit
     */
    public function get_daily_limit() {
        return $this->daily_limit;
    }
    
    /**
     * Check rate limit
     */
    protected function check_rate_limit() {
        $cache_key = "provider_rate_limit_{$this->type}";
        return ipinsight_check_rate_limit($cache_key, $this->rate_limit, 60);
    }
    
    /**
     * Update usage statistics
     */
    public function update_usage_stats($success = true) {
        $today = current_time('Y-m-d');
        
        // Update provider-specific stats
        $this->repository->update_daily_stats($today, "enrichments_{$this->type}", 1);
        
        if ($success) {
            $this->repository->update_daily_stats($today, "enrichments_{$this->type}_success", 1);
        } else {
            $this->repository->update_daily_stats($today, "enrichments_{$this->type}_error", 1);
        }
        
        // Update provider record
        $this->repository->update_provider($this->type, [
            'last_used_at' => ipinsight_time(),
            'total_requests' => $this->repository->get_provider_total_requests($this->type) + 1,
        ]);
    }
    
    /**
     * Get success rate
     */
    public function get_success_rate($days = 7) {
        $total_requests = 0;
        $successful_requests = 0;
        
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $stats = $this->repository->get_daily_stats($date);
            
            $daily_total = $stats["enrichments_{$this->type}"] ?? 0;
            $daily_success = $stats["enrichments_{$this->type}_success"] ?? 0;
            
            $total_requests += $daily_total;
            $successful_requests += $daily_success;
        }
        
        if ($total_requests === 0) {
            return 0;
        }
        
        return round(($successful_requests / $total_requests) * 100, 2);
    }
    
    /**
     * Get last used timestamp
     */
    public function get_last_used() {
        $provider_data = $this->repository->get_provider($this->type);
        return $provider_data['last_used_at'] ?? null;
    }
    
    /**
     * Make HTTP request
     */
    protected function make_request($url, $args = []) {
        // Check rate limit
        if (!$this->check_rate_limit()) {
            return new \WP_Error('rate_limit', __('Provider rate limit exceeded.', 'ip-insight'));
        }
        
        // Default request arguments
        $default_args = [
            'timeout' => 10,
            'user-agent' => 'IP-Insight-Plugin/' . IPINSIGHT_VERSION,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ];
        
        $args = wp_parse_args($args, $default_args);
        
        // Add SSL verification
        if (ipinsight_get_option('ssl_verify', true)) {
            $args['sslverify'] = true;
        }
        
        // Make request
        $response = wp_remote_get($url, $args);
        
        // Check for errors
        if (is_wp_error($response)) {
            ipinsight_log("HTTP request failed for {$this->type}: " . $response->get_error_message(), 'warning');
            return $response;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        // Check status code
        if ($status_code !== 200) {
            $error_message = "HTTP {$status_code}: " . wp_remote_retrieve_response_message($response);
            ipinsight_log("HTTP error for {$this->type}: {$error_message}", 'warning');
            return new \WP_Error('http_error', $error_message);
        }
        
        // Parse JSON response
        $data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            ipinsight_log("JSON decode error for {$this->type}: " . json_last_error_msg(), 'warning');
            return new \WP_Error('json_error', 'Invalid JSON response');
        }
        
        return $data;
    }
    
    /**
     * Normalize response data
     */
    protected function normalize_response($data) {
        // Default normalization - override in child classes
        return [
            'country' => $data['country'] ?? '',
            'countryCode' => $data['countryCode'] ?? '',
            'region' => $data['region'] ?? '',
            'regionName' => $data['regionName'] ?? '',
            'city' => $data['city'] ?? '',
            'zip' => $data['zip'] ?? '',
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
            'lon' => isset($data['lon']) ? (float) $data['lon'] : null,
            'timezone' => $data['timezone'] ?? '',
            'isp' => $data['isp'] ?? '',
            'org' => $data['org'] ?? '',
            'as' => $data['as'] ?? '',
            'query' => $data['query'] ?? '',
        ];
    }
    
    /**
     * Validate response data
     */
    protected function validate_response($data) {
        // Basic validation
        if (empty($data) || !is_array($data)) {
            return false;
        }
        
        // Check for required fields
        $required_fields = ['country', 'countryCode'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        // Validate coordinates if present
        if (isset($data['lat']) && isset($data['lon'])) {
            $lat = (float) $data['lat'];
            $lon = (float) $data['lon'];
            
            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Get configuration value
     */
    protected function get_config($key, $default = null) {
        return $this->config[$key] ?? $default;
    }
    
    /**
     * Log provider activity
     */
    protected function log($message, $level = 'info') {
        ipinsight_log("[{$this->type}] {$message}", $level);
    }
    
    /**
     * Handle provider-specific errors
     */
    protected function handle_error($error_data) {
        if (is_array($error_data) && isset($error_data['message'])) {
            $message = $error_data['message'];
        } elseif (is_string($error_data)) {
            $message = $error_data;
        } else {
            $message = 'Unknown provider error';
        }
        
        $this->log("Error: {$message}", 'warning');
        
        return new \WP_Error('provider_error', $message);
    }
    
    /**
     * Get cache key for IP
     */
    protected function get_cache_key($ip) {
        return "provider_{$this->type}_" . md5($ip);
    }
    
    /**
     * Cache response
     */
    protected function cache_response($ip, $data, $ttl = 3600) {
        $cache_key = $this->get_cache_key($ip);
        wp_cache_set($cache_key, $data, IPINSIGHT_CACHE_GROUP, $ttl);
    }
    
    /**
     * Get cached response
     */
    protected function get_cached_response($ip) {
        $cache_key = $this->get_cache_key($ip);
        return wp_cache_get($cache_key, IPINSIGHT_CACHE_GROUP);
    }
    
    /**
     * Test provider connection
     */
    public function test_connection($test_ip = '8.8.8.8') {
        try {
            $result = $this->lookup_ip($test_ip);
            
            if (is_wp_error($result)) {
                return $result;
            }
            
            return [
                'status' => 'success',
                'message' => 'Provider connection successful',
                'data' => $result,
            ];
            
        } catch (\Exception $e) {
            return new \WP_Error('connection_failed', $e->getMessage());
        }
    }
    
    /**
     * Get provider statistics
     */
    public function get_statistics($days = 30) {
        $stats = [
            'total_requests' => 0,
            'successful_requests' => 0,
            'failed_requests' => 0,
            'daily_breakdown' => [],
        ];
        
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $daily_stats = $this->repository->get_daily_stats($date);
            
            $daily_total = $daily_stats["enrichments_{$this->type}"] ?? 0;
            $daily_success = $daily_stats["enrichments_{$this->type}_success"] ?? 0;
            $daily_error = $daily_stats["enrichments_{$this->type}_error"] ?? 0;
            
            $stats['total_requests'] += $daily_total;
            $stats['successful_requests'] += $daily_success;
            $stats['failed_requests'] += $daily_error;
            
            $stats['daily_breakdown'][$date] = [
                'total' => $daily_total,
                'success' => $daily_success,
                'error' => $daily_error,
            ];
        }
        
        return $stats;
    }
    
    /**
     * Reset daily quota
     */
    public function reset_daily_quota() {
        $this->repository->update_provider($this->type, [
            'daily_requests' => 0,
            'quota_reset_at' => ipinsight_time(),
        ]);
        
        $this->log('Daily quota reset', 'info');
    }
    
    /**
     * Get provider health status
     */
    public function get_health_status() {
        $success_rate = $this->get_success_rate(7);
        $daily_requests = $this->get_daily_requests();
        $quota_usage = ($daily_requests / $this->daily_limit) * 100;
        
        $health = 'good';
        
        if ($success_rate < 50) {
            $health = 'poor';
        } elseif ($success_rate < 80) {
            $health = 'fair';
        }
        
        if ($quota_usage > 90) {
            $health = 'quota_exceeded';
        }
        
        return [
            'status' => $health,
            'success_rate' => $success_rate,
            'quota_usage' => round($quota_usage, 2),
            'daily_requests' => $daily_requests,
            'daily_limit' => $this->daily_limit,
        ];
    }
}