<?php

use PHPUnit\Framework\TestCase;

/**
 * Button labels are medium (500) on UNA's site and in NEO (and in una-rs), the menus' label weight too.
 */
class ButtonLabelWeightTest extends TestCase
{
    private static function read(string $sPath): string
    {
        return (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sPath);
    }

    public function testSiteButtonsAreMedium(): void
    {
        $this->assertMatchesRegularExpression('/body:not\(\.bx-std\) \.bx-btn \{\s*@apply font-medium;\s*\}/', self::read('template/css/tailwind.css'));
    }

    public function testNeoButtonsAreMedium(): void
    {
        $s = self::read('neo/packages/app/settings/theme/buttons.js');
        $this->assertDoesNotMatchRegularExpression("/base:\s*'font-semibold'/", $s);
        $this->assertGreaterThan(0, preg_match_all("/base:\s*'font-medium'/", $s));
    }
}
