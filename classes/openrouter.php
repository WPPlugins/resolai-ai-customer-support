<?php

/**
 * OpenRouter API Class
 * Handles all communication with OpenRouter API including
 * tool calling, streaming, and conversation management.
 */

if (!defined('ABSPATH')) exit;

class wpReplai_OpenRouter {

    private string $api_key;
    private string $api_url = 'https://openrouter.ai/api/v1/chat/completions';
    private string $model;
    private int    $max_tokens;
    private int    $timeout;
    private array  $plugins = [];
    private array  $registered_callables = [];

    /**
     * Constructor
     */
    private static array $model_max_tokens = [
        'openai/gpt-5.6-luna'                => 16000,
        'openai/gpt-5.6-sol'                 => 16000,
        'openai/gpt-5.1'                     => 16384,
        'openai/gpt-4.1'                     => 16384,
        'openai/gpt-4o'                      => 16384,
        'openai/gpt-4o-mini'                 => 16384,
        'anthropic/claude-sonnet-4.6'        => 128000,
        'anthropic/claude-haiku-4.5'         => 64000,
        'google/gemini-2.5-pro'              => 65536,
        'google/gemini-3.6-flash'            => 65536,
        'deepseek/deepseek-v4.1-flash'       => 384000,
        'deepseek/deepseek-v4-flash-0731'    => 16000,
        'deepseek/deepseek-v4-pro'           => 16000,
        'meta-llama/llama-3.3-70b-instruct'  => 16384,
    ];

    public function __construct(array $config = []) {
        $this->api_key = $config['api_key'] ?? get_option('berq_openrouter_api_key', '');
        $this->model   = $config['model']   ?? get_option('berq_openrouter_model', 'deepseek/deepseek-v4.1-flash');
        $this->timeout = $config['timeout'] ?? 30;

        $this->max_tokens = $config['max_tokens']
            ?? self::$model_max_tokens[$this->model]
            ?? 8192;

        $this->plugins = $config['plugins'] ?? [];

        // Another plugin can send requests to a regional OpenRouter address (Pro: EU data region)
        $this->api_url = rtrim((string) apply_filters('wpreplai_openrouter_api_base', 'https://openrouter.ai/api/v1'), '/') . '/chat/completions';
    }


    // -------------------------------------------------------------------------
    // PUBLIC API
    // -------------------------------------------------------------------------

    /**
     * Send a conversation to OpenRouter and return the final reply.
     * Handles tool calling loop automatically.
     *
     * @param  array  $messages   Full conversation history
     * @param  array  $tools      Tool definitions (generated from skills)
     * @param  string $system     System prompt
     * @return array{success: bool, message: string, tool_calls: array}
     */
    public function chat(array $messages, array $tools = [], string $system = ''): array {
        if (empty($this->api_key)) {
            return $this->error('OpenRouter API key is not configured.');
        }

        // Prepend system message if provided
        if (!empty($system)) {
            array_unshift($messages, [
                'role'    => 'system',
                'content' => $this->is_anthropic_model()
                    ? [[
                        'type'          => 'text',
                        'text'          => $system,
                        'cache_control' => ['type' => 'ephemeral'],
                    ]]
                    : $system,
            ]);
        }

        $tool_calls_log = [];
        $usage          = ['tokens_in' => 0, 'tokens_out' => 0, 'cost' => 0.0];

        // Tool calling loop — runs until LLM returns a plain text reply
        for ($i = 0; $i < 10; $i++) {

            // when session continues load tools from skills
            foreach ($messages as $msg) {

                if (empty($msg['tool_calls'])) {
                    continue;
                }

                $tool_calls = $msg['tool_calls'];

                $called_skills = array_filter($tool_calls, function ($item) {
                    return $item['type'] == 'function' && $item['function']['name'] == 'load_skill';
                });

                foreach ($called_skills as $skill) {
                    $skill_arg = $skill['function']['arguments'];
                    $skill_arg_arr= json_decode($skill_arg, true);
                    $skill_name = $skill_arg_arr['skill'];

                    wpReplai_Skills::getInstance()->load_skill($skill_name);
                }

            }

            $tools = apply_filters('wpreplai_agent_tools', $tools);

            $body = $this->build_request_body($messages, $tools);
            $response = $this->send_request($body, $this->timeout);

            // file_put_contents(WPREPLAI_DIR_PATH.'/fullchat.json', json_encode($messages));

            // file_put_contents(WPREPLAI_DIR_PATH.'/tools.json', json_encode($tools));

            if (!$response['success']) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('WP Replai OpenRouter error: ' . $response['message']); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug mode only
                }
                return $response;
            }
            
            $data    = $response['data'];
            $choice  = $data['choices'][0] ?? null;

            $usage['tokens_in']  += (int) ($data['usage']['prompt_tokens'] ?? 0);
            $usage['tokens_out'] += (int) ($data['usage']['completion_tokens'] ?? 0);
            $usage['cost']       += (float) ($data['usage']['cost'] ?? 0);
                
            // echo "<pre>";
            // print_r($body['messages']);
            // echo "</pre>";
            // echo "<br>";
            // echo "<pre>";
            // print_r($choice['message']);
            // echo "</pre>";
            // echo "<br>";
            // echo "<br>";
            if (!$choice) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('WP Replai OpenRouter: no choice in response — raw data: ' . wp_json_encode($data)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug mode only
                }
                return $this->error('No response from OpenRouter.');
            }

            $finish_reason = $choice['finish_reason'] ?? '';
            $msg           = $choice['message'] ?? [];

            // ── Plain text reply — we're done ──────────────────────────────
            if ($finish_reason === 'stop' || empty($msg['tool_calls'])) {

                $messages[] = $msg;

                return [
                    'success'    => true,
                    'message'    => $msg['content'] ?? '',
                    'tool_calls' => $tool_calls_log,
                    'usage'      => $usage,
                    'model'      => $this->model,
                    'thread'     => array_slice($messages, 1), // exclude prepended system message
                ];
            }

            // ── Tool call requested by LLM ─────────────────────────────────
            if ($finish_reason === 'tool_calls' || !empty($msg['tool_calls'])) {

                // Add assistant message with tool_calls to history
                $messages[] = $msg;

                foreach ($msg['tool_calls'] as $tool_call) {

                    $result = $this->execute_tool_call($tool_call);
                    $tool_calls_log[] = [
                        'name'   => $tool_call['function']['name'],
                        'params' => json_decode($tool_call['function']['arguments'], true),
                        'result' => $result,
                    ];

                    // Return tool result to LLM
                    $messages[] = [
                        'role'         => 'tool',
                        'tool_call_id' => $tool_call['id'],
                        'content'      => json_encode($result),
                    ];
                }

                // Continue loop — LLM will now compose a reply using the results
                continue;
            }

            // Unexpected finish reason
            break;
        }

        return $this->error('Tool calling loop exceeded maximum iterations.');
    }


    /**
     * Whether the configured model is an Anthropic/Claude model (prompt caching
     * via cache_control is only meaningful for this provider on OpenRouter).
     */
    private function is_anthropic_model(): bool {
        return strpos($this->model, 'anthropic/') === 0;
    }


    /**
     * Register a PHP callable that skills can invoke via ACTION tags.
     *
     * @param string   $name      Matches the callable name in the skill ACTION tag
     * @param callable $handler   Function that receives $params array and returns array
     * @param array    $meta      Optional: requires, data_access, auth
     */
    public function register_callable(string $name, callable $handler, array $meta = []): void {
        $this->registered_callables[$name] = [
            'handler'     => $handler,
            'requires'    => $meta['requires']    ?? [],
            'data_access' => $meta['data_access'] ?? [],
            'auth'        => $meta['auth']        ?? null,
        ];
    }


    /**
     * Convert skill definitions into OpenRouter tool definitions.
     * Only skills with an ACTION tag are included.
     *
     * @param  array $skills  Array of parsed skill objects/arrays
     * @return array          Tool definitions ready for the API
     */
    public function skills_to_tools(array $skills): array {
        $tools = [];

        foreach ($skills as $skill) {
            if (empty($skill['action_callable'])) continue;

            $tools[] = [
                'type'     => 'function',
                'function' => [
                    'name'        => $skill['action_callable'],
                    'description' => $skill['description'],
                    'parameters'  => $this->build_parameters_schema($skill['collect'] ?? []),
                ],
            ];
        }

        return $tools;
    }


    /**
     * Test the API key and model are working.
     *
     * @return array{success: bool, message: string}
     */
    public function test_connection(): array {
        $response = $this->chat(
            [['role' => 'user', 'content' => 'Reply with the word CONNECTED only.']],
            [],
            ''
        );

        if (!$response['success']) {
            return $response;
        }

        return [
            'success' => true,
            'message' => 'Connection successful. Model: ' . $this->model,
        ];
    }


    // -------------------------------------------------------------------------
    // PRIVATE HELPERS
    // -------------------------------------------------------------------------

    /**
     * Build the request body for the OpenRouter API.
     */
    private function build_request_body(array $messages, array $tools): array {
        $body = [
            'model'      => $this->model,
            'max_tokens' => $this->max_tokens,
            'messages'   => $messages,
            'temperature' => 0.2,
            'usage'      => ['include' => true], // adds token counts and cost to the response
        ];

        if (!empty($tools)) {
            $body['tools']       = $tools;
            $body['tool_choice'] = 'auto';
        }

        if (!empty($this->plugins)) {
            $body['plugins'] = $this->plugins;
        }

        return $body;
    }



    /**
     * Send HTTP request to OpenRouter.
     */
    private function send_request(array $body, ?int $timeout = null): array {
        $response = wp_remote_post($this->api_url, [
            'timeout' => $timeout ?? $this->timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
                'HTTP-Referer'  => 'https://wpreplai.com/',
                'X-Title'       => wpreplai_brand()['name'],
            ],
            'body' => wp_json_encode($body),
        ]);

        if (is_wp_error($response)) {
            return $this->error($response->get_error_message());
        }

        $status = wp_remote_retrieve_response_code($response);
        $raw    = wp_remote_retrieve_body($response);
        $data   = json_decode($raw, true);

        if ($status !== 200) {
            $msg = $data['error']['message'] ?? "HTTP {$status}";
            return $this->error($msg);
        }

        return ['success' => true, 'data' => $data];
    }


    /**
     * Execute a tool call requested by the LLM.
     */
    private function execute_tool_call(array $tool_call): array {
        $name   = $tool_call['function']['name'] ?? '';
        $args   = (array) json_decode($tool_call['function']['arguments'] ?? '{}', true);
        $params = array_values($args);

        if (!isset($this->registered_callables[$name])) {
            // Allow third party plugins to handle callables via filter.
            // $args keeps the argument names, since the model may send them in any order.
            $result = apply_filters("wpreplai_callable_{$name}", null, $params, $args);
            if ($result !== null) return $result;

            return ['success' => false, 'message' => "Unknown tool call: {$name}"];
        }

        try {

            $call_result = $this->registered_callables[$name]['handler'](...$params);

            return ['success' => true, 'result' => $call_result];

        } catch (Throwable $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log("WP Replai callable error [{$name}]: " . $e->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug mode only
            }
            return ['success' => false, 'message' => 'An error occurred executing this skill.'];
        }

        if (!isset($this->registered_callables[$name])) {
            // Allow third party plugins to handle callables via filter
            $result = apply_filters("wpreplai_callable_{$name}", null, $params);
            if ($result !== null) return $result;

            return ['success' => false, 'message' => "Unknown skill: {$name}"];
        }

        $callable = $this->registered_callables[$name];

        // Check required plugins are active
        foreach ($callable['requires'] as $plugin) {
            if (!is_plugin_active("{$plugin}/{$plugin}.php")) {
                return [
                    'success' => false,
                    'message' => "Required plugin '{$plugin}' is not active.",
                ];
            }
        }

        try {
            return call_user_func($callable['handler'], $params);
        } catch (Throwable $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log("WP Replai callable error [{$name}]: " . $e->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug mode only
            }
            return ['success' => false, 'message' => 'An error occurred executing this skill.'];
        }
    }


    /**
     * Build a JSON Schema parameters object from skill COLLECT fields.
     *
     * @param  array $fields  e.g. [['name'=>'order_id','type'=>'string','description'=>'...']]
     * @return array          JSON Schema object
     */
    private function build_parameters_schema(array $fields): array {
        $properties = [];
        $required   = [];

        foreach ($fields as $field) {
            $properties[$field['name']] = [
                'type'        => $field['type']        ?? 'string',
                'description' => $field['description'] ?? $field['prompt'] ?? '',
            ];

            if ($field['required'] ?? true) {
                $required[] = $field['name'];
            }
        }

        return [
            'type'       => 'object',
            'properties' => $properties,
            'required'   => $required,
        ];
    }


    /**
     * Uniform error response.
     */
    private function error(string $message): array {
        return ['success' => false, 'message' => $message, 'tool_calls' => []];
    }
}
