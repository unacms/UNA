<?php

class BxDolUploadImageTest extends BxDolTestCase
{
    private string $sPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sPath = tempnam(BX_DIRECTORY_PATH_TMP, 'test-upload-');
    }

    protected function tearDown(): void
    {
        if (is_file($this->sPath))
            unlink($this->sPath);
        parent::tearDown();
    }

    public function testStorageOptInAndBounds(): void
    {
        $this->image();
        $sHash = hash_file('sha256', $this->sPath);
        foreach ([[], ['max_side' => 0], ['max_side' => 600], ['webp' => true]] as $aPolicy) {
            $this->assertNull(BxDolUploadImage::optimize($this->sPath, 'png', $aPolicy, false));
            $this->assertSame($sHash, hash_file('sha256', $this->sPath));
        }
    }

    public function testStaticImageKeepsTransparencyAndAspectRatio(): void
    {
        $this->image();
        $iOriginal = filesize($this->sPath);
        $aPolicy = ['max_side' => 120, 'preserve_metadata' => false];
        $this->assertSame('png', BxDolUploadImage::optimize($this->sPath, 'png', $aPolicy, false));
        $this->assertLessThan($iOriginal, filesize($this->sPath));
        $oImage = imagecreatefrompng($this->sPath);
        $this->assertSame(120, imagesx($oImage));
        $this->assertSame(60, imagesy($oImage));
        $this->assertSame(127, imagecolorsforindex($oImage, imagecolorat($oImage, 0, 0))['alpha']);
    }

    public function testPortraitPhotoAndDisallowedWebp(): void
    {
        imagejpeg(imagecreatetruecolor(300, 600), $this->sPath);
        $aPolicy = ['webp' => true, 'max_side' => 120, 'preserve_metadata' => false];
        $this->assertSame('jpeg', BxDolUploadImage::optimize($this->sPath, 'jpeg', $aPolicy, false));
        $this->assertSame([60, 120, IMAGETYPE_JPEG], array_slice(getimagesize($this->sPath), 0, 3));
    }

    public function testRetainsOrientationOrKeepsOriginal(): void
    {
        imagejpeg(imagecreatetruecolor(900, 600), $this->sPath);
        $sExif = "Exif\0\0II" . pack('vVvvvVvV', 42, 8, 1, 0x112, 3, 1, 6, 0) . "\0\0";
        file_put_contents($this->sPath, "\xFF\xD8\xFF\xE1" . pack('n', 34) . $sExif . file_get_contents($this->sPath, false, null, 2));
        $this->assertSame(6, exif_read_data($this->sPath)['Orientation']);
        $sHash = hash_file('sha256', $this->sPath);
        $this->assertNull(BxDolUploadImage::optimize($this->sPath, 'jpg', ['max_side' => 180, 'preserve_metadata' => false], false));
        $this->assertSame($sHash, hash_file('sha256', $this->sPath));
        $sExt = BxDolUploadImage::optimize($this->sPath, 'jpg', ['max_side' => 180], false);
        if (extension_loaded('imagick')) {
            $this->assertSame('jpg', $sExt);
            $this->assertSame([180, 120], array_slice(getimagesize($this->sPath), 0, 2));
            $this->assertSame(6, exif_read_data($this->sPath)['Orientation']);
        } else {
            $this->assertNull($sExt);
            $this->assertSame($sHash, hash_file('sha256', $this->sPath));
        }
    }

    public function testUnsupportedOrMismatchedImagesRemainByteIdentical(): void
    {
        $this->image();
        $aPolicy = ['max_side' => 50, 'preserve_metadata' => false];
        $sHash = hash_file('sha256', $this->sPath);
        foreach (['jpg', 'gif', 'svg', 'webp', 'pdf'] as $sExt) {
            $this->assertNull(BxDolUploadImage::optimize($this->sPath, $sExt, $aPolicy, false));
            $this->assertSame($sHash, hash_file('sha256', $this->sPath));
        }
        $sPng = file_get_contents($this->sPath);
        foreach (['bad data', str_replace('IDAT', 'acTL', $sPng)] as $sInput) {
            file_put_contents($this->sPath, $sInput);
            $this->assertNull(BxDolUploadImage::optimize($this->sPath, 'png', $aPolicy, false));
            $this->assertSame($sInput, file_get_contents($this->sPath));
        }
    }

    private function image(): void
    {
        $oImage = imagecreatetruecolor(600, 300);
        imagealphablending($oImage, false);
        imagesavealpha($oImage, true);
        imagefill($oImage, 0, 0, imagecolorallocatealpha($oImage, 0, 0, 0, 127));
        imagefilledrectangle($oImage, 20, 20, 540, 240, imagecolorallocate($oImage, 64, 128, 255));
        imagepng($oImage, $this->sPath);
    }
}
