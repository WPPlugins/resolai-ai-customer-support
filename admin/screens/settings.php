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
];

$premium    = wpreplai_is_premium();
$lock       = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';
$yes        = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1A7F37" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-label="Included"><path d="M5 12l5 5L20 7"/></svg>';
$color      = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$site       = wp_parse_url(home_url(), PHP_URL_HOST);
$post_types = get_post_types(['public' => true], 'objects');
$biz_types  = ['Software', 'Online store', 'Services', 'Agency', 'Education', 'Other'];
$retention  = [30 => '30 days', 60 => '60 days', 90 => '90 days', 180 => '6 months', 365 => '1 year'];
$tabs       = [
    'agent'    => 'Agent',
    'ai'       => 'AI model & search',
    'business' => 'Business',
    'widget'   => 'Chat widget',
    'text'     => 'Widget text',
    'privacy'  => 'Privacy & data',
    'account'  => $premium ? 'Account & license' : 'Premium',
];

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
                <p>Configure your agent, the chat widget and your account.</p>
            </div>
            <div class="wpreplai-btn-row wpreplai-btn-row-auto">
                <span class="wpreplai-saved" id="wpreplai-settings-saved" role="status" hidden><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Changes saved</span>
                <button type="submit" form="wpreplai-settings-form" class="wpreplai-app-btn wpreplai-app-btn-primary" id="wpreplai-settings-save">Save changes</button>
            </div>
        </div>

        <div class="wpreplai-settings">
            <nav class="wpreplai-settings-nav" aria-label="Settings sections">
                <?php foreach ($tabs as $key => $label) : ?>
                    <a href="#<?php echo esc_attr($key); ?>" data-tab="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?><?php if ($key === 'text' && !$premium) : ?><span class="wpreplai-nav-lock"><?php echo wp_kses($lock, wpreplai_allowed_icon_html()); ?></span><?php endif; ?></a>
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
                        <span class="wpreplai-ob-help">Handoffs arrive here with the visitor's details and a summary of the conversation.</span>
                    </div>
                </section>

                <!-- AI model & search -->
                <section class="wpreplai-card wpreplai-panel" data-panel="ai" hidden>
                    <div class="wpreplai-panel-head"><h2>AI model &amp; search</h2><p>Which model answers, and what it can look up on your site.</p></div>
                    <?php include __DIR__ . '/api-key.php'; ?>
                    <div class="wpreplai-ob-field">
                        <label for="s-model">AI model</label>
                        <select id="s-model" name="model">
                            <?php foreach (wpreplai_models() as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($o['model'], $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="wpreplai-ob-help">All models are served through OpenRouter.</span>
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
                                    <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium">Get Premium, <?php echo esc_html(WPREPLAI_PRO_PRICE); ?> once</a>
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
                            <div><label for="s-consent">Require consent before chat</label><span>Visitors must agree to your privacy policy first.</span></div>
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
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#B44E00" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.5"/></svg>
                                <span>Deleted conversations can't be recovered. Their summaries and ratings are removed too. The cleanup runs once a day.</span>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Premium (Account & license once Pro is installed) -->
                <?php if (has_action('wpreplai_settings_panel_account')) : ?>
                    <?php do_action('wpreplai_settings_panel_account'); ?>
                <?php else :
                    $rows = [
                        ['AI support agent with your own OpenRouter key', true],
                        ['Conversations, dashboard and AI cost tracking', true],
                        ['Built-in and custom skills', true],
                        ['Premium skills', false],
                        ['Require email before chat', false],
                        ['Change or translate widget text', false],
                    ];
                    ?>
                    <section class="wpreplai-card wpreplai-panel" data-panel="account" hidden>
                        <div class="wpreplai-setting-row wpreplai-panel-head">
                            <div><h2>Premium</h2><p>You're on the free plan. No account needed.</p></div>
                            <span class="wpreplai-status is-open">Free plan</span>
                        </div>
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
                        <div class="wpreplai-price-box">
                            <div>
                                <span class="wpreplai-price"><?php echo esc_html(WPREPLAI_PRO_PRICE); ?> <small>per website, one time</small></span>
                                <span class="wpreplai-muted">Lifetime updates. 30 day money back guarantee.</span>
                            </div>
                            <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium">Get Premium <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                        </div>
                        <div class="wpreplai-setting-row wpreplai-setting-group">
                            <div><label>Already bought Premium?</label><span>Download the Pro plugin, then upload it under Plugins, Add New Plugin, Upload Plugin and activate it.</span></div>
                            <a href="<?php echo esc_url(WPREPLAI_PRO_DOWNLOAD_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-app-btn wpreplai-app-btn-primary">Download Pro</a>
                        </div>
                    </section>
                <?php endif; ?>
            </form>
        </div>

        <?php do_action('wpreplai_settings_after_form'); ?>

    </main>
</div>
