<?php
/**
 * GeoIP Utility Class
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class GeoIP {
    
    /**
     * Resolve domain to IP address
     */
    public function resolve_domain($domain) {
        // Sanitize domain
        $domain = strtolower(trim($domain));
        
        // Remove protocol if present
        $domain = preg_replace('/^https?:\/\//', '', $domain);
        
        // Remove path if present
        $domain = explode('/', $domain)[0];
        
        // Remove port if present
        $domain = explode(':', $domain)[0];
        
        try {
            // Try IPv4 first
            $ip = gethostbyname($domain);
            
            // gethostbyname returns the domain if resolution fails
            if ($ip !== $domain && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $ip;
            }
            
            // Try IPv6
            $records = dns_get_record($domain, DNS_AAAA);
            if (!empty($records) && isset($records[0]['ipv6'])) {
                return $records[0]['ipv6'];
            }
            
            return false;
            
        } catch (\Exception $e) {
            ipinsight_log('Domain resolution failed for ' . $domain . ': ' . $e->getMessage(), 'warning');
            return false;
        }
    }
    
    /**
     * Get IP information from multiple sources
     */
    public function get_ip_info($ip) {
        // Validate IP
        $validator = ipinsight()->get_service('validator');
        $validated_ip = $validator->validate_ip($ip);
        
        if (is_wp_error($validated_ip)) {
            return $validated_ip;
        }
        
        // Check local database first
        $repository = ipinsight()->get_service('repository');
        $local_data = $repository->find_ip($validated_ip);
        
        if ($local_data && $this->is_data_fresh($local_data)) {
            // Update daily stats
            $this->update_lookup_stats('cache_hit');
            return $this->format_ip_data($local_data);
        }
        
        // Data not found or stale, trigger enrichment
        $this->update_lookup_stats('cache_miss');
        
        // Try to enrich data
        $enriched_data = $this->enrich_ip_data($validated_ip, $local_data);
        
        if ($enriched_data) {
            return $this->format_ip_data($enriched_data);
        }
        
        // Return local data even if stale, or error
        if ($local_data) {
            return $this->format_ip_data($local_data);
        }
        
        return new \WP_Error('no_data', __('No geolocation data available for this IP.', 'ip-insight'));
    }
    
    /**
     * Enrich IP data from external providers
     */
    private function enrich_ip_data($ip, $existing_data = null) {
        $enrich_service = ipinsight()->get_service('enrich');
        
        if (!$enrich_service) {
            return $existing_data;
        }
        
        try {
            $enriched = $enrich_service->enrich_single_ip($ip);
            
            if ($enriched && !is_wp_error($enriched)) {
                return $enriched;
            }
            
        } catch (\Exception $e) {
            ipinsight_log('IP enrichment failed for ' . $ip . ': ' . $e->getMessage(), 'warning');
        }
        
        return $existing_data;
    }
    
    /**
     * Check if data is fresh based on TTL
     */
    private function is_data_fresh($data) {
        if (!isset($data['updated_at']) || !isset($data['ttl_sec'])) {
            return false;
        }
        
        $ttl = $data['ttl_sec'] ?: ipinsight_get_option('cache_ttl', IPINSIGHT_CACHE_TTL);
        $expires_at = $data['updated_at'] + $ttl;
        
        return ipinsight_time() < $expires_at;
    }
    
    /**
     * Format IP data for API response
     */
    private function format_ip_data($data) {
        if (!$data) {
            return null;
        }
        
        return [
            'status' => 'success',
            'country' => $data['country'] ?? '',
            'countryCode' => $data['country_code'] ?? '',
            'region' => $data['region'] ?? '',
            'regionName' => $data['region_name'] ?? '',
            'city' => $data['city'] ?? '',
            'zip' => $data['zip'] ?? '',
            'lat' => $data['lat'] ? (float) $data['lat'] : null,
            'lon' => $data['lon'] ? (float) $data['lon'] : null,
            'timezone' => $data['timezone'] ?? '',
            'isp' => $data['isp'] ?? '',
            'org' => $data['org'] ?? '',
            'as' => $data['asn'] ?? '',
            'query' => $data['ip_str'] ?? '',
            'updatedAt' => $data['updated_at'] ? (int) $data['updated_at'] : null,
        ];
    }
    
    /**
     * Update daily lookup statistics
     */
    private function update_lookup_stats($type) {
        $repository = ipinsight()->get_service('repository');
        $today = current_time('Y-m-d');
        
        // Increment lookup count
        $repository->update_daily_stats($today, 'lookups_count', 1);
        
        // Increment specific type
        if (in_array($type, ['cache_hit', 'cache_miss'])) {
            $repository->update_daily_stats($today, $type, 1);
        }
    }
    
    /**
     * Parse CIDR notation
     */
    public function parse_cidr($cidr) {
        if (strpos($cidr, '/') === false) {
            return [
                'network' => $cidr,
                'mask' => null,
                'start_ip' => $cidr,
                'end_ip' => $cidr,
            ];
        }
        
        list($network, $mask) = explode('/', $cidr);
        $mask = (int) $mask;
        
        if (filter_var($network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $this->parse_ipv4_cidr($network, $mask);
        } elseif (filter_var($network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $this->parse_ipv6_cidr($network, $mask);
        }
        
        return false;
    }
    
    /**
     * Parse IPv4 CIDR
     */
    private function parse_ipv4_cidr($network, $mask) {
        if ($mask < 0 || $mask > 32) {
            return false;
        }
        
        $network_long = ip2long($network);
        $mask_long = -1 << (32 - $mask);
        
        $start_long = $network_long & $mask_long;
        $end_long = $start_long | (~$mask_long & 0xFFFFFFFF);
        
        return [
            'network' => $network,
            'mask' => $mask,
            'start_ip' => long2ip($start_long),
            'end_ip' => long2ip($end_long),
            'start_int' => $start_long,
            'end_int' => $end_long,
            'total_ips' => $end_long - $start_long + 1,
        ];
    }
    
    /**
     * Parse IPv6 CIDR
     */
    private function parse_ipv6_cidr($network, $mask) {
        if ($mask < 0 || $mask > 128) {
            return false;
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
            'network' => $network,
            'mask' => $mask,
            'start_ip' => inet_ntop($start_bin),
            'end_ip' => inet_ntop($end_bin),
            'start_bin' => $start_bin,
            'end_bin' => $end_bin,
        ];
    }
    
    /**
     * Check if IP is in range
     */
    public function ip_in_range($ip, $start_ip, $end_ip) {
        $ip_version = ipinsight_get_ip_version($ip);
        $start_version = ipinsight_get_ip_version($start_ip);
        $end_version = ipinsight_get_ip_version($end_ip);
        
        // All IPs must be same version
        if ($ip_version !== $start_version || $ip_version !== $end_version) {
            return false;
        }
        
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
     * Get geographic distance between two points
     */
    public function calculate_distance($lat1, $lon1, $lat2, $lon2, $unit = 'km') {
        if ($lat1 === null || $lon1 === null || $lat2 === null || $lon2 === null) {
            return null;
        }
        
        $lat1 = (float) $lat1;
        $lon1 = (float) $lon1;
        $lat2 = (float) $lat2;
        $lon2 = (float) $lon2;
        
        // Convert degrees to radians
        $lat1_rad = deg2rad($lat1);
        $lon1_rad = deg2rad($lon1);
        $lat2_rad = deg2rad($lat2);
        $lon2_rad = deg2rad($lon2);
        
        // Haversine formula
        $dlat = $lat2_rad - $lat1_rad;
        $dlon = $lon2_rad - $lon1_rad;
        
        $a = sin($dlat / 2) * sin($dlat / 2) +
             cos($lat1_rad) * cos($lat2_rad) *
             sin($dlon / 2) * sin($dlon / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        // Earth's radius in kilometers
        $earth_radius = 6371;
        
        $distance = $earth_radius * $c;
        
        // Convert to requested unit
        switch ($unit) {
            case 'miles':
            case 'mi':
                return $distance * 0.621371;
            case 'nautical':
            case 'nm':
                return $distance * 0.539957;
            default:
                return $distance;
        }
    }
    
    /**
     * Get timezone from coordinates
     */
    public function get_timezone_from_coordinates($lat, $lon) {
        // This is a simplified implementation
        // In production, you might want to use a proper timezone API
        
        $lat = (float) $lat;
        $lon = (float) $lon;
        
        // Basic timezone estimation based on longitude
        $timezone_offset = round($lon / 15);
        
        // Clamp to valid range
        $timezone_offset = max(-12, min(14, $timezone_offset));
        
        // Convert to timezone identifier (simplified)
        $timezone_map = [
            -12 => 'Pacific/Kwajalein',
            -11 => 'Pacific/Samoa',
            -10 => 'Pacific/Honolulu',
            -9 => 'America/Anchorage',
            -8 => 'America/Los_Angeles',
            -7 => 'America/Denver',
            -6 => 'America/Chicago',
            -5 => 'America/New_York',
            -4 => 'America/Halifax',
            -3 => 'America/Sao_Paulo',
            -2 => 'Atlantic/South_Georgia',
            -1 => 'Atlantic/Azores',
            0 => 'Europe/London',
            1 => 'Europe/Berlin',
            2 => 'Europe/Helsinki',
            3 => 'Europe/Moscow',
            4 => 'Asia/Dubai',
            5 => 'Asia/Karachi',
            6 => 'Asia/Dhaka',
            7 => 'Asia/Bangkok',
            8 => 'Asia/Shanghai',
            9 => 'Asia/Tokyo',
            10 => 'Australia/Sydney',
            11 => 'Pacific/Norfolk',
            12 => 'Pacific/Auckland',
            13 => 'Pacific/Tongatapu',
            14 => 'Pacific/Kiritimati',
        ];
        
        return isset($timezone_map[$timezone_offset]) ? $timezone_map[$timezone_offset] : 'UTC';
    }
    
    /**
     * Validate coordinates
     */
    public function validate_coordinates($lat, $lon) {
        $lat = (float) $lat;
        $lon = (float) $lon;
        
        return $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180;
    }
    
    /**
     * Format coordinates for display
     */
    public function format_coordinates($lat, $lon, $precision = 4) {
        if (!$this->validate_coordinates($lat, $lon)) {
            return null;
        }
        
        $lat = round((float) $lat, $precision);
        $lon = round((float) $lon, $precision);
        
        $lat_dir = $lat >= 0 ? 'N' : 'S';
        $lon_dir = $lon >= 0 ? 'E' : 'W';
        
        return sprintf(
            '%s°%s, %s°%s',
            abs($lat),
            $lat_dir,
            abs($lon),
            $lon_dir
        );
    }
    
    /**
     * Get country flag emoji
     */
    public function get_country_flag($country_code) {
        if (empty($country_code) || strlen($country_code) !== 2) {
            return '';
        }
        
        $country_code = strtoupper($country_code);
        
        // Convert country code to flag emoji
        $flag = '';
        for ($i = 0; $i < 2; $i++) {
            $flag .= mb_chr(ord($country_code[$i]) - ord('A') + 0x1F1E6, 'UTF-8');
        }
        
        return $flag;
    }
    
    /**
     * Get ISP type from organization name
     */
    public function get_isp_type($isp, $org) {
        $isp = strtolower($isp ?? '');
        $org = strtolower($org ?? '');
        
        $combined = $isp . ' ' . $org;
        
        // Mobile carriers
        $mobile_keywords = ['mobile', 'cellular', 'wireless', 'telecom', 'vodafone', 'orange', 't-mobile', 'verizon', 'att'];
        foreach ($mobile_keywords as $keyword) {
            if (strpos($combined, $keyword) !== false) {
                return 'mobile';
            }
        }
        
        // Hosting providers
        $hosting_keywords = ['hosting', 'server', 'cloud', 'datacenter', 'amazon', 'google', 'microsoft', 'digital ocean'];
        foreach ($hosting_keywords as $keyword) {
            if (strpos($combined, $keyword) !== false) {
                return 'hosting';
            }
        }
        
        // Educational institutions
        $edu_keywords = ['university', 'college', 'school', 'education', '.edu'];
        foreach ($edu_keywords as $keyword) {
            if (strpos($combined, $keyword) !== false) {
                return 'education';
            }
        }
        
        // Government
        $gov_keywords = ['government', 'military', '.gov', '.mil'];
        foreach ($gov_keywords as $keyword) {
            if (strpos($combined, $keyword) !== false) {
                return 'government';
            }
        }
        
        return 'residential';
    }
}