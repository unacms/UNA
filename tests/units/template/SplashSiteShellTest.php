<?php

/**
 * The site's splash (splash.php) is drawn in the guests' page shell, between the site's header and footer. So the
 * default splash code (install SQL) has no header, footer or <main> of its own, and one <h1>; splash.php asks for no
 * bare page and tells the shell when the code has the page's heading.
 */
class SplashSiteShellTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return $s;
    }

    /** Increase contrast moves the splash's text a step; the rules go in before the illustration's. */
    private const CONTRAST_ANCHOR = '    .bx-landing-art {';

    private static function contrastRules(): string
    {
        $s = self::defaultCode();
        $i = strpos($s, '    /* Increase contrast');
        if ($i === false)
            self::fail('The default splash has no Increase contrast rules.');

        return substr($s, $i, strpos($s, self::CONTRAST_ANCHOR) - $i);
    }

    private static function defaultCode(): string
    {
        if (!preg_match("/\\(@iCategoryId, 'sys_site_splash_code', '', '(.*)', 'text', '', '', '', \\d+\\),/", self::read('install/sql/system.sql'), $aMatch))
            self::fail('The default splash code is not in install SQL.');

        return str_replace(['\r\n', "\\'"], ["\n", "'"], $aMatch[1]);
    }

    public function testDefaultCodeHasNoHeaderFooterOrMainOfItsOwn(): void
    {
        $s = self::defaultCode();

        $this->assertDoesNotMatchRegularExpression('/<(header|footer|main)\b/', $s);
        $this->assertDoesNotMatchRegularExpression('/<[^>]*data-site-only/', $s, 'No element is for the site only.');
        $this->assertStringNotContainsString('bx-landing-header', $s);
        $this->assertStringNotContainsString('bx-landing-footer', $s);
    }

    public function testDefaultCodeHasThePagesHeadingAndTheSignInForm(): void
    {
        $s = self::defaultCode();

        $this->assertSame(1, preg_match_all('/<h1\b/', $s));
        $this->assertStringContainsString('__login_form_in_box__', $s);
        $this->assertStringContainsString('__illustration__', $s);
    }

    public function testDefaultCodeFillsTheFirstScreenUnderTheHeader(): void
    {
        $s = self::defaultCode();

        $this->assertStringContainsString('min-height: calc(100dvh - 4rem);', $s);
        $this->assertDoesNotMatchRegularExpression('/min-height: 100vh;/', $s);
    }

    public function testSplashPageUsesTheGuestsShell(): void
    {
        $s = self::read('splash.php');

        $this->assertStringNotContainsString('BX_PAGE_TYPE_DEFAULT_WO_HF', $s, 'A bare page has no site header or footer.');
        $this->assertStringContainsString('BxDolCover::getInstance()->setPageHasHeading();', $s);
    }

    /**
     * Increase contrast moves the splash's text a step (the setting, else the system's), in light and dark, as the
     * site's gray text and NEO's tokens do.
     */
    public function testDefaultCodeMovesTheTextAStepWithIncreaseContrast(): void
    {
        $sRules = self::contrastRules();
        $this->assertStringContainsString("[data-contrast=\"more\"] .bx-landing {\n        --bx-landing-text: #27272a;", $sRules, 'gray-600 to gray-800, as the site\'s text.');
        $this->assertStringContainsString("[data-contrast=\"more\"]:is(.dark, [data-theme=\"dark\"]) .bx-landing {", $sRules);
        $this->assertStringContainsString('--bx-landing-text: #e4e4e7;', $sRules, 'Dark: gray-400 to gray-200.');
        $this->assertStringContainsString(':root:not([data-contrast="less"]) .bx-landing {', $sRules, 'The system setting unless it is turned off.');
        $this->assertSame(1, substr_count(self::defaultCode(), self::CONTRAST_ANCHOR));
    }
}
