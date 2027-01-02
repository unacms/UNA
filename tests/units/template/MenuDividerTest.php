<?php

class MenuDividerTest extends BxDolTestCase
{
    private function menu(array $aRows, string $sTemplate = 'menu_vertical.html'): BxTemplMenu
    {
        $aItems = [];
        foreach ($aRows as $sName => $aFields) {
            $aItems[$sName] = $aFields + [
                'name' => $sName, 'id' => count($aItems) + 1, 'module' => 'custom',
                'title' => $sName, 'link' => 'page.php?i=' . $sName,
                'onclick' => '', 'target' => '', 'icon' => '', 'addon' => '',
                'submenu_object' => '', 'active' => 1, 'active_api' => 1,
            ];
        }

        return new BxTemplMenu([
            'object' => 'test_dividers', 'template' => $sTemplate, 'menu_items' => $aItems,
            'title_public' => '', 'config_api' => '', 'persistent' => 0,
        ], BxDolTemplate::getInstance());
    }

    public function testOnlyBetweenVisibleLinks(): void
    {
        $aDivider = ['is_divider' => 1, 'link' => '', 'title' => 'Divider'];
        foreach (['menu_vertical.html' => 'horizontal', 'menu_horizontal.html' => 'vertical'] as $sTemplate => $sAxis) {
            // Warm the same list template without a divider before rendering it with one.
            $sPlain = $this->menu(['first' => [], 'last' => []], $sTemplate)->getCode();
            $this->assertStringNotContainsString('class="bx-menu-divider"', $sPlain);
            $oMenu = $this->menu([
                'start' => $aDivider, 'first' => [], 'middle' => $aDivider,
                'hidden' => ['active' => 0], 'again' => $aDivider,
                'last' => [], 'end' => $aDivider,
            ], $sTemplate);

            $this->assertSame(['first', 'last'], $oMenu->getMenuItemsNames());
            $this->assertFalse($oMenu->getMenuItem('middle'));
            $sHtml = $oMenu->getCode();
            $this->assertSame(1, substr_count($sHtml, 'class="bx-menu-divider"'), $sTemplate);
            $this->assertStringContainsString('aria-orientation="' . $sAxis . '"', $sHtml);
            $oDocument = new DOMDocument();
            $this->assertTrue($oDocument->loadHTML($sHtml, LIBXML_NOERROR | LIBXML_NOWARNING));
            $oPath = new DOMXPath($oDocument);
            $this->assertSame(1, $oPath->query('//ul/li[@role="presentation" and not(@tabindex)]/hr[@aria-orientation and not(@tabindex)]')->length);
            $this->assertSame(2, substr_count($sHtml, '<a '));
            $this->assertStringNotContainsString('Divider', $sHtml);
            $this->assertMatchesRegularExpression('/first.*class="bx-menu-divider".*last/s', $sHtml);
        }
    }

    public function testMoreTriggerCannotHaveATrailingDivider(): void
    {
        $oMenu = $this->menu(['one' => [], 'break' => ['is_divider' => 1], BX_DEF_MENU_ITEM_MORE_AUTO => []]);
        $this->assertStringNotContainsString('class="bx-menu-divider"', $oMenu->getCode());
    }

    public function testDisabledAndRestrictedDividersDoNotSplitLinks(): void
    {
        foreach ([['active' => 0], ['visible_for_levels' => 0]] as $aFields) {
            $oMenu = $this->menu(['one' => [], 'break' => ['is_divider' => 1] + $aFields, 'two' => []]);
            $this->assertStringNotContainsString('class="bx-menu-divider"', $oMenu->getCode());
        }
    }

    public function testNoDividerActionsOrSyntheticSelection(): void
    {
        $oMenu = $this->menu(['one' => [], 'break' => ['is_divider' => 1], 'two' => []]);
        $this->assertSame(['one', 'two'], array_column($oMenu->getMenuItemsForApps(), 'name'));
        $this->assertSame(['one', 'two'], array_column($oMenu->getMenuItems(), 'name'));
        $this->assertSame([], $this->menu(['alone' => ['is_divider' => 1]])->getMenuItems());
    }

    public function testMenuBuiltByAnExtensionDoesNotGainDividers(): void
    {
        $aItems = $this->menu(['one' => [], 'two' => []])->getMenuItems();
        foreach ($aItems as $i => $aItem) {
            unset($aItems[$i]['bx_if:divider_before']);
        }
        $oMenu = new class ([
            'object' => 'test_extension_menu', 'template' => 'menu_vertical.html', 'menu_items' => $aItems,
        ], BxDolTemplate::getInstance()) extends BxTemplMenu {
            public function getMenuItems()
            {
                return $this->_aObject['menu_items'];
            }
        };
        $sHtml = $oMenu->getCode();
        $this->assertSame(2, substr_count($sHtml, '<a '));
        $this->assertStringNotContainsString('divider_before', $sHtml);
        $this->assertStringNotContainsString('class="bx-menu-divider"', $sHtml);
    }
}
