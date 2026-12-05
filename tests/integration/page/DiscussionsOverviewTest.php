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
        '_bx_forum_page_block_title_featured_entries' => ['service', 'browse_featured', 2147483647],
        '_bx_forum_page_block_title_my_discussions' => ['service', 'browse_my', 2147483646],
        '_bx_forum_page_block_title_cats' => ['menu', 'bx_forum_categories', 2147483647],
        '_bx_forum_page_block_title_recently_updated_entries' => ['service', 'browse_updated', 2147483647],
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
            $GLOBALS['bxDolClasses']['BxDolCategory!bx_forum_cats']
        );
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

    public function testThePageIsTheSectionsAndHasTheOverviewBlocksInOrder(): void
    {
        $aPage = $this->page();
        $this->assertSame('discussions', $aPage['uri']);
        $this->assertSame('BxForumPageBrowse', $aPage['override_class_name']);
        $this->assertSame(5, (int)$aPage['layout_id']);
        $this->assertSame(2147483647, (int)$aPage['visible_for_levels'], 'Guests can browse Discussions overview.');

        $aBlocks = BxDolDb::getInstance()->getAll("SELECT `title`, `type`, `content`, `tabs`, `visible_for_levels`, `active` FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview' ORDER BY `order`");
        $this->assertSame(array_keys(self::BLOCKS), array_column($aBlocks, 'title'), 'Featured, My discussions, Categories, Recently updated.');

        foreach ($aBlocks as $a) {
            [$sType, $sExpectedTarget, $iLevels] = self::BLOCKS[$a['title']];
            $this->assertSame($sType, $a['type'], $a['title']);
            $this->assertSame($iLevels, (int)$a['visible_for_levels'], $a['title']);
            $this->assertSame(1, (int)$a['active'], $a['title']);

            if ($sType === 'service') {
                $aContent = unserialize($a['content']);
                $this->assertSame('bx_forum', $aContent['module'], $a['title']);
                $this->assertSame($sExpectedTarget, $aContent['method'], $a['title']);
            }
            else {
                $this->assertSame($sExpectedTarget, $a['content'], $a['title']);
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
        $this->assertSame(['name' => 'discussions-overview', 'link' => 'page.php?i=discussions'], $aFirst, 'Overview opens bx_forum_submenu.');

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

        $this->assertSame(1, (int)$oDb->getOne("SELECT `active_api` FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_submenu' AND `name` = 'discussions-overview'"));

        $aBlocks = $oDb->getAllWithKey("SELECT `title`, `active_api`, `config_api` FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview'", 'title');
        foreach (array_keys(self::BLOCKS) as $sTitle) {
            $this->assertArrayHasKey($sTitle, $aBlocks);
            $this->assertSame(1, (int)$aBlocks[$sTitle]['active_api'], $sTitle);
        }

        $aFeaturedCfg = json_decode($aBlocks['_bx_forum_page_block_title_featured_entries']['config_api'], true);
        $this->assertSame('browse_simple', $aFeaturedCfg['content_type'] ?? null);
        $this->assertSame('row', $aFeaturedCfg['view'] ?? null);
        $this->assertSame(6, $aFeaturedCfg['per_page'] ?? null);

        $aMyCfg = json_decode($aBlocks['_bx_forum_page_block_title_my_discussions']['config_api'], true);
        $this->assertSame('browse_simple', $aMyCfg['content_type'] ?? null);
        $this->assertSame(6, $aMyCfg['per_page'] ?? null);

        $aCatsCfg = json_decode((string)$aBlocks['_bx_forum_page_block_title_cats']['config_api'], true);
        $this->assertEmpty($aCatsCfg['use_as_menu'] ?? false, 'Overview categories render inline, not hidden in a dropdown.');

        $aUpdatedCfg = json_decode($aBlocks['_bx_forum_page_block_title_recently_updated_entries']['config_api'], true);
        $this->assertSame('browse_simple', $aUpdatedCfg['content_type'] ?? null);
        $this->assertSame('/discussions-home', $aUpdatedCfg['header_more_url'] ?? null);
        $this->assertSame(6, $aUpdatedCfg['per_page'] ?? null);
        $this->assertTrue($aUpdatedCfg['empty_state'] ?? false);
        $this->assertNotFalse($oDb->getOne("SELECT `id` FROM `sys_objects_page` WHERE `uri` = 'discussions-home'"), 'See all target page exists.');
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
