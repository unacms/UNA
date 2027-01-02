<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class PhotoQuickViewActionsTest extends BxDolIntegrationTestCase
{
    public static function viewers(): array
    {
        return [
            'guest' => [false, false],
            'owner' => [true, false],
            'prohibited content as a guest' => [false, false, true],
            'private photo as a guest' => [false, true],
        ];
    }

    #[DataProvider('viewers')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testQuickViewUsesThePhotoMenuAndItsPermissions(bool $bOwner, bool $bPrivate, bool $bFiltered = false): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_photos'))
            $this->markTestSkipped('Photos is not installed.');

        if ($bFiltered) {
            // Override only the isolated process. Do not change the site's filter.
            getParam('sys_cf_enable');
            $oParams = new ReflectionProperty(BxDolDb::class, '_aParams');
            $oParams->setValue(null, array_replace($oParams->getValue(), ['sys_cf_enable' => 'on', 'sys_cf_prohibited' => '1']));
        }

        $this->bxLoginAsAdmin();
        $iAuthor = (int)bx_get_logged_profile_id();
        if (!$bOwner)
            $this->bxBecomeGuest();

        $oModule = BxDolModule::getInstance('bx_photos');
        $oDb = $oModule->_oDb;
        $oStorage = BxDolStorage::getObjectInstance($oModule->_oConfig->CNF['OBJECT_STORAGE']);
        $sPath = BX_DIRECTORY_PATH_TMP . 'photo-quick-' . getmypid() . '.png';
        $iPhoto = $iFile = 0;
        try {
            imagepng(imagecreatetruecolor(360, 200), $sPath);
            $iFile = (int)$oStorage->storeFileFromPath($sPath, false, $iAuthor);
            $this->assertGreaterThan(0, $iFile);
            $this->assertNotFalse($oDb->query("INSERT INTO bx_photos_entries SET " . $oDb->arrayToSQL([
                'author' => $iAuthor, 'thumb' => $iFile, 'added' => time(), 'changed' => time(),
                'title' => 'Quick view test', 'text' => '', 'labels' => '', 'location' => '', 'cat' => 1, 'cf' => 1,
                'status' => 'active', 'status_admin' => 'active', 'exif' => '',
                'allow_view_to' => $bPrivate ? BX_DOL_PG_MEONLY : BX_DOL_PG_ALL,
            ])));
            $iPhoto = (int)$oDb->lastId();
            $this->assertGreaterThan(0, $iPhoto);

            $_GET['id'] = $_REQUEST['id'] = $iPhoto;
            $oPage = BxDolPage::getObjectInstance('bx_photos_view_entry_brief', $oModule->_oTemplate);
            $this->assertSame(!$bFiltered, $oPage->isAvailablePage());
            if ($bFiltered)
                return;

            $sHtml = $oPage->getCodeDynamic();
            if ($bPrivate) {
                $this->assertStringNotContainsString('bx-menu-object-bx_photos_view_actions', $sHtml);
                $this->assertStringNotContainsString('Quick view test', $sHtml);
                return;
            }

            $this->assertStringContainsString('bx-menu-object-bx_photos_view_actions', $sHtml);
            // The outgoing and incoming popups coexist during the closing animation.
            $this->assertStringContainsString('id="bx-photos-view-actions-' . $iPhoto . '"', $sHtml);
            $this->assertStringContainsString('id="bx-photos-view-actions-ma-popup-' . $iPhoto . '"', $sHtml);
            $this->assertStringContainsString('oMenuMoreAutoBxPhotosViewActions' . $iPhoto . '.more(', $sHtml);
            $this->assertSame($bOwner, str_contains($sHtml, 'bx-menu-item-edit-photo'));
            $this->assertSame($bOwner, str_contains($sHtml, 'bx-menu-item-delete-photo'));
            $sCard = $oModule->_oTemplate->unit($oDb->getContentInfoById($iPhoto), true, 'unit_gallery.html', ['context' => 'public']);
            $this->assertStringNotContainsString('__content_onclick__', $sCard);
            $this->assertSame(2, substr_count($sCard, 'if (window.oBxPhotosMain)'));
            $this->assertSame(2, substr_count($sCard, '.viewEntry(' . $iPhoto . ','));
        } finally {
            unset($_GET['id'], $_REQUEST['id']);
            if ($iPhoto)
                $oDb->query('DELETE FROM bx_photos_entries WHERE id=:id', ['id' => $iPhoto]);
            if ($iFile)
                $oStorage->deleteFile($iFile, $iAuthor);
            @unlink($sPath);
        }
    }
}
