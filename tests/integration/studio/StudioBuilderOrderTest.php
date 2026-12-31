<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioBuilderOrderTest extends BxDolIntegrationTestCase
{
    public function testRejectedReorderRefreshesOnlyClassicHtmlGrids(): void
    {
        foreach ([['', false, true], ['ag', false, false], ['', true, false]] as [$sEngine, $bApi, $bRefresh]) {
            $oGrid = new class($sEngine, $bApi) extends BxDolStudioGrid {
                public function __construct($sEngine, $bApi)
                {
                    $this->_bIsApi = $bApi;
                    $this->_sObject = 'test_stale_builder';
                    $this->_aOptions = ['table' => 'sys_labels', 'engine' => $sEngine, 'source' => ''];
                    $this->_aMarkers = [];
                }

                protected function getBuilderOrderScope()
                {
                    return '0';
                }

                protected function _getActionResult($aResult)
                {
                    return $aResult;
                }

                public function getCode($isDisplayHeader = true)
                {
                    return $isDisplayHeader ? 'full' : 'rows';
                }
            };
            $aResult = $oGrid->performActionReorder();
            $this->assertSame(_t('_sys_txt_error_entry_update'), $aResult['msg']);
            $this->assertSame($bRefresh ? 'rows' : null, $aResult['grid'] ?? null);
        }
    }


    public function testMenuSlotLimitsAndTies(): void
    {
        $oOrder = new class extends BxDolStudioOrderQuery {
            public function slots($aSlots)
            {
                return $this->getMenuSlots($aSlots);
            }
        };

        $this->assertSame([1000, 2000, 9999, 10000, 10010], $oOrder->slots([1, 1, 9999, 9999, 10010]));
        $this->assertSame([1000, 2000, 3000, 9999], $oOrder->slots([1, 2, 10000, 9999]));
        $this->assertSame([1000, 2000, 3000, 9999, 10010], $oOrder->slots([1, 2, 10011, 9999, 10010]));
        $this->assertSame([9999, 99999], $oOrder->slots([9999, 99999]));
        $this->assertSame(range(1000, 9000, 1000), $oOrder->slots(range(1, 9)));
        $this->assertSame(range(909, 9090, 909), $oOrder->slots(range(1, 10)));
        $this->assertFalse($oOrder->slots([2147483647, 2147483647]));
        $this->assertFalse($oOrder->slots(array_fill(0, 9998, 1)));
        $this->assertFalse($oOrder->slots(array_fill(0, 9999, 1)));
    }

    private function addMenuItem($oDb, string $sSet, int $iPosition): int
    {
        $oDb->query("INSERT INTO `sys_menu_items` SET " . $oDb->arrayToSQL([
            'set_name' => $sSet, 'module' => 'custom', 'name' => 'test-' . $iPosition, 'title_system' => '', 'title' => 'Test',
            'link' => '', 'onclick' => '', 'target' => '', 'icon' => '', 'addon' => '', 'markers' => '', 'submenu_object' => '',
            'visibility_custom' => '', 'config_api' => '', 'active' => 1, 'order' => $iPosition,
        ]));
        return (int)$oDb->lastId();
    }

    public function testAddedAndImportedMenuPositionsAvoidReservedSlots(): void
    {
        $oDb = BxDolDb::getInstance();
        $oNavigation = new BxDolStudioNavigationQuery();
        $sSet = 'test_append_' . bin2hex(random_bytes(4));
        try {
            $this->assertSame(1, $oNavigation->getNextItemOrder($sSet));
            $this->addMenuItem($oDb, $sSet, 9999);
            $this->assertSame(1, $oNavigation->getNextItemOrder($sSet));
            $this->addMenuItem($oDb, $sSet, 9998);
            $this->assertSame(10000, $oNavigation->getNextItemOrder($sSet));
            $this->addMenuItem($oDb, $sSet, 10010);
            $this->assertSame(10011, $oNavigation->getNextItemOrder($sSet));
            $this->addMenuItem($oDb, $sSet, 2147483647);
            $this->assertFalse($oNavigation->getNextItemOrder($sSet));
        }
        finally {
            $oDb->query("DELETE FROM `sys_menu_items` WHERE `set_name` = :set", ['set' => $sSet]);
        }
    }

    public function testMovingAnAppendedItemDoesNotDisplaceReservedMenuItems(): void
    {
        $oDb = BxDolDb::getInstance();
        $oOrder = new BxDolStudioOrderQuery();
        $oNavigation = new BxDolStudioNavigationQuery();
        $sSet = 'test_move_' . bin2hex(random_bytes(4));
        $aBindings = ['set' => $sSet];
        $read = fn() => array_map('intval', $oDb->getPairs("SELECT `id`, `order` FROM `sys_menu_items` WHERE `set_name` = :set ORDER BY `order`, `id`", 'id', 'order', $aBindings));

        foreach([[9999], [9999, 10010]] as $aTail) {
            $aIds = [];
            try {
                foreach(array_merge([1, 2], $aTail, [max($aTail) + 1]) as $iPosition)
                    $aIds[] = $this->addMenuItem($oDb, $sSet, $iPosition);

                $iNew = array_pop($aIds);
                // A legacy custom item may start after More and move directly before it.
                $aBeforeMore = $aIds;
                array_splice($aBeforeMore, 2, 0, [$iNew]);
                $this->assertTrue($oOrder->reorderGrid('sys_menu_items', $sSet, $aBeforeMore));
                $this->assertSame(array_combine($aBeforeMore, array_merge([1000, 2000, 3000], $aTail)), $read());

                $oDb->query("UPDATE `sys_menu_items` SET `order` = :position WHERE `id` = :id", ['position' => max($aTail) + 1, 'id' => $iNew]);
                $aMoved = array_merge([$iNew], $aIds);
                $this->assertTrue($oOrder->reorderGrid('sys_menu_items', $sSet, $aMoved));
                $this->assertSame(array_combine($aMoved, array_merge([1000, 2000, 3000], $aTail)), $read());
                $this->assertSame(3001, $oNavigation->getNextItemOrder($sSet));

                // Moving a reserved item into the ordinary group must not promote its neighbour.
                $iFirstTail = $aIds[2];
                unset($aMoved[3]);
                array_unshift($aMoved, $iFirstTail);
                $this->assertTrue($oOrder->reorderGrid('sys_menu_items', $sSet, $aMoved));
                $this->assertSame(array_combine($aMoved, array_merge([1000, 2000, 3000, 4000], array_slice($aTail, 1))), $read());
            }
            finally {
                $oDb->query("DELETE FROM `sys_menu_items` WHERE `set_name` = :set", $aBindings);
            }
        }
    }

    public function testMenuReorderKeepsSpaceForModuleInstallation(): void
    {
        $oDb = BxDolDb::getInstance();
        $oOrder = new BxDolStudioOrderQuery();
        $sSet = 'test_order_' . bin2hex(random_bytes(4));
        $aBindings = ['set' => $sSet];
        $read = fn() => $oDb->getPairs("SELECT `id`, `order` FROM `sys_menu_items` WHERE `set_name` = :set ORDER BY `order`, `id`", 'id', 'order', $aBindings);
        $aIds = [];
        try {
            foreach(array_merge(range(1, 28), [9999, 10010]) as $iPosition)
                $aIds[] = $this->addMenuItem($oDb, $sSet, $iPosition);

            [$aIds[1], $aIds[27]] = [$aIds[27], $aIds[1]];
            $this->assertTrue($oOrder->reorderGrid('sys_menu_items', $sSet, $aIds));
            $aSaved = $read();
            $this->assertSame($aIds, array_keys($aSaved));
            $aSlots = array_map('intval', array_values($aSaved));
            $this->assertSame([9999, 10010], array_slice($aSlots, -2));
            $this->assertGreaterThan(1, $aSlots[0]);
            $this->assertSame(range($aSlots[0], $aSlots[0] * 28, $aSlots[0]), array_slice($aSlots, 0, 28));

            // The Ads installer appends one position after the last active ordinary item.
            $iNext = (int)$oDb->getOne("SELECT MAX(`order`) + 1 FROM `sys_menu_items` WHERE `set_name` = :set AND `active` = 1 AND `order` < 9999", $aBindings);
            $this->assertGreaterThan($aSlots[27], $iNext);
            $this->assertLessThan($aSlots[28], $iNext);

            $this->assertFalse($oOrder->reorderGrid('sys_menu_items', $sSet, [$aIds[28], $aIds[0]]));
            $this->assertSame($aSaved, $read());
            $this->assertTrue($oOrder->reorderGrid('sys_menu_items', $sSet, [$aIds[1], $aIds[0]]));
            $aPartial = $read();
            $this->assertSame($aSaved[$aIds[1]], $aPartial[$aIds[0]]);
            $this->assertSame($aSaved[$aIds[0]], $aPartial[$aIds[1]]);
            $this->assertSame(array_values($aSaved), array_values($aPartial));
        }
        finally {
            $oDb->query("DELETE FROM `sys_menu_items` WHERE `set_name` = :set", $aBindings);
        }
    }

    public function testReorderSpacesACompleteDisplayAndReusesPartialSlots(): void
    {
        $oDb = BxDolDb::getInstance();
        $oOrder = new BxDolStudioOrderQuery();
        $sScope = 'test_order_' . bin2hex(random_bytes(4));
        $sTable = 'sys_form_display_inputs';
        $aBindings = ['scope' => $sScope];
        $read = fn() => $oDb->getPairs("SELECT `id`, `order` FROM `sys_form_display_inputs` WHERE `display_name` = :scope ORDER BY `order`", 'id', 'order', $aBindings);
        try {
            foreach(['one', 'two', 'three', 'four'] as $i => $sName)
                $oDb->query("INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `order`) VALUES (:scope, :name, :position)", $aBindings + ['name' => $sName, 'position' => $i + 1]);

            $aIds = array_keys($read());
            $this->assertCount(4, $aIds);
            [$a, $b, $c, $d] = $aIds;
            $this->assertTrue($oOrder->reorderGrid($sTable, $sScope, [(string)$d, (string)$c]));
            $this->assertEquals([$a => 1, $b => 2, $d => 3, $c => 4], $read());
            $this->assertTrue($oOrder->reorderGrid($sTable, $sScope, [$b, $c, $d, $a]));
            $this->assertEquals([$b => 1000, $c => 2000, $d => 3000, $a => 4000], $read());
            $this->assertTrue($oOrder->reorderGrid($sTable, $sScope, [$a, $b]));
            $aExpected = [$a => 1000, $c => 2000, $d => 3000, $b => 4000];
            $this->assertEquals($aExpected, $read());

            foreach([false, [], [$a, $a], [$b, 0], [[$c]], [$d, '1.5'], [$a, $d + 1]] as $aInvalid)
                $this->assertFalse($oOrder->reorderGrid($sTable, $sScope, $aInvalid));
            $this->assertFalse($oOrder->reorderGrid($sTable, 'other_' . $sScope, $aIds));
            $this->assertFalse($oOrder->reorderGrid('sys_roles', $sScope, $aIds));
            $this->assertEquals($aExpected, $read());
        }
        finally {
            $oDb->query("DELETE FROM `sys_form_display_inputs` WHERE `display_name` = :scope", $aBindings);
        }
    }

    public function testPageReorderMovesBlocksAcrossCellsIncludingHidden(): void
    {
        $oDb = BxDolDb::getInstance();
        $oOrder = new BxDolStudioOrderQuery();
        $sPage = 'test_page_' . bin2hex(random_bytes(4));
        $aBindings = ['page' => $sPage];
        $read = fn() => $oDb->getAll("SELECT `id`, `cell_id`, `order` FROM `sys_pages_blocks` WHERE `object` = :page ORDER BY `id`", $aBindings);
        try {
            for($i = 0; $i < 4; $i++)
                $oDb->query("INSERT INTO `sys_pages_blocks` (`object`, `module`, `cell_id`, `order`, `title_system`, `title`, `icon`, `header_icon`, `content`, `text`, `text_updated`, `help`, `config_api`)
                    VALUES (:page, 'system', 1, :position, '', '', '', '', '', '', 0, '', '')", $aBindings + ['position' => $i]);

            $aInitial = $read();
            $this->assertCount(4, $aInitial);
            [$a, $b, $c, $d] = array_column($aInitial, 'id');
            $this->assertFalse($oOrder->reorderPage($sPage, [1 => [$a, $b]]));
            $this->assertFalse($oOrder->reorderPage($sPage, [1 => [$a, $b], 2 => [$b, $c, $d]]));
            $this->assertFalse($oOrder->reorderPage($sPage, [1 => [$a, $b, $c, $d + 1]]));
            $this->assertEquals($aInitial, $read());
            $this->assertTrue($oOrder->reorderPage($sPage, [0 => [$c], 1 => [$d, $b], 2 => [$a]]));
            $aRows = $read();
            $this->assertEquals([2, 1, 0, 1], array_column($aRows, 'cell_id'));
            $this->assertEquals([1000, 2000, 1000, 1000], array_column($aRows, 'order'));
        }
        finally {
            $oDb->query("DELETE FROM `sys_pages_blocks` WHERE `object` = :page", $aBindings);
        }
    }
}
