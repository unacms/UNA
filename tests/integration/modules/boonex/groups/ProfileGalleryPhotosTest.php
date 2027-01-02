<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[Group('integration')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class ProfileGalleryPhotosTest extends BxDolIntegrationTestCase
{
    public static function profiles(): array
    {
        return [['bx_groups', 'group'], ['bx_events', 'event']];
    }

    #[DataProvider('profiles')]
    public function testGalleryRequiresSavedOwnedUploadsAndViewAccess(string $sModule, string $sType): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped($sModule . ' is not installed.');

        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance($sModule);
        $CNF = $oModule->_oConfig->CNF;
        $oDb = BxDolDb::getInstance();
        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE_PHOTOS']);
        $iAccount = $this->bxAccount('admin')->id();
        $iOwner = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($iAccount);
        $this->assertGreaterThan(0, $iOwner);
        $aFiles = $aEntries = $aProfiles = [];
        $aGet = $_GET;
        $aPost = $_POST;

        try {
            BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']);
            foreach([BX_DOL_PG_ALL, BX_BASE_MOD_GROUPS_PG_SECRET] as $sVisibility) {
                $aEntry = [
                    'author' => $iOwner, 'added' => time(), 'changed' => time(), 'picture' => 0, 'cover' => 0,
                    $sType . '_name' => 'Gallery ' . bin2hex(random_bytes(6)), $sType . '_desc' => 'Gallery photos',
                    $sType . '_cat' => 0, 'allow_view_to' => $sVisibility, 'allow_post_to' => BX_DOL_PG_ALL,
                    'status' => 'active', 'status_admin' => 'active',
                ];
                if($sType === 'event')
                    $aEntry += ['published' => time(), 'date_start' => time() + 3600, 'date_end' => time() + 7200, 'timezone' => 'UTC'];

                $oDb->query("INSERT INTO `{$CNF['TABLE_ENTRIES']}` SET " . $oDb->arrayToSQL($aEntry));
                $iId = $aEntries[] = (int)$oDb->lastId();
                $oDb->query("INSERT INTO `sys_profiles` SET `account_id` = :account, `type` = :module, `content_id` = :id, `status` = 'active'",
                    ['account' => $iAccount, 'module' => $sModule, 'id' => $iId]);
                $aProfiles[] = (int)$oDb->lastId();
            }

            [$iPublic, $iPrivate] = $aEntries;
            $sField = $CNF['FIELD_GALLERY'];
            $sObject = $CNF['OBJECT_FORM_ENTRY'];
            $oForm = BxDolForm::getObjectInstance($sObject, $CNF['OBJECT_FORM_ENTRY_DISPLAY_ADD']);
            $this->assertTrue($oForm->aInputs[$sField]['multiple']);
            $this->assertStringContainsString('name="' . $sField . '[]"', $oForm->aInputs[$sField]['ghost_template']);
            $this->assertNotSame($CNF['OBJECT_STORAGE'], $oForm->aInputs[$sField]['storage_object']);

            // New, edit, other editor, different entry and not submitted.
            foreach([[$iOwner, 0], [$iOwner, $iPublic], [$aProfiles[1], 0], [$iOwner, $iPrivate], [$iOwner, $iPublic]] as [$iUploader, $iEntry]) {
                $sPath = BX_DIRECTORY_PATH_TMP . 'gallery-' . bin2hex(random_bytes(6)) . '.png';
                copy(BX_DIRECTORY_PATH_ROOT . 'template/css/jquery-ui/images/ui-icons_222222_256x240.png', $sPath);
                try {
                    $iFile = (int)$oStorage->storeFileFromPath($sPath, true, $iUploader, 0);
                    $this->assertGreaterThan(0, $iFile);
                    $aFiles[] = $iFile;
                    if($iEntry)
                        $this->assertEquals(1, $oModule->_oDb->stageGalleryPhoto($iFile, $iUploader, $iEntry));
                } finally {
                    if(is_file($sPath))
                        unlink($sPath);
                }
            }

            $this->assertEmpty($oModule->serviceEntityAttachments($iPublic));
            $_POST = [$sField => [$aFiles[0], $aFiles[2], $aFiles[3]]];
            $oForm->saveGalleryPhotos($iPublic, $iOwner, $aProfiles[0]);
            $this->assertSame([$aFiles[0]], array_map('intval', array_column($oModule->_oDb->getGalleryPhotos($iPublic), 'id')));

            // As in a direct upload, there is a token profile but no signed-in
            // editor. The response must include only this profile's pending files.
            $oUploader = BxDolUploader::getObjectInstance(reset($oForm->aInputs[$sField]['uploaders']), $CNF['OBJECT_STORAGE_PHOTOS'], genRndPwd(8));
            $this->assertEmpty(bx_get_logged_profile_id());
            $this->assertSame($aProfiles[0], (int)$oStorage->getGhost($aFiles[0])['profile_id']);
            $this->assertSame(0, (int)$oStorage->getGhost($aFiles[1])['content_id']);
            $aPending = $oUploader->getGhosts($iOwner, 'array', $CNF['OBJECT_IMAGES_TRANSCODER_GALLERY_PHOTO'], $iPublic);
            $this->assertEqualsCanonicalizing([$aFiles[1], $aFiles[4]], array_keys($aPending));
            $this->assertSame([], $oUploader->getGhosts($aProfiles[1], 'array', false, $iPublic));

            $_GET['api'] = 1;
            $_POST = [$sField => implode(',', [$aFiles[1], $aFiles[2], $aFiles[3]])];
            $oEdit = BxDolForm::getObjectInstance($sObject, $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']);
            $oEdit->saveGalleryPhotos($iPublic, $iOwner, $aProfiles[0]);
            $oModule->_oDb->attachGalleryPhotos($iPrivate, $iOwner, $aProfiles[1], [$aFiles[0], $aFiles[3]]);
            $this->assertCount(1, $oModule->_oDb->getGalleryPhotos($iPrivate));
            $this->assertEmpty($oModule->serviceEntityAttachments($iPrivate));
            $aBlocks = $oModule->serviceEntityAttachments($iPublic);
            $this->assertSame('entity_attachments', $aBlocks[0]['type']);
            $this->assertSame(['image', 'image'], array_column($aBlocks[0]['data'], 'type'));

            $this->assertSame($aProfiles[0], (int)$oStorage->getGhost($aFiles[1])['profile_id']);
            $this->assertSame(0, (int)$oStorage->getGhost($aFiles[4])['content_id']);
            $this->assertSame([$aFiles[4]], array_keys($oUploader->getGhosts($iOwner, 'array', false, $iPublic)));
            unset($_GET['api']);
            $this->assertSame(2, substr_count($oModule->serviceEntityAttachments($iPublic), 'class="bx-base-general-attachment '));
            $this->assertEmpty($oModule->serviceEntityAttachments($iPrivate));
            $oStorage->deleteFile($aFiles[0]);
            unset($aFiles[0]);
            $this->assertCount(1, $oModule->_oDb->getGalleryPhotos($iPublic));
        } finally {
            $_GET = $aGet;
            $_POST = $aPost;
            foreach($aFiles as $iFile)
                $oStorage->deleteFile($iFile);
            foreach($aProfiles as $iProfile)
                $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = :id", ['id' => $iProfile]);
            foreach($aEntries as $iId)
                $oDb->query("DELETE FROM `{$CNF['TABLE_ENTRIES']}` WHERE `id` = :id", ['id' => $iId]);
        }
    }
}
