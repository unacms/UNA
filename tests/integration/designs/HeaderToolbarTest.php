<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A visitor's header toolbar per layout (Designer > Settings > Page, header and footer > Toolbar): the members' Toolbar or
 * Visitor toolbar, resolved by BxDolTemplate::getHeaderToolbar and sent to the apps as `header.toolbar` of the page.
 * Members always have Toolbar.
 */
#[Group('integration')]
class HeaderToolbarTest extends BxDolIntegrationTestCase
{
    private const OPTIONS = ['sys_header_toolbar_standard_visitor', 'sys_header_toolbar_application_visitor', 'sys_pt_default_visitor', 'sys_pt_default_member'];

    private array $_aOptionsBackup = [];
    private ?int $_iActiveBackup = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (BxDolMenuQuery::getMenuObject('sys_toolbar_visitor') === false)
            $this->markTestSkipped('Visitor toolbar is not installed here (migration 2026120350_install_visitor_toolbar not run).');

        foreach (self::OPTIONS as $sName)
            $this->_aOptionsBackup[$sName] = getParam($sName);

        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        foreach ($this->_aOptionsBackup as $sName => $sValue)
            setParam($sName, $sValue);

        if ($this->_iActiveBackup !== null)
            $this->setToolbarActive($this->_iActiveBackup);

        $this->clearCaches();
        parent::tearDown();
    }

    private function clearCaches(): void
    {
        BxDolDb::getInstance()->cleanCache('sys_menu_objects');
        BxDolDb::getInstance()->cleanMemoryAll();
        $GLOBALS['glMemCache'] = [];
    }

    private function setToolbarActive(int $iActive): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("UPDATE `sys_objects_menu` SET `active` = :active WHERE `object` = 'sys_toolbar_visitor'", ['active' => $iActive]);
        $oDb->cleanCache('sys_menu_objects');
        $oDb->cleanMemoryAll();
    }

    public function testEachLayoutHasItsOwnChoiceForVisitors(): void
    {
        setParam('sys_header_toolbar_standard_visitor', 'visitor');
        setParam('sys_header_toolbar_application_visitor', 'member');

        $this->assertSame('sys_toolbar_visitor', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_STANDARD, false));
        $this->assertSame('sys_toolbar_member', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_APPLICATION, false));
        $this->assertSame('sys_toolbar_visitor', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_STANDARD), 'a guest gets the visitors\' toolbar');
    }

    public function testMembersAlwaysHaveTheToolbar(): void
    {
        setParam('sys_header_toolbar_standard_visitor', 'visitor');
        setParam('sys_header_toolbar_application_visitor', 'visitor');

        $this->assertSame('sys_toolbar_member', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_STANDARD, true));
        $this->assertSame('sys_toolbar_member', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_APPLICATION, true));
    }

    public function testDefaultPagesFollowTheVisitorsDefaultLayout(): void
    {
        setParam('sys_header_toolbar_standard_visitor', 'member');
        setParam('sys_header_toolbar_application_visitor', 'visitor');
        setParam('sys_pt_default_visitor', (string)BX_PAGE_TYPE_APPLICATION);

        $this->assertSame('sys_toolbar_visitor', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_DEFAULT, false));
    }

    public function testAnUnknownChoiceIsTheMembersToolbar(): void
    {
        foreach (['', 'sys_toolbar_visitor', 'none', 'site'] as $sValue) {
            setParam('sys_header_toolbar_standard_visitor', $sValue);
            $this->assertSame('sys_toolbar_member', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_STANDARD, false), "'" . $sValue . "'");
        }
    }

    public function testAnInactiveVisitorToolbarFallsBackToTheMembersToolbar(): void
    {
        $this->_iActiveBackup = (int)BxDolMenuQuery::getMenuObject('sys_toolbar_visitor')['active'];
        setParam('sys_header_toolbar_standard_visitor', 'visitor');

        $this->setToolbarActive(0);
        $this->assertSame('sys_toolbar_member', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_STANDARD, false));

        $this->setToolbarActive(1);
        $this->assertSame('sys_toolbar_visitor', BxDolTemplate::getHeaderToolbar(BX_PAGE_TYPE_STANDARD, false));
    }

    public function testTheVisitorToolbarDrawsLabelledButtons(): void
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_toolbar_visitor');
        $this->assertNotNull($oMenu);

        $sCode = $oMenu->getCode();
        $this->assertStringContainsString('bx-menu-toolbar-item-button', $sCode, 'Sign in and Sign up have no icon: labelled buttons.');
        $this->assertStringContainsString('bx-menu-toolbar-item-primary', $sCode, 'Sign up is the primary one.');
    }
}
