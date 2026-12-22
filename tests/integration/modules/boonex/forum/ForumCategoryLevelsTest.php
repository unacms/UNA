<?php

/**
 * A category with levels of its own (visible_for_levels) is for those levels only:
 * the category page, the tables of discussions, the keyword search and the discussion
 * itself keep its discussions from the members of the other levels.
 *
 * The test makes its own category and discussions, and removes them afterwards.
 */
class ForumCategoryLevelsTest extends BxDolIntegrationTestCase
{
    const CATEGORY_RESTRICTED = 987651;
    const CATEGORY_OPEN = 987652;

    const TITLE = 'ForumCategoryLevelsTest';

    protected $_oModule;
    protected $_oDb;
    protected $_aGetBackup;
    protected $_iMemberLevelBit = 0;
    protected $_iRestrictedDiscussionId = 0;
    protected $_iOpenDiscussionId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions are not installed.');

        $this->_oDb = BxDolDb::getInstance();
        $this->_aGetBackup = $_GET;

        $this->bxLoginAsUser();

        $iProfileId = (int)bx_get_logged_profile_id();
        $this->_iMemberLevelBit = (int)BxDolAcl::getInstance()->getMemberLevelBit($iProfileId);
        $this->assertGreaterThan(0, $this->_iMemberLevelBit, 'The member has a membership level.');

        // the category of the test's own: for every level but the member's
        $this->_oDb->query("INSERT INTO `bx_forum_categories` SET `category` = :category, `visible_for_levels` = :levels, `icon` = ''", [
            'category' => self::CATEGORY_RESTRICTED,
            'levels' => ((~$this->_iMemberLevelBit) & 0x7FFFFFFF),
        ]);

        $iNow = time();
        $this->_iRestrictedDiscussionId = $this->_addDiscussion($iProfileId, $iNow, self::CATEGORY_RESTRICTED, self::TITLE . ' restricted');
        $this->_iOpenDiscussionId = $this->_addDiscussion($iProfileId, $iNow, self::CATEGORY_OPEN, self::TITLE . ' open');

        // the module reads the categories when it is created, and the grid keeps the module it was made with
        $this->_resetInstances();
        $this->_oModule = BxDolModule::getInstance('bx_forum');
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ([$this->_iRestrictedDiscussionId, $this->_iOpenDiscussionId] as $iId) {
            if ($iId)
                $oDb->query("DELETE FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => $iId]);
        }
        $oDb->query("DELETE FROM `bx_forum_categories` WHERE `category` = :category", ['category' => self::CATEGORY_RESTRICTED]);

        $this->_resetInstances();

        $_GET = $this->_aGetBackup ?? [];

        parent::tearDown();
    }

    public function testCategoryPageIsDeniedForOtherLevels()
    {
        $_GET['category'] = self::CATEGORY_RESTRICTED;

        $sResult = $this->_oModule->serviceBrowseCategory('table');

        $this->assertIsString($sResult);
        $this->assertStringContainsString(_t('_sys_txt_access_denied'), $sResult);
    }

    public function testApiCategoryPageIsDeniedForOtherLevels()
    {
        $_GET['category'] = self::CATEGORY_RESTRICTED;
        $_GET['api'] = 1;
        $this->bxSetProtected($this->_oModule, '_bIsApi', true);

        $aResult = $this->_oModule->serviceBrowseCategory('table');

        // the API answers with a list of blocks: a message block here
        $this->assertIsArray($aResult);
        $this->assertSame('msg', $aResult[0]['type'] ?? '');
        $this->assertStringContainsString(_t('_sys_txt_access_denied'), (string)($aResult[0]['data'] ?? ''));
    }

    public function testTableOfDiscussionsSkipsRestrictedCategory()
    {
        $aIds = $this->_gridIds(['type' => 'latest']);

        $this->assertContains($this->_iOpenDiscussionId, $aIds);
        $this->assertNotContains($this->_iRestrictedDiscussionId, $aIds);
    }

    public function testKeywordSearchSkipsRestrictedCategory()
    {
        $aIds = $this->_gridIds([
            'type' => 'keyword',
            'where' => $this->bxCallProtected($this->_oModule, '_getSearchKeywordDescriptor', self::TITLE),
        ]);

        $this->assertContains($this->_iOpenDiscussionId, $aIds);
        $this->assertNotContains($this->_iRestrictedDiscussionId, $aIds);
    }

    public function testBrowseSkipsRestrictedCategory()
    {
        $oModule = BxDolModule::getInstance('bx_forum');
        bx_import('SearchResult', $oModule->_aModule);

        $oSearch = new BxForumSearchResult('latest');
        $aData = $oSearch->getSearchData();
        $aIds = array_map('intval', array_column(is_array($aData) ? $aData : [], 'id'));

        $this->assertContains($this->_iOpenDiscussionId, $aIds);
        $this->assertNotContains($this->_iRestrictedDiscussionId, $aIds);
    }

    public function testDiscussionInRestrictedCategoryIsNotViewable()
    {
        $aRestricted = $this->_oModule->_oDb->getContentInfoById($this->_iRestrictedDiscussionId);
        $this->assertIsArray($aRestricted);
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->_oModule->checkAllowedView($aRestricted));

        $aOpen = $this->_oModule->_oDb->getContentInfoById($this->_iOpenDiscussionId);
        $this->assertIsArray($aOpen);
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->_oModule->checkAllowedView($aOpen));
    }

    /**
     * The module and the grid of the discussions are made once and kept: they read the
     * categories of the discussions, which the test changes.
     */
    protected function _resetInstances()
    {
        unset($GLOBALS['bxDolClasses']['BxForumModule'], $GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
    }

    protected function _addDiscussion($iAuthor, $iNow, $iCategory, $sTitle)
    {
        $this->_oDb->query("INSERT INTO `bx_forum_discussions` SET `author` = :author, `added` = :now, `changed` = :now, `lr_timestamp` = :now, `thumb` = 0, `thumb_data` = '', `title` = :title, `cat` = :cat, `multicat` = '', `text` = '<p>Fixture</p>', `text_comments` = '', `lr_profile_id` = :author, `lr_comment_id` = 0, `labels` = ''", [
            'author' => $iAuthor,
            'now' => $iNow,
            'title' => $sTitle,
            'cat' => $iCategory,
        ]);

        return (int)$this->_oDb->lastId();
    }

    /**
     * The ids the module's table of discussions shows with these browse params.
     */
    protected function _gridIds(array $aBrowseParams)
    {
        $oGrid = BxDolGrid::getObjectInstance('bx_forum');
        $oGrid->setBrowseParams($aBrowseParams);

        $aRows = $this->bxCallProtected($oGrid, '_getDataSql', '', '', 'ASC', 0, 100);

        return array_map('intval', array_column(is_array($aRows) ? $aRows : [], 'id'));
    }
}
