<?php

if (!defined('ABSPATH')) exit;

class WpReplai_Onboarding {

    static $instance = null;

    static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new WpReplai_Onboarding();
        }
        return self::$instance;
    }

    function __construct() {
        add_action('admin_post_wpreplai_save_business',     [$this, 'handle_save_business']);
        add_action('admin_post_wpreplai_save_agent',        [$this, 'handle_save_agent']);
        add_action('admin_post_wpreplai_activate_pro',      [$this, 'handle_activate_pro']);
        add_action('wp_ajax_wpreplai_verify_key',           [$this, 'handle_verify_key']);
        add_action('wp_ajax_wpreplai_test_chat',            [$this, 'handle_test_chat']);
    }

    function render() {
        // Each screen is a template in admin/onboarding/<screen>.php
        $screens = ['welcome', 'connect', 'business', 'agent', 'live'];
        $screen  = sanitize_key(wp_unslash($_GET['screen'] ?? 'welcome')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which setup screen to show

        if (!in_array($screen, $screens, true)) {
            $screen = 'welcome';
        }

        include __DIR__ . '/onboarding/' . $screen . '.php';
    }

    function screen_url($screen) {
        return admin_url('admin.php?page=wpreplai-onboarding&screen=' . $screen);
    }

    function render_header($exit_label) {
        ?>
        <header class="wpreplai-ob-header">
            <img src="<?php echo esc_url(wpreplai_brand()['logo']); ?>" alt="<?php echo esc_attr(wpreplai_brand()['name']); ?>" class="wpreplai-ob-logo">
            <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai')); ?>" class="wpreplai-ob-skip"><?php echo esc_html($exit_label); ?></a>
        </header>
        <?php
    }

    function render_progress($current) {
        $labels = ['Account', 'Business', 'Agent', 'Go live'];
        ?>
        <nav class="wpreplai-ob-progress" aria-label="Setup progress">
            <ol>
                <?php foreach ($labels as $i => $label) :
                    $num = $i + 1;
                    $class = $num < $current ? 'is-done' : ($num === $current ? 'is-current' : '');
                    ?>
                    <?php if ($i > 0) : ?>
                        <li class="wpreplai-ob-progress-line<?php echo $num <= $current ? ' is-done' : ''; ?>" aria-hidden="true"></li>
                    <?php endif; ?>
                    <li class="<?php echo esc_attr($class); ?>"<?php echo $num === $current ? ' aria-current="step"' : ''; ?>>
                        <span class="wpreplai-ob-progress-num">
                            <?php if ($num < $current) : ?>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            <?php else : ?>
                                <?php echo (int) $num; ?>
                            <?php endif; ?>
                        </span><?php echo esc_html($label); ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>
        <?php
    }

    // "Activate Pro" in step 1: switches on the installed Pro plugin and comes back to setup
    function handle_activate_pro() {
        check_admin_referer('wpreplai_activate_pro');

        $file = wpreplai_inactive_pro_file();
        if ($file) {
            if (!current_user_can('activate_plugin', $file)) {
                wp_die('Unauthorized');
            }

            $result = activate_plugin($file);
            if (is_wp_error($result)) {
                wp_die(esc_html($result->get_error_message()), '', ['back_link' => true]);
            }

            // Pro opens Settings after it is activated. Stay in setup instead.
            delete_transient('wpreplai_pro_activation_redirect');
        }

        wp_safe_redirect($this->screen_url('connect'));
        exit;
    }

    function handle_save_business() {
        check_admin_referer('wpreplai_save_business');

        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }

        update_option('wpreplai_business_name',        sanitize_text_field(wp_unslash($_POST['business_name'] ?? '')));
        update_option('wpreplai_business_type',        sanitize_text_field(wp_unslash($_POST['business_type'] ?? '')));
        update_option('wpreplai_business_description', sanitize_textarea_field(wp_unslash($_POST['business_description'] ?? '')));

        wp_safe_redirect($this->screen_url('agent'));
        exit;
    }

    function handle_save_agent() {
        check_admin_referer('wpreplai_save_agent');

        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }

        $style = sanitize_key(wp_unslash($_POST['avatar_style'] ?? ''));
        $model = sanitize_text_field(wp_unslash($_POST['model'] ?? ''));

        update_option('wpreplai_agent_name',    sanitize_text_field(wp_unslash($_POST['agent_name'] ?? '')) ?: 'Support Agent');
        update_option('wpreplai_agent_avatar',  esc_url_raw(wp_unslash($_POST['avatar_url'] ?? '')));
        update_option('wpreplai_avatar_style',  array_key_exists($style, wpreplai_avatar_styles()) ? $style : 'mark');
        update_option('wpreplai_primary_color', sanitize_hex_color(wp_unslash($_POST['primary_color'] ?? '')) ?: '#ff7304');
        update_option('wpreplai_api_key',       sanitize_text_field(wp_unslash($_POST['api_key'] ?? '')));
        update_option('wpreplai_model',         wpreplai_is_known_model('chat', $model) ? $model : 'deepseek/deepseek-v4.1-flash');
        update_option('wpreplai_support_email', sanitize_email(wp_unslash($_POST['support_email'] ?? '')));
        update_option('wpreplai_agent_role',    sanitize_textarea_field(wp_unslash($_POST['agent_role'] ?? '')));

        // Last setup step: seed built-in skills, switch the widget on and finish onboarding.
        // Running setup again leaves the widget on or off, as the admin has it.
        WpReplai_DB::getInstance()->seed_builtin_skills();
        if (!get_option('wpreplai_onboarding_complete')) {
            update_option('wpreplai_widget_enabled', '1');
        }
        update_option('wpreplai_onboarding_complete', true);

        wp_safe_redirect($this->screen_url('live'));
        exit;
    }

    // Checks a key against OpenRouter's key info endpoint, which costs nothing to call.
    function handle_verify_key() {
        check_ajax_referer('wpreplai_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $key      = sanitize_text_field(wp_unslash($_POST['api_key'] ?? ''));
        $response = wp_remote_get('https://openrouter.ai/api/v1/key', [
            'timeout' => 10,
            'headers' => ['Authorization' => 'Bearer ' . $key],
        ]);

        if (!$key || is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            wp_send_json_error();
        }

        wp_send_json_success();
    }

    // Test chat on the Go live screen. The thread lives in the browser, nothing is saved to Conversations.
    function handle_test_chat() {
        check_ajax_referer('wpreplai_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $posted = isset($_POST['thread']) && is_array($_POST['thread']) ? map_deep(wp_unslash($_POST['thread']), 'sanitize_textarea_field') : [];

        $thread = [];
        foreach ($posted as $msg) {
            $role = is_array($msg) ? ($msg['role'] ?? '') : '';
            if (in_array($role, ['user', 'assistant'], true) && !empty($msg['content']) && is_string($msg['content'])) {
                $thread[] = ['role' => $role, 'content' => $msg['content']];
            }
        }

        if (!$thread) {
            wp_send_json_error(['message' => 'No message provided.']);
        }

        $response = wpReplai_Agent::getInstance()->call($thread);

        if (!$response['success']) {
            wp_send_json_error(['message' => $response['message']]);
        }

        $parsedown = new WpReplai_Parsedown();
        $parsedown->setSafeMode(true);

        wp_send_json_success([
            'text'    => $response['message'],
            'message' => $parsedown->text(strval($response['message'])),
        ]);
    }
}
