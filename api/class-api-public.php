<?php
/**
 * Public API Class
 * 
 * @package IPInsight
 */

namespace IPInsight\API;

if (!defined('ABSPATH')) {
    exit;
}

class PublicAPI {
    
    /**
     * API namespace
     *
     * @var string
     */
    private $namespace = 'ipinsight/v1';
    
    /**
     * Rate limit cache
     *
     * @var array
     */
    private $rate_limits = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('rest_api_init', [$this, 'register_routes']);
        add_filter('rest_pre_serve_request', [$this, 'add_cors_headers'], 10, 4);
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        // Single IP lookup
        register_rest_route($this->namespace, '/lookup', [
            'methods' => 'GET',
            'callback' => [$this, 'lookup_ip'],
            'permission_callback' => [$this, 'check_permission'],
            'args' => [
                'ip' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_ip'],
                    'sanitize_callback' => 'sanitize_text_field'
                ],
                'format' => [
                    'default' => 'json',
                    'enum' => ['json', 'xml'],
                    'sanitize_callback' => 'sanitize_text_field'
                ],
                'fields' => [
                    'default' => 'all',
                    'sanitize_callback' => 'sanitize_text_field'
                ]
            ]
        ]);
        
        // Bulk IP lookup
        register_rest_route($this->namespace, '/lookup/bulk', [
            'methods' => 'POST',
            'callback' => [$this, 'bulk_lookup'],
            'permission_callback' => [$this, 'check_permission'],
            'args' => [
                'ips' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_bulk_ips']
                ],
                'format' => [
                    'default' => 'json',
                    'enum' => ['json', 'xml'],
                    'sanitize_callback' => 'sanitize_text_field'
                ]
            ]
        ]);
        
        // Get my IP
        register_rest_route($this->namespace, '/myip', [
            'methods' => 'GET',
            'callback' => [$this, 'get_my_ip'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // API status
        register_rest_route($this->namespace, '/status', [
            'methods' => 'GET',
            'callback' => [$this, 'get_status'],
            'permission_callback' => '__return_true'
        ]);
        
        // Usage statistics (if enabled)
        register_rest_route($this->namespace, '/usage', [
            'methods' => 'GET',
            'callback' => [$this, 'get_usage'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
    }
    
    /**
     * Lookup single IP
     */
    public function lookup_ip($request) {
        $ip = $request->get_param('ip');
        $format = $request->get_param('format');
        $fields = $request->get_param('fields');
        
        // Check rate limit
        if (!$this->check_rate_limit($ip)) {
            return $this->error_response('rate_limit_exceeded', 'Rate limit exceeded', 429);
        }
        
        // Log request
        $this->log_request('lookup', $ip);
        
        try {
            $geoip = ipinsight()->get_service('geoip');
            if (!$geoip) {
                return $this->error_response('service_unavailable', 'GeoIP service unavailable', 503);
            }
            
            $result = $geoip->lookup($ip);
            
            if (is_wp_error($result)) {
                return $this->error_response(
                    $result->get_error_code(),
                    $result->get_error_message(),
                    $result->get_error_data()['status'] ?? 500
                );
            }
            
            // Filter fields if specified
            if ($fields !== 'all') {
                $result = $this->filter_fields($result, $fields);
            }
            
            // Format response
            if ($format === 'xml') {
                return $this->xml_response($result);
            }
            
            return $this->success_response($result);
            
        } catch (\Exception $e) {
            ipinsight_log('Public API lookup failed', 'error', [
                'ip' => $ip,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return $this->error_response('internal_error', 'Internal server error', 500);
        }
    }
    
    /**
     * Bulk IP lookup
     */
    public function bulk_lookup($request) {
        $ips = $request->get_param('ips');
        $format = $request->get_param('format');
        
        // Check bulk rate limit
        if (!$this->check_bulk_rate_limit(count($ips))) {
            return $this->error_response('rate_limit_exceeded', 'Bulk rate limit exceeded', 429);
        }
        
        // Log request
        $this->log_request('bulk_lookup', implode(',', $ips));
        
        try {
            $geoip = ipinsight()->get_service('geoip');
            if (!$geoip) {
                return $this->error_response('service_unavailable', 'GeoIP service unavailable', 503);
            }
            
            $results = $geoip->bulk_lookup($ips);
            
            if (is_wp_error($results)) {
                return $this->error_response(
                    $results->get_error_code(),
                    $results->get_error_message(),
                    $results->get_error_data()['status'] ?? 500
                );
            }
            
            // Format response
            if ($format === 'xml') {
                return $this->xml_response(['results' => $results]);
            }
            
            return $this->success_response(['results' => $results]);
            
        } catch (\Exception $e) {
            ipinsight_log('Public API bulk lookup failed', 'error', [
                'ips_count' => count($ips),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return $this->error_response('internal_error', 'Internal server error', 500);
        }
    }
    
    /**
     * Get client IP
     */
    public function get_my_ip($request) {
        $client_ip = ipinsight_get_client_ip();
        
        // Log request
        $this->log_request('myip', $client_ip);
        
        return $this->success_response([
            'ip' => $client_ip,
            'version' => ipinsight_get_ip_version($client_ip),
            'is_private' => ipinsight_is_private_ip($client_ip)
        ]);
    }
    
    /**
     * Get API status
     */
    public function get_status($request) {
        $status = [
            'status' => 'online',
            'version' => IPINSIGHT_VERSION,
            'timestamp' => time(),
            'endpoints' => [
                'lookup' => '/wp-json/' . $this->namespace . '/lookup',
                'bulk' => '/wp-json/' . $this->namespace . '/lookup/bulk',
                'myip' => '/wp-json/' . $this->namespace . '/myip',
                'status' => '/wp-json/' . $this->namespace . '/status'
            ]
        ];
        
        // Check services
        try {
            $geoip = ipinsight()->get_service('geoip');
            $repository = ipinsight()->get_service('repository');
            
            $status['services'] = [
                'geoip' => $geoip ? 'available' : 'unavailable',
                'database' => $repository ? 'available' : 'unavailable'
            ];
            
            // Get provider status
            if ($geoip) {
                $status['providers'] = $geoip->get_provider_status();
            }
            
        } catch (\Exception $e) {
            $status['services'] = [
                'geoip' => 'error',
                'database' => 'error'
            ];
        }
        
        return $this->success_response($status);
    }
    
    /**
     * Get usage statistics
     */
    public function get_usage($request) {
        try {
            $repository = ipinsight()->get_service('repository');
            if (!$repository) {
                return $this->error_response('service_unavailable', 'Repository service unavailable', 503);
            }
            
            $usage = $repository->get_api_usage_stats();
            
            return $this->success_response($usage);
            
        } catch (\Exception $e) {
            return $this->error_response('internal_error', 'Failed to get usage statistics', 500);
        }
    }
    
    /**
     * Check API permission
     */
    public function check_permission($request) {
        // Check if public API is enabled
        if (!get_option('ipinsight_public_api_enabled', true)) {
            return false;
        }
        
        // Check API key if required
        $api_key = get_option('ipinsight_public_api_key', '');
        if (!empty($api_key)) {
            $provided_key = $request->get_header('X-API-Key') ?: $request->get_param('key');
            if ($provided_key !== $api_key) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Check admin permission
     */
    public function check_admin_permission($request) {
        return current_user_can('manage_options');
    }
    
    /**
     * Validate IP address
     */
    public function validate_ip($param, $request, $key) {
        return ipinsight_is_valid_ip($param);
    }
    
    /**
     * Validate bulk IPs
     */
    public function validate_bulk_ips($param, $request, $key) {
        if (!is_array($param)) {
            return false;
        }
        
        $max_bulk = get_option('ipinsight_max_bulk_size', 100);
        if (count($param) > $max_bulk) {
            return false;
        }
        
        foreach ($param as $ip) {
            if (!ipinsight_is_valid_ip($ip)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Check rate limit
     */
    private function check_rate_limit($ip) {
        $limit = get_option('ipinsight_public_rate_limit', IPINSIGHT_PUBLIC_RATE_LIMIT);
        $client_ip = ipinsight_get_client_ip();
        $key = 'ipinsight_rate_' . md5($client_ip);
        
        $count = get_transient($key) ?: 0;
        if ($count >= $limit) {
            return false;
        }
        
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }
    
    /**
     * Check bulk rate limit
     */
    private function check_bulk_rate_limit($count) {
        $limit = get_option('ipinsight_bulk_rate_limit', 10);
        $client_ip = ipinsight_get_client_ip();
        $key = 'ipinsight_bulk_rate_' . md5($client_ip);
        
        $current = get_transient($key) ?: 0;
        if ($current >= $limit) {
            return false;
        }
        
        set_transient($key, $current + 1, HOUR_IN_SECONDS);
        return true;
    }
    
    /**
     * Log API request
     */
    private function log_request($endpoint, $data) {
        if (!get_option('ipinsight_log_api_requests', false)) {
            return;
        }
        
        ipinsight_log('Public API request', 'info', [
            'endpoint' => $endpoint,
            'data' => $data,
            'client_ip' => ipinsight_get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'referer' => $_SERVER['HTTP_REFERER'] ?? ''
        ]);
    }
    
    /**
     * Filter response fields
     */
    private function filter_fields($data, $fields) {
        if ($fields === 'all') {
            return $data;
        }
        
        $allowed_fields = explode(',', $fields);
        $filtered = [];
        
        foreach ($allowed_fields as $field) {
            $field = trim($field);
            if (isset($data[$field])) {
                $filtered[$field] = $data[$field];
            }
        }
        
        return $filtered;
    }
    
    /**
     * Success response
     */
    private function success_response($data) {
        $response = [
            'success' => true,
            'data' => $data,
            'timestamp' => time()
        ];
        
        return rest_ensure_response($response);
    }
    
    /**
     * Error response
     */
    private function error_response($code, $message, $status = 400) {
        $response = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message
            ],
            'timestamp' => time()
        ];
        
        return new \WP_Error($code, $message, ['status' => $status, 'response' => $response]);
    }
    
    /**
     * XML response
     */
    private function xml_response($data) {
        $xml = new \SimpleXMLElement('<response/>');
        $this->array_to_xml($data, $xml);
        
        $response = new \WP_REST_Response($xml->asXML());
        $response->header('Content-Type', 'application/xml');
        
        return $response;
    }
    
    /**
     * Convert array to XML
     */
    private function array_to_xml($data, &$xml) {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $subnode = $xml->addChild($key);
                $this->array_to_xml($value, $subnode);
            } else {
                $xml->addChild($key, htmlspecialchars($value));
            }
        }
    }
    
    /**
     * Add CORS headers
     */
    public function add_cors_headers($served, $result, $request, $server) {
        if (!get_option('ipinsight_cors_enabled', false)) {
            return $served;
        }
        
        // Check if this is an IP Insight API request
        $route = $request->get_route();
        if (strpos($route, '/' . $this->namespace) !== 0) {
            return $served;
        }
        
        $allowed_origins = get_option('ipinsight_cors_origins', '*');
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        if ($allowed_origins === '*' || in_array($origin, explode(',', $allowed_origins))) {
            header('Access-Control-Allow-Origin: ' . ($allowed_origins === '*' ? '*' : $origin));
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
            header('Access-Control-Allow-Credentials: true');
        }
        
        return $served;
    }
}