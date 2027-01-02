<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AlbumsPhotoArchiveTest extends BxDolIntegrationTestCase
{
    private $oModule;
    private $oStorage;
    private int $iOwner;
    private int $iAlbum = 0;
    private array $aFiles = [];
    private $rArchive;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_albums'))
            $this->markTestSkipped('Albums is not installed.');

        $this->bxLoginAsAdmin();
        $this->iOwner = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $this->iOwner);
        $this->oModule = BxDolModule::getInstance('bx_albums');
        $this->oStorage = BxDolStorage::getObjectInstance('bx_albums_files');
        bx_import('PhotoArchive', $this->oModule->_aModule);

        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_albums_albums` SET `author` = :owner, `added` = :added, `changed` = :added,
            `title` = 'Archive test', `text` = '', `labels` = '', `location` = ''", ['owner' => $this->iOwner, 'added' => time()]);
        $this->iAlbum = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->iAlbum);
        $this->rArchive = tmpfile();
    }

    protected function tearDown(): void
    {
        if ($this->rArchive)
            fclose($this->rArchive);
        foreach ($this->aFiles as $iFile)
            $this->oStorage->deleteFile($iFile, 0);
        if ($this->iAlbum) {
            $oDb = BxDolDb::getInstance();
            $oDb->query("DELETE FROM `bx_albums_files2albums` WHERE `content_id` = :id", ['id' => $this->iAlbum]);
            $oDb->query("DELETE FROM `bx_albums_albums` WHERE `id` = :id", ['id' => $this->iAlbum]);
        }
        parent::tearDown();
    }

    private function photo(bool $bPrivate = false): int
    {
        $sFile = BX_DIRECTORY_PATH_TMP . uniqid('album-') . '.png';
        file_put_contents($sFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        try {
            $iFile = (int)$this->oStorage->storeFileFromPath($sFile, $bPrivate, $this->iOwner, $this->iAlbum);
        } finally {
            if (file_exists($sFile))
                unlink($sFile);
        }
        $this->assertGreaterThan(0, $iFile);
        $this->aFiles[] = $iFile;
        $this->assertNotEmpty($this->oModule->_oDb->associateFileWithContent($this->iAlbum, $iFile, $this->iOwner, 'same title'));
        return $iFile;
    }

    private function photos(): array
    {
        return $this->oModule->_oDb->getOwnedAlbumPhotos($this->iAlbum, $this->iOwner, 100);
    }

    private function archive(array $aPhotos, int $iMax = 4096): string
    {
        $sPath = stream_get_meta_data($this->rArchive)['uri'];
        (new BxAlbumsPhotoArchive($this->oStorage))->write($sPath, $aPhotos, $this->iOwner, $iMax);
        return $sPath;
    }

    public function testOwnerOnlyEvenForAdmin(): void
    {
        $aAlbum = $this->oModule->_oDb->getContentInfoById($this->iAlbum);
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->oModule->checkAllowedDownloadPhotos($aAlbum));
        $this->photo();
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->oModule->checkAllowedDownloadPhotos($aAlbum));
        $aAlbum['author']++;
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->oModule->checkAllowedDownloadPhotos($aAlbum));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->oModule->checkAllowedDownloadPhotos([]));
    }

    public function testOnlyOwnedPhotosInAlbumOrder(): void
    {
        $iFirst = $this->photo(true);
        $iSecond = $this->photo();
        $oDb = BxDolDb::getInstance();
        $oDb->query("UPDATE `bx_albums_files2albums` SET `author` = 0 WHERE `file_id` = :id", ['id' => $this->photo()]);
        $oDb->query("UPDATE `bx_albums_files` SET `profile_id` = 0 WHERE `id` = :id", ['id' => $this->photo()]);
        $oDb->query("UPDATE `bx_albums_files` SET `mime_type` = 'video/mp4' WHERE `id` = :id", ['id' => $this->photo()]);
        $oDb->query("UPDATE `bx_albums_files` SET `file_name` = '../bad.php' WHERE `id` IN (:first, :second)", ['first' => $iFirst, 'second' => $iSecond]);
        $aPhotos = $this->photos();
        $this->assertSame([$iFirst, $iSecond], array_map('intval', array_column($aPhotos, 'file_id')));
        $oZip = new ZipArchive();
        $this->assertTrue($oZip->open($this->archive($aPhotos)));
        $this->assertSame(2, $oZip->numFiles);
        foreach ([$iFirst, $iSecond] as $i => $iFile) {
            $this->assertSame(sprintf('%04d-%d.png', $i + 1, $iFile), $oZip->getNameIndex($i));
            $this->assertSame(file_get_contents($this->oStorage->getFileLocalPath($iFile)), $oZip->getFromIndex($i));
        }
        $oZip->close();
    }

    public function testEnforcesTotalBytesUsingActualFiles(): void
    {
        $iFile = $this->photo();
        $this->photo();
        $this->expectException(LengthException::class);
        $this->archive($this->photos(), filesize($this->oStorage->getFileLocalPath($iFile)));
    }

    public function testBoundsNumberOfPhotos(): void
    {
        $this->expectException(LengthException::class);
        $this->archive(array_fill(0, BxAlbumsPhotoArchive::MAX_FILES + 1, []));
    }

    public function testRechecksStoredOwnerBeforeReading(): void
    {
        $iFile = $this->photo();
        $aPhotos = $this->photos();
        BxDolDb::getInstance()->query("UPDATE `bx_albums_files` SET `profile_id` = 0 WHERE `id` = :id", ['id' => $iFile]);
        $this->expectException(RuntimeException::class);
        $this->archive($aPhotos);
    }
}
