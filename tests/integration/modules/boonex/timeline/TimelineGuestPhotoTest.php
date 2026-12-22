<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TimelineGuestPhotoTest extends BxDolIntegrationTestCase
{
    public function testOpeningSlideMeasuresOnlyReadyPublicMobileCopies(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_timeline');
        $oStorage = BxDolStorage::getObjectInstance($oModule->_oConfig->getObject('storage_photos'));
        $oBig = BxDolTranscoderImage::getObjectInstance($oModule->_oConfig->getObject('transcoder_photos_big'));
        $oMedium = BxDolTranscoderImage::getObjectInstance($oModule->_oConfig->getObject('transcoder_photos_medium'));
        $sFile = BX_DIRECTORY_PATH_TMP . 'timeline_gallery_' . getmypid() . '.png';
        $sAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $aCookies = $_COOKIE;
        $iFile = 0;
        try {
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Android 14) Mobile';
            unset($_COOKIE['devicePixelRatio']);
            imagepng(imagecreatetruecolor(1200, 1500), $sFile);
            $iFile = (int)$oStorage->storeFileFromPath($sFile, false, 0);
            $this->assertGreaterThan(0, $iFile);
            $sDeferred = $oMedium->getFileUrlNotReady($iFile);
            $this->assertFalse($oMedium->getReadyMobileImage($iFile, $sDeferred));
            $this->assertFalse((bool)$oMedium->isFileReady($iFile));
            $this->assertTrue((bool)$oMedium->transcode($iFile));
            $this->assertTrue((bool)$oBig->transcode($iFile));

            $aMedium = $oMedium->getReadyMobileImage($iFile, $sDeferred);
            $this->assertSame($oMedium->getFileMetaImage($iFile), $aMedium);
            $this->assertSame($aMedium['url'], $oMedium->getReadyMobileImageUrl($iFile, $sDeferred));
            $this->assertGreaterThan(0, $aMedium['width']);
            $sBig = $oBig->getFileUrlNotReady($iFile);
            $aBig = $oBig->getReadyMobileImage($iFile, $sBig);
            $this->assertSame($oBig->getFileMetaImage($iFile), $aBig);
            $this->assertLessThan($aBig['height'], $aBig['width']);
            $this->assertFalse($oMedium->getReadyMobileImage($iFile, $sBig));
            $this->assertFalse($oMedium->getReadyMobileImage($iFile, $oMedium->getFileUrlNotReady($iFile . '0')));
            $this->assertTrue($oMedium->isDevicePixelRatioUnknown());
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
            $this->assertFalse($oMedium->getReadyMobileImage($iFile, $sDeferred));
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Android 14) Mobile';
            $_COOKIE['devicePixelRatio'] = '2';
            $this->assertFalse($oMedium->getReadyMobileImage($iFile, $sDeferred));
        } finally {
            $_COOKIE = $aCookies;
            if ($sAgent === null)
                unset($_SERVER['HTTP_USER_AGENT']);
            else
                $_SERVER['HTTP_USER_AGENT'] = $sAgent;
            @unlink($sFile);
            if ($iFile > 0) {
                $oMedium->onDeleteFileOrig($iFile);
                $oBig->onDeleteFileOrig($iFile);
                $oStorage->deleteFile($iFile, 0);
            }
        }
    }
}
