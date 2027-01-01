<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AlbumsLegacyMediaTest extends BxDolIntegrationTestCase
{
    private array $aAlbums = [];
    private array $aFiles = [];
    private int $iAuthor;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_albums'))
            $this->markTestSkipped('Albums is not installed.');

        $this->iAuthor = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('admin')->id());
        $this->assertGreaterThan(0, $this->iAuthor);
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->aFiles as $iFile) {
            $oDb->query("DELETE FROM `sys_storage_ghosts` WHERE `object` = 'bx_albums_files' AND `id` = :id", ['id' => $iFile]);
            $oDb->query("DELETE FROM `bx_albums_files` WHERE `id` = :id", ['id' => $iFile]);
        }
        foreach ($this->aAlbums as $iAlbum) {
            $oDb->query("DELETE FROM `bx_albums_files2albums` WHERE `content_id` = :id", ['id' => $iAlbum]);
            $oDb->query("DELETE FROM `bx_albums_albums` WHERE `id` = :id", ['id' => $iAlbum]);
        }
        parent::tearDown();
    }

    public function testBothAlbumReadersRecoverLegacyMediaWithoutReorderingExistingGhosts(): void
    {
        $iAlbum = $this->album();
        $aFiles = [];
        for ($i = 0; $i < 17; $i++) {
            $iFile = $this->file();
            $this->linkFile($iAlbum, $iFile, $i < 2 ? $this->iAuthor : 0, 17 - $i);
            if ($i < 2)
                $this->ghost($iAlbum, $iFile, 50 + $i);
            $aFiles[] = $iFile;
        }

        $oDb = BxDolModule::getInstance('bx_albums')->_oDb;
        $this->assertSame(array_slice($aFiles, 0, 2), $this->browse($iAlbum));
        $this->assertCount(2, $oDb->getMediaPage($iAlbum, 0, 20));

        $aExpected = array_merge(array_reverse(array_slice($aFiles, 2)), array_slice($aFiles, 0, 2));
        for ($i = 0; $i < 2; $i++) {
            $this->migrate();
            $this->assertSame($aExpected, $this->browse($iAlbum));
            $aPage = $oDb->getMediaPage($iAlbum, 0, 20);
            $this->assertSame($aExpected, array_map('intval', array_column($aPage, 'file_id')));
            $aPreviews = $oDb->getMediaPreviews([$iAlbum], 3);
            $this->assertSame(array_slice($aExpected, 0, 3), array_map('intval', array_column($aPreviews[$iAlbum], 'file_id')));
            $this->assertSame(50, (int)$this->readGhost($aFiles[0])['order']);
            $aGhost = $this->readGhost($aFiles[2]);
            $this->assertSame($this->iAuthor, (int)$aGhost['profile_id']);
            $this->assertSame(123456, (int)$aGhost['created']);
            $this->assertSame($iAlbum, (int)$aGhost['content_id']);
            $this->assertNotEmpty($oDb->getMediaInfoById($aPage[0]['id']));
        }
    }

    public function testSeparateDefectsAndAmbiguousFileOwnership(): void
    {
        $iAlbum = $this->album();
        $iOther = $this->album();
        $iMissingAuthor = $this->file();
        $this->linkFile($iAlbum, $iMissingAuthor);
        $this->ghost($iAlbum, $iMissingAuthor, 7);

        $iMissingGhost = $this->file();
        $iDifferentAuthor = (int)BxDolDb::getInstance()->getOne('SELECT MAX(`id`) + 1 FROM `sys_profiles`');
        $this->linkFile($iAlbum, $iMissingGhost, $iDifferentAuthor);
        $iConflict = $this->file();
        $this->linkFile($iAlbum, $iConflict);
        $this->ghost($iOther, $iConflict, 9);
        $iShared = $this->file();
        $this->linkFile($iAlbum, $iShared);
        $this->linkFile($iOther, $iShared);

        $this->assertSame([], $this->browse($iAlbum));
        $this->migrate();
        $this->assertSame([$iMissingAuthor], $this->browse($iAlbum));
        $this->assertSame(7, (int)$this->readGhost($iMissingAuthor)['order']);
        $this->assertSame($iDifferentAuthor, (int)$this->readGhost($iMissingGhost)['profile_id']);
        $this->assertSame($iOther, (int)$this->readGhost($iConflict)['content_id']);
        $this->assertEmpty($this->readGhost($iShared));
    }

    public function testMissingFileAndAlbumWithoutAnAuthorStayUnlinked(): void
    {
        $oDb = BxDolDb::getInstance();
        $iAlbum = $this->album();
        $iMissing = $this->file();
        $this->linkFile($iAlbum, $iMissing);
        $oDb->query("DELETE FROM `bx_albums_files` WHERE `id` = :id", ['id' => $iMissing]);
        $iOther = $this->album();
        $iFile = $this->file();
        $this->linkFile($iOther, $iFile);
        $oDb->query("UPDATE `bx_albums_albums` SET `author` = 0 WHERE `id` = :id", ['id' => $iOther]);

        $this->migrate();
        $this->assertEmpty($this->readGhost($iMissing));
        $this->assertEmpty($this->readGhost($iFile));
        $this->assertSame(0, (int)$oDb->getOne("SELECT `author` FROM `bx_albums_files2albums` WHERE `file_id` = :id", ['id' => $iMissing]));
    }

    private function migrate(): void
    {
        // After a release fold, run the install baseline containing the repair.
        $sRepair = '2027010100_install_restore_album_media';
        foreach (BxDolMigrations::readFolder(BX_DIRECTORY_PATH_MODULES . 'boonex/albums/migrations') as $aFile) {
            if ($aFile['type'] === 'php' && ($aFile['id'] === $sRepair || in_array($sRepair, $aFile['covers'], true))) {
                require $aFile['path'];
                return;
            }
        }
        $this->fail('Missing Albums media repair migration.');
    }

    private function browse(int $iAlbum): array
    {
        $oModule = BxDolModule::getInstance('bx_albums');
        bx_import('SearchResultMedia', $oModule->_aModule);
        $oSearch = new BxAlbumsSearchResultMedia('album', ['album_id' => $iAlbum]);
        $oSearch->aCurrent['paginate']['perPage'] = 20;
        return array_map('intval', array_column($oSearch->getSearchData() ?: [], 'file_id'));
    }

    private function readGhost(int $iFile)
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM `sys_storage_ghosts` WHERE `id` = :id AND `object` = 'bx_albums_files'", ['id' => $iFile]);
    }

    private function album(): int
    {
        $oDb = BxDolDb::getInstance();
        $this->assertSame(1, $oDb->query("INSERT INTO `bx_albums_albums` SET `author` = :author, `title` = 'Legacy album'", ['author' => $this->iAuthor]));
        return $this->aAlbums[] = (int)$oDb->lastId();
    }

    private function file(): int
    {
        $oDb = BxDolDb::getInstance();
        $this->assertSame(1, $oDb->query("INSERT INTO `bx_albums_files` SET `remote_id` = :remote, `added` = 123456, `mime_type` = 'video/mp4'", ['remote' => bin2hex(random_bytes(12))]));
        return $this->aFiles[] = (int)$oDb->lastId();
    }

    private function linkFile(int $iAlbum, int $iFile, int $iAuthor = 0, int $iOrder = 1): void
    {
        $this->assertSame(1, BxDolDb::getInstance()->query("INSERT INTO `bx_albums_files2albums` SET `content_id` = :album, `file_id` = :file, `author` = :author, `order` = :position",
            ['album' => $iAlbum, 'file' => $iFile, 'author' => $iAuthor, 'position' => $iOrder]));
    }

    private function ghost(int $iAlbum, int $iFile, int $iOrder): void
    {
        $this->assertSame(1, BxDolDb::getInstance()->query("INSERT INTO `sys_storage_ghosts` SET `object` = 'bx_albums_files', `id` = :file, `content_id` = :album, `profile_id` = :author, `order` = :position",
            ['file' => $iFile, 'album' => $iAlbum, 'author' => $this->iAuthor, 'position' => $iOrder]));
    }
}
