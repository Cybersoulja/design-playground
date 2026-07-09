<?php
/**
 * API Client for Design Playground
 * 
 * Handles all HTTP communication with Design Playground API
 */

if (!defined('ABSPATH')) {
    exit;
}

class DPS_API_Client {
    private static $instance = null;
    private $endpoint;
    private $timeout = 10;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->endpoint = get_option('dps_api_endpoint', 'https://design-playground.pages.dev');
    }

    /**
     * Get all configs from Design Playground
     */
    public function get_configs() {
        $url = $this->endpoint . '/api/configs';
        return $this->request('GET', $url);
    }

    /**
     * Get single config by ID
     */
    public function get_config($config_id) {
        $url = $this->endpoint . '/api/configs/' . sanitize_text_field($config_id);
        return $this->request('GET', $url);
    }

    /**
     * Save config to Design Playground
     */
    public function save_config($name, $state) {
        $url = $this->endpoint . '/api/configs';
        $body = json_encode([
            'name' => sanitize_text_field($name),
            'state' => $state,
        ]);

        return $this->request('POST', $url, $body);
    }

    /**
     * Make HTTP request
     */
    private function request($method, $url, $body = null) {
        $args = [
            'method' => $method,
            'timeout' => $this->timeout,
            'headers' => [
                'Content-Type' => 'application/json',
                'User-Agent' => 'Design-Playground-Sync/1.0 (+https://github.com/oneseco-media)',
            ],
        ];

        if ($body) {
            $args['body'] = $body;
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return [
                'success' => false,
                'error' => $response->get_error_message(),
            ];
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code >= 200 && $code < 300) {
            $data = json_decode($body, true);
            return [
                'success' => true,
                'data' => $data,
                'code' => $code,
            ];
        }

        return [
            'success' => false,
            'error' => "API returned $code",
            'code' => $code,
            'body' => $body,
        ];
    }

    /**
     * Test connection to API
     */
    public function test_connection() {
        $result = $this->get_configs();
        return $result['success'] ?? false;
    }

    /**
     * Update API endpoint
     */
    public function set_endpoint($endpoint) {
        $endpoint = esc_url($endpoint);
        update_option('dps_api_endpoint', $endpoint);
        $this->endpoint = $endpoint;
        return $this->test_connection();
    }

    /**
     * Get current endpoint
     */
    public function get_endpoint() {
        return $this->endpoint;
    }
}
