<?php

/**
 * Optional site-side client. No UNA bootstrap, credentials or access to page data.
 * See docs/tailwind-compiler.md. This is a CLI command, never a web endpoint.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class UnaTailwindBundle
{
    public const MAX_BYTES = 4194304;
    public const MAX_CLASSES = 1024;

    public static function extract(string $html): array
    {
        if (trim($html) === '' || mb_strlen($html, "8bit") > self::MAX_BYTES || str_contains($html, "\0")) {
            throw new InvalidArgumentException('Expected a non-empty HTML fragment up to 4 MiB.');
        }

        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $names = [];
        foreach ((new DOMXPath($document))->query('//*[@class]') as $element) {
            foreach (preg_split('/\s+/', $element->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY) as $name) {
                // Static utilities only. In particular, never forward arbitrary
                // values, selectors, URLs, interpolations or template markup.
                if (mb_strlen($name, "8bit") > 96 || !preg_match('/^(?:(?:sm|md|lg|xl|2xl|dark|rtl|ltr|hover|focus|focus-visible|disabled|active|group-hover|motion-safe|motion-reduce):){0,4}!?-?[a-z][a-z0-9-]*(?:\.[0-9]+)?(?:\/[0-9]+)?$/D', $name)) {
                    throw new InvalidArgumentException('Unsupported class. Supply a fragment containing only static utility classes.');
                }
                $names[$name] = true;
                if (count($names) > self::MAX_CLASSES) {
                    throw new LengthException('Too many utilities in one build.');
                }
            }
        }
        if (!$names) {
            throw new InvalidArgumentException('No static classes found.');
        }
        ksort($names, SORT_STRING);
        return ['format' => 1, 'utilities' => array_keys($names)];
    }

    /** The builder is trusted to supply site CSS. Check framing and detect incomplete transfers. */
    public static function install(string $response, string $directory): string
    {
        $bundle = json_decode($response, true, 8, JSON_THROW_ON_ERROR);
        $css = $bundle['css'] ?? null;
        if (($bundle['format'] ?? null) !== 1 || !is_string($css) || trim($css) === ''
            || mb_strlen($css, "8bit") > self::MAX_BYTES || !str_contains($css, '{') || str_contains($css, "\0")
            || !is_string($bundle['sha256'] ?? null) || !hash_equals(hash('sha256', $css), $bundle['sha256'])) {
            throw new InvalidArgumentException('Invalid or incomplete compiler response.');
        }

        $name = 'tailwind-' . $bundle['sha256'] . '.css';
        $path = $directory . '/' . $name;
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Build the public assets first and check directory permissions.');
        }
        if (is_link($path)) {
            throw new RuntimeException('Refusing to install over a symlink.');
        }
        if (is_file($path) && hash_file('sha256', $path) === $bundle['sha256']) {
            return $name;
        }

        // Stage outside Studio's picker. Publish a complete, immutable file or nothing.
        $temp = tempnam(dirname($directory), 'tailwind-');
        if (!$temp) {
            throw new RuntimeException('Cannot create the staging file.');
        }
        try {
            if (file_put_contents($temp, $css) !== mb_strlen($css, "8bit") || !chmod($temp, 0644) || !link($temp, $path)) {
                throw new RuntimeException('Could not publish the compiled stylesheet.');
            }
        } finally {
            unlink($temp);
        }
        return $name;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
}

try {
    $command = $argv[1] ?? '';
    if (!in_array($command, ['extract', 'install'], true)) {
        throw new InvalidArgumentException('Usage: php scripts/tailwind-remote.php extract|install < input');
    }
    $limit = UnaTailwindBundle::MAX_BYTES * ($command === 'install' ? 2 : 1);
    $input = stream_get_contents(STDIN, $limit + 1);
    if ($input === false || mb_strlen($input, "8bit") > $limit) {
        throw new LengthException('Cannot read input within the size limit.');
    }
    echo $command === 'extract'
        ? json_encode(UnaTailwindBundle::extract($input), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)
        : UnaTailwindBundle::install($input, dirname(__DIR__) . '/plugins_public/tailwind/css');
    echo PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
