<?php
/*
 * Plugin Name:       Resolai AI Customer Support
 * Plugin URI:        https://wpreplai.com/
 * Description:       An AI support agent for your website. It knows your business, answers visitors instantly and hands off to your team when it can't help.
 * Version:           1.2.14
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            WP Replai
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       resolai-ai-customer-support
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

define('WPREPLAI_DIR_PATH', plugin_dir_path(__FILE__));
define('WPREPLAI_DIR_URL', plugin_dir_url(__FILE__));
define('WPREPLAI_VERSION', '1.2.14');
// wpreplai.com addresses. Define WPREPLAI_SERVER_URL in wp-config.php to test against another server.
if (!defined('WPREPLAI_SERVER_URL')) {
    define('WPREPLAI_SERVER_URL', 'https://wpreplai.com');
}
define('WPREPLAI_DOCS_URL', WPREPLAI_SERVER_URL . '/docs/');
define('WPREPLAI_PORTAL_URL', WPREPLAI_SERVER_URL . '/account/');
define('WPREPLAI_CONNECT_URL', WPREPLAI_SERVER_URL . '/connect/');
define('WPREPLAI_PRICING_URL', WPREPLAI_SERVER_URL . '/pricing/');
// Opens the customer's account on wpreplai.com, which downloads the Pro zip to their computer after sign in
define('WPREPLAI_PRO_DOWNLOAD_URL', WPREPLAI_SERVER_URL . '/account/?download=pro');
define('WPREPLAI_API_URL', WPREPLAI_SERVER_URL . '/wp-json/wpreplai/v1/');

require_once WPREPLAI_DIR_PATH . '/helper-functions.php';
require_once WPREPLAI_DIR_PATH . '/classes/openrouter.php';
require_once WPREPLAI_DIR_PATH . '/classes/skills.php';
require_once WPREPLAI_DIR_PATH . '/classes/agent.php';
require_once WPREPLAI_DIR_PATH . '/classes/html-md-converter.php';
require_once WPREPLAI_DIR_PATH . '/classes/class-db.php';
require_once WPREPLAI_DIR_PATH . '/public/class-widget.php';

if (is_admin()) {
    require_once WPREPLAI_DIR_PATH . '/admin/class-onboarding.php';
    require_once WPREPLAI_DIR_PATH . '/admin/class-dashboard.php';
    require_once WPREPLAI_DIR_PATH . '/admin/class-skill-templates.php';
    require_once WPREPLAI_DIR_PATH . '/admin/class-skills-admin.php';
    require_once WPREPLAI_DIR_PATH . '/admin/class-conversations.php';
    require_once WPREPLAI_DIR_PATH . '/admin/class-admin.php';

    WpReplai_Onboarding::getInstance();
    WpReplai_Dashboard::getInstance();
    WpReplai_SkillTemplates::getInstance();
    WpReplai_SkillsAdmin::getInstance();
    WpReplai_Conversations::getInstance();
    WpReplai_Admin::getInstance();
}

register_activation_hook(__FILE__, function () {
    WpReplai_DB::install();
    set_transient('wpreplai_activation_redirect', true, 30);
});

add_action('init', function () {
    if (get_option(WpReplai_DB::DB_VERSION_KEY) !== WpReplai_DB::DB_VERSION) {
        WpReplai_DB::install();
    }
});

WpReplai_Widget::getInstance();

add_action('wpreplai_describe_session', [wpReplai_Agent::getInstance(), 'describe_session']);

// Data retention: daily cleanup of old conversations when it's switched on in Settings
add_action('wpreplai_cleanup_conversations', function () {
    if (get_option('wpreplai_retention_enabled', '0') === '1') {
        WpReplai_DB::getInstance()->delete_sessions_older_than((int) get_option('wpreplai_retention_days', 90));
    }
});

add_action('init', function () {
    if (!wp_next_scheduled('wpreplai_cleanup_conversations')) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'wpreplai_cleanup_conversations');
    }
});

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('wpreplai_cleanup_conversations');
});
