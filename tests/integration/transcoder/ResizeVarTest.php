<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/** One local image transcoder with different filter parameters, without editing the site's settings. */
class ResizeVarFixture extends BxDolTranscoderImage
{
    public function __construct(array $aParams)
    {
        $aObject = BxDolTranscoderQuery::getTranscoderObject('sys_image_resize');
        $aObject['source_params'] = unserialize($aObject['source_params']);
        $aObject['filters'] = [['filter' => 'ResizeVar', 'filter_params' => $aParams]];
        parent::__construct($aObject, BxDolStorage::getObjectInstance($aObject['storage_object']));
    }

    public function dimensions(): array
    {
        return $this->getCustomResizeDimensions($this->getFilterParams('ResizeVar'));
    }
}

#[Group('integration')]
class ResizeVarTest extends BxDolIntegrationTestCase
{
    private const RANGE = ['min' => 64, 'max' => 1024, 'step' => 64];
    private array $query;

    protected function setUp(): void
    {
        parent::setUp();
        $this->query = $_GET;
    }

    protected function tearDown(): void
    {
        $_GET = $this->query;
        $this->bxBecomeGuest();
        parent::tearDown();
    }

    public static function sizes(): array
    {
        return [
            'legacy exact' => [[], ['x' => 65, 'y' => 299], [65, 299]],
            'legacy safety limits' => [[], ['x' => 1, 'y' => 9000], [16, 2048]],
            'missing axes' => [self::RANGE, [], [0, 0]],
            'one dimension' => [self::RANGE, ['x' => 65], [128, 0]],
            'two dimensions' => [self::RANGE, ['x' => 128, 'y' => 129], [128, 192]],
            'min and max' => [self::RANGE, ['x' => 1, 'y' => 4096], [64, 1024]],
            'step from minimum' => [['min' => 100, 'step' => 25, 'max' => 181], ['x' => 101, 'y' => 177], [125, 181]],
            'zero step' => [['step' => 0], ['x' => 99], [99, 0]],
            'inverted limits' => [['min' => 500, 'max' => 100], ['x' => 111], [100, 0]],
            'square' => [self::RANGE + ['square_resize' => 1], ['y' => 108], [128, 128]],
            'rectangular crop' => [self::RANGE + ['crop_resize' => 1], ['x' => 60, 'y' => 192], [64, 192]],
        ];
    }

    #[DataProvider('sizes')]
    public function testSizes(array $params, array $query, array $expected): void
    {
        $_GET = $query;
        $this->assertSame($expected, (new ResizeVarFixture($params))->dimensions());
    }

    public function testGeneratedSizeAndCachedCopyUseTheSameStep(): void
    {
        $this->bxLoginAsAdmin();
        $source = BxDolStorage::getObjectInstance('sys_images');
        $transcoder = new ResizeVarFixture(self::RANGE);
        $file = BX_DIRECTORY_PATH_TMP . 'resize_var_' . getmypid() . '.png';
        $id = 0;
        try {
            imagepng(imagecreatetruecolor(640, 320), $file);
            $id = (int)$source->storeFileFromPath($file, true, 0);
            $this->assertGreaterThan(0, $id);
            $source->afterUploadCleanup($id, 0);

            $_GET = ['x' => 65];
            $this->assertTrue((bool)$transcoder->transcode($id));
            $copy = $transcoder->getDb()->getFileIdByHandler($id);
            $this->assertGreaterThan(0, $copy);
            $this->assertSame(['x' => 128, 'y' => 0], $transcoder->getDb()->getTranscodedFileData($id));
            $this->assertSame([128, 64], array_slice(getimagesize($transcoder->getFileLocalPath($id)), 0, 2));

            $_GET = ['x' => 128];
            $this->assertTrue((bool)$transcoder->isFileReady($id));
            $this->assertSame($copy, $transcoder->getDb()->getFileIdByHandler($id));

            $_GET = [];
            $this->assertTrue((bool)$transcoder->isFileReady($id), 'No dimensions leave the ready copy in place.');

            $_GET = ['x' => 129];
            $this->bxBecomeGuest();
            $this->assertTrue((bool)$transcoder->isFileReady($id), 'A guest cannot invalidate an existing image.');
            $this->bxLoginAsAdmin();
            $this->assertFalse((bool)$transcoder->isFileReady($id));
            $this->assertTrue((bool)$transcoder->transcode($id));
            $this->assertSame([192, 96], array_slice(getimagesize($transcoder->getFileLocalPath($id)), 0, 2));

            $_GET = ['x' => 129, 'y' => 62];
            $this->assertFalse((bool)$transcoder->isFileReady($id));
            $this->assertTrue((bool)$transcoder->transcode($id));
            $this->assertSame([128, 64], array_slice(getimagesize($transcoder->getFileLocalPath($id)), 0, 2));
            unset($_GET['y']);
            $this->assertFalse((bool)$transcoder->isFileReady($id), 'A width alone must drop the previous height constraint.');
        } finally {
            if (is_file($file))
                unlink($file);
            if ($id > 0) {
                if ($copy = $transcoder->getDb()->getFileIdByHandler($id)) {
                    $transcoder->getStorage()->deleteFile($copy);
                    $transcoder->onDeleteFileLocal($copy);
                }
                $source->deleteFile($id);
            }
        }
    }
}
