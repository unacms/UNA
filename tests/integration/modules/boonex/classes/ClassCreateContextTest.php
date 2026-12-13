<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ClassCreateContextTest extends BxDolIntegrationTestCase
{
    public function testClassCreationWithoutContextReturnsTheSameWarningInBothClients(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_classes'))
            $this->markTestSkipped('Classes is not installed.');

        $this->bxLoginAsAdmin();
        $oModule = BxDolModule::getInstance('bx_classes');
        $oHelper = $oModule->getFormsHelper();
        $sWarning = _t('_bx_classes_txt_err_cant_add_class_without_context');

        $this->bxSetProtected($oHelper, '_bIsApi', true, BxBaseModGeneralFormsEntryHelper::class);
        $aBlocks = $oHelper->addDataForm();
        $this->assertCount(1, $aBlocks);
        $this->assertSame('msg', $aBlocks[0]['type']);
        $this->assertSame($sWarning, $aBlocks[0]['data']);

        $this->bxSetProtected($oHelper, '_bIsApi', false, BxBaseModGeneralFormsEntryHelper::class);
        $this->assertStringContainsString($sWarning, $oHelper->addDataForm());
    }
}
