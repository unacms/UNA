<?php

class NotesPackageTest extends \PHPUnit\Framework\TestCase
{
    public function testThePackageHasIndependentTablesWithMatchingCleanup(): void
    {
        $sFolder = BX_DIRECTORY_PATH_MODULES . 'boonex/notes/install/';
        $sInstall = file_get_contents($sFolder . 'sql/install.sql');
        $sUninstall = file_get_contents($sFolder . 'sql/uninstall.sql');
        preg_match_all('/CREATE TABLE (?:IF NOT EXISTS )?`([^`]+)`/i', $sInstall, $aCreates);
        preg_match_all('/DROP TABLE (?:IF EXISTS )?([^;]+);/i', $sUninstall, $aDrops);
        preg_match_all('/`([^`]+)`/', implode(',', $aDrops[1]), $aTables);
        $this->assertContains('bx_notes_notes', $aCreates[1]);
        foreach ($aCreates[1] as $sTable)
            $this->assertStringStartsWith('bx_notes_', $sTable);
        $this->assertEqualsCanonicalizing($aCreates[1], $aTables[1]);
        foreach (glob($sFolder . 'sql/*.sql') as $sFile)
            $this->assertStringNotContainsString('bx_posts', file_get_contents($sFile), basename($sFile));
    }

    public function testEnglishAndRussianHaveTheSameKeysAndPlaceholders(): void
    {
        $aEnglish = $this->readStrings('notes/install/langs/en.xml');
        $aRussian = $this->readStrings('russian/data/langs/bx_notes/ru.xml');
        $this->assertArrayHasKey('_bx_notes', $aEnglish);
        $this->assertSame($aEnglish, $aRussian);
    }

    private function readStrings(string $sFile): array
    {
        $aResult = [];
        foreach (simplexml_load_file(BX_DIRECTORY_PATH_MODULES . 'boonex/' . $sFile)->string as $oItem) {
            $sKey = (string)$oItem['name'];
            $this->assertStringStartsWith('_bx_notes', $sKey);
            $this->assertArrayNotHasKey($sKey, $aResult);
            $this->assertNotSame('', trim((string)$oItem), $sKey);
            preg_match_all('/\{\w+\}/', (string)$oItem, $aTokens);
            sort($aTokens[0]);
            $aResult[$sKey] = $aTokens[0];
        }
        ksort($aResult);
        return $aResult;
    }
}
