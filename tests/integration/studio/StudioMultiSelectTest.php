<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioMultiSelectTest extends BxDolIntegrationTestCase
{
    public function testStorageIsChosenAtCreation(): void
    {
        $oGrid = new BxTemplStudioFormsFields(BxDolGridQuery::getGridObject('sys_studio_forms_fields'));
        $oCreate = new ReflectionMethod($oGrid, '_getFieldObject');
        foreach(['select_multiple', 'checkbox_set'] as $sType) {
            foreach([[], ['db_pass' => 'Set'], ['db_pass' => 'IdList']] as $aExisting) {
                $oField = $oCreate->invoke($oGrid, $sType, ['object' => 'bx_person', 'display' => 'bx_person_add'], $aExisting);
                $aForm = (new ReflectionProperty($oField, 'aForm'))->getValue($oField);
                $aParams = (new ReflectionProperty($oField, 'aParams'))->getValue($oField);
                $sPass = $aExisting['db_pass'] ?? 'IdList';
                $this->assertSame($sPass === 'Set' ? 'bigint(20)' : 'text', $aParams['table_field_type']);
                $this->assertSame($sPass, $aForm['inputs']['db_pass']['value']);
                $this->assertSame($sPass, $aForm['inputs']['value']['db']['pass']);
            }
        }
    }

    public function testServerControlsTheStorageFormatOnSubmission(): void
    {
        $oGrid = new BxTemplStudioFormsFields(BxDolGridQuery::getGridObject('sys_studio_forms_fields'));
        $oCreate = new ReflectionMethod($oGrid, '_getFieldObject');
        $aOriginal = $_POST;
        try {
            foreach(['select_multiple', 'checkbox_set'] as $sType)
                foreach(['Set' => 'IdList', 'IdList' => 'Set'] as $sStored => $sOther) {
                    $oField = $oCreate->invoke($oGrid, $sType, ['object' => 'bx_person', 'display' => 'bx_person_add'], ['db_pass' => $sStored]);
                    $aForm = (new ReflectionProperty($oField, 'aForm'))->getValue($oField);
                    $oForm = new BxTemplStudioFormView($aForm);
                    $_POST = ['do_submit' => 1, 'type' => $sType, 'db_pass' => $sOther];
                    (new ReflectionMethod($oField, 'onCheckField'))->invokeArgs($oField, ['edit', &$oForm]);
                    $this->assertSame($sStored, $oForm->getCleanValue('db_pass'));
                }
        }
        finally {
            $_POST = $aOriginal;
        }
    }

    public function testServerSuppliesSearchStorageForWebAndAi(): void
    {
        $aField = ['search_type' => 'select_multiple', 'search_operator' => 'and'];
        $aLegacy = ['type' => 'select_multiple', 'operator' => 'and', 'value' => [64, 120]];
        $this->assertEquals($aLegacy, BxDolSearchExtended::getFieldSearchParam($aField + ['pass' => 'Set'], [64, 120]));
        $this->assertEquals($aLegacy + ['id_list' => true], BxDolSearchExtended::getFieldSearchParam($aField + ['pass' => 'IdList'], [64, 120]));
    }

    public function testPostingAndRestoringSelections(): void
    {
        foreach(['select_multiple', 'checkbox_set'] as $sType) {
            $aIds = range(1, 120);
            $oForm = new BxTemplFormView([
                'form_attrs' => ['name' => 'id_list', 'method' => BX_DOL_FORM_METHOD_SPECIFIC],
                'params' => ['db' => ['submit_name' => 'save']],
                'inputs' => [
                    'choices' => [
                        'type' => $sType, 'name' => 'choices', 'caption' => 'Choices',
                        'db' => ['pass' => 'IdList'], 'values' => array_combine($aIds, $aIds),
                    ],
                ],
            ]);
            $oForm->initChecker(['choices' => '1,64,120']);
            $this->assertSame(['1', '64', '120'], $oForm->aInputs['choices']['value']);
            foreach([$aIds, implode(',', $aIds)] as $mChoices) {
                $oForm->initChecker([], ['save' => 1, 'choices' => $mChoices]);
                $this->assertEmpty($oForm->aInputs['choices']['error'] ?? '');
                $this->assertSame(implode(',', $aIds), $oForm->getCleanValue('choices'));
            }
            $oForm->initChecker([], ['save' => 1]);
            $this->assertSame('', $oForm->getCleanValue('choices'));
            foreach([['121'], ['1', 'bad'], ['0']] as $aInvalid) {
                $oForm->initChecker([], ['save' => 1, 'choices' => $aInvalid]);
                $this->assertNotEmpty($oForm->aInputs['choices']['error'] ?? '');
            }
        }

        $this->assertSame(5, BxDolFormCheckerHelper::passSet([1, 3]));
        $this->assertSame([1, 3], BxDolFormCheckerHelper::displaySet(5));
    }

    public function testSearchMatchesWholeIdsAndOverlaps(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach(['64,120', ['64', '120']] as $mIds) {
            $sCondition = BxDolFormQuery::getIdListCondition($mIds);
            $this->assertSame(1, (int)$oDb->getOne("SELECT '64,100'" . $sCondition));
            $this->assertSame(1, (int)$oDb->getOne("SELECT '1,120,200'" . $sCondition));
            $this->assertSame(0, (int)$oDb->getOne("SELECT '1,164,1200'" . $sCondition));
        }
    }

    public function testLongOptionListSurvivesStudioAndFormLoading(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not enabled.');

        $sName = 'list_' . bin2hex(random_bytes(5));
        $oDb = new BxDolStudioFormsQuery();
        $sList = BX_DATA_LISTS_KEY_PREFIX . $sName;
        try {
            $oDb->query("INSERT INTO `sys_form_pre_lists` (`module`, `key`, `title`, `use_for_sets`)
                VALUES ('bx_persons', :list, '_Name', 0)", ['list' => $sName]);
            $aValues = [];
            foreach(range(1, 120) as $i)
                $aValues[] = $oDb->prepareAsString("(?, ?, ?, '_Name')", $sName, $i, $i);
            $oDb->query("INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`) VALUES " . implode(',', $aValues));
            $aLists = [];
            $oDb->getLists(['type' => 'all_for_id_lists'], $aLists, false);
            $this->assertContains($sName, array_column($aLists, 'key'));
            $oDb->query("INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `type`, `caption`, `db_pass`)
                VALUES ('bx_person', 'bx_persons', :name, '64,120', :list, 'select_multiple', '_Name', 'IdList')",
                ['name' => $sName, 'list' => $sList]);
            $oDb->query("INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `active`)
                VALUES ('bx_person_add', :name, 1)", ['name' => $sName]);
            $this->assertFalse($oDb->isListUsedInSet($sName));
            $aForm = BxDolFormQuery::getFormArray('bx_person', 'bx_person_add');
            $aInput = $aForm['inputs'][$sName];
            $this->assertCount(120, $aInput['values']);
            $this->assertSame('64,120', $aInput['value']);
            $this->assertTrue(BxDolForm::isValidIdList(range(1, 120), $aInput));
            $aDefault = ['id_list_limit' => 255] + $aInput;
            $this->assertTrue(BxDolForm::isValidIdList(['64', '120'], $aDefault));
            $this->assertFalse(BxDolForm::isValidIdList(range(1, 120), $aDefault));
            $this->assertFalse(BxDolForm::isValidIdList(['120', ['1']], $aInput));
            $oDb->query("UPDATE `sys_form_inputs` SET `db_pass` = 'Set' WHERE `object` = 'bx_person' AND `name` = :name", ['name' => $sName]);
            $this->assertTrue($oDb->isListUsedInSet($sName));
            $aLegacy = BxDolFormQuery::getFormArray('bx_person', 'bx_person_add');
            $this->assertArrayNotHasKey(120, $aLegacy['inputs'][$sName]['values']);
        }
        finally {
            $oDb->query("DELETE FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_person_add' AND `input_name` = :name", ['name' => $sName]);
            $oDb->query("DELETE FROM `sys_form_inputs` WHERE `object` = 'bx_person' AND `name` = :name", ['name' => $sName]);
            $oDb->query("DELETE FROM `sys_form_pre_values` WHERE `Key` = :name", ['name' => $sName]);
            $oDb->query("DELETE FROM `sys_form_pre_lists` WHERE `key` = :name", ['name' => $sName]);
        }
    }

}
