<?php

/**
 * A visitor who asks the system for less motion, or turns Reduce motion on in the Accessibility menu, gets it on the
 * whole page: one rule in the site's common.css (the base template's and Artificer's own copy) ends transitions and
 * animations at once, apart from the loading indicators, and functions.js turns jQuery's animations off with the
 * same setting.
 */
class ReducedMotionTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public static function stylesheets(): array
    {
        return [
            'base' => ['template/css/common.css'],
            'Artificer' => ['modules/boonex/artificer/data/template/system/css/common.css'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheets')]
    public function testOneRuleEndsMotionOnTheWholePage(string $sPath): void
    {
        $s = self::read($sPath);
        $this->assertSame(1, preg_match('/@media \(prefers-reduced-motion: reduce\) \{\s*html:not\(\[data-motion="full"\]\) \*:not\(\.bx-loading-ajax\)[^{]*\{([^}]*)\}\s*\}/s', $s, $aMatch), $sPath);

        foreach (['transition-duration: 0.01ms !important;', 'animation-duration: 0.01ms !important;', 'animation-iteration-count: 1 !important;'] as $sDeclaration)
            $this->assertStringContainsString($sDeclaration, $aMatch[1]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheets')]
    public function testReduceMotionInTheMenuEndsItToo(string $sPath): void
    {
        $s = self::read($sPath);
        $sNot = '*:not(.bx-loading-ajax):not(.bx-loading-ajax *):not(.bx-loading-ajax-btn):not(.bx-loading-ajax-btn *)';
        $this->assertSame(1, preg_match('/\n' . preg_quote('html[data-motion="reduce"] ' . $sNot . ',', '/') . '\n' . preg_quote('html[data-motion="reduce"] ' . $sNot . '::before,', '/') . '\n' . preg_quote('html[data-motion="reduce"] ' . $sNot . '::after {', '/') . '([^}]*)\}/', $s, $aMatch), $sPath);

        foreach (['transition-duration: 0.01ms !important;', 'animation-duration: 0.01ms !important;', 'animation-iteration-count: 1 !important;'] as $sDeclaration)
            $this->assertStringContainsString($sDeclaration, $aMatch[1]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheets')]
    public function testLoadingIndicatorsAreLeftOut(string $sPath): void
    {
        $s = self::read($sPath);

        $this->assertStringContainsString('*:not(.bx-loading-ajax):not(.bx-loading-ajax *):not(.bx-loading-ajax-btn):not(.bx-loading-ajax-btn *),', $s);
    }

    public function testEveryReducedMotionRuleFollowsTheSetting(): void
    {
        // Reduce motion off (data-motion="full") wins over the system's setting, and on (reduce) does what it does, in every
        // stylesheet: a rule for prefers-reduced-motion names data-motion too.
        $sRoot = __DIR__ . '/../../../';
        $aFiles = array_merge(glob($sRoot . 'template/css/*.css'), glob($sRoot . 'modules/*/*/template/css/*.css'), glob($sRoot . 'modules/*/*/data/template/*/css/*.css'));
        $iChecked = 0;
        foreach ($aFiles as $sFile) {
            if (preg_match('/\\.min\\.css$|tailwind\\.max\\.css$/', $sFile))
                continue;
            $s = str_replace("\r\n", "\n", (string)file_get_contents($sFile));
            if (!preg_match_all('/@media[^{]*\\(prefers-reduced-motion: (?:reduce|no-preference)\\)[^{]*\\{/', $s, $aMatches, PREG_OFFSET_CAPTURE))
                continue;
            foreach ($aMatches[0] as [$sHead, $iPos]) {
                $iDepth = 1;
                $i = $iPos + strlen($sHead);
                for (; $iDepth > 0 && $i < strlen($s); $i++)
                    $iDepth += ($s[$i] === '{') - ($s[$i] === '}');
                $this->assertStringContainsString('data-motion', substr($s, $iPos, $i - $iPos), substr($sFile, strlen($sRoot)) . ': a rule for prefers-reduced-motion ignores the Reduce motion setting.');
                $iChecked++;
            }
        }
        $this->assertGreaterThan(15, $iChecked);
    }

    public function testJqueryAnimationsFollowTheSetting(): void
    {
        $s = self::read('inc/js/functions.js');

        $this->assertStringContainsString('function bx_reduced_motion_sync()', $s);
        $this->assertStringContainsString('jQuery.fx.off = bx_prefers_reduced_motion();', $s);
        $this->assertStringContainsString("window.matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', bx_reduced_motion_sync);", $s, 'It follows the setting when it changes.');
    }

    public function testScriptsAskOneHelper(): void
    {
        // Reduce motion (data-motion on <html>) or the system's setting: one answer for every script.
        $s = self::read('inc/js/functions.js');
        $this->assertStringContainsString("function bx_prefers_reduced_motion()\n{\n    var sMotion = document.documentElement.dataset.motion;\n    if(sMotion == 'reduce' || sMotion == 'full')\n        return sMotion == 'reduce';\n\n    return !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;\n}", $s, 'Reduce motion off (full) wins over the system\'s setting.');
        $this->assertSame(3, substr_count($s, "'(prefers-reduced-motion: reduce)'"), 'The helper and two listeners (jQuery, the menu\'s switch); the other scripts call the helper.');

        $this->assertStringContainsString('bx_prefers_reduced_motion()', self::read('inc/js/classes/BxDolMenuMoreAuto.js'));
    }
}
