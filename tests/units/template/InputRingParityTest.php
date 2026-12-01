<?php

use PHPUnit\Framework\TestCase;

/**
 * Text fields draw their edge as a 1px ring inside them, the same on UNA's site and in NEO: the ink at 50% (38% in dark),
 * the least that keeps 3:1 (WCAG 1.4.11) against the field, a block and the page. In NEO it is a box-shadow and never a
 * border, which would cost iOS its continuous corners.
 */
class InputRingParityTest extends TestCase
{
    private static function read(string $sPath): string
    {
        return (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sPath);
    }

    public function testNeoRingTokensHoldTheContrast(): void
    {
        $s = self::read('neo/packages/app/design/styles/theme.css');

        $this->assertStringContainsString('--neo-shadow-input-outline:      inset 0 0 0 1px rgb(10 10 12 / 0.5);', $s);
        $this->assertStringContainsString('--neo-shadow-input-outline-deep: inset 0 0 0 1px rgb(250 250 250 / 0.38);', $s);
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

        $this->assertStringNotContainsString('ring-inset ring-black/10 dark:ring-white/5', $s);
        $this->assertSame(3, substr_count($s, 'ring-1 ring-inset ring-gray-950/50 dark:ring-gray-50/[0.38];'), 'Fields, the password and search wrappers, and the editor.');
    }
}
