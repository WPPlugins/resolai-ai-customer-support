<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$agent_name = get_option('wpreplai_agent_name', '');
$color      = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$model      = get_option('wpreplai_model', 'deepseek/deepseek-v4.1-flash');
$email      = get_option('wpreplai_support_email', get_option('admin_email', ''));
$role       = get_option('wpreplai_agent_role', '');
$biz_name   = get_option('wpreplai_business_name', '');
$preview    = wpreplai_agent_avatar_html();
$name_shown = $agent_name ?: 'Your agent';
?>
<div class="wpreplai-ob wpreplai-ob-agent" style="--brand: <?php echo esc_attr($color); ?>" data-agent-fields>
    <?php $this->render_header('Exit setup'); ?>
    <?php $this->render_progress(3); ?>

    <main class="wpreplai-ob-main wpreplai-ob-main-top wpreplai-ob-main-wide">
        <div class="wpreplai-ob-split">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="wpreplai-ob-card">
                <input type="hidden" name="action" value="wpreplai_save_agent">
                <?php wp_nonce_field('wpreplai_save_agent'); ?>

                <div class="wpreplai-ob-card-head">
                    <div class="wpreplai-ob-eyebrow">STEP 3 OF 4</div>
                    <h1>Create your agent</h1>
                    <p>Give it a name, connect an AI model and choose where escalations go.</p>
                </div>

                <div class="wpreplai-ob-field">
                    <label for="ob-agent-name">Agent name</label>
                    <input type="text" id="ob-agent-name" name="agent_name" placeholder="e.g. Sara" value="<?php echo esc_attr($agent_name); ?>">
                </div>

                <?php include dirname(__DIR__) . '/screens/avatar-color.php'; ?>

                <?php include dirname(__DIR__) . '/screens/api-key.php'; ?>

                <?php
                $kind = 'chat';
                $p    = [
                    'name'   => 'model',
                    'id'     => 'ob-model',
                    'value'  => $model,
                    'label'  => 'AI model',
                    'side'   => 'Answers chats and runs skills',
                    'search' => 'Search models that support tools',
                    'unit'   => 'Per 1M tokens, in · out',
                    'note'   => 'Only models that can use tools are listed, because your agent needs tools to search your site and run skills. Prices come from OpenRouter and update daily.',
                    'hint'   => 'Your OpenRouter credits pay for every chat.',
                ];
                include dirname(__DIR__) . '/screens/model-picker.php';
                ?>

                <div class="wpreplai-ob-field">
                    <label for="ob-support-email">Escalation email</label>
                    <input type="email" id="ob-support-email" name="support_email" placeholder="support@yourdomain.com" value="<?php echo esc_attr($email); ?>">
                </div>

                <div class="wpreplai-ob-field">
                    <div class="wpreplai-ob-label-row">
                        <label for="ob-agent-role">Agent instructions</label>
                        <span class="wpreplai-ob-count"><span id="ob-role-count"><?php echo (int) mb_strlen($role); ?></span> / 2000</span>
                    </div>
                    <textarea id="ob-agent-role" name="agent_role" rows="6" maxlength="2000" required aria-describedby="ob-role-help" placeholder="e.g. You are a friendly support agent for our store. Keep answers short and simple. Always share the tracking link for order questions. Never promise refunds, hand those to our team."><?php echo esc_textarea($role); ?></textarea>
                    <span id="ob-role-help" class="wpreplai-ob-help">Tell your agent how to talk, what to focus on and what to avoid. You can change this anytime in Settings.</span>
                </div>

                <div class="wpreplai-ob-actions wpreplai-ob-actions-bar">
                    <a href="<?php echo esc_url($this->screen_url('business')); ?>" class="wpreplai-ob-back">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                        Back
                    </a>
                    <div class="wpreplai-ob-submit">
                        <span class="wpreplai-ob-help" id="ob-create-hint"<?php echo trim($role) ? ' hidden' : ''; ?>>Add instructions to continue</span>
                        <button type="submit" id="ob-create-agent" class="wpreplai-ob-btn wpreplai-ob-btn-sm"<?php disabled(!trim($role)); ?>>
                            Create agent
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </div>
            </form>

            <aside class="wpreplai-ob-live">
                <div class="wpreplai-ob-live-label">Live preview</div>
                <div class="wpreplai-ob-chat">
                    <div class="wpreplai-ob-chat-head">
                        <span class="wpreplai-ob-avatar wpreplai-ob-avatar-md"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses($preview, wpreplai_allowed_icon_html()); ?></span><span class="wpreplai-ob-online"></span></span>
                        <div class="wpreplai-ob-chat-who">
                            <span class="wpreplai-ob-agent-name"><?php echo esc_html($name_shown); ?></span>
                            <span>Replies instantly</span>
                        </div>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </div>
                    <div class="wpreplai-ob-chat-body">
                        <div class="wpreplai-ob-msg-row">
                            <span class="wpreplai-ob-avatar wpreplai-ob-avatar-sm"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses($preview, wpreplai_allowed_icon_html()); ?></span></span>
                            <div class="wpreplai-ob-msg">Hi! I'm <span class="wpreplai-ob-agent-name"><?php echo esc_html($name_shown); ?></span><?php echo $biz_name ? ' from ' . esc_html($biz_name) : ''; ?>. How can I help you today?</div>
                        </div>
                        <div class="wpreplai-ob-msg wpreplai-ob-msg-user">Can you help me with a question?</div>
                        <div class="wpreplai-ob-msg-row">
                            <span class="wpreplai-ob-avatar wpreplai-ob-avatar-sm"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses($preview, wpreplai_allowed_icon_html()); ?></span></span>
                            <div class="wpreplai-ob-msg wpreplai-ob-typing" aria-label="Typing"><span></span><span></span><span></span></div>
                        </div>
                    </div>
                    <div class="wpreplai-ob-chat-foot">
                        <div class="wpreplai-ob-chat-input">
                            <span>Ask <span class="wpreplai-ob-agent-name"><?php echo esc_html($name_shown); ?></span> anything...</span>
                            <span class="wpreplai-ob-send"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></span>
                        </div>
                    </div>
                </div>
                <div class="wpreplai-ob-launcher-row">
                    <span class="wpreplai-ob-launcher" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H9l-5 4z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01"/></svg></span>
                </div>
            </aside>
        </div>
    </main>
</div>
