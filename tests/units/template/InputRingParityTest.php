<?php

use PHPUnit\Framework\TestCase;

/**
 * Text fields draw their edge inside them, the same on UNA's site and in NEO: a 1px ring in the control border colour
 * (NEO's --control-border, UNA's gray-500; neutral-400 / gray-400 in dark) at 80%, which keeps 3:1 (WCAG 1.4.11) against
 * the field in both schemes. In NEO it is a box-shadow and never a border, which would cost iOS its continuous corners.
 */
class InputRingParityTest extends TestCase
{
    private static function read(string $sPath): string
    {
        return (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sPath);
    }

    public function testNeoRingTokensHoldTheContrast(): void
    {
        $s = self::read('neo/packages/app/design/styles/palette-schemes.css');
        $this->assertStringContainsString('--control-border: var(--neutral-500);', $s);
        $this->assertStringContainsString('--control-border: var(--neutral-400);', $s, 'At 80% neutral-500 would be 2.5:1 on the dark field.');

        $s = self::read('neo/packages/app/design/styles/theme.css');

        $this->assertStringContainsString('--color-control-border-soft: color-mix(in srgb, rgb(var(--control-border)) 80%, transparent);', $s);
        $this->assertStringContainsString('--neo-shadow-input-outline:      inset 0 0 0 1px var(--color-control-border-soft);', $s);
        $this->assertStringContainsString('--neo-shadow-input-outline-deep: inset 0 0 0 1px var(--color-control-border-soft);', $s);
    }

    public function testNeoFieldsHaveNoBorderColour(): void
    {
        $s = self::read('neo/packages/app/settings/theme/inputs.js');

        $this->assertStringNotContainsString('border-black/10', $s, 'A field\'s edge is the ring, not a border.');
        $this->assertStringContainsString("rest: 'shadow-input-outline dark:shadow-input-outline-deep", $s);
    }

    public function testSiteFieldsUseTheSameRing(): void
    {
        $s = self::read('template/css/tailwind.css');

        $this->assertSame(3, substr_count($s, 'ring-1 ring-inset ring-gray-500/80 dark:ring-gray-400/80;'), 'Fields, the password and search wrappers, and the editor.');
    }
}
