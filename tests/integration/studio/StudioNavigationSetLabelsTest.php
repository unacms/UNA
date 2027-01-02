<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioNavigationSetLabelsTest extends BxDolIntegrationTestCase
{
    public function testSameTitleInTwoModulesRemainsDistinct(): void
    {
        $this->bxLoginAsAdmin();
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_menus');
        $aLabels = (new ReflectionMethod($oGrid, 'getSetLabels'))->invoke($oGrid, [
            ['name' => 'first', 'module' => BX_DOL_STUDIO_MODULE_SYSTEM, 'title' => '_sys_menu_set_title_site'],
            ['name' => 'second', 'module' => BX_DOL_STUDIO_MODULE_CUSTOM, 'title' => '_sys_menu_set_title_site'],
        ]);
        $this->assertNotSame($aLabels['first'], $aLabels['second']);
        $this->assertStringContainsString(BxDolStudioUtils::getModuleTitle(BX_DOL_STUDIO_MODULE_CUSTOM), $aLabels['second']);
    }

    public function testAddAndEditMenuKeepSetKeysAndShowTheirModules(): void
    {
        $this->bxLoginAsAdmin();
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_menus');
        $oMethod = new ReflectionMethod($oGrid, '_getFormObject');
        $aMenu = ['id' => 1, 'module' => 'system', 'set_name' => 'sys_site'];

        foreach (['add', 'edit'] as $sAction) {
            $oForm = $oMethod->invoke($oGrid, $sAction, $sAction === 'edit' ? $aMenu : []);
            $aSelect = $oForm->aInputs['set_name'];
            $aOptions = array_column($aSelect['values'], 'value', 'key');
            $this->assertSame(_t('_adm_nav_txt_menus_set_name_select'), $aOptions['']);
            $this->assertSame(_t('_adm_nav_txt_menus_set_name_new'), $aOptions['sys_create_new']);
            $this->assertSame($sAction === 'edit' ? 'sys_site' : '', $aSelect['value']);
            $this->assertSame(BxDolStudioUtils::getModuleTitle('system') . ' — ' . _t('_sys_menu_set_title_site'), $aOptions['sys_site']);
        }
    }

    public function testImportSetShowsModuleAndKeepsItemCount(): void
    {
        $this->bxLoginAsAdmin();
        $oGrid = BxDolGrid::getObjectInstance('sys_studio_nav_import');
        $sHtml = (new ReflectionMethod($oGrid, '_getFilterControls'))->invoke($oGrid);
        $sLabel = BxDolStudioUtils::getModuleTitle('system') . ' — ' . _t('_sys_menu_set_title_site');
        $this->assertMatchesRegularExpression('/' . preg_quote($sLabel, '/') . ' \\(\\d+\\)/u', strip_tags($sHtml));
    }

    public function testImportFiltersCountOnlyCopyableItemsOutsideTheDestination(): void
    {
        $this->bxLoginAsAdmin();
        $aOptions = BxDolGridQuery::getGridObject('sys_studio_nav_import');
        $oGrid = new $aOptions['override_class_name']($aOptions);
        (new ReflectionProperty($oGrid, 'sSet'))->setValue($oGrid, 'sys_site');
        $aCounts = $oGrid->oDb->getImportCounts('sys_site');

        $this->assertArrayNotHasKey('sys_site', $aCounts['sets']);
        $this->assertNotEmpty($aCounts['sets']);
        $this->assertSame(array_sum($aCounts['sets']), array_sum($aCounts['modules']));

        $aItems = [];
        $oGrid->oDb->getItems(['type' => 'export_by_set_name', 'value' => 'sys_site_visitor'], $aItems, false);
        $aCopyable = array_filter($aItems, static fn($aItem) => !empty($aItem['copyable']));
        $this->assertNotEmpty($aCopyable);
        $this->assertLessThan(count($aItems), count($aCopyable));
        $this->assertCount($aCounts['sets']['sys_site_visitor'], $aCopyable);

        $sHtml = (new ReflectionMethod($oGrid, '_getFilterControls'))->invoke($oGrid);
        $oDocument = new DOMDocument();
        $oDocument->loadHTML($sHtml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $oXPath = new DOMXPath($oDocument);
        foreach (['set' => 'sets', 'module' => 'modules'] as $sFilter => $sGroup) {
            $aOptions = $oXPath->query('//select[@name="' . $sFilter . '"]/option');
            $this->assertGreaterThan(1, $aOptions->length);
            $this->assertSame('', $aOptions->item(0)->getAttribute('value'));
            foreach ($aOptions as $oOption) {
                $sKey = $oOption->getAttribute('value');
                if ($sKey === '') {
                    continue;
                }

                $this->assertArrayHasKey($sKey, $aCounts[$sGroup]);
                $this->assertStringEndsWith('(' . $aCounts[$sGroup][$sKey] . ')', trim($oOption->textContent));
            }
        }
    }
}
