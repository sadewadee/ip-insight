<?php
/**
 * MaxMind CSV Importer
 * 
 * Handles import of MaxMind GeoLite2 CSV files according to their standard format
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class MaxMindImporter {
    
    private $repository;
    private $validator;
    private $data_dir;
    private $locations_cache = [];
    
    // MaxMind CSV file mappings
    private $csv_files = [
        'city_blocks_ipv4' => 'GeoLite2-City-Blocks-IPv4.csv',
        'city_blocks_ipv6' => 'GeoLite2-City-Blocks-IPv6.csv',
        'city_locations' => 'GeoLite2-City-Locations-en.csv',
        'country_blocks_ipv4' => 'GeoLite2-Country-Blocks-IPv4.csv',
        'country_blocks_ipv6' => 'GeoLite2-Country-Blocks-IPv6.csv',
        'country_locations' => 'GeoLite2-Country-Locations-en.csv',
        'asn_blocks_ipv4' => 'GeoLite2-ASN-Blocks-IPv4.csv',
        'asn_blocks_ipv6' => 'GeoLite2-ASN-Blocks-IPv6.csv',
    ];
    
    // Column mappings for different CSV types
    private $column_mappings = [
        'city_blocks' => [
            'network' => 0,
            'geoname_id' => 1,
            'registered_country_geoname_id' => 2,
            'represented_country_geoname_id' => 3,
            'is_anonymous_proxy' => 4,
            'is_satellite_provider' => 5,
            'postal_code' => 6,
            'latitude' => 7,
            'longitude' => 8,
            'accuracy_radius' => 9,
            'is_anycast' => 10,
        ],
        'city_locations' => [
            'geoname_id' => 0,
            'locale_code' => 1,
            'continent_code' => 2,
            'continent_name' => 3,
            'country_iso_code' => 4,
            'country_name' => 5,
            'subdivision_1_iso_code' => 6,
            'subdivision_1_name' => 7,
            'subdivision_2_iso_code' => 8,
            'subdivision_2_name' => 9,
            'city_name' => 10,
            'metro_code' => 11,
            'time_zone' => 12,
            'is_in_european_union' => 13,
        ],
        'country_blocks' => [
            'network' => 0,
            'geoname_id' => 1,
            'registered_country_geoname_id' => 2,
            'represented_country_geoname_id' => 3,
            'is_anonymous_proxy' => 4,
            'is_satellite_provider' => 5,
            'is_anycast' => 6,
        ],
        'country_locations' => [
            'geoname_id' => 0,
            'locale_code' => 1,
            'continent_code' => 2,
            'continent_name' => 3,
            'country_iso_code' => 4,
            'country_name' => 5,
            'is_in_european_union' => 6,
        ],
        'asn_blocks' => [
            'network' => 0,
            'autonomous_system_number' => 1,
            'autonomous_system_organization' => 2,
        ],
    ];
    
    public function __construct() {
        $this->repository = ipinsight()->get_service('repository');
        $this->validator = ipinsight()->get_service('validator');
        $this->data_dir = plugin_dir_path(dirname(__FILE__)) . 'data';
    }
    
    /**
     * Import all MaxMind CSV files
     */
    public function import_all($progress_callback = null) {
        $results = [
            'total_imported' => 0,
            'total_errors' => 0,
            'files_processed' => [],
        ];
        
        // First, load location data into cache
        $this->load_locations_cache();
        
        // Import city blocks (IPv4 and IPv6)
        $city_ipv4_result = $this->import_city_blocks_ipv4($progress_callback);
        if (!is_wp_error($city_ipv4_result)) {
            $results['total_imported'] += $city_ipv4_result['imported'];
            $results['total_errors'] += $city_ipv4_result['errors'];
            $results['files_processed']['city_blocks_ipv4'] = $city_ipv4_result;
        }
        
        $city_ipv6_result = $this->import_city_blocks_ipv6($progress_callback);
        if (!is_wp_error($city_ipv6_result)) {
            $results['total_imported'] += $city_ipv6_result['imported'];
            $results['total_errors'] += $city_ipv6_result['errors'];
            $results['files_processed']['city_blocks_ipv6'] = $city_ipv6_result;
        }
        
        // Import country blocks (IPv4 and IPv6)
        $country_ipv4_result = $this->import_country_blocks_ipv4($progress_callback);
        if (!is_wp_error($country_ipv4_result)) {
            $results['total_imported'] += $country_ipv4_result['imported'];
            $results['total_errors'] += $country_ipv4_result['errors'];
            $results['files_processed']['country_blocks_ipv4'] = $country_ipv4_result;
        }
        
        $country_ipv6_result = $this->import_country_blocks_ipv6($progress_callback);
        if (!is_wp_error($country_ipv6_result)) {
            $results['total_imported'] += $country_ipv6_result['imported'];
            $results['total_errors'] += $country_ipv6_result['errors'];
            $results['files_processed']['country_blocks_ipv6'] = $country_ipv6_result;
        }
        
        // Import ASN blocks (IPv4 and IPv6)
        $asn_ipv4_result = $this->import_asn_blocks_ipv4($progress_callback);
        if (!is_wp_error($asn_ipv4_result)) {
            $results['total_imported'] += $asn_ipv4_result['imported'];
            $results['total_errors'] += $asn_ipv4_result['errors'];
            $results['files_processed']['asn_blocks_ipv4'] = $asn_ipv4_result;
        }
        
        $asn_ipv6_result = $this->import_asn_blocks_ipv6($progress_callback);
        if (!is_wp_error($asn_ipv6_result)) {
            $results['total_imported'] += $asn_ipv6_result['imported'];
            $results['total_errors'] += $asn_ipv6_result['errors'];
            $results['files_processed']['asn_blocks_ipv6'] = $asn_ipv6_result;
        }
        
        // Clear locations cache to free memory
        $this->locations_cache = [];
        
        ipinsight_log("MaxMind import completed: {$results['total_imported']} imported, {$results['total_errors']} errors", 'info');
        
        return $results;
    }
    
    /**
     * Load location data into cache for faster lookups
     */
    private function load_locations_cache() {
        // Load city locations
        $city_locations_file = $this->data_dir . '/' . $this->csv_files['city_locations'];
        if (file_exists($city_locations_file)) {
            $this->load_location_file($city_locations_file, 'city');
        }
        
        // Load country locations
        $country_locations_file = $this->data_dir . '/' . $this->csv_files['country_locations'];
        if (file_exists($country_locations_file)) {
            $this->load_location_file($country_locations_file, 'country');
        }
        
        ipinsight_log("Loaded " . count($this->locations_cache) . " location records into cache", 'info');
    }
    
    /**
     * Load specific location file into cache
     */
    private function load_location_file($filepath, $type) {
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            return;
        }
        
        // Skip header
        fgetcsv($handle);
        
        $mapping = $this->column_mappings[$type . '_locations'];
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($mapping)) {
                continue;
            }
            
            $geoname_id = $row[$mapping['geoname_id']];
            if (empty($geoname_id)) {
                continue;
            }
            
            $location_data = [
                'geoname_id' => $geoname_id,
                'continent_code' => $row[$mapping['continent_code']] ?? '',
                'continent_name' => $row[$mapping['continent_name']] ?? '',
                'country_iso_code' => $row[$mapping['country_iso_code']] ?? '',
                'country_name' => $row[$mapping['country_name']] ?? '',
                'time_zone' => $row[$mapping['time_zone']] ?? '',
            ];
            
            // Add city-specific fields
            if ($type === 'city') {
                $location_data['subdivision_1_iso_code'] = $row[$mapping['subdivision_1_iso_code']] ?? '';
                $location_data['subdivision_1_name'] = $row[$mapping['subdivision_1_name']] ?? '';
                $location_data['subdivision_2_iso_code'] = $row[$mapping['subdivision_2_iso_code']] ?? '';
                $location_data['subdivision_2_name'] = $row[$mapping['subdivision_2_name']] ?? '';
                $location_data['city_name'] = $row[$mapping['city_name']] ?? '';
                $location_data['metro_code'] = $row[$mapping['metro_code']] ?? '';
            }
            
            $this->locations_cache[$geoname_id] = $location_data;
        }
        
        fclose($handle);
    }
    
    /**
     * Import city blocks IPv4
     */
    public function import_city_blocks_ipv4($progress_callback = null) {
        $filepath = $this->data_dir . '/' . $this->csv_files['city_blocks_ipv4'];
        return $this->import_blocks_file($filepath, 'city_blocks', 4, $progress_callback);
    }
    
    /**
     * Import city blocks IPv6
     */
    public function import_city_blocks_ipv6($progress_callback = null) {
        $filepath = $this->data_dir . '/' . $this->csv_files['city_blocks_ipv6'];
        return $this->import_blocks_file($filepath, 'city_blocks', 6, $progress_callback);
    }
    
    /**
     * Import country blocks IPv4
     */
    public function import_country_blocks_ipv4($progress_callback = null) {
        $filepath = $this->data_dir . '/' . $this->csv_files['country_blocks_ipv4'];
        return $this->import_blocks_file($filepath, 'country_blocks', 4, $progress_callback);
    }
    
    /**
     * Import country blocks IPv6
     */
    public function import_country_blocks_ipv6($progress_callback = null) {
        $filepath = $this->data_dir . '/' . $this->csv_files['country_blocks_ipv6'];
        return $this->import_blocks_file($filepath, 'country_blocks', 6, $progress_callback);
    }
    
    /**
     * Import ASN blocks IPv4
     */
    public function import_asn_blocks_ipv4($progress_callback = null) {
        $filepath = $this->data_dir . '/' . $this->csv_files['asn_blocks_ipv4'];
        return $this->import_blocks_file($filepath, 'asn_blocks', 4, $progress_callback);
    }
    
    /**
     * Import ASN blocks IPv6
     */
    public function import_asn_blocks_ipv6($progress_callback = null) {
        $filepath = $this->data_dir . '/' . $this->csv_files['asn_blocks_ipv6'];
        return $this->import_blocks_file($filepath, 'asn_blocks', 6, $progress_callback);
    }
    
    /**
     * Import blocks file (generic method)
     */
    private function import_blocks_file($filepath, $type, $ip_version, $progress_callback = null) {
        if (!file_exists($filepath)) {
            return new \WP_Error('file_not_found', sprintf(__('File not found: %s', 'ip-insight'), basename($filepath)));
        }
        
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', sprintf(__('Cannot open file: %s', 'ip-insight'), basename($filepath)));
        }
        
        // Skip header
        fgetcsv($handle);
        
        $imported = 0;
        $errors = 0;
        $batch = [];
        $batch_size = 1000;
        $line_number = 1;
        
        // Get total lines for progress calculation
        $total_lines = $this->count_file_lines($filepath) - 1; // Subtract header
        
        $mapping = $this->column_mappings[$type];
        
        ipinsight_log("Starting import of {$filepath} ({$total_lines} lines)", 'info');
        
        while (($row = fgetcsv($handle)) !== false) {
            $line_number++;
            
            if (count($row) < count($mapping)) {
                $errors++;
                continue;
            }
            
            $record = $this->parse_blocks_row($row, $type, $ip_version, $mapping);
            
            if (is_wp_error($record)) {
                $errors++;
                if ($errors % 1000 === 0) {
                    ipinsight_log("Import errors so far: {$errors} (line {$line_number})", 'warning');
                }
                continue;
            }
            
            $batch[] = $record;
            
            // Process batch when full
            if (count($batch) >= $batch_size) {
                $batch_result = $this->process_batch($batch);
                $imported += $batch_result['imported'];
                $errors += $batch_result['errors'];
                
                $batch = [];
                
                // Update progress
                if ($progress_callback && $total_lines > 0) {
                    $progress = min(100, round(($line_number / $total_lines) * 100));
                    call_user_func($progress_callback, $progress);
                }
                
                // Log progress every 10000 records
                if ($imported % 10000 === 0) {
                    ipinsight_log("Import progress: {$imported} imported, {$errors} errors (line {$line_number})", 'info');
                }
            }
        }
        
        // Process remaining batch
        if (!empty($batch)) {
            $batch_result = $this->process_batch($batch);
            $imported += $batch_result['imported'];
            $errors += $batch_result['errors'];
        }
        
        fclose($handle);
        
        ipinsight_log("Completed import of {$filepath}: {$imported} imported, {$errors} errors", 'info');
        
        return [
            'imported' => $imported,
            'errors' => $errors,
            'total_lines' => $line_number - 1,
        ];
    }
    
    /**
     * Parse blocks row based on type
     */
    private function parse_blocks_row($row, $type, $ip_version, $mapping) {
        $network = trim($row[$mapping['network']]);
        
        // Parse CIDR network
        $geoip = ipinsight()->get_service('geoip');
        $cidr_info = $geoip->parse_cidr($network);
        
        if (!$cidr_info || $cidr_info['version'] !== $ip_version) {
            return new \WP_Error('invalid_network', "Invalid network: {$network}");
        }
        
        // Base record
        $record = [
            'ip_str' => $cidr_info['start_ip'],
            'ip_version' => $ip_version,
            'source' => 'maxmind_' . $type,
            'is_enriched' => 1, // MaxMind data is considered enriched
            'updated_at' => ipinsight_time(),
        ];
        
        // Add IP-specific fields
        if ($ip_version === 4) {
            $record['ip_int'] = $cidr_info['start_int'];
        } else {
            $record['ip_bin'] = $cidr_info['start_bin'];
        }
        
        // Add type-specific data
        switch ($type) {
            case 'city_blocks':
                $record = $this->parse_city_blocks_data($record, $row, $mapping);
                break;
                
            case 'country_blocks':
                $record = $this->parse_country_blocks_data($record, $row, $mapping);
                break;
                
            case 'asn_blocks':
                $record = $this->parse_asn_blocks_data($record, $row, $mapping);
                break;
        }
        
        return $record;
    }
    
    /**
     * Parse city blocks specific data
     */
    private function parse_city_blocks_data($record, $row, $mapping) {
        $geoname_id = $row[$mapping['geoname_id']] ?? '';
        
        // Get location data from cache
        if (!empty($geoname_id) && isset($this->locations_cache[$geoname_id])) {
            $location = $this->locations_cache[$geoname_id];
            
            $record['country'] = $location['country_name'];
            $record['country_code'] = $location['country_iso_code'];
            $record['region'] = $location['subdivision_1_iso_code'];
            $record['region_name'] = $location['subdivision_1_name'];
            $record['city'] = $location['city_name'];
            $record['timezone'] = $location['time_zone'];
        }
        
        // Add coordinates if available
        $latitude = $row[$mapping['latitude']] ?? '';
        $longitude = $row[$mapping['longitude']] ?? '';
        
        if (is_numeric($latitude) && is_numeric($longitude)) {
            $record['lat'] = (float) $latitude;
            $record['lon'] = (float) $longitude;
        }
        
        // Add postal code
        $postal_code = $row[$mapping['postal_code']] ?? '';
        if (!empty($postal_code)) {
            $record['zip'] = $postal_code;
        }
        
        // Add accuracy radius
        $accuracy_radius = $row[$mapping['accuracy_radius']] ?? '';
        if (is_numeric($accuracy_radius)) {
            $record['accuracy_radius'] = (int) $accuracy_radius;
        }
        
        return $record;
    }
    
    /**
     * Parse country blocks specific data
     */
    private function parse_country_blocks_data($record, $row, $mapping) {
        $geoname_id = $row[$mapping['geoname_id']] ?? '';
        
        // Get location data from cache
        if (!empty($geoname_id) && isset($this->locations_cache[$geoname_id])) {
            $location = $this->locations_cache[$geoname_id];
            
            $record['country'] = $location['country_name'];
            $record['country_code'] = $location['country_iso_code'];
            $record['timezone'] = $location['time_zone'];
        }
        
        return $record;
    }
    
    /**
     * Parse ASN blocks specific data
     */
    private function parse_asn_blocks_data($record, $row, $mapping) {
        $asn = $row[$mapping['autonomous_system_number']] ?? '';
        $org = $row[$mapping['autonomous_system_organization']] ?? '';
        
        if (!empty($asn)) {
            $record['asn'] = 'AS' . $asn;
        }
        
        if (!empty($org)) {
            $record['org'] = $org;
            $record['isp'] = $org; // Use org as ISP for ASN data
        }
        
        return $record;
    }
    
    /**
     * Process batch of records
     */
    private function process_batch($batch) {
        $imported = 0;
        $errors = 0;
        
        try {
            // Use bulk insert for better performance
            $result = $this->repository->bulk_insert_ips($batch);
            if ($result) {
                $imported = count($batch);
            } else {
                $errors = count($batch);
            }
        } catch (\Exception $e) {
            $errors = count($batch);
            ipinsight_log("Batch insert error: " . $e->getMessage(), 'error');
        }
        
        return [
            'imported' => $imported,
            'errors' => $errors,
        ];
    }
    
    /**
     * Count lines in file
     */
    private function count_file_lines($filepath) {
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
     * Check if all required CSV files exist
     */
    public function validate_csv_files() {
        $missing_files = [];
        $existing_files = [];
        
        foreach ($this->csv_files as $type => $filename) {
            $filepath = $this->data_dir . '/' . $filename;
            
            if (file_exists($filepath)) {
                $existing_files[$type] = [
                    'filename' => $filename,
                    'size' => filesize($filepath),
                    'modified' => filemtime($filepath),
                ];
            } else {
                $missing_files[] = $filename;
            }
        }
        
        return [
            'existing' => $existing_files,
            'missing' => $missing_files,
            'is_valid' => empty($missing_files),
        ];
    }
    
    /**
     * Get import statistics
     */
    public function get_import_stats() {
        $validation = $this->validate_csv_files();
        
        $stats = [
            'files' => $validation['existing'],
            'total_size' => 0,
            'estimated_records' => 0,
        ];
        
        foreach ($validation['existing'] as $type => $file_info) {
            $stats['total_size'] += $file_info['size'];
            
            // Estimate records based on file size (rough calculation)
            if (strpos($type, 'blocks') !== false) {
                $stats['estimated_records'] += intval($file_info['size'] / 100); // Rough estimate
            }
        }
        
        $stats['total_size_formatted'] = ipinsight_format_bytes($stats['total_size']);
        
        return $stats;
    }
}