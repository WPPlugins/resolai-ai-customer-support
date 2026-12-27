<?php

if (!defined('ABSPATH')) exit;

// Included from inside a class method, so these variables are local to that method, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db         = WpReplai_DB::getInstance();
$session_id = sanitize_text_field(wp_unslash($_GET['session'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which conversation to show
$session    = $session_id ? $db->get_session($session_id) : null;
$list_url   = admin_url('admin.php?page=wpreplai-conversations');
$color      = sanitize_hex_color(get_option('wpreplai_primary_color', '#ff7304')) ?: '#ff7304';
$back_icon  = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>';

if (!$session) : ?>
    <div class="wpreplai-app" style="--brand: <?php echo esc_attr($color); ?>">
        <?php WpReplai_Admin::getInstance()->render_header(); ?>
        <main class="wpreplai-app-main">
            <a href="<?php echo esc_url($list_url); ?>" class="wpreplai-back"><?php echo wp_kses($back_icon, wpreplai_allowed_icon_html()); ?>Conversations</a>
            <div class="wpreplai-card wpreplai-conv-empty">
                <strong>Conversation not found</strong>
                <span>It may have been deleted.</span>
            </div>
        </main>
    </div>
    <?php return;
endif;

$transcript = $this->get_transcript($session_id);
$first_user = array_values(array_filter($transcript, function ($item) { return $item['type'] === 'user'; }));
$session['first_message'] = $first_user[0]['content'] ?? '';
$messages   = count(array_filter($transcript, function ($item) { return $item['type'] !== 'tools'; }));
$status     = WpReplai_DB::session_status($session);
$adjacent   = $db->get_adjacent_sessions($session);
$avatar     = wpreplai_agent_avatar_html();
$started    = strtotime($session['created_at'] . ' UTC');
$duration   = max(1, (int) round((strtotime($session['updated_at'] . ' UTC') - $started) / MINUTE_IN_SECONDS));
$model      = wpreplai_models()[$session['model']] ?? $session['model'];
$skills     = array_filter(explode(',', $session['skills_used']));
$summary_ok = $session['summary'] && (int) $session['summary_count'] === $messages;

$parsedown = new WpReplai_Parsedown();
$parsedown->setSafeMode(true);

$status_class = ['Resolved' => 'is-resolved', 'Handed off' => 'is-handed', 'Open' => 'is-open'];
$status_long  = ['Resolved' => 'Resolved by AI', 'Handed off' => 'Handed off to your team', 'Open' => 'Open'];
$status_keys  = ['Open' => 'open', 'Handed off' => 'handed', 'Resolved' => 'resolved'];
$status_menu  = [
    'open'     => ['Open', 'Still needs attention.'],
    'handed'   => ['Handed off', 'Passed to your team to follow up.'],
    'resolved' => ['Resolved', 'Nothing left to do.'],
];
$status_set   = !empty($session['status_override']);
$tool_icons   = [
    'skill'  => ['#FF7304', '#FFF1E6', 'M13 2L4 14h7l-1 8 9-12h-7z'],
    'search' => ['#1D4ED8', '#EAF0FE', 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-4.3-4.3'],
    'fetch'  => ['#176B2F', '#E8F6EC', 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c2.5 2.7 2.5 15.3 0 18M12 3c-2.5 2.7-2.5 15.3 0 18'],
    'email'  => ['#7C3AED', '#F1EAFE', 'M4 6h16v12H4zM4 7l8 6 8-6'],
    'other'  => ['#52525B', '#F1F1F4', 'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z'],
];

$details = [
    'Status'     => $status_set ? $status . ' · set by you' : $status_long[$status],
    'Started'    => wp_date('M j, g:i a', $started),
    'Duration'   => $duration < 60 ? $duration . ' min' : round($duration / 60, 1) . ' hr',
    'Messages'   => number_format_i18n($messages),
    'Language'   => $session['language'] ?: '—',
    'Rating'     => $session['rating'] ? $session['rating'] . ' / 5' : '—',
    'Model'      => $model ?: '—',
    'Tool calls' => number_format_i18n($session['tool_calls']),
    'Tokens'     => WpReplai_Dashboard::format_tokens($session['tokens_in']) . ' in · ' . WpReplai_Dashboard::format_tokens($session['tokens_out']) . ' out',
    'Cost'       => WpReplai_Dashboard::format_cost((float) $session['cost']),
    'Started on' => $session['page_url'] ?: '—',
];
$details = apply_filters('wpreplai_conversation_details', $details, $session_id);

$transcript_url = wp_nonce_url(admin_url('admin-post.php?action=wpreplai_export_transcript&session=' . $session_id), 'wpreplai_export_transcript');
$detail_url     = admin_url('admin.php?page=wpreplai-conversation&session=');
?>
<div class="wpreplai-app" style="--brand: <?php echo esc_attr($color); ?>">
    <?php WpReplai_Admin::getInstance()->render_header(); ?>

    <main class="wpreplai-app-main wpreplai-app-main-tight">
        <div class="wpreplai-app-title-row">
            <div class="wpreplai-app-title">
                <a href="<?php echo esc_url($list_url); ?>" class="wpreplai-back"><?php echo wp_kses($back_icon, wpreplai_allowed_icon_html()); ?>Conversations</a>
                <h1 class="wpreplai-h1-sm"><?php echo esc_html(WpReplai_DB::session_title($session)); ?></h1>
                <div class="wpreplai-title-meta">
                    <span>#<?php echo esc_html(strtoupper(substr($session_id, 0, 8))); ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?php echo esc_html(wp_date('M j, Y, g:i a', $started)); ?></span>
                    <span class="wpreplai-status <?php echo esc_attr($status_class[$status]); ?>" id="wpreplai-status-badge"><?php echo esc_html($status); ?></span>
                </div>
            </div>
            <div class="wpreplai-btn-row wpreplai-title-actions">
                <span class="wpreplai-saved" id="wpreplai-status-saved" role="status" hidden>Status updated</span>
                <div class="wpreplai-status-menu" id="wpreplai-status-menu" data-session="<?php echo esc_attr($session_id); ?>">
                    <button type="button" class="wpreplai-app-btn wpreplai-app-btn-secondary" id="wpreplai-status-toggle" aria-haspopup="listbox" aria-expanded="false">
                        <span class="wpreplai-status-dot is-<?php echo esc_attr($status_keys[$status]); ?>"></span>
                        <span id="wpreplai-status-label"><?php echo esc_html($status); ?></span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <div class="wpreplai-status-options" role="listbox" aria-label="Conversation status" hidden>
                        <div class="wpreplai-status-options-title">Change status</div>
                        <?php foreach ($status_menu as $key => $option) : ?>
                            <button type="button" role="option" class="wpreplai-status-option" data-status="<?php echo esc_attr($key); ?>" data-label="<?php echo esc_attr($option[0]); ?>" aria-selected="<?php echo $status_keys[$status] === $key ? 'true' : 'false'; ?>">
                                <span class="wpreplai-status-dot is-<?php echo esc_attr($key); ?>"></span>
                                <span class="wpreplai-status-option-text"><strong><?php echo esc_html($option[0]); ?></strong><span><?php echo esc_html($option[1]); ?></span></span>
                                <svg class="wpreplai-status-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1A7F37" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="wpreplai-title-divider" aria-hidden="true"></span>
                <?php foreach (['newer' => ['Previous conversation', 'M15 6l-6 6 6 6'], 'older' => ['Next conversation', 'M9 6l6 6-6 6']] as $key => $nav) :
                    $icon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $nav[1] . '"/></svg>';
                    if ($adjacent[$key]) : ?>
                        <a href="<?php echo esc_url($detail_url . $adjacent[$key]); ?>" class="wpreplai-icon-link" aria-label="<?php echo esc_attr($nav[0]); ?>"><?php echo wp_kses($icon, wpreplai_allowed_icon_html()); ?></a>
                    <?php else : ?>
                        <span class="wpreplai-icon-link is-disabled" aria-hidden="true"><?php echo wp_kses($icon, wpreplai_allowed_icon_html()); ?></span>
                    <?php endif;
                endforeach; ?>
            </div>
        </div>

        <div class="wpreplai-row wpreplai-row-top">
            <section class="wpreplai-card wpreplai-transcript wpreplai-grow" aria-label="Transcript">
                <?php if (!$transcript) : ?>
                    <p class="wpreplai-empty">No messages in this conversation.</p>
                <?php endif; ?>

                <?php foreach ($transcript as $item) : ?>
                    <?php if ($item['type'] === 'user') : ?>
                        <div class="wpreplai-tmsg-user"><?php echo nl2br(esc_html($item['content'])); ?></div>

                    <?php elseif ($item['type'] === 'assistant') : ?>
                        <div class="wpreplai-tmsg-agent">
                            <span class="wpreplai-ob-avatar wpreplai-tmsg-avatar"><span class="wpreplai-ob-avatar-inner"><?php echo wp_kses($avatar, wpreplai_allowed_icon_html()); ?></span></span>
                            <div class="wpreplai-tmsg-body"><?php echo wp_kses_post($parsedown->text($item['content'])); ?></div>
                        </div>

                    <?php else :
                        $shorts = array_values(array_unique(array_column($item['steps'], 'short')));
                        ?>
                        <details class="wpreplai-tools">
                            <summary>
                                <span class="wpreplai-tools-icon" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#52525B" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="<?php echo esc_attr($tool_icons['other'][2]); ?>"/></svg></span>
                                <?php /* translators: %s: a number */ ?>
                                <span><strong><?php echo esc_html(sprintf(_n('Used %s tool', 'Used %s tools', count($item['steps']), 'resolai-ai-customer-support'), count($item['steps']))); ?></strong> · <?php echo esc_html(implode(', ', $shorts)); ?></span>
                                <svg class="wpreplai-tools-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6B6B76" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </summary>
                            <ol>
                                <?php foreach ($item['steps'] as $step) :
                                    $icon = $tool_icons[$step['kind']];
                                    ?>
                                    <li>
                                        <span class="wpreplai-tools-step-icon" style="background: <?php echo esc_attr($icon[1]); ?>" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="<?php echo esc_attr($icon[0]); ?>" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="<?php echo esc_attr($icon[2]); ?>"/></svg></span>
                                        <strong><?php echo esc_html($step['label']); ?></strong>
                                        <?php if (!empty($step['url'])) : ?>
                                            <a href="<?php echo esc_url($step['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($step['value']); ?></a>
                                        <?php elseif ($step['value'] !== '') : ?>
                                            <span><?php echo esc_html($step['value']); ?></span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </details>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($session['rating']) : ?>
                    <div class="wpreplai-tmsg-rating">
                        <span><svg width="13" height="13" viewBox="0 0 24 24" fill="#F5A524" aria-hidden="true"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>Visitor rated this chat <?php echo esc_html($session['rating']); ?> / 5</span>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="wpreplai-side wpreplai-stack">
                <?php if ($session['visitor_email']) : ?>
                    <section class="wpreplai-card wpreplai-card-pad wpreplai-stack" aria-labelledby="wpreplai-visitor-h">
                        <h2 id="wpreplai-visitor-h">Visitor</h2>
                        <div class="wpreplai-visitor">
                            <span class="wpreplai-visitor-initial" aria-hidden="true"><?php echo esc_html(strtoupper(substr($session['visitor_email'], 0, 1))); ?></span>
                            <div>
                                <span><?php echo esc_html($session['visitor_email']); ?></span>
                                <span><?php echo $session['visitor_email_source'] === 'gate' ? 'Entered before the chat' : 'Shared when asking for the team'; ?></span>
                            </div>
                        </div>
                        <a href="mailto:<?php echo esc_attr($session['visitor_email']); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>Email visitor</a>
                    </section>
                <?php endif; ?>

                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <h2 class="wpreplai-h2-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#FF7304" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 5.6L19.5 10l-5.6 1.9L12 17.5l-1.9-5.6L4.5 10l5.6-1.4z"/></svg>AI summary</h2>
                    <p id="wpreplai-summary" class="wpreplai-summary" data-session="<?php echo esc_attr($messages && !$summary_ok ? $session_id : ''); ?>" aria-live="polite">
                        <?php if ($summary_ok) {
                            echo esc_html($session['summary']);
                        } elseif ($messages) {
                            echo 'Writing a summary...';
                        } else {
                            echo 'Nothing to summarize yet.';
                        } ?>
                    </p>
                </section>

                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <h2>Details</h2>
                    <dl class="wpreplai-meta">
                        <?php foreach ($details as $label => $value) : ?>
                            <dt><?php echo esc_html($label); ?></dt>
                            <dd<?php echo $label === 'Status' ? ' id="wpreplai-status-detail"' : ''; ?><?php echo $label === 'Started on' ? ' class="wpreplai-truncate" title="' . esc_attr($value) . '"' : ''; ?>><?php echo esc_html($value); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </section>

                <section class="wpreplai-card wpreplai-card-pad wpreplai-stack">
                    <h2>Skills used</h2>
                    <?php if ($skills) : ?>
                        <div class="wpreplai-chips">
                            <?php foreach ($skills as $skill) : ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=wpreplai-skill-edit&skill=' . urlencode($skill))); ?>"><?php echo esc_html(ucwords(str_replace('-', ' ', $skill))); ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <p class="wpreplai-empty">No skills were used.</p>
                    <?php endif; ?>
                </section>

                <div class="wpreplai-btn-row">
                    <a href="<?php echo esc_url($transcript_url); ?>" class="wpreplai-app-btn wpreplai-app-btn-secondary">Export transcript</a>
                    <button type="button" class="wpreplai-app-btn wpreplai-app-btn-danger" id="wpreplai-delete-conversation" data-session="<?php echo esc_attr($session_id); ?>" data-redirect="<?php echo esc_url($list_url); ?>">Delete</button>
                </div>
            </aside>
        </div>
    </main>
</div>
