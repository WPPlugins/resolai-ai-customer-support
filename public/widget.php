<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Front-end chat widget. Behaviour lives in public/js/chat.js.

$name        = get_option('wpreplai_agent_name', 'Support Agent');
$biz         = get_option('wpreplai_business_name', '');
$color       = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$avatar      = wpreplai_agent_avatar_html();
$welcome     = get_option('wpreplai_show_welcome_message', '1') === '1' ? wpreplai_owner_text('welcome', get_option('wpreplai_welcome_message', __('Hi! How can I help you today?', 'resolai-ai-customer-support'))) : '';
$greeting    = get_option('wpreplai_show_greeting', '1') === '1' ? wpreplai_owner_text('greeting', get_option('wpreplai_greeting_message', '')) : '';
$questions   = array_filter(array_map('trim', explode("\n", wpreplai_owner_text('questions', get_option('wpreplai_quick_questions', '')))));
$placeholder = wpreplai_owner_text('placeholder', get_option('wpreplai_msg_placeholder', '')) ?: wpreplai_text('placeholder');
$send_label  = wpreplai_text('send');
$consent     = get_option('wpreplai_require_consent', '0') === '1';
$privacy_url = get_option('wpreplai_privacy_url', '');
$consent_msg = wpreplai_owner_text('consent', get_option('wpreplai_consent_message', __('By continuing, you agree to our privacy policy.', 'resolai-ai-customer-support')));
$powered     = wpreplai_show_credit();
$dictation   = get_option('wpreplai_dictation_enabled', '0') === '1';

$icon = [
    'chevron' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>',
    'back'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>',
    'new'     => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
    'history' => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>',
    'close'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    'chat'    => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01"/></svg>',
    'send'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>',
    'mic'     => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>',
    'check'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>',
    'lock'    => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>',
];
?>
<div id="wpreplai-root" style="--wr-brand: <?php echo esc_attr($color); ?>">

    <section id="wpreplai-widget" class="wr-panel" aria-label="<?php echo esc_attr(wpreplai_text('panel')); ?>" hidden>

        <!-- Current chat -->
        <div class="wr-view" data-view="chat">
            <div class="wr-head">
                <button type="button" class="wr-icon-btn" data-action="list" aria-label="<?php echo esc_attr(wpreplai_text('list_title')); ?>" hidden><?php echo wp_kses($icon['back'], wpreplai_allowed_icon_html()); ?></button>
                <span class="wr-avatar wr-avatar-md"><span class="wr-avatar-inner"><?php echo wp_kses($avatar, wpreplai_allowed_icon_html()); ?></span><span class="wr-online"></span></span>
                <div class="wr-head-text"><span class="wr-head-title"><?php echo esc_html($name); ?></span><span><?php echo esc_html(wpreplai_text('status')); ?></span></div>
                <button type="button" class="wr-icon-btn" data-action="history" aria-label="<?php echo esc_attr(wpreplai_text('history')); ?>" hidden><?php echo wp_kses($icon['history'], wpreplai_allowed_icon_html()); ?></button>
                <button type="button" class="wr-icon-btn" data-action="new" aria-label="<?php echo esc_attr(wpreplai_text('new_chat')); ?>" hidden><?php echo wp_kses($icon['new'], wpreplai_allowed_icon_html()); ?></button>
                <button type="button" class="wr-icon-btn wr-minimize" data-action="close" aria-label="<?php echo esc_attr(wpreplai_text('minimize')); ?>"><?php echo wp_kses($icon['chevron'], wpreplai_allowed_icon_html()); ?></button>
                <button type="button" class="wr-icon-btn wr-close" data-action="close" aria-label="<?php echo esc_attr(wpreplai_text('close')); ?>"><?php echo wp_kses($icon['close'], wpreplai_allowed_icon_html()); ?></button>
            </div>

            <div class="wr-body" id="wpreplai-messages" aria-live="polite">
                <div class="wr-welcome" id="wpreplai-welcome">
                    <div class="wr-welcome-text">
                        <span class="wr-welcome-title"><?php echo esc_html(wpreplai_text('heading')); ?></span>
                        <?php if ($welcome) : ?><span><?php echo esc_html($welcome); ?></span><?php endif; ?>
                    </div>
                    <?php if ($questions) : ?>
                        <div class="wr-quick">
                            <span class="wr-label"><?php echo esc_html(wpreplai_text('common')); ?></span>
                            <?php foreach ($questions as $question) : ?>
                                <button type="button" class="wr-quick-btn" data-question="<?php echo esc_attr($question); ?>"><?php echo esc_html($question); ?><span aria-hidden="true">→</span></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($consent) : ?>
                <div class="wr-consent" id="wpreplai-consent" hidden>
                    <p>
                        <?php echo esc_html($consent_msg); ?>
                        <?php if ($privacy_url) : ?><a href="<?php echo esc_url($privacy_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(wpreplai_text('privacy')); ?></a><?php endif; ?>
                    </p>
                    <button type="button" class="wr-btn wr-btn-dark" id="wpreplai-consent-agree"><?php echo esc_html(wpreplai_text('agree')); ?></button>
                </div>
            <?php endif; ?>

            <?php do_action('wpreplai_widget_before_composer'); ?>

            <form class="wr-foot" id="wpreplai-form">
                <?php if ($dictation) : ?>
                    <div class="wr-mic-note" id="wpreplai-mic-note" role="alert" hidden><span></span><button type="button" aria-label="<?php echo esc_attr(wpreplai_text('dismiss')); ?>"><?php echo wp_kses($icon['close'], wpreplai_allowed_icon_html()); ?></button></div>
                    <div class="wr-dictate" id="wpreplai-dictate" hidden>
                        <div class="wr-dictate-heard" aria-live="polite"></div>
                        <div class="wr-dictate-row">
                            <span class="wr-rec-dot"></span>
                            <span class="wr-dictate-label"><?php echo esc_html(wpreplai_text('listening')); ?></span>
                            <span class="wr-wave" aria-hidden="true"><?php foreach ([6, 10, 16, 22, 14, 8, 18, 24, 12, 6, 10, 20, 16, 8, 14, 22, 10, 6, 12, 18, 8, 6] as $i => $h) : ?><span style="height:<?php echo (int) $h; ?>px;animation-delay:<?php echo esc_attr(($i % 7) * 0.09); ?>s"></span><?php endforeach; ?></span>
                            <span class="wr-dictate-clock"></span>
                            <button type="button" class="wr-dictate-cancel" aria-label="<?php echo esc_attr(wpreplai_text('dictate_cancel')); ?>"><?php echo wp_kses($icon['close'], wpreplai_allowed_icon_html()); ?></button>
                            <button type="button" class="wr-dictate-done" aria-label="<?php echo esc_attr(wpreplai_text('dictate_done')); ?>"><?php echo wp_kses($icon['check'], wpreplai_allowed_icon_html()); ?></button>
                        </div>
                        <div class="wr-dictate-wait"><span class="wr-spin"></span><?php echo esc_html(wpreplai_text('transcribing')); ?></div>
                    </div>
                    <p class="wr-dictate-warn" id="wpreplai-dictate-warn" hidden></p>
                <?php endif; ?>
                <div class="wr-composer">
                    <label for="wpreplai-input" class="wr-sr"><?php echo esc_html(wpreplai_text('message')); ?></label>
                    <textarea id="wpreplai-input" rows="1" maxlength="4000" placeholder="<?php echo esc_attr($placeholder); ?>"></textarea>
                    <?php if ($dictation) : ?>
                        <button type="button" class="wr-mic" id="wpreplai-mic" aria-label="<?php echo esc_attr(wpreplai_text('dictate')); ?>" hidden><?php echo wp_kses($icon['mic'], wpreplai_allowed_icon_html()); ?></button>
                    <?php endif; ?>
                    <button type="submit" class="wr-send" id="wpreplai-send" aria-label="<?php echo esc_attr($send_label); ?>" disabled><?php echo wp_kses($icon['send'], wpreplai_allowed_icon_html()); ?></button>
                </div>
                <?php if ($powered) : ?>
                    <a class="wr-powered" href="https://wpreplai.com" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sprintf(wpreplai_text('powered'), wpreplai_brand()['name'])); ?></a>
                <?php endif; ?>
            </form>

            <?php if ($consent) : ?>
                <button type="button" class="wr-withdraw" id="wpreplai-withdraw" data-action="withdraw" hidden><?php echo esc_html(wpreplai_text('withdraw')); ?></button>
            <?php endif; ?>
        </div>

        <!-- Your conversations -->
        <div class="wr-view" data-view="list" hidden>
            <div class="wr-head wr-head-plain">
                <span class="wr-head-title"><?php echo esc_html(wpreplai_text('list_title')); ?></span>
                <button type="button" class="wr-icon-btn wr-minimize" data-action="close" aria-label="<?php echo esc_attr(wpreplai_text('minimize')); ?>"><?php echo wp_kses($icon['chevron'], wpreplai_allowed_icon_html()); ?></button>
                <button type="button" class="wr-icon-btn wr-close" data-action="close" aria-label="<?php echo esc_attr(wpreplai_text('close')); ?>"><?php echo wp_kses($icon['close'], wpreplai_allowed_icon_html()); ?></button>
            </div>
            <div class="wr-body wr-list" id="wpreplai-list"></div>
            <div class="wr-foot wr-foot-stack">
                <button type="button" class="wr-btn wr-btn-light" data-action="start"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><?php echo esc_html(wpreplai_text('start')); ?></button>
                <span class="wr-note"><?php echo esc_html(wpreplai_text('closes')); ?></span>
            </div>
        </div>

        <!-- Past chat, read only -->
        <div class="wr-view" data-view="past" hidden>
            <div class="wr-head">
                <button type="button" class="wr-icon-btn" data-action="list" aria-label="<?php echo esc_attr(wpreplai_text('list_title')); ?>"><?php echo wp_kses($icon['back'], wpreplai_allowed_icon_html()); ?></button>
                <div class="wr-head-text"><span class="wr-head-title" id="wpreplai-past-title"></span><span id="wpreplai-past-date"></span></div>
                <button type="button" class="wr-icon-btn wr-minimize" data-action="close" aria-label="<?php echo esc_attr(wpreplai_text('minimize')); ?>"><?php echo wp_kses($icon['chevron'], wpreplai_allowed_icon_html()); ?></button>
                <button type="button" class="wr-icon-btn wr-close" data-action="close" aria-label="<?php echo esc_attr(wpreplai_text('close')); ?>"><?php echo wp_kses($icon['close'], wpreplai_allowed_icon_html()); ?></button>
            </div>
            <div class="wr-body" id="wpreplai-past" aria-live="polite"></div>
            <div class="wr-foot wr-foot-stack">
                <span class="wr-note wr-note-icon"><?php echo wp_kses($icon['lock'], wpreplai_allowed_icon_html()) . esc_html(wpreplai_text('read_only')); ?></span>
                <button type="button" class="wr-btn wr-btn-dark" data-action="chat"><?php echo esc_html(wpreplai_text('back')); ?></button>
            </div>
        </div>
    </section>

    <?php if ($greeting) : ?>
        <div class="wr-greeting" id="wpreplai-greeting" hidden>
            <span class="wr-avatar wr-avatar-sm"><span class="wr-avatar-inner"><?php echo wp_kses($avatar, wpreplai_allowed_icon_html()); ?></span></span>
            <button type="button" class="wr-greeting-text" data-action="open">
                <span><?php echo esc_html($biz ? "{$name} from {$biz}" : $name); ?></span>
                <span><?php echo esc_html($greeting); ?></span>
            </button>
            <button type="button" class="wr-greeting-close" id="wpreplai-greeting-close" aria-label="<?php echo esc_attr(wpreplai_text('dismiss')); ?>">&times;</button>
        </div>
    <?php endif; ?>

    <button type="button" id="wpreplai-launcher" class="wr-launcher" aria-expanded="false" aria-controls="wpreplai-widget" aria-label="<?php echo esc_attr(wpreplai_text('open')); ?>">
        <span class="wr-launcher-open"><?php echo wp_kses($icon['chat'], wpreplai_allowed_icon_html()); ?></span>
        <span class="wr-launcher-close"><?php echo wp_kses(str_replace('width="18" height="18"', 'width="24" height="24"', $icon['chevron']), wpreplai_allowed_icon_html()); ?></span>
        <span class="wr-badge" id="wpreplai-badge" hidden>1</span>
    </button>

    <template id="wpreplai-agent-avatar"><span class="wr-avatar wr-avatar-xs"><span class="wr-avatar-inner"><?php echo wp_kses($avatar, wpreplai_allowed_icon_html()); ?></span></span></template>
</div>
