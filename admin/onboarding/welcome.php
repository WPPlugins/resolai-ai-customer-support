<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$steps = [
    ['Choose Free or Premium', 'Start free, or connect your Premium account'],
    ['Tell us about your business', 'So your agent knows what you do'],
    ['Create your agent', 'Name, AI model and where escalations go'],
    ['Go live', 'Test a chat and switch it on'],
];
?>
<div class="wpreplai-ob">
    <?php $this->render_header('Skip setup'); ?>

    <main class="wpreplai-ob-main">
        <div class="wpreplai-ob-welcome">
            <div class="wpreplai-ob-icon" aria-hidden="true"><span></span><span></span></div>

            <div class="wpreplai-ob-intro">
                <h1>Let's set up your AI support agent</h1>
                <p>Four quick steps. Your agent will be answering visitors in about 2 minutes.</p>
            </div>

            <ol class="wpreplai-ob-steps">
                <?php foreach ($steps as $i => $step) : ?>
                    <li>
                        <span class="wpreplai-ob-num"><?php echo (int) $i + 1; ?></span>
                        <div>
                            <span class="wpreplai-ob-step-title"><?php echo esc_html($step[0]); ?></span>
                            <span class="wpreplai-ob-step-desc"><?php echo esc_html($step[1]); ?></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>

            <div class="wpreplai-ob-cta">
                <a href="<?php echo esc_url($this->screen_url('connect')); ?>" class="wpreplai-ob-btn">
                    Get started
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                <span class="wpreplai-ob-note">You can change everything later in Settings.</span>
            </div>
        </div>
    </main>
</div>
