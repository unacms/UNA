<?php

/**
 * Supply deterministic output without requiring an optional server binary on CI.
 */
class BxDolMozJpegTestEncoder extends BxDolMozJpeg
{
    public static ?string $sOutput = null;

    protected static function run(string $sBinary, string $sFile, string $sOutput): bool
    {
        if (self::$sOutput === null) {
            throw new LogicException('Unexpected JPEG encoder call');
        }

        return file_put_contents($sOutput, self::$sOutput) !== false;
    }
}

class BxDolMozJpegTest extends BxDolTestCase
{
    private string $sDir;
    private string $sImage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sDir = BX_DIRECTORY_PATH_TMP . 'jpeg_' . bin2hex(random_bytes(8));
        mkdir($this->sDir, 0700);
        $this->sImage = $this->sDir . '/working copy';
        file_put_contents($this->sImage, $this->jpeg() . str_repeat(' ', 1024));
    }

    protected function tearDown(): void
    {
        BxDolMozJpegTestEncoder::$sOutput = null;
        foreach (glob($this->sDir . '/*') as $sFile) {
            unlink($sFile);
        }
        rmdir($this->sDir);
        parent::tearDown();
    }

    public function testSmallerJpegReplacesWorkingCopy(): void
    {
        BxDolMozJpegTestEncoder::$sOutput = $this->jpeg();
        $this->assertTrue(BxDolMozJpegTestEncoder::optimize($this->sImage, PHP_BINARY));
        $this->assertSame(BxDolMozJpegTestEncoder::$sOutput, file_get_contents($this->sImage));
        $this->assertSame([$this->sImage], glob($this->sDir . '/*'));
    }

    public function testInvalidOutputNeverReplacesTheCopy(): void
    {
        $sOriginal = file_get_contents($this->sImage);
        foreach (['', 'invalid', $sOriginal, $sOriginal . $this->jpeg(), $this->jpeg(5), $this->jpeg() . 'truncated'] as $sOutput) {
            BxDolMozJpegTestEncoder::$sOutput = $sOutput;
            $this->assertFalse(BxDolMozJpegTestEncoder::optimize($this->sImage, PHP_BINARY));
            $this->assertSame($sOriginal, file_get_contents($this->sImage));
            $this->assertSame([$this->sImage], glob($this->sDir . '/*'));
        }
    }

    public function testOnlyLocalExecutablesAndJpegsQualify(): void
    {
        foreach (['', 'jpegtran', PHP_BINARY . ' -bad', $this->sImage, $this->sDir . '/absent'] as $sBinary) {
            $this->assertFalse(BxDolMozJpegTestEncoder::optimize($this->sImage, $sBinary));
        }

        imagepng(imagecreatetruecolor(10, 8), $this->sImage);
        $sPng = file_get_contents($this->sImage);
        $this->assertFalse(BxDolMozJpegTestEncoder::optimize($this->sImage, PHP_BINARY));
        $this->assertSame($sPng, file_get_contents($this->sImage));
    }

    public function testEncoderFailureKeepsWorkingCopy(): void
    {
        $sOriginal = file_get_contents($this->sImage);
        $this->assertFalse(BxDolMozJpeg::optimize($this->sImage, '/bin/false'));
        $this->assertSame($sOriginal, file_get_contents($this->sImage));
        $this->assertSame([$this->sImage], glob($this->sDir . '/*'));
    }

    private function jpeg(int $iWidth = 10): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor($iWidth, 8));
        return ob_get_clean();
    }
}
