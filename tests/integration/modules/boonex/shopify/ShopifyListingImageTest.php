<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ShopifyListingImageTest extends BxDolIntegrationTestCase
{
    private $oShop;
    private $oImage;
    private int $iId = 0;
    private int $iAuthor = 0;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_shopify'))
            $this->markTestSkipped('Shopify is not installed.');

        $this->oShop = BxDolModule::getInstance('bx_shopify');
        bx_import('ListingImage', $this->oShop->_aModule);
        $this->oImage = new class($this->oShop) extends BxShopifyListingImage {
            public array $aRequests = [];
            public string $sUrl = 'https://cdn.shopify.com/s/files/example.jpg';
            public string $sData = '';
            public $onDownload;

            protected function request(string $sUrl, array $aPayload = [], array $aHeaders = []): string
            {
                $this->aRequests[] = [$sUrl, $aPayload, $aHeaders];
                if ($aPayload)
                    return json_encode(['data' => [
                        'byId' => null,
                        'byHandle' => ['images' => ['nodes' => [['url' => $this->sUrl]]]],
                    ]]);

                if ($this->onDownload)
                    ($this->onDownload)();
                return $this->sData;
            }
        };
        $this->oImage->sData = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'template/images/acl-standard.png');
        $oDb = $this->oShop->_oDb;
        $iAuthor = random_int(1500000000, 2000000000);
        $this->assertSame(1, $oDb->query("INSERT INTO bx_shopify_settings (author, domain, access_token)
            VALUES (:author, 'test-shop.myshopify.com', 'fixture')", ['author' => $iAuthor]));
        $this->iAuthor = $iAuthor;
        $this->assertSame(1, $oDb->query("INSERT INTO bx_shopify_entries (author, added, changed, title, code, cat, location)
            VALUES (:author, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'Fixture product', '123', 1, '')", ['author' => $iAuthor]));
        $this->iId = (int)$oDb->getOne('SELECT LAST_INSERT_ID()');
        $this->assertGreaterThan(0, $this->iId);
    }

    protected function tearDown(): void
    {
        if ($this->iId) {
            $this->oImage->remove($this->iId);
            $this->oShop->_oDb->query('DELETE FROM bx_shopify_entries WHERE id=:id AND author=:author',
                ['id' => $this->iId, 'author' => $this->iAuthor]);
        }
        if ($this->iAuthor)
            $this->oShop->_oDb->query('DELETE FROM bx_shopify_settings WHERE author=:author', ['author' => $this->iAuthor]);
        parent::tearDown();
    }

    private function entry(): array
    {
        return $this->oShop->_oDb->getContentInfoById($this->iId, true);
    }

    private function url(): string
    {
        return $this->oImage->url($this->entry(), $this->oShop->getSettings($this->iAuthor));
    }

    public function testDetailQueuesOnceAndAllListingsReuseTheFirstImage(): void
    {
        $sJob = 'bx_shopify_listing_' . $this->iId;
        $oJobs = BxDolBackgroundJobs::getInstance();
        $this->assertSame('', $this->url());
        $this->assertFalse($oJobs->exists($sJob));
        $this->oShop->_oTemplate->entryText($this->entry());
        $this->oShop->_oTemplate->entryText($this->entry());
        $this->assertTrue($oJobs->exists($sJob));
        $this->assertCount(0, $this->oImage->aRequests);

        $this->oImage->refresh($this->iId);
        // Process the queued call with the warmed cache. The service must not contact a real shop.
        $this->assertNotEmpty($this->url());
        $this->assertTrue($oJobs->process($sJob));
        $this->oImage->schedule($this->entry());
        $this->assertFalse($oJobs->exists($sJob));
        $this->oImage->refresh($this->iId);
        $this->assertCount(2, $this->oImage->aRequests);
        [$aApi, $aCdn] = $this->oImage->aRequests;
        $this->assertSame('gid://shopify/Product/123', $aApi[1]['variables']['id']);
        $this->assertSame('123', $aApi[1]['variables']['handle']);
        $this->assertSame(['X-Shopify-Storefront-Access-Token: fixture'], $aApi[2]);
        $this->assertSame([$this->oImage->sUrl, [], []], $aCdn);

        $sUrl = $this->url();
        $sVersion = basename($sUrl);
        $sData = $this->oImage->read($this->iId, $sVersion);
        $this->assertNotEmpty($sData);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($sData)[2]);
        $this->assertSame('', $this->oImage->read($this->iId, 'old'));
        foreach (['unit.html', 'unit_full.html', 'unit_gallery.html'] as $sTemplate) {
            $sHtml = $this->oShop->_oTemplate->unit($this->entry(), false, $sTemplate);
            $this->assertStringContainsString('src="' . bx_html_attribute($sUrl) . '"', $sHtml);
            $this->assertStringContainsString('getUnit(', $sHtml);
        }
        $this->oImage->remove($this->iId);
        $this->assertSame('', $this->oImage->read($this->iId, $sVersion));
    }

    public function testTransparentThumbnailIsFlattenedAndStoredOutsideOpcache(): void
    {
        $oPng = imagecreatetruecolor(8, 8);
        imagealphablending($oPng, false);
        imagesavealpha($oPng, true);
        imagefill($oPng, 0, 0, imagecolorallocatealpha($oPng, 0, 0, 0, 127));
        ob_start();
        imagepng($oPng);
        $this->oImage->sData = ob_get_clean();
        $this->oImage->refresh($this->iId);
        $sVersion = basename($this->url());
        $sData = $this->oImage->read($this->iId, $sVersion);
        $this->assertNotEmpty($sData);
        $this->assertSame(0xffffff, imagecolorat(imagecreatefromstring($sData), 0, 0));

        $oDb = $this->oShop->_oDb;
        $sKey = $oDb->genDbCacheKey('bx_shopify_listing_' . $this->iId . '_image');
        $oCache = $oDb->getDbCacheObject();
        if ($oCache instanceof BxDolCacheFile) {
            $oCache = bx_instance('BxDolCacheFileHtml');
            $this->assertSame("<?php exit; ?>\n" . base64_encode($sData), $oCache->getData($sKey));
        } else
            $this->assertSame(base64_encode($sData), $oCache->getData($sKey));

        $this->oImage->remove($this->iId);
        $this->assertEmpty($oCache->getData($sKey));
    }

    public function testVisibilityEditsAndStoreChangesInvalidateExistingUrls(): void
    {
        $this->oImage->refresh($this->iId);
        $sVersion = basename($this->url());
        $this->assertNotEmpty($sVersion);
        foreach (["status='hidden'", "status='active', status_admin='pending'", "status_admin='active', code='different'"] as $sUpdate) {
            $this->oShop->_oDb->query("UPDATE bx_shopify_entries SET $sUpdate WHERE id=:id", ['id' => $this->iId]);
            $this->assertSame('', $this->oImage->read($this->iId, $sVersion));
            $this->assertSame('', $this->url());
        }
        $this->oShop->_oDb->query("UPDATE bx_shopify_entries SET code='123' WHERE id=:id", ['id' => $this->iId]);
        $this->oShop->_oDb->query("UPDATE bx_shopify_settings SET domain='changed.myshopify.com' WHERE author=:author", ['author' => $this->iAuthor]);
        $this->assertSame('', $this->oImage->read($this->iId, $sVersion));
    }

    public function testInvalidRemoteResponsesDoNotProduceFileOrImmediateRetries(): void
    {
        $this->oImage->sUrl = 'https://not-shopify.example/image.png';
        $this->oImage->refresh($this->iId);
        $this->oImage->refresh($this->iId);
        $this->assertCount(1, $this->oImage->aRequests);
        $this->assertSame('', $this->url());
        $this->oImage->remove($this->iId);
        $this->oImage->sUrl = 'https://cdn.shopify.com/s/files/test.jpg';
        $this->oImage->sData = 'invalid image';
        $this->oImage->refresh($this->iId);
        $this->assertCount(3, $this->oImage->aRequests);
        $this->assertSame('', $this->url());
    }

    public function testExpiredMetadataAllowsRefreshAndEmptyProductImagesAreNotServed(): void
    {
        $this->oImage->refresh($this->iId);
        $sVersion = basename($this->url());
        $this->assertNotEmpty($sVersion);
        $oDb = $this->oShop->_oDb;
        $sKey = $oDb->genDbCacheKey('bx_shopify_listing_' . $this->iId . '_info');
        $oCache = $oDb->getDbCacheObject();
        $aInfo = $oCache->getData($sKey);
        $aInfo['until'] = time() - 1;
        $oCache->setData($sKey, $aInfo);
        $this->assertSame('', $this->oImage->read($this->iId, $sVersion));
        $this->oImage->sUrl = '';
        $this->oImage->refresh($this->iId);
        $this->assertCount(3, $this->oImage->aRequests);
        $this->assertSame('', $this->url());
        $this->assertSame('', $this->oImage->read($this->iId, $sVersion));
    }

    public function testEditDuringDownloadDiscardsTheOldImage(): void
    {
        $this->oImage->onDownload = function () {
            $this->oShop->_oDb->query("UPDATE bx_shopify_entries SET code='new-product' WHERE id=:id", ['id' => $this->iId]);
        };
        $this->oImage->refresh($this->iId);
        $this->assertSame('', $this->url());
        $this->oImage->onDownload = null;
        $this->oImage->refresh($this->iId);
        $this->assertSame(['handle' => 'new-product'], $this->oImage->aRequests[2][1]['variables']);
        $this->assertNotEmpty($this->url());
    }
}
