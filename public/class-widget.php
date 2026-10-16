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
    }

    function enqueue()
    {
        if (get_option('wpreplai_widget_enabled', '1') !== '1') return;

        $base = WPREPLAI_DIR_URL . 'public/';

        wp_enqueue_style('wpreplai-chat', $base . 'css/chat.css', [], WPREPLAI_VERSION);

        wp_enqueue_script('wpreplai-chat', $base . 'js/chat.js', [], WPREPLAI_VERSION, true);

        wp_localize_script('wpreplai-chat', 'wpreplaiChat', [
            'ajax_url'   => admin_url('admin-ajax.php'),
            'nonce'      => wp_create_nonce('wpreplai_chat'),
            'agent_name' => get_option('wpreplai_agent_name', 'Support Agent'),
            'texts'      => wpreplai_widget_texts(),
        ]);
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
            wp_send_json_error(['message' => 'Invalid session.']);
        }

        if (empty($user_text)) {
            wp_send_json_error(['message' => 'No message provided.']);
        }

        $page_url = sanitize_text_field(wp_unslash($_POST['page'] ?? ''));

        $db = WpReplai_DB::getInstance();
        $db->ensure_session($session_id, $page_url);

        // Email the visitor entered before chatting (the Pro plugin's email step)
        if (!empty($_POST['visitor_email'])) {
            $db->set_visitor_email($session_id, sanitize_email(wp_unslash($_POST['visitor_email'])), 'gate');
        }

        // Build full thread from DB and append new user message
        $thread   = $db->get_raw_messages($session_id);
        $thread[] = ['role' => 'user', 'content' => $user_text];

        // Save user message
        $db->save_message($session_id, 'user', $user_text);

        $response = wpReplai_Agent::getInstance()->call($thread);

        if (!$response['success']) {
            wp_send_json_error(['message' => $response['message']]);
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

        $html = $this->markdown_to_html($response['message']);
        wp_send_json_success([
            'text'       => $response['message'],
            'message'    => $html,
            'handed_off' => $handed_off,
        ]);
    }

    function handle_get_history()
    {
        check_ajax_referer('wpreplai_chat', 'nonce');

        $session_id = sanitize_text_field(wp_unslash($_POST['session_id'] ?? ''));

        if (!$session_id || !preg_match('/^[0-9a-f\-]{36}$/', $session_id)) {
            wp_send_json_error(['message' => 'Invalid session.']);
        }

        $rows = WpReplai_DB::getInstance()->get_messages($session_id);

        $rows = array_filter($rows, function ($item) {

            if ($item['role'] === 'assistant' && empty($item['content'])) {
                return false;
            }

            return true;
        });

        $rows = array_values($rows);

        $history = array_map(fn($row) => [
            'role'    => $row['role'],
            'content' => $row['role'] === 'assistant'
                ? $this->markdown_to_html($row['content'])
                : $row['content'],
        ], $rows);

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

    private function markdown_to_html($text)
    {
        $parsedown = new WpReplai_Parsedown();
        $parsedown->setSafeMode(true);

        return $parsedown->text(strval($text));
    }
}
