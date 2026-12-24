<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$site       = wp_parse_url(home_url(), PHP_URL_HOST);
$next_url   = $this->screen_url('business');
$pro_active = wpreplai_is_premium();

// Pro is installed but not switched on yet: the next thing to do, as [text, button, link]
$pro_step = null;
if (!$pro_active) {
    $pro_file = wpreplai_inactive_pro_file();
    if ($pro_file && current_user_can('activate_plugin', $pro_file)) {
        $pro_step = ['WP Replai Pro is installed. Activate it to use Premium on', 'Activate Pro', wp_nonce_url(admin_url('admin-post.php?action=wpreplai_activate_pro'), 'wpreplai_activate_pro')];
    } elseif (function_exists('wpreplai_pro_connect_url')) {
        $pro_step = ['WP Replai Pro is active. Connect your account to switch on Premium on', 'Connect your account', wpreplai_pro_connect_url($this->screen_url('connect'))];
    }
}

$arrow = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$check = function ($color) {
    return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="' . $color . '" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>';
};

$free_points    = ['AI agent with your own OpenRouter key', 'Conversations, dashboard and cost tracking', 'Pick any OpenRouter model, even free ones', 'Skills and developer tools', 'Dictation, so visitors can just talk'];
$premium_points = ['Everything in Free', 'Proactive nudges that start the conversation', 'Email before chat and EU data routing', 'Premium skills and editable widget text'];
?>
<div class="wpreplai-ob">
    <?php $this->render_header('Exit setup'); ?>
    <?php $this->render_progress(1); ?>

    <main class="wpreplai-ob-main wpreplai-ob-main-top wpreplai-ob-main-wide">
        <div class="wpreplai-ob-plans">
            <div class="wpreplai-ob-plans-head">
                <div class="wpreplai-ob-eyebrow">STEP 1 OF 4</div>
                <h1>How would you like to start?</h1>
                <p>Use <?php echo esc_html(wpreplai_brand()['name']); ?> free, or get Premium to unlock more. You can upgrade anytime later.</p>
            </div>

            <div class="wpreplai-ob-plan-grid">
                <section class="wpreplai-ob-plan">
                    <div class="wpreplai-ob-plan-head">
                        <h2>Free</h2>
                        <p>No account needed. Everything you need to answer visitors with AI.</p>
                    </div>
                    <ul>
                        <?php foreach ($free_points as $point) : ?>
                            <li><?php echo wp_kses($check('#1A7F37'), wpreplai_allowed_icon_html()); ?><?php echo esc_html($point); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="<?php echo esc_url($next_url); ?>" class="wpreplai-ob-plan-btn">Continue with Free <?php echo wp_kses($arrow, wpreplai_allowed_icon_html()); ?></a>
                </section>

                <section class="wpreplai-ob-plan is-premium">
                    <div class="wpreplai-ob-plan-head">
                        <h2>Premium <span class="wpreplai-ob-plan-tag">Lifetime</span></h2>
                        <?php if ($pro_active) : ?>
                            <p>Premium is installed and active on <strong><?php echo esc_html($site); ?></strong>.</p>
                        <?php elseif ($pro_step) : ?>
                            <p><?php echo esc_html($pro_step[0]); ?> <strong><?php echo esc_html($site); ?></strong>.</p>
                        <?php else : ?>
                            <p>Get a license on wpreplai.com, then download WP Replai Pro and upload it under Plugins on <strong><?php echo esc_html($site); ?></strong>.</p>
                        <?php endif; ?>
                    </div>
                    <ul>
                        <?php foreach ($premium_points as $point) : ?>
                            <li><?php echo wp_kses($check('#B44E00'), wpreplai_allowed_icon_html()); ?><?php echo esc_html($point); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="wpreplai-ob-plan-actions">
                        <?php if ($pro_active) : ?>
                            <a href="<?php echo esc_url($next_url); ?>" class="wpreplai-ob-plan-btn is-dark">Continue with Premium <?php echo wp_kses($arrow, wpreplai_allowed_icon_html()); ?></a>
                        <?php elseif ($pro_step) : ?>
                            <a href="<?php echo esc_url($pro_step[2]); ?>" class="wpreplai-ob-plan-btn is-dark" data-wpreplai-busy><?php echo esc_html($pro_step[1]); ?> <?php echo wp_kses($arrow, wpreplai_allowed_icon_html()); ?></a>
                        <?php else : ?>
                            <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-ob-plan-btn is-dark">Get Premium <?php echo wp_kses($arrow, wpreplai_allowed_icon_html()); ?></a>
                            <div class="wpreplai-ob-plan-links">
                                <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-ob-small-link">Compare Free and Premium</a>
                                <a href="<?php echo esc_url(WPREPLAI_PRO_DOWNLOAD_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-ob-small-link">Already bought? Download Pro</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </div>
    </main>
</div>
