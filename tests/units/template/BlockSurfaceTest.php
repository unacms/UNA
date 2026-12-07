<?php

/**
 * Blocks on the site and in NEO share one shadow-only surface: 20px (1.25rem) corners (.bx-def-border-radius-block / rounded-block),
 * the card colour at 60% (white, gray-800 in dark), a crisp 1px inset highlight and tight diffused drop shadow,
 * over one page colour (gray-100, gray-950 in dark). A change belongs on every side.
 */
class BlockSurfaceTest extends BxDolTestCase
{
    private const LIGHT_SHADOW = 'inset 0 0 0 1px rgb(255 255 255 / 0.85), 0 0 0 1px rgb(0 0 0 / 0.045), 0 1px 2px -1px rgb(0 0 0 / 0.06), 0 3px 8px -2px rgb(0 0 0 / 0.05)';
    private const DARK_SHADOW = 'inset 0 0 0 1px rgb(255 255 255 / 0.075), 0 1px 2px 0 rgb(0 0 0 / 0.40), 0 4px 12px -2px rgb(0 0 0 / 0.35)';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testSiteBlocksTakeStudiosSurface(): void
    {
        $s = self::read('template/css/tailwind.css');

        $this->assertStringContainsString("    .bx-def-color-bg-block {\n        @apply bg-white/60 dark:bg-gray-800/60;", $s);
        $this->assertStringContainsString("    .bx-def-border-block {\n        border: 0;\n        box-shadow: " . self::LIGHT_SHADOW . ';', $s);
        $this->assertStringContainsString("    .bx-def-border-block:is(.dark *) {\n        border: 0;\n        box-shadow: " . self::DARK_SHADOW . ';', $s);
        $this->assertStringContainsString("    .bx-def-border-radius-block {\n        border-radius: min(calc(1.25rem * var(--bx-radius-scale)), var(--bx-radius-max));", $s);

        // Studio's own blocks and page are the site's
        $this->assertStringContainsString('@apply bg-white/60 dark:bg-gray-800/60 ring-1 ring-inset ring-white/50 dark:ring-white/[0.025];', $s);
        $this->assertStringContainsString("    .bx-def-color-bg-page{\n        @apply bg-gray-100 dark:bg-gray-950;", $s);
        $this->assertStringContainsString("    .bx-std-bg.bx-def-color-bg-page {\n        @apply bg-gray-100 dark:bg-gray-950;", $s);
        $this->assertStringNotContainsString('dark:bg-white/10 ring-1 ring-inset ring-white/50', $s, 'No block keeps the white/10 surface of the black Studio page.');
    }

    public function testNeoBlocksMatchTheSite(): void
    {
        $sTheme = self::read('neo/packages/app/design/styles/theme.css');
        $this->assertStringContainsString('--neo-radius-block: 1.25rem;', $sTheme, '20px (1.25rem), matching UNA .bx-def-border-radius-block.');
        $this->assertStringContainsString('--neo-shadow-block-outline:        ' . self::LIGHT_SHADOW . ';', $sTheme);
        $this->assertStringContainsString('--neo-shadow-block-outline-deep:  ' . self::DARK_SHADOW . ';', $sTheme);

        $sGlobalWeb = self::read('neo/packages/app/design/styles/global.web.css');
        $this->assertStringContainsString('--neo-radius-block: calc(1.25rem * var(--neo-corner-superellipse-factor, 1.25));', $sGlobalWeb, '20px (1.25rem) superellipse block radius on web.');

        $sElements = self::read('neo/packages/app/settings/theme/elements.js');
        $this->assertStringContainsString("' bg-card/60 shadow-block-outline dark:shadow-block-outline-deep '", $sElements);

        $sSchemes = self::read('neo/packages/app/design/styles/palette-schemes.css');
        $this->assertStringContainsString('--background: var(--neutral-100);', $sSchemes);
        $this->assertStringContainsString('--background: var(--neutral-950);', $sSchemes);
        $this->assertStringContainsString('--card: var(--neutral-800);', $sSchemes);
    }
}
