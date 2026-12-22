<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Browse params (bp) that come with a request to the Discussions grid: select, join and group_by are the grid's own,
 * and a 'where' keeps the conditions on the fields and with the operators of the module's browse services, which come
 * back with pagination. The rest of bp (type, per_page) is taken as before.
 */
#[Group('integration')]
class ForumGridBrowseParamsTest extends BxDolIntegrationTestCase
{
    protected $_aGetBackup;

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
        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        $_GET = $this->_aGetBackup ?? [];
        parent::tearDown();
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
