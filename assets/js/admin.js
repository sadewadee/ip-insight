/**
 * IP Insight Admin JavaScript
 * 
 * @package IPInsight
 */

(function($) {
    'use strict';

    // Global variables
    let ipInsight = {
        ajaxUrl: ipinsight_admin.ajax_url,
        nonce: ipinsight_admin.nonce,
        apiUrl: ipinsight_admin.api_url,
        apiKey: ipinsight_admin.api_key,
        currentPage: ipinsight_admin.current_page,
        refreshInterval: null,
        jobCheckInterval: null
    };

    // Initialize when document is ready
    $(document).ready(function() {
        initializeAdmin();
        initializeLookup();
        initializeImport();
        initializeJobs();
        initializeSettings();
        initializeDashboard();
    });

    /**
     * Initialize admin functionality
     */
    function initializeAdmin() {
        // Handle tab switching
        $('.nav-tab').on('click', function(e) {
            // For settings and tools pages, allow normal navigation
            const href = $(this).attr('href');
            if (href && (href.includes('ipinsight-settings') || href.includes('ipinsight-tools'))) {
                return true; // Allow normal navigation
            }
            
            // For other tabs, use AJAX switching
            e.preventDefault();
            const tab = $(this).data('tab');
            if (tab) {
                switchTab(tab);
            }
        });

        // Handle form submissions
        $('.ipinsight-form').on('submit', function(e) {
            e.preventDefault();
            handleFormSubmit($(this));
        });

        // Handle AJAX actions
        $('[data-action]').on('click', function(e) {
            e.preventDefault();
            handleAjaxAction($(this));
        });

        // Auto-refresh dashboard if on dashboard page
        if (ipInsight.currentPage === 'dashboard') {
            startAutoRefresh();
        }
    }

    /**
     * Initialize IP lookup functionality
     */
    function initializeLookup() {
        const $lookupForm = $('#ip-lookup-form');
        const $bulkForm = $('#bulk-lookup-form');
        const $resultsContainer = $('#lookup-results');
        const $recentLookups = $('#recent-lookups');

        // Single IP lookup
        $lookupForm.on('submit', function(e) {
            e.preventDefault();
            const ip = $('#lookup-ip').val().trim();
            if (ip) {
                performLookup(ip, $resultsContainer);
            }
        });

        // Bulk IP lookup
        $bulkForm.on('submit', function(e) {
            e.preventDefault();
            const ips = $('#bulk-ips').val().trim();
            if (ips) {
                performBulkLookup(ips, $resultsContainer);
            }
        });

        // Load recent lookups
        loadRecentLookups($recentLookups);

        // Handle recent lookup clicks
        $recentLookups.on('click', '.recent-lookup-item', function() {
            const ip = $(this).data('ip');
            $('#lookup-ip').val(ip);
            performLookup(ip, $resultsContainer);
        });
    }

    /**
     * Initialize import functionality
     */
    function initializeImport() {
        const $importForm = $('#import-form');
        const $fileInput = $('#import-file');
        const $progressContainer = $('#import-progress');

        $importForm.on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            performImport(formData, $progressContainer);
        });

        // File input validation
        $fileInput.on('change', function() {
            validateImportFile(this);
        });
    }

    /**
     * Initialize job management
     */
    function initializeJobs() {
        const $jobsContainer = $('#jobs-container');
        
        // Load jobs on page load
        if ($jobsContainer.length) {
            loadJobs($jobsContainer);
            startJobMonitoring();
        }

        // Handle job actions
        $jobsContainer.on('click', '[data-job-action]', function(e) {
            e.preventDefault();
            const action = $(this).data('job-action');
            const jobId = $(this).data('job-id');
            handleJobAction(action, jobId);
        });
    }

    /**
     * Initialize settings functionality
     */
    function initializeSettings() {
        // Test provider connections
        $('.test-provider').on('click', function(e) {
            e.preventDefault();
            const provider = $(this).data('provider');
            testProvider(provider, $(this));
        });

        // Reset provider quotas
        $('.reset-quota').on('click', function(e) {
            e.preventDefault();
            const provider = $(this).data('provider');
            resetProviderQuota(provider, $(this));
        });

        // Validate API keys on input
        $('input[name*="api_key"]').on('blur', function() {
            validateApiKey($(this));
        });
    }

    /**
     * Initialize dashboard functionality
     */
    function initializeDashboard() {
        // Refresh dashboard data
        $('.refresh-dashboard').on('click', function(e) {
            e.preventDefault();
            refreshDashboard();
        });

        // Load dashboard widgets
        loadDashboardWidgets();
    }

    /**
     * Perform single IP lookup
     */
    function performLookup(ip, $container) {
        showLoading($container, 'Looking up IP address...');

        $.ajax({
            url: ipInsight.apiUrl + '/lookup/' + encodeURIComponent(ip),
            method: 'GET',
            headers: {
                'X-API-Key': ipInsight.apiKey
            },
            success: function(response) {
                displayLookupResult(response, $container);
                addToRecentLookups(ip);
            },
            error: function(xhr) {
                showError($container, 'Lookup failed: ' + getErrorMessage(xhr));
            }
        });
    }

    /**
     * Perform bulk IP lookup
     */
    function performBulkLookup(ips, $container) {
        const ipList = ips.split(/[\n,;\s]+/).filter(ip => ip.trim());
        
        if (ipList.length === 0) {
            showError($container, 'No valid IP addresses found.');
            return;
        }

        if (ipList.length > 100) {
            showError($container, 'Maximum 100 IP addresses allowed per bulk lookup.');
            return;
        }

        showLoading($container, `Looking up ${ipList.length} IP addresses...`);

        $.ajax({
            url: ipInsight.apiUrl + '/lookup/bulk',
            method: 'POST',
            headers: {
                'X-API-Key': ipInsight.apiKey,
                'Content-Type': 'application/json'
            },
            data: JSON.stringify({ ips: ipList }),
            success: function(response) {
                displayBulkResults(response, $container);
            },
            error: function(xhr) {
                showError($container, 'Bulk lookup failed: ' + getErrorMessage(xhr));
            }
        });
    }

    /**
     * Display single lookup result
     */
    function displayLookupResult(data, $container) {
        const html = `
            <div class="lookup-results">
                <div class="result-grid">
                    <div class="result-section">
                        <h3>Basic Information</h3>
                        <p><strong>IP:</strong> ${data.ip}</p>
                        <p><strong>Type:</strong> ${data.type || 'Unknown'}</p>
                        <p><strong>Country:</strong> ${data.country || 'Unknown'} ${data.country_flag || ''}</p>
                        <p><strong>Region:</strong> ${data.region || 'Unknown'}</p>
                        <p><strong>City:</strong> ${data.city || 'Unknown'}</p>
                    </div>
                    <div class="result-section">
                        <h3>Location</h3>
                        <p><strong>Latitude:</strong> ${data.latitude || 'Unknown'}</p>
                        <p><strong>Longitude:</strong> ${data.longitude || 'Unknown'}</p>
                        <p><strong>Timezone:</strong> ${data.timezone || 'Unknown'}</p>
                        <p><strong>Postal Code:</strong> ${data.postal_code || 'Unknown'}</p>
                    </div>
                    <div class="result-section">
                        <h3>Network</h3>
                        <p><strong>ISP:</strong> ${data.isp || 'Unknown'}</p>
                        <p><strong>Organization:</strong> ${data.organization || 'Unknown'}</p>
                        <p><strong>AS Number:</strong> ${data.as_number || 'Unknown'}</p>
                        <p><strong>AS Name:</strong> ${data.as_name || 'Unknown'}</p>
                    </div>
                    <div class="result-section">
                        <h3>Security</h3>
                        <p><strong>Is Proxy:</strong> ${data.is_proxy ? 'Yes' : 'No'}</p>
                        <p><strong>Is VPN:</strong> ${data.is_vpn ? 'Yes' : 'No'}</p>
                        <p><strong>Is Tor:</strong> ${data.is_tor ? 'Yes' : 'No'}</p>
                        <p><strong>Is Hosting:</strong> ${data.is_hosting ? 'Yes' : 'No'}</p>
                    </div>
                </div>
                <div class="result-metadata">
                    <p><strong>Source:</strong> ${data.source || 'Unknown'}</p>
                    <p><strong>Last Updated:</strong> ${data.last_updated || 'Unknown'}</p>
                    <p><strong>Cache Status:</strong> ${data.from_cache ? 'Cached' : 'Fresh'}</p>
                </div>
            </div>
        `;
        $container.html(html);
    }

    /**
     * Display bulk lookup results
     */
    function displayBulkResults(data, $container) {
        const results = data.results || [];
        const summary = data.summary || {};

        let html = `
            <div class="bulk-results">
                <div class="bulk-summary">
                    <p>Total: ${summary.total || 0}</p>
                    <p>Successful: ${summary.successful || 0}</p>
                    <p>Failed: ${summary.failed || 0}</p>
                    <p>From Cache: ${summary.from_cache || 0}</p>
                </div>
                <div class="ipinsight-table-container">
                    <table class="ipinsight-table">
                        <thead>
                            <tr>
                                <th>IP Address</th>
                                <th>Country</th>
                                <th>Region</th>
                                <th>City</th>
                                <th>ISP</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
        `;

        results.forEach(function(result) {
            const status = result.error ? 'Error' : 'Success';
            const statusClass = result.error ? 'status-error' : 'status-success';
            
            html += `
                <tr>
                    <td><code>${result.ip}</code></td>
                    <td>${result.country || '-'} ${result.country_flag || ''}</td>
                    <td>${result.region || '-'}</td>
                    <td>${result.city || '-'}</td>
                    <td>${result.isp || '-'}</td>
                    <td><span class="status-indicator ${statusClass}">${status}</span></td>
                </tr>
            `;
        });

        html += `
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        $container.html(html);
    }

    /**
     * Perform data import
     */
    function performImport(formData, $container) {
        showLoading($container, 'Uploading and processing file...');

        $.ajax({
            url: ipInsight.ajaxUrl,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showImportProgress(response.data.job_id, $container);
                } else {
                    showError($container, response.data.message || 'Import failed');
                }
            },
            error: function(xhr) {
                showError($container, 'Import failed: ' + getErrorMessage(xhr));
            }
        });
    }

    /**
     * Show import progress
     */
    function showImportProgress(jobId, $container) {
        const html = `
            <div class="import-progress">
                <h4>Import in Progress</h4>
                <div class="import-progress-bar">
                    <div class="import-progress-fill" style="width: 0%"></div>
                </div>
                <p class="progress-text">Initializing...</p>
                <p class="progress-stats"></p>
            </div>
        `;
        $container.html(html);

        // Start monitoring progress
        monitorImportProgress(jobId, $container);
    }

    /**
     * Monitor import progress
     */
    function monitorImportProgress(jobId, $container) {
        const checkProgress = function() {
            $.ajax({
                url: ipInsight.apiUrl + '/jobs/' + jobId,
                method: 'GET',
                headers: {
                    'X-API-Key': ipInsight.apiKey
                },
                success: function(response) {
                    updateImportProgress(response, $container);
                    
                    if (response.status === 'completed' || response.status === 'failed') {
                        clearInterval(progressInterval);
                    }
                },
                error: function() {
                    clearInterval(progressInterval);
                    showError($container, 'Failed to check import progress');
                }
            });
        };

        const progressInterval = setInterval(checkProgress, 2000);
        checkProgress(); // Initial check
    }

    /**
     * Update import progress display
     */
    function updateImportProgress(job, $container) {
        const progress = job.progress || 0;
        const status = job.status || 'pending';
        const stats = job.stats || {};

        $container.find('.import-progress-fill').css('width', progress + '%');
        $container.find('.progress-text').text(getProgressText(status, progress));
        
        if (stats.processed || stats.total) {
            const statsText = `Processed: ${stats.processed || 0} / ${stats.total || 0}`;
            $container.find('.progress-stats').text(statsText);
        }

        if (status === 'completed') {
            $container.find('.import-progress').addClass('completed');
            $container.find('.progress-text').text('Import completed successfully!');
        } else if (status === 'failed') {
            $container.find('.import-progress').addClass('failed');
            $container.find('.progress-text').text('Import failed: ' + (job.error || 'Unknown error'));
        }
    }

    /**
     * Load and display jobs
     */
    function loadJobs($container) {
        showLoading($container, 'Loading jobs...');

        $.ajax({
            url: ipInsight.apiUrl + '/jobs',
            method: 'GET',
            headers: {
                'X-API-Key': ipInsight.apiKey
            },
            success: function(response) {
                displayJobs(response.jobs || [], $container);
            },
            error: function(xhr) {
                showError($container, 'Failed to load jobs: ' + getErrorMessage(xhr));
            }
        });
    }

    /**
     * Display jobs list
     */
    function displayJobs(jobs, $container) {
        if (jobs.length === 0) {
            $container.html('<p>No background jobs found.</p>');
            return;
        }

        let html = `
            <div class="ipinsight-table-container">
                <table class="ipinsight-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        jobs.forEach(function(job) {
            const statusClass = 'job-status-' + job.status;
            const progress = job.progress || 0;
            
            html += `
                <tr>
                    <td>${job.id}</td>
                    <td>${job.type}</td>
                    <td><span class="job-status ${statusClass}">${job.status}</span></td>
                    <td>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${progress}%"></div>
                        </div>
                        ${progress}%
                    </td>
                    <td>${formatDate(job.created_at)}</td>
                    <td>
                        ${job.status === 'running' || job.status === 'pending' ? 
                            `<button class="button button-small" data-job-action="cancel" data-job-id="${job.id}">Cancel</button>` : 
                            `<button class="button button-small" data-job-action="view" data-job-id="${job.id}">View</button>`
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

    /**
     * Handle job actions
     */
    function handleJobAction(action, jobId) {
        if (action === 'cancel') {
            if (confirm('Are you sure you want to cancel this job?')) {
                cancelJob(jobId);
            }
        } else if (action === 'view') {
            viewJob(jobId);
        }
    }

    /**
     * Cancel a job
     */
    function cancelJob(jobId) {
        $.ajax({
            url: ipInsight.apiUrl + '/jobs/' + jobId + '/cancel',
            method: 'POST',
            headers: {
                'X-API-Key': ipInsight.apiKey
            },
            success: function(response) {
                if (response.success) {
                    showNotice('Job cancelled successfully', 'success');
                    loadJobs($('#jobs-container'));
                } else {
                    showNotice('Failed to cancel job: ' + response.message, 'error');
                }
            },
            error: function(xhr) {
                showNotice('Failed to cancel job: ' + getErrorMessage(xhr), 'error');
            }
        });
    }

    /**
     * Test provider connection
     */
    function testProvider(provider, $button) {
        const originalText = $button.text();
        $button.text('Testing...').prop('disabled', true);

        $.ajax({
            url: ipInsight.ajaxUrl,
            method: 'POST',
            data: {
                action: 'ipinsight_test_provider',
                provider: provider,
                nonce: ipInsight.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice('Provider test successful', 'success');
                } else {
                    showNotice('Provider test failed: ' + response.data.message, 'error');
                }
            },
            error: function(xhr) {
                showNotice('Provider test failed: ' + getErrorMessage(xhr), 'error');
            },
            complete: function() {
                $button.text(originalText).prop('disabled', false);
            }
        });
    }

    /**
     * Load recent lookups
     */
    function loadRecentLookups($container) {
        const recent = getRecentLookupsFromStorage();
        if (recent.length === 0) {
            $container.html('<p>No recent lookups found.</p>');
            return;
        }

        let html = '<div class="recent-lookups-list">';
        recent.forEach(function(lookup) {
            html += `
                <div class="recent-lookup-item" data-ip="${lookup.ip}">
                    <div class="lookup-ip">${lookup.ip}</div>
                    <div class="lookup-time">${formatDate(lookup.timestamp)}</div>
                </div>
            `;
        });
        html += '</div>';
        
        $container.html(html);
    }

    /**
     * Add IP to recent lookups
     */
    function addToRecentLookups(ip) {
        let recent = getRecentLookupsFromStorage();
        
        // Remove if already exists
        recent = recent.filter(item => item.ip !== ip);
        
        // Add to beginning
        recent.unshift({
            ip: ip,
            timestamp: new Date().toISOString()
        });
        
        // Keep only last 10
        recent = recent.slice(0, 10);
        
        localStorage.setItem('ipinsight_recent_lookups', JSON.stringify(recent));
        
        // Update display
        loadRecentLookups($('#recent-lookups'));
    }

    /**
     * Get recent lookups from localStorage
     */
    function getRecentLookupsFromStorage() {
        try {
            const stored = localStorage.getItem('ipinsight_recent_lookups');
            return stored ? JSON.parse(stored) : [];
        } catch (e) {
            return [];
        }
    }

    /**
     * Start auto-refresh for dashboard
     */
    function startAutoRefresh() {
        ipInsight.refreshInterval = setInterval(function() {
            refreshDashboard();
        }, 30000); // Refresh every 30 seconds
    }

    /**
     * Start job monitoring
     */
    function startJobMonitoring() {
        ipInsight.jobCheckInterval = setInterval(function() {
            loadJobs($('#jobs-container'));
        }, 5000); // Check every 5 seconds
    }

    /**
     * Refresh dashboard data
     */
    function refreshDashboard() {
        loadDashboardWidgets();
    }

    /**
     * Load dashboard widgets
     */
    function loadDashboardWidgets() {
        $.ajax({
            url: ipInsight.ajaxUrl,
            method: 'POST',
            data: {
                action: 'ipinsight_get_dashboard_data',
                nonce: ipInsight.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateDashboardWidgets(response.data);
                }
            }
        });
    }

    /**
     * Update dashboard widgets
     */
    function updateDashboardWidgets(data) {
        // Update statistics
        if (data.stats) {
            $('.widget-total-records h3').text(formatNumber(data.stats.total_records));
            $('.widget-ipv4-count h3').text(formatNumber(data.stats.ipv4_count));
            $('.widget-ipv6-count h3').text(formatNumber(data.stats.ipv6_count));
            $('.widget-enriched-count h3').text(formatNumber(data.stats.enriched_count));
        }

        // Update provider status
        if (data.providers) {
            updateProviderStatus(data.providers);
        }

        // Update activity
        if (data.activity) {
            updateActivityStats(data.activity);
        }
    }

    /**
     * Utility functions
     */
    function showLoading($container, message) {
        const html = `
            <div class="ipinsight-loading">
                <div class="loading-spinner"></div>
                <p>${message || 'Loading...'}</p>
            </div>
        `;
        $container.html(html);
    }

    function showError($container, message) {
        const html = `<div class="ipinsight-error">${message}</div>`;
        $container.html(html);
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
        return xhr.statusText || 'Unknown error';
    }

    function formatNumber(num) {
        return new Intl.NumberFormat().format(num || 0);
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString();
    }

    function getProgressText(status, progress) {
        switch (status) {
            case 'pending':
                return 'Waiting to start...';
            case 'running':
                return `Processing... ${progress}%`;
            case 'completed':
                return 'Completed successfully!';
            case 'failed':
                return 'Failed';
            case 'cancelled':
                return 'Cancelled';
            default:
                return 'Unknown status';
        }
    }

    function switchTab(tab) {
        $('.nav-tab').removeClass('nav-tab-active');
        $('.nav-tab[data-tab="' + tab + '"]').addClass('nav-tab-active');
        
        $('.tab-content').hide();
        $('#tab-' + tab).show();
    }

    function handleFormSubmit($form) {
        const action = $form.data('action');
        const formData = new FormData($form[0]);
        
        // Add common data
        formData.append('action', action);
        formData.append('nonce', ipInsight.nonce);
        
        $.ajax({
            url: ipInsight.ajaxUrl,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message || 'Operation completed successfully', 'success');
                } else {
                    showNotice(response.data.message || 'Operation failed', 'error');
                }
            },
            error: function(xhr) {
                showNotice('Operation failed: ' + getErrorMessage(xhr), 'error');
            }
        });
    }

    function handleAjaxAction($element) {
        const action = $element.data('action');
        const data = $element.data();
        
        $.ajax({
            url: ipInsight.ajaxUrl,
            method: 'POST',
            data: {
                action: 'ipinsight_' + action,
                nonce: ipInsight.nonce,
                ...data
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message || 'Action completed successfully', 'success');
                } else {
                    showNotice(response.data.message || 'Action failed', 'error');
                }
            },
            error: function(xhr) {
                showNotice('Action failed: ' + getErrorMessage(xhr), 'error');
            }
        });
    }

    function validateImportFile(input) {
        const file = input.files[0];
        if (!file) return;
        
        const allowedTypes = ['text/csv', 'application/csv'];
        const maxSize = 50 * 1024 * 1024; // 50MB
        
        if (!allowedTypes.includes(file.type) && !file.name.endsWith('.csv')) {
            showNotice('Please select a CSV file', 'error');
            input.value = '';
            return false;
        }
        
        if (file.size > maxSize) {
            showNotice('File size must be less than 50MB', 'error');
            input.value = '';
            return false;
        }
        
        return true;
    }

    function validateApiKey($input) {
        const value = $input.val().trim();
        const provider = $input.attr('name').replace('_api_key', '');
        
        if (!value) return;
        
        // Basic validation based on provider
        let isValid = true;
        let message = '';
        
        switch (provider) {
            case 'maxmind':
                if (!/^[A-Za-z0-9]{16}$/.test(value)) {
                    isValid = false;
                    message = 'MaxMind license key should be 16 characters';
                }
                break;
            case 'ipapi':
                if (!/^[a-f0-9]{32}$/.test(value)) {
                    isValid = false;
                    message = 'IP-API key should be 32 hexadecimal characters';
                }
                break;
        }
        
        if (!isValid) {
            $input.addClass('error');
            showNotice(message, 'warning');
        } else {
            $input.removeClass('error');
        }
    }

    // Cleanup on page unload
    $(window).on('beforeunload', function() {
        if (ipInsight.refreshInterval) {
            clearInterval(ipInsight.refreshInterval);
        }
        if (ipInsight.jobCheckInterval) {
            clearInterval(ipInsight.jobCheckInterval);
        }
    });

})(jQuery);