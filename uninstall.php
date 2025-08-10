<?php
/**
 * Plugin Uninstall Handler
 * 
 * This file is executed when the plugin is uninstalled via WordPress admin.
 * It ensures complete cleanup of all plugin data.
 * 
 * @package IPInsight
 */

// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants if not already defined
if (!defined('IPINSIGHT_PLUGIN_DIR')) {
    define('IPINSIGHT_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

// Load helper functions
require_once IPINSIGHT_PLUGIN_DIR . 'includes/helpers.php';

// Load installer class
require_once IPINSIGHT_PLUGIN_DIR . 'includes/class-installer.php';

// Execute uninstall
try {
    $installer = new IPInsight\Installer();
    $installer->uninstall();
    
    // Log successful uninstall
    error_log('IP Insight plugin uninstalled successfully');
    
} catch (Exception $e) {
    // Log any errors during uninstall
    error_log('IP Insight uninstall error: ' . $e->getMessage());
}