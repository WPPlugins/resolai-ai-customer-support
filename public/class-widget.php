<?php

if (!defined('ABSPATH')) exit;

require_once WPREPLAI_DIR_PATH . '/classes/class-parsedown.php';

class WpReplai_Widget
{

    static $instance = null;

    static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new WpReplai_Widget();
        }
        return self::$instance;
    }

    function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
        add_action('wp_footer', [$this, 'render']);
        add_action('wp_ajax_wpreplai_chat', [$this, 'handle_chat']);
        add_action('wp_ajax_nopriv_wpreplai_chat', [$this, 'handle_chat']);
        add_action('wp_ajax_wpreplai_get_history', [$this, 'handle_get_history']);
        add_action('wp_ajax_nopriv_wpreplai_get_history', [$this, 'handle_get_history']);
        add_action('wp_ajax_wpreplai_rate', [$this, 'handle_rate']);
        add_action('wp_ajax_nopriv_wpreplai_rate', [$this, 'handle_rate']);
        add_action('wp_ajax_wpreplai_new_chat', [$this, 'handle_new_chat']);
        add_action('wp_ajax_nopriv_wpreplai_new_chat', [$this, 'handle_new_chat']);
        add_action('wp_ajax_wpreplai_transcribe', [$this, 'handle_transcribe']);
        add_action('wp_ajax_nopriv_wpreplai_transcribe', [$this, 'handle_transcribe']);
    }

    function enqueue()
    {
        if (get_option('wpreplai_widget_enabled', '1') !== '1') return;

        $base = WPREPLAI_DIR_URL . 'public/';

        wp_enqueue_style('wpreplai-chat', $base . 'css/chat.css?v=' . WPREPLAI_VERSION, [], null);

        wp_enqueue_script('wpreplai-chat', $base . 'js/chat.js?v=' . WPREPLAI_VERSION, [], null, true);

        wp_localize_script('wpreplai-chat', 'wpreplaiChat', [
            'ajax_url'   => admin_url('admin-ajax.php'),
            'nonce'      => wp_create_nonce('wpreplai_chat'),
            'agent_name' => get_option('wpreplai_agent_name', 'Support Agent'),
            'texts'      => wpreplai_widget_texts(),
        ]);

        if (get_option('wpreplai_dictation_enabled', '0') === '1') {
            wp_enqueue_script('wpreplai-dictation', $base . 'js/dictation.js?v=' . WPREPLAI_VERSION, ['wpreplai-chat'], null, true);
            wp_localize_script('wpreplai-dictation', 'wpreplaiDictation', [
                'limit' => (int) get_option('wpreplai_dictation_limit', 120),
            ]);
        }
    }

    function render()
    {
        if (get_option('wpreplai_widget_enabled', '1') !== '1') return;

        include __DIR__ . '/widget.php';
    }

    function handle_chat()
    {
        check_ajax_referer('wpreplai_chat', 'nonce');

        if (function_exists('set_time_limit')) {
            // An answer can take several AI and tool calls in a row, which can pass the default 30 second limit
            @set_time_limit(90); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged, WordPress.PHP.NoSilencedErrors.Discouraged
        }

        $session_id = sanitize_text_field(wp_unslash($_POST['session_id'] ?? ''));
        $user_text  = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));

        if (!$session_id || !preg_match('/^[0-9a-f\-]{36}$/', $session_id)) {
            wp_send_json_error(['message' => wpreplai_text('error')]);
        }

        if (empty($user_text)) {
            wp_send_json_error(['message' => wpreplai_text('error')]);
        }

        $user_text = mb_substr($user_text, 0, 4000);

        // Every reply costs credits, so each visitor address gets a limited number per hour
        $ip    = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        $key   = 'wpreplai_chat_' . md5($ip);
        $count = (int) get_transient($key);
        if ($count >= 60) {
            wp_send_json_error(['message' => wpreplai_text('busy')]);
        }
        set_transient($key, $count + 1, HOUR_IN_SECONDS);

        $page_url = sanitize_text_field(wp_unslash($_POST['page'] ?? ''));

        $db = WpReplai_DB::getInstance();
        $db->ensure_session($session_id, $page_url);

        // Email the visitor entered before chatting (the Pro plugin's email step)
        if (!empty($_POST['visitor_email'])) {
            $db->set_visitor_email($session_id, sanitize_email(wp_unslash($_POST['visitor_email'])), 'gate');
        }

        // A chat started from another plugin's suggestion (Pro: proactive nudges). The plugin returns the
        // suggestion it showed and what led to it, looked up by ID on the server so a visitor can't forge it.
        $opener_id = sanitize_key(wp_unslash($_POST['opener'] ?? ''));
        if ($opener_id && !$db->get_raw_messages($session_id)) {
            $opener = apply_filters('wpreplai_chat_opener', null, $opener_id, $session_id);
            if (is_array($opener) && !empty($opener['message'])) {
                if (!empty($opener['context'])) {
                    $db->save_raw_message($session_id, ['role' => 'system', 'content' => (string) $opener['context']]);
                }
                $db->save_raw_message($session_id, ['role' => 'assistant', 'content' => (string) $opener['message']]);
            }
        }

        // Build full thread from DB and append new user message
        $thread   = $db->get_raw_messages($session_id);
        $thread[] = ['role' => 'user', 'content' => $user_text];

        // Save user message
        $db->save_message($session_id, 'user', $user_text);

        $response = wpReplai_Agent::getInstance()->call($thread);

        if (!$response['success']) {
            // The details (an OpenRouter error, for example) are for the site owner, not visitors
            wp_send_json_error(['message' => current_user_can('manage_options') ? $response['message'] : wpreplai_text('error')]);
        }

        // Persist every new message added during the agent turn (tool calls, tool results, final reply)
        $new_messages = array_slice($response['thread'], count($thread));
        foreach ($new_messages as $msg) {
            $db->save_raw_message($session_id, $msg);
        }

        $db->record_turn($session_id, $response['usage'], $response['model'], $response['tool_calls']);

        // First reply: generate a title and detect the language in the background
        $session = $db->get_session($session_id);
        if ($session && !$session['title'] && !wp_next_scheduled('wpreplai_describe_session', [$session_id])) {
            wp_schedule_single_event(time(), 'wpreplai_describe_session', [$session_id]);
            spawn_cron();
        }

        // Did this reply hand the visitor over to the team?
        $handed_off = false;
        foreach ($response['tool_calls'] as $call) {
            if (in_array($call['name'], ['send_support_email', 'send_web_design_quotation'], true) && !empty($call['result']['success'])) {
                $handed_off = true;
            }
        }

        // Cards other plugins build from this reply's tool results, shown under the reply (Pro: products, orders...)
        $cards = array_values(array_filter((array) apply_filters('wpreplai_reply_cards', [], $response['tool_calls'], $session_id)));

        // The pages and PDFs the agent read for this reply, shown first as "Read N pages"
        $pages = $this->pages_read($response['tool_calls']);
        if ($pages) {
            array_unshift($cards, ['type' => 'pages', 'pages' => $pages]);
        }
        if ($cards) {
            $db->save_cards($session_id, $cards);
        }

        $html = $this->markdown_to_html($response['message']);
        wp_send_json_success([
            'text'       => $response['message'],
            'message'    => $html,
            'handed_off' => $handed_off,
            'cards'      => $cards,
        ]);
    }

    function handle_get_history()
    {
        check_ajax_referer('wpreplai_chat', 'nonce');

        $session_id = sanitize_text_field(wp_unslash($_POST['session_id'] ?? ''));

        if (!$session_id || !preg_match('/^[0-9a-f\-]{36}$/', $session_id)) {
            wp_send_json_error(['message' => 'Invalid session.']);
        }

        $rows = WpReplai_DB::getInstance()->get_messages($session_id, true);

        $rows = array_filter($rows, function ($item) {

            if ($item['role'] === 'assistant' && empty($item['content'])) {
                return false;
            }

            return true;
        });

        $rows = array_values($rows);

        $history = array_map(function ($row) {
            if ($row['role'] === 'cards') {
                return ['role' => 'cards', 'cards' => (array) json_decode($row['content'], true)];
            }

            return [
                'role'    => $row['role'],
                'content' => $row['role'] === 'assistant'
                    ? $this->markdown_to_html($row['content'])
                    : $row['content'],
            ];
        }, $rows);

        wp_send_json_success(['history' => $history]);
    }

    function handle_rate()
    {
        check_ajax_referer('wpreplai_chat', 'nonce');

        $session_id = sanitize_text_field(wp_unslash($_POST['session_id'] ?? ''));
        $rating     = intval($_POST['rating'] ?? 0);

        if (!$session_id || !preg_match('/^[0-9a-f\-]{36}$/', $session_id)) {
            wp_send_json_error(['message' => 'Invalid session.']);
        }

        if ($rating < 1 || $rating > 5) {
            wp_send_json_error(['message' => 'Invalid rating.']);
        }

        WpReplai_DB::getInstance()->rate_session($session_id, $rating);
        wp_send_json_success();
    }

    function handle_new_chat()
    {
        check_ajax_referer('wpreplai_chat', 'nonce');

        $session_id = sanitize_text_field(wp_unslash($_POST['session_id'] ?? ''));

        if (!$session_id || !preg_match('/^[0-9a-f\-]{36}$/', $session_id)) {
            wp_send_json_error(['message' => 'Invalid session.']);
        }

        $new_session_id = WpReplai_DB::getInstance()->reset_session($session_id);
        wp_send_json_success(['session_id' => $new_session_id]);
    }

    // Dictation: one short piece of the visitor's recording, turned into text by the dictation model
    function handle_transcribe()
    {
        check_ajax_referer('wpreplai_chat', 'nonce');

        if (get_option('wpreplai_dictation_enabled', '0') !== '1') {
            wp_send_json_error(['message' => 'Dictation is off.']);
        }

        $file = $_FILES['audio'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below, the bytes are only passed on to OpenRouter
        if (!$file || !empty($file['error']) || !is_uploaded_file($file['tmp_name']) || $file['size'] < 500 || $file['size'] > 2 * MB_IN_BYTES) {
            wp_send_json_error(['message' => 'No audio received.']);
        }

        // Every piece costs credits, so each visitor address gets a limited number per hour
        $ip    = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        $key   = 'wpreplai_stt_' . md5($ip);
        $count = (int) get_transient($key);
        if ($count >= 150) {
            wp_send_json_error(['message' => 'Too many recordings. Please type your message.']);
        }
        set_transient($key, $count + 1, HOUR_IN_SECONDS);

        $type   = sanitize_text_field($file['type'] ?? '');
        $format = 'webm';
        foreach (['ogg' => 'ogg', 'mp4' => 'm4a', 'm4a' => 'm4a', 'aac' => 'aac', 'wav' => 'wav', 'mpeg' => 'mp3'] as $needle => $name) {
            if (strpos($type, $needle) !== false) $format = $name;
        }

        $base     = rtrim((string) apply_filters('wpreplai_openrouter_api_base', 'https://openrouter.ai/api/v1'), '/');
        $response = wp_remote_post($base . '/audio/transcriptions', [
            'timeout' => 45,
            'headers' => ['Authorization' => 'Bearer ' . get_option('wpreplai_api_key', ''), 'Content-Type' => 'application/json'],
            'body'    => wp_json_encode([
                'model'       => get_option('wpreplai_stt_model', 'openai/whisper-large-v3'),
                'input_audio' => ['data' => base64_encode(file_get_contents($file['tmp_name'])), 'format' => $format], // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
            ]),
        ]);

        $data = is_wp_error($response) ? [] : json_decode(wp_remote_retrieve_body($response), true);
        if (!isset($data['text'])) {
            wp_send_json_error(['message' => 'Transcription failed.']);
        }

        $session_id = sanitize_text_field(wp_unslash($_POST['session_id'] ?? ''));
        if (preg_match('/^[0-9a-f\-]{36}$/', $session_id)) {
            WpReplai_DB::getInstance()->add_cost($session_id, (float) ($data['usage']['cost'] ?? 0));
        }

        wp_send_json_success(['text' => sanitize_textarea_field((string) $data['text'])]);
    }

    // Each page or PDF read successfully, once, with a title and a short address to show
    private function pages_read(array $tool_calls): array
    {
        $pages = [];

        foreach ($tool_calls as $call) {
            if (!in_array($call['name'], ['fetch_web_page', 'read_pdf'], true)) continue;

            $result = $call['result']['result'] ?? [];
            $url    = esc_url_raw((string) ($call['params']['url'] ?? ''));
            if (empty($call['result']['success']) || empty($result['success']) || !$url || isset($pages[$url])) continue;

            $parts = wp_parse_url($url);
            $short = preg_replace('/^www\./', '', $parts['host'] ?? '') . rtrim($parts['path'] ?? '', '/');
            $title = (string) ($result['title'] ?? '');

            if ($title === '') {
                // A page on this site: its WordPress title. A PDF: its file name.
                $post_id = url_to_postid($url);
                $title   = $post_id ? get_the_title($post_id) : (rawurldecode(basename($parts['path'] ?? '')) ?: $short);
            }

            $pages[$url] = [
                'title' => wp_strip_all_tags(html_entity_decode($title, ENT_QUOTES, 'UTF-8')),
                'url'   => $url,
                'short' => $short,
            ];
        }

        return array_slice(array_values($pages), 0, 10);
    }

    private function markdown_to_html($text)
    {
        $parsedown = new WpReplai_Parsedown();
        $parsedown->setSafeMode(true);

        return $parsedown->text(strval($text));
    }
}
