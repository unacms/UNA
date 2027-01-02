<?php

use PHPUnit\Framework\TestCase;

class BxDolCloudinaryFixture extends BxDolCloudinary
{
    public array $requests = [];
    public array $results = [];

    protected function timestamp(): int
    {
        return 1700000000;
    }

    protected function post(string $sUrl, array $aForm, array $aHeaders): array
    {
        $this->requests[] = [$sUrl, $aForm, $aHeaders];
        return array_shift($this->results) ?? [];
    }
}

class BxDolCloudinaryTest extends TestCase
{
    private BxDolCloudinaryFixture $client;

    protected function setUp(): void
    {
        $this->client = new BxDolCloudinaryFixture('una-demo', '123', 'sample', 'EU');
    }

    public function testCdnAndTemporaryUrls(): void
    {
        $id = 'una/sys_images/protected/example.png';
        $url = $this->client->url($id, true, 360);
        $this->assertStringStartsWith('https://api-eu.cloudinary.com/v1_1/una-demo/raw/download?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $fields);
        $this->assertSame($id, $fields['public_id']);
        $this->assertSame('authenticated', $fields['type']);
        $this->assertSame('1700000360', $fields['expires_at']);
        $this->assertSame('123', $fields['api_key']);
        // Reference values from Cloudinary SDK 2.12.1 with the fixture clock and SHA-256.
        $this->assertSame('21738450def413ab859bca1afbf6963f34407474947c046e7ee56689b03d5b0a', $fields['signature']);
        $this->assertStringNotContainsString('sample', $url);
        $this->assertSame('https://res.cloudinary.com/una-demo/raw/upload/una/sys_images/public/cat.png',
            $this->client->url('una/sys_images/public/cat.png', false, 360));
        $this->assertStringContainsString('attachment=true', $this->client->url($id, true, 360, true));
        $this->assertSame([], $this->client->requests);
    }

    public function testUploadValidatesTheReturnedAsset(): void
    {
        $id = 'una/sys_images/public/cat.png';
        $asset = ['public_id' => $id, 'type' => 'upload', 'resource_type' => 'raw', 'bytes' => filesize(__FILE__)];
        $this->client->results = [$asset, $asset + ['existing' => true], ['type' => 'authenticated'] + $asset,
            ['public_id' => 'different'] + $asset, ['bytes' => 2] + $asset, []];
        $this->assertTrue($this->client->upload($id, false, __FILE__));
        [$url, $form] = $this->client->requests[0];
        $this->assertSame('https://api-eu.cloudinary.com/v1_1/una-demo/raw/upload', $url);
        $this->assertSame('d8313c8785a210f6acacc699c932b249814a2d7be38e4621a0e83eaa7fcfcba5', $form['signature']);
        $this->assertSame('false', $form['overwrite']);
        $this->assertSame('cat.png', $form['file']->getPostFilename());
        for ($i = 0; $i < 5; ++$i)
            $this->assertFalse($this->client->upload($id, false, __FILE__));
    }

    public function testLargeUploadUsesOneSessionAndStopsOnFailure(): void
    {
        $file = tmpfile();
        try {
            ftruncate($file, 10000009);
            $path = stream_get_meta_data($file)['uri'];
            $id = 'una/files/protected/large.mp4';
            $this->client->results = [['done' => false],
                ['public_id' => $id, 'type' => 'authenticated', 'resource_type' => 'raw', 'bytes' => 10000009]];
            $this->assertTrue($this->client->upload($id, true, $path));
            [$first, $last] = $this->client->requests;
            $this->assertSame($first[2][0], $last[2][0]);
            $this->assertStringStartsWith('X-Unique-Upload-Id: ', $first[2][0]);
            $this->assertSame('Content-Range: bytes 0-9999999/10000009', $first[2][1]);
            $this->assertSame('Content-Range: bytes 10000000-10000008/10000009', $last[2][1]);
            $this->assertSame(str_repeat(chr(0), 9), $last[1]['file']->data);
            $this->client->requests = [];
            $this->assertFalse($this->client->upload($id, true, $path));
            $this->assertCount(1, $this->client->requests);
        } finally {
            fclose($file);
        }
    }

    public function testUnconfiguredOrInvalidEndpointNeverSendsData(): void
    {
        foreach ([['', 'US', 'sample'], ['demo', 'custom', 'sample'], ['bad/name', 'AP', 'sample'], ['demo', 'EU', '']] as [$name, $region, $secret]) {
            $cloud = new BxDolCloudinaryFixture($name, '123', $secret, $region);
            $this->assertFalse($cloud->upload('file.png', false, __FILE__));
            $this->assertFalse($cloud->remove('file.png', true));
            $this->assertSame('', $cloud->url('file.png', true, 360));
            $this->assertSame([], $cloud->requests);
        }
    }
}
