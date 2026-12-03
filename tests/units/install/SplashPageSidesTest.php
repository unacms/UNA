<?php

/**
 * The default guest splash keeps the page's sides, as the centered layouts of the sign-up and login pages do
 * (Artificer general.css, .bx-layout-2-columns-centered > .bx-layout-row): 0, 8px and 32px inside the page's 16px.
 */
class SplashPageSidesTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    private static function splashCode(): string
    {
        foreach (explode("\n", self::read('install/sql/system.sql')) as $sLine)
            if (strpos($sLine, "'sys_site_splash_code'") !== false)
                return str_replace('\r\n', "\n", $sLine);

        self::fail('install/sql/system.sql has no sys_site_splash_code.');
    }

    public function testTheSplashHasTheCenteredLayoutsSides(): void
    {
        $sSplash = self::splashCode();
        $this->assertMatchesRegularExpression('/\.bx-landing-main \{[^}]*\n        padding: 1rem 0;\n    \}/', $sSplash, 'Phones: the page\'s 16px only.');
        $this->assertStringContainsString('.bx-landing-main { padding: 1.5rem 0.5rem; }', $sSplash, 'Tablets: 8px more.');
        $this->assertMatchesRegularExpression('/@media \(min-width: 1024px\) \{\n        \.bx-landing-main \{[^}]*\n            padding: 3rem 2rem;\n        \}/', $sSplash, 'Desktop: 32px more.');

        $sCss = self::read('modules/boonex/artificer/data/template/system/css/general.css');
        $this->assertMatchesRegularExpression('/\.bx-layout-2-columns-centered > \.bx-layout-row \{[^}]*padding: 1rem 0;/', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-layout-2-columns-centered > \.bx-layout-row \{\n        padding: 1\.5rem 0\.5rem;/', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-layout-2-columns-centered > \.bx-layout-row \{\n        flex-direction: row;\n        gap: 3rem;\n        padding: 3rem 2rem;/', $sCss);
    }
}
