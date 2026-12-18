<?php

/**
 * Icons and buttons that RC5 testing found broken: an embed page (page_22.html, polls shown in a frame) had no icon
 * set code, the location field's status icon stood on a line of its own, and a meta button in a thin column card
 * (Guest follow's "Follow anonymously") was cut to the width of the card's own buttons.
 */
class EmbedPageAndLayoutIconsTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testEmbedPageDrawsItsIcons(): void
    {
        $s = self::read('template/page_22.html');

        $iMain = strpos($s, '__page_main_code__');
        $iCode = strpos($s, '__iconset_code__');
        $this->assertNotFalse($iCode, 'The embed page carries the icon set code.');
        $this->assertGreaterThan($iMain, $iCode, 'The code comes after the content it draws.');
        $this->assertLessThan(strpos($s, '</body>'), $iCode);
        $this->assertStringNotContainsString('injection_footer', $s, 'No footer injections (trackers, chat widgets) in a frame.');
    }

    public function testIconsetCodeKeyIsTheIconsetCode(): void
    {
        $oIconset = BxDolIconset::getObjectInstance();
        $this->assertNotEmpty($oIconset);

        $mixedCode = $oIconset->getCode();
        $this->assertSame($mixedCode !== false ? $mixedCode : '', BxDolTemplate::getInstance()->parseSystemKey('iconset_code'));
    }

    public function testLucideCodeIsWhatTheKeyGives(): void
    {
        $oIconset = BxDolIconset::getObjectInstance('sys_lucide');
        $this->assertInstanceOf(BxBaseIconsetLucide::class, $oIconset);
        $this->assertStringContainsString('window.bx_iconset_init_lucide = function()', $oIconset->getCode());
    }

    /**
     * Artificer's forms.css does not import the base one, so both carry the rule.
     */
    public static function formStylesheets(): array
    {
        return [
            'base' => ['template/css/forms.css'],
            'artificer' => ['modules/boonex/artificer/data/template/system/css/forms.css'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('formStylesheets')]
    public function testLocationStatusIconStaysInItsLine(string $sPath): void
    {
        $s = self::read($sPath);

        $this->assertSame(1, preg_match('/\.bx-form-input-location-status svg\.sys-icon \{([^}]*)\}/', $s, $aMatch));
        $this->assertStringContainsString('display: inline-block;', $aMatch[1]);
        $this->assertStringContainsString('vertical-align: middle;', $aMatch[1]);
    }

    public function testThinCardMetaButtonIsNotCutToTheCardButtonWidth(): void
    {
        $s = self::read('modules/base/profile/template/css/unit_card.css');
        $sItem = '.bx-base-pofile-card-info .bx-base-general-unit-meta li.bx-menu-item:not(.bx-menu-item-button)';

        $this->assertSame(1, preg_match('/' . preg_quote($sItem, '/') . ' \{([^}]*)\}/', $s, $aMatch));
        $this->assertStringContainsString('min-width: 0;', $aMatch[1], 'The item can be narrower than its label.');

        $this->assertSame(1, preg_match('/' . preg_quote($sItem . ' .bx-btn', '/') . ' \{([^}]*)\}/', $s, $aMatch));
        $this->assertStringContainsString('max-width: 100%;', $aMatch[1]);
        $this->assertStringContainsString('text-overflow: ellipsis;', $aMatch[1]);
        $this->assertStringContainsString('display: inline-block;', $aMatch[1], 'An ellipsis needs a block, not a flex box.');
    }
}
