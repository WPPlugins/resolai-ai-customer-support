<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$skills    = WpReplai_DB::getInstance()->get_skills();
$usage     = WpReplai_DB::getInstance()->get_skill_usage();
$templates = WpReplai_SkillTemplates::getInstance()->get_all();
$premium   = wpreplai_is_premium();
$teasers   = $premium ? [] : WpReplai_SkillTemplates::getInstance()->get_premium_teasers();
$name      = get_option('wpreplai_agent_name', 'Support Agent');
$color     = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$active    = count(array_filter($skills, function ($s) { return $s['is_enabled']; }));
$edit_url  = admin_url('admin.php?page=wpreplai-skill-edit');
$cats      = array_merge(['All'], array_values(array_unique(array_column(array_merge($templates, $teasers), 'category'))));

// Custom skills first, then built-in
usort($skills, function ($a, $b) {
    return [$a['is_builtin'], $a['name']] <=> [$b['is_builtin'], $b['name']];
});
?>
<div class="wpreplai-app" style="--brand: <?php echo esc_attr($color); ?>">
    <?php WpReplai_Admin::getInstance()->render_header(); ?>

    <main class="wpreplai-app-main wpreplai-app-main-loose">
        <div class="wpreplai-app-title-row">
            <div class="wpreplai-app-title wpreplai-app-title-narrow">
                <h1>Skills</h1>
                <p>Skills tell <?php echo esc_html($name); ?> what to do and when. The right one loads automatically based on what the visitor asks.</p>
            </div>
            <a href="<?php echo esc_url($edit_url); ?>" class="wpreplai-app-btn wpreplai-app-btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                New skill
            </a>
        </div>

        <section class="wpreplai-section">
            <div class="wpreplai-section-head">
                <h2>Your skills</h2>
                <span class="wpreplai-muted" id="wpreplai-skills-active" data-total="<?php echo count($skills); ?>"><?php echo esc_html(sprintf('%d of %d active', $active, count($skills))); ?></span>
            </div>
            <div class="wpreplai-card">
                <?php foreach ($skills as $skill) :
                    $label   = WpReplai_SkillsAdmin::label($skill['name']);
                    $on      = (bool) $skill['is_enabled'];
                    $used    = $usage[$skill['name']] ?? 0;
                    $url     = $edit_url . '&skill=' . urlencode($skill['name']);
                    $update  = WpReplai_SkillTemplates::getInstance()->update_for($skill);
                    ?>
                    <div class="wpreplai-skill-row<?php echo $on ? '' : ' is-off'; ?>">
                        <span class="wpreplai-skill-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L4 14h7l-1 8 9-12h-7z"/></svg></span>
                        <div class="wpreplai-skill-text">
                            <div>
                                <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
                                <span class="wpreplai-tag<?php echo $skill['is_builtin'] ? ' is-builtin' : ''; ?>"><?php echo $skill['is_builtin'] ? 'Built-in' : 'Custom'; ?></span>
                                <?php if ($update) : ?><span class="wpreplai-tag is-update">Update available</span><?php endif; ?>
                            </div>
                            <span><?php echo esc_html($skill['description']); ?></span>
                        </div>
                        <?php /* translators: %s: a number */ ?>
                        <span class="wpreplai-skill-usage"><?php echo $used ? esc_html(sprintf(_n('Used in %s chat', 'Used in %s chats', $used, 'resolai-ai-customer-support'), number_format_i18n($used))) : 'Not used yet'; ?></span>
                        <button type="button" role="switch" class="wpreplai-switch wpreplai-skill-switch" aria-checked="<?php echo $on ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr('Enable ' . $label); ?>" data-skill="<?php echo esc_attr($skill['name']); ?>"><span></span></button>
                        <?php if ($update) : ?>
                            <a href="<?php echo esc_url($url . '&update=1'); ?>" class="wpreplai-app-btn wpreplai-app-btn-primary wpreplai-skill-action">Update</a>
                        <?php else : ?>
                            <a href="<?php echo esc_url($url); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary wpreplai-skill-action"><?php echo $skill['is_builtin'] ? 'View' : 'Edit'; ?></a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php if (!$skills) : ?>
                    <div class="wpreplai-conv-empty">
                        <strong>No skills yet</strong>
                        <span>Create one, or start from a template below.</span>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="wpreplai-section">
            <div class="wpreplai-app-title-row">
                <div class="wpreplai-section-intro">
                    <h2>Start from a template</h2>
                    <p>Pick one, fill in your details and save it as your own skill.<?php echo $teasers ? ' Templates marked Premium need a Premium license.' : ''; ?></p>
                </div>
                <div class="wpreplai-search">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#8A8A96" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <label for="tpl-search" class="screen-reader-text">Search templates</label>
                    <input type="search" id="tpl-search" placeholder="Search templates">
                </div>
            </div>

            <div class="wpreplai-pill-group" role="group" aria-label="Template category">
                <?php foreach ($cats as $i => $cat) : ?>
                    <button type="button" class="wpreplai-pill" data-cat="<?php echo esc_attr($cat); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>"><?php echo esc_html($cat); ?></button>
                <?php endforeach; ?>
            </div>

            <div class="wpreplai-templates" id="wpreplai-templates">
                <?php foreach ($templates as $t) : ?>
                    <div class="wpreplai-template" data-cat="<?php echo esc_attr($t['category']); ?>" data-text="<?php echo esc_attr(strtolower($t['label'] . ' ' . $t['description'])); ?>">
                        <div class="wpreplai-template-head">
                            <span><?php echo esc_html($t['label']); ?></span>
                            <span class="wpreplai-tag"><?php echo esc_html($t['category']); ?></span>
                        </div>
                        <p><?php echo esc_html($t['description']); ?></p>
                        <a href="<?php echo esc_url($edit_url . '&template=' . urlencode($t['id'])); ?>" class="wpreplai-link-sm">
                            Use template
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($teasers as $t) : ?>
                    <div class="wpreplai-template is-premium" data-cat="<?php echo esc_attr($t['category']); ?>" data-text="<?php echo esc_attr(strtolower($t['label'] . ' ' . $t['description'])); ?>">
                        <div class="wpreplai-template-head">
                            <span><?php echo esc_html($t['label']); ?></span>
                            <span class="wpreplai-template-tags">
                                <span class="wpreplai-premium-tag"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Premium</span>
                                <span class="wpreplai-tag"><?php echo esc_html($t['category']); ?></span>
                            </span>
                        </div>
                        <p><?php echo esc_html($t['description']); ?></p>
                        <button type="button" class="wpreplai-link-sm wpreplai-unlock-btn" data-upgrade-title="<?php echo esc_attr($t['label'] . ' is a Premium skill'); ?>" data-upgrade-text="Upgrade to use this template on your site.">Unlock with Premium</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="wpreplai-empty" id="wpreplai-templates-empty" hidden>No templates match.</p>
        </section>
    </main>
</div>
