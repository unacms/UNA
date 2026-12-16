<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Type, versions and main file of a product's files in the API form. The apps didn't send them, and each
 * save cleared what the site had stored. The API form now describes the fields, and what isn't submitted stays.
 *
 * The test makes its own product and files and removes them, so it runs on any site with Market installed.
 */
#[Group('integration')]
class MarketFileFieldsTest extends BxDolIntegrationTestCase
{
    protected $_iContentId = 0;
    protected $_aFileIds = [];
    protected $_iProfileId = 0;
    protected $_iOtherProfileId = 0;
    protected $_aBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_market'))
            $this->markTestSkipped('Market is not installed.');

        $this->_iOtherProfileId = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('user')->id());

        $oModule = BxDolModule::getInstance('bx_market');
        $this->_aBackup = ['get' => $_GET, 'post' => $_POST];
        foreach (['_bIsApi', '_iProfileId'] as $sName)
            $this->_aBackup[$sName] = $this->moduleProperty($sName)->getValue($oModule);

        $this->bxLoginAsAdmin();
        $this->_iProfileId = (int)bx_get_logged_profile_id();
        $this->moduleProperty('_iProfileId')->setValue($oModule, $this->_iProfileId);
        $this->api(true);

        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_market_products` SET `author` = :author, `added` = :now, `changed` = :now, `thumb` = 0, `cover` = 0, `cover_raw` = '', `name` = :name, `title` = 'MarketFileFieldsTest product', `text` = 'text', `notes` = '', `notes_purchased` = '', `cat` = 0, `labels` = '', `location` = ''", [
            'author' => $this->_iProfileId,
            'now' => time(),
            'name' => 'market-file-fields-test-' . uniqid(),
        ]);
        $this->_iContentId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->_iContentId, 'The fixture product was not created.');
    }

    protected function tearDown(): void
    {
        if ($this->_aBackup) {
            $oDb = BxDolDb::getInstance();
            if ($this->_iContentId) {
                $oDb->query("DELETE FROM `bx_market_products` WHERE `id` = :id", ['id' => $this->_iContentId]);
                $oDb->query("DELETE FROM `bx_market_files2products` WHERE `content_id` = :id", ['id' => $this->_iContentId]);
            }

            $oStorage = BxDolStorage::getObjectInstance('bx_market_files');
            foreach ($this->_aFileIds as $iFileId)
                if ($oStorage->getFile($iFileId))
                    $oStorage->deleteFile($iFileId, 0);

            $_GET = $this->_aBackup['get'];
            $_POST = $this->_aBackup['post'];
            foreach (['_bIsApi', '_iProfileId'] as $sName)
                $this->moduleProperty($sName)->setValue(BxDolModule::getInstance('bx_market'), $this->_aBackup[$sName]);
            $this->unsetForms();
        }

        parent::tearDown();
    }

    protected function moduleProperty(string $sName): ReflectionProperty
    {
        return new ReflectionProperty(BxBaseModGeneralModule::class, $sName);
    }

    protected function api(bool $bApi): void
    {
        if ($bApi)
            $_GET['api'] = 1;
        else
            unset($_GET['api']);
        $this->moduleProperty('_bIsApi')->setValue(BxDolModule::getInstance('bx_market'), $bApi);
    }

    protected function unsetForms(): void
    {
        foreach (['bx_market_entry_add', 'bx_market_entry_edit'] as $sDisplay)
            BxDolForm::unSetObjectInstance('bx_market', $sDisplay);
    }

    /** A file uploaded but not attached to the product yet. */
    protected function storeFile(int $iProfileId): int
    {
        $sFile = BX_DIRECTORY_PATH_TMP . 'market-file-fields-test-' . uniqid() . '.zip';
        // An empty ZIP archive.
        file_put_contents($sFile, "PK\x05\x06" . str_repeat("\x00", 18));

        $iFileId = (int)BxDolStorage::getObjectInstance('bx_market_files')->storeFileFromPath($sFile, true, $iProfileId, $this->_iContentId);
        if (file_exists($sFile))
            unlink($sFile);

        $this->assertGreaterThan(0, $iFileId, 'The fixture file was not stored.');
        $this->_aFileIds[] = $iFileId;

        return $iFileId;
    }

    protected function attach(int $iFileId, array $aParams): void
    {
        BxDolModule::getInstance('bx_market')->_oDb->associateFileWithContent($this->_iContentId, $iFileId, $aParams);
    }

    protected function setPackage(int $iFileId): void
    {
        BxDolDb::getInstance()->query("UPDATE `bx_market_products` SET `package` = :file WHERE `id` = :id", ['file' => $iFileId, 'id' => $this->_iContentId]);
    }

    protected function product(): array
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM `bx_market_products` WHERE `id` = :id", ['id' => $this->_iContentId]);
    }

    protected function file(int $iFileId): array
    {
        $aFile = BxDolModule::getInstance('bx_market')->_oDb->getFile(['type' => 'file_id', 'file_id' => $iFileId]);
        $this->assertNotEmpty($aFile, 'The file is attached to the product.');

        return [$aFile['type'], $aFile['version'], $aFile['version_to']];
    }

    protected function form(): BxMarketFormEntry
    {
        $this->unsetForms();
        $oForm = BxDolForm::getObjectInstance('bx_market', 'bx_market_entry_edit');
        $oForm->initChecker($this->product());

        return $oForm;
    }

    protected function save(array $aFileIds, array $aPost = []): void
    {
        $mixedFiles = bx_is_api() ? implode(',', $aFileIds) : $aFileIds;
        $_POST = array_merge(['title' => 'MarketFileFieldsTest product', 'files' => $mixedFiles], $aPost);

        $this->form()->update($this->_iContentId);
    }

    public function testSaveWithoutFileFieldsKeepsThem(): void
    {
        $iVersion = $this->storeFile($this->_iProfileId);
        $iUpdate = $this->storeFile($this->_iProfileId);
        $iNew = $this->storeFile($this->_iProfileId);
        $this->attach($iVersion, ['type' => 'version', 'version' => '1.0']);
        $this->attach($iUpdate, ['type' => 'update', 'version' => '0.9', 'version_to' => '1.0']);
        $this->setPackage($iVersion);

        $this->save([$iVersion, $iUpdate, $iNew]);

        $this->assertSame(['version', '1.0', ''], $this->file($iVersion));
        $this->assertSame(['update', '0.9', '1.0'], $this->file($iUpdate));
        $this->assertSame(['version', '', ''], $this->file($iNew), 'A new file is a version.');
        $this->assertSame($iVersion, (int)$this->product()['package'], 'The main file stays.');
    }

    public function testSubmittedFileFieldsAreSaved(): void
    {
        $iVersion = $this->storeFile($this->_iProfileId);
        $iUpdate = $this->storeFile($this->_iProfileId);

        $this->save([$iVersion, $iUpdate], [
            'type-' . $iVersion => 'version', 'version-' . $iVersion => '2.0',
            'type-' . $iUpdate => 'update', 'version-from-' . $iUpdate => '1.0', 'version-to-' . $iUpdate => '2.0',
            'package' => (string)$iVersion,
        ]);

        $this->assertSame(['version', '2.0', ''], $this->file($iVersion));
        $this->assertSame(['update', '1.0', '2.0'], $this->file($iUpdate));
        $this->assertSame($iVersion, (int)$this->product()['package']);

        $this->save([$iVersion, $iUpdate], ['package' => '0']);
        $this->assertSame(0, (int)$this->product()['package'], '0 unsets the main file.');
    }

    public function testUpdateChangedToVersionLosesVersionTo(): void
    {
        $iFile = $this->storeFile($this->_iProfileId);
        $this->attach($iFile, ['type' => 'update', 'version' => '1.0', 'version_to' => '2.0']);

        $this->save([$iFile], ['type-' . $iFile => 'version', 'version-' . $iFile => '2.0']);

        $this->assertSame(['version', '2.0', ''], $this->file($iFile));
    }

    public function testSiteFormWithoutTheCheckboxUnsetsMainFile(): void
    {
        $iFile = $this->storeFile($this->_iProfileId);
        $this->attach($iFile, ['type' => 'version', 'version' => '1.0']);
        $this->setPackage($iFile);
        $this->api(false);

        $this->save([$iFile], ['type-' . $iFile => 'version', 'version-' . $iFile => '1.0', 'package' => [(string)$iFile]]);
        $this->assertSame($iFile, (int)$this->product()['package']);

        $this->save([$iFile], ['type-' . $iFile => 'version', 'version-' . $iFile => '1.0']);
        $this->assertSame(0, (int)$this->product()['package']);
    }

    public function testForeignFileIsNotTheMainOne(): void
    {
        $iOwn = $this->storeFile($this->_iProfileId);
        $iForeign = $this->storeFile($this->_iOtherProfileId);
        $this->attach($iOwn, ['type' => 'version', 'version' => '1.0']);
        $this->setPackage($iOwn);

        $this->save([$iOwn], ['package' => (string)$iForeign]);
        $this->assertSame($iOwn, (int)$this->product()['package']);
    }

    public function testApiFormDescribesFileFields(): void
    {
        $iVersion = $this->storeFile($this->_iProfileId);
        $iDamaged = $this->storeFile($this->_iProfileId);
        $this->attach($iVersion, ['type' => 'version', 'version' => '1.0']);
        $this->attach($iDamaged, ['type' => '', 'version' => '0.9', 'version_to' => '1.0']);
        $this->setPackage($iVersion);

        $aInput = $this->form()->getCodeAPI()['inputs']['files'];
        $this->assertSame(['type', 'version', 'version-from', 'version-to', 'package'], array_column($aInput['file_fields'], 'name'));

        $aFields = array_column($aInput['values_src'], 'fields', 'file_id');
        $this->assertSame(['type' => 'version', 'version' => '1.0', 'version-from' => '', 'version-to' => '', 'package' => '1'], $aFields[$iVersion]);
        $this->assertSame(['type' => 'update', 'version' => '', 'version-from' => '0.9', 'version-to' => '1.0', 'package' => ''], $aFields[$iDamaged], 'A type cleared by an earlier save is recognised.');
    }

    public function testProductPageFilesHaveTypeAndVersions(): void
    {
        $iVersion = $this->storeFile($this->_iProfileId);
        $iUpdate = $this->storeFile($this->_iProfileId);
        $this->attach($iVersion, ['type' => 'version', 'version' => '1.0']);
        $this->attach($iUpdate, ['type' => 'update', 'version' => '0.9', 'version_to' => '1.0']);
        $this->setPackage($iVersion);

        $aBlocks = BxDolModule::getInstance('bx_market')->_oTemplate->entryAttachmentsByStorage('bx_market_files', $this->product(), ['filter_field' => '']);
        $aFiles = array_column($aBlocks[0]['data'], null, 'kind');

        $this->assertSame(['1.0', '', true], [$aFiles['version']['version'], $aFiles['version']['version_to'], $aFiles['version']['is_main']]);
        $this->assertSame(['0.9', '1.0', false], [$aFiles['update']['version'], $aFiles['update']['version_to'], $aFiles['update']['is_main']]);
    }

    public function testDownloadWithoutLicenseIsAnApiMessage(): void
    {
        BxDolDb::getInstance()->query("UPDATE `bx_market_products` SET `price_single` = 5 WHERE `id` = :id", ['id' => $this->_iContentId]);
        $this->bxLoginAs('user');
        $this->moduleProperty('_iProfileId')->setValue(BxDolModule::getInstance('bx_market'), $this->_iOtherProfileId);

        $mixedResult = BxDolModule::getInstance('bx_market')->serviceEntityDownload($this->_iContentId);

        $this->assertIsArray($mixedResult, 'The apps get a message, not HTML.');
        $this->assertSame('msg', $mixedResult[0]['type']);
    }
}
