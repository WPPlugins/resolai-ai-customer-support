<?php

if (!defined('ABSPATH')) exit;

// Import & export in Settings: one JSON file with the settings and skills, to copy a setup to another site.
// The API key, license, conversations and automatic deletion are never in it. Pro adds its settings with the
// wpreplai_export filter and reads them back on wpreplai_import.

// Settings that AI agents can't change, so they are not in wpreplai_ability_settings(). name => value or null when wrong
function wpreplai_transfer_extras(array $in): array {
    $text = fn($key) => is_string($in[$key] ?? null) ? $in[$key] : '';

    return [
        'stt_model'       => wpreplai_is_known_model('stt', $text('stt_model')) ? $text('stt_model') : null,
        'agent_avatar'    => esc_url_raw($text('agent_avatar')),
        'avatar_style'    => array_key_exists($text('avatar_style'), wpreplai_avatar_styles()) ? $text('avatar_style') : null,
        'show_watermark'  => $text('show_watermark') === '1' ? '1' : '0',
        'dictation_limit' => in_array($in['dictation_limit'] ?? 0, [60, 120, 180, 300], true) ? $in['dictation_limit'] : null,
    ];
}

function wpreplai_export_data(): array {
    $settings = array_diff_key(wpreplai_ability_get_settings(), array_flip(['api_key_added', 'retention_enabled', 'retention_days'])) + [
        'stt_model'       => get_option('wpreplai_stt_model', 'openai/whisper-large-v3'),
        'agent_avatar'    => get_option('wpreplai_agent_avatar', ''),
        'avatar_style'    => get_option('wpreplai_avatar_style', 'mark'),
        'show_watermark'  => get_option('wpreplai_show_watermark', '0'),
        'dictation_limit' => (int) get_option('wpreplai_dictation_limit', 120),
    ];

    $skills = array_map(fn($skill) => [
        'name'     => $skill['name'],
        'enabled'  => (bool) $skill['is_enabled'],
        'built_in' => (bool) $skill['is_builtin'],
    ] + ($skill['is_builtin'] ? [] : ['description' => $skill['description'], 'body' => $skill['body']]), WpReplai_DB::getInstance()->get_skills());

    return apply_filters('wpreplai_export', [
        'plugin'   => 'wpreplai',
        'version'  => WPREPLAI_VERSION,
        'settings' => $settings,
        'skills'   => $skills,
    ]);
}

// Settings that are not in the file stay as they are. Returns the names of those with a wrong value, which are skipped.
function wpreplai_import_settings(array $in): array {
    $skipped = [];

    foreach (wpreplai_ability_settings() as $setting) {
        $key = $setting['key'];
        if (!isset($in[$key]) || in_array($key, ['retention_enabled', 'retention_days'], true)) continue;

        $value = $in[$key];
        if ($value === '' && in_array($key, ['business_type', 'support_email'], true)) continue; // never filled in

        // This site may not have all post types of the other one
        if ($key === 'search_post_types' && is_array($value)) $value = array_values(array_intersect($value, get_post_types(['public' => true])));

        $valid = rest_validate_value_from_schema($value, $setting['schema'], $key);
        $clean = is_wp_error($valid) ? $valid : wpreplai_ability_clean_setting($key, $setting['schema']['type'], $value);

        if (is_wp_error($clean)) $skipped[] = $key;
        else update_option($setting['option'], $clean);
    }

    foreach (wpreplai_transfer_extras($in) as $key => $value) {
        if (!isset($in[$key])) continue;
        if ($value === null) $skipped[] = $key;
        else update_option('wpreplai_' . $key, $value);
    }

    return $skipped;
}

// Replaces skills with the same name and keeps the others. Built-in skills are only turned on or off.
function wpreplai_import_skills(array $skills): int {
    $db   = WpReplai_DB::getInstance();
    $done = 0;

    foreach ($skills as $skill) {
        if (!is_array($skill) || !is_string($skill['name'] ?? null)) continue;

        $name     = WpReplai_SkillsAdmin::slug($skill['name']);
        $enabled  = !empty($skill['enabled']);
        $existing = $db->get_skill($name);

        if ($existing && $existing['is_builtin']) {
            $db->toggle_skill($name, $enabled);
        } elseif (empty($skill['built_in']) && is_string($skill['description'] ?? null) && is_string($skill['body'] ?? null)) {
            $saved = WpReplai_SkillsAdmin::save($name, sanitize_text_field($skill['description']), sanitize_textarea_field($skill['body']), $enabled, $existing ? $name : '');
            if ($saved === true) $done++;
        }
    }

    return $done;
}

add_action('admin_post_wpreplai_export', function () {
    check_admin_referer('wpreplai_export');
    if (!current_user_can('manage_options')) wp_die('Unauthorized');

    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="wp-replai-' . sanitize_file_name(wp_parse_url(home_url(), PHP_URL_HOST)) . '-' . wp_date('Y-m-d') . '.json"');
    echo wp_json_encode(wpreplai_export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
});

add_action('wp_ajax_wpreplai_import', function () {
    check_ajax_referer('wpreplai_admin', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, each value is cleaned when saving
    $data = json_decode((string) wp_unslash($_POST['file'] ?? ''), true);
    if (!is_array($data) || ($data['plugin'] ?? '') !== 'wpreplai') {
        wp_send_json_error(['message' => 'This is not a WP Replai export file. Nothing was changed.']);
    }

    $skipped = wpreplai_import_settings((array) ($data['settings'] ?? []));
    $skills  = wpreplai_import_skills((array) ($data['skills'] ?? []));
    do_action('wpreplai_import', $data);

    $message = sprintf('Import finished. Settings are updated and %d %s imported.', $skills, $skills === 1 ? 'skill was' : 'skills were');
    if ($skipped) $message .= ' These settings were skipped, because their value does not work on this site: ' . str_replace('_', ' ', implode(', ', $skipped)) . '.';
    if (!empty($data['premium']) && !has_action('wpreplai_import')) $message .= ' The Premium settings in the file need WP Replai Pro on this site.';

    wp_send_json_success(['message' => $message]);
});
