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

    /** The viewer's lists in the overview: friend requests to them, context invitations, friend suggestions. */
    private function viewerLists(int $iProfileId): array
    {
        $aLists = [
            ['sys_profiles_conn_friends', '`content` = ' . $iProfileId . ' AND `mutual` = 0'],
            ['sys_recommendation_data', '`profile_id` = ' . $iProfileId],
        ];

        $aModules = bx_srv('system', 'get_modules_by_type', ['context', ['name_as_key' => true]]);
        foreach (is_array($aModules) ? array_keys($aModules) : [] as $sModule)
            if (($oModule = BxDolModule::getInstance($sModule)) && !empty($oModule->_oConfig->CNF['TABLE_INVITES']))
                $aLists[] = [$oModule->_oConfig->CNF['TABLE_INVITES'], '`invited_profile_id` = ' . $iProfileId];

        return $aLists;
    }

    /**
     * Runs $fCheck with the viewer's lists empty and puts the rows back afterwards (the tables are MyISAM: no
     * transaction to roll back).
     */
    private function withEmptyLists(int $iProfileId, callable $fCheck): void
    {
        $oDb = BxDolDb::getInstance();

        $aBackup = [];
        foreach ($this->viewerLists($iProfileId) as [$sTable, $sWhere]) {
            $aBackup[] = [$sTable, $oDb->getAll("SELECT * FROM `" . $sTable . "` WHERE " . $sWhere)];
            $oDb->query("DELETE FROM `" . $sTable . "` WHERE " . $sWhere);
        }
        $oDb->cleanMemoryAll();

        try {
            $fCheck();
        }
        finally {
            foreach ($aBackup as [$sTable, $aRows])
                foreach ($aRows as $aRow)
                    $oDb->query("INSERT INTO `" . $sTable . "` SET " . $oDb->arrayToSQL($aRow));
            $oDb->cleanMemoryAll();
        }
    }

    private function callPreview(string $sMethod, int $iProfileId, array $aConfig): array
    {
        $_GET['api'] = 1;
        unset($GLOBALS['bxDolClasses']['BxTemplServiceProfiles']);
        BxDolPage::setBlockProcessing(['config_api' => array_merge(['content_type' => 'browse_simple'], $aConfig)]);

        $a = BxDolService::call('system', $sMethod, [$iProfileId, json_encode(['per_page' => 6])], 'TemplServiceProfiles', true);
        $this->assertIsArray($a, $sMethod);

        return $a;
    }

    private function loggedProfileId(): int
    {
        $this->bxLoginAsAdmin();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The admin account has no profile.');

        return $iProfileId;
    }

    public function testEmptyPreviewsAreLeftOutInTheApps(): void
    {
        $iProfileId = $this->loggedProfileId();

        $this->withEmptyLists($iProfileId, function () use ($iProfileId) {
            foreach (self::BLOCKS as $sTitle => [$sMethod])
                $this->assertSame([], $this->callPreview($sMethod, $iProfileId, ['per_page' => 6]), $sMethod . ': nothing to show, no block');
        });
    }

    public function testEmptySuggestionsSayWhyWhenThePreviewAsks(): void
    {
        $iProfileId = $this->loggedProfileId();

        $this->withEmptyLists($iProfileId, function () use ($iProfileId) {
            $a = $this->callPreview('browse_recommendations_friends', $iProfileId, ['per_page' => 6, 'empty_state' => true]);

            $this->assertCount(1, $a);
            $this->assertSame('msg', $a[0]['type'], 'no suggestions: an empty state, not nothing');
            $this->assertNotEmpty($a[0]['empty_state']['title']);
            $this->assertNotEmpty($a[0]['empty_state']['text']);
            $this->assertNotEmpty($a[0]['empty_state']['buttons'], 'Find people');
        });
    }

    /** A new account with an active person profile, deleted in the caller's cleanup: [account id, profile id]. */
    private function member(string $sName): array
    {
        $sEmail = 'con-' . bin2hex(random_bytes(4)) . '@example.test';
        $a = (new BxTemplAccountForms())->createAccount(['name' => $sName, 'email' => $sEmail, 'password' => 'UnaTest1a'], BX_PROFILE_ACTION_EXTERNAL, false);
        $this->assertArrayHasKey('account_id', $a, $a['error'] ?? '');
        $iAccountId = (int)$a['account_id'];

        $iProfile = 0;
        foreach (BxDolAccount::getInstance($iAccountId, true)->getProfiles(false) as $iId => $aProfile)
            if ($aProfile['type'] == 'bx_persons')
                $iProfile = (int)$iId;
        if (!$iProfile) {
            $r = bx_srv('bx_persons', 'entity_add_forcedly', [(int)$a['profile_id'], ['fullname' => $sName, 'allow_view_to' => BX_DOL_PG_ALL]]);
            $iProfile = (int)($r['content']['profile_id'] ?? 0);
        }

        if ($iProfile && ($oProfile = BxDolProfile::getInstance($iProfile)) && $oProfile->getStatus() != BX_PROFILE_STATUS_ACTIVE)
            $oProfile->activate(BX_PROFILE_ACTION_AUTO, $iProfile, false);

        return [$iAccountId, $iProfile];
    }

    public function testFriendRequestsPreviewShowsSix(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('bx_persons is not enabled.');

        $iProfileId = $this->loggedProfileId();
        $oDb = BxDolDb::getInstance();

        $this->withEmptyLists($iProfileId, function () use ($iProfileId, $oDb) {
            $aAccounts = [];
            try {
                // Seven new members send requests to the viewer.
                for ($i = 1; $i <= 7; $i++) {
                    [$iAccountId, $iSender] = $this->member('Request sender ' . $i);
                    $aAccounts[] = $iAccountId;
                    $this->assertNotSame(0, $iSender, 'a person profile for sender ' . $i);

                    $oDb->query("INSERT INTO `sys_profiles_conn_friends` SET `initiator` = :i, `content` = :c, `mutual` = 0, `added` = :t", ['i' => $iSender, 'c' => $iProfileId, 't' => time()]);
                }
                $oDb->cleanMemoryAll();

                $a = $this->callPreview('browse_friend_requests', $iProfileId, ['per_page' => 6, 'view' => 'row']);

                $this->assertCount(1, $a);
                $this->assertSame('browse_simple', $a[0]['type']);
                $this->assertCount(6, $a[0]['data']['data'], 'seven requests, six in the preview');
            }
            finally {
                // Deleting an account deletes its profiles and their connections.
                foreach ($aAccounts as $iAccountId)
                    if (($oAccount = BxDolAccount::getInstance($iAccountId, true)))
                        $oAccount->delete(true);
                $oDb->cleanMemoryAll();
            }
        });
    }
}
