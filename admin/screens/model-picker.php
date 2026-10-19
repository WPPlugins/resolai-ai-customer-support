<?php

if (!defined('ABSPATH')) exit;

// A searchable model picker, filled by admin/js/model-picker.js from wpreplaiModels.
// Expects $kind ('chat' or 'stt') and $p (name, id, value, label, side, search, unit, note, hint).
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="wpreplai-picker" id="wpreplai-picker-<?php echo esc_attr($kind); ?>" data-kind="<?php echo esc_attr($kind); ?>">
    <div class="wpreplai-picker-label">
        <label id="<?php echo esc_attr($p['id']); ?>-label" for="<?php echo esc_attr($p['id']); ?>-trigger"><?php echo esc_html($p['label']); ?></label>
        <span><?php echo esc_html($p['side']); ?></span>
    </div>
    <input type="hidden" id="<?php echo esc_attr($p['id']); ?>" name="<?php echo esc_attr($p['name']); ?>" value="<?php echo esc_attr($p['value']); ?>">
    <button type="button" class="wpreplai-picker-trigger" id="<?php echo esc_attr($p['id']); ?>-trigger" aria-expanded="false" aria-haspopup="true">
        <span class="wpreplai-picker-current"></span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>
    <div class="wpreplai-picker-pop" hidden>
        <div class="wpreplai-picker-tools">
            <input type="search" class="wpreplai-picker-search" aria-label="Search models" placeholder="<?php echo esc_attr($p['search']); ?>">
            <div class="wpreplai-picker-filters">
                <button type="button" data-filter="all" aria-pressed="true">All</button>
                <button type="button" data-filter="rec" aria-pressed="false">Recommended</button>
                <button type="button" data-filter="free" aria-pressed="false">Free</button>
                <span><?php echo esc_html($p['unit']); ?></span>
            </div>
        </div>
        <div class="wpreplai-picker-list"></div>
        <div class="wpreplai-picker-note"><?php echo esc_html($p['note']); ?></div>
    </div>
    <div class="wpreplai-picker-free" role="note" hidden>Free models have low rate limits and their providers may log or use your chats. Good for trying things out, not for a busy site.</div>
    <span class="wpreplai-ob-help"><?php echo esc_html($p['hint']); ?></span>
</div>
