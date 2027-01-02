<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PrivacyAudienceViewTest extends BxDolIntegrationTestCase
{
    private array $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');
        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        $_GET = $this->request;
        parent::tearDown();
    }

    /** Build the same view as enabling the field in Forms, without changing the installed display. */
    private function form(bool $enabled = true)
    {
        $oView = BxDolForm::getObjectInstance('bx_person', 'bx_person_view');
        $aView = BxDolFormQuery::getFormArray('bx_person', 'bx_person_view');
        $aEdit = BxDolFormQuery::getFormArray('bx_person', 'bx_person_edit');
        $aView['inputs'] = $enabled ? ['allow_view_to' => $aEdit['inputs']['allow_view_to']] : [];
        $sClass = get_class($oView);
        return new $sClass($aView);
    }

    public function testWebUsesStoredAudienceWithoutPickerOrContextOverride(): void
    {
        unset($_GET['api']);
        $_GET['context_pid'] = 3456;
        $oForm = $this->form();
        $oForm->initChecker(['allow_view_to' => '6']);
        $sHtml = $oForm->getCode();
        $this->assertStringContainsString(_t('_sys_ps_group_title_friends_selected'), $sHtml);
        $this->assertStringNotContainsString('sys-privacy-group', $sHtml);
        $this->assertStringNotContainsString('3456', $sHtml);

        $oHidden = $this->form(false);
        $oHidden->initChecker(['allow_view_to' => '3']);
        $this->assertArrayNotHasKey('allow_view_to', $oHidden->aInputs);
    }

    public function testApiOnlyReturnsTheLabel(): void
    {
        $_GET['api'] = 1;
        $_GET['params'] = ['context_id' => -2345];
        foreach (['3' => '_sys_ps_group_title_public', '9' => '_sys_ps_group_title_memberships_selected', '-987' => '_Context'] as $iGroup => $sKey) {
            $oForm = $this->form();
            $oForm->initChecker(['allow_view_to' => $iGroup]);
            $aInput = array_column($oForm->getCodeAPI()['inputs'], null, 'name')['allow_view_to'];
            $this->assertSame('value', $aInput['type']);
            $this->assertSame(_t($sKey), $aInput['value']);
            foreach (['values', 'subvalue', 'values_friends', 'values_memberships', 'values_relations', 'content'] as $sField)
                $this->assertArrayNotHasKey($sField, $aInput);
        }
    }

    public function testUnknownAudienceIsOmittedAndEditStillUsesPicker(): void
    {
        foreach ([null, 0, '3bad', 'unregistered'] as $mixedGroup) {
            $oForm = $this->form();
            $oForm->initChecker(['allow_view_to' => $mixedGroup]);
            $this->assertArrayNotHasKey('allow_view_to', $oForm->aInputs);
        }

        $oEdit = BxDolForm::getObjectInstance('bx_person', 'bx_person_edit');
        $this->assertSame('select', $oEdit->aInputs['allow_view_to']['type']);
        $this->assertNotEmpty($oEdit->aInputs['allow_view_to']['values']);
    }

    public function testGroupCodesKeepTheirOwnMeaning(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Groups is not installed.');
        $oView = BxDolPrivacy::getObjectInstance('bx_groups_allow_view_to');
        $this->assertSame(_t('_sys_ps_group_title_closed'), $oView->getGroupLabel('c'));
        $this->assertSame(_t('_sys_ps_group_title_secret'), $oView->getGroupLabel('s'));
        $oPost = BxDolPrivacy::getObjectInstance('bx_groups_allow_post_to');
        $aLabels = array_column($oPost->getGroupChooser('bx_groups_allow_post_to')['values'], 'value', 'key');
        foreach (['f', 'p'] as $sGroup) {
            $this->assertNotEmpty($aLabels[$sGroup]);
            $this->assertSame($aLabels[$sGroup], $oPost->getGroupLabel($sGroup));
        }
    }

    public function testSnippetAudienceIsOptInAndUsesTheSameLabel(): void
    {
        $sMenu = 'bx_persons_snippet_meta';
        $aRows = BxDolDb::getInstance()->getAll("SELECT * FROM `sys_menu_items` WHERE `set_name` = 'bx_persons_snippet_meta' AND `name` = 'audience'");
        $this->assertCount(1, $aRows);
        $oMenu = clone BxDolMenu::getObjectInstance($sMenu);
        $this->bxSetProtected($oMenu, '_aContentInfo', ['allow_view_to' => '5']);
        $this->bxSetProtected($oMenu, '_bIsApi', false);
        $sHtml = $this->bxCallProtected($oMenu, '_getMenuItemAudience', $aRows[0]);
        $this->assertStringContainsString(_t('_sys_ps_group_title_friends'), $sHtml);

        $this->bxSetProtected($oMenu, '_bIsApi', true);
        $aItem = $this->bxCallProtected($oMenu, '_getMenuItemAudience', $aRows[0]);
        $this->assertSame('text', $aItem['content_type']);
        $this->assertSame(_t('_sys_ps_group_title_friends'), $aItem['title']);
        $this->bxSetProtected($oMenu, '_aContentInfo', []);
        $this->assertFalse($this->bxCallProtected($oMenu, '_getMenuItemAudience', $aRows[0]));
    }
}
