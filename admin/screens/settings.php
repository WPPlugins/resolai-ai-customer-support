<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$o = [
    'agent_name'      => get_option('wpreplai_agent_name', 'Support Agent'),
    'agent_role'      => get_option('wpreplai_agent_role', ''),
    'support_email'   => get_option('wpreplai_support_email', get_option('admin_email', '')),
    'model'           => get_option('wpreplai_model', 'openai/gpt-5.1'),
    'enable_search'   => get_option('wpreplai_enable_website_search', '1') === '1',
    'post_types'      => (array) get_option('wpreplai_search_post_types', ['post', 'page']),
    'biz_name'        => get_option('wpreplai_business_name', ''),
    'biz_type'        => get_option('wpreplai_business_type', ''),
    'biz_desc'        => get_option('wpreplai_business_description', ''),
    'widget_on'       => get_option('wpreplai_widget_enabled', '1') === '1',
    'show_welcome'    => get_option('wpreplai_show_welcome_message', '1') === '1',
    'welcome'         => get_option('wpreplai_welcome_message', 'Hi! How can I help you today?'),
    'show_greeting'   => get_option('wpreplai_show_greeting', '1') === '1',
    'greeting'        => get_option('wpreplai_greeting_message', 'Need help? Chat with us!'),
    'questions'       => get_option('wpreplai_quick_questions', ''),
    'placeholder'     => get_option('wpreplai_msg_placeholder', 'Type a message…'),
    'watermark'       => wpreplai_show_credit(),
    'consent'         => get_option('wpreplai_require_consent', '0') === '1',
    'privacy_url'     => get_option('wpreplai_privacy_url', ''),
    'consent_message' => get_option('wpreplai_consent_message', 'By continuing, you agree to our privacy policy.'),
    'retention'       => get_option('wpreplai_retention_enabled', '0') === '1',
    'retention_days'  => (int) get_option('wpreplai_retention_days', 90),
    'stt_model'       => get_option('wpreplai_stt_model', 'openai/whisper-large-v3'),
    'dictation'       => get_option('wpreplai_dictation_enabled', '0') === '1',
    'dictation_limit' => (int) get_option('wpreplai_dictation_limit', 120),
];

// The two model pickers in AI model & search. Their rows are drawn by admin/js/settings.js from wpreplaiModels.
$pickers = [
    'chat' => [
        'name'        => 'model',
        'id'          => 's-model',
        'value'       => $o['model'],
        'label'       => 'AI model',
        'side'        => 'Answers chats and runs skills',
        'search'      => 'Search models that support tools',
        'unit'        => 'Per 1M tokens, in · out',
        'note'        => 'Only models that can use tools are listed, because ' . $o['agent_name'] . ' needs tools to search your site and run skills. Prices come from OpenRouter and update daily.',
        'hint'        => 'Your OpenRouter credits pay for every chat.',
    ],
    'stt'  => [
        'name'        => 'stt_model',
        'id'          => 's-stt-model',
        'value'       => $o['stt_model'],
        'label'       => 'Dictation model',
        'side'        => 'Turns visitor speech into text',
        'search'      => 'Search speech to text models',
        'unit'        => 'Per minute of audio',
        'note'        => 'Only speech to text models are listed. Prices come from OpenRouter and update daily.',
        'hint'        => 'Used when Dictation is on in Chat widget. Each recording uses your OpenRouter credits.',
    ],
];

$premium    = wpreplai_is_premium();
$lock       = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';
$yes        = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1A7F37" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-label="Included"><path d="M5 12l5 5L20 7"/></svg>';
$color      = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$site       = wp_parse_url(home_url(), PHP_URL_HOST);
$post_types = get_post_types(['public' => true], 'objects');
$biz_types  = wpreplai_business_types();
$retention  = [30 => '30 days', 60 => '60 days', 90 => '90 days', 180 => '6 months', 365 => '1 year'];
$tabs       = [
    'agent'    => 'Agent',
    'team'     => 'Team',
    'ai'       => 'AI model & search',
    'business' => 'Business',
    'widget'   => 'Chat widget',
    'nudges'   => 'Proactive nudges',
    'text'     => 'Widget text',
    'privacy'  => 'Privacy & data',
    'transfer' => 'Import & export',
    'account'  => $premium ? 'Account & license' : 'Premium',
];

// Premium with a Pro version from before the Team tab
if ($premium && !has_action('wpreplai_settings_panel_team')) {
    unset($tabs['team']);
}

// A switch is a checkbox styled as a toggle, so the form posts it like any other field
$switch = function ($name, $checked, $label, $id = '') {
    ?><input type="checkbox" role="switch" class="wpreplai-switch-input" name="<?php echo esc_attr($name); ?>" value="1" aria-label="<?php echo esc_attr($label); ?>"<?php if ($id) : ?> id="<?php echo esc_attr($id); ?>"<?php endif; ?> <?php checked($checked); ?>><?php
};
?>
<div class="wpreplai-app" style="--brand: <?php echo esc_attr($color); ?>" data-agent-fields>
    <?php WpReplai_Admin::getInstance()->render_header(); ?>

    <main class="wpreplai-app-main wpreplai-app-main-tight">
        <div class="wpreplai-app-title-row">
            <div class="wpreplai-app-title">
                <h1>Settings</h1>
                <p>Configure your agent, the chat widget and your account. <a href="<?php echo esc_url(WpReplai_Onboarding::getInstance()->screen_url('connect')); ?>"><?php echo get_option('wpreplai_onboarding_complete') ? 'Run setup again' : 'Finish setup'; ?></a></p>
            </div>
            <div class="wpreplai-btn-row wpreplai-btn-row-auto">
                <span class="wpreplai-saved" id="wpreplai-settings-saved" role="status" hidden><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Changes saved</span>
                <button type="submit" form="wpreplai-settings-form" class="wpreplai-app-btn wpreplai-app-btn-primary" id="wpreplai-settings-save">Save changes</button>
            </div>
        </div>

        <div class="wpreplai-settings">
            <nav class="wpreplai-settings-nav" aria-label="Settings sections">
                <?php foreach ($tabs as $key => $label) : ?>
                    <a href="#<?php echo esc_attr($key); ?>" data-tab="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?><?php if (in_array($key, ['text', 'nudges', 'team'], true) && !$premium) : ?><span class="wpreplai-nav-lock"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?></span><?php endif; ?></a>
                <?php endforeach; ?>
            </nav>

            <form id="wpreplai-settings-form" class="wpreplai-settings-panels" novalidate>
                <input type="hidden" name="action" value="wpreplai_save_settings">
                <?php wp_nonce_field('wpreplai_admin', 'nonce'); ?>

                <!-- Agent -->
                <section class="wpreplai-card wpreplai-panel" data-panel="agent">
                    <div class="wpreplai-panel-head"><h2>Agent</h2><p>Who your visitors talk to and how it behaves.</p></div>
                    <div class="wpreplai-ob-field">
                        <label for="ob-agent-name">Agent name</label>
                        <input type="text" id="ob-agent-name" name="agent_name" value="<?php echo esc_attr($o['agent_name']); ?>" placeholder="Support Agent">
                    </div>
                    <div class="wpreplai-ob-field">
                        <label for="s-role">Agent instructions</label>
                        <textarea id="s-role" name="agent_role" rows="8" placeholder="You are a friendly support agent for our store. Keep answers short and simple."><?php echo esc_textarea($o['agent_role']); ?></textarea>
                        <span class="wpreplai-ob-help">Personality, scope and tone. Topic knowledge belongs in <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-skills')); ?>">Skills</a>.</span>
                    </div>
                    <div class="wpreplai-ob-field">
                        <label for="s-email">Escalation email</label>
                        <input type="email" id="s-email" name="support_email" value="<?php echo esc_attr($o['support_email']); ?>" placeholder="support@yourdomain.com">
                        <span class="wpreplai-ob-help">Handoffs arrive here with the visitor's details, a summary and the full conversation.</span>
                    </div>
                </section>

                <!-- Team -->
                <?php if (has_action('wpreplai_settings_panel_team')) : ?>
                    <?php do_action('wpreplai_settings_panel_team'); ?>
                <?php elseif (!$premium) : ?>
                    <section class="wpreplai-card wpreplai-panel" data-panel="team" hidden>
                        <div class="wpreplai-panel-head">
                            <h2 class="wpreplai-h2-tag">Team <span class="wpreplai-premium-tag"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?>Premium</span></h2>
                            <p>Add teammates so <?php echo esc_html($o['agent_name']); ?> can hand off each chat to the right person.</p>
                        </div>
                        <div class="wpreplai-locked">
                            <div class="wpreplai-locked-preview" aria-hidden="true">
                                <?php foreach (['Maya Chen · Billing' => 'Refunds, invoices and failed payments.', 'Daniel Ortiz · Technical support' => 'Anything that needs a look at the site.', 'Priya Nair · Sales' => 'Agency plans and bulk licenses.', 'Sam Lee · Partnerships' => 'Press, events and partner requests.'] as $name => $does) : ?>
                                    <div class="wpreplai-text-item">
                                        <span class="wpreplai-locked-label"><?php echo esc_html($name); ?></span>
                                        <div class="wpreplai-locked-input"><?php echo esc_html($does); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="wpreplai-locked-overlay">
                                <div class="wpreplai-upsell-box">
                                    <span class="wpreplai-upsell-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                                    <strong>Hand off to the right person</strong>
                                    <p>Add teammates and what each one handles. <?php echo esc_html($o['agent_name']); ?> picks who fits and sends them the chat. On Free, every handoff goes to your escalation email.</p>
                                    <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium">Get Premium</a>
                                    <a href="#account" data-tab="account" class="wpreplai-link-sm">I already have a license</a>
                                </div>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- AI model & search -->
                <section class="wpreplai-card wpreplai-panel" data-panel="ai" hidden>
                    <div class="wpreplai-panel-head"><h2>AI model &amp; search</h2><p>Which model answers, and what it can look up on your site.</p></div>
                    <?php include __DIR__ . '/api-key.php'; ?>
                    <div class="wpreplai-pickers">
                        <?php foreach ($pickers as $kind => $p) : ?>
                            <?php include __DIR__ . '/model-picker.php'; ?>
                        <?php endforeach; ?>
                    </div>
                    <div class="wpreplai-setting-group">
                        <div class="wpreplai-setting-row">
                            <div><label for="s-search">Website search</label><span>Let <?php echo esc_html($o['agent_name']); ?> search your site's content to find relevant pages.</span></div>
                            <?php $switch('enable_search', $o['enable_search'], 'Website search', 's-search'); ?>
                        </div>
                        <fieldset class="wpreplai-ob-field" data-show-when="s-search">
                            <legend>Content <?php echo esc_html($o['agent_name']); ?> can search</legend>
                            <div class="wpreplai-checks">
                                <?php foreach ($post_types as $type) : ?>
                                    <label><input type="checkbox" name="search_post_types[]" value="<?php echo esc_attr($type->name); ?>" <?php checked(in_array($type->name, $o['post_types'], true)); ?>><?php echo esc_html($type->labels->name); ?></label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    </div>

                    <?php if (has_action('wpreplai_settings_external_links')) : ?>
                        <?php do_action('wpreplai_settings_external_links'); ?>
                    <?php elseif (!$premium) : ?>
                        <div class="wpreplai-setting-group">
                            <div class="wpreplai-setting-row">
                                <div>
                                    <label class="wpreplai-label-tag">Only read pages on this site <span class="wpreplai-premium-tag"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?>Premium</span></label>
                                    <span>Stop <?php echo esc_html($o['agent_name']); ?> from opening links to other websites.</span>
                                </div>
                                <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-link-sm">Get Premium</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (has_action('wpreplai_settings_data_region')) : ?>
                        <?php do_action('wpreplai_settings_data_region'); ?>
                    <?php else : ?>
                        <div class="wpreplai-setting-group">
                            <div class="wpreplai-setting-row">
                                <div>
                                    <label class="wpreplai-label-tag">Data region <span class="wpreplai-premium-tag"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?>Premium</span></label>
                                    <span>Keep your visitors' chats inside the EU with OpenRouter's EU routing. Helps with GDPR.</span>
                                </div>
                                <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-link-sm">Get Premium</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Business -->
                <section class="wpreplai-card wpreplai-panel" data-panel="business" hidden>
                    <div class="wpreplai-panel-head"><h2>Business</h2><p>Basic context <?php echo esc_html($o['agent_name']); ?> always knows about you.</p></div>
                    <div class="wpreplai-ob-field">
                        <label for="s-biz">Business name</label>
                        <input type="text" id="s-biz" name="business_name" value="<?php echo esc_attr($o['biz_name']); ?>">
                    </div>
                    <fieldset class="wpreplai-ob-field">
                        <legend>What kind of business is it?</legend>
                        <div class="wpreplai-ob-pills">
                            <?php foreach ($biz_types as $type) : ?>
                                <label class="wpreplai-ob-pill">
                                    <input type="radio" name="business_type" value="<?php echo esc_attr($type); ?>" <?php checked($o['biz_type'], $type); ?>>
                                    <span><?php echo esc_html($type); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div class="wpreplai-ob-field">
                        <label for="s-about">About your business</label>
                        <textarea id="s-about" name="business_description" rows="5"><?php echo esc_textarea($o['biz_desc']); ?></textarea>
                        <span class="wpreplai-ob-help">What you sell and who your customers are.</span>
                    </div>
                </section>

                <!-- Chat widget -->
                <div class="wpreplai-panel wpreplai-widget-panel" data-panel="widget" hidden>
                    <section class="wpreplai-card wpreplai-panel-card">
                        <div class="wpreplai-setting-row wpreplai-panel-head">
                            <div><h2>Chat widget</h2><p>Show the widget on your site.</p></div>
                            <?php $switch('widget_enabled', $o['widget_on'], 'Enable chat widget'); ?>
                        </div>

                        <?php include __DIR__ . '/avatar-color.php'; ?>

                        <div class="wpreplai-setting-group">
                            <div class="wpreplai-setting-row">
                                <div><label for="s-welcome-on">Welcome message</label><span>Shown when the chat opens.</span></div>
                                <?php $switch('show_welcome', $o['show_welcome'], 'Welcome message', 's-welcome-on'); ?>
                            </div>
                            <div class="wpreplai-ob-field" data-show-when="s-welcome-on">
                                <label for="s-welcome" class="screen-reader-text">Welcome message text</label>
                                <input type="text" id="s-welcome" name="welcome_message" value="<?php echo esc_attr($o['welcome']); ?>">
                            </div>
                        </div>

                        <div class="wpreplai-setting-group">
                            <div class="wpreplai-setting-row">
                                <div><label for="s-bubble-on">Greeting bubble</label><span>A small nudge next to the launcher.</span></div>
                                <?php $switch('show_greeting', $o['show_greeting'], 'Greeting bubble', 's-bubble-on'); ?>
                            </div>
                            <div class="wpreplai-ob-field" data-show-when="s-bubble-on">
                                <label for="s-bubble" class="screen-reader-text">Greeting bubble text</label>
                                <input type="text" id="s-bubble" name="greeting_message" value="<?php echo esc_attr($o['greeting']); ?>">
                            </div>
                        </div>

                        <div class="wpreplai-ob-field wpreplai-setting-group">
                            <label for="s-questions">Common questions</label>
                            <textarea id="s-questions" name="quick_questions" rows="4" placeholder="How long does shipping take?&#10;Can I change my order?&#10;Do you offer refunds?"><?php echo esc_textarea($o['questions']); ?></textarea>
                            <span class="wpreplai-ob-help">One per line. Shown as quick buttons when a visitor opens the chat. Leave empty to hide them.</span>
                        </div>

                        <div class="wpreplai-ob-field">
                            <label for="s-ph">Input placeholder</label>
                            <input type="text" id="s-ph" name="msg_placeholder" value="<?php echo esc_attr($o['placeholder']); ?>">
                        </div>

                        <div class="wpreplai-setting-group">
                            <div class="wpreplai-setting-row">
                                <div><label for="s-dictation">Dictation</label><span>Visitors can speak instead of typing. A mic button appears in browsers that support it, and the text lands in the box so they can check it before sending.</span></div>
                                <?php $switch('dictation_enabled', $o['dictation'], 'Dictation', 's-dictation'); ?>
                            </div>
                            <div class="wpreplai-dictation-limit" data-show-when="s-dictation">
                                <div class="wpreplai-ob-field">
                                    <label for="s-dlen">Longest recording</label>
                                    <select id="s-dlen" name="dictation_limit">
                                        <?php foreach ([60 => '1 minute', 120 => '2 minutes', 180 => '3 minutes', 300 => '5 minutes'] as $secs => $label) : ?>
                                            <option value="<?php echo esc_attr($secs); ?>" <?php selected($o['dictation_limit'], $secs); ?>><?php echo esc_html($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <span class="wpreplai-ob-help">Visitors see a timer with this limit. Recordings use your OpenRouter credits. Change the model in <a href="#ai">AI model &amp; search</a>.</span>
                            </div>
                            <?php if (wp_parse_url(home_url(), PHP_URL_SCHEME) !== 'https') : ?>
                                <div class="wpreplai-warning" role="note" data-show-when="s-dictation">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FF7304" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.5"/></svg>
                                    <span>Your site doesn't use https, so browsers won't allow the microphone and the mic button stays hidden. It shows on https pages.</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="wpreplai-setting-group">
                            <div class="wpreplai-setting-row">
                                <div><label for="s-powered">Show "Powered by <?php echo esc_html(wpreplai_brand()['name']); ?>"</label><span>Optional credit link under the chat. Off unless you turn it on.</span></div>
                                <?php $switch('show_watermark', $o['watermark'], 'Show Powered by ' . wpreplai_brand()['name'], 's-powered'); ?>
                            </div>
                        </div>
                    </section>

                    <aside class="wpreplai-ob-live">
                        <div class="wpreplai-ob-live-label">Preview</div>
                        <div class="wpreplai-ob-chat">
                            <div class="wpreplai-ob-chat-head">
                                <span class="wpreplai-ob-avatar wpreplai-ob-avatar-md"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses(wpreplai_agent_avatar_html(), wpreplai_allowed_icon_html()); ?></span><span class="wpreplai-ob-online"></span></span>
                                <div class="wpreplai-ob-chat-who">
                                    <span class="wpreplai-ob-agent-name"><?php echo esc_html($o['agent_name']); ?></span>
                                    <span>Replies instantly</span>
                                </div>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </div>
                            <div class="wpreplai-ob-chat-body">
                                <div class="wpreplai-ob-msg-row" id="pv-welcome"<?php echo $o['show_welcome'] ? '' : ' hidden'; ?>>
                                    <span class="wpreplai-ob-avatar wpreplai-ob-avatar-sm"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses(wpreplai_agent_avatar_html(), wpreplai_allowed_icon_html()); ?></span></span>
                                    <div class="wpreplai-ob-msg" id="pv-welcome-text"><?php echo esc_html($o['welcome']); ?></div>
                                </div>
                                <div class="wpreplai-ob-msg wpreplai-ob-msg-user">Do you ship internationally?</div>
                            </div>
                            <div class="wpreplai-ob-chat-foot">
                                <div class="wpreplai-ob-chat-input">
                                    <span id="pv-placeholder"><?php echo esc_html($o['placeholder']); ?></span>
                                    <span class="wpreplai-ob-send"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></span>
                                </div>
                                <div class="wpreplai-pv-powered" id="pv-powered"<?php echo $o['watermark'] ? '' : ' hidden'; ?>><?php echo esc_html('Powered by ' . wpreplai_brand()['name']); ?></div>
                            </div>
                        </div>
                        <div class="wpreplai-ob-launcher-row">
                            <span class="wpreplai-pv-bubble" id="pv-bubble"<?php echo $o['show_greeting'] ? '' : ' hidden'; ?>><?php echo esc_html($o['greeting']); ?></span>
                            <span class="wpreplai-ob-launcher" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H9l-5 4z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01"/></svg></span>
                        </div>
                    </aside>
                </div>

                <!-- Proactive nudges -->
                <?php if (has_action('wpreplai_settings_panel_nudges')) : ?>
                    <?php do_action('wpreplai_settings_panel_nudges'); ?>
                <?php else : ?>
                    <section class="wpreplai-card wpreplai-panel" data-panel="nudges" hidden>
                        <div class="wpreplai-panel-head">
                            <h2 class="wpreplai-h2-tag">Proactive nudges <span class="wpreplai-premium-tag"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?>Premium</span></h2>
                            <p><?php echo esc_html(get_option('wpreplai_agent_name', 'Support Agent')); ?> watches how visitors move through your site and pops up a short, helpful message when they seem stuck, unsure or about to leave.</p>
                        </div>
                        <div class="wpreplai-locked">
                            <div class="wpreplai-locked-preview" aria-hidden="true">
                                <?php foreach (['Comparing options', 'Hesitating on pricing', 'Can\'t find an answer', 'About to leave'] as $moment) : ?>
                                    <div class="wpreplai-text-item">
                                        <span class="wpreplai-locked-label"><?php echo esc_html($moment); ?></span>
                                        <div class="wpreplai-locked-input">On</div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="wpreplai-locked-overlay">
                                <div class="wpreplai-upsell-box">
                                    <span class="wpreplai-upsell-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                                    <strong>Help visitors before they ask</strong>
                                    <p>Your agent notices when a visitor is comparing options, hesitating or about to leave, and offers help at the right moment.</p>
                                    <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium">Get Premium</a>
                                    <a href="#account" data-tab="account" class="wpreplai-link-sm">I already have a license</a>
                                </div>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Widget text -->
                <?php if (has_action('wpreplai_settings_panel_text')) : ?>
                    <?php do_action('wpreplai_settings_panel_text'); ?>
                <?php else : ?>
                    <section class="wpreplai-card wpreplai-panel" data-panel="text" hidden>
                        <div class="wpreplai-panel-head">
                            <h2 class="wpreplai-h2-tag">Widget text <span class="wpreplai-premium-tag"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?>Premium</span></h2>
                            <p>Change or translate any text visitors see in the chat widget.</p>
                        </div>
                        <div class="wpreplai-locked">
                            <div class="wpreplai-locked-preview" aria-hidden="true">
                                <?php foreach (['heading' => 'Heading', 'common' => 'Common questions label', 'handoff_title' => 'Handoff title', 'rate_ask' => 'Rating question'] as $key => $label) : ?>
                                    <div class="wpreplai-text-item">
                                        <span class="wpreplai-locked-label"><?php echo esc_html($label); ?></span>
                                        <div class="wpreplai-locked-input"><?php echo esc_html(wpreplai_text($key)); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="wpreplai-locked-overlay">
                                <div class="wpreplai-upsell-box">
                                    <span class="wpreplai-upsell-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                                    <strong>Make the widget speak your words</strong>
                                    <p>Rewrite or translate every widget text, from the welcome heading to the rating question. Free sites use the default text.</p>
                                    <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium">Get Premium</a>
                                    <a href="#account" data-tab="account" class="wpreplai-link-sm">I already have a license</a>
                                </div>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Privacy & data -->
                <div class="wpreplai-panel wpreplai-stack" data-panel="privacy" hidden>
                    <section class="wpreplai-card wpreplai-panel-card">
                        <div class="wpreplai-panel-head"><h2>Privacy &amp; consent</h2><p>Ask visitors to agree before they chat.</p></div>
                        <div class="wpreplai-setting-row">
                            <div><label for="s-consent">Require consent before chat</label><span>Visitors must agree to your privacy policy first. They can withdraw their consent in the chat at any time.</span></div>
                            <?php $switch('require_consent', $o['consent'], 'Require consent', 's-consent'); ?>
                        </div>
                        <div class="wpreplai-stack" data-show-when="s-consent">
                            <div class="wpreplai-ob-field">
                                <label for="s-pp">Privacy policy URL</label>
                                <input type="url" id="s-pp" name="privacy_url" value="<?php echo esc_attr($o['privacy_url']); ?>" placeholder="https://yoursite.com/privacy-policy">
                            </div>
                            <div class="wpreplai-ob-field">
                                <label for="s-cm">Consent message</label>
                                <textarea id="s-cm" name="consent_message" rows="3"><?php echo esc_textarea($o['consent_message']); ?></textarea>
                                <span class="wpreplai-ob-help">Shown above the "I agree" button.</span>
                            </div>
                        </div>
                    </section>

                    <?php if (has_action('wpreplai_settings_visitor_email')) : ?>
                        <?php do_action('wpreplai_settings_visitor_email'); ?>
                    <?php else : ?>
                        <section class="wpreplai-card wpreplai-panel-card">
                            <div class="wpreplai-panel-head"><h2>Visitor email</h2><p>Know who you're talking to before the chat starts.</p></div>
                            <div class="wpreplai-setting-row">
                                <div>
                                    <label class="wpreplai-label-tag">Require email before chat <span class="wpreplai-premium-tag"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?>Premium</span></label>
                                    <span>Visitors enter their email before they can send a message.</span>
                                </div>
                                <button type="button" role="switch" class="wpreplai-switch is-locked" aria-checked="false" aria-label="Require email before chat, Premium feature" data-upgrade-title="Ask for email before chat" data-upgrade-text="Require visitors to enter their email before the chat starts."><span><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?></span></button>
                            </div>
                        </section>
                    <?php endif; ?>

                    <section class="wpreplai-card wpreplai-panel-card">
                        <div class="wpreplai-panel-head"><h2>Data retention</h2><p>Choose how long conversations are kept on this site.</p></div>
                        <div class="wpreplai-setting-row">
                            <div><label for="s-retention">Automatically delete old conversations</label><span>When off, conversations are kept until you delete them.</span></div>
                            <?php $switch('retention_enabled', $o['retention'], 'Automatically delete old conversations', 's-retention'); ?>
                        </div>
                        <div class="wpreplai-stack" data-show-when="s-retention">
                            <div class="wpreplai-ob-field">
                                <label for="s-ret">Delete conversations older than</label>
                                <select id="s-ret" name="retention_days">
                                    <?php foreach ($retention as $days => $label) : ?>
                                        <option value="<?php echo esc_attr($days); ?>" <?php selected($o['retention_days'], $days); ?>><?php echo esc_html($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="wpreplai-warning" role="note">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FF7304" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.5"/></svg>
                                <span>Deleted conversations can't be recovered. Their summaries and ratings are removed too. The cleanup runs once a day.</span>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Import & export -->
                <div class="wpreplai-panel wpreplai-stack" data-panel="transfer" hidden>
                    <section class="wpreplai-card wpreplai-panel-card">
                        <div class="wpreplai-panel-head"><h2>Export</h2><p>Download your settings and skills as a file, to use them on another site or keep as a backup.</p></div>
                        <span class="wpreplai-ob-help">The file includes email addresses from your settings<?php echo has_filter('wpreplai_export') ? ', like your escalation email and teammates' : ', like your escalation email'; ?>. Your OpenRouter API key, conversations<?php echo has_filter('wpreplai_export') ? ', license' : ''; ?> and data retention are not in it. Save your changes first.</span>
                        <div><a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=wpreplai_export'), 'wpreplai_export')); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary">Download file</a></div>
                    </section>

                    <section class="wpreplai-card wpreplai-panel-card">
                        <div class="wpreplai-panel-head"><h2>Import</h2><p>Use the settings and skills from another site.</p></div>
                        <div class="wpreplai-ob-field">
                            <label for="wpreplai-import-file">Export file</label>
                            <input type="file" id="wpreplai-import-file" accept=".json,application/json">
                            <span class="wpreplai-ob-help">This replaces the settings on this site, and skills with the same name. Your other skills are kept. Check the escalation email and privacy policy URL afterwards.</span>
                        </div>
                        <div><button type="button" id="wpreplai-import" class="wpreplai-app-btn wpreplai-app-btn-secondary">Import file</button></div>
                        <p id="wpreplai-import-message" role="status" hidden></p>
                    </section>
                </div>

                <!-- Premium (Account & license once Pro is installed) -->
                <?php if (has_action('wpreplai_settings_panel_account')) : ?>
                    <?php do_action('wpreplai_settings_panel_account'); ?>
                <?php else :
                    $agent = $o['agent_name'];
                    $icon  = function ($d) {
                        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
                    };
                    // Feature cards: icon, title, text, new
                    $features = [
                        [$icon('<path d="M4 5h16v11H9l-5 4z"/><path d="M12 8v3M12 13.5h.01"/>'), 'Proactive nudges', $agent . ' notices when a visitor seems stuck and starts the conversation with a short, helpful message.', true],
                        [$icon('<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.500 6.500-5.500s5.700 1.900 6.500 5.500M16 5a3.500 3.500 0 0 1 0 6.500M18 15c1.800.8 3 2.500 3.500 5"/>'), 'Handoff to teammates', 'Add your team and what each person handles. ' . $agent . ' hands off each chat to the right one.', true],
                        [$icon('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'), 'Email before chat', 'Ask visitors for their email before the chat starts, so you can always follow up.', true],
                        [$icon('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>'), 'EU data routing', 'Keep AI processing inside the EU through OpenRouter, for GDPR. Needs an OpenRouter Business or Enterprise plan.', true],
                        [$icon('<path d="M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2l.9-5.5-4-3.9 5.5-.8z"/>'), 'Premium skills', 'Ready-made skills that give ' . $agent . ' extra abilities on your site.', false],
                        [$icon('<path d="M4 7h16M4 12h10M4 17h7"/><path d="M17 14l3 3-3 3"/>'), 'Your words, any language', 'Rewrite or translate every text in the chat widget.', false],
                        [$icon('<path d="M4 12a8 8 0 0 1 16 0"/><rect x="3" y="12" width="4" height="7" rx="1.5"/><rect x="17" y="12" width="4" height="7" rx="1.5"/><path d="M19 19a3 3 0 0 1-3 3h-3"/>'), 'Updates and email support', 'Every new Premium feature for life, and help from us by email when you need it.', false],
                    ];
                    $rows = [
                        ['AI support agent with your own OpenRouter key', true],
                        ['Conversations, dashboard and AI cost tracking', true],
                        ['Built-in and custom skills', true],
                        ['Dictation (speak instead of typing)', true],
                        ['Premium skills', false],
                        ['Change or translate widget text', false],
                        ['Require email before chat', false],
                        ['Proactive nudges', false],
                        ['Handoff to teammates', false],
                        ['EU data routing (GDPR)', false],
                        ['Keep the agent from opening links to other websites', false],
                    ];
                    ?>
                    <section class="wpreplai-card wpreplai-panel wpreplai-upgrade" data-panel="account" hidden>
                        <div class="wpreplai-upgrade-hero">
                            <div class="wpreplai-upgrade-intro">
                                <span class="wpreplai-upgrade-plan">You're on the free plan</span>
                                <h2>Get more from <?php echo esc_html($agent); ?></h2>
                                <p>Premium helps <?php echo esc_html($agent); ?> start conversations, collect emails, keep data in the EU and speak in your own words.</p>
                            </div>
                            <div class="wpreplai-upgrade-buy">
                                <span class="wpreplai-upgrade-price"><?php echo esc_html(WPREPLAI_PRO_PRICE); ?> <small>per website, one time</small></span>
                                <span class="wpreplai-muted">Lifetime updates. 30 day money back guarantee.</span>
                                <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium wpreplai-upgrade-cta">Get Premium <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                            </div>
                        </div>

                        <div class="wpreplai-upgrade-body">
                            <div class="wpreplai-upgrade-section">
                                <h3>What you get</h3>
                                <div class="wpreplai-upgrade-grid">
                                    <?php foreach ($features as $f) : ?>
                                        <div class="wpreplai-upgrade-card">
                                            <span class="wpreplai-upgrade-icon"><?php echo wp_kses($f[0], wpreplai_allowed_icon_html()); ?></span>
                                            <div>
                                                <strong><?php echo esc_html($f[1]); ?><?php if ($f[3]) : ?><span class="wpreplai-upgrade-new">NEW</span><?php endif; ?></strong>
                                                <span><?php echo esc_html($f[2]); ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <span class="wpreplai-muted">Everything in Free stays included, like dictation, skills, tools, the model picker and no watermark.</span>
                            </div>

                            <details class="wpreplai-upgrade-compare" open>
                                <summary>Compare Free and Premium <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
                                <div class="wpreplai-compare">
                                    <div class="wpreplai-compare-row wpreplai-compare-head"><span>Feature</span><span>Free</span><span>Premium</span></div>
                                    <?php foreach ($rows as $row) : ?>
                                        <div class="wpreplai-compare-row">
                                            <span><?php echo esc_html($row[0]); ?></span>
                                            <span><?php echo wp_kses($row[1] ? $yes : '<span class="wpreplai-compare-no" aria-label="Not included">–</span>', wpreplai_allowed_icon_html()); ?></span>
                                            <span><?php echo wp_kses($yes, wpreplai_allowed_icon_html()); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>

                            <div class="wpreplai-setting-row wpreplai-upgrade-owned">
                                <div><label>Already bought Premium?</label><span>Download the Pro plugin, then upload it under Plugins, Add New Plugin, Upload Plugin and activate it.</span></div>
                                <a href="<?php echo esc_url(WPREPLAI_PRO_DOWNLOAD_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-app-btn wpreplai-app-btn-primary"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>Download Pro</a>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
            </form>
        </div>

        <?php do_action('wpreplai_settings_after_form'); ?>

    </main>
</div>
