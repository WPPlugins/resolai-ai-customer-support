<?php

if (!defined('ABSPATH')) exit;

// True when the Pro plugin is installed with a valid license. Pro answers through this filter.
function wpreplai_is_premium() {
    return (bool) apply_filters('wpreplai_is_premium', false);
}

// Plugin file of WP Replai Pro when it is installed but not activated, or '' otherwise.
function wpreplai_inactive_pro_file() {
    if (defined('WPREPLAI_PRO_VERSION')) return '';

    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    foreach (array_keys(get_plugins()) as $file) {
        if (basename($file) === 'wpreplai-pro.php') return $file;
    }

    return '';
}

// True when visitors are asked for their email before chatting (a Pro feature)
function wpreplai_visitor_email_enabled() {
    return (bool) apply_filters('wpreplai_visitor_email_enabled', false);
}

// Name and logo shown in the admin and the optional credit link. The Pro plugin swaps in its own branding.
function wpreplai_brand() {
    return apply_filters('wpreplai_brand', [
        'name' => 'WP Replai',
        'menu' => 'WP Replai', // used in the admin menu only
        'logo' => WPREPLAI_DIR_URL . 'admin/img/logo.png',
    ]);
}

// "Powered by" credit under the chat. Off unless the site admin turns it on in Settings.
function wpreplai_show_credit() {
    return get_option('wpreplai_show_watermark', '0') === '1';
}

// Price shown in upgrade prompts
define('WPREPLAI_PRO_PRICE', '$39');

// Choices for the kind of business in Settings, onboarding and the abilities
function wpreplai_business_types() {
    return ['Software', 'Online store', 'Services', 'Agency', 'Education', 'Other'];
}

// Models offered in Settings and onboarding. All are served via OpenRouter.
function wpreplai_models() {
    return [
        'openai/gpt-5.6-luna'               => 'OpenAI: GPT-5.6 Luna',
        'openai/gpt-5.6-sol'                => 'OpenAI: GPT-5.6 Sol',
        'openai/gpt-5.1'                    => 'OpenAI: GPT-5.1',
        'openai/gpt-4.1'                    => 'OpenAI: GPT-4.1',
        'openai/gpt-4o'                     => 'OpenAI: GPT-4o',
        'openai/gpt-4o-mini'                => 'OpenAI: GPT-4o Mini',
        'anthropic/claude-sonnet-4.6'       => 'Anthropic: Claude Sonnet 4.6',
        'anthropic/claude-haiku-4.5'        => 'Anthropic: Claude Haiku 4.5',
        'google/gemini-3.6-flash'           => 'Google: Gemini 3.6 Flash',
        'google/gemini-2.5-pro'             => 'Google: Gemini 2.5 Pro',
        'deepseek/deepseek-v4.1-flash'      => 'DeepSeek: V4.1 Flash',
        'deepseek/deepseek-v4-flash-0731'   => 'DeepSeek: V4 Flash 0731',
        'deepseek/deepseek-v4-pro'          => 'DeepSeek: V4 Pro 0423',
        'meta-llama/llama-3.3-70b-instruct' => 'Meta: Llama 3.3 70B',
    ];
}

// Shown first in the model pickers, in this order. chat: the AI model, from fast and cheap to most capable.
// stt: the dictation (speech to text) model. Both Whisper models detect 99+ languages, even from the
// one or two word pieces dictation sends.
function wpreplai_recommended_models($kind) {
    return $kind === 'stt' ? [
        'openai/whisper-large-v3'       => 'Whisper Large V3',
        'openai/whisper-large-v3-turbo' => 'Whisper Large V3 Turbo',
    ] : [
        'deepseek/deepseek-v4.1-flash' => 'DeepSeek V4.1 Flash',
        'openai/gpt-6-luna'            => 'GPT-6 Luna',
        'anthropic/claude-haiku-5.5'   => 'Claude Haiku 5.5',
        'google/gemini-3.8-flash'      => 'Gemini 3.8 Flash',
        'openai/gpt-6.1-sol'           => 'GPT-6.1 Sol',
        'anthropic/claude-sonnet-5.5'  => 'Claude Sonnet 5.5',
    ];
}

// Models for a picker, from OpenRouter's model list, refreshed daily. chat lists models that can use
// tools, because the agent needs them. stt lists speech to text models. Each: id, name, meta, price, rec, free.
function wpreplai_model_catalog($kind) {
    $kind   = $kind === 'stt' ? 'stt' : 'chat';
    $cached = get_transient('wpreplai_models_' . $kind);
    if (is_array($cached)) return $cached;

    $query    = $kind === 'stt' ? 'output_modalities=transcription' : 'supported_parameters=tools';
    $response = wp_remote_get('https://openrouter.ai/api/v1/models?' . $query, ['timeout' => 10]);
    $data     = is_wp_error($response) ? [] : json_decode(wp_remote_retrieve_body($response), true);
    $rec      = wpreplai_recommended_models($kind);
    $list     = [];

    foreach ((array) ($data['data'] ?? []) as $m) {
        $in  = (float) ($m['pricing']['prompt'] ?? 0);
        $out = (float) ($m['pricing']['completion'] ?? 0);
        // Skip routers with no fixed price, and batch versions, which can't answer a live chat
        if (empty($m['id']) || $in < 0 || $out < 0 || substr($m['id'], -6) === ':batch') continue;

        // Speech models that can't take the audio browsers record (webm and m4a), return nothing,
        // or only hear English (Nova-3), so dictation would fail for visitors
        if ($kind === 'stt' && in_array($m['id'], [
            'microsoft/mai-transcribe-2', 'microsoft/mai-transcribe-1.5', 'mistralai/voxtral-small-24b-2507-stt',
            'mistralai/voxtral-mini-3b-2507', 'fish-audio/transcribe-1', 'nvidia/nemotron-3.5-asr-streaming-multilingual-0.6b',
            'deepgram/nova-3',
        ], true)) continue;

        $parts = explode(': ', (string) ($m['name'] ?? $m['id']), 2);
        $name  = $parts[1] ?? $parts[0];
        $free  = !$in && !$out;

        if ($kind === 'stt') {
            // Flat priced models are billed per second of audio, the others per token
            $meta  = isset($parts[1]) ? $parts[0] : '';
            $price = $out ? 'Per token' : ($in * 60 < 1 ? '$' . rtrim(rtrim(number_format($in * 60, 4), '0'), '.') . ' / min' : '');
        } else {
            $ctx   = (int) ($m['context_length'] ?? 0);
            $meta  = $ctx ? ($ctx >= 1000000 ? round($ctx / 1000000, 1) . 'M' : round($ctx / 1000) . 'K') . ' context' : '';
            $price = '$' . number_format($in * 1000000, 2) . ' · $' . number_format($out * 1000000, 2);
        }

        $list[] = ['id' => $m['id'], 'name' => $name, 'meta' => $meta, 'price' => $free ? '' : $price, 'rec' => isset($rec[$m['id']]), 'free' => $free];
    }

    if ($list) {
        // Recommended models first, in the order above
        $order = array_flip(array_keys($rec));
        usort($list, function ($a, $b) use ($order) {
            return ($order[$a['id']] ?? PHP_INT_MAX) <=> ($order[$b['id']] ?? PHP_INT_MAX);
        });
        set_transient('wpreplai_models_' . $kind, $list, DAY_IN_SECONDS);
        return $list;
    }

    // OpenRouter couldn't be reached: offer the built-in list and try again in an hour
    $names = $kind === 'stt' ? $rec : $rec + wpreplai_models();
    foreach ($names as $id => $name) {
        $list[] = ['id' => $id, 'name' => $name, 'meta' => '', 'price' => '', 'rec' => isset($rec[$id]), 'free' => false];
    }
    set_transient('wpreplai_models_' . $kind, $list, HOUR_IN_SECONDS);
    return $list;
}

// Whether a model can be saved for a picker
function wpreplai_is_known_model($kind, $id) {
    if ($kind !== 'stt' && array_key_exists($id, wpreplai_models())) return true;
    return in_array($id, array_column(wpreplai_model_catalog($kind), 'id'), true);
}

// Preset avatar styles, drawn in white on the brand color.
function wpreplai_avatar_styles() {
    return [
        'mark'    => 'Logo mark',
        'letter'  => 'First letter of the name',
        'chat'    => 'Chat bubble',
        'sparkle' => 'Sparkle',
    ];
}

function wpreplai_avatar_glyph($style, $name = '') {
    $initial = strtoupper(mb_substr(trim($name) ?: 'A', 0, 1));

    switch ($style) {
        case 'letter':
            $inner = '<text x="12" y="17" text-anchor="middle" font-size="16" font-weight="700" font-family="inherit" fill="#FFFFFF" class="wpreplai-glyph-initial">' . esc_html($initial) . '</text>';
            break;
        case 'chat':
            $inner = '<path d="M4 5h16v11H9l-5 4z" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>';
            break;
        case 'sparkle':
            $inner = '<path d="M12 3l1.9 5.6L19.5 10l-5.6 1.9L12 17.5l-1.9-5.6L4.5 10l5.6-1.4z" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>';
            break;
        default:
            $inner = '<rect x="7" y="7.5" width="3.5" height="9" rx="1.75" fill="#FFFFFF"/><rect x="13.5" y="7.5" width="3.5" height="9" rx="1.75" fill="#FFFFFF"/>';
    }

    return '<svg class="wpreplai-glyph" viewBox="0 0 24 24" aria-hidden="true">' . $inner . '</svg>';
}

// Text the site owner writes in Settings, like the welcome message and greeting. Another plugin can
// translate it on multilingual sites (Pro: WPML and Polylang).
function wpreplai_owner_text($key, $text) {
    return (string) apply_filters('wpreplai_owner_text', (string) $text, $key);
}

// Tags allowed in icon and avatar markup, for wp_kses() when echoing it
function wpreplai_allowed_icon_html() {
    $shape = array_fill_keys(['class', 'd', 'x', 'y', 'cx', 'cy', 'r', 'rx', 'width', 'height', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin'], true);
    return [
        'svg'    => array_fill_keys(['class', 'width', 'height', 'viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'aria-hidden', 'aria-label', 'xmlns'], true),
        'path'   => $shape,
        'rect'   => $shape,
        'circle' => $shape,
        'text'   => $shape + array_fill_keys(['text-anchor', 'font-size', 'font-weight', 'font-family'], true),
        'img'    => ['src' => true, 'alt' => true],
        'span'   => ['class' => true, 'aria-label' => true],
    ];
}

// The agent's avatar for admin previews: the uploaded image, or the chosen preset glyph.
function wpreplai_agent_avatar_html() {
    $url = get_option('wpreplai_agent_avatar', '');
    if ($url) {
        return '<img src="' . esc_url($url) . '" alt="">';
    }
    return wpreplai_avatar_glyph(get_option('wpreplai_avatar_style', 'mark'), get_option('wpreplai_agent_name', ''));
}

/**
 * Every piece of text visitors see in the chat widget, grouped for the Widget text settings tab.
 * key => [label in settings, default]. {agent} is replaced with the agent's name.
 */
function wpreplai_widget_text_groups() {
    return apply_filters('wpreplai_widget_text_groups', [
        'Header' => [
            'status'   => ['Status under the name', __('Replies instantly', 'resolai-ai-customer-support')],
            'minimize' => ['Minimize button (screen readers)', __('Minimize chat', 'resolai-ai-customer-support')],
            'close'    => ['Close button on phones (screen readers)', __('Close chat', 'resolai-ai-customer-support')],
            'new_chat' => ['New chat button (screen readers)', __('New chat', 'resolai-ai-customer-support')],
            'history'  => ['Past conversations button (screen readers)', __('Past conversations', 'resolai-ai-customer-support')],
            'open'     => ['Chat button (screen readers)', __('Open chat', 'resolai-ai-customer-support')],
            'dismiss'  => ['Close greeting bubble (screen readers)', __('Dismiss', 'resolai-ai-customer-support')],
            'panel'    => ['Chat window (screen readers)', __('Chat with {agent}', 'resolai-ai-customer-support')],
        ],
        'Welcome screen' => [
            'heading' => ['Heading', __("Hi, I'm {agent}", 'resolai-ai-customer-support')],
            'common'  => ['Common questions label', __('Common questions', 'resolai-ai-customer-support')],
        ],
        'Message box' => [
            'typing' => ['Typing indicator (screen readers)', __('{agent} is typing', 'resolai-ai-customer-support')],
            'message'=> ['Message box (screen readers)', __('Message', 'resolai-ai-customer-support')],
            'send'   => ['Send button (screen readers)', __('Send message', 'resolai-ai-customer-support')],
            'placeholder' => ['Placeholder when none is set in Chat widget', __('Ask {agent} anything...', 'resolai-ai-customer-support')],
            /* translators: %s is the plugin name */
            'powered'     => ['Credit under the chat (%s is the plugin name)', __('Powered by %s', 'resolai-ai-customer-support')],
        ],
        'Pages read' => [
            'reading'    => ['While a reply takes a moment', __('Looking into it', 'resolai-ai-customer-support')],
            'read_page'  => ['Button under a reply, one page', __('Read 1 page', 'resolai-ai-customer-support')],
            /* translators: %d is the number */
            'read_pages' => ['Button under a reply, several pages (%d is the number)', __('Read %d pages', 'resolai-ai-customer-support')],
        ],
        'Dictation' => [
            'dictate'         => ['Mic button (screen readers)', __('Speak your message', 'resolai-ai-customer-support')],
            'dictate_hold'    => ['Mic button tip on computers', __('Click to talk, or hold Space in the empty message box', 'resolai-ai-customer-support')],
            'listening'       => ['While recording', __('Listening', 'resolai-ai-customer-support')],
            'dictate_cancel'  => ['Cancel button (screen readers)', __('Cancel dictation', 'resolai-ai-customer-support')],
            'dictate_done'    => ['Done button (screen readers)', __('Done dictating', 'resolai-ai-customer-support')],
            'transcribing'    => ['After the visitor is done', __('Turning the last part into text...', 'resolai-ai-customer-support')],
            /* translators: %1$d is the seconds left, %2$s the limit */
            'dictate_ending'  => ['Near the limit (%1$d is the seconds left, %2$s the limit)', __('%1$d seconds left. Recording stops at %2$s.', 'resolai-ai-customer-support')],
            'mic_blocked'     => ['Microphone blocked', __("Microphone access is blocked. Allow it in your browser's site settings to dictate.", 'resolai-ai-customer-support')],
            'dictate_failed'  => ['Speech could not be turned into text', __("Sorry, that didn't come through. Please try again or type your message.", 'resolai-ai-customer-support')],
        ],
        'Handoff to your team' => [
            'handoff_title' => ['Title', __('Talk to the team', 'resolai-ai-customer-support')],
            'handoff_time'  => ['Reply time', __('Usually replies within a day', 'resolai-ai-customer-support')],
            'handoff_sent'  => ['Confirmation', __("Sent. We'll reply by email.", 'resolai-ai-customer-support')],
            'handoff_note'  => ['Note under confirmation', __('Your chat transcript is included.', 'resolai-ai-customer-support')],
        ],
        'Rating' => [
            'resolved'   => ['Divider', __('Chat resolved', 'resolai-ai-customer-support')],
            'rate_ask'   => ['Question', __('How did {agent} do?', 'resolai-ai-customer-support')],
            'rate_hint'  => ['Hint before rating', __('Tap a star to rate this chat.', 'resolai-ai-customer-support')],
            'rate_thanks'=> ['Thank you text', __('Thanks! Your feedback helps us improve.', 'resolai-ai-customer-support')],
            'rate_group' => ['Stars (screen readers)', __('Rate this chat', 'resolai-ai-customer-support')],
            'rate_star'  => ['One star (screen readers)', __('1 star', 'resolai-ai-customer-support')],
            /* translators: screen readers, %d is the number */
            'rate_stars' => ['Several stars (screen readers, %d is the number)', __('%d stars', 'resolai-ai-customer-support')],
            'start'      => ['Start new chat button', __('Start a new chat', 'resolai-ai-customer-support')],
        ],
        'Past conversations' => [
            'list_title'  => ['Screen title', __('Your conversations', 'resolai-ai-customer-support')],
            'current'     => ['Current label', __('Current', 'resolai-ai-customer-support')],
            'earlier'     => ['Earlier label', __('Earlier', 'resolai-ai-customer-support')],
            'active'      => ['Active badge', __('Active', 'resolai-ai-customer-support')],
            'waiting'     => ['Current chat with no reply yet', __('Waiting for a reply', 'resolai-ai-customer-support')],
            'tag_resolved'=> ['Resolved tag', __('Resolved', 'resolai-ai-customer-support')],
            'tag_sent'    => ['Sent to team tag', __('Sent to team', 'resolai-ai-customer-support')],
            'none'        => ['No earlier chats', __('No earlier conversations yet.', 'resolai-ai-customer-support')],
            'closes'      => ['New chat note', __('Starting a new chat closes the current one. Past chats stay here to read.', 'resolai-ai-customer-support')],
            'ended'       => ['Divider at the end of a past chat', __('Chat ended', 'resolai-ai-customer-support')],
            'read_only'   => ['Read only note', __('This chat has ended. You can read it but not reply.', 'resolai-ai-customer-support')],
            'back'        => ['Back button', __('Back to current chat', 'resolai-ai-customer-support')],
            'gone'        => ['Past chat no longer stored', __('This conversation is no longer available.', 'resolai-ai-customer-support')],
        ],
        'Consent' => [
            'agree'   => ['Agree button', __('I agree', 'resolai-ai-customer-support')],
            'withdraw' => ['Withdraw consent button', __('Withdraw consent', 'resolai-ai-customer-support')],
            'privacy' => ['Privacy policy link', __('Privacy policy', 'resolai-ai-customer-support')],
        ],
        'Errors' => [
            'error'   => ['Something failed', __('Something went wrong. Please try again.', 'resolai-ai-customer-support')],
            'offline' => ['Server not reachable', __("Couldn't reach the server. Please try again.", 'resolai-ai-customer-support')],
            'busy'    => ['Too many messages in an hour', __("You've sent a lot of messages. Please try again in a little while.", 'resolai-ai-customer-support')],
        ],
    ]);
}

/**
 * The text to show for one widget string, with {agent} filled in.
 * The Pro plugin can replace any of them through the wpreplai_widget_text filter.
 */
function wpreplai_text($key) {
    $text = '';
    foreach (wpreplai_widget_text_groups() as $items) {
        if (isset($items[$key])) {
            $text = $items[$key][1];
            break;
        }
    }

    $text = apply_filters('wpreplai_widget_text', $text, $key);

    return str_replace('{agent}', get_option('wpreplai_agent_name', 'Support Agent'), $text);
}

// What the visitor and the agent said, oldest first, without tool calls: [['who' => name, 'text' => ...], ...]
function wpreplai_transcript(array $messages): array {
    $names = ['user' => 'Visitor', 'assistant' => get_option('wpreplai_agent_name', 'Support Agent')];
    $lines = [];

    foreach ($messages as $msg) {
        $text = is_string($msg['content'] ?? null) ? trim($msg['content']) : '';
        if ($text !== '' && isset($names[$msg['role'] ?? ''])) {
            $lines[] = ['who' => $names[$msg['role']], 'text' => $text];
        }
    }

    return $lines;
}

// All widget strings, resolved, for the widget script.
function wpreplai_widget_texts() {
    $texts = [];
    foreach (wpreplai_widget_text_groups() as $items) {
        foreach (array_keys($items) as $key) {
            $texts[$key] = wpreplai_text($key);
        }
    }
    return $texts;
}
