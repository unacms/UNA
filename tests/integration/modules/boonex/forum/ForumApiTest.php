<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Discussions for the app: every discussion names its category (with the
 * icon the site uses when Studio sets none), and the unit meta sends the
 * reactions element.
 *
 * The test makes its own discussion and image, and restores the category
 * icon row it changes, so it runs on any site with Discussions installed.
 */
#[Group('integration')]
class ForumApiTest extends BxDolIntegrationTestCase
{
    protected $_aGetBackup;
    protected $_aContent;
    protected $_aCategoryRow;
    protected $_iImageId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions are not installed.');

        $oDb = BxDolDb::getInstance();
        $iCategory = (int)$oDb->getOne("SELECT `Value` FROM `sys_form_pre_values` WHERE `Key` = 'bx_forum_cats' AND `Value` <> '' ORDER BY `Order` LIMIT 1");
        $this->assertGreaterThan(0, $iCategory, 'Discussions install at least one category.');

        $iAuthor = (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id();
        $iNow = time();
        $oDb->query("INSERT INTO `bx_forum_discussions` SET `author` = :author, `added` = :now, `changed` = :now, `lr_timestamp` = :now, `thumb` = 0, `thumb_data` = '', `title` = 'ForumApiTest discussion', `cat` = :cat, `multicat` = '', `text` = '<p>Fixture</p>', `text_comments` = '', `lr_profile_id` = :author, `lr_comment_id` = 0, `labels` = ''", [
            'author' => $iAuthor,
            'now' => $iNow,
            'cat' => $iCategory,
        ]);
        $this->_aContent = $oDb->getRow("SELECT * FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => (int)$oDb->lastId()]);

        // The tests change the category's icon row; keep the original to restore it.
        $this->_aCategoryRow = $oDb->getRow("SELECT * FROM `bx_forum_categories` WHERE `category` = :category", ['category' => $iCategory]);
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        if (!empty($this->_aContent)) {
            $iCategory = (int)$this->_aContent['cat'];
            $oDb->query("DELETE FROM `bx_forum_categories` WHERE `category` = :category", ['category' => $iCategory]);
            if (!empty($this->_aCategoryRow))
                $oDb->query("INSERT INTO `bx_forum_categories` SET `category` = :category, `visible_for_levels` = :levels, `icon` = :icon", [
                    'category' => $iCategory,
                    'levels' => (int)$this->_aCategoryRow['visible_for_levels'],
                    'icon' => $this->_aCategoryRow['icon'],
                ]);
            $oDb->query("DELETE FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => (int)$this->_aContent['id']]);
        }
        if ($this->_iImageId)
            BxDolStorage::getObjectInstance(BX_DOL_STORAGE_OBJ_IMAGES)->deleteFile($this->_iImageId, 0);
        $oDb->cleanMemoryAll();

        $_GET = $this->_aGetBackup ?? [];
        parent::tearDown();
    }

    protected function setCategoryIcon(?string $sIcon): void
    {
        $oDb = BxDolDb::getInstance();
        $iCategory = (int)$this->_aContent['cat'];
        $oDb->query("DELETE FROM `bx_forum_categories` WHERE `category` = :category", ['category' => $iCategory]);
        if ($sIcon !== null)
            $oDb->query("INSERT INTO `bx_forum_categories` SET `category` = :category, `icon` = :icon", ['category' => $iCategory, 'icon' => $sIcon]);
        $oDb->cleanMemoryAll();
    }

    protected function decode(array $aContent): array
    {
        $aResult = BxDolModule::getInstance('bx_forum')->decodeDataApi($aContent);
        $this->assertIsArray($aResult);

        return $aResult;
    }

    public function testCategoryWithoutIconRowFallsBackToFolder(): void
    {
        $this->setCategoryIcon(null);

        $aResult = $this->decode($this->_aContent);

        $this->assertArrayHasKey('category', $aResult);
        $this->assertNotSame('', $aResult['category']['name']);
        $this->assertSame('folder', $aResult['category']['icon']);
    }

    public function testCategoryIconFromStudio(): void
    {
        $this->setCategoryIcon('💬');

        $this->assertSame('💬', $this->decode($this->_aContent)['category']['icon']);
    }

    public function testUploadedIconIsSentAsItsUrl(): void
    {
        // tempnam() creates its own file; the image goes next to it with a .png name.
        $sTmp = tempnam(sys_get_temp_dir(), 'bxforum');
        $sPath = $sTmp . '.png';
        $oStorage = BxDolStorage::getObjectInstance(BX_DOL_STORAGE_OBJ_IMAGES);
        try {
            copy(BX_DIRECTORY_PATH_ROOT . 'template/images/acl-account.png', $sPath);
            $this->_iImageId = (int)$oStorage->storeFileFromPath($sPath, false, 0);
        }
        finally {
            @unlink($sPath);
            @unlink($sTmp);
        }
        if (!$this->_iImageId)
            $this->fail('Store the icon image: ' . $oStorage->getErrorString());

        $this->setCategoryIcon((string)$this->_iImageId);

        $sUrl = $oStorage->getFileUrlById($this->_iImageId);
        $this->assertNotEmpty($sUrl);
        $this->assertSame($sUrl, $this->decode($this->_aContent)['category']['icon']);
    }

    public function testMissingUploadedIconIsNeverTheBareId(): void
    {
        // A storage id with no file behind it: no URL, and never the id.
        $this->setCategoryIcon('2147483000');

        $this->assertSame('', $this->decode($this->_aContent)['category']['icon']);
    }

    public function testNoCategoryNoKey(): void
    {
        $aResult = $this->decode(array_merge($this->_aContent, ['cat' => 0]));

        $this->assertArrayNotHasKey('category', $aResult);
    }

    public function testUnitMetaSendsReactionsElement(): void
    {
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;

        // Reactions on for this test only (in memory, the site setting is untouched).
        $aSystems = &BxDolVote::getSystems();
        $iIsOn = $aSystems['bx_forum_reactions']['is_on'] ?? null;
        $this->assertNotNull($iIsOn, 'Discussions install the bx_forum_reactions object.');
        $aSystems['bx_forum_reactions']['is_on'] = 1;
        $sVoteKey = 'BxDolVote!bx_forum_reactions' . (int)$this->_aContent['id'];
        unset($GLOBALS['bxDolClasses'][$sVoteKey]);

        $oMenu = BxDolMenu::getObjectInstance('bx_forum_snippet_meta_main');
        $this->assertInstanceOf(BxBaseModGeneralMenuSnippetMeta::class, $oMenu);
        $oIsApi = new ReflectionProperty($oMenu, '_bIsApi');
        $bIsApi = $oIsApi->getValue($oMenu);

        try {
            $oIsApi->setValue($oMenu, true);
            $oMenu->setContentId((int)$this->_aContent['id']);

            $aItem = $this->bxCallProtected($oMenu, '_getMenuItemReactions', ['id' => 1, 'name' => 'reactions']);
        }
        finally {
            // The menu and vote instances are shared: put them back as they were.
            $oIsApi->setValue($oMenu, $bIsApi);
            $aSystems['bx_forum_reactions']['is_on'] = $iIsOn;
            unset($GLOBALS['bxDolClasses'][$sVoteKey]);
        }

        $this->assertIsArray($aItem);
        $this->assertSame('element', $aItem['display_type']);
        $this->assertSame('reactions', $aItem['data']['type']);
        $this->assertSame((int)$this->_aContent['id'], (int)$aItem['data']['object_id']);
    }

    public function testAuthorPauseAndModeratorLockAreIndependent(): void
    {
        $this->bxLoginAsAdmin();
        $iId = (int)$this->_aContent['id'];
        $oModule = BxDolModule::getInstance('bx_forum');
        $oCmts = BxDolCmts::getObjectInstance('bx_forum', $iId);
        $this->assertTrue($oCmts->isPostAllowed());

        foreach ([[1, 0], [1, 1], [0, 1], [1, 1], [1, 0], [0, 0]] as [$iPaused, $iLocked]) {
            $oModule->_oDb->updateEntries(['replies_paused' => $iPaused, 'lock' => $iLocked], ['id' => $iId]);
            $this->assertSame(!$iPaused && !$iLocked, $oCmts->isPostAllowed());
            $this->assertSame(!$iPaused && !$iLocked, $oCmts->isReplyAllowed(1));
            if ($iPaused || $iLocked)
                $this->assertSame(_t($iLocked ? '_bx_forum_txt_entry_locked' : '_bx_forum_txt_replies_paused'), $oCmts->msgErrReplyAllowed());
        }
    }

    public function testAnonymousReplyChoiceIsScopedToItsAuthorAndStudioDisplay(): void
    {
        $this->bxLoginAsAdmin();
        $iProfile = (int)bx_get_logged_profile_id();
        $iId = (int)$this->_aContent['id'];
        $oDb = BxDolModule::getInstance('bx_forum')->_oDb;
        $oCmts = BxDolCmts::getObjectInstance('bx_forum', $iId);
        $oForm = new ReflectionMethod($oCmts, '_getForm');
        $oFields = new ForumReplyFixtureQuery();
        try {
            $oFields->enableAnonymousDiscussions();
            foreach ([-$iProfile, $iProfile, -($iProfile + 1), -$iProfile] as $iAuthor) {
                $oDb->updateEntries(['author' => $iAuthor], ['id' => $iId]);
                $aInputs = $oForm->invoke($oCmts, BX_CMT_ACTION_POST, 0)->aInputs;
                $this->assertSame($iAuthor === -$iProfile, !empty($aInputs['cmt_anonymous']['checked']));
            }
            $oShared = (new ReflectionMethod($oCmts, '_getFormObject'))->invoke($oCmts, BX_CMT_ACTION_POST);
            $aOriginal = $oShared->aInputs;
            try {
                unset($oShared->aInputs['cmt_submit']);
                $this->assertArrayHasKey('cmt_anonymous', $oForm->invoke($oCmts, BX_CMT_ACTION_POST, 0)->aInputs);
            } finally {
                $oShared->aInputs = $aOriginal;
            }
            $oFields->disableAnonymousComments();
            $this->assertArrayNotHasKey('cmt_anonymous', $oForm->invoke($oCmts, BX_CMT_ACTION_POST, 0)->aInputs);
        } finally {
            $oFields->restore();
        }
    }

    public function testRemovingAnotherReplyNeedsOwnershipAndStudioPermission(): void
    {
        $this->bxLoginAsUser();
        $iProfile = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iProfile);
        $iId = (int)$this->_aContent['id'];
        $oDb = BxDolModule::getInstance('bx_forum')->_oDb;
        bx_import('Cmts', 'bx_forum');
        $oCmts = new class('bx_forum', $iId) extends BxForumCmts {
            public bool $allowOnOwn = false;

            public function checkAction($sAction, $isPerformAction = false)
            {
                return $this->allowOnOwn && $sAction === 'comments remove in own content';
            }
        };
        foreach ([$iProfile, -$iProfile, $iProfile + 1, -($iProfile + 1)] as $iAuthor) {
            $oDb->updateEntries(['author' => $iAuthor], ['id' => $iId]);
            // A service call caches the discussion for the request. Reload after changing the fixture.
            BxDolService::call('bx_forum', 'get_all', [['type' => 'id', 'id' => $iId]], 'Module', true);
            foreach ([false, true] as $bAllowed) {
                $oCmts->allowOnOwn = $bAllowed;
                $this->assertSame($bAllowed && abs($iAuthor) === $iProfile, $oCmts->isRemoveAllowed(['cmt_author_id' => $iProfile + 1]));
            }
        }
    }

    public function testServiceCreationCanPauseReplies(): void
    {
        $this->bxLoginAsAdmin();
        $oModule = BxDolModule::getInstance('bx_forum');
        $oHelper = $oModule->getFormsHelper();
        $CNF = $oModule->_oConfig->CNF;
        $iId = 0;
        try {
            $aResult = $oHelper->addData((int)bx_get_logged_profile_id(), [
                'title' => 'Paused service discussion',
                'text' => 'This discussion was created by the service.',
                'cat' => $this->_aContent['cat'],
                'allow_view_to' => BX_DOL_PG_ALL,
                'replies_paused' => '1',
            ]);
            $iId = (int)($aResult['content']['id'] ?? 0);
            $this->assertSame(0, $aResult['code'], json_encode($aResult['errors'] ?? []));
            $this->assertGreaterThan(0, $iId);
            $this->assertSame(1, (int)$oModule->_oDb->getContentInfoById($iId)['replies_paused']);
        } finally {
            if ($iId)
                $oHelper->deleteData($iId);
            BxDolForm::unsetObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_ADD']);
        }
    }

    public function testPauseRequiresTheAuthorAndAnEnabledField(): void
    {
        $this->bxLoginAsAdmin();
        $iProfile = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iProfile);
        $oForm = clone BxDolModule::getInstance('bx_forum')->getFormsHelper()->getObjectFormEdit();
        $oForm->aFormAttrs['method'] = BX_DOL_FORM_METHOD_SPECIFIC;
        $oForm->setSpecificValue('replies_paused', '1');
        $oMethod = new ReflectionMethod($oForm, 'prepareReplyPause');
        foreach ([$iProfile, -$iProfile, $iProfile + 1, 0] as $iAuthor) {
            $aValues = ['replies_paused' => 1];
            $oMethod->invokeArgs($oForm, [&$aValues, ['author' => $iAuthor]]);
            $this->assertSame(abs($iAuthor) === $iProfile ? ['replies_paused' => 1] : [], $aValues);
        }
        $aValues = [];
        $oMethod->invokeArgs($oForm, [&$aValues, ['author' => $iProfile]]);
        $this->assertSame([], $aValues, 'An unrelated partial edit leaves the pause unchanged.');
        unset($oForm->aInputs['replies_paused']);
        $aValues = ['replies_paused' => 1];
        $oMethod->invokeArgs($oForm, [&$aValues, ['author' => $iProfile]]);
        $this->assertSame([], $aValues);
    }

    public function testCommentsCounterNamesAuthorWithoutComments(): void
    {
        $this->bxLoginAsAdmin();
        $_GET['api'] = 1;

        // A fresh instance in API mode; the shared one may have been built for the web.
        $sCmtsKey = 'BxDolCmts!bx_forum' . (int)$this->_aContent['id'];
        unset($GLOBALS['bxDolClasses'][$sCmtsKey]);
        try {
            $oCmts = BxDolCmts::getObjectInstance('bx_forum', (int)$this->_aContent['id']);
            $this->assertInstanceOf(BxForumCmts::class, $oCmts);

            $aElement = $oCmts->getElementAPI();
        }
        finally {
            unset($GLOBALS['bxDolClasses'][$sCmtsKey]);
        }

        if (!is_array($aElement) || empty($aElement['counter']))
            $this->markTestSkipped('Discussion comments are off.');

        // BxForumCmts adds the discussion author to the counter, even at 0 comments.
        $this->assertSame(0, $aElement['counter']['count']);
        $this->assertContains((int)$this->_aContent['author'], array_map('intval', array_column($aElement['counter']['authors'], 'id')));
    }

    public function testDecodeDataApiIncludesLastReplyCountsStatusAndActions(): void
    {
        $iAuthor = (int)$this->_aContent['author'];
        $iReplyTs = time() - 3600;

        // Without replies, last_reply is null and status/count fields are normalized integers.
        $this->bxBecomeGuest();
        unset($GLOBALS['bxDolClasses']['bx_forum'], $GLOBALS['bxDolClasses']['BxForumModule']);
        $aNoReply = $this->decode(array_merge($this->_aContent, [
            'lr_comment_id' => 0,
            'lr_profile_id' => $iAuthor,
            'comments' => 0,
            'stick' => 1,
            'lock' => 0,
            'resolvable' => 1,
            'resolved' => 1,
        ]));

        $this->assertNull($aNoReply['last_reply']);
        $this->assertSame(0, $aNoReply['comments_count']);
        $this->assertSame(1, $aNoReply['stick']);
        $this->assertSame(0, $aNoReply['lock']);
        $this->assertSame(1, $aNoReply['resolvable']);
        $this->assertSame(1, $aNoReply['resolved']);
        $this->assertArrayNotHasKey('actions', $aNoReply, 'Guests do not receive edit/delete actions.');

        // With a reply and author viewer, last_reply and edit/delete actions are returned.
        $this->bxLoginAsAdmin();
        $iViewer = (int)bx_get_logged_profile_id();
        unset($GLOBALS['bxDolClasses']['bx_forum'], $GLOBALS['bxDolClasses']['BxForumModule']);
        $aWithReply = $this->decode(array_merge($this->_aContent, [
            'author' => $iViewer ?: $iAuthor,
            'lr_comment_id' => 999,
            'lr_profile_id' => $iAuthor,
            'lr_timestamp' => $iReplyTs,
            'comments' => 4,
            'stick' => 0,
            'lock' => 1,
            'resolvable' => 1,
            'resolved' => 0,
        ]));

        $this->assertIsArray($aWithReply['last_reply']);
        $this->assertSame($iReplyTs, $aWithReply['last_reply']['ts']);
        $this->assertIsArray($aWithReply['last_reply']['author_data']);
        $this->assertSame($iAuthor, (int)$aWithReply['last_reply']['author_data']['id']);
        $this->assertSame(4, $aWithReply['comments_count']);
        $this->assertSame(1, $aWithReply['lock']);
        $this->assertSame(0, $aWithReply['resolved']);
        $this->assertNotEmpty($aWithReply['actions']);
        $aActionNames = array_column($aWithReply['actions'], 'name');
        $this->assertContains('edit-discussion', $aActionNames);
        $this->assertContains('delete-discussion', $aActionNames);
    }

    public function testTemplateDiscussionRowRendersPostedAndRepliedVariants(): void
    {
        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_forum');

        $sPostedHtml = $oModule->_oTemplate->getEntryPreview(array_merge($this->_aContent, [
            'lr_comment_id' => 0,
            'comments' => 0,
            'rvotes' => 2,
            'stick' => 0,
            'lock' => 0,
            'resolvable' => 0,
            'resolved' => 0,
        ]));
        $this->assertStringContainsString('bx-forum-row', $sPostedHtml);
        $this->assertStringContainsString('ForumApiTest discussion', $sPostedHtml);
        $this->assertStringNotContainsString('corner-down-right', $sPostedHtml);
        $this->assertStringContainsString('message-circle', $sPostedHtml);
        $this->assertStringContainsString('ellipsis', $sPostedHtml);

        $sRepliedHtml = $oModule->_oTemplate->getEntryPreview(array_merge($this->_aContent, [
            'lr_comment_id' => 123,
            'lr_profile_id' => (int)$this->_aContent['author'],
            'lr_timestamp' => time() - 120,
            'comments' => 3,
            'rvotes' => 5,
            'stick' => 1,
            'lock' => 1,
            'resolvable' => 1,
            'resolved' => 1,
        ]));
        $this->assertStringContainsString('corner-down-right', $sRepliedHtml);
        $this->assertStringContainsString('sys-icon pin', $sRepliedHtml);
        $this->assertStringContainsString('sys-icon lock', $sRepliedHtml);
        $this->assertStringContainsString('sys-icon circle-check', $sRepliedHtml);
    }
}


class ForumReplyFixtureQuery
{
    private array $ids = [];
    private array $saved = [];

    public function enableAnonymousDiscussions(): void
    {
        $this->addField('bx_forum_entry_add', 'anonymous', 1);
    }

    public function disableAnonymousComments(): void
    {
        $this->addField('sys_comment_post', 'cmt_anonymous', 0);
    }

    private function addField(string $display, string $name, int $active): void
    {
        $db = BxDolDb::getInstance();
        $row = $db->getRow('SELECT `id`, `active`, `visible_for_levels` FROM `sys_form_display_inputs` WHERE `display_name` = :display AND `input_name` = :name', [
            'display' => $display, 'name' => $name,
        ]);
        if ($row) {
            $this->saved[] = $row;
            $db->query('UPDATE `sys_form_display_inputs` SET `active` = :active, `visible_for_levels` = 2147483647 WHERE `id` = :id', ['id' => $row['id'], 'active' => $active]);
            return;
        }

        $db->query('INSERT INTO `sys_form_display_inputs` SET `display_name` = :display, `input_name` = :name, `active` = :active, `order` = 100', [
            'display' => $display, 'name' => $name, 'active' => $active,
        ]);
        $this->ids[] = (int)$db->lastId();
    }

    public function restore(): void
    {
        foreach ($this->saved as $row)
            BxDolDb::getInstance()->query('UPDATE `sys_form_display_inputs` SET `active` = :active, `visible_for_levels` = :visible_for_levels WHERE `id` = :id', $row);
        foreach ($this->ids as $id)
            BxDolDb::getInstance()->query('DELETE FROM `sys_form_display_inputs` WHERE `id` = :id', ['id' => $id]);
    }
}
