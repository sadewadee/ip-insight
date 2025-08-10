<?php
/**
 * Test script untuk menghapus semua rate limit transients
 * Jalankan ini melalui WordPress admin atau WP-CLI
 */

// Pastikan script ini hanya bisa dijalankan dari WordPress
if (!defined('ABSPATH')) {
    echo "This script must be run from WordPress.\n";
    echo "Example: wp eval-file clear-rate-limits.php\n";
    exit(1);
}

echo "=== Clearing IP Insight Rate Limits ===\n\n";

global $wpdb;

// Get all rate limit transients
$transients = $wpdb->get_results("
    SELECT option_name
    FROM {$wpdb->options}
    WHERE option_name LIKE '_transient_ipinsight_rate_%'
       OR option_name LIKE '_transient_timeout_ipinsight_rate_%'
");

if ($transients) {
    echo "Found " . count($transients) . " rate limit transients to clear:\n";

    $cleared = 0;
    foreach ($transients as $transient) {
        if ($wpdb->delete($wpdb->options, ['option_name' => $transient->option_name])) {
            $cleared++;
            echo "  ✓ Cleared: " . $transient->option_name . "\n";
        } else {
            echo "  ✗ Failed: " . $transient->option_name . "\n";
        }
    }

    echo "\nCleared $cleared out of " . count($transients) . " transients.\n";
} else {
    echo "No rate limit transients found.\n";
}

// Also clear any WordPress object cache
if (function_exists('wp_cache_flush')) {
    wp_cache_flush();
    echo "WordPress object cache flushed.\n";
}

echo "\n=== Rate Limits Cleared ===\n";
echo "Admin should now have unlimited access to API endpoints.\n";
