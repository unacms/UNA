<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Integration tests for automatic More dropdown collapsing on installed UNA section submenus.
 */
#[Group('integration')]
class SubmenuMoreAutoIntegrationTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bxResetSubmenuSingletons();
    }

    protected function tearDown(): void
    {
        $this->bxResetSubmenuSingletons();

        parent::tearDown();
    }

    protected function bxResetSubmenuSingletons(): void
    {
        unset(
            $GLOBALS['bxDolClasses']['BxDolMenu!sys_site_submenu'],
            $GLOBALS['bxDolClasses']['BxDolMenu!sys_con_submenu']
        );
    }

    public function testConnectionsSubmenuUsesMoreAutoOnSiteAndStaysCleanInApi(): void
    {
        $this->bxLoginAsAdmin();

        $oMenu = BxDolMenu::getObjectInstance('sys_con_submenu');
        $this->assertInstanceOf(BxBaseMenuSubmenuWithAddons::class, $oMenu);
        $this->assertTrue($oMenu->isMoreAuto());

        $oSiteSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
        $this->assertInstanceOf(BxBaseMenuSubmenu::class, $oSiteSubmenu);
        $oSiteSubmenu->setObjectSubmenu('sys_con_submenu', ['title' => 'Network', 'link' => '', 'icon' => '']);
        $this->assertSame('bx-menu-more-auto', $oSiteSubmenu->getClass());

        $sHtml = $oSiteSubmenu->getCode();
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-more-auto-wrapper'));
        $this->assertStringContainsString('id="sys-con-submenu"', $sHtml);
        $this->assertStringContainsString('bx-menu-main-submenu bx-menu-more-auto', $sHtml);
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-item-more-auto'));
        $this->assertStringContainsString('id="sys-con-submenu-ma-popup"', $sHtml);
        $this->assertStringContainsString('bx-menu-submenu-more-auto', $sHtml);
        $this->assertStringContainsString('new BxDolMenuMoreAuto(', $sHtml);

        // API mode and getCodeAPI() must never expose a synthetic more-auto item.
        $aApiNames = array_column($oMenu->getCodeAPI()['items'], 'name');
        $this->assertNotContains('more-auto', $aApiNames);

        $oApiMenu = clone $oMenu;
        (new ReflectionProperty(BxDolMenu::class, '_bIsApi'))->setValue($oApiMenu, true);
        $this->assertFalse($oApiMenu->isMoreAuto());
        $this->assertNotContains('more-auto', array_column($oApiMenu->getCodeAPI()['items'], 'name'));
        $this->assertNotContains('more-auto', array_column($oMenu->getMenuItemsForApps(), 'name'));
    }

    public function testAccountSettingsSubmenuDoesNotDuplicateMoreAuto(): void
    {
        $this->bxLoginAsAdmin();

        $oMenu = BxDolMenu::getObjectInstance('sys_account_settings_submenu');
        $this->assertInstanceOf(BxBaseMenuMoreAuto::class, $oMenu);
        $this->assertTrue($oMenu->isMoreAuto());

        $sHtml = $oMenu->getCode();
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-more-auto-wrapper'));
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-item-more-auto'));
        $this->assertStringContainsString('new BxDolMenuMoreAuto(', $sHtml);
    }

    public function testDefaultClassSubmenuGetsMoreAuto(): void
    {
        $this->bxLoginAsAdmin();

        $aObjects = BxDolDb::getInstance()->getColumn(
            "SELECT `object` FROM `sys_objects_menu` WHERE `template_id` = :tmpl AND `override_class_name` = '' AND `active` = 1 ORDER BY `object`",
            ['tmpl' => BX_MENU_TEMPLATE_SUBMENU]
        );

        $oMenu = null;
        foreach ($aObjects as $sObject) {
            $oCandidate = BxDolMenu::getObjectInstance($sObject);
            if ($oCandidate && $oCandidate->isVisible()) {
                $oMenu = $oCandidate;
                break;
            }
        }

        if (!$oMenu)
            $this->markTestSkipped('No default-class template_id=8 submenu is visible.');

        $this->assertTrue($oMenu->isMoreAuto());

        $sHtml = $oMenu->getCode();
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-more-auto-wrapper'));
        $this->assertSame(1, substr_count($sHtml, 'bx-menu-item-more-auto'));
        $this->assertStringContainsString('new BxDolMenuMoreAuto(', $sHtml);
        $this->assertNotContains('more-auto', array_column($oMenu->getCodeAPI()['items'], 'name'));
    }
}
