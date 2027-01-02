<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PostsContentWarningTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts')) {
            $this->markTestSkipped('Posts is not installed.');
        }
    }

    public function testStaffCanMarkPostsOnCreateAndEdit(): void
    {
        $this->bxLoginAsAdmin();
        foreach (['bx_posts_entry_add', 'bx_posts_entry_edit'] as $sDisplay) {
            $oForm = BxDolForm::getObjectInstance('bx_posts', $sDisplay);
            $this->assertArrayHasKey('is_sensitive', $oForm->aInputs);
            $aField = $oForm->aInputs['is_sensitive'];
            $this->assertSame('checkbox', $aField['type']);
            $this->assertTrue((bool)BxDolForm::isVisible($aField));
            $this->assertSame('Int', $aField['db']['pass']);
        }
    }

    public function testOrdinaryAuthorCannotChangeTheWarning(): void
    {
        $this->bxLoginAsUser();
        foreach (['bx_posts_entry_add', 'bx_posts_entry_edit'] as $sDisplay) {
            $oForm = BxDolForm::getObjectInstance('bx_posts', $sDisplay);
            $aField = $oForm->aInputs['is_sensitive'] ?? null;
            $this->assertFalse($aField && BxDolForm::isVisible($aField));
        }
    }

    public function testGuestEditPageDoesNotDescribeTheMarkedPost(): void
    {
        $this->bxLoginAsUser();
        $iAuthor = bx_get_logged_profile_id();
        $this->bxBecomeGuest();
        $iId = PostsWarningFixtureDb::create($iAuthor);
        try {
            $oPage = clone BxDolPage::getObjectInstance('bx_posts_edit_entry');
            $oPage->setContentId($iId);
            $this->assertFalse($this->bxCallProtected($oPage, '_isMetaAllowed'));
            $this->assertStringNotContainsString('HiddenBodyProbe', $this->bxCallProtected($oPage, '_getPageMetaDesc'));
            $this->assertStringNotContainsString('PrivateImageProbe', $this->bxCallProtected($oPage, '_getPageMetaDesc'));
        } finally {
            PostsWarningFixtureDb::remove($iId);
        }
    }

    public function testConfirmationAppliesToOnePostOnce(): void
    {
        $this->bxLoginAsUser();
        $iAuthor = bx_get_logged_profile_id();
        $this->bxBecomeGuest();
        $oPage = BxDolPage::getObjectInstance('bx_posts_view_entry');
        $oPage = clone $oPage;
        $aPost = $_POST;
        $sMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $iFirst = PostsWarningFixtureDb::create($iAuthor);
        $iSecond = PostsWarningFixtureDb::create($iAuthor);
        try {
            $oPage->setContentId($iFirst);
            $sCode = $this->bxCallProtected($oPage, 'getWarningPage');
            $this->assertSame(1, preg_match('/name="view_sensitive" value="([^"]+)"/', $sCode, $aMatches));
            $_POST['view_sensitive'] = $aMatches[1];
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $this->assertFalse($this->bxCallProtected($oPage, 'acceptWarning'));
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $oPage->setContentId($iSecond);
            $this->assertFalse($this->bxCallProtected($oPage, 'acceptWarning'));
            $oPage->setContentId($iFirst);
            $this->assertTrue($this->bxCallProtected($oPage, 'acceptWarning'));
            $this->assertFalse($this->bxCallProtected($oPage, 'acceptWarning'));
        } finally {
            $_POST = $aPost;
            if ($sMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $sMethod;
            }
            PostsWarningFixtureDb::remove($iFirst);
            PostsWarningFixtureDb::remove($iSecond);
        }
    }

    public function testPostAndCommentsUseEntryMarkersAfterConfirmation(): void
    {
        $this->bxLoginAsUser();
        $iAuthor = bx_get_logged_profile_id();
        $this->bxBecomeGuest();
        $iId = PostsWarningFixtureDb::create($iAuthor);
        try {
            $sLink = BxDolModule::getInstance('bx_posts')->_oConfig->getViewEntryUrl($iId);
            foreach (['bx_posts_view_entry', 'bx_posts_view_entry_comments'] as $sObject) {
                $oPage = clone BxDolPage::getObjectInstance($sObject);
                $oPage->setContentId($iId);
                $this->assertStringNotContainsString('Post title', $this->bxCallProtected($oPage, '_getPageTitle'));
                $this->bxCallProtected($oPage, 'addEntryMarkers');
                $this->assertStringContainsString('Post title', $this->bxCallProtected($oPage, '_getPageTitle'));
                $this->assertSame($iId . ':' . $sLink, $this->bxCallProtected($oPage, '_replaceMarkers', '{id}:{entry_link}'));
            }
        } finally {
            PostsWarningFixtureDb::remove($iId);
        }
    }

    public function testWarningReplacesMediaAndTextOnCardsAndTimeline(): void
    {
        $this->bxLoginAsUser();
        $iAuthor = bx_get_logged_profile_id();
        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_posts');
        $iId = PostsWarningFixtureDb::create($iAuthor);
        $this->assertGreaterThan(0, $iId);
        try {
            $aEntry = $oModule->_oDb->getContentInfoById($iId);
            $sWarning = _t('_sys_content_warning');
            $this->assertNotSame('_sys_content_warning', $sWarning);
            $sUnit = $oModule->_oTemplate->unit($aEntry);
            $this->assertStringContainsString($sWarning, $sUnit);
            $this->assertStringNotContainsString('<img', $sUnit);
            foreach (['unit_gallery.html', 'unit_showcase.html'] as $sTemplate) {
                $sGallery = $oModule->_oTemplate->unit($aEntry, true, $sTemplate);
                $this->assertStringContainsString('bx-def-gal-unit-size', $sGallery);
                $this->assertStringContainsString($sWarning, $sGallery);
                $this->assertStringNotContainsString('HiddenBodyProbe', $sGallery);
            }
            $sSearch = $oModule->_oTemplate->unit($aEntry, true, 'unit_live_search.html');
            $this->assertStringContainsString('bx-def-unit-live-search', $sSearch);
            $this->assertStringContainsString('data-ts="' . $aEntry['added'] . '"', $sSearch);
            $this->assertStringNotContainsString('HiddenBodyProbe', $sSearch);
            $aCard = $oModule->serviceGetInfoApi($iId, true);
            $this->assertTrue($aCard['content_warning']);
            $this->assertSame($sWarning, $aCard['title']);
            $aPost = $oModule->serviceGetTimelinePost(['object_id' => $iId, 'owner_id' => $iAuthor]);
            $this->assertFalse($aPost['_cache']);
            $this->assertSame($sWarning, $aPost['title']);
            $this->assertSame($sWarning, $aPost['content']['title']);
            $this->assertStringContainsString($aPost['content']['url'], $sUnit);
            $sOutput = json_encode([$sUnit, $aCard, $aPost]);
            $this->assertStringNotContainsString('HiddenBodyProbe', $sOutput);
            $this->assertStringNotContainsString('PrivateImageProbe', $sOutput);

            $aEntry['is_sensitive'] = 0;
            $this->assertFalse($oModule->_oConfig->hasContentWarning($aEntry));
            $this->assertSame('Post title', $oModule->getDataAPI($aEntry)['title']);
        } finally {
            PostsWarningFixtureDb::remove($iId);
        }
    }
}

final class PostsWarningFixtureDb
{
    public static function create($iAuthor): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET `author` = :author, `title` = 'Post title',
            `added` = UNIX_TIMESTAMP(), `changed` = UNIX_TIMESTAMP(), `published` = UNIX_TIMESTAMP(),
            `text` = 'HiddenBodyProbe', `abstract` = 'PrivateImageProbe', `is_sensitive` = 1, `allow_view_to` = :privacy",
            ['author' => $iAuthor, 'privacy' => BX_DOL_PG_ALL]);
        return (int)$oDb->lastId();
    }

    public static function remove($iId): void
    {
        BxDolDb::getInstance()->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
    }
}
