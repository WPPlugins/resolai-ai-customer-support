<?php

if (!defined('ABSPATH')) exit;

class wpReplai_Skills
{
    static $instance = null;

    static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new wpReplai_Skills();
        }
        return self::$instance;
    }

    function get_available_skills()
    {
        // Read enabled skills from DB if available
        if (class_exists('WpReplai_DB')) {
            // Other plugins can hold back a skill that can't run right now (Pro: WooCommerce without WooCommerce)
            $rows = array_filter(WpReplai_DB::getInstance()->get_enabled_skills(), fn($row) => apply_filters('wpreplai_skill_available', true, $row));
            if (!empty($rows)) {
                return array_values(array_map(fn($row) => [
                    'name'        => $row['name'],
                    'description' => $row['description'],
                ], $rows));
            }
        }

        // Fallback: scan skills directory
        return $this->get_skills_from_files();
    }

    function load_skill($skill_name)
    {
        // Another plugin can answer for a skill (Pro: hand off to a teammate instead of the support email)
        $replaced = apply_filters('wpreplai_load_skill', null, $skill_name);
        if ($replaced !== null) return $replaced;

        // Try DB first
        if (class_exists('WpReplai_DB')) {
            $skill = WpReplai_DB::getInstance()->get_skill($skill_name);
            if ($skill) {
                $body  = $skill['body'];
                $tools = $this->get_tools($body);

                if (!empty($tools)) {
                    $this->load_tools($tools);
                    $body = preg_replace('/\[TOOLS\](.*?)\[\/TOOLS\]/s', '', $body);
                }

                return $body;
            }
        }

        // Fallback: check uploads directory first, then plugin directory
        $uploads_path = trailingslashit(wp_upload_dir()['basedir']) . "wpreplai/skills/$skill_name.md";
        $skill_path   = file_exists($uploads_path) ? $uploads_path : WPREPLAI_DIR_PATH . "/skills/$skill_name.md";

        if (file_exists($skill_path)) {
            $content = file_get_contents($skill_path);
            $tools   = $this->get_tools($content);

            if (!empty($tools)) {
                $this->load_tools($tools);
                $content = preg_replace('/\[TOOLS\](.*?)\[\/TOOLS\]/s', '', $content);
            }

            return $content;
        }

        return 'Skill not found';
    }

    private function get_skills_from_files()
    {
        $skills_dir = WPREPLAI_DIR_PATH . '/skills/';

        if (!is_dir($skills_dir)) return [];

        $items = array_values(array_filter(
            array_diff(scandir($skills_dir), ['.', '..']),
            fn($item) => is_file($skills_dir . DIRECTORY_SEPARATOR . $item) && str_ends_with($item, '.md')
        ));

        if (empty($items)) return [];

        return array_filter(array_map(function ($item) use ($skills_dir) {
            $content = file_get_contents($skills_dir . $item);
            return $this->get_headers($content);
        }, $items));
    }

    public function get_headers($skill_content)
    {
        preg_match('/---\s*(.*?)\s*---/s', $skill_content, $match);
        $frontMatter = $match[1] ?? '';
        $data = [];

        if ($frontMatter) {
            preg_match('/name:\s*(.+)/', $frontMatter, $nameMatch);
            preg_match('/description:\s*(.+)/', $frontMatter, $descMatch);

            $data = [
                'name'        => trim($nameMatch[1] ?? ''),
                'description' => trim($descMatch[1] ?? ''),
            ];
        }

        return $data;
    }

    public function get_tools(string $skill_content)
    {
        preg_match('/\[TOOLS\](.*?)\[\/TOOLS\]/s', $skill_content, $matches);

        if (empty($matches[1])) return [];

        $json = json_decode($matches[1], true);
        return empty($json) ? [] : $json;
    }

    function load_tools($new_tools)
    {
        add_filter('wpreplai_agent_tools', function ($tools) use ($new_tools) {
            return $this->unique_tools($tools, $new_tools);
        });
    }

    function unique_tools($old_tools, $new_tools)
    {
        $merge_tools = array_merge($old_tools, $new_tools);
        $seen        = [];

        return array_values(array_filter($merge_tools, function ($item) use (&$seen) {
            $tool_name = $item['function']['name'];
            if (in_array($tool_name, $seen)) return false;
            $seen[] = $tool_name;
            return true;
        }));
    }
}
