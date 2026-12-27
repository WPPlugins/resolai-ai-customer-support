<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$agent_name = get_option('wpreplai_agent_name', 'Support Agent');
$color      = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$site       = wp_parse_url(home_url(), PHP_URL_HOST);
$live       = get_option('wpreplai_widget_enabled', '1') === '1';
$checklist  = [
    'Business profile saved' => (bool) get_option('wpreplai_business_description'),
    'Agent created'          => (bool) get_option('wpreplai_agent_role'),
    'Chat widget enabled'    => $live,
];
if (wpreplai_is_premium()) {
    $checklist = ['Premium installed' => true] + $checklist;
}
$chevron    = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
?>
<div class="wpreplai-ob wpreplai-ob-golive" style="--brand: <?php echo esc_attr($color); ?>">
    <?php $this->render_header('Exit setup'); ?>
    <?php $this->render_progress(4); ?>

    <main class="wpreplai-ob-main wpreplai-ob-main-top wpreplai-ob-main-wide">
        <div class="wpreplai-ob-split">
            <section class="wpreplai-ob-card">
                <div class="wpreplai-ob-card-head">
                    <span class="wpreplai-ob-done-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#1A7F37" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>
                    <h1><?php echo esc_html($agent_name); ?> is <?php echo $live ? 'live' : 'ready'; ?> on <?php echo esc_html($site); ?></h1>
                    <p><?php echo $live ? 'The chat widget now appears on your site.' : 'The chat widget is switched off. You can turn it on in Settings.'; ?> Try it on the right to see how <?php echo esc_html($agent_name); ?> answers.</p>
                </div>

                <ul class="wpreplai-ob-checklist">
                    <?php foreach ($checklist as $label => $done) : ?>
                        <li class="<?php echo $done ? 'is-done' : ''; ?>">
                            <?php if ($done) : ?>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1A7F37" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            <?php else : ?>
                                <span class="wpreplai-ob-check-empty" aria-hidden="true"></span>
                            <?php endif; ?>
                            <?php echo esc_html($label); ?>
                            <?php if (!$done) : ?><span class="screen-reader-text">(not done)</span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="wpreplai-ob-next">
                    <div class="wpreplai-ob-next-title">Recommended next</div>

                    <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-skill-edit&template=knowledge-base')); ?>" class="wpreplai-ob-next-link is-primary">
                        <span class="wpreplai-ob-next-icon"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#FF7304" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M8 7h6"/></svg></span>
                        <span class="wpreplai-ob-next-text">
                            <span>Add your knowledge base</span>
                            <span>The single biggest boost to answer quality. Paste your docs or FAQ.</span>
                        </span>
                        <?php echo wp_kses($chevron, wpreplai_allowed_icon_html()); ?>
                    </a>

                    <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-settings')); ?>" class="wpreplai-ob-next-link">
                        <span class="wpreplai-ob-next-icon"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#3F3F46" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18 3 3 0 0 0 0-6 3 3 0 0 1 0-6"/></svg></span>
                        <span class="wpreplai-ob-next-text">
                            <span>Customize the chat widget</span>
                            <span>Brand color, greeting bubble and welcome message.</span>
                        </span>
                        <?php echo wp_kses($chevron, wpreplai_allowed_icon_html()); ?>
                    </a>
                </div>

                <div class="wpreplai-ob-actions wpreplai-ob-actions-bar wpreplai-ob-actions-end">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai')); ?>" class="wpreplai-ob-btn wpreplai-ob-btn-sm">
                        Go to dashboard
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </section>

            <aside class="wpreplai-ob-live">
                <div class="wpreplai-ob-live-label">Try a test chat</div>
                <?php include dirname(__DIR__) . '/screens/test-chat.php'; ?>
                <p class="wpreplai-ob-help">Test chats are not saved to Conversations.</p>
            </aside>
        </div>
    </main>
</div>
