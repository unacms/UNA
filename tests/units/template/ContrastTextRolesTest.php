<?php

/**
 * Increase contrast moves text, placeholders, borders, accent text, focus rings and the primary button a step or two
 * towards black on a light page and towards white on a dark one, on UNA's site and in NEO.
 *
 * UNA: those utilities read variables of their own (tailwind.config.js `roleScale`), which are the gray and accent scales
 * by default (template/css/tailwind.css), so the standard look doesn't change, and a table per scheme moves them for
 * html[data-contrast="more"] and for prefers-contrast: more unless data-contrast="less".
 * NEO: each moved token has a `-more` value in both schemes (palette-schemes.css), swapped in by scheme-contrast-more on
 * the web (global.css) and by NativeContrastScope on native (lib/native-contrast.tsx).
 */
class ContrastTextRolesTest extends BxDolTestCase
{
    private const GRAY = [50 => '250 250 252', 100 => '244 244 245', 200 => '228 228 231', 300 => '212 212 216', 400 => '161 161 170', 500 => '113 113 122', 600 => '82 82 91', 700 => '63 63 70', 800 => '39 39 42', 900 => '24 24 27', 950 => '10 10 12'];

    private const NEO_TOKENS = ['foreground', 'card-foreground', 'popover-foreground', 'secondary-foreground', 'muted-foreground', 'button-foreground', 'button-foreground-hover', 'segment-foreground', 'accent-foreground', 'primary', 'primary-hover', 'primary-pressed', 'ring', 'border', 'control-edge', 'label-foreground'];

    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testUnaRoleVariablesDefaultToTheScales(): void
    {
        $sConfig = self::read('tailwind.config.js');
        $sFull = self::read('tailwind.config.full.js');
        foreach (["textColor: { gray: roleScale('text-gray', GRAY_STEPS), blue: roleScale('text-blue', BLUE_STEPS) }", "placeholderColor: { gray: roleScale('placeholder-gray', GRAY_STEPS) }", "borderColor: { gray: roleScale('border-gray', GRAY_STEPS) }", "divideColor: { gray: roleScale('border-gray', GRAY_STEPS) }", "ringColor: { blue: roleScale('ring-blue', BLUE_STEPS) }"] as $sLine)
            foreach (['tailwind.config.js' => $sConfig, 'tailwind.config.full.js' => $sFull] as $sFile => $s)
                $this->assertStringContainsString($sLine, $s, $sFile . ' (tailwind.max.css is built from the full one).');

        // The config's grays, as "r g b": the variables' defaults must be the same, or the standard look changes.
        $this->assertSame(11, preg_match_all("/\n\s+(\d+): '#([0-9a-f]{6})',/", substr($sConfig, strpos($sConfig, 'gray: {', strpos($sConfig, 'colors: {'))), $aMatches, PREG_SET_ORDER));
        $s = self::read('template/css/tailwind.css');
        foreach (array_slice($aMatches, 0, 11) as [, $sStep, $sHex]) {
            $sRgb = implode(' ', array_map('hexdec', str_split($sHex, 2)));
            $this->assertSame(self::GRAY[(int)$sStep], $sRgb);
            foreach (['text-gray', 'placeholder-gray', 'border-gray'] as $sRole)
                $this->assertStringContainsString("        --bx-$sRole-$sStep: $sRgb;\n", $s, "--bx-$sRole-$sStep is gray-$sStep by default.");
            foreach (['text-blue', 'ring-blue'] as $sRole)
                $this->assertStringContainsString("        --bx-$sRole-$sStep: var(--bx-accent-$sStep);\n", $s);
        }
    }

    public function testUnaMovesTheRolesWithMoreContrast(): void
    {
        $s = self::read('template/css/tailwind.css');
        $aBlocks = [
            'light' => ['html[data-contrast="more"]:not(.dark) {', 'html:not([data-contrast="less"]):not(.dark) {'],
            'dark' => ['html.dark[data-contrast="more"] {', 'html.dark:not([data-contrast="less"]) {'],
        ];
        $aExpected = [
            'light' => ['--bx-text-gray-600: ' . self::GRAY[800], '--bx-text-gray-800: ' . self::GRAY[950], '--bx-placeholder-gray-600: ' . self::GRAY[700], '--bx-border-gray-200: ' . self::GRAY[400], '--bx-text-blue-700: var(--bx-accent-800)', '--bx-ring-blue-600: var(--bx-accent-700)'],
            'dark' => ['--bx-text-gray-400: ' . self::GRAY[200], '--bx-text-gray-200: ' . self::GRAY[50], '--bx-placeholder-gray-400: ' . self::GRAY[300], '--bx-border-gray-700: ' . self::GRAY[600], '--bx-text-blue-300: var(--bx-accent-200)', '--bx-ring-blue-400: var(--bx-accent-300)'],
        ];
        foreach ($aBlocks as $sScheme => $aSelectors) {
            foreach ($aSelectors as $sSelector) {
                $i = strpos($s, $sSelector);
                $this->assertNotFalse($i, $sSelector);
                $sBlock = substr($s, $i, strpos($s, '}', $i) - $i);
                foreach ($aExpected[$sScheme] as $sDeclaration)
                    $this->assertStringContainsString($sDeclaration . ';', $sBlock, "$sSelector: $sDeclaration");
                // The other side of the scale stays: light text on a dark chip in light mode, and the reverse.
                $this->assertStringNotContainsString($sScheme == 'light' ? '--bx-text-gray-300:' : '--bx-text-gray-600:', $sBlock);
            }
        }

        // Light only: in dark a darker fill would take checked marks under 3:1 on the page (NEO's --primary-more is the same).
        foreach (['html[data-contrast="more"]:not(.dark) .bx-btn.bx-btn-primary {', 'html:not([data-contrast="less"]):not(.dark) .bx-btn.bx-btn-primary {'] as $sSelector)
            $this->assertStringContainsString($sSelector, $s);
    }

    public function testControlEdgesKeepThreeToOneOnMutedFills(): void
    {
        // An unchecked checkbox or radio is 3:1 or more against cards, the page and muted fills: neutral-500 in light,
        // 400 in dark (500 is 2.2:1 on a dark muted fill). The field ring keeps control-border (neutral-500).
        $s = self::read('neo/packages/app/design/styles/palette-schemes.css');
        $this->assertStringContainsString("    --control-edge: var(--neutral-500);\n", $s);
        $this->assertStringContainsString("    --control-edge: var(--neutral-400);\n", $s);
        $sInputs = self::read('neo/packages/app/settings/theme/inputs.js');
        $this->assertStringContainsString("'border border-control-edge'", $sInputs);
        $this->assertStringContainsString('border-2 border-control-edge bg-transparent', $sInputs);
        $this->assertStringContainsString('border-2 border-control-edge bg-transparent', self::read('neo/packages/app/ui/atoms/radiobutton.tsx'));
        $this->assertStringContainsString('@apply border-2 border-gray-500 dark:border-gray-400 focus:border-blue-600', self::read('template/css/tailwind.css'));
    }

    public function testFieldsKeepTheirPlaceholderRole(): void
    {
        // placeholder:text-* reads the text variables, so a placeholder would turn as dark as the value: fields use placeholder-*.
        foreach (['template/css/tailwind.css', 'template/search_window.html'] as $sPath)
            $this->assertStringNotContainsString('placeholder:text-gray-', self::read($sPath), $sPath);
    }

    public function testNeoHasAnIncreasedValueForEachToken(): void
    {
        $s = self::read('neo/packages/app/design/styles/palette-schemes.css');
        foreach (['scheme-tokens-light', 'scheme-tokens-dark'] as $sScheme) {
            $i = strpos($s, "@utility $sScheme {");
            $sBlock = substr($s, $i, strpos($s, "\n}", $i) - $i);
            foreach (self::NEO_TOKENS as $sToken)
                $this->assertMatchesRegularExpression('/\n    --' . preg_quote($sToken, '/') . '-more: var\(--[a-z]+(-\d+)?\);/', $sBlock, "$sScheme declares --$sToken-more.");
            // The field ring and the checkboxes keep control-border.
            $this->assertStringNotContainsString('--control-border-more', $sBlock);
        }

        $i = strpos($s, '@utility scheme-contrast-more {');
        $sSwap = substr($s, $i, strpos($s, "\n}", $i) + 1 - $i);
        foreach (self::NEO_TOKENS as $sToken)
            $this->assertStringContainsString("    --$sToken: var(--$sToken-more);\n", $sSwap);

        $sGlobal = self::read('neo/packages/app/design/styles/global.css');
        $this->assertStringContainsString(":root[data-contrast='more'],\n:root[data-contrast='more'] :is(.light, .dark) {\n    @apply scheme-contrast-more;", $sGlobal);
        $this->assertStringContainsString("    :root:not([data-contrast='less']),\n    :root:not([data-contrast='less']) :is(.light, .dark) {\n        @apply scheme-contrast-more;", $sGlobal);

        // Native reads each `-more` theme colour by its full name (Tailwind declares only named ones) and scopes it.
        $sTheme = self::read('neo/packages/app/design/styles/theme.css');
        $sNative = self::read('neo/packages/app/lib/native-contrast.tsx');
        foreach (self::NEO_TOKENS as $sToken) {
            $this->assertStringContainsString("    --color-$sToken-more: rgb(var(--$sToken-more));", $sTheme);
            $this->assertStringContainsString("['--color-$sToken-more', '--$sToken'", $sNative);
        }
        $this->assertStringContainsString('<NativeContrastScope>', self::read('neo/apps/expo/app/(tabs)/_layout.js'));
        $this->assertStringContainsString('return <ScopedVariables variables={variables}>{children}</ScopedVariables>;', $sNative, 'One element whatever the setting: no remount of the app.');
        $this->assertStringNotContainsString('return <>{children}</>', $sNative);
    }
}
