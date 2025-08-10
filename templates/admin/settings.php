<?php
/**
 * Admin Settings Template
 * 
 * @package IPInsight
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
?>

<div class="wrap ipinsight-admin">
    <h1><?php _e('IP Insight Settings', 'ip-insight'); ?></h1>
    
    <!-- Settings Tabs -->
    <nav class="nav-tab-wrapper">
        <a href="?page=ipinsight-settings&tab=general" class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">
            <?php _e('General', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-settings&tab=providers" class="nav-tab <?php echo $current_tab === 'providers' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Providers', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-settings&tab=api" class="nav-tab <?php echo $current_tab === 'api' ? 'nav-tab-active' : ''; ?>">
            <?php _e('API', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-settings&tab=performance" class="nav-tab <?php echo $current_tab === 'performance' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Performance', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-settings&tab=security" class="nav-tab <?php echo $current_tab === 'security' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Security', 'ip-insight'); ?>
        </a>
    </nav>
    
    <form method="post" action="options.php">
        <?php
        switch ($current_tab) {
            case 'general':
                settings_fields('ipinsight_general_settings');
                do_settings_sections('ipinsight_general_settings');
                break;
            case 'providers':
                settings_fields('ipinsight_provider_settings');
                do_settings_sections('ipinsight_provider_settings');
                break;
            case 'api':
                settings_fields('ipinsight_api_settings');
                do_settings_sections('ipinsight_api_settings');
                break;
            case 'performance':
                settings_fields('ipinsight_performance_settings');
                do_settings_sections('ipinsight_performance_settings');
                break;
            case 'security':
                settings_fields('ipinsight_security_settings');
                do_settings_sections('ipinsight_security_settings');
                break;
        }
        ?>
        
        <!-- General Settings Tab -->
        <?php if ($current_tab === 'general') : ?>
        <div class="ipinsight-card">
            <h2><?php _e('General Settings', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_debug_mode"><?php _e('Debug Mode', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_debug_mode" name="ipinsight_debug_mode" value="1" <?php checked(get_option('ipinsight_debug_mode'), 1); ?>>
                            <?php _e('Enable debug logging', 'ip-insight'); ?>
                        </label>
                        <p class="description"><?php _e('When enabled, detailed logs will be written to the debug log file.', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_default_ttl"><?php _e('Default Cache TTL', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_default_ttl" name="ipinsight_default_ttl" value="<?php echo esc_attr(get_option('ipinsight_default_ttl', 86400)); ?>" min="300" max="2592000" class="regular-text">
                        <p class="description"><?php _e('Default cache time-to-live in seconds (300-2592000). Default: 86400 (24 hours)', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_cleanup_interval"><?php _e('Cleanup Interval', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <select id="ipinsight_cleanup_interval" name="ipinsight_cleanup_interval">
                            <option value="daily" <?php selected(get_option('ipinsight_cleanup_interval', 'daily'), 'daily'); ?>><?php _e('Daily', 'ip-insight'); ?></option>
                            <option value="weekly" <?php selected(get_option('ipinsight_cleanup_interval'), 'weekly'); ?>><?php _e('Weekly', 'ip-insight'); ?></option>
                            <option value="monthly" <?php selected(get_option('ipinsight_cleanup_interval'), 'monthly'); ?>><?php _e('Monthly', 'ip-insight'); ?></option>
                        </select>
                        <p class="description"><?php _e('How often to clean up old data and logs.', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_data_retention"><?php _e('Data Retention', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_data_retention" name="ipinsight_data_retention" value="<?php echo esc_attr(get_option('ipinsight_data_retention', 90)); ?>" min="7" max="365" class="regular-text">
                        <p class="description"><?php _e('Number of days to keep old data (7-365). Default: 90 days', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_log_retention"><?php _e('Log Retention', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_log_retention" name="ipinsight_log_retention" value="<?php echo esc_attr(get_option('ipinsight_log_retention', 30)); ?>" min="1" max="90" class="regular-text">
                        <p class="description"><?php _e('Number of days to keep log files (1-90). Default: 30 days', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Provider Settings Tab -->
        <?php if ($current_tab === 'providers') : ?>
        <div class="ipinsight-card">
            <h2><?php _e('IP-API.com Settings', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_ipapi_enabled"><?php _e('Enable IP-API', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_ipapi_enabled" name="ipinsight_ipapi_enabled" value="1" <?php checked(get_option('ipinsight_ipapi_enabled'), 1); ?>>
                            <?php _e('Use IP-API.com for IP lookups', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_ipapi_key"><?php _e('API Key', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="password" id="ipinsight_ipapi_key" name="ipinsight_ipapi_key" value="<?php echo esc_attr(get_option('ipinsight_ipapi_key')); ?>" class="regular-text">
                        <p class="description"><?php _e('Optional: Pro API key for higher limits and additional features.', 'ip-insight'); ?></p>
                        <button type="button" class="button test-provider" data-provider="ipapi"><?php _e('Test Connection', 'ip-insight'); ?></button>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_ipapi_priority"><?php _e('Priority', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_ipapi_priority" name="ipinsight_ipapi_priority" value="<?php echo esc_attr(get_option('ipinsight_ipapi_priority', 1)); ?>" min="1" max="10" class="small-text">
                        <p class="description"><?php _e('Provider priority (1 = highest priority)', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('MaxMind Settings', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_maxmind_enabled"><?php _e('Enable MaxMind', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_maxmind_enabled" name="ipinsight_maxmind_enabled" value="1" <?php checked(get_option('ipinsight_maxmind_enabled'), 1); ?>>
                            <?php _e('Use MaxMind GeoLite2 databases', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_maxmind_license"><?php _e('License Key', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="password" id="ipinsight_maxmind_license" name="ipinsight_maxmind_license" value="<?php echo esc_attr(get_option('ipinsight_maxmind_license')); ?>" class="regular-text">
                        <p class="description"><?php _e('MaxMind license key for downloading GeoLite2 databases.', 'ip-insight'); ?></p>
                        <button type="button" class="button test-provider" data-provider="maxmind"><?php _e('Test Connection', 'ip-insight'); ?></button>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_maxmind_priority"><?php _e('Priority', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_maxmind_priority" name="ipinsight_maxmind_priority" value="<?php echo esc_attr(get_option('ipinsight_maxmind_priority', 2)); ?>" min="1" max="10" class="small-text">
                        <p class="description"><?php _e('Provider priority (1 = highest priority)', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_maxmind_auto_update"><?php _e('Auto Update', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_maxmind_auto_update" name="ipinsight_maxmind_auto_update" value="1" <?php checked(get_option('ipinsight_maxmind_auto_update'), 1); ?>>
                            <?php _e('Automatically download database updates', 'ip-insight'); ?>
                        </label>
                        <p class="description"><?php _e('When enabled, databases will be updated weekly.', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('Provider Quotas & Rate Limits', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_ipapi_daily_limit"><?php _e('IP-API Daily Limit', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_ipapi_daily_limit" name="ipinsight_ipapi_daily_limit" value="<?php echo esc_attr(get_option('ipinsight_ipapi_daily_limit', 1000)); ?>" min="100" max="1000000" class="regular-text">
                        <p class="description"><?php _e('Daily request limit for IP-API. Free: 1000, Pro: varies', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_ipapi_rate_limit"><?php _e('IP-API Rate Limit', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_ipapi_rate_limit" name="ipinsight_ipapi_rate_limit" value="<?php echo esc_attr(get_option('ipinsight_ipapi_rate_limit', 45)); ?>" min="1" max="1000" class="regular-text">
                        <p class="description"><?php _e('Requests per minute. Free: 45, Pro: varies', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
            
            <div class="quota-actions">
                <button type="button" class="button reset-quota" data-provider="ipapi">
                    <?php _e('Reset IP-API Quota', 'ip-insight'); ?>
                </button>
                <button type="button" class="button reset-quota" data-provider="maxmind">
                    <?php _e('Reset MaxMind Quota', 'ip-insight'); ?>
                </button>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- API Settings Tab -->
        <?php if ($current_tab === 'api') : ?>
        <div class="ipinsight-card">
            <h2><?php _e('REST API Settings', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_api_enabled"><?php _e('Enable REST API', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_api_enabled" name="ipinsight_api_enabled" value="1" <?php checked(get_option('ipinsight_api_enabled', 1), 1); ?>>
                            <?php _e('Allow external access to the REST API', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_api_key"><?php _e('API Key', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="ipinsight_api_key" name="ipinsight_api_key" value="<?php echo esc_attr(get_option('ipinsight_api_key')); ?>" class="regular-text" readonly>
                        <button type="button" class="button" id="generate-api-key"><?php _e('Generate New Key', 'ip-insight'); ?></button>
                        <p class="description"><?php _e('API key required for external access to the REST API.', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_api_rate_limit"><?php _e('API Rate Limit', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_api_rate_limit" name="ipinsight_api_rate_limit" value="<?php echo esc_attr(get_option('ipinsight_api_rate_limit', 100)); ?>" min="10" max="10000" class="regular-text">
                        <p class="description"><?php _e('Maximum requests per hour per IP address.', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_cors_enabled"><?php _e('Enable CORS', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_cors_enabled" name="ipinsight_cors_enabled" value="1" <?php checked(get_option('ipinsight_cors_enabled'), 1); ?>>
                            <?php _e('Allow cross-origin requests', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_cors_origins"><?php _e('Allowed Origins', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <textarea id="ipinsight_cors_origins" name="ipinsight_cors_origins" rows="3" class="large-text"><?php echo esc_textarea(get_option('ipinsight_cors_origins')); ?></textarea>
                        <p class="description"><?php _e('One origin per line. Use * for all origins (not recommended for production).', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('API Endpoints', 'ip-insight'); ?></h2>
            <p><?php _e('The following REST API endpoints are available:', 'ip-insight'); ?></p>
            
            <div class="api-endpoints">
                <div class="endpoint">
                    <code>GET /wp-json/ipinsight/v1/lookup/{ip}</code>
                    <p><?php _e('Lookup a single IP address', 'ip-insight'); ?></p>
                </div>
                
                <div class="endpoint">
                    <code>POST /wp-json/ipinsight/v1/lookup/bulk</code>
                    <p><?php _e('Lookup multiple IP addresses', 'ip-insight'); ?></p>
                </div>
                
                <div class="endpoint">
                    <code>GET /wp-json/ipinsight/v1/stats</code>
                    <p><?php _e('Get database statistics', 'ip-insight'); ?></p>
                </div>
                
                <div class="endpoint">
                    <code>GET /wp-json/ipinsight/v1/providers</code>
                    <p><?php _e('Get provider status', 'ip-insight'); ?></p>
                </div>
                
                <div class="endpoint">
                    <code>GET /wp-json/ipinsight/v1/health</code>
                    <p><?php _e('Health check endpoint', 'ip-insight'); ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Performance Settings Tab -->
        <?php if ($current_tab === 'performance') : ?>
        <div class="ipinsight-card">
            <h2><?php _e('Cache Settings', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_cache_enabled"><?php _e('Enable Caching', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_cache_enabled" name="ipinsight_cache_enabled" value="1" <?php checked(get_option('ipinsight_cache_enabled', 1), 1); ?>>
                            <?php _e('Cache IP lookup results', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_cache_ttl"><?php _e('Cache TTL', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_cache_ttl" name="ipinsight_cache_ttl" value="<?php echo esc_attr(get_option('ipinsight_cache_ttl', 3600)); ?>" min="300" max="86400" class="regular-text">
                        <p class="description"><?php _e('Cache time-to-live in seconds (300-86400).', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_cache_size"><?php _e('Max Cache Size', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_cache_size" name="ipinsight_cache_size" value="<?php echo esc_attr(get_option('ipinsight_cache_size', 10000)); ?>" min="1000" max="100000" class="regular-text">
                        <p class="description"><?php _e('Maximum number of cached entries.', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('Database Settings', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_batch_size"><?php _e('Batch Size', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_batch_size" name="ipinsight_batch_size" value="<?php echo esc_attr(get_option('ipinsight_batch_size', 100)); ?>" min="10" max="1000" class="regular-text">
                        <p class="description"><?php _e('Number of records to process in each batch operation.', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_vacuum_interval"><?php _e('Database Vacuum', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <select id="ipinsight_vacuum_interval" name="ipinsight_vacuum_interval">
                            <option value="daily" <?php selected(get_option('ipinsight_vacuum_interval', 'weekly'), 'daily'); ?>><?php _e('Daily', 'ip-insight'); ?></option>
                            <option value="weekly" <?php selected(get_option('ipinsight_vacuum_interval', 'weekly'), 'weekly'); ?>><?php _e('Weekly', 'ip-insight'); ?></option>
                            <option value="monthly" <?php selected(get_option('ipinsight_vacuum_interval', 'weekly'), 'monthly'); ?>><?php _e('Monthly', 'ip-insight'); ?></option>
                        </select>
                        <p class="description"><?php _e('How often to optimize the database.', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('Background Jobs', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_background_processing"><?php _e('Background Processing', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_background_processing" name="ipinsight_background_processing" value="1" <?php checked(get_option('ipinsight_background_processing', 1), 1); ?>>
                            <?php _e('Enable background job processing', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_job_timeout"><?php _e('Job Timeout', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_job_timeout" name="ipinsight_job_timeout" value="<?php echo esc_attr(get_option('ipinsight_job_timeout', 300)); ?>" min="60" max="3600" class="regular-text">
                        <p class="description"><?php _e('Maximum time in seconds for a job to run.', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_max_concurrent_jobs"><?php _e('Max Concurrent Jobs', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="ipinsight_max_concurrent_jobs" name="ipinsight_max_concurrent_jobs" value="<?php echo esc_attr(get_option('ipinsight_max_concurrent_jobs', 3)); ?>" min="1" max="10" class="small-text">
                        <p class="description"><?php _e('Maximum number of jobs that can run simultaneously.', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Security Settings Tab -->
        <?php if ($current_tab === 'security') : ?>
        <div class="ipinsight-card">
            <h2><?php _e('Access Control', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_restrict_admin"><?php _e('Restrict Admin Access', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_restrict_admin" name="ipinsight_restrict_admin" value="1" <?php checked(get_option('ipinsight_restrict_admin'), 1); ?>>
                            <?php _e('Only allow administrators to access plugin settings', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_allowed_roles"><?php _e('Allowed Roles', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <?php
                        $roles = wp_roles()->get_names();
                        $allowed_roles = get_option('ipinsight_allowed_roles', ['administrator']);
                        foreach ($roles as $role_key => $role_name) :
                        ?>
                        <label>
                            <input type="checkbox" name="ipinsight_allowed_roles[]" value="<?php echo esc_attr($role_key); ?>" <?php checked(in_array($role_key, $allowed_roles)); ?>>
                            <?php echo esc_html($role_name); ?>
                        </label><br>
                        <?php endforeach; ?>
                        <p class="description"><?php _e('User roles that can access the plugin.', 'ip-insight'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('Data Privacy', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_anonymize_ips"><?php _e('Anonymize IPs', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_anonymize_ips" name="ipinsight_anonymize_ips" value="1" <?php checked(get_option('ipinsight_anonymize_ips'), 1); ?>>
                            <?php _e('Anonymize IP addresses in logs', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_gdpr_compliance"><?php _e('GDPR Compliance', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_gdpr_compliance" name="ipinsight_gdpr_compliance" value="1" <?php checked(get_option('ipinsight_gdpr_compliance'), 1); ?>>
                            <?php _e('Enable GDPR compliance features', 'ip-insight'); ?>
                        </label>
                        <p class="description"><?php _e('Automatically delete personal data after retention period.', 'ip-insight'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_data_export"><?php _e('Data Export', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_data_export" name="ipinsight_data_export" value="1" <?php checked(get_option('ipinsight_data_export'), 1); ?>>
                            <?php _e('Allow users to export their data', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('Security Logging', 'ip-insight'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ipinsight_log_api_requests"><?php _e('Log API Requests', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_log_api_requests" name="ipinsight_log_api_requests" value="1" <?php checked(get_option('ipinsight_log_api_requests'), 1); ?>>
                            <?php _e('Log all API requests for security auditing', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ipinsight_log_failed_requests"><?php _e('Log Failed Requests', 'ip-insight'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="ipinsight_log_failed_requests" name="ipinsight_log_failed_requests" value="1" <?php checked(get_option('ipinsight_log_failed_requests', 1), 1); ?>>
                            <?php _e('Log failed authentication attempts', 'ip-insight'); ?>
                        </label>
                    </td>
                </tr>
            </table>
        </div>
        <?php endif; ?>
        
        <?php submit_button(); ?>
    </form>
</div>

<style>
.api-endpoints {
    margin-top: 15px;
}

.endpoint {
    margin-bottom: 15px;
    padding: 12px;
    background: #f9f9f9;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

.endpoint code {
    display: block;
    font-weight: 600;
    color: #0073aa;
    margin-bottom: 5px;
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
}

.endpoint p {
    margin: 0;
    color: #646970;
    font-size: 14px;
}

.quota-actions {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #ddd;
}

.quota-actions .button {
    margin-right: 10px;
}

.form-table th {
    width: 200px;
}

.form-table td {
    padding-bottom: 20px;
}

.form-table .description {
    margin-top: 5px;
    color: #646970;
    font-size: 13px;
    line-height: 1.4;
}

.form-table label {
    display: inline-block;
    margin-bottom: 5px;
}

.form-table input[type="checkbox"] {
    margin-right: 8px;
}

@media (max-width: 768px) {
    .form-table th,
    .form-table td {
        display: block;
        width: 100%;
        padding: 10px 0;
    }
    
    .form-table th {
        border-bottom: none;
        padding-bottom: 5px;
    }
    
    .quota-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .quota-actions .button {
        margin-right: 0;
        width: 100%;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Generate API key
    $('#generate-api-key').on('click', function() {
        if (confirm('<?php _e('Are you sure you want to generate a new API key? This will invalidate the current key.', 'ip-insight'); ?>')) {
            const newKey = generateApiKey();
            $('#ipinsight_api_key').val(newKey);
        }
    });
    
    // Test provider connections
    $('.test-provider').on('click', function() {
        const provider = $(this).data('provider');
        const $button = $(this);
        const originalText = $button.text();
        
        $button.prop('disabled', true).text('<?php _e('Testing...', 'ip-insight'); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_test_provider',
                provider: provider,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    showNotice('<?php _e('Provider test successful', 'ip-insight'); ?>', 'success');
                } else {
                    showNotice('<?php _e('Provider test failed:', 'ip-insight'); ?> ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotice('<?php _e('Provider test failed', 'ip-insight'); ?>', 'error');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Reset provider quotas
    $('.reset-quota').on('click', function() {
        const provider = $(this).data('provider');
        const $button = $(this);
        
        if (confirm('<?php _e('Are you sure you want to reset the quota for this provider?', 'ip-insight'); ?>')) {
            const originalText = $button.text();
            $button.prop('disabled', true).text('<?php _e('Resetting...', 'ip-insight'); ?>');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ipinsight_reset_quota',
                    provider: provider,
                    nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        showNotice('<?php _e('Quota reset successfully', 'ip-insight'); ?>', 'success');
                    } else {
                        showNotice('<?php _e('Failed to reset quota:', 'ip-insight'); ?> ' + response.data.message, 'error');
                    }
                },
                error: function() {
                    showNotice('<?php _e('Failed to reset quota', 'ip-insight'); ?>', 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        }
    });
    
    function generateApiKey() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let result = '';
        for (let i = 0; i < 32; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }
    
    function showNotice(message, type) {
        const $notice = $(`<div class="notice notice-${type} is-dismissible"><p>${message}</p></div>`);
        $('.wrap h1').after($notice);
        
        setTimeout(function() {
            $notice.fadeOut();
        }, 5000);
    }
});
</script>