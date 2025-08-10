<?php
/**
 * Logger Class
 * 
 * @package IPInsight
 */

namespace IPInsight;

if (!defined('ABSPATH')) {
    exit;
}

class Logger {
    
    /**
     * Log levels
     */
    const EMERGENCY = 'emergency';
    const ALERT = 'alert';
    const CRITICAL = 'critical';
    const ERROR = 'error';
    const WARNING = 'warning';
    const NOTICE = 'notice';
    const INFO = 'info';
    const DEBUG = 'debug';
    
    /**
     * Log level priorities
     */
    private $levels = [
        self::EMERGENCY => 0,
        self::ALERT => 1,
        self::CRITICAL => 2,
        self::ERROR => 3,
        self::WARNING => 4,
        self::NOTICE => 5,
        self::INFO => 6,
        self::DEBUG => 7,
    ];
    
    /**
     * Current log level threshold
     */
    private $threshold;
    
    /**
     * Log file path
     */
    private $log_file;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->threshold = ipinsight_is_debug() ? self::DEBUG : self::WARNING;
        $this->log_file = $this->get_log_file_path();
    }
    
    /**
     * Log a message
     */
    public function log($level, $message, array $context = []) {
        if (!$this->should_log($level)) {
            return false;
        }
        
        $formatted_message = $this->format_message($level, $message, $context);
        
        // Write to file if debug is enabled
        if (ipinsight_is_debug()) {
            $this->write_to_file($formatted_message);
        }
        
        // Always write errors and above to WordPress error log
        if ($this->levels[$level] <= $this->levels[self::ERROR]) {
            error_log('[IP Insight] ' . $formatted_message);
        }
        
        // Store in database for admin viewing
        $this->store_in_database($level, $message, $context);
        
        return true;
    }
    
    /**
     * Emergency log
     */
    public function emergency($message, array $context = []) {
        return $this->log(self::EMERGENCY, $message, $context);
    }
    
    /**
     * Alert log
     */
    public function alert($message, array $context = []) {
        return $this->log(self::ALERT, $message, $context);
    }
    
    /**
     * Critical log
     */
    public function critical($message, array $context = []) {
        return $this->log(self::CRITICAL, $message, $context);
    }
    
    /**
     * Error log
     */
    public function error($message, array $context = []) {
        return $this->log(self::ERROR, $message, $context);
    }
    
    /**
     * Warning log
     */
    public function warning($message, array $context = []) {
        return $this->log(self::WARNING, $message, $context);
    }
    
    /**
     * Notice log
     */
    public function notice($message, array $context = []) {
        return $this->log(self::NOTICE, $message, $context);
    }
    
    /**
     * Info log
     */
    public function info($message, array $context = []) {
        return $this->log(self::INFO, $message, $context);
    }
    
    /**
     * Debug log
     */
    public function debug($message, array $context = []) {
        return $this->log(self::DEBUG, $message, $context);
    }
    
    /**
     * Check if should log based on level
     */
    private function should_log($level) {
        if (!isset($this->levels[$level])) {
            return false;
        }
        
        return $this->levels[$level] <= $this->levels[$this->threshold];
    }
    
    /**
     * Format log message
     */
    private function format_message($level, $message, array $context = []) {
        $timestamp = current_time('Y-m-d H:i:s');
        $level_upper = strtoupper($level);
        
        // Interpolate context variables in message
        $message = $this->interpolate($message, $context);
        
        // Add context as JSON if not empty
        $context_str = '';
        if (!empty($context)) {
            $context_str = ' ' . wp_json_encode($context, JSON_UNESCAPED_SLASHES);
        }
        
        return sprintf(
            '[%s] %s: %s%s',
            $timestamp,
            $level_upper,
            $message,
            $context_str
        );
    }
    
    /**
     * Interpolate context variables in message
     */
    private function interpolate($message, array $context = []) {
        $replace = [];
        
        foreach ($context as $key => $val) {
            if (!is_array($val) && (!is_object($val) || method_exists($val, '__toString'))) {
                $replace['{' . $key . '}'] = $val;
            }
        }
        
        return strtr($message, $replace);
    }
    
    /**
     * Write to log file
     */
    private function write_to_file($message) {
        if (!$this->log_file) {
            return false;
        }
        
        $log_dir = dirname($this->log_file);
        if (!file_exists($log_dir)) {
            wp_mkdir_p($log_dir);
        }
        
        // Rotate log file if it gets too large (10MB)
        if (file_exists($this->log_file) && filesize($this->log_file) > 10 * 1024 * 1024) {
            $this->rotate_log_file();
        }
        
        return file_put_contents(
            $this->log_file,
            $message . PHP_EOL,
            FILE_APPEND | LOCK_EX
        ) !== false;
    }
    
    /**
     * Store log in database for admin viewing
     */
    private function store_in_database($level, $message, array $context = []) {
        // Only store important logs in database to avoid bloat
        if ($this->levels[$level] > $this->levels[self::WARNING]) {
            return;
        }
        
        $logs = get_option('ipinsight_logs', []);
        
        // Keep only last 100 logs
        if (count($logs) >= 100) {
            $logs = array_slice($logs, -99);
        }
        
        $logs[] = [
            'timestamp' => current_time('timestamp'),
            'level' => $level,
            'message' => $message,
            'context' => $context,
        ];
        
        update_option('ipinsight_logs', $logs);
    }
    
    /**
     * Get log file path
     */
    private function get_log_file_path() {
        if (defined('IPINSIGHT_DEBUG_LOG')) {
            return IPINSIGHT_DEBUG_LOG;
        }
        
        $upload_dir = wp_upload_dir();
        return $upload_dir['basedir'] . '/ip-insight/debug.log';
    }
    
    /**
     * Rotate log file
     */
    private function rotate_log_file() {
        if (!file_exists($this->log_file)) {
            return;
        }
        
        $backup_file = $this->log_file . '.' . date('Y-m-d-H-i-s');
        rename($this->log_file, $backup_file);
        
        // Keep only last 5 backup files
        $log_dir = dirname($this->log_file);
        $backup_files = glob($log_dir . '/debug.log.*');
        
        if (count($backup_files) > 5) {
            // Sort by modification time
            usort($backup_files, function($a, $b) {
                return filemtime($a) - filemtime($b);
            });
            
            // Remove oldest files
            $files_to_remove = array_slice($backup_files, 0, count($backup_files) - 5);
            foreach ($files_to_remove as $file) {
                unlink($file);
            }
        }
    }
    
    /**
     * Get recent logs from database
     */
    public function get_recent_logs($limit = 50) {
        $logs = get_option('ipinsight_logs', []);
        return array_slice(array_reverse($logs), 0, $limit);
    }
    
    /**
     * Clear logs from database
     */
    public function clear_logs() {
        return delete_option('ipinsight_logs');
    }
    
    /**
     * Get log file contents
     */
    public function get_log_file_contents($lines = 100) {
        if (!file_exists($this->log_file)) {
            return '';
        }
        
        // Read last N lines efficiently
        $file = new \SplFileObject($this->log_file, 'r');
        $file->seek(PHP_INT_MAX);
        $total_lines = $file->key();
        
        $start_line = max(0, $total_lines - $lines);
        $file->seek($start_line);
        
        $content = '';
        while (!$file->eof()) {
            $content .= $file->current();
            $file->next();
        }
        
        return $content;
    }
    
    /**
     * Get log file size
     */
    public function get_log_file_size() {
        if (!file_exists($this->log_file)) {
            return 0;
        }
        
        return filesize($this->log_file);
    }
    
    /**
     * Set log level threshold
     */
    public function set_threshold($level) {
        if (isset($this->levels[$level])) {
            $this->threshold = $level;
        }
    }
    
    /**
     * Get current threshold
     */
    public function get_threshold() {
        return $this->threshold;
    }
    
    /**
     * Check if debug logging is enabled
     */
    public function is_debug_enabled() {
        return $this->threshold === self::DEBUG;
    }
}