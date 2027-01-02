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

    public function testLanguagePackInFreshCliProcess(): void
    {
        // The current test process may already have loaded the reader's language.
        $sScript = <<<'PHP'
            require $argv[1] . 'inc/header.inc.php';
            $aPack = ['code' => 'fr', 'flag' => 'fr', 'title' => 'French', 'direction' => 'LTR'];
            $oPacks = new BxDolStudioLanguagePack((int)$argv[2]);
            exit(BxDolStudioLanguagePack::valid($aPack) && isset($oPacks->english('system')['_Search']) ? 0 : 1);
            PHP;
        $rProcess = proc_open([PHP_BINARY, '-r', $sScript, '--', BX_DIRECTORY_PATH_ROOT, (string)$this->iOwner],
            [2 => ['pipe', 'w']], $aPipes);
        $this->assertIsResource($rProcess);
        $sError = stream_get_contents($aPipes[2]);
        fclose($aPipes[2]);
        $this->assertSame(0, proc_close($rProcess), $sError);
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

    public function testLiteralMarkersSurviveTemplateRenderingAndErrorsReplaceSuccess(): void
    {
        $this->bxLoginAsAdmin();
        $iPack = $this->oPacks->create('fr', 'Français', 'fr', false);
        $sMarkers = '__lang__ __direction__ __menu_top__';
        $this->assertTrue($this->oPacks->save($iPack, 'system', ['_Search'], [$sMarkers]));
        $aGet = $_GET;
        try {
            $_GET = ['pack' => $iPack, 'q' => '_Search', 'saved' => 1];
            $oEditor = new BxBaseStudioLanguagePacks();
            (new ReflectionProperty($oEditor, 'oPacks'))->setValue($oEditor, $this->oPacks);
            $sHtml = $oEditor->page('_adm_pgt_err_save')['content'];
            $this->assertStringContainsString(str_replace('__', '&#95;&#95;', $sMarkers), $sHtml);
            $this->assertStringContainsString('role="alert"', $sHtml);
            $this->assertStringNotContainsString('<output>' . _t('_adm_pgt_pack_saved'), $sHtml);

            $_GET['q'] = '__popup_loading__ __page__';
            $oEditor = new BxBaseStudioLanguagePacks();
            (new ReflectionProperty($oEditor, 'oPacks'))->setValue($oEditor, $this->oPacks);
            $sHtml = $oEditor->page('')['content'];
            $this->assertStringContainsString('value="&#95;&#95;popup_loading&#95;&#95; &#95;&#95;page&#95;&#95;"', $sHtml);
        } finally {
            $_GET = $aGet;
        }
    }

    public function testGeneratedInstallerRefusesAnotherModulesLanguageBeforeCleanup(): void
    {
        $iPack = $this->oPacks->create('zz', 'Test', 'gb', false);
        $this->assertTrue($this->oPacks->archive($iPack, $this->sArchive));
        $oZip = new ZipArchive();
        $this->assertTrue($oZip->open($this->sArchive));
        $sInstaller = tempnam(sys_get_temp_dir(), 'una-test-installer-');
        try {
            file_put_contents($sInstaller, $oZip->getFromName('lang_zz/install/installer.php'));
            require $sInstaller;
        } finally {
            unlink($sInstaller);
            $oZip->close();
        }

        BxDolStudioInstallerUtils::getInstance();
        $sClass = 'LangzzInstaller';
        $oInstaller = new $sClass(['name' => 'lang_zz', 'home_dir' => 'polyglot/zz/', 'home_uri' => 'zz']);
        $oDb = $this->createMock(BxDolStudioInstallerQuery::class);
        $oDb->expects($this->exactly(4))->method('getModuleByUri')->with('zz', false)
            ->willReturn(['name' => 'other', 'path' => 'other/zz/', 'enabled' => 1]);
        (new ReflectionProperty($oInstaller, 'oDb'))->setValue($oInstaller, $oDb);
        $this->assertSame(BX_DOL_STUDIO_IU_RCE_ALREADY_PERFORMED, $oInstaller->install([])['code']);
        foreach (['enable', 'disable', 'uninstall'] as $sMethod) {
            $this->assertSame(BX_DOL_STUDIO_IU_RCE_NOT_FOUND, $oInstaller->$sMethod([])['code']);
        }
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
