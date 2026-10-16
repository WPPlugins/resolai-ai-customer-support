<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Avatar style or upload, and brand color. Shared by the Agent onboarding screen and Settings.

$af_name    = get_option('wpreplai_agent_name', '');
$af_avatar  = get_option('wpreplai_agent_avatar', '');
$af_style   = get_option('wpreplai_avatar_style', 'mark');
$af_color   = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$af_swatches = ['#FF7304' => 'Orange', '#0E0E12' => 'Black', '#2563EB' => 'Blue', '#0F9D7A' => 'Green', '#7C3AED' => 'Purple'];
?>
<div class="wpreplai-ob-row">
    <fieldset class="wpreplai-ob-field">
        <legend>Avatar</legend>
        <div class="wpreplai-ob-avatars">
            <?php foreach (wpreplai_avatar_styles() as $key => $label) : ?>
                <label class="wpreplai-ob-avatar-opt">
                    <input type="radio" name="avatar_style" value="<?php echo esc_attr($key); ?>" <?php checked(!$af_avatar && $af_style === $key); ?>>
                    <span class="wpreplai-ob-avatar-tile" title="<?php echo esc_attr($label); ?>">
                        <?php echo wp_kses(wpreplai_avatar_glyph($key, $af_name), wpreplai_allowed_icon_html()); ?>
                        <span class="screen-reader-text"><?php echo esc_html($label); ?></span>
                    </span>
                </label>
            <?php endforeach; ?>

            <input type="hidden" name="avatar_url" id="ob-avatar-url" value="<?php echo esc_attr($af_avatar); ?>">
            <button type="button" id="ob-avatar-upload" class="wpreplai-ob-avatar-upload<?php echo $af_avatar ? ' is-selected' : ''; ?>" aria-label="Upload your own avatar">
                <?php if ($af_avatar) : ?>
                    <img src="<?php echo esc_url($af_avatar); ?>" alt="">
                <?php else : ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                <?php endif; ?>
            </button>
        </div>
        <span class="wpreplai-ob-help">Pick a style or upload your own image.</span>
    </fieldset>

    <fieldset class="wpreplai-ob-field">
        <legend>Brand color</legend>
        <div class="wpreplai-ob-colors">
            <div class="wpreplai-ob-swatches">
                <?php foreach ($af_swatches as $hex => $label) : ?>
                    <button type="button" class="wpreplai-ob-swatch" data-color="<?php echo esc_attr($hex); ?>" style="background: <?php echo esc_attr($hex); ?>" aria-label="<?php echo esc_attr($label); ?>" aria-pressed="<?php echo strtoupper($af_color) === $hex ? 'true' : 'false'; ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="wpreplai-ob-hex">
                <span class="wpreplai-ob-hex-chip" aria-hidden="true"></span>
                <label for="ob-brand-hex" class="screen-reader-text">Custom color hex</label>
                <input type="text" id="ob-brand-hex" name="primary_color" maxlength="7" value="<?php echo esc_attr(strtoupper($af_color)); ?>">
            </div>
        </div>
        <span class="wpreplai-ob-help">Used for the chat button, avatar and send button.</span>
    </fieldset>
</div>
