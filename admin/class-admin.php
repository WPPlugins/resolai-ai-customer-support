<?php

if (!defined('ABSPATH')) exit;

class WpReplai_Admin
{

    static $instance = null;

    static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new WpReplai_Admin();
        }
        return self::$instance;
    }

    function __construct()
    {
        add_action('admin_menu',            [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_action('admin_init',            [$this, 'maybe_redirect']);
        add_filter('submenu_file',           [$this, 'fix_submenu_file']);
        add_action('admin_head',             [$this, 'hide_submenu_items']);
        add_filter('admin_body_class',       [$this, 'body_class']);
        add_action('wp_ajax_wpreplai_save_settings', [$this, 'handle_save_settings']);
    }

    // Redesigned screens get the full-width app layout
    function body_class($classes)
    {
        $redesigned = ['wpreplai', 'wpreplai-conversations', 'wpreplai-conversation', 'wpreplai-skills', 'wpreplai-skill-edit', 'wpreplai-settings'];
        if (in_array(sanitize_key(wp_unslash($_GET['page'] ?? '')), $redesigned, true)) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a body class
            $classes .= ' wpreplai-app-page';
        }
        return $classes;
    }

    function render_header()
    {
        include __DIR__ . '/screens/header.php';
    }

    function hide_submenu_items()
    {
        global $submenu;
        $hidden = ['wpreplai-conversation', 'wpreplai-skill-edit'];
        if (empty($submenu['wpreplai'])) return;
        foreach ($submenu['wpreplai'] as $key => $item) {
            if (in_array($item[2], $hidden)) {
                unset($submenu['wpreplai'][$key]);
            }
        }
    }

    private function get_hidden_page()
    {
        $hidden_pages = [
            'wpreplai-conversation' => 'wpreplai-conversations',
            'wpreplai-skill-edit'   => 'wpreplai-skills',
        ];
        $page = sanitize_key(wp_unslash($_GET['page'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the menu item
        return $hidden_pages[$page] ?? null;
    }

    function fix_submenu_file($submenu_file)
    {
        $match = $this->get_hidden_page();
        if ($match) {
            return $match;
        }
        return $submenu_file;
    }

    function register_menu()
    {

		$icon = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg width="48" height="52" viewBox="0 0 48 52" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M42.9092 38.8574C42.4852 40.7654 42.0486 42.4595 41.6514 43.9199C41.2539 45.3814 39.4291 45.8714 38.3398 44.8193C37.2494 43.7657 36.4983 43.0653 35.8125 42.6084C38.9783 41.8886 41.277 40.6973 42.9092 38.8574Z" fill="#F3F1F1"/>
<path d="M23.9648 5C40.7368 5 44.9297 8.72057 44.9297 23.6035C44.9297 38.0944 40.9551 42.0014 25.2646 42.1973L25.2754 42.207C24.9789 42.207 24.6906 42.2047 24.4102 42.2031C24.2628 42.2037 24.1142 42.207 23.9648 42.207C22.2198 42.207 20.611 42.1661 19.1289 42.0771C13.6035 41.8586 13.6151 41.7221 9.73633 45.0361C8.64825 45.9658 6.95368 45.4843 6.53027 44.1172C5.57537 41.0338 4.37755 36.8126 3.65137 31.6611C3.19065 29.433 3 26.7711 3 23.6035C3 23.4404 3.00289 23.2786 3.00391 23.1182C3.00156 22.8935 3 22.6674 3 22.4404L3.01074 22.4492C3.23176 8.52702 7.6354 5.00004 23.9648 5ZM17.1318 19C15.4025 19 14.0003 20.4016 14 22.1309V25.71L14.0039 25.8711C14.0879 27.5256 15.4564 28.8408 17.1318 28.8408C18.8071 28.8407 20.1748 27.5255 20.2588 25.8711L20.2627 25.71V22.1309C20.2624 20.4017 18.8611 19.0001 17.1318 19ZM30.3936 19C28.6643 19 27.2621 20.4017 27.2617 22.1309V25.71L27.2656 25.8711C27.3496 27.5256 28.7182 28.8408 30.3936 28.8408C32.0688 28.8407 33.4365 27.5255 33.5205 25.8711L33.5244 25.71V22.1309C33.524 20.4018 32.1227 19.0001 30.3936 19Z" fill="#F3F1F1"/>
</svg>
'
		);

        add_menu_page(
            wpreplai_brand()['name'],
            wpreplai_brand()['menu'],
            'manage_options',
            'wpreplai',
            [WpReplai_Dashboard::getInstance(), 'render'],
            $icon,
            58
        );

        // Rename the auto-generated duplicate of the top-level menu item
        add_submenu_page(
            'wpreplai',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'wpreplai',
            [WpReplai_Dashboard::getInstance(), 'render']
        );

        add_submenu_page(
            'wpreplai',
            'Conversations',
            'Conversations',
            'manage_options',
            'wpreplai-conversations',
            [WpReplai_Conversations::getInstance(), 'render_list']
        );

        add_submenu_page(
            'wpreplai',
            'Conversation',
            'Conversation',
            'manage_options',
            'wpreplai-conversation',
            [WpReplai_Conversations::getInstance(), 'render_detail']
        );

        add_submenu_page(
            'wpreplai',
            'Skills',
            'Skills',
            'manage_options',
            'wpreplai-skills',
            [WpReplai_SkillsAdmin::getInstance(), 'render_list']
        );

        add_submenu_page(
            'wpreplai',
            'Settings',
            'Settings',
            'manage_options',
            'wpreplai-settings',
            [$this, 'render_settings']
        );

        add_submenu_page(
            'wpreplai',
            'Edit Skill',
            'Edit Skill',
            'manage_options',
            'wpreplai-skill-edit',
            [WpReplai_SkillsAdmin::getInstance(), 'render_edit']
        );

        add_submenu_page(
            null, // hidden from menu
            'Setup',
            'Setup',
            'manage_options',
            'wpreplai-onboarding',
            [WpReplai_Onboarding::getInstance(), 'render']
        );
    }

    function enqueue($hook)
    {
        // The hook name includes the menu label, which the Pro plugin can change, so match on the page slug instead
        $page  = strpos($hook, '_page_') !== false ? substr($hook, strpos($hook, '_page_') + 6) : '';
        $pages = ['wpreplai', 'wpreplai-settings', 'wpreplai-skills', 'wpreplai-skill-edit', 'wpreplai-onboarding', 'wpreplai-conversations', 'wpreplai-conversation'];

        if (!in_array($page, $pages, true)) return;

        $base = WPREPLAI_DIR_URL . 'admin/';

        wp_enqueue_style('wpreplai-admin', $base . 'css/admin.css?v=' . WPREPLAI_VERSION, [], null);
        wp_enqueue_script('wpreplai-busy', $base . 'js/busy.js?v=' . WPREPLAI_VERSION, [], null, true);

        // Test chat: Go live screen and the header drawer on redesigned screens
        if (in_array($page, $pages, true)) {
            wp_enqueue_script('wpreplai-test-chat', $base . 'js/test-chat.js?v=' . WPREPLAI_VERSION, [], null, true);
            wp_localize_script('wpreplai-test-chat', 'wpreplaiTestChat', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('wpreplai_admin'),
            ]);
        }

        if ($page === 'wpreplai-onboarding') {
            wp_enqueue_script('wpreplai-onboarding', $base . 'js/onboarding.js?v=' . WPREPLAI_VERSION, [], null, true);

            // Hide WP admin chrome for a full-screen onboarding experience
            wp_add_inline_style('wpreplai-admin', '
                #wpcontent { width: 100%; margin-left: 0; padding-left: 0 !important; }
                #wpbody-content { padding-bottom: 0 !important; }
                #adminmenumain, #wpadminbar, #wpfooter { display: none !important; }
                html.wp-toolbar { padding-top: 0 !important; }
            ');
        }

        if ($page === 'wpreplai') {
            wp_enqueue_script('wpreplai-dashboard', $base . 'js/dashboard.js?v=' . WPREPLAI_VERSION, [], null, true);
            wp_localize_script('wpreplai-dashboard', 'wpreplaiAdmin', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('wpreplai_admin'),
            ]);
        }

        // Avatar, color and API key fields: Agent onboarding screen and Settings
        if (in_array($page, ['wpreplai-onboarding', 'wpreplai-settings'], true)) {
            wp_enqueue_script('wpreplai-model-picker', $base . 'js/model-picker.js?v=' . WPREPLAI_VERSION, [], null, true);
            wp_localize_script('wpreplai-model-picker', 'wpreplaiModels', [
                'chat' => wpreplai_model_catalog('chat'),
                'stt'  => $page === 'wpreplai-settings' ? wpreplai_model_catalog('stt') : [],
            ]);
            wp_enqueue_media();
            wp_enqueue_script('wpreplai-agent-fields', $base . 'js/agent-fields.js?v=' . WPREPLAI_VERSION, [], null, true);
            wp_localize_script('wpreplai-agent-fields', 'wpreplaiAgentFields', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('wpreplai_admin'),
            ]);
        }

        if ($page === 'wpreplai-settings') {
            wp_enqueue_script('wpreplai-settings', $base . 'js/settings.js?v=' . WPREPLAI_VERSION, [], null, true);
            wp_localize_script('wpreplai-settings', 'wpreplaiAdmin', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('wpreplai_admin'),
            ]);
        }

        if (in_array($page, ['wpreplai-skills', 'wpreplai-skill-edit'], true)) {
            wp_enqueue_script('wpreplai-skills', $base . 'js/skills.js?v=' . WPREPLAI_VERSION, [], null, true);
            wp_localize_script('wpreplai-skills', 'wpreplaiAdmin', [
                'ajax_url'  => admin_url('admin-ajax.php'),
                'nonce'     => wp_create_nonce('wpreplai_admin'),
            ]);
        }

        if (in_array($page, ['wpreplai-conversations', 'wpreplai-conversation'], true)) {
            wp_enqueue_script('wpreplai-conversations', $base . 'js/conversations.js?v=' . WPREPLAI_VERSION, [], null, true);
            wp_localize_script('wpreplai-conversations', 'wpreplaiAdmin', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('wpreplai_admin'),
            ]);
        }
    }

    function maybe_redirect()
    {
        if (!get_transient('wpreplai_activation_redirect')) return;
        if (wp_doing_ajax()) return;

        delete_transient('wpreplai_activation_redirect');

        if (!get_option('wpreplai_onboarding_complete')) {
            wp_safe_redirect(admin_url('admin.php?page=wpreplai-onboarding&screen=welcome'));
            exit;
        }
    }

    function render_settings()
    {
        include __DIR__ . '/screens/settings.php';
    }

    function handle_save_settings()
    {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- the nonce is checked above, these closures just read the same request
        $text   = function ($key, $default = '') { return sanitize_text_field(wp_unslash($_POST[$key] ?? $default)); };
        $area   = function ($key) { return sanitize_textarea_field(wp_unslash($_POST[$key] ?? '')); };
        $on     = function ($key) { return sanitize_text_field(wp_unslash($_POST[$key] ?? '')) === '1' ? '1' : '0'; };
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $model  = $text('model');
        $style  = sanitize_key(wp_unslash($_POST['avatar_style'] ?? ''));
        $types  = array_intersect(array_map('sanitize_key', (array) wp_unslash($_POST['search_post_types'] ?? [])), array_keys(get_post_types(['public' => true])));
        $days   = absint($_POST['retention_days'] ?? 90);

        // Agent
        update_option('wpreplai_agent_name', $text('agent_name') ?: 'Support Agent');
        update_option('wpreplai_agent_role', $area('agent_role'));
        update_option('wpreplai_support_email', sanitize_email(wp_unslash($_POST['support_email'] ?? '')));

        // AI model & search
        update_option('wpreplai_api_key', $text('api_key'));
        update_option('wpreplai_model', wpreplai_is_known_model('chat', $model) ? $model : get_option('wpreplai_model', 'openai/gpt-5.1'));
        $stt_model = $text('stt_model');
        update_option('wpreplai_stt_model', wpreplai_is_known_model('stt', $stt_model) ? $stt_model : get_option('wpreplai_stt_model', 'openai/whisper-large-v3'));
        update_option('wpreplai_enable_website_search', $on('enable_search'));
        update_option('wpreplai_search_post_types', array_values($types) ?: ['post', 'page']);

        // Business
        update_option('wpreplai_business_name', $text('business_name'));
        update_option('wpreplai_business_type', $text('business_type'));
        update_option('wpreplai_business_description', $area('business_description'));

        // Chat widget
        update_option('wpreplai_widget_enabled', $on('widget_enabled'));
        update_option('wpreplai_agent_avatar', esc_url_raw(wp_unslash($_POST['avatar_url'] ?? '')));
        update_option('wpreplai_avatar_style', array_key_exists($style, wpreplai_avatar_styles()) ? $style : 'mark');
        update_option('wpreplai_primary_color', sanitize_hex_color(wp_unslash($_POST['primary_color'] ?? '')) ?: '#ff7304');
        update_option('wpreplai_show_welcome_message', $on('show_welcome'));
        update_option('wpreplai_welcome_message', $area('welcome_message'));
        update_option('wpreplai_show_greeting', $on('show_greeting'));
        update_option('wpreplai_greeting_message', $text('greeting_message'));
        update_option('wpreplai_quick_questions', implode("\n", array_slice(array_filter(array_map('trim', explode("\n", $area('quick_questions')))), 0, 6)));
        update_option('wpreplai_msg_placeholder', $text('msg_placeholder'));
        update_option('wpreplai_show_watermark', $on('show_watermark'));
        update_option('wpreplai_dictation_enabled', $on('dictation_enabled'));
        update_option('wpreplai_dictation_limit', in_array(absint($_POST['dictation_limit'] ?? 120), [60, 120, 180, 300], true) ? absint($_POST['dictation_limit']) : 120);

        // Privacy & data
        update_option('wpreplai_require_consent', $on('require_consent'));
        update_option('wpreplai_privacy_url', esc_url_raw(wp_unslash($_POST['privacy_url'] ?? '')));
        update_option('wpreplai_consent_message', $area('consent_message'));
        update_option('wpreplai_retention_enabled', $on('retention_enabled'));
        update_option('wpreplai_retention_days', in_array($days, [30, 60, 90, 180, 365], true) ? $days : 90);

        // Lets the Pro plugin save its own settings from the same form. The nonce and capability are checked above.
        do_action('wpreplai_save_settings');

        wp_send_json_success();
    }
}
