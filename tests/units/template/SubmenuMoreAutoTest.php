<?php

/**
 * Horizontal section submenus (menu_main_submenu.html and menu_main_submenu_more_auto.html) always collapse
 * overflowing tabs into a More dropdown via BxDolMenuMoreAuto rather than showing horizontal/vertical scrollbars,
 * support count badges (<bx_if:addon>) in both the bar and the More popup, and never leak a synthetic more-auto
 * trigger into API responses.
 */
class SubmenuMoreAutoTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    private function makeSubmenu(string $sTemplate, array $aItems, string $sObject = 'test_plain_submenu', bool $bAddons = false): BxTemplMenu
    {
        $oMenu = new class ([
            'object' => $sObject,
            'title_public' => '',
            'config_api' => '',
            'persistent' => 0,
            'template' => $sTemplate,
            'menu_items' => $aItems,
        ], BxDolTemplate::getInstance()) extends BxTemplMenu {
            protected function _getMenuAddon($aMenuItem)
            {
                return $aMenuItem['test_addon'] ?? '';
            }
        };

        $oMenu->setDisplayAddons($bAddons);
        return $oMenu;
    }

    private function item(string $sName, string $sTitle, array $aExtra = []): array
    {
        return array_merge([
            'id' => $sName,
            'module' => 'system',
            'name' => $sName,
            'title' => $sTitle,
            'link' => 'page.php?i=' . $sName,
            'onclick' => '',
            'target' => '',
            'icon' => '',
            'addon' => '',
            'submenu_object' => '',
            'visible_for_levels' => BX_DOL_INT_MAX,
            'active' => 1,
            'active_api' => 1,
        ], $aExtra);
    }

    public function testNoScrollbarOverflowRuleOnMainSubmenuBar(): void
    {
        foreach ([
            'modules/boonex/artificer/data/template/system/css/general.css',
            'template/css/general.css',
        ] as $sFile) {
            $sCss = self::read($sFile);
            $this->assertDoesNotMatchRegularExpression('/\.bx-menu-main-bar[^{]*\{[^}]*overflow-x:\s*auto/', $sCss, $sFile . ': main submenu bar must collapse into More, not scroll.');
        }
    }

    public function testSubmenuTemplatesRenderMoreAutoAndAddons(): void
    {
        $aTemplates = [
            'modules/boonex/artificer/data/template/system/menu_main_submenu.html',
            'modules/boonex/artificer/data/template/system/menu_main_submenu_more_auto.html',
            'template/menu_main_submenu.html',
            'template/menu_main_submenu_more_auto.html',
            'modules/boonex/lucid/data/template/system/menu_main_submenu.html',
            'modules/boonex/lucid/data/template/system/menu_main_submenu_more_auto.html',
            'modules/base/profile/template/menu_main_submenu.html',
        ];

        foreach ($aTemplates as $sFile) {
            $s = self::read($sFile);
            $this->assertStringContainsString('id="__html_id__"', $s, $sFile);
            $this->assertStringContainsString('<bx_if:show_more_auto_class> bx-menu-more-auto</bx_if:show_more_auto_class>', $s, $sFile);
            $this->assertStringContainsString('bx-menu-item bx-menu-item-__name__', $s, $sFile);
            $this->assertStringContainsString('<bx_if:addon>', $s, $sFile);
            $this->assertStringContainsString('__popup__', $s, $sFile);
            $this->assertStringContainsString('__js_code__', $s, $sFile);
        }
    }

    public function testSubmenuCssStylesActiveMoreAndPopupAddonsAndReveal(): void
    {
        foreach ([
            'modules/boonex/artificer/data/template/system/css/menu.css',
            'template/css/menu.css',
        ] as $sFile) {
            $sCss = self::read($sFile);
            $this->assertStringContainsString('.bx-menu-main-submenu.bx-menu-more-auto:not(.bx-mma-ready)', $sCss, $sFile);
            $this->assertStringContainsString('.bx-mma-has-active', $sCss, $sFile);
            $this->assertStringContainsString('.bx-menu-addon', $sCss, $sFile);
        }
    }

    public function testUninitializedMenusCanScrollWithoutWaitingForTheReveal(): void
    {
        $sRow = preg_quote('.bx-menu-more-auto-wrapper > ul.bx-menu-more-auto:not(.bx-mma-ready)', '~');
        foreach (['template/css/menu.css', 'modules/boonex/artificer/data/template/system/css/menu.css'] as $sFile) {
            $sCss = self::read($sFile);
            $this->assertMatchesRegularExpression('~' . $sRow . '\s*\{[^}]*overflow-x:\s*auto~', $sCss);
            $sHeader = $sFile === 'template/css/menu.css' ? '' : preg_quote('#bx-toolbar .bx-menu-main.bx-menu-more-auto:not(.bx-mma-ready),', '~') . '\s*';
            $this->assertMatchesRegularExpression('~@media\s*\(scripting: none\)\s*\{\s*' . $sHeader . $sRow . '\s*\{[^}]*opacity:\s*1;[^}]*animation:\s*none~', $sCss);
            if ($sHeader !== '')
                $this->assertMatchesRegularExpression('~animation:\s*bx-mma-reveal[^}]*\}\s*@media\s*\(scripting: none\)~', $sCss);
        }
    }

    public function testMoreAutoJsSyncsActiveMoreIndicatorAndReleasesObservers(): void
    {
        $sJs = self::read('inc/js/classes/BxDolMenuMoreAuto.js');
        $this->assertStringContainsString('_syncActiveMore', $sJs);
        $this->assertStringContainsString('bx-mma-has-active', $sJs);
        $this->assertStringContainsString('MutationObserver', $sJs);
        $this->assertStringContainsString('this._oMutationObserver.disconnect()', $sJs);
    }

    public function testPlainSubmenuSynthesizesMoreAutoWithAddonsAndPopup(): void
    {
        $oMenu = $this->makeSubmenu('menu_main_submenu.html', [
            $this->item('friends', 'Friends', ['test_addon' => '5']),
            $this->item('followers', 'Followers', ['test_addon' => '9']),
        ], 'test_plain_submenu', true);

        $this->assertTrue($oMenu->isMoreAuto());

        $sHtml = $oMenu->getCode();
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-more-auto-wrapper'), 'Wrapped once in menu_more_auto.html.');
        $this->assertStringContainsString('id="test-plain-submenu"', $sHtml);
        $this->assertStringContainsString('bx-menu-main-submenu bx-menu-more-auto', $sHtml);
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-item-more-auto'), 'Synthesizes exactly one More trigger.');
        $this->assertStringContainsString('aria-haspopup="dialog"', $sHtml);
        $this->assertStringContainsString('aria-controls="test-plain-submenu-ma-popup"', $sHtml);
        $this->assertStringContainsString('id="test-plain-submenu-ma-popup"', $sHtml);
        $this->assertStringContainsString('bx-menu-submenu-more-auto', $sHtml);
        $this->assertStringContainsString('new BxDolMenuMoreAuto(', $sHtml);
        $this->assertStringContainsString('bx-menu-addon', $sHtml);
        $this->assertStringContainsString('>5<', $sHtml);
        $this->assertStringContainsString('>9<', $sHtml);
    }

    public function testExplicitMoreAutoItemIsNotDuplicated(): void
    {
        $oMenu = $this->makeSubmenu('menu_main_submenu_more_auto.html', [
            $this->item('tab-one', 'Tab One', ['test_addon' => '3']),
            $this->item('more-auto', 'More', ['link' => 'javascript:void(0)', 'active_api' => 0]),
        ], 'test_explicit_more', true);

        $sHtml = $oMenu->getCode();
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-item-more-auto'));
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-more-auto-wrapper'));
        $this->assertStringContainsString('>3<', $sHtml, 'menu_main_submenu_more_auto.html renders addon badges too.');
    }

    public function testEmptySubmenuDoesNotRenderBogusMoreAuto(): void
    {
        $oMenu = $this->makeSubmenu('menu_main_submenu.html', [
            $this->item('hidden', 'Hidden', ['active' => 0]),
        ], 'test_empty_submenu');

        $this->assertSame([], $oMenu->getMenuItems());
        $this->assertSame('', $oMenu->getCode());
    }

    public function testSubmenuApiNeverLeaksSyntheticMoreAuto(): void
    {
        $oMenu = $this->makeSubmenu('menu_main_submenu.html', [
            $this->item('friends', 'Friends'),
            $this->item('followers', 'Followers'),
        ], 'test_api_submenu');

        // Even when called on a non-API instance, getCodeAPI() must not include synthetic more-auto.
        $aApi = $oMenu->getCodeAPI();
        $this->assertSame(['friends', 'followers'], array_column($aApi['items'], 'name'));

        // With _bIsApi = true (the real api.php path), getCodeAPI() and getMenuItemsForApps() stay clean.
        $oApiMenu = clone $oMenu;
        (new ReflectionProperty(BxDolMenu::class, '_bIsApi'))->setValue($oApiMenu, true);
        $this->assertFalse($oApiMenu->isMoreAuto());
        $this->assertSame(['friends', 'followers'], array_column($oApiMenu->getCodeAPI()['items'], 'name'));
        $this->assertSame(['friends', 'followers'], array_column($oMenu->getMenuItemsForApps(), 'name'));
        $this->assertSame(['friends', 'followers'], $oMenu->getMenuItemsNames());
    }

    public function testNonSubmenuDoesNotSynthesizeMoreAuto(): void
    {
        $oMenu = $this->makeSubmenu('menu_vertical.html', [
            $this->item('one', 'One'),
            $this->item('two', 'Two'),
        ], 'test_vertical_menu');

        $this->assertFalse($oMenu->isMoreAuto());
        $sHtml = $oMenu->getCode();
        $this->assertStringNotContainsString('bx-menu-more-auto', $sHtml);
        $this->assertStringNotContainsString('bx-menu-item-more-auto', $sHtml);
    }
}
