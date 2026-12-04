<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Connections overview (`network`): the section's own page, with short previews of its lists (friend requests,
 * invitations, friend suggestions). Connections links open it, it is the first item of the section's menu, every page
 * of the section has the section's title on the site, and in the apps each preview has "See all" and is left out when
 * it has nothing to show.
 */
#[Group('integration')]
class ConnectionsOverviewTest extends BxDolIntegrationTestCase
{
    private const BLOCKS = [
        '_sys_page_block_title_con_friend_requests' => ['browse_friend_requests', '/friend-requests'],
        '_sys_page_block_title_invitations' => ['browse_invitations', '/context-invitations'],
        '_sys_page_block_title_recom_friends' => ['browse_recommendations_friends', '/friend-suggestions'],
    ];

    private $_aGetBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;
    }

    protected function tearDown(): void
    {
        BxDolPage::unsetBlockProcessing();
        unset($GLOBALS['bxDolClasses']['BxTemplServiceProfiles']);
        $_GET = $this->_aGetBackup ?? [];
        parent::tearDown();
    }

    private function page(): array
    {
        $aPage = BxDolDb::getInstance()->getRow("SELECT * FROM `sys_objects_page` WHERE `object` = 'sys_con_network'");
        if (!$aPage)
            $this->fail('The Connections overview page is not installed: run the migrations.');

        return $aPage;
    }

    public function testThePageIsTheSectionsAndHasThePreviewsInOrder(): void
    {
        $aPage = $this->page();
        $this->assertSame('network', $aPage['uri']);
        $this->assertSame('BxTemplPageConnections', $aPage['override_class_name']);
        $this->assertSame(2147483646, (int)$aPage['visible_for_levels'], 'Members only, as the lists.');

        $aBlocks = BxDolDb::getInstance()->getAll("SELECT `title`, `content`, `active` FROM `sys_pages_blocks` WHERE `object` = 'sys_con_network' ORDER BY `order`");
        $this->assertSame(array_keys(self::BLOCKS), array_column($aBlocks, 'title'), 'Requests, then invitations, then suggestions.');

        foreach ($aBlocks as $a) {
            $aContent = unserialize($a['content']);
            $this->assertSame(self::BLOCKS[$a['title']][0], $aContent['method'], $a['title']);
            $this->assertSame('TemplServiceProfiles', $aContent['class'], $a['title']);
            $this->assertSame('{profile_id}', $aContent['params'][0], $a['title']);
            $this->assertSame(1, (int)$a['active'], $a['title']);
        }
    }

    public function testConnectionsLinksOpenTheOverview(): void
    {
        $this->page();
        $oDb = BxDolDb::getInstance();

        $aFirst = $oDb->getRow("SELECT `name`, `link` FROM `sys_menu_items` WHERE `set_name` = 'sys_con_submenu' AND `active` = 1 ORDER BY `order` LIMIT 1");
        $this->assertSame(['name' => 'network', 'link' => 'page.php?i=network'], $aFirst, 'Overview opens the section menu.');

        foreach ([['sys_profile_stats', 'friend-suggestions'], ['sys_apps_menu', 'connections'], ['sys_tabbar', 'friends']] as [$sSet, $sName]) {
            $sLink = $oDb->getOne("SELECT `link` FROM `sys_menu_items` WHERE `set_name` = :set AND `module` = 'system' AND `name` = :name", ['set' => $sSet, 'name' => $sName]);
            if ($sLink === false)
                continue;
            $this->assertSame('page.php?i=network', $sLink, $sSet . ': ' . $sName);
        }
    }

    public function testTheAppsGetPreviewsWithSeeAll(): void
    {
        $this->page();
        $oDb = BxDolDb::getInstance();

        $this->assertSame(1, (int)$oDb->getOne("SELECT `active_api` FROM `sys_menu_items` WHERE `set_name` = 'sys_con_submenu' AND `name` = 'network'"));

        foreach (self::BLOCKS as $sTitle => [, $sMoreUrl]) {
            $aBlock = $oDb->getRow("SELECT `active_api`, `config_api` FROM `sys_pages_blocks` WHERE `object` = 'sys_con_network' AND `title` = :title", ['title' => $sTitle]);
            $this->assertSame(1, (int)$aBlock['active_api'], $sTitle);

            $aConfig = json_decode($aBlock['config_api'], true);
            $this->assertSame('browse_simple', $aConfig['content_type'] ?? null, $sTitle);
            $this->assertSame($sMoreUrl, $aConfig['header_more_url'] ?? null, $sTitle);

            // "See all" opens a page that exists
            $this->assertNotFalse($oDb->getOne("SELECT `id` FROM `sys_objects_page` WHERE `uri` = :uri", ['uri' => ltrim($sMoreUrl, '/')]), $sMoreUrl);
        }
    }

    public function testEveryPageOfTheSectionHasTheSectionsTitle(): void
    {
        $this->bxLoginAsAdmin();
        if (!bx_get_logged_profile_id())
            $this->markTestSkipped('The admin account has no profile.');

        $oSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
        $this->assertNotFalse($oSubmenu);

        $aMenu = BxDolMenuQuery::getMenuObject('sys_con_submenu');
        foreach (['sys_con_network', 'sys_con_friend_requests', 'sys_recom_friends'] as $sPage) {
            $this->assertNotFalse(BxDolPage::getObjectInstance($sPage), $sPage);

            $aSelected = $this->bxGetProtected($oSubmenu, '_mixedMainMenuItemSelected');
            $this->assertSame(_t($aMenu['title']), $aSelected['title'], $sPage . ': not the page\'s own title, which stayed after switching tabs');
        }
    }

    public function testAnEmptyPreviewIsLeftOutInTheApps(): void
    {
        $this->bxLoginAsAdmin();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The admin account has no profile.');

        $_GET['api'] = 1;
        unset($GLOBALS['bxDolClasses']['BxTemplServiceProfiles']);
        BxDolPage::setBlockProcessing(['config_api' => ['content_type' => 'browse_simple']]);

        foreach (self::BLOCKS as $sTitle => [$sMethod]) {
            $a = BxDolService::call('system', $sMethod, [$iProfileId, json_encode(['params' => ['per_page' => 6], 'per_page' => 6])], 'TemplServiceProfiles', true);

            $this->assertIsArray($a, $sMethod);
            if (!$a)
                continue; // nothing to show: no block

            $this->assertCount(1, $a, $sMethod);
            $this->assertSame('browse_simple', $a[0]['type'], $sMethod);
            $this->assertNotEmpty($a[0]['data']['data'], $sMethod . ': a preview is sent only with items');
        }
    }

    public function testEmptySuggestionsSayWhyWhenThePreviewAsks(): void
    {
        $this->bxLoginAsAdmin();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The admin account has no profile.');

        $_GET['api'] = 1;
        unset($GLOBALS['bxDolClasses']['BxTemplServiceProfiles']);
        BxDolPage::setBlockProcessing(['config_api' => ['content_type' => 'browse_simple', 'per_page' => 6, 'empty_state' => true]]);

        $a = BxDolService::call('system', 'browse_recommendations_friends', [$iProfileId, json_encode(['per_page' => 6])], 'TemplServiceProfiles', true);
        $this->assertIsArray($a);
        $this->assertCount(1, $a);

        if ($a[0]['type'] === 'browse_simple') {
            $this->assertNotEmpty($a[0]['data']['data'], 'suggestions are sent with items');
            return;
        }

        $this->assertSame('msg', $a[0]['type'], 'no suggestions: an empty state, not nothing');
        $this->assertNotEmpty($a[0]['empty_state']['title']);
        $this->assertNotEmpty($a[0]['empty_state']['text']);
    }
}
