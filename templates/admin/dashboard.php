<?php
/**
 * Admin Dashboard Template
 *
 * @package IPInsight
 */

if (!defined('ABSPATH')) {
    exit;
}

$admin = ipinsight()->get_service('admin');
$widgets = $admin ? $admin->get_dashboard_widgets() : [];

// Get additional data with null checks
$stats = [];
$provider_stats = [];
$recent_jobs = [];
$daily_stats = [];

if ($admin) {
    $repository = ipinsight()->get_service('repository');
    $enrich = ipinsight()->get_service('enrich');

    if ($repository) {
        $stats = $repository->get_database_statistics();
        $recent_jobs = $repository->get_jobs(['limit' => 5]);
        $daily_stats = $repository->get_daily_stats(current_time('Y-m-d'));
    }

    if ($enrich) {
        $provider_stats = $enrich->get_provider_status();
    }
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <div class="ipinsight-dashboard">
        <!-- Stats Widgets -->
        <div class="ipinsight-widgets">
            <?php if (!empty($widgets)): ?>
                <?php foreach ($widgets as $widget): ?>
                <div class="ipinsight-widget">
                    <div class="widget-icon">
                        <span class="dashicons <?php echo esc_attr($widget['icon']); ?>"></span>
                    </div>
                    <div class="widget-content">
                        <h3><?php echo esc_html($widget['value']); ?></h3>
                        <p><?php echo esc_html($widget['title']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="ipinsight-widget">
                    <div class="widget-icon">
                        <span class="dashicons dashicons-warning"></span>
                    </div>
                    <div class="widget-content">
                        <h3><?php _e('Service Unavailable', 'ip-insight'); ?></h3>
                        <p><?php _e('Dashboard data cannot be loaded', 'ip-insight'); ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="ipinsight-dashboard-grid">
            <!-- Database Statistics -->
            <div class="ipinsight-card">
                <h2><?php _e('Database Statistics', 'ip-insight'); ?></h2>
                <table class="widefat">
                    <tbody>
                        <tr>
                            <td><?php _e('Total Records', 'ip-insight'); ?></td>
                            <td><?php echo isset($stats['total_records']) ? number_format($stats['total_records']) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('IPv4 Records', 'ip-insight'); ?></td>
                            <td><?php echo isset($stats['ipv4_count']) ? number_format($stats['ipv4_count']) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('IPv6 Records', 'ip-insight'); ?></td>
                            <td><?php echo isset($stats['ipv6_count']) ? number_format($stats['ipv6_count']) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('Enriched Records', 'ip-insight'); ?></td>
                            <td><?php echo isset($stats['enriched_count']) ? number_format($stats['enriched_count']) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('Database Size', 'ip-insight'); ?></td>
                            <td><?php echo isset($stats['database_size']) ? ipinsight_format_bytes($stats['database_size']) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('Last Updated', 'ip-insight'); ?></td>
                            <td><?php echo isset($stats['last_updated']) && $stats['last_updated'] ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $stats['last_updated']) : __('Never', 'ip-insight'); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Provider Status -->
            <div class="ipinsight-card">
                <h2><?php _e('Provider Status', 'ip-insight'); ?></h2>
                <?php if (!empty($provider_stats)): ?>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th><?php _e('Provider', 'ip-insight'); ?></th>
                            <th><?php _e('Status', 'ip-insight'); ?></th>
                            <th><?php _e('Daily Usage', 'ip-insight'); ?></th>
                            <th><?php _e('Success Rate', 'ip-insight'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($provider_stats as $type => $status): ?>
                        <tr>
                            <td><?php echo esc_html($status['name']); ?></td>
                            <td>
                                <span class="status-indicator status-<?php echo $status['enabled'] ? 'enabled' : 'disabled'; ?>">
                                    <?php echo $status['enabled'] ? __('Enabled', 'ip-insight') : __('Disabled', 'ip-insight'); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo number_format($status['daily_requests']); ?> / <?php echo number_format($status['daily_limit']); ?>
                                <div class="usage-bar">
                                    <div class="usage-fill" style="width: <?php echo min(100, ($status['daily_requests'] / max(1, $status['daily_limit'])) * 100); ?>%"></div>
                                </div>
                            </td>
                            <td><?php echo number_format($status['success_rate'], 1); ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p><?php _e('No providers configured.', 'ip-insight'); ?></p>
                <a href="<?php echo admin_url('admin.php?page=ip-insight-settings&tab=providers'); ?>" class="button">
                    <?php _e('Configure Providers', 'ip-insight'); ?>
                </a>
                <?php endif; ?>
            </div>

            <!-- Today's Activity -->
            <div class="ipinsight-card">
                <h2><?php _e('Today\'s Activity', 'ip-insight'); ?></h2>
                <table class="widefat">
                    <tbody>
                        <tr>
                            <td><?php _e('Lookups', 'ip-insight'); ?></td>
                            <td><?php echo number_format($daily_stats['lookups_count'] ?? 0); ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('Cache Hits', 'ip-insight'); ?></td>
                            <td><?php echo number_format($daily_stats['cache_hit'] ?? 0); ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('Cache Misses', 'ip-insight'); ?></td>
                            <td><?php echo number_format($daily_stats['cache_miss'] ?? 0); ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('Enrichments', 'ip-insight'); ?></td>
                            <td><?php echo number_format($daily_stats['enrichments_count'] ?? 0); ?></td>
                        </tr>
                        <tr>
                            <td><?php _e('Imports', 'ip-insight'); ?></td>
                            <td><?php echo number_format($daily_stats['imports_count'] ?? 0); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Recent Jobs -->
            <div class="ipinsight-card">
                <h2><?php _e('Recent Jobs', 'ip-insight'); ?></h2>
                <?php if (!empty($recent_jobs)): ?>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th><?php _e('Type', 'ip-insight'); ?></th>
                            <th><?php _e('Status', 'ip-insight'); ?></th>
                            <th><?php _e('Progress', 'ip-insight'); ?></th>
                            <th><?php _e('Created', 'ip-insight'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_jobs as $job): ?>
                        <tr>
                            <td><?php echo esc_html(ucfirst($job['type'])); ?></td>
                            <td>
                                <span class="job-status job-status-<?php echo esc_attr($job['status']); ?>">
                                    <?php echo esc_html(ucfirst($job['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($job['total_items'] > 0): ?>
                                    <?php $progress = ($job['processed_items'] / $job['total_items']) * 100; ?>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                                    </div>
                                    <small><?php echo $job['processed_items']; ?> / <?php echo $job['total_items']; ?></small>
                                <?php else: ?>
                                    <span class="dashicons dashicons-minus"></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $job['created_at']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=ip-insight-jobs'); ?>" class="button">
                        <?php _e('View All Jobs', 'ip-insight'); ?>
                    </a>
                </p>
                <?php else: ?>
                <p><?php _e('No recent jobs.', 'ip-insight'); ?></p>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="ipinsight-card">
                <h2><?php _e('Quick Actions', 'ip-insight'); ?></h2>
                <div class="quick-actions">
                    <a href="<?php echo admin_url('admin.php?page=ip-insight-lookup'); ?>" class="button button-primary">
                        <span class="dashicons dashicons-search"></span>
                        <?php _e('Lookup IP', 'ip-insight'); ?>
                    </a>

                    <a href="<?php echo admin_url('admin.php?page=ip-insight-import'); ?>" class="button">
                        <span class="dashicons dashicons-upload"></span>
                        <?php _e('Import Data', 'ip-insight'); ?>
                    </a>

                    <a href="<?php echo admin_url('admin.php?page=ip-insight-settings'); ?>" class="button">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php _e('Settings', 'ip-insight'); ?>
                    </a>

                    <a href="<?php echo admin_url('admin.php?page=ip-insight-tools'); ?>" class="button">
                        <span class="dashicons dashicons-admin-tools"></span>
                        <?php _e('Tools', 'ip-insight'); ?>
                    </a>
                </div>
            </div>

            <!-- System Health -->
            <div class="ipinsight-card">
                <h2><?php _e('System Health', 'ip-insight'); ?></h2>
                <?php
                $health_checks = [
                    'database' => [
                        'label' => __('Database', 'ip-insight'),
                        'status' => $stats['database_size'] > 0 ? 'good' : 'warning',
                        'message' => $stats['database_size'] > 0 ? __('Working properly', 'ip-insight') : __('No data available', 'ip-insight'),
                    ],
                    'providers' => [
                        'label' => __('Providers', 'ip-insight'),
                        'status' => !empty($provider_stats) && array_filter($provider_stats, function($p) { return $p['enabled']; }) ? 'good' : 'warning',
                        'message' => !empty($provider_stats) && array_filter($provider_stats, function($p) { return $p['enabled']; }) ? __('Configured', 'ip-insight') : __('No providers enabled', 'ip-insight'),
                    ],
                    'cron' => [
                        'label' => __('Background Jobs', 'ip-insight'),
                        'status' => !defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON ? 'good' : 'error',
                        'message' => !defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON ? __('Working', 'ip-insight') : __('Disabled', 'ip-insight'),
                    ],
                ];
                ?>

                <div class="health-checks">
                    <?php foreach ($health_checks as $check): ?>
                    <div class="health-check health-<?php echo esc_attr($check['status']); ?>">
                        <span class="health-indicator"></span>
                        <strong><?php echo esc_html($check['label']); ?>:</strong>
                        <?php echo esc_html($check['message']); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.ipinsight-dashboard {
    margin-top: 20px;
}

.ipinsight-widgets {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.ipinsight-widget {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.widget-icon {
    font-size: 32px;
    color: #0073aa;
}

.widget-content h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
    color: #23282d;
}

.widget-content p {
    margin: 5px 0 0;
    color: #646970;
    font-size: 14px;
}

.ipinsight-dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
}

.ipinsight-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
}

.ipinsight-card h2 {
    margin-top: 0;
    margin-bottom: 15px;
    font-size: 18px;
    color: #23282d;
}

.status-indicator {
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 500;
}

.status-enabled {
    background: #d4edda;
    color: #155724;
}

.status-disabled {
    background: #f8d7da;
    color: #721c24;
}

.usage-bar {
    width: 100%;
    height: 4px;
    background: #e0e0e0;
    border-radius: 2px;
    margin-top: 4px;
    overflow: hidden;
}

.usage-fill {
    height: 100%;
    background: #0073aa;
    transition: width 0.3s ease;
}

.job-status {
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 500;
}

.job-status-pending {
    background: #fff3cd;
    color: #856404;
}

.job-status-running {
    background: #cce5ff;
    color: #004085;
}

.job-status-completed {
    background: #d4edda;
    color: #155724;
}

.job-status-failed {
    background: #f8d7da;
    color: #721c24;
}

.job-status-cancelled {
    background: #e2e3e5;
    color: #383d41;
}

.progress-bar {
    width: 100%;
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
    margin-bottom: 2px;
}

.progress-fill {
    height: 100%;
    background: #0073aa;
    transition: width 0.3s ease;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 10px;
}

.quick-actions .button {
    display: flex;
    align-items: center;
    gap: 8px;
    justify-content: center;
    padding: 10px;
    text-decoration: none;
}

.health-checks {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.health-check {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px;
    border-radius: 4px;
}

.health-indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    flex-shrink: 0;
}

.health-good {
    background: #d4edda;
    color: #155724;
}

.health-good .health-indicator {
    background: #28a745;
}

.health-warning {
    background: #fff3cd;
    color: #856404;
}

.health-warning .health-indicator {
    background: #ffc107;
}

.health-error {
    background: #f8d7da;
    color: #721c24;
}

.health-error .health-indicator {
    background: #dc3545;
}

@media (max-width: 768px) {
    .ipinsight-widgets {
        grid-template-columns: 1fr;
    }

    .ipinsight-dashboard-grid {
        grid-template-columns: 1fr;
    }

    .quick-actions {
        grid-template-columns: 1fr;
    }
}
</style>