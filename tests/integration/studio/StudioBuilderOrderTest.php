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
