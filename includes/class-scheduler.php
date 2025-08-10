<?php
/**
 * Scheduler Service
 *
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Scheduler {

    private $repository;
    private $hooks;

    public function __construct() {
        // Don't initialize repository in constructor - use lazy loading
        $this->repository = null;
        $this->hooks = [
            'ipinsight_process_import_job',
            'ipinsight_process_maxmind_import_job',
            'ipinsight_process_enrichment_job',
            'ipinsight_cleanup_old_data',
            'ipinsight_refresh_stale_data',
            'ipinsight_daily_maintenance',
            'ipinsight_reset_provider_quotas',
        ];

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
     * Check if repository is ready for database operations
     */
    private function is_repository_ready() {
        $repository = $this->get_repository();
        return $repository && $repository->is_ready();
    }

    /**
     * Initialize scheduler
     */
    public function init() {
        // Register cron hooks
        foreach ($this->hooks as $hook) {
            add_action($hook, [$this, 'handle_cron_job'], 10, 3);
        }

        // Schedule recurring jobs
        add_action('init', [$this, 'schedule_recurring_jobs']);

        // Add custom cron intervals
        add_filter('cron_schedules', [$this, 'add_cron_intervals']);
    }

    /**
     * Add custom cron intervals
     */
    public function add_cron_intervals($schedules) {
        $schedules['every_5_minutes'] = [
            'interval' => 5 * MINUTE_IN_SECONDS,
            'display' => __('Every 5 Minutes', 'ip-insight'),
        ];

        $schedules['every_15_minutes'] = [
            'interval' => 15 * MINUTE_IN_SECONDS,
            'display' => __('Every 15 Minutes', 'ip-insight'),
        ];

        $schedules['every_30_minutes'] = [
            'interval' => 30 * MINUTE_IN_SECONDS,
            'display' => __('Every 30 Minutes', 'ip-insight'),
        ];

        $schedules['every_6_hours'] = [
            'interval' => 6 * HOUR_IN_SECONDS,
            'display' => __('Every 6 Hours', 'ip-insight'),
        ];

        return $schedules;
    }

    /**
     * Schedule recurring jobs
     */
    public function schedule_recurring_jobs() {
        // Daily maintenance
        if (!wp_next_scheduled('ipinsight_daily_maintenance')) {
            wp_schedule_event(time(), 'daily', 'ipinsight_daily_maintenance');
        }

        // Cleanup old data every 6 hours
        if (!wp_next_scheduled('ipinsight_cleanup_old_data')) {
            wp_schedule_event(time(), 'every_6_hours', 'ipinsight_cleanup_old_data');
        }

        // Refresh stale data every 30 minutes
        if (!wp_next_scheduled('ipinsight_refresh_stale_data')) {
            wp_schedule_event(time(), 'every_30_minutes', 'ipinsight_refresh_stale_data');
        }

        // Reset provider quotas daily
        if (!wp_next_scheduled('ipinsight_reset_provider_quotas')) {
            wp_schedule_event(strtotime('tomorrow 00:00:00'), 'daily', 'ipinsight_reset_provider_quotas');
        }
    }

    /**
     * Handle cron job execution
     */
    public function handle_cron_job($arg1 = null, $arg2 = null, $arg3 = null) {
        $hook = current_action();

        ipinsight_log("Executing cron job: {$hook}", 'info');

        try {
            switch ($hook) {
                case 'ipinsight_process_import_job':
                    $this->process_import_job($arg1);
                    break;

                case 'ipinsight_process_maxmind_import_job':
                    $this->process_maxmind_import_job($arg1);
                    break;

                case 'ipinsight_process_enrichment_job':
                    $this->process_enrichment_job($arg1);
                    break;

                case 'ipinsight_cleanup_old_data':
                    $this->cleanup_old_data();
                    break;

                case 'ipinsight_refresh_stale_data':
                    $this->refresh_stale_data();
                    break;

                case 'ipinsight_daily_maintenance':
                    $this->daily_maintenance();
                    break;

                case 'ipinsight_reset_provider_quotas':
                    $this->reset_provider_quotas();
                    break;
            }

        } catch (\Exception $e) {
            ipinsight_log("Cron job {$hook} failed: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Process import job
     */
    /**
     * Process import job
     */
    private function process_import_job($job_id) {
        ipinsight_log("Processing import job: {$job_id}", 'info');

        $ingest_service = ipinsight()->get_service('ingest');
        if (!$ingest_service) {
            ipinsight_log('Ingest service not available for job: ' . $job_id, 'error');
            return;
        }

        // Check if repository is ready before processing
        if (!$this->is_repository_ready()) {
            ipinsight_log('Repository not ready for import job: ' . $job_id, 'warning');
            return;
        }

        try {
            // Process the import job via ingest service
            $result = $ingest_service->process_import_job($job_id);

            if (is_wp_error($result)) {
                throw new \Exception($result->get_error_message());
            }

            ipinsight_log('Import job completed successfully: ' . $job_id, 'info');
        } catch (\Exception $e) {
            ipinsight_log('Import job failed: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * Process MaxMind import job
     */
    private function process_maxmind_import_job($job_id) {
        // Check if repository is ready before processing
        if (!$this->is_repository_ready()) {
            ipinsight_log('Repository not ready for MaxMind import job: ' . $job_id, 'warning');
            return false;
        }

        try {
            $repository = $this->get_repository();
            $job = $repository->get_job($job_id);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get MaxMind import job ' . $job_id . ': ' . $e->getMessage(), 'error');
            return false;
        }

        if (!$job || $job['type'] !== IPINSIGHT_JOB_TYPE_IMPORT) {
            return false;
        }

        // Update job status
        $repository->update_job($job_id, [
            'status' => IPINSIGHT_JOB_STATUS_RUNNING,
            'started_at' => ipinsight_time(),
        ]);

        try {
            $job_data = [];
            if (!empty($job['meta_json'])) {
                $job_data = json_decode($job['meta_json'], true);
            }

            if ($job_data['import_type'] !== 'maxmind_bulk') {
                throw new \Exception('Invalid import type for MaxMind job');
            }

            ipinsight_log("Processing MaxMind bulk import job {$job_id}", 'info');

            // Load MaxMind importer
            require_once plugin_dir_path(__FILE__) . 'class-maxmind-importer.php';
            $maxmind_importer = new MaxMindImporter();

            // Process import with progress callback
            $result = $maxmind_importer->import_all(function($progress) use ($job_id, $repository) {
                // Update job progress
                $repository->update_job($job_id, [
                    'progress' => $progress,
                ]);
            });

            if (is_wp_error($result)) {
                throw new \Exception($result->get_error_message());
            }

            // Update job completion
            $repository->update_job($job_id, [
                'status' => IPINSIGHT_JOB_STATUS_COMPLETED,
                'finished_at' => ipinsight_time(),
                'progress' => 100,
            ]);

            ipinsight_log("MaxMind import job {$job_id} completed: {$result['total_imported']} imported, {$result['total_errors']} errors", 'info');

            return true;

        } catch (\Exception $e) {
            // Update job with error
            $repository->update_job($job_id, [
                'status' => IPINSIGHT_JOB_STATUS_FAILED,
                'finished_at' => ipinsight_time(),
                'last_error' => $e->getMessage(),
                'error_count' => ($job['error_count'] ?? 0) + 1,
            ]);

            ipinsight_log("MaxMind import job {$job_id} failed: " . $e->getMessage(), 'error');

            return false;
        }
    }

    /**
     * Process enrichment job
     */
    private function process_enrichment_job($job_id) {
        $enrich_service = ipinsight()->get_service('enrich');

        if ($enrich_service) {
            $enrich_service->process_enrichment_job($job_id);
        }
    }

    /**
     * Clean up old data
     */
    private function cleanup_old_data() {
        $cleaned = 0;

        // Check if repository is ready before cleanup
        if (!$this->is_repository_ready()) {
            ipinsight_log('Repository not ready for cleanup_old_data', 'warning');
            return 0;
        }

        try {
            $repository = $this->get_repository();
            // Clean up old jobs
            $old_jobs = $repository->get_jobs([
                'status' => [IPINSIGHT_JOB_STATUS_COMPLETED, IPINSIGHT_JOB_STATUS_FAILED],
                'before' => ipinsight_time() - (30 * DAY_IN_SECONDS), // 30 days old
            ]);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get old jobs for cleanup: ' . $e->getMessage(), 'error');
            return 0;
        }

        foreach ($old_jobs as $job) {
            if ($repository->delete_job($job['id'])) {
                $cleaned++;
            }
        }

        // Clean up old rate limit entries
        $repository->cleanup_old_rate_limits(7); // 7 days

        // Clean up old cache entries
        $repository->cleanup_old_cache(24); // 24 hours

        // Clean up old daily stats (keep 1 year)
        $cutoff_date = date('Y-m-d', strtotime('-1 year'));
        $repository->cleanup_old_daily_stats($cutoff_date);

        // Clean up upload files
        $ingest_service = ipinsight()->get_service('ingest');
        if ($ingest_service) {
            $cleaned += $ingest_service->cleanup_old_files(7);
        }

        // Clean up enrichment failures
        $enrich_service = ipinsight()->get_service('enrich');
        if ($enrich_service) {
            $cleaned += $enrich_service->cleanup_failed_enrichments(7);
        }

        ipinsight_log("Cleanup completed: {$cleaned} items removed", 'info');
    }

    /**
     * Refresh stale data
     */
    private function refresh_stale_data() {
        $enrich_service = ipinsight()->get_service('enrich');

        if (!$enrich_service) {
            return;
        }

        // Get refresh limit from options
        $refresh_limit = ipinsight_get_option('auto_refresh_limit', 50);

        if ($refresh_limit <= 0) {
            return; // Auto refresh disabled
        }

        $refreshed = $enrich_service->refresh_stale_data($refresh_limit);

        if ($refreshed > 0) {
            ipinsight_log("Scheduled refresh for {$refreshed} stale IP records", 'info');
        }
    }

    /**
     * Daily maintenance tasks
     */
    private function daily_maintenance() {
        ipinsight_log('Starting daily maintenance', 'info');

        // Check if repository is ready before maintenance
        if (!$this->is_repository_ready()) {
            ipinsight_log('Repository not ready for daily maintenance', 'warning');
            return;
        }

        $repository = $this->get_repository();

        // Vacuum database
        $repository->vacuum_database();

        // Update database statistics
        $this->update_database_statistics();

        // Check database health
        try {
            $health = $repository->check_database_health();
            if (isset($health['healthy']) && !$health['healthy']) {
                $issues = isset($health['issues']) && is_array($health['issues']) ? $health['issues'] : ['Unknown health issue'];
                ipinsight_log('Database health issues detected: ' . implode(', ', $issues), 'warning');
            }
        } catch (Exception $e) {
            ipinsight_log('Failed to check database health: ' . $e->getMessage(), 'error');
        }

        // Rotate log files
        $this->rotate_log_files();

        // Update provider statistics
        $this->update_provider_statistics();

        // Send daily report if enabled
        if (ipinsight_get_option('daily_reports', false)) {
            $this->send_daily_report();
        }

        ipinsight_log('Daily maintenance completed', 'info');
    }

    /**
     * Reset provider quotas
     */
    private function reset_provider_quotas() {
        // Check if repository is ready before resetting quotas
        if (!$this->is_repository_ready()) {
            ipinsight_log('Repository not ready for reset_provider_quotas', 'warning');
            return;
        }

        $repository = $this->get_repository();
        $providers = $repository->get_active_providers();

        foreach ($providers as $provider) {
            $repository->update_provider($provider['type'], [
                'daily_requests' => 0,
                'quota_reset_at' => ipinsight_time(),
            ]);
        }

        ipinsight_log('Provider quotas reset for new day', 'info');
    }

    /**
     * Update database statistics
     */
    private function update_database_statistics() {
        // Check if repository is ready before updating statistics
        if (!$this->is_repository_ready()) {
            ipinsight_log('Repository not ready for database statistics update', 'warning');
            return;
        }

        try {
            $repository = $this->get_repository();
            $stats = $repository->get_database_statistics();

            // Store in options for quick access
            ipinsight_update_option('db_stats', $stats);

            // Update daily stats
            $today = current_time('Y-m-d');
            $repository->update_daily_stats($today, 'total_ips', $stats['total_records']);
            $repository->update_daily_stats($today, 'ipv4_count', $stats['ipv4_count']);
            $repository->update_daily_stats($today, 'ipv6_count', $stats['ipv6_count']);
            $repository->update_daily_stats($today, 'enriched_count', $stats['enriched_count']);
        } catch (\Exception $e) {
            ipinsight_log('Failed to update database statistics: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * Rotate log files
     */
    private function rotate_log_files() {
        $logger = ipinsight()->get_service('logger');

        if ($logger && method_exists($logger, 'rotate_logs')) {
            $logger->rotate_logs();
        }
    }

    /**
     * Update provider statistics
     */
    private function update_provider_statistics() {
        $enrich_service = ipinsight()->get_service('enrich');

        if (!$enrich_service) {
            return;
        }

        $provider_status = $enrich_service->get_provider_status();

        // Store provider stats
        ipinsight_update_option('provider_stats', $provider_status);

        // Check for providers with low success rates
        foreach ($provider_status as $type => $status) {
            if ($status['success_rate'] < 50) {
                ipinsight_log("Provider {$type} has low success rate: {$status['success_rate']}%", 'warning');
            }
        }
    }

    /**
     * Send daily report
     */
    private function send_daily_report() {
        $admin_email = get_option('admin_email');

        if (empty($admin_email)) {
            return;
        }

        // Generate report data
        $report_data = $this->generate_daily_report_data();

        // Send email
        $subject = sprintf(__('[%s] IP Insight Daily Report', 'ip-insight'), get_bloginfo('name'));
        $message = $this->format_daily_report_email($report_data);

        wp_mail($admin_email, $subject, $message, ['Content-Type: text/html; charset=UTF-8']);

        ipinsight_log('Daily report sent to ' . $admin_email, 'info');
    }

    /**
     * Generate daily report data
     */
    private function generate_daily_report_data() {
        // Check if repository is ready before generating report
        if (!$this->is_repository_ready()) {
            ipinsight_log('Repository not ready for generate_daily_report_data', 'warning');
            return [
                'date' => date('Y-m-d', strtotime('-1 day')),
                'lookups' => 0,
                'cache_hits' => 0,
                'cache_misses' => 0,
                'enrichments' => 0,
                'imports' => 0,
                'total_ips' => 0,
                'database_size' => 0,
            ];
        }

        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $repository = $this->get_repository();
        $stats = $repository->get_daily_stats($yesterday);

        return [
            'date' => $yesterday,
            'lookups' => $stats['lookups_count'] ?? 0,
            'cache_hits' => $stats['cache_hit'] ?? 0,
            'cache_misses' => $stats['cache_miss'] ?? 0,
            'enrichments' => $stats['enrichments_count'] ?? 0,
            'imports' => $stats['imports_count'] ?? 0,
            'total_ips' => $stats['total_ips'] ?? 0,
            'database_size' => $repository->get_database_size(),
        ];
    }

    /**
     * Format daily report email
     */
    private function format_daily_report_email($data) {
        $cache_hit_rate = $data['lookups'] > 0 ? round(($data['cache_hits'] / $data['lookups']) * 100, 2) : 0;

        $html = '<h2>' . __('IP Insight Daily Report', 'ip-insight') . '</h2>';
        $html .= '<p><strong>' . __('Date:', 'ip-insight') . '</strong> ' . $data['date'] . '</p>';

        $html .= '<h3>' . __('Activity Summary', 'ip-insight') . '</h3>';
        $html .= '<ul>';
        $html .= '<li>' . __('Total Lookups:', 'ip-insight') . ' ' . number_format($data['lookups']) . '</li>';
        $html .= '<li>' . __('Cache Hit Rate:', 'ip-insight') . ' ' . $cache_hit_rate . '%</li>';
        $html .= '<li>' . __('Enrichments:', 'ip-insight') . ' ' . number_format($data['enrichments']) . '</li>';
        $html .= '<li>' . __('Imports:', 'ip-insight') . ' ' . number_format($data['imports']) . '</li>';
        $html .= '</ul>';

        $html .= '<h3>' . __('Database Status', 'ip-insight') . '</h3>';
        $html .= '<ul>';
        $html .= '<li>' . __('Total IP Records:', 'ip-insight') . ' ' . number_format($data['total_ips']) . '</li>';
        $html .= '<li>' . __('Database Size:', 'ip-insight') . ' ' . ipinsight_format_bytes($data['database_size']) . '</li>';
        $html .= '</ul>';

        return $html;
    }

    /**
     * Get scheduled jobs
     */
    public function get_scheduled_jobs() {
        $jobs = [];

        foreach ($this->hooks as $hook) {
            $next_run = wp_next_scheduled($hook);

            $jobs[] = [
                'hook' => $hook,
                'next_run' => $next_run,
                'next_run_formatted' => $next_run ? date('Y-m-d H:i:s', $next_run) : 'Not scheduled',
                'is_scheduled' => (bool) $next_run,
            ];
        }

        return $jobs;
    }

    /**
     * Manually trigger job
     */
    public function trigger_job($hook, $args = []) {
        if (!in_array($hook, $this->hooks)) {
            return new \WP_Error('invalid_hook', __('Invalid job hook.', 'ip-insight'));
        }

        // Schedule immediate execution
        wp_schedule_single_event(time(), $hook, $args);

        // Trigger cron immediately if possible
        if (function_exists('spawn_cron')) {
            spawn_cron();
        }

        ipinsight_log("Manually triggered job: {$hook}", 'info');

        return true;
    }

    /**
     * Clear all scheduled jobs
     */
    public function clear_scheduled_jobs() {
        $cleared = 0;

        foreach ($this->hooks as $hook) {
            $timestamp = wp_next_scheduled($hook);

            if ($timestamp) {
                wp_unschedule_event($timestamp, $hook);
                $cleared++;
            }
        }

        ipinsight_log("Cleared {$cleared} scheduled jobs", 'info');

        return $cleared;
    }

    /**
     * Reschedule all jobs
     */
    public function reschedule_jobs() {
        $this->clear_scheduled_jobs();
        $this->schedule_recurring_jobs();

        ipinsight_log('All jobs rescheduled', 'info');
    }

    /**
     * Get job queue status
     */
    public function get_job_queue_status() {
        // Check if repository is ready before getting job queue status
        if (!$this->is_repository_ready()) {
            return [
                'pending_count' => 0,
                'running_count' => 0,
                'pending_jobs' => [],
                'running_jobs' => [],
            ];
        }

        try {
            $repository = $this->get_repository();
            $pending_jobs = $repository->get_jobs([
                'status' => IPINSIGHT_JOB_STATUS_PENDING,
            ]);

            $running_jobs = $repository->get_jobs([
                'status' => IPINSIGHT_JOB_STATUS_RUNNING,
            ]);

            return [
                'pending_count' => count($pending_jobs),
                'running_count' => count($running_jobs),
                'pending_jobs' => $pending_jobs,
                'running_jobs' => $running_jobs,
            ];
        } catch (\Exception $e) {
            ipinsight_log('Failed to get job queue status: ' . $e->getMessage(), 'error');
            return [
                'pending_count' => 0,
                'running_count' => 0,
                'pending_jobs' => [],
                'running_jobs' => [],
            ];
        }
    }

    /**
     * Check if cron is working
     */
    public function test_cron() {
        $test_hook = 'ipinsight_cron_test';
        $test_time = time() + 60; // 1 minute from now

        // Schedule test event
        wp_schedule_single_event($test_time, $test_hook);

        // Check if it was scheduled
        $scheduled = wp_next_scheduled($test_hook);

        if ($scheduled) {
            // Clean up
            wp_unschedule_event($scheduled, $test_hook);
            return true;
        }

        return false;
    }

    /**
     * Get cron status
     */
    public function get_cron_status() {
        return [
            'cron_enabled' => !defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON,
            'cron_working' => $this->test_cron(),
            'scheduled_jobs' => $this->get_scheduled_jobs(),
            'job_queue' => $this->get_job_queue_status(),
        ];
    }
}