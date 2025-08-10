<?php
/**
 * Admin Tools Template
 * 
 * @package IPInsight
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'database';
?>

<div class="wrap ipinsight-admin">
    <h1><?php _e('IP Insight Tools', 'ip-insight'); ?></h1>
    
    <!-- Tools Tabs -->
    <nav class="nav-tab-wrapper">
        <a href="?page=ipinsight-tools&tab=database" class="nav-tab <?php echo $current_tab === 'database' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Database', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-tools&tab=cache" class="nav-tab <?php echo $current_tab === 'cache' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Cache', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-tools&tab=export" class="nav-tab <?php echo $current_tab === 'export' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Export/Import', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-tools&tab=maintenance" class="nav-tab <?php echo $current_tab === 'maintenance' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Maintenance', 'ip-insight'); ?>
        </a>
        <a href="?page=ipinsight-tools&tab=diagnostics" class="nav-tab <?php echo $current_tab === 'diagnostics' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Diagnostics', 'ip-insight'); ?>
        </a>
    </nav>
    
    <!-- Database Tools Tab -->
    <?php if ($current_tab === 'database') : ?>
    <div class="ipinsight-card">
        <h2><?php _e('Database Management', 'ip-insight'); ?></h2>
        
        <div class="tool-section">
            <h3><?php _e('Database Statistics', 'ip-insight'); ?></h3>
            <div id="database-stats" class="stats-grid">
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Total Records:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="total-records">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('IPv4 Records:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="ipv4-records">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('IPv6 Records:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="ipv6-records">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Database Size:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="database-size">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Last Updated:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="last-updated">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Enriched Records:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="enriched-records">-</span>
                </div>
            </div>
            <button type="button" class="button" id="refresh-stats"><?php _e('Refresh Statistics', 'ip-insight'); ?></button>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Database Operations', 'ip-insight'); ?></h3>
            <div class="tool-actions">
                <button type="button" class="button" id="optimize-database">
                    <?php _e('Optimize Database', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="repair-database">
                    <?php _e('Repair Database', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="vacuum-database">
                    <?php _e('Vacuum Database', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="analyze-database">
                    <?php _e('Analyze Tables', 'ip-insight'); ?>
                </button>
            </div>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Data Cleanup', 'ip-insight'); ?></h3>
            <div class="cleanup-options">
                <label>
                    <input type="checkbox" id="cleanup-old-data" checked>
                    <?php _e('Remove data older than retention period', 'ip-insight'); ?>
                </label>
                <label>
                    <input type="checkbox" id="cleanup-duplicates">
                    <?php _e('Remove duplicate entries', 'ip-insight'); ?>
                </label>
                <label>
                    <input type="checkbox" id="cleanup-invalid">
                    <?php _e('Remove invalid IP addresses', 'ip-insight'); ?>
                </label>
                <label>
                    <input type="checkbox" id="cleanup-orphaned">
                    <?php _e('Remove orphaned records', 'ip-insight'); ?>
                </label>
            </div>
            <button type="button" class="button button-secondary" id="cleanup-database">
                <?php _e('Run Cleanup', 'ip-insight'); ?>
            </button>
        </div>
        
        <div class="tool-section danger-zone">
            <h3><?php _e('Danger Zone', 'ip-insight'); ?></h3>
            <p class="description"><?php _e('These actions cannot be undone. Please backup your data first.', 'ip-insight'); ?></p>
            <div class="tool-actions">
                <button type="button" class="button button-delete" id="truncate-database">
                    <?php _e('Clear All Data', 'ip-insight'); ?>
                </button>
                <button type="button" class="button button-delete" id="reset-database">
                    <?php _e('Reset Database', 'ip-insight'); ?>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Cache Tools Tab -->
    <?php if ($current_tab === 'cache') : ?>
    <div class="ipinsight-card">
        <h2><?php _e('Cache Management', 'ip-insight'); ?></h2>
        
        <div class="tool-section">
            <h3><?php _e('Cache Statistics', 'ip-insight'); ?></h3>
            <div id="cache-stats" class="stats-grid">
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Cache Hits:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="cache-hits">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Cache Misses:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="cache-misses">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Hit Ratio:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="hit-ratio">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Cache Size:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="cache-size">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Cached Entries:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="cached-entries">-</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label"><?php _e('Memory Usage:', 'ip-insight'); ?></span>
                    <span class="stat-value" id="memory-usage">-</span>
                </div>
            </div>
            <button type="button" class="button" id="refresh-cache-stats"><?php _e('Refresh Statistics', 'ip-insight'); ?></button>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Cache Operations', 'ip-insight'); ?></h3>
            <div class="tool-actions">
                <button type="button" class="button" id="flush-cache">
                    <?php _e('Flush All Cache', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="flush-expired">
                    <?php _e('Flush Expired Cache', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="warm-cache">
                    <?php _e('Warm Cache', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="preload-cache">
                    <?php _e('Preload Popular IPs', 'ip-insight'); ?>
                </button>
            </div>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Cache Configuration Test', 'ip-insight'); ?></h3>
            <p class="description"><?php _e('Test your cache configuration and performance.', 'ip-insight'); ?></p>
            <button type="button" class="button" id="test-cache">
                <?php _e('Run Cache Test', 'ip-insight'); ?>
            </button>
            <div id="cache-test-results" class="test-results" style="display: none;"></div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Export/Import Tools Tab -->
    <?php if ($current_tab === 'export') : ?>
    <div class="ipinsight-card">
        <h2><?php _e('Data Export', 'ip-insight'); ?></h2>
        
        <div class="tool-section">
            <h3><?php _e('Export Options', 'ip-insight'); ?></h3>
            <form id="export-form">
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Export Format', 'ip-insight'); ?></th>
                        <td>
                            <select id="export-format" name="format">
                                <option value="csv"><?php _e('CSV', 'ip-insight'); ?></option>
                                <option value="json"><?php _e('JSON', 'ip-insight'); ?></option>
                                <option value="xml"><?php _e('XML', 'ip-insight'); ?></option>
                                <option value="sql"><?php _e('SQL', 'ip-insight'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Data Range', 'ip-insight'); ?></th>
                        <td>
                            <label>
                                <input type="radio" name="range" value="all" checked>
                                <?php _e('All data', 'ip-insight'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="range" value="recent">
                                <?php _e('Recent data (last 30 days)', 'ip-insight'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="range" value="custom">
                                <?php _e('Custom date range', 'ip-insight'); ?>
                            </label>
                            <div id="custom-range" style="display: none; margin-top: 10px;">
                                <input type="date" id="start-date" name="start_date">
                                <span><?php _e('to', 'ip-insight'); ?></span>
                                <input type="date" id="end-date" name="end_date">
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Include Fields', 'ip-insight'); ?></th>
                        <td>
                            <label><input type="checkbox" name="fields[]" value="ip" checked disabled> <?php _e('IP Address', 'ip-insight'); ?></label><br>
                            <label><input type="checkbox" name="fields[]" value="country" checked> <?php _e('Country', 'ip-insight'); ?></label><br>
                            <label><input type="checkbox" name="fields[]" value="region" checked> <?php _e('Region', 'ip-insight'); ?></label><br>
                            <label><input type="checkbox" name="fields[]" value="city" checked> <?php _e('City', 'ip-insight'); ?></label><br>
                            <label><input type="checkbox" name="fields[]" value="isp" checked> <?php _e('ISP', 'ip-insight'); ?></label><br>
                            <label><input type="checkbox" name="fields[]" value="coordinates"> <?php _e('Coordinates', 'ip-insight'); ?></label><br>
                            <label><input type="checkbox" name="fields[]" value="timezone"> <?php _e('Timezone', 'ip-insight'); ?></label><br>
                            <label><input type="checkbox" name="fields[]" value="metadata"> <?php _e('Metadata', 'ip-insight'); ?></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Compression', 'ip-insight'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="compress" value="1">
                                <?php _e('Compress export file (ZIP)', 'ip-insight'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <button type="submit" class="button button-primary">
                    <?php _e('Export Data', 'ip-insight'); ?>
                </button>
            </form>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Export History', 'ip-insight'); ?></h3>
            <div id="export-history">
                <p><?php _e('Loading export history...', 'ip-insight'); ?></p>
            </div>
        </div>
    </div>
    
    <div class="ipinsight-card">
        <h2><?php _e('Bulk Import', 'ip-insight'); ?></h2>
        
        <div class="tool-section">
            <h3><?php _e('Import from URL', 'ip-insight'); ?></h3>
            <form id="url-import-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="import-url"><?php _e('Data URL', 'ip-insight'); ?></label>
                        </th>
                        <td>
                            <input type="url" id="import-url" name="url" class="regular-text" placeholder="https://example.com/data.csv">
                            <p class="description"><?php _e('URL to CSV, JSON, or XML file containing IP data.', 'ip-insight'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="import-format"><?php _e('Data Format', 'ip-insight'); ?></label>
                        </th>
                        <td>
                            <select id="import-format" name="format">
                                <option value="auto"><?php _e('Auto-detect', 'ip-insight'); ?></option>
                                <option value="csv"><?php _e('CSV', 'ip-insight'); ?></option>
                                <option value="json"><?php _e('JSON', 'ip-insight'); ?></option>
                                <option value="xml"><?php _e('XML', 'ip-insight'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="import-schedule"><?php _e('Schedule', 'ip-insight'); ?></label>
                        </th>
                        <td>
                            <select id="import-schedule" name="schedule">
                                <option value="once"><?php _e('Import once', 'ip-insight'); ?></option>
                                <option value="daily"><?php _e('Daily', 'ip-insight'); ?></option>
                                <option value="weekly"><?php _e('Weekly', 'ip-insight'); ?></option>
                                <option value="monthly"><?php _e('Monthly', 'ip-insight'); ?></option>
                            </select>
                        </td>
                    </tr>
                </table>
                
                <button type="submit" class="button button-primary">
                    <?php _e('Import from URL', 'ip-insight'); ?>
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Maintenance Tools Tab -->
    <?php if ($current_tab === 'maintenance') : ?>
    <div class="ipinsight-card">
        <h2><?php _e('System Maintenance', 'ip-insight'); ?></h2>
        
        <div class="tool-section">
            <h3><?php _e('Scheduled Tasks', 'ip-insight'); ?></h3>
            <div id="cron-status">
                <div class="cron-info">
                    <span class="cron-label"><?php _e('WordPress Cron:', 'ip-insight'); ?></span>
                    <span class="cron-status" id="wp-cron-status">-</span>
                </div>
                <div class="cron-info">
                    <span class="cron-label"><?php _e('Plugin Cron:', 'ip-insight'); ?></span>
                    <span class="cron-status" id="plugin-cron-status">-</span>
                </div>
                <div class="cron-info">
                    <span class="cron-label"><?php _e('Next Cleanup:', 'ip-insight'); ?></span>
                    <span class="cron-status" id="next-cleanup">-</span>
                </div>
                <div class="cron-info">
                    <span class="cron-label"><?php _e('Next Enrichment:', 'ip-insight'); ?></span>
                    <span class="cron-status" id="next-enrichment">-</span>
                </div>
            </div>
            
            <div class="tool-actions">
                <button type="button" class="button" id="test-cron">
                    <?php _e('Test Cron', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="run-maintenance">
                    <?php _e('Run Maintenance Now', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="clear-cron">
                    <?php _e('Clear Scheduled Tasks', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="reschedule-cron">
                    <?php _e('Reschedule Tasks', 'ip-insight'); ?>
                </button>
            </div>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Log Management', 'ip-insight'); ?></h3>
            <div class="log-info">
                <div class="log-item">
                    <span class="log-label"><?php _e('Debug Log Size:', 'ip-insight'); ?></span>
                    <span class="log-value" id="debug-log-size">-</span>
                </div>
                <div class="log-item">
                    <span class="log-label"><?php _e('Error Log Size:', 'ip-insight'); ?></span>
                    <span class="log-value" id="error-log-size">-</span>
                </div>
                <div class="log-item">
                    <span class="log-label"><?php _e('Access Log Size:', 'ip-insight'); ?></span>
                    <span class="log-value" id="access-log-size">-</span>
                </div>
            </div>
            
            <div class="tool-actions">
                <button type="button" class="button" id="view-debug-log">
                    <?php _e('View Debug Log', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="view-error-log">
                    <?php _e('View Error Log', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="clear-logs">
                    <?php _e('Clear All Logs', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="download-logs">
                    <?php _e('Download Logs', 'ip-insight'); ?>
                </button>
            </div>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Provider Maintenance', 'ip-insight'); ?></h3>
            <div class="provider-actions">
                <button type="button" class="button" id="refresh-providers">
                    <?php _e('Refresh Provider Status', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="test-all-providers">
                    <?php _e('Test All Providers', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="reset-provider-stats">
                    <?php _e('Reset Provider Statistics', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="update-maxmind">
                    <?php _e('Update MaxMind Database', 'ip-insight'); ?>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Diagnostics Tools Tab -->
    <?php if ($current_tab === 'diagnostics') : ?>
    <div class="ipinsight-card">
        <h2><?php _e('System Diagnostics', 'ip-insight'); ?></h2>
        
        <div class="tool-section">
            <h3><?php _e('System Information', 'ip-insight'); ?></h3>
            <div id="system-info" class="system-info">
                <div class="info-item">
                    <span class="info-label"><?php _e('WordPress Version:', 'ip-insight'); ?></span>
                    <span class="info-value"><?php echo get_bloginfo('version'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label"><?php _e('PHP Version:', 'ip-insight'); ?></span>
                    <span class="info-value"><?php echo PHP_VERSION; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label"><?php _e('MySQL Version:', 'ip-insight'); ?></span>
                    <span class="info-value" id="mysql-version">-</span>
                </div>
                <div class="info-item">
                    <span class="info-label"><?php _e('Plugin Version:', 'ip-insight'); ?></span>
                    <span class="info-value"><?php echo defined('IPINSIGHT_VERSION') ? IPINSIGHT_VERSION : '1.0.0'; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label"><?php _e('Memory Limit:', 'ip-insight'); ?></span>
                    <span class="info-value"><?php echo ini_get('memory_limit'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label"><?php _e('Max Execution Time:', 'ip-insight'); ?></span>
                    <span class="info-value"><?php echo ini_get('max_execution_time'); ?>s</span>
                </div>
            </div>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Health Checks', 'ip-insight'); ?></h3>
            <div id="health-checks">
                <button type="button" class="button button-primary" id="run-health-check">
                    <?php _e('Run Health Check', 'ip-insight'); ?>
                </button>
                <div id="health-results" class="health-results" style="display: none;"></div>
            </div>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Performance Test', 'ip-insight'); ?></h3>
            <div class="performance-test">
                <p class="description"><?php _e('Test the performance of IP lookup operations.', 'ip-insight'); ?></p>
                <div class="test-options">
                    <label>
                        <span><?php _e('Number of test IPs:', 'ip-insight'); ?></span>
                        <input type="number" id="test-count" value="10" min="1" max="100">
                    </label>
                    <label>
                        <input type="checkbox" id="test-cache" checked>
                        <?php _e('Test with cache', 'ip-insight'); ?>
                    </label>
                    <label>
                        <input type="checkbox" id="test-providers">
                        <?php _e('Test external providers', 'ip-insight'); ?>
                    </label>
                </div>
                <button type="button" class="button" id="run-performance-test">
                    <?php _e('Run Performance Test', 'ip-insight'); ?>
                </button>
                <div id="performance-results" class="test-results" style="display: none;"></div>
            </div>
        </div>
        
        <div class="tool-section">
            <h3><?php _e('Debug Information', 'ip-insight'); ?></h3>
            <div class="debug-actions">
                <button type="button" class="button" id="generate-debug-report">
                    <?php _e('Generate Debug Report', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="export-config">
                    <?php _e('Export Configuration', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="check-permissions">
                    <?php _e('Check File Permissions', 'ip-insight'); ?>
                </button>
            </div>
            <div id="debug-output" class="debug-output" style="display: none;"></div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.tool-section {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e0e0e0;
}

.tool-section:last-child {
    border-bottom: none;
}

.tool-section h3 {
    margin-top: 0;
    margin-bottom: 15px;
    color: #23282d;
}

.tool-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}

.tool-actions .button {
    margin-right: 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    padding: 12px;
    background: #f9f9f9;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

.stat-label {
    font-weight: 600;
    color: #646970;
}

.stat-value {
    color: #0073aa;
    font-weight: 600;
}

.cleanup-options {
    margin: 15px 0;
}

.cleanup-options label {
    display: block;
    margin-bottom: 8px;
}

.cleanup-options input[type="checkbox"] {
    margin-right: 8px;
}

.danger-zone {
    border: 2px solid #dc3232;
    border-radius: 4px;
    padding: 20px;
    background: #fef7f7;
}

.danger-zone h3 {
    color: #dc3232;
    margin-top: 0;
}

.button-delete {
    background: #dc3232;
    border-color: #dc3232;
    color: #fff;
}

.button-delete:hover {
    background: #c62d2d;
    border-color: #c62d2d;
}

.cron-info,
.log-item,
.info-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.cron-label,
.log-label,
.info-label {
    font-weight: 600;
    color: #646970;
}

.cron-status,
.log-value,
.info-value {
    color: #0073aa;
}

.test-results,
.health-results,
.debug-output {
    margin-top: 20px;
    padding: 15px;
    background: #f9f9f9;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    max-height: 400px;
    overflow-y: auto;
}

.test-options {
    margin: 15px 0;
}

.test-options label {
    display: block;
    margin-bottom: 10px;
}

.test-options input[type="number"] {
    width: 80px;
    margin-left: 10px;
}

.test-options input[type="checkbox"] {
    margin-right: 8px;
}

.provider-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
}

.debug-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

#custom-range {
    display: flex;
    align-items: center;
    gap: 10px;
}

#custom-range input[type="date"] {
    padding: 4px 8px;
}

.export-history {
    max-height: 300px;
    overflow-y: auto;
}

.export-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    margin-bottom: 10px;
}

.export-info {
    flex: 1;
}

.export-actions {
    display: flex;
    gap: 5px;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .tool-actions {
        flex-direction: column;
    }
    
    .tool-actions .button {
        width: 100%;
    }
    
    .provider-actions {
        grid-template-columns: 1fr;
    }
    
    .debug-actions {
        flex-direction: column;
    }
    
    .debug-actions .button {
        width: 100%;
    }
    
    #custom-range {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Initialize tools page
    initializeTools();
    
    function initializeTools() {
        // Load initial data based on current tab
        const currentTab = new URLSearchParams(window.location.search).get('tab') || 'database';
        
        switch (currentTab) {
            case 'database':
                loadDatabaseStats();
                break;
            case 'cache':
                loadCacheStats();
                break;
            case 'export':
                loadExportHistory();
                break;
            case 'maintenance':
                loadCronStatus();
                loadLogInfo();
                break;
            case 'diagnostics':
                loadSystemInfo();
                break;
        }
    }
    
    // Database tools
    $('#refresh-stats').on('click', loadDatabaseStats);
    $('#optimize-database').on('click', () => runDatabaseOperation('optimize'));
    $('#repair-database').on('click', () => runDatabaseOperation('repair'));
    $('#vacuum-database').on('click', () => runDatabaseOperation('vacuum'));
    $('#analyze-database').on('click', () => runDatabaseOperation('analyze'));
    $('#cleanup-database').on('click', runDatabaseCleanup);
    $('#truncate-database').on('click', truncateDatabase);
    $('#reset-database').on('click', resetDatabase);
    
    // Cache tools
    $('#refresh-cache-stats').on('click', loadCacheStats);
    $('#flush-cache').on('click', () => runCacheOperation('flush'));
    $('#flush-expired').on('click', () => runCacheOperation('flush_expired'));
    $('#warm-cache').on('click', () => runCacheOperation('warm'));
    $('#preload-cache').on('click', () => runCacheOperation('preload'));
    $('#test-cache').on('click', runCacheTest);
    
    // Export tools
    $('#export-form').on('submit', handleExport);
    $('#url-import-form').on('submit', handleUrlImport);
    $('input[name="range"]').on('change', toggleCustomRange);
    
    // Maintenance tools
    $('#test-cron').on('click', () => runMaintenanceOperation('test_cron'));
    $('#run-maintenance').on('click', () => runMaintenanceOperation('run_maintenance'));
    $('#clear-cron').on('click', () => runMaintenanceOperation('clear_cron'));
    $('#reschedule-cron').on('click', () => runMaintenanceOperation('reschedule_cron'));
    $('#view-debug-log').on('click', () => viewLog('debug'));
    $('#view-error-log').on('click', () => viewLog('error'));
    $('#clear-logs').on('click', clearLogs);
    $('#download-logs').on('click', downloadLogs);
    $('#refresh-providers').on('click', () => runMaintenanceOperation('refresh_providers'));
    $('#test-all-providers').on('click', () => runMaintenanceOperation('test_providers'));
    $('#reset-provider-stats').on('click', () => runMaintenanceOperation('reset_provider_stats'));
    $('#update-maxmind').on('click', () => runMaintenanceOperation('update_maxmind'));
    
    // Diagnostics tools
    $('#run-health-check').on('click', runHealthCheck);
    $('#run-performance-test').on('click', runPerformanceTest);
    $('#generate-debug-report').on('click', generateDebugReport);
    $('#export-config').on('click', exportConfig);
    $('#check-permissions').on('click', checkPermissions);
    
    function loadDatabaseStats() {
        showLoading('#database-stats');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_get_database_stats',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    const stats = response.data;
                    $('#total-records').text(stats.total_records || '0');
                    $('#ipv4-records').text(stats.ipv4_records || '0');
                    $('#ipv6-records').text(stats.ipv6_records || '0');
                    $('#database-size').text(stats.database_size || '0 MB');
                    $('#last-updated').text(stats.last_updated || 'Never');
                    $('#enriched-records').text(stats.enriched_records || '0');
                } else {
                    showError('Failed to load database statistics');
                }
            },
            error: function() {
                showError('Failed to load database statistics');
            }
        });
    }
    
    function loadCacheStats() {
        showLoading('#cache-stats');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_get_cache_stats',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    const stats = response.data;
                    $('#cache-hits').text(stats.hits || '0');
                    $('#cache-misses').text(stats.misses || '0');
                    $('#hit-ratio').text(stats.hit_ratio || '0%');
                    $('#cache-size').text(stats.size || '0 MB');
                    $('#cached-entries').text(stats.entries || '0');
                    $('#memory-usage').text(stats.memory || '0 MB');
                } else {
                    showError('Failed to load cache statistics');
                }
            },
            error: function() {
                showError('Failed to load cache statistics');
            }
        });
    }
    
    function runDatabaseOperation(operation) {
        if (!confirm('Are you sure you want to run this database operation?')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_database_operation',
                operation: operation,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Database operation completed successfully');
                    loadDatabaseStats();
                } else {
                    showError('Database operation failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Database operation failed');
            }
        });
    }
    
    function runDatabaseCleanup() {
        const options = {
            old_data: $('#cleanup-old-data').is(':checked'),
            duplicates: $('#cleanup-duplicates').is(':checked'),
            invalid: $('#cleanup-invalid').is(':checked'),
            orphaned: $('#cleanup-orphaned').is(':checked')
        };
        
        if (!Object.values(options).some(v => v)) {
            showError('Please select at least one cleanup option');
            return;
        }
        
        if (!confirm('Are you sure you want to run database cleanup? This action cannot be undone.')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_database_cleanup',
                options: options,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Database cleanup completed successfully');
                    loadDatabaseStats();
                } else {
                    showError('Database cleanup failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Database cleanup failed');
            }
        });
    }
    
    function truncateDatabase() {
        if (!confirm('WARNING: This will delete ALL data in the database. This action cannot be undone. Are you sure?')) {
            return;
        }
        
        if (!confirm('This is your final warning. All IP data will be permanently deleted. Continue?')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_truncate_database',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Database truncated successfully');
                    loadDatabaseStats();
                } else {
                    showError('Database truncation failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Database truncation failed');
            }
        });
    }
    
    function resetDatabase() {
        if (!confirm('WARNING: This will reset the database to its initial state. All data and settings will be lost. Are you sure?')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_reset_database',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Database reset successfully');
                    loadDatabaseStats();
                } else {
                    showError('Database reset failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Database reset failed');
            }
        });
    }
    
    function runCacheOperation(operation) {
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_cache_operation',
                operation: operation,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Cache operation completed successfully');
                    loadCacheStats();
                } else {
                    showError('Cache operation failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Cache operation failed');
            }
        });
    }
    
    function runCacheTest() {
        showLoading();
        $('#cache-test-results').hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_test_cache',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    $('#cache-test-results').html(response.data.results).show();
                } else {
                    showError('Cache test failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Cache test failed');
            }
        });
    }
    
    function handleExport(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        formData.append('action', 'ipinsight_export_data');
        formData.append('nonce', '<?php echo wp_create_nonce('ipinsight_admin'); ?>');
        
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Export started successfully');
                    loadExportHistory();
                } else {
                    showError('Export failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Export failed');
            }
        });
    }
    
    function handleUrlImport(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        formData.append('action', 'ipinsight_import_url');
        formData.append('nonce', '<?php echo wp_create_nonce('ipinsight_admin'); ?>');
        
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Import started successfully');
                } else {
                    showError('Import failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Import failed');
            }
        });
    }
    
    function toggleCustomRange() {
        const isCustom = $('input[name="range"]:checked').val() === 'custom';
        $('#custom-range').toggle(isCustom);
    }
    
    function loadExportHistory() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_get_export_history',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    displayExportHistory(response.data);
                } else {
                    $('#export-history').html('<p>Failed to load export history</p>');
                }
            },
            error: function() {
                $('#export-history').html('<p>Failed to load export history</p>');
            }
        });
    }
    
    function displayExportHistory(exports) {
        if (exports.length === 0) {
            $('#export-history').html('<p>No exports found</p>');
            return;
        }
        
        let html = '';
        exports.forEach(function(exp) {
            html += `
                <div class="export-item">
                    <div class="export-info">
                        <strong>${exp.filename}</strong><br>
                        <small>${exp.format} - ${exp.size} - ${exp.created}</small>
                    </div>
                    <div class="export-actions">
                        <a href="${exp.download_url}" class="button button-small">Download</a>
                        <button class="button button-small delete-export" data-id="${exp.id}">Delete</button>
                    </div>
                </div>
            `;
        });
        
        $('#export-history').html(html);
        
        $('.delete-export').on('click', function() {
            const exportId = $(this).data('id');
            deleteExport(exportId);
        });
    }
    
    function deleteExport(exportId) {
        if (!confirm('Are you sure you want to delete this export?')) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_delete_export',
                export_id: exportId,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    showSuccess('Export deleted successfully');
                    loadExportHistory();
                } else {
                    showError('Failed to delete export');
                }
            },
            error: function() {
                showError('Failed to delete export');
            }
        });
    }
    
    function loadCronStatus() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_get_cron_status',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    const status = response.data;
                    $('#wp-cron-status').text(status.wp_cron ? 'Enabled' : 'Disabled');
                    $('#plugin-cron-status').text(status.plugin_cron ? 'Active' : 'Inactive');
                    $('#next-cleanup').text(status.next_cleanup || 'Not scheduled');
                    $('#next-enrichment').text(status.next_enrichment || 'Not scheduled');
                }
            }
        });
    }
    
    function loadLogInfo() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_get_log_info',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    const logs = response.data;
                    $('#debug-log-size').text(logs.debug_size || '0 KB');
                    $('#error-log-size').text(logs.error_size || '0 KB');
                    $('#access-log-size').text(logs.access_size || '0 KB');
                }
            }
        });
    }
    
    function loadSystemInfo() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_get_system_info',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    const info = response.data;
                    $('#mysql-version').text(info.mysql_version || 'Unknown');
                }
            }
        });
    }
    
    function runMaintenanceOperation(operation) {
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_maintenance_operation',
                operation: operation,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Maintenance operation completed successfully');
                    if (operation.includes('cron')) {
                        loadCronStatus();
                    }
                } else {
                    showError('Maintenance operation failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Maintenance operation failed');
            }
        });
    }
    
    function viewLog(logType) {
        window.open(ajaxurl + '?action=ipinsight_view_log&log_type=' + logType + '&nonce=<?php echo wp_create_nonce('ipinsight_admin'); ?>', '_blank');
    }
    
    function clearLogs() {
        if (!confirm('Are you sure you want to clear all log files?')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_clear_logs',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Logs cleared successfully');
                    loadLogInfo();
                } else {
                    showError('Failed to clear logs: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to clear logs');
            }
        });
    }
    
    function downloadLogs() {
        window.location.href = ajaxurl + '?action=ipinsight_download_logs&nonce=<?php echo wp_create_nonce('ipinsight_admin'); ?>';
    }
    
    function runHealthCheck() {
        showLoading();
        $('#health-results').hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_health_check',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    $('#health-results').html(response.data.results).show();
                } else {
                    showError('Health check failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Health check failed');
            }
        });
    }
    
    function runPerformanceTest() {
        const testCount = $('#test-count').val();
        const testCache = $('#test-cache').is(':checked');
        const testProviders = $('#test-providers').is(':checked');
        
        showLoading();
        $('#performance-results').hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_performance_test',
                test_count: testCount,
                test_cache: testCache,
                test_providers: testProviders,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    $('#performance-results').html(response.data.results).show();
                } else {
                    showError('Performance test failed: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Performance test failed');
            }
        });
    }
    
    function generateDebugReport() {
        showLoading();
        $('#debug-output').hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_debug_report',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    $('#debug-output').html('<pre>' + response.data.report + '</pre>').show();
                } else {
                    showError('Failed to generate debug report: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to generate debug report');
            }
        });
    }
    
    function exportConfig() {
        window.location.href = ajaxurl + '?action=ipinsight_export_config&nonce=<?php echo wp_create_nonce('ipinsight_admin'); ?>';
    }
    
    function checkPermissions() {
        showLoading();
        $('#debug-output').hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_check_permissions',
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    $('#debug-output').html('<pre>' + response.data.permissions + '</pre>').show();
                } else {
                    showError('Failed to check permissions: ' + response.data.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to check permissions');
            }
        });
    }
    
    // Utility functions
    function showLoading(target = 'body') {
        if (target === 'body') {
            $('body').addClass('ipinsight-loading');
        } else {
            $(target).html('<p>Loading...</p>');
        }
    }
    
    function hideLoading() {
        $('body').removeClass('ipinsight-loading');
    }
    
    function showSuccess(message) {
        showNotice(message, 'success');
    }
    
    function showError(message) {
        showNotice(message, 'error');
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