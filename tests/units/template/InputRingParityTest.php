<?php

use PHPUnit\Framework\TestCase;

/**
 * Text fields draw their edge inside them, the same on UNA's site and in NEO: a faint hairline and a 1px bottom edge in the
 * control border colour (NEO's --control-border, UNA's gray-500), which keeps 3:1 (WCAG 1.4.11) against the field and the
 * page. In NEO it is a box-shadow and never a border, which would cost iOS its continuous corners.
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
        $this->assertSame(2, substr_count($s, '--control-border: var(--neutral-500);'), 'neutral-500 keeps 3:1 on the light and the dark field.');

        $s = self::read('neo/packages/app/design/styles/theme.css');

        $this->assertStringContainsString('--neo-shadow-input-outline:      inset 0 -1px 0 0 var(--color-control-border), inset 0 0 0 1px rgb(0 0 0 / 0.1);', $s);
        $this->assertStringContainsString('--neo-shadow-input-outline-deep: inset 0 -1px 0 0 var(--color-control-border), inset 0 0 0 1px rgb(255 255 255 / 0.05);', $s);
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

        $this->assertSame(3, substr_count($s, 'ring-1 ring-inset ring-black/10 dark:ring-white/5 shadow-[inset_0_-1px_0_0_theme(colors.gray.500)];'), 'Fields, the password and search wrappers, and the editor.');
    }
}
