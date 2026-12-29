<?php
/**
 * Offline source index for service_functions.php --reference.
 * Requires the PHP parser installed with the project's Composer dev dependencies.
 */

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

final class ServiceReference
{
    private Parser $parser;
    private Standard $printer;

    public function __construct()
    {
        $this->parser = (new ParserFactory())->createForHostVersion();
        $this->printer = new Standard(['shortArraySyntax' => true]);
    }

    // Read only the literal registration keys. An install config can contain arbitrary PHP.
    private function modules(string $root): array
    {
        $modules = [];
        foreach (glob("$root/modules/*/*/install/config.php") as $file) {
            $tree = $this->parser->parse(file_get_contents($file));
            foreach ((new NodeFinder())->findInstanceOf($tree, Assign::class) as $assignment) {
                if (!$assignment->var instanceof Variable || $assignment->var->name !== 'aConfig'
                    || !$assignment->expr instanceof Array_)
                    continue;

                $config = [];
                foreach ($assignment->expr->items as $item)
                    if ($item?->key instanceof String_ && $item->value instanceof String_)
                        $config[$item->key->value] = $item->value->value;
                if (isset($config['name'], $config['class_prefix']))
                    $modules[$config['name']] = $config['class_prefix'] . 'Module';
            }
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
        foreach ((new NodeFinder())->findInstanceOf($this->parser->parse($source), Class_::class) as $class) {
            if ($class->isAnonymous())
                continue;

            $methods = [];
            foreach ($class->getMethods() as $method) {
                if (!$method->isPublic() || $method->isStatic() || $method->isAbstract()
                    || !preg_match('/^service([A-Z].*)$/i', $method->name->toString(), $match))
                    continue;

                // Use the exact suffix accepted by bx_gen_method_name, including any acronyms.
                $name = $match[1];
                $params = array_map(fn($param) => $this->printer->prettyPrint([$param]), $method->params);
                $return = $method->returnType ? ': ' . $this->printer->prettyPrint([$method->returnType]) : '';
                // Doxygen often puts the example before a second, short @ref block.
                $line = $method->getStartLine();
                $start = $line;
                foreach ($method->getComments() as $comment)
                    if ($comment instanceof PhpParser\Comment\Doc)
                        $start = min($start, $comment->getStartLine());

                $methods[$name] = [
                    'signature' => $name . '(' . implode(', ', $params) . ')' . $return,
                    'anchor' => $start === $line ? "L$line" : "L$start-L$line",
                ];
            }
            if (!$methods && !str_ends_with($class->name->toString(), 'Module'))
                continue;

            ksort($methods, SORT_NATURAL);
            $name = $class->name->toString();
            // A theme can override a template class of the same name.
            $classes[$name . ' ' . $path] = [
                'name' => $name, 'parent' => $class->extends?->toString(),
                'path' => $path, 'methods' => $methods,
            ];
        }
        return $classes;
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
