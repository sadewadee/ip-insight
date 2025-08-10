<?php
/**
 * Main Plugin Class
 *
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Plugin {

    /**
     * Plugin instance
     */
    private static $instance = null;

    /**
     * Services container
     */
    private $services = [];

    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize plugin
     */
    public function init() {
        $this->load_dependencies();
        $this->init_services();
        $this->init_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-logger.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-validator.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-geoip.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-repository.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-router.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-admin.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-scheduler.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-ingest.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-enrich.php';

        // Load API classes
        require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-api.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'api/class-api-public.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'api/class-api-admin.php';

        // Load provider classes
        require_once IPINSIGHT_PLUGIN_DIR . 'providers/class-base-provider.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'providers/class-ipapi-provider.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'providers/class-localcsv-provider.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'providers/class-maxmind-provider.php';

        // Load public classes
        require_once IPINSIGHT_PLUGIN_DIR . 'public/class-shortcode.php';
        require_once IPINSIGHT_PLUGIN_DIR . 'public/class-block.php';
    }

    /**
     * Initialize services
     */
    private function init_services() {
        // Initialize core services with error handling
        try {
            $this->services['logger'] = new Logger();
        } catch (\Exception $e) {
            error_log('IP Insight: Failed to initialize logger: ' . $e->getMessage());
            $this->services['logger'] = null;
        }

        try {
            $this->services['validator'] = new Validator();
        } catch (\Exception $e) {
            ipinsight_log('Failed to initialize validator: ' . $e->getMessage(), 'error');
            $this->services['validator'] = null;
        }

        try {
            $this->services['geoip'] = new GeoIP();
        } catch (\Exception $e) {
            ipinsight_log('Failed to initialize GeoIP: ' . $e->getMessage(), 'error');
            $this->services['geoip'] = null;
        }

        // Initialize repository with error handling
        try {
            $this->services['repository'] = new Repository();
        } catch (\Exception $e) {
            // Log error but don't fail plugin initialization
            if (function_exists('ipinsight_log')) {
                ipinsight_log('Failed to initialize repository: ' . $e->getMessage(), 'error');
            } else {
                error_log('IP Insight: Failed to initialize repository: ' . $e->getMessage());
            }
            $this->services['repository'] = null;
        }

        // Initialize other services with error handling
        try {
            $this->services['router'] = new Router();
            $this->services['admin'] = new Admin();
            $this->services['scheduler'] = new Scheduler();
            $this->services['ingest'] = new Ingest();
            $this->services['enrich'] = new Enrich();
        } catch (\Exception $e) {
            ipinsight_log('Failed to initialize core services: ' . $e->getMessage(), 'error');
        }

        // API services
        try {
            $this->services['api'] = new API();
            $this->services['api_public'] = new API\PublicAPI();
            $this->services['api_admin'] = new API\AdminAPI();
        } catch (\Exception $e) {
            ipinsight_log('Failed to initialize API services: ' . $e->getMessage(), 'error');
        }

        // Public services
        try {
            $this->services['shortcode'] = new PublicUI\Shortcode();
            $this->services['block'] = new PublicUI\Block();
        } catch (\Exception $e) {
            ipinsight_log('Failed to initialize public services: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('init', [$this, 'init_components']);
        add_action('rest_api_init', [$this, 'init_api']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_public_assets']);
    }

    /**
     * Initialize components
     */
    public function init_components() {
        // Initialize router for custom endpoints
        $router = $this->get_service('router');
        if ($router) {
            $router->init();
        }

        // Initialize admin interface
        if (is_admin()) {
            $admin = $this->get_service('admin');
            if ($admin) {
                $admin->init();
            }
        }

        // Initialize scheduler
        $scheduler = $this->get_service('scheduler');
        if ($scheduler) {
            $scheduler->init();
        }

        // Initialize public components
        $shortcode = $this->get_service('shortcode');
        if ($shortcode) {
            $shortcode->init();
        }

        $block = $this->get_service('block');
        if ($block) {
            $block->init();
        }
    }

    /**
     * Initialize REST API
     */
    public function init_api() {
        $api_public = $this->get_service('api_public');
        if ($api_public) {
            $api_public->register_routes();
        }

        $api_admin = $this->get_service('api_admin');
        if ($api_admin) {
            $api_admin->register_routes();
        }
    }

    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        wp_enqueue_style(
            'ip-insight-public',
            IPINSIGHT_PLUGIN_URL . 'public/assets/css/public.css',
            [],
            IPINSIGHT_VERSION
        );

        wp_enqueue_script(
            'ip-insight-public',
            IPINSIGHT_PLUGIN_URL . 'public/assets/js/public.js',
            ['jquery'],
            IPINSIGHT_VERSION,
            true
        );

        wp_localize_script('ip-insight-public', 'ipInsightAjax', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => rest_url('ipinsight/v1/'),
            'nonce' => wp_create_nonce('ip_insight_nonce')
        ]);
    }



    /**
     * Get service from container
     */
    public function get_service($name) {
        return isset($this->services[$name]) ? $this->services[$name] : null;
    }

    /**
     * Register service
     */
    public function register_service($name, $service) {
        $this->services[$name] = $service;
    }
}