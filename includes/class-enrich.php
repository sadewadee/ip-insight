<?php
/**
 * IP Enrichment Service
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Enrich {
    
    private $repository;
    private $validator;
    private $providers;
    private $providers_initialized = false;
    
    public function __construct() {
        $this->repository = ipinsight()->get_service('repository');
        $this->validator = ipinsight()->get_service('validator');
        $this->providers = [];
        
        // Don't initialize providers in constructor
        // They will be lazy-loaded when needed
    }
    
    /**
     * Check if database is ready for enrichment operations
     */
    private function is_database_ready() {
        try {
            // Check if repository is available
            if (!$this->repository) {
                ipinsight_log('Repository service not available', 'warning');
                return false;
            }
            
            // Check if repository connection is ready
            if (!method_exists($this->repository, 'is_ready') || !$this->repository->is_ready()) {
                ipinsight_log('Repository database connection not ready', 'warning');
                return false;
            }
            
            // Check if database tables exist and are accessible
            // This is a simple check - if we can query providers table, DB is ready
            $providers = $this->repository->get_active_providers();
            return is_array($providers);
            
        } catch (\Exception $e) {
            // Database not ready or tables don't exist
            ipinsight_log('Database readiness check failed: ' . $e->getMessage(), 'warning');
            return false;
        }
    }
    
    /**
     * Initialize available providers (lazy-loaded)
     */
    private function init_providers() {
        if ($this->providers_initialized) {
            return;
        }
        
        // Check if database is ready and has data
        if (!$this->is_database_ready()) {
            ipinsight_log('Database not ready for provider initialization', 'debug');
            return;
        }
        
        try {
            // Load provider configurations
            $active_providers = $this->repository->get_active_providers();
            
            foreach ($active_providers as $provider) {
                $provider_class = $this->get_provider_class($provider['type']);
                
                if ($provider_class && class_exists($provider_class)) {
                    $this->providers[$provider['type']] = new $provider_class($provider);
                }
            }
            
            // Sort by priority
            uasort($this->providers, function($a, $b) {
                return $a->get_priority() <=> $b->get_priority();
            });
            
            $this->providers_initialized = true;
            
        } catch (\Exception $e) {
            ipinsight_log('Failed to initialize providers: ' . $e->getMessage(), 'warning');
        }
    }
    
    /**
     * Get provider class name
     */
    private function get_provider_class($type) {
        $class_map = [
            'ip_api' => '\\IPInsight\\Providers\\IpapiProvider',
            'ipapi' => '\\IPInsight\\Providers\\IpapiProvider',
            'maxmind' => '\\IPInsight\\Providers\\MaxMindProvider',
            'localcsv' => '\\IPInsight\\Providers\\LocalcsvProvider',
        ];
        
        return isset($class_map[$type]) ? $class_map[$type] : null;
    }
    
    /**
     * Enrich single IP address
     */
    public function enrich_single_ip($ip) {
        // Initialize providers if needed
        $this->init_providers();
        
        // Check if providers are available
        if (empty($this->providers)) {
            return new \WP_Error('no_providers', __('No providers available for enrichment.', 'ip-insight'));
        }
        
        // Validate IP
        $validated_ip = $this->validator->validate_ip($ip);
        if (is_wp_error($validated_ip)) {
            return $validated_ip;
        }
        
        // Check if IP is private
        if (ipinsight_is_private_ip($validated_ip)) {
            return new \WP_Error('private_ip', __('Cannot enrich private IP addresses.', 'ip-insight'));
        }
        
        // Check rate limits
        if (!$this->check_enrichment_rate_limit()) {
            ipinsight_log('Enrichment rate limit exceeded', 'warning');
            return new \WP_Error('rate_limit', __('Enrichment rate limit exceeded.', 'ip-insight'));
        }
        
        $enriched_data = null;
        $last_error = null;
        
        // Try each provider in priority order
        foreach ($this->providers as $provider_type => $provider) {
            try {
                // Check provider quota
                if (!$provider->has_quota()) {
                    ipinsight_log("Provider {$provider_type} quota exceeded", 'info');
                    continue;
                }
                
                // Attempt enrichment
                $result = $provider->lookup_ip($validated_ip);
                
                if ($result && !is_wp_error($result)) {
                    // Success - save to database
                    $enriched_data = $this->save_enriched_data($validated_ip, $result, $provider_type);
                    
                    // Update provider stats
                    $provider->update_usage_stats(true);
                    
                    ipinsight_log("IP {$validated_ip} enriched successfully via {$provider_type}", 'info');
                    break;
                }
                
                // Update provider stats for failed attempt
                $provider->update_usage_stats(false);
                $last_error = $result;
                
            } catch (\Exception $e) {
                ipinsight_log("Provider {$provider_type} error: " . $e->getMessage(), 'warning');
                $last_error = new \WP_Error('provider_error', $e->getMessage());
            }
        }
        
        if (!$enriched_data) {
            ipinsight_log("Failed to enrich IP {$validated_ip} from all providers", 'warning');
            return $last_error ?: new \WP_Error('no_providers', __('No providers available for enrichment.', 'ip-insight'));
        }
        
        return $enriched_data;
    }
    
    /**
     * Enrich multiple IP addresses
     */
    public function enrich_bulk_ips($ips, $max_batch_size = 100) {
        $results = [];
        $batches = array_chunk($ips, $max_batch_size);
        
        foreach ($batches as $batch_index => $batch) {
            ipinsight_log("Processing enrichment batch " . ($batch_index + 1) . " of " . count($batches), 'info');
            
            foreach ($batch as $ip) {
                $result = $this->enrich_single_ip($ip);
                $results[$ip] = $result;
                
                // Small delay to avoid overwhelming providers
                usleep(100000); // 100ms
            }
            
            // Longer delay between batches
            if ($batch_index < count($batches) - 1) {
                sleep(1);
            }
        }
        
        return $results;
    }
    
    /**
     * Save enriched data to database
     */
    private function save_enriched_data($ip, $data, $provider_type) {
        $ip_version = ipinsight_get_ip_version($ip);
        
        $record = [
            'ip_str' => $ip,
            'ip_version' => $ip_version,
            'country' => $data['country'] ?? '',
            'country_code' => $data['countryCode'] ?? '',
            'region' => $data['region'] ?? '',
            'region_name' => $data['regionName'] ?? '',
            'city' => $data['city'] ?? '',
            'zip' => $data['zip'] ?? '',
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
            'lon' => isset($data['lon']) ? (float) $data['lon'] : null,
            'timezone' => $data['timezone'] ?? '',
            'isp' => $data['isp'] ?? '',
            'org' => $data['org'] ?? '',
            'asn' => $data['as'] ?? '',
            'source' => $provider_type,
            'is_enriched' => 1,
            'ttl_sec' => $data['ttl'] ?? ipinsight_get_option('cache_ttl', IPINSIGHT_CACHE_TTL),
            'updated_at' => ipinsight_time(),
        ];
        
        // Add IP-specific fields
        if ($ip_version === 4) {
            $record['ip_int'] = ipinsight_ip_to_int($ip);
        } else {
            $record['ip_bin'] = ipinsight_ipv6_to_bin($ip);
        }
        
        // Save to database
        $saved = $this->repository->upsert_ip($record);
        
        if ($saved) {
            // Update enrichment stats
            $this->update_enrichment_stats($provider_type);
            return $record;
        }
        
        return null;
    }
    
    /**
     * Check enrichment rate limit
     */
    private function check_enrichment_rate_limit() {
        $rate_limit = ipinsight_get_option('enrichment_rate_limit', 60); // per minute
        $cache_key = 'enrichment_rate_limit_' . ipinsight_get_client_ip();
        
        return ipinsight_check_rate_limit($cache_key, $rate_limit, 60);
    }
    
    /**
     * Update enrichment statistics
     */
    private function update_enrichment_stats($provider_type) {
        $today = current_time('Y-m-d');
        
        // Update daily stats
        $this->repository->update_daily_stats($today, 'enrichments_count', 1);
        $this->repository->update_daily_stats($today, "enrichments_{$provider_type}", 1);
    }
    
    /**
     * Schedule background enrichment job
     */
    public function schedule_enrichment_job($ips, $priority = 'normal') {
        if (empty($ips)) {
            return false;
        }
        
        // Validate IPs
        $valid_ips = [];
        foreach ($ips as $ip) {
            $validated = $this->validator->validate_ip($ip);
            if (!is_wp_error($validated) && !ipinsight_is_private_ip($validated)) {
                $valid_ips[] = $validated;
            }
        }
        
        if (empty($valid_ips)) {
            return false;
        }
        
        // Create job
        $job_data = [
            'type' => IPINSIGHT_JOB_TYPE_ENRICH,
            'status' => IPINSIGHT_JOB_STATUS_PENDING,
            'priority' => $priority,
            'data' => json_encode([
                'ips' => $valid_ips,
                'batch_size' => 50,
            ]),
            'created_at' => ipinsight_time(),
        ];
        
        $job_id = $this->repository->create_job($job_data);
        
        if ($job_id) {
            // Schedule WordPress cron job
            wp_schedule_single_event(time() + 60, 'ipinsight_process_enrichment_job', [$job_id]);
            
            ipinsight_log("Scheduled enrichment job {$job_id} for " . count($valid_ips) . " IPs", 'info');
            return $job_id;
        }
        
        return false;
    }
    
    /**
     * Process enrichment job
     */
    public function process_enrichment_job($job_id) {
        if (!$this->repository) {
            ipinsight_log('Repository service not available for enrichment job: ' . $job_id, 'error');
            return false;
        }

        try {
            $job = $this->repository->get_job($job_id);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get enrichment job ' . $job_id . ': ' . $e->getMessage(), 'error');
            return false;
        }
        
        if (!$job || $job['type'] !== IPINSIGHT_JOB_TYPE_ENRICH) {
            return false;
        }
        
        // Update job status
        $this->repository->update_job($job_id, [
            'status' => IPINSIGHT_JOB_STATUS_RUNNING,
            'started_at' => ipinsight_time(),
        ]);
        
        try {
            $job_data = json_decode($job['data'], true);
            $ips = $job_data['ips'] ?? [];
            $batch_size = $job_data['batch_size'] ?? 50;
            
            ipinsight_log("Processing enrichment job {$job_id} with " . count($ips) . " IPs", 'info');
            
            // Process in batches
            $results = $this->enrich_bulk_ips($ips, $batch_size);
            
            // Count successes and failures
            $success_count = 0;
            $error_count = 0;
            
            foreach ($results as $ip => $result) {
                if (is_wp_error($result)) {
                    $error_count++;
                } else {
                    $success_count++;
                }
            }
            
            // Update job completion
            $this->repository->update_job($job_id, [
                'status' => IPINSIGHT_JOB_STATUS_COMPLETED,
                'completed_at' => ipinsight_time(),
                'result' => json_encode([
                    'success_count' => $success_count,
                    'error_count' => $error_count,
                    'total_count' => count($ips),
                ]),
            ]);
            
            ipinsight_log("Enrichment job {$job_id} completed: {$success_count} success, {$error_count} errors", 'info');
            
            return true;
            
        } catch (\Exception $e) {
            // Update job with error
            $this->repository->update_job($job_id, [
                'status' => IPINSIGHT_JOB_STATUS_FAILED,
                'completed_at' => ipinsight_time(),
                'error' => $e->getMessage(),
            ]);
            
            ipinsight_log("Enrichment job {$job_id} failed: " . $e->getMessage(), 'error');
            
            return false;
        }
    }
    
    /**
     * Get enrichment statistics
     */
    public function get_enrichment_stats($days = 30) {
        $stats = [];
        
        // Get daily stats for the last N days
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $daily_stats = $this->repository->get_daily_stats($date);
            
            $stats[$date] = [
                'enrichments_total' => $daily_stats['enrichments_count'] ?? 0,
                'enrichments_ip_api' => $daily_stats['enrichments_ip_api'] ?? 0,
                'enrichments_maxmind' => $daily_stats['enrichments_maxmind'] ?? 0,
                'enrichments_ipinfo' => $daily_stats['enrichments_ipinfo'] ?? 0,
            ];
        }
        
        return array_reverse($stats, true);
    }
    
    /**
     * Get provider status
     */
    public function get_provider_status() {
        $this->init_providers();
        
        $status = [];
        
        foreach ($this->providers as $type => $provider) {
            $status[$type] = [
                'name' => $provider->get_name(),
                'enabled' => $provider->is_enabled(),
                'has_quota' => $provider->has_quota(),
                'daily_requests' => $provider->get_daily_requests(),
                'daily_limit' => $provider->get_daily_limit(),
                'success_rate' => $provider->get_success_rate(),
                'last_used' => $provider->get_last_used(),
            ];
        }
        
        return $status;
    }
    
    /**
     * Refresh stale data
     */
    public function refresh_stale_data($limit = 100) {
        $stale_ips = $this->repository->get_stale_ips($limit);
        
        if (empty($stale_ips)) {
            return 0;
        }
        
        $ips = array_column($stale_ips, 'ip_str');
        
        // Schedule background job for refreshing
        $job_id = $this->schedule_enrichment_job($ips, 'low');
        
        if ($job_id) {
            ipinsight_log("Scheduled refresh job {$job_id} for " . count($ips) . " stale IPs", 'info');
            return count($ips);
        }
        
        return 0;
    }
    
    /**
     * Clean up failed enrichment attempts
     */
    public function cleanup_failed_enrichments($days = 7) {
        $cutoff_time = ipinsight_time() - ($days * DAY_IN_SECONDS);
        
        if (!$this->repository) {
            ipinsight_log('Repository service not available for cleanup_failed_enrichments', 'error');
            return 0;
        }
        
        try {
            // Get failed jobs older than cutoff
            $failed_jobs = $this->repository->get_jobs([
                'type' => IPINSIGHT_JOB_TYPE_ENRICH,
                'status' => IPINSIGHT_JOB_STATUS_FAILED,
                'before' => $cutoff_time,
            ]);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get failed enrichment jobs: ' . $e->getMessage(), 'error');
            return 0;
        }
        
        $cleaned = 0;
        foreach ($failed_jobs as $job) {
            if ($this->repository->delete_job($job['id'])) {
                $cleaned++;
            }
        }
        
        if ($cleaned > 0) {
            ipinsight_log("Cleaned up {$cleaned} failed enrichment jobs", 'info');
        }
        
        return $cleaned;
    }
    
    /**
     * Get available providers
     */
    public function get_available_providers() {
        $this->init_providers();
        return array_keys($this->providers);
    }
    
    /**
     * Test provider connection
     */
    public function test_provider($provider_type, $test_ip = '8.8.8.8') {
        $this->init_providers();
        
        if (!isset($this->providers[$provider_type])) {
            return new \WP_Error('invalid_provider', __('Provider not found.', 'ip-insight'));
        }
        
        $provider = $this->providers[$provider_type];
        
        try {
            $start_time = microtime(true);
            $result = $provider->lookup_ip($test_ip);
            $response_time = round((microtime(true) - $start_time) * 1000, 2);
            
            if (is_wp_error($result)) {
                return $result;
            }
            
            return [
                'status' => 'success',
                'response_time_ms' => $response_time,
                'data' => $result,
            ];
            
        } catch (\Exception $e) {
            return new \WP_Error('test_failed', $e->getMessage());
        }
    }
}