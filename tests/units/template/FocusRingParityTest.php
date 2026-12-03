<?php

use PHPUnit\Framework\TestCase;

/**
 * Every control but a text field has one focus ring, the same on UNA's site and in NEO, as UI SDK draws it: a 2px solid
 * outline in the ring colour (the accent; a step darker or lighter with more contrast), 2px off the control, following
 * the control's own corners. Opaque, so it keeps 3:1 against the page and blocks. A link without corners of its own
 * (a text link, the logo) gets a button's small radius (rounded-md) while focused. Text fields keep their own edge and
 * halo (InputRingParityTest).
 */
class FocusRingParityTest extends TestCase
{
    private static function read(string $sPath): string
    {
        return str_replace("\r\n", "\n", (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sPath));
    }

    public function testSiteRing(): void
    {
        $s = self::read('template/css/tailwind.css');
        $this->assertStringContainsString("body:not(.bx-std) [tabindex=\"0\"]:focus-visible {\n        @apply outline outline-2 outline-offset-2 outline-blue-600 dark:outline-blue-500;", $s, 'Links, buttons and other controls.');
        $this->assertStringContainsString("@apply focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:focus-visible:outline-blue-500;", $s, 'Buttons (.bx-btn-focus): the same outline, no ring box-shadow, no border.');
        $this->assertStringContainsString(":where(body:not(.bx-std) a:not(.bx-btn):focus-visible) {\n        @apply rounded-md;", $s, 'Links without corners of their own.');

        // The outline follows the accent and more contrast, as the ring does: not Tailwind's own blue.
        foreach (['tailwind.config.js', 'tailwind.config.full.js'] as $sConfig)
            $this->assertStringContainsString("outlineColor: { blue: roleScale('ring-blue', BLUE_STEPS) },", self::read($sConfig), $sConfig);
    }

    public function testArtificerKeepsTheButtonRing(): void
    {
        $s = self::read('modules/boonex/artificer/data/template/system/css/common.css');
        $this->assertStringNotContainsString("button.bx-btn:focus,\n", $s, 'Resetting the outline on every focus hides the keyboard ring.');
        $this->assertStringContainsString('button.bx-btn:focus:not(:focus-visible),', $s);
    }

    public function testNeoRing(): void
    {
        $s = self::read('neo/packages/app/design/styles/global.web.css');
        $this->assertMatchesRegularExpression('/\*:focus-visible \{[^}]*outline-style: solid;[^}]*outline-offset: 2px;[^}]*outline-width: 2px;/', $s);
        $this->assertSame(2, substr_count($s, "outline: 2px solid rgb(var(--ring));\n    outline-offset: 2px;"), "NeoButton's ring, on the button and inside a button link.");
        $this->assertStringNotContainsString('rgb(var(--ring) / 0.8)', $s, 'Opaque, for 3:1.');
        $this->assertStringContainsString("a:focus-visible {\n        border-radius: var(--radius-md);", $s, 'Links without corners of their own.');
        $this->assertDoesNotMatchRegularExpression('/--u-link-focus-offset(-ghost)?: (?!2px)/', $s, 'Text links: 2px off, as everything else.');

        $this->assertStringContainsString("text: 'text-xs font-medium rounded-md',", self::read('neo/packages/app/settings/theme/links.js'), 'A small link has the same corners.');
    }
}
