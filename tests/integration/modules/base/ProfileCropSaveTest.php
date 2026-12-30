<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ProfileCropSaveTest extends BxDolIntegrationTestCase
{
    use ApiV2Seeds;

    private string $sTokenSetting;

    protected function requireModule(string $sName): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sName))
            $this->markTestSkipped($sName . ' is not installed.');
    }

    protected function bxAccount(string $sKind = 'admin'): BxDolAccount
    {
        if ($sKind !== 'crop')
            return parent::bxAccount($sKind);

        // Never replace an existing test user's images, even under UNA_TEST_SITE_DATA.
        $iProfile = $this->seedPerson('crop');
        return BxDolAccount::getInstance(BxDolProfile::getInstance($iProfile)->getAccountId(), true);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->sTokenSetting = getParam('sys_security_upload_token_enable');
        $this->setUploadTokens('on');
    }

    protected function tearDown(): void
    {
        $this->setUploadTokens($this->sTokenSetting);
        parent::tearDown();
    }

    private function setUploadTokens(string $sValue): void
    {
        setParam('sys_security_upload_token_enable', $sValue);
        BxDolDb::getInstance()->cleanMemoryAll();
    }

    public function testOnlyOwnSinglePictureAndCoverEditCanRequestImmediateSave(): void
    {
        $this->requireModule('bx_persons');

        $this->bxLoginAsUser();
        $iViewer = (int)bx_get_logged_profile_id();
        $oProfile = BxDolProfile::getInstance($iViewer);
        $this->assertSame('bx_persons', $oProfile->getModule());
        $iContent = (int)$oProfile->getContentId();
        $oModule = BxDolModule::getInstance('bx_persons');
        $CNF = $oModule->_oConfig->CNF;
        $aEntry = $oModule->_oDb->getContentInfoById($iContent);
        $aParams = ['content_id' => $iContent, 'save_on_crop' => true];

        foreach (['PICTURE', 'COVER'] as $sKind) {
            $sSuffix = $sKind === 'COVER' ? '_COVER' : '';
            $oForm = $oModule->getFormsHelper()->getObjectFormEdit($CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT' . $sSuffix]);
            $oForm->initChecker($aEntry);
            $this->assertTrue($oForm->aInputs[$CNF['FIELD_' . $sKind]]['save_on_crop'] ?? false);
            $sEngine = $CNF['OBJECT_UPLOADERS_' . $sKind][0];
            $sStorage = $CNF['OBJECT_STORAGE' . $sSuffix];
            $oUploader = BxDolUploader::getObjectInstance($sEngine, $sStorage, 'test_crop_' . $sKind, $oModule->_oTemplate);
            $this->assertStringContainsString('save_crop', $oUploader->getUploaderJs('', false, $aParams, true));
            foreach ([['content_id' => $iContent], ['save_on_crop' => true], ['on_upload_before' => 'customCallback'] + $aParams] as $aOther)
                $this->assertStringNotContainsString('save_crop', $oUploader->getUploaderJs('', false, $aOther, true));
            $this->assertStringNotContainsString('save_crop', $oUploader->getUploaderJs('', true, $aParams, true));
        }

        $this->setUploadTokens('');
        $this->assertStringNotContainsString('save_crop', $oUploader->getUploaderJs('', false, $aParams, true));
        $this->setUploadTokens('on');
        $this->bxLoginAsAdmin();
        $this->assertNotSame($iViewer, (int)bx_get_logged_profile_id());
        $this->assertStringNotContainsString('save_crop', $oUploader->getUploaderJs('', false, $aParams, true));
    }

    public function testConfirmedCropUpdatesOnlyTheSelectedImage(): void
    {
        $this->requireModule('bx_persons');
        $aPost = $_POST;
        $aTokens = [];
        $sFile = BX_DIRECTORY_PATH_TMP . 'test_crop_' . bin2hex(random_bytes(8)) . '.png';
        try {
            $this->bxLoginAs('crop');
            $iViewer = (int)bx_get_logged_profile_id();
            $iContent = (int)BxDolProfile::getInstance($iViewer)->getContentId();
            $oModule = BxDolModule::getInstance('bx_persons');
            $CNF = $oModule->_oConfig->CNF;
            $this->assertTrue(imagepng(imagecreatetruecolor(32, 32), $sFile));
            foreach (['PICTURE', 'COVER'] as $sKind) {
                $sOther = $sKind === 'PICTURE' ? 'COVER' : 'PICTURE';
                $sStorage = $CNF[$sKind === 'COVER' ? 'OBJECT_STORAGE_COVER' : 'OBJECT_STORAGE'];
                $sEngine = $CNF['OBJECT_UPLOADERS_' . $sKind][0];
                $oUploader = BxDolUploader::getObjectInstance($sEngine, $sStorage, 'test_crop_saved_' . $sKind, $oModule->_oTemplate);
                $oStore = BxDolStorage::getObjectInstance($sStorage);
                $aBefore = $oModule->_oDb->getContentInfoById($iContent, true);
                $iFile = (int)$oStore->storeFileFromPath($sFile, false, $iViewer, $iContent);
                $this->assertGreaterThan(0, $iFile);
                $_POST[$CNF['FIELD_NAME']] = 'Unsaved edit';
                $_POST['save_crop'] = $aTokens[] = BxDolUploader::getUploadToken('save_crop_' . $iContent, $sStorage, $sEngine);
                (new ReflectionMethod($oUploader, '_onSingleWebUpload'))->invoke($oUploader, $oStore, $iFile, $iViewer, $iContent);
                $aSaved = $oModule->_oDb->getContentInfoById($iContent, true);
                $this->assertSame($iFile, (int)$aSaved[$CNF['FIELD_' . $sKind]]);
                $this->assertNotEmpty($oStore->getFile($iFile));
                $this->assertEmpty($oUploader->getUploadErrorMessages());
                foreach ([$CNF['FIELD_NAME'], $CNF['FIELD_' . $sOther]] as $sKeep)
                    $this->assertSame($aBefore[$sKeep], $aSaved[$sKeep]);
            }
        } finally {
            $_POST = $aPost;
            if (is_file($sFile))
                unlink($sFile);
            foreach ($aTokens as $sToken)
                BxDolKey::getInstance()->removeKey($sToken);
            $this->bxBecomeGuest();
            self::seedRemovePeople();
        }
    }

    public function testInvalidCropDoesNotReplaceAnImageOrDeleteUnrelatedUploads(): void
    {
        $this->requireModule('bx_persons');

        $this->bxLoginAsUser();
        $iViewer = (int)bx_get_logged_profile_id();
        $iContent = (int)BxDolProfile::getInstance($iViewer)->getContentId();
        $oModule = BxDolModule::getInstance('bx_persons');
        $CNF = $oModule->_oConfig->CNF;
        $sEngine = $CNF['OBJECT_UPLOADERS_PICTURE'][0];
        $sStorage = $CNF['OBJECT_STORAGE'];
        $oUploader = BxDolUploader::getObjectInstance($sEngine, $sStorage, 'test_crop_refused', $oModule->_oTemplate);
        $oStore = new class {
            public array $aDeleted = [];
            public function deleteFile($iFileId, $iProfileId): void
            {
                $this->aDeleted[] = [$iFileId, $iProfileId];
            }
        };
        $oMethod = new ReflectionMethod($oUploader, '_onSingleWebUpload');
        $aTokens = [];
        $aPost = $_POST;
        try {
            unset($_POST['save_crop']);
            $oMethod->invoke($oUploader, $oStore, 1, $iViewer, $iContent);
            $this->assertSame([], $oStore->aDeleted);

            $aTokens = [
                [], '',
                BxDolUploader::getUploadToken('save_crop_' . ($iContent + 1), $sStorage, $sEngine),
                BxDolUploader::getUploadToken('save_crop_' . $iContent, $sStorage, $CNF['OBJECT_UPLOADERS_COVER'][0]),
                BxDolUploader::getUploadToken('upload', $sStorage, $sEngine),
            ];
            foreach ($aTokens as $i => $sToken) {
                $_POST['save_crop'] = $sToken;
                $oMethod->invoke($oUploader, $oStore, 10 + $i, $iViewer, $iContent);
                $this->assertSame([10 + $i, $iViewer], $oStore->aDeleted[$i] ?? null);
            }
            $this->assertCount(count($aTokens), $oStore->aDeleted);
            $this->assertNotEmpty($oUploader->getUploadErrorMessages());
        } finally {
            $_POST = $aPost;
            foreach ($aTokens as $sToken)
                if (is_string($sToken) && $sToken !== '')
                    BxDolKey::getInstance()->removeKey($sToken);
        }
    }
}
