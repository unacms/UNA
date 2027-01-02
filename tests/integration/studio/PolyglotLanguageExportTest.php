<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PolyglotLanguageExportTest extends BxDolIntegrationTestCase
{
    public function testXmlPreservesTranslationsForTheLanguageReader(): void
    {
        $this->bxLoginAsAdmin();
        $aLanguage = ['name' => 'test', 'title' => 'A & "B"'];
        $sText = "Café <strong>test</strong> & ]]>\n{0}";
        $aStrings = [
            ['name' => '_one', 'category' => 'A & B', 'value_text' => $sText],
            ['name' => '_two', 'category' => 'Custom', 'value_text' => "a\x00b"],
            ['name' => '_blank', 'category' => 'Custom', 'value_text' => ''],
        ];
        $oPage = new BxTemplStudioPolyglot('');
        $sXml = implode('', iterator_to_array($this->bxCallProtected($oPage, 'languageXml', $aLanguage, $aStrings)));
        $oDoc = new DOMDocument();
        $this->assertTrue($oDoc->loadXML($sXml, LIBXML_NONET));
        $this->assertSame('test', $oDoc->documentElement->getAttribute('name'));
        $this->assertSame($aLanguage['title'], $oDoc->documentElement->getAttribute('title'));
        $this->assertSame('A & B', $oDoc->getElementsByTagName('string')->item(0)->getAttribute('category'));
        $aRead = BxDolXmlParser::getInstance()->getValues($sXml, 'string');
        $this->assertSame($sText, $aRead['_one']);
        $this->assertSame("a\u{FFFD}b", $aRead['_two']);
        $this->assertArrayHasKey('_blank', $aRead);
    }

    public function testExportIsOrderedAcrossBatchesAndDoesNotFallBack(): void
    {
        $oQuery = new BxDolStudioPolyglotQuery();
        $iLanguage = $oQuery->getLanguageId(getParam('lang_default'));
        $iPrevious = 0;
        $iCount = 0;
        foreach ($oQuery->getExportStrings($iLanguage) as $aString) {
            if ($iPrevious >= (int)$aString['id']) {
                $this->fail('Repeated or out-of-order translation');
            }
            $iPrevious = (int)$aString['id'];
            $iCount++;
        }
        $this->assertGreaterThan(500, $iCount);
        $this->assertSame(0, iterator_count($oQuery->getExportStrings(0)));
    }

    public function testUnknownLanguageAndNonScalarInputDoNotDownload(): void
    {
        $this->bxLoginAsAdmin();
        $oPage = new BxTemplStudioPolyglot('');
        foreach (['0', '1x', ['1']] as $mixedId) {
            $this->assertNull($this->bxCallProtected($oPage, 'downloadLanguage', $mixedId));
        }
    }
}
