<?php

if (!defined('ABSPATH')) exit;

class WpReplai_Conversations {

    const PER_PAGE = 25;

    static $instance = null;

    static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new WpReplai_Conversations();
        }
        return self::$instance;
    }

    function __construct() {
        add_action('wp_ajax_wpreplai_delete_conversations', [$this, 'handle_delete']);
        add_action('wp_ajax_wpreplai_summarize_conversation', [$this, 'handle_summarize']);
        add_action('wp_ajax_wpreplai_set_conversation_status', [$this, 'handle_set_status']);
        add_action('admin_post_wpreplai_export_conversations', [$this, 'handle_export_csv']);
        add_action('admin_post_wpreplai_export_transcript', [$this, 'handle_export_transcript']);
    }

    function render_list() {
        include __DIR__ . '/screens/conversations.php';
    }

    function render_detail() {
        include __DIR__ . '/screens/conversation.php';
    }

    // List filters from the query string: status, search and date range in days (0 = all time).
    function get_filter(array $source): array {
        $status = sanitize_key($source['status'] ?? '');
        $days   = (int) ($source['days'] ?? 0);

        return [
            'status' => in_array($status, ['resolved', 'handed', 'open'], true) ? $status : '',
            'search' => sanitize_text_field(wp_unslash($source['s'] ?? '')),
            'days'   => in_array($days, [7, 30, 90], true) ? $days : 0,
        ];
    }

    /**
     * Turn the stored message rows into what the transcript shows: visitor and agent
     * messages, with the agent's tool calls grouped just before the reply they led to.
     */
    function get_transcript(string $session_id): array {
        $items = [];
        $tools = [];

        foreach (WpReplai_DB::getInstance()->get_raw_messages($session_id) as $msg) {
            $role    = $msg['role'] ?? '';
            $content = is_string($msg['content'] ?? null) ? trim($msg['content']) : '';

            if ($role === 'assistant' && !empty($msg['tool_calls'])) {
                foreach ($msg['tool_calls'] as $call) {
                    $tools[] = $this->describe_tool_call($call);
                }
            }

            if (($role !== 'user' && $role !== 'assistant') || $content === '') {
                continue;
            }

            if ($tools && $role === 'assistant') {
                $items[] = ['type' => 'tools', 'steps' => $tools];
                $tools   = [];
            }

            $items[] = ['type' => $role, 'content' => $content];
        }

        if ($tools) {
            $items[] = ['type' => 'tools', 'steps' => $tools];
        }

        return $items;
    }

    private function describe_tool_call(array $call): array {
        $name   = $call['function']['name'] ?? '';
        $params = json_decode($call['function']['arguments'] ?? '{}', true) ?: [];

        switch ($name) {
            case 'load_skill':
                return ['kind' => 'skill', 'label' => 'Loaded skill', 'value' => ucwords(str_replace('-', ' ', $params['skill'] ?? '')), 'short' => ucwords(str_replace('-', ' ', $params['skill'] ?? ''))];
            case 'search_website':
                return ['kind' => 'search', 'label' => 'Searched website', 'value' => $params['query'] ?? '', 'short' => 'Search'];
            case 'fetch_web_page':
                return ['kind' => 'fetch', 'label' => 'Fetched page', 'value' => $params['url'] ?? '', 'url' => $params['url'] ?? '', 'short' => 'Fetched page'];
            case 'read_pdf':
                return ['kind' => 'fetch', 'label' => 'Read PDF', 'value' => $params['url'] ?? '', 'url' => $params['url'] ?? '', 'short' => 'Read PDF'];
            case 'send_support_email':
                return ['kind' => 'email', 'label' => 'Emailed support', 'value' => $params['visitor_email'] ?? '', 'short' => 'Support email'];
            case 'send_web_design_quotation':
                return ['kind' => 'email', 'label' => 'Sent quotation', 'value' => $params['visitor_email'] ?? '', 'short' => 'Quotation'];
            default:
                $label = ucwords(str_replace('_', ' ', $name));
                return ['kind' => 'other', 'label' => $label, 'value' => '', 'short' => $label];
        }
    }

    function handle_delete() {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $sessions = array_filter(array_map('sanitize_text_field', (array) wp_unslash($_POST['sessions'] ?? [])));
        if (!$sessions) wp_send_json_error('No conversations selected.');

        foreach ($sessions as $session_id) {
            WpReplai_DB::getInstance()->delete_session($session_id);
        }

        wp_send_json_success();
    }

    function handle_set_status() {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $session_id = sanitize_text_field(wp_unslash($_POST['session'] ?? ''));
        $status     = sanitize_key(wp_unslash($_POST['status'] ?? ''));

        if (!WpReplai_DB::getInstance()->get_session($session_id) || !in_array($status, ['open', 'handed', 'resolved'], true)) {
            wp_send_json_error(['message' => 'Invalid status.']);
        }

        WpReplai_DB::getInstance()->set_status_override($session_id, $status);
        wp_send_json_success();
    }

    function handle_summarize() {
        check_ajax_referer('wpreplai_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $summary = wpReplai_Agent::getInstance()->summarize_session(sanitize_text_field(wp_unslash($_POST['session'] ?? '')));

        if ($summary === null) {
            wp_send_json_error(['message' => "Couldn't write a summary right now."]);
        }

        wp_send_json_success(['summary' => $summary]);
    }

    function handle_export_csv() {
        check_admin_referer('wpreplai_export_conversations');
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        $sessions = WpReplai_DB::getInstance()->get_sessions($this->get_filter($_GET), 100000);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="wpreplai-conversations-' . gmdate('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Title', 'Visitor email', 'Language', 'Messages', 'Status', 'Rating', 'Skills', 'Tokens in', 'Tokens out', 'Cost (USD)', 'Started on', 'Started', 'Last activity']);

        foreach ($sessions as $s) {
            fputcsv($out, [
                strtoupper(substr($s['session_id'], 0, 8)),
                WpReplai_DB::session_title($s),
                $s['visitor_email'],
                $s['language'],
                $s['message_count'],
                WpReplai_DB::session_status($s),
                $s['rating'],
                $s['skills_used'],
                $s['tokens_in'],
                $s['tokens_out'],
                $s['cost'],
                $s['page_url'],
                get_date_from_gmt($s['created_at']),
                get_date_from_gmt($s['updated_at']),
            ]);
        }

        fclose($out); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output stream, not a file
        exit;
    }

    function handle_export_transcript() {
        check_admin_referer('wpreplai_export_transcript');
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        $session_id = sanitize_text_field(wp_unslash($_GET['session'] ?? ''));
        $session    = WpReplai_DB::getInstance()->get_session($session_id);
        if (!$session) wp_die('Conversation not found.');

        $agent = get_option('wpreplai_agent_name', 'Agent');
        $text  = WpReplai_DB::session_title($session) . "\n"
               . '#' . strtoupper(substr($session_id, 0, 8)) . ' · ' . get_date_from_gmt($session['created_at']) . "\n\n";

        foreach (WpReplai_DB::getInstance()->get_messages($session_id) as $msg) {
            if (trim($msg['content']) === '') continue;
            $text .= ($msg['role'] === 'user' ? 'Visitor' : $agent) . ":\n" . trim($msg['content']) . "\n\n";
        }

        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="conversation-' . strtolower(substr($session_id, 0, 8)) . '.txt"');
        echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text file download, not HTML
        exit;
    }
}
