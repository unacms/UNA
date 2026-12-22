<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * An entry form that arrives after the page (the composer on the home page, a popup) brings forms.js along: the
 * attachments' Insert and Delete buttons call its functions, which the page itself may not have.
 */
#[Group('integration')]
class DynamicEntryFormScriptTest extends BxDolIntegrationTestCase
{
    public function testDynamicFormBringsTheAttachmentsScript(): void
    {
        $sModule = '';
        foreach (['bx_posts', 'bx_forum'] as $sName)
            if (BxDolModuleQuery::getInstance()->isEnabledByName($sName)) {
                $sModule = $sName;
                break;
            }
        if (!$sModule)
            $this->markTestSkipped('Neither Posts nor Discussions is installed.');

        $this->bxLoginAsAdmin();

        $oForm = BxDolModule::getInstance($sModule)->serviceGetObjectForm('add');
        $this->assertInstanceOf(BxBaseModGeneralFormEntry::class, $oForm);

        $sCode = $oForm->getCode(true);
        $this->assertMatchesRegularExpression("/if \('undefined' === typeof\(bx_base_general_insert_to_post\)\)\s+glJsLoadOnaddWebForms = glJsLoadOnaddWebForms\.concat\(\[\"[^\"]+\"/", $sCode);
    }
}
