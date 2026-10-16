<?php

if (!defined('ABSPATH')) exit;

// True when the Pro plugin is installed with a valid license. Pro answers through this filter.
function wpreplai_is_premium() {
    return (bool) apply_filters('wpreplai_is_premium', false);
}

// True when visitors are asked for their email before chatting (a Pro feature)
function wpreplai_visitor_email_enabled() {
    return (bool) apply_filters('wpreplai_visitor_email_enabled', false);
}

// Name and logo shown in the admin and the optional credit link. The Pro plugin swaps in its own branding.
function wpreplai_brand() {
    return apply_filters('wpreplai_brand', [
        'name' => 'Resolai',
        'menu' => 'R.AI', // short for Resolai, used in the admin menu only
        'logo' => WPREPLAI_DIR_URL . 'admin/img/logo-icon.png',
    ]);
}

// "Powered by" credit under the chat. Off unless the site admin turns it on in Settings.
function wpreplai_show_credit() {
    return get_option('wpreplai_show_watermark', '0') === '1';
}

// Price shown in upgrade prompts
define('WPREPLAI_PRO_PRICE', '$39');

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
        ],
        'Welcome screen' => [
            'heading' => ['Heading', __("Hi, I'm {agent}", 'resolai-ai-customer-support')],
            'common'  => ['Common questions label', __('Common questions', 'resolai-ai-customer-support')],
        ],
        'Message box' => [
            'typing' => ['Typing indicator (screen readers)', __('{agent} is typing', 'resolai-ai-customer-support')],
            'message'=> ['Message box (screen readers)', __('Message', 'resolai-ai-customer-support')],
            'send'   => ['Send button (screen readers)', __('Send message', 'resolai-ai-customer-support')],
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
            'privacy' => ['Privacy policy link', __('Privacy policy', 'resolai-ai-customer-support')],
        ],
        'Errors' => [
            'error'   => ['Something failed', __('Something went wrong. Please try again.', 'resolai-ai-customer-support')],
            'offline' => ['Server not reachable', __("Couldn't reach the server. Please try again.", 'resolai-ai-customer-support')],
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
