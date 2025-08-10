<?php
/**
 * MaxMind Provider
 * 
 * @package IPInsight
 */

namespace IPInsight\Providers;

if (!defined('ABSPATH')) {
    exit;
}

class MaxMindProvider extends BaseProvider {
    
    private $license_key;
    private $database_path;
    private $csv_files;
    
    protected function init() {
        $this->license_key = $this->get_config('license_key', '');
        $this->database_path = $this->get_config('database_path', '');
        $this->csv_files = [
            'ipv4' => 'GeoLite2-City-Blocks-IPv4.csv',
            'ipv6' => 'GeoLite2-City-Blocks-IPv6.csv',
            'locations' => 'GeoLite2-City-Locations-en.csv',
        ];
        
        // MaxMind is primarily for local database, no daily limits
        $this->daily_limit = PHP_INT_MAX;
        $this->rate_limit = 1000; // Local lookups are fast
    }
    
    /**
     * Check if provider has required configuration
     */
    protected function has_required_config() {
        // Check if database files exist
        if (!empty($this->database_path)) {
            foreach ($this->csv_files as $file) {
                if (!file_exists($this->database_path . '/' . $file)) {
                    return false;
                }
            }
            return true;
        }
        
        return false;
    }
    
    /**
     * Lookup IP address
     */
    public function lookup_ip($ip) {
        // Check cache first
        $cached = $this->get_cached_response($ip);
        if ($cached !== false) {
            return $cached;
        }
        
        // Determine IP version
        $ip_version = ipinsight_get_ip_version($ip);
        
        if ($ip_version === 4) {
            $result = $this->lookup_ipv4($ip);
        } elseif ($ip_version === 6) {
            $result = $this->lookup_ipv6($ip);
        } else {
            return new \WP_Error('invalid_ip', __('Invalid IP address format.', 'ip-insight'));
        }
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        // Cache response
        $this->cache_response($ip, $result, 86400); // 24 hours
        
        return $result;
    }
    
    /**
     * Lookup IP address (alias for consistency)
     */
    public function lookup($ip) {
        return $this->lookup_ip($ip);
    }
    
    /**
     * Lookup IPv4 address
     */
    private function lookup_ipv4($ip) {
        $ip_int = ip2long($ip);
        if ($ip_int === false) {
            return new \WP_Error('invalid_ipv4', __('Invalid IPv4 address.', 'ip-insight'));
        }
        
        $csv_file = $this->database_path . '/' . $this->csv_files['ipv4'];
        
        if (!file_exists($csv_file)) {
            return new \WP_Error('file_not_found', __('MaxMind IPv4 database file not found.', 'ip-insight'));
        }
        
        // Search for IP in CSV file
        $handle = fopen($csv_file, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', __('Cannot open MaxMind database file.', 'ip-insight'));
        }
        
        // Skip header
        fgetcsv($handle);
        
        $location_id = null;
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                continue;
            }
            
            $network = $row[0]; // CIDR notation
            $geoname_id = $row[1];
            
            if ($this->ip_in_cidr($ip, $network)) {
                $location_id = $geoname_id;
                break;
            }
        }
        
        fclose($handle);
        
        if (!$location_id) {
            return new \WP_Error('not_found', __('IP address not found in MaxMind database.', 'ip-insight'));
        }
        
        // Get location data
        return $this->get_location_data($location_id, $ip);
    }
    
    /**
     * Lookup IPv6 address
     */
    private function lookup_ipv6($ip) {
        $csv_file = $this->database_path . '/' . $this->csv_files['ipv6'];
        
        if (!file_exists($csv_file)) {
            return new \WP_Error('file_not_found', __('MaxMind IPv6 database file not found.', 'ip-insight'));
        }
        
        // Search for IP in CSV file
        $handle = fopen($csv_file, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', __('Cannot open MaxMind database file.', 'ip-insight'));
        }
        
        // Skip header
        fgetcsv($handle);
        
        $location_id = null;
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                continue;
            }
            
            $network = $row[0]; // CIDR notation
            $geoname_id = $row[1];
            
            if ($this->ip_in_cidr($ip, $network)) {
                $location_id = $geoname_id;
                break;
            }
        }
        
        fclose($handle);
        
        if (!$location_id) {
            return new \WP_Error('not_found', __('IP address not found in MaxMind database.', 'ip-insight'));
        }
        
        // Get location data
        return $this->get_location_data($location_id, $ip);
    }
    
    /**
     * Get location data by geoname ID
     */
    private function get_location_data($geoname_id, $ip) {
        $csv_file = $this->database_path . '/' . $this->csv_files['locations'];
        
        if (!file_exists($csv_file)) {
            return new \WP_Error('file_not_found', __('MaxMind locations database file not found.', 'ip-insight'));
        }
        
        $handle = fopen($csv_file, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', __('Cannot open MaxMind locations file.', 'ip-insight'));
        }
        
        // Read header to get column positions
        $header = fgetcsv($handle);
        $columns = array_flip($header);
        
        $location_data = null;
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($header)) {
                continue;
            }
            
            if ($row[$columns['geoname_id']] == $geoname_id) {
                $location_data = [
                    'geoname_id' => $row[$columns['geoname_id']] ?? '',
                    'locale_code' => $row[$columns['locale_code']] ?? '',
                    'continent_code' => $row[$columns['continent_code']] ?? '',
                    'continent_name' => $row[$columns['continent_name']] ?? '',
                    'country_iso_code' => $row[$columns['country_iso_code']] ?? '',
                    'country_name' => $row[$columns['country_name']] ?? '',
                    'subdivision_1_iso_code' => $row[$columns['subdivision_1_iso_code']] ?? '',
                    'subdivision_1_name' => $row[$columns['subdivision_1_name']] ?? '',
                    'subdivision_2_iso_code' => $row[$columns['subdivision_2_iso_code']] ?? '',
                    'subdivision_2_name' => $row[$columns['subdivision_2_name']] ?? '',
                    'city_name' => $row[$columns['city_name']] ?? '',
                    'metro_code' => $row[$columns['metro_code']] ?? '',
                    'time_zone' => $row[$columns['time_zone']] ?? '',
                ];
                break;
            }
        }
        
        fclose($handle);
        
        if (!$location_data) {
            return new \WP_Error('location_not_found', __('Location data not found for this IP.', 'ip-insight'));
        }
        
        return $this->normalize_response($location_data, $ip);
    }
    
    /**
     * Check if IP is in CIDR range
     */
    private function ip_in_cidr($ip, $cidr) {
        if (strpos($cidr, '/') === false) {
            return $ip === $cidr;
        }
        
        list($network, $mask) = explode('/', $cidr);
        $mask = (int) $mask;
        
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $this->ipv4_in_cidr($ip, $network, $mask);
        } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $this->ipv6_in_cidr($ip, $network, $mask);
        }
        
        return false;
    }
    
    /**
     * Check if IPv4 is in CIDR range
     */
    private function ipv4_in_cidr($ip, $network, $mask) {
        $ip_long = ip2long($ip);
        $network_long = ip2long($network);
        
        if ($ip_long === false || $network_long === false) {
            return false;
        }
        
        $mask_long = -1 << (32 - $mask);
        
        return ($ip_long & $mask_long) === ($network_long & $mask_long);
    }
    
    /**
     * Check if IPv6 is in CIDR range
     */
    private function ipv6_in_cidr($ip, $network, $mask) {
        $ip_bin = inet_pton($ip);
        $network_bin = inet_pton($network);
        
        if ($ip_bin === false || $network_bin === false) {
            return false;
        }
        
        $bytes = intval($mask / 8);
        $bits = $mask % 8;
        
        // Compare full bytes
        for ($i = 0; $i < $bytes; $i++) {
            if ($ip_bin[$i] !== $network_bin[$i]) {
                return false;
            }
        }
        
        // Compare remaining bits
        if ($bits > 0 && $bytes < 16) {
            $mask_byte = 0xFF << (8 - $bits);
            if ((ord($ip_bin[$bytes]) & $mask_byte) !== (ord($network_bin[$bytes]) & $mask_byte)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Normalize response data
     */
    protected function normalize_response($data, $ip = '') {
        return [
            'country' => $data['country_name'] ?? '',
            'countryCode' => $data['country_iso_code'] ?? '',
            'region' => $data['subdivision_1_iso_code'] ?? '',
            'regionName' => $data['subdivision_1_name'] ?? '',
            'city' => $data['city_name'] ?? '',
            'zip' => '', // MaxMind CSV doesn't include postal codes in free version
            'lat' => null, // Coordinates not in CSV version
            'lon' => null,
            'timezone' => $data['time_zone'] ?? '',
            'isp' => '', // Not available in GeoLite2 City
            'org' => '',
            'as' => '',
            'query' => $ip,
            'provider' => 'maxmind',
            'ttl' => 86400, // 24 hours
        ];
    }
    
    /**
     * Import MaxMind CSV data to database
     */
    public function import_csv_data($progress_callback = null) {
        if (!$this->has_required_config()) {
            return new \WP_Error('missing_files', __('MaxMind CSV files not found.', 'ip-insight'));
        }
        
        $imported = 0;
        $errors = 0;
        
        // Import IPv4 data
        $ipv4_result = $this->import_ipv4_data($progress_callback);
        if (is_wp_error($ipv4_result)) {
            return $ipv4_result;
        }
        $imported += $ipv4_result['imported'];
        $errors += $ipv4_result['errors'];
        
        // Import IPv6 data
        $ipv6_result = $this->import_ipv6_data($progress_callback);
        if (is_wp_error($ipv6_result)) {
            return $ipv6_result;
        }
        $imported += $ipv6_result['imported'];
        $errors += $ipv6_result['errors'];
        
        return [
            'imported' => $imported,
            'errors' => $errors,
        ];
    }
    
    /**
     * Import IPv4 data
     */
    private function import_ipv4_data($progress_callback = null) {
        $csv_file = $this->database_path . '/' . $this->csv_files['ipv4'];
        $locations_file = $this->database_path . '/' . $this->csv_files['locations'];
        
        // Load locations data into memory
        $locations = $this->load_locations_data($locations_file);
        if (is_wp_error($locations)) {
            return $locations;
        }
        
        $handle = fopen($csv_file, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', __('Cannot open IPv4 CSV file.', 'ip-insight'));
        }
        
        // Skip header
        fgetcsv($handle);
        
        $imported = 0;
        $errors = 0;
        $batch = [];
        $batch_size = 1000;
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                $errors++;
                continue;
            }
            
            $network = $row[0];
            $geoname_id = $row[1];
            
            // Get location data
            $location_data = $locations[$geoname_id] ?? null;
            if (!$location_data) {
                $errors++;
                continue;
            }
            
            // Parse CIDR
            $cidr_info = $this->parse_ipv4_cidr($network);
            if (!$cidr_info) {
                $errors++;
                continue;
            }
            
            // Prepare record
            $record = [
                'ip_str' => $cidr_info['start_ip'],
                'ip_version' => 4,
                'ip_int' => $cidr_info['start_int'],
                'country' => $location_data['country_name'],
                'country_code' => $location_data['country_iso_code'],
                'region' => $location_data['subdivision_1_iso_code'],
                'region_name' => $location_data['subdivision_1_name'],
                'city' => $location_data['city_name'],
                'timezone' => $location_data['time_zone'],
                'source' => 'maxmind',
                'is_enriched' => 0,
                'updated_at' => ipinsight_time(),
            ];
            
            $batch[] = $record;
            
            if (count($batch) >= $batch_size) {
                $result = $this->repository->bulk_insert_ips($batch);
                if ($result) {
                    $imported += count($batch);
                } else {
                    $errors += count($batch);
                }
                
                $batch = [];
                
                if ($progress_callback) {
                    call_user_func($progress_callback, $imported, $errors);
                }
            }
        }
        
        // Insert remaining batch
        if (!empty($batch)) {
            $result = $this->repository->bulk_insert_ips($batch);
            if ($result) {
                $imported += count($batch);
            } else {
                $errors += count($batch);
            }
        }
        
        fclose($handle);
        
        return [
            'imported' => $imported,
            'errors' => $errors,
        ];
    }
    
    /**
     * Import IPv6 data
     */
    private function import_ipv6_data($progress_callback = null) {
        // Similar to IPv4 import but for IPv6
        // Implementation would be similar to import_ipv4_data
        // but handling IPv6 addresses and binary storage
        
        return [
            'imported' => 0,
            'errors' => 0,
        ];
    }
    
    /**
     * Load locations data into memory
     */
    private function load_locations_data($file) {
        $handle = fopen($file, 'r');
        if (!$handle) {
            return new \WP_Error('file_error', __('Cannot open locations CSV file.', 'ip-insight'));
        }
        
        $header = fgetcsv($handle);
        $columns = array_flip($header);
        $locations = [];
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($header)) {
                continue;
            }
            
            $geoname_id = $row[$columns['geoname_id']];
            $locations[$geoname_id] = [
                'country_name' => $row[$columns['country_name']] ?? '',
                'country_iso_code' => $row[$columns['country_iso_code']] ?? '',
                'subdivision_1_iso_code' => $row[$columns['subdivision_1_iso_code']] ?? '',
                'subdivision_1_name' => $row[$columns['subdivision_1_name']] ?? '',
                'city_name' => $row[$columns['city_name']] ?? '',
                'time_zone' => $row[$columns['time_zone']] ?? '',
            ];
        }
        
        fclose($handle);
        
        return $locations;
    }
    
    /**
     * Parse IPv4 CIDR
     */
    private function parse_ipv4_cidr($cidr) {
        if (strpos($cidr, '/') === false) {
            return [
                'start_ip' => $cidr,
                'start_int' => ip2long($cidr),
            ];
        }
        
        list($network, $mask) = explode('/', $cidr);
        $mask = (int) $mask;
        
        $network_long = ip2long($network);
        if ($network_long === false) {
            return false;
        }
        
        $mask_long = -1 << (32 - $mask);
        $start_long = $network_long & $mask_long;
        
        return [
            'start_ip' => long2ip($start_long),
            'start_int' => $start_long,
        ];
    }
    
    /**
     * Download latest MaxMind database
     */
    public function download_database() {
        if (empty($this->license_key)) {
            return new \WP_Error('no_license', __('MaxMind license key required.', 'ip-insight'));
        }
        
        $download_url = 'https://download.maxmind.com/app/geoip_download?' . http_build_query([
            'edition_id' => 'GeoLite2-City-CSV',
            'license_key' => $this->license_key,
            'suffix' => 'zip',
        ]);
        
        // Download and extract
        // Implementation would handle downloading, extracting ZIP file
        // and updating the database path
        
        return new \WP_Error('not_implemented', __('Database download not yet implemented.', 'ip-insight'));
    }
    
    /**
     * Get database information
     */
    public function get_database_info() {
        $info = [
            'path' => $this->database_path,
            'files' => [],
            'total_size' => 0,
        ];
        
        foreach ($this->csv_files as $type => $filename) {
            $filepath = $this->database_path . '/' . $filename;
            
            if (file_exists($filepath)) {
                $size = filesize($filepath);
                $info['files'][$type] = [
                    'filename' => $filename,
                    'size' => $size,
                    'size_formatted' => ipinsight_format_bytes($size),
                    'modified' => filemtime($filepath),
                ];
                $info['total_size'] += $size;
            }
        }
        
        $info['total_size_formatted'] = ipinsight_format_bytes($info['total_size']);
        
        return $info;
    }
}