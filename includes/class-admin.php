<?php
/**
 * Admin Interface Service
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Admin {
    
    private $repository;
    private $validator;
    private $enrich;
    private $ingest;
    private $scheduler;
    
    public function __construct() {
        $this->repository = ipinsight()->get_service('repository');
        $this->validator = ipinsight()->get_service('validator');
        $this->enrich = ipinsight()->get_service('enrich');
        $this->ingest = ipinsight()->get_service('ingest');
        $this->scheduler = ipinsight()->get_service('scheduler');
        
        // Initialization is now handled by Plugin::init_components()
    }
    
    /**
     * Initialize admin interface
     */
    public function init() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        add_action('wp_ajax_ipinsight_lookup', [$this, 'ajax_lookup_ip']);
        add_action('wp_ajax_ipinsight_import', [$this, 'ajax_import_data']);
        add_action('wp_ajax_ipinsight_import_csv', [$this, 'ajax_import_csv']);
        add_action('wp_ajax_ipinsight_import_maxmind', [$this, 'ajax_import_maxmind']);
        add_action('wp_ajax_ipinsight_job_status', [$this, 'ajax_job_status']);
        add_action('wp_ajax_ipinsight_cancel_job', [$this, 'ajax_cancel_job']);
        add_action('wp_ajax_ipinsight_test_provider', [$this, 'ajax_test_provider']);
        add_action('wp_ajax_ipinsight_get_dashboard_data', [$this, 'ajax_get_dashboard_data']);
        add_action('wp_ajax_ipinsight_get_database_stats', [$this, 'ajax_get_database_stats']);
        add_action('admin_notices', [$this, 'admin_notices']);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        $capability = 'manage_options';
        
        // Main menu
        add_menu_page(
            __('IP Insight', 'ip-insight'),
            __('IP Insight', 'ip-insight'),
            $capability,
            'ip-insight',
            [$this, 'dashboard_page'],
            'dashicons-location-alt',
            30
        );
        
        // Dashboard
        add_submenu_page(
            'ip-insight',
            __('Dashboard', 'ip-insight'),
            __('Dashboard', 'ip-insight'),
            $capability,
            'ip-insight',
            [$this, 'dashboard_page']
        );
        
        // Lookup
        add_submenu_page(
            'ip-insight',
            __('IP Lookup', 'ip-insight'),
            __('IP Lookup', 'ip-insight'),
            $capability,
            'ip-insight-lookup',
            [$this, 'lookup_page']
        );
        
        // Import
        add_submenu_page(
            'ip-insight',
            __('Import Data', 'ip-insight'),
            __('Import Data', 'ip-insight'),
            $capability,
            'ip-insight-import',
            [$this, 'import_page']
        );
        
        // Jobs
        add_submenu_page(
            'ip-insight',
            __('Background Jobs', 'ip-insight'),
            __('Jobs', 'ip-insight'),
            $capability,
            'ip-insight-jobs',
            [$this, 'jobs_page']
        );
        
        // Settings
        add_submenu_page(
            'ip-insight',
            __('Settings', 'ip-insight'),
            __('Settings', 'ip-insight'),
            $capability,
            'ip-insight-settings',
            [$this, 'settings_page']
        );
        
        // Tools
        add_submenu_page(
            'ip-insight',
            __('Tools', 'ip-insight'),
            __('Tools', 'ip-insight'),
            $capability,
            'ip-insight-tools',
            [$this, 'tools_page']
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // General settings
        register_setting('ipinsight_general', 'ipinsight_options', [
            'sanitize_callback' => [$this, 'sanitize_general_settings'],
        ]);
        
        // Provider settings
        register_setting('ipinsight_providers', 'ipinsight_providers', [
            'sanitize_callback' => [$this, 'sanitize_provider_settings'],
        ]);
        
        // API settings
        register_setting('ipinsight_api', 'ipinsight_api_settings', [
            'sanitize_callback' => [$this, 'sanitize_api_settings'],
        ]);
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'ip-insight') === false) {
            return;
        }
        
        wp_enqueue_script(
            'ipinsight-admin',
            IPINSIGHT_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery', 'wp-util'],
            IPINSIGHT_VERSION,
            true
        );
        
        wp_enqueue_style(
            'ipinsight-admin',
            IPINSIGHT_PLUGIN_URL . 'assets/css/admin.css',
            [],
            IPINSIGHT_VERSION
        );
        
        wp_localize_script('ipinsight-admin', 'ipinsight_admin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ipinsight_admin'),
            'api_url' => rest_url('ipinsight/v1'),
            'api_key' => ipinsight_get_option('api_key', ''),
            'current_page' => $_GET['page'] ?? 'ip-insight',
            'strings' => [
                'confirm_cancel' => __('Are you sure you want to cancel this job?', 'ip-insight'),
                'lookup_error' => __('Failed to lookup IP address.', 'ip-insight'),
                'import_success' => __('Import started successfully.', 'ip-insight'),
                'import_error' => __('Failed to start import.', 'ip-insight'),
            ],
        ]);
    }
    
    /**
     * Dashboard page
     */
    public function dashboard_page() {
        if (!$this->repository) {
            $stats = ['error' => 'Repository service unavailable'];
            $provider_stats = [];
            $recent_jobs = [];
            $daily_stats = [];
        } else {
            $stats = $this->repository->get_database_statistics();
            $provider_stats = $this->enrich ? $this->enrich->get_provider_status() : [];
            $recent_jobs = $this->repository ? $this->repository->get_jobs(['limit' => 5]) : [];
            $daily_stats = $this->repository->get_daily_stats(current_time('Y-m-d'));
        }
        
        include IPINSIGHT_PLUGIN_DIR . 'templates/admin/dashboard.php';
    }
    
    /**
     * Lookup page
     */
    public function lookup_page() {
        include IPINSIGHT_PLUGIN_DIR . 'templates/admin/lookup.php';
    }
    
    /**
     * Import page
     */
    public function import_page() {
        $upload_info = $this->ingest ? $this->ingest->get_upload_directory_info() : null;
        $import_stats = $this->ingest ? $this->ingest->get_import_statistics() : [];
        $recent_imports = $this->repository ? $this->repository->get_jobs([
            'type' => IPINSIGHT_JOB_TYPE_IMPORT,
            'limit' => 10,
        ]) : [];
        
        include IPINSIGHT_PLUGIN_DIR . 'templates/admin/import.php';
    }
    
    /**
     * Jobs page
     */
    public function jobs_page() {
        $jobs = [];
        $job_stats = [
            'pending' => 0,
            'running' => 0,
            'completed' => 0,
            'failed' => 0,
        ];
        
        if ($this->repository) {
            try {
                $jobs = $this->repository->get_jobs(['limit' => 50]);
                $job_stats = [
                    'pending' => count(array_filter($jobs, function($j) { return $j['status'] === IPINSIGHT_JOB_STATUS_PENDING; })),
                    'running' => count(array_filter($jobs, function($j) { return $j['status'] === IPINSIGHT_JOB_STATUS_RUNNING; })),
                    'completed' => count(array_filter($jobs, function($j) { return $j['status'] === IPINSIGHT_JOB_STATUS_COMPLETED; })),
                    'failed' => count(array_filter($jobs, function($j) { return $j['status'] === IPINSIGHT_JOB_STATUS_FAILED; })),
                ];
            } catch (\Exception $e) {
                ipinsight_log('Failed to get jobs for admin page: ' . $e->getMessage(), 'error');
            }
        }
        
        $cron_status = $this->scheduler ? $this->scheduler->get_cron_status() : null;
        
        include IPINSIGHT_PLUGIN_DIR . 'templates/admin/jobs.php';
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        $active_tab = $_GET['tab'] ?? 'general';
        $options = ipinsight_get_options();
        $provider_options = ipinsight_get_option('providers', []);
        $api_options = ipinsight_get_option('api_settings', []);
        
        include IPINSIGHT_PLUGIN_DIR . 'templates/admin/settings.php';
    }
    
    /**
     * Tools page
     */
    public function tools_page() {
        $db_health = [];
        $db_stats = [];
        
        if ($this->repository && method_exists($this->repository, 'check_database_health')) {
            try {
                $db_health = $this->repository->check_database_health();
                $db_stats = $this->repository->get_database_statistics();
            } catch (Exception $e) {
                ipinsight()->get_service('logger')->error('Failed to get database health/stats: ' . $e->getMessage());
                $db_health = ['status' => 'error', 'message' => 'Database unavailable'];
                $db_stats = ['error' => 'Database unavailable'];
            }
        } else {
            $db_health = ['status' => 'error', 'message' => 'Repository service unavailable'];
            $db_stats = ['error' => 'Repository service unavailable'];
        }
        
        include IPINSIGHT_PLUGIN_DIR . 'templates/admin/tools.php';
    }
    
    /**
     * AJAX IP lookup
     */
    public function ajax_lookup_ip() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }
        
        $ip = sanitize_text_field($_POST['ip'] ?? '');
        $enrich = !empty($_POST['enrich']);
        
        if (empty($ip)) {
            wp_send_json_error(__('IP address is required.', 'ip-insight'));
        }
        
        if (!$this->validator->validate_ip($ip)) {
            wp_send_json_error(__('Invalid IP address.', 'ip-insight'));
        }
        
        try {
            $geoip = ipinsight()->get_service('geoip');
            $data = $geoip->get_ip_info($ip, $enrich);
            
            if ($data) {
                wp_send_json_success($data);
            } else {
                wp_send_json_error(__('IP address not found.', 'ip-insight'));
            }
            
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * AJAX import data
     */
    public function ajax_import_data() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }
        
        if (!$this->ingest) {
            wp_send_json_error(__('Import service not available.', 'ip-insight'));
        }
        
        if (empty($_FILES['file'])) {
            wp_send_json_error(__('No file uploaded.', 'ip-insight'));
        }
        
        try {
            $result = $this->ingest->import_csv_file($_FILES['file']);
            wp_send_json_success($result);
            
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * AJAX job status
     */
    public function ajax_job_status() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }
        
        if (!$this->repository) {
            wp_send_json_error(__('Repository service unavailable.', 'ip-insight'));
            return;
        }
        
        $job_id = intval($_POST['job_id'] ?? 0);
        
        if (!$job_id) {
            wp_send_json_error(__('Invalid job ID.', 'ip-insight'));
        }
        
        try {
            $job = $this->repository->get_job($job_id);
            
            if ($job) {
                wp_send_json_success($job);
            } else {
                wp_send_json_error(__('Job not found.', 'ip-insight'));
            }
        } catch (\Exception $e) {
            wp_send_json_error(__('Failed to get job status: ', 'ip-insight') . $e->getMessage());
        }
    }
    
    /**
     * AJAX cancel job
     */
    public function ajax_cancel_job() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }
        
        if (!$this->repository) {
            wp_send_json_error(__('Repository service unavailable.', 'ip-insight'));
            return;
        }
        
        $job_id = intval($_POST['job_id'] ?? 0);
        
        if (!$job_id) {
            wp_send_json_error(__('Invalid job ID.', 'ip-insight'));
        }
        
        try {
            $job = $this->repository->get_job($job_id);
            
            if (!$job) {
                wp_send_json_error(__('Job not found.', 'ip-insight'));
                return;
            }
            
            if ($job['status'] !== IPINSIGHT_JOB_STATUS_PENDING && $job['status'] !== IPINSIGHT_JOB_STATUS_RUNNING) {
                wp_send_json_error(__('Job cannot be cancelled.', 'ip-insight'));
                return;
            }
            
            $updated = $this->repository->update_job($job_id, [
                'status' => IPINSIGHT_JOB_STATUS_CANCELLED,
                'completed_at' => ipinsight_time(),
            ]);
            
            if ($updated) {
                wp_send_json_success(__('Job cancelled successfully.', 'ip-insight'));
            } else {
                wp_send_json_error(__('Failed to cancel job.', 'ip-insight'));
            }
        } catch (\Exception $e) {
            wp_send_json_error(__('Failed to cancel job: ', 'ip-insight') . $e->getMessage());
        }
    }
    
    /**
     * AJAX test provider
     */
    public function ajax_test_provider() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }
        
        $provider_type = sanitize_text_field($_POST['provider'] ?? '');
        
        if (empty($provider_type)) {
            wp_send_json_error(__('Provider type is required.', 'ip-insight'));
        }
        
        if (!$this->enrich) {
            wp_send_json_error(__('Enrichment service not available.', 'ip-insight'));
        }
        
        try {
            $result = $this->enrich->test_provider($provider_type);
            wp_send_json_success($result);
            
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * Admin notices
     */
    public function admin_notices() {
        $screen = get_current_screen();
        
        if (!$screen || strpos($screen->id, 'ip-insight') === false) {
            return;
        }
        
        // Check database health
        $health = ['healthy' => true, 'issues' => []];
        
        if ($this->repository && method_exists($this->repository, 'check_database_health')) {
            try {
                $health = $this->repository->check_database_health();
            } catch (Exception $e) {
                $health = [
                    'healthy' => false,
                    'issues' => ['Database connection failed: ' . $e->getMessage()]
                ];
            }
        } else {
            $health = [
                'healthy' => false,
                'issues' => ['Repository service is not available']
            ];
        }
        
        if (!$health['healthy']) {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>' . __('IP Insight Database Issues:', 'ip-insight') . '</strong> ';
            echo implode(', ', $health['issues']);
            echo '</p></div>';
        }
        
        // Check provider configuration
        if ($this->enrich) {
            $provider_status = $this->enrich->get_provider_status();
            $enabled_providers = array_filter($provider_status, function($p) { return $p['enabled']; });
            
            if (empty($enabled_providers)) {
                echo '<div class="notice notice-warning"><p>';
                echo __('No external providers are configured. IP enrichment will be limited to local data.', 'ip-insight');
                echo ' <a href="' . admin_url('admin.php?page=ip-insight-settings&tab=providers') . '">';
                echo __('Configure providers', 'ip-insight') . '</a>';
                echo '</p></div>';
            }
        }
        
        // Check cron status
        if ($this->scheduler) {
            $cron_status = $this->scheduler->get_cron_status();
            
            if (!$cron_status['cron_enabled']) {
                echo '<div class="notice notice-error"><p>';
                echo __('WordPress cron is disabled. Background jobs will not work properly.', 'ip-insight');
                echo '</p></div>';
            } elseif (!$cron_status['cron_working']) {
                echo '<div class="notice notice-warning"><p>';
                echo __('WordPress cron may not be working properly. Background jobs may be delayed.', 'ip-insight');
                echo '</p></div>';
            }
        }
    }
    
    /**
     * Sanitize general settings
     */
    public function sanitize_general_settings($input) {
        $sanitized = [];
        
        // Cache TTL
        $sanitized['cache_ttl'] = $this->validator->validate_ttl($input['cache_ttl'] ?? 3600) ? intval($input['cache_ttl']) : 3600;
        
        // Rate limit
        $sanitized['rate_limit'] = $this->validator->validate_rate_limit($input['rate_limit'] ?? 100) ? intval($input['rate_limit']) : 100;
        
        // Auto refresh
        $sanitized['auto_refresh'] = !empty($input['auto_refresh']);
        $sanitized['auto_refresh_limit'] = intval($input['auto_refresh_limit'] ?? 50);
        
        // Debug mode
        $sanitized['debug_mode'] = !empty($input['debug_mode']);
        
        // Daily reports
        $sanitized['daily_reports'] = !empty($input['daily_reports']);
        
        // Private IP handling
        $sanitized['allow_private_ips'] = !empty($input['allow_private_ips']);
        
        return $sanitized;
    }
    
    /**
     * Sanitize provider settings
     */
    public function sanitize_provider_settings($input) {
        $sanitized = [];
        
        foreach ($input as $provider => $settings) {
            $sanitized[$provider] = [];
            
            // Enabled
            $sanitized[$provider]['enabled'] = !empty($settings['enabled']);
            
            // Priority
            $sanitized[$provider]['priority'] = intval($settings['priority'] ?? 1);
            
            // API key
            if (!empty($settings['api_key'])) {
                $sanitized[$provider]['api_key'] = sanitize_text_field($settings['api_key']);
            }
            
            // Daily limit
            $sanitized[$provider]['daily_limit'] = intval($settings['daily_limit'] ?? 1000);
            
            // Rate limit
            $sanitized[$provider]['rate_limit'] = intval($settings['rate_limit'] ?? 10);
        }
        
        return $sanitized;
    }
    
    /**
     * Sanitize API settings
     */
    public function sanitize_api_settings($input) {
        $sanitized = [];
        
        // Require API key
        $sanitized['require_api_key'] = !empty($input['require_api_key']);
        
        // API keys
        if (!empty($input['api_keys'])) {
            $keys = explode('\n', $input['api_keys']);
            $sanitized['api_keys'] = array_filter(array_map('trim', $keys));
        }
        
        // CORS origins
        if (!empty($input['cors_origins'])) {
            $origins = explode('\n', $input['cors_origins']);
            $sanitized['cors_origins'] = array_filter(array_map('trim', $origins));
        }
        
        // Rate limiting
        $sanitized['api_rate_limit'] = intval($input['api_rate_limit'] ?? 100);
        
        return $sanitized;
    }
    
    /**
     * Get admin menu capability
     */
    public function get_menu_capability() {
        return apply_filters('ipinsight_admin_capability', 'manage_options');
    }
    
    /**
     * Check if current user can access admin
     */
    public function can_access_admin() {
        return current_user_can($this->get_menu_capability());
    }
    
    /**
     * Get admin page URL
     */
    public function get_admin_url($page = '', $args = []) {
        $url = admin_url('admin.php?page=ip-insight' . ($page ? '-' . $page : ''));
        
        if (!empty($args)) {
            $url = add_query_arg($args, $url);
        }
        
        return $url;
    }
    
    /**
     * Render admin notice
     */
    public function render_notice($message, $type = 'info', $dismissible = true) {
        $classes = ['notice', 'notice-' . $type];
        
        if ($dismissible) {
            $classes[] = 'is-dismissible';
        }
        
        echo '<div class="' . implode(' ', $classes) . '"><p>' . esc_html($message) . '</p></div>';
    }
    
    /**
     * Get dashboard widgets data
     */
    public function get_dashboard_widgets() {
        if (!$this->repository) {
            return [
                'total_ips' => [
                    'title' => __('Total IP Records', 'ip-insight'),
                    'value' => 'N/A',
                    'icon' => 'dashicons-location-alt',
                ],
                'todays_lookups' => [
                    'title' => __('Today\'s Lookups', 'ip-insight'),
                    'value' => 'N/A',
                    'icon' => 'dashicons-search',
                ],
                'cache_hit_rate' => [
                    'title' => __('Cache Hit Rate', 'ip-insight'),
                    'value' => 'N/A',
                    'icon' => 'dashicons-performance',
                ],
                'database_size' => [
                    'title' => __('Database Size', 'ip-insight'),
                    'value' => 'N/A',
                    'icon' => 'dashicons-database',
                ],
            ];
        }
        
        $stats = $this->repository->get_database_statistics();
        $today_stats = $this->repository->get_daily_stats(current_time('Y-m-d'));
        
        return [
            'total_ips' => [
                'title' => __('Total IP Records', 'ip-insight'),
                'value' => number_format($stats['total_records']),
                'icon' => 'dashicons-location-alt',
            ],
            'todays_lookups' => [
                'title' => __('Today\'s Lookups', 'ip-insight'),
                'value' => number_format($today_stats['lookups_count'] ?? 0),
                'icon' => 'dashicons-search',
            ],
            'cache_hit_rate' => [
                'title' => __('Cache Hit Rate', 'ip-insight'),
                'value' => $this->calculate_cache_hit_rate($today_stats) . '%',
                'icon' => 'dashicons-performance',
            ],
            'database_size' => [
                'title' => __('Database Size', 'ip-insight'),
                'value' => ipinsight_format_bytes($stats['database_size']),
                'icon' => 'dashicons-database',
            ],
        ];
    }
    
    /**
     * AJAX import CSV
     */
    public function ajax_import_csv() {
        check_ajax_referer('ipinsight_import', 'import_nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }
        
        if (!$this->ingest) {
            wp_send_json_error(__('Import service not available.', 'ip-insight'));
        }
        
        if (empty($_FILES['import_file'])) {
            wp_send_json_error(__('No file uploaded.', 'ip-insight'));
        }
        
        try {
            $options = [
                'source' => sanitize_text_field($_POST['source'] ?? ''),
                'batch_size' => intval($_POST['batch_size'] ?? 100),
                'overwrite' => !empty($_POST['overwrite']),
                'background' => !empty($_POST['background']),
                'format' => 'generic'
            ];
            
            $result = $this->ingest->import_csv($_FILES['import_file'], $options);
            wp_send_json_success($result);
            
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * AJAX import MaxMind
     */
    public function ajax_import_maxmind() {
        check_ajax_referer('ipinsight_import_maxmind', 'maxmind_import_nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }
        
        if (!$this->ingest) {
            wp_send_json_error(__('Import service not available.', 'ip-insight'));
        }
        
        try {
            $options = [
                'source' => sanitize_text_field($_POST['source'] ?? 'MaxMind GeoLite2'),
                'batch_size' => intval($_POST['batch_size'] ?? 500),
                'overwrite' => !empty($_POST['overwrite'])
            ];
            
            $result = $this->ingest->import_maxmind_csv($options);
            
            if (is_wp_error($result)) {
                wp_send_json_error($result->get_error_message());
            }
            
            wp_send_json_success($result);
            
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * Calculate cache hit rate
     */
    private function calculate_cache_hit_rate($stats) {
        $hits = $stats['cache_hit'] ?? 0;
        $misses = $stats['cache_miss'] ?? 0;
        $total = $hits + $misses;
        
        return $total > 0 ? round(($hits / $total) * 100, 1) : 0;
    }
    
    /**
     * Get import statistics
     */
    public function get_import_stats() {
        if (!$this->ingest) {
            return false;
        }
        
        return $this->ingest->get_import_stats();
    }
    
    /**
     * Get job queue status
     */
    public function get_job_queue_status() {
        if (!$this->scheduler) {
            return false;
        }
        
        return $this->scheduler->get_job_queue_status();
    }
    
    /**
     * AJAX handler for getting dashboard data
     */
    public function ajax_get_dashboard_data() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ipinsight_admin_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce']);
            return;
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        
        try {
            $data = [];
            
            // Get database statistics
            if ($this->repository) {
                $data['stats'] = $this->repository->get_database_statistics();
                $data['daily'] = $this->repository->get_daily_stats(current_time('Y-m-d'));
            }
            
            // Get provider status
            if ($this->enrich) {
                $data['providers'] = $this->enrich->get_provider_status();
            }
            
            // Get recent jobs
            if ($this->repository) {
                $data['recent_jobs'] = $this->repository->get_jobs(['limit' => 5]);
            }
            
            wp_send_json_success($data);
            
        } catch (Exception $e) {
            wp_send_json_error(['message' => 'Failed to get dashboard data: ' . $e->getMessage()]);
        }
    }
    
    /**
     * AJAX handler for getting database statistics
     */
    public function ajax_get_database_stats() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ipinsight_admin_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce']);
            return;
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        
        try {
            if (!$this->repository) {
                wp_send_json_error(['message' => 'Repository service unavailable']);
                return;
            }
            
            $stats = $this->repository->get_database_statistics();
            wp_send_json_success($stats);
            
        } catch (Exception $e) {
            wp_send_json_error(['message' => 'Failed to get database stats: ' . $e->getMessage()]);
        }
    }
}