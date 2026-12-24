<?php

if (!defined('ABSPATH')) exit;

// The plugin keeps conversations and skills in its own tables, so it queries them directly.
// phpcs:disable WordPress.DB.DirectDatabaseQuery

class WpReplai_DB {

    const SESSION_TABLE  = 'wpreplai_sessions';
    const MESSAGE_TABLE  = 'wpreplai_messages';
    const SKILLS_TABLE   = 'wpreplai_skills';
    const DB_VERSION     = '2.7.0';
    const DB_VERSION_KEY = 'wpreplai_db_version';

    static $instance = null;

    static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new WpReplai_DB();
        }
        return self::$instance;
    }

    static function install() {
        global $wpdb;

        $charset  = $wpdb->get_charset_collate();
        $sessions = $wpdb->prefix . self::SESSION_TABLE;
        $messages = $wpdb->prefix . self::MESSAGE_TABLE;
        $skills   = $wpdb->prefix . self::SKILLS_TABLE;

        $sql = "
            CREATE TABLE {$sessions} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                session_id VARCHAR(36) NOT NULL,
                rating TINYINT DEFAULT NULL,
                title VARCHAR(255) DEFAULT NULL,
                language VARCHAR(40) DEFAULT NULL,
                language_code VARCHAR(10) DEFAULT NULL,
                page_url VARCHAR(255) DEFAULT NULL,
                model VARCHAR(100) DEFAULT NULL,
                tokens_in INT UNSIGNED NOT NULL DEFAULT 0,
                tokens_out INT UNSIGNED NOT NULL DEFAULT 0,
                cost DECIMAL(12,6) NOT NULL DEFAULT 0,
                tool_calls INT UNSIGNED NOT NULL DEFAULT 0,
                skills_used VARCHAR(255) NOT NULL DEFAULT '',
                handed_off TINYINT(1) NOT NULL DEFAULT 0,
                visitor_email VARCHAR(190) DEFAULT NULL,
                visitor_email_source VARCHAR(20) DEFAULT NULL,
                status_override VARCHAR(20) DEFAULT NULL,
                summary TEXT DEFAULT NULL,
                summary_count INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NULL DEFAULT NULL,
                updated_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY session_id (session_id)
            ) {$charset};

            CREATE TABLE {$messages} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                session_id VARCHAR(36) NOT NULL,
                role VARCHAR(20) NOT NULL,
                content LONGTEXT NOT NULL,
                raw LONGTEXT DEFAULT NULL,
                created_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                KEY session_id (session_id)
            ) {$charset};

            CREATE TABLE {$skills} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                description TEXT NOT NULL,
                body LONGTEXT NOT NULL,
                is_builtin TINYINT(1) NOT NULL DEFAULT 0,
                is_enabled TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NULL DEFAULT NULL,
                updated_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY name (name)
            ) {$charset};
        ";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Explicitly alter datetime columns to remove MySQL auto-defaults
        $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY created_at DATETIME NULL DEFAULT NULL', $sessions));
        $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY updated_at DATETIME NULL DEFAULT NULL', $sessions));
        $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY created_at DATETIME NULL DEFAULT NULL', $messages));
        // MySQL has no DROP COLUMN IF EXISTS, so check first
        if ($wpdb->get_var($wpdb->prepare('SHOW COLUMNS FROM %i LIKE %s', $messages, 'tool_calls'))) {
            $wpdb->query($wpdb->prepare('ALTER TABLE %i DROP COLUMN tool_calls', $messages));
        }
        $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY created_at DATETIME NULL DEFAULT NULL', $skills));
        $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY updated_at DATETIME NULL DEFAULT NULL', $skills));

        if (version_compare(get_option(self::DB_VERSION_KEY, '0'), '2.3.0', '<')) {
            self::getInstance()->backfill_session_activity();
        }

        if (version_compare(get_option(self::DB_VERSION_KEY, '0'), '2.6.0', '<')) {
            self::getInstance()->backfill_visitor_emails();
        }

        update_option(self::DB_VERSION_KEY, self::DB_VERSION);

        self::getInstance()->seed_builtin_skills();
    }

    // -------------------------------------------------------------------------
    // Sessions
    // -------------------------------------------------------------------------

    function ensure_session(string $session_id, string $page_url = ''): void {
        global $wpdb;

        $table = $wpdb->prefix . self::SESSION_TABLE;

        $exists = $wpdb->get_var($wpdb->prepare(
            'SELECT id FROM %i WHERE session_id = %s LIMIT 1',
            $table,
            $session_id
        ));

        if (!$exists) {
            $wpdb->insert($table, [
                'session_id' => $session_id,
                'page_url'   => substr($page_url, 0, 255),
                'created_at' => gmdate('Y-m-d H:i:s'),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } else {
            $wpdb->update($table, ['updated_at' => gmdate('Y-m-d H:i:s')], ['session_id' => $session_id]);
        }
    }

    function get_session(string $session_id): ?array {
        global $wpdb;

        return $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM %i WHERE session_id = %s',
            $wpdb->prefix . self::SESSION_TABLE,
            $session_id
        ), ARRAY_A) ?: null;
    }

    /**
     * Add one agent turn's usage and tool activity to the session totals.
     *
     * @param array $usage     ['tokens_in' => int, 'tokens_out' => int, 'cost' => float]
     * @param array $tool_log  Tool calls from wpReplai_OpenRouter::chat()
     */
    function record_turn(string $session_id, array $usage, string $model, array $tool_log = []): void {
        global $wpdb;

        $session = $this->get_session($session_id);
        if (!$session) return;

        $skills     = array_filter(explode(',', $session['skills_used']));
        $handed_off = (int) $session['handed_off'];

        foreach ($tool_log as $call) {
            if ($call['name'] === 'load_skill' && !empty($call['params']['skill'])) {
                $skills[] = sanitize_text_field($call['params']['skill']);
            }
            if (in_array($call['name'], ['send_support_email', 'send_web_design_quotation'], true) && !empty($call['result']['success'])) {
                $handed_off = 1;
            }
            if (!empty($call['params']['visitor_email'])) {
                $this->set_visitor_email($session_id, $call['params']['visitor_email'], 'handoff');
            }
        }

        $wpdb->update($wpdb->prefix . self::SESSION_TABLE, [
            'model'       => $model ?: $session['model'],
            'tokens_in'   => (int) $session['tokens_in'] + (int) ($usage['tokens_in'] ?? 0),
            'tokens_out'  => (int) $session['tokens_out'] + (int) ($usage['tokens_out'] ?? 0),
            'cost'        => (float) $session['cost'] + (float) ($usage['cost'] ?? 0),
            'tool_calls'  => (int) $session['tool_calls'] + count($tool_log),
            'skills_used' => substr(implode(',', array_unique($skills)), 0, 255),
            'handed_off'  => $handed_off,
        ], ['session_id' => $session_id]);
    }

    // Cost spent outside a chat turn, like dictation. Only for a conversation that already exists.
    function add_cost(string $session_id, float $cost): void {
        global $wpdb;

        $session = $this->get_session($session_id);
        if (!$session || $cost <= 0) return;

        $wpdb->update($wpdb->prefix . self::SESSION_TABLE, ['cost' => (float) $session['cost'] + $cost], ['session_id' => $session_id]);
    }

    // One-time upgrade step: fill skills used, tool call count and handed off for
    // conversations recorded before tracking existed, from their stored tool calls.
    function backfill_session_activity(): void {
        global $wpdb;

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT session_id, raw FROM %i WHERE role IN ('assistant', 'tool') AND raw LIKE %s ORDER BY id ASC",
            $wpdb->prefix . self::MESSAGE_TABLE,
            '%tool_call%'
        ), ARRAY_A);

        $results = []; // session_id => [tool_call_id => tool log entry]

        foreach ($rows as $row) {
            $msg = json_decode($row['raw'], true);

            foreach ($msg['tool_calls'] ?? [] as $call) {
                $results[$row['session_id']][$call['id']] = [
                    'name'   => $call['function']['name'] ?? '',
                    'params' => json_decode($call['function']['arguments'] ?? '{}', true),
                    'result' => [],
                ];
            }

            if (($msg['role'] ?? '') === 'tool' && isset($results[$row['session_id']][$msg['tool_call_id'] ?? ''])) {
                $results[$row['session_id']][$msg['tool_call_id']]['result'] = json_decode($msg['content'] ?? '', true) ?: [];
            }
        }

        foreach ($results as $session_id => $log) {
            $this->record_turn($session_id, [], '', array_values($log));
        }
    }

    // Saves the visitor's email unless the conversation already has one. $source: gate (asked before the chat) or handoff.
    function set_visitor_email(string $session_id, string $email, string $source): void {
        global $wpdb;

        $email = sanitize_email($email);
        if (!is_email($email)) return;

        $wpdb->query($wpdb->prepare(
            "UPDATE %i SET visitor_email = %s, visitor_email_source = %s
             WHERE session_id = %s AND (visitor_email IS NULL OR visitor_email = '')",
            $wpdb->prefix . self::SESSION_TABLE,
            substr($email, 0, 190),
            $source,
            $session_id
        ));
    }

    function mark_handed_off(string $session_id): void {
        global $wpdb;
        $wpdb->update($wpdb->prefix . self::SESSION_TABLE, ['handed_off' => 1], ['session_id' => $session_id]);
    }

    // One-time upgrade step: pick up visitor emails from earlier handoff tool calls.
    function backfill_visitor_emails(): void {
        global $wpdb;

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT session_id, raw FROM %i WHERE role = 'assistant' AND raw LIKE %s ORDER BY id ASC",
            $wpdb->prefix . self::MESSAGE_TABLE,
            '%visitor_email%'
        ), ARRAY_A);

        foreach ($rows as $row) {
            $msg = json_decode($row['raw'], true);
            foreach ($msg['tool_calls'] ?? [] as $call) {
                $args = json_decode($call['function']['arguments'] ?? '{}', true);
                if (!empty($args['visitor_email'])) {
                    $this->set_visitor_email($row['session_id'], $args['visitor_email'], 'handoff');
                }
            }
        }
    }

    function save_session_details(string $session_id, array $details): void {
        global $wpdb;

        $wpdb->update($wpdb->prefix . self::SESSION_TABLE, [
            'title'         => substr(sanitize_text_field($details['title'] ?? ''), 0, 255),
            'language'      => substr(sanitize_text_field($details['language'] ?? ''), 0, 40),
            'language_code' => substr(sanitize_key($details['language_code'] ?? ''), 0, 10),
        ], ['session_id' => $session_id]);
    }

    // A conversation is handed off once an email reached the team, open while it's
    // still active, and otherwise resolved by the agent.
    // Status shown in the admin: the one an admin picked, else worked out from the conversation.
    static function session_status(array $session): string {
        $labels = ['open' => 'Open', 'handed' => 'Handed off', 'resolved' => 'Resolved'];
        if (!empty($session['status_override']) && isset($labels[$session['status_override']])) {
            return $labels[$session['status_override']];
        }
        if (!empty($session['handed_off'])) return 'Handed off';
        if (strtotime($session['updated_at'] . ' UTC') > time() - 30 * MINUTE_IN_SECONDS) return 'Open';
        return 'Resolved';
    }

    // An admin's choice from the conversation page. Empty clears it.
    function set_status_override(string $session_id, string $status): void {
        global $wpdb;

        $wpdb->update(
            $wpdb->prefix . self::SESSION_TABLE,
            ['status_override' => in_array($status, ['open', 'handed', 'resolved'], true) ? $status : null],
            ['session_id' => $session_id]
        );
    }

    // The same rule as session_status(), as SQL: open, handed or resolved
    private function status_sql(): string {
        global $wpdb;

        return $wpdb->prepare(
            "(CASE WHEN s.status_override IN ('open', 'handed', 'resolved') THEN s.status_override
                   WHEN s.handed_off = 1 THEN 'handed'
                   WHEN s.updated_at > %s THEN 'open'
                   ELSE 'resolved' END)",
            gmdate('Y-m-d H:i:s', time() - 30 * MINUTE_IN_SECONDS)
        );
    }

    // Title for lists: the generated one, else the visitor's first message.
    static function session_title(array $session): string {
        $title = $session['title'] ?: ($session['first_message'] ?? '');
        return $title !== '' ? wp_trim_words($title, 10) : 'Untitled conversation';
    }

    function rate_session(string $session_id, int $rating): void {
        global $wpdb;

        $wpdb->update(
            $wpdb->prefix . self::SESSION_TABLE,
            ['rating' => $rating],
            ['session_id' => $session_id]
        );
    }

    function reset_session(string $old_session_id): string {
        return wp_generate_uuid4();
    }

    // -------------------------------------------------------------------------
    // Messages
    // -------------------------------------------------------------------------

    function save_message(string $session_id, string $role, string $content): void {
        global $wpdb;

        $wpdb->insert(
            $wpdb->prefix . self::MESSAGE_TABLE,
            [
                'session_id' => $session_id,
                'role'       => $role,
                'content'    => $content,
                'raw'        => wp_json_encode(['role' => $role, 'content' => $content]),
            ]
        );
    }

    function save_raw_message(string $session_id, array $message): void {
        global $wpdb;

        $role    = $message['role'] ?? 'tool';
        $content = is_string($message['content'] ?? null) ? $message['content'] : '';

        $wpdb->insert(
            $wpdb->prefix . self::MESSAGE_TABLE,
            [
                'session_id' => $session_id,
                'role'       => $role,
                'content'    => $content,
                'raw'        => wp_json_encode($message),
            ]
        );
    }

    // Cards shown under a reply, added by other plugins (products, orders...).
    // Saved without a raw copy, so they are never sent back to the AI.
    function save_cards(string $session_id, array $cards): void {
        global $wpdb;

        $wpdb->insert(
            $wpdb->prefix . self::MESSAGE_TABLE,
            [
                'session_id' => $session_id,
                'role'       => 'cards',
                'content'    => wp_json_encode($cards),
                'raw'        => null,
            ]
        );
    }

    function get_messages(string $session_id, bool $with_cards = false): array {
        global $wpdb;

        $table = $wpdb->prefix . self::MESSAGE_TABLE;
        $roles = $with_cards ? "'user','assistant','cards'" : "'user','assistant'";

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT role, content FROM %i
             WHERE session_id = %s AND role IN ({$roles}) AND content <> ''
             ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $roles is one of two fixed strings
            $table,
            $session_id
        ), ARRAY_A);

        if (!$rows) return [];

        return $rows;
    }

    function get_raw_messages(string $session_id): array {
        global $wpdb;

        $table = $wpdb->prefix . self::MESSAGE_TABLE;

        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT raw FROM %i WHERE session_id = %s ORDER BY id ASC',
            $table,
            $session_id
        ), ARRAY_A);

        if (!$rows) return [];

        return array_values(array_filter(array_map(function ($row) {
            return $row['raw'] ? json_decode($row['raw'], true) : null;
        }, $rows)));
    }

    function get_all_sessions(int $limit = 50, int $offset = 0): array {
        global $wpdb;

        $s = $wpdb->prefix . self::SESSION_TABLE;
        $m = $wpdb->prefix . self::MESSAGE_TABLE;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT s.*, COUNT(m.id) AS message_count
             FROM %i s
             LEFT JOIN %i m ON m.session_id = s.session_id AND m.role IN ('user','assistant')
             GROUP BY s.id
             ORDER BY s.updated_at DESC
             LIMIT %d OFFSET %d",
            $s,
            $m,
            $limit,
            $offset
        ), ARRAY_A) ?: [];
    }

    /**
     * Filtered, paginated conversation list.
     *
     * @param array $filter  status (resolved|handed|open), search, days (0 = all time)
     */
    function get_sessions(array $filter, int $limit = 25, int $offset = 0): array {
        global $wpdb;

        $s = $wpdb->prefix . self::SESSION_TABLE;
        $m = $wpdb->prefix . self::MESSAGE_TABLE;

        $select = $wpdb->prepare(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM %i WHERE session_id = s.session_id AND role IN ('user','assistant') AND content <> '') AS message_count,
                    (SELECT content FROM %i WHERE session_id = s.session_id AND role = 'user' ORDER BY id ASC LIMIT 1) AS first_message
             FROM %i s",
            $m,
            $m,
            $s
        );

        $sql = $select . ' WHERE ' . $this->session_where($filter) . ' ORDER BY s.updated_at DESC ' . $wpdb->prepare('LIMIT %d OFFSET %d', $limit, $offset);

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- built from prepared parts only
        return $wpdb->get_results($sql, ARRAY_A) ?: [];
    }

    // Counts per status for the filter tabs, honouring search and date range.
    function count_sessions_by_status(array $filter): array {
        global $wpdb;

        $status = $this->status_sql();
        unset($filter['status']);

        $sql = "SELECT COUNT(*) AS `all`,
                    COALESCE(SUM({$status} = 'handed'), 0) AS handed,
                    COALESCE(SUM({$status} = 'open'), 0) AS `open`,
                    COALESCE(SUM({$status} = 'resolved'), 0) AS resolved
             FROM " . $wpdb->prepare('%i', $wpdb->prefix . self::SESSION_TABLE) . ' s
             WHERE ' . $this->session_where($filter);

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- built from prepared parts only
        $row = $wpdb->get_row($sql, ARRAY_A);

        return array_map('intval', $row);
    }

    private function session_where(array $filter): string {
        global $wpdb;

        $where = ['1=1'];

        if (in_array($filter['status'] ?? '', ['open', 'handed', 'resolved'], true)) {
            $where[] = $this->status_sql() . $wpdb->prepare(' = %s', $filter['status']);
        }

        if (!empty($filter['days'])) {
            $where[] = $wpdb->prepare('s.created_at >= %s', $this->since((int) $filter['days']));
        }

        if (!empty($filter['search'])) {
            $like    = '%' . $wpdb->esc_like($filter['search']) . '%';
            $where[] = $wpdb->prepare(
                "(s.session_id LIKE %s OR s.title LIKE %s OR s.visitor_email LIKE %s OR EXISTS (
                    SELECT 1 FROM %i mm
                    WHERE mm.session_id = s.session_id AND mm.role IN ('user','assistant') AND mm.content LIKE %s
                ))",
                str_replace('#', '', $like),
                $like,
                $like,
                $wpdb->prefix . self::MESSAGE_TABLE,
                $like
            );
        }

        return implode(' AND ', $where);
    }

    // The conversations just before and after this one in the list (newest first).
    function get_adjacent_sessions(array $session): array {
        global $wpdb;

        $table = $wpdb->prefix . self::SESSION_TABLE;

        return [
            'newer' => $wpdb->get_var($wpdb->prepare(
                'SELECT session_id FROM %i WHERE updated_at > %s ORDER BY updated_at ASC LIMIT 1',
                $table,
                $session['updated_at']
            )),
            'older' => $wpdb->get_var($wpdb->prepare(
                'SELECT session_id FROM %i WHERE updated_at < %s ORDER BY updated_at DESC LIMIT 1',
                $table,
                $session['updated_at']
            )),
        ];
    }

    function save_summary(string $session_id, string $summary, int $message_count): void {
        global $wpdb;

        $wpdb->update($wpdb->prefix . self::SESSION_TABLE, [
            'summary'       => sanitize_textarea_field($summary),
            'summary_count' => $message_count,
        ], ['session_id' => $session_id]);
    }

    function count_sessions(): int {
        global $wpdb;

        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', $wpdb->prefix . self::SESSION_TABLE));
    }

    // Data retention: remove conversations with no activity for $days days. Returns how many were deleted.
    function delete_sessions_older_than(int $days): int {
        global $wpdb;

        $s      = $wpdb->prefix . self::SESSION_TABLE;
        $m      = $wpdb->prefix . self::MESSAGE_TABLE;
        $cutoff = $this->since($days);

        $wpdb->query($wpdb->prepare(
            'DELETE m FROM %i m INNER JOIN %i s ON s.session_id = m.session_id WHERE s.updated_at < %s',
            $m,
            $s,
            $cutoff
        ));

        return (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE updated_at < %s', $s, $cutoff));
    }

    function delete_session(string $session_id): void {
        global $wpdb;

        $wpdb->delete($wpdb->prefix . self::MESSAGE_TABLE, ['session_id' => $session_id]);
        $wpdb->delete($wpdb->prefix . self::SESSION_TABLE, ['session_id' => $session_id]);
    }

    // -------------------------------------------------------------------------
    // Stats (dashboard)
    // -------------------------------------------------------------------------

    private function since(int $days): string {
        return gmdate('Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS);
    }

    function get_stats(int $days): array {
        global $wpdb;

        $table = $wpdb->prefix . self::SESSION_TABLE;

        return $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(handed_off), 0) AS handed_off,
                    AVG(rating) AS avg_rating,
                    COALESCE(SUM(tokens_in), 0) AS tokens_in,
                    COALESCE(SUM(tokens_out), 0) AS tokens_out,
                    COALESCE(SUM(cost), 0) AS cost
             FROM %i WHERE created_at >= %s",
            $table,
            $this->since($days)
        ), ARRAY_A);
    }

    // Conversations started per day in the site's timezone, oldest first, zero filled.
    function get_daily_counts(int $days): array {
        global $wpdb;

        $table  = $wpdb->prefix . self::SESSION_TABLE;
        $offset = (int) (get_option('gmt_offset', 0) * HOUR_IN_SECONDS);

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(DATE_ADD(created_at, INTERVAL %d SECOND)) AS day, COUNT(*) AS total
             FROM %i WHERE created_at >= %s GROUP BY day",
            $offset,
            $table,
            $this->since($days)
        ), ARRAY_A);

        $by_day = wp_list_pluck($rows, 'total', 'day');
        $counts = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day          = wp_date('Y-m-d', time() - $i * DAY_IN_SECONDS);
            $counts[$day] = (int) ($by_day[$day] ?? 0);
        }

        return $counts;
    }

    function get_top_skills(int $days, int $limit = 5): array {
        return array_slice($this->get_skill_usage($days), 0, $limit, true);
    }

    // Number of conversations each skill was used in, most used first. $days = 0 for all time.
    function get_skill_usage(int $days = 0): array {
        global $wpdb;

        $rows = $wpdb->get_col($wpdb->prepare(
            "SELECT skills_used FROM %i WHERE skills_used <> '' AND created_at >= %s",
            $wpdb->prefix . self::SESSION_TABLE,
            $days ? $this->since($days) : '1970-01-01 00:00:00'
        ));

        $counts = [];
        foreach ($rows as $skills) {
            foreach (explode(',', $skills) as $skill) {
                $counts[$skill] = ($counts[$skill] ?? 0) + 1;
            }
        }

        arsort($counts);
        return $counts;
    }

    function get_recent_sessions(int $limit = 5): array {
        global $wpdb;

        $s = $wpdb->prefix . self::SESSION_TABLE;
        $m = $wpdb->prefix . self::MESSAGE_TABLE;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM %i WHERE session_id = s.session_id AND role IN ('user','assistant')) AS message_count,
                    (SELECT content FROM %i WHERE session_id = s.session_id AND role = 'user' ORDER BY id ASC LIMIT 1) AS first_message
             FROM %i s
             ORDER BY s.updated_at DESC
             LIMIT %d",
            $m,
            $m,
            $s,
            $limit
        ), ARRAY_A) ?: [];
    }

    // Bytes used by the plugin's tables and options.
    function get_storage(): array {
        global $wpdb;

        $sizes = wp_list_pluck($wpdb->get_results($wpdb->prepare(
            "SELECT TABLE_NAME AS name, DATA_LENGTH + INDEX_LENGTH AS size
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = %s AND TABLE_NAME IN (%s, %s, %s)",
            DB_NAME,
            $wpdb->prefix . self::SESSION_TABLE,
            $wpdb->prefix . self::MESSAGE_TABLE,
            $wpdb->prefix . self::SKILLS_TABLE
        ), ARRAY_A), 'size', 'name');

        $options = (int) $wpdb->get_var(
            "SELECT COALESCE(SUM(LENGTH(option_value)), 0) FROM {$wpdb->options} WHERE option_name LIKE 'wpreplai\\_%'"
        );

        return [
            'conversations' => (int) ($sizes[$wpdb->prefix . self::SESSION_TABLE] ?? 0) + (int) ($sizes[$wpdb->prefix . self::MESSAGE_TABLE] ?? 0),
            'skills'        => (int) ($sizes[$wpdb->prefix . self::SKILLS_TABLE] ?? 0),
            'settings'      => $options,
        ];
    }

    // -------------------------------------------------------------------------
    // Skills
    // -------------------------------------------------------------------------

    function get_skills(): array {
        global $wpdb;

        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM %i ORDER BY is_builtin DESC, name ASC',
            $wpdb->prefix . self::SKILLS_TABLE
        ), ARRAY_A);

        return $rows ?: [];
    }

    function get_skill(string $name): ?array {
        global $wpdb;

        $row = $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM %i WHERE name = %s',
            $wpdb->prefix . self::SKILLS_TABLE,
            $name
        ), ARRAY_A);

        return $row ?: null;
    }

    function get_enabled_skills(): array {
        global $wpdb;

        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM %i WHERE is_enabled = 1 ORDER BY is_builtin DESC, name ASC',
            $wpdb->prefix . self::SKILLS_TABLE
        ), ARRAY_A);

        return $rows ?: [];
    }

    function save_skill(array $data): bool {
        global $wpdb;

        $table  = $wpdb->prefix . self::SKILLS_TABLE;
        $exists = $this->get_skill($data['name']);

        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        if (!$exists && empty($data['created_at'])) {
            $data['created_at'] = $data['updated_at'];
        }

        if ($exists) {
            $result = $wpdb->update($table, $data, ['name' => $data['name']]);
        } else {
            $result = $wpdb->insert($table, $data);
        }

        return $result !== false;
    }

    function delete_skill(string $name): void {
        global $wpdb;

        $wpdb->delete($wpdb->prefix . self::SKILLS_TABLE, ['name' => $name]);
    }

    function toggle_skill(string $name, bool $enabled): void {
        global $wpdb;

        $wpdb->update(
            $wpdb->prefix . self::SKILLS_TABLE,
            ['is_enabled' => $enabled ? 1 : 0],
            ['name' => $name]
        );
    }

    // Built-in skills: the files in skills/ plus any another plugin adds (Pro: WooCommerce).
    // Their content is always synced and can't be edited. The admin's on/off choice is kept.
    // A built-in that is no longer provided (say its plugin was switched off) is removed.
    function seed_builtin_skills(): void {
        global $wpdb;

        $skills     = [];
        $skills_dir = WPREPLAI_DIR_PATH . '/skills/';

        foreach (is_dir($skills_dir) ? glob($skills_dir . '*.md') : [] as $file) {
            $content = file_get_contents($file);
            if (!$content) continue;

            preg_match('/---\s*(.*?)\s*---/s', $content, $match);
            $frontmatter = $match[1] ?? '';

            preg_match('/name:\s*(.+)/', $frontmatter, $nm);
            preg_match('/description:\s*(.+)/', $frontmatter, $dm);

            $skills[] = [
                'name'        => trim($nm[1] ?? ''),
                'description' => trim($dm[1] ?? ''),
                'body'        => trim(preg_replace('/---.*?---/s', '', $content)),
            ];
        }

        // Each one: ['name' => slug, 'description' => ..., 'body' => ...]
        $skills = array_merge($skills, (array) apply_filters('wpreplai_builtin_skills', []));
        $names  = [];

        foreach ($skills as $skill) {
            $name = sanitize_title($skill['name'] ?? '');
            if (!$name) continue;
            $names[] = $name;

            if (!$this->get_skill($name)) {
                $this->save_skill([
                    'name'        => $name,
                    'description' => $skill['description'],
                    'body'        => $skill['body'],
                    'is_builtin'  => 1,
                    'is_enabled'  => 1,
                ]);
            } else {
                $wpdb->update(
                    $wpdb->prefix . self::SKILLS_TABLE,
                    [
                        'description' => $skill['description'],
                        'body'        => $skill['body'],
                        'is_builtin'  => 1,
                    ],
                    ['name' => $name]
                );
            }
        }

        foreach ($this->get_skills() as $row) {
            if ($row['is_builtin'] && !in_array($row['name'], $names, true)) {
                $this->delete_skill($row['name']);
            }
        }
    }
}
