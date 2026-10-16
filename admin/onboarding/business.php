<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$biz_name = get_option('wpreplai_business_name', '');
$biz_type = get_option('wpreplai_business_type', '');
$types    = ['Software', 'Online store', 'Services', 'Agency', 'Education', 'Other'];
?>
<div class="wpreplai-ob">
    <?php $this->render_header('Exit setup'); ?>
    <?php $this->render_progress(2); ?>

    <main class="wpreplai-ob-main wpreplai-ob-main-top wpreplai-ob-main-wide">
        <div class="wpreplai-ob-split">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="wpreplai-ob-card">
                <input type="hidden" name="action" value="wpreplai_save_business">
                <?php wp_nonce_field('wpreplai_save_business'); ?>

                <div class="wpreplai-ob-card-head">
                    <div class="wpreplai-ob-eyebrow">STEP 2 OF 4</div>
                    <h1>Tell us about your business</h1>
                    <p>Your agent uses this to understand what you do and who it's talking to.</p>
                </div>

                <div class="wpreplai-ob-field">
                    <label for="ob-business-name">Business name</label>
                    <input type="text" id="ob-business-name" name="business_name" placeholder="e.g. Leather Co." value="<?php echo esc_attr($biz_name); ?>">
                </div>

                <fieldset class="wpreplai-ob-field">
                    <legend>What kind of business is it?</legend>
                    <div class="wpreplai-ob-pills">
                        <?php foreach ($types as $type) : ?>
                            <label class="wpreplai-ob-pill">
                                <input type="radio" name="business_type" value="<?php echo esc_attr($type); ?>" <?php checked($biz_type, $type); ?>>
                                <span><?php echo esc_html($type); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="wpreplai-ob-field">
                    <label for="ob-business-desc">What does your business do?</label>
                    <textarea id="ob-business-desc" name="business_description" rows="5" placeholder="Example: We sell handmade leather bags at leatherco.com. Our customers are people looking for durable everyday bags."><?php echo esc_textarea(get_option('wpreplai_business_description', '')); ?></textarea>
                    <span class="wpreplai-ob-help">Two or three sentences is plenty. Mention what you sell and who your customers are.</span>
                </div>

                <div class="wpreplai-ob-actions wpreplai-ob-actions-bar">
                    <a href="<?php echo esc_url($this->screen_url('connect')); ?>" class="wpreplai-ob-back">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                        Back
                    </a>
                    <button type="submit" class="wpreplai-ob-btn wpreplai-ob-btn-sm">
                        Continue
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </div>
            </form>

            <aside class="wpreplai-ob-side">
                <div class="wpreplai-ob-side-title">How your agent will introduce itself</div>
                <div class="wpreplai-ob-preview">
                    <div class="wpreplai-ob-preview-agent">
                        <span class="wpreplai-ob-icon wpreplai-ob-icon-sm" aria-hidden="true"><span></span><span></span></span>
                        Your agent
                    </div>
                    <div class="wpreplai-ob-bubble">Hi! I'm the support assistant for <span id="ob-preview-name"><?php echo esc_html($biz_name ?: 'your business'); ?></span>. How can I help you today?</div>
                </div>
                <p class="wpreplai-ob-help">You'll name your agent in the next step. You can always add detailed knowledge later with Skills.</p>
            </aside>
        </div>
    </main>
</div>
