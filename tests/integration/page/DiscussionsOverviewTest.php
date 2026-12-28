<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Discussions overview (`/discussions`): section-overview page (`bx_forum_overview`) with Featured discussions,
 * My discussions (Created / Commented switcher), Categories, and Recently updated discussions (See all →
 * `/discussions-home`), wired into `bx_forum_submenu` and shipped navigation links, guest-safe on both site and apps.
 */
#[Group('integration')]
class DiscussionsOverviewTest extends BxDolIntegrationTestCase
{
    private const BLOCKS = [
        'bx_forum_categories' => [2, 'menu', 'bx_forum_categories', 2147483647, 13, '1'],
        'bx_forum_categories_hor' => [3, 'menu', 'bx_forum_categories_hor', 2147483647, 13, '6'],
        '_bx_forum_page_block_title_featured_entries' => [3, 'service', 'browse_featured', 2147483647, 11, ''],
        '_bx_forum_page_block_title_my_discussions' => [3, 'service', 'browse_my', 2147483646, 11, ''],
        '_bx_forum_page_block_title_recently_updated_entries' => [3, 'service', 'browse_updated', 2147483647, 11, ''],
    ];

    private $_aGetBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('bx_forum is not enabled.');
    }

    protected function tearDown(): void
    {
        BxDolPage::unsetBlockProcessing();
        unset(
            $GLOBALS['bxDolClasses']['bx_forum'],
            $GLOBALS['bxDolClasses']['BxForumModule'],
            $GLOBALS['bxDolClasses']['BxDolPage!bx_forum_overview'],
            $GLOBALS['bxDolClasses']['BxDolMenu!sys_site_submenu'],
            $GLOBALS['bxDolClasses']['BxDolMenu!bx_forum_submenu'],
            $GLOBALS['bxDolClasses']['BxDolMenu!bx_forum_categories'],
            $GLOBALS['bxDolClasses']['BxDolMenu!bx_forum_categories_hor'],
            $GLOBALS['bxDolClasses']['BxDolCategory!bx_forum_cats']
        );
        BxDolMenu::setSelectedGlobal('', '');
        $_GET = $this->_aGetBackup ?? [];
        parent::tearDown();
    }

    private function page(): array
    {
        $aPage = BxDolDb::getInstance()->getRow("SELECT * FROM `sys_objects_page` WHERE `object` = 'bx_forum_overview'");
        if (!$aPage)
            $this->fail('The Discussions overview page is not installed: run the migrations.');

        return $aPage;
    }

    private function resetForumModule(): void
    {
        unset($GLOBALS['bxDolClasses']['bx_forum'], $GLOBALS['bxDolClasses']['BxForumModule']);
        BxDolDb::getInstance()->cleanMemoryAll();
    }

    /** A fresh account with an active person profile, deleted in the caller's cleanup: [account id, profile id]. */
    private function member(string $sName): array
    {
        $sEmail = 'forum-ov-' . bin2hex(random_bytes(4)) . '@example.test';
        $a = (new BxTemplAccountForms())->createAccount(['name' => $sName, 'email' => $sEmail, 'password' => 'UnaTest1a'], BX_PROFILE_ACTION_EXTERNAL, false);
        $this->assertArrayHasKey('account_id', $a, $a['error'] ?? '');
        $iAccountId = (int)$a['account_id'];

        $iProfile = 0;
        foreach (BxDolAccount::getInstance($iAccountId, true)->getProfiles(false) as $iId => $aProfile)
            if ($aProfile['type'] == 'bx_persons')
                $iProfile = (int)$iId;
        if (!$iProfile && BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons')) {
            $r = bx_srv('bx_persons', 'entity_add_forcedly', [(int)$a['profile_id'], ['fullname' => $sName, 'allow_view_to' => BX_DOL_PG_ALL]]);
            $iProfile = (int)($r['content']['profile_id'] ?? 0);
        }
        if (!$iProfile)
            $iProfile = (int)$a['profile_id'];

        if ($iProfile && ($oProfile = BxDolProfile::getInstance($iProfile)) && $oProfile->getStatus() != BX_PROFILE_STATUS_ACTIVE)
            $oProfile->activate(BX_PROFILE_ACTION_AUTO, $iProfile, false);

        return [$iAccountId, $iProfile];
    }

    private function firstCategoryId(): int
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT `Value` FROM `sys_form_pre_values` WHERE `Key` = 'bx_forum_cats' AND `Value` <> '' ORDER BY `Order` LIMIT 1");
    }

    private function insertDiscussion(int $iAuthorId, string $sTitle, int $iFeatured = 0, int $iTimestamp = 0): int
    {
        $oDb = BxDolDb::getInstance();
        $iNow = $iTimestamp ?: time();
        $iCat = $this->firstCategoryId();
        $oDb->query(
            "INSERT INTO `bx_forum_discussions` SET `author` = :author, `added` = :now, `changed` = :now, `lr_timestamp` = :now, `thumb` = 0, `thumb_data` = '', `title` = :title, `cat` = :cat, `multicat` = '', `text` = '<p>Overview fixture</p>', `text_comments` = '', `lr_profile_id` = :author, `lr_comment_id` = 0, `labels` = '', `allow_view_to` = :privacy, `featured` = :featured, `status` = 'active', `status_admin` = 'active'",
            [
                'author' => $iAuthorId,
                'now' => $iNow,
                'title' => $sTitle,
                'cat' => $iCat,
                'privacy' => BX_DOL_PG_ALL,
                'featured' => $iFeatured,
            ]
        );
        return (int)$oDb->lastId();
    }

    private function insertComment(int $iDiscussionId, int $iAuthorId, string $sText = 'Reply fixture'): int
    {
        $oDb = BxDolDb::getInstance();
        $iNow = time();
        $oDb->query(
            "INSERT INTO `bx_forum_cmts` SET `cmt_parent_id` = 0, `cmt_vparent_id` = 0, `cmt_object_id` = :object_id, `cmt_author_id` = :author, `cmt_level` = 0, `cmt_text` = :text, `cmt_time` = :now, `cmt_replies` = 0",
            [
                'object_id' => $iDiscussionId,
                'author' => $iAuthorId,
                'text' => $sText,
                'now' => $iNow,
            ]
        );
        return (int)$oDb->lastId();
    }

    private function cleanupFixtures(array $aDiscussionIds, array $aCommentIds, array $aAccountIds): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($aCommentIds as $iCmtId)
            $oDb->query("DELETE FROM `bx_forum_cmts` WHERE `cmt_id` = :id", ['id' => $iCmtId]);
        foreach ($aDiscussionIds as $iId) {
            $oDb->query("DELETE FROM `bx_forum_cmts` WHERE `cmt_object_id` = :id", ['id' => $iId]);
            $oDb->query("DELETE FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => $iId]);
            $oDb->query("DELETE FROM `sys_seo_links` WHERE `module` = 'bx_forum' AND `param_value` = :id", ['id' => $iId]);
        }
        foreach ($aAccountIds as $iAccountId)
            if (($oAccount = BxDolAccount::getInstance($iAccountId, true)))
                $oAccount->delete(true);
        $oDb->cleanMemoryAll();
    }

    private function loginAsAccount(int $iAccountId, int $iProfileId): void
    {
        $aInfo = bx_login($iAccountId, false);
        $this->assertIsArray($aInfo, 'bx_login should return account info.');
        $this->bxSyncSessionCookie();
        $this->bxSetLoggedFlags((int)$aInfo['role']);
        BxDolAccount::getInstance($iAccountId, true)->updateProfileContext($iProfileId);
        $this->bxSyncModuleProfiles($iProfileId);
    }

    public function testTopAndRecentTablesUseSeparatePagers(): void
    {
        $oModule = BxDolModule::getInstance('bx_forum');
        $this->bxLoginAsAdmin();
        $iProfile = (int)bx_get_logged_profile_id();
        $aIds = [];
        $sLimit = getParam('bx_forum_per_page_browse');
        try {
            setParam('bx_forum_per_page_browse', '2');
            for ($i = 0; $i < 3; $i++)
                $aIds[] = $this->insertDiscussion($iProfile, 'Pager fixture ' . $i);

            $sRecent = $oModule->serviceBrowseLatest('table');
            $sTop = $oModule->serviceBrowseTop('table');
            foreach (['latest' => $sRecent, 'top' => $sTop] as $sType => $sHtml) {
                $sClient = 'bx_forum_' . $sType;
                $this->assertStringContainsString('id="bx-grid-wrap-' . $sClient . '"', $sHtml);
                $this->assertStringContainsString('id="bx-grid-filter3-' . $sClient . '"', $sHtml);
                $this->assertStringContainsString('id="bx-grid-table-' . $sClient . '"', $sHtml);
                $this->assertStringContainsString('glGrids.' . $sClient . '.reload(', $sHtml);
                $this->assertStringContainsString("server_object: 'bx_forum'", $sHtml);
                $this->assertStringContainsString(urlencode('"type":"' . $sType . '"'), $sHtml);
            }
        } finally {
            setParam('bx_forum_per_page_browse', $sLimit);
            $this->cleanupFixtures($aIds, [], []);
            unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        }
    }

    public function testGuestCanonicalKeepsDistinctBrowseResults(): void
    {
        $this->bxBecomeGuest();
        $_GET = ['i' => 'discussions', '_q' => 'discussions'];
        $oPage = BxDolPage::getObjectInstanceByURI('discussions');
        $oTemplate = BxDolTemplate::getInstance();
        $oPageState = new ReflectionProperty($oTemplate, 'aPage');
        $aPrevious = $oPageState->getValue($oTemplate);
        try {
            $oTemplate->setPageUrl('page.php?i=discussions');
            foreach([
                [[], null],
                [['type' => ''], ''],
                [['per_page' => '6'], ''],
                [['type' => '0', 'start' => '6'], null],
                [['type' => '', 'start' => '0', 'per_page' => '6'], ''],
                [['start' => '6', 'per_page' => '6', 'utm_source' => 'test'], 'start=6&per_page=6'],
                [['category' => '3', 'start' => '0'], 'category=3'],
                [['category' => '3', 'start' => '6', 'per_page' => '6'], 'category=3&start=6&per_page=6'],
                [['category' => ['3']], null],
                [['start' => '-6'], null],
                [['search' => 1, 'start' => '6'], null],
            ] as [$aParams, $sExpected]) {
                $_GET = ['i' => 'discussions', '_q' => 'discussions'] + $aParams;
                $this->assertSame($sExpected, $oPage->getGuestBrowseCanonicalQuery());
                $this->assertSame(1, preg_match('/<link rel="canonical" href="([^"]+)"/', $oTemplate->getMetaInfo(), $aMatch));
                $sQuery = parse_url(html_entity_decode($aMatch[1]), PHP_URL_QUERY);
                parse_str((string)$sQuery, $aActual);
                unset($aActual['i']);
                $this->assertSame($sExpected ?? '', http_build_query($aActual));
            }
            $_GET = ['i' => 'discussions', 'start' => '6', 'per_page' => '6', 'api' => 1];
            $aPage = $oPage->getPageAPI();
            $this->assertSame('start=6&per_page=6', $aPage['meta']['browse_canonical_query'] ?? null);
        } finally {
            $oPageState->setValue($oTemplate, $aPrevious);
        }
    }

    public function testThePageIsTheSectionsAndHasTheOverviewBlocksInOrder(): void
    {
        $aPage = $this->page();
        $this->assertSame('discussions', $aPage['uri']);
        $this->assertSame('BxForumPageBrowse', $aPage['override_class_name']);
        $this->assertSame(6, (int)$aPage['layout_id'], 'Discussions overview uses the 2-column top_area_bar_left layout.');
        $this->assertSame(2147483647, (int)$aPage['visible_for_levels'], 'Guests can browse Discussions overview.');

        $aBlocks = BxDolDb::getInstance()->getAll("SELECT `cell_id`, `title`, `designbox_id`, `hidden_on`, `type`, `content`, `tabs`, `visible_for_levels`, `active` FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview' ORDER BY `cell_id`, `order`");
        $aKeys = array_map(static fn (array $a): string => $a['type'] === 'menu' ? $a['content'] : $a['title'], $aBlocks);
        $this->assertSame(array_keys(self::BLOCKS), $aKeys, 'Cell 2 Categories; Cell 3 Horizontal Categories, Featured, My discussions, Recently updated.');

        foreach ($aBlocks as $a) {
            $sKey = $a['type'] === 'menu' ? $a['content'] : $a['title'];
            [$iCell, $sType, $sExpectedTarget, $iLevels, $iDesignbox, $sHiddenOn] = self::BLOCKS[$sKey];
            $this->assertSame($iCell, (int)$a['cell_id'], $sKey);
            $this->assertSame($sType, $a['type'], $sKey);
            $this->assertSame($iLevels, (int)$a['visible_for_levels'], $sKey);
            $this->assertSame($iDesignbox, (int)$a['designbox_id'], $sKey);
            $this->assertSame($sHiddenOn, (string)$a['hidden_on'], $sKey);
            $this->assertSame(1, (int)$a['active'], $sKey);

            if ($sType === 'service') {
                $aContent = unserialize($a['content']);
                $this->assertSame('bx_forum', $aContent['module'], $sKey);
                $this->assertSame($sExpectedTarget, $aContent['method'], $sKey);
            }
            else {
                $this->assertSame($sExpectedTarget, $a['content'], $sKey);
            }

            if ($a['title'] === '_bx_forum_page_block_title_my_discussions')
                $this->assertSame(1, (int)$a['tabs'], 'My discussions enables block header tabs.');
        }
    }

    public function testDiscussionsLinksOpenTheOverview(): void
    {
        $this->page();
        $oDb = BxDolDb::getInstance();

        $aFirst = $oDb->getRow("SELECT `name`, `link` FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_submenu' AND `active` = 1 ORDER BY `order` LIMIT 1");
        $this->assertSame(['name' => 'discussions', 'link' => 'page.php?i=discussions'], $aFirst, 'Overview opens bx_forum_submenu with name matching page URI.');

        // Selecting ('bx_forum', 'discussions') as BxBasePage does highlights Overview as active.
        BxDolMenu::setSelectedGlobal('bx_forum', 'discussions');
        $oSubmenu = BxDolMenu::getObjectInstance('bx_forum_submenu');
        $this->assertNotFalse($oSubmenu);
        $aSubmenuItems = $oSubmenu->getMenuItems();
        $aOverviewItem = null;
        foreach ($aSubmenuItems as $aItem) {
            if (($aItem['name'] ?? '') === 'discussions')
                $aOverviewItem = $aItem;
        }
        $this->assertNotNull($aOverviewItem, 'Overview item is rendered in bx_forum_submenu.');
        $this->assertStringContainsString('bx-menu-tab-active', (string)($aOverviewItem['class_add'] ?? ''), 'Overview tab is highlighted on /discussions.');

        $sHomeTab = $oDb->getOne("SELECT `link` FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_submenu' AND `name` = 'discussions-home'");
        $this->assertSame('page.php?i=discussions-home', $sHomeTab, 'Full list tab stays on discussions-home.');

        foreach ([['sys_profile_stats', 'profile-stats-my-forum'], ['sys_site', 'discussions-home'], ['sys_homepage', 'discussions-home']] as [$sSet, $sName]) {
            $sLink = $oDb->getOne("SELECT `link` FROM `sys_menu_items` WHERE `set_name` = :set AND `module` = 'bx_forum' AND `name` = :name", ['set' => $sSet, 'name' => $sName]);
            if ($sLink === false)
                continue;
            $this->assertSame('page.php?i=discussions', $sLink, $sSet . ': ' . $sName);
        }

        $this->assertSame('bx_forum_submenu', BxDolPageQuery::getPageSection('discussions', 'bx_forum'), '/discussions belongs to the Discussions section.');
    }

    public function testTheAppsGetOverviewBlocksAndSeeAllTargetsExist(): void
    {
        $this->page();
        $oDb = BxDolDb::getInstance();

        $this->assertSame(1, (int)$oDb->getOne("SELECT `active_api` FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_submenu' AND `name` = 'discussions'"));
        $this->assertSame('{"view":"horizontal"}', (string)$oDb->getOne("SELECT `config_api` FROM `sys_objects_menu` WHERE `object` = 'bx_forum_categories_hor'"));

        $aRawBlocks = $oDb->getAll("SELECT `title`, `type`, `content`, `active_api`, `config_api` FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview'");
        $aBlocks = [];
        foreach ($aRawBlocks as $aRow)
            $aBlocks[$aRow['type'] === 'menu' ? $aRow['content'] : $aRow['title']] = $aRow;

        foreach (array_keys(self::BLOCKS) as $sKey) {
            $this->assertArrayHasKey($sKey, $aBlocks);
            $this->assertSame(1, (int)$aBlocks[$sKey]['active_api'], $sKey);
        }

        $aFeaturedCfg = json_decode($aBlocks['_bx_forum_page_block_title_featured_entries']['config_api'], true);
        $this->assertSame('browse_simple', $aFeaturedCfg['content_type'] ?? null);
        $this->assertSame('row', $aFeaturedCfg['view'] ?? null);
        $this->assertSame(6, $aFeaturedCfg['per_page'] ?? null);

        $aMyCfg = json_decode($aBlocks['_bx_forum_page_block_title_my_discussions']['config_api'], true);
        $this->assertSame('browse_simple', $aMyCfg['content_type'] ?? null);
        $this->assertSame(6, $aMyCfg['per_page'] ?? null);

        $aCatsCfg = json_decode((string)$aBlocks['bx_forum_categories']['config_api'], true);
        $this->assertEmpty($aCatsCfg['use_as_menu'] ?? false, 'Overview categories do not use a tab-row dropdown.');

        $aUpdatedCfg = json_decode($aBlocks['_bx_forum_page_block_title_recently_updated_entries']['config_api'], true);
        $this->assertSame('browse_simple', $aUpdatedCfg['content_type'] ?? null);
        $this->assertSame('/discussions-home', $aUpdatedCfg['header_more_url'] ?? null);
        $this->assertSame(6, $aUpdatedCfg['per_page'] ?? null);
        $this->assertTrue($aUpdatedCfg['empty_state'] ?? false);
        $this->assertNotFalse($oDb->getOne("SELECT `id` FROM `sys_objects_page` WHERE `uri` = 'discussions-home'"), 'See all target page exists.');

        // bx_forum_home and bx_forum_category share the responsive desktop/mobile categories setup without use_as_menu.
        foreach (['bx_forum_home', 'bx_forum_category'] as $sPageObj) {
            $aVert = $oDb->getRow("SELECT `designbox_id`, `hidden_on`, `config_api` FROM `sys_pages_blocks` WHERE `object` = :obj AND `type` = 'menu' AND `content` = 'bx_forum_categories'", ['obj' => $sPageObj]);
            $this->assertSame(13, (int)($aVert['designbox_id'] ?? 0), $sPageObj . ' vertical categories has no title chrome.');
            $this->assertSame('1', (string)($aVert['hidden_on'] ?? ''), $sPageObj . ' vertical categories is hidden on phone only.');
            $aVertCfg = json_decode((string)($aVert['config_api'] ?? ''), true);
            $this->assertEmpty($aVertCfg['use_as_menu'] ?? false, $sPageObj . ' vertical categories does not set use_as_menu.');

            $aHor = $oDb->getRow("SELECT `designbox_id`, `hidden_on`, `active`, `active_api` FROM `sys_pages_blocks` WHERE `object` = :obj AND `type` = 'menu' AND `content` = 'bx_forum_categories_hor'", ['obj' => $sPageObj]);
            $this->assertSame(13, (int)($aHor['designbox_id'] ?? 0), $sPageObj . ' horizontal categories.');
            $this->assertSame('6', (string)($aHor['hidden_on'] ?? ''), $sPageObj . ' horizontal categories is hidden on tablet and desktop.');
            $this->assertSame(1, (int)($aHor['active'] ?? 0), $sPageObj . ' horizontal categories active.');
            $this->assertSame(1, (int)($aHor['active_api'] ?? 0), $sPageObj . ' horizontal categories active_api.');
        }
    }

    public function testHorizontalCategoriesMenuListsAllInlineAndReturnsStructuredApiItems(): void
    {
        $this->page();
        $this->bxLoginAsAdmin();
        $iAdminProfile = (int)bx_get_logged_profile_id();
        if (!$iAdminProfile)
            $this->markTestSkipped('The admin account has no profile.');

        $aCreatedIds = [];
        try {
            $aCreatedIds[] = $this->insertDiscussion($iAdminProfile, 'Category menu fixture');

            // Site mode on /discussions: "All categories" is NOT marked active, and no show-more toggle is added.
            $_GET['api'] = 0;
            $_GET['i'] = 'discussions';
            unset($_GET['category']);
            unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_forum_categories_hor'], $GLOBALS['bxDolClasses']['BxDolCategory!bx_forum_cats']);
            $oHorMenu = BxDolMenu::getObjectInstance('bx_forum_categories_hor');
            $this->assertNotFalse($oHorMenu);
            $aSiteItems = $oHorMenu->getMenuItems();
            $this->assertNotEmpty($aSiteItems);
            $this->assertSame('show-0', $aSiteItems[0]['name']);
            $this->assertStringNotContainsString('bx-menu-item-active', $aSiteItems[0]['class_add'], 'All categories is not highlighted on /discussions overview.');
            $this->assertNotContains('show-more', array_column($aSiteItems, 'name'), 'Horizontal categories never injects a vertical More toggle.');

            // Site mode on /discussions-home: "All categories" IS marked active.
            $_GET['i'] = 'discussions-home';
            $aHomeItems = $oHorMenu->getMenuItems();
            $this->assertStringContainsString('bx-menu-item-active', $aHomeItems[0]['class_add'], 'All categories is highlighted on /discussions-home.');

            // API mode: returns "All categories" first with swatch-book icon & total count, followed by category items with icon/addon.
            $_GET['api'] = 1;
            unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_forum_categories_hor'], $GLOBALS['bxDolClasses']['BxDolCategory!bx_forum_cats']);
            $oApiMenu = BxDolMenu::getObjectInstance('bx_forum_categories_hor');
            $aApiCode = $oApiMenu->getCodeAPI();
            $this->assertSame('{"view":"horizontal"}', $aApiCode['config']);
            $aApiItems = $aApiCode['items'];
            $this->assertGreaterThanOrEqual(2, count($aApiItems));
            $this->assertSame('show-0', $aApiItems[0]['name']);
            $this->assertSame('swatch-book', $aApiItems[0]['icon']);
            $this->assertNotEmpty($aApiItems[0]['addon']);
            $this->assertStringContainsString('discussions-home', $aApiItems[0]['link']);
            $this->assertStringStartsWith('show-', $aApiItems[1]['name']);
            $this->assertNotEmpty($aApiItems[1]['icon']);
            $this->assertNotEmpty($aApiItems[1]['addon']);
            $this->assertStringContainsString('discussions-category', $aApiItems[1]['link']);
        }
        finally {
            $this->cleanupFixtures($aCreatedIds, [], []);
        }
    }

    public function testGuestOverviewHasTheSamePageLinksAsTheWebBlock(): void
    {
        $aCreated = [];
        $sHeader = $_SERVER['HTTP_X_NEO_GUEST_LIST'] ?? null;
        [$iAccount, $iProfile] = $this->member('Paging author');
        try {
            for($i = 0; $i < 7; $i++)
                $aCreated[] = $this->insertDiscussion($iProfile, 'Guest paging ' . $i, time() + $i);
            $this->bxBecomeGuest();
            $_SERVER['HTTP_X_NEO_GUEST_LIST'] = '1';
            foreach([[0, []], [6, []], [0, ['keyword' => 'paging']], [0, ['profile_id' => $iProfile]]] as [$iStart, $aFilter]) {
                $_GET = $aFilter + ['api' => 1, 'i' => 'discussions', 'params' => ['discussions', '', json_encode(['start' => $iStart] + $aFilter)]];
                $this->resetForumModule();
                BxDolService::cleanMemoryCache();
                unset($GLOBALS['bxDolClasses']['BxDolPage!bx_forum_overview']);
                $aPage = BxDolPage::getObjectInstance('bx_forum_overview')->getPageAPI();
                $aBrowse = [];
                foreach($aPage['elements'] as $aCell)
                    foreach($aCell as $aBlock) {
                        $aData = $aBlock['content'][0]['data'] ?? [];
                        if(isset($aData['params']['type']))
                            $aBrowse[$aData['params']['type']] = $aData;
                    }

                if(!$iStart && !$aFilter) {
                    $this->assertNotEmpty($aBrowse['featured']['data'] ?? []);
                    $this->assertArrayNotHasKey('guest_pagination', $aBrowse['featured']);
                }
                $aLinks = $aBrowse['updated']['guest_pagination'] ?? [];
                if ($aFilter) {
                    $this->assertSame([], $aLinks, 'Never drop a search or profile filter when changing pages.');
                    continue;
                }
                $sDirection = $iStart ? 'prev' : 'next';
                $this->assertSame(_t('_sys_paginate_' . $sDirection), $aLinks[$sDirection]['label'] ?? null);
                $this->assertSame('/discussions?start=' . (6 - $iStart) . '&per_page=6', $aLinks[$sDirection]['url']);
                if(!$iStart)
                    $this->assertArrayNotHasKey('prev', $aLinks);
            }
        } finally {
            if($sHeader === null)
                unset($_SERVER['HTTP_X_NEO_GUEST_LIST']);
            else
                $_SERVER['HTTP_X_NEO_GUEST_LIST'] = $sHeader;
            BxDolService::cleanMemoryCache();
            $this->cleanupFixtures($aCreated, [], [$iAccount]);
        }
    }

    public function testGuestEmbeddedListEndsAfterTheLastDiscussion(): void
    {
        $aCreated = [];
        $sHeader = $_SERVER['HTTP_X_NEO_GUEST_LIST'] ?? null;
        [$iAccount, $iProfile] = $this->member('Browse author');
        try {
            $aCreated[] = $this->insertDiscussion($iProfile, 'Guest list end');
            $this->bxBecomeGuest();
            $_GET = ['api' => 1, 'i' => 'discussions-author', 'profile_id' => $iProfile, 'params' => ['discussions-author']];
            $_SERVER['HTTP_X_NEO_GUEST_LIST'] = '1';
            $this->resetForumModule();
            BxDolService::cleanMemoryCache();
            unset($GLOBALS['bxDolClasses']['BxDolPage!bx_forum_author']);
            $aPage = BxDolPage::getObjectInstance('bx_forum_author')->getPageAPI();
            $aList = [];
            foreach ($aPage['elements'] as $aCell)
                foreach ($aCell as $aBlock)
                    if (($aBlock['source'] ?? '') === 'bx_forum:browse_author')
                        $aList = $aBlock['content'][0]['data'] ?? [];

            $this->assertTrue($aList['guest_first_page'] ?? false);
            $this->assertCount(1, $aList['data']);
            $this->assertSame($iProfile, (int)$aList['params']['author']);
            $this->assertFalse($aList['has_more'] ?? null);
        } finally {
            if ($sHeader === null)
                unset($_SERVER['HTTP_X_NEO_GUEST_LIST']);
            else
                $_SERVER['HTTP_X_NEO_GUEST_LIST'] = $sHeader;
            unset($GLOBALS['bxDolClasses']['BxDolPage!bx_forum_author']);
            $this->cleanupFixtures($aCreated, [], [$iAccount]);
        }
    }

    public function testGuestVisitingOverviewGetsValidApiPageWithoutMyDiscussions(): void
    {
        $this->page();
        $this->bxBecomeGuest();

        // Direct service calls stay guest-safe on both site and API.
        $_GET['api'] = 0;
        $this->resetForumModule();
        $this->assertSame('', BxDolService::call('bx_forum', 'browse_my', [], 'Module', true));
        $this->assertSame('', BxDolService::call('bx_forum', 'browse_partaken', [], 'Module', true));

        $_GET['api'] = 1;
        $this->resetForumModule();
        $this->assertSame([], BxDolService::call('bx_forum', 'browse_my', [], 'Module', true));
        $this->assertSame([], BxDolService::call('bx_forum', 'browse_partaken', [], 'Module', true));

        // Rendering the full API page as a guest returns valid JSON without My discussions.
        $oPage = BxDolPage::getObjectInstance('bx_forum_overview');
        $this->assertNotFalse($oPage);
        $aPageApi = $oPage->getPageAPI();
        $this->assertIsArray($aPageApi);
        $this->assertNotFalse(json_encode($aPageApi), 'Guest API response must be JSON-encodable.');
        $this->assertArrayNotHasKey('page_status', $aPageApi, 'Guest overview must not be 403/404.');

        $aSources = [];
        foreach (($aPageApi['elements'] ?? []) as $aCell)
            foreach ((array)$aCell as $aEl)
                if (!empty($aEl['source']))
                    $aSources[] = $aEl['source'];
        $this->assertNotContains('bx_forum:browse_my', $aSources, 'Guests do not receive My discussions.');
    }

    public function testFeaturedPreviewOmittedWhenEmptyAndCappedAtSix(): void
    {
        $this->page();
        $this->bxLoginAsAdmin();
        $iAdminProfile = (int)bx_get_logged_profile_id();
        if (!$iAdminProfile)
            $this->markTestSkipped('The admin account has no profile.');

        $oDb = BxDolDb::getInstance();
        $aPrevFeatured = $oDb->getPairs("SELECT `id`, `featured` FROM `bx_forum_discussions` WHERE `featured` <> 0", 'id', 'featured');
        $aCreatedIds = [];

        try {
            if ($aPrevFeatured)
                $oDb->query("UPDATE `bx_forum_discussions` SET `featured` = 0 WHERE `featured` <> 0");

            $_GET['api'] = 1;
            $this->resetForumModule();
            BxDolPage::setBlockProcessing(['config_api' => ['content_type' => 'browse_simple', 'view' => 'row', 'per_page' => 6]]);

            $aEmpty = BxDolService::call('bx_forum', 'browse_featured', ['showcase', false, false, false, ['per_page' => 6]], 'Module', true);
            $this->assertSame([], $aEmpty, 'Featured block is left out when there are no featured discussions.');

            $iNow = time();
            for ($i = 1; $i <= 7; $i++)
                $aCreatedIds[] = $this->insertDiscussion($iAdminProfile, 'Featured fixture ' . $i, $iNow + $i, $iNow + $i);

            $this->resetForumModule();
            $aFilled = BxDolService::call('bx_forum', 'browse_featured', ['showcase', false, false, false, ['per_page' => 6]], 'Module', true);
            $this->assertCount(1, $aFilled);
            $this->assertSame('browse_simple', $aFilled[0]['type']);
            $this->assertCount(6, $aFilled[0]['data']['data'], 'Seven featured discussions, six in the preview.');
        }
        finally {
            $this->cleanupFixtures($aCreatedIds, [], []);
            foreach ($aPrevFeatured as $iId => $iVal)
                $oDb->query("UPDATE `bx_forum_discussions` SET `featured` = :f WHERE `id` = :id", ['f' => (int)$iVal, 'id' => (int)$iId]);
            $oDb->cleanMemoryAll();
        }
    }

    public function testMyDiscussionsSwitcherOnSiteAndApps(): void
    {
        $this->page();
        $aAccounts = [];
        $aDiscussions = [];
        $aComments = [];

        try {
            [$iViewerAccount, $iViewerProfile] = $this->member('Forum Viewer');
            $aAccounts[] = $iViewerAccount;
            [$iOtherAccount, $iOtherProfile] = $this->member('Forum Other');
            $aAccounts[] = $iOtherAccount;

            $iOtherDiscussion = $this->insertDiscussion($iOtherProfile, 'Other member discussion');
            $aDiscussions[] = $iOtherDiscussion;

            $this->loginAsAccount($iViewerAccount, $iViewerProfile);

            // 1) Brand-new member: neither created nor commented -> omitted on both site and apps.
            $_GET['api'] = 1;
            $this->resetForumModule();
            BxDolPage::setBlockProcessing(['config_api' => ['content_type' => 'browse_simple', 'per_page' => 6]]);
            $this->assertSame([], BxDolService::call('bx_forum', 'browse_my', [['per_page' => 6]], 'Module', true));

            $_GET['api'] = 0;
            $this->resetForumModule();
            $this->assertSame('', BxDolService::call('bx_forum', 'browse_my', [['per_page' => 6]], 'Module', true));

            // 2) Member comments on another member's discussion (0 created): defaults to Commented tab.
            $aComments[] = $this->insertComment($iOtherDiscussion, $iViewerProfile, 'Great question');

            $_GET['api'] = 1;
            $this->resetForumModule();
            BxDolPage::setBlockProcessing(['config_api' => ['content_type' => 'browse_simple', 'per_page' => 6]]);
            $aCommentedOnly = BxDolService::call('bx_forum', 'browse_my', [['per_page' => 6]], 'Module', true);
            $this->assertCount(1, $aCommentedOnly);
            $this->assertSame('browse_simple', $aCommentedOnly[0]['type']);
            $this->assertSame('commented', $aCommentedOnly[0]['data']['active_tab']);
            $this->assertCount(2, $aCommentedOnly[0]['data']['tabs']);
            $this->assertSame('created', $aCommentedOnly[0]['data']['tabs'][0]['name']);
            $this->assertCount(0, $aCommentedOnly[0]['data']['tabs'][0]['data']['data']);
            $this->assertSame('commented', $aCommentedOnly[0]['data']['tabs'][1]['name']);
            $this->assertCount(1, $aCommentedOnly[0]['data']['tabs'][1]['data']['data']);
            $this->assertSame($iOtherDiscussion, (int)$aCommentedOnly[0]['data']['tabs'][1]['data']['data'][0]['id']);

            $_GET['api'] = 0;
            unset($_GET['my_tab']);
            $this->resetForumModule();
            $aSiteCommented = BxDolService::call('bx_forum', 'browse_my', [['per_page' => 6]], 'Module', true);
            $this->assertIsArray($aSiteCommented);
            $this->assertTrue($aSiteCommented['buttons']);
            $this->assertInstanceOf('BxTemplMenu', $aSiteCommented['menu']);
            $this->assertStringContainsString('Other member discussion', $aSiteCommented['content']);

            // 3) Member creates 7 discussions: Created tab is default and capped at 6; Commented keeps only the commented thread.
            $iNow = time();
            for ($i = 1; $i <= 7; $i++)
                $aDiscussions[] = $this->insertDiscussion($iViewerProfile, 'My created discussion ' . $i, 0, $iNow + $i);

            $_GET['api'] = 1;
            $this->resetForumModule();
            BxDolPage::setBlockProcessing(['config_api' => ['content_type' => 'browse_simple', 'per_page' => 6]]);
            $aBoth = BxDolService::call('bx_forum', 'browse_my', [['per_page' => 6]], 'Module', true);
            $this->assertCount(1, $aBoth);
            $this->assertSame('created', $aBoth[0]['data']['active_tab']);
            $this->assertCount(6, $aBoth[0]['data']['data'], 'Seven created discussions, six in the preview.');
            $this->assertCount(6, $aBoth[0]['data']['tabs'][0]['data']['data']);
            $this->assertCount(1, $aBoth[0]['data']['tabs'][1]['data']['data'], 'Commented tab contains only commented discussions.');
            $this->assertSame($iOtherDiscussion, (int)$aBoth[0]['data']['tabs'][1]['data']['data'][0]['id']);

            // Site switcher switches cleanly on my_tab=commented.
            $_GET['api'] = 0;
            $_GET['my_tab'] = 'commented';
            $this->resetForumModule();
            $aSiteSwitched = BxDolService::call('bx_forum', 'browse_my', [['per_page' => 6]], 'Module', true);
            $this->assertIsArray($aSiteSwitched);
            $this->assertStringContainsString('Other member discussion', $aSiteSwitched['content']);
            $this->assertStringNotContainsString('My created discussion', $aSiteSwitched['content']);
        }
        finally {
            $this->cleanupFixtures($aDiscussions, $aComments, $aAccounts);
        }
    }

    public function testRecentlyUpdatedPreviewCapsAtSixAndShowsEmptyStateWhenEmpty(): void
    {
        $this->page();
        $this->bxLoginAsAdmin();
        $iAdminProfile = (int)bx_get_logged_profile_id();
        if (!$iAdminProfile)
            $this->markTestSkipped('The admin account has no profile.');

        $oDb = BxDolDb::getInstance();
        $aCreatedIds = [];
        $aPrevActive = [];

        try {
            $iNow = time();
            for ($i = 1; $i <= 7; $i++)
                $aCreatedIds[] = $this->insertDiscussion($iAdminProfile, 'Updated fixture ' . $i, 0, $iNow + $i);

            $_GET['api'] = 1;
            $this->resetForumModule();
            BxDolPage::setBlockProcessing(['config_api' => [
                'content_type' => 'browse_simple',
                'header_more_url' => '/discussions-home',
                'per_page' => 6,
                'empty_state' => true,
            ]]);
            $aFilled = BxDolService::call('bx_forum', 'browse_updated', ['extended', true, false, false, ['per_page' => 6]], 'Module', true);
            $this->assertCount(1, $aFilled);
            $this->assertSame('browse_simple', $aFilled[0]['type']);
            $this->assertCount(6, $aFilled[0]['data']['data'], 'Seven discussions, six in the preview.');

            // Hide active discussions temporarily to verify the empty state.
            $aPrevActive = $oDb->getColumn("SELECT `id` FROM `bx_forum_discussions` WHERE `status` = 'active'");
            if ($aPrevActive)
                $oDb->query("UPDATE `bx_forum_discussions` SET `status` = 'hidden' WHERE `status` = 'active'");

            $this->resetForumModule();
            $aEmpty = BxDolService::call('bx_forum', 'browse_updated', ['extended', true, false, false, ['per_page' => 6]], 'Module', true);
            $this->assertCount(1, $aEmpty);
            $this->assertSame('msg', $aEmpty[0]['type'], 'Empty overview discovery block renders an empty state, not nothing.');
            $this->assertNotEmpty($aEmpty[0]['empty_state']['title']);
        }
        finally {
            if ($aPrevActive)
                $oDb->query("UPDATE `bx_forum_discussions` SET `status` = 'active' WHERE `id` IN (" . $oDb->implode_escape($aPrevActive) . ")");
            $this->cleanupFixtures($aCreatedIds, [], []);
        }
    }

    public function testApiV2NavigationMapsOverviewToDiscussionsSection(): void
    {
        bx_import('ApiV2', BxDolModule::getInstance('bx_forum')->_aModule);
        $aTarget = (new BxForumApiV2())->apiV2NavigationTarget([], ['uri' => 'discussions']);
        $this->assertSame(['kind' => BxBaseApiV2Navigation::TARGET_SECTION, 'section' => 'discussions'], $aTarget);
        $this->assertNull((new BxForumApiV2())->apiV2NavigationTarget([], ['uri' => 'discussions-manage']));
    }
}
