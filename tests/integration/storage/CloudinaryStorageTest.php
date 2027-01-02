<?php

use PHPUnit\Framework\Attributes\Group;

class BxTestCloudinaryClient extends BxDolCloudinary
{
    public array $posts = [];
    public bool $fail = false;

    public function __construct(private string $base)
    {
        parent::__construct('una-demo', '123', 'sample', 'US');
    }

    protected function post(string $sUrl, array $aForm, array $aHeaders): array
    {
        $this->posts[] = $aForm;
        return parent::post($this->base . ($this->fail ? '/fail' : parse_url($sUrl, PHP_URL_PATH)), $aForm, $aHeaders);
    }
}

#[Group('integration')]
class CloudinaryStorageTest extends BxDolIntegrationTestCase
{
    private ?BxDolTestPhpServer $server = null;
    private BxTestCloudinaryClient $client;
    private array $object;
    private string $file;
    private int $profile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxLoginAsUser();
        $this->profile = (int)bx_get_logged_profile_id();
        $this->object = BxDolStorage::getObjectInstance('sys_images')->getObjectData();
        $this->object['engine'] = 'Cloudinary';
        $this->object['levels'] = 2;
        $this->object['params'] = '';
        $this->server = new BxDolTestPhpServer(__DIR__, __DIR__ . '/cloudinary_router.php');
        $this->client = new BxTestCloudinaryClient($this->server->url());
        $this->file = BX_DIRECTORY_PATH_ROOT . 'tmp/cloud_' . bin2hex(random_bytes(6)) . '.png';
        file_put_contents($this->file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    protected function tearDown(): void
    {
        if (isset($this->file) && is_file($this->file))
            unlink($this->file);
        $this->server?->stop();
        parent::tearDown();
    }

    public function testStorageLifecycle(): void
    {
        $storage = new BxDolStorageCloudinary($this->object, $this->client);
        $id = $storage->storeFileFromPath($this->file, false, $this->profile);
        $this->assertNotEmpty($id);
        try {
            $file = $storage->getFile($id);
            $public = 'una/sys_images/public/' . $file['path'];
            $protected = 'una/sys_images/protected/' . $file['path'];
            $this->assertStringEndsWith('.png', $public);
            $this->assertSame($public, $this->client->posts[0]['public_id']);
            $this->assertSame('https://res.cloudinary.com/una-demo/raw/upload/' . $public, $storage->getFileUrlById($id));

            $this->client->fail = true;
            $this->assertFalse($storage->setFilePrivate($id));
            $this->assertFalse($storage->isFilePrivate($id));
            $this->client->fail = false;
            $this->assertTrue($storage->setFilePrivate($id));
            $this->assertTrue($storage->isFilePrivate($id));
            $this->assertTrue($storage->setFilePrivate($id));
            $this->assertCount(3, $this->client->posts);
            $this->assertSame($public, $this->client->posts[2]['from_public_id']);
            $this->assertSame($protected, $this->client->posts[2]['to_public_id']);
            $this->assertSame('true', $this->client->posts[2]['invalidate']);
            $this->assertSame('authenticated', $this->client->posts[2]['to_type']);
            $this->assertFalse($storage->download($file['remote_id'], 'invalid'));
            $this->assertSame(BX_DOL_STORAGE_ERR_PERMISSION_DENIED, $storage->getErrorCode());
            parse_str(parse_url($storage->getFileUrlById($id), PHP_URL_QUERY), $query);
            $this->assertSame($protected, $query['public_id']);
            $this->assertSame('authenticated', $query['type']);
            $this->assertNotEmpty($query['signature']);
            $this->assertTrue($storage->setFilePrivate($id, false));
            $this->assertFalse($storage->isFilePrivate($id));

            $this->client->fail = true;
            $this->assertFalse($storage->deleteFile($id, $this->profile));
            $this->assertNotEmpty($storage->getFile($id));
            $this->client->fail = false;
            $this->assertTrue($storage->deleteFile($id, $this->profile));
            $this->assertFalse($storage->getFile($id));
        } finally {
            $this->client->fail = false;
            if ($storage->getFile($id))
                $storage->deleteFile($id, $this->profile);
        }
    }

    public function testFailedRegistrationRemovesTheExactPrivateAsset(): void
    {
        $storage = new class($this->object, $this->client) extends BxDolStorageCloudinary {
            protected function onFileAdded($aFileInfo)
            {
                return false;
            }
        };
        $this->assertFalse($storage->storeFileFromPath($this->file, true, $this->profile));
        $this->assertCount(2, $this->client->posts);
        [$upload, $destroy] = $this->client->posts;
        $this->assertStringEndsWith('.png', $upload['public_id']);
        $this->assertSame($upload['public_id'], $destroy['public_id']);
        $this->assertSame('authenticated', $destroy['type']);
        $this->assertSame('true', $destroy['invalidate']);
    }

    public function testStudioExportExcludesCredentials(): void
    {
        foreach (['sys_storage_cloudinary_key', 'sys_storage_cloudinary_secret'] as $option)
            $this->assertContains($option, BxTemplStudioOptions::EXPORT_EXCLUDE);
    }
}
