<?php
/**
 * Data Ingest Service
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Ingest {
    
    private $repository;
    private $validator;
    private $upload_dir;
    private $allowed_extensions;
    private $max_file_size;
    
    public function __construct() {
        $this->repository = ipinsight()->get_service('repository');
        $this->validator = ipinsight()->get_service('validator');
        
        // Set upload directory
        $upload_dir = wp_upload_dir();
        $this->upload_dir = $upload_dir['basedir'] . '/ip-insight';
        
        // Security settings
        $this->allowed_extensions = ['csv', 'txt'];
        $this->max_file_size = 100 * 1024 * 1024; // 100MB
        
        $this->init();
    }
    
    /**
     * Initialize ingest service
     */
    private function init() {
        // Create upload directory if it doesn't exist
        if (!file_exists($this->upload_dir)) {
            wp_mkdir_p($this->upload_dir);
            
            // Add .htaccess for security
            $htaccess_content = "# IP Insight Upload Directory\n";
            $htaccess_content .= "Options -Indexes\n";
            $htaccess_content .= "<Files *.csv>\n";
            $htaccess_content .= "    Order allow,deny\n";
            $htaccess_content .= "    Deny from all\n";
            $htaccess_content .= "</Files>\n";
            
            file_put_contents($this->upload_dir . '/.htaccess', $htaccess_content);
        }
    }

    /**
     * Check if database is ready for ingest operations
     */
    private function is_database_ready() {
        try {
            // Check if repository is available
            if (!$this->repository) {
                ipinsight_log('Repository service not available for ingest', 'warning');
                return false;
            }
            
            // Check if repository connection is ready
            if (!method_exists($this->repository, 'is_ready') || !$this->repository->is_ready()) {
                ipinsight_log('Repository database connection not ready for ingest', 'warning');
                return false;
            }
            
            return true;
            
        } catch (\Exception $e) {
            // Database not ready or tables don't exist
            ipinsight_log('Database readiness check failed for ingest: ' . $e->getMessage(), 'warning');
            return false;
        }
    }
    
    /**
     * Handle file upload
     */
    public function handle_upload($file) {
        // Validate file upload
        $validation = $this->validator->validate_file_upload($file);
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        // Generate secure filename
        $filename = $this->generate_secure_filename($file['name']);
        $filepath = $this->upload_dir . '/' . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            return new \WP_Error('upload_failed', __('Failed to move uploaded file.', 'ip-insight'));
        }
        
        // Set secure permissions
        chmod($filepath, 0644);
        
        ipinsight_log("File uploaded successfully: {$filename}", 'info');
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Generate secure filename
     */
    private function generate_secure_filename($original_name) {
        $info = pathinfo($original_name);
        $extension = strtolower($info['extension'] ?? '');
        
        // Validate extension
        if (!in_array($extension, $this->allowed_extensions)) {
            $extension = 'csv';
        }
        
        // Generate unique filename
        $timestamp = current_time('Y-m-d_H-i-s');
        $random = wp_generate_password(8, false);
        
        return "import_{$timestamp}_{$random}.{$extension}";
    }
    
    /**
     * Import CSV file
     */
    public function import_csv($filepath, $options = []) {
        // Check if database is ready
        if (!$this->is_database_ready()) {
            return new \WP_Error('database_not_ready', __('Database is not ready for import operations.', 'ip-insight'));
        }

        if (!file_exists($filepath)) {
            return new \WP_Error('file_not_found', __('CSV file not found.', 'ip-insight'));
        }
        
        // Default options
        $options = wp_parse_args($options, [
            'delimiter' => ',',
            'enclosure' => '"',
            'escape' => '\\',
            'skip_header' => true,
            'batch_size' => 1000,
            'source' => 'csv_import',
            'overwrite' => false,
            'format' => 'generic', // Can be 'generic' or 'maxmind'
        ]);
        
        // Auto-detect MaxMind format
        if ($options['format'] === 'generic') {
            $options['format'] = $this->detect_csv_format($filepath);
        }
        
        // Create import job
        $job_data = [
            'type' => IPINSIGHT_JOB_TYPE_IMPORT,
            'status' => IPINSIGHT_JOB_STATUS_PENDING,
            'data' => json_encode([
                'filepath' => $filepath,
                'options' => $options,
            ]),
            'created_at' => ipinsight_time(),
        ];
        
        $job_id = $this->repository->create_job($job_data);
        
        if (!$job_id) {
            return new \WP_Error('job_creation_failed', __('Failed to create import job.', 'ip-insight'));
        }
        
        // Schedule background processing
        wp_schedule_single_event(time() + 10, 'ipinsight_process_import_job', [$job_id]);
        
        ipinsight_log("CSV import job {$job_id} scheduled for file: {$filepath} (format: {$options['format']})", 'info');
        
        return [
            'job_id' => $job_id,
            'status' => 'scheduled',
            'format' => $options['format'],
        ];
    }
    
    /**
     * Import MaxMind CSV files from data directory
     */
    public function import_maxmind_csv($progress_callback = null) {
        // Check if database is ready
        if (!$this->is_database_ready()) {
            return new \WP_Error('database_not_ready', __('Database is not ready for import operations.', 'ip-insight'));
        }
        
        require_once plugin_dir_path(__FILE__) . 'class-maxmind-importer.php';
        
        $maxmind_importer = new MaxMindImporter();
        
        // Validate CSV files first
        $validation = $maxmind_importer->validate_csv_files();
        
        if (!$validation['is_valid']) {
            return new \WP_Error('missing_files', sprintf(
                __('Missing MaxMind CSV files: %s', 'ip-insight'),
                implode(', ', $validation['missing'])
            ));
        }
        
        // Create import job
        $job_data = [
            'type' => IPINSIGHT_JOB_TYPE_IMPORT,
            'status' => IPINSIGHT_JOB_STATUS_PENDING,
            'data' => json_encode([
                'import_type' => 'maxmind_bulk',
                'files' => $validation['existing'],
            ]),
            'created_at' => ipinsight_time(),
        ];
        
        $job_id = $this->repository->create_job($job_data);
        
        if (!$job_id) {
            return new \WP_Error('job_creation_failed', __('Failed to create MaxMind import job.', 'ip-insight'));
        }
        
        // Schedule background processing
        wp_schedule_single_event(time() + 10, 'ipinsight_process_maxmind_import_job', [$job_id]);
        
        ipinsight_log("MaxMind bulk import job {$job_id} scheduled", 'info');
        
        return [
            'job_id' => $job_id,
            'status' => 'scheduled',
            'format' => 'maxmind',
            'files' => count($validation['existing']),
        ];
    }
    
    /**
     * Detect CSV format
     */
    private function detect_csv_format($filepath) {
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            return 'generic';
        }
        
        // Read first few lines to detect format
        $header = fgetcsv($handle);
        $first_row = fgetcsv($handle);
        fclose($handle);
        
        if (!$header || !$first_row) {
            return 'generic';
        }
        
        // Check for MaxMind headers
        $maxmind_headers = [
            'network', 'geoname_id', 'registered_country_geoname_id',
            'autonomous_system_number', 'autonomous_system_organization',
            'continent_code', 'continent_name', 'country_iso_code'
        ];
        
        $header_match = 0;
        foreach ($maxmind_headers as $expected_header) {
            if (in_array($expected_header, $header)) {
                $header_match++;
            }
        }
        
        // If we have at least 2 MaxMind headers, consider it MaxMind format
        if ($header_match >= 2) {
            return 'maxmind';
        }
        
        return 'generic';
    }
    
    /**
     * Process import job
     */
    public function process_import_job($job_id) {
        // Check if database is ready
        if (!$this->is_database_ready()) {
            ipinsight_log('Database not ready for processing import job: ' . $job_id, 'error');
            return false;
        }

        if (!$this->repository) {
            ipinsight_log('Repository service not available for job: ' . $job_id, 'error');
            return false;
        }

        try {
            $job = $this->repository->get_job($job_id);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get job ' . $job_id . ': ' . $e->getMessage(), 'error');
            return false;
        }
        
        if (!$job || $job['type'] !== IPINSIGHT_JOB_TYPE_IMPORT) {
            return false;
        }
        
        // Update job status
        $this->repository->update_job($job_id, [
            'status' => IPINSIGHT_JOB_STATUS_RUNNING,
            'started_at' => ipinsight_time(),
        ]);
        
        try {
            $job_data = json_decode($job['data'], true);
            $filepath = $job_data['filepath'];
            $options = $job_data['options'];
            
            ipinsight_log("Processing import job {$job_id}: {$filepath}", 'info');
            
            // Process CSV file
            $result = $this->process_csv_file($filepath, $options, function($progress) use ($job_id) {
                // Update job progress
                $this->repository->update_job($job_id, [
                    'progress' => $progress,
                ]);
            });
            
            if (is_wp_error($result)) {
                throw new \Exception($result->get_error_message());
            }
            
            // Update job completion
            $this->repository->update_job($job_id, [
                'status' => IPINSIGHT_JOB_STATUS_COMPLETED,
                'completed_at' => ipinsight_time(),
                'result' => json_encode($result),
                'progress' => 100,
            ]);
            
            ipinsight_log("Import job {$job_id} completed: {$result['imported']} imported, {$result['errors']} errors", 'info');
            
            // Clean up file if successful
            if ($result['imported'] > 0) {
                $this->cleanup_file($filepath);
            }
            
            return true;
            
        } catch (\Exception $e) {
            // Update job with error
            $this->repository->update_job($job_id, [
                'status' => IPINSIGHT_JOB_STATUS_FAILED,
                'completed_at' => ipinsight_time(),
                'error' => $e->getMessage(),
            ]);
            
            ipinsight_log("Import job {$job_id} failed: " . $e->getMessage(), 'error');
            
            return false;
        }
    }
    
    /**
     * Process CSV file
     */
    private function process_csv_file($filepath, $options, $progress_callback = null) {
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', __('Cannot open CSV file.', 'ip-insight'));
        }
        
        // Set CSV parsing options
        $delimiter = $options['delimiter'];
        $enclosure = $options['enclosure'];
        $escape = $options['escape'];
        
        $imported = 0;
        $errors = 0;
        $line_number = 0;
        $batch = [];
        $batch_size = $options['batch_size'];
        
        // Skip header if requested
        if ($options['skip_header']) {
            fgetcsv($handle, 0, $delimiter, $enclosure, $escape);
            $line_number++;
        }
        
        // Get total lines for progress calculation
        $total_lines = $this->count_csv_lines($filepath) - ($options['skip_header'] ? 1 : 0);
        
        while (($row = fgetcsv($handle, 0, $delimiter, $enclosure, $escape)) !== false) {
            $line_number++;
            
            // Parse row
            $parsed_row = $this->parse_csv_row($row, $options);
            
            if (is_wp_error($parsed_row)) {
                $errors++;
                ipinsight_log("CSV parse error on line {$line_number}: " . $parsed_row->get_error_message(), 'warning');
                continue;
            }
            
            $batch[] = $parsed_row;
            
            // Process batch when full
            if (count($batch) >= $batch_size) {
                $batch_result = $this->process_batch($batch, $options);
                $imported += $batch_result['imported'];
                $errors += $batch_result['errors'];
                
                $batch = [];
                
                // Update progress
                if ($progress_callback && $total_lines > 0) {
                    $progress = min(100, round(($line_number / $total_lines) * 100));
                    call_user_func($progress_callback, $progress);
                }
            }
        }
        
        // Process remaining batch
        if (!empty($batch)) {
            $batch_result = $this->process_batch($batch, $options);
            $imported += $batch_result['imported'];
            $errors += $batch_result['errors'];
        }
        
        fclose($handle);
        
        return [
            'imported' => $imported,
            'errors' => $errors,
            'total_lines' => $line_number,
        ];
    }
    
    /**
     * Parse CSV row
     */
    private function parse_csv_row($row, $options) {
        if (empty($row) || count($row) < 2) {
            return new \WP_Error('invalid_row', __('Invalid CSV row format.', 'ip-insight'));
        }
        
        // Detect format based on first column
        $first_col = trim($row[0]);
        
        // Check if it's an IP address or CIDR
        if (filter_var($first_col, FILTER_VALIDATE_IP)) {
            return $this->parse_ip_row($row, $options);
        } elseif (strpos($first_col, '/') !== false) {
            return $this->parse_cidr_row($row, $options);
        }
        
        return new \WP_Error('unknown_format', __('Unknown CSV row format.', 'ip-insight'));
    }
    
    /**
     * Parse IP address row
     */
    private function parse_ip_row($row, $options) {
        $ip = trim($row[0]);
        
        // Validate IP
        $validated_ip = $this->validator->validate_ip($ip);
        if (is_wp_error($validated_ip)) {
            return $validated_ip;
        }
        
        $ip_version = ipinsight_get_ip_version($validated_ip);
        
        // Build record
        $record = [
            'ip_str' => $validated_ip,
            'ip_version' => $ip_version,
            'source' => $options['source'],
            'is_enriched' => 0,
            'updated_at' => ipinsight_time(),
        ];
        
        // Add IP-specific fields
        if ($ip_version === 4) {
            $record['ip_int'] = ipinsight_ip_to_int($validated_ip);
        } else {
            $record['ip_bin'] = ipinsight_ipv6_to_bin($validated_ip);
        }
        
        // Parse additional columns if available
        if (count($row) > 1) {
            $record = $this->parse_additional_columns($record, $row, $options);
        }
        
        return $record;
    }
    
    /**
     * Parse CIDR row
     */
    private function parse_cidr_row($row, $options) {
        $cidr = trim($row[0]);
        
        // Parse CIDR
        $geoip = ipinsight()->get_service('geoip');
        $cidr_info = $geoip->parse_cidr($cidr);
        
        if (!$cidr_info) {
            return new \WP_Error('invalid_cidr', __('Invalid CIDR format.', 'ip-insight'));
        }
        
        // For CIDR ranges, we'll store the network address
        $ip = $cidr_info['start_ip'];
        $ip_version = ipinsight_get_ip_version($ip);
        
        $record = [
            'ip_str' => $ip,
            'ip_version' => $ip_version,
            'source' => $options['source'],
            'is_enriched' => 0,
            'updated_at' => ipinsight_time(),
        ];
        
        // Add IP-specific fields
        if ($ip_version === 4) {
            $record['ip_int'] = $cidr_info['start_int'];
        } else {
            $record['ip_bin'] = $cidr_info['start_bin'];
        }
        
        // Parse additional columns
        if (count($row) > 1) {
            $record = $this->parse_additional_columns($record, $row, $options);
        }
        
        return $record;
    }
    
    /**
     * Parse additional columns
     */
    private function parse_additional_columns($record, $row, $options) {
        // Check if this is MaxMind format
        if (isset($options['format']) && $options['format'] === 'maxmind') {
            return $this->parse_maxmind_columns($record, $row, $options);
        }
        
        // Map common column patterns for generic CSV
        $column_map = [
            1 => 'country',
            2 => 'country_code',
            3 => 'region',
            4 => 'region_name',
            5 => 'city',
            6 => 'zip',
            7 => 'lat',
            8 => 'lon',
            9 => 'timezone',
            10 => 'isp',
            11 => 'org',
            12 => 'asn',
        ];
        
        for ($i = 1; $i < count($row); $i++) {
            $value = trim($row[$i]);
            
            if (empty($value)) {
                continue;
            }
            
            if (isset($column_map[$i])) {
                $field = $column_map[$i];
                
                // Type conversion for numeric fields
                if (in_array($field, ['lat', 'lon'])) {
                    $record[$field] = is_numeric($value) ? (float) $value : null;
                } else {
                    $record[$field] = $value;
                }
            }
        }
        
        return $record;
    }
    
    /**
     * Parse MaxMind CSV columns
     */
    private function parse_maxmind_columns($record, $row, $options) {
        // Use MaxMindImporter for proper MaxMind CSV parsing
        require_once plugin_dir_path(__FILE__) . 'class-maxmind-importer.php';
        
        $maxmind_importer = new MaxMindImporter();
        
        // Detect MaxMind CSV type based on column count and content
        $csv_type = $this->detect_maxmind_csv_type($row);
        
        if ($csv_type) {
            // Let MaxMind importer handle the parsing
            return $record; // For now, return as-is since MaxMind has its own import process
        }
        
        return $record;
    }
    
    /**
     * Detect MaxMind CSV type
     */
    private function detect_maxmind_csv_type($row) {
        $column_count = count($row);
        
        // MaxMind City Blocks: 11 columns
        if ($column_count === 11 && strpos($row[0], '/') !== false) {
            return 'city_blocks';
        }
        
        // MaxMind Country Blocks: 7 columns
        if ($column_count === 7 && strpos($row[0], '/') !== false) {
            return 'country_blocks';
        }
        
        // MaxMind ASN Blocks: 3 columns
        if ($column_count === 3 && strpos($row[0], '/') !== false) {
            return 'asn_blocks';
        }
        
        // MaxMind City Locations: 14 columns
        if ($column_count === 14 && is_numeric($row[0])) {
            return 'city_locations';
        }
        
        // MaxMind Country Locations: 7 columns
        if ($column_count === 7 && is_numeric($row[0])) {
            return 'country_locations';
        }
        
        return null;
    }
    
    /**
     * Process batch of records
     */
    private function process_batch($batch, $options) {
        $imported = 0;
        $errors = 0;
        
        if ($options['overwrite']) {
            // Insert/update individual records
            foreach ($batch as $record) {
                $result = $this->repository->upsert_ip($record);
                if ($result) {
                    $imported++;
                } else {
                    $errors++;
                }
            }
        } else {
            // Bulk insert (faster for large datasets)
            $result = $this->repository->bulk_insert_ips($batch);
            if ($result) {
                $imported = count($batch);
            } else {
                $errors = count($batch);
            }
        }
        
        return [
            'imported' => $imported,
            'errors' => $errors,
        ];
    }
    
    /**
     * Count lines in CSV file
     */
    private function count_csv_lines($filepath) {
        $line_count = 0;
        $handle = fopen($filepath, 'r');
        
        if ($handle) {
            while (fgets($handle) !== false) {
                $line_count++;
            }
            fclose($handle);
        }
        
        return $line_count;
    }
    
    /**
     * Get import statistics
     */
    public function get_import_stats($days = 30) {
        // Check if database is ready
        if (!$this->is_database_ready()) {
            return [];
        }

        $stats = [];
        
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $daily_stats = $this->repository->get_daily_stats($date);
            
            $stats[$date] = [
                'imports_count' => $daily_stats['imports_count'] ?? 0,
                'imported_ips' => $daily_stats['imported_ips'] ?? 0,
                'import_errors' => $daily_stats['import_errors'] ?? 0,
            ];
        }
        
        return array_reverse($stats, true);
    }
    
    /**
     * Get recent import jobs
     */
    public function get_recent_jobs($limit = 10) {
        // Check if database is ready
        if (!$this->is_database_ready()) {
            return [];
        }

        if (!$this->repository) {
            ipinsight_log('Repository service not available for get_recent_jobs', 'error');
            return [];
        }

        try {
            return $this->repository->get_jobs([
                'type' => IPINSIGHT_JOB_TYPE_IMPORT,
                'limit' => $limit,
                'order' => 'created_at DESC',
            ]);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get recent jobs: ' . $e->getMessage(), 'error');
            return [];
        }
    }
    
    /**
     * Cancel import job
     */
    public function cancel_job($job_id) {
        // Check if database is ready
        if (!$this->is_database_ready()) {
            ipinsight_log('Database not ready for canceling job: ' . $job_id, 'error');
            return false;
        }

        if (!$this->repository) {
            ipinsight_log('Repository service not available for canceling job: ' . $job_id, 'error');
            return false;
        }

        try {
            $job = $this->repository->get_job($job_id);
        } catch (\Exception $e) {
            ipinsight_log('Failed to get job for canceling ' . $job_id . ': ' . $e->getMessage(), 'error');
            return false;
        }
        
        if (!$job || $job['type'] !== IPINSIGHT_JOB_TYPE_IMPORT) {
            return false;
        }
        
        if ($job['status'] === IPINSIGHT_JOB_STATUS_RUNNING) {
            // Cannot cancel running job
            return new \WP_Error('job_running', __('Cannot cancel running job.', 'ip-insight'));
        }
        
        $updated = $this->repository->update_job($job_id, [
            'status' => IPINSIGHT_JOB_STATUS_CANCELLED,
            'completed_at' => ipinsight_time(),
        ]);
        
        if ($updated) {
            ipinsight_log("Import job {$job_id} cancelled", 'info');
        }
        
        return $updated;
    }
    
    /**
     * Clean up old files
     */
    public function cleanup_old_files($days = 7) {
        $cutoff_time = time() - ($days * DAY_IN_SECONDS);
        $cleaned = 0;
        
        if (is_dir($this->upload_dir)) {
            $files = scandir($this->upload_dir);
            
            foreach ($files as $file) {
                if ($file === '.' || $file === '..' || $file === '.htaccess') {
                    continue;
                }
                
                $filepath = $this->upload_dir . '/' . $file;
                
                if (is_file($filepath) && filemtime($filepath) < $cutoff_time) {
                    if (unlink($filepath)) {
                        $cleaned++;
                    }
                }
            }
        }
        
        if ($cleaned > 0) {
            ipinsight_log("Cleaned up {$cleaned} old import files", 'info');
        }
        
        return $cleaned;
    }
    
    /**
     * Clean up specific file
     */
    private function cleanup_file($filepath) {
        if (file_exists($filepath) && strpos($filepath, $this->upload_dir) === 0) {
            unlink($filepath);
            ipinsight_log("Cleaned up import file: {$filepath}", 'info');
        }
    }
    
    /**
     * Validate CSV format
     */
    public function validate_csv_format($filepath, $sample_lines = 10) {
        if (!file_exists($filepath)) {
            return new \WP_Error('file_not_found', __('CSV file not found.', 'ip-insight'));
        }
        
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', __('Cannot open CSV file.', 'ip-insight'));
        }
        
        $validation = [
            'valid' => true,
            'format' => 'unknown',
            'columns' => 0,
            'sample_rows' => [],
            'errors' => [],
        ];
        
        $line_number = 0;
        
        while (($row = fgetcsv($handle)) !== false && $line_number < $sample_lines) {
            $line_number++;
            
            if (empty($row)) {
                continue;
            }
            
            // Detect format from first valid row
            if ($validation['format'] === 'unknown' && !empty($row[0])) {
                $first_col = trim($row[0]);
                
                if (filter_var($first_col, FILTER_VALIDATE_IP)) {
                    $validation['format'] = 'ip_list';
                } elseif (strpos($first_col, '/') !== false) {
                    $validation['format'] = 'cidr_list';
                } else {
                    $validation['format'] = 'custom';
                }
            }
            
            $validation['columns'] = max($validation['columns'], count($row));
            $validation['sample_rows'][] = $row;
            
            // Validate row format
            if (!empty($row[0])) {
                $first_col = trim($row[0]);
                
                if (!filter_var($first_col, FILTER_VALIDATE_IP) && strpos($first_col, '/') === false) {
                    $validation['errors'][] = "Line {$line_number}: Invalid IP or CIDR format";
                }
            }
        }
        
        fclose($handle);
        
        if (!empty($validation['errors'])) {
            $validation['valid'] = false;
        }
        
        return $validation;
    }
    
    /**
     * Get upload directory info
     */
    public function get_upload_dir_info() {
        $info = [
            'path' => $this->upload_dir,
            'exists' => is_dir($this->upload_dir),
            'writable' => is_writable($this->upload_dir),
            'files' => [],
            'total_size' => 0,
        ];
        
        if ($info['exists']) {
            $files = scandir($this->upload_dir);
            
            foreach ($files as $file) {
                if ($file === '.' || $file === '..' || $file === '.htaccess') {
                    continue;
                }
                
                $filepath = $this->upload_dir . '/' . $file;
                
                if (is_file($filepath)) {
                    $size = filesize($filepath);
                    $info['files'][] = [
                        'name' => $file,
                        'size' => $size,
                        'size_formatted' => ipinsight_format_bytes($size),
                        'modified' => filemtime($filepath),
                    ];
                    $info['total_size'] += $size;
                }
            }
        }
        
        $info['total_size_formatted'] = ipinsight_format_bytes($info['total_size']);
        
        return $info;
    }
}