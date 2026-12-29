<?php
/**
 * Offline source index for service_functions.php --reference.
 */

final class ServiceReference
{
    private function tokens(string $source): array
    {
        return array_values(array_filter(PhpToken::tokenize($source, TOKEN_PARSE),
            fn(PhpToken $token) => !$token->is([T_WHITESPACE, T_COMMENT])));
    }

    // Read literal registration keys at the top level of $aConfig only.
    // An install config can contain arbitrary PHP and must never be executed.
    private function registration(string $source): array
    {
        $tokens = $this->tokens($source);
        $config = [];
        $depth = 0;
        foreach ($tokens as $i => $token) {
            if (!$depth) {
                if ($token->text !== '$aConfig' || ($tokens[$i + 1]->text ?? '') !== '=')
                    continue;
                $start = $i + 2;
                if (($tokens[$start]->id ?? null) === T_ARRAY)
                    ++$start;
                if (isset($tokens[$start]) && $tokens[$start]->is(['[', '(']))
                    $depth = 1;
                continue;
            }
            if ($i <= $start)
                continue;
            if ($token->is(['[', '(']))
                ++$depth;
            if ($token->is([']', ')']) && --$depth === 0)
                break;

            if ($depth === 1 && $token->is(T_CONSTANT_ENCAPSED_STRING)
                && ($tokens[$i + 1]->id ?? null) === T_DOUBLE_ARROW
                && ($tokens[$i + 2]->id ?? null) === T_CONSTANT_ENCAPSED_STRING
                && $tokens[$i + 3]->is([',', ']', ')'])) {
                $key = trim($token->text, "'\"");
                if (in_array($key, ['name', 'class_prefix'], true))
                    $config[$key] = trim($tokens[$i + 2]->text, "'\"");
            }
        }
        return $config;
    }

    private function modules(string $root): array
    {
        $modules = [];
        foreach (glob("$root/modules/*/*/install/config.php") as $file) {
            $config = $this->registration(file_get_contents($file));
            if (isset($config['name'], $config['class_prefix']))
                $modules[$config['name']] = $config['class_prefix'] . 'Module';
        }
        ksort($modules, SORT_NATURAL);
        return $modules;
    }

    public function collect(string $root): array
    {
        $classes = [];
        foreach (['inc/classes', 'template/scripts', 'template/scripts_templ',
            'studio/classes', 'studio/template/scripts', 'studio/template/scripts_templ',
            'modules/*/*/classes', 'modules/*/*/data/template/system/scripts'] as $dir) {
            foreach (glob("$root/$dir/*.php") as $file) {
                $source = file_get_contents($file);
                if (!str_ends_with($file, 'Module.php') && !preg_match('/\bfunction\s+&?\s*service[A-Z]/i', $source))
                    continue;
                $path = str_replace("$root/", '', $file);
                $classes += $this->declarations($path, $source);
            }
        }
        ksort($classes, SORT_NATURAL);
        return ['modules' => $this->modules($root), 'classes' => $classes];
    }

    public function declarations(string $path, string $source): array
    {
        $classes = [];
        $tokens = $this->tokens($source);
        foreach ($tokens as $i => $token) {
            // Exclude interfaces, anonymous classes and Foo::class.
            if (!$token->is(T_CLASS) || ($tokens[$i + 1]->id ?? null) !== T_STRING)
                continue;

            $name = $tokens[$i + 1]->text;
            $parent = $tokens[$i + 2]->is(T_EXTENDS) ? $tokens[$i + 3]->text : null;
            $methods = $this->methods($tokens, $i + 2);
            if (!$methods && !str_ends_with($name, 'Module'))
                continue;
            $classes[$name . ' ' . $path] = [
                'name' => $name, 'parent' => $parent, 'path' => $path, 'methods' => $methods,
            ];
        }
        return $classes;
    }

    private function methods(array $tokens, int $i): array
    {
        $methods = [];
        $depth = 0;
        for (; isset($tokens[$i]); ++$i) {
            $token = $tokens[$i];
            if ($token->is(['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES]))
                ++$depth;
            if ($token->is('}') && --$depth === 0)
                break;
            if ($depth !== 1 || !$token->is(T_FUNCTION))
                continue;

            $nameIndex = $i + ($tokens[$i + 1]->text === '&' ? 2 : 1);
            if (!preg_match('/^service([A-Z].*)$/i', $tokens[$nameIndex]->text, $match))
                continue;

            $start = $line = $token->line;
            for ($j = $i - 1; $j >= 0; --$j) {
                if ($tokens[$j]->is([T_ABSTRACT, T_STATIC, T_PRIVATE, T_PROTECTED]))
                    continue 2;
                if (!$tokens[$j]->is([T_DOC_COMMENT, T_PUBLIC, T_FINAL]))
                    break;
                $start = $tokens[$j]->line;
            }

            $signature = $match[1];
            for ($j = $nameIndex + 1; !$tokens[$j]->is(['{', ';']); ++$j) {
                $part = $tokens[$j];
                if ($part->is(T_DOC_COMMENT))
                    continue;
                if ($part->is(T_VARIABLE) && !$tokens[$j - 1]->is(['(', ',', '&', T_ELLIPSIS]))
                    $signature .= ' ';
                $signature .= match ($part->text) {
                    '=' => ' = ',
                    ',', ':' => $part->text . ' ',
                    default => $part->text,
                };
            }

            $methods[$match[1]] = [
                'signature' => $signature,
                'anchor' => $start === $line ? "L$line" : "L$start-L$line",
            ];
        }
        ksort($methods, SORT_NATURAL);
        return $methods;
    }

    public function markdown(array $index): string
    {
        $classes = $index['classes'];
        $total = array_sum(array_map(fn($class) => count($class['methods']), $classes));
        $lines = [
            '# PHP service calls', '',
            '[How to call a service and refresh this index](services.md)', '',
            "$total declarations in " . count(array_filter(array_column($classes, 'methods'))) . ' classes. Each signature links to the declaration and any attached PHPDoc.',
            'Look up inherited methods under the parent class. External access depends on the module and the caller.', '',
        ];
        $names = array_fill_keys(array_column($classes, 'name'), true);
        $lines[] = '## Module lookup';
        $lines[] = '';
        $lines[] = 'Follow the parent links for services shared across modules.';
        $lines[] = '';
        foreach ($index['modules'] as $module => $main)
            if (isset($names[$main]))
                $lines[] = "- `$module` · [$main](#" . mb_strtolower($main) . ')';
        $lines[] = '';
        foreach ($classes as $class) {
            $lines[] = '## ' . $class['name'];
            $lines[] = '';
            $parent = $class['parent'];
            if (isset($names[$parent]))
                $parent = "[$parent](#" . mb_strtolower($parent) . ')';
            $lines[] = '[Source](../' . $class['path'] . ')' . ($parent ? " · Extends $parent" : '');
            $lines[] = '';
            foreach ($class['methods'] as $method) {
                $signature = preg_replace('/\R\s*/u', ' ', $method['signature']);
                $lines[] = '- [`' . $signature . '`](../' . $class['path'] . '#' . $method['anchor'] . ')';
            }
            if ($class['methods'])
                $lines[] = '';
        }
        return implode("\n", $lines);
    }
}
