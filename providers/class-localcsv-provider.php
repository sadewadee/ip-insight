<?php
/**
 * Local CSV Provider Class
 * 
 * @package IPInsight
 */

namespace IPInsight\Providers;

if (!defined('ABSPATH')) {
    exit;
}

class LocalcsvProvider extends BaseProvider {
    
    /**
     * Provider name
     *
     * @var string
     */
    protected $name = 'localcsv';
    
    /**
     * Provider display name
     *
     * @var string
     */
    protected $display_name = 'Local CSV';
    
    /**
     * CSV file path
     *
     * @var string
     */
    private $csv_file;
    
    /**
     * CSV data cache
     *
     * @var array
     */
    private $csv_data = [];
    
    /**
     * CSV headers mapping
     *
     * @var array
     */
    private $header_mapping = [];
    
    /**
     * Initialize provider
     */
    public function init() {
        parent::init();
        
        $this->csv_file = get_option('ipinsight_localcsv_file', '');
        $this->load_csv_data();
    }
    
    /**
     * Check if provider is configured
     */
    public function is_configured() {
        return !empty($this->csv_file) && file_exists($this->csv_file);
    }
    
    /**
     * Check if provider has required configuration (abstract method implementation)
     */
    protected function has_required_config() {
        return !empty($this->csv_file) && file_exists($this->csv_file);
    }
    
    /**
     * Lookup IP address (abstract method implementation)
     */
    public function lookup_ip($ip) {
        return $this->lookup($ip);
    }
    
    /**
     * Lookup IP address
     */
    public function lookup($ip) {
        if (!$this->is_configured()) {
            return new \WP_Error('not_configured', 'Local CSV provider not configured');
        }
        
        if (!$this->is_valid_ip($ip)) {
            return new \WP_Error('invalid_ip', 'Invalid IP address');
        }
        
        try {
            // Search for IP in CSV data
            $result = $this->search_ip_in_csv($ip);
            
            if (!$result) {
                return new \WP_Error('ip_not_found', 'IP not found in local CSV');
            }
            
            return $this->format_response($result, $ip);
            
        } catch (\Exception $e) {
            $this->logger->error('Local CSV lookup failed', [
                'ip' => $ip,
                'error' => $e->getMessage()
            ]);
            
            return new \WP_Error('lookup_failed', $e->getMessage());
        }
    }
    
    /**
     * Load CSV data
     */
    private function load_csv_data() {
        if (!$this->is_configured()) {
            return;
        }
        
        // Check if data is already cached
        $cache_key = 'ipinsight_csv_data_' . md5($this->csv_file . filemtime($this->csv_file));
        $cached_data = get_transient($cache_key);
        
        if ($cached_data !== false) {
            $this->csv_data = $cached_data['data'];
            $this->header_mapping = $cached_data['headers'];
            return;
        }
        
        try {
            $this->parse_csv_file();
            
            // Cache the data for 1 hour
            set_transient($cache_key, [
                'data' => $this->csv_data,
                'headers' => $this->header_mapping
            ], HOUR_IN_SECONDS);
            
        } catch (\Exception $e) {
            $this->logger->error('Failed to load CSV data', [
                'file' => $this->csv_file,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Parse CSV file
     */
    private function parse_csv_file() {
        $handle = fopen($this->csv_file, 'r');
        
        if (!$handle) {
            throw new \Exception('Cannot open CSV file: ' . $this->csv_file);
        }
        
        $line_number = 0;
        $headers = [];
        
        while (($row = fgetcsv($handle)) !== false) {
            $line_number++;
            
            if ($line_number === 1) {
                // First row contains headers
                $headers = array_map('strtolower', array_map('trim', $row));
                $this->header_mapping = $this->map_headers($headers);
                continue;
            }
            
            if (count($row) !== count($headers)) {
                $this->logger->warning('CSV row column count mismatch', [
                    'line' => $line_number,
                    'expected' => count($headers),
                    'actual' => count($row)
                ]);
                continue;
            }
            
            // Combine headers with row data
            $data = array_combine($headers, $row);
            
            // Extract IP range information
            $ip_info = $this->extract_ip_info($data);
            
            if ($ip_info) {
                $this->csv_data[] = array_merge($data, $ip_info);
            }
        }
        
        fclose($handle);
        
        $this->logger->info('CSV data loaded', [
            'file' => $this->csv_file,
            'records' => count($this->csv_data),
            'headers' => $headers
        ]);
    }
    
    /**
     * Map CSV headers to standard fields
     */
    private function map_headers($headers) {
        $mapping = [
            'ip' => ['ip', 'ip_address', 'ipaddress'],
            'ip_start' => ['ip_start', 'start_ip', 'startip', 'network_start'],
            'ip_end' => ['ip_end', 'end_ip', 'endip', 'network_end'],
            'cidr' => ['cidr', 'network', 'subnet'],
            'country' => ['country', 'country_name'],
            'country_code' => ['country_code', 'countrycode', 'cc', 'iso_code'],
            'region' => ['region', 'state', 'province'],
            'region_name' => ['region_name', 'state_name', 'province_name'],
            'city' => ['city', 'city_name'],
            'zip' => ['zip', 'postal_code', 'postcode'],
            'latitude' => ['latitude', 'lat'],
            'longitude' => ['longitude', 'lon', 'lng'],
            'timezone' => ['timezone', 'tz'],
            'isp' => ['isp', 'internet_service_provider'],
            'organization' => ['organization', 'org', 'company'],
            'as_number' => ['as_number', 'asn', 'as'],
            'as_name' => ['as_name', 'as_organization']
        ];
        
        $mapped = [];
        
        foreach ($mapping as $standard_field => $possible_headers) {
            foreach ($possible_headers as $header) {
                if (in_array($header, $headers)) {
                    $mapped[$standard_field] = $header;
                    break;
                }
            }
        }
        
        return $mapped;
    }
    
    /**
     * Extract IP information from CSV row
     */
    private function extract_ip_info($data) {
        $ip_info = [];
        
        // Check for single IP
        if (isset($this->header_mapping['ip'])) {
            $ip = trim($data[$this->header_mapping['ip']]);
            if ($this->is_valid_ip($ip)) {
                $ip_info['ip_start'] = $ip;
                $ip_info['ip_end'] = $ip;
                $ip_info['type'] = 'single';
            }
        }
        
        // Check for IP range
        elseif (isset($this->header_mapping['ip_start']) && isset($this->header_mapping['ip_end'])) {
            $start_ip = trim($data[$this->header_mapping['ip_start']]);
            $end_ip = trim($data[$this->header_mapping['ip_end']]);
            
            if ($this->is_valid_ip($start_ip) && $this->is_valid_ip($end_ip)) {
                $ip_info['ip_start'] = $start_ip;
                $ip_info['ip_end'] = $end_ip;
                $ip_info['type'] = 'range';
            }
        }
        
        // Check for CIDR
        elseif (isset($this->header_mapping['cidr'])) {
            $cidr = trim($data[$this->header_mapping['cidr']]);
            $parsed = $this->parse_cidr($cidr);
            
            if ($parsed) {
                $ip_info['ip_start'] = $parsed['start_ip'];
                $ip_info['ip_end'] = $parsed['end_ip'];
                $ip_info['type'] = 'cidr';
                $ip_info['cidr'] = $cidr;
            }
        }
        
        return $ip_info;
    }
    
    /**
     * Search for IP in CSV data
     */
    private function search_ip_in_csv($ip) {
        $ip_version = $this->get_ip_version($ip);
        
        foreach ($this->csv_data as $row) {
            if (!isset($row['ip_start']) || !isset($row['ip_end'])) {
                continue;
            }
            
            // Check if IP versions match
            $start_version = $this->get_ip_version($row['ip_start']);
            if ($ip_version !== $start_version) {
                continue;
            }
            
            // Check if IP is in range
            if ($this->ip_in_range($ip, $row['ip_start'], $row['ip_end'])) {
                return $row;
            }
        }
        
        return null;
    }
    
    /**
     * Check if IP is in range
     */
    private function ip_in_range($ip, $start_ip, $end_ip) {
        $ip_version = $this->get_ip_version($ip);
        
        if ($ip_version === 4) {
            $ip_long = ip2long($ip);
            $start_long = ip2long($start_ip);
            $end_long = ip2long($end_ip);
            
            return $ip_long >= $start_long && $ip_long <= $end_long;
        } elseif ($ip_version === 6) {
            $ip_bin = inet_pton($ip);
            $start_bin = inet_pton($start_ip);
            $end_bin = inet_pton($end_ip);
            
            return $ip_bin >= $start_bin && $ip_bin <= $end_bin;
        }
        
        return false;
    }
    
    /**
     * Parse CIDR notation
     */
    private function parse_cidr($cidr) {
        if (strpos($cidr, '/') === false) {
            return null;
        }
        
        list($network, $mask) = explode('/', $cidr);
        $mask = (int) $mask;
        
        if ($this->get_ip_version($network) === 4) {
            return $this->parse_ipv4_cidr($network, $mask);
        } else {
            return $this->parse_ipv6_cidr($network, $mask);
        }
    }
    
    /**
     * Parse IPv4 CIDR
     */
    private function parse_ipv4_cidr($network, $mask) {
        if ($mask < 0 || $mask > 32) {
            return null;
        }
        
        $network_long = ip2long($network);
        $mask_long = -1 << (32 - $mask);
        
        $start_long = $network_long & $mask_long;
        $end_long = $start_long | (~$mask_long & 0xFFFFFFFF);
        
        return [
            'start_ip' => long2ip($start_long),
            'end_ip' => long2ip($end_long)
        ];
    }
    
    /**
     * Parse IPv6 CIDR
     */
    private function parse_ipv6_cidr($network, $mask) {
        if ($mask < 0 || $mask > 128) {
            return null;
        }
        
        $network_bin = inet_pton($network);
        
        // Calculate start address
        $start_bin = $network_bin;
        $bytes = intval($mask / 8);
        $bits = $mask % 8;
        
        // Zero out the host portion
        for ($i = $bytes; $i < 16; $i++) {
            if ($i === $bytes && $bits > 0) {
                $start_bin[$i] = chr(ord($start_bin[$i]) & (0xFF << (8 - $bits)));
            } else {
                $start_bin[$i] = "\0";
            }
        }
        
        // Calculate end address
        $end_bin = $start_bin;
        for ($i = $bytes; $i < 16; $i++) {
            if ($i === $bytes && $bits > 0) {
                $end_bin[$i] = chr(ord($end_bin[$i]) | (0xFF >> $bits));
            } else {
                $end_bin[$i] = "\xFF";
            }
        }
        
        return [
            'start_ip' => inet_ntop($start_bin),
            'end_ip' => inet_ntop($end_bin)
        ];
    }
    
    /**
     * Format response
     */
    private function format_response($data, $ip) {
        $response = [
            'ip' => $ip,
            'country' => $this->get_mapped_value($data, 'country'),
            'country_code' => $this->get_mapped_value($data, 'country_code'),
            'region' => $this->get_mapped_value($data, 'region'),
            'region_name' => $this->get_mapped_value($data, 'region_name'),
            'city' => $this->get_mapped_value($data, 'city'),
            'zip' => $this->get_mapped_value($data, 'zip'),
            'latitude' => $this->get_mapped_value($data, 'latitude'),
            'longitude' => $this->get_mapped_value($data, 'longitude'),
            'timezone' => $this->get_mapped_value($data, 'timezone'),
            'isp' => $this->get_mapped_value($data, 'isp'),
            'organization' => $this->get_mapped_value($data, 'organization'),
            'as_number' => $this->get_mapped_value($data, 'as_number'),
            'as_name' => $this->get_mapped_value($data, 'as_name'),
            'provider' => $this->name
        ];
        
        // Convert numeric values
        if ($response['latitude']) {
            $response['latitude'] = (float) $response['latitude'];
        }
        if ($response['longitude']) {
            $response['longitude'] = (float) $response['longitude'];
        }
        if ($response['as_number']) {
            $response['as_number'] = (int) $response['as_number'];
        }
        
        // Remove empty values
        $response = array_filter($response, function($value) {
            return $value !== null && $value !== '';
        });
        
        return $response;
    }
    
    /**
     * Get mapped value from data
     */
    private function get_mapped_value($data, $field) {
        if (!isset($this->header_mapping[$field])) {
            return null;
        }
        
        $header = $this->header_mapping[$field];
        $value = isset($data[$header]) ? trim($data[$header]) : null;
        
        return empty($value) ? null : $value;
    }
    
    /**
     * Get IP version
     */
    private function get_ip_version($ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return 4;
        } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return 6;
        }
        return null;
    }
    
    /**
     * Validate IP address
     */
    private function is_valid_ip($ip) {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }
    
    /**
     * Get provider status
     */
    public function get_status() {
        $status = parent::get_status();
        
        $status['csv_file'] = $this->csv_file;
        $status['file_exists'] = file_exists($this->csv_file);
        $status['records_loaded'] = count($this->csv_data);
        
        if (file_exists($this->csv_file)) {
            $status['file_size'] = filesize($this->csv_file);
            $status['file_modified'] = filemtime($this->csv_file);
        }
        
        return $status;
    }
    
    /**
     * Test provider
     */
    public function test() {
        if (!$this->is_configured()) {
            return new \WP_Error('not_configured', 'CSV file not configured or not found');
        }
        
        // Test with first IP in the dataset
        if (empty($this->csv_data)) {
            return new \WP_Error('no_data', 'No data loaded from CSV file');
        }
        
        $test_row = $this->csv_data[0];
        $test_ip = $test_row['ip_start'];
        
        $start_time = microtime(true);
        $result = $this->lookup($test_ip);
        $response_time = microtime(true) - $start_time;
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        return [
            'status' => 'success',
            'test_ip' => $test_ip,
            'response_time' => round($response_time * 1000, 2) . 'ms',
            'result' => $result
        ];
    }
    
    /**
     * Import CSV file
     */
    public function import_csv_file($file_path) {
        if (!file_exists($file_path)) {
            return new \WP_Error('file_not_found', 'CSV file not found');
        }
        
        // Validate CSV format
        $validation = $this->validate_csv_file($file_path);
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        // Update CSV file path
        update_option('ipinsight_localcsv_file', $file_path);
        $this->csv_file = $file_path;
        
        // Clear cache and reload data
        $this->clear_cache();
        $this->load_csv_data();
        
        return [
            'status' => 'success',
            'records_imported' => count($this->csv_data),
            'file_path' => $file_path
        ];
    }
    
    /**
     * Validate CSV file
     */
    private function validate_csv_file($file_path) {
        $handle = fopen($file_path, 'r');
        
        if (!$handle) {
            return new \WP_Error('cannot_open', 'Cannot open CSV file');
        }
        
        // Read first few lines to validate format
        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            return new \WP_Error('no_headers', 'CSV file has no headers');
        }
        
        // Check for required columns
        $headers = array_map('strtolower', array_map('trim', $headers));
        $required_fields = ['ip', 'ip_start', 'cidr'];
        $has_required = false;
        
        foreach ($required_fields as $field) {
            if (in_array($field, $headers)) {
                $has_required = true;
                break;
            }
        }
        
        if (!$has_required) {
            fclose($handle);
            return new \WP_Error('missing_ip_field', 'CSV file must contain IP, IP_START, or CIDR column');
        }
        
        // Validate a few data rows
        $row_count = 0;
        while (($row = fgetcsv($handle)) !== false && $row_count < 5) {
            if (count($row) !== count($headers)) {
                fclose($handle);
                return new \WP_Error('invalid_format', 'CSV row column count mismatch');
            }
            $row_count++;
        }
        
        fclose($handle);
        
        return true;
    }
    
    /**
     * Clear cache
     */
    private function clear_cache() {
        global $wpdb;
        
        $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_ipinsight_csv_data_%'"
        );
    }
    
    /**
     * Get supported formats
     */
    public function get_supported_formats() {
        return [
            'csv' => [
                'name' => 'CSV',
                'description' => 'Comma-separated values file',
                'required_columns' => ['IP or IP_START/IP_END or CIDR'],
                'optional_columns' => [
                    'country', 'country_code', 'region', 'city',
                    'latitude', 'longitude', 'timezone', 'isp',
                    'organization', 'as_number', 'as_name'
                ]
            ]
        ];
    }
}