<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class UploaderImageUrlTest extends BxDolIntegrationTestCase
{
    public function testStandardAndStudioImagePickersKeepLinksOutOfFormData(): void
    {
        $this->bxLoginAsAdmin();
        $aIds = [];
        foreach (['sys_html5', 'sys_settings_html5', 'sys_builder_page_html5'] as $sUploader) {
            $oUploader = BxDolUploader::getObjectInstance($sUploader, BX_DOL_STORAGE_OBJ_IMAGES, 'phpunit' . genRndPwd(6, false));
            $this->assertInstanceOf(BxDolUploader::class, $oUploader);
            $sHtml = $oUploader->getUploaderButton(['content_id' => 0, 'storage_private' => '0']);
            $oDocument = new DOMDocument();
            $oDocument->loadHTML($sHtml, LIBXML_NOERROR | LIBXML_NOWARNING);
            $oXpath = new DOMXPath($oDocument);
            $oPanel = $oXpath->query('//details[contains(@class, "bx-uploader-image-url")]')->item(0);
            $this->assertInstanceOf(DOMElement::class, $oPanel);
            $this->assertSame(1, $oXpath->query('.//input[@inputmode="url" and @aria-label and not(@name)]', $oPanel)->length);
            $this->assertSame(1, $oXpath->query('.//button[@type="button"]', $oPanel)->length);
            $this->assertSame(1, $oXpath->query('.//*[@role="status"]', $oPanel)->length);
            $sId = $oXpath->query('//div[contains(@class, "bx-uploader-html5-drop-area")]')->item(0)->getAttribute('id');
            $this->assertSame($sId . '-url', $oPanel->getAttribute('id'));
            $aIds[] = $sId;
        }
        $this->assertCount(3, array_unique($aIds));
    }
}
