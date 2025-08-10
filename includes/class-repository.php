<?php
/**
 * Repository Class for Database Operations
 *
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Repository {

    /**
     * PDO connection
     */
    private $pdo;

    /**
     * Database path
     */
    private $db_path;

    /**
     * Constructor
     */
    public function __construct() {
        $this->db_path = ipinsight_get_db_path();
        $this->init_connection();
    }

    /**
     * Initialize database connection
     */
    private function init_connection() {
        try {
            // Ensure directory exists and create DB if missing
            if (!file_exists($this->db_path)) {
                // Attempt to create directory and database file on the fly
                ipinsight_secure_db_directory();
                // Opening PDO on a non-existent sqlite file will create it
                $this->pdo = new \PDO('sqlite:' . $this->db_path);
                $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);

                // Initialize schema from schema.sql if available
                $schema_file = IPINSIGHT_PLUGIN_DIR . 'data/schema.sql';
                if (file_exists($schema_file)) {
                    $schema = file_get_contents($schema_file);
                    $this->pdo->exec($schema);
                    ipinsight_log('SQLite database created and schema applied at: ' . $this->db_path, 'info');
                } else {
                    ipinsight_log('Schema file missing. Database created without schema: ' . $this->db_path, 'warning');
                }
            } else {
                $this->pdo = new \PDO('sqlite:' . $this->db_path);
            }
            $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);

            // Set SQLite pragmas for performance
            $this->pdo->exec('PRAGMA journal_mode = WAL');
            $this->pdo->exec('PRAGMA synchronous = NORMAL');
            $this->pdo->exec('PRAGMA cache_size = 10000');
            $this->pdo->exec('PRAGMA temp_store = MEMORY');

        } catch (\Exception $e) {
            ipinsight_log('Database connection failed: ' . $e->getMessage(), 'error');
            $this->pdo = null;
        }
    }

    /**
     * Check if database connection is ready
     */
    public function is_ready() {
        return $this->pdo !== null;
    }

    /**
     * Get PDO connection
     */
    public function get_connection() {
        return $this->pdo;
    }

    /**
     * Find IP data by IP address
     */
    public function find_ip($ip) {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for find_ip()', 'warning');
            return null;
        }

        $ip_version = ipinsight_get_ip_version($ip);

        if ($ip_version === 4) {
            return $this->find_ipv4($ip);
        } elseif ($ip_version === 6) {
            return $this->find_ipv6($ip);
        }

        return null;
    }

    /**
     * Find IPv4 data
     */
    private function find_ipv4($ip) {
        $ip_int = ipinsight_ip_to_int($ip);

        $stmt = $this->pdo->prepare(
            "SELECT * FROM ip_data
             WHERE ip_v = 4 AND (ip_str = ? OR ip4_int = ?)
             ORDER BY updated_at DESC
             LIMIT 1"
        );

        $stmt->execute([$ip, $ip_int]);
        return $stmt->fetch();
    }

    /**
     * Find IPv6 data
     */
    private function find_ipv6($ip) {
        $ip_bin = ipinsight_ipv6_to_bin($ip);

        $stmt = $this->pdo->prepare(
            "SELECT * FROM ip_data
             WHERE ip_v = 6 AND (ip_str = ? OR ip6_bin = ?)
             ORDER BY updated_at DESC
             LIMIT 1"
        );

        $stmt->execute([$ip, $ip_bin]);
        return $stmt->fetch();
    }

    /**
     * Insert or update IP data
     */
    public function upsert_ip($data) {
        $ip_version = ipinsight_get_ip_version($data['ip_str']);

        if ($ip_version === 4) {
            $data['ip4_int'] = ipinsight_ip_to_int($data['ip_str']);
            $data['ip6_bin'] = null;
        } elseif ($ip_version === 6) {
            $data['ip4_int'] = null;
            $data['ip6_bin'] = ipinsight_ipv6_to_bin($data['ip_str']);
        }

        $data['ip_v'] = $ip_version;
        $data['updated_at'] = ipinsight_time();

        if (!isset($data['created_at'])) {
            $data['created_at'] = $data['updated_at'];
        }

        // Check if record exists
        $existing = $this->find_ip($data['ip_str']);

        if ($existing) {
            return $this->update_ip($existing['id'], $data);
        } else {
            return $this->insert_ip($data);
        }
    }

    /**
     * Insert new IP data
     */
    private function insert_ip($data) {
        $fields = [
            'ip_v', 'ip_str', 'ip4_int', 'ip6_bin',
            'country', 'country_code', 'region', 'region_name',
            'city', 'zip', 'lat', 'lon', 'timezone',
            'isp', 'org', 'asn', 'source_id',
            'enriched_at', 'ttl_sec', 'created_at', 'updated_at'
        ];

        $placeholders = ':' . implode(', :', $fields);
        $field_list = implode(', ', $fields);

        $stmt = $this->pdo->prepare(
            "INSERT INTO ip_data ({$field_list}) VALUES ({$placeholders})"
        );

        $filtered_data = array_intersect_key($data, array_flip($fields));

        if ($stmt->execute($filtered_data)) {
            return $this->pdo->lastInsertId();
        }

        return false;
    }

    /**
     * Update existing IP data
     */
    private function update_ip($id, $data) {
        $fields = [
            'country', 'country_code', 'region', 'region_name',
            'city', 'zip', 'lat', 'lon', 'timezone',
            'isp', 'org', 'asn', 'source_id',
            'enriched_at', 'ttl_sec', 'updated_at'
        ];

        $set_clause = implode(' = ?, ', $fields) . ' = ?';

        $stmt = $this->pdo->prepare(
            "UPDATE ip_data SET {$set_clause} WHERE id = ?"
        );

        $values = [];
        foreach ($fields as $field) {
            $values[] = isset($data[$field]) ? $data[$field] : null;
        }
        $values[] = $id;

        return $stmt->execute($values);
    }

    /**
     * Get IPs that need enrichment
     */
    public function get_ips_for_enrichment($limit = 100) {
        $current_time = ipinsight_time();

        $stmt = $this->pdo->prepare(
            "SELECT * FROM ip_data
             WHERE (enriched_at IS NULL OR
                    (enriched_at + ttl_sec) < ?)
             AND (country IS NULL OR isp IS NULL)
             ORDER BY
                 CASE WHEN enriched_at IS NULL THEN 0 ELSE 1 END,
                 updated_at ASC
             LIMIT ?"
        );

        $stmt->execute([$current_time, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Bulk insert IP data
     */
    public function bulk_insert_ips($data_array) {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for bulk_insert_ips()', 'warning');
            return 0;
        }

        if (empty($data_array)) {
            return 0;
        }

        $this->pdo->beginTransaction();

        try {
            $inserted = 0;

            foreach ($data_array as $data) {
                if ($this->upsert_ip($data)) {
                    $inserted++;
                }
            }

            $this->pdo->commit();
            return $inserted;

        } catch (\Exception $e) {
            $this->pdo->rollBack();
            ipinsight_log('Bulk insert failed: ' . $e->getMessage(), 'error');
            throw $e;
        }
    }

    /**
     * Get database statistics
     */
    public function get_stats() {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for get_stats()', 'warning');
            return [
                'total_records' => 0,
                'ipv4_count' => 0,
                'ipv6_count' => 0,
                'enriched_count' => 0,
                'not_enriched_count' => 0,
                'db_size' => $this->get_database_size(),
                'error' => 'Database not available'
            ];
        }

        $stats = [];

        try {
            // Total records
            $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM ip_data");
            $stats['total_records'] = $stmt->fetchColumn();

            // IPv4 vs IPv6
            $stmt = $this->pdo->query(
                "SELECT ip_v, COUNT(*) as count FROM ip_data GROUP BY ip_v"
            );
            $version_stats = $stmt->fetchAll();
            $stats['ipv4_count'] = 0;
            $stats['ipv6_count'] = 0;

            foreach ($version_stats as $row) {
                if ($row['ip_v'] == 4) {
                    $stats['ipv4_count'] = $row['count'];
                } elseif ($row['ip_v'] == 6) {
                    $stats['ipv6_count'] = $row['count'];
                }
            }

            // Enriched vs not enriched
            $stmt = $this->pdo->query(
                "SELECT
                    COUNT(CASE WHEN enriched_at IS NOT NULL THEN 1 END) as enriched,
                    COUNT(CASE WHEN enriched_at IS NULL THEN 1 END) as not_enriched
                 FROM ip_data"
            );
            $enrichment_stats = $stmt->fetch();
            $stats['enriched_count'] = $enrichment_stats['enriched'];
            $stats['not_enriched_count'] = $enrichment_stats['not_enriched'];

            // Database size
            $stats['db_size'] = file_exists($this->db_path) ? filesize($this->db_path) : 0;

            // Last update
            $stmt = $this->pdo->query(
                "SELECT MAX(updated_at) as last_update FROM ip_data"
            );
            $stats['last_update'] = $stmt->fetchColumn();

            return $stats;

        } catch (\Exception $e) {
            ipinsight_log('Failed to get database stats: ' . $e->getMessage(), 'error');
            return [
                'total_records' => 0,
                'ipv4_count' => 0,
                'ipv6_count' => 0,
                'enriched_count' => 0,
                'not_enriched_count' => 0,
                'db_size' => $this->get_database_size(),
                'error' => 'Database query failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get database statistics (alias)
     */
    public function get_database_statistics() {
        return $this->get_stats();
    }

    /**
     * Get dashboard statistics
     */
    public function get_dashboard_stats() {
        $stats = $this->get_stats();
        $today = current_time('Y-m-d');
        $daily_stats = $this->get_daily_stats($today);

        return [
            'database' => $stats,
            'daily' => $daily_stats,
            'providers' => $this->get_providers(true),
            'health' => $this->check_health()
        ];
    }

    /**
     * Get API usage statistics
     */
    public function get_api_usage_stats() {
        $today = current_time('Y-m-d');
        $daily_stats = $this->get_daily_stats($today);

        return [
            'requests_today' => $daily_stats['api_requests'] ?? 0,
            'successful_requests' => $daily_stats['api_success'] ?? 0,
            'failed_requests' => $daily_stats['api_errors'] ?? 0,
            'cache_hits' => $daily_stats['cache_hits'] ?? 0,
            'cache_misses' => $daily_stats['cache_misses'] ?? 0
        ];
    }

    /**
     * Get cache statistics
     */
    public function get_cache_stats() {
        $today = current_time('Y-m-d');
        $daily_stats = $this->get_daily_stats($today);

        return [
            'hits' => $daily_stats['cache_hits'] ?? 0,
            'misses' => $daily_stats['cache_misses'] ?? 0,
            'hit_rate' => $this->calculate_hit_rate($daily_stats),
            'size' => $this->get_cache_size()
        ];
    }

    /**
     * Calculate cache hit rate
     */
    private function calculate_hit_rate($stats) {
        $hits = $stats['cache_hits'] ?? 0;
        $misses = $stats['cache_misses'] ?? 0;
        $total = $hits + $misses;

        return $total > 0 ? round(($hits / $total) * 100, 2) : 0;
    }

    /**
     * Get cache size
     */
    private function get_cache_size() {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM cache");
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['count'] ?? 0;
        } catch (\Exception $e) {
            ipinsight_log('Error getting cache size: ' . $e->getMessage(), 'error');
            return 0;
        }
     }

     /**
      * Vacuum database
      */
     public function vacuum_database() {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for vacuum_database()', 'warning');
            return false;
        }

        try {
            $this->pdo->exec('VACUUM');
            ipinsight_log('Database vacuum completed successfully', 'info');
            return true;
        } catch (\Exception $e) {
            ipinsight_log('Error vacuuming database: ' . $e->getMessage(), 'error');
            return false;
        }
    }

     /**
     * Check database health
     */
    public function check_database_health() {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            return [
                'healthy' => false,
                'status' => 'error',
                'issues' => ['Database connection not available']
            ];
        }

        try {
            $health = [
                'healthy' => true,
                'status' => 'healthy',
                'size' => $this->get_database_size(),
                'tables' => [],
                'issues' => []
            ];

            // Check each table (SQLite table names)
            $tables = [
                'ip_data',
                'sources',
                'providers',
                'jobs',
                'stats_daily',
                'cache'
            ];

            foreach ($tables as $table) {
                try {
                    $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM {$table}");
                    $stmt->execute();
                    $result = $stmt->fetch();
                    $health['tables'][$table] = $result['count'] ?? 0;
                } catch (\Exception $e) {
                    $health['issues'][] = "Table {$table}: " . $e->getMessage();
                    $health['status'] = 'error';
                    $health['healthy'] = false;
                }
            }

            return $health;
        } catch (Exception $e) {
            return [
                'healthy' => false,
                'status' => 'error',
                'issues' => [$e->getMessage()]
            ];
        }
    }

     /**
      * Get daily statistics
      */
    public function get_daily_stats($date = null) {
        if ($date === null) {
            $date = current_time('Y-m-d');
        }

        $stmt = $this->pdo->prepare(
            "SELECT * FROM stats_daily WHERE day = ?"
        );

        $stmt->execute([$date]);
        $stats = $stmt->fetch();

        if (!$stats) {
            // Create empty stats for the day
            $this->create_daily_stats($date);
            $stmt->execute([$date]);
            $stats = $stmt->fetch();
        }

        return $stats;
    }

    /**
     * Update daily statistics
     */
    public function update_daily_stats($date, $field, $increment = 1) {
        $stmt = $this->pdo->prepare(
            "UPDATE stats_daily
             SET {$field} = {$field} + ?, updated_at = ?
             WHERE day = ?"
        );

        return $stmt->execute([$increment, ipinsight_time(), $date]);
    }

    /**
     * Create daily stats record
     */
    private function create_daily_stats($date) {
        $stmt = $this->pdo->prepare(
            "INSERT OR IGNORE INTO stats_daily
             (day, created_at, updated_at)
             VALUES (?, ?, ?)"
        );

        $time = ipinsight_time();
        return $stmt->execute([$date, $time, $time]);
    }

    /**
     * Get providers
     */
    public function get_providers($enabled_only = false) {
        $sql = "SELECT * FROM providers";

        if ($enabled_only) {
            $sql .= " WHERE enabled = 1";
        }

        $sql .= " ORDER BY weight DESC, fail_streak ASC";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Update provider statistics
     */
    public function update_provider_stats($provider_id, $success = true, $response_time = null) {
        $fields = ['total_requests = total_requests + 1'];
        $params = [];

        if ($success) {
            $fields[] = 'success_count = success_count + 1';
            $fields[] = 'fail_streak = 0';
            $fields[] = 'last_error_at = NULL';
            $fields[] = 'last_error_msg = NULL';
        } else {
            $fields[] = 'fail_streak = fail_streak + 1';
            $fields[] = 'last_error_at = ?';
            $params[] = ipinsight_time();
        }

        if ($response_time !== null) {
            $fields[] = 'avg_response_time = (avg_response_time + ?) / 2';
            $params[] = $response_time;
        }

        $fields[] = 'updated_at = ?';
        $params[] = ipinsight_time();
        $params[] = $provider_id;

        $stmt = $this->pdo->prepare(
            "UPDATE providers SET " . implode(', ', $fields) . " WHERE id = ?"
        );

        return $stmt->execute($params);
    }

    /**
     * Reset daily provider quotas
     */
    public function reset_provider_quotas() {
        $stmt = $this->pdo->prepare(
            "UPDATE providers
             SET used_today = 0, last_reset_date = ?, updated_at = ?
             WHERE quota_day IS NOT NULL"
        );

        $today = current_time('Y-m-d');
        return $stmt->execute([$today, ipinsight_time()]);
    }

    /**
     * Get provider by type
     */
    public function get_provider($type) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM providers WHERE name = ?"
        );

        $stmt->execute([$type]);
        return $stmt->fetch();
    }

    /**
     * Update provider
     */
    public function update_provider($type, $data) {
        $fields = [];
        $params = [];

        $allowed_fields = [
            'base_url', 'api_key', 'weight', 'enabled', 'quota_day',
            'used_today', 'reset_hour', 'last_reset_date', 'last_error_at',
            'last_error_msg', 'fail_streak', 'success_count', 'total_requests',
            'avg_response_time', 'last_used_at', 'daily_requests', 'quota_reset_at'
        ];

        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $fields[] = "{$field} = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = ?';
        $params[] = ipinsight_time();
        $params[] = $type;

        $stmt = $this->pdo->prepare(
            "UPDATE providers SET " . implode(', ', $fields) . " WHERE name = ?"
        );

        return $stmt->execute($params);
    }

    /**
     * Get provider total requests
     */
    public function get_provider_total_requests($type) {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for get_provider_total_requests()', 'warning');
            return 0;
        }

        try {
            $stmt = $this->pdo->prepare(
                "SELECT total_requests FROM providers WHERE name = ?"
            );

            $stmt->execute([$type]);
            $result = $stmt->fetchColumn();

            return $result ? (int) $result : 0;
        } catch (\Exception $e) {
            ipinsight_log('Failed to get provider total requests: ' . $e->getMessage(), 'error');
            return 0;
        }
    }

    /**
     * Get active providers
     */
    public function get_active_providers() {
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for get_active_providers()', 'warning');
            return [];
        }

        try {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM providers WHERE enabled = 1 ORDER BY weight DESC, fail_streak ASC"
            );

            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            ipinsight_log('Failed to get active providers: ' . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Get jobs
     */
    public function get_jobs($args = null, $limit = 50) {
        // Support legacy signature get_jobs($status, $limit)
        if (!is_array($args)) {
            $status = $args;
            $args = [];
            if ($status !== null) {
                $args['status'] = $status;
            }
            $args['limit'] = $limit;
        }

        $sql = "SELECT * FROM jobs";
        $where = [];
        $params = [];

        // Filters
        if (isset($args['status'])) {
            if (is_array($args['status'])) {
                $placeholders = implode(',', array_fill(0, count($args['status']), '?'));
                $where[] = "status IN ($placeholders)";
                foreach ($args['status'] as $st) { $params[] = $st; }
            } else {
                $where[] = "status = ?";
                $params[] = $args['status'];
            }
        }

        if (isset($args['type'])) {
            $where[] = "type = ?";
            $params[] = $args['type'];
        }

        if (isset($args['before'])) {
            $where[] = "created_at < ?";
            $params[] = $args['before'];
        }

        if (isset($args['after'])) {
            $where[] = "created_at > ?";
            $params[] = $args['after'];
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        // Order
        $order = isset($args['order']) ? $args['order'] : 'created_at DESC';
        $sql .= ' ORDER BY ' . $order;

        // Limit
        $lim = isset($args['limit']) ? (int)$args['limit'] : (int)$limit;
        if ($lim <= 0) { $lim = 50; }
        $sql .= ' LIMIT ' . $lim;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Create job
     */
    public function create_job($type, $meta = [], $priority = 5) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO jobs
             (type, status, priority, meta_json, created_at, updated_at)
             VALUES (?, 'pending', ?, ?, ?, ?)"
        );

        $time = ipinsight_time();
        $meta_json = !empty($meta) ? wp_json_encode($meta) : null;

        if ($stmt->execute([$type, $priority, $meta_json, $time, $time])) {
            return $this->pdo->lastInsertId();
        }

        return false;
    }

    /**
     * Update job status
     */
    public function update_job($job_id, $data) {
        $fields = [];
        $params = [];

        $allowed_fields = [
            'status', 'progress', 'total_items', 'processed_items',
            'error_count', 'last_error', 'started_at', 'finished_at'
        ];

        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $fields[] = "{$field} = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = ?';
        $params[] = ipinsight_time();
        $params[] = $job_id;

        $stmt = $this->pdo->prepare(
            "UPDATE jobs SET " . implode(', ', $fields) . " WHERE id = ?"
        );

        return $stmt->execute($params);
    }

    /**
     * Clean up old data
     */
    public function cleanup_old_data($days = 30) {
        $cutoff_time = ipinsight_time() - ($days * 24 * 60 * 60);

        $this->pdo->beginTransaction();

        try {
            // Clean up old jobs
            $stmt = $this->pdo->prepare(
                "DELETE FROM jobs
                 WHERE status IN ('completed', 'failed')
                 AND finished_at < ?"
            );
            $stmt->execute([$cutoff_time]);

            // Clean up old stats
            $old_date = date('Y-m-d', $cutoff_time);
            $stmt = $this->pdo->prepare(
                "DELETE FROM stats_daily WHERE day < ?"
            );
            $stmt->execute([$old_date]);

            // Clean up expired cache
            $stmt = $this->pdo->prepare(
                "DELETE FROM cache WHERE expires_at < ?"
            );
            $stmt->execute([ipinsight_time()]);

            $this->pdo->commit();
            return true;

        } catch (\Exception $e) {
            $this->pdo->rollBack();
            ipinsight_log('Cleanup failed: ' . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Vacuum database
     */
    public function vacuum() {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for vacuum()', 'warning');
            return false;
        }

        try {
            $this->pdo->exec('VACUUM');
            return true;
        } catch (\Exception $e) {
            ipinsight_log('Vacuum failed: ' . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Delete job by ID
     */
    public function delete_job($job_id) {
        if (!$this->is_ready()) {
            ipinsight_log('Database not ready for delete_job()', 'warning');
            return false;
        }

        try {
            $stmt = $this->pdo->prepare("DELETE FROM jobs WHERE id = ?");
            return $stmt->execute([$job_id]);
        } catch (\Exception $e) {
            ipinsight_log('Failed to delete job: ' . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Get database file size
     */
    public function get_database_size() {
        return file_exists($this->db_path) ? filesize($this->db_path) : 0;
    }

    /**
     * Get recent activity (placeholder method to prevent fatals)
     */
    public function get_recent_activity($limit = 10) {
        if (!$this->is_ready()) {
            return [];
        }

        try {
            // Get recent jobs as activity
            $stmt = $this->pdo->prepare(
                "SELECT type as activity_type, status, created_at, updated_at
                 FROM jobs
                 ORDER BY created_at DESC
                 LIMIT ?"
            );
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            ipinsight_log('Failed to get recent activity: ' . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Get job by ID
     */
    public function get_job($job_id) {
        if (!$this->is_ready()) {
            return null;
        }

        try {
            $stmt = $this->pdo->prepare("SELECT * FROM jobs WHERE id = ?");
            $stmt->execute([$job_id]);
            return $stmt->fetch();
        } catch (\Exception $e) {
            ipinsight_log('Failed to get job: ' . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Check database health
     */
    public function check_health() {
        // Check if database connection is ready
        if (!$this->is_ready()) {
            return [
                'status' => 'error',
                'error' => 'Database connection not available'
            ];
        }

        try {
            // Test basic query
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM ip_data");
            $count = $stmt->fetchColumn();

            // Check integrity
            $stmt = $this->pdo->query("PRAGMA integrity_check");
            $integrity = $stmt->fetchColumn();

            return [
                'status' => 'healthy',
                'record_count' => $count,
                'integrity' => $integrity,
                'size' => $this->get_database_size()
            ];

        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get import statistics
     */
    public function get_import_statistics() {
        if (!$this->is_ready()) {
            return [];
        }

        try {
            // Get total records count
            $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM ip_data");
            $total_records = $stmt->fetch()['total'] ?? 0;

            // Get job statistics
            $stmt = $this->pdo->query("
                SELECT
                    COUNT(*) as total_jobs,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_jobs,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_jobs,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_jobs,
                    SUM(CASE WHEN status = 'running' THEN 1 ELSE 0 END) as running_jobs
                FROM jobs
                WHERE type = '" . IPINSIGHT_JOB_TYPE_IMPORT . "'
            ");
            $job_stats = $stmt->fetch();

            // Get recent activity (last 30 days)
            $thirty_days_ago = time() - (30 * 24 * 60 * 60);
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as recent_imports
                FROM jobs
                WHERE type = ? AND created_at > ? AND status = 'completed'
            ");
            $stmt->execute([IPINSIGHT_JOB_TYPE_IMPORT, $thirty_days_ago]);
            $recent_imports = $stmt->fetch()['recent_imports'] ?? 0;

            return [
                'total_records' => (int) $total_records,
                'total_jobs' => (int) ($job_stats['total_jobs'] ?? 0),
                'completed_jobs' => (int) ($job_stats['completed_jobs'] ?? 0),
                'failed_jobs' => (int) ($job_stats['failed_jobs'] ?? 0),
                'pending_jobs' => (int) ($job_stats['pending_jobs'] ?? 0),
                'running_jobs' => (int) ($job_stats['running_jobs'] ?? 0),
                'recent_imports' => (int) $recent_imports,
            ];

        } catch (\Exception $e) {
            ipinsight_log('Failed to get import statistics: ' . $e->getMessage(), 'error');
            return [];
        }
    }
}