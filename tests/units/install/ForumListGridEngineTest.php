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

        $this->assertSame(1, preg_match("/-- GRIDS: main\\n(?:--[^\\n]*\\n)*INSERT INTO `sys_objects_grid` \\(([^)]*)\\) VALUES\\n(.*?);\\n/s", $sSql, $aMatch), 'The main grids are not found in enable.sql.');

        $aColumns = array_map(fn($s) => trim($s, " `"), explode(',', $aMatch[1]));
        $iEngine = array_search('engine', $aColumns, true);
        $this->assertNotFalse($iEngine, 'The main grids do not name their engine.');

        $aSeen = [];
        foreach (explode("\n", trim($aMatch[2])) as $sRow) {
            $this->assertSame(1, preg_match("/^\\((.*)\\),?$/", trim($sRow), $aRow), 'Not a row: ' . $sRow);
            $aValues = str_getcsv($aRow[1], ',', "'", '\\');
            $this->assertCount(count($aColumns), $aValues, 'Columns and values differ: ' . $sRow);

            $sObject = trim($aValues[0]) === '@sName' ? 'bx_forum' : trim($aValues[0]);
            $this->assertSame('', trim($aValues[$iEngine]), $sObject . ' is not drawn by the classic grid.');
            $aSeen[] = $sObject;
        }

        $this->assertEqualsCanonicalizing(self::LISTS, $aSeen);

        // The moderation grids are tables: they keep the default engine (AG Grid on a new site).
        $this->assertSame(1, preg_match("/-- GRIDS: moderation tools\\nINSERT INTO `sys_objects_grid` \\(([^)]*)\\) VALUES/", $sSql, $aModeration), 'The moderation grids are not found in enable.sql.');
        $this->assertStringNotContainsString('`engine`', $aModeration[1], 'The moderation grids name an engine of their own.');
    }

    public function testAnUpdatedSiteMovesTheDiscussionListsBack(): void
    {
        $aFiles = glob(__DIR__ . '/../../../modules/boonex/forum/migrations/*_enable_list_classic_grid.sql');
        $this->assertCount(1, $aFiles);

        $sSql = str_replace("\r\n", "\n", file_get_contents($aFiles[0]));
        $this->assertStringContainsString('UNA-Migration-Scope: enable', $sSql);
        $this->assertStringContainsString("UPDATE `sys_objects_grid` SET `engine` = '' WHERE `object` IN ('" . implode("', '", self::LISTS) . "') AND `engine` = 'ag';", $sSql);
    }
}
