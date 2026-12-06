<?php

/**
 * Tooltip hygiene and account-menu active detection:
 * - Menu items with a visible text label omit the redundant native HTML `title` attribute.
 * - Icon-only items and toolbar icon buttons preserve `title` and `aria-label`.
 * - Account popup menu items match the active page URI even when their item name differs from the page URI.
 */
class BxBaseMenuTooltipTest extends BxDolTestCase
{
    private function callProtected($oObject, string $sMethod, array $aArgs = [])
    {
        $oMethod = new ReflectionMethod($oObject, $sMethod);
        return $oMethod->invokeArgs($oObject, $aArgs);
    }

    public function testLabeledMenuItemOmitsRedundantTitleAttribute(): void
    {
        $oMenu = new BxTemplMenu([
            'object' => 'bx_tooltip_test_menu',
            'template' => 'menu_vertical.html',
            'menu_items' => [],
        ], BxDolTemplate::getInstance());

        $sAttrs = $this->callProtected($oMenu, '_getMenuAttrs', [[
            'name' => 'dashboard',
            'title' => 'Dashboard',
            'icon_only' => 0,
            'link' => 'page.php?i=dashboard',
        ]]);

        $this->assertStringNotContainsString('title=', $sAttrs, 'Labeled menu items do not emit redundant native tooltips.');
        $this->assertStringContainsString('aria-label="Dashboard"', $sAttrs, 'Accessible name is still preserved when needed.');
    }

    public function testIconOnlyMenuItemKeepsTitleAndAriaLabel(): void
    {
        $oMenu = new BxTemplMenu([
            'object' => 'bx_tooltip_test_menu',
            'template' => 'menu_vertical.html',
            'menu_items' => [],
        ], BxDolTemplate::getInstance());

        $sAttrsIconOnly = $this->callProtected($oMenu, '_getMenuAttrs', [[
            'name' => 'home',
            'title' => 'Home',
            'icon_only' => 1,
            'link' => 'page.php?i=home',
        ]]);
        $this->assertStringContainsString('title="Home"', $sAttrsIconOnly, 'Icon-only menu items keep their tooltip.');
        $this->assertStringContainsString('aria-label="Home"', $sAttrsIconOnly);

        $sAttrsEmptyTitle = $this->callProtected($oMenu, '_getMenuAttrs', [[
            'name' => 'color_scheme',
            'title' => '',
            'title_system' => '_sys_menu_item_title_system_color_scheme',
            'icon_only' => 0,
            'link' => 'javascript:void(0)',
        ]]);
        $this->assertStringContainsString('title="', $sAttrsEmptyTitle, 'Items without visible label text keep their fallback tooltip.');
    }

    public function testToolbarMenuKeepsTitleForVisuallyHiddenLabels(): void
    {
        $oToolbar = new BxBaseMenuToolbar([
            'object' => 'sys_toolbar_member',
            'template' => 'menu_toolbar.html',
            'menu_items' => [],
        ], BxDolTemplate::getInstance());

        $sAttrs = $this->callProtected($oToolbar, '_getMenuAttrs', [[
            'name' => 'add-content',
            'title' => 'Add',
            'icon_only' => 0,
            'link' => 'javascript:void(0)',
        ]]);

        $this->assertStringContainsString('title="Add"', $sAttrs, 'Toolbar buttons hide labels with sr-only and keep their tooltip.');
    }

    public function testAccountNotificationsSelectsByPageUri(): void
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_account_notifications');
        if (!$oMenu instanceof BxBaseMenuAccountNotifications)
            $this->markTestSkipped('sys_account_notifications menu is not available.');

        $oSelModule = new ReflectionProperty(BxDolMenu::class, 'SEL_MODULE');
        $oSelName = new ReflectionProperty(BxDolMenu::class, 'SEL_NAME');
        $aPrior = [$oSelModule->getValue(), $oSelName->getValue()];

        try {
            BxDolMenu::setSelectedGlobal('system', 'settings');
            $this->assertTrue($this->callProtected($oMenu, '_isSelected', [[
                'module' => 'system',
                'name' => 'account-settings',
                'link' => 'page.php?i=settings',
            ]]), 'Account settings row highlights on the settings page.');

            BxDolMenu::setSelectedGlobal('system', 'account-settings-email');
            $this->assertTrue($this->callProtected($oMenu, '_isSelected', [[
                'module' => 'system',
                'name' => 'account-settings',
                'link' => 'page.php?i=settings',
            ]]), 'Account settings row highlights on account settings sub-pages.');

            BxDolMenu::setSelectedGlobal('bx_persons', 'persons-profile-friends');
            $this->assertTrue($this->callProtected($oMenu, '_isSelected', [[
                'module' => 'bx_persons',
                'name' => 'notifications-friend-requests',
                'link' => 'page.php?i=persons-profile-friends',
            ]]), 'Friends row highlights on the friends page.');

            $this->assertFalse($this->callProtected($oMenu, '_isSelected', [[
                'module' => 'system',
                'name' => 'dashboard',
                'link' => 'page.php?i=dashboard',
            ]]), 'Non-matching rows stay unselected.');
        }
        finally {
            BxDolMenu::setSelectedGlobal($aPrior[0], $aPrior[1]);
        }
    }
}
