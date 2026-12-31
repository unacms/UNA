<?php

class BxDolUploadChunksTest extends BxDolTestCase
{
    private int $iProfile;
    private int $iPart;
    private string $sPrefix;
    private int $iStores = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->iProfile = random_int(100000000, 2000000000);
        $this->iPart = BxDolUploadChunks::partSize();
        $this->sPrefix = BX_DIRECTORY_PATH_TMP . BxDolUploadChunks::PREFIX . hash_hmac('sha256', 'profile:' . $this->iProfile, BX_DOL_SECRET) . '-';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->sPrefix . '*') as $sFile)
            unlink($sFile);
        parent::tearDown();
    }

    private function send($iOffset, $sId = '', $sData = '', $sScope = 'first', $iExtra = 0)
    {
        $rInput = null;
        if ($sData !== null) {
            $rInput = tmpfile();
            fwrite($rInput, $sData === '' ? str_repeat('A', $this->iPart) : $sData);
            rewind($rInput);
        }
        try {
            return BxDolUploadChunks::receive($this->iProfile, [$sScope], $this->iPart + 3 + $iExtra, $iOffset, $sId, $rInput,
                function ($rFile) {
                    ++$this->iStores;
                    return stream_get_contents($rFile);
                });
        } finally {
            if ($rInput)
                fclose($rInput);
        }
    }

    public function testOnlyTheBoundTransferCanFinishOnce(): void
    {
        $aStart = $this->send(0);
        $this->assertSame($this->iPart, $aStart['offset']);
        $sId = $aStart['transfer'];
        $this->assertFalse($this->send($this->iPart, $sId, 'end', 'different'));
        $this->assertFalse($this->send($this->iPart, $sId, 'ends', 'first', 1));
        $this->assertFalse($this->send(0, $sId, 'end'));
        $this->assertFalse($this->send($this->iPart + 1, $sId, 'nd'));
        $this->assertFalse($this->send($this->iPart, '', 'end'));
        $this->assertSame(0, $this->iStores);
        $this->assertSame(str_repeat('A', $this->iPart) . 'end', $this->send($this->iPart, $sId, 'end'));
        $this->assertFalse($this->send($this->iPart, $sId, 'end'));
        $this->assertSame(1, $this->iStores);
        $this->assertSame([], glob($this->sPrefix . '*'));
    }

    public function testCancellationAndSlotReuseAreIsolated(): void
    {
        $aIds = [];
        for ($i = 0; $i < 4; $i++)
            $aIds[] = $this->send(0)['transfer'];
        $this->assertFalse($this->send(0));
        $this->assertFalse($this->send($this->iPart, $aIds[1], null, 'different'));
        $this->assertTrue($this->send($this->iPart, $aIds[1], null)['cancelled']);
        $sNew = $this->send(0)['transfer'];
        $this->assertNotSame($aIds[1], $sNew);
        $this->assertFalse($this->send($this->iPart, $aIds[1], 'end'));
        $this->assertTrue($this->send($this->iPart, $sNew, null)['cancelled']);
        $this->assertCount(3, glob($this->sPrefix . '*'));
        $this->assertSame(0, $this->iStores);
    }

    public function testIncorrectLengthsNeverProduceAFile(): void
    {
        $this->assertFalse($this->send(0, '', 'short'));
        $this->assertSame([], glob($this->sPrefix . '*'), 'A failed start releases its slot immediately.');
        foreach (['x', 'long'] as $sData) {
            $sId = $this->send(0)['transfer'];
            $this->assertFalse($this->send($this->iPart, $sId, $sData));
        }
        $this->assertSame([], glob($this->sPrefix . '*'));
        $this->assertSame(0, $this->iStores);
    }

    public function testFreshReservationIsLeftForItsCreator(): void
    {
        // A second start arrives after exclusive creation, before the
        // first request has locked the file or written its header.
        $sPath = $this->sPrefix . '0';
        $rNew = fopen($sPath, 'x+b');
        try {
            $this->assertFalse(BxDolUploadChunks::prune($sPath, 60));
            $aSecond = $this->send(0);
            $this->assertStringStartsWith('1-', $aSecond['transfer']);
            $this->assertTrue(flock($rNew, LOCK_EX | LOCK_NB));
            $this->assertSame(fileinode($sPath), fstat($rNew)['ino']);
            $this->assertSame(0, fstat($rNew)['size']);
        } finally {
            fclose($rNew);
        }
    }

    public function testPruningRespectsLockAndAge(): void
    {
        $sId = $this->send(0)['transfer'];
        $sPath = $this->sPrefix . '0';
        $this->assertFalse(BxDolUploadChunks::prune($sPath, 60));
        $rFile = fopen($sPath, 'r+b');
        try {
            $this->assertTrue(flock($rFile, LOCK_EX));
            touch($sPath, time() - 120);
            $this->assertFalse(BxDolUploadChunks::prune($sPath, 60));
            $this->assertFalse($this->send($this->iPart, $sId, 'end'));
        } finally {
            fclose($rFile);
        }
        $this->assertTrue(BxDolUploadChunks::prune($sPath, 60));
        $this->assertFileDoesNotExist($sPath);
        $this->assertSame(0, $this->iStores);
    }
}
