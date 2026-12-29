<?php

class SnipcartProductImageTest extends BxDolIntegrationTestCase
{
    public function testOnlyPublicProductPreviewsAreSentToTheCart(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_snipcart'))
            $this->markTestSkipped('Snipcart is not installed.');

        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_snipcart');
        $CNF = $oModule->_oConfig->CNF;
        $oDb = BxDolDb::getInstance();
        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE']);
        $oPreview = BxDolTranscoderImage::getObjectInstance($CNF['OBJECT_IMAGES_TRANSCODER_PREVIEW']);
        $iSeller = BxDolProfile::getInstanceByContentAndType($this->bxAccount()->id(), 'system')->id();
        $sPath = BX_DIRECTORY_PATH_TMP . 'snipcart_' . getmypid() . '.png';
        $iSettings = $iProduct = $iFile = 0;
        try {
            if (!$oModule->getSettings($iSeller)) {
                $this->assertSame(1, $oDb->query("INSERT INTO `bx_snipcart_settings` SET `author` = ?, `currency` = 'USD'", [$iSeller]));
                $iSettings = (int)$oDb->lastId();
            }
            $sTitle = 'Tea & "coffee"';
            $this->assertSame(1, $oDb->query("INSERT INTO `bx_snipcart_entries` SET `author` = ?, `title` = ?, `added` = UNIX_TIMESTAMP(), `changed` = UNIX_TIMESTAMP(), `thumb` = 0, `cat` = 0, `text` = 'Sample', `price` = 3.5, `location` = ''", [$iSeller, $sTitle]));
            $iProduct = (int)$oDb->lastId();
            $aProduct = $oModule->_oDb->getContentInfoById($iProduct);
            $button = function ($aEntry) use ($oModule) {
                $oDocument = new DOMDocument();
                $sHtml = $oModule->_oTemplate->getSctButton($aEntry);
                $this->assertStringNotContainsString('"data-item-', $sHtml);
                $this->assertTrue($oDocument->loadHTML($sHtml));
                return $oDocument->getElementsByTagName('button')->item(0);
            };
            $this->assertFalse($button($aProduct)->hasAttribute('data-item-image'));
            imagepng(imagecreatetruecolor(640, 480), $sPath);
            $iFile = (int)$oStorage->storeFileFromPath($sPath, false, $iSeller, $iProduct);
            $this->assertGreaterThan(0, $iFile);
            $oDb->query("UPDATE `bx_snipcart_entries` SET `thumb` = ? WHERE `id` = ?", [$iFile, $iProduct]);
            $aProduct = $oModule->_oDb->getContentInfoById($iProduct, true);
            $this->assertFalse($button(['status' => 'hidden'] + $aProduct)->hasAttribute('data-item-image'));
            $this->assertFalse((bool)$oPreview->isFileReady($iFile));
            $oButton = $button($aProduct);
            $this->assertSame($sTitle, $oButton->getAttribute('data-item-name'));
            $this->assertSame('3.50', $oButton->getAttribute('data-item-price'));
            $sUrl = $oButton->getAttribute('data-item-image');
            $this->assertMatchesRegularExpression('~^https?://~', $sUrl);
            $this->assertSame($oPreview->getFileMetaImage($iFile)['url'], $sUrl);
            $this->assertNotSame($oStorage->getFileUrlById($iFile), $sUrl);
            $this->assertSame($sUrl, $button($aProduct)->getAttribute('data-item-image'));

            foreach (['status_admin' => 'pending', 'allow_view_to' => BX_DOL_PG_MEMBERS] as $sField => $mixedValue) {
                $oButton = $button([$sField => $mixedValue] + $aProduct);
                $this->assertFalse($oButton->hasAttribute('data-item-image'), $sField);
                $this->assertSame('3.50', $oButton->getAttribute('data-item-price'));
            }
            $oStorage->updateGhostsContentId([$iFile], $iSeller, 0, true);
            $this->assertFalse($button($aProduct)->hasAttribute('data-item-image'));
            $oStorage->updateGhostsContentId([$iFile], $iSeller, $iProduct, true);
            $this->assertSame($sUrl, $button($aProduct)->getAttribute('data-item-image'));
            $this->assertTrue($oStorage->setFilePrivate($iFile, true));
            $this->assertFalse($button($aProduct)->hasAttribute('data-item-image'));
        } finally {
            @unlink($sPath);
            if ($iFile) {
                $oStorage->setFilePrivate($iFile, false);
                $oPreview->onDeleteFileOrig($iFile);
                $oStorage->deleteFile($iFile, $iSeller);
            }
            if ($iProduct) {
                $oDb->query("DELETE FROM `sys_seo_links` WHERE `module` = ? AND `page_uri` = ? AND `param_name` = 'id' AND `param_value` = ?", [$oModule->getName(), $CNF['URI_VIEW_ENTRY'], (string)$iProduct]);
                $oDb->query("DELETE FROM `bx_snipcart_entries` WHERE `id` = ?", [$iProduct]);
            }
            if ($iSettings)
                $oDb->query("DELETE FROM `bx_snipcart_settings` WHERE `id` = ?", [$iSettings]);
        }
    }
}
