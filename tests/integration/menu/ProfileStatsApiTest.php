<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The member's own menu (Profile stats, `sys_profile_stats`) for the apps: its items with their counts (`addon`),
 * how many show before "Show more" (`more_after`, the same number the site folds at) and the control's labels. The
 * counts are kept for the member a short while, so the apps' home doesn't call every counter's service each time.
 */
#[Group('integration')]
class ProfileStatsApiTest extends BxDolIntegrationTestCase
{
    /** A copy of the menu in site or API mode, so the shared instance is left as it is. */
    protected function menu(string $sObject = 'sys_profile_stats', bool $bApi = true): BxBaseMenuProfileStats
    {
        $oMenu = BxDolMenu::getObjectInstance($sObject);
        if (!$oMenu)
            $this->markTestSkipped($sObject . ' is not installed.');
        $this->assertInstanceOf(BxBaseMenuProfileStats::class, $oMenu);
        $oMenu = clone $oMenu;

        (new ReflectionProperty($oMenu, '_bIsApi'))->setValue($oMenu, $bApi);
        $oProp = new ReflectionProperty($oMenu, '_aObject');
        $oProp->setValue($oMenu, array_merge($oProp->getValue($oMenu), ['cache' => 'off']));

        return $oMenu;
    }

    public function testApiCarriesItemsCountsAndTheLimit(): void
    {
        $this->bxLoginAsUser();
        bx_content_cache_del('menu_sys_profile_stats_p' . bx_get_logged_profile_id() . '_api_addons');

        $aCode = $this->menu()->getCodeAPI();

        $this->assertSame('sys_profile_stats', $aCode['object']);
        $this->assertSame(BxBaseMenuProfileStats::ITEMS_VISIBLE, $aCode['more_after'], 'The apps fold where the site does.');
        $this->assertSame(_t('_sys_show_more'), $aCode['more_title']);
        $this->assertSame(_t('_sys_show_less'), $aCode['less_title']);

        $this->assertNotEmpty($aCode['items']);
        foreach ($aCode['items'] as $a) {
            $this->assertArrayHasKey('addon', $a, $a['name']);
            $this->assertStringNotContainsString('javascript:', (string)$a['link'], $a['name']);
        }
        $this->assertContains('friend-suggestions', array_column($aCode['items'], 'name'));
        // the row above the menu links to the profile, so the menu has no Profile item
        $this->assertNotContains('profile-stats-profile', array_column($aCode['items'], 'name'));
    }

    public function testTheTilesShowEveryItem(): void
    {
        $this->bxLoginAsUser();

        $oMenu = $this->menu('sys_profile_stats_tiles');
        $this->assertSame(0, $oMenu->getCodeAPI()['more_after']);
    }

    public function testCountsAreKeptForTheMember(): void
    {
        if (!getParam('sys_content_cache_enable'))
            $this->markTestSkipped('The content cache is off.');

        $this->bxLoginAsUser();
        $sKey = 'menu_sys_profile_stats_p' . bx_get_logged_profile_id() . '_api_addons';
        bx_content_cache_del($sKey);

        $aFirst = $this->menu()->getCodeAPI();
        $aCached = bx_content_cache_get($sKey, BxBaseMenuProfileStats::API_COUNTERS_TTL);
        $this->assertIsArray($aCached, 'The first call keeps the counts.');
        $this->assertEqualsCanonicalizing(array_map('intval', array_column($aFirst['items'], 'id')), array_keys($aCached));

        // The next call takes the counts from the cache, not from the counters' services.
        $iId = (int)$aFirst['items'][0]['id'];
        bx_content_cache_set($sKey, [$iId => '42'] + $aCached, BxBaseMenuProfileStats::API_COUNTERS_TTL);
        $aSecond = $this->menu()->getCodeAPI();
        $this->assertSame('42', $aSecond['items'][0]['addon']);

        bx_content_cache_del($sKey);
    }

    public function testAddingContentClearsTheCounts(): void
    {
        if (!getParam('sys_content_cache_enable'))
            $this->markTestSkipped('The content cache is off.');

        $this->bxLoginAsUser();
        $iProfileId = (int)bx_get_logged_profile_id();
        $aKeys = ['menu_sys_profile_stats_p' . $iProfileId, 'menu_sys_profile_stats_p' . $iProfileId . '_api_addons'];
        foreach ($aKeys as $sKey)
            bx_content_cache_set($sKey, [1 => '7'], BxBaseMenuProfileStats::API_COUNTERS_TTL);
        bx_content_cache_set('menu_sys_profile_stats_p' . $iProfileId . '0_api_addons', [1 => '7'], 60);
        bx_content_cache_set('menu_sys_profile_stats_unrelated', [1 => '7'], 60);

        // the site's copy for a selected item (BxBaseMenu::_getCacheKeySelected)
        $sItems = 'menu_sys_profile_stats_p' . $iProfileId . '_items';
        $sSelected = 'menu_sys_profile_stats_p' . $iProfileId . '_sel' . substr(hash('sha256', 'bx_posts:profile-stats-my-posts'), 0, 16);
        bx_content_cache_set($sItems, [['module' => 'bx_posts', 'name' => 'profile-stats-my-posts']]);
        bx_content_cache_set($sSelected, 'menu');
        $aKeys[] = $sSelected;

        // what a module's entry form calls after an entry is added or deleted
        BxBaseMenuProfileStats::clearCacheForProfile($iProfileId);

        foreach ($aKeys as $sKey)
            $this->assertNull(bx_content_cache_get($sKey, BxBaseMenuProfileStats::API_COUNTERS_TTL), $sKey);
        $this->assertNotNull(bx_content_cache_get('menu_sys_profile_stats_p' . $iProfileId . '0_api_addons', 60), 'Another profile\'s counts stay.');
        $this->assertNotNull(bx_content_cache_get('menu_sys_profile_stats_unrelated', 60), 'Nothing else is flushed.');
        bx_content_cache_del('menu_sys_profile_stats_unrelated');
        bx_content_cache_del($sItems);
        bx_content_cache_del('menu_sys_profile_stats_p' . $iProfileId . '0_api_addons');
    }

    public function testOwnerParamGoesBeforeTheFragment(): void
    {
        $this->assertSame('page.php?i=persons-profile-relations&profile_id=4&owner=1#relations', BxBaseMenuProfileStats::appendOwnerParam('page.php?i=persons-profile-relations&profile_id=4#relations'));
        $this->assertSame('page.php?i=persons-manage&owner=1', BxBaseMenuProfileStats::appendOwnerParam('page.php?i=persons-manage'));
        $this->assertSame('friend-suggestions?owner=1', BxBaseMenuProfileStats::appendOwnerParam('friend-suggestions'));
    }

    public function testOwnerParamOnlyOnLinksWithProfileIdInSiteAndApi(): void
    {
        $this->bxLoginAsUser();
        bx_content_cache_del('menu_sys_profile_stats_p' . bx_get_logged_profile_id() . '_api_addons');

        $oSiteMenu = $this->menu('sys_profile_stats', false);
        $oApiMenu = $this->menu('sys_profile_stats', true);

        $oRawMethod = new ReflectionMethod($oSiteMenu, 'getMenuItemsRaw');
        $aRaw = $oRawMethod->invoke($oSiteMenu);
        $this->assertNotEmpty($aRaw);

        $aSiteItems = $oSiteMenu->getMenuItems();
        $aApiItems = $oApiMenu->getCodeAPI()['items'];

        $aSiteByName = [];
        foreach ($aSiteItems as $aItem)
            if (isset($aItem['name'], $aRaw[$aItem['name']]))
                $aSiteByName[$aItem['name']] = $aItem;

        $aApiByName = [];
        foreach ($aApiItems as $aItem)
            if (isset($aItem['name'], $aRaw[$aItem['name']]))
                $aApiByName[$aItem['name']] = $aItem;

        $this->assertArrayHasKey('friend-suggestions', $aSiteByName);
        $this->assertArrayHasKey('friend-suggestions', $aApiByName);
        $this->assertStringNotContainsString('owner=1', (string)$aSiteByName['friend-suggestions']['link'], 'Connections overview (/network) has no profile_id, so no owner=1 on the site.');
        $this->assertStringNotContainsString('owner=1', (string)$aApiByName['friend-suggestions']['link'], 'Connections overview (/network) has no profile_id, so no owner=1 in API.');

        foreach (['site' => $aSiteByName, 'api' => $aApiByName] as $sMode => $aItems) {
            foreach ($aItems as $sName => $aItem) {
                $sLink = (string)($aItem['link'] ?? '');
                $bExpectOwner = BxBaseMenuProfileStats::hasProfileIdParam((string)($aRaw[$sName]['link'] ?? ''));

                $sQuery = (string)parse_url($sLink, PHP_URL_QUERY);
                parse_str($sQuery, $aQueryParams);

                if ($bExpectOwner) {
                    $this->assertSame('1', $aQueryParams['owner'] ?? null, $sMode . ' item ' . $sName . ' (' . $sLink . ') should carry owner=1 in query.');
                }
                else {
                    $this->assertArrayNotHasKey('owner', $aQueryParams, $sMode . ' item ' . $sName . ' (' . $sLink . ') has no profile_id and must not carry owner=1.');
                    $this->assertStringNotContainsString('owner=1', $sLink, $sMode . ' item ' . $sName . ' (' . $sLink . ') must not carry owner=1.');
                }
            }
        }

        // Site and API outputs agree on owner=1 for every shared item.
        foreach (array_intersect_key($aSiteByName, $aApiByName) as $sName => $aSiteItem) {
            $bSiteHasOwner = str_contains((string)$aSiteItem['link'], 'owner=1');
            $bApiHasOwner = str_contains((string)$aApiByName[$sName]['link'], 'owner=1');
            $this->assertSame($bSiteHasOwner, $bApiHasOwner, 'Site and API outputs must agree on owner=1 for ' . $sName);
        }
    }

    public function testGetMenuItemOwnerParamForSyntheticLinksInSiteAndApi(): void
    {
        $this->bxLoginAsUser();

        $aCases = [
            'with-profile-id' => [
                'link' => 'page.php?i=posts-author&profile_id={member_id}',
                'expect_owner' => true,
                'expect_fragment' => null,
            ],
            'with-profile-id-and-fragment-page-php' => [
                'link' => 'page.php?i=persons-profile-relations&profile_id={member_id}#relations',
                'expect_owner' => true,
                'expect_fragment' => null,
            ],
            'with-profile-id-and-fragment-preserved' => [
                'link' => 'page/persons-profile-relations?profile_id={member_id}#relations',
                'expect_owner' => true,
                'expect_fragment' => 'relations',
            ],
            'network' => [
                'link' => 'page.php?i=network',
                'expect_owner' => false,
                'expect_fragment' => null,
            ],
            'persons-manage' => [
                'link' => 'page.php?i=persons-manage',
                'expect_owner' => false,
                'expect_fragment' => null,
            ],
            'timeline-manage' => [
                'link' => 'page.php?i=timeline-manage',
                'expect_owner' => false,
                'expect_fragment' => null,
            ],
            'javascript' => [
                'link' => 'javascript:void(0);',
                'expect_owner' => false,
                'expect_fragment' => null,
            ],
        ];

        $aResults = [];
        foreach (['site' => false, 'api' => true] as $sMode => $bApi) {
            $oMenu = $this->menu('sys_profile_stats', $bApi);
            $oMethod = new ReflectionMethod($oMenu, '_getMenuItem');

            foreach ($aCases as $sKey => $aCase) {
                $aItem = [
                    'id' => 999999,
                    'module' => 'system',
                    'name' => 'test-' . $sKey,
                    'title' => '_sys_menu_item_title_connections',
                    'title_system' => '_sys_menu_item_title_system_connections',
                    'link' => $aCase['link'],
                    'onclick' => '',
                    'target' => '_self',
                    'icon' => '',
                    'addon' => '',
                    'addon_cache' => 0,
                    'submenu_object' => '',
                    'submenu_popup' => 0,
                    'visible_for_levels' => 2147483647,
                    'visibility_custom' => '',
                    'active' => 1,
                    'active_api' => 1,
                    'copyable' => 0,
                    'order' => 0,
                ];

                $aRendered = $oMethod->invoke($oMenu, $aItem);
                $this->assertIsArray($aRendered, $sMode . ':' . $sKey);

                $sLink = (string)($aRendered['link'] ?? '');
                $sQuery = (string)parse_url($sLink, PHP_URL_QUERY);
                parse_str($sQuery, $aQueryParams);

                if ($aCase['expect_owner']) {
                    $this->assertSame('1', $aQueryParams['owner'] ?? null, $sMode . ':' . $sKey . ' -> ' . $sLink);
                    if ($aCase['expect_fragment'] !== null)
                        $this->assertSame($aCase['expect_fragment'], parse_url($sLink, PHP_URL_FRAGMENT), $sMode . ':' . $sKey . ' -> ' . $sLink);
                }
                else {
                    $this->assertArrayNotHasKey('owner', $aQueryParams, $sMode . ':' . $sKey . ' -> ' . $sLink);
                    $this->assertStringNotContainsString('owner=1', $sLink, $sMode . ':' . $sKey . ' -> ' . $sLink);
                }

                $aResults[$sMode][$sKey] = str_contains($sLink, 'owner=1');
            }
        }

        $this->assertSame($aResults['site'], $aResults['api'], 'Site and API outputs must agree on owner=1 for every synthetic link.');
    }
}
