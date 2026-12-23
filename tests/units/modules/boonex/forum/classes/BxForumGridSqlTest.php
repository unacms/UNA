<?php

/**
 * The Discussions grid builds the parts of its query from browse params (select, join, where, group_by): names of
 * tables, aliases and fields are letters, digits and underscores, operators and join types come from short lists, and
 * a part that has anything else is left out.
 */
class BxForumGridSqlTest extends BxDolTestCase
{
    protected $_aGetBackup;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions are not installed.');

        $this->_aGetBackup = $_GET;
        unset($_GET['bp']);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);
        $_GET = $this->_aGetBackup ?? [];

        parent::tearDown();
    }

    protected function grid()
    {
        unset($GLOBALS['bxDolClasses']['BxDolGrid!bx_forum']);

        $oGrid = BxDolGrid::getObjectInstance('bx_forum');
        $this->assertNotFalse($oGrid);

        return $oGrid;
    }

    public function testColumnNames(): void
    {
        $oGrid = $this->grid();

        $this->assertSame('`bx_forum_discussions`.`title`', $this->bxCallProtected($oGrid, '_getSqlColumn', 'title', 'bx_forum_discussions'));
        $this->assertSame('`title`', $this->bxCallProtected($oGrid, '_getSqlColumn', 'title'));

        foreach (['ti tle', 'ti-tle', 'ti`tle', 'ti.tle', '', ['title']] as $mixedName) {
            $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlColumn', $mixedName), var_export($mixedName, true));
            $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlColumn', 'title', $mixedName ?: 'a b'), var_export($mixedName, true));
        }
    }

    public function testSelectAndGroupBy(): void
    {
        $oGrid = $this->grid();

        $this->assertSame('`tco`.`cmt_author_id`', $this->bxCallProtected($oGrid, '_getSqlSelectFromGroup', ['tbla' => 'tco', 'fld' => 'cmt_author_id']));
        $this->assertSame('`bx_forum_discussions`.`id`', $this->bxCallProtected($oGrid, '_getSqlGroupByFromGroup', ['tbl' => 'bx_forum_discussions', 'fld' => 'id']));

        $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlSelectFromGroup', ['fld' => 'id x']));
        $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlGroupByFromGroup', ['tbl' => 'a-b', 'fld' => 'id']));
    }

    public function testJoin(): void
    {
        $oGrid = $this->grid();

        $aJoin = ['tp' => 'LEFT', 'tbl1' => 'bx_forum_cmts', 'tbl1a' => 'tco', 'fld1' => 'cmt_object_id', 'tbl2' => 'bx_forum_discussions', 'fld2' => 'id'];
        $this->assertSame('LEFT JOIN `bx_forum_cmts` AS `tco` ON (`tco`.`cmt_object_id` = `bx_forum_discussions`.`id`)', $this->bxCallProtected($oGrid, '_getSqlJoinFromGroup', $aJoin));

        foreach (['CROSS', 'left', 'LEFT OUTER', ''] as $sType)
            $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlJoinFromGroup', array_merge($aJoin, ['tp' => $sType])), $sType);

        foreach (['tbl1', 'tbl1a', 'fld1', 'tbl2', 'fld2'] as $sKey)
            $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlJoinFromGroup', array_merge($aJoin, [$sKey => 'a b'])), $sKey);
    }

    public function testWhereOperators(): void
    {
        $oGrid = $this->grid();

        $this->assertSame("`featured` <> '0'", $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['fld' => 'featured', 'val' => 0, 'opr' => '<>']));
        $this->assertSame("`bx_forum_discussions`.`author` IN (1,2)", $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['tbl' => 'bx_forum_discussions', 'fld' => 'author', 'val' => [1, 2], 'opr' => 'IN']));
        $this->assertSame("`title` LIKE '%word%'", $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['fld' => 'title', 'val' => 'word', 'opr' => 'LIKE']));

        foreach (['REGEXP', 'SOUNDS LIKE', 'like', '', '= 1 AND'] as $sOperator)
            $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['fld' => 'title', 'val' => 'word', 'opr' => $sOperator]), $sOperator);

        $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['fld' => 'author', 'val' => 1, 'opr' => 'IN']), 'IN takes a list');
        $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['fld' => 'author', 'val' => [1], 'opr' => '=']), '= takes one value');
        $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['fld' => 'ti tle', 'val' => 'word', 'opr' => 'LIKE']));
        $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['tbl' => 'a b', 'fld' => 'title', 'val' => 'word', 'opr' => 'LIKE']));
    }

    public function testWhereGroupOperator(): void
    {
        $oGrid = $this->grid();
        $aCnds = [['fld' => 'title', 'val' => 'a', 'opr' => 'LIKE'], ['fld' => 'text', 'val' => 'b', 'opr' => 'LIKE']];

        $this->assertSame("(`title` LIKE '%a%' OR `text` LIKE '%b%')", $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['grp' => true, 'opr' => 'OR', 'cnds' => $aCnds]));

        foreach (['XOR', 'or', '', 'OR 1'] as $sOperator)
            $this->assertSame('', $this->bxCallProtected($oGrid, '_getSqlWhereFromGroup', ['grp' => true, 'opr' => $sOperator, 'cnds' => $aCnds]), $sOperator);
    }
}
