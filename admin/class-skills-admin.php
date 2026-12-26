<?php

if (!defined('ABSPATH')) exit;

class WpReplai_SkillsAdmin {

    static $instance = null;

    static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new WpReplai_SkillsAdmin();
        }
        return self::$instance;
    }

    function __construct() {
        add_action('wp_ajax_wpreplai_toggle_skill',  [$this, 'handle_toggle']);
        add_action('wp_ajax_wpreplai_delete_skill',  [$this, 'handle_delete']);
        add_action('wp_ajax_wpreplai_save_skill',    [$this, 'handle_save']);
        add_action('wp_ajax_wpreplai_preview_skill', [$this, 'handle_preview']);
    }

    function render_list() {
        include __DIR__ . '/screens/skills.php';
    }

    function render_edit() {
        include __DIR__ . '/screens/skill-edit.php';
    }

    // Skills are stored by slug ("refund-policy") and shown as a title ("Refund Policy").
    static function label(string $name): string {
        // Brand names that title case gets wrong
        return strtr(ucwords(str_replace('-', ' ', $name)), ['Woocommerce' => 'WooCommerce', 'Wordpress' => 'WordPress', 'Youtube' => 'YouTube']);
    }

    static function slug(string $label): string {
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(remove_accents($label))), '-');
    }

    function handle_toggle() {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $name    = sanitize_text_field(wp_unslash($_POST['skill'] ?? ''));
        $enabled = sanitize_text_field(wp_unslash($_POST['enabled'] ?? '')) === '1';

        WpReplai_DB::getInstance()->toggle_skill($name, $enabled);
        wp_send_json_success();
    }

    function handle_delete() {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $name  = sanitize_text_field(wp_unslash($_POST['skill'] ?? ''));
        $skill = WpReplai_DB::getInstance()->get_skill($name);

        if (!$skill || $skill['is_builtin']) {
            wp_send_json_error(['message' => 'Built-in skills cannot be deleted.']);
        }

        WpReplai_DB::getInstance()->delete_skill($name);

        wp_send_json_success(['redirect' => admin_url('admin.php?page=wpreplai-skills')]);
    }

    // Creates a skill, or replaces $original_name, which also renames it. Also used by AI agents (classes/abilities.php).
    // Returns true or a WP_Error. The error code is "name" when the name is the problem.
    static function save(string $name, string $description, string $body, bool $enabled, string $original_name = '') {
        if ($name === '') {
            return new WP_Error('name', 'Give the skill a name.');
        }

        $db       = WpReplai_DB::getInstance();
        $original = $original_name ? $db->get_skill($original_name) : null;

        if ($original && $original['is_builtin']) {
            return new WP_Error('builtin', 'Built-in skills cannot be edited.');
        }

        if ($name !== $original_name && $db->get_skill($name)) {
            return new WP_Error('name', 'A skill with this name already exists.');
        }

        $data = [
            'name'        => $name,
            'description' => $description,
            'body'        => $body,
            'is_builtin'  => 0,
            'is_enabled'  => $enabled ? 1 : 0,
        ];

        // Renaming: replace the old record, keeping when it was created
        if ($original && $name !== $original_name) {
            $data['created_at'] = $original['created_at'];
            $db->delete_skill($original_name);
        }

        return $db->save_skill($data) ? true : new WP_Error('failed', 'Failed to save skill.');
    }

    function handle_save() {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $name          = self::slug(sanitize_text_field(wp_unslash($_POST['label'] ?? '')));
        $original_name = sanitize_text_field(wp_unslash($_POST['original_name'] ?? ''));
        $description   = sanitize_text_field(wp_unslash($_POST['description'] ?? ''));
        $body          = sanitize_textarea_field(wp_unslash($_POST['body'] ?? ''));
        $enabled       = sanitize_text_field(wp_unslash($_POST['enabled'] ?? '1')) === '1';

        $saved = self::save($name, $description, $body, $enabled, $original_name);

        if (is_wp_error($saved)) {
            wp_send_json_error(($saved->get_error_code() === 'name' ? ['field' => 'name'] : []) + ['message' => $saved->get_error_message()]);
        }

        // New or renamed skills reload at their own address
        $url = $name !== $original_name ? admin_url('admin.php?page=wpreplai-skill-edit&saved=1&skill=' . $name) : '';

        wp_send_json_success(['redirect' => $url]);
    }

    function handle_preview() {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $parsedown = new WpReplai_Parsedown();
        $parsedown->setSafeMode(true);

        wp_send_json_success(['html' => wp_kses_post($parsedown->text(wp_kses_post(wp_unslash($_POST['body'] ?? ''))))]);
    }
}
