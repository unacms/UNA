<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class OpenCvProfileStorageTest extends BxDolIntegrationTestCase
{
    public static function profiles(): array
    {
        return [['bx_persons', 'bx_persons_data'], ['bx_organizations', 'bx_organizations_data']];
    }

    #[DataProvider('profiles')]
    public function testProfileOwnsFacePreferenceWithoutOpenCv(string $sModule, string $sTable): void
    {
        if (!BxDolModuleQuery::getInstance()->isModuleByName($sModule))
            $this->markTestSkipped($sModule . ' is not installed.');

        $aField = BxDolDb::getInstance()->getRow("SHOW COLUMNS FROM `$sTable` LIKE 'obfuscate_faces'");
        $this->assertNotEmpty($aField);
        $this->assertSame('NO', $aField['Null']);
        $this->assertSame('0', (string)$aField['Default']);
        $this->assertStringStartsWith('tinyint', $aField['Type']);
    }
}
