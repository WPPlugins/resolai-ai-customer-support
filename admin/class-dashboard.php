<?php

if (!defined('ABSPATH')) exit;

class WpReplai_Dashboard {

    static $instance = null;

    static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new WpReplai_Dashboard();
        }
        return self::$instance;
    }

    function __construct() {
        add_action('wp_ajax_wpreplai_toggle_widget', [$this, 'handle_toggle_widget']);
    }

    function render() {
        include __DIR__ . '/screens/dashboard.php';
    }

    function handle_toggle_widget() {
        check_ajax_referer('wpreplai_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        update_option('wpreplai_widget_enabled', sanitize_text_field(wp_unslash($_POST['enabled'] ?? '')) === '1' ? '1' : '0');
        wp_send_json_success();
    }

    // Credit left on the OpenRouter account, cached for 15 minutes. Null when unavailable.
    function get_credits() {
        $key = get_option('wpreplai_api_key', '');
        if (!$key) return null;

        $cache_key = 'wpreplai_credits_' . md5($key);
        $credits   = get_transient($cache_key);

        if ($credits === false) {
            $response = wp_remote_get('https://openrouter.ai/api/v1/credits', [
                'timeout' => 10,
                'headers' => ['Authorization' => 'Bearer ' . $key],
            ]);

            $data    = json_decode(wp_remote_retrieve_body($response), true);
            $credits = isset($data['data']['total_credits'])
                ? ['total' => (float) $data['data']['total_credits'], 'used' => (float) $data['data']['total_usage']]
                : [];

            set_transient($cache_key, $credits, 15 * MINUTE_IN_SECONDS);
        }

        return $credits ?: null;
    }

    static function format_tokens($n) {
        if ($n >= 1000000) return round($n / 1000000, 2) . 'M';
        if ($n >= 1000) return round($n / 1000, 1) . 'K';
        return (string) $n;
    }

    static function format_cost($n) {
        return '$' . number_format($n, $n > 0 && $n < 1 ? 4 : 2);
    }
}
