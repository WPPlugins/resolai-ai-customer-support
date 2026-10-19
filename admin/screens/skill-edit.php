<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db         = WpReplai_DB::getInstance();
$skill_name = sanitize_text_field(wp_unslash($_GET['skill'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which skill to edit
$skill      = $skill_name ? $db->get_skill($skill_name) : null;
$template   = !$skill && !empty($_GET['template']) ? WpReplai_SkillTemplates::getInstance()->get(sanitize_key(wp_unslash($_GET['template']))) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which template to start from
$is_builtin = $skill && $skill['is_builtin'];
$list_url   = admin_url('admin.php?page=wpreplai-skills');
$agent      = get_option('wpreplai_agent_name', 'Support Agent');
$color      = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';

if ($skill) {
    $label       = WpReplai_SkillsAdmin::label($skill['name']);
    $description = $skill['description'];
    $body        = $skill['body'];
    $enabled     = (bool) $skill['is_enabled'];

    // Update: load the latest template into the editor. Nothing is saved until the owner saves.
    $latest = !empty($_GET['update']) ? WpReplai_SkillTemplates::getInstance()->update_for($skill) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only changes what the editor shows
    if ($latest) {
        $description = $latest['description'];
        $body        = $latest['body'];
    }
} else {
    $label       = $template['label'] ?? '';
    $description = $template['description'] ?? '';
    $body        = $template['body'] ?? '';
    $enabled     = true;
}

$title   = $skill ? $label : ($template ? $template['label'] : 'New skill');
$used    = $skill ? ($db->get_skill_usage()[$skill['name']] ?? 0) : 0;
$edited  = $skill ? ($skill['updated_at'] ?: $skill['created_at']) : null;
$saved   = !empty($_GET['saved']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- shows the saved notice
$tools   = [
    'heading' => ['Heading', '<span class="wpreplai-md-text">H</span>'],
    'bold'    => ['Bold', '<span class="wpreplai-md-text wpreplai-md-bold">B</span>'],
    'italic'  => ['Italic', '<span class="wpreplai-md-text wpreplai-md-italic">I</span>'],
    'list'    => ['Bulleted list', '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/></svg>'],
    'link'    => ['Link', '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>'],
];
?>
<div class="wpreplai-app" style="--brand: <?php echo esc_attr($color); ?>">
    <?php WpReplai_Admin::getInstance()->render_header(); ?>

    <main class="wpreplai-app-main wpreplai-app-main-tight">
        <div class="wpreplai-app-title-row">
            <div class="wpreplai-app-title">
                <a href="<?php echo esc_url($list_url); ?>" class="wpreplai-back"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>Skills</a>
                <h1><?php echo esc_html($title); ?></h1>
            </div>
            <?php if (!$is_builtin) : ?>
                <div class="wpreplai-btn-row wpreplai-btn-row-auto">
                    <span class="wpreplai-saved" id="wpreplai-skill-saved" role="status"<?php echo $saved ? '' : ' hidden'; ?>><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Saved</span>
                    <a href="<?php echo esc_url($list_url); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary">Cancel</a>
                    <button type="submit" form="wpreplai-skill-form" class="wpreplai-app-btn wpreplai-app-btn-primary" id="wpreplai-skill-save"><?php echo $skill ? 'Save changes' : 'Create skill'; ?></button>
                </div>
            <?php endif; ?>
        </div>

        <div class="wpreplai-row wpreplai-row-top">
            <form id="wpreplai-skill-form" class="wpreplai-card wpreplai-skill-form wpreplai-grow" novalidate>
                <input type="hidden" name="original_name" value="<?php echo esc_attr($skill['name'] ?? ''); ?>">

                <?php if (!empty($latest)) : ?>
                    <p class="wpreplai-notice-inline">This is the latest version of the <?php echo esc_html($latest['label']); ?> template, with new tools. Copy back anything you had filled in, like your store details, then save. Your old version stays until you save.</p>
                <?php endif; ?>

                <?php
                // Other plugins can warn about a skill, e.g. Pro when its WooCommerce skill can't run
                $warning = $skill ? (string) apply_filters('wpreplai_skill_warning', '', $skill) : '';
                if ($warning) : ?>
                    <p class="wpreplai-notice-inline is-warning" role="alert"><?php echo wp_kses($warning, ['a' => ['href' => []], 'strong' => []]); ?></p>
                <?php endif; ?>

                <?php if ($is_builtin) : ?>
                    <p class="wpreplai-notice-inline">Built-in skills come with the plugin and can't be edited. You can switch them on or off.</p>
                <?php endif; ?>

                <div class="wpreplai-ob-field">
                    <label for="skill-label">Skill name</label>
                    <input type="text" id="skill-label" name="label" value="<?php echo esc_attr($label); ?>" placeholder="e.g. Refund Policy" required <?php echo $is_builtin ? 'readonly' : ''; ?>>
                    <span class="wpreplai-ob-help" id="skill-slug-help"<?php echo $label === '' ? ' hidden' : ''; ?>>Saved as <code id="skill-slug"><?php echo esc_html(WpReplai_SkillsAdmin::slug($label)); ?></code></span>
                    <span class="wpreplai-field-error-msg" id="skill-name-error" role="alert" hidden></span>
                </div>

                <div class="wpreplai-ob-field">
                    <label for="skill-description">When should <?php echo esc_html($agent); ?> use this skill?</label>
                    <input type="text" id="skill-description" name="description" value="<?php echo esc_attr($description); ?>" placeholder="e.g. Questions about refunds, eligibility and how to request one." <?php echo $is_builtin ? 'readonly' : ''; ?>>
                    <span class="wpreplai-ob-help">One sentence. <?php echo esc_html($agent); ?> reads this to decide when to load the skill.</span>
                </div>

                <div class="wpreplai-ob-field">
                    <div class="wpreplai-ob-label-row">
                        <label for="skill-body">Instructions</label>
                        <div class="wpreplai-segmented wpreplai-segmented-sm" role="tablist" aria-label="Editor mode">
                            <button type="button" role="tab" aria-selected="true" data-mode="write" class="is-active">Write</button>
                            <button type="button" role="tab" aria-selected="false" data-mode="preview">Preview</button>
                        </div>
                    </div>
                    <div class="wpreplai-md">
                        <?php if (!$is_builtin) : ?>
                            <div class="wpreplai-md-toolbar" role="toolbar" aria-label="Formatting">
                                <?php foreach ($tools as $key => $tool) : ?>
                                    <button type="button" data-md="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr($tool[0]); ?>" title="<?php echo esc_attr($tool[0]); ?>"><?php echo wp_kses($tool[1], wpreplai_allowed_icon_html()); ?></button>
                                <?php endforeach; ?>
                                <span class="wpreplai-md-hint">Markdown</span>
                            </div>
                        <?php endif; ?>
                        <textarea id="skill-body" name="body" rows="18" placeholder="## Refund policy&#10;&#10;- Refunds are available within 30 days of purchase.&#10;- Ask for the order number before anything else.&#10;- If the visitor isn't eligible, explain why and offer to email support." <?php echo $is_builtin ? 'readonly' : ''; ?>><?php echo esc_textarea($body); ?></textarea>
                        <div class="wpreplai-md-preview wpreplai-tmsg-body" id="skill-preview" hidden></div>
                    </div>
                    <span class="wpreplai-ob-help">Write in plain language. Tell <?php echo esc_html($agent); ?> what to say, what to ask and how to handle edge cases.</span>
                </div>
            </form>

            <aside class="wpreplai-side wpreplai-stack">
                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <div class="wpreplai-agent">
                        <div class="wpreplai-agent-who">
                            <span>Active</span>
                            <span id="skill-active-text" data-on="<?php echo esc_attr($agent . ' can use this skill'); ?>" data-off="<?php echo esc_attr($agent . ' will ignore this skill'); ?>"><?php echo esc_html($agent . ($enabled ? ' can use this skill' : ' will ignore this skill')); ?></span>
                        </div>
                        <button type="button" role="switch" class="wpreplai-switch" id="skill-active" aria-checked="<?php echo $enabled ? 'true' : 'false'; ?>" aria-label="Skill active" data-skill="<?php echo esc_attr($skill['name'] ?? ''); ?>"><span></span></button>
                    </div>
                    <?php if ($skill) : ?>
                        <dl class="wpreplai-meta wpreplai-meta-divided">
                            <dt>Type</dt><dd><?php echo $is_builtin ? 'Built-in' : 'Custom'; ?></dd>
                            <?php /* translators: %s: a number */ ?>
                            <dt>Used in</dt><dd><?php echo esc_html(sprintf(_n('%s chat', '%s chats', $used, 'resolai-ai-customer-support'), number_format_i18n($used))); ?></dd>
                            <?php if ($edited) : ?>
                                <dt>Last edited</dt><dd><?php echo esc_html(wp_date('M j, Y', strtotime($edited . ' UTC'))); ?></dd>
                            <?php endif; ?>
                        </dl>
                    <?php endif; ?>
                </section>

                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <h2>Writing a good skill</h2>
                    <ul class="wpreplai-tips">
                        <li>Keep one topic per skill. Small skills load faster and stay accurate.</li>
                        <li>Use headings and bullet points. <?php echo esc_html($agent); ?> scans them like you would.</li>
                        <li>Say what to do when the answer isn't known, for example "offer to email support".</li>
                    </ul>
                </section>

                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <h2>Try it out</h2>
                    <p class="wpreplai-muted-text">Ask <?php echo esc_html($agent); ?> a question that should trigger this skill and check the answer. Save first so the test uses your latest changes.</p>
                    <button type="button" class="wpreplai-app-btn wpreplai-app-btn-secondary" data-test-chat-open>Open test chat</button>
                </section>

                <?php if ($skill && !$is_builtin) : ?>
                    <button type="button" class="wpreplai-text-danger" id="wpreplai-skill-delete" data-skill="<?php echo esc_attr($skill['name']); ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                        Delete skill
                    </button>
                <?php endif; ?>
            </aside>
        </div>
    </main>
</div>
