<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Shared header for the redesigned admin screens, plus the Test chat drawer.

$hd_name = get_option('wpreplai_agent_name', 'Support Agent');
$hd_live = get_option('wpreplai_widget_enabled', '1') === '1';
$hd_free = !wpreplai_is_premium();
?>
<header class="wpreplai-app-header">
    <div class="wpreplai-app-brand">
        <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai')); ?>" class="wpreplai-app-logo">
            <img src="<?php echo esc_url(wpreplai_brand()['logo']); ?>" alt="<?php echo esc_attr(wpreplai_brand()['name']); ?>">
        </a>
        <?php if ($hd_free) : ?><span class="wpreplai-plan-pill">Free</span><?php endif; ?>
    </div>
    <div class="wpreplai-app-header-actions">
        <?php if ($hd_free) : ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-settings#account')); ?>" class="wpreplai-upgrade-link"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l2.5 5.5L20 9l-4 4 1 6-5-3-5 3 1-6-4-4 5.5-.5z"/></svg>Upgrade</a>
        <?php endif; ?>
        <span id="wpreplai-live-badge" class="wpreplai-app-badge <?php echo $hd_live ? 'is-live' : ''; ?>" data-name="<?php echo esc_attr($hd_name); ?>">
            <span class="wpreplai-app-badge-dot"></span><span class="wpreplai-app-badge-text"><?php echo esc_html($hd_live ? "{$hd_name} is live" : 'Widget is off'); ?></span>
        </span>
        <a href="<?php echo esc_url(WPREPLAI_DOCS_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-app-header-link">Docs</a>
        <button type="button" class="wpreplai-app-btn wpreplai-app-btn-secondary" data-test-chat-open>Test chat</button>
    </div>
</header>

<div class="wpreplai-drawer" id="wpreplai-test-drawer" hidden>
    <div class="wpreplai-drawer-backdrop" data-test-chat-close></div>
    <div class="wpreplai-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="wpreplai-drawer-title">
        <div class="wpreplai-drawer-head">
            <h2 id="wpreplai-drawer-title">Test chat</h2>
            <button type="button" class="wpreplai-ob-icon-btn" aria-label="Close test chat" data-test-chat-close><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
        </div>
        <?php include __DIR__ . '/test-chat.php'; ?>
        <p class="wpreplai-ob-help">Test chats are not saved to Conversations.</p>
    </div>
</div>

<?php if ($hd_free) : ?>
    <div class="wpreplai-drawer wpreplai-dialog" id="wpreplai-upgrade-dialog" hidden>
        <div class="wpreplai-drawer-backdrop" data-upgrade-close></div>
        <div class="wpreplai-dialog-box" role="dialog" aria-modal="true" aria-labelledby="wpreplai-upgrade-title">
            <button type="button" class="wpreplai-ob-icon-btn wpreplai-dialog-close" aria-label="Close" data-upgrade-close><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
            <span class="wpreplai-upsell-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l2.5 5.5L20 9l-4 4 1 6-5-3-5 3 1-6-4-4 5.5-.5z"/></svg></span>
            <div class="wpreplai-dialog-text">
                <h2 id="wpreplai-upgrade-title"></h2>
                <p><span id="wpreplai-upgrade-text"></span> Premium also includes:</p>
            </div>
            <ul class="wpreplai-dialog-list">
                <li>All Premium skills</li>
                <li>Change or translate every text in the widget</li>
                <li>Ask visitors for their email before chat</li>
            </ul>
            <div class="wpreplai-dialog-price"><strong><?php echo esc_html(WPREPLAI_PRO_PRICE); ?></strong><span>per website, one time. 30 day money back guarantee.</span></div>
            <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium wpreplai-btn-block">Get Premium</a>
            <a href="<?php echo esc_url(WPREPLAI_PRO_DOWNLOAD_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-link-sm wpreplai-dialog-alt">I already have a license, download Pro</a>
        </div>
    </div>
<?php endif; ?>
