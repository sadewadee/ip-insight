<?php
/**
 * REST API Service
 *
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class API {

    private $namespace;
    private $version;
    private $repository;
    private $geoip;
    private $enrich;
    private $validator;

    public function __construct() {
        $this->namespace = IPINSIGHT_API_NAMESPACE;
        $this->repository = ipinsight()->get_service('repository');
        $this->geoip = ipinsight()->get_service('geoip');
        $this->enrich = ipinsight()->get_service('enrich');
        $this->validator = ipinsight()->get_service('validator');

        $this->init();
    }

    /**
     * Initialize API
     */
    private function init() {
        add_action('rest_api_init', [$this, 'register_routes']);
        add_filter('rest_pre_serve_request', [$this, 'handle_cors'], 10, 4);
    }

    /**
     * Register REST API routes
     */
    public function register_routes() {
        $namespace = $this->namespace;

        // Single IP lookup
        register_rest_route($namespace, '/lookup/(?P<ip>[^/]+)', [
            'methods' => 'GET',
            'callback' => [$this, 'lookup_ip'],
            'permission_callback' => [$this, 'check_api_permission'],
            'args' => [
                'ip' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_ip_param'],
                    'sanitize_callback' => [$this, 'sanitize_ip_param'],
                ],
                'enrich' => [
                    'default' => false,
                    'validate_callback' => [$this, 'validate_boolean_param'],
                ],
                'format' => [
                    'default' => 'json',
                    'validate_callback' => [$this, 'validate_format_param'],
                ],
            ],
        ]);

        // Bulk IP lookup
        register_rest_route($namespace, '/lookup/bulk', [
            'methods' => 'POST',
            'callback' => [$this, 'bulk_lookup'],
            'permission_callback' => [$this, 'check_api_permission'],
            'args' => [
                'ips' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_bulk_ips'],
                    'sanitize_callback' => [$this, 'sanitize_bulk_ips'],
                ],
                'enrich' => [
                    'default' => false,
                    'validate_callback' => [$this, 'validate_boolean_param'],
                ],
            ],
        ]);

        // Statistics
        register_rest_route($namespace, '/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'get_statistics'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        // Provider status
        register_rest_route($namespace, '/providers', [
            'methods' => 'GET',
            'callback' => [$this, 'get_providers'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        // Import data
        register_rest_route($namespace, '/import', [
            'methods' => 'POST',
            'callback' => [$this, 'import_data'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        // Jobs management
        register_rest_route($namespace, '/jobs', [
            'methods' => 'GET',
            'callback' => [$this, 'get_jobs'],
            // Logged-in users allowed; admins bypass rate limiting
            'permission_callback' => [$this, 'check_user_permission'],
        ]);

        register_rest_route($namespace, '/jobs/(?P<id>\\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_job'],
            // Logged-in users allowed; admins bypass rate limiting
            'permission_callback' => [$this, 'check_user_permission'],
            'args' => [
                'id' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_job_id'],
                ],
            ],
        ]);

        register_rest_route($namespace, '/jobs/(?P<id>\d+)/cancel', [
            'methods' => 'POST',
            'callback' => [$this, 'cancel_job'],
            'permission_callback' => [$this, 'check_admin_permission'],
            'args' => [
                'id' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_job_id'],
                ],
            ],
        ]);

        // Health check
        register_rest_route($namespace, '/health', [
            'methods' => 'GET',
            'callback' => [$this, 'health_check'],
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * Handle CORS
     */
    public function handle_cors($served, $result, $request, $server) {
        $origin = get_http_origin();
        $allowed_origins = ipinsight_get_option('cors_origins', []);

        if (empty($allowed_origins)) {
            return $served;
        }

        if (in_array($origin, $allowed_origins) || in_array('*', $allowed_origins)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-WP-Nonce');
            header('Access-Control-Allow-Credentials: true');
        }

        if ($request->get_method() === 'OPTIONS') {
            status_header(200);
            exit;
        }

        return $served;
    }

    /**
     * Check API permission
     */
    public function check_api_permission($request) {
        // Admins get unlimited access (skip rate limiting)
        if (is_user_logged_in() && current_user_can('manage_options')) {
            return true;
        }

        // Check rate limiting for non-admin users
        $client_ip = ipinsight_get_client_ip();
        $rate_key = 'api_lookup_' . $client_ip;

        if (ipinsight_check_rate_limit($rate_key, 60, 3600)) { // 60 requests per hour for anonymous users
            return new \WP_Error(
                'rate_limit_exceeded',
                __('Rate limit exceeded. Please try again later.', 'ip-insight'),
                ['status' => 429]
            );
        }

        // Check API key if required
        $require_api_key = ipinsight_get_option('require_api_key', false);

        if ($require_api_key) {
            $api_key = $request->get_header('X-API-Key') ?: $request->get_param('api_key');

            if (empty($api_key)) {
                return new \WP_Error(
                    'missing_api_key',
                    __('API key is required.', 'ip-insight'),
                    ['status' => 401]
                );
            }

            $valid_keys = ipinsight_get_option('api_keys', []);

            if (!in_array($api_key, $valid_keys)) {
                return new \WP_Error(
                    'invalid_api_key',
                    __('Invalid API key.', 'ip-insight'),
                    ['status' => 401]
                );
            }
        }

        return true;
    }

    /**
     * Check admin permission
     */
    public function check_admin_permission($request) {
        if (!current_user_can('manage_options')) {
            return new \WP_Error(
                'insufficient_permissions',
                __('You do not have permission to access this resource.', 'ip-insight'),
                ['status' => 403]
            );
        }

        return true;
    }

    /**
     * Check logged-in user permission (more flexible than admin-only)
     */
    public function check_user_permission($request) {
        // Allow logged-in users
        if (is_user_logged_in()) {
            // Admins get unlimited access (no rate limiting)
            if (current_user_can('manage_options')) {
                return true;
            }

            // Regular logged-in users still get rate limited but more lenient
            $rate_key = 'api_user_' . get_current_user_id();
            if (ipinsight_check_rate_limit($rate_key, 200, 3600)) { // 200 requests per hour for logged-in users
                return new \WP_Error(
                    'rate_limit_exceeded',
                    __('Rate limit exceeded. Please try again later.', 'ip-insight'),
                    ['status' => 429]
                );
            }

            return true;
        }

        // Fall back to API key check for non-logged-in users
        return $this->check_api_permission($request);
    }

    /**
     * Lookup single IP
     */
    public function lookup_ip($request) {
        $ip = $request->get_param('ip');
        $enrich = $request->get_param('enrich');
        $format = $request->get_param('format');

        try {
            // Get IP data
            $data = $this->geoip->get_ip_info($ip, $enrich);

            if (empty($data)) {
                return new \WP_Error(
                    'ip_not_found',
                    __('IP address not found.', 'ip-insight'),
                    ['status' => 404]
                );
            }

            // Update lookup stats
            $this->repository->update_daily_stats(current_time('Y-m-d'), 'lookups_count', 1, true);

            // Format response
            $response = $this->format_ip_response($data, $format);

            return rest_ensure_response($response);

        } catch (\Exception $e) {
            ipinsight_log('API lookup error: ' . $e->getMessage(), 'error');

            return new \WP_Error(
                'lookup_failed',
                __('Failed to lookup IP address.', 'ip-insight'),
                ['status' => 500]
            );
        }
    }

    /**
     * Bulk IP lookup
     */
    public function bulk_lookup($request) {
        $ips = $request->get_param('ips');
        $enrich = $request->get_param('enrich');

        $results = [];
        $errors = [];

        foreach ($ips as $ip) {
            try {
                $data = $this->geoip->get_ip_info($ip, $enrich);

                if ($data) {
                    $results[$ip] = $this->format_ip_response($data);
                } else {
                    $errors[$ip] = __('IP address not found.', 'ip-insight');
                }

            } catch (\Exception $e) {
                $errors[$ip] = $e->getMessage();
            }
        }

        // Update lookup stats
        $this->repository->update_daily_stats(current_time('Y-m-d'), 'lookups_count', count($ips), true);

        $response = [
            'results' => $results,
            'errors' => $errors,
            'total' => count($ips),
            'successful' => count($results),
            'failed' => count($errors),
        ];

        return rest_ensure_response($response);
    }

    /**
     * Get statistics
     */
    public function get_statistics($request) {
        if (!$this->repository) {
            return new \WP_Error('service_unavailable', 'Repository service unavailable', ['status' => 503]);
        }

        $stats = $this->repository->get_database_statistics();
        $provider_stats = $this->enrich ? $this->enrich->get_provider_status() : [];

        $response = [
            'database' => $stats,
            'providers' => $provider_stats,
            'daily_stats' => $this->repository->get_daily_stats(current_time('Y-m-d')),
            'cache_stats' => $this->get_cache_statistics(),
        ];

        return rest_ensure_response($response);
    }

    /**
     * Get providers
     */
    public function get_providers($request) {
        $providers = $this->repository->get_active_providers();

        $response = [];

        foreach ($providers as $provider) {
            $response[] = [
                'type' => $provider['type'],
                'name' => $provider['name'],
                'enabled' => (bool) $provider['enabled'],
                'priority' => $provider['priority'],
                'daily_limit' => $provider['daily_limit'],
                'daily_requests' => $provider['daily_requests'],
                'success_rate' => $provider['success_rate'],
                'last_used' => $provider['last_used'],
                'health_status' => $provider['health_status'],
            ];
        }

        return rest_ensure_response($response);
    }

    /**
     * Import data
     */
    public function import_data($request) {
        $ingest = ipinsight()->get_service('ingest');

        if (!$ingest) {
            return new \WP_Error(
                'service_unavailable',
                __('Import service is not available.', 'ip-insight'),
                ['status' => 503]
            );
        }

        $files = $request->get_file_params();

        if (empty($files['file'])) {
            return new \WP_Error(
                'missing_file',
                __('No file uploaded.', 'ip-insight'),
                ['status' => 400]
            );
        }

        try {
            $result = $ingest->import_csv_file($files['file']);

            return rest_ensure_response($result);

        } catch (\Exception $e) {
            return new \WP_Error(
                'import_failed',
                $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Get jobs
     */
    public function get_jobs($request) {
        if (!$this->repository) {
            return new \WP_Error(
                'service_unavailable',
                __('Repository service unavailable.', 'ip-insight'),
                ['status' => 503]
            );
        }

        $status = $request->get_param('status');
        $type = $request->get_param('type');
        $limit = $request->get_param('limit') ?: 50;

        $args = ['limit' => $limit];

        if ($status) {
            $args['status'] = $status;
        }

        if ($type) {
            $args['type'] = $type;
        }

        if (!$this->repository) {
            return new \WP_Error(
                'service_unavailable',
                __('Repository service not available.', 'ip-insight'),
                ['status' => 503]
            );
        }

        try {
            $jobs = $this->repository->get_jobs($args);
            return rest_ensure_response($jobs);
        } catch (\Exception $e) {
            return new \WP_Error(
                'jobs_failed',
                __('Failed to get jobs: ', 'ip-insight') . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Get single job
     */
    public function get_job($request) {
        $job_id = $request->get_param('id');

        if (!$this->repository) {
            return new \WP_Error(
                'service_unavailable',
                __('Repository service not available.', 'ip-insight'),
                ['status' => 503]
            );
        }

        try {
            $job = $this->repository->get_job($job_id);
        } catch (\Exception $e) {
            return new \WP_Error(
                'job_failed',
                __('Failed to get job: ', 'ip-insight') . $e->getMessage(),
                ['status' => 500]
            );
        }

        if (!$job) {
            return new \WP_Error(
                'job_not_found',
                __('Job not found.', 'ip-insight'),
                ['status' => 404]
            );
        }

        return rest_ensure_response($job);
    }

    /**
     * Cancel job
     */
    public function cancel_job($request) {
        $job_id = $request->get_param('id');

        if (!$this->repository) {
            return new \WP_Error(
                'service_unavailable',
                __('Repository service not available.', 'ip-insight'),
                ['status' => 503]
            );
        }

        try {
            $job = $this->repository->get_job($job_id);
        } catch (\Exception $e) {
            return new \WP_Error(
                'job_failed',
                __('Failed to get job: ', 'ip-insight') . $e->getMessage(),
                ['status' => 500]
            );
        }

        if (!$job) {
            return new \WP_Error(
                'job_not_found',
                __('Job not found.', 'ip-insight'),
                ['status' => 404]
            );
        }

        if ($job['status'] !== IPINSIGHT_JOB_STATUS_PENDING && $job['status'] !== IPINSIGHT_JOB_STATUS_RUNNING) {
            return new \WP_Error(
                'job_not_cancellable',
                __('Job cannot be cancelled.', 'ip-insight'),
                ['status' => 400]
            );
        }

        $updated = $this->repository->update_job($job_id, [
            'status' => IPINSIGHT_JOB_STATUS_CANCELLED,
            'completed_at' => ipinsight_time(),
        ]);

        if ($updated) {
            return rest_ensure_response(['success' => true, 'message' => __('Job cancelled successfully.', 'ip-insight')]);
        } else {
            return new \WP_Error(
                'cancel_failed',
                __('Failed to cancel job.', 'ip-insight'),
                ['status' => 500]
            );
        }
    }

    /**
     * Health check
     */
    public function health_check($request) {
        $database_health = ['status' => 'error', 'message' => 'Repository unavailable'];

        if ($this->repository && method_exists($this->repository, 'check_database_health')) {
            try {
                $database_health = $this->repository->check_database_health();
            } catch (Exception $e) {
                $database_health = ['status' => 'error', 'message' => 'Database check failed: ' . $e->getMessage()];
            }
        }

        $health = [
            'status' => 'ok',
            'timestamp' => current_time('c'),
            'version' => IPINSIGHT_VERSION,
            'database' => $database_health,
            'providers' => [],
        ];

        // Check providers
        if ($this->enrich) {
            $provider_status = $this->enrich->get_provider_status();

            foreach ($provider_status as $type => $status) {
                $health['providers'][$type] = [
                    'enabled' => $status['enabled'],
                    'healthy' => $status['success_rate'] > 50,
                    'success_rate' => $status['success_rate'],
                ];
            }
        }

        // Overall health status
        if (!$health['database']['healthy']) {
            $health['status'] = 'error';
        } elseif (empty($health['providers']) || !array_filter($health['providers'], function($p) { return $p['healthy']; })) {
            $health['status'] = 'warning';
        }

        return rest_ensure_response($health);
    }

    /**
     * Format IP response
     */
    private function format_ip_response($data, $format = 'json') {
        $response = [
            'ip' => $data['ip'],
            'version' => $data['version'],
            'country' => $data['country'],
            'country_code' => $data['country_code'],
            'region' => $data['region'],
            'region_code' => $data['region_code'],
            'city' => $data['city'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'timezone' => $data['timezone'],
            'isp' => $data['isp'],
            'organization' => $data['organization'],
            'as_number' => $data['as_number'],
            'as_name' => $data['as_name'],
            'is_mobile' => $data['is_mobile'],
            'is_proxy' => $data['is_proxy'],
            'is_hosting' => $data['is_hosting'],
            'threat_level' => $data['threat_level'],
            'last_updated' => $data['last_updated'],
            'source' => $data['source'],
        ];

        // Remove null values
        $response = array_filter($response, function($value) {
            return $value !== null;
        });

        return $response;
    }

    /**
     * Get cache statistics
     */
    private function get_cache_statistics() {
        if (!$this->repository) {
            return [
                'hits' => 0,
                'misses' => 0,
                'total' => 0,
                'hit_rate' => 0,
                'error' => 'Repository service unavailable'
            ];
        }

        $today = current_time('Y-m-d');
        $stats = $this->repository->get_daily_stats($today);

        $cache_hits = $stats['cache_hit'] ?? 0;
        $cache_misses = $stats['cache_miss'] ?? 0;
        $total_requests = $cache_hits + $cache_misses;

        return [
            'hits' => $cache_hits,
            'misses' => $cache_misses,
            'total' => $total_requests,
            'hit_rate' => $total_requests > 0 ? round(($cache_hits / $total_requests) * 100, 2) : 0,
        ];
    }

    /**
     * Validate IP parameter
     */
    public function validate_ip_param($value, $request, $param) {
        return $this->validator->validate_ip($value);
    }

    /**
     * Sanitize IP parameter
     */
    public function sanitize_ip_param($value, $request, $param) {
        return $this->validator->sanitize_ip($value);
    }

    /**
     * Validate bulk IPs
     */
    public function validate_bulk_ips($value, $request, $param) {
        if (!is_array($value)) {
            return false;
        }

        if (count($value) > 100) {
            return false; // Limit bulk requests
        }

        foreach ($value as $ip) {
            if (!$this->validator->validate_ip($ip)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Sanitize bulk IPs
     */
    public function sanitize_bulk_ips($value, $request, $param) {
        if (!is_array($value)) {
            return [];
        }

        return array_map([$this->validator, 'sanitize_ip'], $value);
    }

    /**
     * Validate boolean parameter
     */
    public function validate_boolean_param($value, $request, $param) {
        return is_bool($value) || in_array($value, ['true', 'false', '1', '0', 1, 0], true);
    }

    /**
     * Validate format parameter
     */
    public function validate_format_param($value, $request, $param) {
        return in_array($value, ['json', 'xml', 'csv']);
    }

    /**
     * Validate job ID
     */
    public function validate_job_id($value, $request, $param) {
        return is_numeric($value) && $value > 0;
    }

    /**
     * Get API documentation
     */
    public function get_api_documentation() {
        return [
            'version' => $this->version,
            'namespace' => $this->namespace,
            'endpoints' => [
                [
                    'path' => '/lookup/{ip}',
                    'method' => 'GET',
                    'description' => __('Lookup single IP address', 'ip-insight'),
                    'parameters' => [
                        'ip' => __('IP address to lookup', 'ip-insight'),
                        'enrich' => __('Whether to enrich data from external providers', 'ip-insight'),
                        'format' => __('Response format (json, xml, csv)', 'ip-insight'),
                    ],
                ],
                [
                    'path' => '/lookup/bulk',
                    'method' => 'POST',
                    'description' => __('Bulk IP lookup', 'ip-insight'),
                    'parameters' => [
                        'ips' => __('Array of IP addresses to lookup', 'ip-insight'),
                        'enrich' => __('Whether to enrich data from external providers', 'ip-insight'),
                    ],
                ],
                [
                    'path' => '/stats',
                    'method' => 'GET',
                    'description' => __('Get plugin statistics', 'ip-insight'),
                    'permission' => __('Administrator', 'ip-insight'),
                ],
                [
                    'path' => '/providers',
                    'method' => 'GET',
                    'description' => __('Get provider status', 'ip-insight'),
                    'permission' => __('Administrator', 'ip-insight'),
                ],
                [
                    'path' => '/health',
                    'method' => 'GET',
                    'description' => __('Health check endpoint', 'ip-insight'),
                ],
            ],
        ];
    }
}