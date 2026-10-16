<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db       = WpReplai_DB::getInstance();
$filter   = $this->get_filter($_GET); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view filters
$counts   = $db->count_sessions_by_status($filter);
$total    = $filter['status'] ? $counts[$filter['status']] : $counts['all'];
$paged    = max(1, absint($_GET['paged'] ?? 1)); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view filter
$pages    = max(1, (int) ceil($total / self::PER_PAGE));
$paged    = min($paged, $pages);
$sessions = $db->get_sessions($filter, self::PER_PAGE, ($paged - 1) * self::PER_PAGE);

$name     = get_option('wpreplai_agent_name', 'Support Agent');
$color    = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$base_url = admin_url('admin.php?page=wpreplai-conversations');
$keep     = array_filter(['s' => $filter['search'], 'days' => $filter['days'] ?: null]);
$detail   = admin_url('admin.php?page=wpreplai-conversation&session=');
$csv_url  = wp_nonce_url(add_query_arg(array_filter([
    'action' => 'wpreplai_export_conversations',
    'status' => $filter['status'],
    's'      => $filter['search'],
    'days'   => $filter['days'] ?: null,
]), admin_url('admin-post.php')), 'wpreplai_export_conversations');

$tabs = ['' => ['All', 'all'], 'resolved' => ['Resolved', 'resolved'], 'handed' => ['Handed off', 'handed'], 'open' => ['Open', 'open']];
$ranges = [0 => 'All time', 7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];
$status_class = ['Resolved' => 'is-resolved', 'Handed off' => 'is-handed', 'Open' => 'is-open'];
$chevron = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

$show_email = wpreplai_visitor_email_enabled();

$first = $total ? ($paged - 1) * self::PER_PAGE + 1 : 0;
$last  = min($total, $paged * self::PER_PAGE);
?>
<div class="wpreplai-app" style="--brand: <?php echo esc_attr($color); ?>">
    <?php WpReplai_Admin::getInstance()->render_header(); ?>

    <main class="wpreplai-app-main wpreplai-app-main-tight">
        <div class="wpreplai-app-title-row">
            <div class="wpreplai-app-title">
                <h1>Conversations</h1>
                <p>Every chat between <?php echo esc_html($name); ?> and your visitors.</p>
            </div>
            <a href="<?php echo esc_url($csv_url); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>
                Export CSV
            </a>
        </div>

        <div class="wpreplai-toolbar">
            <nav class="wpreplai-segmented" aria-label="Filter by status">
                <?php foreach ($tabs as $key => $tab) : ?>
                    <a href="<?php echo esc_url(add_query_arg(array_filter(['status' => $key] + $keep), $base_url)); ?>" class="<?php echo $filter['status'] === $key ? 'is-active' : ''; ?>"<?php echo $filter['status'] === $key ? ' aria-current="true"' : ''; ?>>
                        <?php echo esc_html($tab[0]); ?> <span class="wpreplai-segmented-count"><?php echo esc_html(number_format_i18n($counts[$tab[1]])); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form method="get" class="wpreplai-toolbar-filters" id="wpreplai-conv-filters">
                <input type="hidden" name="page" value="wpreplai-conversations">
                <?php if ($filter['status']) : ?><input type="hidden" name="status" value="<?php echo esc_attr($filter['status']); ?>"><?php endif; ?>
                <div class="wpreplai-search">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#8A8A96" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <label for="conv-search" class="screen-reader-text">Search conversations</label>
                    <input type="search" id="conv-search" name="s" value="<?php echo esc_attr($filter['search']); ?>" placeholder="<?php echo $show_email ? 'Search messages, email or session ID' : 'Search messages or session ID'; ?>">
                </div>
                <label for="conv-range" class="screen-reader-text">Date range</label>
                <select id="conv-range" name="days">
                    <?php foreach ($ranges as $days => $label) : ?>
                        <option value="<?php echo esc_attr($days); ?>" <?php selected($filter['days'], $days); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="wpreplai-selection" id="wpreplai-selection" hidden>
            <span id="wpreplai-selection-text"></span>
            <div>
                <button type="button" class="wpreplai-selection-cancel" id="wpreplai-selection-cancel">Cancel</button>
                <button type="button" class="wpreplai-selection-delete" id="wpreplai-selection-delete">Delete selected</button>
            </div>
        </div>

        <div class="wpreplai-card wpreplai-table-wrap">
            <div class="wpreplai-conv-table<?php echo $show_email ? ' has-visitor' : ''; ?>">
                <div class="wpreplai-conv-row wpreplai-conv-head">
                    <span><input type="checkbox" id="wpreplai-select-all" aria-label="Select all on this page"></span>
                    <span>Conversation</span>
                    <?php if ($show_email) : ?><span>Visitor</span><?php endif; ?>
                    <span>Language</span>
                    <span>Messages</span>
                    <span>Status</span>
                    <span>Rating</span>
                    <span>Tokens · cost</span>
                    <span>Last activity</span>
                    <span></span>
                </div>

                <?php foreach ($sessions as $s) :
                    $status = WpReplai_DB::session_status($s);
                    $id     = '#' . strtoupper(substr($s['session_id'], 0, 8));
                    $skills = $s['skills_used'] ? implode(', ', array_map(function ($k) { return ucwords(str_replace('-', ' ', $k)); }, explode(',', $s['skills_used']))) : 'No skills used';
                    $url    = $detail . $s['session_id'];
                    ?>
                    <div class="wpreplai-conv-row" data-session="<?php echo esc_attr($s['session_id']); ?>">
                        <span><input type="checkbox" class="wpreplai-select" value="<?php echo esc_attr($s['session_id']); ?>" aria-label="<?php echo esc_attr('Select ' . $id); ?>"></span>
                        <a href="<?php echo esc_url($url); ?>" class="wpreplai-conv-title">
                            <span><?php echo esc_html(WpReplai_DB::session_title($s)); ?></span>
                            <span><?php echo esc_html($id . ' · ' . $skills); ?></span>
                        </a>
                        <?php if ($show_email) : ?>
                            <span class="wpreplai-conv-cell wpreplai-conv-email<?php echo $s['visitor_email'] ? '' : ' is-empty'; ?>"<?php echo $s['visitor_email'] ? ' title="' . esc_attr($s['visitor_email']) . '"' : ''; ?>><?php echo esc_html($s['visitor_email'] ?: 'No email'); ?></span>
                        <?php endif; ?>
                        <span class="wpreplai-conv-cell"><?php echo esc_html($s['language'] ?: '—'); ?></span>
                        <span class="wpreplai-conv-cell"><?php echo esc_html(number_format_i18n($s['message_count'])); ?></span>
                        <span><span class="wpreplai-status <?php echo esc_attr($status_class[$status]); ?>"><?php echo esc_html($status); ?></span></span>
                        <span class="wpreplai-conv-cell"><?php echo $s['rating'] ? esc_html($s['rating'] . ' / 5') : '—'; ?></span>
                        <span class="wpreplai-conv-cost">
                            <span><?php echo esc_html(WpReplai_Dashboard::format_cost((float) $s['cost'])); ?></span>
                            <span><?php echo esc_html(WpReplai_Dashboard::format_tokens($s['tokens_in'] + $s['tokens_out'])); ?> tokens</span>
                        </span>
                        <span class="wpreplai-conv-cell wpreplai-conv-muted"><?php echo esc_html(human_time_diff(strtotime($s['updated_at'] . ' UTC')) . ' ago'); ?></span>
                        <a href="<?php echo esc_url($url); ?>" class="wpreplai-conv-open" aria-label="<?php echo esc_attr('Open ' . $id); ?>"><?php echo wp_kses($chevron, wpreplai_allowed_icon_html()); ?></a>
                    </div>
                <?php endforeach; ?>

                <?php if (!$sessions) : ?>
                    <div class="wpreplai-conv-empty">
                        <?php if ($filter['search'] || $filter['status'] || $filter['days']) : ?>
                            <strong>No conversations match</strong>
                            <span>Try a different search or filter.</span>
                        <?php else : ?>
                            <strong>No conversations yet</strong>
                            <span>They show up here once visitors start chatting.</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="wpreplai-pager">
            <span><?php echo esc_html($total ? sprintf('Showing %s to %s of %s conversations', number_format_i18n($first), number_format_i18n($last), number_format_i18n($total)) : ''); ?></span>
            <div>
                <?php
                $page_url = add_query_arg(array_filter(['status' => $filter['status']] + $keep), $base_url);
                foreach (['Previous' => $paged - 1, 'Next' => $paged + 1] as $label => $target) :
                    if ($target < 1 || $target > $pages) : ?>
                        <span class="wpreplai-app-btn wpreplai-app-btn-secondary is-disabled" aria-disabled="true"><?php echo esc_html($label); ?></span>
                    <?php else : ?>
                        <a href="<?php echo esc_url(add_query_arg('paged', $target, $page_url)); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary"><?php echo esc_html($label); ?></a>
                    <?php endif;
                endforeach; ?>
            </div>
        </div>
    </main>
</div>
