<?php

/** Offline SDK signing with synthetic credentials. No bucket or network access. */
class BxDolStorageS3v4Test extends \PHPUnit\Framework\TestCase
{
    private $aParams;

    protected function setUp(): void
    {
        $oParams = new ReflectionProperty(BxDolDb::class, '_aParams');
        $this->aParams = $oParams->getValue();
        $oParams->setValue(null, [
            'sys_storage_s3_access_key' => 'fixture',
            'sys_storage_s3_secret_key' => 'fixture',
            'sys_storage_s3_force_auth_urls' => '',
        ] + $this->aParams);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(BxDolDb::class, '_aParams'))->setValue(null, $this->aParams);
    }

    private function storage($sEndpoint = '', $sDomain = '', $iLifetime = 360)
    {
        return new class($sEndpoint, $sDomain, $iLifetime) extends BxDolStorageS3v4 {
            public function __construct($sEndpoint, $sDomain, $iLifetime)
            {
                $this->_aObject = ['object' => 'photos', 'token_life' => $iLifetime];
                $this->_sBucket = 'example-images';
                $this->_sEndpoint = $sEndpoint;
                $this->_sDomain = $sDomain;
                $this->_bSSL = true;
                $this->_s3 = new class {
                    public function getRegion() { return 'ap-south-1'; }
                    public function getAuthenticatedURL() { return 'legacy'; }
                };
                $this->_oDb = new class {
                    public function getFileById($iId)
                    {
                        return $iId ? ['private' => $iId === 1, 'path' => 'a/photo + été.jpg'] : false;
                    }
                };
            }
        };
    }

    public function testRegionalPrivateDownload(): void
    {
        $oStorage = $this->storage();
        $sUrl = $oStorage->getFileUrlById(1);
        $this->assertSame('https', parse_url($sUrl, PHP_URL_SCHEME));
        $this->assertSame('example-images.s3.ap-south-1.amazonaws.com', parse_url($sUrl, PHP_URL_HOST));
        $this->assertSame('/photos/a/photo%20%2B%20%C3%A9t%C3%A9.jpg', parse_url($sUrl, PHP_URL_PATH));
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aQuery);
        $this->assertSame('AWS4-HMAC-SHA256', $aQuery['X-Amz-Algorithm']);
        $this->assertStringContainsString('/ap-south-1/s3/aws4_request', $aQuery['X-Amz-Credential']);
        $this->assertSame('360', $aQuery['X-Amz-Expires']);
        $this->assertNotEmpty($aQuery['X-Amz-Signature']);
        $this->assertArrayNotHasKey('AWSAccessKeyId', $aQuery);
        $this->assertSame('https://example-images.s3.amazonaws.com/photos/a/photo + été.jpg', $oStorage->getFileUrlById(2));
        $this->assertFalse($oStorage->getFileUrlById(0));
    }

    public function testCustomEndpointAndBucketDomain(): void
    {
        $sUrl = $this->storage('s3.example.test')->getFileUrlById(1);
        $this->assertStringStartsWith('https://example-images.s3.example.test/photos/', $sUrl);
        $sUrl = $this->storage('s3.example.test', 'images.example.test')->getFileUrlById(1);
        $this->assertStringStartsWith('https://images.example.test/photos/', $sUrl);
        $this->assertStringContainsString('X-Amz-Signature=', $sUrl);
    }

    public function testStorageThatForcesSignedUrls(): void
    {
        $oParams = new ReflectionProperty(BxDolDb::class, '_aParams');
        $oParams->setValue(null, ['sys_storage_s3_force_auth_urls' => 'photos'] + $oParams->getValue());
        $oStorage = $this->storage();
        $this->assertStringContainsString('X-Amz-Signature=', $oStorage->getFileUrlById(2));
        $this->assertStringContainsString('X-Amz-Signature=', $oStorage->getFileUrlById(1));
    }

    public function testInvalidLifetimeDoesNotReturnAPublicLink(): void
    {
        foreach ([0, 8 * 86400] as $iLifetime) {
            $oStorage = $this->storage('', '', $iLifetime);
            $this->assertFalse($oStorage->getFileUrlById(1));
            $this->assertSame(BX_DOL_STORAGE_ERR_ENGINE_GET, $oStorage->getErrorCode());
        }
    }
}
