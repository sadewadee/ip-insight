<?php
/**
 * Block Class for Gutenberg Editor
 * 
 * @package IPInsight
 */

namespace IPInsight\PublicUI;

if (!defined('ABSPATH')) {
    exit;
}

class Block {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Constructor will be called when service is initialized
    }
    
    /**
     * Initialize block
     */
    public function init() {
        add_action('init', [$this, 'register_blocks']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_block_editor_assets']);
    }
    
    /**
     * Register Gutenberg blocks
     */
    public function register_blocks() {
        // Register IP Lookup Block
        register_block_type('ipinsight/ip-lookup', [
            'editor_script' => 'ip-insight-blocks',
            'render_callback' => [$this, 'render_ip_lookup_block'],
            'attributes' => [
                'ip' => [
                    'type' => 'string',
                    'default' => ''
                ],
                'showFields' => [
                    'type' => 'string',
                    'default' => 'all'
                ],
                'format' => [
                    'type' => 'string',
                    'default' => 'table'
                ],
                'autoDetect' => [
                    'type' => 'boolean',
                    'default' => true
                ]
            ]
        ]);
        
        // Register IP Statistics Block
        register_block_type('ipinsight/ip-stats', [
            'editor_script' => 'ip-insight-blocks',
            'render_callback' => [$this, 'render_ip_stats_block'],
            'attributes' => [
                'period' => [
                    'type' => 'number',
                    'default' => 30
                ],
                'showType' => [
                    'type' => 'string',
                    'default' => 'summary'
                ]
            ]
        ]);
        
        // Register IP Form Block
        register_block_type('ipinsight/ip-form', [
            'editor_script' => 'ip-insight-blocks',
            'render_callback' => [$this, 'render_ip_form_block'],
            'attributes' => [
                'buttonText' => [
                    'type' => 'string',
                    'default' => 'Lookup IP'
                ],
                'placeholder' => [
                    'type' => 'string',
                    'default' => 'Enter IP address...'
                ],
                'showVisitorIP' => [
                    'type' => 'boolean',
                    'default' => true
                ]
            ]
        ]);
    }
    
    /**
     * Enqueue block editor assets
     */
    public function enqueue_block_editor_assets() {
        wp_enqueue_script(
            'ip-insight-blocks',
            IPINSIGHT_PLUGIN_URL . 'public/assets/js/blocks.js',
            ['wp-blocks', 'wp-element', 'wp-editor', 'wp-components'],
            IPINSIGHT_VERSION,
            true
        );
        
        wp_localize_script('ip-insight-blocks', 'ipInsightBlocks', [
            'restUrl' => rest_url('ipinsight/v1/'),
            'nonce' => wp_create_nonce('wp_rest')
        ]);
    }
    
    /**
     * Render IP Lookup Block
     * 
     * @param array $attributes Block attributes
     * @return string
     */
    public function render_ip_lookup_block($attributes) {
        $shortcode = ipinsight()->get_service('shortcode');
        
        $atts = [
            'ip' => $attributes['ip'] ?? '',
            'show' => $attributes['showFields'] ?? 'all',
            'format' => $attributes['format'] ?? 'table'
        ];
        
        // If auto-detect is enabled and no IP provided, use visitor's IP
        if (($attributes['autoDetect'] ?? true) && empty($atts['ip'])) {
            $atts['ip'] = ipinsight_get_client_ip();
        }
        
        return '<div class="wp-block-ipinsight-ip-lookup">' . 
               $shortcode->render_shortcode($atts) . 
               '</div>';
    }
    
    /**
     * Render IP Statistics Block
     * 
     * @param array $attributes Block attributes
     * @return string
     */
    public function render_ip_stats_block($attributes) {
        $shortcode = ipinsight()->get_service('shortcode');
        
        $atts = [
            'period' => $attributes['period'] ?? 30,
            'show' => $attributes['showType'] ?? 'summary'
        ];
        
        return '<div class="wp-block-ipinsight-ip-stats">' . 
               $shortcode->render_stats_shortcode($atts) . 
               '</div>';
    }
    
    /**
     * Render IP Form Block
     * 
     * @param array $attributes Block attributes
     * @return string
     */
    public function render_ip_form_block($attributes) {
        $shortcode = ipinsight()->get_service('shortcode');
        
        $atts = [
            'button_text' => $attributes['buttonText'] ?? 'Lookup IP',
            'placeholder' => $attributes['placeholder'] ?? 'Enter IP address...',
            'show_visitor_ip' => ($attributes['showVisitorIP'] ?? true) ? 'true' : 'false'
        ];
        
        return '<div class="wp-block-ipinsight-ip-form">' . 
               $shortcode->render_lookup_shortcode($atts) . 
               '</div>';
    }
}