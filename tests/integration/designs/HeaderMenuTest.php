<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The Standard header's main menu per audience (Designer > Settings > Page, header and footer > Menu): Main menu, Site
 * menu (a few links for visitors) or none, resolved for the viewer by BxDolTemplate::getHeaderMenu and sent to the apps
 * as `header.menu` of the page.
 */
#[Group('integration')]
class HeaderMenuTest extends BxDolIntegrationTestCase
{
    private const OPTIONS = ['sys_header_menu_standard_visitor', 'sys_header_menu_standard_member', 'sys_pt_default_visitor', 'sys_pt_default_member'];

    private array $_aOptionsBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (BxDolMenuQuery::getMenuObject('sys_site_visitor') === false)
            $this->markTestSkipped('Site menu is not installed here (migration 2026120260_install_header_menu not run).');

        foreach (self::OPTIONS as $sName)
            $this->_aOptionsBackup[$sName] = getParam($sName);

        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        foreach ($this->_aOptionsBackup as $sName => $sValue)
            setParam($sName, $sValue);

        BxDolDb::getInstance()->cleanMemoryAll();
        $GLOBALS['glMemCache'] = [];
        parent::tearDown();
    }

    public function testEachAudienceHasItsOwnMenu(): void
    {
        setParam('sys_header_menu_standard_visitor', 'site');
        setParam('sys_header_menu_standard_member', 'main');

        $this->assertSame('sys_site_visitor', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_STANDARD, false));
        $this->assertSame('sys_site', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_STANDARD, true));
        $this->assertSame('sys_site_visitor', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_STANDARD), 'a guest gets the visitors\' menu');
    }

    public function testNoneIsNoMenuAndAnUnknownChoiceIsMainMenu(): void
    {
        setParam('sys_header_menu_standard_visitor', 'none');
        $this->assertSame('', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_STANDARD, false));

        // a site without the option, or with a value that is no choice, keeps Main menu
        foreach (['', 'sys_footer', 'visitor'] as $sValue) {
            setParam('sys_header_menu_standard_visitor', $sValue);
            $this->assertSame('sys_site', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_STANDARD, false), "'" . $sValue . "'");
        }
    }

    public function testTheApplicationLayoutHasNoChoice(): void
    {
        setParam('sys_header_menu_standard_visitor', 'site');
        setParam('sys_header_menu_standard_member', 'none');

        $this->assertSame('sys_site', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_APPLICATION, false));
        $this->assertSame('sys_site', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_APPLICATION, true));

        // the default layout is resolved per audience first
        setParam('sys_pt_default_visitor', BX_PAGE_TYPE_STANDARD);
        setParam('sys_pt_default_member', BX_PAGE_TYPE_APPLICATION);
        $this->assertSame('sys_site_visitor', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_DEFAULT, false));
        $this->assertSame('sys_site', BxDolTemplate::getHeaderMenu(BX_PAGE_TYPE_DEFAULT, true));
    }

    public function testAVisitorsHeaderDrawsSiteMenuWithoutIcons(): void
    {
        setParam('sys_header_menu_standard_visitor', 'site');

        $oMenu = BxDolMenu::getObjectInstance('sys_site_visitor');
        $this->assertNotFalse($oMenu);

        $aItems = [];
        foreach ($oMenu->getMenuItems() as $aItem)
            $aItems[$aItem['name']] = $aItem;

        $this->assertArrayNotHasKey('home', $aItems, 'The logo goes home.');
        $this->assertArrayHasKey('about', $aItems);
        // a guest also has Sign in and Sign up, for the small screens' menu
        $this->assertArrayHasKey('login', $aItems);
        $this->assertArrayHasKey('create-account', $aItems);
        // the links are text only
        $this->assertSame('', (string)BxDolDb::getInstance()->getOne("SELECT GROUP_CONCAT(`icon` SEPARATOR '') FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `name` IN ('home', 'about')"));
    }
}
