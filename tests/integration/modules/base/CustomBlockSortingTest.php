<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CustomBlockSortingTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
            $this->markTestSkipped('Groups must be installed.');
        }
    }

    public function testGroupTitleOrderIsStableAcrossPages(): void
    {
        $this->bxLoginAsAdmin();
        $oGroups = BxDolModule::getInstance('bx_groups');
        $sSuffix = bin2hex(random_bytes(6));
        $aIds = [];
        try {
            foreach (['Zinc', 'Alder', 'Alder', 'Birch'] as $sTitle) {
                $aResult = $oGroups->serviceEntityAddForcedly(bx_get_logged_profile_id(), [
                    'group_name' => $sTitle . $sSuffix, 'group_cat' => 1,
                    'join_confirmation' => 0, 'allow_view_to' => BX_DOL_PG_ALL, 'allow_post_to' => 'p'
                ]);
                $this->assertNotEmpty($aResult['content']['id']);
                $aIds[] = (int)$aResult['content']['id'];
            }

            $aExpected = [$aIds[1], $aIds[2], $aIds[3], $aIds[0]];
            foreach (['alphabetical' => $aExpected, 'alphabetical_desc' => array_reverse($aExpected),
                'oldest' => $aIds, 'newest' => array_reverse($aIds)] as $sSort => $aOrder) {
                $aParams = ['sorting' => $sSort, 'per_page' => 1];
                foreach ($aOrder as $iStart => $iExpected) {
                    $oBrowse = $oGroups->getObjectBrowse('recent', ['start' => $iStart] + $aParams);
                    $oBrowse->aCurrent['restriction']['fixture'] = [
                        'table' => $oGroups->_oConfig->CNF['TABLE_ENTRIES'],
                        'field' => $oGroups->_oConfig->CNF['FIELD_ID'], 'operator' => 'in', 'value' => $aIds
                    ];
                    $aRows = $oBrowse->getSearchData();
                    $this->assertCount(1, $aRows);
                    $this->assertSame($iExpected, (int)$aRows[0]['id'], $sSort);
                }
                $this->assertSame($sSort, $oBrowse->processingAPI(true)['params']['sorting']);
            }
        } finally {
            foreach ($aIds as $iId) {
                $oGroups->serviceDeleteEntity($iId);
            }
        }
    }

    public function testModuleOrderSurvivesUnsupportedValuesAndExplicitOverrides(): void
    {
        $oGroups = BxDolModule::getInstance('bx_groups');
        $aDefault = $oGroups->getObjectBrowse('recent')->getSorting();
        $sTable = $oGroups->_oConfig->CNF['TABLE_ENTRIES'];
        $this->assertSame('', $oGroups->_oDb->getBlockBrowseOrder('oldest', []));
        $this->assertSame('', $oGroups->_oDb->getBlockBrowseOrder('oldest', [
            'join' => [['table' => $sTable, 'table_alias' => 'another_source']]
        ]));
        foreach (['', 'unknown', 'title ASC', ['newest']] as $mSort) {
            $oBrowse = $oGroups->getObjectBrowse('recent', ['sorting' => $mSort]);
            $this->assertSame($aDefault, $oBrowse->getSorting());
            $this->assertArrayNotHasKey('sorting', $oBrowse->processingAPI(true)['params']);
        }
        $oBrowse = $oGroups->getObjectBrowse('recent', ['sorting' => 'alphabetical']);
        $oBrowse->aCurrent['sorting_sql'] = $aDefault['order'];
        $this->assertSame($aDefault, $oBrowse->getSorting());
        $this->assertArrayNotHasKey('sorting', $oBrowse->processingAPI(true)['params']);
    }
}
