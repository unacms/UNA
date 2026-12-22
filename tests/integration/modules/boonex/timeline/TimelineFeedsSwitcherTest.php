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
    protected $_aApiBackup = [];
    protected $_aGetBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $this->_oModule = BxDolModule::getInstance('bx_timeline');
        $this->bxLoginAsAdmin();
        // Other integration tests may have initialised the shared module in API mode.
        $this->setApi(false);
    }

    protected function tearDown(): void
    {
        $_GET = $this->_aGetBackup;
        foreach (array_reverse($this->_aApiBackup) as $a)
            $this->bxSetProtected($a[0], '_bIsApi', $a[1], $a[2]);
        unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_timeline_menu_view']);
        parent::tearDown();
    }

    /**
     * The template behind the module's proxy.
     */
    protected function template(): BxTimelineTemplate
    {
        return (new ReflectionProperty(BxDolModuleProxy::class, '_oProxifiedObject'))->getValue($this->_oModule->_oTemplate);
    }

    protected function setApi(bool $bApi): void
    {
        if ($bApi)
            $_GET['api'] = 1;
        else
            unset($_GET['api']);
        unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_timeline_menu_view']);

        foreach ([[$this->_oModule, BxBaseModGeneralModule::class], [$this->template(), BxBaseModGeneralTemplate::class]] as [$o, $sClass]) {
            $this->_aApiBackup[] = [$o, $this->bxGetProtected($o, '_bIsApi', $sClass), $sClass];
            $this->bxSetProtected($o, '_bIsApi', $bApi, $sClass);
        }
    }

    /**
     * The "Timeline view" menu of this request with only the given items on, for the site and the apps,
     * whatever the site's own menu has: the menu object is kept per request.
     */
    protected function onlyFeeds(array $aNames): void
    {
        unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_timeline_menu_view']);
        $oMenu = BxDolMenu::getObjectInstance('bx_timeline_menu_view');

        $aRows = BxDolDb::getInstance()->getAll("SELECT * FROM `sys_menu_items` WHERE `set_name` = 'bx_timeline_menu_view' ORDER BY `order`");
        $aRows = array_values(array_filter($aRows, fn($a) => in_array($a['name'], $aNames, true)));
        foreach ($aRows as $i => $a)
            $aRows[$i] = array_merge($a, ['active' => empty($_GET['api']) ? 1 : 0, 'active_api' => empty($_GET['api']) ? 0 : 1]);

        $aObject = $this->bxGetProtected($oMenu, '_aObject', BxDolMenu::class);
        $aObject['menu_items'] = $aRows;
        $this->bxSetProtected($oMenu, '_aObject', $aObject, BxDolMenu::class);
    }

    protected function viewsParams(string $sType): array
    {
        return $this->bxCallProtected($this->_oModule, '_prepareParams', [
            'view' => BX_TIMELINE_VIEW_TIMELINE, 'type' => $sType, 'owner_id' => 0,
            'start' => -1, 'per_page' => -1, 'timeline' => -1, 'filter' => '', 'modules' => [],
        ]);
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

    public function testSiteViewsBlockOpensTheFirstFeedForATypeThatIsOff(): void
    {
        $this->onlyFeeds(['feed', 'hot']);
        $aParams = $this->viewsParams(BX_BASE_MOD_NTFS_TYPE_PUBLIC);
        $_SERVER['QUERY_STRING'] ??= ''; // live updates read it; a CLI run has none
        $oConfig = $this->_oModule->_oConfig;

        $a = $this->template()->getViewsBlock($aParams);
        $this->assertIsArray($a);
        $this->assertStringContainsString($oConfig->getJsObjectView(array_merge($aParams, ['type' => BX_TIMELINE_TYPE_FEED])), $a['content'], 'The feed opens, with its own JS object.');
        $this->assertStringNotContainsString($oConfig->getJsObjectView($aParams), $a['content'], 'Nothing of the type that is off.');
        $this->assertNotEmpty($a['menu'], 'Two feeds show the switcher.');
    }

    public function testOneFeedShowsNoSwitcher(): void
    {
        $this->onlyFeeds(['hot']);
        $aParams = $this->viewsParams(BX_TIMELINE_TYPE_FEED);

        $sSite = $this->template()->getViewsBlock($aParams)['menu'];
        $this->assertStringNotContainsString('changeView', is_string($sSite) ? $sSite : '', 'No tabs on the site, only the density toggle.');

        $this->setApi(true);
        $this->onlyFeeds(['hot']);
        $a = $this->template()->getViewsBlock($aParams);
        $this->assertSame('', $a['menu'], 'No switcher in the apps.');
        $this->assertSame(['items' => [['name' => 'hot', 'title' => _t('_bx_timeline_menu_item_title_hot')]], 'default' => 'hot'], $a['content'][0]['data']['feeds']);
    }

    public function testCombinedFeedKeepsItsBrowseContractAndRechecksViews(): void
    {
        $this->setApi(true);
        $this->onlyFeeds(['feed', 'hot']);
        $aBlock = $this->template()->getViewsBlock($this->viewsParams(BX_TIMELINE_TYPE_FEED));
        $aData = $aBlock['content'][0]['data'];
        $this->assertSame('/api.php?r=bx_timeline/get_posts/&params[]=', $aData['request_url']);
        $this->assertTrue($aData['params']['feed_switcher']);
        $this->assertSame('feed', $aData['params']['type']);
        $this->assertSame(['feed', 'hot'], array_keys($aData['feeds']['page_sizes']));
        $aParams = array_merge($aData['params'], ['type' => 'hot', 'start' => 10]);
        $aNext = $this->_oModule->serviceGetPosts($aParams);
        $this->assertSame('hot', $aNext[0]['data']['params']['type']);
        $this->assertSame(10, $aNext[0]['data']['params']['start']);
        $this->onlyFeeds(['feed']);
        $this->assertSame([], $this->_oModule->serviceGetPosts($aParams));
        $this->assertNotEmpty($this->_oModule->serviceGetBlockViewHot());
    }

    public function testNoVisibleViewsLeavesNoBlock(): void
    {
        $this->onlyFeeds([]);
        $this->assertSame('', $this->template()->getViewsBlock($this->viewsParams(BX_TIMELINE_TYPE_FEED)));
    }

    public function testApiFeedBlocksSendTheFeedsOnTheirFirstPageOnly(): void
    {
        $this->setApi(true);
        $this->onlyFeeds(['feed', 'hot']);

        $aFirst = $this->_oModule->serviceGetBlockViewHot();
        $this->assertSame(['feed', 'hot'], array_column($aFirst[0]['data']['feeds']['items'], 'name'));
        $this->assertSame('feed', $aFirst[0]['data']['feeds']['default']);

        $aNext = $this->_oModule->serviceGetBlockViewHot(0, 10);
        $this->assertNull($aNext[0]['data']['feeds'], 'Further pages carry no feeds.');

    }
}
