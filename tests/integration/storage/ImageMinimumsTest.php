<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ImageMinimumsTest extends BxDolIntegrationTestCase
{
    private array $paths = [];
    private array $files = [];
    private int $profile;
    private ?array $params = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->profile = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('admin')->id());
        $this->assertGreaterThan(0, $this->profile);
        getParam('sys_files_ext_images');
        $this->params = (new ReflectionProperty(BxDolDb::class, '_aParams'))->getValue();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as [$storage, $id])
            $storage->deleteFile($id, $this->profile);
        foreach ($this->paths as $path)
            if (is_file($path))
                unlink($path);
        if ($this->params !== null)
            (new ReflectionProperty(BxDolDb::class, '_aParams'))->setValue(null, $this->params);
        parent::tearDown();
    }

    private function configure(string $module, int $width, int $height): BxDolStorage
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($module))
            $this->markTestSkipped($module . ' is not installed');

        $config = BxDolModule::getInstance($module)->_oConfig->CNF;
        $property = new ReflectionProperty(BxDolDb::class, '_aParams');
        $params = $property->getValue();
        foreach (['PARAM_MIN_IMAGE_WIDTH' => $width, 'PARAM_MIN_IMAGE_HEIGHT' => $height] as $key => $value) {
            $this->assertArrayHasKey($config[$key], $params);
            $params[$config[$key]] = (string)$value;
        }
        $property->setValue(null, $params);
        return BxDolStorage::getObjectInstance($config['OBJECT_STORAGE']);
    }

    private function path(string $extension): string
    {
        return $this->paths[] = sys_get_temp_dir() . '/image-min-' . bin2hex(random_bytes(8)) . '.' . $extension;
    }

    private function picture(int $width, int $height): string
    {
        $file = $this->path('png');
        $this->assertTrue(imagepng(imagecreatetruecolor($width, $height), $file));
        return $file;
    }

    private function upload(BxDolStorage $storage, string $path)
    {
        $id = $storage->storeFileFromPath($path, false, $this->profile);
        if ($id)
            $this->files[] = [$storage, $id];
        return $id;
    }

    public function testWidthAndHeightAreInclusiveAndRejectBeforePersistence(): void
    {
        $storage = $this->configure('bx_photos', 80, 60);
        $db = BxDolDb::getInstance();
        $snapshot = function () use ($db) {
            return $db->getRow("SELECT current_size, current_number,
                (SELECT COUNT(*) FROM sys_storage_ghosts WHERE object = 'bx_photos_photos' AND profile_id = :id) AS ghosts
                FROM sys_objects_storage WHERE object = 'bx_photos_photos'", ['id' => $this->profile]);
        };
        $before = $snapshot();
        $this->assertFalse($this->upload($storage, $this->picture(79, 60)));
        $this->assertSame(BX_DOL_STORAGE_ERR_IMAGE_WIDTH, $storage->getErrorCode());
        $this->assertStringContainsString('80', $storage->getErrorString());
        $this->assertFalse($this->upload($storage, $this->picture(80, 59)));
        $this->assertSame(BX_DOL_STORAGE_ERR_IMAGE_HEIGHT, $storage->getErrorCode());
        $this->assertStringContainsString('60', $storage->getErrorString());
        $this->assertSame($before, $snapshot());
        $this->assertGreaterThan(0, $this->upload($storage, $this->picture(80, 60)));
        $this->assertSame(BX_DOL_STORAGE_ERR_OK, $storage->getErrorCode());
    }

    public function testIndependentModuleSettings(): void
    {
        $photos = $this->configure('bx_photos', 0, 0);
        $albums = $this->configure('bx_albums', 0, 50);
        $small = $this->picture(3, 4);
        $id = $this->upload($photos, $small);
        $this->assertGreaterThan(0, $id);
        $this->assertFalse($this->upload($albums, $small));
        $this->assertSame(BX_DOL_STORAGE_ERR_IMAGE_HEIGHT, $albums->getErrorCode());
        $this->assertGreaterThan(0, $this->upload($albums, $this->picture(1, 50)));
        $this->configure('bx_photos', 3, 0);
        $this->assertGreaterThan(0, $this->upload($photos, $this->picture(3, 1)));
    }

    public function testStorageCopyUsesDestinationMinimum(): void
    {
        $photos = $this->configure('bx_photos', 0, 0);
        $albums = $this->configure('bx_albums', 0, 50);
        $id = $this->upload($photos, $this->picture(3, 4));
        $this->assertGreaterThan(0, $id);

        // CI installs a CLI site. Serve only the uploaded file on a temporary loopback port.
        $dir = sys_get_temp_dir() . '/image-copy-' . bin2hex(random_bytes(8));
        $this->assertTrue(mkdir($dir, 0700));
        $server = null;
        $key = 'BxDolStorage!bx_photos_photos';
        try {
            $this->assertTrue(copy($photos->getFileLocalPath($id), $dir . '/photo.png'));
            $server = new BxDolTestPhpServer($dir);
            $source = $this->createStub(BxDolStorage::class);
            $source->method('getFile')->willReturnCallback([$photos, 'getFile']);
            $source->method('getFileUrlById')->willReturnMap([[$id, $server->url() . '/photo.png']]);
            $GLOBALS['bxDolClasses'][$key] = $source;

            $params = ['id' => $id, 'storage' => 'bx_photos_photos'];
            $copy = $albums->storeFileFromStorage($params, false, $this->profile);
            if ($copy)
                $this->files[] = [$albums, $copy];
            $this->assertFalse($copy);
            $this->assertSame(BX_DOL_STORAGE_ERR_IMAGE_HEIGHT, $albums->getErrorCode());

            $this->configure('bx_albums', 0, 4);
            $copy = $albums->storeFileFromStorage($params, false, $this->profile);
            if ($copy)
                $this->files[] = [$albums, $copy];
            $this->assertGreaterThan(0, $copy);
        } finally {
            $GLOBALS['bxDolClasses'][$key] = $photos;
            $server?->stop();
            if (is_file($dir . '/photo.png'))
                unlink($dir . '/photo.png');
            rmdir($dir);
        }
    }

    public function testRotatedJpegUsesDisplayedDimensions(): void
    {
        $file = $this->path('jpg');
        // Put a little-endian IFD with EXIF orientation 6 just after the JPEG marker.
        ob_start();
        imagejpeg(imagecreatetruecolor(60, 80));
        $bytes = ob_get_clean();
        $exif = hex2bin('ffe1002245786966000049492a0008000000010012010300010000000600000000000000');
        file_put_contents($file, substr_replace($bytes, $exif, 2, 0));
        $width = function_exists('exif_read_data') ? 80 : 60;
        $storage = $this->configure('bx_photos', $width, 60);
        $this->assertGreaterThan(0, $this->upload($storage, $file));
        $this->configure('bx_photos', $width + 1, 60);
        $this->assertFalse($this->upload($storage, $file));
        $this->assertSame(BX_DOL_STORAGE_ERR_IMAGE_WIDTH, $storage->getErrorCode());
    }

    public function testUnreadablePhotoIsRejectedWhenLimitsApply(): void
    {
        $photos = $this->configure('bx_photos', 1, 1);
        $file = $this->path('jpg');
        file_put_contents($file, 'not a photo');
        $this->assertFalse($this->upload($photos, $file));
        $this->assertSame(BX_DOL_STORAGE_INVALID_FILE, $photos->getErrorCode());
    }
}
