<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The default texts of the About, Terms of Service and Privacy Policy pages (the sys_about, sys_terms and
 * sys_privacy lang blocks): what a fresh install has, and the {site_title} marker in the API, which NEO shows.
 */
#[Group('integration')]
class LegalPagesDefaultTextTest extends BxDolIntegrationTestCase
{
    private const FILES = [
        'en' => 'modules/boonex/english/data/langs/system/en.xml',
        'ru' => 'modules/boonex/russian/data/langs/system/ru.xml',
    ];

    private PDO $_oPdo;
    private array $_aGetBackup = [];

    protected function setUp(): void
    {
        parent::setUp();
        BxDolDb::getInstance();
        $this->_oPdo = BxDolDb::getLink();
        $this->_aGetBackup = $_GET;
    }

    protected function tearDown(): void
    {
        $_GET = $this->_aGetBackup;
        unset($GLOBALS['bxDolClasses']['BxDolPage!sys_terms'], $GLOBALS['bxDolClasses']['BxDolPage!sys_privacy']);
        BxDolDb::getInstance()->cleanMemoryAll();
        parent::tearDown();
    }

    public function testInstalledTextsAreTheShippedOnes(): void
    {
        $sLang = 'en';
        foreach (['_sys_page_lang_block_terms', '_sys_page_lang_block_privacy'] as $sKey) {
            $sShipped = $this->_shipped($sLang, $sKey);
            $this->assertSame($sShipped, $this->_getString($sLang, $sKey), $sKey);

            // The operator runs the site, not UNA, Inc.; the site's name comes from its settings.
            $this->assertStringContainsString('UNA, Inc.', $sShipped, $sKey);
            $this->assertStringContainsString('{site_title}', $sShipped, $sKey);
            // Complete for every visitor: no note to the operator and nothing left to fill in.
            $this->assertStringNotContainsString('Note for the site operator', $sShipped, $sKey);
            $this->assertStringNotContainsString('[', $sShipped, $sKey);
        }
    }

    public function testApiReplacesSiteTitle(): void
    {
        $this->bxBecomeGuest();
        $sSiteTitle = getParam('site_title');
        $this->assertNotSame('', $sSiteTitle);

        foreach (['terms', 'privacy'] as $sUri) {
            unset($GLOBALS['bxDolClasses']['BxDolPage!sys_' . $sUri]);
            $_GET = ['api' => 1];
            $aData = bx_srv('system', 'get_page_by_request', ['page/' . $sUri, '', '[]'], 'TemplServicePages');
            $this->assertIsArray($aData, $sUri);

            $aBlocks = $this->_findBlocks($aData, 'lang');
            $this->assertNotEmpty($aBlocks, "$sUri has a lang block");
            $sContent = $aBlocks[0]['data']['content'];
            $this->assertStringNotContainsString('{site_title}', $sContent, $sUri);
            $this->assertStringContainsString($sSiteTitle, $sContent, $sUri);
        }
    }

    private function _shipped(string $sLang, string $sKey): string
    {
        $oXml = simplexml_load_file(BX_DIRECTORY_PATH_ROOT . self::FILES[$sLang], 'SimpleXMLElement', LIBXML_NOCDATA);
        $aNodes = $oXml->xpath('//string[@name="' . $sKey . '"]');
        $this->assertCount(1, $aNodes, $sKey);

        return trim((string)$aNodes[0]);
    }

    private function _getString(string $sLang, string $sKey): ?string
    {
        $oStmt = $this->_oPdo->prepare("SELECT `s`.`String` FROM `sys_localization_strings` AS `s`
            INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey`
            INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage`
            WHERE `k`.`Key` = ? AND `l`.`Name` = ?");
        $oStmt->execute([$sKey, $sLang]);
        $mixed = $oStmt->fetchColumn();

        return $mixed === false ? null : (string)$mixed;
    }

    /** Blocks of the given type anywhere in a page API response. */
    private function _findBlocks(array $a, string $sType): array
    {
        $aResult = [];
        if (($a['type'] ?? null) === $sType && isset($a['data']['content']))
            $aResult[] = $a;
        foreach ($a as $mixed)
            if (is_array($mixed))
                $aResult = array_merge($aResult, $this->_findBlocks($mixed, $sType));

        return $aResult;
    }
}
