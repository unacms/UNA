<?php defined('BX_DOL') or die('hack attempt');

/**
 * Transform source in memory. Neither the CLI nor Studio executes the input files.
 * Only simple text modules can share this naming convention.
 */
final class BxDevModuleClone
{
    private string $source;
    private string $target;
    private string $singular;
    private string $replacement;
    private array $tokens;
    private string $pattern;

    public function __construct(string $source, string $target)
    {
        foreach ([$source, $target] as $name) {
            if (!preg_match('/^[a-z][a-z0-9]{1,18}s$/D', $name)) {
                throw new InvalidArgumentException('Expected a simple plural name ending in s.');
            }
        }
        if (str_starts_with($source, $target) || str_starts_with($target, $source)) {
            throw new InvalidArgumentException('Module names overlap.');
        }

        $this->source = $source;
        $this->target = $target;
        $this->singular = $one = mb_substr($source, 0, -1);
        $this->replacement = $new = mb_substr($target, 0, -1);
        // One pass. Keep shared services, HTTP methods and the site-wide create-post menu.
        $names = [
            "bx_{$source}_$source" => "bx_{$target}_$target",
            "bx_$source" => "bx_$target",
            'BX_' . mb_strtoupper($source) => 'BX_' . mb_strtoupper($target),
            "bx-$source" => "bx-$target",
            'Bx' . ucfirst($source) => 'Bx' . ucfirst($target),
            "$one-text" => "$new-text"
        ];
        foreach (['create', 'view', 'edit', 'delete'] as $verb) {
            $names["$verb-$one"] = "$verb-$new";
            $handler = '_getMenuItem' . ucfirst($verb);
            $names[$handler . ucfirst($one)] = $handler . ucfirst($new);
        }
        $this->pattern = implode('|', array_keys($names)) . '|\b(?:' . $source . '|' . ucfirst($source) . ')\b';
        $this->tokens = $names + [$source => $target, ucfirst($source) => ucfirst($target)];
    }

    private function rename(string $text): string
    {
        return preg_replace_callback('~' . $this->pattern . '~u', fn($match) => $this->tokens[$match[0]], $text);
    }

    private function checkConfig(array $files): void
    {
        $source = $this->source;
        $class = 'Bx' . ucfirst($source);
        $config = $files['install/config.php'] ?? '';
        $expected = [
            'name' => 'bx_' . $source, 'home_dir' => "boonex/$source/", 'home_uri' => $source,
            'db_prefix' => "bx_{$source}_", 'class_prefix' => $class, 'language_category' => ucfirst($source)
        ];
        foreach ($expected as $key => $value) {
            if (!preg_match("~'$key'\\s*=>\\s*'$value'~", $config)) {
                throw new InvalidArgumentException("Unsupported module configuration for $key.");
            }
        }
        if (!preg_match('/extends\s+BxBaseModTextModule\b/', $files["classes/{$class}Module.php"] ?? '') ||
            preg_match("/'(?:preview|deprecated)'\\s*=>/", $config)) {
            throw new InvalidArgumentException('Expected a maintained text module.');
        }
    }

    // PHP serialization counts octets after the SQL parser has consumed doubled quotes.
    private static function sqlBytes(string $value): int
    {
        return mb_strlen(str_replace("''", "'", $value), '8bit');
    }

    public function rewriteSql(string $text): string
    {
        $pattern = '~s:(\d+):(\\\\?")([^"\\\\]*)\2;|s:\d+:|' . $this->pattern . '~u';
        return preg_replace_callback($pattern, function ($match) {
            if (isset($this->tokens[$match[0]])) {
                return $this->tokens[$match[0]];
            }
            if (!isset($match[3]) || (int)$match[1] !== self::sqlBytes($match[3])) {
                throw new InvalidArgumentException('Unsupported serialized string in SQL.');
            }
            $value = $this->rename($match[3]);
            return 's:' . self::sqlBytes($value) . ':' . $match[2] . $value . $match[2] . ';';
        }, $text);
    }

    public function rewriteApi(string $original): string
    {
        $one = $this->singular;
        $new = $this->replacement;
        if (preg_match('/\bBxDolApiV2Map::' . $one . 'Schemas\s*\(/i', $original)) {
            throw new InvalidArgumentException('Shared API schema needs a dedicated mapping.');
        }
        if (preg_match('/\bfunction\s+apiV2Item\w*' . ucfirst($one) . 's?\s*\(/', $original)) {
            throw new InvalidArgumentException('Shared API hook needs a dedicated mapping.');
        }

        $text = preg_replace_callback('/\b_[a-zA-Z0-9_]+\b|' . ucfirst($one) . '(?=[A-Z]|s?\b)/',
            fn($match) => str_starts_with($match[0], '_') ? $match[0] : ucfirst($new), $this->rename($original));
        $fields = "/\\bconst\\s+(API_KIND|API_NOUN|UPLOAD_PURPOSE)\\b(?:\\s*=\\s*'([^']+)')?/";
        preg_match_all($fields, $original, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $value = $match[2] ?? '';
            if ($value === $one) {
                $text = str_replace($match[0], "const {$match[1]} = '$new'", $text);
            } elseif ($match[1] === 'UPLOAD_PURPOSE' && preg_match('/^' . $one . '(_\w+)$/D', $value, $suffix)) {
                $text = preg_replace('/\b' . $value . '\b/', $new . $suffix[1], $text);
            } else {
                throw new InvalidArgumentException('Unchanged API identifier.');
            }
        }

        $pattern = "~BxDolApiV2Operation\\(\\s*method:\\s*'[A-Z]+',\\s*path:\\s*'([^']+)',\\s*id:\\s*'([^']+)'~";
        $count = preg_match_all($pattern, $original, $before);
        if (!$count || $count !== mb_substr_count($original, 'BxDolApiV2Operation(') || preg_match_all($pattern, $text, $after) !== $count) {
            throw new InvalidArgumentException('Unknown API operation format.');
        }
        foreach ([1 => 'path', 2 => 'operation ID'] as $i => $label) {
            if (array_intersect($before[$i], $after[$i])) {
                throw new InvalidArgumentException("Unchanged API $label.");
            }
        }
        return $text;
    }

    public static function checkPath(string $path): void
    {
        if ($path !== 'request.php' && !preg_match('~^(?:classes|install|js|template)/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.(?:php|html|js|sql|xml|css|svg|png|jpg|gif|webp)$~D', $path)) {
            throw new InvalidArgumentException('Unexpected module file.');
        }
    }

    public function transform(array $files): array
    {
        $this->checkConfig($files);
        $output = $used = [];
        foreach ($files as $path => $data) {
            self::checkPath($path);
            $dest = $this->rename($path);
            $key = mb_strtolower($dest);
            if (isset($used[$key])) {
                throw new InvalidArgumentException('Duplicate archive path.');
            }
            $used[$key] = true;
            $output[$dest] = $this->transformFile($path, $data);
        }
        return $output;
    }

    private function transformFile(string $path, string $data): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        if (in_array($extension, ['svg', 'png', 'jpg', 'gif', 'webp'], true)) {
            return $data;
        }
        if (!mb_check_encoding($data, 'UTF-8')) {
            throw new InvalidArgumentException('Invalid source encoding.');
        }
        if ($extension === 'sql') {
            $text = $this->rewriteSql($data);
        } elseif (str_ends_with($path, 'ApiV2.php')) {
            $text = $this->rewriteApi($data);
        } else {
            $text = $this->rename($data);
        }

        if ($path === 'install/config.php') {
            $text = preg_replace('/\$aConfig\s*=\s*array\(/', "$0\n    'preview' => true,", $text, 1, $count);
            if (!$count) {
                throw new InvalidArgumentException('Unknown configuration format.');
            }
        }
        if ($path === 'install/langs/en.xml') {
            $text = preg_replace('/\b' . $this->singular . '\b/', $this->replacement, $text);
            $text = preg_replace('/\b' . ucfirst($this->singular) . '\b/', ucfirst($this->replacement), $text);
        }
        return $text;
    }
}
