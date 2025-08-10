<?php
/**
 * Admin Import Template
 * 
 * @package IPInsight
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$upload_dir = wp_upload_dir();
$max_file_size = wp_max_upload_size();
$max_file_size_mb = round($max_file_size / (1024 * 1024));
?>

<div class="wrap ipinsight-admin">
    <h1><?php _e('Import Data', 'ip-insight'); ?></h1>
    
    <!-- MaxMind Import Section -->
    <div class="ipinsight-card">
        <h2><?php _e('MaxMind GeoLite2 Import', 'ip-insight'); ?></h2>
        <p><?php _e('Import MaxMind GeoLite2 CSV files from the data directory. This will process all available MaxMind CSV files automatically.', 'ip-insight'); ?></p>
        
        <div class="maxmind-import-section">
            <div class="maxmind-files-info">
                <h3><?php _e('Available MaxMind Files', 'ip-insight'); ?></h3>
                <div id="maxmind-files-list">
                    <?php
                    $data_dir = plugin_dir_path(dirname(__FILE__, 2)) . 'data';
                    $maxmind_files = [];
                    if (is_dir($data_dir)) {
                        $files = glob($data_dir . '/*.csv');
                        foreach ($files as $file) {
                            $filename = basename($file);
                            $size = filesize($file);
                            $modified = filemtime($file);
                            $maxmind_files[] = [
                                'name' => $filename,
                                'size' => $size,
                                'modified' => $modified,
                                'path' => $file
                            ];
                        }
                    }
                    
                    if (!empty($maxmind_files)) :
                    ?>
                    <div class="files-grid">
                        <?php foreach ($maxmind_files as $file) : ?>
                        <div class="file-item">
                            <div class="file-info">
                                <strong><?php echo esc_html($file['name']); ?></strong>
                                <span class="file-size"><?php echo size_format($file['size']); ?></span>
                            </div>
                            <div class="file-meta">
                                <span><?php echo date('Y-m-d H:i:s', $file['modified']); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else : ?>
                    <p class="no-files"><?php _e('No MaxMind CSV files found in the data directory.', 'ip-insight'); ?></p>
                    <p class="description"><?php _e('Please place your MaxMind GeoLite2 CSV files in the /data directory of the plugin.', 'ip-insight'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <form id="maxmind-import-form" class="ipinsight-form" data-action="ipinsight_import_maxmind">
                <?php wp_nonce_field('ipinsight_import_maxmind', 'maxmind_import_nonce'); ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="maxmind-batch-size"><?php _e('Batch Size', 'ip-insight'); ?></label>
                        <select id="maxmind-batch-size" name="batch_size">
                            <option value="500"><?php _e('500 (Recommended)', 'ip-insight'); ?></option>
                            <option value="1000">1000</option>
                            <option value="2000">2000</option>
                            <option value="5000">5000</option>
                        </select>
                        <p class="description"><?php _e('Number of records to process per batch. Higher values for MaxMind data.', 'ip-insight'); ?></p>
                    </div>
                    
                    <div class="form-group">
                        <label for="maxmind-source"><?php _e('Data Source', 'ip-insight'); ?></label>
                        <input type="text" id="maxmind-source" name="source" value="MaxMind GeoLite2" readonly>
                        <p class="description"><?php _e('Source identifier for tracking purposes.', 'ip-insight'); ?></p>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="maxmind-overwrite" name="overwrite" value="1" checked>
                        <?php _e('Overwrite existing data', 'ip-insight'); ?>
                    </label>
                    <p class="description"><?php _e('Recommended for MaxMind updates to ensure data consistency.', 'ip-insight'); ?></p>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary" <?php echo empty($maxmind_files) ? 'disabled' : ''; ?>>
                        <span class="dashicons dashicons-database-import"></span>
                        <?php _e('Import MaxMind Data', 'ip-insight'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="ipinsight-card">
        <h2><?php _e('Custom CSV File Import', 'ip-insight'); ?></h2>
        <p><?php _e('Import IP address data from custom CSV files. Supported formats include IP addresses, CIDR ranges, and additional metadata.', 'ip-insight'); ?></p>
        
        <form id="import-form" class="ipinsight-form" enctype="multipart/form-data" data-action="ipinsight_import_csv">
            <?php wp_nonce_field('ipinsight_import', 'import_nonce'); ?>
            
            <div class="form-group">
                <label for="import-file"><?php _e('Select CSV File', 'ip-insight'); ?></label>
                <input type="file" id="import-file" name="import_file" accept=".csv" required>
                <p class="description">
                    <?php printf(
                        __('Maximum file size: %s MB. Supported formats: CSV files with IP addresses or CIDR ranges.', 'ip-insight'),
                        $max_file_size_mb
                    ); ?>
                </p>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="import-source"><?php _e('Data Source', 'ip-insight'); ?></label>
                    <input type="text" id="import-source" name="source" placeholder="e.g., MaxMind, Custom Dataset" maxlength="100">
                    <p class="description"><?php _e('Optional: Specify the source of this data for tracking purposes.', 'ip-insight'); ?></p>
                </div>
                
                <div class="form-group">
                    <label for="import-batch-size"><?php _e('Batch Size', 'ip-insight'); ?></label>
                    <select id="import-batch-size" name="batch_size">
                        <option value="100"><?php _e('100 (Recommended)', 'ip-insight'); ?></option>
                        <option value="250">250</option>
                        <option value="500">500</option>
                        <option value="1000">1000</option>
                    </select>
                    <p class="description"><?php _e('Number of records to process per batch. Lower values use less memory.', 'ip-insight'); ?></p>
                </div>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" id="import-overwrite" name="overwrite" value="1">
                    <?php _e('Overwrite existing data', 'ip-insight'); ?>
                </label>
                <p class="description"><?php _e('If checked, existing IP data will be updated with new information. Otherwise, only new IPs will be added.', 'ip-insight'); ?></p>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" id="import-background" name="background" value="1" checked>
                    <?php _e('Process in background', 'ip-insight'); ?>
                </label>
                <p class="description"><?php _e('Recommended for large files. Processing will continue even if you leave this page.', 'ip-insight'); ?></p>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="button button-primary">
                    <span class="dashicons dashicons-upload"></span>
                    <?php _e('Start Import', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" onclick="document.getElementById('import-form').reset();">
                    <?php _e('Reset Form', 'ip-insight'); ?>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Import Progress -->
    <div id="import-progress" style="display: none;"></div>
    
    <!-- CSV Format Guide -->
    <div class="ipinsight-card">
        <h2><?php _e('CSV Format Guide', 'ip-insight'); ?></h2>
        <p><?php _e('Your CSV file should follow one of these formats:', 'ip-insight'); ?></p>
        
        <div class="format-examples">
            <h3><?php _e('Basic Format (IP only)', 'ip-insight'); ?></h3>
            <pre><code>ip
192.168.1.1
10.0.0.0/8
2001:db8::1</code></pre>
            
            <h3><?php _e('Extended Format (with metadata)', 'ip-insight'); ?></h3>
            <pre><code>ip,country,region,city,isp
192.168.1.1,US,California,San Francisco,Example ISP
10.0.0.0/8,US,,,Private Network
2001:db8::1,US,New York,New York,IPv6 Provider</code></pre>
            
            <h3><?php _e('MaxMind Format', 'ip-insight'); ?></h3>
            <pre><code>network,geoname_id,registered_country_geoname_id,represented_country_geoname_id
1.0.0.0/24,2077456,2077456,
1.0.1.0/24,1814991,1814991,</code></pre>
        </div>
        
        <div class="format-notes">
            <h3><?php _e('Important Notes', 'ip-insight'); ?></h3>
            <ul>
                <li><?php _e('The first column must contain IP addresses or CIDR ranges', 'ip-insight'); ?></li>
                <li><?php _e('Both IPv4 and IPv6 addresses are supported', 'ip-insight'); ?></li>
                <li><?php _e('CIDR notation is supported (e.g., 192.168.1.0/24)', 'ip-insight'); ?></li>
                <li><?php _e('Additional columns will be imported as metadata', 'ip-insight'); ?></li>
                <li><?php _e('Empty values are allowed and will be stored as NULL', 'ip-insight'); ?></li>
                <li><?php _e('File encoding should be UTF-8', 'ip-insight'); ?></li>
            </ul>
        </div>
    </div>
    
    <!-- Import Statistics -->
    <div class="ipinsight-dashboard-grid">
        <div class="ipinsight-card">
            <h2><?php _e('Import Statistics', 'ip-insight'); ?></h2>
            <div id="import-stats">
                <?php
                $stats = $this->get_import_stats();
                if ($stats) :
                ?>
                <div class="stats-grid">
                    <div class="stat-item">
                        <h3><?php echo number_format($stats['total_imports']); ?></h3>
                        <p><?php _e('Total Imports', 'ip-insight'); ?></p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo number_format($stats['successful_imports']); ?></h3>
                        <p><?php _e('Successful', 'ip-insight'); ?></p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo number_format($stats['failed_imports']); ?></h3>
                        <p><?php _e('Failed', 'ip-insight'); ?></p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo number_format($stats['records_imported']); ?></h3>
                        <p><?php _e('Records Imported', 'ip-insight'); ?></p>
                    </div>
                </div>
                <?php else : ?>
                <p><?php _e('No import statistics available yet.', 'ip-insight'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('Recent Import Jobs', 'ip-insight'); ?></h2>
            <div id="recent-imports">
                <?php
                $recent_jobs = $this->get_recent_import_jobs();
                if ($recent_jobs) :
                ?>
                <div class="jobs-list">
                    <?php foreach ($recent_jobs as $job) : ?>
                    <div class="job-item">
                        <div class="job-info">
                            <strong><?php echo esc_html($job['filename']); ?></strong>
                            <span class="job-status job-status-<?php echo esc_attr($job['status']); ?>">
                                <?php echo esc_html(ucfirst($job['status'])); ?>
                            </span>
                        </div>
                        <div class="job-meta">
                            <span><?php echo esc_html($job['created_at']); ?></span>
                            <?php if ($job['progress'] > 0) : ?>
                            <span><?php echo $job['progress']; ?>%</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($job['progress'] > 0 && $job['progress'] < 100) : ?>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $job['progress']; ?>%"></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else : ?>
                <p><?php _e('No recent import jobs found.', 'ip-insight'); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Upload Directory Info -->
    <div class="ipinsight-card">
        <h2><?php _e('Upload Directory Information', 'ip-insight'); ?></h2>
        <div class="upload-info">
            <p><strong><?php _e('Upload Directory:', 'ip-insight'); ?></strong> <code><?php echo esc_html($upload_dir['basedir'] . '/ipinsight'); ?></code></p>
            <p><strong><?php _e('Maximum File Size:', 'ip-insight'); ?></strong> <?php echo $max_file_size_mb; ?> MB</p>
            <p><strong><?php _e('Allowed File Types:', 'ip-insight'); ?></strong> CSV (.csv)</p>
            <p><strong><?php _e('File Retention:', 'ip-insight'); ?></strong> <?php _e('Uploaded files are automatically deleted after 24 hours', 'ip-insight'); ?></p>
        </div>
        
        <div class="upload-security">
            <h3><?php _e('Security Measures', 'ip-insight'); ?></h3>
            <ul>
                <li><?php _e('Files are uploaded to a secure directory with restricted access', 'ip-insight'); ?></li>
                <li><?php _e('Only CSV files are accepted', 'ip-insight'); ?></li>
                <li><?php _e('File contents are validated before processing', 'ip-insight'); ?></li>
                <li><?php _e('Uploaded files are automatically cleaned up', 'ip-insight'); ?></li>
                <li><?php _e('All file operations are logged for security auditing', 'ip-insight'); ?></li>
            </ul>
        </div>
    </div>
</div>

<style>
.format-examples {
    margin: 20px 0;
}

.format-examples h3 {
    margin-top: 25px;
    margin-bottom: 10px;
    color: #0073aa;
}

.format-examples pre {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    overflow-x: auto;
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
    font-size: 13px;
    line-height: 1.4;
}

.format-examples code {
    background: none;
    padding: 0;
    font-size: inherit;
}

.format-notes {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #ddd;
}

.format-notes h3 {
    margin-bottom: 10px;
    color: #d63638;
}

.format-notes ul {
    margin-left: 20px;
}

.format-notes li {
    margin-bottom: 5px;
    line-height: 1.5;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
}

.stat-item {
    text-align: center;
    padding: 15px;
    background: #f9f9f9;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

.stat-item h3 {
    margin: 0 0 5px;
    font-size: 24px;
    font-weight: 600;
    color: #0073aa;
}

.stat-item p {
    margin: 0;
    color: #646970;
    font-size: 14px;
}

.jobs-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.job-item {
    padding: 12px;
    background: #f9f9f9;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

.job-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 5px;
}

.job-meta {
    display: flex;
    justify-content: space-between;
    color: #646970;
    font-size: 13px;
}

.upload-info {
    margin-bottom: 20px;
}

.upload-info p {
    margin-bottom: 8px;
    line-height: 1.5;
}

.upload-info code {
    background: #f1f1f1;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
}

.upload-security {
    padding-top: 15px;
    border-top: 1px solid #ddd;
}

.upload-security h3 {
    margin-bottom: 10px;
    color: #0073aa;
}

.upload-security ul {
    margin-left: 20px;
}

.upload-security li {
    margin-bottom: 5px;
    line-height: 1.5;
}

/* MaxMind Import Styles */
.maxmind-import-section {
    margin-top: 20px;
}

.maxmind-files-info {
    margin-bottom: 25px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

.maxmind-files-info h3 {
    margin-top: 0;
    margin-bottom: 15px;
    color: #0073aa;
}

.files-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 10px;
}

.file-item {
    padding: 12px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    transition: border-color 0.2s;
}

.file-item:hover {
    border-color: #0073aa;
}

.file-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 5px;
}

.file-info strong {
    color: #0073aa;
    font-weight: 600;
}

.file-size {
    color: #646970;
    font-size: 12px;
    background: #f0f0f1;
    padding: 2px 6px;
    border-radius: 3px;
}

.file-meta {
    color: #646970;
    font-size: 13px;
}

.no-files {
    color: #d63638;
    font-weight: 500;
    margin-bottom: 10px;
}

#maxmind-import-form {
    border-top: 1px solid #ddd;
    padding-top: 20px;
    margin-top: 20px;
}

/* MaxMind Progress Styles */
.maxmind-progress-container {
    margin-top: 15px;
}

.overall-progress {
    margin-bottom: 25px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

.overall-progress h3 {
    margin-top: 0;
    margin-bottom: 10px;
    color: #0073aa;
}

.overall-progress-text {
    margin-top: 8px;
    font-weight: 500;
    color: #0073aa;
}

.jobs-progress h3 {
    margin-bottom: 15px;
    color: #0073aa;
}

.job-progress-item {
    margin-bottom: 15px;
    padding: 12px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.job-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.job-name {
    color: #0073aa;
    font-weight: 600;
}

.job-status {
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
}

.job-status-pending {
    background: #f0f0f1;
    color: #646970;
}

.job-status-running {
    background: #dbeafe;
    color: #1e40af;
}

.job-status-completed {
    background: #dcfce7;
    color: #166534;
}

.job-status-failed {
    background: #fef2f2;
    color: #dc2626;
}

.job-progress-bar {
    height: 8px;
    background: #f0f0f1;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 8px;
}

.job-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #0073aa, #005a87);
    transition: width 0.3s ease;
}

.job-details {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    color: #646970;
}

.job-progress-text {
    font-weight: 500;
}

.job-stats {
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .job-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .job-meta {
        flex-direction: column;
        gap: 3px;
    }
    
    .files-grid {
        grid-template-columns: 1fr;
    }
    
    .file-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .format-examples pre {
        font-size: 12px;
        padding: 10px;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // File validation
    $('#import-file').on('change', function() {
        const file = this.files[0];
        if (!file) return;
        
        // Check file type
        if (!file.name.toLowerCase().endsWith('.csv')) {
            alert('<?php _e('Please select a CSV file.', 'ip-insight'); ?>');
            this.value = '';
            return;
        }
        
        // Check file size
        const maxSize = <?php echo $max_file_size; ?>;
        if (file.size > maxSize) {
            alert('<?php printf(__('File size exceeds the maximum limit of %s MB.', 'ip-insight'), $max_file_size_mb); ?>');
            this.value = '';
            return;
        }
        
        // Show file info
        const fileInfo = `
            <div class="file-info">
                <p><strong><?php _e('Selected file:', 'ip-insight'); ?></strong> ${file.name}</p>
                <p><strong><?php _e('Size:', 'ip-insight'); ?></strong> ${(file.size / (1024 * 1024)).toFixed(2)} MB</p>
            </div>
        `;
        
        $('.form-group .file-info').remove();
        $(this).closest('.form-group').append(fileInfo);
    });
    
    // MaxMind Import Form submission
    $('#maxmind-import-form').on('submit', function(e) {
        e.preventDefault();
        
        const $submitBtn = $(this).find('button[type="submit"]');
        const originalText = $submitBtn.html();
        
        // Show loading state
        $submitBtn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> <?php _e('Starting Import...', 'ip-insight'); ?>');
        
        const formData = new FormData(this);
        formData.append('action', 'ipinsight_import_maxmind');
        
        // Perform MaxMind import
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    const message = `
                        <div class="notice notice-success is-dismissible">
                            <p>${response.data.message}</p>
                        </div>
                    `;
                    $('.wrap h1').after(message);
                    
                    // Show progress for background jobs
                    if (response.data.job_ids && response.data.job_ids.length > 0) {
                        showMaxMindImportProgress(response.data.job_ids);
                    }
                } else {
                    const message = `
                        <div class="notice notice-error is-dismissible">
                            <p>${response.data.message || '<?php _e('MaxMind import failed.', 'ip-insight'); ?>'}</p>
                        </div>
                    `;
                    $('.wrap h1').after(message);
                }
            },
            error: function(xhr) {
                const message = `
                    <div class="notice notice-error is-dismissible">
                        <p><?php _e('MaxMind import failed. Please try again.', 'ip-insight'); ?></p>
                    </div>
                `;
                $('.wrap h1').after(message);
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
    
    // Custom CSV Form submission
    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        
        const file = $('#import-file')[0].files[0];
        if (!file) {
            alert('<?php _e('Please select a file to import.', 'ip-insight'); ?>');
            return;
        }
        
        const formData = new FormData(this);
        const $submitBtn = $(this).find('button[type="submit"]');
        const originalText = $submitBtn.html();
        
        // Show loading state
        $submitBtn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> <?php _e('Uploading...', 'ip-insight'); ?>');
        
        // Perform upload
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    const message = `
                        <div class="notice notice-success is-dismissible">
                            <p>${response.data.message}</p>
                        </div>
                    `;
                    $('.wrap h1').after(message);
                    
                    // Reset form
                    $('#import-form')[0].reset();
                    $('.file-info').remove();
                    
                    // Show progress if background job
                    if (response.data.job_id) {
                        showImportProgress(response.data.job_id);
                    }
                } else {
                    const message = `
                        <div class="notice notice-error is-dismissible">
                            <p>${response.data.message || '<?php _e('Import failed.', 'ip-insight'); ?>'}</p>
                        </div>
                    `;
                    $('.wrap h1').after(message);
                }
            },
            error: function(xhr) {
                const message = `
                    <div class="notice notice-error is-dismissible">
                        <p><?php _e('Import failed. Please try again.', 'ip-insight'); ?></p>
                    </div>
                `;
                $('.wrap h1').after(message);
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
    
    function showImportProgress(jobId) {
        const progressHtml = `
            <div class="ipinsight-card">
                <h2><?php _e('Import Progress', 'ip-insight'); ?></h2>
                <div class="import-progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 0%"></div>
                    </div>
                    <p class="progress-text"><?php _e('Starting import...', 'ip-insight'); ?></p>
                    <div class="progress-stats"></div>
                </div>
            </div>
        `;
        
        $('#import-progress').html(progressHtml).show();
        
        // Monitor progress
        const checkProgress = function() {
            $.ajax({
                url: '<?php echo rest_url('ipinsight/v1/jobs/'); ?>' + jobId,
                type: 'GET',
                headers: {
                    'X-API-Key': '<?php echo get_option('ipinsight_api_key'); ?>'
                },
                success: function(job) {
                    updateProgress(job);
                    
                    if (job.status === 'completed' || job.status === 'failed') {
                        clearInterval(progressInterval);
                    }
                }
            });
        };
        
        const progressInterval = setInterval(checkProgress, 2000);
        checkProgress();
    }
    
    function showMaxMindImportProgress(jobIds) {
        const progressHtml = `
            <div class="ipinsight-card">
                <h2><?php _e('MaxMind Import Progress', 'ip-insight'); ?></h2>
                <div class="maxmind-progress-container">
                    <div class="overall-progress">
                        <h3><?php _e('Overall Progress', 'ip-insight'); ?></h3>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 0%"></div>
                        </div>
                        <p class="overall-progress-text"><?php _e('Starting MaxMind import...', 'ip-insight'); ?></p>
                    </div>
                    <div class="jobs-progress">
                        <h3><?php _e('Individual Jobs', 'ip-insight'); ?></h3>
                        <div class="jobs-list"></div>
                    </div>
                </div>
            </div>
        `;
        
        $('#import-progress').html(progressHtml).show();
        
        // Monitor progress for all jobs
        const checkAllProgress = function() {
            let completedJobs = 0;
            let totalProgress = 0;
            
            const promises = jobIds.map(jobId => {
                return $.ajax({
                    url: '<?php echo rest_url('ipinsight/v1/jobs/'); ?>' + jobId,
                    type: 'GET',
                    headers: {
                        'X-API-Key': '<?php echo get_option('ipinsight_api_key'); ?>'
                    }
                });
            });
            
            Promise.all(promises).then(jobs => {
                jobs.forEach((job, index) => {
                    updateJobProgress(job, index);
                    totalProgress += (job.progress || 0);
                    if (job.status === 'completed' || job.status === 'failed') {
                        completedJobs++;
                    }
                });
                
                // Update overall progress
                const overallProgress = Math.round(totalProgress / jobs.length);
                $('#import-progress .overall-progress .progress-fill').css('width', overallProgress + '%');
                
                let overallText = '';
                if (completedJobs === jobs.length) {
                    const failedJobs = jobs.filter(job => job.status === 'failed').length;
                    if (failedJobs === 0) {
                        overallText = '<?php _e('All MaxMind imports completed successfully!', 'ip-insight'); ?>';
                    } else {
                        overallText = `<?php _e('MaxMind import completed with', 'ip-insight'); ?> ${failedJobs} <?php _e('failed jobs', 'ip-insight'); ?>`;
                    }
                    clearInterval(progressInterval);
                } else {
                    overallText = `<?php _e('Processing MaxMind files...', 'ip-insight'); ?> ${overallProgress}%`;
                }
                
                $('#import-progress .overall-progress-text').text(overallText);
            });
        };
        
        const progressInterval = setInterval(checkAllProgress, 3000);
        checkAllProgress();
    }
    
    function updateJobProgress(job, index) {
        const jobId = `job-${job.id}`;
        let $jobItem = $(`#${jobId}`);
        
        if ($jobItem.length === 0) {
            const jobHtml = `
                <div id="${jobId}" class="job-progress-item">
                    <div class="job-header">
                        <strong class="job-name">${job.filename || 'Unknown File'}</strong>
                        <span class="job-status job-status-${job.status}">${job.status}</span>
                    </div>
                    <div class="job-progress-bar">
                        <div class="job-progress-fill" style="width: 0%"></div>
                    </div>
                    <div class="job-details">
                        <span class="job-progress-text"></span>
                        <span class="job-stats"></span>
                    </div>
                </div>
            `;
            $('#import-progress .jobs-list').append(jobHtml);
            $jobItem = $(`#${jobId}`);
        }
        
        // Update job progress
        const progress = job.progress || 0;
        $jobItem.find('.job-progress-fill').css('width', progress + '%');
        $jobItem.find('.job-status').removeClass().addClass(`job-status job-status-${job.status}`).text(job.status);
        
        let statusText = '';
        switch (job.status) {
            case 'pending':
                statusText = '<?php _e('Waiting...', 'ip-insight'); ?>';
                break;
            case 'running':
                statusText = `<?php _e('Processing...', 'ip-insight'); ?> ${progress}%`;
                break;
            case 'completed':
                statusText = '<?php _e('Completed', 'ip-insight'); ?>';
                break;
            case 'failed':
                statusText = '<?php _e('Failed', 'ip-insight'); ?>';
                break;
        }
        
        $jobItem.find('.job-progress-text').text(statusText);
        
        if (job.stats) {
            const statsText = `${job.stats.processed || 0} / ${job.stats.total || 0} <?php _e('records', 'ip-insight'); ?>`;
            $jobItem.find('.job-stats').text(statsText);
        }
    }
    
    function updateProgress(job) {
        const progress = job.progress || 0;
        const status = job.status || 'pending';
        
        $('#import-progress .progress-fill').css('width', progress + '%');
        
        let statusText = '';
        switch (status) {
            case 'pending':
                statusText = '<?php _e('Waiting to start...', 'ip-insight'); ?>';
                break;
            case 'running':
                statusText = `<?php _e('Processing...', 'ip-insight'); ?> ${progress}%`;
                break;
            case 'completed':
                statusText = '<?php _e('Import completed successfully!', 'ip-insight'); ?>';
                break;
            case 'failed':
                statusText = '<?php _e('Import failed:', 'ip-insight'); ?> ' + (job.error || '<?php _e('Unknown error', 'ip-insight'); ?>');
                break;
        }
        
        $('#import-progress .progress-text').text(statusText);
        
        if (job.stats) {
            const statsText = `<?php _e('Processed:', 'ip-insight'); ?> ${job.stats.processed || 0} / ${job.stats.total || 0}`;
            $('#import-progress .progress-stats').text(statsText);
        }
    }
});
</script>