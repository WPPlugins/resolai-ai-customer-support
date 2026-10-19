<?php

if (!defined('ABSPATH')) exit;

// Keeps WP Replai Pro in step with this plugin. When this release needs a newer Pro than the one installed,
// every admin screen asks for the update. If this plugin got here through an automatic update, nobody may be
// looking at the admin, so the site admin also gets one email for that Pro version.

function wpreplai_pro_outdated() {
    return defined('WPREPLAI_PRO_VERSION') && version_compare(WPREPLAI_PRO_VERSION, WPREPLAI_REQUIRES_PRO, '<');
}

// WordPress finished its automatic updates. This still runs the code from before the update,
// so it only leaves a note for the updated code to read on the next page load.
add_action('automatic_updates_complete', function ($results) {
    $self = plugin_basename(WPREPLAI_DIR_PATH . 'resolai-ai-customer-support.php');
    foreach ((array) ($results['plugin'] ?? []) as $result) {
        if (($result->item->plugin ?? '') === $self && $result->result && !is_wp_error($result->result)) {
            update_option('wpreplai_auto_updated', 1, false);
        }
    }
});

add_action('init', function () {
    if (!get_option('wpreplai_auto_updated')) return;
    delete_option('wpreplai_auto_updated');

    if (!wpreplai_pro_outdated() || get_option('wpreplai_pro_update_emailed') === WPREPLAI_REQUIRES_PRO) return;
    update_option('wpreplai_pro_update_emailed', WPREPLAI_REQUIRES_PRO, false);

    $name = wpreplai_brand()['name'];
    $site = wp_parse_url(home_url(), PHP_URL_HOST);

    wp_mail(
        get_option('admin_email'),
        sprintf('Please update WP Replai Pro on %s', $site),
        implode("\n\n", [
            sprintf('%s was updated automatically on %s to version %s.', $name, $site, WPREPLAI_VERSION),
            sprintf('This version needs WP Replai Pro %s or newer. Your site has Pro %s, so some Premium features may not work until Pro is updated.', WPREPLAI_REQUIRES_PRO, WPREPLAI_PRO_VERSION),
            'Update it on your Plugins page: ' . admin_url('plugins.php'),
            'Pro usually updates itself. If it didn\'t, automatic updates may be turned off on your hosting.',
        ])
    );
});

// Shown on every admin screen until Pro is updated. It can't be dismissed.
add_action('admin_notices', function () {
    if (!wpreplai_pro_outdated() || !current_user_can('update_plugins')) return;

    $file    = plugin_basename(WPREPLAI_PRO_DIR . 'wpreplai-pro.php');
    $updates = get_site_transient('update_plugins');

    // One click update when WordPress already knows about the new Pro version
    if (isset($updates->response[$file])) {
        $url   = wp_nonce_url(self_admin_url('update.php?action=upgrade-plugin&plugin=' . rawurlencode($file)), 'upgrade-plugin_' . $file);
        $label = 'Update Pro now';
    } else {
        $url   = self_admin_url('update-core.php?force-check=1');
        $label = 'Check for updates';
    }

    printf(
        '<div class="notice notice-error"><p><strong>Please update WP Replai Pro.</strong> %s needs Pro %s or newer and this site has Pro %s. Some Premium features may not work until you update.</p><p><a href="%s" class="button button-primary">%s</a></p></div>',
        esc_html(wpreplai_brand()['name'] . ' ' . WPREPLAI_VERSION),
        esc_html(WPREPLAI_REQUIRES_PRO),
        esc_html(WPREPLAI_PRO_VERSION),
        esc_url($url),
        esc_html($label)
    );
});
