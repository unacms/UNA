<?php

/**
 * The language switcher popup shows each language's code as a glyph from xymbols (plugins_public/xymbols, built by
 * `build:xymbols` from the npm package NEO uses for its switcher), in the row's icon circle.
 */
class BxBaseMenuSwitchLanguageTest extends BxDolTestCase
{
    private function glyph(string $sName): string
    {
        $oMenu = (new ReflectionClass('BxTemplMenuSwitchLanguage'))->newInstanceWithoutConstructor();
        $oMethod = new ReflectionMethod($oMenu, 'getLanguageGlyph');
        return $oMethod->invoke($oMenu, $sName);
    }

    public function testLanguagesWithAGlyphGetItsSvg(): void
    {
        if (!file_exists(BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'xymbols/locales/en.svg'))
            $this->markTestSkipped('plugins_public/xymbols is not built (yarn build:xymbols).');

        $this->assertStringContainsString('xymbol-locale-en', $this->glyph('en'));
        $this->assertStringContainsString('stroke="currentColor"', $this->glyph('en'), 'The glyph takes the row\'s text colour, like a Lucide icon.');
        $this->assertStringContainsString('xymbol-locale-pt', $this->glyph('pt-BR'), 'A region subtag is dropped.');
        $this->assertStringContainsString('xymbol-locale-no', $this->glyph('nb'), 'Norwegian Bokmål is "NO".');
    }

    public function testOtherNamesGetNoGlyph(): void
    {
        $this->assertSame('', $this->glyph('xx'), 'xymbols has no glyph for it: the row keeps the flag.');
        $this->assertSame('', $this->glyph('../en'), 'Only a plain language code reaches the file system.');
        $this->assertSame('', $this->glyph(''));
    }

    public function testSystemUsesBrowserLanguageWithoutChangingPreferenceDuringLookup(): void
    {
        $oLanguages = BxDolLanguages::getInstance();
        $aLanguages = BxDolLanguagesQuery::getInstance()->getSwitcherLanguages();
        if(count($aLanguages) < 2)
            $this->markTestSkipped('Needs two installed languages.');

        [$sSaved, $sBrowser] = array_keys($aLanguages);
        $aPrior = [$_GET, $_POST, $_COOKIE, $_SERVER];
        try {
            unset($_GET['lang'], $_POST['lang']);
            $_COOKIE['lang'] = $sSaved;
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] = $sBrowser . ',' . $sSaved . ';q=0.8';
            $this->assertSame($sSaved, $oLanguages->getCurrentLangName(false));
            $this->assertSame($sBrowser, $oLanguages->getSystemLangName());

            $_GET['lang'] = 'auto';
            $this->assertSame($sBrowser, $oLanguages->getCurrentLangName(false));
            $this->assertSame($sSaved, $_COOKIE['lang']);
            unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
            $this->assertSame(getParam('lang_default'), $oLanguages->getSystemLangName());
        }
        finally {
            [$_GET, $_POST, $_COOKIE, $_SERVER] = $aPrior;
            $oLanguages->getCurrentLangName(false);
        }
    }

    public function testGuestPopupFollowsSystemAndKeepsCustomTitles(): void
    {
        $aLanguages = BxDolLanguagesQuery::getInstance()->getSwitcherLanguages();
        if(count($aLanguages) < 2)
            $this->markTestSkipped('Needs two installed languages.');

        [$sFirst, $sSecond] = array_keys($aLanguages);
        $sOption = $aLanguages[$sSecond]['module'] . '_switcher_title';
        $sOriginal = getParam($sOption);
        $aPrior = [$_GET, $_POST, $_COOKIE, $_SERVER];
        try {
            unset($_GET['lang'], $_POST['lang'], $_COOKIE['lang']);
            $_SERVER['HTTP_REFERER'] = BX_DOL_URL_ROOT . '?section=example';
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] = $sFirst;
            $oMenu = BxDolMenu::getObjectInstance('sys_switch_language_popup');
            setParam($sOption, $aLanguages[$sSecond]['Title']);
            $aItems = array_column($oMenu->getMenuItems(), null, 'name');
            $this->assertSame('lang-auto', array_key_first($aItems));
            $this->assertStringContainsString('aria-current="true"', $aItems['lang-auto']['attrs']);
            $this->assertStringContainsString(mb_strtoupper($sFirst), $aItems['lang-auto']['title']);
            $this->assertStringContainsString('lang=auto', $aItems['lang-auto']['link']);
            $this->assertStringContainsString('section=example', $aItems['lang-auto']['link']);
            $sName = $aLanguages[$sSecond]['native_title'] ?: $aLanguages[$sSecond]['Title'];
            $this->assertStringContainsString(htmlspecialchars($sName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), $aItems['lang-' . $sSecond]['title']);

            $_COOKIE['lang'] = $sSecond;
            setParam($sOption, 'Custom & <Local>');
            $aItems = array_column($oMenu->getMenuItems(), null, 'name');
            $this->assertStringContainsString('aria-current="true"', $aItems['lang-' . $sSecond]['attrs']);
            $this->assertStringNotContainsString('aria-current', $aItems['lang-auto']['attrs']);
            $this->assertStringContainsString('Custom &amp; &lt;Local&gt;', $aItems['lang-' . $sSecond]['title']);
        }
        finally {
            setParam($sOption, $sOriginal);
            [$_GET, $_POST, $_COOKIE, $_SERVER] = $aPrior;
            BxDolLanguages::getInstance()->getCurrentLangName(false);
        }
    }
}
