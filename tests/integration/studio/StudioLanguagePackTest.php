<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioLanguagePackTest extends BxDolIntegrationTestCase
{
    private int $iOwner;
    private BxDolStudioLanguagePack $oPacks;
    private string $sArchive;

    protected function setUp(): void
    {
        parent::setUp();
        $this->iOwner = random_int(1000000000, 2000000000);
        $this->oPacks = new BxDolStudioLanguagePack($this->iOwner);
        $this->sArchive = tempnam(sys_get_temp_dir(), 'una-test-pack-');
    }

    protected function tearDown(): void
    {
        try {
            unlink($this->sArchive);
            $oDb = new class extends BxDolStudioLanguagePackQuery {
                public function clearFixtures(int $iOwner): void
                {
                    $this->query("DELETE p, s FROM sys_std_language_packs p
                        LEFT JOIN sys_std_language_pack_strings s ON s.pack_id = p.id
                        WHERE p.account_id IN (:owner, :other)", ['owner' => $iOwner, 'other' => $iOwner + 1]);
                }
            };
            $oDb->clearFixtures($this->iOwner);
        } finally {
            parent::tearDown();
        }
    }

    public function testDraftsArePrivateAndCannotSupplyPathsOrInstallerCode(): void
    {
        $oPacks = $this->oPacks;
        $this->assertSame(0, $oPacks->create('../fr', 'Test', 'fr', false));
        $this->assertSame(0, $oPacks->create('en', 'English', 'gb', false));
        $this->assertSame(0, $oPacks->create('fr', '<?php', 'fr', false));
        $this->assertSame(0, $oPacks->create('fr', 'Test', '../', false));
        $this->assertSame([], $oPacks->english('../system'));
        $iPack = $oPacks->create('ar', 'Arabic', 'eg', true);
        $this->assertGreaterThan(0, $iPack);
        $this->assertSame('RTL', $oPacks->drafts()[$iPack]['direction']);
        $this->assertSame(0, $oPacks->create('ar', 'Duplicate', 'eg', false));
        $this->assertTrue($oPacks->save($iPack, 'system', ['_Search'], ['Private']));

        $oOther = new BxDolStudioLanguagePack($this->iOwner + 1);
        $this->assertGreaterThan(0, $oOther->create('ar', 'Arabic', 'eg', true));
        $this->assertArrayNotHasKey($iPack, $oOther->drafts());
        $this->assertSame([], $oOther->translations($iPack, 'system', ['_Search', '_adm_pgt_txt_module']));
        $this->assertFalse($oOther->save($iPack, 'system', ['_Search'], ['Changed']));
        $this->assertFalse($oOther->archive($iPack, $this->sArchive));
        $this->assertSame(['_Search' => 'Private'], $oPacks->translations($iPack, 'system', ['_Search', '_adm_pgt_txt_module']));
    }

    public function testSaveValidatesWholePageBeforeWriting(): void
    {
        $oPacks = $this->oPacks;
        $iPack = $oPacks->create('fr', 'Français', 'fr', false);
        $aKeys = ['_Search', '_adm_pgt_txt_module'];
        $this->assertFalse($oPacks->save($iPack, 'system', $aKeys, ['First']));
        $this->assertFalse($oPacks->save($iPack, 'system', $aKeys, ['First', "Invalid\x01"]));
        $this->assertFalse($oPacks->save($iPack, 'system', ['_Search', '_test_unknown_key'], ['First', 'Other']));
        $this->assertFalse($oPacks->save($iPack, '../system', $aKeys, ['First', 'Other']));
        $this->assertSame([], $oPacks->translations($iPack, 'system', ['_Search', '_adm_pgt_txt_module']));
        $this->assertTrue($oPacks->save($iPack, 'system', $aKeys, ["A\r\nB", 'Appli']));
        $this->assertSame("A\nB", $oPacks->translations($iPack, 'system', ['_Search', '_adm_pgt_txt_module'])['_Search']);
        $this->assertTrue($oPacks->save($iPack, 'system', ['_Search'], ['']));
        $this->assertSame(['_adm_pgt_txt_module' => 'Appli'], $oPacks->translations($iPack, 'system', ['_Search', '_adm_pgt_txt_module']));
    }

    public function testInstallingTranslationsPreservesExistingKeyOwnership(): void
    {
        $oDb = new BxDolStudioLanguagesUtilsQuery();
        $oLanguages = BxDolStudioLanguagesUtils::getInstance();
        $sKey = '_test_pack_' . bin2hex(random_bytes(12));
        $iId = $oDb->addKey(BX_DOL_LANGUAGE_CATEGORY_CUSTOM, $sKey);
        try {
            $iLanguage = BxDolLanguages::getInstance()->getLangId(BX_DOL_LANGUAGE_DEFAULT);
            $this->assertSame((int)$iId, (int)$oLanguages->addLanguageString($sKey, 'Test', $iLanguage, BX_DOL_LANGUAGE_CATEGORY_SYSTEM, false, true));
            $aKey = [];
            $oDb->getKeysBy(['type' => 'by_name', 'value' => $sKey], $aKey);
            $this->assertSame(BX_DOL_LANGUAGE_CATEGORY_CUSTOM, (int)$aKey['category_id']);
        } finally {
            $oLanguages->deleteLanguageStringById($iId, 0, false);
        }
    }

    public function testInstallerArchiveUsesOnlyShippedKeysAndSavedEdits(): void
    {
        $oPacks = $this->oPacks;
        $iPack = $oPacks->create('pt_BR', 'Português (Brasil)', 'br', false);
        $sEdit = 'Procurar & <span>{0}</span> ]]> "teste"';
        $this->assertTrue($oPacks->save($iPack, 'system', ['_Search'], [$sEdit]));
        $this->assertTrue($oPacks->archive($iPack, $this->sArchive));
        $oZip = new ZipArchive();
        $this->assertTrue($oZip->open($this->sArchive));
        try {
            $this->assertSame('lang_pt_br/', $oZip->getNameIndex(0));
            $sConfig = $oZip->getFromName('lang_pt_br/install/config.php');
            $this->assertStringContainsString("'home_dir' => 'polyglot/pt_br/'", $sConfig);
            $this->assertStringContainsString("'home_uri' => 'pt_BR'", $sConfig);
            $this->assertStringNotContainsString('{{', $sConfig);
            $this->assertArrayHasKey('system', $oPacks->sources());
            foreach (array_keys($oPacks->sources()) as $sModule) {
                $sXml = $oZip->getFromName("lang_pt_br/data/langs/$sModule/pt_BR.xml");
                $aExpected = $oPacks->english($sModule);
                if ($sModule === 'system') {
                    $aExpected['_Search'] = $sEdit;
                }
                $aActual = BxDolXmlParser::getInstance()->getValues($sXml, 'string');
                ksort($aExpected);
                ksort($aActual);
                $this->assertSame(array_map('strval', $aExpected), array_map('strval', $aActual), $sModule);
            }
        } finally {
            $oZip->close();
        }
    }
}
