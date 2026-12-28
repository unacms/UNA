<?php

class InstallerHeaderEncodingTest extends BxDolTestCase
{
    public function testNewSiteHeaderKeepsUtf8WithoutMbRegex(): void
    {
        $sPattern = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'install/patterns/header.inc.php');
        $this->assertStringContainsString("mb_internal_encoding('UTF-8')", $sPattern);
        $this->assertStringNotContainsString('mb_regex_encoding(', $sPattern);
    }
}
