<?php
/**
 * Validator Class
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Validator {
    
    /**
     * Private IP ranges (IPv4)
     */
    private $private_ipv4_ranges = [
        ['10.0.0.0', '10.255.255.255'],
        ['172.16.0.0', '172.31.255.255'],
        ['192.168.0.0', '192.168.255.255'],
        ['127.0.0.0', '127.255.255.255'],
        ['169.254.0.0', '169.254.255.255'],
        ['0.0.0.0', '0.255.255.255'],
        ['224.0.0.0', '255.255.255.255'],
    ];
    
    /**
     * Validate IP address
     */
    public function validate_ip($ip) {
        $ip = $this->sanitize_ip($ip);
        
        if (empty($ip)) {
            return new \WP_Error('invalid_ip', __('IP address is required.', 'ip-insight'));
        }
        
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return new \WP_Error('invalid_ip', __('Invalid IP address format.', 'ip-insight'));
        }
        
        // Check if private IP is allowed
        if (!ipinsight_get_option('allow_private_ips', false) && $this->is_private_ip($ip)) {
            return new \WP_Error('private_ip', __('Private IP addresses are not allowed.', 'ip-insight'));
        }
        
        return $ip;
    }
    
    /**
     * Validate domain name
     */
    public function validate_domain($domain) {
        $domain = $this->sanitize_domain($domain);
        
        if (empty($domain)) {
            return new \WP_Error('invalid_domain', __('Domain name is required.', 'ip-insight'));
        }
        
        // Basic domain validation
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9-]{0,61}[a-zA-Z0-9](?:\.[a-zA-Z0-9][a-zA-Z0-9-]{0,61}[a-zA-Z0-9])*$/', $domain)) {
            return new \WP_Error('invalid_domain', __('Invalid domain name format.', 'ip-insight'));
        }
        
        // Check domain length
        if (strlen($domain) > 253) {
            return new \WP_Error('domain_too_long', __('Domain name is too long.', 'ip-insight'));
        }
        
        return $domain;
    }
    
    /**
     * Validate IP or domain
     */
    public function validate_ip_or_domain($input) {
        $input = trim($input);
        
        if (empty($input)) {
            return new \WP_Error('empty_input', __('IP address or domain name is required.', 'ip-insight'));
        }
        
        // Try as IP first
        $ip_result = $this->validate_ip($input);
        if (!is_wp_error($ip_result)) {
            return ['type' => 'ip', 'value' => $ip_result];
        }
        
        // Try as domain
        $domain_result = $this->validate_domain($input);
        if (!is_wp_error($domain_result)) {
            return ['type' => 'domain', 'value' => $domain_result];
        }
        
        return new \WP_Error('invalid_input', __('Invalid IP address or domain name.', 'ip-insight'));
    }
    
    /**
     * Validate bulk IP list
     */
    public function validate_bulk_ips($ips, $max_count = 100) {
        if (!is_array($ips)) {
            return new \WP_Error('invalid_format', __('IPs must be provided as an array.', 'ip-insight'));
        }
        
        if (count($ips) > $max_count) {
            return new \WP_Error('too_many_ips', sprintf(
                __('Maximum %d IPs allowed per request.', 'ip-insight'),
                $max_count
            ));
        }
        
        $validated_ips = [];
        $errors = [];
        
        foreach ($ips as $index => $ip) {
            $result = $this->validate_ip_or_domain($ip);
            
            if (is_wp_error($result)) {
                $errors[$index] = $result->get_error_message();
            } else {
                $validated_ips[$index] = $result;
            }
        }
        
        if (!empty($errors)) {
            return new \WP_Error('validation_errors', __('Some IPs failed validation.', 'ip-insight'), $errors);
        }
        
        return $validated_ips;
    }
    
    /**
     * Validate API key
     */
    public function validate_api_key($api_key, $provider = null) {
        $api_key = sanitize_text_field($api_key);
        
        if (empty($api_key)) {
            return new \WP_Error('empty_api_key', __('API key is required.', 'ip-insight'));
        }
        
        // Provider-specific validation
        switch ($provider) {
            case 'ipapi':
                // ip-api.com uses simple string keys
                if (strlen($api_key) < 10 || strlen($api_key) > 100) {
                    return new \WP_Error('invalid_api_key', __('Invalid ip-api.com API key format.', 'ip-insight'));
                }
                break;
                
            case 'maxmind':
                // MaxMind uses specific format
                if (!preg_match('/^[A-Za-z0-9]{12,}$/', $api_key)) {
                    return new \WP_Error('invalid_api_key', __('Invalid MaxMind API key format.', 'ip-insight'));
                }
                break;
        }
        
        return $api_key;
    }
    
    /**
     * Validate file upload
     */
    public function validate_file_upload($file, $allowed_types = ['csv', 'mmdb']) {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return new \WP_Error('upload_error', __('File upload failed.', 'ip-insight'));
        }
        
        // Check file size (max 100MB)
        $max_size = 100 * 1024 * 1024;
        if ($file['size'] > $max_size) {
            return new \WP_Error('file_too_large', sprintf(
                __('File size exceeds maximum allowed size of %s.', 'ip-insight'),
                ipinsight_format_bytes($max_size)
            ));
        }
        
        // Check file extension
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, $allowed_types)) {
            return new \WP_Error('invalid_file_type', sprintf(
                __('Invalid file type. Allowed types: %s', 'ip-insight'),
                implode(', ', $allowed_types)
            ));
        }
        
        // Check MIME type
        $allowed_mimes = [
            'csv' => ['text/csv', 'text/plain', 'application/csv'],
            'mmdb' => ['application/octet-stream', 'application/x-mmdb'],
        ];
        
        if (isset($allowed_mimes[$file_ext])) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mime_type, $allowed_mimes[$file_ext])) {
                return new \WP_Error('invalid_mime_type', __('Invalid file MIME type.', 'ip-insight'));
            }
        }
        
        return true;
    }
    
    /**
     * Validate rate limit settings
     */
    public function validate_rate_limit($limit, $window = 60) {
        $limit = absint($limit);
        $window = absint($window);
        
        if ($limit < 1 || $limit > 10000) {
            return new \WP_Error('invalid_rate_limit', __('Rate limit must be between 1 and 10000.', 'ip-insight'));
        }
        
        if ($window < 1 || $window > 3600) {
            return new \WP_Error('invalid_time_window', __('Time window must be between 1 and 3600 seconds.', 'ip-insight'));
        }
        
        return ['limit' => $limit, 'window' => $window];
    }
    
    /**
     * Validate TTL value
     */
    public function validate_ttl($ttl) {
        $ttl = absint($ttl);
        
        // Minimum 1 hour, maximum 1 year
        if ($ttl < 3600 || $ttl > 31536000) {
            return new \WP_Error('invalid_ttl', __('TTL must be between 1 hour and 1 year.', 'ip-insight'));
        }
        
        return $ttl;
    }
    
    /**
     * Validate CORS origins
     */
    public function validate_cors_origins($origins) {
        if (empty($origins)) {
            return [];
        }
        
        $origins = explode(',', $origins);
        $validated_origins = [];
        
        foreach ($origins as $origin) {
            $origin = trim($origin);
            
            if ($origin === '*') {
                $validated_origins[] = '*';
                continue;
            }
            
            // Validate URL format
            if (!filter_var($origin, FILTER_VALIDATE_URL)) {
                return new \WP_Error('invalid_cors_origin', sprintf(
                    __('Invalid CORS origin: %s', 'ip-insight'),
                    $origin
                ));
            }
            
            $validated_origins[] = $origin;
        }
        
        return $validated_origins;
    }
    
    /**
     * Sanitize IP address
     */
    public function sanitize_ip($ip) {
        return sanitize_text_field(trim($ip));
    }
    
    /**
     * Sanitize domain name
     */
    public function sanitize_domain($domain) {
        $domain = sanitize_text_field(trim($domain));
        return strtolower($domain);
    }
    
    /**
     * Sanitize API key
     */
    public function sanitize_api_key($api_key) {
        return sanitize_text_field(trim($api_key));
    }
    
    /**
     * Check if IP is private
     */
    public function is_private_ip($ip) {
        // Use built-in filter first
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return true;
        }
        
        // Additional check for IPv4
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ip_long = ip2long($ip);
            
            foreach ($this->private_ipv4_ranges as $range) {
                $start = ip2long($range[0]);
                $end = ip2long($range[1]);
                
                if ($ip_long >= $start && $ip_long <= $end) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Check if IP is in CIDR range
     */
    public function ip_in_cidr($ip, $cidr) {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        
        if (strpos($cidr, '/') === false) {
            return $ip === $cidr;
        }
        
        list($subnet, $mask) = explode('/', $cidr);
        
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $this->ipv4_in_cidr($ip, $subnet, $mask);
        } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $this->ipv6_in_cidr($ip, $subnet, $mask);
        }
        
        return false;
    }
    
    /**
     * Check if IPv4 is in CIDR range
     */
    private function ipv4_in_cidr($ip, $subnet, $mask) {
        $ip_long = ip2long($ip);
        $subnet_long = ip2long($subnet);
        $mask = (int) $mask;
        
        if ($mask < 0 || $mask > 32) {
            return false;
        }
        
        $mask_long = -1 << (32 - $mask);
        
        return ($ip_long & $mask_long) === ($subnet_long & $mask_long);
    }
    
    /**
     * Check if IPv6 is in CIDR range
     */
    private function ipv6_in_cidr($ip, $subnet, $mask) {
        $ip_bin = inet_pton($ip);
        $subnet_bin = inet_pton($subnet);
        $mask = (int) $mask;
        
        if ($mask < 0 || $mask > 128) {
            return false;
        }
        
        $bytes = intval($mask / 8);
        $bits = $mask % 8;
        
        // Compare full bytes
        if ($bytes > 0 && substr($ip_bin, 0, $bytes) !== substr($subnet_bin, 0, $bytes)) {
            return false;
        }
        
        // Compare remaining bits
        if ($bits > 0) {
            $ip_byte = ord($ip_bin[$bytes]);
            $subnet_byte = ord($subnet_bin[$bytes]);
            $mask_byte = 0xFF << (8 - $bits);
            
            if (($ip_byte & $mask_byte) !== ($subnet_byte & $mask_byte)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Validate nonce
     */
    public function validate_nonce($nonce, $action = 'ip_insight_nonce') {
        if (!wp_verify_nonce($nonce, $action)) {
            return new \WP_Error('invalid_nonce', __('Security check failed.', 'ip-insight'));
        }
        
        return true;
    }
    
    /**
     * Validate user capability
     */
    public function validate_capability($capability = 'manage_options') {
        if (!current_user_can($capability)) {
            return new \WP_Error('insufficient_capability', __('You do not have permission to perform this action.', 'ip-insight'));
        }
        
        return true;
    }
    
    /**
     * Validate and sanitize settings array
     */
    public function validate_settings($settings) {
        $validated = [];
        $errors = [];
        
        // Public rate limit
        if (isset($settings['public_rate_limit'])) {
            $rate_limit = $this->validate_rate_limit($settings['public_rate_limit']);
            if (is_wp_error($rate_limit)) {
                $errors['public_rate_limit'] = $rate_limit->get_error_message();
            } else {
                $validated['public_rate_limit'] = $rate_limit['limit'];
            }
        }
        
        // Cache TTL
        if (isset($settings['cache_ttl'])) {
            $ttl = $this->validate_ttl($settings['cache_ttl']);
            if (is_wp_error($ttl)) {
                $errors['cache_ttl'] = $ttl->get_error_message();
            } else {
                $validated['cache_ttl'] = $ttl;
            }
        }
        
        // Allow private IPs
        if (isset($settings['allow_private_ips'])) {
            $validated['allow_private_ips'] = (bool) $settings['allow_private_ips'];
        }
        
        // CORS origins
        if (isset($settings['cors_origins'])) {
            $origins = $this->validate_cors_origins($settings['cors_origins']);
            if (is_wp_error($origins)) {
                $errors['cors_origins'] = $origins->get_error_message();
            } else {
                $validated['cors_origins'] = implode(',', $origins);
            }
        }
        
        if (!empty($errors)) {
            return new \WP_Error('validation_failed', __('Settings validation failed.', 'ip-insight'), $errors);
        }
        
        return $validated;
    }
}