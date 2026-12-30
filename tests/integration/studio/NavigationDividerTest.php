<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class NavigationDividerTest extends BxDolIntegrationTestCase
{
    public function testAddingAndRemovingDividersPreservesTheStudioLabel(): void
    {
        $this->bxLoginAsAdmin();
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_items', BxDolStudioTemplate::getInstance());
        $oDb = BxDolDb::getInstance();
        $sPrevious = $this->bxGetProtected($oGrid, 'sSet', BxDolStudioNavigationItems::class);
        $sKey = '_adm_nav_txt_items_divider';
        $sLabel = _t($sKey);
        $this->assertNotSame($sKey, $sLabel);
        $aIds = [];
        try {
            $this->bxSetProtected($oGrid, 'sSet', 'sys_footer', BxDolStudioNavigationItems::class);
            $aNames = [];
            for ($i = 0; $i < 2; $i++) {
                ob_start();
                try {
                    $oGrid->performActionAddDivider();
                    $aResponse = json_decode(ob_get_contents(), true, 512, JSON_THROW_ON_ERROR);
                } finally {
                    ob_end_clean();
                }
                $this->assertArrayHasKey('blink', $aResponse);
                $iId = (int)$aResponse['blink'];
                $aIds[] = $iId;
                $aItem = $oDb->getRow("SELECT * FROM `sys_menu_items` WHERE `id`=:id", ['id' => $iId]);
                $this->assertSame('sys_footer', $aItem['set_name']);
                $this->assertSame(1, (int)$aItem['is_divider']);
                $this->assertSame('', $aItem['link']);
                $this->assertSame($sKey, $aItem['title']);
                $this->assertSame(0, (int)$aItem['active_api']);
                $this->assertSame(0, (int)$aItem['editable']);
                $aNames[] = $aItem['name'];
            }
            $this->assertNotSame($aNames[0], $aNames[1]);
            $oForm = $this->bxCallProtected($oGrid, '_getFormObject', 'add');
            $aOptions = $oForm->aInputs['parent_id']['values'];
            $this->assertArrayHasKey(0, $aOptions);
            $this->assertGreaterThan(1, count($aOptions));
            foreach ($aIds as $iId) {
                $this->assertArrayNotHasKey($iId, $aOptions);
                $this->assertFalse($this->bxCallProtected($oGrid, 'isMenuParent', $oForm, $iId));
            }
            $this->assertTrue($this->bxCallProtected($oGrid, 'isMenuParent', $oForm, 0));
            $this->assertTrue($oGrid->deleteById($aIds[0]));
            $this->assertSame(1, (int)$oDb->getOne("SELECT COUNT(*) FROM `sys_localization_keys` WHERE `key`=:key", ['key' => $sKey]));
            $this->assertSame($sLabel, _t($sKey));
        } finally {
            $this->bxSetProtected($oGrid, 'sSet', $sPrevious, BxDolStudioNavigationItems::class);
            foreach ($aIds as $iId) {
                $oDb->query("DELETE FROM `sys_menu_items` WHERE `id`=:id AND `is_divider`=1", ['id' => $iId]);
            }
        }
    }
}
