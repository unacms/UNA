<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ContentAuthorFormTest extends BxDolIntegrationTestCase
{
    public static function displays(): array
    {
        return [
            'post' => ['bx_posts', 'bx_posts_entry_add', 'bx_posts_entry_edit'],
            'discussion' => ['bx_forum', 'bx_forum_entry_add', 'bx_forum_entry_edit'],
            'ad category' => ['bx_ads', 'bx_ads_entry_price_add', 'bx_ads_entry_price_edit'],
        ];
    }

    #[DataProvider('displays')]
    public function testAuthorCanOnlyBeReassignedOnEdit(string $sModule, string $sAdd, string $sEdit): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped($sModule . ' is not installed.');

        $this->bxLoginAsAdmin();
        $this->assertAuthorField($sModule, $sAdd, false);
        $this->assertAuthorField($sModule, $sEdit, true);
    }

    #[DataProvider('displays')]
    public function testOrdinaryMemberHasNoReassignmentControl(string $sModule, string $sAdd, string $sEdit): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped($sModule . ' is not installed.');

        $this->bxLoginAsUser();
        $this->assertAuthorField($sModule, $sAdd, false);
        $this->assertAuthorField($sModule, $sEdit, false);
    }

    private function assertAuthorField(string $sModule, string $sDisplay, bool $bExpected): void
    {
        $aConfig = BxDolModule::getInstance($sModule)->_oConfig->CNF;
        $sForm = $aConfig['OBJECT_FORM_ENTRY'];
        BxDolForm::unSetObjectInstance($sForm, $sDisplay);
        try {
            $oForm = BxTemplFormView::getObjectInstance($sForm, $sDisplay);
            $this->assertInstanceOf(BxBaseModGeneralFormEntry::class, $oForm);
            $this->assertSame($bExpected, isset($oForm->aInputs[$aConfig['FIELD_AUTHOR']]), $sDisplay);
        } finally {
            BxDolForm::unSetObjectInstance($sForm, $sDisplay);
        }
    }
}
