<?php
/**
 * Router Class
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Router {
    
    /**
     * Registered routes
     *
     * @var array
     */
    private $routes = [];
    
    /**
     * Current request
     *
     * @var array
     */
    private $request = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        // Constructor only sets up basic properties
        // Actual initialization is done via init() method
    }
    
    /**
     * Initialize router
     */
    public function init() {
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('rest_api_init', [$this, 'register_routes']);
        add_action('wp_ajax_ipinsight_lookup', [$this, 'handle_ajax_lookup']);
        add_action('wp_ajax_ipinsight_import', [$this, 'handle_ajax_import']);
        add_action('wp_ajax_ipinsight_jobs', [$this, 'handle_ajax_jobs']);
        add_action('wp_ajax_ipinsight_test_provider', [$this, 'handle_ajax_test_provider']);
        add_action('wp_ajax_ipinsight_dashboard_data', [$this, 'handle_ajax_dashboard_data']);
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        $namespace = 'ipinsight/v1';
        
        // Public routes
        register_rest_route($namespace, '/ip', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_ip_lookup'],
            'permission_callback' => [$this, 'check_public_permission'],
            'args' => [
                'q' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_ip']
                ],
                'format' => [
                    'default' => 'json',
                    'enum' => ['json', 'xml']
                ]
            ]
        ]);
        
        register_rest_route($namespace, '/ip/bulk', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_bulk_lookup'],
            'permission_callback' => [$this, 'check_public_permission'],
            'args' => [
                'queries' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_bulk_queries']
                ]
            ]
        ]);
        
        // Admin routes
        register_rest_route($namespace, '/admin/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_admin_stats'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
        
        register_rest_route($namespace, '/admin/providers', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_provider_status'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
        
        register_rest_route($namespace, '/admin/import', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_admin_import'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
        
        register_rest_route($namespace, '/admin/jobs', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_admin_jobs'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
        
        register_rest_route($namespace, '/admin/jobs/(?P<id>\\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_admin_job_detail'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
        
        register_rest_route($namespace, '/admin/jobs/(?P<id>\\d+)/cancel', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_admin_job_cancel'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
        
        register_rest_route($namespace, '/health', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_health_check'],
            'permission_callback' => '__return_true'
        ]);
    }
    
    /**
     * Handle IP lookup
     */
    public function handle_ip_lookup($request) {
        $ip = $request->get_param('q');
        $format = $request->get_param('format');
        
        // Check rate limit
        if (!$this->check_rate_limit($ip)) {
            return new \WP_Error('rate_limit_exceeded', 'Rate limit exceeded', ['status' => 429]);
        }
        
        // Get GeoIP service
        $geoip = ipinsight()->get_service('geoip');
        if (!$geoip) {
            return new \WP_Error('service_unavailable', 'GeoIP service unavailable', ['status' => 503]);
        }
        
        try {
            $result = $geoip->lookup($ip);
            
            if (is_wp_error($result)) {
                return $result;
            }
            
            // Log successful lookup
            ipinsight_log('IP lookup successful', 'info', [
                'ip' => $ip,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'referer' => $_SERVER['HTTP_REFERER'] ?? ''
            ]);
            
            // Format response
            if ($format === 'xml') {
                return $this->format_xml_response($result);
            }
            
            return rest_ensure_response($result);
            
        } catch (\Exception $e) {
            ipinsight_log('IP lookup failed', 'error', [
                'ip' => $ip,
                'error' => $e->getMessage()
            ]);
            
            return new \WP_Error('lookup_failed', 'Lookup failed', ['status' => 500]);
        }
    }
    
    /**
     * Handle bulk IP lookup
     */
    public function handle_bulk_lookup($request) {
        $queries = $request->get_param('queries');
        
        // Check bulk rate limit
        if (!$this->check_bulk_rate_limit(count($queries))) {
            return new \WP_Error('rate_limit_exceeded', 'Bulk rate limit exceeded', ['status' => 429]);
        }
        
        $geoip = ipinsight()->get_service('geoip');
        if (!$geoip) {
            return new \WP_Error('service_unavailable', 'GeoIP service unavailable', ['status' => 503]);
        }
        
        try {
            $results = $geoip->bulk_lookup($queries);
            
            // Log bulk lookup
            ipinsight_log('Bulk IP lookup', 'info', [
                'count' => count($queries),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
            
            return rest_ensure_response($results);
            
        } catch (\Exception $e) {
            ipinsight_log('Bulk lookup failed', 'error', [
                'count' => count($queries),
                'error' => $e->getMessage()
            ]);
            
            return new \WP_Error('bulk_lookup_failed', 'Bulk lookup failed', ['status' => 500]);
        }
    }
    
    /**
     * Handle admin stats
     */
    public function handle_admin_stats($request) {
        $repository = ipinsight()->get_service('repository');
        if (!$repository) {
            return new \WP_Error('service_unavailable', 'Repository service unavailable', ['status' => 503]);
        }
        
        try {
            $stats = $repository->get_stats();
            return rest_ensure_response($stats);
        } catch (\Exception $e) {
            return new \WP_Error('stats_failed', 'Failed to get stats', ['status' => 500]);
        }
    }
    
    /**
     * Handle provider status
     */
    public function handle_provider_status($request) {
        $geoip = ipinsight()->get_service('geoip');
        if (!$geoip) {
            return new \WP_Error('service_unavailable', 'GeoIP service unavailable', ['status' => 503]);
        }
        
        try {
            $status = $geoip->get_provider_status();
            return rest_ensure_response($status);
        } catch (\Exception $e) {
            return new \WP_Error('provider_status_failed', 'Failed to get provider status', ['status' => 500]);
        }
    }
    
    /**
     * Handle admin import
     */
    public function handle_admin_import($request) {
        $ingest = ipinsight()->get_service('ingest');
        if (!$ingest) {
            return new \WP_Error('service_unavailable', 'Ingest service unavailable', ['status' => 503]);
        }
        
        try {
            $result = $ingest->handle_upload($request);
            return rest_ensure_response($result);
        } catch (\Exception $e) {
            return new \WP_Error('import_failed', 'Import failed: ' . $e->getMessage(), ['status' => 500]);
        }
    }
    
    /**
     * Handle admin jobs
     */
    public function handle_admin_jobs($request) {
        $scheduler = ipinsight()->get_service('scheduler');
        if (!$scheduler) {
            return new \WP_Error('service_unavailable', 'Scheduler service unavailable', ['status' => 503]);
        }
        
        try {
            $job_queue_status = $scheduler->get_job_queue_status();
            return rest_ensure_response($job_queue_status);
        } catch (\Exception $e) {
            return new \WP_Error('jobs_failed', 'Failed to get jobs', ['status' => 500]);
        }
    }
    
    /**
     * Handle admin job detail
     */
    public function handle_admin_job_detail($request) {
        $job_id = $request->get_param('id');
        $repository = ipinsight()->get_service('repository');
        
        if (!$repository) {
            return new \WP_Error('service_unavailable', 'Repository service unavailable', ['status' => 503]);
        }
        
        try {
            $job = $repository->get_job($job_id);
            if (!$job) {
                return new \WP_Error('job_not_found', 'Job not found', ['status' => 404]);
            }
            
            return rest_ensure_response($job);
        } catch (\Exception $e) {
            return new \WP_Error('job_detail_failed', 'Failed to get job detail', ['status' => 500]);
        }
    }
    
    /**
     * Handle admin job cancel
     */
    public function handle_admin_job_cancel($request) {
        $job_id = $request->get_param('id');
        $scheduler = ipinsight()->get_service('scheduler');
        
        if (!$scheduler) {
            return new \WP_Error('service_unavailable', 'Scheduler service unavailable', ['status' => 503]);
        }
        
        try {
            $result = $scheduler->cancel_job($job_id);
            return rest_ensure_response(['success' => $result]);
        } catch (\Exception $e) {
            return new \WP_Error('job_cancel_failed', 'Failed to cancel job', ['status' => 500]);
        }
    }
    
    /**
     * Handle health check
     */
    public function handle_health_check($request) {
        $health = [
            'status' => 'ok',
            'timestamp' => time(),
            'version' => IPINSIGHT_VERSION,
            'services' => []
        ];
        
        // Check database
        try {
            $repository = ipinsight()->get_service('repository');
            $health['services']['database'] = $repository ? 'ok' : 'unavailable';
        } catch (\Exception $e) {
            $health['services']['database'] = 'error';
        }
        
        // Check providers
        try {
            $geoip = ipinsight()->get_service('geoip');
            $health['services']['geoip'] = $geoip ? 'ok' : 'unavailable';
        } catch (\Exception $e) {
            $health['services']['geoip'] = 'error';
        }
        
        return rest_ensure_response($health);
    }
    
    /**
     * Handle AJAX lookup
     */
    public function handle_ajax_lookup() {
        check_ajax_referer('ipinsight_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized', 403);
        }
        
        $ip = sanitize_text_field($_POST['ip'] ?? '');
        $bulk = isset($_POST['bulk']) && $_POST['bulk'];
        
        $geoip = ipinsight()->get_service('geoip');
        if (!$geoip) {
            wp_send_json_error('GeoIP service unavailable');
        }
        
        if ($bulk) {
            $ips = array_map('sanitize_text_field', explode('\n', $ip));
            $ips = array_filter($ips, 'ipinsight_is_valid_ip');
            
            try {
                $results = $geoip->bulk_lookup($ips);
                wp_send_json_success($results);
            } catch (\Exception $e) {
                wp_send_json_error('Bulk lookup failed: ' . $e->getMessage());
            }
        } else {
            if (!ipinsight_is_valid_ip($ip)) {
                wp_send_json_error('Invalid IP address');
            }
            
            try {
                $result = $geoip->lookup($ip);
                
                if (is_wp_error($result)) {
                    wp_send_json_error($result->get_error_message());
                }
                
                wp_send_json_success($result);
            } catch (\Exception $e) {
                wp_send_json_error('Lookup failed: ' . $e->getMessage());
            }
        }
    }
    
    /**
     * Handle AJAX import
     */
    public function handle_ajax_import() {
        check_ajax_referer('ipinsight_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized', 403);
        }
        
        $ingest = ipinsight()->get_service('ingest');
        $result = $ingest->handle_ajax_upload();
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success($result);
    }
    
    /**
     * Handle AJAX jobs
     */
    public function handle_ajax_jobs() {
        check_ajax_referer('ipinsight_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized', 403);
        }
        
        $action = sanitize_text_field($_POST['action_type'] ?? '');
        $scheduler = ipinsight()->get_service('scheduler');
        
        if (!$scheduler) {
            wp_send_json_error('Scheduler service unavailable');
            return;
        }
        
        try {
            switch ($action) {
                case 'get_jobs':
                    $job_queue_status = $scheduler->get_job_queue_status();
                    wp_send_json_success($job_queue_status);
                    break;
                    
                case 'cancel_job':
                    $job_id = intval($_POST['job_id'] ?? 0);
                    // Note: cancel_job method doesn't exist in scheduler, should use repository
                    $repository = ipinsight()->get_service('repository');
                    if (!$repository) {
                        wp_send_json_error('Repository service unavailable');
                        return;
                    }
                    
                    $result = $repository->update_job($job_id, [
                        'status' => IPINSIGHT_JOB_STATUS_CANCELLED,
                        'completed_at' => ipinsight_time(),
                    ]);
                    wp_send_json_success(['cancelled' => $result]);
                    break;
                    
                default:
                    wp_send_json_error('Invalid action');
            }
        } catch (\Exception $e) {
            wp_send_json_error('Failed to process job action: ' . $e->getMessage());
        }
    }
    
    /**
     * Handle AJAX test provider
     */
    public function handle_ajax_test_provider() {
        check_ajax_referer('ipinsight_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized', 403);
        }
        
        $provider = sanitize_text_field($_POST['provider'] ?? '');
        $geoip = ipinsight()->get_service('geoip');
        
        if (!$geoip) {
            wp_send_json_error('GeoIP service unavailable');
        }
        
        try {
            $result = $geoip->test_provider($provider);
            
            if (is_wp_error($result)) {
                wp_send_json_error($result->get_error_message());
            }
            
            wp_send_json_success($result);
        } catch (\Exception $e) {
            wp_send_json_error('Provider test failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Handle AJAX dashboard data
     */
    public function handle_ajax_dashboard_data() {
        check_ajax_referer('ipinsight_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized', 403);
        }
        
        $repository = ipinsight()->get_service('repository');
        $data = [
            'stats' => $repository->get_stats(),
            'recent_activity' => $repository->get_recent_activity(),
            'provider_status' => ipinsight()->get_service('geoip')->get_provider_status()
        ];
        
        wp_send_json_success($data);
    }
    
    /**
     * Check public API permission
     */
    public function check_public_permission($request) {
        // Check if API is enabled
        if (!get_option('ipinsight_api_enabled', true)) {
            return false;
        }
        
        // Check API key if required
        $api_key = get_option('ipinsight_api_key', '');
        if (!empty($api_key)) {
            $provided_key = $request->get_header('X-API-Key') ?: $request->get_param('api_key');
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
     * Validate bulk queries
     */
    public function validate_bulk_queries($param, $request, $key) {
        if (!is_array($param)) {
            return false;
        }
        
        if (count($param) > 100) { // Max 100 IPs per bulk request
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
        $limit = get_option('ipinsight_rate_limit', 100);
        $key = 'ipinsight_rate_' . md5($ip . $_SERVER['REMOTE_ADDR']);
        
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
        $key = 'ipinsight_bulk_rate_' . md5($_SERVER['REMOTE_ADDR']);
        
        $current = get_transient($key) ?: 0;
        if ($current >= $limit) {
            return false;
        }
        
        set_transient($key, $current + 1, HOUR_IN_SECONDS);
        return true;
    }
    
    /**
     * Format XML response
     */
    private function format_xml_response($data) {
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
}