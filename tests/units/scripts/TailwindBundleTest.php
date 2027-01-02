<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../scripts/tailwind-remote.php';

final class TailwindBundleTest extends TestCase
{
    public function testOnlyStaticClassNamesLeaveTheSite(): void
    {
        $input = <<<'HTML'
            <!-- <a class="never"> -->
            <script>const text = '<p class="never">';</script>
            <div data-class="never" title="never" class="w-11/12 mt-36">
                never <a href="/never" class="md:hover:text-blue-500 mt-36">never</a>
            </div>
            HTML;
        $this->assertSame(['format' => 1, 'utilities' => ['md:hover:text-blue-500', 'mt-36', 'w-11/12']],
            UnaTailwindBundle::extract($input));
    }

    public function testArbitraryValuesAreNotTransferred(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UnaTailwindBundle::extract('<div class="flex bg-[url(/member/123)]"></div>');
    }

    public function testClassLimitIsEnforced(): void
    {
        $classes = array_map(static fn ($i) => 'mt-' . $i, range(0, UnaTailwindBundle::MAX_CLASSES));
        $this->expectException(LengthException::class);
        UnaTailwindBundle::extract('<div class="' . implode(' ', $classes) . '"></div>');
    }

    public function testAChangedOrTruncatedBundleCannotReplaceAnInstalledSheet(): void
    {
        $dir = sys_get_temp_dir() . '/una-tailwind-' . bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        $css = '.mt-36{margin-top:9rem}';
        $digest = hash('sha256', $css);
        $bundle = ['format' => 1, 'sha256' => $digest, 'css' => $css, 'filename' => '../custom.css'];
        $name = 'tailwind-' . $digest . '.css';
        try {
            $this->assertSame($name, UnaTailwindBundle::install(json_encode($bundle), $dir));
            $this->assertSame($name, UnaTailwindBundle::install(json_encode($bundle), $dir));
            $bundle['css'] .= 'x';
            $this->expectException(InvalidArgumentException::class);
            UnaTailwindBundle::install(json_encode($bundle), $dir);
        } finally {
            $this->assertSame($css, file_get_contents($dir . '/' . $name));
            unlink($dir . '/' . $name);
            rmdir($dir);
        }
    }
}
