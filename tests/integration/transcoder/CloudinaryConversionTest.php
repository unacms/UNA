<?php

use PHPUnit\Framework\Attributes\Group;

/** Keep both requests and responses local, including the signed download. */
class BxTestConversionClient extends BxDolCloudinary
{
    public array $posts = [];
    public array $download = [];
    public string $failure = '';

    public function __construct(private string $base, private string $folder)
    {
        parent::__construct('una-demo', '123', 'sample', 'US');
    }

    protected function post(string $sUrl, array $aForm, array $aHeaders): array
    {
        $this->posts[] = [$sUrl, $aForm];
        if (str_ends_with($sUrl, '/destroy'))
            return ['result' => 'ok'];
        if ($this->failure === 'upload')
            return [];

        $format = $aForm['format'];
        return [
            'public_id' => $aForm['public_id'],
            'resource_type' => 'video',
            'type' => $this->failure === 'delivery' ? 'upload' : $aForm['type'],
            'format' => $format,
            'existing' => $this->failure === 'collision',
            'bytes' => filesize($this->folder . '/asset.' . $format) + (int)($this->failure === 'short'),
        ];
    }

    protected function downloadConversion(string $sUrl, string $sFile, int $iBytes): bool
    {
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $this->download);
        $asset = $this->failure === 'download' ? 'missing' : 'asset.' . $this->download['format'];
        return parent::downloadConversion($this->base . '/' . $asset, $sFile, $iBytes);
    }
}

#[Group('integration')]
class CloudinaryConversionTest extends BxDolIntegrationTestCase
{
    private string $folder;
    private ?BxDolTestPhpServer $server = null;
    private BxTestConversionClient $cloud;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = BX_DIRECTORY_PATH_TMP . 'test_conversion_' . bin2hex(random_bytes(8));
        mkdir($this->folder);
        foreach (['mp4', 'webm'] as $format)
            copy(BX_DIRECTORY_PATH_ROOT . 'template/images/cover01.' . $format, $this->folder . '/asset.' . $format);
        copy(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/messenger/data/notify.mp3', $this->folder . '/asset.mp3');
        $this->server = new BxDolTestPhpServer($this->folder);
        $this->cloud = new BxTestConversionClient($this->server->url(), $this->folder);
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
        foreach (glob($this->folder . '/*') as $file)
            unlink($file);
        rmdir($this->folder);
        parent::tearDown();
    }

    public function testAuthenticatedWorkingAssetsAreDownloadedAndDeleted(): void
    {
        $path = $this->folder . '/input';
        foreach (['Mp3', 'Mp4', 'Webm'] as $filter) {
            $this->cloud->posts = [];
            file_put_contents($path, 'original');
            $rule = BxDolCloudinaryTranscoder::conversion('applyFilter_' . $filter, []);
            $this->assertTrue($this->cloud->convert($path, $rule['format'], $rule['transformation']));
            $this->assertFileEquals($this->folder . '/asset.' . $rule['format'], $path);
            [[$url, $fields], [$destroyUrl, $cleanup]] = $this->cloud->posts;
            $this->assertStringEndsWith('/video/upload', $url);
            $this->assertSame('authenticated', $fields['type']);
            $this->assertSame('false', $fields['overwrite']);
            $this->assertSame($rule['transformation'], $fields['transformation']);
            $this->assertSame($fields['public_id'], $this->cloud->download['public_id']);
            $this->assertSame('authenticated', $this->cloud->download['type']);
            $this->assertNotEmpty($this->cloud->download['signature']);
            $this->assertGreaterThan(time(), (int)$this->cloud->download['expires_at']);
            $this->assertStringEndsWith('/video/destroy', $destroyUrl);
            $this->assertSame($fields['public_id'], $cleanup['public_id']);
            $this->assertSame('authenticated', $cleanup['type']);
        }
    }

    public function testErrorsPreserveTheOriginalForLocalEncoding(): void
    {
        $file = $this->folder . '/input';
        file_put_contents($file, 'original');
        foreach (['upload', 'delivery', 'short', 'download', 'collision', 'wrong-format'] as $failure) {
            $this->cloud->posts = [];
            $this->cloud->failure = $failure;
            if ($failure === 'wrong-format') {
                file_put_contents($this->folder . '/asset.mp4', 'error response');
                clearstatcache();
            }
            $this->assertFalse($this->cloud->convert($file, 'mp4', 'c_scale,h_480'), $failure);
            $this->assertSame('original', file_get_contents($file));
            $this->assertCount($failure === 'collision' ? 1 : 2, $this->cloud->posts);
            $this->assertSame([], glob($this->folder . '/converted_*'));
        }
    }

    public function testQueueRespectsTheSourcePrivacyAndStudioSetting(): void
    {
        $this->bxLoginAsUser();
        $profile = (int)bx_get_logged_profile_id();
        $source = BxDolStorage::getObjectInstance('sys_videos_editor');
        $object = BxDolTranscoderQuery::getTranscoderObject('sys_videos_editor_mp4');
        $object['source_params'] = unserialize($object['source_params']);
        $object['filters'] = false;
        $target = BxDolStorage::getObjectInstance($object['storage_object']);
        $encoder = new class($object, $target, $this->cloud) extends BxDolTranscoderVideo {
            public int $localCalls = 0;

            public function __construct(array $object, $storage, private BxDolCloudinary $client)
            {
                parent::__construct($object, $storage);
                $this->_sQueueStorage = '';
            }

            protected function getCloudinaryClient(): BxDolCloudinary
            {
                return $this->client;
            }

            protected function applyFilter_Mp4($sFile, $aParams)
            {
                ++$this->localCalls;
                return true;
            }
        };
        // Limit the opt-in to this PHP process. Never send an operator's files to a provider.
        $options = new ReflectionProperty(BxDolDb::class, '_aParams');
        $before = $options->getValue();
        try {
            foreach ([[false, false, false], [true, true, false], [true, false, false], [true, false, true]] as [$enabled, $private, $outage]) {
                $options->setValue(null, ['sys_transcoder_cloudinary' => $enabled ? 'on' : ''] + $before);
                $id = $source->storeFileFromPath($this->folder . '/asset.mp4', $private, $profile);
                $this->assertNotEmpty($id);
                try {
                    $this->cloud->posts = [];
                    $this->cloud->failure = $outage ? 'upload' : '';
                    $encoder->localCalls = 0;
                    $encoder->getDb()->addToQueue($id, '', $profile);
                    $this->assertTrue($encoder->transcode($id, $profile));
                    $this->assertEmpty($encoder->getDb()->getFromQueue($id));
                    $this->assertCount($enabled && !$private ? 2 : 0, $this->cloud->posts);
                    $this->assertSame($enabled && !$private && !$outage ? 0 : 1, $encoder->localCalls);
                    $result = $encoder->getDb()->getFileIdByHandler($id);
                    $this->assertNotEmpty($result);
                    $this->assertFileEquals($this->folder . '/asset.mp4', $target->getFileLocalPath($result));
                } finally {
                    $encoder->onDeleteFileOrig($id);
                    $source->deleteFile($id, $profile);
                }
            }
        } finally {
            $options->setValue(null, $before);
        }
    }
}
