<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PersonsProfileInfoTest extends BxDolIntegrationTestCase
{
    private $module;
    private $id;
    private $get;

    protected function setUp(): void
    {
        parent::setUp();
        $this->get = $_GET;
        unset($_GET['api']);
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        $this->bxLoginAsUser();
        $profile = BxDolProfile::getInstance();
        if (!$profile || $profile->getModule() !== 'bx_persons')
            $this->markTestSkipped('The test member has no personal profile.');

        $this->id = $profile->getContentId();
        $this->module = BxDolModule::getInstance('bx_persons');
        $this->clearForm();
    }

    protected function tearDown(): void
    {
        if ($this->module)
            $this->clearForm();
        $_GET = $this->get ?? $_GET;
        parent::tearDown();
    }

    private function clearForm(): void
    {
        $config = $this->module->_oConfig->CNF;
        foreach (['OBJECT_FORM_ENTRY_DISPLAY_VIEW_FULL', 'OBJECT_FORM_ENTRY_DISPLAY_VIEW'] as $key)
            BxDolForm::unSetObjectInstance($config['OBJECT_FORM_ENTRY'], $config[$key]);
    }

    public function testOwnerLoadsOnlyAnEditLinkUntilRequested(): void
    {
        $info = $this->module->serviceEntityInfoFull($this->id);
        $this->assertStringContainsString('href="' . bx_html_attribute($this->module->serviceGetLinkEdit($this->id)) . '"', $info);
        $this->assertMatchesRegularExpression('/data-edit-block="[1-9][0-9]*"/', $info);
        $this->assertStringContainsString('data-preview-field="fullname"', $info);
        $this->assertStringNotContainsString('data-preview-field="allow_view_to"', $info);
        $this->assertStringNotContainsString('<form ', $info);
        $this->assertStringNotContainsString('data-edit-block', $this->module->serviceEntityInfo($this->id));
    }

    public function testOwnerCannotPreviewFieldsRestrictedByMembership(): void
    {
        $form = $this->module->getFormsHelper()->getObjectFormView($this->module->_oConfig->CNF['OBJECT_FORM_ENTRY_DISPLAY_VIEW_FULL']);
        $form->aInputs['gender']['visible_for_levels'] = 0;
        $info = $this->module->serviceEntityInfoFull($this->id);
        $this->assertStringContainsString('data-edit-block', $info);
        $this->assertStringNotContainsString('data-preview-field="gender"', $info);
        $this->assertStringNotContainsString('data-preview-field="profile_email"', $info);
        $this->assertStringNotContainsString('data-preview-field="profile_status"', $info);
    }

    public function testVisitorAndModeratorDoNotGetOwnerControls(): void
    {
        $this->bxBecomeGuest();
        $this->assertStringNotContainsString('data-edit-block', $this->module->serviceEntityInfoFull($this->id));
        $this->clearForm();

        $this->bxLoginAsAdmin();
        $this->assertStringNotContainsString('data-edit-block', $this->module->serviceEntityInfoFull($this->id));
    }

    public function testHiddenAndSensitiveFieldsCannotSupplyPreviewValues(): void
    {
        $form = $this->module->getFormsHelper()->getObjectFormView($this->module->_oConfig->CNF['OBJECT_FORM_ENTRY_DISPLAY_VIEW_FULL']);
        $form->aInputs['fullname']['secret'] = true;
        unset($form->aInputs['gender']);
        $info = $this->module->serviceEntityInfoFull($this->id);
        $this->assertStringContainsString('data-edit-block', $info);
        $this->assertStringNotContainsString('data-preview-field="fullname"', $info);
        $this->assertStringNotContainsString('data-preview-field="gender"', $info);
    }
}
