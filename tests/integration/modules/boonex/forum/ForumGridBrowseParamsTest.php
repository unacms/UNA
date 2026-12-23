<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Browse params (bp) that come with a request to the Discussions grid: only the params the module's browse services
 * set are kept, select, join and group_by are the grid's own, and a 'where' keeps the conditions on the fields and with
 * the operators of the module's browse services, which come back with pagination. An author or contexts from a request
 * don't open discussions the viewer may not see.
 */
#[Group('integration')]
class ForumGridBrowseParamsTest extends BxDolIntegrationTestCase
{
    const TOKEN = 'ForumGridBrowseParamsTestProbe';

    protected $_aGetBackup;
    protected $_aDiscussionIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions are not installed.');

        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        foreach ($this->_aDiscussionIds as $iId)
            BxDolDb::getInstance()->query("DELETE FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => $iId]);
        $this->_aDiscussionIds = [];

        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        $_GET = $this->_aGetBackup ?? [];
        parent::tearDown();
    }

    protected function addDiscussion(int $iAuthor, string $sAllowViewTo): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_forum_discussions` SET `author` = :author, `added` = :now, `changed` = :now, `lr_timestamp` = :now, `thumb` = 0, `thumb_data` = '', `title` = :title, `cat` = 0, `multicat` = '', `text` = :text, `text_comments` = '', `lr_profile_id` = :author, `lr_comment_id` = 0, `labels` = '', `allow_view_to` = :allow", [
            'author' => $iAuthor,
            'now' => time(),
            'title' => self::TOKEN,
            'text' => '<p>' . self::TOKEN . '</p>',
            'allow' => $sAllowViewTo,
        ]);

        return $this->_aDiscussionIds[] = (int)$oDb->lastId();
    }

    /**
     * The ids the grid finds with these browse params coming with a request.
     */
    protected function requestIds(array $aBrowseParams): array
    {
        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        $_GET['bp'] = urlencode(json_encode($aBrowseParams));

        $oGrid = BxDolGrid::getObjectInstance('bx_forum');
        $this->assertNotFalse($oGrid);

        $aRows = $this->bxCallProtected($oGrid, '_getDataSql', '', '', 'ASC', 0, 100);

        return array_map('intval', array_column(is_array($aRows) ? $aRows : [], 'id'));
    }

    /**
     * The member signed in, and an active profile of another account as the author of the others' discussions.
     */
    protected function memberAndOtherProfile(): array
    {
        $this->bxLoginAsUser();

        $iMember = (int)bx_get_logged_profile_id();
        $iOther = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_profiles` WHERE `account_id` <> :account AND `type` <> 'system' AND `status` = 'active' ORDER BY `id` LIMIT 1", [
            'account' => (int)getLoggedId(),
        ]);
        if (!$iOther)
            $this->markTestSkipped('No active profile of another account.');

        return [$iMember, $iOther];
    }

    public function testOnlyListedParamsAreTakenFromARequest(): void
    {
        $aBrowseParams = $this->browseParams([
            'type' => 'new',
            'author' => 1,
            'include_contexts' => 1,
            'per_page' => 20,
            'empty_message' => 1,
            'unit_view' => 'table',
            'tbl' => 'sys_accounts',
        ]);

        $this->assertSame(['type', 'author', 'include_contexts', 'per_page', 'empty_message'], array_keys($aBrowseParams));
    }

    public function testNonScalarParamsAreNotTakenFromARequest(): void
    {
        $aBrowseParams = $this->browseParams(['type' => ['new'], 'author' => [1], 'per_page' => 20]);

        $this->assertSame(['per_page'], array_keys($aBrowseParams));
    }

    public function testRequestWithNothingListedSetsNoParams(): void
    {
        foreach ([['select' => ['fld' => 'id']], ['type' => ['x']], ['unit_view' => 'table']] as $aRequest) {
            unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
            $_GET['bp'] = urlencode(json_encode($aRequest));

            $oGrid = BxDolGrid::getObjectInstance('bx_forum');
            $this->assertNotFalse($oGrid);

            $this->assertEmpty($this->bxGetProtected($oGrid, '_aBrowseParams', BxDolGrid::class), json_encode($aRequest));
            $this->assertArrayNotHasKey('bp', $this->bxGetProtected($oGrid, '_aQueryAppend', BxBaseGrid::class), json_encode($aRequest));
        }
    }

    public function testWhereKeepsOperatorsOfEachField(): void
    {
        $aBrowseParams = $this->browseParams(['type' => 'new', 'where' => ['grp' => true, 'opr' => 'AND', 'cnds' => [
            ['fld' => 'author', 'val' => 1, 'opr' => '='],
            ['fld' => 'keyword_comment', 'val' => ['a', 'b'], 'opr' => 'IN'],
            ['fld' => 'author_comment', 'val' => 1, 'opr' => '='],
            ['fld' => 'title', 'val' => 'word', 'opr' => '='],
            ['fld' => 'cat', 'val' => 'word', 'opr' => 'LIKE'],
            ['fld' => 'keyword_comment', 'val' => 'word', 'opr' => 'LIKE'],
        ]]]);

        $this->assertSame(['grp' => true, 'opr' => 'AND', 'cnds' => [
            ['fld' => 'author', 'val' => 1, 'opr' => '='],
            ['fld' => 'keyword_comment', 'val' => 'word', 'opr' => 'LIKE'],
        ]], $aBrowseParams['where']);
    }

    /**
     * A member who names themselves the author sees all of their own discussions, and still none of the others' they
     * may not see.
     */
    public function testAuthorFromRequestKeepsPrivacyOfOthers(): void
    {
        [$iMember, $iOther] = $this->memberAndOtherProfile();
        $iOwn = $this->addDiscussion($iMember, BX_DOL_PG_MEONLY);
        $iOthers = $this->addDiscussion($iOther, BX_DOL_PG_MEONLY);

        $aWhere = ['fld' => 'text', 'val' => self::TOKEN, 'opr' => 'LIKE'];
        foreach (['new', 'author', 'latest'] as $sType) {
            $aIds = $this->requestIds(['type' => $sType, 'author' => $iMember, 'where' => $aWhere]);

            $this->assertContains($iOwn, $aIds, $sType);
            $this->assertNotContains($iOthers, $aIds, $sType);
        }
    }

    public function testContextsFromRequestAreOnlyForPartaken(): void
    {
        [, $iOther] = $this->memberAndOtherProfile();
        $iInContext = $this->addDiscussion($iOther, (string)(-$iOther));

        $aIds = $this->requestIds(['type' => 'new', 'include_contexts' => 1, 'where' => ['fld' => 'text', 'val' => self::TOKEN, 'opr' => 'LIKE']]);

        $this->assertNotContains($iInContext, $aIds);
    }

    /**
     * The browse params the grid keeps from a request with these.
     */
    protected function browseParams(array $aBrowseParams): array
    {
        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        $_GET['bp'] = urlencode(json_encode($aBrowseParams));

        $oGrid = BxDolGrid::getObjectInstance('bx_forum');
        $this->assertNotFalse($oGrid);

        return (array)$this->bxGetProtected($oGrid, '_aBrowseParams', BxDolGrid::class);
    }

    public function testQueryPartsOfTheGridAreNotTakenFromARequest(): void
    {
        $aBrowseParams = $this->browseParams([
            'type' => 'new',
            'per_page' => 20,
            'select' => ['tbl' => 'bx_forum_discussions', 'fld' => 'id'],
            'join' => ['tp' => 'LEFT', 'tbl1' => 'bx_forum_cmts', 'fld1' => 'cmt_object_id', 'tbl2' => 'bx_forum_discussions', 'fld2' => 'id'],
            'group_by' => ['tbl' => 'bx_forum_discussions', 'fld' => 'id'],
        ]);

        $this->assertArrayNotHasKey('select', $aBrowseParams);
        $this->assertArrayNotHasKey('join', $aBrowseParams);
        $this->assertArrayNotHasKey('group_by', $aBrowseParams);
        $this->assertSame('new', $aBrowseParams['type']);
        $this->assertSame(20, (int)$aBrowseParams['per_page']);
    }

    public function testWhereKeepsListedFieldsAndOperators(): void
    {
        $aBrowseParams = $this->browseParams(['type' => 'new', 'where' => ['grp' => true, 'opr' => 'AND', 'cnds' => [
            ['fld' => 'title', 'val' => 'word', 'opr' => 'LIKE'],
            ['tbl' => 'bx_forum_discussions', 'fld' => 'author', 'val' => [1, 2], 'opr' => 'IN'],
            ['fld' => 'status', 'val' => 'hidden', 'opr' => '='],
            ['fld' => 'cat', 'val' => 1, 'opr' => '<>'],
            ['fld' => 'cat', 'val' => [1], 'opr' => '='],
            ['grp' => true, 'opr' => 'OR', 'cnds' => [['fld' => 'text', 'val' => 'word', 'opr' => 'LIKE']]],
            ['grp' => true, 'opr' => 'XOR', 'cnds' => [['fld' => 'text', 'val' => 'word', 'opr' => 'LIKE']]],
        ]]]);

        $this->assertSame(['grp' => true, 'opr' => 'AND', 'cnds' => [
            ['fld' => 'title', 'val' => 'word', 'opr' => 'LIKE'],
            ['fld' => 'author', 'val' => [1, 2], 'opr' => 'IN'],
            ['grp' => true, 'opr' => 'OR', 'cnds' => [['fld' => 'text', 'val' => 'word', 'opr' => 'LIKE']]],
        ]], $aBrowseParams['where']);
    }

    public function testWhereWithNothingListedIsDropped(): void
    {
        foreach ([
            ['fld' => 'status', 'val' => 'hidden', 'opr' => '='],
            ['fld' => 'title', 'val' => 'word', 'opr' => 'REGEXP'],
            ['grp' => true, 'opr' => 'OR', 'cnds' => [['fld' => 'status', 'val' => 'hidden', 'opr' => '=']]],
            'title',
        ] as $mixedWhere)
            $this->assertArrayNotHasKey('where', $this->browseParams(['type' => 'new', 'where' => $mixedWhere]), json_encode($mixedWhere));
    }

    public function testWhereGroupsNestThreeLevels(): void
    {
        $aCnd = ['fld' => 'title', 'val' => 'word', 'opr' => 'LIKE'];
        $aGroup = fn(array $aCnd) => ['grp' => true, 'opr' => 'AND', 'cnds' => [$aCnd]];

        $this->assertArrayHasKey('where', $this->browseParams(['type' => 'new', 'where' => $aGroup($aGroup($aGroup($aCnd)))]));
        $this->assertArrayNotHasKey('where', $this->browseParams(['type' => 'new', 'where' => $aGroup($aGroup($aGroup($aGroup($aCnd))))]));
    }

    /**
     * A search's conditions, set by the module, go out with the grid's links and come back unchanged.
     */
    public function testSearchConditionsComeBackWithPagination(): void
    {
        $oModule = BxDolModule::getInstance('bx_forum');
        $aWhere = ['grp' => true, 'opr' => 'AND', 'cnds' => [
            $this->bxCallProtected($oModule, '_getSearchAuthorDescriptor', [1, 2]),
            $this->bxCallProtected($oModule, '_getSearchKeywordDescriptor', 'word'),
        ]];

        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum'], $_GET['bp']);
        $oGrid = BxDolGrid::getObjectInstance('bx_forum');
        $oGrid->setBrowseParams(['type' => 'new', 'where' => $aWhere]);
        $sQueryAppend = $this->bxGetProtected($oGrid, '_aQueryAppend', BxBaseGrid::class)['bp'];

        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        $_GET['bp'] = $sQueryAppend;
        $oGrid = BxDolGrid::getObjectInstance('bx_forum');

        $this->assertEquals($aWhere, $this->bxGetProtected($oGrid, '_aBrowseParams', BxDolGrid::class)['where']);
    }

    public function testDisplayWithUnlistedParamsLoads(): void
    {
        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        $_GET['bp'] = urlencode(json_encode([
            'type' => 'new',
            'select' => ['fld' => 'na me'],
            'where' => ['fld' => 'title', 'val' => 'word', 'opr' => 'SOUNDS LIKE'],
        ]));
        $_GET['api'] = 1;

        $aResult = BxDolService::call('system', 'perfom_action_api', [['object' => 'bx_forum', 'action' => 'display']], 'TemplServiceGrid', true);

        $this->assertIsArray($aResult);
        $this->assertArrayHasKey('settings', $aResult);
    }
}
