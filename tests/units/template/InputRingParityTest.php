<?php

use PHPUnit\Framework\TestCase;

/**
 * Text fields draw their edge inside them, the same on UNA's site and in NEO: a 1px ring in the control border colour
 * (NEO's --control-border, UNA's gray-500), at 80% in light and in full in dark, the least that keeps 3:1 (WCAG 1.4.11)
 * against the field in each. In NEO it is a box-shadow and never a border, which would cost iOS its continuous corners.
 * On the site that ring is the one for more contrast (Increase contrast in the Accessibility menu, or the system's
 * setting); by default it is faint, at 20%.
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
        $this->assertSame(2, substr_count($s, '--control-border: var(--neutral-500);'), 'neutral-500 in both schemes.');

        $s = self::read('neo/packages/app/design/styles/theme.css');

        foreach ([20, 80] as $iPercent)
            $this->assertStringContainsString('--color-control-border-' . $iPercent . ': color-mix(in srgb, rgb(var(--control-border)) ' . $iPercent . '%, transparent);', $s);
        $this->assertStringContainsString('--neo-shadow-input-outline:               inset 0 0 0 1px var(--color-control-border-20);', $s, 'Default, light.');
        $this->assertStringContainsString('--neo-shadow-input-outline-deep:          inset 0 0 0 1px var(--color-control-border-20);', $s, 'Default, dark.');
        $this->assertStringContainsString('--neo-shadow-input-outline-contrast:      inset 0 0 0 1px var(--color-control-border-80);', $s, 'More contrast, light: 3.3:1.');
        $this->assertStringContainsString('--neo-shadow-input-outline-contrast-deep: inset 0 0 0 1px var(--color-control-border);', $s, 'More contrast, dark: 3.1:1 (at 80% it would be 2.5:1).');

        // NEO swaps them for more contrast as the site does: data-contrast on <html>, else the system's prefers-contrast.
        $s = self::read('neo/packages/app/design/styles/global.web.css');
        $this->assertStringContainsString(":root[data-contrast='more'] {", $s);
        $this->assertStringContainsString(":root:not([data-contrast='less']) {", $s);
    }

    public function testNeoFieldsHaveNoBorderColour(): void
    {
        $s = self::read('neo/packages/app/settings/theme/inputs.js');

        $this->assertStringNotContainsString('border-black/10', $s, 'A field\'s edge is the ring, not a border.');
        $this->assertStringContainsString("rest: 'shadow-input-outline dark:shadow-input-outline-deep", $s);
    }

    public function testSiteFieldsHaveASoftRingByDefault(): void
    {
        $s = self::read('template/css/tailwind.css');

        $this->assertStringContainsString("--bx-input-outline: rgb(var(--bx-border-gray-500) / theme('opacity.20'));", $s);
        $this->assertSame(4, substr_count($s, 'ring-1 ring-inset ring-[color:var(--bx-input-outline)];'), 'Fields, the password and search wrappers, the editor and switches.');
        $this->assertSame(0, substr_count($s, 'ring-1 ring-inset ring-gray-500/80 dark:ring-gray-500;'), 'The 3:1 ring is for more contrast only.');
    }

    public function testSwitchTracksUseTheFieldOutlineOnlyWhenOff(): void
    {
        $sSite = self::read('template/css/tailwind.css');
        $this->assertMatchesRegularExpression('/\.bx-switch-track\s*\{[^}]*ring-\[color:var\(--bx-input-outline\)\]/', $sSite);
        $this->assertMatchesRegularExpression('/\.bx-switcher-cont\.on \.bx-switch-track\s*\{[^}]*box-shadow: none;/', $sSite);
        $this->assertDoesNotMatchRegularExpression('/\.bx-switch-track\s*\{[^}]*box-shadow:\s*inset/', $sSite);

        $sInputs = self::read('neo/packages/app/settings/theme/inputs.js');
        $this->assertMatchesRegularExpression("/'u-controls-switcher-track-col': '[^']*shadow-input-outline dark:shadow-input-outline-deep'/", $sInputs);
        $this->assertDoesNotMatchRegularExpression("/'u-controls-switcher-track-active-col': '[^']*shadow-input-outline/", $sInputs);
        $sWeb = self::read('neo/packages/app/design/styles/global.web.css');
        $this->assertDoesNotMatchRegularExpression('/\.neo-switch-track\s*\{[^}]*box-shadow:/', $sWeb, 'The theme owns the edge on both platforms.');
        $this->assertStringContainsString('--glass-tint: rgb(var(--white));', $sWeb);
        $this->assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b/i', self::read('neo/packages/app/ui/atoms/switcher.tsx'));
    }

    public function testHigherContrastDoesNotStackAnOutlineOnTheSwitchRing(): void
    {
        $sSite = self::read('template/css/tailwind.css');
        $this->assertSame(4, substr_count($sSite, ':is(.bx-switch-track,'), 'Light and dark, explicit and system contrast.');
        $sWeb = self::read('neo/packages/app/design/styles/global.web.css');
        foreach (['.bx-switch-track' => $sSite, '.neo-switch-track' => $sWeb] as $sTrack => $sCss) {
            // Forced colours suppress box shadows. Only that mode needs its own system outline.
            $this->assertMatchesRegularExpression('/@media \(forced-colors: active\)\s*\{\s*' . preg_quote($sTrack, '/') . '\s*\{\s*outline: 1px solid ButtonText;/', $sCss);
            $this->assertSame(1, preg_match_all('/' . preg_quote($sTrack, '/') . '\s*\{[^}]*\soutline\b/', $sCss));
        }
    }

    /**
     * A focused field shows its accent edge, a 1px gap, then the halo: the field keeps a 1px transparent border and its fill
     * stops inside it (padding-box), so the gap is the surface behind the field, darker than the edge in dark mode. Without
     * the clip the fill showed through the border as a lighter band. In NEO this is web only; native fields have no border.
     */
    public function testFocusedFieldsHaveAGapBeforeTheHalo(): void
    {
        $s = self::read('neo/packages/app/settings/theme/inputs.js');
        $this->assertSame(3, substr_count($s, 'web:border web:border-transparent web:bg-clip-padding'), 'Field, surface and select.');
        $s = self::read('template/css/tailwind.css');
        $this->assertSame(4, substr_count($s, 'border border-transparent dark:border-transparent '), 'Fields, the password and search wrappers, the editor, Studio fields.');
        $this->assertSame(4, preg_match_all('/border border-transparent dark:border-transparent (?:focus:border-transparent dark:focus:border-transparent )?bg-clip-padding/', $s));

        // The halo is an outline, not a box-shadow: browsers paint an outer box-shadow under a transparent border, which
        // filled the gap. An outline starts at the border's outer edge and follows the corners.
        $this->assertSame(5, substr_count($s, 'outline-[3px] '), 'Fields, editors, the wrappers, Studio fields and wrapper.');
        $this->assertSame(5, substr_count($s, 'outline-offset-0 '));

        $s = self::read('neo/packages/app/settings/theme/inputs.js');
        $this->assertSame(3, substr_count($s, 'web:focus-within:outline-3! web:focus-within:outline-solid! web:focus-within:outline-offset-0! web:focus-within:outline-'), 'Rest, invalid, surface.');
        $this->assertSame(1, substr_count($s, 'web:focus:outline-3! web:focus:outline-solid! web:focus:outline-offset-0! web:focus:outline-ring/25!'), 'Select.');
        $this->assertStringNotContainsString('ring-[3px]', $s);
    }

    /** Shown password text stops before NEO's eye button (36px, 6px in), as the site's input ends at its button. */
    public function testNeoPasswordTextStopsBeforeTheEyeButton(): void
    {
        $this->assertStringContainsString("className={eyeIcon ? 'pr-12' : undefined}", self::read('neo/packages/app/components/form-fields/password.js'));
    }

    public function testSiteFieldsUseTheSameRingWithMoreContrast(): void
    {
        $s = str_replace("\r\n", "\n", self::read('template/css/tailwind.css'));

        // Increase contrast On (html[data-contrast="more"], set by functions.js from localStorage bx-contrast), and the
        // system's "more contrast" while the visitor hasn't turned it Off (data-contrast="less").
        foreach (['html[data-contrast="more"]' => 'ring-gray-500/80', 'html.dark[data-contrast="more"]' => 'ring-gray-500'] as $sHtml => $sRing)
            $this->assertMatchesRegularExpression('/\n    ' . preg_quote($sHtml, '/') . ' :is\([^{]*\):not\(:focus-visible\),\n    ' . preg_quote($sHtml, '/') . ' :is\([^{]*\):not\(:has\(input:focus-visible\)\),\n    ' . preg_quote($sHtml, '/') . ' :is\([^{]*\):not\(:focus-within\) \{\n        @apply ' . preg_quote($sRing, '/') . ';\n    \}/', $s, $sHtml);

        $this->assertMatchesRegularExpression('/@media \(prefers-contrast: more\) \{\n        html:not\(\[data-contrast="less"\]\) :is\([^{]*\{\n            @apply ring-gray-500\/80;\n        \}\n        html\.dark:not\(\[data-contrast="less"\]\) :is\([^{]*\{\n            @apply ring-gray-500;\n        \}\n    \}/', $s);

        // Every field with the soft ring gets the strong one; a focused one keeps its accent edge. A wrapper (password, search)
        // is focused while its input is, not while a button in it is (Show password), as UI SDK's input group.
        $this->assertSame(6, preg_match_all('/html(?:\.dark)?\[data-contrast="more"\] :is\(([^{()]*(?:\([^()]*\)[^{()]*)*)\):not\(:(?:focus-visible|focus-within|has\(input:focus-visible\))\)/', $s, $aMatches));
        $aListed = array_map('trim', explode(',', implode(',', $aMatches[1])));
        foreach (['.bx-switch-track', '.bx-artificer .bx-form-input-text:not(.bx-form-input-autotoken-single)', '.bx-artificer .bx-form-input-autotoken-single', '.bx-artificer .bx-form-input-select', '.bx-artificer .bx-form-input-textarea:not(.bx-form-input-html)', '.bx-artificer .bx-form-input-wrapper-password', '.bx-artificer .bx-search-window-page .bx-search-window-field', '.bx-artificer .bx-form-input-html-editor', '.bx-artificer .bx-form-input-wrapper:has(> .bx-form-input-html-quill)'] as $sField)
            $this->assertContains($sField, $aListed, $sField);
    }
}
