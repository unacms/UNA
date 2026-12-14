<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Terms of Service and Privacy Policy ship as complete texts (no operator note, no [placeholders]), and the operator
 * sees a note to review them (`sys_page_lang_blocks_review`) until the block is saved in Studio.
 */
#[Group('integration')]
class LegalPagesCompleteTextTest extends BxDolIntegrationTestCase
{
    private const KEYS = ['_sys_page_lang_block_terms', '_sys_page_lang_block_privacy'];

    private const FILES = [
        'en' => 'modules/boonex/english/data/langs/system/en.xml',
        'ru' => 'modules/boonex/russian/data/langs/system/ru.xml',
    ];

    private string $_sReviewBackup = '';

    protected function setUp(): void
    {
        parent::setUp();
        BxDolDb::getInstance();
        $this->_sReviewBackup = (string)getParam('sys_page_lang_blocks_review');
    }

    protected function tearDown(): void
    {
        setParam('sys_page_lang_blocks_review', $this->_sReviewBackup);
        BxDolDb::getInstance()->cleanMemoryAll();
        parent::tearDown();
    }

    public function testShippedTextsAreComplete(): void
    {
        foreach (array_keys(self::FILES) as $sLang)
            foreach (self::KEYS as $sKey) {
                $sText = $this->_shipped($sLang, $sKey);
                $this->assertDoesNotMatchRegularExpression('/\[[^\]]*\]/u', $sText, "$sLang $sKey has no placeholder");
                $this->assertStringNotContainsString('<em>', $sText, "$sLang $sKey has no note to the operator");
                $this->assertStringContainsString('{site_title}', $sText, "$sLang $sKey names the site");
                // Sections are h2 under the page's h1 (Lighthouse heading-order).
                $this->assertStringNotContainsString('<h3>', $sText, "$sLang $sKey");
            }
    }

    public function testSavingTheBlockEndsTheReview(): void
    {
        setParam('sys_page_lang_blocks_review', '_sys_page_lang_block_terms,_sys_page_lang_block_privacy');
        $this->assertTrue(BxDolPage::isLangBlockToReview('_sys_page_lang_block_terms'));
        $this->assertFalse(BxDolPage::isLangBlockToReview('_sys_page_lang_block_about'));
        $this->assertFalse(BxDolPage::isLangBlockToReview(''));

        BxDolPage::setLangBlockReviewed('_sys_page_lang_block_terms');
        $this->assertFalse(BxDolPage::isLangBlockToReview('_sys_page_lang_block_terms'));
        $this->assertTrue(BxDolPage::isLangBlockToReview('_sys_page_lang_block_privacy'));
        $this->assertSame('_sys_page_lang_block_privacy', getParam('sys_page_lang_blocks_review'));

        // A key that isn't waiting changes nothing.
        BxDolPage::setLangBlockReviewed('_sys_page_lang_block_about');
        $this->assertSame('_sys_page_lang_block_privacy', getParam('sys_page_lang_blocks_review'));
    }

    private function _shipped(string $sLang, string $sKey): string
    {
        $oXml = simplexml_load_file(BX_DIRECTORY_PATH_ROOT . self::FILES[$sLang], 'SimpleXMLElement', LIBXML_NOCDATA);
        $aNodes = $oXml->xpath('//string[@name="' . $sKey . '"]');
        $this->assertCount(1, $aNodes, $sKey);

        return trim((string)$aNodes[0]);
    }
}
