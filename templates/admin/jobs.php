<?php
/**
 * Admin Jobs Template
 * 
 * @package IPInsight
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap ipinsight-admin">
    <h1><?php _e('Background Jobs', 'ip-insight'); ?></h1>
    
    <div class="ipinsight-card">
        <h2><?php _e('Job Queue Status', 'ip-insight'); ?></h2>
        <div id="job-queue-status">
            <?php
            $queue_status = $this->get_job_queue_status();
            if ($queue_status) :
            ?>
            <div class="queue-stats">
                <div class="stat-item">
                    <h3><?php echo number_format($queue_status['total']); ?></h3>
                    <p><?php _e('Total Jobs', 'ip-insight'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo number_format($queue_status['pending']); ?></h3>
                    <p><?php _e('Pending', 'ip-insight'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo number_format($queue_status['running']); ?></h3>
                    <p><?php _e('Running', 'ip-insight'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo number_format($queue_status['completed']); ?></h3>
                    <p><?php _e('Completed', 'ip-insight'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo number_format($queue_status['failed']); ?></h3>
                    <p><?php _e('Failed', 'ip-insight'); ?></p>
                </div>
            </div>
            <?php else : ?>
            <p><?php _e('No job queue information available.', 'ip-insight'); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="queue-actions">
            <button type="button" class="button" data-action="refresh_jobs">
                <span class="dashicons dashicons-update"></span>
                <?php _e('Refresh', 'ip-insight'); ?>
            </button>
            <button type="button" class="button" data-action="clear_completed_jobs">
                <span class="dashicons dashicons-trash"></span>
                <?php _e('Clear Completed', 'ip-insight'); ?>
            </button>
            <button type="button" class="button button-secondary" data-action="test_cron">
                <span class="dashicons dashicons-clock"></span>
                <?php _e('Test Cron', 'ip-insight'); ?>
            </button>
        </div>
    </div>
    
    <!-- Job Filters -->
    <div class="ipinsight-card">
        <h2><?php _e('Filter Jobs', 'ip-insight'); ?></h2>
        <div class="job-filters">
            <div class="filter-group">
                <label for="filter-status"><?php _e('Status:', 'ip-insight'); ?></label>
                <select id="filter-status">
                    <option value=""><?php _e('All Statuses', 'ip-insight'); ?></option>
                    <option value="pending"><?php _e('Pending', 'ip-insight'); ?></option>
                    <option value="running"><?php _e('Running', 'ip-insight'); ?></option>
                    <option value="completed"><?php _e('Completed', 'ip-insight'); ?></option>
                    <option value="failed"><?php _e('Failed', 'ip-insight'); ?></option>
                    <option value="cancelled"><?php _e('Cancelled', 'ip-insight'); ?></option>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="filter-type"><?php _e('Type:', 'ip-insight'); ?></label>
                <select id="filter-type">
                    <option value=""><?php _e('All Types', 'ip-insight'); ?></option>
                    <option value="import"><?php _e('Import', 'ip-insight'); ?></option>
                    <option value="enrichment"><?php _e('Enrichment', 'ip-insight'); ?></option>
                    <option value="cleanup"><?php _e('Cleanup', 'ip-insight'); ?></option>
                    <option value="refresh"><?php _e('Refresh', 'ip-insight'); ?></option>
                    <option value="maintenance"><?php _e('Maintenance', 'ip-insight'); ?></option>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="filter-date"><?php _e('Date Range:', 'ip-insight'); ?></label>
                <select id="filter-date">
                    <option value=""><?php _e('All Time', 'ip-insight'); ?></option>
                    <option value="today"><?php _e('Today', 'ip-insight'); ?></option>
                    <option value="yesterday"><?php _e('Yesterday', 'ip-insight'); ?></option>
                    <option value="week"><?php _e('This Week', 'ip-insight'); ?></option>
                    <option value="month"><?php _e('This Month', 'ip-insight'); ?></option>
                </select>
            </div>
            
            <div class="filter-actions">
                <button type="button" class="button" id="apply-filters">
                    <?php _e('Apply Filters', 'ip-insight'); ?>
                </button>
                <button type="button" class="button" id="clear-filters">
                    <?php _e('Clear', 'ip-insight'); ?>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Jobs List -->
    <div class="ipinsight-card">
        <h2><?php _e('Jobs List', 'ip-insight'); ?></h2>
        <div id="jobs-container">
            <!-- Jobs will be loaded here via AJAX -->
        </div>
    </div>
    
    <!-- Cron Status -->
    <div class="ipinsight-dashboard-grid">
        <div class="ipinsight-card">
            <h2><?php _e('Cron Status', 'ip-insight'); ?></h2>
            <div id="cron-status">
                <?php
                $cron_status = $this->get_cron_status();
                if ($cron_status) :
                ?>
                <div class="cron-info">
                    <div class="cron-item">
                        <span class="cron-label"><?php _e('WordPress Cron:', 'ip-insight'); ?></span>
                        <span class="status-indicator <?php echo $cron_status['wp_cron'] ? 'status-enabled' : 'status-disabled'; ?>">
                            <?php echo $cron_status['wp_cron'] ? __('Enabled', 'ip-insight') : __('Disabled', 'ip-insight'); ?>
                        </span>
                    </div>
                    
                    <div class="cron-item">
                        <span class="cron-label"><?php _e('Plugin Cron Jobs:', 'ip-insight'); ?></span>
                        <span class="status-indicator <?php echo $cron_status['plugin_crons'] ? 'status-enabled' : 'status-disabled'; ?>">
                            <?php echo $cron_status['plugin_crons'] ? __('Active', 'ip-insight') : __('Inactive', 'ip-insight'); ?>
                        </span>
                    </div>
                    
                    <div class="cron-item">
                        <span class="cron-label"><?php _e('Last Cron Run:', 'ip-insight'); ?></span>
                        <span class="cron-value">
                            <?php echo $cron_status['last_run'] ? esc_html($cron_status['last_run']) : __('Never', 'ip-insight'); ?>
                        </span>
                    </div>
                    
                    <div class="cron-item">
                        <span class="cron-label"><?php _e('Next Scheduled:', 'ip-insight'); ?></span>
                        <span class="cron-value">
                            <?php echo $cron_status['next_run'] ? esc_html($cron_status['next_run']) : __('Not scheduled', 'ip-insight'); ?>
                        </span>
                    </div>
                </div>
                
                <?php if (!$cron_status['wp_cron']) : ?>
                <div class="cron-warning">
                    <p><strong><?php _e('Warning:', 'ip-insight'); ?></strong> <?php _e('WordPress cron is disabled. Background jobs may not run automatically.', 'ip-insight'); ?></p>
                    <p><?php _e('To enable automatic job processing, ensure DISABLE_WP_CRON is not set to true in wp-config.php.', 'ip-insight'); ?></p>
                </div>
                <?php endif; ?>
                
                <?php else : ?>
                <p><?php _e('Cron status information is not available.', 'ip-insight'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="ipinsight-card">
            <h2><?php _e('Scheduled Jobs', 'ip-insight'); ?></h2>
            <div id="scheduled-jobs">
                <?php
                $scheduled_jobs = $this->get_scheduled_jobs();
                if ($scheduled_jobs) :
                ?>
                <div class="scheduled-jobs-list">
                    <?php foreach ($scheduled_jobs as $job) : ?>
                    <div class="scheduled-job-item">
                        <div class="job-name">
                            <strong><?php echo esc_html($job['name']); ?></strong>
                            <span class="job-hook"><?php echo esc_html($job['hook']); ?></span>
                        </div>
                        <div class="job-schedule">
                            <span class="schedule-interval"><?php echo esc_html($job['interval']); ?></span>
                            <span class="next-run"><?php echo esc_html($job['next_run']); ?></span>
                        </div>
                        <div class="job-actions">
                            <button type="button" class="button button-small" data-action="trigger_job" data-hook="<?php echo esc_attr($job['hook']); ?>">
                                <?php _e('Run Now', 'ip-insight'); ?>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else : ?>
                <p><?php _e('No scheduled jobs found.', 'ip-insight'); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Job Details Modal -->
    <div id="job-details-modal" class="job-modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php _e('Job Details', 'ip-insight'); ?></h3>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <!-- Job details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="button" id="close-modal"><?php _e('Close', 'ip-insight'); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
.queue-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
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

.queue-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.job-filters {
    display: flex;
    gap: 20px;
    align-items: flex-end;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.filter-group label {
    font-weight: 600;
    color: #23282d;
}

.filter-group select {
    min-width: 150px;
}

.filter-actions {
    display: flex;
    gap: 10px;
}

.cron-info {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.cron-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.cron-item:last-child {
    border-bottom: none;
}

.cron-label {
    font-weight: 600;
    color: #23282d;
}

.cron-value {
    color: #646970;
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
    font-size: 13px;
}

.cron-warning {
    margin-top: 15px;
    padding: 12px;
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 4px;
    color: #856404;
}

.cron-warning p {
    margin: 0 0 8px;
    line-height: 1.5;
}

.cron-warning p:last-child {
    margin-bottom: 0;
}

.scheduled-jobs-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.scheduled-job-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px;
    background: #f9f9f9;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
    gap: 15px;
}

.job-name {
    flex: 1;
}

.job-name strong {
    display: block;
    color: #23282d;
    margin-bottom: 3px;
}

.job-hook {
    color: #646970;
    font-size: 13px;
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
}

.job-schedule {
    text-align: center;
    flex: 1;
}

.schedule-interval {
    display: block;
    font-weight: 600;
    color: #0073aa;
    margin-bottom: 3px;
}

.next-run {
    color: #646970;
    font-size: 13px;
}

.job-actions {
    flex-shrink: 0;
}

.job-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: #fff;
    border-radius: 4px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    max-width: 600px;
    width: 90%;
    max-height: 80%;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #ddd;
    background: #f9f9f9;
}

.modal-header h3 {
    margin: 0;
    color: #23282d;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    color: #000;
}

.modal-body {
    padding: 20px;
    overflow-y: auto;
    flex: 1;
}

.modal-footer {
    padding: 15px 20px;
    border-top: 1px solid #ddd;
    background: #f9f9f9;
    text-align: right;
}

@media (max-width: 768px) {
    .queue-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .job-filters {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .filter-group select {
        min-width: auto;
        width: 100%;
    }
    
    .filter-actions {
        width: 100%;
    }
    
    .filter-actions .button {
        flex: 1;
    }
    
    .scheduled-job-item {
        flex-direction: column;
        align-items: stretch;
        text-align: center;
    }
    
    .job-schedule {
        text-align: center;
    }
    
    .modal-content {
        width: 95%;
        max-height: 90%;
    }
}

@media (max-width: 480px) {
    .queue-stats {
        grid-template-columns: 1fr;
    }
    
    .queue-actions {
        flex-direction: column;
    }
    
    .queue-actions .button {
        width: 100%;
    }
    
    .cron-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    let jobsTable;
    let refreshInterval;
    
    // Initialize
    loadJobs();
    startAutoRefresh();
    
    // Filter handlers
    $('#apply-filters').on('click', function() {
        loadJobs();
    });
    
    $('#clear-filters').on('click', function() {
        $('#filter-status, #filter-type, #filter-date').val('');
        loadJobs();
    });
    
    // Action handlers
    $('[data-action]').on('click', function(e) {
        e.preventDefault();
        const action = $(this).data('action');
        handleAction(action, $(this));
    });
    
    // Job actions
    $(document).on('click', '[data-job-action]', function(e) {
        e.preventDefault();
        const action = $(this).data('job-action');
        const jobId = $(this).data('job-id');
        handleJobAction(action, jobId, $(this));
    });
    
    // Modal handlers
    $('#close-modal, .modal-close').on('click', function() {
        $('#job-details-modal').hide();
    });
    
    $(document).on('click', '.job-modal', function(e) {
        if (e.target === this) {
            $(this).hide();
        }
    });
    
    function loadJobs() {
        const filters = {
            status: $('#filter-status').val(),
            type: $('#filter-type').val(),
            date: $('#filter-date').val()
        };
        
        showLoading($('#jobs-container'));
        
        $.ajax({
            url: '<?php echo rest_url('ipinsight/v1/jobs'); ?>',
            type: 'GET',
            headers: {
                'X-API-Key': '<?php echo get_option('ipinsight_api_key'); ?>'
            },
            data: filters,
            success: function(response) {
                displayJobs(response.jobs || []);
            },
            error: function(xhr) {
                showError($('#jobs-container'), 'Failed to load jobs: ' + getErrorMessage(xhr));
            }
        });
    }
    
    function displayJobs(jobs) {
        const $container = $('#jobs-container');
        
        if (jobs.length === 0) {
            $container.html('<p><?php _e('No jobs found matching the current filters.', 'ip-insight'); ?></p>');
            return;
        }
        
        let html = `
            <div class="ipinsight-table-container">
                <table class="ipinsight-table">
                    <thead>
                        <tr>
                            <th><?php _e('ID', 'ip-insight'); ?></th>
                            <th><?php _e('Type', 'ip-insight'); ?></th>
                            <th><?php _e('Status', 'ip-insight'); ?></th>
                            <th><?php _e('Progress', 'ip-insight'); ?></th>
                            <th><?php _e('Created', 'ip-insight'); ?></th>
                            <th><?php _e('Updated', 'ip-insight'); ?></th>
                            <th><?php _e('Actions', 'ip-insight'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        jobs.forEach(function(job) {
            const statusClass = 'job-status-' + job.status;
            const progress = job.progress || 0;
            
            html += `
                <tr>
                    <td><code>${job.id}</code></td>
                    <td>${job.type}</td>
                    <td><span class="job-status ${statusClass}">${job.status}</span></td>
                    <td>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${progress}%"></div>
                        </div>
                        ${progress}%
                    </td>
                    <td>${formatDate(job.created_at)}</td>
                    <td>${formatDate(job.updated_at)}</td>
                    <td>
                        <button class="button button-small" data-job-action="view" data-job-id="${job.id}">
                            <?php _e('View', 'ip-insight'); ?>
                        </button>
                        ${(job.status === 'running' || job.status === 'pending') ? 
                            `<button class="button button-small" data-job-action="cancel" data-job-id="${job.id}">
                                <?php _e('Cancel', 'ip-insight'); ?>
                            </button>` : ''
                        }
                    </td>
                </tr>
            `;
        });
        
        html += `
                    </tbody>
                </table>
            </div>
        `;
        
        $container.html(html);
    }
    
    function handleAction(action, $button) {
        const originalText = $button.text();
        $button.prop('disabled', true).text('<?php _e('Processing...', 'ip-insight'); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ipinsight_' + action,
                nonce: '<?php echo wp_create_nonce('ipinsight_admin'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message || '<?php _e('Action completed successfully', 'ip-insight'); ?>', 'success');
                    
                    if (action === 'refresh_jobs') {
                        loadJobs();
                    }
                } else {
                    showNotice(response.data.message || '<?php _e('Action failed', 'ip-insight'); ?>', 'error');
                }
            },
            error: function(xhr) {
                showNotice('<?php _e('Action failed:', 'ip-insight'); ?> ' + getErrorMessage(xhr), 'error');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    }
    
    function handleJobAction(action, jobId, $button) {
        if (action === 'view') {
            viewJobDetails(jobId);
        } else if (action === 'cancel') {
            if (confirm('<?php _e('Are you sure you want to cancel this job?', 'ip-insight'); ?>')) {
                cancelJob(jobId, $button);
            }
        }
    }
    
    function viewJobDetails(jobId) {
        const $modal = $('#job-details-modal');
        const $body = $modal.find('.modal-body');
        
        showLoading($body);
        $modal.show();
        
        $.ajax({
            url: '<?php echo rest_url('ipinsight/v1/jobs/'); ?>' + jobId,
            type: 'GET',
            headers: {
                'X-API-Key': '<?php echo get_option('ipinsight_api_key'); ?>'
            },
            success: function(job) {
                displayJobDetails(job, $body);
            },
            error: function(xhr) {
                showError($body, '<?php _e('Failed to load job details:', 'ip-insight'); ?> ' + getErrorMessage(xhr));
            }
        });
    }
    
    function displayJobDetails(job, $container) {
        const html = `
            <div class="job-details">
                <div class="detail-row">
                    <strong><?php _e('Job ID:', 'ip-insight'); ?></strong>
                    <code>${job.id}</code>
                </div>
                <div class="detail-row">
                    <strong><?php _e('Type:', 'ip-insight'); ?></strong>
                    ${job.type}
                </div>
                <div class="detail-row">
                    <strong><?php _e('Status:', 'ip-insight'); ?></strong>
                    <span class="job-status job-status-${job.status}">${job.status}</span>
                </div>
                <div class="detail-row">
                    <strong><?php _e('Progress:', 'ip-insight'); ?></strong>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: ${job.progress || 0}%"></div>
                    </div>
                    ${job.progress || 0}%
                </div>
                <div class="detail-row">
                    <strong><?php _e('Created:', 'ip-insight'); ?></strong>
                    ${formatDate(job.created_at)}
                </div>
                <div class="detail-row">
                    <strong><?php _e('Updated:', 'ip-insight'); ?></strong>
                    ${formatDate(job.updated_at)}
                </div>
                ${job.error ? `
                <div class="detail-row">
                    <strong><?php _e('Error:', 'ip-insight'); ?></strong>
                    <div class="error-message">${job.error}</div>
                </div>
                ` : ''}
                ${job.stats ? `
                <div class="detail-row">
                    <strong><?php _e('Statistics:', 'ip-insight'); ?></strong>
                    <div class="job-stats">
                        ${Object.entries(job.stats).map(([key, value]) => 
                            `<div><span>${key}:</span> <span>${value}</span></div>`
                        ).join('')}
                    </div>
                </div>
                ` : ''}
                ${job.data ? `
                <div class="detail-row">
                    <strong><?php _e('Data:', 'ip-insight'); ?></strong>
                    <pre class="job-data">${JSON.stringify(job.data, null, 2)}</pre>
                </div>
                ` : ''}
            </div>
        `;
        
        $container.html(html);
    }
    
    function cancelJob(jobId, $button) {
        const originalText = $button.text();
        $button.prop('disabled', true).text('<?php _e('Cancelling...', 'ip-insight'); ?>');
        
        $.ajax({
            url: '<?php echo rest_url('ipinsight/v1/jobs/'); ?>' + jobId + '/cancel',
            type: 'POST',
            headers: {
                'X-API-Key': '<?php echo get_option('ipinsight_api_key'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    showNotice('<?php _e('Job cancelled successfully', 'ip-insight'); ?>', 'success');
                    loadJobs();
                } else {
                    showNotice('<?php _e('Failed to cancel job:', 'ip-insight'); ?> ' + response.message, 'error');
                }
            },
            error: function(xhr) {
                showNotice('<?php _e('Failed to cancel job:', 'ip-insight'); ?> ' + getErrorMessage(xhr), 'error');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    }
    
    function startAutoRefresh() {
        refreshInterval = setInterval(function() {
            loadJobs();
        }, 10000); // Refresh every 10 seconds
    }
    
    function showLoading($container) {
        $container.html(`
            <div class="ipinsight-loading">
                <div class="loading-spinner"></div>
                <p><?php _e('Loading...', 'ip-insight'); ?></p>
            </div>
        `);
    }
    
    function showError($container, message) {
        $container.html(`<div class="ipinsight-error">${message}</div>`);
    }
    
    function showNotice(message, type) {
        const $notice = $(`<div class="notice notice-${type} is-dismissible"><p>${message}</p></div>`);
        $('.wrap h1').after($notice);
        
        setTimeout(function() {
            $notice.fadeOut();
        }, 5000);
    }
    
    function getErrorMessage(xhr) {
        if (xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        return xhr.statusText || '<?php _e('Unknown error', 'ip-insight'); ?>';
    }
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString();
    }
    
    // Cleanup on page unload
    $(window).on('beforeunload', function() {
        if (refreshInterval) {
            clearInterval(refreshInterval);
        }
    });
});
</script>