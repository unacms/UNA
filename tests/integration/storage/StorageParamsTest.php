<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StorageParamsTest extends BxDolIntegrationTestCase
{
    public function testEmptyParamsKeepDimensionsOnColdAndCachedReads(): void
    {
        $this->checkParams('sys_accounts_pictures', '', ['fields' => ['dimensions' => 'getFileDimensions']]);
        $this->checkParams('sys_files', '', false);
    }

    public function testConfiguredParamsSurviveDimensionDetection(): void
    {
        $aParams = ['custom' => 'keep'];
        $this->checkParams('sys_accounts_pictures', serialize($aParams), $aParams + ['fields' => ['dimensions' => 'getFileDimensions']]);
        $this->checkParams('sys_files', serialize($aParams), $aParams);
    }

    private function checkParams(string $sSource, string $sParams, array|false $mExpected): void
    {
        $oDb = BxDolDb::getInstance();
        $aRow = $oDb->getRow($oDb->prepare('SELECT * FROM `sys_objects_storage` WHERE `object` = ?', $sSource));
        $this->assertNotEmpty($aRow);
        unset($aRow['id']);
        $sObject = 'test_params_' . bin2hex(random_bytes(8));
        $aRow['object'] = $sObject;
        $aRow['params'] = $sParams;
        $this->assertSame(1, $oDb->query('INSERT INTO `sys_objects_storage` SET ' . $oDb->arrayToSQL($aRow)));
        try {
            $aCold = BxDolStorageQuery::getStorageObject($sObject);
            $this->assertSame(serialize($mExpected), $aCold['params']);
            $this->assertSame($aCold, BxDolStorageQuery::getStorageObject($sObject));
        } finally {
            $oDb->cleanCache('sys_objects_storage_' . $sObject);
            $oDb->query($oDb->prepare('DELETE FROM `sys_objects_storage` WHERE `object` = ?', $sObject));
        }
    }
}
