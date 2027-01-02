<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * image_transcoder.php serves only links which the site made (getFileUrlNotReady signs them),
 * so files of private storages can't be transcoded and published by trying file ids.
 */
#[Group('integration')]
class ImageTranscoderScriptTest extends BxDolIntegrationTestCase
{
    private const TRANSCODER = 'sys_cover';

    private $_oTranscoder;
    private $_oStorage;
    private $_iFileId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        if (!function_exists('imagecreatetruecolor'))
            $this->markTestSkipped('GD is not available.');

        $this->_oTranscoder = BxDolTranscoderImage::getObjectInstance(self::TRANSCODER);
        if (!$this->_oTranscoder)
            $this->markTestSkipped('Transcoder ' . self::TRANSCODER . ' is not installed.');

        $aTranscoder = BxDolTranscoderQuery::getTranscoderObject(self::TRANSCODER);
        $aSource = unserialize($aTranscoder['source_params']);
        $this->_oStorage = BxDolStorage::getObjectInstance($aSource['object']);

        $sFile = BX_DIRECTORY_PATH_TMP . 'transcoder_test_' . getmypid() . '.png';
        $r = imagecreatetruecolor(40, 30);
        imagepng($r, $sFile);
        $this->_iFileId = (int)$this->_oStorage->storeFileFromPath($sFile, true, 0);
        @unlink($sFile);

        $this->assertGreaterThan(0, $this->_iFileId, 'Storage error code ' . $this->_oStorage->getErrorCode());
        $this->_oStorage->afterUploadCleanup($this->_iFileId, 0);
        $this->assertTrue($this->_oStorage->isFilePrivate($this->_iFileId));
    }

    protected function tearDown(): void
    {
        if ($this->_iFileId) {
            // Delete transcoded copies and their traces directly: other tests swap the alerts cache,
            // so the file_deleted handlers may not run.
            foreach ([$this->_iFileId, $this->_iFileId . '@2x'] as $sHandler) {
                if (!($iTranscodedId = (int)$this->_oTranscoder->getDb()->getFileIdByHandler($sHandler)))
                    continue;

                $this->_oTranscoder->getStorage()->deleteFile($iTranscodedId);
                $this->_oTranscoder->onDeleteFileLocal($iTranscodedId);
            }

            $this->_oStorage->deleteFile($this->_iFileId);
        }

        parent::tearDown();
    }

    public function testForcedWebpMatchesTheStoredBytes(): void
    {
        $oImage = BxDolImageResize::getInstance();
        $bWebp = $oImage->isUsedGD() ? function_exists('imagewebp') : (bool)Imagick::queryFormats('WEBP');
        $this->assertResizeFormat('webp', $bWebp ? 'webp' : 'jpg', $bWebp ? 'image/webp' : 'image/jpeg');
    }

    public function testForcedJpegConvertsPngBytes(): void
    {
        $this->assertResizeFormat('jpg', 'jpg', 'image/jpeg');
    }

    public function testUnforcedResizeKeepsPng(): void
    {
        $this->assertResizeFormat('', 'png', 'image/png');
    }

    private function assertResizeFormat(string $sFormat, string $sExtension, string $sMime): void
    {
        $aOriginal = $this->bxGetProtected($this->_oTranscoder, '_aObject');
        $aSettings = $aOriginal;
        $aSettings['private'] = 'auto';
        $aParams = ['w' => 20, 'h' => 20, 'square_resize' => $sFormat !== 'jpg'];
        if ($sFormat !== '')
            $aParams['force_type'] = $sFormat;
        $aSettings['filters'] = [['filter' => 'Resize', 'filter_params' => $aParams]];

        try {
            $this->bxSetProtected($this->_oTranscoder, '_aObject', $aSettings);
            $this->assertTrue($this->_oTranscoder->transcode($this->_iFileId));
            $sFile = $this->_oTranscoder->getFileLocalPath($this->_iFileId);
            $this->assertNotEmpty($sFile);
            $aInfo = getimagesize($sFile);
            $this->assertSame($sMime, $aInfo['mime']);
            $iId = $this->_oTranscoder->getDb()->getFileIdByHandler($this->_iFileId);
            $aFile = $this->_oTranscoder->getStorage()->getFile($iId);
            $this->assertSame($sExtension, $aFile['ext']);
            $this->assertSame($sMime, $aFile['mime_type']);
            $this->assertTrue($this->_oTranscoder->getStorage()->isFilePrivate($iId));
            $this->assertSame($sFormat === 'jpg' ? [20, 15] : [20, 20], [$aInfo[0], $aInfo[1]]);
            $this->assertSame('image/png', getimagesize($this->_oStorage->getFileLocalPath($this->_iFileId))['mime']);
        } finally {
            $this->bxSetProtected($this->_oTranscoder, '_aObject', $aOriginal);
        }
    }

    public function testUnsignedLinkIsRefused(): void
    {
        $this->assertSame(404, $this->request(['o' => self::TRANSCODER, 'h' => $this->_iFileId, 'dpx' => 1]));
        $this->assertFalse($this->isTranscoded($this->_iFileId));
    }

    public function testWrongSignatureIsRefused(): void
    {
        $aGet = ['o' => self::TRANSCODER, 'h' => $this->_iFileId, 'dpx' => 1, 's' => $this->_oTranscoder->getHandlerSignature($this->_iFileId + 1)];

        $this->assertSame(404, $this->request($aGet));
        $this->assertFalse($this->isTranscoded($this->_iFileId));
    }

    public function testLinkOfNotReadyFileIsServed(): void
    {
        $aGet = $this->notReadyLinkParams();

        $this->assertSame(302, $this->request($aGet));
        $this->assertTrue($this->isTranscoded($this->_iFileId));
    }

    public function testRetinaLinkIsServed(): void
    {
        $aGet = $this->notReadyLinkParams();
        $aGet['dpx'] = 2;

        $this->assertSame(302, $this->request($aGet));
        $this->assertTrue($this->isTranscoded($this->_iFileId . '@2x'));
    }

    public function testFirstVisitGetsTheTranscoderLinkWithoutDensity(): void
    {
        $aServer = $_SERVER;
        $aCookie = $_COOKIE;
        try {
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
            unset($_COOKIE['devicePixelRatio']);
            $this->assertTrue($this->_oTranscoder->isDevicePixelRatioUnknown(), 'a browser that has not stored its density yet');

            $sUrl = $this->_oTranscoder->getFileUrl($this->_iFileId);
            $this->assertStringContainsString('image_transcoder.php?', $sUrl, 'the copy is picked when the image is requested');
            parse_str((string)parse_url($sUrl, PHP_URL_QUERY), $aGet);
            $this->assertArrayNotHasKey('dpx', $aGet);

            $_COOKIE['devicePixelRatio'] = '2';
            $this->assertFalse($this->_oTranscoder->isDevicePixelRatioUnknown(), 'the density is known');

            unset($_COOKIE['devicePixelRatio'], $_SERVER['HTTP_USER_AGENT']);
            $this->assertFalse($this->_oTranscoder->isDevicePixelRatioUnknown(), 'no browser: emails, cron');
        } finally {
            $_SERVER = $aServer;
            $_COOKIE = $aCookie;
        }
    }

    public function testFirstMobileVisitUsesTheReadyCoverWhenDensityCannotChangeIt(): void
    {
        $oTemplate = new class(self::TRANSCODER) extends BxBaseModProfileTemplate {
            public function __construct($sTranscoder)
            {
                $this->_oConfig = (object)['CNF' => ['FIELD_COVER' => 'cover', 'OBJECT_IMAGES_TRANSCODER_COVER' => $sTranscoder]];
            }
        };
        $oEntry = new class extends BxBaseModTextTemplate {
            public function __construct() {}
            public function headerUrl($mixedImage, $sCover)
            {
                return $this->_getHeaderImageUrl($mixedImage, $sCover);
            }
        };
        $aImage = ['id' => $this->_iFileId, 'transcoder' => self::TRANSCODER];
        $aData = ['cover' => $this->_iFileId];
        $aServer = $_SERVER;
        $aCookie = $_COOKIE;
        try {
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Linux; Android 13) Chrome/126.0 Mobile Safari/537.36';
            unset($_COOKIE['devicePixelRatio']);
            $this->assertSame('', $oEntry->headerUrl(false, self::TRANSCODER));
            $this->assertStringContainsString('image_transcoder.php?', $oTemplate->urlCover($aData));
            $sPending = $oEntry->headerUrl($aImage, self::TRANSCODER);
            $this->assertStringContainsString('image_transcoder.php?', $sPending);
            parse_str((string)parse_url($sPending, PHP_URL_QUERY), $aGet);
            $this->assertArrayHasKey('s', $aGet);
            $this->assertSame(302, $this->request($aGet, ['devicePixelRatio' => '2'], ['HTTP_USER_AGENT' => $_SERVER['HTTP_USER_AGENT']]));
            $this->assertTrue($this->isTranscoded($this->_iFileId));
            $this->assertFalse($this->isTranscoded($this->_iFileId . '@2x'));

            $sReady = $oTemplate->urlCover($aData);
            $this->assertSame(parse_url($sReady, PHP_URL_PATH), parse_url($oEntry->headerUrl($aImage, self::TRANSCODER), PHP_URL_PATH));
            $this->assertStringContainsString('image_transcoder.php?', $oEntry->headerUrl($aImage, 'another_cover'));
            $this->assertTrue($this->_oTranscoder->isDevicePixelRatioUnknown());
            $this->assertStringNotContainsString('image_transcoder.php?', $sReady);
            $_COOKIE['devicePixelRatio'] = '2';
            $this->assertSame(parse_url($this->_oTranscoder->getFileUrl($this->_iFileId), PHP_URL_PATH), parse_url($sReady, PHP_URL_PATH));

            unset($_COOKIE['devicePixelRatio']);
            $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
            $this->assertStringContainsString('image_transcoder.php?', $oEntry->headerUrl($aImage, self::TRANSCODER));
            $this->assertStringContainsString('image_transcoder.php?', $oTemplate->urlCover($aData));
        } finally {
            $_SERVER = $aServer;
            $_COOKIE = $aCookie;
        }
    }

    public function testLinkWithoutDensityFollowsTheCookie(): void
    {
        $aGet = $this->notReadyLinkParams();
        unset($aGet['dpx']);

        $this->assertSame(302, $this->request($aGet, ['devicePixelRatio' => '2']));
        $this->assertTrue($this->isTranscoded($this->_iFileId . '@2x'), 'the 2x copy for a 2x screen');
    }

    public function testLinkWithoutDensityOrCookieIsTheOneXCopy(): void
    {
        $aGet = $this->notReadyLinkParams();
        unset($aGet['dpx']);

        $this->assertSame(302, $this->request($aGet, [], ['HTTP_USER_AGENT' => 'Mozilla/5.0']));
        $this->assertTrue($this->isTranscoded($this->_iFileId));
        $this->assertFalse($this->isTranscoded($this->_iFileId . '@2x'));
    }

    private function notReadyLinkParams(): array
    {
        $this->_oTranscoder->forceDevicePixelRatio(1);
        $sUrl = $this->_oTranscoder->getFileUrlNotReady($this->_iFileId);
        $this->_oTranscoder->forceDevicePixelRatio(0);

        parse_str((string)parse_url($sUrl, PHP_URL_QUERY), $aGet);
        $this->assertSame(self::TRANSCODER, $aGet['o'] ?? null);
        $this->assertArrayHasKey('s', $aGet);

        return $aGet;
    }

    private function isTranscoded($sHandler): bool
    {
        return (bool)$this->_oTranscoder->getDb()->getFileIdByHandler($sHandler);
    }

    /**
     * Run image_transcoder.php in a separate process, since it exits, and return the response status.
     */
    private function request(array $aGet, array $aCookie = [], array $aServer = []): int
    {
        $sCode = implode("\n", [
            "define('BX_SKIP_INSTALL_CHECK', 1);",
            '$_GET = $_REQUEST = ' . var_export(array_map('strval', $aGet), true) . ';',
            '$_COOKIE = ' . var_export(array_map('strval', $aCookie), true) . ';',
            '$_SERVER = array_merge($_SERVER, ' . var_export(array_map('strval', $aServer), true) . ');',
            // Everything the script prints is held back: a notice from a module (display_errors is on in CI) would send
            // the headers first, and the status of the redirect or of the 404 would be lost.
            'ob_start();',
            'register_shutdown_function(function () { $i = http_response_code(); while (ob_get_level()) ob_end_clean(); echo "\n#status:" . (int)$i; });',
            'chdir(' . var_export(BX_DIRECTORY_PATH_ROOT, true) . ');',
            "require './image_transcoder.php';",
        ]);

        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($sCode) . ' 2>/dev/null', $aOutput);

        $this->assertMatchesRegularExpression('/^#status:\d+$/', (string)end($aOutput));

        return (int)substr(end($aOutput), strlen('#status:'));
    }
}
