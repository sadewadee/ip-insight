<?php
/**
 * Admin IP Lookup Template
 * 
 * @package IPInsight
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="ipinsight-lookup">
        <!-- Lookup Form -->
        <div class="ipinsight-card">
            <h2><?php _e('IP Address Lookup', 'ip-insight'); ?></h2>
            
            <form id="ipinsight-lookup-form" class="lookup-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="lookup-ip"><?php _e('IP Address', 'ip-insight'); ?></label>
                        <input type="text" id="lookup-ip" name="ip" placeholder="192.168.1.1 or 2001:db8::1" class="regular-text" required>
                        <p class="description"><?php _e('Enter an IPv4 or IPv6 address to lookup.', 'ip-insight'); ?></p>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="lookup-enrich" name="enrich" value="1">
                            <?php _e('Enrich from external providers', 'ip-insight'); ?>
                        </label>
                        <p class="description"><?php _e('Fetch additional data from configured external providers.', 'ip-insight'); ?></p>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <span class="dashicons dashicons-search"></span>
                        <?php _e('Lookup IP', 'ip-insight'); ?>
                    </button>
                    
                    <button type="button" id="clear-results" class="button" style="display: none;">
                        <?php _e('Clear Results', 'ip-insight'); ?>
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Loading Indicator -->
        <div id="lookup-loading" class="ipinsight-loading" style="display: none;">
            <div class="loading-spinner"></div>
            <p><?php _e('Looking up IP address...', 'ip-insight'); ?></p>
        </div>
        
        <!-- Results -->
        <div id="lookup-results" class="lookup-results" style="display: none;">
            <!-- Results will be populated by JavaScript -->
        </div>
        
        <!-- Bulk Lookup -->
        <div class="ipinsight-card">
            <h2><?php _e('Bulk IP Lookup', 'ip-insight'); ?></h2>
            
            <form id="ipinsight-bulk-lookup-form" class="bulk-lookup-form">
                <div class="form-group">
                    <label for="bulk-ips"><?php _e('IP Addresses', 'ip-insight'); ?></label>
                    <textarea id="bulk-ips" name="ips" rows="10" class="large-text" placeholder="192.168.1.1&#10;192.168.1.2&#10;2001:db8::1"></textarea>
                    <p class="description"><?php _e('Enter one IP address per line. Maximum 100 IPs per request.', 'ip-insight'); ?></p>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="bulk-enrich" name="enrich" value="1">
                        <?php _e('Enrich from external providers', 'ip-insight'); ?>
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <span class="dashicons dashicons-search"></span>
                        <?php _e('Bulk Lookup', 'ip-insight'); ?>
                    </button>
                    
                    <button type="button" id="clear-bulk-results" class="button" style="display: none;">
                        <?php _e('Clear Results', 'ip-insight'); ?>
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Bulk Loading -->
        <div id="bulk-loading" class="ipinsight-loading" style="display: none;">
            <div class="loading-spinner"></div>
            <p><?php _e('Processing bulk lookup...', 'ip-insight'); ?></p>
        </div>
        
        <!-- Bulk Results -->
        <div id="bulk-results" class="bulk-results" style="display: none;">
            <!-- Results will be populated by JavaScript -->
        </div>
        
        <!-- Recent Lookups -->
        <div class="ipinsight-card">
            <h2><?php _e('Recent Lookups', 'ip-insight'); ?></h2>
            <div id="recent-lookups">
                <p><?php _e('No recent lookups.', 'ip-insight'); ?></p>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    var recentLookups = JSON.parse(localStorage.getItem('ipinsight_recent_lookups') || '[]');
    
    // Display recent lookups
    function displayRecentLookups() {
        var container = $('#recent-lookups');
        
        if (recentLookups.length === 0) {
            container.html('<p><?php _e('No recent lookups.', 'ip-insight'); ?></p>');
            return;
        }
        
        var html = '<div class="recent-lookups-list">';
        recentLookups.slice(0, 10).forEach(function(lookup) {
            html += '<div class="recent-lookup-item">';
            html += '<span class="lookup-ip">' + lookup.ip + '</span>';
            html += '<span class="lookup-time">' + new Date(lookup.time).toLocaleString() + '</span>';
            html += '<button class="button button-small lookup-again" data-ip="' + lookup.ip + '"><?php _e('Lookup Again', 'ip-insight'); ?></button>';
            html += '</div>';
        });
        html += '</div>';
        
        container.html(html);
    }
    
    // Add to recent lookups
    function addToRecentLookups(ip) {
        recentLookups = recentLookups.filter(function(lookup) {
            return lookup.ip !== ip;
        });
        
        recentLookups.unshift({
            ip: ip,
            time: new Date().toISOString()
        });
        
        if (recentLookups.length > 50) {
            recentLookups = recentLookups.slice(0, 50);
        }
        
        localStorage.setItem('ipinsight_recent_lookups', JSON.stringify(recentLookups));
        displayRecentLookups();
    }
    
    // Single IP lookup
    $('#ipinsight-lookup-form').on('submit', function(e) {
        e.preventDefault();
        
        var ip = $('#lookup-ip').val().trim();
        var enrich = $('#lookup-enrich').is(':checked');
        
        if (!ip) {
            alert('<?php _e('Please enter an IP address.', 'ip-insight'); ?>');
            return;
        }
        
        $('#lookup-loading').show();
        $('#lookup-results').hide();
        
        $.ajax({
            url: ipinsight_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ipinsight_lookup',
                nonce: ipinsight_admin.nonce,
                ip: ip,
                enrich: enrich ? 1 : 0
            },
            success: function(response) {
                $('#lookup-loading').hide();
                
                if (response.success) {
                    displayLookupResults(response.data);
                    addToRecentLookups(ip);
                    $('#clear-results').show();
                } else {
                    alert(response.data || ipinsight_admin.strings.lookup_error);
                }
            },
            error: function() {
                $('#lookup-loading').hide();
                alert(ipinsight_admin.strings.lookup_error);
            }
        });
    });
    
    // Bulk IP lookup
    $('#ipinsight-bulk-lookup-form').on('submit', function(e) {
        e.preventDefault();
        
        var ipsText = $('#bulk-ips').val().trim();
        var enrich = $('#bulk-enrich').is(':checked');
        
        if (!ipsText) {
            alert('<?php _e('Please enter IP addresses.', 'ip-insight'); ?>');
            return;
        }
        
        var ips = ipsText.split('\n').map(function(ip) {
            return ip.trim();
        }).filter(function(ip) {
            return ip.length > 0;
        });
        
        if (ips.length === 0) {
            alert('<?php _e('Please enter valid IP addresses.', 'ip-insight'); ?>');
            return;
        }
        
        if (ips.length > 100) {
            alert('<?php _e('Maximum 100 IP addresses allowed per request.', 'ip-insight'); ?>');
            return;
        }
        
        $('#bulk-loading').show();
        $('#bulk-results').hide();
        
        $.ajax({
            url: '<?php echo rest_url('ipinsight/v1/lookup/bulk'); ?>',
            type: 'POST',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', wp.api.nonce);
            },
            contentType: 'application/json',
            data: JSON.stringify({
                ips: ips,
                enrich: enrich
            }),
            success: function(response) {
                $('#bulk-loading').hide();
                displayBulkResults(response);
                $('#clear-bulk-results').show();
            },
            error: function(xhr) {
                $('#bulk-loading').hide();
                var error = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : ipinsight_admin.strings.lookup_error;
                alert(error);
            }
        });
    });
    
    // Display single lookup results
    function displayLookupResults(data) {
        var html = '<div class="ipinsight-card"><h2><?php _e('Lookup Results', 'ip-insight'); ?></h2>';
        
        html += '<div class="result-grid">';
        
        // Basic Info
        html += '<div class="result-section">';
        html += '<h3><?php _e('Basic Information', 'ip-insight'); ?></h3>';
        html += '<table class="widefat">';
        html += '<tr><td><?php _e('IP Address', 'ip-insight'); ?></td><td>' + data.ip + '</td></tr>';
        html += '<tr><td><?php _e('Version', 'ip-insight'); ?></td><td>IPv' + data.version + '</td></tr>';
        if (data.country) html += '<tr><td><?php _e('Country', 'ip-insight'); ?></td><td>' + data.country + ' (' + (data.country_code || '') + ')</td></tr>';
        if (data.region) html += '<tr><td><?php _e('Region', 'ip-insight'); ?></td><td>' + data.region + ' (' + (data.region_code || '') + ')</td></tr>';
        if (data.city) html += '<tr><td><?php _e('City', 'ip-insight'); ?></td><td>' + data.city + '</td></tr>';
        if (data.timezone) html += '<tr><td><?php _e('Timezone', 'ip-insight'); ?></td><td>' + data.timezone + '</td></tr>';
        html += '</table>';
        html += '</div>';
        
        // Location
        if (data.latitude && data.longitude) {
            html += '<div class="result-section">';
            html += '<h3><?php _e('Location', 'ip-insight'); ?></h3>';
            html += '<table class="widefat">';
            html += '<tr><td><?php _e('Latitude', 'ip-insight'); ?></td><td>' + data.latitude + '</td></tr>';
            html += '<tr><td><?php _e('Longitude', 'ip-insight'); ?></td><td>' + data.longitude + '</td></tr>';
            html += '</table>';
            html += '</div>';
        }
        
        // Network Info
        html += '<div class="result-section">';
        html += '<h3><?php _e('Network Information', 'ip-insight'); ?></h3>';
        html += '<table class="widefat">';
        if (data.isp) html += '<tr><td><?php _e('ISP', 'ip-insight'); ?></td><td>' + data.isp + '</td></tr>';
        if (data.organization) html += '<tr><td><?php _e('Organization', 'ip-insight'); ?></td><td>' + data.organization + '</td></tr>';
        if (data.as_number) html += '<tr><td><?php _e('AS Number', 'ip-insight'); ?></td><td>' + data.as_number + '</td></tr>';
        if (data.as_name) html += '<tr><td><?php _e('AS Name', 'ip-insight'); ?></td><td>' + data.as_name + '</td></tr>';
        html += '</table>';
        html += '</div>';
        
        // Security Info
        if (data.is_mobile !== undefined || data.is_proxy !== undefined || data.is_hosting !== undefined) {
            html += '<div class="result-section">';
            html += '<h3><?php _e('Security Information', 'ip-insight'); ?></h3>';
            html += '<table class="widefat">';
            if (data.is_mobile !== undefined) html += '<tr><td><?php _e('Mobile', 'ip-insight'); ?></td><td>' + (data.is_mobile ? '<?php _e('Yes', 'ip-insight'); ?>' : '<?php _e('No', 'ip-insight'); ?>') + '</td></tr>';
            if (data.is_proxy !== undefined) html += '<tr><td><?php _e('Proxy', 'ip-insight'); ?></td><td>' + (data.is_proxy ? '<?php _e('Yes', 'ip-insight'); ?>' : '<?php _e('No', 'ip-insight'); ?>') + '</td></tr>';
            if (data.is_hosting !== undefined) html += '<tr><td><?php _e('Hosting', 'ip-insight'); ?></td><td>' + (data.is_hosting ? '<?php _e('Yes', 'ip-insight'); ?>' : '<?php _e('No', 'ip-insight'); ?>') + '</td></tr>';
            if (data.threat_level) html += '<tr><td><?php _e('Threat Level', 'ip-insight'); ?></td><td>' + data.threat_level + '</td></tr>';
            html += '</table>';
            html += '</div>';
        }
        
        html += '</div>';
        
        // Metadata
        html += '<div class="result-metadata">';
        if (data.source) html += '<p><strong><?php _e('Source:', 'ip-insight'); ?></strong> ' + data.source + '</p>';
        if (data.last_updated) html += '<p><strong><?php _e('Last Updated:', 'ip-insight'); ?></strong> ' + new Date(data.last_updated * 1000).toLocaleString() + '</p>';
        html += '</div>';
        
        html += '</div>';
        
        $('#lookup-results').html(html).show();
    }
    
    // Display bulk results
    function displayBulkResults(data) {
        var html = '<div class="ipinsight-card"><h2><?php _e('Bulk Lookup Results', 'ip-insight'); ?></h2>';
        
        // Summary
        html += '<div class="bulk-summary">';
        html += '<p><strong><?php _e('Total:', 'ip-insight'); ?></strong> ' + data.total + '</p>';
        html += '<p><strong><?php _e('Successful:', 'ip-insight'); ?></strong> ' + data.successful + '</p>';
        html += '<p><strong><?php _e('Failed:', 'ip-insight'); ?></strong> ' + data.failed + '</p>';
        html += '</div>';
        
        // Results table
        if (Object.keys(data.results).length > 0) {
            html += '<h3><?php _e('Successful Lookups', 'ip-insight'); ?></h3>';
            html += '<table class="widefat">';
            html += '<thead><tr>';
            html += '<th><?php _e('IP Address', 'ip-insight'); ?></th>';
            html += '<th><?php _e('Country', 'ip-insight'); ?></th>';
            html += '<th><?php _e('City', 'ip-insight'); ?></th>';
            html += '<th><?php _e('ISP', 'ip-insight'); ?></th>';
            html += '</tr></thead><tbody>';
            
            Object.keys(data.results).forEach(function(ip) {
                var result = data.results[ip];
                html += '<tr>';
                html += '<td>' + ip + '</td>';
                html += '<td>' + (result.country || '-') + '</td>';
                html += '<td>' + (result.city || '-') + '</td>';
                html += '<td>' + (result.isp || '-') + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table>';
        }
        
        // Errors
        if (Object.keys(data.errors).length > 0) {
            html += '<h3><?php _e('Failed Lookups', 'ip-insight'); ?></h3>';
            html += '<table class="widefat">';
            html += '<thead><tr><th><?php _e('IP Address', 'ip-insight'); ?></th><th><?php _e('Error', 'ip-insight'); ?></th></tr></thead><tbody>';
            
            Object.keys(data.errors).forEach(function(ip) {
                html += '<tr><td>' + ip + '</td><td>' + data.errors[ip] + '</td></tr>';
            });
            
            html += '</tbody></table>';
        }
        
        html += '</div>';
        
        $('#bulk-results').html(html).show();
    }
    
    // Clear results
    $('#clear-results').on('click', function() {
        $('#lookup-results').hide();
        $(this).hide();
        $('#lookup-ip').val('');
        $('#lookup-enrich').prop('checked', false);
    });
    
    $('#clear-bulk-results').on('click', function() {
        $('#bulk-results').hide();
        $(this).hide();
        $('#bulk-ips').val('');
        $('#bulk-enrich').prop('checked', false);
    });
    
    // Lookup again from recent
    $(document).on('click', '.lookup-again', function() {
        var ip = $(this).data('ip');
        $('#lookup-ip').val(ip);
        $('#ipinsight-lookup-form').submit();
    });
    
    // Initialize
    displayRecentLookups();
});
</script>

<style>
.ipinsight-lookup {
    margin-top: 20px;
}

.ipinsight-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 20px;
}

.ipinsight-card h2 {
    margin-top: 0;
    margin-bottom: 15px;
    font-size: 18px;
    color: #23282d;
}

.lookup-form, .bulk-lookup-form {
    max-width: 600px;
}

.form-row {
    display: flex;
    gap: 20px;
    align-items: flex-start;
}

.form-group {
    margin-bottom: 15px;
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
}

.form-actions {
    margin-top: 20px;
}

.form-actions .button {
    margin-right: 10px;
}

.ipinsight-loading {
    text-align: center;
    padding: 40px;
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    margin-bottom: 20px;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #0073aa;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 15px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.result-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.result-section h3 {
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 16px;
    color: #23282d;
}

.result-metadata {
    border-top: 1px solid #ddd;
    padding-top: 15px;
    color: #646970;
    font-size: 14px;
}

.bulk-summary {
    display: flex;
    gap: 30px;
    margin-bottom: 20px;
    padding: 15px;
    background: #f9f9f9;
    border-radius: 4px;
}

.bulk-summary p {
    margin: 0;
}

.recent-lookups-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.recent-lookup-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 10px;
    background: #f9f9f9;
    border-radius: 4px;
}

.lookup-ip {
    font-family: monospace;
    font-weight: 600;
    flex: 1;
}

.lookup-time {
    color: #646970;
    font-size: 14px;
    flex: 1;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
    }
    
    .result-grid {
        grid-template-columns: 1fr;
    }
    
    .bulk-summary {
        flex-direction: column;
        gap: 10px;
    }
    
    .recent-lookup-item {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>