<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GuestMediaAssetsTest extends BxDolIntegrationTestCase
{
    public function testGuestPagesLoadEditorAssetsOnlyForAnUploader(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_media'))
            $this->markTestSkipped('Media Manager is not installed.');

        $this->bxBecomeGuest();
        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->collectingStart();
        BxDolModule::getInstance('bx_media')->serviceIncludeJs();
        $this->assertSame('', $oTemplate->collectingEndGetCode());

        // A form opened later must work without any script from the head injection.
        $oUploader = BxDolUploader::getObjectInstance('bx_media_uploader', 'sys_images', 'guestmedia');
        $sCode = $oUploader->getUploaderJs('', true, ['content_id' => 0], true);
        $this->assertStringContainsString('filepond.min.css', $sCode);
        $this->assertMatchesRegularExpression('~filepond\.min\.js.*filepond-plugin-image-preview\.min\.js.*BxMediaEditor\.js.*BxMediaUploader\.js.*new BxMediaUploader~s', $sCode);

        $oTemplate->collectingStart();
        $oUploader->getUploaderJs('', true, ['content_id' => 0]);
        $aAssets = $oTemplate->collectingEndGetCode([], [], 'array');
        $this->assertStringContainsString('BxMediaUploader.js', json_encode($aAssets));
        $this->assertStringContainsString('filepond.min.css', json_encode($aAssets));
    }
}
