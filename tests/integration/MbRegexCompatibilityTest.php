<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MbRegexCompatibilityTest extends BxDolIntegrationTestCase
{
    public function testNewSiteHeaderKeepsUtf8WithoutMbRegex(): void
    {
        $sPattern = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'install/patterns/header.inc.php');
        $this->assertStringContainsString("mb_internal_encoding('UTF-8')", $sPattern);
        $this->assertStringNotContainsString('mb_regex_encoding(', $sPattern);
    }

    public function testLineAndWordBoundaries(): void
    {
        $this->assertSame("café東京", bx_trim_nl_duplicates("café\r\n<p></p>\n東京\r"));
        $this->assertSame('été chaud...', BxTemplFunctions::getInstance()->getStringWithLimitedLength("été\u{00a0}chaud longtemps", 13));
    }

    public function testWikiPreservesMultilingualHeadingIds(): void
    {
        BxDolWiki::getObjectInstance('system');
        $this->assertStringContainsString('id="été--東京-2027"', (new BxDolParsedown())->text('# Été & 東京 2027'));
    }

    public function testBulkDownloadNamePreservesUnicodeButNoPathComponents(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_files'))
            $this->markTestSkipped('Files is not installed.');

        $oModule = BxDolModule::getInstance('bx_files');
        bx_import('BulkDownloader', $oModule->_aModule);
        $oDownloader = new BxFilesBulkDownloader($oModule);
        $oMethod = new ReflectionMethod($oDownloader, 'sanitizeFileName');
        $this->assertStringEndsWith('_2', $oMethod->invoke($oDownloader, "invalid\xff_2"));
        $this->assertSame('café_東京_2026_ (1).zip', $oMethod->invoke($oDownloader, 'café/東京..2026? (1).zip'));
        $this->assertSame("e\u{0301}_file.pdf", $oMethod->invoke($oDownloader, "e\u{0301}\\file.pdf"));
    }
}
