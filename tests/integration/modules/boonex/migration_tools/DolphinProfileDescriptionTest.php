<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class DolphinProfileDescriptionTest extends BxDolIntegrationTestCase
{
    public function testImportedTextRoundTripsThroughTheProfileEditor(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_dolphin_migration') || !$oModules->isEnabledByName('bx_persons')) {
            $this->markTestSkipped('Requires Dolphin Migration and Persons.');
        }

        bx_import('Profiles', $oModules->getModuleByName('bx_dolphin_migration'));
        $oImport = (new ReflectionClass(BxDolMProfiles::class))->newInstanceWithoutConstructor();
        $sText = "Renée & Zoë\n<b>literal</b>\n東京";
        $aInput = BxDolFormQuery::getInputByName('bx_person', 'description');
        $this->assertNotEmpty($aInput);
        $oForm = new BxTemplFormView(['form_attrs' => ['id' => 'profile-import', 'method' => 'post'], 'inputs' => []]);

        foreach ([false, true] as $bHtml) {
            $sValue = $this->bxCallProtected($oImport, 'formatDescription', $sText, $bHtml);
            $this->assertStringNotContainsString('<b>', $sValue);
            $this->assertSame($bHtml ? 2 : 0, substr_count($sValue, '<br />'));
            $this->assertSame('0', $this->bxCallProtected($oImport, 'formatDescription', '0', $bHtml));
            $this->assertSame('', $this->bxCallProtected($oImport, 'formatDescription', '', $bHtml));

            $aField = ['html' => (int)$bHtml, 'value' => $sValue] + $aInput;
            $sField = $oForm->genInputTextarea($aField);
            $this->assertSame(1, preg_match('/<textarea[^>]*>(.*?)<\/textarea>/s', $sField, $aMatches));
            $this->assertSame($bHtml ? $sValue : $sText, html_entity_decode($aMatches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
}
