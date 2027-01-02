<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class NavigationItemsCountTest extends BxDolIntegrationTestCase
{
    public function testMissingSetHasNoCountLinkButAnEmptySetKeepsItsLink(): void
    {
        $aGet = $_GET;
        try {
            unset($_GET['api']);
            foreach(['sys_studio_nav_menus', 'sys_studio_nav_sets'] as $sGrid) {
                $aOptions = BxDolGridQuery::getGridObject($sGrid);
                $oGrid = new $aOptions['override_class_name']($aOptions);
                $oCell = new ReflectionMethod($oGrid, '_getCellItems');
                $aField = ['name' => 'items', 'translatable' => 0];
                $aRow = ['module' => 'system', 'set_name' => 'missing_' . bin2hex(random_bytes(8))];
                $sCell = $oCell->invoke($oGrid, '', 'items', $aField, $aRow);
                $this->assertSame('', trim(strip_tags($sCell)));
                $this->assertStringNotContainsString('href=', $sCell);

                $aRow['set_name'] = 'sys_cmts_item_manage';
                $oGrid->oDb = new class {
                    public int $iCount = 0;

                    public function getSets($aParams, &$aSet, $bReturnCount)
                    {
                        $aSet = ['items_count' => $this->iCount];
                    }
                };
                foreach([0, 5] as $iCount) {
                    $oGrid->oDb->iCount = $iCount;
                    $sCell = $oCell->invoke($oGrid, '', 'items', $aField, $aRow);
                    $this->assertSame((string)$iCount, trim(strip_tags($sCell)));
                    $this->assertStringContainsString('set=sys_cmts_item_manage', $sCell);
                    $this->assertStringContainsString('aria-label=', $sCell);
                }
            }
        }
        finally {
            $_GET = $aGet;
        }
    }
}
