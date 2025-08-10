<?php
/**
 * Shortcode Class
 * 
 * @package IPInsight
 */

namespace IPInsight\PublicUI;

if (!defined('ABSPATH')) {
    exit;
}

class Shortcode {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Constructor will be called when service is initialized
    }
    
    /**
     * Initialize shortcode
     */
    public function init() {
        add_shortcode('ip_insight', [$this, 'render_shortcode']);
        add_shortcode('ip_lookup', [$this, 'render_lookup_shortcode']);
        add_shortcode('ip_stats', [$this, 'render_stats_shortcode']);
    }
    
    /**
     * Render main IP insight shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts([
            'ip' => '',
            'show' => 'all', // all, country, city, isp
            'format' => 'table', // table, list, json
            'cache' => 'true'
        ], $atts, 'ip_insight');
        
        // If no IP provided, use visitor's IP
        if (empty($atts['ip'])) {
            $atts['ip'] = ipinsight_get_client_ip();
        }
        
        // Validate IP
        if (!ipinsight_is_valid_ip($atts['ip'])) {
            return '<div class="ip-insight-error">Invalid IP address provided.</div>';
        }
        
        // Get IP data
        $repository = ipinsight()->get_service('repository');
        $ip_data = $repository->get_ip_data($atts['ip']);
        
        if (!$ip_data) {
            return '<div class="ip-insight-error">No data available for this IP address.</div>';
        }
        
        return $this->format_output($ip_data, $atts);
    }
    
    /**
     * Render IP lookup shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_lookup_shortcode($atts) {
        $atts = shortcode_atts([
            'button_text' => 'Lookup IP',
            'placeholder' => 'Enter IP address...',
            'show_visitor_ip' => 'true'
        ], $atts, 'ip_lookup');
        
        $visitor_ip = ipinsight_get_client_ip();
        
        ob_start();
        ?>
        <div class="ip-insight-lookup-form">
            <form class="ip-lookup-form" data-nonce="<?php echo wp_create_nonce('ip_insight_nonce'); ?>">
                <div class="form-group">
                    <input type="text" 
                           name="ip_address" 
                           placeholder="<?php echo esc_attr($atts['placeholder']); ?>"
                           class="ip-input" 
                           value="<?php echo ($atts['show_visitor_ip'] === 'true') ? esc_attr($visitor_ip) : ''; ?>">
                    <button type="submit" class="ip-lookup-btn"><?php echo esc_html($atts['button_text']); ?></button>
                </div>
            </form>
            <div class="ip-lookup-results"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render IP statistics shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_stats_shortcode($atts) {
        $atts = shortcode_atts([
            'period' => '30', // days
            'show' => 'summary' // summary, detailed, chart
        ], $atts, 'ip_stats');
        
        $repository = ipinsight()->get_service('repository');
        $stats = $repository->get_lookup_stats(intval($atts['period']));
        
        if (!$stats) {
            return '<div class="ip-insight-error">No statistics available.</div>';
        }
        
        return $this->format_stats($stats, $atts);
    }
    
    /**
     * Format IP data output
     * 
     * @param array $data IP data
     * @param array $atts Shortcode attributes
     * @return string
     */
    private function format_output($data, $atts) {
        switch ($atts['format']) {
            case 'json':
                return '<pre class="ip-insight-json">' . json_encode($data, JSON_PRETTY_PRINT) . '</pre>';
                
            case 'list':
                return $this->format_as_list($data, $atts['show']);
                
            case 'table':
            default:
                return $this->format_as_table($data, $atts['show']);
        }
    }
    
    /**
     * Format data as table
     * 
     * @param array $data IP data
     * @param string $show What to show
     * @return string
     */
    private function format_as_table($data, $show) {
        $fields = $this->get_display_fields($show);
        
        ob_start();
        ?>
        <table class="ip-insight-table">
            <tbody>
                <?php foreach ($fields as $key => $label): ?>
                    <?php if (isset($data[$key])): ?>
                        <tr>
                            <td class="label"><?php echo esc_html($label); ?></td>
                            <td class="value"><?php echo esc_html($data[$key]); ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Format data as list
     * 
     * @param array $data IP data
     * @param string $show What to show
     * @return string
     */
    private function format_as_list($data, $show) {
        $fields = $this->get_display_fields($show);
        
        ob_start();
        ?>
        <ul class="ip-insight-list">
            <?php foreach ($fields as $key => $label): ?>
                <?php if (isset($data[$key])): ?>
                    <li><strong><?php echo esc_html($label); ?>:</strong> <?php echo esc_html($data[$key]); ?></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Format statistics
     * 
     * @param array $stats Statistics data
     * @param array $atts Shortcode attributes
     * @return string
     */
    private function format_stats($stats, $atts) {
        ob_start();
        ?>
        <div class="ip-insight-stats">
            <h4>IP Lookup Statistics (Last <?php echo esc_html($atts['period']); ?> days)</h4>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-label">Total Lookups:</span>
                    <span class="stat-value"><?php echo number_format($stats['total_lookups'] ?? 0); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Unique IPs:</span>
                    <span class="stat-value"><?php echo number_format($stats['unique_ips'] ?? 0); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Cache Hits:</span>
                    <span class="stat-value"><?php echo number_format($stats['cache_hits'] ?? 0); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">API Calls:</span>
                    <span class="stat-value"><?php echo number_format($stats['api_calls'] ?? 0); ?></span>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get display fields based on show parameter
     * 
     * @param string $show What to show
     * @return array
     */
    private function get_display_fields($show) {
        $all_fields = [
            'ip' => 'IP Address',
            'country' => 'Country',
            'country_code' => 'Country Code',
            'region' => 'Region',
            'city' => 'City',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'timezone' => 'Timezone',
            'isp' => 'ISP',
            'organization' => 'Organization',
            'as_number' => 'AS Number',
            'is_proxy' => 'Proxy',
            'is_vpn' => 'VPN',
            'threat_level' => 'Threat Level'
        ];
        
        switch ($show) {
            case 'country':
                return array_intersect_key($all_fields, array_flip(['country', 'country_code']));
                
            case 'city':
                return array_intersect_key($all_fields, array_flip(['country', 'region', 'city']));
                
            case 'isp':
                return array_intersect_key($all_fields, array_flip(['isp', 'organization', 'as_number']));
                
            case 'all':
            default:
                return $all_fields;
        }
    }
}