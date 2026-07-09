<?php
/**
 * Admin Page
 * 
 * WordPress admin interface for Design Playground Sync
 */

if (!defined('ABSPATH')) {
    exit;
}

class DPS_Admin_Page {
    private static $instance = null;
    private $api_client;
    private $sync_manager;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->api_client = DPS_API_Client::get_instance();
        $this->sync_manager = DPS_Sync_Manager::get_instance();
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function render() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'design-playground-sync'));
        }

        // Handle form submissions
        $this->handle_actions();

        // Get current state
        $endpoint = get_option('dps_api_endpoint', '');
        $connection_status = $this->test_connection();
        $current_tokens = DPS_Design_Tokens::get_instance()->get_current_tokens();
        $last_config = get_option('dps_last_config', []);
        $last_sync = get_option('dps_last_sync', '');

        ?>
        <div class="wrap dps-admin">
            <h1><?php esc_html_e('Design Playground Sync', 'design-playground-sync'); ?></h1>

            <!-- Connection Status -->
            <div class="dps-card dps-status-card">
                <h2><?php esc_html_e('Connection Status', 'design-playground-sync'); ?></h2>
                <div class="dps-status <?php echo $connection_status ? 'connected' : 'disconnected'; ?>">
                    <span class="status-icon">
                        <?php echo $connection_status ? '✓' : '✗'; ?>
                    </span>
                    <span class="status-text">
                        <?php echo $connection_status 
                            ? __('Connected to Design Playground', 'design-playground-sync')
                            : __('Not connected', 'design-playground-sync');
                        ?>
                    </span>
                </div>

                <form method="post" class="dps-form">
                    <?php wp_nonce_field('dps_settings_nonce'); ?>
                    <input type="hidden" name="dps_action" value="update_endpoint">

                    <div class="form-group">
                        <label for="dps_api_endpoint">
                            <?php esc_html_e('API Endpoint', 'design-playground-sync'); ?>
                        </label>
                        <input 
                            type="url"
                            id="dps_api_endpoint"
                            name="dps_api_endpoint"
                            value="<?php echo esc_url($endpoint); ?>"
                            placeholder="https://design-playground.pages.dev"
                            class="widefat"
                        />
                        <small><?php esc_html_e('URL of your Design Playground instance', 'design-playground-sync'); ?></small>
                    </div>

                    <button type="submit" class="button button-primary">
                        <?php esc_html_e('Update & Test Connection', 'design-playground-sync'); ?>
                    </button>
                </form>
            </div>

            <!-- Sync Controls -->
            <div class="dps-card">
                <h2><?php esc_html_e('Synchronization', 'design-playground-sync'); ?></h2>

                <div class="dps-sync-actions">
                    <form method="post" class="dps-form dps-inline">
                        <?php wp_nonce_field('dps_sync_nonce'); ?>
                        <input type="hidden" name="dps_action" value="pull">
                        <button type="submit" class="button button-primary">
                            ⬇ <?php esc_html_e('Pull from Design Playground', 'design-playground-sync'); ?>
                        </button>
                        <small><?php esc_html_e('Download latest design tokens to WordPress', 'design-playground-sync'); ?></small>
                    </form>

                    <form method="post" class="dps-form dps-inline">
                        <?php wp_nonce_field('dps_sync_nonce'); ?>
                        <input type="hidden" name="dps_action" value="push">
                        <button type="submit" class="button button-secondary">
                            ⬆ <?php esc_html_e('Push to Design Playground', 'design-playground-sync'); ?>
                        </button>
                        <small><?php esc_html_e('Upload current WordPress design to Design Playground', 'design-playground-sync'); ?></small>
                    </form>
                </div>

                <?php if ($last_sync) : ?>
                    <p class="dps-last-sync">
                        <?php 
                        printf(
                            __('Last synced: %s', 'design-playground-sync'),
                            esc_html($last_sync)
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Current Design Tokens -->
            <div class="dps-card">
                <h2><?php esc_html_e('Current Design Tokens', 'design-playground-sync'); ?></h2>

                <div class="dps-tokens-view">
                    <!-- Colors -->
                    <?php if (!empty($current_tokens['colors'])) : ?>
                        <div class="dps-token-section">
                            <h3><?php esc_html_e('Colors', 'design-playground-sync'); ?></h3>
                            <div class="dps-color-grid">
                                <?php foreach ($current_tokens['colors'] as $name => $value) : ?>
                                    <div class="dps-color-item">
                                        <div class="dps-color-swatch" style="background-color: <?php echo esc_attr($value); ?>"></div>
                                        <div class="dps-color-info">
                                            <div class="dps-color-name"><?php echo esc_html($name); ?></div>
                                            <div class="dps-color-value"><?php echo esc_html($value); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Typography -->
                    <?php if (!empty($current_tokens['typography'])) : ?>
                        <div class="dps-token-section">
                            <h3><?php esc_html_e('Typography', 'design-playground-sync'); ?></h3>
                            <table class="widefat">
                                <tbody>
                                    <?php foreach ($current_tokens['typography'] as $name => $value) : ?>
                                        <tr>
                                            <td><strong><?php echo esc_html($name); ?></strong></td>
                                            <td><?php echo esc_html($value); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <!-- Spacing -->
                    <?php if (!empty($current_tokens['spacing'])) : ?>
                        <div class="dps-token-section">
                            <h3><?php esc_html_e('Spacing', 'design-playground-sync'); ?></h3>
                            <table class="widefat">
                                <tbody>
                                    <?php foreach ($current_tokens['spacing'] as $name => $value) : ?>
                                        <tr>
                                            <td><strong><?php echo esc_html($name); ?></strong></td>
                                            <td><?php echo esc_html($value); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (empty($current_tokens['colors']) && empty($current_tokens['typography']) && empty($current_tokens['spacing'])) : ?>
                    <p><?php esc_html_e('No design tokens configured yet. Pull from Design Playground or configure tokens in your theme.', 'design-playground-sync'); ?></p>
                <?php endif; ?>
            </div>

            <!-- Last Configuration -->
            <?php if (!empty($last_config)) : ?>
                <div class="dps-card">
                    <h2><?php esc_html_e('Last Synced Configuration', 'design-playground-sync'); ?></h2>
                    <table class="widefat">
                        <tr>
                            <td><strong><?php esc_html_e('Name', 'design-playground-sync'); ?></strong></td>
                            <td><?php echo esc_html($last_config['name'] ?? ''); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('ID', 'design-playground-sync'); ?></strong></td>
                            <td><?php echo esc_html($last_config['id'] ?? ''); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Synced', 'design-playground-sync'); ?></strong></td>
                            <td><?php echo esc_html($last_sync ?? ''); ?></td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <style>
            .dps-admin {
                max-width: 900px;
            }

            .dps-card {
                background: white;
                border: 1px solid #ddd;
                border-radius: 4px;
                padding: 20px;
                margin-top: 20px;
                box-shadow: 0 1px 1px rgba(0,0,0,0.04);
            }

            .dps-card h2 {
                margin-top: 0;
                border-bottom: 1px solid #eee;
                padding-bottom: 10px;
            }

            .dps-card h3 {
                margin-top: 20px;
                margin-bottom: 10px;
            }

            .dps-status {
                display: flex;
                align-items: center;
                padding: 15px;
                border-radius: 4px;
                margin-bottom: 20px;
                font-size: 16px;
                font-weight: bold;
            }

            .dps-status.connected {
                background-color: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
            }

            .dps-status.disconnected {
                background-color: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
            }

            .status-icon {
                font-size: 24px;
                margin-right: 10px;
            }

            .dps-form {
                margin-bottom: 15px;
            }

            .form-group {
                margin-bottom: 15px;
            }

            .form-group label {
                display: block;
                font-weight: bold;
                margin-bottom: 5px;
            }

            .form-group small {
                display: block;
                color: #666;
                margin-top: 5px;
            }

            .dps-sync-actions {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
                margin-bottom: 20px;
            }

            .dps-inline {
                margin: 0;
            }

            .dps-last-sync {
                color: #666;
                font-style: italic;
            }

            .dps-color-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 15px;
                margin-bottom: 15px;
            }

            .dps-color-item {
                border: 1px solid #ddd;
                border-radius: 4px;
                overflow: hidden;
            }

            .dps-color-swatch {
                width: 100%;
                height: 60px;
            }

            .dps-color-info {
                padding: 10px;
                background: #f5f5f5;
            }

            .dps-color-name {
                font-size: 12px;
                font-weight: bold;
                margin-bottom: 3px;
            }

            .dps-color-value {
                font-size: 11px;
                color: #666;
                font-family: monospace;
            }

            .dps-token-section {
                margin-bottom: 30px;
            }

            .dps-token-section table {
                margin-top: 10px;
            }

            .dps-token-section table td {
                padding: 10px;
                vertical-align: middle;
            }

            .dps-token-section table tr:nth-child(even) {
                background-color: #f5f5f5;
            }

            @media (max-width: 768px) {
                .dps-sync-actions {
                    grid-template-columns: 1fr;
                }

                .dps-color-grid {
                    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                }
            }
        </style>
        <?php
    }

    private function handle_actions() {
        if (!isset($_POST['dps_action'])) {
            return;
        }

        $action = sanitize_text_field($_POST['dps_action']);

        if ($action === 'update_endpoint') {
            check_admin_referer('dps_settings_nonce');
            $endpoint = esc_url_raw($_POST['dps_api_endpoint'] ?? '');
            if ($endpoint) {
                $this->api_client->set_endpoint($endpoint);
                add_settings_error(
                    'dps_settings',
                    'dps_endpoint_updated',
                    __('Endpoint updated and connection tested', 'design-playground-sync'),
                    'updated'
                );
            }
        } elseif ($action === 'pull') {
            check_admin_referer('dps_sync_nonce');
            $result = $this->sync_manager->pull_from_playground();
            if ($result['success']) {
                add_settings_error(
                    'dps_sync',
                    'dps_pull_success',
                    sprintf(
                        __('Successfully synced: %s', 'design-playground-sync'),
                        $result['config_name']
                    ),
                    'updated'
                );
            } else {
                add_settings_error(
                    'dps_sync',
                    'dps_pull_error',
                    $result['error'],
                    'error'
                );
            }
        } elseif ($action === 'push') {
            check_admin_referer('dps_sync_nonce');
            $result = $this->sync_manager->push_to_playground();
            if ($result['success']) {
                add_settings_error(
                    'dps_sync',
                    'dps_push_success',
                    sprintf(
                        __('Successfully pushed config: %s', 'design-playground-sync'),
                        $result['config_id']
                    ),
                    'updated'
                );
            } else {
                add_settings_error(
                    'dps_sync',
                    'dps_push_error',
                    $result['error'],
                    'error'
                );
            }
        }

        settings_errors();
    }

    private function test_connection() {
        return $this->api_client->test_connection();
    }

    public function enqueue_assets($hook) {
        if (strpos($hook, 'design-playground-sync') === false) {
            return;
        }

        wp_enqueue_style(
            'dps-admin',
            DPS_URL . 'assets/admin.css',
            [],
            DPS_VERSION
        );
    }
}
