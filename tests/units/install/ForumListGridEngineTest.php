<?php

/**
 * The discussion lists (bx_forum, bx_forum_favorite, bx_forum_feature) are drawn by the classic grid on a new site and
 * on an updated one. AG Grid gives every row one fixed height, so a discussion's preview overlapped the row under it,
 * and its rows do not run the votes' and replies' scripts. The forum's moderation grids keep the default engine.
 */
class ForumListGridEngineTest extends \PHPUnit\Framework\TestCase
{
    private const LISTS = ['bx_forum', 'bx_forum_favorite', 'bx_forum_feature'];

    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testANewSiteDrawsTheDiscussionListsWithTheClassicGrid(): void
    {
        $sSql = self::read('modules/boonex/forum/install/sql/enable.sql');

        // The lists are inserted with the other grids, then set to the classic grid.
        $iInsert = strpos($sSql, "('bx_forum_feature', 'Sql',");
        $this->assertNotFalse($iInsert, 'The discussion list grids are not found in enable.sql.');

        $sUpdate = "UPDATE `sys_objects_grid` SET `engine` = '' WHERE `object` IN (@sName, CONCAT(@sName, '_favorite'), CONCAT(@sName, '_feature'));";
        $iUpdate = strpos($sSql, $sUpdate);
        $this->assertNotFalse($iUpdate, 'enable.sql does not set the discussion lists to the classic grid.');
        $this->assertGreaterThan($iInsert, $iUpdate, 'The discussion lists are set to the classic grid before they are inserted.');
        $this->assertStringContainsString("SET @sName = 'bx_forum';", $sSql);

        // The moderation grids are tables: they keep the default engine (AG Grid on a new site).
        $this->assertSame(1, substr_count($sSql, 'SET `engine` ='), 'enable.sql sets the engine of another grid.');
        $this->assertSame(1, preg_match("/-- GRIDS: moderation tools\\nINSERT INTO `sys_objects_grid` \\(([^)]*)\\) VALUES/", $sSql, $aModeration), 'The moderation grids are not found in enable.sql.');
        $this->assertStringNotContainsString('`engine`', $aModeration[1], 'The moderation grids name an engine of their own.');
    }

    public function testAnUpdatedSiteMovesTheDiscussionListsBack(): void
    {
        $aFiles = glob(__DIR__ . '/../../../tests/fixtures/rc5/modules/boonex/forum/migrations/*_enable_list_classic_grid.sql');
        $this->assertCount(1, $aFiles);

        $sSql = str_replace("\r\n", "\n", file_get_contents($aFiles[0]));
        $this->assertStringContainsString('UNA-Migration-Scope: enable', $sSql);
        $this->assertStringContainsString("UPDATE `sys_objects_grid` SET `engine` = '' WHERE `object` IN ('" . implode("', '", self::LISTS) . "') AND `engine` = 'ag';", $sSql);
    }
}
