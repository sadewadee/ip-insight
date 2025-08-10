<?php
/**
 * Plugin Installer Class
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Installer {
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Check PHP version
        if (version_compare(PHP_VERSION, IPINSIGHT_MIN_PHP_VERSION, '<')) {
            deactivate_plugins(IPINSIGHT_PLUGIN_BASENAME);
            wp_die(
                sprintf(
                    __('IP Insight requires PHP %s or higher. You are running PHP %s.', 'ip-insight'),
                    IPINSIGHT_MIN_PHP_VERSION,
                    PHP_VERSION
                )
            );
        }
        
        // Check WordPress version
        if (version_compare(get_bloginfo('version'), IPINSIGHT_MIN_WP_VERSION, '<')) {
            deactivate_plugins(IPINSIGHT_PLUGIN_BASENAME);
            wp_die(
                sprintf(
                    __('IP Insight requires WordPress %s or higher. You are running WordPress %s.', 'ip-insight'),
                    IPINSIGHT_MIN_WP_VERSION,
                    get_bloginfo('version')
                )
            );
        }
        
        // Create database tables
        $this->create_tables();
        
        // Create secure database directory
        ipinsight_secure_db_directory();
        
        // Set default options
        $this->set_default_options();
        
        // Schedule cron jobs
        $this->schedule_cron_jobs();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Set activation flag
        update_option('ipinsight_activated', true);
        update_option('ipinsight_version', IPINSIGHT_VERSION);
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear scheduled cron jobs
        $this->clear_cron_jobs();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Clear activation flag
        delete_option('ipinsight_activated');
    }
    
    /**
     * Plugin uninstall
     */
    public function uninstall() {
        // Remove database tables
        $this->drop_tables();
        
        // Remove options
        $this->remove_options();
        
        // Remove database file
        $this->remove_database_file();
        
        // Clear all transients
        $this->clear_transients();
        
        // Remove capabilities
        $this->remove_capabilities();
    }
    
    /**
     * Create database tables
     */
    private function create_tables() {
        if (IPINSIGHT_DB_TYPE === 'sqlite') {
            $this->create_sqlite_tables();
        } else {
            $this->create_mysql_tables();
        }
    }
    
    /**
     * Create SQLite tables
     */
    private function create_sqlite_tables() {
        $db_path = ipinsight_get_db_path();
        
        try {
            $pdo = new \PDO('sqlite:' . $db_path);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            
            // Read schema file
            $schema_file = IPINSIGHT_PLUGIN_DIR . 'data/schema.sql';
            if (file_exists($schema_file)) {
                $schema = file_get_contents($schema_file);
                $pdo->exec($schema);
            } else {
                // Fallback schema
                $this->create_fallback_schema($pdo);
            }
            
        } catch (\Exception $e) {
            ipinsight_log('Failed to create SQLite tables: ' . $e->getMessage(), 'error');
        }
    }
    
    /**
     * Create MySQL tables
     */
    private function create_mysql_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // IP Data table
        $table_ip_data = $wpdb->prefix . IPINSIGHT_TABLE_IP_DATA;
        $sql_ip_data = "CREATE TABLE $table_ip_data (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            ip_v tinyint(1) NOT NULL,
            ip_str varchar(45) NOT NULL,
            ip4_int bigint(20) DEFAULT NULL,
            ip6_bin binary(16) DEFAULT NULL,
            country varchar(100) DEFAULT NULL,
            country_code varchar(2) DEFAULT NULL,
            region varchar(100) DEFAULT NULL,
            region_name varchar(100) DEFAULT NULL,
            city varchar(100) DEFAULT NULL,
            zip varchar(20) DEFAULT NULL,
            lat decimal(10,8) DEFAULT NULL,
            lon decimal(11,8) DEFAULT NULL,
            timezone varchar(50) DEFAULT NULL,
            isp varchar(200) DEFAULT NULL,
            org varchar(200) DEFAULT NULL,
            asn varchar(50) DEFAULT NULL,
            source_id bigint(20) unsigned DEFAULT NULL,
            enriched_at bigint(20) unsigned DEFAULT NULL,
            ttl_sec int(11) DEFAULT NULL,
            created_at bigint(20) unsigned NOT NULL,
            updated_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY ip_unique (ip_v, ip_str),
            KEY ip4_int (ip4_int),
            KEY ip6_bin (ip6_bin),
            KEY updated_at (updated_at)
        ) $charset_collate;";
        
        // IP Range table
        $table_ip_range = $wpdb->prefix . IPINSIGHT_TABLE_IP_RANGE;
        $sql_ip_range = "CREATE TABLE $table_ip_range (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            version tinyint(1) NOT NULL,
            start_int bigint(20) DEFAULT NULL,
            end_int bigint(20) DEFAULT NULL,
            start_bin binary(16) DEFAULT NULL,
            end_bin binary(16) DEFAULT NULL,
            geoname_id bigint(20) DEFAULT NULL,
            country_code varchar(2) DEFAULT NULL,
            region_code varchar(10) DEFAULT NULL,
            city_name varchar(100) DEFAULT NULL,
            source_id bigint(20) unsigned DEFAULT NULL,
            updated_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY (id),
            KEY version_start (version, start_int),
            KEY version_start_bin (version, start_bin),
            KEY source_id (source_id)
        ) $charset_collate;";
        
        // Sources table
        $table_sources = $wpdb->prefix . IPINSIGHT_TABLE_SOURCES;
        $sql_sources = "CREATE TABLE $table_sources (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            version varchar(50) DEFAULT NULL,
            type varchar(20) NOT NULL,
            file_path text DEFAULT NULL,
            file_size bigint(20) DEFAULT NULL,
            records_count bigint(20) DEFAULT 0,
            obtained_at bigint(20) unsigned NOT NULL,
            imported_at bigint(20) unsigned DEFAULT NULL,
            status varchar(20) DEFAULT 'pending',
            PRIMARY KEY (id),
            KEY type (type),
            KEY status (status)
        ) $charset_collate;";
        
        // Providers table
        $table_providers = $wpdb->prefix . IPINSIGHT_TABLE_PROVIDERS;
        $sql_providers = "CREATE TABLE $table_providers (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            base_url varchar(255) NOT NULL,
            api_key text DEFAULT NULL,
            weight int(11) DEFAULT 1,
            enabled tinyint(1) DEFAULT 1,
            quota_day int(11) DEFAULT NULL,
            used_today int(11) DEFAULT 0,
            reset_hour tinyint(2) DEFAULT 0,
            last_reset_date date DEFAULT NULL,
            last_error_at bigint(20) unsigned DEFAULT NULL,
            last_error_msg text DEFAULT NULL,
            fail_streak int(11) DEFAULT 0,
            success_count bigint(20) DEFAULT 0,
            total_requests bigint(20) DEFAULT 0,
            avg_response_time decimal(8,2) DEFAULT 0,
            created_at bigint(20) unsigned NOT NULL,
            updated_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY name (name),
            KEY enabled (enabled)
        ) $charset_collate;";
        
        // Jobs table
        $table_jobs = $wpdb->prefix . IPINSIGHT_TABLE_JOBS;
        $sql_jobs = "CREATE TABLE $table_jobs (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            type varchar(20) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            priority tinyint(2) DEFAULT 5,
            meta_json longtext DEFAULT NULL,
            progress tinyint(3) DEFAULT 0,
            total_items bigint(20) DEFAULT 0,
            processed_items bigint(20) DEFAULT 0,
            error_count int(11) DEFAULT 0,
            last_error text DEFAULT NULL,
            started_at bigint(20) unsigned DEFAULT NULL,
            finished_at bigint(20) unsigned DEFAULT NULL,
            created_at bigint(20) unsigned NOT NULL,
            updated_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY (id),
            KEY type_status (type, status),
            KEY priority (priority),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Stats Daily table
        $table_stats = $wpdb->prefix . IPINSIGHT_TABLE_STATS;
        $sql_stats = "CREATE TABLE $table_stats (
            day date NOT NULL,
            lookups_count bigint(20) DEFAULT 0,
            cache_hit bigint(20) DEFAULT 0,
            cache_miss bigint(20) DEFAULT 0,
            enrich_calls bigint(20) DEFAULT 0,
            enrich_success bigint(20) DEFAULT 0,
            enrich_fail bigint(20) DEFAULT 0,
            api_calls_ipapi bigint(20) DEFAULT 0,
            api_calls_maxmind bigint(20) DEFAULT 0,
            avg_response_time decimal(8,2) DEFAULT 0,
            unique_ips bigint(20) DEFAULT 0,
            created_at bigint(20) unsigned NOT NULL,
            updated_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY (day)
        ) $charset_collate;";
        
        // Rate Limits table
        $table_rate_limits = $wpdb->prefix . 'ipinsight_rate_limits';
        $sql_rate_limits = "CREATE TABLE $table_rate_limits (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            identifier varchar(255) NOT NULL,
            endpoint varchar(255) NOT NULL,
            requests_count int(11) DEFAULT 1,
            window_start bigint(20) unsigned NOT NULL,
            window_end bigint(20) unsigned NOT NULL,
            created_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY identifier_endpoint_window (identifier, endpoint, window_start),
            KEY window_end (window_end)
        ) $charset_collate;";
        
        // Cache table
        $table_cache = $wpdb->prefix . 'ipinsight_cache';
        $sql_cache = "CREATE TABLE $table_cache (
            cache_key varchar(255) NOT NULL,
            cache_value longtext NOT NULL,
            expires_at bigint(20) unsigned NOT NULL,
            created_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY (cache_key),
            KEY expires_at (expires_at)
        ) $charset_collate;";
        
        $tables = [
            $sql_ip_data,
            $sql_ip_range,
            $sql_sources,
            $sql_providers,
            $sql_jobs,
            $sql_stats,
            $sql_rate_limits,
            $sql_cache,
        ];
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        foreach ($tables as $sql) {
            dbDelta($sql);
        }
    }
    
    /**
     * Create fallback schema for SQLite
     */
    private function create_fallback_schema($pdo) {
        $tables = [
            "CREATE TABLE IF NOT EXISTS ip_data (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip_v INTEGER NOT NULL,
                ip_str TEXT NOT NULL,
                ip4_int INTEGER,
                ip6_bin BLOB,
                country TEXT,
                country_code TEXT,
                region TEXT,
                region_name TEXT,
                city TEXT,
                zip TEXT,
                lat REAL,
                lon REAL,
                timezone TEXT,
                isp TEXT,
                org TEXT,
                asn TEXT,
                source_id INTEGER,
                enriched_at INTEGER,
                ttl_sec INTEGER,
                created_at INTEGER NOT NULL,
                updated_at INTEGER NOT NULL,
                UNIQUE(ip_v, ip_str)
            )",
            "CREATE INDEX IF NOT EXISTS idx_ip_data_ip4 ON ip_data(ip_v, ip4_int)",
            "CREATE INDEX IF NOT EXISTS idx_ip_data_ip6 ON ip_data(ip_v, ip6_bin)",
            "CREATE INDEX IF NOT EXISTS idx_ip_data_updated ON ip_data(updated_at)",
            
            "CREATE TABLE IF NOT EXISTS sources (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                version TEXT,
                obtained_at INTEGER NOT NULL
            )",
            
            "CREATE TABLE IF NOT EXISTS providers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                base_url TEXT NOT NULL,
                api_key TEXT,
                weight INTEGER DEFAULT 1,
                enabled INTEGER DEFAULT 1,
                quota_day INTEGER,
                used_today INTEGER DEFAULT 0,
                last_error_at INTEGER,
                fail_streak INTEGER DEFAULT 0
            )",
            
            "CREATE TABLE IF NOT EXISTS jobs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                type TEXT NOT NULL,
                status TEXT NOT NULL,
                meta_json TEXT,
                started_at INTEGER,
                finished_at INTEGER
            )",
            
            "CREATE TABLE IF NOT EXISTS stats_daily (
                day TEXT PRIMARY KEY,
                lookups_count INTEGER DEFAULT 0,
                cache_hit INTEGER DEFAULT 0,
                cache_miss INTEGER DEFAULT 0,
                enrich_calls INTEGER DEFAULT 0,
                enrich_fail INTEGER DEFAULT 0
            )"
        ];
        
        foreach ($tables as $sql) {
            try {
                $result = $pdo->exec($sql);
                if ($result === false) {
                    $error = $pdo->errorInfo();
                    ipinsight_log('Failed to execute SQL: ' . $sql . ' Error: ' . $error[2], 'error');
                    throw new \Exception('Database schema creation failed: ' . $error[2]);
                }
            } catch (\Exception $e) {
                ipinsight_log('Exception during schema creation: ' . $e->getMessage(), 'error');
                throw $e;
            }
        }
    }
    
    /**
     * Set default options
     */
    private function set_default_options() {
        $default_options = [
            'public_rate_limit' => IPINSIGHT_PUBLIC_RATE_LIMIT,
            'cache_ttl' => IPINSIGHT_CACHE_TTL,
            'allow_private_ips' => false,
            'cors_origins' => '',
            'enrich_batch_size' => 5000,
            'negative_cache_ttl' => 3600,
            'debug_enabled' => IPINSIGHT_DEBUG,
        ];
        
        $existing_options = get_option('ipinsight_options', []);
        $options = array_merge($default_options, $existing_options);
        update_option('ipinsight_options', $options);
    }
    
    /**
     * Schedule cron jobs
     */
    private function schedule_cron_jobs() {
        if (!wp_next_scheduled('ipinsight_enrich_job')) {
            wp_schedule_event(time(), 'hourly', 'ipinsight_enrich_job');
        }
        
        if (!wp_next_scheduled('ipinsight_cleanup_job')) {
            wp_schedule_event(time(), 'daily', 'ipinsight_cleanup_job');
        }
        
        if (!wp_next_scheduled('ipinsight_stats_job')) {
            wp_schedule_event(time(), 'daily', 'ipinsight_stats_job');
        }
    }
    
    /**
     * Clear cron jobs
     */
    private function clear_cron_jobs() {
        wp_clear_scheduled_hook('ipinsight_enrich_job');
        wp_clear_scheduled_hook('ipinsight_cleanup_job');
        wp_clear_scheduled_hook('ipinsight_stats_job');
    }
    
    /**
     * Drop database tables
     */
    private function drop_tables() {
        if (IPINSIGHT_DB_TYPE === 'sqlite') {
            // SQLite - just remove the file
            $this->remove_database_file();
        } else {
            // MySQL - drop tables
            global $wpdb;
            $tables = [
                $wpdb->prefix . IPINSIGHT_TABLE_IP_DATA,
                $wpdb->prefix . IPINSIGHT_TABLE_IP_RANGE,
                $wpdb->prefix . IPINSIGHT_TABLE_SOURCES,
                $wpdb->prefix . IPINSIGHT_TABLE_PROVIDERS,
                $wpdb->prefix . IPINSIGHT_TABLE_JOBS,
                $wpdb->prefix . IPINSIGHT_TABLE_STATS,
                $wpdb->prefix . IPINSIGHT_TABLE_RATE_LIMITS,
                $wpdb->prefix . IPINSIGHT_TABLE_CACHE,
            ];
            
            foreach ($tables as $table) {
                $wpdb->query("DROP TABLE IF EXISTS $table");
            }
        }
    }
    
    /**
     * Remove database file
     */
    private function remove_database_file() {
        $db_path = ipinsight_get_db_path();
        
        // Security check: ensure path is within WordPress content directory
        $content_dir = realpath(WP_CONTENT_DIR);
        $real_db_path = realpath($db_path);
        
        if ($real_db_path && strpos($real_db_path, $content_dir) === 0) {
            if (file_exists($db_path) && is_file($db_path)) {
                wp_delete_file($db_path);
            }
            
            // Remove database directory if empty and safe
            $db_dir = dirname($db_path);
            $real_db_dir = realpath($db_dir);
            
            if ($real_db_dir && strpos($real_db_dir, $content_dir) === 0) {
                if (is_dir($db_dir)) {
                    $files = scandir($db_dir);
                    // Only remove if directory contains only . and .. (empty)
                    if (count($files) <= 2) {
                        rmdir($db_dir);
                    }
                }
            }
        }
    }
    
    /**
     * Remove plugin options
     */
    private function remove_options() {
        delete_option('ipinsight_options');
        delete_option('ipinsight_version');
        delete_option('ipinsight_activated');
    }
    
    /**
     * Clear transients
     */
    private function clear_transients() {
        global $wpdb;
        
        // Use prepared statement for security
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} 
                 WHERE option_name LIKE %s 
                 OR option_name LIKE %s",
                '_transient_ipinsight_%',
                '_transient_timeout_ipinsight_%'
            )
        );
        
        // Also clear object cache if available
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group(IPINSIGHT_CACHE_GROUP);
        }
    }
    
    /**
     * Remove capabilities
     */
    private function remove_capabilities() {
        $role = get_role('administrator');
        if ($role) {
            $role->remove_cap('manage_ip_insight');
        }
    }
}