<?php

/**
 * In an API v2 request image sizes are the size the image is shown at: EXIF Orientation is
 * applied, as it is when the resized copies are made. Everywhere else (the site, API v1) the size
 * is the file's own, as it always was.
 */
class BxDolImageResizeTest extends BxDolTestCase
{
    private $_aFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->_aFiles as $sFile)
            @unlink($sFile);
        $this->_aFiles = [];
        bx_is_api_v2(false);
        parent::tearDown();
    }

    public function testQuarterTurns()
    {
        foreach ([0, 1, 2, 3, 4] as $i)
            $this->assertFalse(BxDolImageResize::isQuarterTurn($i), "orientation $i");
        foreach ([5, 6, 7, 8] as $i)
            $this->assertTrue(BxDolImageResize::isQuarterTurn($i), "orientation $i");
    }

    public function testSizeWithoutOrientation()
    {
        $sFile = $this->_jpeg(40, 20, 0);
        $this->assertSame(['w' => 40, 'h' => 20], BxDolImageResize::getImageSize($sFile));
    }

    public function testSizeOfARotatedPhotoIsTheFilesOwnOutsideApiV2()
    {
        if (!function_exists('exif_read_data'))
            $this->markTestSkipped('The exif extension is not installed.');

        $this->assertFalse(bx_is_api_v2());
        foreach ([3, 6, 8] as $iOrientation)
            $this->assertSame(['w' => 40, 'h' => 20], BxDolImageResize::getImageSize($this->_jpeg(40, 20, $iOrientation)), "orientation $iOrientation");
    }

    public function testSizeOfARotatedPhotoIsTheShownSizeInApiV2()
    {
        if (!function_exists('exif_read_data'))
            $this->markTestSkipped('The exif extension is not installed.');

        bx_is_api_v2(true);
        $this->assertSame(['w' => 20, 'h' => 40], BxDolImageResize::getImageSize($this->_jpeg(40, 20, 6)));
        $this->assertSame(['w' => 20, 'h' => 40], BxDolImageResize::getImageSize($this->_jpeg(40, 20, 8)));
        $this->assertSame(['w' => 40, 'h' => 20], BxDolImageResize::getImageSize($this->_jpeg(40, 20, 3)));
    }

    private function _resizer(): BxDolImageResize
    {
        // Keep the site's shared transcoder settings unchanged.
        $oOriginal = BxDolImageResize::getInstance();
        unset($GLOBALS['bxDolClasses'][BxDolImageResize::class]);
        try {
            return BxDolImageResize::getInstance();
        } finally {
            $GLOBALS['bxDolClasses'][BxDolImageResize::class] = $oOriginal;
        }
    }

    public function testOrientationAndExifSurviveTheManagerUpgrade(): void
    {
        $o = $this->_resizer();
        $sFile = $this->_jpeg(40, 20, 6);
        $aExif = $o->getExifInfo($sFile);
        $this->assertSame(6, $aExif['Orientation']);
        $this->assertSame(40, $aExif['COMPUTED']['Width']);
        $o->setSize(null, 20);
        $this->assertSame(IMAGE_ERROR_SUCCESS, $o->resize($sFile), $o->getError());
        $this->assertSame(['w' => 10, 'h' => 20], $o->_getImageSize($sFile));
        bx_is_api_v2(true);
        $this->assertSame(['w' => 10, 'h' => 20], $o->_getImageSize($sFile));
    }

    public function testResizeModesWithExtensionlessUploads(): void
    {
        $o = $this->_resizer();
        $sFile = $this->_jpeg(40, 20, 0);
        $sTemp = $this->_aFiles[] = tempnam(sys_get_temp_dir(), 'bxir');
        $this->assertTrue($o->isAllowedImage($sFile));
        $this->assertFalse($o->isAllowedImage($sTemp));
        $this->assertSame(IMAGE_ERROR_WRONG_TYPE, $o->resize($sTemp));
        foreach ([
            [80, 60, false, false, 40, 20],
            [20, null, false, false, 20, 10],
            [16, 8, false, true, 16, 16],
            [14, 12, true, false, 14, 12],
            [48, 32, true, false, 48, 32],
        ] as [$w, $h, $bCrop, $bSquare, $iWidth, $iHeight]) {
            $o->setSize($w, $h);
            $o->setAutoCrop($bCrop);
            $o->setSquareResize($bSquare);
            $this->assertSame(IMAGE_ERROR_SUCCESS, $o->resize($sFile, $sTemp), $o->getError());
            $this->assertSame('', $o->getError());
            $this->assertSame(['w' => $iWidth, 'h' => $iHeight], $o->_getImageSize($sTemp));
            $this->assertSame('image/jpeg', getimagesize($sTemp)['mime']);
        }
    }

    public function testColorGrayscaleAndWatermarkPixels(): void
    {
        $o = $this->_resizer();
        $sBase = $this->_png(40, 20, 255, 0, 0);
        $sLogo = $this->_png(12, 12, 0, 0, 255);
        $this->assertSame(['r' => 255, 'g' => 0, 'b' => 0], $o->getAverageColor($sBase));
        $this->assertSame(IMAGE_ERROR_SUCCESS, $o->applyWatermark($sBase, '', $sLogo, 100, 'top-left', 2, 3), $o->getError());
        $oResult = imagecreatefrompng($sBase);
        $this->assertSame(0x0000ff, imagecolorat($oResult, 3, 4));
        $this->assertSame(0xff0000, imagecolorat($oResult, 1, 2));
        $this->assertSame(0xff0000, imagecolorat($oResult, 6, 7));
        $this->assertSame(IMAGE_ERROR_SUCCESS, $o->grayscale($sBase), $o->getError());
        $a = $o->getAverageColor($sBase);
        $this->assertSame($a['r'], $a['g']);
        $this->assertSame($a['g'], $a['b']);
    }

    public function testTransparentPngAndConfiguredBackground(): void
    {
        $o = $this->_resizer();
        $sBase = $this->_png(20, 20, 0, 0, 0, 127);
        $o->setSize(10, 10);
        $this->assertSame(IMAGE_ERROR_SUCCESS, $o->resize($sBase));
        $this->assertSame(127, imagecolorat(imagecreatefrompng($sBase), 0, 0) >> 24);
        $this->bxSetProtected($o, '_bRemoveTransparency', true);
        $this->bxSetProtected($o, '_sRemoveTransparencyFillColor', '#11cc33');
        $this->assertSame(IMAGE_ERROR_SUCCESS, $o->resize($sBase));
        $this->assertSame(0x11cc33, imagecolorat(imagecreatefrompng($sBase), 0, 0));
    }

    private function _png($w, $h, $r, $g, $b, $a = 0): string
    {
        $oImage = imagecreatetruecolor($w, $h);
        imagealphablending($oImage, false);
        imagesavealpha($oImage, true);
        imagefill($oImage, 0, 0, imagecolorallocatealpha($oImage, $r, $g, $b, $a));
        $sFile = $this->_aFiles[] = tempnam(sys_get_temp_dir(), 'bxir');
        imagepng($oImage, $sFile);
        return $sFile;
    }


    /**
     * A JPEG of the given size, with an EXIF Orientation when $iOrientation is not 0.
     */
    private function _jpeg($iWidth, $iHeight, $iOrientation)
    {
        if (!function_exists('imagecreatetruecolor'))
            $this->markTestSkipped('GD is not installed.');

        $oImage = imagecreatetruecolor($iWidth, $iHeight);
        ob_start();
        imagejpeg($oImage);
        $sJpeg = ob_get_clean();

        if ($iOrientation) {
            // TIFF header (little endian), one IFD entry: Orientation (0x0112), SHORT, 1 value
            $sTiff = 'II' . pack('v', 0x2A) . pack('V', 8)
                . pack('v', 1)
                . pack('v', 0x0112) . pack('v', 3) . pack('V', 1) . pack('v', $iOrientation) . pack('v', 0)
                . pack('V', 0);
            $sApp1 = "Exif\0\0" . $sTiff;
            $sJpeg = substr($sJpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($sApp1) + 2) . $sApp1 . substr($sJpeg, 2);
        }

        $sFile = tempnam(sys_get_temp_dir(), 'bxir');
        file_put_contents($sFile, $sJpeg);
        $this->_aFiles[] = $sFile;
        return $sFile;
    }
}
