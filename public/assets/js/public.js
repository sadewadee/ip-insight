/**
 * IP Insight Public JavaScript
 * 
 * @package IPInsight
 */

(function($) {
    'use strict';
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        initIPLookupForms();
        initTooltips();
        initCopyButtons();
    });
    
    /**
     * Initialize IP lookup forms
     */
    function initIPLookupForms() {
        $('.ip-lookup-form').on('submit', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $input = $form.find('.ip-input');
            const $button = $form.find('.ip-lookup-btn');
            const $results = $form.closest('.ip-insight-lookup-form').find('.ip-lookup-results');
            const ip = $input.val().trim();
            const nonce = $form.data('nonce');
            
            // Validate IP address
            if (!ip) {
                showError($results, 'Please enter an IP address.');
                return;
            }
            
            if (!isValidIP(ip)) {
                showError($results, 'Please enter a valid IP address.');
                return;
            }
            
            // Show loading state
            $button.prop('disabled', true).text('Looking up...');
            $results.html('<div class="ip-lookup-loading">Looking up IP information...</div>');
            
            // Make API request
            lookupIP(ip, nonce)
                .done(function(response) {
                    if (response.success && response.data) {
                        displayIPData($results, response.data);
                    } else {
                        showError($results, response.message || 'Failed to lookup IP address.');
                    }
                })
                .fail(function(xhr) {
                    let message = 'An error occurred while looking up the IP address.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    showError($results, message);
                })
                .always(function() {
                    $button.prop('disabled', false).text($button.data('original-text') || 'Lookup IP');
                });
        });
        
        // Store original button text
        $('.ip-lookup-btn').each(function() {
            $(this).data('original-text', $(this).text());
        });
    }
    
    /**
     * Lookup IP address via API
     */
    function lookupIP(ip, nonce) {
        return $.ajax({
            url: ipInsightAjax.restUrl + 'lookup',
            method: 'POST',
            headers: {
                'X-WP-Nonce': nonce
            },
            data: {
                ip: ip
            },
            timeout: 30000
        });
    }
    
    /**
     * Display IP data in results container
     */
    function displayIPData($container, data) {
        const $table = $('<table class="ip-insight-table"><tbody></tbody></table>');
        const $tbody = $table.find('tbody');
        
        // Define field labels
        const fields = {
            'ip': 'IP Address',
            'country': 'Country',
            'country_code': 'Country Code',
            'region': 'Region',
            'city': 'City',
            'latitude': 'Latitude',
            'longitude': 'Longitude',
            'timezone': 'Timezone',
            'isp': 'ISP',
            'organization': 'Organization',
            'as_number': 'AS Number',
            'is_proxy': 'Proxy',
            'is_vpn': 'VPN',
            'threat_level': 'Threat Level'
        };
        
        // Add rows for each field
        $.each(fields, function(key, label) {
            if (data[key] !== undefined && data[key] !== null && data[key] !== '') {
                let value = data[key];
                
                // Format boolean values
                if (typeof value === 'boolean') {
                    value = value ? 'Yes' : 'No';
                }
                
                // Format coordinates
                if (key === 'latitude' || key === 'longitude') {
                    value = parseFloat(value).toFixed(6);
                }
                
                const $row = $('<tr></tr>');
                $row.append($('<td class="label"></td>').text(label));
                $row.append($('<td class="value"></td>').text(value));
                $tbody.append($row);
            }
        });
        
        // Add copy button
        const $copyBtn = $('<button class="copy-data-btn" type="button">Copy Data</button>');
        $copyBtn.on('click', function() {
            copyToClipboard(JSON.stringify(data, null, 2));
            $(this).text('Copied!').addClass('copied');
            setTimeout(() => {
                $(this).text('Copy Data').removeClass('copied');
            }, 2000);
        });
        
        $container.empty().append($table).append($copyBtn);
        
        // Add success class for styling
        $container.addClass('lookup-success');
    }
    
    /**
     * Show error message
     */
    function showError($container, message) {
        $container.html('<div class="ip-insight-error">' + escapeHtml(message) + '</div>');
        $container.removeClass('lookup-success');
    }
    
    /**
     * Validate IP address format
     */
    function isValidIP(ip) {
        // IPv4 regex
        const ipv4Regex = /^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/;
        
        // IPv6 regex (simplified)
        const ipv6Regex = /^(?:[0-9a-fA-F]{1,4}:){7}[0-9a-fA-F]{1,4}$|^::1$|^::$/;
        
        return ipv4Regex.test(ip) || ipv6Regex.test(ip);
    }
    
    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    /**
     * Copy text to clipboard
     */
    function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text);
        } else {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            textArea.style.top = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            document.execCommand('copy');
            textArea.remove();
        }
    }
    
    /**
     * Initialize tooltips
     */
    function initTooltips() {
        // Add tooltips to technical fields
        const tooltips = {
            'AS Number': 'Autonomous System Number - identifies the network operator',
            'Threat Level': 'Security risk assessment based on various factors',
            'Proxy': 'Indicates if the IP is using a proxy server',
            'VPN': 'Indicates if the IP is using a VPN service'
        };
        
        $('.ip-insight-table .label').each(function() {
            const text = $(this).text();
            if (tooltips[text]) {
                $(this).attr('title', tooltips[text]).addClass('has-tooltip');
            }
        });
    }
    
    /**
     * Initialize copy buttons
     */
    function initCopyButtons() {
        // Add copy functionality to JSON outputs
        $('.ip-insight-json').each(function() {
            const $json = $(this);
            const $copyBtn = $('<button class="copy-json-btn" type="button">Copy JSON</button>');
            
            $copyBtn.on('click', function() {
                copyToClipboard($json.text());
                $(this).text('Copied!').addClass('copied');
                setTimeout(() => {
                    $(this).text('Copy JSON').removeClass('copied');
                }, 2000);
            });
            
            $json.after($copyBtn);
        });
    }
    
    /**
     * Auto-refresh statistics (if present)
     */
    function initAutoRefresh() {
        const $stats = $('.ip-insight-stats[data-auto-refresh]');
        if ($stats.length) {
            const interval = parseInt($stats.data('auto-refresh')) * 1000;
            if (interval > 0) {
                setInterval(function() {
                    location.reload();
                }, interval);
            }
        }
    }
    
    // Initialize auto-refresh if needed
    initAutoRefresh();
    
    // Handle window resize for responsive tables
    $(window).on('resize', function() {
        adjustTableLayout();
    });
    
    /**
     * Adjust table layout for mobile
     */
    function adjustTableLayout() {
        $('.ip-insight-table').each(function() {
            const $table = $(this);
            if ($(window).width() < 600) {
                $table.addClass('mobile-layout');
            } else {
                $table.removeClass('mobile-layout');
            }
        });
    }
    
    // Initial table layout adjustment
    adjustTableLayout();
    
})(jQuery);

/**
 * Vanilla JavaScript fallback for non-jQuery environments
 */
if (typeof jQuery === 'undefined') {
    document.addEventListener('DOMContentLoaded', function() {
        console.warn('IP Insight: jQuery not found. Some features may not work properly.');
        
        // Basic form handling without jQuery
        const forms = document.querySelectorAll('.ip-lookup-form');
        forms.forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                alert('jQuery is required for IP lookup functionality.');
            });
        });
    });
}