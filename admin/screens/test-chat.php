<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Test chat box, shared by the Go live screen and the admin Test chat drawer.
// The thread lives in the browser, nothing is saved to Conversations.

$tc_name     = get_option('wpreplai_agent_name', 'Support Agent');
$tc_biz      = get_option('wpreplai_business_name', '');
$tc_avatar   = wpreplai_agent_avatar_html();
$tc_greeting = "Hi! I'm {$tc_name}" . ($tc_biz ? " from {$tc_biz}" : '') . '. How can I help you today?';
?>
<div class="wpreplai-ob-chat">
    <div class="wpreplai-ob-chat-head">
        <span class="wpreplai-ob-avatar wpreplai-ob-avatar-md"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses($tc_avatar, wpreplai_allowed_icon_html()); ?></span><span class="wpreplai-ob-online"></span></span>
        <div class="wpreplai-ob-chat-who">
            <span class="wpreplai-ob-agent-name"><?php echo esc_html($tc_name); ?></span>
            <span>Replies instantly</span>
        </div>
        <button type="button" id="ob-test-reset" class="wpreplai-ob-icon-btn" aria-label="New chat"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg></button>
    </div>

    <div id="ob-test-messages" class="wpreplai-ob-chat-body wpreplai-ob-chat-body-tall" aria-live="polite" data-greeting="<?php echo esc_attr($tc_greeting); ?>">
        <div class="wpreplai-ob-msg-row">
            <span class="wpreplai-ob-avatar wpreplai-ob-avatar-sm"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses($tc_avatar, wpreplai_allowed_icon_html()); ?></span></span>
            <div class="wpreplai-ob-msg"><?php echo esc_html($tc_greeting); ?></div>
        </div>
    </div>

    <form id="ob-test-form" class="wpreplai-ob-chat-foot">
        <div class="wpreplai-ob-chat-input">
            <label for="ob-test-input" class="screen-reader-text">Message</label>
            <input type="text" id="ob-test-input" placeholder="Ask <?php echo esc_attr($tc_name); ?> anything..." autocomplete="off">
            <button type="submit" class="wpreplai-ob-send" aria-label="Send message" disabled><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
        </div>
    </form>
</div>
