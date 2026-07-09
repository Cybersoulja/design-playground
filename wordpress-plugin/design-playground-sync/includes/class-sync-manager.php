<?php
/**
 * Sync Manager
 * 
 * Orchestrates synchronization of design tokens between WordPress and Design Playground
 */

if (!defined('ABSPATH')) {
    exit;
}

class DPS_Sync_Manager {
    private static $instance = null;
    private $api_client;
    private $tokens;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->api_client = DPS_API_Client::get_instance();
        $this->tokens = DPS_Design_Tokens::get_instance();
    }

    /**
     * Sync from Design Playground to WordPress
     * 
     * Fetches config from Design Playground and applies tokens to WordPress
     */
    public function pull_from_playground($config_id = null) {
        try {
            // Get config from Design Playground
            if ($config_id) {
                $response = $this->api_client->get_config($config_id);
            } else {
                $response = $this->api_client->get_configs();
                if (!empty($response['data']) && is_array($response['data'])) {
                    // Get the first/most recent config
                    $first = reset($response['data']);
                    $config_id = $first['id'] ?? null;
                    
                    if (!$config_id) {
                        return ['success' => false, 'error' => 'No configs available'];
                    }

                    $response = $this->api_client->get_config($config_id);
                }
            }

            if (!$response['success']) {
                return [
                    'success' => false,
                    'error' => $response['error'] ?? 'Failed to fetch config',
                ];
            }

            $config = $response['data'];
            $state = $config['state'] ?? [];

            // Parse tokens from config
            $tokens = $this->tokens->parse_tokens($state);

            // Apply tokens to WordPress
            $applied = $this->tokens->apply_to_theme($tokens);

            // Store last synced config
            update_option('dps_last_config', $config);
            update_option('dps_last_sync', current_time('mysql'));

            // Log sync event
            $this->log_sync('pull', $config_id, true, 'Synced from Design Playground');

            do_action('dps_sync_complete', 'pull', $config_id, $tokens);

            return [
                'success' => true,
                'config_id' => $config_id,
                'config_name' => $config['name'] ?? 'Unknown',
                'tokens' => $tokens,
                'applied' => $applied,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Sync from WordPress to Design Playground
     * 
     * Pushes current WordPress design settings to Design Playground
     */
    public function push_to_playground($name = null) {
        try {
            // Get current tokens from WordPress
            $current_tokens = $this->tokens->get_current_tokens();

            if (!$name) {
                $name = 'WordPress - ' . get_bloginfo('name') . ' - ' . current_time('Y-m-d H:i');
            }

            $state = [
                'theme' => [
                    'colors' => $current_tokens['colors'],
                    'typography' => $current_tokens['typography'],
                    'spacing' => $current_tokens['spacing'],
                ],
                'source' => 'wordpress',
                'site_name' => get_bloginfo('name'),
                'site_url' => get_bloginfo('url'),
                'pushed_at' => current_time('c'),
            ];

            // Save to Design Playground
            $response = $this->api_client->save_config($name, $state);

            if (!$response['success']) {
                return [
                    'success' => false,
                    'error' => $response['error'] ?? 'Failed to save config',
                ];
            }

            $config_id = $response['data']['id'] ?? null;

            // Store last pushed config
            update_option('dps_last_push_config', $config_id);
            update_option('dps_last_sync', current_time('mysql'));

            // Log sync event
            $this->log_sync('push', $config_id, true, 'Pushed from WordPress');

            do_action('dps_sync_complete', 'push', $config_id, $current_tokens);

            return [
                'success' => true,
                'config_id' => $config_id,
                'config_name' => $name,
                'tokens' => $current_tokens,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Apply tokens directly
     * 
     * Used by REST API to apply tokens from incoming request
     */
    public function apply_tokens($state) {
        try {
            $tokens = $this->tokens->parse_tokens($state);
            $applied = $this->tokens->apply_to_theme($tokens);

            update_option('dps_last_sync', current_time('mysql'));

            return [
                'success' => true,
                'tokens' => $tokens,
                'applied' => $applied,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get sync history
     */
    public function get_sync_history($limit = 10) {
        global $wpdb;

        $table = $wpdb->prefix . 'dps_sync_log';

        $query = $wpdb->prepare(
            "SELECT * FROM $table ORDER BY sync_time DESC LIMIT %d",
            $limit
        );

        return $wpdb->get_results($query);
    }

    /**
     * Log sync event
     */
    private function log_sync($direction, $config_id, $success, $message = '') {
        global $wpdb;

        $table = $wpdb->prefix . 'dps_sync_log';

        $wpdb->insert($table, [
            'direction' => $direction,
            'config_id' => $config_id,
            'success' => $success ? 1 : 0,
            'message' => $message,
            'sync_time' => current_time('mysql'),
        ]);
    }

    /**
     * Create sync log table
     */
    public static function create_log_table() {
        global $wpdb;

        $table = $wpdb->prefix . 'dps_sync_log';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY,
            direction VARCHAR(10) NOT NULL,
            config_id VARCHAR(20),
            success TINYINT(1) DEFAULT 0,
            message TEXT,
            sync_time DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX (sync_time)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}

// Create table on plugin activation
add_action('dps_activation', ['DPS_Sync_Manager', 'create_log_table']);
