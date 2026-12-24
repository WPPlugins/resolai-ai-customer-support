<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db      = WpReplai_DB::getInstance();
$ranges  = [7 => '7 days', 30 => '30 days', 90 => '90 days'];
$range   = absint($_GET['range'] ?? 30); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view filter
$range   = isset($ranges[$range]) ? $range : 30;

$name    = get_option('wpreplai_agent_name', 'Support Agent');
$site    = wp_parse_url(home_url(), PHP_URL_HOST);
$color   = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$model   = wpreplai_models()[get_option('wpreplai_model', 'openai/gpt-5.1')] ?? get_option('wpreplai_model');
$live    = get_option('wpreplai_widget_enabled', '1') === '1';
$account = get_option('wpreplai_account_email', '');
$email   = get_option('wpreplai_support_email') ?: get_option('admin_email');

$stats   = $db->get_stats($range);
$total   = (int) $stats['total'];
$handed  = (int) $stats['handed_off'];
$tok_in  = (int) $stats['tokens_in'];
$tok_out = (int) $stats['tokens_out'];
$cost    = (float) $stats['cost'];
$daily   = $db->get_daily_counts($range);
$skills  = $db->get_top_skills($range);
$recent  = $db->get_recent_sessions(5);
$storage = $db->get_storage();
$credits = WpReplai_Dashboard::getInstance()->get_credits();
$review  = WpReplai_Dashboard::getInstance()->review_request_chats();

$range_label = 'Last ' . $range . ' days';
$kpis = [
    ['Conversations', number_format_i18n($total), $range_label],
    ['Resolved by AI', $total ? round(($total - $handed) / $total * 100) . '%' : '—', 'No human needed'],
    ['Handed off', number_format_i18n($handed), 'Sent to ' . apply_filters('wpreplai_handoff_target', $email)],
    ['Avg. rating', $stats['avg_rating'] ? round($stats['avg_rating'], 1) . ' / 5' : '—', $stats['avg_rating'] ? 'From rated chats' : 'No ratings yet'],
];

// Chart scale: round the busiest day up to a tidy number
$chart_max = max(1, max($daily));
$chart_top = $chart_max <= 5 ? 5 : (int) ceil($chart_max / 10) * 10;
$days      = array_keys($daily);

$top_skill_count = $skills ? max($skills) : 1;

$store_total = array_sum($storage);
$store_parts = [
    'Conversations'      => [$storage['conversations'], '#FF7304'],
    'Skills & knowledge' => [$storage['skills'], '#0D0630'],
    'Logs & settings'    => [$storage['settings'], '#C4C4CC'],
];

$status_class = ['Resolved' => 'is-resolved', 'Handed off' => 'is-handed', 'Open' => 'is-open'];
$conv_url     = admin_url('admin.php?page=wpreplai-conversation&session=');
$ext_icon     = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>';
?>
<div class="wpreplai-app" style="--brand: <?php echo esc_attr($color); ?>">
    <?php WpReplai_Admin::getInstance()->render_header(); ?>

    <main class="wpreplai-app-main">
        <?php if (!get_option('wpreplai_onboarding_complete') && !get_option('wpreplai_api_key')) : // left setup before the end ?>
            <section class="wpreplai-review" aria-label="Finish setup">
                <div class="wpreplai-review-text">
                    <strong>Your agent isn't set up yet</strong>
                    <span>Finish setup so it can start answering visitors. It takes about 2 minutes.</span>
                </div>
                <div class="wpreplai-review-actions">
                    <a href="<?php echo esc_url(WpReplai_Onboarding::getInstance()->screen_url('connect')); ?>" class="wpreplai-app-btn wpreplai-app-btn-primary">Finish setup</a>
                </div>
            </section>
        <?php endif; ?>
        <?php if ($review) : ?>
            <section class="wpreplai-review" id="wpreplai-review" aria-label="Review request">
                <span class="wpreplai-review-stars" aria-hidden="true"><?php echo wp_kses(str_repeat('<svg width="15" height="15" viewBox="0 0 24 24" fill="#FF7304" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/></svg>', 5), wpreplai_allowed_icon_html()); ?></span>
                <div class="wpreplai-review-text">
                    <strong>Enjoying <?php echo esc_html(wpreplai_brand()['name']); ?>? <?php echo esc_html(sprintf('%s answered %s chats for you in the last 30 days.', $name, number_format_i18n($review))); ?></strong>
                    <span>A quick review on WordPress.org helps other site owners find us. It takes about a minute.</span>
                </div>
                <div class="wpreplai-review-actions">
                    <a href="https://wordpress.org/support/plugin/resolai-ai-customer-support/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="wpreplai-app-btn wpreplai-app-btn-primary">Leave a review <?php echo wp_kses($ext_icon, wpreplai_allowed_icon_html()); ?></a>
                    <button type="button" class="wpreplai-review-later" data-review="later">Maybe later</button>
                    <button type="button" class="wpreplai-review-did" data-review="done">I already did</button>
                </div>
                <button type="button" class="wpreplai-review-close" data-review="later" aria-label="Dismiss">&times;</button>
            </section>
            <div class="wpreplai-review-note" id="wpreplai-review-note" role="status" hidden><span></span><button type="button" aria-label="Close">&times;</button></div>
        <?php endif; ?>

        <div class="wpreplai-app-title-row">
            <div class="wpreplai-app-title">
                <h1>Dashboard</h1>
                <p>How <?php echo esc_html($name); ?> is doing on <?php echo esc_html($site); ?>.</p>
            </div>
            <nav class="wpreplai-segmented" aria-label="Time range">
                <?php foreach ($ranges as $days_n => $label) : ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai&range=' . $days_n)); ?>" class="<?php echo $days_n === $range ? 'is-active' : ''; ?>"<?php echo $days_n === $range ? ' aria-current="true"' : ''; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="wpreplai-kpis">
            <?php foreach ($kpis as $kpi) : ?>
                <div class="wpreplai-card wpreplai-kpi">
                    <div class="wpreplai-kpi-label"><?php echo esc_html($kpi[0]); ?></div>
                    <div class="wpreplai-kpi-value"><?php echo esc_html($kpi[1]); ?></div>
                    <div class="wpreplai-kpi-note"><?php echo esc_html($kpi[2]); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="wpreplai-row">
            <section class="wpreplai-card wpreplai-card-pad wpreplai-grow">
                <div class="wpreplai-card-head">
                    <h2>Conversations per day</h2>
                    <span class="wpreplai-muted"><?php echo esc_html($range_label); ?></span>
                </div>
                <div class="wpreplai-chart">
                    <div class="wpreplai-chart-y" aria-hidden="true">
                        <span><?php echo esc_html($chart_top); ?></span><span><?php echo esc_html($chart_top / 2); ?></span><span>0</span>
                    </div>
                    <div class="wpreplai-chart-area">
                        <div class="wpreplai-chart-bars" role="img" aria-label="<?php echo esc_attr(sprintf('Bar chart of conversations per day, %d in total over the last %d days.', $total, $range)); ?>">
                            <?php foreach ($daily as $day => $count) : ?>
                                <div class="wpreplai-chart-col">
                                    <div class="wpreplai-chart-bar" style="height: <?php echo esc_attr(round($count / $chart_top * 100, 1)); ?>%"></div>
                                    <div class="wpreplai-chart-tip"><strong><?php echo esc_html($count); ?></strong> · <?php echo esc_html(wp_date('M j', strtotime($day))); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="wpreplai-chart-x" aria-hidden="true">
                            <span><?php echo esc_html(wp_date('M j', strtotime($days[0]))); ?></span>
                            <span><?php echo esc_html(wp_date('M j', strtotime(end($days)))); ?></span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="wpreplai-card wpreplai-card-pad wpreplai-side">
                <div class="wpreplai-card-head">
                    <h2>Most used skills</h2>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-skills')); ?>" class="wpreplai-link-sm">Manage</a>
                </div>
                <?php if ($skills) : ?>
                    <div class="wpreplai-bars">
                        <?php foreach ($skills as $skill => $count) : ?>
                            <div class="wpreplai-bar-item">
                                <div class="wpreplai-bar-label"><span><?php echo esc_html(ucwords(str_replace('-', ' ', $skill))); ?></span><span><?php echo esc_html(number_format_i18n($count)); ?></span></div>
                                <div class="wpreplai-bar-track"><div style="width: <?php echo esc_attr(round($count / $top_skill_count * 100)); ?>%"></div></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="wpreplai-empty">No skills used in this period yet.</p>
                <?php endif; ?>
            </section>
        </div>

        <section class="wpreplai-card">
            <div class="wpreplai-card-head wpreplai-card-pad">
                <div>
                    <h2>AI usage &amp; cost</h2>
                    <span class="wpreplai-muted">Billed to your OpenRouter key · <?php echo esc_html($range_label); ?></span>
                </div>
                <a href="https://openrouter.ai/activity" target="_blank" rel="noopener noreferrer" class="wpreplai-link-sm">View on OpenRouter <?php echo wp_kses($ext_icon, wpreplai_allowed_icon_html()); ?></a>
            </div>
            <div class="wpreplai-usage">
                <div>
                    <span class="wpreplai-kpi-label">Total cost</span>
                    <span class="wpreplai-usage-value"><?php echo esc_html(WpReplai_Dashboard::format_cost($cost)); ?></span>
                    <span class="wpreplai-kpi-note"><?php echo esc_html(WpReplai_Dashboard::format_cost($total ? $cost / $total : 0)); ?> per conversation</span>
                </div>
                <div>
                    <span class="wpreplai-kpi-label">Tokens used</span>
                    <span class="wpreplai-usage-value"><?php echo esc_html(WpReplai_Dashboard::format_tokens($tok_in + $tok_out)); ?></span>
                    <span class="wpreplai-kpi-note"><?php echo esc_html(WpReplai_Dashboard::format_tokens($tok_in)); ?> input · <?php echo esc_html(WpReplai_Dashboard::format_tokens($tok_out)); ?> output</span>
                </div>
                <div>
                    <span class="wpreplai-kpi-label">Model</span>
                    <span class="wpreplai-usage-model"><?php echo esc_html($model); ?></span>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-settings')); ?>" class="wpreplai-link-sm">Change model</a>
                </div>
                <div>
                    <span class="wpreplai-kpi-label">OpenRouter credit left</span>
                    <?php if ($credits) : ?>
                        <span class="wpreplai-usage-value"><?php echo esc_html('$' . number_format(max(0, $credits['total'] - $credits['used']), 2)); ?></span>
                    <?php else : ?>
                        <span class="wpreplai-usage-value">—</span>
                    <?php endif; ?>
                    <a href="https://openrouter.ai/settings/credits" target="_blank" rel="noopener noreferrer" class="wpreplai-link-sm">Top up on OpenRouter</a>
                </div>
            </div>
        </section>

        <div class="wpreplai-row wpreplai-row-top">
            <section class="wpreplai-card wpreplai-grow">
                <div class="wpreplai-card-head wpreplai-card-pad">
                    <h2>Recent conversations</h2>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-conversations')); ?>" class="wpreplai-link-sm">View all</a>
                </div>
                <?php if ($recent) : ?>
                    <?php foreach ($recent as $conv) :
                        $status = WpReplai_DB::session_status($conv);
                        $ago    = human_time_diff(strtotime($conv['updated_at'] . ' UTC')) . ' ago';
                        ?>
                        <a href="<?php echo esc_url($conv_url . $conv['session_id']); ?>" class="wpreplai-recent">
                            <span class="wpreplai-recent-lang"><?php echo esc_html($conv['language_code'] ? strtoupper($conv['language_code']) : '—'); ?></span>
                            <span class="wpreplai-recent-text">
                                <span><?php echo esc_html(WpReplai_DB::session_title($conv)); ?></span>
                                <?php /* translators: %s: a number */ ?>
                                <span><?php echo esc_html(sprintf(_n('%s message', '%s messages', $conv['message_count'], 'resolai-ai-customer-support'), number_format_i18n($conv['message_count'])) . ' · ' . $ago); ?></span>
                            </span>
                            <span class="wpreplai-status <?php echo esc_attr($status_class[$status]); ?>"><?php echo esc_html($status); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p class="wpreplai-empty wpreplai-card-pad">No conversations yet. They show up here once visitors start chatting.</p>
                <?php endif; ?>
            </section>

            <div class="wpreplai-side wpreplai-stack">
                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <div class="wpreplai-agent">
                        <span class="wpreplai-ob-avatar wpreplai-agent-avatar"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses(wpreplai_agent_avatar_html(), wpreplai_allowed_icon_html()); ?></span></span>
                        <div class="wpreplai-agent-who">
                            <span><?php echo esc_html($name); ?></span>
                            <span><?php echo esc_html($model); ?></span>
                        </div>
                        <button type="button" role="switch" id="wpreplai-widget-switch" class="wpreplai-switch" aria-checked="<?php echo $live ? 'true' : 'false'; ?>" aria-label="Chat widget on site"><span></span></button>
                    </div>
                    <p id="wpreplai-widget-text" class="wpreplai-muted-text" data-on="<?php echo esc_attr("Chat widget is on and answering visitors on {$site}."); ?>" data-off="Chat widget is off. Visitors won't see it until you switch it back on.">
                        <?php echo esc_html($live ? "Chat widget is on and answering visitors on {$site}." : "Chat widget is off. Visitors won't see it until you switch it back on."); ?>
                    </p>
                    <div class="wpreplai-btn-row">
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-settings')); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary">Edit agent</a>
                        <button type="button" class="wpreplai-app-btn wpreplai-app-btn-primary" data-test-chat-open>Test chat</button>
                    </div>
                </section>

                <?php if (!wpreplai_is_premium()) : ?>
                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack wpreplai-card-premium">
                    <div class="wpreplai-card-head">
                        <h2>Unlock Premium</h2>
                        <span class="wpreplai-status is-open">Free plan</span>
                    </div>
                    <ul class="wpreplai-dialog-list">
                        <li>Premium skills, like quotes and product comparisons</li>
                        <li>Change or translate every text in the widget</li>
                        <li>Ask for the visitor's email before the chat starts</li>
                    </ul>
                    <a href="<?php echo esc_url(WPREPLAI_PRICING_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-btn-premium wpreplai-btn-block">Get Premium, <?php echo esc_html(WPREPLAI_PRO_PRICE); ?> once</a>
                    <a href="<?php echo esc_url(WPREPLAI_PRO_DOWNLOAD_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-link-sm wpreplai-dialog-alt">Already bought? Download Pro</a>
                </section>
                <?php else : ?>
                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <div class="wpreplai-card-head">
                        <h2>Account</h2>
                        <?php if ($account) : ?>
                            <span class="wpreplai-status is-resolved"><span class="wpreplai-dot"></span>Active</span>
                        <?php else : ?>
                            <span class="wpreplai-status is-open">Not connected</span>
                        <?php endif; ?>
                    </div>
                    <dl class="wpreplai-meta">
                        <?php if ($account) : ?>
                            <dt>Connected as</dt><dd><?php echo esc_html($account); ?></dd>
                        <?php endif; ?>
                        <dt>Plugin version</dt><dd><?php echo esc_html(WPREPLAI_VERSION); ?></dd>
                    </dl>
                    <?php if ($account) : ?>
                        <a href="<?php echo esc_url(WPREPLAI_PORTAL_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpreplai-link-sm">Manage in customer portal <?php echo wp_kses($ext_icon, wpreplai_allowed_icon_html()); ?></a>
                    <?php else : ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-settings#account')); ?>" class="wpreplai-link-sm">Connect your account</a>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <div class="wpreplai-card-head">
                        <h2>Database storage</h2>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-settings')); ?>" class="wpreplai-link-sm">Manage data</a>
                    </div>
                    <div class="wpreplai-storage-total">
                        <span><?php echo esc_html(size_format($store_total, 1)); ?></span>
                        <span class="wpreplai-muted">in your WordPress database</span>
                    </div>
                    <div class="wpreplai-storage-bar" role="img" aria-label="<?php echo esc_attr(implode(', ', array_map(function ($label, $part) { return $label . ' ' . size_format($part[0], 1); }, array_keys($store_parts), $store_parts))); ?>">
                        <?php foreach ($store_parts as $part) : ?>
                            <span style="width: <?php echo esc_attr($store_total ? round($part[0] / $store_total * 100, 1) : 0); ?>%; background: <?php echo esc_attr($part[1]); ?>"></span>
                        <?php endforeach; ?>
                    </div>
                    <dl class="wpreplai-meta">
                        <?php foreach ($store_parts as $label => $part) : ?>
                            <dt><span class="wpreplai-swatch-sm" style="background: <?php echo esc_attr($part[1]); ?>"></span><?php echo esc_html($label); ?></dt>
                            <dd><?php echo esc_html(size_format($part[0], 1) ?: '0 B'); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                    <?php /* translators: %s: a number */ ?>
                    <div class="wpreplai-card-foot"><?php echo esc_html(sprintf(_n('%s conversation stored', '%s conversations stored', $db->count_sessions(), 'resolai-ai-customer-support'), number_format_i18n($db->count_sessions()))); ?></div>
                </section>
            </div>
        </div>
    </main>
</div>
