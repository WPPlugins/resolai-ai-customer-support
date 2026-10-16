<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// OpenRouter API key field with a live "Key verified" check. Shared by onboarding and Settings.

$af_key = get_option('wpreplai_api_key', '');
?>
<div class="wpreplai-ob-field">
    <div class="wpreplai-ob-label-row">
        <label for="ob-api-key">OpenRouter API key</label>
        <a href="https://openrouter.ai/keys" target="_blank" rel="noopener noreferrer" class="wpreplai-ob-small-link">Get a free key</a>
    </div>
    <div class="wpreplai-ob-key">
        <input type="password" id="ob-api-key" name="api_key" placeholder="sk-or-v1-..." value="<?php echo esc_attr($af_key); ?>" autocomplete="new-password">
        <span id="ob-key-status" class="wpreplai-ob-key-status" role="status" hidden></span>
    </div>
    <span class="wpreplai-ob-help">One key gives you access to every major model. You pay OpenRouter directly for what you use.</span>
</div>
