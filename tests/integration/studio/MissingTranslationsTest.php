<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MissingTranslationsTest extends BxDolIntegrationTestCase
{
    public function testRepairIsAdditiveEvenIfAnOperatorEditsAfterTheAudit(): void
    {
        $oDb = new BxDolStudioLanguagesUtilsQuery();
        $iLanguage = $oDb->getLanguageId('en');
        $this->assertGreaterThan(0, $iLanguage);
        $sPrefix = '_test_repair_' . bin2hex(random_bytes(8));
        $aPack = [];
        for ($i = 0; $i < 204; ++$i)
            $aPack[$sPrefix . $i] = "L'été & <test> $i";

        try {
            $iKey = $oDb->addKey(BX_DOL_LANGUAGE_CATEGORY_CUSTOM, $sPrefix . '0');
            $this->assertTrue($oDb->addString($iKey, $iLanguage, ''));
            $oDb->addKey(BX_DOL_LANGUAGE_CATEGORY_CUSTOM, $sPrefix . '1');

            $aMissing = $oDb->missingTranslations($iLanguage, $aPack);
            $this->assertSame(array_slice($aPack, 1, null, true), $aMissing);
            $this->assertSame($aMissing, $oDb->missingTranslations($iLanguage, $aPack));

            $iEdited = $oDb->addKey(BX_DOL_LANGUAGE_CATEGORY_CUSTOM, $sPrefix . '2');
            $this->assertTrue($oDb->addString($iEdited, $iLanguage, 'Custom'));
            $oDb->insertMissingTranslations($iLanguage, BX_DOL_LANGUAGE_CATEGORY_SYSTEM, $aMissing);
            $oDb->insertMissingTranslations($iLanguage, BX_DOL_LANGUAGE_CATEGORY_SYSTEM, $aMissing);
            $this->assertSame([], $oDb->missingTranslations($iLanguage, $aPack));

            foreach ([0 => '', 1 => $aPack[$sPrefix . '1'], 2 => 'Custom', 203 => $aPack[$sPrefix . '203']] as $i => $sText) {
                $aRow = [];
                $oDb->getStringsBy(['type' => 'by_key_language_id', 'key' => $sPrefix . $i, 'language_id' => $iLanguage], $aRow, false);
                $this->assertSame($sText, $aRow['string']);
            }
            $aKey = [];
            $oDb->getKeysBy(['type' => 'by_name', 'value' => $sPrefix . '1'], $aKey);
            $this->assertSame(BX_DOL_LANGUAGE_CATEGORY_CUSTOM, (int)$aKey['category_id']);
        } finally {
            $oDb->deleteKeys($aPack);
        }
    }

    public function testRejectsUnknownModuleInsteadOfRestoringAllModules(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BxDolStudioLanguagesUtils::getInstance()->repairMissingTranslations('en', '../system');
    }

    public function testRejectsUninstalledLanguage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BxDolStudioLanguagesUtils::getInstance()->repairMissingTranslations('../en', 'system');
    }
}
