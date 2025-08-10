<?php
/**
 * Admin API Class
 * 
 * @package IPInsight
 */

namespace IPInsight\API;

if (!defined('ABSPATH')) {
    exit;
}

class AdminAPI {
    
    /**
     * API namespace
     *
     * @var string
     */
    private $namespace = 'ipinsight/v1/admin';
    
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
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        // Dashboard statistics
        register_rest_route($this->namespace, '/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'get_stats'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Database health
        register_rest_route($this->namespace, '/health', [
            'methods' => 'GET',
            'callback' => [$this, 'get_health'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Provider status
        register_rest_route($this->namespace, '/providers', [
            'methods' => 'GET',
            'callback' => [$this, 'get_providers'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Test provider
        register_rest_route($this->namespace, '/providers/(?P<provider>[a-zA-Z0-9_-]+)/test', [
            'methods' => 'POST',
            'callback' => [$this, 'test_provider'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Reset provider quota
        register_rest_route($this->namespace, '/providers/(?P<provider>[a-zA-Z0-9_-]+)/reset', [
            'methods' => 'POST',
            'callback' => [$this, 'reset_provider'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Import data
        register_rest_route($this->namespace, '/import', [
            'methods' => 'POST',
            'callback' => [$this, 'import_data'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Get import status
        register_rest_route($this->namespace, '/import/(?P<id>\\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_import_status'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Cancel import
        register_rest_route($this->namespace, '/import/(?P<id>\\d+)/cancel', [
            'methods' => 'POST',
            'callback' => [$this, 'cancel_import'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Background jobs
        register_rest_route($this->namespace, '/jobs', [
            'methods' => 'GET',
            'callback' => [$this, 'get_jobs'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Get job details
        register_rest_route($this->namespace, '/jobs/(?P<id>\\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_job'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Cancel job
        register_rest_route($this->namespace, '/jobs/(?P<id>\\d+)/cancel', [
            'methods' => 'POST',
            'callback' => [$this, 'cancel_job'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Clear completed jobs
        register_rest_route($this->namespace, '/jobs/clear', [
            'methods' => 'POST',
            'callback' => [$this, 'clear_jobs'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Database operations
        register_rest_route($this->namespace, '/database/vacuum', [
            'methods' => 'POST',
            'callback' => [$this, 'vacuum_database'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        register_rest_route($this->namespace, '/database/cleanup', [
            'methods' => 'POST',
            'callback' => [$this, 'cleanup_database'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        register_rest_route($this->namespace, '/database/export', [
            'methods' => 'POST',
            'callback' => [$this, 'export_database'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Cache operations
        register_rest_route($this->namespace, '/cache/clear', [
            'methods' => 'POST',
            'callback' => [$this, 'clear_cache'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        register_rest_route($this->namespace, '/cache/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'get_cache_stats'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // System diagnostics
        register_rest_route($this->namespace, '/diagnostics', [
            'methods' => 'GET',
            'callback' => [$this, 'get_diagnostics'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Performance test
        register_rest_route($this->namespace, '/performance', [
            'methods' => 'POST',
            'callback' => [$this, 'run_performance_test'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        // Logs
        register_rest_route($this->namespace, '/logs', [
            'methods' => 'GET',
            'callback' => [$this, 'get_logs'],
            'permission_callback' => [$this, 'check_permission']
        ]);
        
        register_rest_route($this->namespace, '/logs/clear', [
            'methods' => 'POST',
            'callback' => [$this, 'clear_logs'],
            'permission_callback' => [$this, 'check_permission']
        ]);
    }
    
    /**
     * Get dashboard statistics
     */
    public function get_stats($request) {
        try {
            $repository = ipinsight()->get_service('repository');
            if (!$repository) {
                return $this->error_response('service_unavailable', 'Repository service unavailable', 503);
            }
            
            $stats = $repository->get_dashboard_stats();
            
            return $this->success_response($stats);
            
        } catch (\Exception $e) {
            return $this->error_response('stats_failed', 'Failed to get statistics: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get system health
     */
    public function get_health($request) {
        try {
            $health = [
                'database' => $this->check_database_health(),
                'providers' => $this->check_providers_health(),
                'cron' => $this->check_cron_health(),
                'cache' => $this->check_cache_health(),
                'disk_space' => $this->check_disk_space()
            ];
            
            return $this->success_response($health);
            
        } catch (\Exception $e) {
            return $this->error_response('health_check_failed', 'Health check failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get provider status
     */
    public function get_providers($request) {
        try {
            $geoip = ipinsight()->get_service('geoip');
            if (!$geoip) {
                return $this->error_response('service_unavailable', 'GeoIP service unavailable', 503);
            }
            
            $providers = $geoip->get_all_provider_status();
            
            return $this->success_response($providers);
            
        } catch (\Exception $e) {
            return $this->error_response('providers_failed', 'Failed to get providers: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Test provider
     */
    public function test_provider($request) {
        $provider = $request->get_param('provider');
        
        try {
            $geoip = ipinsight()->get_service('geoip');
            if (!$geoip) {
                return $this->error_response('service_unavailable', 'GeoIP service unavailable', 503);
            }
            
            $result = $geoip->test_provider($provider);
            
            if (is_wp_error($result)) {
                return $this->error_response(
                    $result->get_error_code(),
                    $result->get_error_message(),
                    $result->get_error_data()['status'] ?? 500
                );
            }
            
            return $this->success_response($result);
            
        } catch (\Exception $e) {
            return $this->error_response('test_failed', 'Provider test failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Reset provider quota
     */
    public function reset_provider($request) {
        $provider = $request->get_param('provider');
        
        try {
            $geoip = ipinsight()->get_service('geoip');
            if (!$geoip) {
                return $this->error_response('service_unavailable', 'GeoIP service unavailable', 503);
            }
            
            $result = $geoip->reset_provider_quota($provider);
            
            return $this->success_response(['reset' => $result]);
            
        } catch (\Exception $e) {
            return $this->error_response('reset_failed', 'Provider reset failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Import data
     */
    public function import_data($request) {
        try {
            $ingest = ipinsight()->get_service('ingest');
            if (!$ingest) {
                return $this->error_response('service_unavailable', 'Ingest service unavailable', 503);
            }
            
            $result = $ingest->handle_api_upload($request);
            
            if (is_wp_error($result)) {
                return $this->error_response(
                    $result->get_error_code(),
                    $result->get_error_message(),
                    $result->get_error_data()['status'] ?? 500
                );
            }
            
            return $this->success_response($result);
            
        } catch (\Exception $e) {
            return $this->error_response('import_failed', 'Import failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get import status
     */
    public function get_import_status($request) {
        $import_id = $request->get_param('id');
        
        try {
            $scheduler = ipinsight()->get_service('scheduler');
            if (!$scheduler) {
                return $this->error_response('service_unavailable', 'Scheduler service unavailable', 503);
            }
            
            $status = $scheduler->get_import_status($import_id);
            
            if (!$status) {
                return $this->error_response('import_not_found', 'Import not found', 404);
            }
            
            return $this->success_response($status);
            
        } catch (\Exception $e) {
            return $this->error_response('status_failed', 'Failed to get import status: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Cancel import
     */
    public function cancel_import($request) {
        $import_id = $request->get_param('id');
        
        try {
            $scheduler = ipinsight()->get_service('scheduler');
            if (!$scheduler) {
                return $this->error_response('service_unavailable', 'Scheduler service unavailable', 503);
            }
            
            $result = $scheduler->cancel_import($import_id);
            
            return $this->success_response(['cancelled' => $result]);
            
        } catch (\Exception $e) {
            return $this->error_response('cancel_failed', 'Failed to cancel import: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get background jobs
     */
    public function get_jobs($request) {
        try {
            $scheduler = ipinsight()->get_service('scheduler');
            if (!$scheduler) {
                return $this->error_response('service_unavailable', 'Scheduler service unavailable', 503);
            }
            
            $jobs = $scheduler->get_all_jobs();
            
            return $this->success_response($jobs);
            
        } catch (\Exception $e) {
            return $this->error_response('jobs_failed', 'Failed to get jobs: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get job details
     */
    public function get_job($request) {
        $job_id = $request->get_param('id');
        
        try {
            $scheduler = ipinsight()->get_service('scheduler');
            if (!$scheduler) {
                return $this->error_response('service_unavailable', 'Scheduler service unavailable', 503);
            }
            
            $job = $scheduler->get_job_details($job_id);
            
            if (!$job) {
                return $this->error_response('job_not_found', 'Job not found', 404);
            }
            
            return $this->success_response($job);
            
        } catch (\Exception $e) {
            return $this->error_response('job_failed', 'Failed to get job: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Cancel job
     */
    public function cancel_job($request) {
        $job_id = $request->get_param('id');
        
        try {
            $scheduler = ipinsight()->get_service('scheduler');
            if (!$scheduler) {
                return $this->error_response('service_unavailable', 'Scheduler service unavailable', 503);
            }
            
            $result = $scheduler->cancel_job($job_id);
            
            return $this->success_response(['cancelled' => $result]);
            
        } catch (\Exception $e) {
            return $this->error_response('cancel_failed', 'Failed to cancel job: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Clear completed jobs
     */
    public function clear_jobs($request) {
        try {
            $scheduler = ipinsight()->get_service('scheduler');
            if (!$scheduler) {
                return $this->error_response('service_unavailable', 'Scheduler service unavailable', 503);
            }
            
            $result = $scheduler->clear_completed_jobs();
            
            return $this->success_response(['cleared' => $result]);
            
        } catch (\Exception $e) {
            return $this->error_response('clear_failed', 'Failed to clear jobs: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Vacuum database
     */
    public function vacuum_database($request) {
        try {
            $repository = ipinsight()->get_service('repository');
            if (!$repository) {
                return $this->error_response('service_unavailable', 'Repository service unavailable', 503);
            }
            
            $result = $repository->vacuum_database();
            
            return $this->success_response(['vacuumed' => $result]);
            
        } catch (\Exception $e) {
            return $this->error_response('vacuum_failed', 'Database vacuum failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Cleanup database
     */
    public function cleanup_database($request) {
        try {
            $repository = ipinsight()->get_service('repository');
            if (!$repository) {
                return $this->error_response('service_unavailable', 'Repository service unavailable', 503);
            }
            
            $result = $repository->cleanup_old_data();
            
            return $this->success_response($result);
            
        } catch (\Exception $e) {
            return $this->error_response('cleanup_failed', 'Database cleanup failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Export database
     */
    public function export_database($request) {
        try {
            $repository = ipinsight()->get_service('repository');
            if (!$repository) {
                return $this->error_response('service_unavailable', 'Repository service unavailable', 503);
            }
            
            $export_url = $repository->export_database();
            
            return $this->success_response(['export_url' => $export_url]);
            
        } catch (\Exception $e) {
            return $this->error_response('export_failed', 'Database export failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Clear cache
     */
    public function clear_cache($request) {
        try {
            wp_cache_flush();
            
            // Clear plugin-specific transients
            global $wpdb;
            $wpdb->query(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ipinsight_%' OR option_name LIKE '_transient_timeout_ipinsight_%'"
            );
            
            return $this->success_response(['cleared' => true]);
            
        } catch (\Exception $e) {
            return $this->error_response('cache_clear_failed', 'Cache clear failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get cache statistics
     */
    public function get_cache_stats($request) {
        try {
            $repository = ipinsight()->get_service('repository');
            if (!$repository) {
                return $this->error_response('service_unavailable', 'Repository service unavailable', 503);
            }
            
            $stats = $repository->get_cache_stats();
            
            return $this->success_response($stats);
            
        } catch (\Exception $e) {
            return $this->error_response('cache_stats_failed', 'Failed to get cache stats: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get system diagnostics
     */
    public function get_diagnostics($request) {
        try {
            $diagnostics = [
                'php' => [
                    'version' => PHP_VERSION,
                    'memory_limit' => ini_get('memory_limit'),
                    'max_execution_time' => ini_get('max_execution_time'),
                    'extensions' => get_loaded_extensions()
                ],
                'wordpress' => [
                    'version' => get_bloginfo('version'),
                    'multisite' => is_multisite(),
                    'debug' => WP_DEBUG,
                    'memory_limit' => WP_MEMORY_LIMIT
                ],
                'plugin' => [
                    'version' => IPINSIGHT_VERSION,
                    'db_type' => IPINSIGHT_DB_TYPE,
                    'debug' => IPINSIGHT_DEBUG
                ],
                'server' => [
                    'software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                    'os' => PHP_OS,
                    'architecture' => php_uname('m')
                ]
            ];
            
            return $this->success_response($diagnostics);
            
        } catch (\Exception $e) {
            return $this->error_response('diagnostics_failed', 'Failed to get diagnostics: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Run performance test
     */
    public function run_performance_test($request) {
        try {
            $start_time = microtime(true);
            $start_memory = memory_get_usage();
            
            // Test database performance
            $repository = ipinsight()->get_service('repository');
            $db_start = microtime(true);
            $repository->get_stats();
            $db_time = microtime(true) - $db_start;
            
            // Test IP lookup performance
            $geoip = ipinsight()->get_service('geoip');
            $lookup_start = microtime(true);
            $geoip->lookup('8.8.8.8');
            $lookup_time = microtime(true) - $lookup_start;
            
            $total_time = microtime(true) - $start_time;
            $memory_used = memory_get_usage() - $start_memory;
            
            $results = [
                'total_time' => round($total_time * 1000, 2) . 'ms',
                'database_time' => round($db_time * 1000, 2) . 'ms',
                'lookup_time' => round($lookup_time * 1000, 2) . 'ms',
                'memory_used' => size_format($memory_used),
                'peak_memory' => size_format(memory_get_peak_usage())
            ];
            
            return $this->success_response($results);
            
        } catch (\Exception $e) {
            return $this->error_response('performance_test_failed', 'Performance test failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get logs
     */
    public function get_logs($request) {
        try {
            $logger = ipinsight()->get_service('logger');
            if (!$logger) {
                return $this->error_response('service_unavailable', 'Logger service unavailable', 503);
            }
            
            $logs = $logger->get_recent_logs();
            
            return $this->success_response($logs);
            
        } catch (\Exception $e) {
            return $this->error_response('logs_failed', 'Failed to get logs: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Clear logs
     */
    public function clear_logs($request) {
        try {
            $logger = ipinsight()->get_service('logger');
            if (!$logger) {
                return $this->error_response('service_unavailable', 'Logger service unavailable', 503);
            }
            
            $result = $logger->clear_logs();
            
            return $this->success_response(['cleared' => $result]);
            
        } catch (\Exception $e) {
            return $this->error_response('clear_logs_failed', 'Failed to clear logs: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Check permission
     */
    public function check_permission($request) {
        return current_user_can('manage_options');
    }
    
    /**
     * Check database health
     */
    private function check_database_health() {
        try {
            $repository = ipinsight()->get_service('repository');
            if (!$repository) {
                return ['status' => 'error', 'message' => 'Repository service unavailable'];
            }
            
            if (!method_exists($repository, 'check_database_health')) {
                return ['status' => 'error', 'message' => 'Database health check method not available'];
            }
            
            $health = $repository->check_database_health();
            return ['status' => 'ok', 'data' => $health];
            
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Check providers health
     */
    private function check_providers_health() {
        try {
            $geoip = ipinsight()->get_service('geoip');
            if (!$geoip) {
                return ['status' => 'error', 'message' => 'GeoIP service unavailable'];
            }
            
            $providers = $geoip->get_provider_health();
            return ['status' => 'ok', 'data' => $providers];
            
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Check cron health
     */
    private function check_cron_health() {
        $cron_disabled = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
        $next_cron = wp_next_scheduled('ipinsight_daily_maintenance');
        
        return [
            'status' => $cron_disabled ? 'warning' : 'ok',
            'disabled' => $cron_disabled,
            'next_run' => $next_cron ? date('Y-m-d H:i:s', $next_cron) : 'Not scheduled'
        ];
    }
    
    /**
     * Check cache health
     */
    private function check_cache_health() {
        $cache_enabled = wp_using_ext_object_cache();
        
        return [
            'status' => 'ok',
            'external_cache' => $cache_enabled,
            'cache_type' => $cache_enabled ? 'External' : 'Database'
        ];
    }
    
    /**
     * Check disk space
     */
    private function check_disk_space() {
        $upload_dir = wp_upload_dir();
        $free_bytes = disk_free_space($upload_dir['basedir']);
        $total_bytes = disk_total_space($upload_dir['basedir']);
        
        $free_gb = $free_bytes / (1024 * 1024 * 1024);
        $usage_percent = (($total_bytes - $free_bytes) / $total_bytes) * 100;
        
        return [
            'status' => $free_gb < 1 ? 'warning' : 'ok',
            'free_space' => size_format($free_bytes),
            'total_space' => size_format($total_bytes),
            'usage_percent' => round($usage_percent, 2)
        ];
    }
    
    /**
     * Success response
     */
    private function success_response($data) {
        return rest_ensure_response([
            'success' => true,
            'data' => $data,
            'timestamp' => time()
        ]);
    }
    
    /**
     * Error response
     */
    private function error_response($code, $message, $status = 400) {
        return new \WP_Error($code, $message, [
            'status' => $status,
            'response' => [
                'success' => false,
                'error' => [
                    'code' => $code,
                    'message' => $message
                ],
                'timestamp' => time()
            ]
        ]);
    }
}