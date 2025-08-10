<?php
/**
 * Plugin Name: IP Insight - Intelligent IP Geolocation and Analytics
 * Plugin URI: https://github.com/sadewadee/ip-insight
 * Description: Powerful IP geolocation and analytics with efficient caching and enrichment from multiple data sources.
 * Version: 1.0.15
 * Author: Morden Team
 * Author URI: https://github.com/sadewadee/
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ip-insight
 * Domain Path: /languages
 * Requires at least: 5.9
 * Tested up to: 6.4
 * Requires PHP: 8.0
 * Network: false
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('IPINSIGHT_VERSION', '1.0.15');
define('IPINSIGHT_PLUGIN_FILE', __FILE__);
define('IPINSIGHT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('IPINSIGHT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('IPINSIGHT_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Load environment configuration if exists
if (file_exists(IPINSIGHT_PLUGIN_DIR . '.env.php')) {
    require_once IPINSIGHT_PLUGIN_DIR . '.env.php';
}

// Set default constants if not defined
if (!defined('IPINSIGHT_DB_TYPE')) {
    define('IPINSIGHT_DB_TYPE', 'sqlite');
}
if (!defined('IPINSIGHT_DB_PATH')) {
    define('IPINSIGHT_DB_PATH', WP_CONTENT_DIR . '/database/ip-insight.db');
}
if (!defined('IPINSIGHT_PUBLIC_RATE_LIMIT')) {
    define('IPINSIGHT_PUBLIC_RATE_LIMIT', 60);
}
if (!defined('IPINSIGHT_CACHE_TTL')) {
    define('IPINSIGHT_CACHE_TTL', 2592000); // 30 days
}
if (!defined('IPINSIGHT_DEBUG')) {
    define('IPINSIGHT_DEBUG', false);
}

// Autoloader function for plugin classes
function ipinsight_autoloader($class) {
    if (strpos($class, 'IPInsight\\') !== 0) {
        return;
    }

    $class = str_replace('IPInsight\\', '', $class);
    $class = str_replace('_', '-', strtolower($class));
    $file = IPINSIGHT_PLUGIN_DIR . 'includes/class-' . $class . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
}

// Register autoloader
spl_autoload_register('ipinsight_autoloader');

// Load helper functions
require_once IPINSIGHT_PLUGIN_DIR . 'includes/helpers.php';

// Initialize the plugin
function ipinsight_init() {
    // Load text domain
    load_plugin_textdomain('ip-insight', false, dirname(IPINSIGHT_PLUGIN_BASENAME) . '/languages');

    // Initialize main plugin class and store singleton
    $plugin = IPInsight\Plugin::get_instance();
    $plugin->init();
}
add_action('plugins_loaded', 'ipinsight_init');

// Plugin lifecycle hooks
function ipinsight_activate_plugin() {
    require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-installer.php';
    $installer = new IPInsight\Installer();
    $installer->activate();
}

function ipinsight_deactivate_plugin() {
    require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-installer.php';
    $installer = new IPInsight\Installer();
    $installer->deactivate();
}

function ipinsight_uninstall_plugin() {
    require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-installer.php';
    $installer = new IPInsight\Installer();
    $installer->uninstall();
}

// Register hooks with named functions
register_activation_hook(__FILE__, 'ipinsight_activate_plugin');
register_deactivation_hook(__FILE__, 'ipinsight_deactivate_plugin');
register_uninstall_hook(__FILE__, 'ipinsight_uninstall_plugin');