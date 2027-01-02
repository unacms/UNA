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


    public function testNewPositionsLeaveRoomWithoutOverflow(): void
    {
        foreach ([[null, 1000], [-4, 1000], [0, 1000], [17, 1000], [1000, 2000], [1999, 2000],
            [2147483646, 2147483647], [2147483647, false]] as [$iMax, $mExpected])
            $this->assertSame($mExpected, BxDolStudioOrderQuery::nextPosition($iMax));

        $this->assertSame(2147484000, BxDolStudioOrderQuery::nextPosition(2147483647, 4294967295));
        $this->assertFalse(BxDolStudioOrderQuery::nextPosition(4294967295, 4294967295));
    }

    public function testNewPageBlocksAppendWithinTheirOwnColumn(): void
    {
        $oPage = new BxDolStudioBuilderPageQuery();
        $sPage = 'test_append_' . bin2hex(random_bytes(4));
        $aBlock = ['object' => $sPage, 'module' => 'system', 'title' => '', 'title_system' => '',
            'icon' => '', 'header_icon' => '', 'content' => '', 'text' => '', 'text_updated' => 0, 'help' => '', 'config_api' => ''];
        try {
            foreach ([['order' => 2999], ['cell_id' => 2], ['cell_id' => 0], [], ['cell_id' => 2], ['cell_id' => 0, 'order' => 2147483647]] as $aSettings)
                $this->assertNotFalse($oPage->insertBlock($aSettings + $aBlock));

            $this->assertFalse($oPage->insertBlock(['cell_id' => 0] + $aBlock));
            $this->assertEquals([2999, 1000, 1000, 3000, 2000, 2147483647],
                $oPage->getColumn("SELECT `order` FROM `sys_pages_blocks` WHERE `object` = :page ORDER BY `id`", ['page' => $sPage]));
        }
        finally {
            $oPage->query("DELETE FROM `sys_pages_blocks` WHERE `object` = :page", ['page' => $sPage]);
        }
    }

    public function testNewDisplayInputsAppendOnceAndStayInactive(): void
    {
        $oForms = new BxDolStudioFormsQuery();
        $sDisplay = 'test_display_' . bin2hex(random_bytes(4));
        $aWhere = ['display' => $sDisplay];
        try {
            $oForms->addDisplay(['display_name' => $sDisplay, 'object' => 'sys_login', 'module' => 'system', 'title' => '']);
            $aNames = $oForms->getColumn("SELECT `name` FROM `sys_form_inputs` WHERE `object` = 'sys_login' ORDER BY `id`");
            $this->assertGreaterThan(2, count($aNames));
            $oForms->addDisplayInput(['display_name' => $sDisplay, 'input_name' => array_shift($aNames), 'active' => 1, 'order' => 1042]);
            $this->assertTrue($oForms->checkInputsInDisplays('sys_login', $sDisplay));
            $this->assertFalse($oForms->checkInputsInDisplays('sys_login', $sDisplay));
            $aRows = $oForms->getAll("SELECT * FROM `sys_form_display_inputs` WHERE `display_name` = :display ORDER BY `id`", $aWhere);
            $aOld = array_shift($aRows);
            $this->assertEquals(1042, $aOld['order']);
            $this->assertEquals(1, $aOld['active']);
            $this->assertSame($aNames, array_column($aRows, 'input_name'));
            $this->assertEquals(range(2000, 1000 * (1 + count($aNames)), 1000), array_column($aRows, 'order'));
            $this->assertEquals(0, array_sum(array_column($aRows, 'active')));
        }
        finally {
            $oForms->query("DELETE FROM `sys_form_display_inputs` WHERE `display_name` = :display", $aWhere);
            $oForms->query("DELETE FROM `sys_form_displays` WHERE `display_name` = :display", $aWhere);
        }
    }

    public function testFirstReadAndResetUseIndependentSearchAndSortingOrders(): void
    {
        $oDb = BxDolDb::getInstance();
        $sName = 'test_search_' . bin2hex(random_bytes(4));
        $aObject = ['object' => $sName, 'object_content_info' => $sName];
        $sKey = 'BxDolContentInfo!' . $sName;
        $oLanguage = $GLOBALS['bxDolClasses']['BxDolStudioLanguagesUtils'] ?? null;
        $GLOBALS['bxDolClasses'][$sKey] = new class {
            public function getSearchableFieldsExtended()
            {
                $aText = ['type' => 'text', 'values' => '', 'pass' => 'Xss'];
                return ['title' => $aText, 'body' => $aText];
            }

            public function getSortableFieldsExtended()
            {
                return [['name' => 'date', 'direction' => 'desc'], ['name' => 'title', 'direction' => 'asc']];
            }
        };
        // Avoid writing generated translations or recompiling the site's languages.
        $GLOBALS['bxDolClasses']['BxDolStudioLanguagesUtils'] = new class {
            public function getLanguages() { return []; }
            public function compileLanguage() {}
        };
        try {
            $aObject['fields'] = BxDolSearchExtendedQuery::getSearchFields($aObject);
            $aObject['sortable_fields'] = BxDolSearchExtendedQuery::getSearchSortableFields($aObject);
            foreach (['fields', 'sortable_fields'] as $sType)
                $this->assertEquals([1000, 2000], array_column($aObject[$sType], 'order'));

            $oDb->query("UPDATE `sys_search_extended_fields` SET `order` = 23 WHERE `object` = :object AND `name` = 'body'", ['object' => $sName]);
            $aObject['fields'] = BxDolSearchExtendedQuery::getSearchFields($aObject);
            $this->assertEquals([23, 1000], array_column($aObject['fields'], 'order'));
            $oSearch = new class($aObject) extends BxDolSearchExtended {
                public function __construct($aObject) { parent::__construct($aObject); }
                public function options() { return $this->_aObject; }
            };
            $this->assertTrue($oSearch->resetSortableFields());
            $this->assertSame($aObject['fields'], $oSearch->options()['fields']);
            $this->assertSame(BxDolSearchExtendedQuery::getSearchSortableFields($aObject), $oSearch->options()['sortable_fields']);
        }
        finally {
            unset($GLOBALS['bxDolClasses'][$sKey], $GLOBALS['bxDolClasses']['BxDolStudioLanguagesUtils']);
            if($oLanguage !== null)
                $GLOBALS['bxDolClasses']['BxDolStudioLanguagesUtils'] = $oLanguage;
            $oDb->query("DELETE FROM `sys_search_extended_fields` WHERE `object` = :object", ['object' => $sName]);
            $oDb->query("DELETE FROM `sys_search_extended_sorting_fields` WHERE `object` = :object", ['object' => $sName]);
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
            $this->assertSame(1000, $oNavigation->getNextItemOrder($sSet));
            $this->addMenuItem($oDb, $sSet, 9999);
            $this->assertSame(1000, $oNavigation->getNextItemOrder($sSet));
            $this->addMenuItem($oDb, $sSet, 9000);
            $this->assertSame(9001, $oNavigation->getNextItemOrder($sSet));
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
                $this->assertSame(4000, $oNavigation->getNextItemOrder($sSet));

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
