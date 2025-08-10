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
        // Use lazy loading for services - don't initialize in constructor
        $this->repository = null;
        $this->validator = null;
        $this->enrich = null;
        $this->ingest = null;
        $this->scheduler = null;

        // Initialization is now handled by Plugin::init_components()
    }

    /**
     * Get repository service with lazy loading
     */
    private function get_repository() {
        if ($this->repository === null) {
            $this->repository = ipinsight()->get_service('repository');
        }
        return $this->repository;
    }

    /**
     * Get enrich service with lazy loading
     */
    private function get_enrich() {
        if ($this->enrich === null) {
            $this->enrich = ipinsight()->get_service('enrich');
        }
        return $this->enrich;
    }

    /**
     * Get scheduler service with lazy loading
     */
    private function get_scheduler() {
        if ($this->scheduler === null) {
            $this->scheduler = ipinsight()->get_service('scheduler');
        }
        return $this->scheduler;
    }

    /**
     * Get validator service with lazy loading
     */
    private function get_validator() {
        if ($this->validator === null) {
            $this->validator = ipinsight()->get_service('validator');
        }
        return $this->validator;
    }

    /**
     * Get ingest service with lazy loading
     */
    private function get_ingest() {
        if ($this->ingest === null) {
            $this->ingest = ipinsight()->get_service('ingest');
        }
        return $this->ingest;
    }

    /**
     * Check if repository is ready for database operations
     */
    private function is_repository_ready() {
        $repository = $this->get_repository();
        return $repository && $repository->is_ready();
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
    add_action('wp_ajax_ipinsight_process_pending_jobs', [$this, 'ajax_process_pending_jobs']);
    // Jobs page buttons: Test Cron and Clear Completed
    add_action('wp_ajax_ipinsight_test_cron', [$this, 'ajax_test_cron']);
    add_action('wp_ajax_ipinsight_clear_completed_jobs', [$this, 'ajax_clear_completed_jobs']);
        add_action('wp_ajax_ipinsight_test_provider', [$this, 'ajax_test_provider']);
        add_action('wp_ajax_ipinsight_get_dashboard_data', [$this, 'ajax_get_dashboard_data']);
        add_action('wp_ajax_ipinsight_get_database_stats', [$this, 'ajax_get_database_stats']);

        // Tools page handlers
        add_action('wp_ajax_ipinsight_get_cache_stats', [$this, 'ajax_get_cache_stats']);
        add_action('wp_ajax_ipinsight_database_operation', [$this, 'ajax_database_operation']);
        add_action('wp_ajax_ipinsight_database_cleanup', [$this, 'ajax_database_cleanup']);
        add_action('wp_ajax_ipinsight_truncate_database', [$this, 'ajax_truncate_database']);
        add_action('wp_ajax_ipinsight_reset_database', [$this, 'ajax_reset_database']);
        add_action('wp_ajax_ipinsight_cache_operation', [$this, 'ajax_cache_operation']);
        add_action('wp_ajax_ipinsight_test_cache', [$this, 'ajax_test_cache']);
        add_action('wp_ajax_ipinsight_export_data', [$this, 'ajax_export_data']);
        add_action('wp_ajax_ipinsight_import_url', [$this, 'ajax_import_url']);
        add_action('wp_ajax_ipinsight_get_export_history', [$this, 'ajax_get_export_history']);
        add_action('wp_ajax_ipinsight_delete_export', [$this, 'ajax_delete_export']);
        add_action('wp_ajax_ipinsight_get_cron_status', [$this, 'ajax_get_cron_status']);
        add_action('wp_ajax_ipinsight_get_log_info', [$this, 'ajax_get_log_info']);
        add_action('wp_ajax_ipinsight_get_system_info', [$this, 'ajax_get_system_info']);
        add_action('wp_ajax_ipinsight_maintenance_operation', [$this, 'ajax_maintenance_operation']);
        add_action('wp_ajax_ipinsight_view_log', [$this, 'ajax_view_log']);
        add_action('wp_ajax_ipinsight_clear_logs', [$this, 'ajax_clear_logs']);
        add_action('wp_ajax_ipinsight_download_logs', [$this, 'ajax_download_logs']);
        add_action('wp_ajax_ipinsight_health_check', [$this, 'ajax_health_check']);
        add_action('wp_ajax_ipinsight_performance_test', [$this, 'ajax_performance_test']);
        add_action('wp_ajax_ipinsight_debug_report', [$this, 'ajax_debug_report']);
        add_action('wp_ajax_ipinsight_export_config', [$this, 'ajax_export_config']);
        add_action('wp_ajax_ipinsight_check_permissions', [$this, 'ajax_check_permissions']);

    // Chunked upload and internal logging endpoints
    add_action('wp_ajax_ipinsight_upload_init', [$this, 'ajax_upload_init']);
    add_action('wp_ajax_ipinsight_upload_chunk', [$this, 'ajax_upload_chunk']);
    add_action('wp_ajax_ipinsight_upload_complete', [$this, 'ajax_upload_complete']);
    add_action('wp_ajax_ipinsight_log_admin_ajax', [$this, 'ajax_log_admin_ajax']);

        // Settings page handlers
        add_action('wp_ajax_ipinsight_reset_quota', [$this, 'ajax_reset_quota']);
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
        register_setting('ipinsight_general_settings', 'ipinsight_options', [
            'sanitize_callback' => [$this, 'sanitize_general_settings'],
        ]);

        // Provider settings
        register_setting('ipinsight_provider_settings', 'ipinsight_providers', [
            'sanitize_callback' => [$this, 'sanitize_provider_settings'],
        ]);

        // API settings
        register_setting('ipinsight_api_settings', 'ipinsight_api_settings', [
            'sanitize_callback' => [$this, 'sanitize_api_settings'],
        ]);

        // Performance settings
        register_setting('ipinsight_performance_settings', 'ipinsight_performance', [
            'sanitize_callback' => [$this, 'sanitize_performance_settings'],
        ]);

        // Security settings
        register_setting('ipinsight_security_settings', 'ipinsight_security', [
            'sanitize_callback' => [$this, 'sanitize_security_settings'],
        ]);
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'ip-insight') === false) {
            return;
        }

        // Cache-bust admin assets using file modification time to ensure latest JS is loaded
    $admin_js_path = IPINSIGHT_PLUGIN_DIR . 'assets/js/admin.js';
    $admin_css_path = IPINSIGHT_PLUGIN_DIR . 'assets/css/admin.css';
        $admin_js_ver = @file_exists($admin_js_path) ? @filemtime($admin_js_path) : IPINSIGHT_VERSION;
        $admin_css_ver = @file_exists($admin_css_path) ? @filemtime($admin_css_path) : IPINSIGHT_VERSION;

        wp_enqueue_script(
            'ipinsight-admin',
            IPINSIGHT_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery', 'wp-util'],
            $admin_js_ver,
            true
        );

        wp_enqueue_style(
            'ipinsight-admin',
            IPINSIGHT_PLUGIN_URL . 'assets/css/admin.css',
            [],
            $admin_css_ver
        );

        wp_localize_script('ipinsight-admin', 'ipinsight_admin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ipinsight_admin'),
            // Nonce for WordPress REST API cookie authentication
            'rest_nonce' => wp_create_nonce('wp_rest'),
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
        // Initialize variables with defaults
        $stats = ['error' => 'Service unavailable'];
        $provider_stats = [];
        $recent_jobs = [];
        $daily_stats = [];

        // Safely get data from services using lazy loading
        $repository = $this->get_repository();
        if ($repository && $repository->is_ready()) {
            try {
                $stats = $repository->get_database_statistics();
                $recent_jobs = $repository->get_jobs(['limit' => 5]);
                $daily_stats = $repository->get_daily_stats(current_time('Y-m-d'));
            } catch (\Exception $e) {
                ipinsight_log('Failed to get repository data for dashboard: ' . $e->getMessage(), 'error');
                $stats = ['error' => 'Database unavailable'];
            }
        }

        $enrich = $this->get_enrich();
        if ($enrich) {
            try {
                $provider_stats = $enrich->get_provider_status();
            } catch (\Exception $e) {
                ipinsight_log('Failed to get provider status for dashboard: ' . $e->getMessage(), 'error');
            }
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
        $ingest = $this->get_ingest();
        $upload_info = $ingest ? $ingest->get_upload_directory_info() : null;
        $import_stats = $ingest ? $ingest->get_import_statistics() : [];

        $repository = $this->get_repository();
        $recent_imports = $repository ? $repository->get_jobs([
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

        $repository = $this->get_repository();
        if ($repository) {
            try {
                $jobs = $repository->get_jobs(['limit' => 50]);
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

        $scheduler = $this->get_scheduler();
        $cron_status = $scheduler ? $scheduler->get_cron_status() : null;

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

        $repository = $this->get_repository();
        if ($repository && method_exists($repository, 'check_database_health')) {
            try {
                $db_health = $repository->check_database_health();
                $db_stats = $repository->get_database_statistics();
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

        $validator = $this->get_validator();
        if (!$validator || !$validator->validate_ip($ip)) {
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

        $ingest = $this->get_ingest();
        if (!$ingest) {
            wp_send_json_error(__('Import service not available.', 'ip-insight'));
        }

        if (empty($_FILES['file'])) {
            wp_send_json_error(__('No file uploaded.', 'ip-insight'));
        }

        try {
            $result = $ingest->import_csv_file($_FILES['file']);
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

        $repository = $this->get_repository();
        if (!$repository) {
            wp_send_json_error(__('Repository service unavailable.', 'ip-insight'));
            return;
        }

        $job_id = intval($_POST['job_id'] ?? 0);

        if (!$job_id) {
            wp_send_json_error(__('Invalid job ID.', 'ip-insight'));
        }

        try {
            $job = $repository->get_job($job_id);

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

        $repository = $this->get_repository();
        if (!$repository) {
            wp_send_json_error(__('Repository service unavailable.', 'ip-insight'));
            return;
        }

        $job_id = intval($_POST['job_id'] ?? 0);

        if (!$job_id) {
            wp_send_json_error(__('Invalid job ID.', 'ip-insight'));
        }

        try {
            $job = $repository->get_job($job_id);

            if (!$job) {
                wp_send_json_error(__('Job not found.', 'ip-insight'));
                return;
            }

            if ($job['status'] !== IPINSIGHT_JOB_STATUS_PENDING && $job['status'] !== IPINSIGHT_JOB_STATUS_RUNNING) {
                wp_send_json_error(__('Job cannot be cancelled.', 'ip-insight'));
                return;
            }

            $updated = $repository->update_job($job_id, [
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

        $enrich = $this->get_enrich();
        if (!$enrich) {
            wp_send_json_error(__('Enrichment service not available.', 'ip-insight'));
        }

        try {
            $result = $enrich->test_provider($provider_type);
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

        // Use lazy loading to get repository
        $repository = $this->get_repository();

        if ($repository && $repository->is_ready()) {
            try {
                $health = $repository->check_database_health();
            } catch (Exception $e) {
                $health = [
                    'healthy' => false,
                    'issues' => ['Database connection failed: ' . $e->getMessage()]
                ];
            }
        } else if ($repository && !$repository->is_ready()) {
            $health = [
                'healthy' => false,
                'issues' => ['Database is not ready (connection failed or database file missing)']
            ];
        } else {
            // Only show this during plugin activation or if there's a real service issue
            // During normal operation, repository should be available
            if (did_action('activate_plugin')) {
                $health = [
                    'healthy' => false,
                    'issues' => ['Database is being initialized, please refresh the page']
                ];
            } else {
                $health = [
                    'healthy' => false,
                    'issues' => ['Repository service initialization failed']
                ];
            }
        }

        if (!$health['healthy']) {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>' . __('IP Insight Database Issues:', 'ip-insight') . '</strong> ';
            if (isset($health['issues']) && is_array($health['issues']) && !empty($health['issues'])) {
                echo implode(', ', $health['issues']);
            } else {
                echo __('Unknown database issue', 'ip-insight');
            }
            echo '</p></div>';
        }

        // Check provider configuration
        $enrich = $this->get_enrich();
        if ($enrich) {
            try {
                $provider_status = $enrich->get_provider_status();
                if (is_array($provider_status)) {
                    $enabled_providers = array_filter($provider_status, function($p) {
                        return is_array($p) && isset($p['enabled']) && $p['enabled'];
                    });

                    if (empty($enabled_providers)) {
                        echo '<div class="notice notice-warning"><p>';
                        echo __('No external providers are configured. IP enrichment will be limited to local data.', 'ip-insight');
                        echo ' <a href="' . admin_url('admin.php?page=ip-insight-settings&tab=providers') . '">';
                        echo __('Configure providers', 'ip-insight') . '</a>';
                        echo '</p></div>';
                    }
                }
            } catch (\Exception $e) {
                ipinsight_log('Failed to check provider status: ' . $e->getMessage(), 'error');
            }
        }

        // Check cron status
        $scheduler = $this->get_scheduler();
        if ($scheduler && method_exists($scheduler, 'get_cron_status')) {
            try {
                $cron_status = $scheduler->get_cron_status();

                if (!empty($cron_status['cron_enabled']) && !$cron_status['cron_enabled']) {
                    echo '<div class="notice notice-error"><p>';
                    echo __('WordPress cron is disabled. Background jobs will not work properly.', 'ip-insight');
                    echo '</p></div>';
                } elseif (!empty($cron_status['cron_working']) && !$cron_status['cron_working']) {
                    echo '<div class="notice notice-warning"><p>';
                    echo __('WordPress cron may not be working properly. Background jobs may be delayed.', 'ip-insight');
                    echo '</p></div>';
                }
            } catch (\Exception $e) {
                ipinsight_log('Failed to check cron status: ' . $e->getMessage(), 'error');
            }
        }
    }

    /**
     * Get recent import jobs (for templates)
     */
    public function get_recent_import_jobs() {
        $repository = $this->get_repository();
        if (!$repository) {
            return [];
        }

        try {
            return $repository->get_jobs([
                'type' => IPINSIGHT_JOB_TYPE_IMPORT,
                'limit' => 10,
            ]);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get recent import jobs: ' . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Sanitize general settings
     */
    public function sanitize_general_settings($input) {
        $sanitized = [];

        $validator = $this->get_validator();

        // Cache TTL
        $sanitized['cache_ttl'] = ($validator && $validator->validate_ttl($input['cache_ttl'] ?? 3600)) ? intval($input['cache_ttl']) : 3600;

        // Rate limit
        $sanitized['rate_limit'] = ($validator && $validator->validate_rate_limit($input['rate_limit'] ?? 100)) ? intval($input['rate_limit']) : 100;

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
     * Sanitize performance settings
     */
    public function sanitize_performance_settings($input) {
        $sanitized = [];

        // Cache TTL
        $sanitized['cache_ttl'] = intval($input['cache_ttl'] ?? 3600);

        // Database optimization
        $sanitized['auto_vacuum'] = !empty($input['auto_vacuum']);
        $sanitized['optimize_interval'] = intval($input['optimize_interval'] ?? 24);

        // Memory limits
        $sanitized['memory_limit'] = intval($input['memory_limit'] ?? 512);

        return $sanitized;
    }

    /**
     * Sanitize security settings
     */
    public function sanitize_security_settings($input) {
        $sanitized = [];

        // Rate limiting
        $sanitized['enable_rate_limiting'] = !empty($input['enable_rate_limiting']);
        $sanitized['rate_limit_requests'] = intval($input['rate_limit_requests'] ?? 100);
        $sanitized['rate_limit_window'] = intval($input['rate_limit_window'] ?? 3600);

        // Access control
        $sanitized['restrict_access'] = !empty($input['restrict_access']);
        $sanitized['allowed_ips'] = array_filter(array_map('trim', explode("\n", $input['allowed_ips'] ?? '')));

        // Security headers
        $sanitized['security_headers'] = !empty($input['security_headers']);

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
        // Match nonce to the form field/action in templates/admin/import.php
        // The form uses: wp_nonce_field('ipinsight_import', 'import_nonce')
        check_ajax_referer('ipinsight_import', 'import_nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }

        $ingest = $this->get_ingest();
        if (!$ingest) {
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

            // First, handle upload to move the file into the plugin's upload dir
            $upload = $ingest->handle_upload($_FILES['import_file']);
            if (is_wp_error($upload)) {
                wp_send_json_error($upload->get_error_message());
            }

            // Then enqueue a background CSV import job using the uploaded file path
            $result = $ingest->import_csv($upload['filepath'], $options);
            wp_send_json_success($result);

        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * AJAX import MaxMind
     */
    public function ajax_import_maxmind() {
        // Match nonce to the form field/action in templates/admin/import.php
        // The form uses: wp_nonce_field('ipinsight_import_maxmind', 'maxmind_import_nonce')
        check_ajax_referer('ipinsight_import_maxmind', 'maxmind_import_nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }

        $ingest = $this->get_ingest();
        if (!$ingest) {
            wp_send_json_error(__('Import service not available.', 'ip-insight'));
        }

        try {
            $options = [
                'source' => sanitize_text_field($_POST['source'] ?? 'MaxMind GeoLite2'),
                'batch_size' => intval($_POST['batch_size'] ?? 500),
                'overwrite' => !empty($_POST['overwrite'])
            ];

            // Schedule MaxMind CSV import from the plugin data directory
            $result = $ingest->import_maxmind_csv($options);

            if (is_wp_error($result)) {
                wp_send_json_error($result->get_error_message());
            }

            wp_send_json_success($result);

        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * AJAX: Initialize chunked upload session
     */
    public function ajax_upload_init() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'ip-insight')], 403);
        }

        $filename = sanitize_file_name($_POST['filename'] ?? 'upload.csv');
        $filesize = intval($_POST['filesize'] ?? 0);
        if ($filesize <= 0) {
            wp_send_json_error(['message' => __('Invalid file size.', 'ip-insight')], 400);
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'])) {
            $ext = 'csv';
            $filename .= '.csv';
        }

        $upload_dir = wp_upload_dir();
        $dir = trailingslashit($upload_dir['basedir']) . 'ip-insight';
        if (!file_exists($dir)) {
            wp_mkdir_p($dir);
        }

        $upload_id = uniqid('upl_', true);
        $path = $dir . '/' . $upload_id . '_' . $filename;

        $fh = @fopen($path, 'w');
        if (!$fh) {
            wp_send_json_error(['message' => __('Failed to create target file.', 'ip-insight')], 500);
        }
        fclose($fh);

        $state = [
            'path' => $path,
            'filename' => $filename,
            'expected' => $filesize,
            'received' => 0,
            'created_at' => time(),
        ];
        set_transient('ipinsight_upload_' . $upload_id, $state, 12 * HOUR_IN_SECONDS);

        wp_send_json_success(['upload_id' => $upload_id]);
    }

    /**
     * AJAX: Receive a chunk
     */
    public function ajax_upload_chunk() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'ip-insight')], 403);
        }

        $upload_id = sanitize_text_field($_POST['upload_id'] ?? '');
        $offset = intval($_POST['offset'] ?? 0);
        if (!$upload_id || empty($_FILES['chunk'])) {
            wp_send_json_error(['message' => __('Missing upload ID or chunk.', 'ip-insight')], 400);
        }

        $state = get_transient('ipinsight_upload_' . $upload_id);
        if (!$state || empty($state['path'])) {
            wp_send_json_error(['message' => __('Upload session not found or expired.', 'ip-insight')], 404);
        }

        $path = $state['path'];
        $current_size = file_exists($path) ? filesize($path) : 0;
        if ($current_size !== $offset) {
            wp_send_json_error(['message' => sprintf(__('Invalid chunk offset. Expected %d, got %d', 'ip-insight'), $current_size, $offset)], 409);
        }

        $tmp = $_FILES['chunk']['tmp_name'];
        $chunk_size = filesize($tmp);
        if ($chunk_size === false || $chunk_size <= 0) {
            wp_send_json_error(['message' => __('Invalid chunk size.', 'ip-insight')], 400);
        }

        $in = fopen($tmp, 'rb');
        $out = fopen($path, 'ab');
        if (!$in || !$out) {
            if ($in) fclose($in);
            if ($out) fclose($out);
            wp_send_json_error(['message' => __('Failed to open files for append.', 'ip-insight')], 500);
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        $state['received'] = $current_size + $chunk_size;
        set_transient('ipinsight_upload_' . $upload_id, $state, 12 * HOUR_IN_SECONDS);

        $progress = min(100, round(($state['received'] / max(1, $state['expected'])) * 100));
        wp_send_json_success(['received' => $state['received'], 'progress' => $progress]);
    }

    /**
     * AJAX: Complete chunked upload and queue import job
     */
    public function ajax_upload_complete() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'ip-insight')], 403);
        }

        $upload_id = sanitize_text_field($_POST['upload_id'] ?? '');
        if (!$upload_id) {
            wp_send_json_error(['message' => __('Missing upload ID.', 'ip-insight')], 400);
        }

        $state = get_transient('ipinsight_upload_' . $upload_id);
        if (!$state || empty($state['path'])) {
            wp_send_json_error(['message' => __('Upload session not found or expired.', 'ip-insight')], 404);
        }

        $path = $state['path'];
        $size = file_exists($path) ? filesize($path) : 0;
        if ($size !== intval($state['expected'])) {
            wp_send_json_error(['message' => __('Uploaded size mismatch.', 'ip-insight')], 400);
        }

        $options = [
            'source' => sanitize_text_field($_POST['source'] ?? ''),
            'batch_size' => intval($_POST['batch_size'] ?? 1000),
            'overwrite' => !empty($_POST['overwrite']),
            'background' => !empty($_POST['background']),
            'format' => 'generic'
        ];

        $ingest = $this->get_ingest();
        if (!$ingest) {
            wp_send_json_error(['message' => __('Import service not available.', 'ip-insight')]);
        }

        $result = $ingest->import_csv($path, $options);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }

        delete_transient('ipinsight_upload_' . $upload_id);

        wp_send_json_success($result);
    }

    /**
     * AJAX: Log admin-side AJAX/REST errors internally
     */
    public function ajax_log_admin_ajax() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'ip-insight')], 403);
        }

        $context = sanitize_text_field($_POST['context'] ?? 'ajax');
        $url = esc_url_raw($_POST['url'] ?? '');
        $status = intval($_POST['status'] ?? 0);
        $method = sanitize_text_field($_POST['method'] ?? '');
        $msg = sanitize_text_field($_POST['message'] ?? '');

        ipinsight_log("Admin AJAX error [$context] $method $url -> $status: $msg", 'warning');
        wp_send_json_success(['logged' => true]);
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
        $ingest = $this->get_ingest();
        if (!$ingest) {
            return false;
        }

        return $ingest->get_import_stats();
    }

    /**
     * Get job queue status
     */
    public function get_job_queue_status() {
        // Prefer repository for accurate counts across all statuses
        if ($this->repository) {
            try {
                // Fetch up to a reasonable number of recent jobs and aggregate
                // Note: Repository::get_jobs(status, limit)
                $pending    = count($this->repository->get_jobs('pending', 1000));
                $running    = count($this->repository->get_jobs('running', 1000));
                $completed  = count($this->repository->get_jobs('completed', 1000));
                $failed     = count($this->repository->get_jobs('failed', 1000));

                return [
                    'total'     => $pending + $running + $completed + $failed,
                    'pending'   => $pending,
                    'running'   => $running,
                    'completed' => $completed,
                    'failed'    => $failed,
                ];
            } catch (\Exception $e) {
                ipinsight_log('Failed to compute job queue status in Admin: ' . $e->getMessage(), 'error');
            }
        }

        // Fallback to scheduler minimal data
        if ($this->scheduler && method_exists($this->scheduler, 'get_job_queue_status')) {
            $s = $this->scheduler->get_job_queue_status();
            $pending = isset($s['pending_count']) ? (int)$s['pending_count'] : 0;
            $running = isset($s['running_count']) ? (int)$s['running_count'] : 0;
            return [
                'total'     => $pending + $running,
                'pending'   => $pending,
                'running'   => $running,
                'completed' => 0,
                'failed'    => 0,
            ];
        }

        return false;
    }

    /**
     * Get cron status formatted for the admin template
     */
    public function get_cron_status() {
        if (!$this->scheduler || !method_exists($this->scheduler, 'get_cron_status')) {
            return null;
        }

        $s = $this->scheduler->get_cron_status();
        $jobs = isset($s['scheduled_jobs']) && is_array($s['scheduled_jobs']) ? $s['scheduled_jobs'] : [];
        $has_plugin_crons = false;
        $next_ts = null;
        foreach ($jobs as $j) {
            if (!empty($j['is_scheduled'])) {
                $has_plugin_crons = true;
            }
            if (!empty($j['next_run']) && (is_int($j['next_run'])) ) {
                $next_ts = $next_ts === null ? $j['next_run'] : min($next_ts, $j['next_run']);
            }
        }

        return [
            // Template expects these keys
            'wp_cron'      => !empty($s['cron_enabled']),
            'plugin_crons' => $has_plugin_crons,
            // Not tracked explicitly; leave null to render "Never"/"Not scheduled"
            'last_run'     => null,
            'next_run'     => $next_ts ? date('Y-m-d H:i:s', $next_ts) : null,
        ];
    }

    /**
     * Get scheduled jobs formatted for the admin template
     */
    public function get_scheduled_jobs() {
        if (!$this->scheduler || !method_exists($this->scheduler, 'get_scheduled_jobs')) {
            return [];
        }
        $jobs = $this->scheduler->get_scheduled_jobs();
        $out = [];
        foreach ($jobs as $j) {
            $out[] = [
                'name'     => $j['hook'] ?? 'job',
                'hook'     => $j['hook'] ?? '',
                // Interval details aren’t provided; display a basic hint
                'interval' => !empty($j['is_scheduled']) ? __('Scheduled', 'ip-insight') : __('Not scheduled', 'ip-insight'),
                'next_run' => $j['next_run_formatted'] ?? ($j['next_run'] ? date('Y-m-d H:i:s', (int)$j['next_run']) : ''),
            ];
        }
        return $out;
    }

    /**
     * AJAX handler for getting dashboard data
     */
    public function ajax_get_dashboard_data() {
    // Verify nonce
    check_ajax_referer('ipinsight_admin', 'nonce');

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
    check_ajax_referer('ipinsight_admin', 'nonce');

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

    /**
     * AJAX: Database operation (vacuum/analyze/etc.)
     */
    public function ajax_database_operation() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $operation = sanitize_text_field($_POST['operation'] ?? '');
        try {
            switch ($operation) {
                case 'vacuum':
                    if ($this->repository && method_exists($this->repository, 'vacuum_database')) {
                        $ok = $this->repository->vacuum_database();
                        wp_send_json_success(['message' => $ok ? 'Vacuum completed' : 'Vacuum failed']);
                    }
                    break;
                case 'analyze':
                    // SQLite ANALYZE can be added via Repository if needed
                    wp_send_json_error(['message' => 'Analyze not implemented']);
                    break;
                default:
                    wp_send_json_error(['message' => 'Unsupported database operation']);
            }
        } catch (\Exception $e) {
            wp_send_json_error(['message' => 'Database operation failed: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX: Database cleanup (schedule)
     */
    public function ajax_database_cleanup() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        // Trigger cleanup via cron hook handler
        do_action('ipinsight_cleanup_old_data');
        wp_send_json_success(['message' => 'Cleanup scheduled']);
    }

    /**
     * AJAX: Truncate database (not implemented, dangerous)
     */
    public function ajax_truncate_database() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        wp_send_json_error(['message' => 'Truncate database is not implemented for safety']);
    }

    /**
     * AJAX: Reset database (not implemented, dangerous)
     */
    public function ajax_reset_database() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        wp_send_json_error(['message' => 'Reset database is not implemented for safety']);
    }

    /**
     * AJAX: Cache operation
     */
    public function ajax_cache_operation() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $operation = sanitize_text_field($_POST['operation'] ?? '');
        wp_send_json_error(['message' => 'Cache operation not implemented', 'operation' => $operation]);
    }

    /**
     * AJAX: Test cache
     */
    public function ajax_test_cache() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        // Lightweight check using transients
        $key = 'ipinsight_cache_test_' . wp_generate_password(6, false);
        set_transient($key, 'ok', 10);
        $ok = get_transient($key) === 'ok';
        delete_transient($key);
        wp_send_json_success(['ok' => $ok]);
    }

    /**
     * AJAX: Export data (stub)
     */
    public function ajax_export_data() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        wp_send_json_error(['message' => 'Export data not implemented']);
    }

    /**
     * AJAX: Import from URL (stub)
     */
    public function ajax_import_url() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $url = esc_url_raw($_POST['url'] ?? '');
        if (empty($url)) {
            wp_send_json_error(['message' => 'URL is required']);
            return;
        }
        wp_send_json_error(['message' => 'Import via URL not implemented', 'url' => $url]);
    }

    /**
     * AJAX: Get export history (stub)
     */
    public function ajax_get_export_history() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        wp_send_json_success(['history' => []]);
    }

    /**
     * AJAX: Delete export (stub)
     */
    public function ajax_delete_export() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $id = sanitize_text_field($_POST['id'] ?? '');
        wp_send_json_error(['message' => 'Delete export not implemented', 'id' => $id]);
    }

    /**
     * AJAX: Get system info
     */
    public function ajax_get_system_info() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $db_path = function_exists('ipinsight_get_db_path') ? ipinsight_get_db_path() : '';
        $info = [
            'php_version' => PHP_VERSION,
            'wp_version' => get_bloginfo('version'),
            'plugin_version' => defined('IPINSIGHT_VERSION') ? IPINSIGHT_VERSION : null,
            'db_path' => $db_path,
            'db_size' => ($db_path && file_exists($db_path)) ? filesize($db_path) : 0,
            'cron' => ($this->scheduler && method_exists($this->scheduler, 'get_cron_status')) ? $this->scheduler->get_cron_status() : null,
            'providers' => ($this->enrich && method_exists($this->enrich, 'get_provider_status')) ? $this->enrich->get_provider_status() : null,
        ];
        wp_send_json_success($info);
    }

    /**
     * AJAX: Performance test (lightweight)
     */
    public function ajax_performance_test() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $start = microtime(true);
        $stats = $this->repository ? $this->repository->get_database_statistics() : [];
        $duration = round((microtime(true) - $start) * 1000, 2);
        wp_send_json_success(['duration_ms' => $duration, 'db' => $stats]);
    }

    /**
     * AJAX: Debug report (aggregate info)
     */
    public function ajax_debug_report() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $report = [
            'system' => [
                'php' => PHP_VERSION,
                'wp' => get_bloginfo('version'),
                'plugin' => defined('IPINSIGHT_VERSION') ? IPINSIGHT_VERSION : null,
            ],
            'database' => $this->repository ? $this->repository->get_database_statistics() : null,
            'providers' => ($this->enrich && method_exists($this->enrich, 'get_provider_status')) ? $this->enrich->get_provider_status() : null,
            'cron' => ($this->scheduler && method_exists($this->scheduler, 'get_cron_status')) ? $this->scheduler->get_cron_status() : null,
            'recent_logs' => array_slice(get_option('ipinsight_logs', []), -10),
        ];
        wp_send_json_success(['report' => $report]);
    }

    /**
     * AJAX: Export configuration (download JSON)
     */
    public function ajax_export_config() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            status_header(403);
            echo 'Insufficient permissions';
            exit;
        }
        $config = [
            'general' => get_option('ipinsight_options', []),
            'providers' => get_option('ipinsight_providers', []),
            'api' => get_option('ipinsight_api_settings', []),
        ];
        $json = wp_json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        header('Content-Description: File Transfer');
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="ip-insight-config.json"');
        header('Content-Length: ' . strlen($json));
        echo $json;
        exit;
    }

    /**
     * AJAX: Get cache statistics
     */
    public function ajax_get_cache_stats() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        if (!$this->repository) {
            wp_send_json_error(['message' => 'Repository service unavailable']);
            return;
        }
        try {
            $stats = $this->repository->get_cache_stats();
            wp_send_json_success($stats);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => 'Failed to get cache stats: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX: Get cron status
     */
    public function ajax_get_cron_status() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        if (!$this->scheduler || !method_exists($this->scheduler, 'get_cron_status')) {
            wp_send_json_error(['message' => 'Scheduler service unavailable']);
            return;
        }
        try {
            $status = $this->scheduler->get_cron_status();
            wp_send_json_success($status);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => 'Failed to get cron status: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX: Reset provider quotas
     */
    public function ajax_reset_quota() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        if (!$this->repository || !method_exists($this->repository, 'reset_provider_quotas')) {
            wp_send_json_error(['message' => 'Repository service unavailable']);
            return;
        }
        try {
            $this->repository->reset_provider_quotas();
            wp_send_json_success(['message' => 'Provider quotas reset']);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => 'Failed to reset quotas: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX: Get log info (file size, entry count)
     */
    public function ajax_get_log_info() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $log_file = $this->resolve_log_file_path();
        $db_logs = get_option('ipinsight_logs', []);
        $info = [
            'file_exists' => file_exists($log_file),
            'file_size' => file_exists($log_file) ? filesize($log_file) : 0,
            'file_path' => $log_file,
            'db_entries' => is_array($db_logs) ? count($db_logs) : 0,
        ];
        wp_send_json_success($info);
    }

    /**
     * AJAX: View log content (plain text)
     */
    public function ajax_view_log() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            status_header(403);
            echo 'Insufficient permissions';
            exit;
        }
        $log_type = sanitize_text_field($_GET['log_type'] ?? 'file');
        header('Content-Type: text/plain; charset=utf-8');
        if ($log_type === 'db') {
            $logs = get_option('ipinsight_logs', []);
            foreach ($logs as $entry) {
                $ts = date('Y-m-d H:i:s', (int)($entry['timestamp'] ?? time()));
                $level = strtoupper($entry['level'] ?? 'INFO');
                $msg = $entry['message'] ?? '';
                echo "[{$ts}] {$level}: {$msg}\n";
            }
            exit;
        }
        $log_file = $this->resolve_log_file_path();
        if (!file_exists($log_file)) {
            echo 'Log file not found';
            exit;
        }
        // Stream last ~200KB to avoid huge output
        $size = filesize($log_file);
        $chunk = 200 * 1024;
        $start = $size > $chunk ? $size - $chunk : 0;
        $fh = fopen($log_file, 'r');
        if ($start > 0) {
            fseek($fh, $start);
        }
        fpassthru($fh);
        fclose($fh);
        exit;
    }

    /**
     * AJAX: Download logs as file
     */
    public function ajax_download_logs() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            status_header(403);
            echo 'Insufficient permissions';
            exit;
        }
        $log_file = $this->resolve_log_file_path();
        if (!file_exists($log_file)) {
            status_header(404);
            echo 'Log file not found';
            exit;
        }
        header('Content-Description: File Transfer');
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="ip-insight-debug.log"');
        header('Content-Length: ' . filesize($log_file));
        readfile($log_file);
        exit;
    }

    /**
     * AJAX: Clear logs
     */
    public function ajax_clear_logs() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        delete_option('ipinsight_logs');
        $log_file = $this->resolve_log_file_path();
        if (file_exists($log_file)) {
            @unlink($log_file);
        }
        wp_send_json_success(['message' => 'Logs cleared']);
    }

    /**
     * AJAX: Health check (DB, providers, cron)
     */
    public function ajax_health_check() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $result = [
            'database' => null,
            'providers' => null,
            'cron' => null,
        ];
        if ($this->repository && method_exists($this->repository, 'check_database_health')) {
            $result['database'] = $this->repository->check_database_health();
        }
        if ($this->enrich && method_exists($this->enrich, 'get_provider_status')) {
            $result['providers'] = $this->enrich->get_provider_status();
        }
        if ($this->scheduler && method_exists($this->scheduler, 'get_cron_status')) {
            $result['cron'] = $this->scheduler->get_cron_status();
        }
        wp_send_json_success($result);
    }

    /**
     * AJAX: Maintenance operations (safe subset)
     */
    public function ajax_maintenance_operation() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }
        $op = sanitize_text_field($_POST['operation'] ?? '');
        try {
            switch ($op) {
                case 'vacuum':
                    if ($this->repository && method_exists($this->repository, 'vacuum_database')) {
                        $ok = $this->repository->vacuum_database();
                        wp_send_json_success(['message' => $ok ? 'Vacuum completed' : 'Vacuum failed']);
                    }
                    break;
                case 'reset_quotas':
                    if ($this->repository && method_exists($this->repository, 'reset_provider_quotas')) {
                        $this->repository->reset_provider_quotas();
                        wp_send_json_success(['message' => 'Provider quotas reset']);
                    }
                    break;
                case 'refresh_stale':
                    // Trigger cron job handler path
                    do_action('ipinsight_refresh_stale_data');
                    wp_send_json_success(['message' => 'Refresh scheduled']);
                    break;
                default:
                    wp_send_json_error(['message' => 'Unsupported operation']);
            }
        } catch (\Exception $e) {
            wp_send_json_error(['message' => 'Operation failed: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX: Check permissions (utility)
     */
    public function ajax_check_permissions() {
        check_ajax_referer('ipinsight_admin', 'nonce');
        $can = current_user_can('manage_options');
        wp_send_json_success(['can_manage' => $can]);
    }

    /**
     * AJAX: Process pending jobs manually (for debugging stuck jobs)
     */
    public function ajax_process_pending_jobs() {
        check_ajax_referer('ipinsight_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'ip-insight'));
        }

        $repository = $this->get_repository();
        if (!$repository) {
            wp_send_json_error(__('Repository service not available.', 'ip-insight'));
        }

        try {
            // Get pending jobs
            $pending_jobs = $repository->get_jobs([
                'status' => IPINSIGHT_JOB_STATUS_PENDING,
                'type' => IPINSIGHT_JOB_TYPE_IMPORT,
                'limit' => 5
            ]);

            $processed = 0;
            $errors = [];

            foreach ($pending_jobs as $job) {
                try {
                    // Trigger job processing directly
                    $ingest = $this->get_ingest();
                    if ($ingest) {
                        $result = $ingest->process_import_job($job['id']);
                        if (!is_wp_error($result)) {
                            $processed++;
                        } else {
                            $errors[] = "Job {$job['id']}: " . $result->get_error_message();
                        }
                    }
                } catch (\Exception $e) {
                    $errors[] = "Job {$job['id']}: " . $e->getMessage();
                }
            }

            wp_send_json_success([
                'processed' => $processed,
                'total_pending' => count($pending_jobs),
                'errors' => $errors,
                'message' => sprintf(__('Processed %d out of %d pending jobs.', 'ip-insight'), $processed, count($pending_jobs))
            ]);

        } catch (\Exception $e) {
            wp_send_json_error(['message' => 'Failed to process jobs: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX: Test cron – process up to 3 pending CSV import jobs immediately
     */
    public function ajax_test_cron() {
        check_ajax_referer('ipinsight_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'ip-insight')], 403);
        }

        $repository = $this->get_repository();
        if (!$repository) {
            wp_send_json_error(['message' => __('Repository service not available.', 'ip-insight')]);
        }

        try {
            $pending = $repository->get_jobs([
                'status' => IPINSIGHT_JOB_STATUS_PENDING,
                'type' => IPINSIGHT_JOB_TYPE_IMPORT,
                'limit' => 3,
            ]);

            $ingest = $this->get_ingest();
            $processed = 0;
            $errors = [];
            foreach ($pending as $job) {
                $res = $ingest ? $ingest->process_import_job($job['id']) : new \WP_Error('no_ingest');
                if (is_wp_error($res)) {
                    $errors[] = "Job {$job['id']}: " . $res->get_error_message();
                } else {
                    $processed++;
                }
            }

            wp_send_json_success([
                'processed' => $processed,
                'total_pending' => count($pending),
                'errors' => $errors,
                'message' => sprintf(__('Processed %d/%d pending jobs now.', 'ip-insight'), $processed, count($pending))
            ]);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    /**
     * AJAX: Clear completed/failed jobs to keep queue clean
     */
    public function ajax_clear_completed_jobs() {
        check_ajax_referer('ipinsight_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'ip-insight')], 403);
        }

        $repository = $this->get_repository();
        if (!$repository) {
            wp_send_json_error(['message' => __('Repository service not available.', 'ip-insight')]);
        }

        try {
            $jobs = $repository->get_jobs([
                'status' => [IPINSIGHT_JOB_STATUS_COMPLETED, IPINSIGHT_JOB_STATUS_FAILED, IPINSIGHT_JOB_STATUS_CANCELLED],
                'limit' => 100,
            ]);
            $deleted = 0;
            foreach ($jobs as $job) {
                if ($repository->delete_job($job['id'])) {
                    $deleted++;
                }
            }
            wp_send_json_success([
                'deleted' => $deleted,
                'message' => sprintf(__('Removed %d finished jobs.', 'ip-insight'), $deleted)
            ]);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    /**
     * Resolve log file path (mirrors Logger logic)
     */
    private function resolve_log_file_path() {
        if (defined('IPINSIGHT_DEBUG_LOG')) {
            return IPINSIGHT_DEBUG_LOG;
        }
        $upload_dir = wp_upload_dir();
        return trailingslashit($upload_dir['basedir']) . 'ip-insight/debug.log';
    }
}