<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioListSuggestionsTest extends BxDolIntegrationTestCase
{
    private function form(string $sKey, array $aChanges = []): BxTemplFormView
    {
        return new BxTemplFormView([
            'form_attrs' => ['method' => BX_DOL_FORM_METHOD_POST],
            'params' => ['db' => ['table' => 'sys_form_pre_values', 'key' => 'id', 'submit_name' => 'save']],
            'inputs' => [
                'Order' => $aChanges + [
                    'type' => 'select_multiple', 'name' => 'Order', 'caption' => 'Interests',
                    'values_list_name' => $sKey, 'values' => [1 => 'Music', 2 => 'Tennis'],
                    'db' => ['pass' => 'Set'],
                ],
                'save' => ['type' => 'submit', 'name' => 'save'],
            ],
        ]);
    }

    public function testProposalsStaySeparateFromSelectedOptions(): void
    {
        $this->bxLoginAsAdmin();
        $aPost = $_POST;
        $oDb = BxDolDb::getInstance();
        $sKey = 'test_choices_' . bin2hex(random_bytes(6));
        $oDb->query("INSERT INTO `sys_form_pre_lists` (`key`, `module`) VALUES (:key, 'custom')", ['key' => $sKey]);
        $iList = (int)$oDb->lastId();
        $sName = 'bx_suggest_option_' . $iList;
        $oStudio = new BxDolStudioFormsQuery();
        try {
            $_POST = [];
            $oForm = $this->form($sKey);
            $oForm->initChecker();
            $this->assertArrayNotHasKey($sName, $oForm->aInputs);
            $oStudio->updateList($iList, ['allow_suggestions' => 1]);
            $oDb->cleanCache('sys_form_suggestion_lists');
            $this->bxBecomeGuest();
            $oForm = $this->form($sKey);
            $oForm->initChecker();
            $this->assertArrayNotHasKey($sName, $oForm->aInputs);
            $this->bxLoginAsAdmin();
            foreach ([['attrs' => ['disabled' => 'disabled']], ['attrs' => ['readonly' => 'readonly']], ['type' => 'select']] as $aChanges) {
                $oForm = $this->form($sKey, $aChanges);
                $oForm->initChecker();
                $this->assertArrayNotHasKey($sName, $oForm->aInputs);
            }

            $oForm = $this->form($sKey, ['visible_for_levels' => '0']);
            $oForm->initChecker();
            $this->assertArrayNotHasKey($sName, $oForm->aInputs);

            $_POST = ['save' => 1, 'Order' => ['1', '2'], $sName => '<b>Invalid</b>', 'csrf_token' => BxDolForm::getCsrfToken()];
            $oForm = $this->form($sKey);
            $oForm->initChecker();
            $this->assertNotEmpty($oForm->aInputs[$sName]['error']);
            $this->assertFalse($oForm->isSubmittedAndValid());
            $this->assertSame([], $oStudio->getListSuggestions($iList));

            $_POST[$sName] = '  Café   society  ';
            $_POST['csrf_token'] = BxDolForm::getCsrfToken();
            $oForm = $this->form($sKey, ['type' => 'checkbox_set']);
            $oForm->initChecker();
            $this->assertTrue($oForm->isSubmittedAndValid());
            $iRow = $oForm->insert(['Key' => $sKey, 'Value' => '1']);
            $this->assertGreaterThan(0, $iRow);
            $this->assertSame(3, (int)$oDb->getOne("SELECT `Order` FROM `sys_form_pre_values` WHERE `id` = :id", ['id' => $iRow]));
            $aPending = $oStudio->getListSuggestions($iList);
            $this->assertSame(['Café society'], array_values($aPending));
            $this->assertSame(1, (int)$oDb->getOne("SELECT COUNT(*) FROM `sys_form_pre_values` WHERE `Key` = :key", ['key' => $sKey]));
            $iProposal = array_key_first($aPending);
            $this->bxLoginAsUser();
            $_POST['csrf_token'] = BxDolForm::getCsrfToken();
            $oSecond = $this->form($sKey);
            $oSecond->initChecker();
            $this->assertArrayHasKey($sName, $oSecond->aInputs);
            $this->assertNotContains('Café society', $oSecond->aInputs['Order']['values']);
            BxDolFormQuery::queueSuggestion($iList, bx_get_logged_profile_id(), 'Café society');
            $this->assertSame($aPending, $oStudio->getListSuggestions($iList));
            $this->bxLoginAsAdmin();
            $oStudio->removeListSuggestions($iList + 1, $iProposal);
            $this->assertSame($aPending, $oStudio->getListSuggestions($iList));

            $_POST['csrf_token'] = BxDolForm::getCsrfToken();
            $_POST[$sName] = 'Another option';
            $oForm = $this->form($sKey);
            $oForm->initChecker();
            $this->assertTrue($oForm->isSubmittedAndValid());
            $this->assertArrayNotHasKey($sName, $oForm->aInputs);
            $oForm->update($iRow);
            $this->assertSame($aPending, $oStudio->getListSuggestions($iList));
            $oStudio->removeListSuggestions($iList, $iProposal);
            $_POST['csrf_token'] = BxDolForm::getCsrfToken();
            $oForm->initChecker();
            $this->assertArrayHasKey($sName, $oForm->aInputs);
            $_POST['csrf_token'] = BxDolForm::getCsrfToken();
            $oForm->initChecker([], ['location_country' => 'US']);
            $this->assertArrayHasKey($sName, $oForm->aInputs);
            $this->assertTrue($oForm->isSubmittedAndValid());
            $oForm->update($iRow);
            $this->assertSame(['Another option'], array_values($oStudio->getListSuggestions($iList)));

            $oStudio->updateList($iList, ['allow_suggestions' => 0]);
            $oStudio->removeListSuggestions($iList);
            $oForm->update($iRow);
            $this->assertSame([], $oStudio->getListSuggestions($iList));
        } finally {
            $_POST = $aPost;
            $oStudio->removeListSuggestions($iList);
            $oDb->query("DELETE FROM `sys_form_pre_values` WHERE `Key` = :key", ['key' => $sKey]);
            $oDb->query("DELETE FROM `sys_form_pre_lists` WHERE `id` = :id", ['id' => $iList]);
            $oDb->cleanCache('sys_form_suggestion_lists');
        }
    }
}
