<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * The owner of a profile saves its bento grid (BxDolPage::saveBentoGrid): nobody else may, a picture is taken only
 * from the one who has uploaded it, and what the grid holds can neither break the page nor show someone else's picture.
 *
 * The member is the test user, the other member is the test admin. The test puts its own blocks on the pages of
 * persons and removes them with their data and pictures.
 */
#[Group('integration')]
class BentoGridSaveTest extends BxDolIntegrationTestCase
{
    protected const MODULE = 'bx_persons';
    protected const PAGE_PROFILE = 'bx_persons_view_profile';
    protected const PAGE_SHARED = 'bx_persons_home';

    protected $_aBlockIds = [];
    protected $_aFileIds = [];
    protected $_iBlockId = 0;
    protected $_iProfileId = 0;
    protected $_iContentId = 0;
    protected $_mixedAccountIdBackup = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName(self::MODULE))
            $this->markTestSkipped('Persons is not installed.');

        $this->_mixedAccountIdBackup = $this->accountIdProperty()->getValue(BxDolModule::getInstance(self::MODULE));
        $this->bxLoginAsUser();
        $this->_iProfileId = (int)bx_get_logged_profile_id();
        $this->_iContentId = $this->personId($this->_iProfileId);
        $this->_iBlockId = $this->addBlock(self::PAGE_PROFILE);
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aBlockIds as $iBlockId) {
            $oDb->query("DELETE FROM `sys_pages_blocks_data` WHERE `block_id` = :id", ['id' => $iBlockId]);
            $oDb->query("DELETE FROM `sys_pages_blocks` WHERE `id` = :id", ['id' => $iBlockId]);
        }

        $oStorage = BxDolStorage::getObjectInstance('sys_images_editor');
        foreach ($this->_aFileIds as $iFileId)
            if ($oStorage && $oStorage->getFile($iFileId))
                $oStorage->deleteFile($iFileId, 0);

        parent::tearDown();

        if ($this->_mixedAccountIdBackup !== false)
            $this->accountIdProperty()->setValue(BxDolModule::getInstance(self::MODULE), $this->_mixedAccountIdBackup);
    }

    protected function accountIdProperty(): ReflectionProperty
    {
        return new ReflectionProperty(BxBaseModProfileModule::class, '_iAccountId');
    }

    /**
     * Persons keeps the account of the one who was signed in when it was loaded, one instance per request.
     */
    protected function bxSyncModuleProfiles(int $iProfileId): void
    {
        parent::bxSyncModuleProfiles($iProfileId);

        if ($oModule = BxDolModule::getInstance(self::MODULE))
            $this->accountIdProperty()->setValue($oModule, $iProfileId ? (int)BxDolProfile::getInstance($iProfileId)->getAccountId() : 0);
    }

    protected function personId(int $iProfileId): int
    {
        $oProfile = BxDolProfile::getInstance($iProfileId);
        if (!$oProfile || $oProfile->getModule() != self::MODULE)
            $this->markTestSkipped('A test account has no person profile.');

        return (int)$oProfile->getContentId();
    }

    protected function adminProfileId(): int
    {
        return (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('admin')->id());
    }

    protected function addBlock(string $sPage, string $sType = 'bento_grid'): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `sys_pages_blocks` SET `object` = :object, `cell_id` = 1, `module` = 'custom', `title` = 'BentoGridSaveTest', `designbox_id` = 0, `visible_for_levels` = 2147483647, `type` = :type, `content` = '', `text` = '', `text_updated` = 0, `help` = '', `active` = 0, `active_api` = 1, `order` = 999", [
            'object' => $sPage,
            'type' => $sType,
        ]);

        $iBlockId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iBlockId, 'The fixture block was not created.');
        $this->_aBlockIds[] = $iBlockId;

        return $iBlockId;
    }

    protected function storePicture(int $iProfileId): int
    {
        // A 1x1 PNG written as is, so the test doesn't need GD.
        $sFile = BX_DIRECTORY_PATH_TMP . 'bento-grid-save-test-' . uniqid() . '.png';
        file_put_contents($sFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $iFileId = (int)BxDolStorage::getObjectInstance('sys_images_editor')->storeFileFromPath($sFile, true, $iProfileId);
        if (file_exists($sFile))
            unlink($sFile);

        $this->assertGreaterThan(0, $iFileId, 'The fixture picture was not stored.');
        $this->_aFileIds[] = $iFileId;

        return $iFileId;
    }

    protected function save(array $aTiles, ?int $iBlockId = null, ?int $iContentId = null, string $sModule = self::MODULE): bool
    {
        return BxDolPage::saveBentoGrid($iBlockId ?? $this->_iBlockId, $iContentId ?? $this->_iContentId, $sModule, ['lg' => $aTiles, 'sm' => []]);
    }

    protected function stored(?int $iContentId = null): array
    {
        $sData = (new BxDolPageQuery([]))->getPageBlockData($this->_iBlockId, $iContentId ?? $this->_iContentId, self::MODULE);

        return $sData ? json_decode($sData, true)['lg'] : [];
    }

    protected function text(string $sText = 'Hello'): array
    {
        return ['i' => '1', 'type' => 'text', 'content' => $sText];
    }

    protected function isGhost(int $iFileId): bool
    {
        return (bool)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `sys_storage_ghosts` WHERE `object` = 'sys_images_editor' AND `id` = :id", ['id' => $iFileId]);
    }

    protected function pictureData(int $iFileId)
    {
        return bx_srv('system', 'get_page_block_image_data', [$iFileId], 'TemplServicePages');
    }

    public function testTheOwnerSavesTheGridAndItsPicturesAreKept(): void
    {
        $iPicture = $this->storePicture($this->_iProfileId);
        $this->assertTrue($this->isGhost($iPicture), 'A new upload waits to be used.');

        // the id comes from a form as text, a tile keeps the keys UNA doesn't know
        $this->assertTrue($this->save([$this->text(), ['i' => '2', 'type' => 'image', 'content' => (string)$iPicture, 'topic' => 'pets']]));

        $this->assertSame([$this->text(), ['i' => '2', 'type' => 'image', 'content' => $iPicture, 'topic' => 'pets']], $this->stored());
        $this->assertFalse($this->isGhost($iPicture), 'A saved picture is not deleted as an abandoned upload.');
        $this->assertIsArray($this->pictureData($iPicture));
    }

    public function testAGuestMayNotSave(): void
    {
        $this->bxBecomeGuest();

        $this->assertFalse($this->save([$this->text()]));
        $this->assertSame([], $this->stored());
    }

    public function testAnotherMembersGridMayNotBeSaved(): void
    {
        $iOther = $this->personId($this->adminProfileId());
        $this->assertNotSame($this->_iContentId, $iOther);

        $this->assertFalse($this->save([$this->text()], null, $iOther));
        $this->assertSame([], $this->stored($iOther));
    }

    public function testOnlyABentoGridOfThePagesModuleIsSaved(): void
    {
        $this->assertFalse($this->save([$this->text()], $this->addBlock(self::PAGE_PROFILE, 'raw')), 'Another type of block');
        $this->assertFalse($this->save([$this->text()], $this->addBlock('sys_about')), "A block of another module's page");
        $this->assertFalse($this->save([$this->text()], null, null, 'bx_organizations'), 'Another module');
        $this->assertFalse($this->save([$this->text()], null, null, ''), 'No module');
        $this->assertFalse($this->save([$this->text()], PHP_INT_MAX), 'No such block');
    }

    public function testAnotherMembersPictureIsRefused(): void
    {
        $iForeign = $this->storePicture($this->adminProfileId());

        foreach ([$iForeign, (string)$iForeign, $iForeign + 0.5] as $mixedContent)
            $this->assertFalse($this->save([['i' => '1', 'type' => 'image', 'content' => $mixedContent]]));

        $this->assertSame([], $this->stored());
        $this->assertFalse($this->pictureData($iForeign));
    }

    public function testAPictureNestedInATileIsNotShown(): void
    {
        $iForeign = $this->storePicture($this->adminProfileId());

        $this->save([$this->text() + ['content_data' => ['type' => 'image', 'content' => $iForeign]]]);

        $this->assertFalse($this->pictureData($iForeign));
    }

    public static function malformedTiles(): array
    {
        return [
            'link: a list' => [['type' => 'link', 'content' => ['x']]],
            'link: nothing' => [['type' => 'link']],
            'link: empty' => [['type' => 'link', 'content' => ' ']],
            'image: a list' => [['type' => 'image', 'content' => ['x']]],
            'image: nothing' => [['type' => 'image']],
            'text: a list' => [['type' => 'text', 'content' => ['x']]],
            'type: a list' => [['type' => ['text'], 'content' => 'x']],
            'no type' => [['content' => 'x']],
            'not a tile' => ['x'],
        ];
    }

    #[DataProvider('malformedTiles')]
    public function testAMalformedTileIsLeftOutAndDoesNotBreakThePage($mixedTile): void
    {
        $this->assertTrue($this->save([$mixedTile, $this->text()]));
        $this->assertSame([$this->text()], $this->stored());

        // a row saved before the tiles were checked
        BxDolPage::setPageBlockData($this->_iBlockId, $this->_iContentId, self::MODULE, ['lg' => [$mixedTile, $this->text()], 'sm' => 'x']);
        $aData = BxDolPage::getPageBlockData($this->_iBlockId, $this->_iContentId, self::MODULE);
        $this->assertSame($this->text(), $aData['lg'][1]);
    }

    public function testAGridWithTooManyTilesIsRefused(): void
    {
        $this->assertFalse($this->save(array_fill(0, BxDolPage::BENTO_GRID_TILES_MAX + 1, $this->text())));
        $this->assertSame([], $this->stored());

        $this->assertTrue($this->save(array_fill(0, BxDolPage::BENTO_GRID_TILES_MAX, $this->text())));
    }

    public function testAMembersGridIsNotShownOnASharedPage(): void
    {
        $iShared = $this->addBlock(self::PAGE_SHARED);

        $this->save([$this->text('Mine')], $iShared);
        $this->assertSame([], BxDolPage::getPageBlockData($iShared, 0, self::MODULE));

        $this->assertFalse(BxDolPage::isEditAllowedBlockData(0, self::MODULE));
        $this->assertFalse($this->save([$this->text()], $iShared, 0), 'The grid of a page without an entry is for administrators.');

        $this->bxLoginAsAdmin();
        $this->assertTrue(BxDolPage::isEditAllowedBlockData(0, self::MODULE));
        $this->assertTrue($this->save([$this->text('Shared')], $iShared, 0));
        $this->assertSame([$this->text('Shared')], BxDolPage::getPageBlockData($iShared, 0, self::MODULE)['lg']);
    }
}
