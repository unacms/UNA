<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PageRowsDbTest extends BxDolIntegrationTestCase
{
    public function testGridRespectsSiteAndAppVisibilityAndPreservesEmptyCells(): void
    {
        $oDb = BxDolDb::getInstance();
        $sObject = 'test_page_rows_' . bin2hex(random_bytes(6));
        $aRows = BxDolPageRows::parse('!1;1:2');
        $oQuery = new BxDolPageQuery([
            'object' => $sObject,
            'grid_rows' => $aRows,
            'cells_number' => BxDolPageRows::countCells($aRows),
        ]);

        try {
            foreach ([
                [0, 'inactive', 1, 1, 1],
                [1, 'site', 1, 0, 2],
                [1, 'both', 1, 1, 1],
                [3, 'app', 0, 1, 1],
                [4, 'outside', 1, 1, 1],
            ] as [$iCell, $sTitle, $iSite, $iApp, $iOrder]) {
                $oDb->query("INSERT INTO `sys_pages_blocks`
                    (`object`, `module`, `cell_id`, `title`, `active`, `active_api`, `order`, `title_system`, `icon`, `header_icon`, `content`, `text`, `text_updated`, `help`, `config_api`)
                    VALUES (:object, 'system', :cell, :title, :site, :app, :position, '', '', '', '', '', 0, '', '')",
                    ['object' => $sObject, 'cell' => $iCell, 'title' => $sTitle, 'site' => $iSite, 'app' => $iApp, 'position' => $iOrder]);
            }

            $aSite = $oQuery->getPageBlocks();
            $aApp = $oQuery->getPageBlocks(true);
            foreach ([$aSite, $aApp] as $aCells) {
                $this->assertSame(['cell_1', 'cell_2', 'cell_3'], array_keys($aCells));
                $this->assertSame([], $aCells['cell_2']);
            }
            $this->assertSame(['both', 'site'], array_column($aSite['cell_1'], 'title'));
            $this->assertSame([], $aSite['cell_3']);
            $this->assertSame(['both'], array_column($aApp['cell_1'], 'title'));
            $this->assertSame(['app'], array_column($aApp['cell_3'], 'title'));
        } finally {
            $oDb->query("DELETE FROM `sys_pages_blocks` WHERE `object` = :object", ['object' => $sObject]);
        }
    }
}
