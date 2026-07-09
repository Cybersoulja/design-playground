<?php
/**
 * Plugin Name: Design Playground Sync
 * Plugin URI: https://github.com/oneseco-media/design-playground-sync
 * Description: Connect your WordPress site to Design Playground. Store and sync design tokens (colors, typography, spacing) across instances.
 * Version: 1.0.0
 * Author: Oneseco Media
 * Author URI: https://oneseco.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: design-playground-sync
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('DPS_VERSION', '1.0.0');
define('DPS_FILE', __FILE__);
define('DPS_DIR', plugin_dir_path(__FILE__));
define('DPS_URL', plugin_dir_url(__FILE__));
define('DPS_BASENAME', plugin_basename(__FILE__));

// Autoload files
require_once DPS_DIR . 'includes/class-api-client.php';
require_once DPS_DIR . 'includes/class-design-tokens.php';
require_once DPS_DIR . 'includes/class-sync-manager.php';
require_once DPS_DIR . 'admin/class-admin-page.php';

// Initialize plugin
class Design_Playground_Sync {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->hooks();
    }

    private function hooks() {
        add_action('plugins_loaded', [$this, 'on_plugins_loaded']);
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    public function on_plugins_loaded() {
        // Load text domain
        load_plugin_textdomain('design-playground-sync', false, dirname(DPS_BASENAME) . '/languages');

        // Initialize admin
        if (is_admin()) {
            DPS_Admin_Page::get_instance();
        }
    }

    public function register_admin_menu() {
        add_menu_page(
            __('Design Playground', 'design-playground-sync'),
            __('Design Playground', 'design-playground-sync'),
            'manage_options',
            'design-playground-sync',
            [DPS_Admin_Page::get_instance(), 'render'],
            'dashicons-admin-appearance',
            70
        );
    }

    public function register_rest_routes() {
        register_rest_route('dps/v1', '/config', [
            'methods' => 'GET',
            'callback' => [$this, 'get_config'],
            'permission_callback' => [$this, 'check_api_permission'],
        ]);

        register_rest_route('dps/v1', '/config', [
            'methods' => 'POST',
            'callback' => [$this, 'save_config'],
            'permission_callback' => [$this, 'check_api_permission'],
        ]);

        register_rest_route('dps/v1', '/sync', [
            'methods' => 'POST',
            'callback' => [$this, 'sync_tokens'],
            'permission_callback' => [$this, 'check_api_permission'],
        ]);
    }

    public function get_config(WP_REST_Request $request) {
        $config = get_option('dps_design_config', []);
        return rest_ensure_response($config);
    }

    public function save_config(WP_REST_Request $request) {
        $params = $request->get_json_params();
        update_option('dps_design_config', $params);
        do_action('dps_config_saved', $params);
        return rest_ensure_response(['success' => true, 'config' => $params]);
    }

    public function sync_tokens(WP_REST_Request $request) {
        $params = $request->get_json_params();
        $manager = DPS_Sync_Manager::get_instance();
        $result = $manager->apply_tokens($params);
        return rest_ensure_response($result);
    }

    public function check_api_permission() {
        return current_user_can('manage_options');
    }
}

// Initialize plugin
Design_Playground_Sync::get_instance();

// Activation/deactivation hooks
register_activation_hook(__FILE__, function() {
    // Set default options
    if (!get_option('dps_api_endpoint')) {
        update_option('dps_api_endpoint', 'https://design-playground.pages.dev');
    }
});

register_deactivation_hook(__FILE__, function() {
    // Clean up if needed
});
