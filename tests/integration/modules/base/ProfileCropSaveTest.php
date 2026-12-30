<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ProfileCropSaveTest extends BxDolIntegrationTestCase
{
    private string $sTokenSetting;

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
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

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

    public function testInvalidCropDoesNotReplaceAnImageOrDeleteUnrelatedUploads(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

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
