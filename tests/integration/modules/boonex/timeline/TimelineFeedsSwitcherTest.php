<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The home feeds and their switcher (BxTimelineTemplate::getFeedsSwitcher): the items of the
 * "Timeline view" menu that are on, in the menu's order, the same for the site's switcher and the
 * apps' (sent as `feeds` with the home feed blocks). A feed that is off opens the first one instead.
 */
#[Group('integration')]
class TimelineFeedsSwitcherTest extends BxDolIntegrationTestCase
{
    protected $_oModule;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $this->_oModule = BxDolModule::getInstance('bx_timeline');
    }

    public function testItemsKeepTheMenuOrderAndTheDefaultIsAnItem(): void
    {
        $aMenuItems = [
            ['name' => 'hot', 'title' => 'Hot'],
            ['name' => 'feed', 'title' => '<b>Feed</b>'],
            ['name' => '', 'title' => 'Nameless'],
        ];

        $a = $this->_oModule->_oTemplate->getFeedsSwitcher('feed', $aMenuItems);
        $this->assertSame([['name' => 'hot', 'title' => 'Hot'], ['name' => 'feed', 'title' => 'Feed']], $a['items'], 'Menu order, plain titles, no nameless items.');
        $this->assertSame('feed', $a['default'], 'The requested feed while it is on.');

        $this->assertSame('hot', $this->_oModule->_oTemplate->getFeedsSwitcher('public', $aMenuItems)['default'], 'A feed that is off opens the first one.');
        $this->assertSame('hot', $this->_oModule->_oTemplate->getFeedsSwitcher('', $aMenuItems)['default']);
        $this->assertSame(['items' => [], 'default' => ''], $this->_oModule->_oTemplate->getFeedsSwitcher('feed', []));
    }

    public function testSiteAndAppsReadTheSameMenu(): void
    {
        $oDb = BxDolDb::getInstance();
        $sActive = "SELECT `name` FROM `sys_menu_items` WHERE `set_name` = 'bx_timeline_menu_view' AND `%s` = 1 ORDER BY `order`";

        unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_timeline_menu_view']);
        $aSite = $this->_oModule->_oTemplate->getFeedsSwitcher();
        $this->assertSame($oDb->getColumn(sprintf($sActive, 'active')), array_column($aSite['items'], 'name'), 'The site gets the items on for the site.');

        $aGetBackup = $_GET;
        $_GET['api'] = 1;
        unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_timeline_menu_view']);
        try {
            $aApps = $this->_oModule->_oTemplate->getFeedsSwitcher();
        } finally {
            $_GET = $aGetBackup;
            unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_timeline_menu_view']);
        }
        $this->assertSame($oDb->getColumn(sprintf($sActive, 'active_api')), array_column($aApps['items'], 'name'), 'The apps get the items on for the apps.');
    }
}
