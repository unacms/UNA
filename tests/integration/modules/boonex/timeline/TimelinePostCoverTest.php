<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class TimelinePostCoverTest extends BxDolIntegrationTestCase
{
    // The module singleton remembers the request mode. Start with a fresh site request.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostCoverNavigatesAndAttachmentKeepsThePhotoPreview(): void
    {
        foreach (['bx_timeline', 'bx_posts'] as $sModule)
            if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
                $this->markTestSkipped('Posts and Timeline must both be installed.');

        $this->bxBecomeGuest();
        $oPosts = BxDolModule::getInstance('bx_posts');
        $oTimeline = BxDolModule::getInstance('bx_timeline');
        $aFields = $oPosts->_oConfig->CNF;
        $oStorage = BxDolStorage::getObjectInstance($aFields['OBJECT_STORAGE']);
        $sPath = BX_DIRECTORY_PATH_TMP . 'timeline-cover-' . getmypid() . '.png';
        $iId = 0;
        $bApiV2 = bx_is_api_v2();
        try {
            imagepng(imagecreatetruecolor(360, 200), $sPath);
            $iId = (int)$oStorage->storeFileFromPath($sPath, false, 0);
            $this->assertGreaterThan(0, $iId);
            $sUrl = BX_DOL_URL_ROOT . 'view-post/article';
            $aEvent = ['id' => 123, 'content' => ['title' => 'Article']];
            $aImages = $this->bxCallProtected($oPosts, '_getImagesForTimelinePost', $aEvent,
                [$aFields['FIELD_THUMB'] => $iId], $sUrl);
            $this->assertNotEmpty($aImages[0]['src_orig']);

            $oTemplate = $oTimeline->_oTemplate;
            if ($oTemplate instanceof BxDolModuleProxy)
                $oTemplate = $this->bxGetProtected($oTemplate, '_oProxifiedObject', BxDolModuleProxy::class);
            $fImages = (new ReflectionMethod($oTemplate, '_getTmplVarsImages'))->getClosure($oTemplate);
            foreach ([BX_TIMELINE_VIEW_OUTLINE, BX_TIMELINE_VIEW_ITEM] as $sView) {
                $aParams = ['view' => $sView, 'dynamic_mode' => false];
                $sCover = $fImages($aImages, true, $aEvent, $aParams)['items'][0]['item'];
                $this->assertStringContainsString('href="' . $sUrl . '"', $sCover);
                $this->assertStringNotContainsString('.showItem(', $sCover);
                $this->assertStringContainsString('alt="Article"', $sCover);

                $aPhoto = ['src' => 'thumb.jpg', 'src_orig' => 'photo.jpg', 'url' => 'media/1'];
                $sPhoto = $fImages([$aPhoto], ['layout' => BX_TIMELINE_ML_GALLERY], $aEvent, $aParams)['items'][0]['item'];
                $this->assertStringContainsString('.showItem(', $sPhoto);
                $this->assertStringContainsString('href="media/1"', $sPhoto);
            }

            $fVideos = (new ReflectionMethod($oTemplate, '_getTmplVarsVideos'))->getClosure($oTemplate);
            $aVideo = ['id' => 1, 'src_poster' => 'poster.jpg', 'src_mp4' => 'clip.mp4', 'src_mp4_hd' => ''];
            $sPlayer = $fVideos([$aVideo], true, $aEvent, $aParams)['items'][0]['item'];
            $this->assertMatchesRegularExpression('/<(video|iframe)\b/i', $sPlayer);

            bx_is_api_v2(true);
            $aApi = $this->bxCallProtected($oPosts, '_getImagesForTimelinePost', $aEvent,
                [$aFields['FIELD_THUMB'] => $iId], $sUrl);
            $this->assertArrayNotHasKey('onclick', $aApi[0]);
            $this->assertNotEmpty($aApi[0]['src_orig']);

            bx_is_api_v2(false);
            $this->bxSetProtected($oPosts, '_bIsApi', true, BxBaseModGeneralModule::class);
            $aLegacy = $this->bxCallProtected($oPosts, '_getImagesForTimelinePost', $aEvent,
                [$aFields['FIELD_THUMB'] => $iId], $sUrl);
            $this->assertNotEmpty($aLegacy[0]['src']);
            $this->assertArrayNotHasKey('onclick', $aLegacy[0]);
        } finally {
            $this->bxSetProtected($oPosts, '_bIsApi', false, BxBaseModGeneralModule::class);
            bx_is_api_v2($bApiV2);
            @unlink($sPath);
            if ($iId)
                $oStorage->deleteFile($iId, 0);
        }
    }
}
