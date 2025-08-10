<?php
/**
 * IP-API Provider Class
 * 
 * @package IPInsight
 */

namespace IPInsight\Providers;

if (!defined('ABSPATH')) {
    exit;
}

class IpapiProvider extends BaseProvider {
    
    /**
     * Provider name
     *
     * @var string
     */
    protected $name = 'ipapi';
    
    /**
     * Provider display name
     *
     * @var string
     */
    protected $display_name = 'IP-API';
    
    /**
     * API endpoint
     *
     * @var string
     */
    private $api_endpoint = 'http://ip-api.com/json';
    
    /**
     * Pro API endpoint
     *
     * @var string
     */
    private $pro_endpoint = 'https://pro.ip-api.com/json';
    
    /**
     * API key for pro version
     *
     * @var string
     */
    private $api_key;
    
    /**
     * Rate limits
     *
     * @var array
     */
    private $rate_limits = [
        'free' => [
            'requests_per_minute' => 45,
            'requests_per_hour' => 1000,
            'burst_limit' => 15
        ],
        'pro' => [
            'requests_per_minute' => 1000,
            'requests_per_hour' => 100000,
            'burst_limit' => 100
        ]
    ];
    
    /**
     * Initialize provider
     */
    public function init() {
        parent::init();
        
        $this->api_key = get_option('ipinsight_ipapi_key', '');
    }
    
    /**
     * Check if provider is configured
     */
    public function is_configured() {
        // IP-API free version doesn't require configuration
        // Pro version requires API key
        return true;
    }
    
    /**
     * Check if provider has required configuration (abstract method implementation)
     */
    protected function has_required_config() {
        // IP-API free version doesn't require configuration
        // Pro version requires API key but can fallback to free
        return true;
    }
    
    /**
     * Lookup IP address (abstract method implementation)
     */
    public function lookup_ip($ip) {
        return $this->lookup($ip);
    }
    
    /**
     * Check if using pro version
     */
    private function is_pro() {
        return !empty($this->api_key);
    }
    
    /**
     * Lookup IP address
     */
    public function lookup($ip) {
        if (!$this->is_valid_ip($ip)) {
            return new \WP_Error('invalid_ip', 'Invalid IP address');
        }
        
        // Check rate limits
        $rate_check = $this->check_rate_limits();
        if (is_wp_error($rate_check)) {
            return $rate_check;
        }
        
        try {
            $response = $this->make_api_request($ip);
            
            if (is_wp_error($response)) {
                return $response;
            }
            
            // Update rate limit counters
            $this->update_rate_limits();
            
            return $this->format_response($response, $ip);
            
        } catch (\Exception $e) {
            $this->logger->error('IP-API lookup failed', [
                'ip' => $ip,
                'error' => $e->getMessage()
            ]);
            
            return new \WP_Error('lookup_failed', $e->getMessage());
        }
    }
    
    /**
     * Make API request
     */
    private function make_api_request($ip) {
        $endpoint = $this->is_pro() ? $this->pro_endpoint : $this->api_endpoint;
        
        // Build URL
        $url = $endpoint . '/' . $ip;
        
        // Add query parameters
        $params = [
            'fields' => $this->get_fields_parameter(),
            'lang' => 'en'
        ];
        
        if ($this->is_pro()) {
            $params['key'] = $this->api_key;
        }
        
        $url .= '?' . http_build_query($params);
        
        // Make request
        $response = wp_remote_get($url, [
            'timeout' => 10,
            'user-agent' => 'IPInsight/' . IPINSIGHT_VERSION,
            'headers' => [
                'Accept' => 'application/json'
            ]
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            return new \WP_Error('api_error', 'API returned status code: ' . $status_code);
        }
        
        $data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new \WP_Error('json_error', 'Invalid JSON response');
        }
        
        // Check for API errors
        if (isset($data['status']) && $data['status'] === 'fail') {
            $message = $data['message'] ?? 'Unknown API error';
            return new \WP_Error('api_fail', $message);
        }
        
        return $data;
    }
    
    /**
     * Get fields parameter for API request
     */
    private function get_fields_parameter() {
        $fields = [
            'status',
            'message',
            'country',
            'countryCode',
            'region',
            'regionName',
            'city',
            'zip',
            'lat',
            'lon',
            'timezone',
            'isp',
            'org',
            'as',
            'query'
        ];
        
        if ($this->is_pro()) {
            // Pro version has additional fields
            $fields = array_merge($fields, [
                'continent',
                'continentCode',
                'district',
                'hosting',
                'mobile',
                'proxy',
                'currency',
                'asname'
            ]);
        }
        
        return implode(',', $fields);
    }
    
    /**
     * Check rate limits
     */
    private function check_rate_limits() {
        $limits = $this->is_pro() ? $this->rate_limits['pro'] : $this->rate_limits['free'];
        
        // Check minute limit
        $minute_key = 'ipinsight_ipapi_minute_' . date('Y-m-d-H-i');
        $minute_count = get_transient($minute_key) ?: 0;
        
        if ($minute_count >= $limits['requests_per_minute']) {
            return new \WP_Error('rate_limit_minute', 'Rate limit exceeded: too many requests per minute');
        }
        
        // Check hour limit
        $hour_key = 'ipinsight_ipapi_hour_' . date('Y-m-d-H');
        $hour_count = get_transient($hour_key) ?: 0;
        
        if ($hour_count >= $limits['requests_per_hour']) {
            return new \WP_Error('rate_limit_hour', 'Rate limit exceeded: too many requests per hour');
        }
        
        // Check burst limit (last 10 seconds)
        $burst_key = 'ipinsight_ipapi_burst_' . floor(time() / 10);
        $burst_count = get_transient($burst_key) ?: 0;
        
        if ($burst_count >= $limits['burst_limit']) {
            return new \WP_Error('rate_limit_burst', 'Rate limit exceeded: too many requests in burst');
        }
        
        return true;
    }
    
    /**
     * Update rate limit counters
     */
    private function update_rate_limits() {
        // Update minute counter
        $minute_key = 'ipinsight_ipapi_minute_' . date('Y-m-d-H-i');
        $minute_count = get_transient($minute_key) ?: 0;
        set_transient($minute_key, $minute_count + 1, 60);
        
        // Update hour counter
        $hour_key = 'ipinsight_ipapi_hour_' . date('Y-m-d-H');
        $hour_count = get_transient($hour_key) ?: 0;
        set_transient($hour_key, $hour_count + 1, 3600);
        
        // Update burst counter
        $burst_key = 'ipinsight_ipapi_burst_' . floor(time() / 10);
        $burst_count = get_transient($burst_key) ?: 0;
        set_transient($burst_key, $burst_count + 1, 10);
    }
    
    /**
     * Format response
     */
    private function format_response($data, $ip) {
        $response = [
            'ip' => $ip,
            'country' => $data['country'] ?? null,
            'country_code' => $data['countryCode'] ?? null,
            'region' => $data['region'] ?? null,
            'region_name' => $data['regionName'] ?? null,
            'city' => $data['city'] ?? null,
            'zip' => $data['zip'] ?? null,
            'latitude' => isset($data['lat']) ? (float) $data['lat'] : null,
            'longitude' => isset($data['lon']) ? (float) $data['lon'] : null,
            'timezone' => $data['timezone'] ?? null,
            'isp' => $data['isp'] ?? null,
            'organization' => $data['org'] ?? null,
            'as_number' => null,
            'as_name' => null,
            'provider' => $this->name
        ];
        
        // Parse AS information
        if (isset($data['as'])) {
            $as_parts = explode(' ', $data['as'], 2);
            if (count($as_parts) >= 2) {
                $response['as_number'] = (int) str_replace('AS', '', $as_parts[0]);
                $response['as_name'] = $as_parts[1];
            }
        }
        
        // Add pro fields if available
        if ($this->is_pro()) {
            $response['continent'] = $data['continent'] ?? null;
            $response['continent_code'] = $data['continentCode'] ?? null;
            $response['district'] = $data['district'] ?? null;
            $response['is_hosting'] = $data['hosting'] ?? false;
            $response['is_mobile'] = $data['mobile'] ?? false;
            $response['is_proxy'] = $data['proxy'] ?? false;
            $response['currency'] = $data['currency'] ?? null;
            
            if (isset($data['asname'])) {
                $response['as_name'] = $data['asname'];
            }
        }
        
        // Remove empty values
        $response = array_filter($response, function($value) {
            return $value !== null && $value !== '';
        });
        
        return $response;
    }
    
    /**
     * Validate IP address
     */
    private function is_valid_ip($ip) {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
    
    /**
     * Bulk lookup (pro version only)
     */
    public function bulk_lookup($ips) {
        if (!$this->is_pro()) {
            return new \WP_Error('pro_required', 'Bulk lookup requires pro version');
        }
        
        if (count($ips) > 100) {
            return new \WP_Error('too_many_ips', 'Maximum 100 IPs per bulk request');
        }
        
        // Check rate limits
        $rate_check = $this->check_rate_limits();
        if (is_wp_error($rate_check)) {
            return $rate_check;
        }
        
        try {
            $response = $this->make_bulk_api_request($ips);
            
            if (is_wp_error($response)) {
                return $response;
            }
            
            // Update rate limit counters
            $this->update_rate_limits();
            
            return $this->format_bulk_response($response);
            
        } catch (\Exception $e) {
            $this->logger->error('IP-API bulk lookup failed', [
                'ips' => $ips,
                'error' => $e->getMessage()
            ]);
            
            return new \WP_Error('bulk_lookup_failed', $e->getMessage());
        }
    }
    
    /**
     * Make bulk API request
     */
    private function make_bulk_api_request($ips) {
        $url = $this->pro_endpoint . '/batch';
        
        // Prepare batch data
        $batch_data = [];
        foreach ($ips as $ip) {
            $batch_data[] = [
                'query' => $ip,
                'fields' => $this->get_fields_parameter(),
                'lang' => 'en'
            ];
        }
        
        // Make POST request
        $response = wp_remote_post($url, [
            'timeout' => 30,
            'user-agent' => 'IPInsight/' . IPINSIGHT_VERSION,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ],
            'body' => json_encode($batch_data)
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            return new \WP_Error('api_error', 'API returned status code: ' . $status_code);
        }
        
        $data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new \WP_Error('json_error', 'Invalid JSON response');
        }
        
        return $data;
    }
    
    /**
     * Format bulk response
     */
    private function format_bulk_response($data) {
        $results = [];
        
        foreach ($data as $item) {
            if (isset($item['status']) && $item['status'] === 'fail') {
                $results[] = new \WP_Error('lookup_failed', $item['message'] ?? 'Unknown error');
            } else {
                $results[] = $this->format_response($item, $item['query']);
            }
        }
        
        return $results;
    }
    
    /**
     * Get provider status
     */
    public function get_status() {
        $status = parent::get_status();
        
        $status['is_pro'] = $this->is_pro();
        $status['api_key_configured'] = !empty($this->api_key);
        $status['rate_limits'] = $this->is_pro() ? $this->rate_limits['pro'] : $this->rate_limits['free'];
        
        // Get current usage
        $minute_key = 'ipinsight_ipapi_minute_' . date('Y-m-d-H-i');
        $hour_key = 'ipinsight_ipapi_hour_' . date('Y-m-d-H');
        $burst_key = 'ipinsight_ipapi_burst_' . floor(time() / 10);
        
        $status['current_usage'] = [
            'minute' => get_transient($minute_key) ?: 0,
            'hour' => get_transient($hour_key) ?: 0,
            'burst' => get_transient($burst_key) ?: 0
        ];
        
        return $status;
    }
    
    /**
     * Test provider
     */
    public function test() {
        // Test with known IP addresses
        $test_ips = [
            '8.8.8.8',      // Google DNS
            '1.1.1.1',      // Cloudflare DNS
        ];
        
        $results = [];
        
        foreach ($test_ips as $test_ip) {
            $start_time = microtime(true);
            $result = $this->lookup($test_ip);
            $response_time = microtime(true) - $start_time;
            
            $results[] = [
                'ip' => $test_ip,
                'success' => !is_wp_error($result),
                'response_time' => round($response_time * 1000, 2) . 'ms',
                'result' => is_wp_error($result) ? $result->get_error_message() : $result
            ];
            
            // Add delay to respect rate limits
            if (!$this->is_pro()) {
                sleep(2); // 2 second delay for free version
            }
        }
        
        return [
            'status' => 'success',
            'version' => $this->is_pro() ? 'pro' : 'free',
            'tests' => $results
        ];
    }
    
    /**
     * Get account information (pro version only)
     */
    public function get_account_info() {
        if (!$this->is_pro()) {
            return new \WP_Error('pro_required', 'Account info requires pro version');
        }
        
        $url = $this->pro_endpoint . '/account?' . http_build_query([
            'key' => $this->api_key
        ]);
        
        $response = wp_remote_get($url, [
            'timeout' => 10,
            'user-agent' => 'IPInsight/' . IPINSIGHT_VERSION,
            'headers' => [
                'Accept' => 'application/json'
            ]
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            return new \WP_Error('api_error', 'API returned status code: ' . $status_code);
        }
        
        $data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new \WP_Error('json_error', 'Invalid JSON response');
        }
        
        return $data;
    }
    
    /**
     * Reset rate limit counters
     */
    public function reset_rate_limits() {
        global $wpdb;
        
        $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_ipinsight_ipapi_%'"
        );
        
        return true;
    }
    
    /**
     * Get supported features
     */
    public function get_supported_features() {
        $features = [
            'single_lookup' => true,
            'bulk_lookup' => $this->is_pro(),
            'account_info' => $this->is_pro(),
            'https' => $this->is_pro(),
            'rate_limits' => true,
            'geolocation' => true,
            'isp_info' => true,
            'as_info' => true,
            'timezone' => true,
            'proxy_detection' => $this->is_pro(),
            'mobile_detection' => $this->is_pro(),
            'hosting_detection' => $this->is_pro()
        ];
        
        return $features;
    }
}